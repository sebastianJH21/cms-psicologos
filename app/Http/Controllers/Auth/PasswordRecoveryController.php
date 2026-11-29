<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Services\PasswordResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class PasswordRecoveryController extends Controller
{
    private const MAX_SOLICITUDES = 3;
    private const MAX_SOLICITUDES_IP = 10;
    private const DECAY_SOLICITUDES = 900;
    private const MINUTOS_VERIFICACION = 10;

    public function __construct(private PasswordResetService $recovery)
    {
    }

    public function show(): View
    {
        return view('auth.recuperar-pwd.solicitar');
    }

    public function enviar(Request $request): RedirectResponse
    {
        $request->validate(['email' => 'required|email']);
        $email = mb_strtolower(trim($request->string('email')->toString()));

        $clave = 'recuperar-pwd:' . $email;
        $claveIp = 'recuperar-pwd-ip:' . $request->ip();

        if (RateLimiter::tooManyAttempts($clave, self::MAX_SOLICITUDES)
            || RateLimiter::tooManyAttempts($claveIp, self::MAX_SOLICITUDES_IP)) {
            $segundos = max(RateLimiter::availableIn($clave), RateLimiter::availableIn($claveIp));
            $minutos = (int) ceil($segundos / 60);

            return back()
                ->withErrors(['email' => "Demasiados intentos. Vuelve a probar en {$minutos} minutos."])
                ->withInput();
        }

        RateLimiter::hit($clave, self::DECAY_SOLICITUDES);
        RateLimiter::hit($claveIp, self::DECAY_SOLICITUDES);

        $resultado = $this->recovery->enviarCodigo($email);

        if ($resultado === 'mail_no_configurado') {
            Log::warning('Recuperación de contraseña: email de notificaciones no configurado.');

            return back()
                ->withErrors(['email' => 'No se puede enviar el código: el email de notificaciones no está configurado. Contacta con soporte.'])
                ->withInput();
        }

        $request->session()->put('recuperar_pwd.email', $email);
        $request->session()->forget('recuperar_pwd.verificado_hasta');

        return redirect()->route('recuperar-pwd.verificar.show')
            ->with('success', 'Si el email está registrado, te hemos enviado un código de 6 dígitos. Revisa tu bandeja de entrada.');
    }

    public function mostrarVerificar(Request $request): View|RedirectResponse
    {
        if (!$request->session()->has('recuperar_pwd.email')) {
            return redirect()->route('recuperar-pwd.show');
        }

        return view('auth.recuperar-pwd.verificar');
    }

    public function verificar(Request $request): RedirectResponse
    {
        $email = $request->session()->get('recuperar_pwd.email');

        if (!$email) {
            return redirect()->route('recuperar-pwd.show');
        }

        $request->validate(['codigo' => 'required|digits:6']);

        $resultado = $this->recovery->verificarCodigo($email, $request->input('codigo'));

        if ($resultado === 'correcto') {
            $request->session()->put('recuperar_pwd.verificado_hasta', now()->addMinutes(self::MINUTOS_VERIFICACION)->timestamp);

            return redirect()->route('recuperar-pwd.nueva.show');
        }

        return match ($resultado) {
            'incorrecto' => back()->withErrors(['codigo' => 'El código no es correcto.']),
            'expirado' => redirect()->route('recuperar-pwd.show')->withErrors(['email' => 'El código ha caducado. Solicita uno nuevo.']),
            'bloqueado' => redirect()->route('recuperar-pwd.show')->withErrors(['email' => 'Demasiados intentos fallidos. Solicita un código nuevo.']),
            default => redirect()->route('recuperar-pwd.show')->withErrors(['email' => 'No hay ninguna solicitud en curso. Vuelve a empezar.']),
        };
    }

    public function mostrarNueva(Request $request): View|RedirectResponse
    {
        if (!$this->sesionVerificada($request)) {
            return redirect()->route('recuperar-pwd.show');
        }

        return view('auth.recuperar-pwd.nueva');
    }

    public function actualizar(Request $request): RedirectResponse
    {
        if (!$this->sesionVerificada($request)) {
            return redirect()->route('recuperar-pwd.show');
        }

        $request->validate([
            'password' => ['required', 'confirmed', Password::min(10)->numbers()->mixedCase()],
        ]);

        $email = $request->session()->get('recuperar_pwd.email');
        $this->recovery->restablecer($email, $request->input('password'));

        $request->session()->forget(['recuperar_pwd.email', 'recuperar_pwd.verificado_hasta']);

        return redirect()->route('login')->with('success', 'Contraseña actualizada. Ya puedes iniciar sesión.');
    }

    private function sesionVerificada(Request $request): bool
    {
        $email = $request->session()->get('recuperar_pwd.email');
        $hasta = $request->session()->get('recuperar_pwd.verificado_hasta');

        return $email && $hasta && now()->timestamp <= $hasta;
    }
}
