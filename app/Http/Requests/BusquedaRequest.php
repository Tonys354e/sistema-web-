<?php

namespace App\Http\Requests;

use App\Enums\EstadoDocumento;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class BusquedaRequest extends FormRequest
{
    /** Con filtros no válidos se vuelve a la búsqueda sin filtros, mostrando el error. */
    protected $redirectRoute = 'busqueda.index';

    public function authorize(): bool
    {
        return true;   // la ruta ya exige el rol
    }

    public function rules(): array
    {
        return [
            'numero' => ['nullable', 'string', 'max:60'],
            'remitente' => ['nullable', 'string', 'max:150'],
            'asunto' => ['nullable', 'string', 'max:255'],
            'trabajador' => ['nullable', 'string', 'max:160'],
            'id_proyecto' => ['nullable', 'integer'],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', Rule::when($this->filled('desde'), 'after_or_equal:desde')],
            'estado' => ['nullable', Rule::enum(EstadoDocumento::class)],
        ];
    }

    public function messages(): array
    {
        return ['hasta.after_or_equal' => 'La fecha «Hasta» no puede ser anterior a «Desde».'];
    }
}
