@extends('layouts.app')

@section('titulo', 'Usuarios')

@section('encabezado')
    <x-encabezado subtitulo="Estas son las cuentas de acceso y su rol en el sistema.">
        <a href="{{ route('admin.usuarios.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nueva cuenta</a>
    </x-encabezado>
@endsection

@section('contenido')
    <section class="conteos" aria-label="Roles del sistema">
        @foreach ($roles as $rol)
            <x-conteo :etiqueta="$rol->nombre->value" :numero="$rol->usuarios_count" :nota="$rol->nombre->descripcion()"
                      :icono="['documentos', 'derivados', 'persona', 'escudo'][$loop->index % 4]"
                      :href="route('admin.usuarios.index', ['id_rol' => $rol->id_rol])" :activo="(string) request('id_rol') === (string) $rol->id_rol" />
        @endforeach
    </section>

    @include('partials.pendientes-rn15')

    <div class="card shadow-sm">
        <div class="card-header"><h2 class="h6 mb-0">Usuarios</h2></div>
        <form method="GET" class="row g-2 barra-filtros" role="search">
            <div class="col-12 col-md-4">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Usuario, nombre o apellido" aria-label="Buscar usuario">
            </div>
            <div class="col-6 col-md-3">
                <select name="id_rol" class="form-select" aria-label="Rol">
                    <option value="">Todos los roles</option>
                    @foreach ($roles as $rol)
                        <option value="{{ $rol->id_rol }}" @selected((string) request('id_rol') === (string) $rol->id_rol)>{{ $rol->nombre->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <select name="estado" class="form-select" aria-label="Estado">
                    <option value="">Todos</option>
                    @foreach (['Activo', 'Inactivo'] as $opcion)
                        <option value="{{ $opcion }}" @selected(request('estado') === $opcion)>{{ $opcion }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-link">Limpiar</a>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Usuario</th>
                        <th>Trabajador</th>
                        <th>Rol</th>
                        <th>Último acceso</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($usuarios as $u)
                        <tr>
                            <td>
                                <span class="fw-semibold">{{ $u->nombre_usuario }}</span>
                                @if ($u->debe_cambiar_contrasena)
                                    <span class="badge text-bg-light" title="Debe cambiar la contraseña al ingresar">Contraseña temporal</span>
                                @endif
                            </td>
                            <td><x-persona :nombre="$u->trabajador->nombreCompleto()" :detalle="$u->trabajador->area->nombre" /></td>
                            <td>{{ $u->rol->nombre->value }}</td>
                            <td>{{ $u->ultimo_acceso?->format('d/m/Y H:i') ?? 'Nunca' }}</td>
                            <td>@include('partials.estado', ['estado' => $u->estado])</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.usuarios.edit', $u) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                                @unless ($u->is(auth()->user()))
                                    <form method="POST" action="{{ route('admin.usuarios.estado', $u) }}" class="d-inline">
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="estado" value="{{ $u->estado === 'Activo' ? 'Inactivo' : 'Activo' }}">
                                        <button type="submit" class="btn btn-sm btn-outline-{{ $u->estado === 'Activo' ? 'warning' : 'success' }}">
                                            {{ $u->estado === 'Activo' ? 'Desactivar' : 'Activar' }}
                                        </button>
                                    </form>
                                @endunless
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="6" titulo="No se encontraron cuentas">
                            @if (request()->hasAny(['q', 'id_rol', 'estado']))
                                <a href="{{ route('admin.usuarios.index') }}" class="btn btn-outline-secondary">Quitar filtros</a>
                            @else
                                <a href="{{ route('admin.usuarios.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nueva cuenta</a>
                            @endif
                        </x-vacio>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $usuarios->links() }}</div>
@endsection
