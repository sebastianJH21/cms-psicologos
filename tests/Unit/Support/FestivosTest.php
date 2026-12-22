<?php

namespace Tests\Unit\Support;

use App\Support\Festivos;
use Tests\TestCase;

class FestivosTest extends TestCase
{
    private function fechas(int $anio): array
    {
        return collect(Festivos::calcularParaAnio($anio))
            ->map(fn ($f) => $f['fecha']->format('m-d'))
            ->values()
            ->all();
    }

    public function test_festivos_2026(): void
    {
        $esperado = [
            '01-01', '01-12', '03-23', '04-02', '04-03', '05-01', '05-18',
            '06-08', '06-15', '06-29', '07-13', '07-20', '08-07', '08-17',
            '10-12', '11-02', '11-16', '12-08', '12-25',
        ];

        $this->assertCount(19, $this->fechas(2026));
        $this->assertEqualsCanonicalizing($esperado, $this->fechas(2026));
    }

    public function test_festivos_2027(): void
    {
        $esperado = [
            '01-01', '01-11', '03-22', '03-25', '03-26', '05-01', '05-10',
            '05-31', '06-07', '07-05', '07-12', '07-20', '08-07', '08-16',
            '10-18', '11-01', '11-15', '12-08', '12-25',
        ];

        $this->assertCount(19, $this->fechas(2027));
        $this->assertEqualsCanonicalizing($esperado, $this->fechas(2027));
    }

    public function test_nuestra_senora_del_rosario_no_aplica_antes_de_2026(): void
    {
        $nombres = collect(Festivos::calcularParaAnio(2025))->pluck('nombre')->all();

        $this->assertNotContains('Nuestra Señora del Rosario de Chiquinquirá', $nombres);
        $this->assertCount(18, $nombres);
    }

    public function test_entre_fechas_filtra_por_rango(): void
    {
        $resultado = Festivos::entreFechas(
            \Carbon\Carbon::parse('2026-01-01'),
            \Carbon\Carbon::parse('2026-01-31'),
        );

        $this->assertCount(2, $resultado); // Año Nuevo + Reyes (trasladado)
    }
}
