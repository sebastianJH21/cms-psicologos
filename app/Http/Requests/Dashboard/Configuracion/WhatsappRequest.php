<?php

namespace App\Http\Requests\Dashboard\Configuracion;

use App\Services\WhatsappService;
use Closure;
use Illuminate\Foundation\Http\FormRequest;

class WhatsappRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'plantilla_confirmacion' => ['required', 'string', 'max:1000', $this->soloVariablesConocidas(WhatsappService::VARIABLES)],
            'plantilla_recordatorio_pago' => ['required', 'string', 'max:1000'],
            'plantilla_reprogramar' => ['required', 'string', 'max:1000', $this->soloVariablesConocidas(WhatsappService::VARIABLES_REPROGRAMAR)],
        ];
    }

    private function soloVariablesConocidas(array $variablesConocidas): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail) use ($variablesConocidas): void {
            preg_match_all('/\{[a-zA-Z_]+\}/', (string) $value, $coincidencias);
            $desconocidas = array_diff(array_unique($coincidencias[0]), array_keys($variablesConocidas));

            if ($desconocidas !== []) {
                $fail('La plantilla usa variables no permitidas: ' . implode(', ', $desconocidas) . '.');
            }
        };
    }

    public function messages(): array
    {
        return [
            'plantilla_confirmacion.required' => 'La plantilla no puede estar vacía.',
            'plantilla_confirmacion.max' => 'La plantilla es demasiado larga (máximo 1000 caracteres).',
            'plantilla_recordatorio_pago.required' => 'La plantilla de recordatorio de pago no puede estar vacía.',
            'plantilla_recordatorio_pago.max' => 'La plantilla es demasiado larga (máximo 1000 caracteres).',
            'plantilla_reprogramar.required' => 'La plantilla de reprogramación no puede estar vacía.',
            'plantilla_reprogramar.max' => 'La plantilla es demasiado larga (máximo 1000 caracteres).',
        ];
    }
}
