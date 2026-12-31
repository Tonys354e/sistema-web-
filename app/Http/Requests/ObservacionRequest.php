<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObservacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Mesa de Partes
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(['Observado', 'Rechazado'])],
            'id_tipo' => ['required', 'integer', Rule::exists('tipo_documento', 'id_tipo')],
            'remitente' => ['required', 'string', 'max:150'],
            'asunto' => ['nullable', 'string', 'max:255'],
            'motivo' => ['required', 'string', 'max:5000'],
        ];
    }

    public function attributes(): array
    {
        return [
            'tipo' => 'resultado (observado o rechazado)',
            'id_tipo' => 'tipo de documento',
        ];
    }
}
