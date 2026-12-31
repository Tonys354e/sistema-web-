<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Crear (POST) o modificar (PUT) una cuenta. Al modificar no se cambian trabajador ni contraseña.
 */
class UsuarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        $usuario = $this->route('usuario');

        $reglas = [
            'nombre_usuario' => [
                'required', 'string', 'min:3', 'max:40', 'regex:/^[A-Za-z0-9._-]+$/',
                Rule::unique('usuario', 'nombre_usuario')->ignore($usuario, 'id_usuario'),
            ],
            'id_rol' => ['required', 'integer', Rule::exists('rol', 'id_rol')],
        ];

        if (! $usuario) {
            $reglas['id_trabajador'] = [
                'required', 'integer',
                Rule::exists('trabajador', 'id_trabajador')->where('estado', 'Activo'),
                Rule::unique('usuario', 'id_trabajador'),
            ];
            $reglas['contrasena'] = ['required', 'string', 'min:8', 'max:255', 'confirmed'];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        return [
            'nombre_usuario' => 'nombre de usuario',
            'id_rol' => 'rol',
            'id_trabajador' => 'trabajador',
            'contrasena' => 'contraseña inicial',
        ];
    }

    public function messages(): array
    {
        return [
            'nombre_usuario.unique' => 'Ese nombre de usuario ya está en uso. Elija otro.',
            'nombre_usuario.regex' => 'El nombre de usuario solo puede tener letras sin tilde, números, punto, guion y guion bajo.',
            'id_trabajador.unique' => 'Ese trabajador ya tiene una cuenta.',
            'id_trabajador.exists' => 'Elija un trabajador activo.',
        ];
    }
}
