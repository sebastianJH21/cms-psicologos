<?php

namespace App\Support;

class ZonasHorarias
{
    public const LISTA = [
        'America/Bogota'     => 'Colombia (America/Bogota)',
        'Europe/Madrid'      => 'España (Europe/Madrid)',
        'America/Mexico_City' => 'México (America/Mexico_City)',
        'America/Argentina/Buenos_Aires' => 'Argentina (America/Argentina/Buenos_Aires)',
        'America/Santiago'   => 'Chile (America/Santiago)',
        'America/Lima'       => 'Perú (America/Lima)',
        'America/Guayaquil'  => 'Ecuador (America/Guayaquil)',
        'America/Caracas'    => 'Venezuela (America/Caracas)',
        'America/Panama'     => 'Panamá (America/Panama)',
        'America/New_York'   => 'Estados Unidos, Este (America/New_York)',
        'America/Los_Angeles' => 'Estados Unidos, Oeste (America/Los_Angeles)',
        'UTC'                => 'UTC',
    ];

    public const DEFECTO = 'America/Bogota';

    public static function opciones(): array
    {
        return self::LISTA;
    }

    public static function esValida(string $zona): bool
    {
        return array_key_exists($zona, self::LISTA);
    }
}
