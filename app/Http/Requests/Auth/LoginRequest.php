<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nombre_usuario' => ['required', 'string', 'max:40'],
            'contrasena' => ['required', 'string'],
        ];
    }

    public function attributes(): array
    {
        return [
            'nombre_usuario' => 'usuario',
            'contrasena' => 'contraseña',
        ];
    }
}
