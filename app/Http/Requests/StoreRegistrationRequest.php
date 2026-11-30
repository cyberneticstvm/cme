<?php

namespace App\Http\Requests;

use App\Profession;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends RegistrationDetailsRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->registrationDetailsRules(),
            'profession' => ['required', Rule::enum(Profession::class)->only(Profession::publicRegistrationOptions())],
            'consent' => ['required', 'accepted'],
            'website' => ['nullable', 'string', 'max:0'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'profession.enum' => 'Please choose Doctor, Optometrist or Optician.',
            'email.unique' => 'This email is already registered for VISION X 2026. Use the Forgot registration ID option to retrieve your existing ID.',
            'phone.regex' => 'Enter a valid mobile number with 10 to 15 digits, including the country code if applicable.',
            'consent.required' => 'Please agree to the use of your details for your registration and event updates.',
            'consent.accepted' => 'Please agree to the use of your details for your registration and event updates.',
            'website.max' => 'We could not accept this submission. Please leave the website field empty.',
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['full_name' => 'full name', 'phone' => 'mobile number', 'state' => 'state / region'];
    }
}
