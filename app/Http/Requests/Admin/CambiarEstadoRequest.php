<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CambiarEstadoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        return [
            'estado' => ['required', Rule::in(['Activo', 'Inactivo'])],
        ];
    }
}
