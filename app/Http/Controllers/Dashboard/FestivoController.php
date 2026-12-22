<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Festivo;
use App\Services\CitaBloqueoService;
use Illuminate\Http\Request;

class FestivoController extends Controller
{
    public function __construct(private CitaBloqueoService $citaBloqueoService)
    {
    }

    public function toggle(Request $request, Festivo $festivo)
    {
        $habilitado = $request->boolean('habilitado');

        // Encender un festivo nunca afecta citas existentes: solo libera el día.
        if ($habilitado) {
            $festivo->update(['habilitado' => true]);
            $this->citaBloqueoService->reconciliarBloqueo('festivo', $festivo->id);

            return response()->json(['ok' => true, 'habilitado' => true]);
        }

        $inicio = $festivo->fecha->copy()->startOfDay();
        $fin = $festivo->fecha->copy()->endOfDay();
        $citas = $this->citaBloqueoService->citasParaMarcar($inicio, $fin);

        if ($citas->isNotEmpty() && !$request->boolean('confirmar')) {
            return response()->json([
                'ok' => true,
                'requiere_confirmacion' => true,
                'total' => $citas->count(),
                'citas' => $citas->map(fn ($c) => [
                    'paciente' => $c->paciente_nombre,
                    'fecha' => $c->fecha_inicio->format('d/m/Y'),
                    'hora' => $c->fecha_inicio->format('H:i'),
                ])->values(),
            ]);
        }

        $festivo->update(['habilitado' => false]);

        if ($citas->isNotEmpty()) {
            $this->citaBloqueoService->marcarParaReprogramar($citas, 'festivo', $festivo->id);
        }

        return response()->json(['ok' => true, 'habilitado' => false, 'citas_marcadas' => $citas->count()]);
    }
}
