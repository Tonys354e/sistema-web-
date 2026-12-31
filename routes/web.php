<?php

use App\Enums\RolNombre;
use App\Http\Controllers\Admin\AreaController;
use App\Http\Controllers\Admin\CorrelativoController;
use App\Http\Controllers\Admin\ProyectoController;
use App\Http\Controllers\Admin\TrabajadorController;
use App\Http\Controllers\Admin\UsuarioController;
use App\Http\Controllers\ArchivoController;
use App\Http\Controllers\AtencionController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\BandejaController;
use App\Http\Controllers\BusquedaController;
use App\Http\Controllers\DerivacionController;
use App\Http\Controllers\DocumentoController;
use App\Http\Controllers\ObservacionController;
use App\Http\Controllers\PerfilController;
use App\Http\Controllers\RespuestaController;
use App\Http\Middleware\RolMiddleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

$mp = RolNombre::MesaDePartes;
$sg = RolNombre::SecretariaGeneral;
$trabajador = RolNombre::Trabajador;
$admin = RolNombre::AdministradorTI;

/*
|--------------------------------------------------------------------------
| CU-01 Iniciar sesión
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');
});

Route::post('/logout', [LoginController::class, 'destroy'])->middleware('auth')->name('logout');

/*
|--------------------------------------------------------------------------
| Rutas autenticadas
|--------------------------------------------------------------------------
| cuenta.activa: cierra la sesión si la cuenta se desactiva.
| cambio.contrasena: obliga a cambiar la contraseña inicial.
*/
// Los identificadores de documento son numéricos (evita choques con /documentos/create).
Route::pattern('documento', '[0-9]+');

Route::middleware(['auth', 'cuenta.activa', 'cambio.contrasena'])->group(function () use ($mp, $sg, $trabajador, $admin) {

    // «/» redirige según el rol (SPEC §15).
    Route::get('/', fn (Request $request) => redirect()->route($request->user()->rutaInicio()))->name('inicio');

    Route::get('/perfil/contrasena', [PerfilController::class, 'edit'])->name('perfil.contrasena');
    Route::put('/perfil/contrasena', [PerfilController::class, 'update'])->name('perfil.contrasena.actualizar');

    // Todos los roles: «Mis documentos» (SPEC §5.2, RN-12).
    Route::get('/mis-documentos', [BandejaController::class, 'index'])->name('bandeja.index');

    // Mesa de Partes, Secretaría General y Trabajador (el Admin TI no busca, CU-07).
    Route::get('/busqueda', [BusquedaController::class, 'index'])
        ->middleware(RolMiddleware::para($mp, $sg, $trabajador))->name('busqueda.index');

    /*
    | CU-02 — Registro (Mesa de Partes). Las acciones sobre un documento concreto
    | se autorizan además con DocumentoPolicy.
    */
    Route::middleware(RolMiddleware::para($mp))->group(function () {
        Route::get('/documentos', [DocumentoController::class, 'index'])->name('documentos.index');
        Route::get('/documentos/create', [DocumentoController::class, 'create'])->name('documentos.create');
        Route::post('/documentos', [DocumentoController::class, 'store'])->name('documentos.store');
        Route::get('/documentos/{documento}/confirmacion', [DocumentoController::class, 'confirmacion'])->name('documentos.confirmacion');
        Route::get('/documentos/{documento}/edit', [DocumentoController::class, 'edit'])->name('documentos.edit');
        Route::put('/documentos/{documento}', [DocumentoController::class, 'update'])->name('documentos.update');
        Route::post('/documentos/{documento}/pdf', [DocumentoController::class, 'adjuntarPdf'])->name('documentos.pdf.adjuntar');

        Route::get('/observaciones/create', [ObservacionController::class, 'create'])->name('observaciones.create');
        Route::post('/observaciones', [ObservacionController::class, 'store'])->name('observaciones.store');
    });

    Route::get('/observaciones', [ObservacionController::class, 'index'])
        ->middleware(RolMiddleware::para($mp, $sg))->name('observaciones.index');

    // Ficha y PDF: cualquier usuario autenticado; DocumentoPolicy decide (403 si no corresponde, §5.4).
    Route::get('/documentos/{documento}', [DocumentoController::class, 'show'])->name('documentos.show');
    Route::get('/documentos/{documento}/pdf', [ArchivoController::class, 'documento'])->name('documentos.pdf');

    // CU-05 y CU-06: dependen del papel (Principal), no del rol; decide DocumentoPolicy.
    Route::post('/documentos/{documento}/respuestas', [RespuestaController::class, 'store'])->name('respuestas.store');
    Route::get('/respuestas/{respuesta}/pdf', [ArchivoController::class, 'respuesta'])->name('respuestas.pdf');
    Route::patch('/documentos/{documento}/atender', [AtencionController::class, 'update'])->name('documentos.atender');

    // CU-03 — Proveído y derivación (solo Secretaría General, RN-06).
    Route::middleware(RolMiddleware::para($sg))->group(function () {
        Route::get('/secretaria/bandeja', [DerivacionController::class, 'index'])->name('secretaria.bandeja');
        Route::get('/secretaria/derivados', [DerivacionController::class, 'derivados'])->name('secretaria.derivados');
        Route::get('/documentos/{documento}/derivar', [DerivacionController::class, 'create'])->name('derivaciones.create');
        Route::post('/documentos/{documento}/derivacion', [DerivacionController::class, 'store'])->name('derivaciones.store');
    });

    // CU-09 — Proyectos y su personal: Administrador TI y Secretaría General. Sin destroy (RN-10).
    Route::middleware(RolMiddleware::para($admin, $sg))->prefix('admin')->name('admin.')->group(function () {
        Route::resource('proyectos', ProyectoController::class)
            ->except(['destroy'])->parameters(['proyectos' => 'proyecto']);
        Route::post('proyectos/{proyecto}/trabajadores', [ProyectoController::class, 'asignar'])->name('proyectos.asignar');
    });

    /*
    | CU-08 y CU-09 — Resto de la administración (solo Administrador TI).
    | Recursos SIN destroy: ningún catálogo se borra físicamente (RN-10).
    */
    Route::middleware(RolMiddleware::para($admin))->prefix('admin')->name('admin.')->group(function () {
        Route::resource('areas', AreaController::class)
            ->except(['show', 'destroy'])->parameters(['areas' => 'area']);

        Route::resource('trabajadores', TrabajadorController::class)
            ->except(['show', 'destroy'])->parameters(['trabajadores' => 'trabajador']);
        Route::patch('trabajadores/{trabajador}/estado', [TrabajadorController::class, 'estado'])->name('trabajadores.estado');

        Route::resource('usuarios', UsuarioController::class)
            ->except(['show', 'destroy'])->parameters(['usuarios' => 'usuario']);
        Route::patch('usuarios/{usuario}/estado', [UsuarioController::class, 'estado'])->name('usuarios.estado');
        Route::put('usuarios/{usuario}/contrasena', [UsuarioController::class, 'contrasena'])->name('usuarios.contrasena');

        Route::get('correlativo', [CorrelativoController::class, 'edit'])->name('correlativo.edit');
        Route::put('correlativo', [CorrelativoController::class, 'update'])->name('correlativo.update');
    });
});
