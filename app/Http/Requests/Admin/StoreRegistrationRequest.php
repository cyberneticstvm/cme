<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\RegistrationDetailsRequest;
use App\ParticipantType;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends RegistrationDetailsRequest
{
    protected $redirectRoute = 'admin.registrations.create';

    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->registrationDetailsRules(),
            'participant_type' => ['sometimes', 'required', Rule::enum(ParticipantType::class)],
            'consent' => ['required', 'accepted'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        $consentMessage = 'Confirm that the attendee agreed to the use of their details for registration and event updates.';

        return [
            'consent.required' => $consentMessage,
            'consent.accepted' => $consentMessage,
            'email.unique' => 'This email is already used by another registration.',
            'phone.regex' => 'Enter a valid mobile number with 10 to 15 digits, including the country code if applicable.',
        ];
    }
}
