<?php

namespace App\Support;

class PaisesTelefono
{
    public const LISTA = [
        '57'  => 'Colombia',
        '34'  => 'España',
        '52'  => 'México',
        '54'  => 'Argentina',
        '56'  => 'Chile',
        '51'  => 'Perú',
        '593' => 'Ecuador',
        '58'  => 'Venezuela',
        '1'   => 'Estados Unidos / Canadá',
        '507' => 'Panamá',
    ];

    public const PREFIJO_DEFECTO = '+57';

    public const ISO = [
        '57'  => 'co',
        '34'  => 'es',
        '52'  => 'mx',
        '54'  => 'ar',
        '56'  => 'cl',
        '51'  => 'pe',
        '593' => 'ec',
        '58'  => 've',
        '1'   => 'us',
        '507' => 'pa',
    ];

    public static function opciones(): array
    {
        $opciones = [];
        foreach (self::LISTA as $codigo => $nombre) {
            $opciones['+' . $codigo] = "{$nombre} (+{$codigo})";
        }
        return $opciones;
    }

    public static function opcionesDetalladas(): array
    {
        $detalle = [];
        foreach (self::LISTA as $codigo => $nombre) {
            $detalle[] = [
                'codigo' => (string) $codigo,
                'valor'  => '+' . $codigo,
                'nombre' => $nombre,
                'iso'    => self::ISO[$codigo],
            ];
        }
        return $detalle;
    }

    public static function esValido(?string $prefijo): bool
    {
        return $prefijo !== null && array_key_exists(ltrim($prefijo, '+'), self::LISTA);
    }

    public static function detectarPrefijo(string $digitos): ?string
    {
        $codigos = array_keys(self::LISTA);
        usort($codigos, fn ($a, $b) => strlen($b) - strlen($a));

        foreach ($codigos as $codigo) {
            if (str_starts_with($digitos, $codigo)) {
                return $codigo;
            }
        }

        return null;
    }
}
