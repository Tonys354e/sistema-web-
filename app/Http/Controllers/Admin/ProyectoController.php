<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AsignarTrabajadoresRequest;
use App\Http\Requests\Admin\ProyectoRequest;
use App\Models\Proyecto;
use App\Models\Trabajador;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CU-09 — Proyectos aprobados y asignación de trabajadores (RF-04). Sin eliminar (RN-10).
 *
 * TODO(SPEC): ¿se puede quitar a un trabajador de un proyecto? Hoy solo se agregan asignaciones,
 * porque quitar una implicaría borrar físicamente la fila de trabajador_proyecto (RN-10 [Decisión]).
 */
class ProyectoController extends Controller
{
    public function index(): View
    {
        $proyectos = Proyecto::query()->withCount('trabajadores')->orderBy('nombre')->paginate(20);

        return view('admin.proyectos.index', compact('proyectos'));
    }

    public function create(): View
    {
        return view('admin.proyectos.form', ['proyecto' => new Proyecto(['estado' => 'En ejecución'])]);
    }

    public function store(ProyectoRequest $request): RedirectResponse
    {
        $proyecto = Proyecto::query()->create($request->validated());

        return redirect()->route('admin.proyectos.show', $proyecto)->with('exito', 'Proyecto registrado. Ahora puede asignarle trabajadores.');
    }

    public function show(Proyecto $proyecto): View
    {
        $asignados = $proyecto->trabajadores()->with('area')->orderBy('apellidos')->get();

        $disponibles = Trabajador::query()->activos()->with('area')
            ->whereNotIn('id_trabajador', $asignados->pluck('id_trabajador'))
            ->orderBy('apellidos')->orderBy('nombres')
            ->get();

        return view('admin.proyectos.show', compact('proyecto', 'asignados', 'disponibles'));
    }

    public function edit(Proyecto $proyecto): View
    {
        return view('admin.proyectos.form', compact('proyecto'));
    }

    public function update(ProyectoRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $proyecto->update($request->validated());

        return redirect()->route('admin.proyectos.show', $proyecto)->with('exito', 'Proyecto actualizado.');
    }

    public function asignar(AsignarTrabajadoresRequest $request, Proyecto $proyecto): RedirectResponse
    {
        $proyecto->asignarTrabajadores($request->validated('trabajadores'));

        return redirect()->route('admin.proyectos.show', $proyecto)->with('exito', 'Trabajadores asignados al proyecto.');
    }
}
