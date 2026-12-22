<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Cita;
use App\Models\Evento;
use App\Models\Festivo;
use App\Rules\NoBloqueoAgenda;
use App\Rules\NoOverlap;
use App\Services\CitaService;
use App\Services\PacienteService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarioController extends Controller
{
    public function __construct(
        private CitaService $citaService,
        private PacienteService $pacienteService,
    ) {
    }

    public function index(): \Illuminate\View\View
    {
        return view('dashboard.calendario.index', [
            'modalidades' => Cita::MODALIDADES,
            'estados' => Cita::ESTADOS,
            'duracionPresencial' => $this->citaService->duracionPresencial(),
            'duracionOnline' => $this->citaService->duracionOnline(),
        ]);
    }

    public function festivos(Request $request): JsonResponse
    {
        $query = Festivo::query();

        if ($desde = $request->input('start')) {
            try {
                $query->where('fecha', '>=', Carbon::parse($desde)->toDateString());
            } catch (\Throwable) {
            }
        }

        if ($hasta = $request->input('end')) {
            try {
                $query->where('fecha', '<=', Carbon::parse($hasta)->toDateString());
            } catch (\Throwable) {
            }
        }

        return response()->json($query->get()->map(fn (Festivo $f) => [
            'fecha' => $f->fecha->toDateString(),
            'nombre' => $f->nombre,
            'habilitado' => $f->habilitado,
        ]));
    }

    public function eventos(Request $request): JsonResponse
    {
        $query = Cita::query()->where('estado', '!=', 'cancelada');

        if ($desde = $request->input('start')) {
            try {
                $query->where('fecha_inicio', '>=', Carbon::parse($desde)->startOfDay());
            } catch (\Throwable) {
            }
        }

        if ($hasta = $request->input('end')) {
            try {
                $query->where('fecha_inicio', '<=', Carbon::parse($hasta)->endOfDay());
            } catch (\Throwable) {
            }
        }

        $eventos = $query->orderBy('fecha_inicio')
            ->get()
            ->map(fn ($cita) => $this->citaToEvento($cita))
            ->values()
            ->all();

        $extras = collect();
        if (\Illuminate\Support\Facades\Schema::hasTable('eventos')) {
            // Un evento puede empezar antes del rango visible y seguir dentro de él
            // (varios días), así que se filtra por solape, no solo por su inicio.
            $extraQuery = Evento::query();
            if ($desde = $request->input('start')) {
                try { $extraQuery->where('fecha_fin', '>=', Carbon::parse($desde)->startOfDay()); } catch (\Throwable) {}
            }
            if ($hasta = $request->input('end')) {
                try { $extraQuery->where('fecha_inicio', '<=', Carbon::parse($hasta)->endOfDay()); } catch (\Throwable) {}
            }
            $extras = $extraQuery->orderBy('fecha_inicio')->get();
        }

        $extras = $extras->map(function (Evento $e) {
            return [
                'guid'        => 'evt-' . $e->id,
                'tipo'        => 'evento',
                'evento_id'   => $e->id,
                'title'       => $e->titulo,
                'description' => $e->descripcion ?? '',
                'start'       => $e->fecha_inicio->format('H:i'),
                'end'         => $e->fecha_fin->format('H:i'),
                'date'        => $e->fecha_inicio->format('Y-m-d'),
                'endDate'     => $e->fecha_fin->format('Y-m-d'),
                'color'       => $e->color ?: '#9b59b6',
                'location'    => $e->ubicacion ?? '',
                'bloquea_disponibilidad' => $e->bloquea_disponibilidad,
                'readonly'    => true,
                'estado'      => 'Evento',
                'modalidad'   => 'Evento extra',
                'motivo'      => $e->descripcion ?? '',
                'telefono'    => '',
                'estado_key'  => null,
                'url'         => null,
                'whatsapp'    => null,
            ];
        })->all();

        return response()->json(array_values(array_merge($eventos, $extras)));
    }

    public function crear(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'paciente_id' => ['nullable', 'integer', 'exists:pacientes,id'],
            'nombre_provisional' => ['required', 'string', 'max:150'],
            'telefono_provisional' => ['required', 'string', 'max:30'],
            'modalidad' => ['required', Rule::in(array_keys(Cita::MODALIDADES))],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio', new NoOverlap(), new NoBloqueoAgenda()],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'estado' => ['nullable', Rule::in(array_keys(Cita::ESTADOS))],
            'notas_internas' => ['nullable', 'string', 'max:2000'],
        ]);

        $pacienteId = $validated['paciente_id'] ?? null;
        unset($validated['paciente_id']);

        $validated['origen'] = 'manual';
        $validated['estado'] = $validated['estado'] ?? 'confirmada';

        $cita = $this->citaService->crear($validated);

        // Vincular o crear paciente automáticamente
        if ($pacienteId) {
            $cita->update(['paciente_id' => $pacienteId]);
        } elseif (!empty($cita->telefono_provisional)) {
            $paciente = $this->pacienteService->findOrCreateByPhone(
                $cita->telefono_provisional,
                [
                    'nombre' => $validated['nombre_provisional'] ?? 'Sin nombre',
                    'origen' => 'manual',
                ]
            );
            $cita->update(['paciente_id' => $paciente->id]);
        }

        return response()->json([
            'ok' => true,
            'evento' => $this->citaToEvento($cita->fresh()),
            'url' => route('dashboard.citas.show', $cita),
        ], 201);
    }

    public function actualizar(Request $request, Cita $cita): JsonResponse
    {
        $validated = $request->validate([
            'fecha_inicio' => ['sometimes', 'required', 'date'],
            'fecha_fin' => ['sometimes', 'required', 'date', 'after:fecha_inicio', new NoOverlap($cita->id), new NoBloqueoAgenda($cita->fecha_inicio, $cita->fecha_fin)],
            'estado' => ['sometimes', 'required', Rule::in(array_keys(Cita::ESTADOS))],
        ]);

        $this->citaService->actualizar($cita, $validated);

        return response()->json([
            'ok' => true,
            'evento' => $this->citaToEvento($cita->fresh()),
        ]);
    }

    private function citaToEvento(Cita $cita): array
    {
        $colores = [
            'presencial_confirmada' => '#ad6500',
            'presencial_pendiente'  => '#92710c',
            'presencial_realizada'  => '#2c8458',
            'presencial_no_asistio' => '#b03a2e',
            'online_confirmada'     => '#2f7ea1',
            'online_pendiente'      => '#1c73cc',
            'online_realizada'      => '#2c8458',
            'online_no_asistio'     => '#b03a2e',
            'presencial_por_reprogramar' => '#c0392b',
            'online_por_reprogramar'     => '#c0392b',
        ];

        $colorKey = $cita->modalidad . '_' . $cita->estado;

        return [
            'guid'        => (string) $cita->id,
            'title'       => $cita->nombre_provisional,
            'description' => $cita->modalidad_label . ($cita->motivo ? ' · ' . $cita->motivo : ''),
            'start'       => $cita->fecha_inicio->format('H:i'),
            'end'         => $cita->fecha_fin->format('H:i'),
            'endDate'     => $cita->fecha_fin->format('Y-m-d'),
            'date'        => $cita->fecha_inicio->format('Y-m-d'),
            'color'       => $colores[$colorKey] ?? '#6b7180',
            'location'    => $cita->modalidad === 'presencial' ? 'Consulta presencial' : 'Sesión online',
            'readonly'    => true,
            // Extra data for detail modal
            'telefono'    => $cita->telefono_provisional,
            'motivo'      => $cita->motivo ?? '',
            'estado'      => $cita->estado_label,
            'estado_key'  => $cita->estado,
            'modalidad'   => $cita->modalidad_label,
            'url'         => route('dashboard.citas.show', $cita),
            'whatsapp'       => $cita->whatsapp_accion['url'] ?? null,
            'whatsapp_texto' => $cita->whatsapp_accion['texto'] ?? null,
        ];
    }
}
