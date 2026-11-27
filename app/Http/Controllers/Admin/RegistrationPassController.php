<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\PrintDelegatePassesRequest;
use App\Models\Registration;
use App\Services\DelegatePassPdf;
use App\Services\PassQrCode;
use App\Services\RegistrationPassService;
use App\Services\RegistrationWorkflowLock;
use Dompdf\Dompdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Throwable;

class RegistrationPassController extends Controller
{
    public function show(Registration $registration): View
    {
        return view('admin.registrations.pass', [
            'registration' => $registration,
            'pdfAvailable' => class_exists(Dompdf::class),
            'passReady' => $registration->canIssuePass() && $this->hasPreparedPass($registration),
        ]);
    }

    public function preparePreview(Registration $registration, RegistrationPassService $passes): RedirectResponse
    {
        $passes->prepare($registration);

        return to_route('admin.registrations.pass', $registration)->with('status', 'Pass preview is ready.');
    }

    public function preview(Registration $registration, RegistrationWorkflowLock $lock, DelegatePassPdf $pdf): Response
    {
        return $this->showPdf($registration, $lock, $pdf, 'inline');
    }

    public function print(PrintDelegatePassesRequest $request, RegistrationPassService $passes): Response
    {
        $ids = array_map('intval', $request->validated('registration_ids'));

        return $this->pdfResponse($passes->generatePrintSheet($ids), 'VISION-X-2026-print-passes.pdf', 'attachment');
    }

    public function sendPass(Registration $registration, RegistrationPassService $passes): RedirectResponse
    {
        try {
            $sent = $passes->generateAndSend($registration);
        } catch (ValidationException $exception) {
            throw $exception;
        } catch (Throwable $exception) {
            report($exception);

            return to_route('admin.registrations.pass', $registration)->with('warning', 'We could not complete pass delivery. Check SMTP and server settings, then retry. Any successfully generated pass is retained privately.');
        }

        return to_route('admin.registrations.pass', $registration)->with($sent ? 'status' : 'warning', $sent
            ? 'The PDF pass was handed to the mail service for the registered email address.'
            : 'The PDF pass is ready, but email is pending. Configure an outgoing SMTP mailer, then send again.');
    }

    public function download(Registration $registration, RegistrationWorkflowLock $lock, DelegatePassPdf $pdf): Response
    {
        return $this->showPdf($registration, $lock, $pdf, 'attachment');
    }

    private function showPdf(Registration $registration, RegistrationWorkflowLock $lock, DelegatePassPdf $pdf, string $disposition): Response
    {
        return $lock->run($registration, function (Registration $current) use ($pdf, $disposition): Response {
            abort_unless($current->canIssuePass(), 403);
            abort_unless($this->hasPreparedPass($current), 404);

            return $this->pdfResponse($pdf->render($current), 'VISION-X-2026-pass-'.$current->reference.'.pdf', $disposition);
        });
    }

    private function hasPreparedPass(Registration $registration): bool
    {
        return $registration->passPath() && $registration->pass_qr_version === PassQrCode::VERSION
            && $registration->pass_issued_at && Storage::disk('passes')->exists($registration->passPath());
    }

    private function pdfResponse(string $bytes, string $filename, string $disposition): Response
    {
        return response($bytes, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => $disposition.'; filename="'.$filename.'"',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
