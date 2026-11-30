<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class PrintDelegatePassesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth('admin')->check();
    }

    protected function prepareForValidation(): void
    {
        $selection = $this->input('registration_ids');

        if (is_string($selection)) {
            $this->merge(['registration_ids' => json_decode($selection)]);
        }
    }

    /** @return array<string, array<mixed>> */
    public function rules(): array
    {
        return [
            'registration_ids' => ['required', 'array', 'list', 'min:1'],
            'registration_ids.*' => ['bail', 'required', 'integer', 'min:1', 'distinct'],
        ];
    }

    /** @return array<string, string> */
    public function messages(): array
    {
        return [
            'registration_ids.required' => 'Select at least one delegate to generate passes.',
            'registration_ids.*.distinct' => 'Select each delegate only once.',
        ];
    }
}
