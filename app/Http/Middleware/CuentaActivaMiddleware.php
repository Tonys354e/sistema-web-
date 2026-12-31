<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Si la cuenta o el trabajador se desactivan con la sesión abierta, la sesión se cierra
 * en la siguiente petición (CU-01 4b, CP-17: un usuario desactivado no puede ingresar).
 */
class CuentaActivaMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = $request->user();

        if ($usuario && ! $usuario->estaActivo()) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->withErrors(['nombre_usuario' => 'Su cuenta está desactivada. Comuníquese con el Administrador TI.']);
        }

        return $next($request);
    }
}
