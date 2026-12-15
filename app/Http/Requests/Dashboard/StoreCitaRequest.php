<?php

namespace App\Http\Requests\Dashboard;

use App\Rules\NoBloqueoAgenda;
use App\Rules\NoOverlap;
use App\Services\CitaService;
use App\Support\PaisesTelefono;
use App\Support\PhoneHelper;
use Carbon\Carbon;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCitaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $duracion = app(CitaService::class)->duracionPorModalidad($this->input('modalidad'));
        $fechaInicio = $this->input('fecha_inicio');
        $fechaFin = null;

        if ($fechaInicio) {
            try {
                $fechaFin = Carbon::parse($fechaInicio)->addMinutes($duracion)->format('Y-m-d H:i:s');
            } catch (\Throwable) {
                $fechaFin = null;
            }
        }

        $telefonoProvisional = $this->input('telefono_provisional');
        if (!$this->filled('paciente_id') && $this->filled('prefijo_provisional')) {
            $telefonoProvisional = PhoneHelper::combinarPrefijo($this->input('prefijo_provisional'), $telefonoProvisional);
        } else {
            $telefonoProvisional = PhoneHelper::soloDigitos($telefonoProvisional);
        }

        $this->merge([
            'telefono_provisional' => $telefonoProvisional,
            'fecha_fin' => $fechaFin,
        ]);
    }

    public function rules(): array
    {
        return [
            'nombre_provisional' => ['required', 'string', 'max:150'],
            'prefijo_provisional' => ['nullable', 'required_without:paciente_id', Rule::in(array_keys(PaisesTelefono::opciones()))],
            'telefono_provisional' => ['required', 'string', 'max:30'],
            'email_provisional' => ['nullable', 'email', 'max:150'],
            'modalidad' => ['required', Rule::in(['online', 'presencial'])],
            'fecha_inicio' => ['required', 'date'],
            'fecha_fin' => ['required', 'date', 'after:fecha_inicio', new NoOverlap(), new NoBloqueoAgenda()],
            'motivo' => ['nullable', 'string', 'max:1000'],
            'estado' => ['nullable', Rule::in(['pendiente', 'confirmada', 'realizada', 'no_asistio'])],
            'notas_internas' => ['nullable', 'string', 'max:5000'],
            'paciente_id' => ['nullable', 'integer', 'exists:pacientes,id'],
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_provisional.required' => 'El nombre del paciente es obligatorio.',
            'nombre_provisional.max' => 'El nombre no puede superar los 150 caracteres.',
            'prefijo_provisional.required_without' => 'Selecciona el prefijo del país del paciente.',
            'telefono_provisional.required' => 'El teléfono es obligatorio.',
            'telefono_provisional.max' => 'El teléfono no puede superar los 30 caracteres.',
            'email_provisional.email' => 'El email no tiene un formato válido.',
            'email_provisional.max' => 'El email no puede superar los 150 caracteres.',
            'fecha_inicio.required' => 'Indica fecha y hora de la cita.',
            'fecha_fin.after' => 'La hora de fin debe ser posterior a la de inicio.',
            'modalidad.required' => 'Selecciona la modalidad de la cita.',
            'modalidad.in' => 'Modalidad no válida.',
            'motivo.max' => 'El motivo de la consulta no puede superar los 1000 caracteres.',
            'notas_internas.max' => 'Las notas internas no pueden superar los 5000 caracteres.',
        ];
    }
}
