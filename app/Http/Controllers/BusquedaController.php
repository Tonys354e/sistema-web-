<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDocumento;
use App\Http\Requests\BusquedaRequest;
use App\Models\Proyecto;
use App\Services\BusquedaService;
use Illuminate\View\View;

/**
 * CU-07 — Búsqueda. La ruta excluye al Administrador TI; BusquedaService aplica la visibilidad.
 */
class BusquedaController extends Controller
{
    public function index(BusquedaRequest $request, BusquedaService $busqueda): View
    {
        return view('busqueda.index', [
            'documentos' => $busqueda->buscar($request->validated(), $request->user()),
            'proyectos' => Proyecto::query()->orderBy('nombre')->pluck('nombre', 'id_proyecto'),
            'estados' => EstadoDocumento::cases(),
        ]);
    }
}
