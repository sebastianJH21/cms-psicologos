<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Http\Requests\Public\ReservaRequest;
use App\Mail\NuevaCitaMail;
use App\Models\Disponibilidad;
use App\Models\Profile;
use App\Models\Setting;
use App\Models\User;
use App\Services\ReservaService;
use App\Services\SmtpMailerService;
use App\Services\ThemeManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;

class CitaController extends Controller
{
    public function index(ThemeManager $themes)
    {
        if ($themes->activeMode() !== 'multipage') {
            return redirect('/#cita');
        }

        if (!Setting::get('features.reservas_enabled', true)) {
            abort(404);
        }

        return view('theme::multipage.cita', $this->datosVista());
    }

    public function slots(Request $request, ReservaService $reservas): JsonResponse
    {
        $modalidad = $request->input('modalidad', 'online');
        $fecha = $request->input('fecha');

        if (!in_array($modalidad, ['online', 'presencial'], true)) {
            return response()->json(['slots' => []]);
        }

        return response()->json([
            'slots' => $reservas->slotsDisponibles($modalidad, (string) $fecha),
        ]);
    }

    public function diasDisponibles(Request $request, ReservaService $reservas): JsonResponse
    {
        $modalidad = $request->input('modalidad', 'online');
        if (!in_array($modalidad, ['online', 'presencial'], true)) {
            return response()->json(['dias' => []]);
        }

        return response()->json([
            'dias' => $reservas->diasDisponibles($modalidad),
        ]);
    }

    public function reservar(ReservaRequest $request, ReservaService $reservas, SmtpMailerService $mailer): JsonResponse
    {
        if (!Setting::get('features.reservas_enabled', true)) {
            return response()->json(['ok' => false, 'message' => 'Las reservas no están disponibles.'], 404);
        }

        if ($reservas->modoVacaciones()) {
            return response()->json(['ok' => false, 'message' => 'En modo vacaciones. No se pueden reservar citas.'], 422);
        }

        if (!app()->environment('local')) {
            $clave = 'reserva:' . $request->ip();
            if (RateLimiter::tooManyAttempts($clave, 3)) {
                $segundos = RateLimiter::availableIn($clave);
                return response()->json([
                    'ok' => false,
                    'message' => "Demasiados intentos. Inténtalo de nuevo en {$segundos} segundos.",
                ], 429);
            }
            RateLimiter::hit($clave, 3600);
        }

        try {
            $cita = $reservas->registrar($request->validated());
        } catch (\RuntimeException $e) {
            return response()->json(['ok' => false, 'message' => $e->getMessage()], 422);
        }

        $this->enviarNotificacion($cita, $mailer);

        $user = User::first();
        $profile = Profile::first();
        $psicologa = trim(($user?->nombre ?? '') . ' ' . ($user?->apellidos ?? '')) ?: 'la psicóloga';

        return response()->json([
            'ok' => true,
            'message' => 'Cita reservada correctamente.',
            'cita' => [
                'fecha' => $cita->fecha_inicio->format('d/m/Y'),
                'hora' => $cita->fecha_inicio->format('H:i'),
                'fin' => $cita->fecha_fin->format('H:i'),
                'modalidad' => $cita->modalidad,
                'motivo' => $cita->motivo,
            ],
            'google_calendar' => $reservas->googleCalendarLink($cita, $psicologa, $profile?->direccion),
        ]);
    }

    private function enviarNotificacion($cita, SmtpMailerService $mailer): void
    {
        if (!$mailer->disponible()) {
            return;
        }

        $from = Setting::get('mail.from_address') ?: Setting::get('mail.smtp_user');
        $destinatario = $from;
        if (str_contains($from, '@') && !str_contains(explode('@', $from, 2)[0], '+')) {
            [$local, $dominio] = explode('@', $from, 2);
            $destinatario = $local . '+notificaciones@' . $dominio;
        }

        $mailer->enviar($destinatario, new NuevaCitaMail($cita));
    }

    private function datosVista(): array
    {
        $disponibilidades = Disponibilidad::where('activa', true)->get();

        return [
            'modoVacaciones' => (bool) Setting::get('disponibilidad.modo_vacaciones', false),
            'mensajeVacaciones' => (string) Setting::get('disponibilidad.mensaje_vacaciones', 'Estoy de vacaciones temporalmente. Vuelvo pronto.'),
            'tieneOnline' => $disponibilidades->where('modalidad', 'online')->isNotEmpty(),
            'tienePresencial' => $disponibilidades->where('modalidad', 'presencial')->isNotEmpty(),
        ];
    }
}
