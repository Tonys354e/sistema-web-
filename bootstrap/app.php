<?php

use App\Exceptions\ReglaNegocioException;
use App\Http\Middleware\CambioContrasenaMiddleware;
use App\Http\Middleware\CuentaActivaMiddleware;
use App\Http\Middleware\RolMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Middleware\ValidatePostSize;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // El alojamiento termina el HTTPS en su proxy y es la única entrada a la aplicación.
        if (env('APP_ENV') === 'demo') {
            $middleware->trustProxies(at: '*');
        }

        $middleware->alias([
            'rol' => RolMiddleware::class,
            'cuenta.activa' => CuentaActivaMiddleware::class,
            'cambio.contrasena' => CambioContrasenaMiddleware::class,
        ]);

        // El tamaño del envío se revisa con la sesión ya iniciada, para poder volver al formulario con un mensaje.
        $middleware->remove(ValidatePostSize::class);
        $middleware->web(append: ValidatePostSize::class);
        $middleware->prependToPriorityList(before: PreventRequestForgery::class, prepend: ValidatePostSize::class);

        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('inicio'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Una regla del trámite impidió la acción: se vuelve al formulario con el mensaje.
        $exceptions->render(fn (ReglaNegocioException $e) => back()->withInput()->with('error', $e->getMessage()));

        // El envío superó el límite de PHP (post_max_size): no llegó ningún dato, así que no hay nada que conservar.
        $exceptions->render(fn (PostTooLargeException $e) => back()->with(
            'error',
            'El archivo es demasiado grande y no se guardó nada. El PDF no puede pesar más de 10 MB: elija uno más liviano y vuelva a intentarlo.',
        ));

        // Ley 29733 / RNF-01: las contraseñas nunca se devuelven al formulario ni quedan en la sesión.
        $exceptions->dontFlash([
            'contrasena',
            'contrasena_confirmation',
            'contrasena_actual',
            'contrasena_nueva',
            'contrasena_nueva_confirmation',
        ]);
    })->create();
