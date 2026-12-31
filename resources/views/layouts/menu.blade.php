{{-- Menú lateral según el rol (SPEC §5, §16). Solo se muestran las opciones permitidas. --}}
@php
    $rol = auth()->user()->rol->nombre;

    $opciones = match ($rol) {
        \App\Enums\RolNombre::MesaDePartes => [
            ['documentos.create', 'Nuevo registro', 'nuevo'],
            ['documentos.index', 'Documentos registrados', 'documentos'],
            ['observaciones.index', 'Observaciones', 'observaciones'],
            ['busqueda.index', 'Búsqueda', 'busqueda'],
            ['bandeja.index', 'Mis documentos', 'mis-documentos'],
        ],
        \App\Enums\RolNombre::SecretariaGeneral => [
            ['secretaria.bandeja', 'Bandeja', 'bandeja'],
            ['secretaria.derivados', 'Documentos derivados', 'derivados'],
            ['observaciones.index', 'Observaciones', 'observaciones'],
            ['busqueda.index', 'Búsqueda', 'busqueda'],
            ['admin.proyectos.index', 'Proyectos', 'proyectos'],
            ['bandeja.index', 'Mis documentos', 'mis-documentos'],
        ],
        \App\Enums\RolNombre::Trabajador => [
            ['bandeja.index', 'Mis documentos', 'mis-documentos'],
            ['busqueda.index', 'Búsqueda', 'busqueda'],
        ],
        \App\Enums\RolNombre::AdministradorTI => [
            ['admin.usuarios.index', 'Usuarios', 'usuarios'],
            ['admin.trabajadores.index', 'Trabajadores', 'trabajadores'],
            ['admin.areas.index', 'Áreas', 'areas'],
            ['admin.proyectos.index', 'Proyectos', 'proyectos'],
            ['admin.correlativo.edit', 'Correlativo', 'correlativo'],
            ['bandeja.index', 'Mis documentos', 'mis-documentos'],
        ],
    };
@endphp

<nav class="menu-lateral" aria-label="Menú principal">
    <ul class="nav flex-column gap-1">
        @foreach ($opciones as [$ruta, $etiqueta, $icono])
            {{-- En administración, la opción sigue activa al crear o editar. --}}
            @php $activa = request()->routeIs(str_starts_with($ruta, 'admin.') ? \Illuminate\Support\Str::beforeLast($ruta, '.').'.*' : $ruta); @endphp
            <li class="nav-item">
                <a href="{{ route($ruta) }}" @class(['nav-link', 'active' => $activa]) @if ($activa) aria-current="page" @endif>
                    <x-icono :nombre="$icono" />
                    {{ $etiqueta }}
                    @if (($contadores[$ruta] ?? 0) > 0)
                        <span class="contador">{{ $contadores[$ruta] }}</span>
                    @endif
                </a>
            </li>
        @endforeach
    </ul>
</nav>
