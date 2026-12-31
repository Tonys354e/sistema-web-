<?php

namespace App\Http\Middleware;

use App\Enums\RolNombre;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Limita una ruta a uno o más roles de cuenta (SPEC §5.4, §14).
 * Uso: ->middleware(RolMiddleware::para(RolNombre::MesaDePartes, RolNombre::SecretariaGeneral)).
 * Un rol no permitido recibe 403.
 */
class RolMiddleware
{
    public static function para(RolNombre ...$roles): string
    {
        return 'rol:'.implode(',', array_map(fn (RolNombre $rol) => $rol->value, $roles));
    }

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $usuario = $request->user();
        $permitidos = array_map(fn (string $rol) => RolNombre::from($rol), $roles);

        abort_unless($usuario && $usuario->tieneRol(...$permitidos), 403);

        return $next($request);
    }
}
