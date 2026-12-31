<?php

namespace App\Http\Requests;

use App\Models\Trabajador;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DerivacionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Secretaría General
    }

    public function rules(): array
    {
        return [
            'proveido' => ['required', 'string', 'max:5000'],
            'id_principal' => ['bail', 'required', 'integer', function (string $atributo, mixed $valor, Closure $fallar) {
                // RN-11: trabajador activo con cuenta activa.
                if (Trabajador::query()->activos()->conCuentaActiva()->whereKey($valor)->doesntExist()) {
                    $fallar('El Responsable Principal debe ser un trabajador activo con cuenta activa.');
                }
            }],
            'informativos' => ['nullable', 'array'],
            'informativos.*' => [
                'integer',
                'distinct',
                'different:id_principal',
                Rule::exists('trabajador', 'id_trabajador')->where('estado', 'Activo'),
            ],
        ];
    }

    public function attributes(): array
    {
        return [
            'proveido' => 'proveído',
            'id_principal' => 'Responsable Principal',
            'informativos.*' => 'destinatario informativo',
        ];
    }

    public function messages(): array
    {
        return [
            'proveido.required' => 'Escriba el proveído.',
            'id_principal.required' => 'Elija un Responsable Principal.',
            'informativos.*.different' => 'El Responsable Principal no puede ser también Destinatario Informativo.',
            'informativos.*.exists' => 'Alguno de los destinatarios informativos ya no está activo.',
        ];
    }
}
