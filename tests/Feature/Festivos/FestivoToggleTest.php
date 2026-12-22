<?php

namespace Tests\Feature\Festivos;

use App\Models\Cita;
use App\Models\Festivo;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FestivoToggleTest extends TestCase
{
    use RefreshDatabase;

    public function test_apagar_un_festivo_con_citas_futuras_requiere_confirmacion_y_marca_al_confirmar(): void
    {
        $user = User::factory()->create();
        $dia = Carbon::today()->addDays(5);
        $festivo = Festivo::create(['fecha' => $dia, 'nombre' => 'Festivo de prueba', 'habilitado' => true]);
        $cita = Cita::create([
            'nombre_provisional' => 'Paciente de prueba',
            'telefono_provisional' => '600111222',
            'modalidad' => 'presencial',
            'fecha_inicio' => $dia->copy()->setTime(10, 0),
            'fecha_fin' => $dia->copy()->setTime(10, 50),
            'estado' => 'confirmada',
        ]);

        $resSinConfirmar = $this->actingAs($user)
            ->patchJson(route('dashboard.festivos.toggle', $festivo), ['habilitado' => false]);

        $resSinConfirmar->assertOk()->assertJson(['requiere_confirmacion' => true, 'total' => 1]);
        $this->assertTrue($festivo->fresh()->habilitado);

        $resConfirmada = $this->actingAs($user)
            ->patchJson(route('dashboard.festivos.toggle', $festivo), ['habilitado' => false, 'confirmar' => true]);

        $resConfirmada->assertOk()->assertJsonMissing(['requiere_confirmacion' => true]);
        $this->assertFalse($festivo->fresh()->habilitado);
        $cita->refresh();
        $this->assertSame('por_reprogramar', $cita->estado);
        $this->assertSame('festivo', $cita->bloqueo_tipo);
    }

    public function test_encender_un_festivo_no_afecta_citas_existentes(): void
    {
        $user = User::factory()->create();
        $dia = Carbon::today()->addDays(5);
        $festivo = Festivo::create(['fecha' => $dia, 'nombre' => 'Festivo de prueba', 'habilitado' => false]);

        $res = $this->actingAs($user)
            ->patchJson(route('dashboard.festivos.toggle', $festivo), ['habilitado' => true]);

        $res->assertOk()->assertJson(['ok' => true, 'habilitado' => true]);
        $this->assertTrue($festivo->fresh()->habilitado);
    }

    public function test_requiere_autenticacion(): void
    {
        $dia = Carbon::today()->addDays(5);
        $festivo = Festivo::create(['fecha' => $dia, 'nombre' => 'Festivo de prueba', 'habilitado' => false]);

        $this->patchJson(route('dashboard.festivos.toggle', $festivo), ['habilitado' => true])
            ->assertUnauthorized();
    }
}
