<?php

namespace App\Services;

use App\Models\Cita;
use App\Models\Festivo;
use App\Support\Festivos;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class FestivoService
{
    public function ventanaDesde(): Carbon
    {
        return Carbon::today();
    }

    public function ventanaHasta(): Carbon
    {
        return $this->ventanaDesde()->copy()->addYear();
    }

    private function fechasVigentes(): array
    {
        return collect(Festivos::entreFechas($this->ventanaDesde(), $this->ventanaHasta()))
            ->map(fn ($f) => $f['fecha']->toDateString())
            ->all();
    }

    private function tieneCitasActivas(Carbon $dia): bool
    {
        $inicio = $dia->copy()->startOfDay();
        $fin = $dia->copy()->endOfDay();

        return Cita::query()
            ->whereIn('estado', ['pendiente', 'confirmada'])
            ->where('fecha_inicio', '<', $fin)
            ->where('fecha_fin', '>', $inicio)
            ->exists();
    }

    /** Festivos guardados en la ventana cuya fecha ya no está en la tabla de reglas vigente. */
    private function huerfanos(): Collection
    {
        $vigentes = $this->fechasVigentes();

        return Festivo::query()
            ->whereBetween('fecha', [$this->ventanaDesde()->toDateString(), $this->ventanaHasta()->toDateString()])
            ->get()
            ->reject(fn (Festivo $f) => in_array($f->fecha->toDateString(), $vigentes, true))
            ->values();
    }

    /**
     * Genera (o actualiza el nombre de) los festivos de la ventana hoy..+1 año y
     * limpia los que ya no estén en la tabla de reglas, salvo que la psicóloga los
     * tenga habilitados o tengan citas activas ese día (ver specs/disponibilidad.md §2).
     *
     * @return array{creados: int, actualizados: int, borrados: int, conservados: int}
     */
    public function generar(): array
    {
        $creados = 0;
        $actualizados = 0;

        foreach (Festivos::entreFechas($this->ventanaDesde(), $this->ventanaHasta()) as $regla) {
            $festivo = Festivo::firstOrNew(['fecha' => $regla['fecha']->toDateString()]);
            $existia = $festivo->exists;
            $festivo->nombre = $regla['nombre'];
            $festivo->save();
            $existia ? $actualizados++ : $creados++;
        }

        $borrados = 0;
        $conservados = 0;

        foreach ($this->huerfanos() as $huerfano) {
            if (!$huerfano->habilitado && !$this->tieneCitasActivas($huerfano->fecha)) {
                $huerfano->delete();
                $borrados++;
            } else {
                $conservados++;
            }
        }

        return compact('creados', 'actualizados', 'borrados', 'conservados');
    }

    /** Festivos que la ley ya no contempla pero se conservaron (interruptor encendido o con citas). */
    public function conservadosPeseALeyObsoleta(): Collection
    {
        return $this->huerfanos()->filter(
            fn (Festivo $f) => $f->habilitado || $this->tieneCitasActivas($f->fecha)
        )->values();
    }
}
