<?php

namespace App\Rules;

use App\Services\CaptchaService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class CaptchaRule implements ValidationRule
{
    public bool $implicit = true;

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $captcha = app(CaptchaService::class);

        if (!$captcha->habilitado()) {
            return;
        }

        if (!is_string($value) || $value === '') {
            $fail('Verifica que no eres un robot para continuar.');
            return;
        }

        if (!$captcha->verificar($value, request()->ip())) {
            $fail('No hemos podido verificar que no eres un robot. Vuelve a intentarlo.');
        }
    }
}
