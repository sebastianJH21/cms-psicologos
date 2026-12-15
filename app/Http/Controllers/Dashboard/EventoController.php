<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Evento;
use App\Services\CitaBloqueoService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EventoController extends Controller
{
    public function __construct(private CitaBloqueoService $citaBloqueoService)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'titulo'       => ['required', 'string', 'max:200'],
            'descripcion'  => ['nullable', 'string', 'max:2000'],
            'color'        => ['nullable', 'string', 'max:20'],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin'    => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'all_day'      => ['nullable', 'boolean'],
            'ubicacion'    => ['nullable', 'string', 'max:200'],
            'bloquea_disponibilidad' => ['nullable', 'boolean'],
        ]);

        $validated['color'] = $validated['color'] ?? '#9b59b6';
        $validated['all_day'] = (bool) ($validated['all_day'] ?? false);
        $validated['bloquea_disponibilidad'] = (bool) ($validated['bloquea_disponibilidad'] ?? false);

        $citas = collect();
        if ($validated['bloquea_disponibilidad']) {
            $citas = $this->citaBloqueoService->citasParaMarcar(
                Carbon::parse($validated['fecha_inicio']),
                Carbon::parse($validated['fecha_fin'])
            );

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
        }

        $evento = Evento::create($validated);

        if ($citas->isNotEmpty()) {
            $this->citaBloqueoService->marcarParaReprogramar($citas, 'evento', $evento->id);
        }

        return response()->json([
            'ok' => true,
            'evento' => $this->toEvento($evento),
        ], 201);
    }

    public function update(Request $request, Evento $evento): JsonResponse
    {
        $validated = $request->validate([
            'titulo'       => ['sometimes', 'required', 'string', 'max:200'],
            'descripcion'  => ['nullable', 'string', 'max:2000'],
            'color'        => ['nullable', 'string', 'max:20'],
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin'    => ['sometimes', 'required', 'date', 'after_or_equal:fecha_inicio'],
            'all_day'      => ['nullable', 'boolean'],
            'ubicacion'    => ['nullable', 'string', 'max:200'],
            'bloquea_disponibilidad' => ['nullable', 'boolean'],
        ]);

        $validated['bloquea_disponibilidad'] = (bool) ($validated['bloquea_disponibilidad'] ?? false);

        $inicioNuevo = isset($validated['fecha_inicio']) ? Carbon::parse($validated['fecha_inicio']) : $evento->fecha_inicio;
        $finNuevo = isset($validated['fecha_fin']) ? Carbon::parse($validated['fecha_fin']) : $evento->fecha_fin;

        $citasNuevas = collect();
        if ($validated['bloquea_disponibilidad']) {
            $citasNuevas = $this->citaBloqueoService->citasParaMarcar($inicioNuevo, $finNuevo);

            if ($citasNuevas->isNotEmpty() && !$request->boolean('confirmar')) {
                return response()->json([
                    'ok' => true,
                    'requiere_confirmacion' => true,
                    'total' => $citasNuevas->count(),
                    'citas' => $citasNuevas->map(fn ($c) => [
                        'paciente' => $c->paciente_nombre,
                        'fecha' => $c->fecha_inicio->format('d/m/Y'),
                        'hora' => $c->fecha_inicio->format('H:i'),
                    ])->values(),
                ]);
            }
        }

        $evento->update($validated);
        $this->citaBloqueoService->reconciliarBloqueo('evento', $evento->id);

        if ($citasNuevas->isNotEmpty()) {
            $this->citaBloqueoService->marcarParaReprogramar($citasNuevas, 'evento', $evento->id);
        }

        return response()->json([
            'ok' => true,
            'evento' => $this->toEvento($evento->fresh()),
        ]);
    }

    public function destroy(Evento $evento): JsonResponse
    {
        $id = $evento->id;
        $bloqueaba = $evento->bloquea_disponibilidad;
        $evento->delete();

        if ($bloqueaba) {
            $this->citaBloqueoService->reconciliarBloqueo('evento', $id);
        }

        return response()->json(['ok' => true]);
    }

    private function toEvento(Evento $e): array
    {
        return [
            'guid'        => 'evt-' . $e->id,
            'tipo'        => 'evento',
            'evento_id'   => $e->id,
            'title'       => $e->titulo,
            'description' => $e->descripcion ?? '',
            'start'       => $e->fecha_inicio->format('H:i'),
            'end'         => $e->fecha_fin->format('H:i'),
            'endDate'     => $e->fecha_fin->format('Y-m-d'),
            'date'        => $e->fecha_inicio->format('Y-m-d'),
            'color'       => $e->color ?: '#9b59b6',
            'location'    => $e->ubicacion ?? '',
            'readonly'    => true,
            'all_day'     => $e->all_day,
            'bloquea_disponibilidad' => $e->bloquea_disponibilidad,
            'estado'      => 'Evento',
            'modalidad'   => 'Evento',
        ];
    }
}
