<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCheckInRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, list<string>> */
    public function rules(): array
    {
        return ['checked_in' => ['required', 'boolean']];
    }
}
