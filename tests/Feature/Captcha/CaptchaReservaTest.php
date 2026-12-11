<?php

namespace Tests\Feature\Captcha;

use App\Models\Disponibilidad;
use App\Models\Setting;
use App\Services\CitaService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CaptchaReservaTest extends TestCase
{
    use RefreshDatabase;

    private Carbon $fecha;

    protected function setUp(): void
    {
        parent::setUp();

        $this->fecha = Carbon::now()->addDays(7)->startOfDay();

        Setting::set('disponibilidad.duracion_sesion_online_min', 50, 'disponibilidad');
        Setting::set('disponibilidad.descanso_activo_online', true, 'disponibilidad');
        Setting::set('disponibilidad.descanso_min_online', 10, 'disponibilidad');
        Setting::set('disponibilidad.hora_apertura_manana', '09:00', 'disponibilidad');
        Setting::set('disponibilidad.hora_cierre_manana', '14:00', 'disponibilidad');
        Setting::set('disponibilidad.modo_vacaciones', false, 'disponibilidad');

        foreach ((new CitaService())->generarSlots('09:00', '14:00', 50, 10) as $slot) {
            Disponibilidad::create([
                'modalidad' => 'online',
                'dia_semana' => (int) $this->fecha->dayOfWeek,
                'hora_inicio' => $slot['inicio'] . ':00',
                'hora_fin' => Carbon::createFromFormat('H:i', $slot['inicio'])->addMinutes(50)->format('H:i:s'),
                'activa' => true,
            ]);
        }
    }

    private function activarCaptcha(): void
    {
        config([
            'captcha.enabled' => true,
            'captcha.site_key' => 'test-site-key',
            'captcha.secret_key' => 'test-secret-key',
        ]);
    }

    /** @return array<string, mixed> */
    private function datosValidos(array $overrides = []): array
    {
        return array_merge([
            'modalidad' => 'online',
            'fecha_hora' => $this->fecha->copy()->setTime(9, 0)->toDateTimeString(),
            'nombre' => 'Ana Ejemplo',
            'prefijo' => '+57',
            'telefono' => '600 11 22 33',
            'motivo' => 'Primera consulta',
            'website' => '',
            'privacidad' => '1',
        ], $overrides);
    }

    public function test_con_el_modulo_desactivado_la_reserva_no_exige_token(): void
    {
        $response = $this->postJson('/reservas/crear', $this->datosValidos());

        $response->assertOk();
        $this->assertDatabaseCount('citas', 1);
    }

    public function test_un_token_valido_permite_reservar(): void
    {
        $this->activarCaptcha();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => true], 200)]);

        $response = $this->postJson('/reservas/crear', $this->datosValidos(['captcha_token' => 'token-valido']));

        $response->assertOk();
        $this->assertDatabaseCount('citas', 1);
    }

    public function test_un_token_invalido_rechaza_la_reserva(): void
    {
        $this->activarCaptcha();
        Http::fake(['challenges.cloudflare.com/*' => Http::response(['success' => false, 'error-codes' => ['invalid-input-response']], 200)]);

        $response = $this->postJson('/reservas/crear', $this->datosValidos(['captcha_token' => 'token-invalido']));

        $response->assertStatus(422);
        $this->assertDatabaseCount('citas', 0);
    }

    public function test_un_token_ausente_rechaza_la_reserva_con_el_modulo_activo(): void
    {
        $this->activarCaptcha();
        Http::fake();

        $response = $this->postJson('/reservas/crear', $this->datosValidos());

        $response->assertStatus(422);
        $this->assertDatabaseCount('citas', 0);
    }

    public function test_si_cloudflare_no_responde_no_bloquea_la_reserva(): void
    {
        $this->activarCaptcha();
        Http::fake(function () {
            throw new ConnectionException('No se pudo conectar con Cloudflare.');
        });

        $response = $this->postJson('/reservas/crear', $this->datosValidos(['captcha_token' => 'token-cualquiera']));

        $response->assertOk();
        $this->assertDatabaseCount('citas', 1);
    }
}
