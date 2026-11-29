<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class AplicarPreferenciaSesion
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->hasSession() && $request->session()->has('recordar_sesion')) {
            config(['session.expire_on_close' => !$request->session()->get('recordar_sesion')]);
        }

        return $next($request);
    }
}
