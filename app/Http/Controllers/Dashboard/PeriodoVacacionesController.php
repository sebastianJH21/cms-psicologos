<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\PeriodoVacaciones;
use App\Services\CitaBloqueoService;
use Carbon\Carbon;
use Illuminate\Http\Request;

class PeriodoVacacionesController extends Controller
{
    public function __construct(private CitaBloqueoService $citaBloqueoService)
    {
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin'    => ['required', 'date', 'after_or_equal:fecha_inicio'],
        ], [
            'fecha_inicio.required' => 'La fecha de inicio es obligatoria.',
            'fecha_inicio.date'     => 'La fecha de inicio no es válida.',
            'fecha_fin.required'    => 'La fecha de fin es obligatoria.',
            'fecha_fin.date'        => 'La fecha de fin no es válida.',
            'fecha_fin.after_or_equal' => 'La fecha de fin debe ser igual o posterior a la de inicio.',
        ]);

        $inicio = Carbon::parse($data['fecha_inicio'])->startOfDay();
        $fin = Carbon::parse($data['fecha_fin'])->endOfDay();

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

        $periodo = PeriodoVacaciones::create($data);

        if ($citas->isNotEmpty()) {
            $this->citaBloqueoService->marcarParaReprogramar($citas, 'vacaciones', $periodo->id);
        }

        return response()->json([
            'ok'      => true,
            'periodo' => [
                'id'           => $periodo->id,
                'fecha_inicio' => $periodo->fecha_inicio->format('d/m/Y'),
                'fecha_fin'    => $periodo->fecha_fin->format('d/m/Y'),
            ],
            'citas_marcadas' => $citas->count(),
        ]);
    }

    public function destroy(PeriodoVacaciones $periodo)
    {
        $id = $periodo->id;
        $periodo->delete();
        $this->citaBloqueoService->reconciliarBloqueo('vacaciones', $id);

        return response()->json(['ok' => true]);
    }
}
