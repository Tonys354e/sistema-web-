<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mientras debe_cambiar_contrasena = 1, el usuario solo puede ir a /perfil/contrasena
 * o cerrar sesión (SPEC §10 CU-01 [Decisión], §11.1.1).
 */
class CambioContrasenaMiddleware
{
    private const RUTAS_PERMITIDAS = ['perfil.contrasena', 'perfil.contrasena.actualizar', 'logout'];

    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario?->debe_cambiar_contrasena && ! $request->routeIs(...self::RUTAS_PERMITIDAS)) {
            return redirect()->route('perfil.contrasena')
                ->with('aviso', 'Debe cambiar su contraseña antes de continuar.');
        }

        return $next($request);
    }
}
