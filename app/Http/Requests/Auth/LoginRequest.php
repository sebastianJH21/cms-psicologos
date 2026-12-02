<?php

namespace App\Http\Requests\Auth;

use App\Rules\CaptchaRule;
use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email:rfc', 'max:191'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
            'captcha_token' => ['nullable', 'string', new CaptchaRule()],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Introduce tu email.',
            'email.email' => 'El email no parece válido.',
            'password.required' => 'Introduce tu contraseña.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'remember' => $this->boolean('remember'),
        ]);
    }

    public function throttleKey(): string
    {
        return strtolower($this->input('email', '')) . '|' . $this->ip();
    }
}
