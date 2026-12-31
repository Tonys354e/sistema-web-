<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class RestablecerContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        return [
            'contrasena' => ['required', 'string', 'min:8', 'max:255', 'confirmed'],
        ];
    }

    public function attributes(): array
    {
        return ['contrasena' => 'contraseña temporal'];
    }
}
