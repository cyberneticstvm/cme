<?php

namespace App\Services;

use App\Mail\ParticipationCertificate;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RegistrationCertificateService
{
    public function __construct(private RegistrationWorkflowLock $lock, private ParticipationCertificatePdf $pdf) {}

    public function assertEligible(Registration $registration): void
    {
        if (! $registration->canIssueCertificate()) {
            throw ValidationException::withMessages(['certificate' => 'Certificates can be issued only to delegates with an active registration.']);
        }
    }

    public function generate(Registration $registration, string $issuer): void
    {
        $this->lock->run($registration, function (Registration $current) use ($issuer): void {
            $this->generatePdf($current, $issuer);
        });
    }

    /** @param list<int> $registrationIds */
    public function generatePrintSheet(array $registrationIds, string $issuer): string
    {
        return $this->lock->runMany($registrationIds, function (array $registrations) use ($issuer): string {
            $previousIds = [];
            foreach ($registrations as $registration) {
                $previousId = $this->assignCertificate($registration, $issuer);
                if ($previousId !== null) {
                    $previousIds[] = $previousId;
                }
            }

            $sheet = $this->pdf->renderPrintSheet($registrations);
            DB::transaction(function () use ($registrations): void {
                foreach ($registrations as $registration) {
                    if ($registration->isDirty('certificate_id')) {
                        $registration->save();
                    }
                }
            });

            foreach ($previousIds as $previousId) {
                $this->deleteCertificateFiles($previousId);
            }

            return $sheet;
        });
    }

    public function generateAndSend(Registration $registration, string $issuer): bool
    {
        return $this->lock->run($registration, function (Registration $current) use ($issuer): bool {
            $this->generatePdf($current, $issuer);

            if (in_array(config('mail.default'), ['log', 'array'], true)) {
                return false;
            }
            Mail::to($current->email, $current->full_name)->send(new ParticipationCertificate($current));
            $current->certificate_sent_at = now();
            $current->certificate_sent_to = $current->email;
            $current->save();

            return true;
        });
    }

    private function generatePdf(Registration $registration, string $issuer): void
    {
        $previousId = $this->assignCertificate($registration, $issuer);
        $disk = Storage::disk('certificates');
        $path = $registration->certificatePath();
        if ($disk->exists($path)) {
            return;
        }

        if (! $disk->put($path, $this->pdf->render($registration))) {
            throw new RuntimeException('Unable to store the participation certificate.');
        }
        try {
            $registration->save();
        } catch (Throwable $exception) {
            $disk->delete($path);
            throw $exception;
        }

        if ($previousId !== null) {
            $this->deleteCertificateFiles($previousId);
        }
    }

    private function assignCertificate(Registration $registration, string $issuer): ?string
    {
        $this->assertEligible($registration);
        if ($registration->hasVerifiableCertificate()) {
            return null;
        }

        $previousId = $registration->certificate_id ?: null;
        $registration->forceFill([
            'certificate_id' => (string) Str::uuid(),
            'certificate_number' => 'VX26-PC-'.$registration->reference,
            'certificate_issued_at' => now(),
            'certificate_issued_by' => mb_substr($issuer, 0, 120),
            'certificate_sent_at' => null,
            'certificate_sent_to' => null,
        ]);

        return $previousId;
    }

    public function revoke(Registration $registration): void
    {
        if ($registration->certificate_id) {
            $this->deleteCertificateFiles($registration->certificate_id);
        }
        $registration->certificate_id = null;
        $registration->certificate_number = null;
        $registration->certificate_issued_at = null;
        $registration->certificate_issued_by = null;
        $registration->certificate_sent_at = null;
        $registration->certificate_sent_to = null;
    }

    private function deleteCertificateFiles(string $certificateId): void
    {
        $paths = [$certificateId.'.pdf'];
        for ($version = 2; $version <= Registration::CERTIFICATE_PDF_VERSION; $version++) {
            $paths[] = $certificateId.'-v'.$version.'.pdf';
        }

        Storage::disk('certificates')->delete($paths);
    }
}
