<?php

namespace App\Services;

use App\Models\Registration;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class RegistrationWorkflowLock
{
    private const string BUSY_MESSAGE = 'This registration is being updated. Please wait a moment and try again.';

    public function run(Registration $registration, Closure $operation): mixed
    {
        return $this->lockRegistration($registration->id, fn () => $operation(Registration::findOrFail($registration->id)));
    }

    /** @param list<int> $registrationIds */
    public function runMany(array $registrationIds, Closure $operation): mixed
    {
        $lockOrder = $registrationIds;
        sort($lockOrder, SORT_NUMERIC);

        $locks = [];

        try {
            foreach ($lockOrder as $id) {
                $lock = Cache::lock('registration-workflow:'.$id, 180);
                $lock->block(5);
                $locks[] = $lock;
            }

            $registrations = Registration::query()->whereIntegerInRaw('id', $registrationIds)->get()->keyBy('id');
            $selected = [];

            foreach ($registrationIds as $index => $id) {
                $selected[] = $registrations->get($id) ?? throw ValidationException::withMessages([
                    'registration_ids.'.$index => 'A selected registration could not be found. Clear the selection and try again.',
                ]);
            }

            return $operation($selected);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['registration' => self::BUSY_MESSAGE]);
        } finally {
            foreach (array_reverse($locks) as $lock) {
                $lock->release();
            }
        }
    }

    private function lockRegistration(int $id, Closure $operation): mixed
    {
        try {
            return Cache::lock('registration-workflow:'.$id, 180)->block(5, $operation);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['registration' => self::BUSY_MESSAGE]);
        }
    }
}
