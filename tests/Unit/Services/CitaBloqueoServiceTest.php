<?php

namespace Tests\Unit\Services;

use App\Models\Festivo;
use App\Services\CitaBloqueoService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CitaBloqueoServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_un_festivo_bloqueado_bloquea_el_rango(): void
    {
        $dia = Carbon::now()->addDays(10)->startOfDay();
        Festivo::create(['fecha' => $dia, 'nombre' => 'Festivo de prueba', 'habilitado' => false]);

        $bloqueo = (new CitaBloqueoService())->bloqueoEnRango(
            $dia->copy()->setTime(9, 0),
            $dia->copy()->setTime(9, 50)
        );

        $this->assertSame('festivo', $bloqueo['tipo']);
    }

    public function test_un_festivo_habilitado_no_bloquea(): void
    {
        $dia = Carbon::now()->addDays(10)->startOfDay();
        Festivo::create(['fecha' => $dia, 'nombre' => 'Festivo de prueba', 'habilitado' => true]);

        $bloqueo = (new CitaBloqueoService())->bloqueoEnRango(
            $dia->copy()->setTime(9, 0),
            $dia->copy()->setTime(9, 50)
        );

        $this->assertNull($bloqueo);
    }
}
