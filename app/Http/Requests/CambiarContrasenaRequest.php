<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CambiarContrasenaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'contrasena_actual' => ['required', 'string', 'current_password'],
            // SPEC §14: mínimo 8 caracteres.
            'contrasena_nueva' => ['required', 'string', 'min:8', 'max:255', 'confirmed', 'different:contrasena_actual'],
        ];
    }

    public function attributes(): array
    {
        return [
            'contrasena_actual' => 'contraseña actual',
            'contrasena_nueva' => 'nueva contraseña',
        ];
    }

    public function messages(): array
    {
        return [
            'contrasena_actual.current_password' => 'La contraseña actual no es correcta.',
            'contrasena_nueva.different' => 'La nueva contraseña debe ser distinta de la actual.',
        ];
    }
}
