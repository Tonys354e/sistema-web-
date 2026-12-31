<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Models\Usuario;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

/**
 * CU-01 Iniciar sesión (SPEC §10, RNF-01).
 */
class LoginController extends Controller
{
    /** RNF-01: 5 intentos fallidos seguidos bloquean 15 minutos. */
    private const MAX_INTENTOS = 5;

    private const SEGUNDOS_BLOQUEO = 900;

    private const MENSAJE_GENERICO = 'Usuario o contraseña incorrectos.';

    public function create(): View
    {
        return view('auth.login');
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        $nombreUsuario = $request->string('nombre_usuario')->trim()->toString();
        $clave = 'login:'.mb_strtolower($nombreUsuario);

        // 4c) Cuenta bloqueada: ni siquiera se verifica la contraseña.
        if (RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)) {
            $this->rechazar($this->mensajeBloqueo($clave));
        }

        $usuario = Usuario::query()->with(['rol', 'trabajador'])->where('nombre_usuario', $nombreUsuario)->first();

        // 4a) Credenciales incorrectas: mensaje genérico (no revela si el usuario existe).
        if (! $usuario || ! Hash::check($request->input('contrasena'), $usuario->contrasena_hash)) {
            RateLimiter::hit($clave, self::SEGUNDOS_BLOQUEO);

            $this->rechazar(RateLimiter::tooManyAttempts($clave, self::MAX_INTENTOS)
                ? $this->mensajeBloqueo($clave)
                : self::MENSAJE_GENERICO);
        }

        // 4b) Cuenta o trabajador desactivados.
        if (! $usuario->estaActivo()) {
            $this->rechazar('Su cuenta está desactivada. Comuníquese con el Administrador TI.');
        }

        RateLimiter::clear($clave);

        Auth::login($usuario);
        $request->session()->regenerate();

        // 5) Se guarda el acceso anterior (para «Nuevo» en la bandeja, §16.4) y se actualiza ultimo_acceso.
        $request->session()->put('acceso_previo', $usuario->ultimo_acceso?->toDateTimeString());
        $usuario->forceFill(['ultimo_acceso' => now()])->save();

        return redirect()->intended(route('inicio'));
    }

    public function destroy(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login');
    }

    private function mensajeBloqueo(string $clave): string
    {
        $minutos = max(1, (int) ceil(RateLimiter::availableIn($clave) / 60));

        return "Cuenta bloqueada por demasiados intentos fallidos. Intente de nuevo en {$minutos} ".($minutos === 1 ? 'minuto.' : 'minutos.');
    }

    private function rechazar(string $mensaje): never
    {
        throw ValidationException::withMessages(['nombre_usuario' => $mensaje]);
    }
}
