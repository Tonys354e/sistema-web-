<?php

namespace App\Http\Controllers;

use App\Http\Requests\RespuestaRequest;
use App\Models\Documento;
use App\Services\RespuestaService;
use Illuminate\Http\RedirectResponse;

/**
 * CU-06 — Respuestas del Responsable Principal mientras el documento está «Derivado» (RN-13).
 */
class RespuestaController extends Controller
{
    public function store(RespuestaRequest $request, Documento $documento, RespuestaService $respuestas): RedirectResponse
    {
        $respuestas->registrar($documento, $request->safe()->except('pdf_respuesta'), $request->file('pdf_respuesta'), $request->user());

        return redirect()->route('documentos.show', $documento)
            ->with('exito', 'Respuesta registrada. El documento sigue «Derivado» hasta que lo marque como atendido.');
    }
}
