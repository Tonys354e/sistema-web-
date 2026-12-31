<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class CorrelativoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol Administrador TI
    }

    public function rules(): array
    {
        $anio = (int) now()->format('Y');

        return [
            'anio' => ['required', 'integer', 'between:'.$anio.','.($anio + 1)],
            // El código tiene 4 dígitos: el siguiente número no puede pasar de 9999 (§11).
            'ultimo_numero' => ['required', 'integer', 'min:0', 'max:9998'],
        ];
    }

    public function attributes(): array
    {
        return [
            'anio' => 'año',
            'ultimo_numero' => 'último número del cuaderno',
        ];
    }
}
