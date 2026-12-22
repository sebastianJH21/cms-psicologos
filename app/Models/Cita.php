<?php

namespace App\Models;

use App\Support\PhoneHelper;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class Cita extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'paciente_id',
        'nombre_provisional',
        'telefono_provisional',
        'email_provisional',
        'modalidad',
        'fecha_inicio',
        'fecha_fin',
        'motivo',
        'estado',
        'bloqueo_tipo',
        'bloqueo_id',
        'pagado',
        'monto',
        'pagado_at',
        'notas_internas',
        'origen',
        'es_demo',
    ];

    protected $casts = [
        'fecha_inicio' => 'datetime',
        'fecha_fin' => 'datetime',
        'pagado' => 'boolean',
        'monto' => 'decimal:2',
        'pagado_at' => 'datetime',
        'es_demo' => 'boolean',
    ];

    public const ESTADOS_PAGABLES = ['confirmada', 'realizada'];

    public const ESTADOS = [
        'pendiente' => 'Pendiente',
        'confirmada' => 'Confirmada',
        'realizada' => 'Realizada',
        'no_asistio' => 'No asistió',
        'por_reprogramar' => 'Por reprogramar',
        //'cancelada' => 'Cancelada',
    ];

    public const MODALIDADES = [
        'online' => 'Online',
        'presencial' => 'Presencial',
    ];

    public function setTelefonoProvisionalAttribute(?string $value): void
    {
        $this->attributes['telefono_provisional'] = PhoneHelper::soloDigitos($value);
    }

    public function getEstadoLabelAttribute(): string
    {
        return self::ESTADOS[$this->estado] ?? $this->estado;
    }

    public function getModalidadLabelAttribute(): string
    {
        return self::MODALIDADES[$this->modalidad] ?? $this->modalidad;
    }

    public function scopeNoCanceladas($query)
    {
        return $query->where('estado', '!=', 'cancelada');
    }

    public function scopePendientesDePago($query)
    {
        return $query->whereIn('estado', self::ESTADOS_PAGABLES)->where('pagado', false);
    }

    public function getPuedeMarcarsePagadaAttribute(): bool
    {
        return in_array($this->estado, self::ESTADOS_PAGABLES, true);
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class);
    }

    public function getPacienteNombreAttribute(): string
    {
        return $this->paciente?->nombre_completo ?: $this->nombre_provisional;
    }

    public function getPacienteTelefonoAttribute(): ?string
    {
        return $this->paciente?->telefono ?: $this->telefono_provisional;
    }

    /**
     * Un solo botón de WhatsApp por cita, según su estado: ['texto' => ..., 'url' => ...] o null si no corresponde.
     */
    public function getWhatsappAccionAttribute(): ?array
    {
        $texto = match ($this->estado) {
            'por_reprogramar' => 'Escribir para reprogramar',
            'pendiente' => 'Confirmar cita',
            default => null,
        };

        if ($texto === null) {
            return null;
        }

        $url = $this->estado === 'por_reprogramar'
            ? whatsapp_reprogramar_url($this)
            : whatsapp_confirmacion_url($this);

        return $url ? ['texto' => $texto, 'url' => $url] : null;
    }
}
