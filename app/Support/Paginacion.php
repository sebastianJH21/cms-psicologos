<?php

namespace App\Support;

use Illuminate\Http\Request;

final class Paginacion
{
    public const TAMANOS = [10, 25, 50];
    public const POR_DEFECTO = 10;

    public static function tamano(Request $request): int
    {
        $valor = (int) $request->input('por_pagina', self::POR_DEFECTO);

        return in_array($valor, self::TAMANOS, true) ? $valor : self::POR_DEFECTO;
    }
}
