<?php

namespace App\Rules;

use App\Services\CitaBloqueoService;
use Carbon\Carbon;
use Closure;
use Illuminate\Contracts\Validation\DataAwareRule;
use Illuminate\Contracts\Validation\ValidationRule;

class NoBloqueoAgenda implements ValidationRule, DataAwareRule
{
    protected array $data = [];

    public function __construct(protected ?Carbon $fechaActualInicio = null, protected ?Carbon $fechaActualFin = null)
    {
    }

    public function setData(array $data): static
    {
        $this->data = $data;
        return $this;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $inicio = $this->data['fecha_inicio'] ?? null;
        $fin = $this->data['fecha_fin'] ?? null;

        if (!$inicio || !$fin) {
            return;
        }

        $inicio = Carbon::parse($inicio);
        $fin = Carbon::parse($fin);

        // Si la cita ya ocupaba exactamente este horario (p. ej. una cita "por
        // reprogramar" que se edita sin cambiar la fecha), no la rechazamos de
        // nuevo: el bloqueo que la cubre ya se gestiona aparte.
        if ($this->fechaActualInicio && $this->fechaActualFin
            && $this->fechaActualInicio->eq($inicio) && $this->fechaActualFin->eq($fin)) {
            return;
        }

        $bloqueo = app(CitaBloqueoService::class)->bloqueoEnRango($inicio, $fin);
        if (!$bloqueo) {
            return;
        }

        $fail(match ($bloqueo['tipo']) {
            'vacaciones' => 'Ese horario cae dentro de un periodo de vacaciones. Elige otro.',
            'festivo' => 'Ese día es festivo y no está habilitado para atender. Elige otro.',
            default => 'Ese horario está bloqueado por un evento de la agenda. Elige otro.',
        });
    }
}
