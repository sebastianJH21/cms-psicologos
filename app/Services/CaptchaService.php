<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CaptchaService
{
    private const SITEVERIFY_URL = 'https://challenges.cloudflare.com/turnstile/v0/siteverify';

    public function habilitado(): bool
    {
        return (bool) config('captcha.enabled')
            && filled(config('captcha.site_key'))
            && filled(config('captcha.secret_key'));
    }

    public function siteKey(): ?string
    {
        return config('captcha.site_key');
    }

    public function verificar(string $token, ?string $ip): bool
    {
        try {
            $respuesta = Http::asForm()->timeout(5)->post(self::SITEVERIFY_URL, [
                'secret' => config('captcha.secret_key'),
                'response' => $token,
                'remoteip' => $ip,
            ]);
        } catch (\Throwable $e) {
            Log::warning('Turnstile: no se pudo contactar con Cloudflare, se deja pasar.', [
                'error' => $e->getMessage(),
            ]);
            return true;
        }

        if ($respuesta->failed()) {
            Log::warning('Turnstile: respuesta de error de Cloudflare, se deja pasar.', [
                'status' => $respuesta->status(),
            ]);
            return true;
        }

        $valido = (bool) ($respuesta->json('success') ?? false);

        if (!$valido) {
            Log::info('Turnstile: token de captcha rechazado.', [
                'errores' => $respuesta->json('error-codes'),
            ]);
        }

        return $valido;
    }
}
