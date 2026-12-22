<?php

namespace App\Support;

use Carbon\Carbon;

class Festivos
{
    public static function pascua(int $anio): Carbon
    {
        if (function_exists('easter_date')) {
            return Carbon::createFromTimestamp(easter_date($anio))->startOfDay();
        }

        return self::pascuaGregoriana($anio);
    }

    // Algoritmo de Meeus/Jones/Butcher (calendario gregoriano). No depende de
    // la extensión "calendar" de PHP, que no todos los hostings compartidos
    // tienen habilitada.
    private static function pascuaGregoriana(int $anio): Carbon
    {
        $a = $anio % 19;
        $b = intdiv($anio, 100);
        $c = $anio % 100;
        $d = intdiv($b, 4);
        $e = $b % 4;
        $f = intdiv($b + 8, 25);
        $g = intdiv($b - $f + 1, 3);
        $h = (19 * $a + $b - $d - $g + 15) % 30;
        $i = intdiv($c, 4);
        $k = $c % 4;
        $l = (32 + 2 * $e + 2 * $i - $h - $k) % 7;
        $m = intdiv($a + 11 * $h + 22 * $l, 451);
        $mes = intdiv($h + $l - 7 * $m + 114, 31);
        $dia = (($h + $l - 7 * $m + 114) % 31) + 1;

        return Carbon::createFromDate($anio, $mes, $dia)->startOfDay();
    }

    private static function siguienteLunes(Carbon $fecha): Carbon
    {
        return $fecha->isMonday() ? $fecha->copy() : $fecha->copy()->next(Carbon::MONDAY);
    }

    private static function fechaDeRegla(array $regla, int $anio, Carbon $pascua): Carbon
    {
        return match ($regla['tipo']) {
            'fijo' => Carbon::createFromDate($anio, $regla['mes'], $regla['dia'])->startOfDay(),
            'pasa_lunes' => self::siguienteLunes(Carbon::createFromDate($anio, $regla['mes'], $regla['dia'])->startOfDay()),
            'pascua' => ($regla['pasa_lunes'] ?? false)
                ? self::siguienteLunes($pascua->copy()->addDays($regla['offset']))
                : $pascua->copy()->addDays($regla['offset']),
        };
    }

    /** @return array<int, array{nombre: string, fecha: Carbon}> */
    public static function calcularParaAnio(int $anio): array
    {
        $pascua = self::pascua($anio);
        $resultado = [];

        foreach (config('festivos.reglas') as $regla) {
            if (isset($regla['desde']) && $anio < $regla['desde']) {
                continue;
            }

            $resultado[] = [
                'nombre' => $regla['nombre'],
                'fecha' => self::fechaDeRegla($regla, $anio, $pascua),
            ];
        }

        usort($resultado, fn ($a, $b) => $a['fecha']->lte($b['fecha']) ? -1 : 1);

        return $resultado;
    }

    /** @return array<int, array{nombre: string, fecha: Carbon}> */
    public static function entreFechas(Carbon $desde, Carbon $hasta): array
    {
        $resultado = [];
        for ($anio = $desde->year; $anio <= $hasta->year; $anio++) {
            foreach (self::calcularParaAnio($anio) as $festivo) {
                if ($festivo['fecha']->betweenIncluded($desde, $hasta)) {
                    $resultado[] = $festivo;
                }
            }
        }

        return $resultado;
    }
}
