<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Evento;
use App\Models\Festivo;
use App\Models\PeriodoVacaciones;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class CitaBloqueoService
{
    public function citasParaMarcar(Carbon $inicio, Carbon $fin): Collection
    {
        return Cita::query()
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('fecha_inicio', '>=', now())
            ->where('fecha_inicio', '<', $fin)
            ->where('fecha_fin', '>', $inicio)
            ->orderBy('fecha_inicio')
            ->get();
    }

    public function marcarParaReprogramar(Collection $citas, string $bloqueoTipo, int $bloqueoId): int
    {
        foreach ($citas as $cita) {
            $cita->update([
                'estado' => 'por_reprogramar',
                'bloqueo_tipo' => $bloqueoTipo,
                'bloqueo_id' => $bloqueoId,
            ]);
        }

        return $citas->count();
    }

    public function reconciliarBloqueo(string $bloqueoTipo, int $bloqueoId): void
    {
        $citas = Cita::query()
            ->where('estado', 'por_reprogramar')
            ->where('bloqueo_tipo', $bloqueoTipo)
            ->where('bloqueo_id', $bloqueoId)
            ->get();

        foreach ($citas as $cita) {
            $cubre = $this->bloqueoQueCubre($cita);

            if ($cubre) {
                $cita->update(['bloqueo_tipo' => $cubre['tipo'], 'bloqueo_id' => $cubre['id']]);
            } else {
                $cita->update(['estado' => 'pendiente', 'bloqueo_tipo' => null, 'bloqueo_id' => null]);
            }
        }
    }

    private function bloqueoQueCubre(Cita $cita): ?array
    {
        return $this->bloqueoEnRango($cita->fecha_inicio, $cita->fecha_fin);
    }

    public function bloqueoEnRango(Carbon $inicio, Carbon $fin): ?array
    {
        $periodo = PeriodoVacaciones::all()->first(
            fn (PeriodoVacaciones $p) => $inicio->lt($p->fecha_fin->copy()->endOfDay())
                && $fin->gt($p->fecha_inicio->copy()->startOfDay())
        );
        if ($periodo) {
            return ['tipo' => 'vacaciones', 'id' => $periodo->id];
        }

        $evento = Evento::where('bloquea_disponibilidad', true)->get()->first(
            fn (Evento $e) => $inicio->lt($e->fecha_fin) && $fin->gt($e->fecha_inicio)
        );
        if ($evento) {
            return ['tipo' => 'evento', 'id' => $evento->id];
        }

        $festivo = Festivo::where('habilitado', false)->get()->first(
            fn (Festivo $f) => $inicio->lt($f->fecha->copy()->endOfDay())
                && $fin->gt($f->fecha->copy()->startOfDay())
        );
        if ($festivo) {
            return ['tipo' => 'festivo', 'id' => $festivo->id];
        }

        return null;
    }
}
