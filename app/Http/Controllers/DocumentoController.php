<?php

namespace App\Http\Controllers;

use App\Enums\EstadoDocumento;
use App\Http\Requests\AdjuntarPdfRequest;
use App\Http\Requests\DocumentoRequest;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\TipoDocumento;
use App\Services\BandejaService;
use App\Services\RegistroDocumentoService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

/**
 * CU-02 (Mesa de Partes) y ficha del documento (todos, según DocumentoPolicy).
 */
class DocumentoController extends Controller
{
    public function __construct(private readonly RegistroDocumentoService $registro) {}

    /** Documentos registrados (todos), más recientes primero. */
    public function index(Request $request): View
    {
        $documentos = Documento::query()
            ->with('tipo')
            ->when($request->filled('estado'), fn (Builder $q) => $q->where('estado', $request->string('estado')))
            ->orderByDesc('anio')
            ->orderByDesc('numero_registro')
            ->paginate(20)
            ->withQueryString();

        return view('documentos.index', [
            'documentos' => $documentos,
            'estados' => EstadoDocumento::cases(),
            'conteos' => Documento::totalesPorEstado(),
        ]);
    }

    public function create(): View
    {
        Gate::authorize('create', Documento::class);

        return view('documentos.create', $this->catalogos() + [
            'siguiente' => $this->registro->siguienteCodigo(),
        ]);
    }

    public function store(DocumentoRequest $request): RedirectResponse
    {
        Gate::authorize('create', Documento::class);

        $documento = $this->registro->registrar(
            $request->safe()->except('pdf'),
            $request->file('pdf'),
            $request->user(),
        );

        return redirect()->route('documentos.confirmacion', $documento);
    }

    /** Pantalla de éxito con el código grande (CU-02 paso 7). */
    public function confirmacion(Documento $documento): View
    {
        Gate::authorize('create', Documento::class);

        return view('documentos.confirmacion', compact('documento'));
    }

    public function show(Request $request, Documento $documento, BandejaService $bandeja): View
    {
        Gate::authorize('view', $documento);

        $bandeja->registrarPrimeraConsulta($documento, $request->user());   // solo tiene efecto para el Principal

        $documento->load(['tipo', 'proyecto', 'usuarioRegistro.trabajador', 'derivacion.usuario.trabajador', 'derivacion.destinatarios.trabajador.area']);
        $puedeVerHistorial = $request->user()->can('viewHistorial', $documento);

        return view('documentos.show', [
            'documento' => $documento,
            'papel' => $documento->derivacion?->destinatarios->firstWhere('id_trabajador', $request->user()->id_trabajador)?->tipo,
            'respuestas' => $puedeVerHistorial ? $documento->respuestas()->with('trabajador')->orderBy('id_respuesta')->get() : null,
            'historial' => $puedeVerHistorial ? $documento->historial()->with('usuario.trabajador', 'usuario.rol')->get() : null,
        ]);
    }

    public function edit(Documento $documento): View
    {
        Gate::authorize('update', $documento);

        $catalogos = $this->catalogos();

        // Si el proyecto del documento ya concluyó, se mantiene como opción para no perderlo al guardar.
        if ($documento->proyecto && ! $catalogos['proyectos']->has($documento->id_proyecto)) {
            $catalogos['proyectos']->put($documento->id_proyecto, $documento->proyecto->nombre);
        }

        return view('documentos.edit', $catalogos + compact('documento'));
    }

    public function update(DocumentoRequest $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('update', $documento);

        $this->registro->corregir($documento, $request->validated(), $request->user());

        return redirect()->route('documentos.show', $documento)->with('exito', 'Datos corregidos. El cambio quedó en el historial.');
    }

    public function adjuntarPdf(AdjuntarPdfRequest $request, Documento $documento): RedirectResponse
    {
        Gate::authorize('adjuntarPdf', $documento);

        $this->registro->adjuntarPdf($documento, $request->file('pdf'), $request->user());

        return redirect()->route('documentos.show', $documento)->with('exito', 'PDF adjuntado.');
    }

    /** @return array{tipos: Collection, proyectos: Collection} */
    private function catalogos(): array
    {
        return [
            'tipos' => TipoDocumento::query()->orderBy('id_tipo')->pluck('nombre', 'id_tipo'),
            'proyectos' => Proyecto::query()->where('estado', 'En ejecución')->orderBy('nombre')->pluck('nombre', 'id_proyecto'),
        ];
    }
}
