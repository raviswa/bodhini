<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class InstallApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'admin_name' => ['required', 'string', 'max:100'],
            'admin_email' => ['required', 'string', 'email:rfc', 'max:100'],
            'admin_password' => ['required', 'confirmed', Password::defaults()],
            'locale' => ['nullable', 'string', Rule::in(array_keys(config('app.supported_locales', [])))],
        ];
    }
}
