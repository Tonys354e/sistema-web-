<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AsignarTrabajadoresRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige Administrador TI o Secretaría General
    }

    public function rules(): array
    {
        return [
            'trabajadores' => ['required', 'array', 'min:1'],
            'trabajadores.*' => ['integer', Rule::exists('trabajador', 'id_trabajador')->where('estado', 'Activo')],
        ];
    }

    public function messages(): array
    {
        return [
            'trabajadores.required' => 'Elija al menos un trabajador.',
            'trabajadores.*.exists' => 'Solo se pueden asignar trabajadores activos.',
        ];
    }
}
