<?php

namespace App\Support;

class ColorContraste
{
    private const UMBRAL = 3.1;
    private const PASO = 0.02;

    /**
     * Fondo/texto/anillo para el hover de .btn--icon, derivados del color primario del tema.
     * Si ningun tinte de fondo llega a 3:1 con el icono, usa un color de icono/anillo ajustado
     * (sin tinte de fondo) en su lugar.
     */
    public static function hoverBtnIcon(string $primarioHex, bool $oscuro): array
    {
        $superficie = $oscuro ? '#1f2937' : '#ffffff';
        $maxPct = $oscuro ? 0.34 : 0.24;
        $minPct = $oscuro ? 0.08 : 0.06;
        $objetivoAjuste = $oscuro ? '#ffffff' : '#000000';

        $primario = self::hexARgb($primarioHex);

        for ($pct = $maxPct; $pct >= $minPct - 0.0001; $pct -= self::PASO) {
            $fondo = self::mezclar($primario, self::hexARgb($superficie), $pct);
            if (self::contraste($primario, $fondo) >= self::UMBRAL) {
                return [
                    'bg' => self::rgbAHex($fondo),
                    'fg' => $primarioHex,
                    'ring' => 'transparent',
                ];
            }
        }

        $objetivo = self::hexARgb($objetivoAjuste);
        for ($shift = 0.02; $shift <= 0.80; $shift += self::PASO) {
            $ajustado = self::mezclar($objetivo, $primario, $shift);
            if (self::contraste($ajustado, self::hexARgb($superficie)) >= self::UMBRAL) {
                $hex = self::rgbAHex($ajustado);
                return [
                    'bg' => 'transparent',
                    'fg' => $hex,
                    'ring' => $hex,
                ];
            }
        }

        return ['bg' => 'transparent', 'fg' => $primarioHex, 'ring' => $primarioHex];
    }

    private static function hexARgb(string $hex): array
    {
        $hex = ltrim($hex, '#');
        return [hexdec(substr($hex, 0, 2)), hexdec(substr($hex, 2, 2)), hexdec(substr($hex, 4, 2))];
    }

    private static function rgbAHex(array $rgb): string
    {
        return '#' . implode('', array_map(
            fn ($v) => str_pad(dechex((int) round(max(0, min(255, $v)))), 2, '0', STR_PAD_LEFT),
            $rgb
        ));
    }

    private static function mezclar(array $a, array $b, float $pctA): array
    {
        return [
            $a[0] * $pctA + $b[0] * (1 - $pctA),
            $a[1] * $pctA + $b[1] * (1 - $pctA),
            $a[2] * $pctA + $b[2] * (1 - $pctA),
        ];
    }

    private static function luminancia(array $rgb): float
    {
        [$r, $g, $b] = array_map(function ($v) {
            $v /= 255;
            return $v <= 0.03928 ? $v / 12.92 : (($v + 0.055) / 1.055) ** 2.4;
        }, $rgb);

        return 0.2126 * $r + 0.7152 * $g + 0.0722 * $b;
    }

    private static function contraste(array $a, array $b): float
    {
        $la = self::luminancia($a) + 0.05;
        $lb = self::luminancia($b) + 0.05;
        return $la > $lb ? $la / $lb : $lb / $la;
    }
}
