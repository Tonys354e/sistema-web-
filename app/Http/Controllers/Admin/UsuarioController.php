<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CambiarEstadoRequest;
use App\Http\Requests\Admin\RestablecerContrasenaRequest;
use App\Http\Requests\Admin\UsuarioRequest;
use App\Models\Rol;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * CU-08 — Cuentas de usuario. Sin eliminar (RN-10): solo activar/desactivar.
 * Los 4 roles son fijos y de solo lectura (SPEC §5.1 [Decisión]).
 */
class UsuarioController extends Controller
{
    public function index(Request $request): View
    {
        $usuarios = Usuario::query()
            ->with(['trabajador.area', 'rol'])
            ->when($request->filled('q'), function (Builder $q) use ($request) {
                $texto = '%'.$request->string('q')->trim().'%';
                $q->where(fn (Builder $w) => $w
                    ->where('nombre_usuario', 'like', $texto)
                    ->orWhereHas('trabajador', fn (Builder $t) => $t->where('nombres', 'like', $texto)->orWhere('apellidos', 'like', $texto)));
            })
            ->when($request->filled('id_rol'), fn (Builder $q) => $q->where('id_rol', $request->integer('id_rol')))
            ->when($request->filled('estado'), fn (Builder $q) => $q->where('estado', $request->string('estado')))
            ->orderBy('nombre_usuario')
            ->paginate(20)
            ->withQueryString();

        $roles = Rol::query()->withCount('usuarios')->orderBy('id_rol')->get();

        return view('admin.usuarios.index', compact('usuarios', 'roles'));
    }

    public function create(): View
    {
        $trabajadores = Trabajador::query()->activos()->doesntHave('usuario')->with('area')
            ->orderBy('apellidos')->orderBy('nombres')->get();

        return view('admin.usuarios.create', [
            'trabajadores' => $trabajadores,
            'roles' => Rol::query()->orderBy('id_rol')->get(),
        ]);
    }

    public function store(UsuarioRequest $request): RedirectResponse
    {
        $usuario = Usuario::query()->create([
            'id_trabajador' => $request->validated('id_trabajador'),
            'id_rol' => $request->validated('id_rol'),
            'nombre_usuario' => $request->validated('nombre_usuario'),
            'contrasena_hash' => $request->validated('contrasena'),   // el cast «hashed» aplica bcrypt
            'estado' => 'Activo',
            'debe_cambiar_contrasena' => true,
        ]);

        return redirect()->route('admin.usuarios.index')
            ->with('exito', "Cuenta «{$usuario->nombre_usuario}» creada. Entregue la contraseña inicial al trabajador; deberá cambiarla al ingresar.");
    }

    public function edit(Usuario $usuario): View
    {
        $usuario->load(['trabajador.area', 'rol']);

        return view('admin.usuarios.edit', [
            'usuario' => $usuario,
            'roles' => Rol::query()->orderBy('id_rol')->get(),
        ]);
    }

    public function update(UsuarioRequest $request, Usuario $usuario): RedirectResponse
    {
        if ($usuario->is($request->user()) && (int) $request->validated('id_rol') !== $usuario->id_rol) {
            return back()->withInput()->with('error', 'No puede cambiar el rol de su propia cuenta.');
        }

        $usuario->update($request->safe()->only(['nombre_usuario', 'id_rol']));

        return redirect()->route('admin.usuarios.index')->with('exito', "Cuenta «{$usuario->nombre_usuario}» actualizada.");
    }

    /** Activar o desactivar. RN-15: no se desactiva la cuenta de quien es Principal de documentos «Derivado». */
    public function estado(CambiarEstadoRequest $request, Usuario $usuario): RedirectResponse
    {
        $estado = $request->validated('estado');

        if ($estado === 'Inactivo') {
            if ($usuario->is($request->user())) {
                return back()->with('error', 'No puede desactivar su propia cuenta.');
            }

            $pendientes = $usuario->trabajador->documentosPendientesComoPrincipal();

            if ($pendientes->isNotEmpty()) {
                return back()
                    ->with('error', "No se puede desactivar la cuenta «{$usuario->nombre_usuario}».")
                    ->with('pendientes', $pendientes->map->only(['codigo_registro', 'asunto'])->all());
            }
        }

        $usuario->update(['estado' => $estado]);

        return back()->with('exito', "Cuenta «{$usuario->nombre_usuario}»: estado cambiado a «{$estado}».");
    }

    /** Restablecer contraseña: la fija el Admin TI y obliga a cambiarla en el siguiente ingreso (CU-08). */
    public function contrasena(RestablecerContrasenaRequest $request, Usuario $usuario): RedirectResponse
    {
        $usuario->update([
            'contrasena_hash' => $request->validated('contrasena'),
            'debe_cambiar_contrasena' => true,
        ]);

        return redirect()->route('admin.usuarios.index')
            ->with('exito', "Contraseña de «{$usuario->nombre_usuario}» restablecida. Deberá cambiarla al ingresar.");
    }
}
