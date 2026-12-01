<?php

namespace App\Services;

use App\Mail\RecuperarPasswordMail;
use App\Models\PasswordResetToken;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class PasswordResetService
{
    private const MINUTOS_EXPIRACION = 10;
    private const MAX_INTENTOS = 5;

    public function __construct(private SmtpMailerService $mailer)
    {
    }

    public function enviarCodigo(string $email): string
    {
        $usuario = User::where('email', $email)->first();

        if (!$usuario) {
            return 'no_encontrado';
        }

        if (!$this->mailer->disponible()) {
            return 'mail_no_configurado';
        }

        $codigo = (string) random_int(100000, 999999);

        PasswordResetToken::query()->where('email', $email)->delete();
        PasswordResetToken::create([
            'email' => $email,
            'token' => Hash::make($codigo),
            'created_at' => now(),
            'expires_at' => now()->addMinutes(self::MINUTOS_EXPIRACION),
            'intentos' => 0,
        ]);

        $enviado = $this->mailer->enviar($email, new RecuperarPasswordMail($codigo, self::MINUTOS_EXPIRACION));

        return $enviado ? 'enviado' : 'mail_no_configurado';
    }

    public function verificarCodigo(string $email, string $codigo): string
    {
        $registro = PasswordResetToken::find($email);

        if (!$registro) {
            return 'no_solicitado';
        }

        if ($registro->expires_at->isPast()) {
            $registro->delete();

            return 'expirado';
        }

        if ($registro->intentos >= self::MAX_INTENTOS) {
            $registro->delete();

            return 'bloqueado';
        }

        if (!Hash::check($codigo, $registro->token)) {
            $registro->increment('intentos');

            if ($registro->intentos >= self::MAX_INTENTOS) {
                $registro->delete();

                return 'bloqueado';
            }

            return 'incorrecto';
        }

        $registro->delete();

        return 'correcto';
    }

    public function restablecer(string $email, string $nuevaContrasena): void
    {
        $usuario = User::where('email', $email)->first();

        if (!$usuario) {
            return;
        }

        $usuario->password = Hash::make($nuevaContrasena);
        $usuario->save();
    }
}
