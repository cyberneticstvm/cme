<?php

namespace App\Http\Requests\Admin;

use App\AttendanceIntention;
use App\Http\Requests\RegistrationDetailsRequest;
use App\ParticipantType;
use App\RegistrationStatus;
use Illuminate\Validation\Rule;

class UpdateRegistrationRequest extends RegistrationDetailsRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            ...$this->registrationDetailsRules($this->route('registration')),
            'participant_type' => ['sometimes', 'required', Rule::enum(ParticipantType::class)],
            'status' => ['required', Rule::enum(RegistrationStatus::class)],
            'attendance_intention' => ['sometimes', 'required', Rule::enum(AttendanceIntention::class)],
            'admin_notes' => ['nullable', 'string', 'max:5000'],
        ];
    }
}
