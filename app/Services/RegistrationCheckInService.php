<?php

namespace App\Services;

use App\ManualCheckInDeadline;
use App\Models\Registration;
use App\RegistrationStatus;
use Illuminate\Validation\ValidationException;

class RegistrationCheckInService
{
    public function __construct(private PassQrCode $qr, private RegistrationWorkflowLock $lock) {}

    /** @return array<string, mixed> */
    public function verify(string $code): array
    {
        $token = $this->qr->token($code);
        $registration = $token ? Registration::where('pass_id', $token)->first() : null;

        return $this->result($registration, $token);
    }

    /** @return array<string, mixed> */
    public function checkIn(string $code, string $operator): array
    {
        $token = $this->qr->token($code);
        $registration = $token ? Registration::where('pass_id', $token)->first() : null;
        if (! $registration) {
            return $this->result(null, $token);
        }

        return $this->lock->run($registration, function (Registration $current) use ($token, $operator): array {
            $result = $this->result($current, $token);
            if (! $result['can_check_in']) {
                return $result;
            }
            $updated = Registration::whereKey($current->id)
                ->where('pass_id', $token)->where('pass_qr_version', PassQrCode::VERSION)->whereNotNull('pass_issued_at')
                ->where('status', '!=', RegistrationStatus::Cancelled)->whereNull('checked_in_at')
                ->update(['checked_in_at' => now(), 'checked_in_by' => mb_substr($operator, 0, 120), 'checked_in_pass_id' => $token]);
            $current->refresh();
            if ($updated !== 1) {
                return $this->result($current, $token);
            }

            return array_replace($this->result($current, $token), [
                'state' => 'checked_in', 'heading' => 'Check-in confirmed',
                'message' => 'Attendance has been recorded. Welcome this delegate to VISION X 2026.',
            ]);
        });
    }

    public function updateManually(Registration $registration, bool $checkedIn, string $operator, RegistrationCertificateService $certificates): void
    {
        $this->lock->run($registration, function (Registration $current) use ($checkedIn, $operator, $certificates): void {
            if ($checkedIn && $current->status === RegistrationStatus::Cancelled) {
                throw ValidationException::withMessages(['checked_in' => 'Cancelled registrations cannot be checked in.']);
            }

            $checkedInAt = $checkedIn ? now() : null;
            if ($checkedInAt !== null && ! ManualCheckInDeadline::isOpen($checkedInAt)) {
                throw ValidationException::withMessages(['checked_in' => ManualCheckInDeadline::CLOSED_MESSAGE]);
            }

            if ($checkedIn === ($current->checked_in_at !== null)) {
                return;
            }

            $current->forceFill([
                'checked_in_at' => $checkedInAt,
                'checked_in_by' => $checkedIn ? mb_substr($operator, 0, 120) : null,
                'checked_in_pass_id' => null,
            ]);

            if (! $checkedIn) {
                $certificates->revoke($current);
            }

            $current->save();
        });
    }

    /** @return array<string, mixed> */
    private function result(?Registration $registration, ?string $token): array
    {
        $state = 'invalid';
        $heading = 'Pass not recognised';
        $message = 'This pass is unknown, replaced or revoked. Please check the delegate record before admitting anyone.';
        if ($registration && $registration->pass_id === $token) {
            if ($registration->status === RegistrationStatus::Cancelled) {
                [$state, $heading, $message] = ['cancelled', 'Registration cancelled', 'This registration is cancelled. Entry is not permitted.'];
            } elseif ($registration->pass_qr_version !== PassQrCode::VERSION || ! $registration->pass_issued_at) {
                [$state, $heading, $message] = ['invalid', 'Pass needs to be replaced', 'Generate and email a current QR pass from the delegate record.'];
            } elseif ($registration->checked_in_at) {
                [$state, $heading, $message] = ['already_checked_in', 'Already checked in', 'Attendance was recorded earlier. Do not admit this pass again.'];
            } else {
                [$state, $heading, $message] = ['ready', 'Ready for check-in', 'Match the delegate details, then confirm attendance.'];
            }
        } else {
            $registration = null;
        }

        return [
            'state' => $state, 'heading' => $heading, 'message' => $message, 'can_check_in' => $state === 'ready',
            'registration' => $registration ? [
                'reference' => $registration->reference, 'full_name' => $registration->full_name,
                'profession' => $registration->profession->label(), 'email' => $registration->email,
                'organisation' => $registration->organisation, 'status' => $registration->status->label(),
                'checked_in_at' => $registration->checked_in_at?->toIso8601String(),
                'checked_in_display' => $registration->checked_in_at ? $registration->checked_in_at->timezone('Asia/Kolkata')->format('d M Y, h:i A').' IST' : null,
                'checked_in_by' => $registration->checked_in_by,
                'manage_url' => route('admin.registrations.pass', $registration),
            ] : null,
        ];
    }
}
