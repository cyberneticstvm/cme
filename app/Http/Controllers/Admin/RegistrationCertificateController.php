<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrintDelegatesRequest;
use App\Models\Registration;
use App\Services\ParticipationCertificatePdf;
use App\Services\RegistrationCertificateService;
use App\Services\RegistrationWorkflowLock;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegistrationCertificateController extends Controller
{
    public function show(Registration $registration): View
    {
        return view('admin.registrations.certificate', ['registration' => $registration, 'pdfAvailable' => class_exists(Dompdf::class)]);
    }

    public function generate(Registration $registration, RegistrationCertificateService $certificates): RedirectResponse
    {
        try {
            $certificates->generate($registration, auth('admin')->user()->username);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.registrations.certificate', $registration)->with('warning', 'The certificate PDF could not be generated. Please try again.');
        }

        return to_route('admin.registrations.certificate', $registration)->with('status', 'The certificate is ready to download or print.');
    }

    public function store(Registration $registration, RegistrationCertificateService $certificates): RedirectResponse
    {
        try {
            $sent = $certificates->generateAndSend($registration, auth('admin')->user()->username);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.registrations.certificate', $registration)->with('warning', 'Certificate delivery could not be completed. Check SMTP and server settings, then retry. Any successfully generated certificate is retained privately.');
        }

        return to_route('admin.registrations.certificate', $registration)->with($sent ? 'status' : 'warning', $sent
            ? 'The participation certificate PDF was handed to the mail service for the registered email address.'
            : 'The certificate PDF is ready, but email delivery is pending. Configure an outgoing SMTP mailer, then send again.');
    }

    public function download(Registration $registration, RegistrationWorkflowLock $lock, ParticipationCertificatePdf $pdf): Response
    {
        return $this->showPdf($registration, $lock, $pdf, 'attachment');
    }

    public function print(PrintDelegatesRequest $request, RegistrationCertificateService $certificates): Response
    {
        $ids = array_map('intval', $request->validated('registration_ids'));
        $bytes = $certificates->generatePrintSheet($ids, auth('admin')->user()->username);

        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="VISION-X-2026-print-certificates.pdf"',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    public function preview(Registration $registration, RegistrationWorkflowLock $lock, ParticipationCertificatePdf $pdf): Response
    {
        return $this->showPdf($registration, $lock, $pdf, 'inline');
    }

    private function showPdf(Registration $registration, RegistrationWorkflowLock $lock, ParticipationCertificatePdf $pdf, string $disposition): Response
    {
        return $lock->run($registration, function (Registration $current) use ($pdf, $disposition): Response {
            abort_unless($current->canIssueCertificate(), 403, 'Certificates are available only for delegates with an active registration.');

            $disk = Storage::disk('certificates');
            $path = $current->certificatePath();
            $bytes = $path && $disk->exists($path) ? $disk->get($path) : $pdf->render($current);

            return response($bytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => $disposition.'; filename="VISION-X-2026-certificate-'.$current->reference.'.pdf"',
                'Cache-Control' => 'private, no-store',
            ]);
        });
    }
}
