<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDocumento;
use App\Http\Requests\DerivacionRequest;
use App\Models\Area;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Trabajador;
use App\Services\DerivacionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CU-03 — Secretaría General (la ruta exige el rol).
 */
class DerivacionController extends Controller
{
    public function __construct(private readonly DerivacionService $derivaciones) {}

    /** Bandeja: documentos «Registrado», los más antiguos primero. */
    public function index(): View
    {
        return view('secretaria.bandeja', [
            'documentos' => Documento::query()
                ->with('tipo')
                ->where('estado', EstadoDocumento::Registrado->value)
                ->orderBy('fecha_registro')
                ->orderBy('id_documento')
                ->paginate(20),
            'conteos' => Documento::totalesPorEstado(),
        ]);
    }

    public function derivados(): View
    {
        return view('secretaria.derivados', [
            'documentos' => Documento::query()
                ->select('documento.*')
                ->join('derivacion', 'derivacion.id_documento', '=', 'documento.id_documento')
                ->with('derivacion.principal.trabajador')
                ->orderByDesc('derivacion.fecha_derivacion')
                ->orderByDesc('derivacion.id_derivacion')
                ->paginate(20),
            'conteos' => Documento::totalesPorEstado(),
        ]);
    }

    public function create(Documento $documento): View|RedirectResponse
    {
        if ($documento->estado !== EstadoDocumento::Registrado) {
            return redirect()->route('documentos.show', $documento)
                ->with('error', "El documento {$documento->codigo_registro} ya fue derivado.");
        }

        return view('secretaria.derivar', [
            'documento' => $documento,
            'principales' => Trabajador::query()->activos()->conCuentaActiva()
                ->with(['area', 'proyectos'])->orderBy('apellidos')->orderBy('nombres')->get(),
            'trabajadores' => Trabajador::query()->activos()
                ->with('area')->orderBy('apellidos')->orderBy('nombres')->get(),
            'areas' => Area::query()->orderBy('nombre')->pluck('nombre', 'id_area'),
            'proyectos' => Proyecto::query()->where('estado', 'En ejecución')->orderBy('nombre')->pluck('nombre', 'id_proyecto'),
        ]);
    }

    public function store(DerivacionRequest $request, Documento $documento): RedirectResponse
    {
        $this->derivaciones->derivar(
            $documento,
            $request->validated('proveido'),
            (int) $request->validated('id_principal'),
            $request->validated('informativos') ?? [],
            $request->user(),
        );

        return redirect()->route('secretaria.bandeja')
            ->with('exito', "Documento {$documento->codigo_registro} derivado. Los destinatarios ya lo tienen en su bandeja.");
    }
}
