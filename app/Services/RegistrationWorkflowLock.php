<?php

namespace App\Services;

use App\Models\Registration;
use Closure;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Support\Facades\Cache;
use Illuminate\Validation\ValidationException;

class RegistrationWorkflowLock
{
    public function run(Registration $registration, Closure $operation): mixed
    {
        return $this->lockRegistration($registration->id, fn () => $operation(Registration::findOrFail($registration->id)));
    }

    /** @param list<int> $registrationIds */
    public function runMany(array $registrationIds, Closure $operation): mixed
    {
        $lockOrder = $registrationIds;
        sort($lockOrder, SORT_NUMERIC);

        return $this->lockInOrder($lockOrder, fn () => $operation(
            array_map(fn (int $id) => Registration::findOrFail($id), $registrationIds),
        ));
    }

    /** @param list<int> $lockOrder */
    private function lockInOrder(array $lockOrder, Closure $operation): mixed
    {
        $id = array_shift($lockOrder);
        if ($id === null) {
            return $operation();
        }

        return $this->lockRegistration($id, fn () => $this->lockInOrder($lockOrder, $operation));
    }

    private function lockRegistration(int $id, Closure $operation): mixed
    {
        try {
            return Cache::lock('registration-workflow:'.$id, 180)->block(5, $operation);
        } catch (LockTimeoutException) {
            throw ValidationException::withMessages(['registration' => 'This registration is being updated. Please wait a moment and try again.']);
        }
    }
}
