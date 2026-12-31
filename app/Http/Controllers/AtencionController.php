<?php

namespace App\Http\Controllers;

use App\Models\Documento;
use App\Services\AtencionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

/**
 * CU-05 — Marcar como atendido (solo el Responsable Principal, según DocumentoPolicy).
 */
class AtencionController extends Controller
{
    public function update(Request $request, Documento $documento, AtencionService $atencion): RedirectResponse
    {
        Gate::authorize('atender', $documento);

        $datos = $request->validate(['comentario' => ['nullable', 'string', 'max:1000']]);

        $atencion->marcarAtendido($documento, $datos['comentario'] ?? null, $request->user());

        return redirect()->route('documentos.show', $documento)
            ->with('exito', "Documento {$documento->codigo_registro} atendido. El trámite quedó cerrado.");
    }
}
