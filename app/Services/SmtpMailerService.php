<?php

namespace App\Services;

use App\Mail\PruebaEmailMail;
use App\Models\Setting;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailer as LaravelMailer;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Mailer\Transport\Smtp\EsmtpTransport;

class SmtpMailerService
{
    public function disponible(): bool
    {
        return (bool) Setting::get('mail.notif_enabled', false)
            && Setting::get('mail.smtp_host')
            && Setting::get('mail.smtp_user')
            && Setting::get('mail.smtp_password')
            && (Setting::get('mail.from_address') ?: Setting::get('mail.smtp_user'));
    }

    public function enviar(string $destinatario, Mailable $mailable): bool
    {
        if (!$this->disponible()) {
            return false;
        }

        $host = Setting::get('mail.smtp_host');
        $port = (int) Setting::get('mail.smtp_port', 587);
        $user = Setting::get('mail.smtp_user');
        $from = Setting::get('mail.from_address') ?: $user;

        try {
            $password = Crypt::decryptString(Setting::get('mail.smtp_password'));

            return $this->enviarConCredenciales($host, $port, $user, $password, $from, $destinatario, $mailable);
        } catch (\Throwable $e) {
            Log::warning('Fallo al enviar email: ' . $e->getMessage());

            return false;
        }
    }

    public function enviarPrueba(string $usuario, string $claveAplicacion): bool
    {
        try {
            return $this->enviarConCredenciales(
                'smtp.gmail.com',
                587,
                $usuario,
                $claveAplicacion,
                $usuario,
                $usuario,
                new PruebaEmailMail()
            );
        } catch (\Throwable $e) {
            Log::warning('Fallo al enviar email de prueba: ' . $e->getMessage());

            return false;
        }
    }

    private function enviarConCredenciales(string $host, int $port, string $usuario, string $password, string $from, string $destinatario, Mailable $mailable): bool
    {
        $useSsl = $port === 465;
        $transport = new EsmtpTransport($host, $port, $useSsl);
        $transport->setUsername($usuario);
        $transport->setPassword($password);

        if (app()->environment('local')) {
            $transport->getStream()->setStreamOptions([
                'ssl' => [
                    'verify_peer'       => false,
                    'verify_peer_name'  => false,
                    'allow_self_signed' => true,
                ],
            ]);
        }

        $mailer = new LaravelMailer('smtp_runtime', app('view'), $transport, app('events'));
        $mailer->alwaysFrom($from, 'AgenderCMS');
        $mailer->to($destinatario)->send($mailable);

        return true;
    }
}
