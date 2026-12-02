<?php

namespace App\Services;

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

            $useSsl = $port === 465;
            $transport = new EsmtpTransport($host, $port, $useSsl);
            $transport->setUsername($user);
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
        } catch (\Throwable $e) {
            Log::warning('Fallo al enviar email: ' . $e->getMessage());

            return false;
        }
    }
}
