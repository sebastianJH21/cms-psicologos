<?php

namespace Tests\Feature\Festivos;

use App\Models\Cita;
use App\Models\Festivo;
use App\Services\FestivoService;
use App\Support\Festivos;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FestivosGenerarCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_genera_todos_los_festivos_de_la_ventana_hoy_mas_un_anio(): void
    {
        $this->artisan('festivos:generar')->assertSuccessful();

        $esperados = count(Festivos::entreFechas(Carbon::today(), Carbon::today()->addYear()));
        $this->assertSame($esperados, Festivo::count());
    }

    public function test_es_idempotente(): void
    {
        $this->artisan('festivos:generar');
        $total = Festivo::count();

        $this->artisan('festivos:generar');

        $this->assertSame($total, Festivo::count());
    }

    public function test_regenerar_no_pisa_el_interruptor_de_la_psicologa(): void
    {
        $this->artisan('festivos:generar');
        $festivo = Festivo::first();
        $festivo->update(['habilitado' => true]);

        $this->artisan('festivos:generar');

        $this->assertTrue($festivo->fresh()->habilitado);
    }

    public function test_borra_un_huerfano_sin_interruptor_ni_citas(): void
    {
        $dia = Carbon::today()->addDays(5);
        Festivo::create(['fecha' => $dia, 'nombre' => 'Ley derogada', 'habilitado' => false]);

        (new FestivoService())->generar();

        $this->assertFalse(Festivo::whereDate('fecha', $dia)->exists());
    }

    public function test_conserva_un_huerfano_habilitado(): void
    {
        $dia = Carbon::today()->addDays(5);
        Festivo::create(['fecha' => $dia, 'nombre' => 'Ley derogada', 'habilitado' => true]);

        $resultado = (new FestivoService())->generar();

        $this->assertTrue(Festivo::whereDate('fecha', $dia)->exists());
        $this->assertSame(1, $resultado['conservados']);
    }

    public function test_conserva_un_huerfano_con_citas_activas(): void
    {
        $dia = Carbon::today()->addDays(5);
        Festivo::create(['fecha' => $dia, 'nombre' => 'Ley derogada', 'habilitado' => false]);
        Cita::create([
            'nombre_provisional' => 'Paciente',
            'telefono_provisional' => '600555555',
            'modalidad' => 'online',
            'fecha_inicio' => $dia->copy()->setTime(9, 0),
            'fecha_fin' => $dia->copy()->setTime(9, 50),
            'estado' => 'pendiente',
            'origen' => 'manual',
        ]);

        (new FestivoService())->generar();

        $this->assertTrue(Festivo::whereDate('fecha', $dia)->exists());
    }
}
