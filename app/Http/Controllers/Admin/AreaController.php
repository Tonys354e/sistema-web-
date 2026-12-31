<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\AreaRequest;
use App\Models\Area;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * CU-08 — Áreas (nombre, ubicación, estado). Sin eliminar (RN-10).
 */
class AreaController extends Controller
{
    public function index(): View
    {
        $areas = Area::query()->withCount('trabajadores')->orderBy('nombre')->paginate(20);

        return view('admin.areas.index', compact('areas'));
    }

    public function create(): View
    {
        return view('admin.areas.form', ['area' => new Area(['estado' => 'Activo'])]);
    }

    public function store(AreaRequest $request): RedirectResponse
    {
        Area::query()->create($request->validated());

        return redirect()->route('admin.areas.index')->with('exito', 'Área registrada.');
    }

    public function edit(Area $area): View
    {
        return view('admin.areas.form', compact('area'));
    }

    public function update(AreaRequest $request, Area $area): RedirectResponse
    {
        $area->update($request->validated());

        return redirect()->route('admin.areas.index')->with('exito', 'Área actualizada.');
    }
}
