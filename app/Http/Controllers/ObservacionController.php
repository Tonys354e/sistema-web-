<?php

namespace App\Http\Controllers;

use App\Http\Requests\ObservacionRequest;
use App\Models\ObservacionIngreso;
use App\Models\TipoDocumento;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CU-02 alterno 1a — Observaciones y rechazos de ingreso (RN-01, R8).
 * No son documentos: no tienen número, no consumen correlativo y no tienen flujo.
 * Registra: Mesa de Partes. Consulta: Mesa de Partes y Secretaría General.
 */
class ObservacionController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate([
            'tipo' => ['nullable', 'in:Observado,Rechazado'],
            'desde' => ['nullable', 'date'],
            'hasta' => ['nullable', 'date', 'after_or_equal:desde'],
        ]);

        $observaciones = ObservacionIngreso::query()
            ->with(['tipoDocumento', 'usuario.trabajador'])
            ->when($request->filled('tipo'), fn (Builder $q) => $q->where('tipo', $request->string('tipo')))
            ->when($request->filled('desde'), fn (Builder $q) => $q->whereDate('fecha', '>=', $request->date('desde')))
            ->when($request->filled('hasta'), fn (Builder $q) => $q->whereDate('fecha', '<=', $request->date('hasta')))
            ->orderByDesc('fecha')
            ->orderByDesc('id_observacion')
            ->paginate(20)
            ->withQueryString();

        return view('observaciones.index', compact('observaciones'));
    }

    /** Puede llegar desde «Registrar observación» del formulario de registro, con tipo, remitente y asunto ya escritos. */
    public function create(Request $request): View
    {
        return view('observaciones.create', [
            'tipos' => TipoDocumento::query()->orderBy('id_tipo')->pluck('nombre', 'id_tipo'),
            'previo' => $request->only(['id_tipo', 'remitente', 'asunto']),
        ]);
    }

    public function store(ObservacionRequest $request): RedirectResponse
    {
        $observacion = ObservacionIngreso::query()->create($request->validated() + [
            'id_usuario' => $request->user()->id_usuario,
            'fecha' => now(),
        ]);

        return redirect()->route('observaciones.index')->with('exito', sprintf(
            'Constancia registrada: documento %s el %s. Comunique el motivo al remitente.',
            mb_strtolower($observacion->tipo),
            $observacion->fecha->format('d/m/Y H:i'),
        ));
    }
}
