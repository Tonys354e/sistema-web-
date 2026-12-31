<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProyectoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige Administrador TI o Secretaría General
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:5000'],
            'fecha_aprobacion' => ['nullable', 'date', 'before_or_equal:today'],
            'estado' => ['required', Rule::in(['En ejecución', 'Concluido'])],
        ];
    }

    public function attributes(): array
    {
        return [
            'descripcion' => 'descripción',
            'fecha_aprobacion' => 'fecha de aprobación',
        ];
    }
}
