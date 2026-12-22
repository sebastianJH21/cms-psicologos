<?php

namespace App\Services\Demo;

use App\Models\Gasto;
use App\Models\IngresoManual;
use Illuminate\Support\Carbon;

/**
 * Ingresos manuales y gastos de los últimos 12 meses, para que las gráficas
 * y estadísticas de Facturación e Inicio muestren datos ficticios.
 */
class DemoFacturacionDemo
{
    private const CONCEPTOS_INGRESO = [
        'Taller de manejo del estrés', 'Informe psicológico', 'Evaluación psicológica adicional',
        'Charla de bienestar para empresa aliada', 'Taller de habilidades de comunicación',
    ];

    private const CATEGORIAS_GASTO = [
        'Arriendo consultorio' => ['Arriendo del consultorio El Poblado'],
        'Servicios' => ['Internet y telefonía', 'Energía del consultorio', 'Acueducto y aseo'],
        'Software y herramientas' => ['Plataforma de videollamadas', 'Software de historia clínica'],
        'Formación y supervisión' => ['Supervisión de casos', 'Curso de actualización profesional'],
        'Publicidad' => ['Pauta en redes sociales'],
        'Otros' => ['Papelería y material terapéutico'],
    ];

    public function sembrar(): void
    {
        $mes = now()->copy()->subMonths(11)->startOfMonth();
        $limite = now()->copy()->startOfMonth();

        while ($mes->lte($limite)) {
            $this->crearIngresos($mes);
            $this->crearGastos($mes);
            $mes->addMonth();
        }
    }

    private function diaAleatorioDelMes(Carbon $mes): Carbon
    {
        $fin = $mes->isSameMonth(now()) ? now()->day : $mes->copy()->endOfMonth()->day;

        return $mes->copy()->day(random_int(1, max($fin, 1)));
    }

    private function crearIngresos(Carbon $mes): void
    {
        for ($i = 0; $i < 5; $i++) {
            IngresoManual::create([
                'descripcion' => self::CONCEPTOS_INGRESO[array_rand(self::CONCEPTOS_INGRESO)],
                'monto' => random_int(80, 300) * 1000,
                'fecha' => $this->diaAleatorioDelMes($mes),
                'es_demo' => true,
            ]);
        }
    }

    private function crearGastos(Carbon $mes): void
    {
        $categorias = array_keys(self::CATEGORIAS_GASTO);

        for ($i = 0; $i < 6; $i++) {
            $categoria = $categorias[array_rand($categorias)];
            $conceptos = self::CATEGORIAS_GASTO[$categoria];

            Gasto::create([
                'descripcion' => $conceptos[array_rand($conceptos)],
                'monto' => random_int(50, 900) * 1000,
                'fecha' => $this->diaAleatorioDelMes($mes),
                'categoria' => $categoria,
                'es_demo' => true,
            ]);
        }
    }
}
