<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AreaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        return [
            'nombre' => ['required', 'string', 'max:80', Rule::unique('area', 'nombre')->ignore($this->route('area'), 'id_area')],
            'ubicacion' => ['required', 'string', 'max:60'],
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }

    public function attributes(): array
    {
        return ['ubicacion' => 'ubicación'];
    }
}
