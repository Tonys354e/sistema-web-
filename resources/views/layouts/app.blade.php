<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#ffffff">
    <link rel="icon" type="image/png" href="{{ Vite::asset('resources/img/emblema.png') }}">
    <title>@hasSection('titulo')@yield('titulo') · @endif Trámite documentario · Cáritas Abancay</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    @env('demo')
        <p class="m-0 py-1 px-3 text-center small bg-warning-subtle">Sitio de prueba para revisión académica. Los trámites y las personas son ficticios: no suba documentos reales.</p>
    @endenv
    @guest
        @yield('contenido')
    @else
        @php $usuario = auth()->user(); @endphp

        <div class="aplicacion">
            <aside class="lateral offcanvas-lg offcanvas-start" id="menu-lateral" tabindex="-1" aria-label="Menú">
                <div class="lateral-panel">
                    <div class="marca">
                        <a href="{{ route('inicio') }}">
                            <img src="{{ Vite::asset('resources/img/logo-caritas-abancay.png') }}" alt="Cáritas Abancay" width="640" height="202" class="marca-logo">
                        </a>
                        <button type="button" class="btn-close d-lg-none" data-bs-dismiss="offcanvas" data-bs-target="#menu-lateral" aria-label="Cerrar menú"></button>
                    </div>

                    @unless ($usuario->debe_cambiar_contrasena)
                        @include('layouts.menu')
                    @endunless
                </div>
            </aside>

            <div class="principal">
                {{-- «{Rol} · Cerrar sesión» (SPEC §16) --}}
                <header class="cabecera">
                    <button type="button" class="cabecera-enlace d-lg-none" data-bs-toggle="offcanvas" data-bs-target="#menu-lateral" aria-controls="menu-lateral" aria-label="Abrir menú">
                        <x-icono nombre="menu" />
                    </button>
                    <span class="cabecera-fecha">{{ \Illuminate\Support\Str::ucfirst(now()->translatedFormat('l, j \d\e F \d\e Y')) }}</span>
                    <div class="cabecera-usuario">
                        <span class="cabecera-iniciales" aria-hidden="true">{{ mb_substr($usuario->trabajador->nombres, 0, 1).mb_substr($usuario->trabajador->apellidos, 0, 1) }}</span>
                        <span class="text-truncate">
                            <strong class="fw-semibold d-block text-truncate">{{ $usuario->trabajador->nombreCompleto() }}</strong>
                            <span class="detalle">{{ $usuario->rol->nombre->value }}</span>
                        </span>
                    </div>
                    <a href="{{ route('perfil.contrasena') }}" class="cabecera-enlace" title="Cambiar contraseña" aria-label="Cambiar contraseña"><x-icono nombre="clave" /></a>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="cabecera-enlace" title="Cerrar sesión">
                            <x-icono nombre="salir" class="d-md-none" /><span class="d-none d-md-inline">Cerrar sesión</span><span class="visually-hidden d-md-none">Cerrar sesión</span>
                        </button>
                    </form>
                </header>

                @yield('encabezado')

                <main class="contenido">
                    @if (session('exito'))
                        {{-- Aviso breve de éxito: se cierra solo (resources/js/app.js). --}}
                        <div class="toast-container position-fixed bottom-0 end-0 p-3">
                            <div class="toast aviso-exito show" role="status" aria-live="polite" aria-atomic="true" data-bs-delay="8000">
                                <x-icono nombre="exito" />
                                <div class="me-auto">{{ session('exito') }}</div>
                                <button type="button" class="btn-close" data-bs-dismiss="toast" aria-label="Cerrar"></button>
                            </div>
                        </div>
                    @endif

                    @foreach (['aviso' => ['warning', 'aviso'], 'error' => ['danger', 'error']] as $clave => [$tono, $icono])
                        @if (session($clave))
                            <div class="alert alert-{{ $tono }} alert-con-icono" role="alert"><x-icono :nombre="$icono" /><div>{{ session($clave) }}</div></div>
                        @endif
                    @endforeach

                    @yield('contenido')
                </main>
            </div>
        </div>
    @endguest

    @stack('scripts')
</body>
</html>
