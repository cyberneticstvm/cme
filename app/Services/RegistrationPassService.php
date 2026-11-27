<?php

namespace App\Services;

use App\Mail\DelegatePass;
use App\Models\Registration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Throwable;

class RegistrationPassService
{
    public function __construct(private RegistrationWorkflowLock $lock, private DelegatePassPdf $pdf) {}

    public function prepare(Registration $registration): void
    {
        $this->lock->run($registration, fn (Registration $current) => $this->prepareForDelivery($current));
    }

    /** @param list<int> $registrationIds */
    public function generatePrintSheet(array $registrationIds): string
    {
        return $this->lock->runMany($registrationIds, function (array $registrations): string {
            foreach ($registrations as $registration) {
                $this->assignCredential($registration);
            }

            $sheet = $this->pdf->renderPrintSheet($registrations);
            $this->storePasses(array_values(array_filter($registrations, fn (Registration $registration) => $registration->isDirty('pass_id'))));

            return $sheet;
        });
    }

    public function generateAndSend(Registration $registration): bool
    {
        return $this->lock->run($registration, function (Registration $current): bool {
            $this->prepareForDelivery($current);
            if (in_array(config('mail.default'), ['log', 'array'], true)) {
                return false;
            }
            Mail::to($current->email, $current->full_name)->send(new DelegatePass($current));
            $current->pass_sent_at = now();
            $current->pass_sent_to = $current->email;
            $current->save();

            return true;
        });
    }

    private function prepareForDelivery(Registration $registration): void
    {
        $this->assignCredential($registration);
        $this->storePasses([$registration]);
    }

    private function assignCredential(Registration $registration): void
    {
        if (! $registration->canIssuePass()) {
            throw ValidationException::withMessages(['registration' => 'Cancelled registrations cannot receive delegate passes.']);
        }
        if ($registration->passPath() && $registration->pass_issued_at && $registration->pass_qr_version === PassQrCode::VERSION
            && Storage::disk('passes')->exists($registration->passPath())) {
            return;
        }

        $registration->pass_id = (string) Str::uuid();
        $registration->pass_issued_at = now();
        $registration->pass_qr_version = PassQrCode::VERSION;
        $registration->pass_sent_at = null;
        $registration->pass_sent_to = null;
    }

    /** @param list<Registration> $registrations */
    private function storePasses(array $registrations): void
    {
        if ($registrations === []) {
            return;
        }

        $documents = array_map(fn (Registration $registration) => $this->pdf->render($registration), $registrations);
        $disk = Storage::disk('passes');
        $newPaths = [];
        $replacedPaths = [];

        try {
            DB::transaction(function () use ($registrations, $documents, $disk, &$newPaths, &$replacedPaths): void {
                foreach ($registrations as $index => $registration) {
                    $path = $registration->passPath();
                    if (! $disk->exists($path)) {
                        $newPaths[] = $path;
                    }
                    if (! $disk->put($path, $documents[$index])) {
                        throw new RuntimeException('Unable to store the delegate pass.');
                    }
                    if ($registration->isDirty('pass_id')) {
                        $previousId = $registration->getRawOriginal('pass_id');
                        if ($previousId) {
                            $replacedPaths[] = $previousId.'.pdf';
                        }
                        $registration->save();
                    }
                }
            });
        } catch (Throwable $exception) {
            $disk->delete($newPaths);
            throw $exception;
        }

        $disk->delete($replacedPaths);
    }

    public function revoke(Registration $registration): void
    {
        if ($registration->passPath()) {
            Storage::disk('passes')->delete($registration->passPath());
        }
        $registration->pass_qr_version = 0;
        $registration->pass_id = null;
        $registration->pass_issued_at = null;
        $registration->pass_sent_at = null;
        $registration->pass_sent_to = null;
    }
}
