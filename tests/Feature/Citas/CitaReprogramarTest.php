<?php

namespace Tests\Feature\Citas;

use App\Models\Cita;
use App\Models\Evento;
use App\Models\PeriodoVacaciones;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitaReprogramarTest extends TestCase
{
    use RefreshDatabase;

    private function crearCita(Carbon $inicio, int $minutos = 50, array $extra = []): Cita
    {
        return Cita::create(array_merge([
            'nombre_provisional' => 'Paciente de prueba',
            'telefono_provisional' => '600111222',
            'modalidad' => 'presencial',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->addMinutes($minutos),
            'estado' => 'confirmada',
        ], $extra));
    }

    public function test_crear_periodo_vacaciones_con_citas_requiere_confirmacion_y_marca_al_confirmar(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(10, 0);
        $cita = $this->crearCita($inicio);

        $resSinConfirmar = $this->actingAs($user)->postJson(route('dashboard.periodos-vacaciones.store'), [
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $inicio->toDateString(),
        ]);

        $resSinConfirmar->assertOk()->assertJson(['requiere_confirmacion' => true, 'total' => 1]);
        $this->assertSame('confirmada', $cita->fresh()->estado);
        $this->assertSame(0, PeriodoVacaciones::count());

        $resConfirmada = $this->actingAs($user)->postJson(route('dashboard.periodos-vacaciones.store'), [
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $inicio->toDateString(),
            'confirmar' => true,
        ]);

        $resConfirmada->assertOk()->assertJsonMissing(['requiere_confirmacion' => true]);
        $cita->refresh();
        $this->assertSame('por_reprogramar', $cita->estado);
        $this->assertSame('vacaciones', $cita->bloqueo_tipo);
        $this->assertSame(PeriodoVacaciones::first()->id, $cita->bloqueo_id);
    }

    public function test_borrar_periodo_vacaciones_libera_citas_marcadas(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(10, 0);
        $periodo = PeriodoVacaciones::create([
            'fecha_inicio' => $inicio->toDateString(),
            'fecha_fin' => $inicio->toDateString(),
        ]);
        $cita = $this->crearCita($inicio, 50, [
            'estado' => 'por_reprogramar',
            'bloqueo_tipo' => 'vacaciones',
            'bloqueo_id' => $periodo->id,
        ]);

        $this->actingAs($user)->deleteJson(route('dashboard.periodos-vacaciones.destroy', $periodo))->assertOk();

        $cita->refresh();
        $this->assertSame('pendiente', $cita->estado);
        $this->assertNull($cita->bloqueo_tipo);
        $this->assertNull($cita->bloqueo_id);
    }

    public function test_acortar_evento_bloqueante_libera_citas_fuera_del_nuevo_rango(): void
    {
        $user = User::factory()->create();
        $inicioEvento = Carbon::now()->addDays(5)->setTime(8, 0);
        $finEvento = Carbon::now()->addDays(5)->setTime(20, 0);
        $evento = Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicioEvento,
            'fecha_fin' => $finEvento,
            'bloquea_disponibilidad' => true,
        ]);
        $citaDentro = $this->crearCita(Carbon::now()->addDays(5)->setTime(9, 0), 50, [
            'estado' => 'por_reprogramar', 'bloqueo_tipo' => 'evento', 'bloqueo_id' => $evento->id,
        ]);
        $citaQueQuedaFuera = $this->crearCita(Carbon::now()->addDays(5)->setTime(18, 0), 50, [
            'estado' => 'por_reprogramar', 'bloqueo_tipo' => 'evento', 'bloqueo_id' => $evento->id,
        ]);

        $this->actingAs($user)->patchJson(route('dashboard.calendario.eventos-extra.update', $evento), [
            'fecha_inicio' => $inicioEvento->toDateTimeString(),
            'fecha_fin' => Carbon::now()->addDays(5)->setTime(12, 0)->toDateTimeString(),
            'bloquea_disponibilidad' => true,
        ])->assertOk();

        $this->assertSame('por_reprogramar', $citaDentro->fresh()->estado);
        $citaFuera = $citaQueQuedaFuera->fresh();
        $this->assertSame('pendiente', $citaFuera->estado);
        $this->assertNull($citaFuera->bloqueo_id);
    }

    public function test_solape_de_dos_bloqueos_mantiene_cita_marcada_al_borrar_uno(): void
    {
        $user = User::factory()->create();
        $dia = Carbon::now()->addDays(5);
        $periodo = PeriodoVacaciones::create([
            'fecha_inicio' => $dia->toDateString(),
            'fecha_fin' => $dia->toDateString(),
        ]);
        $evento = Evento::create([
            'titulo' => 'Bloqueo adicional',
            'fecha_inicio' => $dia->copy()->setTime(0, 0),
            'fecha_fin' => $dia->copy()->setTime(23, 59),
            'bloquea_disponibilidad' => true,
        ]);
        $cita = $this->crearCita($dia->copy()->setTime(10, 0), 50, [
            'estado' => 'por_reprogramar', 'bloqueo_tipo' => 'vacaciones', 'bloqueo_id' => $periodo->id,
        ]);

        $this->actingAs($user)->deleteJson(route('dashboard.periodos-vacaciones.destroy', $periodo))->assertOk();

        $cita->refresh();
        $this->assertSame('por_reprogramar', $cita->estado);
        $this->assertSame('evento', $cita->bloqueo_tipo);
        $this->assertSame($evento->id, $cita->bloqueo_id);
    }

    public function test_cita_manual_marcada_a_mano_no_se_toca_al_borrar_bloqueo(): void
    {
        $user = User::factory()->create();
        $dia = Carbon::now()->addDays(5);
        $periodo = PeriodoVacaciones::create([
            'fecha_inicio' => $dia->toDateString(),
            'fecha_fin' => $dia->toDateString(),
        ]);
        $citaManual = $this->crearCita($dia->copy()->setTime(16, 0), 50, [
            'estado' => 'por_reprogramar', 'bloqueo_tipo' => null, 'bloqueo_id' => null,
        ]);

        $this->actingAs($user)->deleteJson(route('dashboard.periodos-vacaciones.destroy', $periodo))->assertOk();

        $citaManual->refresh();
        $this->assertSame('por_reprogramar', $citaManual->estado);
        $this->assertNull($citaManual->bloqueo_tipo);
    }

    public function test_editar_fecha_de_cita_por_reprogramar_la_pasa_a_pendiente(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(10, 0);
        $cita = $this->crearCita($inicio, 50, [
            'estado' => 'por_reprogramar', 'bloqueo_tipo' => 'vacaciones', 'bloqueo_id' => 1,
        ]);

        $nuevoInicio = Carbon::now()->addDays(6)->setTime(11, 0);
        $this->actingAs($user)->patchJson(route('dashboard.calendario.actualizar', $cita), [
            'fecha_inicio' => $nuevoInicio->toDateTimeString(),
            'fecha_fin' => $nuevoInicio->copy()->addMinutes(50)->toDateTimeString(),
        ])->assertOk();

        $cita->refresh();
        $this->assertSame('pendiente', $cita->estado);
        $this->assertNull($cita->bloqueo_tipo);
        $this->assertNull($cita->bloqueo_id);
    }

    private function datosCitaManual(Carbon $inicio): array
    {
        return [
            'nombre_provisional' => 'Paciente manual',
            'prefijo_provisional' => '+57',
            'telefono_provisional' => '600111333',
            'modalidad' => 'presencial',
            'fecha_inicio' => $inicio->toDateTimeString(),
        ];
    }

    public function test_cita_manual_dentro_de_un_periodo_de_vacaciones_se_rechaza(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(10, 0);
        PeriodoVacaciones::create([
            'fecha_inicio' => $inicio->copy()->startOfDay(),
            'fecha_fin' => $inicio->copy()->endOfDay(),
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.citas.store'), $this->datosCitaManual($inicio))
            ->assertSessionHasErrors('fecha_fin');

        $this->assertDatabaseCount('citas', 0);
    }

    public function test_cita_manual_dentro_de_un_evento_bloqueante_se_rechaza(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(10, 0);
        Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicio->copy()->setTime(9, 0),
            'fecha_fin' => $inicio->copy()->setTime(12, 0),
            'all_day' => false,
            'bloquea_disponibilidad' => true,
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.citas.store'), $this->datosCitaManual($inicio))
            ->assertSessionHasErrors('fecha_fin');

        $this->assertDatabaseCount('citas', 0);
    }

    public function test_cita_manual_fuera_de_un_evento_bloqueante_se_permite(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(13, 0);
        Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicio->copy()->setTime(9, 0),
            'fecha_fin' => $inicio->copy()->setTime(12, 0),
            'all_day' => false,
            'bloquea_disponibilidad' => true,
        ]);

        $this->actingAs($user)
            ->post(route('dashboard.citas.store'), $this->datosCitaManual($inicio))
            ->assertRedirect();

        $this->assertDatabaseCount('citas', 1);
    }

    public function test_el_feed_del_calendario_expone_el_bloqueo_guardado_del_evento(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(9, 0);
        $evento = Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->setTime(12, 0),
            'all_day' => false,
            'bloquea_disponibilidad' => true,
        ]);

        $res = $this->actingAs($user)->getJson(route('dashboard.calendario.eventos', [
            'start' => $inicio->copy()->startOfDay()->toDateString(),
            'end' => $inicio->copy()->endOfDay()->toDateString(),
        ]));

        $res->assertOk();
        $item = collect($res->json())->firstWhere('guid', 'evt-' . $evento->id);
        $this->assertNotNull($item);
        $this->assertTrue($item['bloquea_disponibilidad']);
    }

    public function test_editar_evento_bloqueante_sin_cambiar_la_casilla_no_apaga_el_bloqueo(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(9, 0);
        $evento = Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->setTime(12, 0),
            'all_day' => false,
            'bloquea_disponibilidad' => true,
        ]);

        // El formulario carga la casilla con el valor guardado (true) y la reenvía tal cual al guardar.
        $this->actingAs($user)
            ->patchJson(route('dashboard.calendario.eventos-extra.update', $evento), [
                'titulo' => 'Formación (actualizada)',
                'bloquea_disponibilidad' => true,
            ])
            ->assertOk();

        $this->assertTrue($evento->fresh()->bloquea_disponibilidad);
    }

    public function test_evento_antiguo_sin_el_campo_de_bloqueo_queda_apagado_por_defecto(): void
    {
        $user = User::factory()->create();
        $inicio = Carbon::now()->addDays(5)->setTime(9, 0);
        $evento = Evento::create([
            'titulo' => 'Formación',
            'fecha_inicio' => $inicio,
            'fecha_fin' => $inicio->copy()->setTime(12, 0),
            'all_day' => false,
        ]);

        $this->assertFalse($evento->fresh()->bloquea_disponibilidad);

        $res = $this->actingAs($user)->getJson(route('dashboard.calendario.eventos', [
            'start' => $inicio->copy()->startOfDay()->toDateString(),
            'end' => $inicio->copy()->endOfDay()->toDateString(),
        ]));

        $item = collect($res->json())->firstWhere('guid', 'evt-' . $evento->id);
        $this->assertFalse($item['bloquea_disponibilidad']);
    }
}
