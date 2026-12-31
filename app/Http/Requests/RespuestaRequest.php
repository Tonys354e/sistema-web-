<?php

namespace App\Http\Requests;

use App\Models\Respuesta;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RespuestaRequest extends FormRequest
{
    /** Se autoriza antes de validar: quien no es el Principal recibe 403, no errores del formulario. */
    public function authorize(): bool
    {
        return $this->user()->can('responder', $this->route('documento'));
    }

    public function rules(): array
    {
        return [
            'tipo' => ['required', Rule::in(Respuesta::TIPOS)],
            'numero' => ['nullable', 'string', 'max:60'],
            'fecha' => ['required', 'date', 'before_or_equal:today'],
            'destinatario' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'pdf_respuesta' => ['nullable', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function attributes(): array
    {
        return ['numero' => 'número', 'descripcion' => 'descripción', 'pdf_respuesta' => 'PDF'];
    }

    public function messages(): array
    {
        return [
            'fecha.before_or_equal' => 'La fecha de la respuesta no puede ser posterior a hoy.',
            'pdf_respuesta.mimes' => 'El archivo debe ser un PDF.',
            'pdf_respuesta.max' => 'El PDF no puede pesar más de 10 MB.',
            'pdf_respuesta.uploaded' => 'El PDF no se pudo subir. Verifique que pese menos de 10 MB.',
        ];
    }
}
