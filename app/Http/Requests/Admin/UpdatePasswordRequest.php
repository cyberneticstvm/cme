<?php

namespace App\Http\Requests\Admin;

use App\Auth\DatabaseAdminProvider;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use SensitiveParameter;

class UpdatePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /** @return array<string, array<int, string|Closure>> */
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:512'],
            'password' => [
                'bail', 'required', 'string',
                static function (string $attribute, #[SensitiveParameter] string $value, Closure $fail): void {
                    if (! DatabaseAdminProvider::supportsPassword($value)) {
                        $fail('The new password must be at most '.DatabaseAdminProvider::MAX_PASSWORD_BYTES.' bytes and cannot contain a null character.');
                    }
                },
            ],
        ];
    }

    /** @return array<string, string> */
    public function attributes(): array
    {
        return ['password' => 'new password'];
    }
}
