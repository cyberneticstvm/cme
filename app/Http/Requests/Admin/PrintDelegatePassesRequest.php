<?php

namespace App\Http\Requests\Admin;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PrintDelegatePassesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'registration_ids' => ['required', 'array', 'list', 'min:1', 'max:2'],
            'registration_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct', Rule::exists(Registration::class, 'id')],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'registration_ids.required' => 'Select one or two delegates to generate a print sheet.',
            'registration_ids.max' => 'Select at most two delegates per print sheet.',
            'registration_ids.*.distinct' => 'Select each delegate only once.',
            'registration_ids.*.exists' => 'A selected registration could not be found. Clear the selection and try again.',
        ];
    }
}
