@php
    $captchaModule = app(\App\Services\CaptchaService::class);
@endphp
@if ($captchaModule->habilitado())
    <div class="captcha-field">
        <div
            class="cf-turnstile"
            data-sitekey="{{ $captchaModule->siteKey() }}"
            data-language="es"
            data-size="normal"
            data-response-field-name="captcha_token"
            data-callback="psicocmsCaptchaReady"
            data-error-callback="psicocmsCaptchaError"
            data-expired-callback="psicocmsCaptchaError"
        ></div>
        <p class="captcha-field__status" data-captcha-status hidden></p>
    </div>
    @once
        <link rel="stylesheet" href="{{ asset('css/captcha/captcha.css') }}">
        <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" defer></script>
        <script src="{{ asset('js/captcha/captcha.js') }}" defer></script>
    @endonce
@endif
