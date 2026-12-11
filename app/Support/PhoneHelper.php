<?php

namespace App\Support;

class PhoneHelper
{
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $trimmed = trim($raw);
        if ($trimmed === '') {
            return null;
        }

        $hasPlus = str_starts_with($trimmed, '+');
        $digits = preg_replace('/\D+/', '', $trimmed);

        if ($digits === '' || $digits === null) {
            return null;
        }

        return $hasPlus ? '+' . $digits : $digits;
    }

    public static function soloDigitos(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw);

        return ($digits === '' || $digits === null) ? null : $digits;
    }

    public static function combinarPrefijo(?string $prefijo, ?string $numeroLocal): ?string
    {
        $local = self::soloDigitos($numeroLocal);
        if ($local === null) {
            return null;
        }

        return (self::soloDigitos($prefijo) ?? '') . $local;
    }

    public static function formatear(?string $telefono): string
    {
        $digits = self::soloDigitos($telefono);
        if ($digits === null) {
            return '—';
        }

        $codigo = PaisesTelefono::detectarPrefijo($digits);
        if ($codigo === null) {
            return '+' . $digits;
        }

        $resto = substr($digits, strlen($codigo));
        // shortcut: agrupa de 3 en 3; el último grupo puede quedar más corto o más largo.
        $grupos = $resto !== '' ? trim(chunk_split($resto, 3, ' ')) : '';

        return "+{$codigo}" . ($grupos !== '' ? " {$grupos}" : '');
    }
}
