<?php

namespace App\Http\Controllers;

use App\Http\Requests\CambiarContrasenaRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

/**
 * Cambio de contraseña del propio usuario (SPEC §10 CU-01 [Decisión], §15 /perfil/contrasena).
 */
class PerfilController extends Controller
{
    public function edit(): View
    {
        return view('perfil.contrasena');
    }

    public function update(CambiarContrasenaRequest $request): RedirectResponse
    {
        $usuario = $request->user();

        $usuario->forceFill([
            'contrasena_hash' => $request->input('contrasena_nueva'),   // el cast «hashed» aplica bcrypt
            'debe_cambiar_contrasena' => false,
        ])->save();

        $request->session()->regenerate();

        return redirect()->route('inicio')->with('exito', 'Su contraseña se cambió correctamente.');
    }
}
