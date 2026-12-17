<?php

namespace App\Http\Controllers\Dashboard\Configuracion;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\SmtpMailerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Validator;

class EmailNotificacionesController extends Controller
{
    private const SMTP_HOST_GMAIL = 'smtp.gmail.com';
    private const SMTP_PORT_GMAIL = 587;

    public function edit()
    {
        $config = [
            'smtp_host'     => self::SMTP_HOST_GMAIL,
            'smtp_port'     => self::SMTP_PORT_GMAIL,
            'smtp_user'     => Setting::get('mail.smtp_user', ''),
            'notif_enabled' => Setting::get('mail.notif_enabled', false),
            'has_password'  => !empty(Setting::get('mail.smtp_password', '')),
        ];

        return view('dashboard.configuracion.email-notificaciones.edit', compact('config'));
    }

    public function update(Request $request)
    {
        $request->validate([
            'smtp_user'     => 'nullable|email|max:255',
            'smtp_password' => 'nullable|string|max:500',
        ]);

        Setting::set('mail.smtp_host', self::SMTP_HOST_GMAIL, 'mail');
        Setting::set('mail.smtp_port', self::SMTP_PORT_GMAIL, 'mail');
        Setting::set('mail.smtp_user', $request->smtp_user ?? '', 'mail');
        Setting::set('mail.from_address', $request->smtp_user ?? '', 'mail');
        Setting::set('mail.notif_enabled', $request->boolean('notif_enabled'), 'mail');

        if ($request->filled('smtp_password')) {
            $passwordLimpia = preg_replace('/\s+/', '', $request->smtp_password);
            Setting::set('mail.smtp_password', Crypt::encryptString($passwordLimpia), 'mail');
        }

        return back()->with('success', 'Configuración de email guardada correctamente.');
    }

    public function probar(Request $request, SmtpMailerService $mailer): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'smtp_user'     => ['required', 'email'],
            'smtp_password' => ['nullable', 'string'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'ok'    => false,
                'error' => 'Escribe tu Gmail antes de enviar el correo de prueba.',
            ], 422);
        }

        $claveLimpia = preg_replace('/\s+/', '', (string) $request->input('smtp_password', ''));

        if ($claveLimpia === '') {
            $guardada = Setting::get('mail.smtp_password', '');

            if (empty($guardada)) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'Escribe la contraseña de aplicación de 16 caracteres antes de enviar el correo de prueba.',
                ], 422);
            }

            try {
                $claveLimpia = Crypt::decryptString($guardada);
            } catch (\Throwable) {
                return response()->json([
                    'ok'    => false,
                    'error' => 'No se pudo leer la contraseña guardada. Vuelve a escribirla y guarda de nuevo.',
                ], 422);
            }
        }

        $enviado = $mailer->enviarPrueba($request->input('smtp_user'), $claveLimpia);

        if ($enviado) {
            return response()->json(['ok' => true]);
        }

        return response()->json([
            'ok'    => false,
            'error' => 'No se pudo enviar el correo. Revisa que el Gmail y la contraseña de aplicación sean correctos, que tengas activada la verificación en dos pasos y que la clave no tenga espacios.',
        ]);
    }
}
