<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CambiarEstadoRequest;
use App\Http\Requests\Admin\TrabajadorRequest;
use App\Models\Area;
use App\Models\Proyecto;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * CU-09 — Trabajadores (con área, cargo, correo y proyectos). Sin eliminar (RN-10).
 */
class TrabajadorController extends Controller
{
    public function index(Request $request): View
    {
        $trabajadores = Trabajador::query()
            ->with(['area', 'usuario'])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $texto = '%'.$request->string('q')->trim().'%';
                $q->where(fn (Builder $w) => $w->where('nombres', 'like', $texto)->orWhere('apellidos', 'like', $texto));
            })
            ->when($request->filled('id_area'), fn (Builder $q) => $q->where('id_area', $request->integer('id_area')))
            ->when($request->filled('estado'), fn (Builder $q) => $q->where('estado', $request->string('estado')))
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(20)
            ->withQueryString();

        $areas = Area::query()->orderBy('nombre')->pluck('nombre', 'id_area');

        return view('admin.trabajadores.index', compact('trabajadores', 'areas'));
    }

    public function create(): View
    {
        return $this->formulario(new Trabajador(['estado' => 'Activo']));
    }

    public function store(TrabajadorRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request) {
            $trabajador = Trabajador::query()->create($request->safe()->except('proyectos'));
            $trabajador->asignarProyectos($request->input('proyectos', []));
        });

        return redirect()->route('admin.trabajadores.index')->with('exito', 'Trabajador registrado.');
    }

    public function edit(Trabajador $trabajador): View
    {
        return $this->formulario($trabajador);
    }

    public function update(TrabajadorRequest $request, Trabajador $trabajador): RedirectResponse
    {
        DB::transaction(function () use ($request, $trabajador) {
            $trabajador->update($request->safe()->except('proyectos'));
            $trabajador->asignarProyectos($request->input('proyectos', []));
        });

        return redirect()->route('admin.trabajadores.index')->with('exito', 'Trabajador actualizado.');
    }

    /** Activar o desactivar. RN-15: no se desactiva a quien es Principal de documentos «Derivado». */
    public function estado(CambiarEstadoRequest $request, Trabajador $trabajador): RedirectResponse
    {
        $estado = $request->validated('estado');

        if ($estado === 'Inactivo') {
            $pendientes = $trabajador->documentosPendientesComoPrincipal();

            if ($pendientes->isNotEmpty()) {
                return back()
                    ->with('error', "No se puede desactivar a {$trabajador->nombreCompleto()}.")
                    ->with('pendientes', $pendientes->map->only(['codigo_registro', 'asunto'])->all());
            }
        }

        $trabajador->update(['estado' => $estado]);

        return back()->with('exito', "{$trabajador->nombreCompleto()}: estado cambiado a «{$estado}».");
    }

    private function formulario(Trabajador $trabajador): View
    {
        return view('admin.trabajadores.form', [
            'trabajador' => $trabajador,
            'areas' => Area::query()->activas()->orderBy('nombre')->get(['id_area', 'nombre', 'ubicacion']),
            'proyectos' => Proyecto::query()->orderBy('nombre')->get(['id_proyecto', 'nombre', 'estado']),
            'asignados' => $trabajador->exists ? $trabajador->proyectos()->pluck('proyecto.id_proyecto')->all() : [],
        ]);
    }
}
