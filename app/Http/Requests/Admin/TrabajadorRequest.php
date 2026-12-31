<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TrabajadorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        return [
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'cargo' => ['nullable', 'string', 'max:80'],
            'id_area' => ['required', 'integer', Rule::exists('area', 'id_area')->where('estado', 'Activo')],
            'correo' => ['nullable', 'email', 'max:120'],
            'proyectos' => ['nullable', 'array'],
            'proyectos.*' => ['integer', Rule::exists('proyecto', 'id_proyecto')],
        ];
    }

    public function attributes(): array
    {
        return [
            'id_area' => 'área',
            'correo' => 'correo electrónico',
            'proyectos.*' => 'proyecto',
        ];
    }
}
