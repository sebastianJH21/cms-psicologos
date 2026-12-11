<?php

namespace App\Http\Requests\Install;

use App\Support\PaisesTelefono;
use App\Support\PhoneHelper;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DatosPublicosRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function prepareForValidation(): void
    {
        $this->merge([
            'telefono_publico' => PhoneHelper::normalize($this->input('telefono_publico')),
            'prefijo_pais_defecto' => $this->input('prefijo_pais_defecto') ?: PaisesTelefono::PREFIJO_DEFECTO,
        ]);
    }

    public function rules(): array
    {
        return [
            'slogan' => ['nullable', 'string', 'max:200'],
            'telefono_publico' => ['required', 'string', 'min:6', 'max:30'],
            'email_publico' => ['required', 'email:rfc', 'max:150'],
            'numero_colegiado' => ['nullable', 'string', 'max:50'],
            'sobre_mi' => ['nullable', 'string', 'max:5000'],
            'direccion' => ['nullable', 'string', 'max:255'],
            'prefijo_pais_defecto' => ['required', Rule::in(array_keys(PaisesTelefono::opciones()))],
        ];
    }
}
