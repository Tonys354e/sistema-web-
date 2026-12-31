<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Datos del documento al registrar (POST, con PDF opcional) o corregir (PUT, sin PDF). CU-02.
 */
class DocumentoRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la autorización la hace la ruta / DocumentoPolicy
    }

    protected function prepareForValidation(): void
    {
        $this->merge(array_map(
            fn ($valor) => is_string($valor) ? trim($valor) : $valor,
            $this->only(['numero_documento', 'remitente', 'asunto', 'dirigido_a']),
        ));
    }

    public function rules(): array
    {
        $reglas = [
            'fecha_recepcion' => ['required', 'date', 'before_or_equal:today'],
            'id_tipo' => ['required', 'integer', Rule::exists('tipo_documento', 'id_tipo')],
            'numero_documento' => ['nullable', 'string', 'max:60'],
            'remitente' => ['required', 'string', 'max:150'],
            'asunto' => ['required', 'string', 'max:255'],
            'dirigido_a' => ['nullable', 'string', 'max:150'],
            'id_proyecto' => ['nullable', 'integer', Rule::exists('proyecto', 'id_proyecto')],
        ];

        if ($this->isMethod('post')) {
            $reglas['pdf'] = ['nullable', 'file', 'mimes:pdf', 'max:10240'];
        }

        return $reglas;
    }

    public function attributes(): array
    {
        return [
            'fecha_recepcion' => 'fecha de recepción',
            'id_tipo' => 'tipo de documento',
            'numero_documento' => 'N.º del documento',
            'dirigido_a' => 'dirigido a',
            'id_proyecto' => 'proyecto',
            'pdf' => 'PDF',
        ];
    }

    public function messages(): array
    {
        return [
            'fecha_recepcion.before_or_equal' => 'La fecha de recepción no puede ser posterior a hoy.',
            'pdf.mimes' => 'El archivo debe ser un PDF.',
            'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
            'pdf.uploaded' => 'El PDF no se pudo subir. Verifique que pese menos de 10 MB.',
        ];
    }
}
