<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AdjuntarPdfRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;   // la autorización la hace DocumentoPolicy::adjuntarPdf
    }

    public function rules(): array
    {
        return [
            'pdf' => ['required', 'file', 'mimes:pdf', 'max:10240'],
        ];
    }

    public function messages(): array
    {
        return [
            'pdf.required' => 'Elija el archivo PDF.',
            'pdf.mimes' => 'El archivo debe ser un PDF.',
            'pdf.max' => 'El PDF no puede pesar más de 10 MB.',
            'pdf.uploaded' => 'El PDF no se pudo subir. Verifique que pese menos de 10 MB.',
        ];
    }
}
