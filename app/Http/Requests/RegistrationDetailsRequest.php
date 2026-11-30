<?php

namespace App\Http\Requests;

use App\Models\Registration;
use App\Profession;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

abstract class RegistrationDetailsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower(trim($this->input('email')))]);
        }

        if (is_string($this->input('phone'))) {
            $this->merge(['phone' => preg_replace('/[\s().-]+/', '', $this->input('phone'))]);
        }
    }

    /** @return array<string, array<mixed>> */
    protected function registrationDetailsRules(?Registration $registration = null): array
    {
        return [
            'full_name' => ['required', 'string', 'max:120'],
            'profession' => ['required', Rule::enum(Profession::class)],
            'email' => ['required', 'string', 'email:rfc', 'max:254', Rule::unique(Registration::class)->ignore($registration)],
            'phone' => ['required', 'string', 'regex:/^\+?[1-9][0-9]{9,14}$/'],
            'organisation' => ['nullable', 'string', 'max:180'],
            'city' => ['required', 'string', 'max:100'],
            'state' => ['required', 'string', 'max:100'],
            'message' => ['nullable', 'string', 'max:1500'],
        ];
    }
}
