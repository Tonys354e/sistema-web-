<?php

namespace App\Providers;

use App\Database\PostgresConnectionPrueba;
use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Models\Documento;
use App\Services\BandejaService;
use Illuminate\Database\Connection;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Publicación de prueba en PostgreSQL (docs/PUBLICACION.md). Con MySQL no interviene.
        Connection::resolverFor('pgsql', fn (...$args) => new PostgresConnectionPrueba(...$args));
    }

    public function boot(): void
    {
        // RNF-01: solo HTTPS en producción.
        if ($this->app->environment('production', 'demo')) {
            URL::forceScheme('https');
        }

        // RNF-09: la interfaz usa Bootstrap 5.
        Paginator::useBootstrapFive();

        // Contadores del menú: por derivar (Secretaría General) y nuevos en «Mis documentos» (todos).
        View::composer('layouts.menu', function ($vista) {
            $usuario = auth()->user();

            $vista->with('contadores', [
                'secretaria.bandeja' => $usuario->tieneRol(RolNombre::SecretariaGeneral)
                    ? Documento::query()->where('estado', EstadoDocumento::Registrado->value)->count()
                    : 0,
                'bandeja.index' => app(BandejaService::class)->contarNuevos($usuario, session('acceso_previo')),
            ]);
        });
    }
}
