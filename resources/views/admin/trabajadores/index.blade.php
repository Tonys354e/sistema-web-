@extends('layouts.app')

@section('titulo', 'Trabajadores')

@section('encabezado')
    <x-encabezado titulo="Trabajadores" subtitulo="Personal que puede recibir documentos.">
        <a href="{{ route('admin.trabajadores.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo trabajador</a>
    </x-encabezado>
@endsection

@section('contenido')
    @include('partials.pendientes-rn15')

    <div class="card shadow-sm">
        <form method="GET" class="row g-2 barra-filtros" role="search">
            <div class="col-12 col-md-4">
                <input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="Buscar por nombre o apellido" aria-label="Buscar por nombre o apellido">
            </div>
            <div class="col-6 col-md-3">
                <select name="id_area" class="form-select" aria-label="Área">
                    <option value="">Todas las áreas</option>
                    @foreach ($areas as $id => $nombre)
                        <option value="{{ $id }}" @selected((string) request('id_area') === (string) $id)>{{ $nombre }}</option>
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
                <a href="{{ route('admin.trabajadores.index') }}" class="btn btn-link">Limpiar</a>
            </div>
        </form>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Apellidos y nombres</th>
                        <th>Área · Ubicación</th>
                        <th>Correo</th>
                        <th>Cuenta</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($trabajadores as $t)
                        <tr>
                            <td><x-persona :nombre="$t->apellidos.', '.$t->nombres" :detalle="$t->cargo" /></td>
                            <td>{{ $t->area->nombre }} <span class="detalle">{{ $t->area->ubicacion }}</span></td>
                            <td class="small text-break">{{ $t->correo ?? '—' }}</td>
                            <td>{{ $t->usuario?->nombre_usuario ?? 'Sin cuenta' }}</td>
                            <td>@include('partials.estado', ['estado' => $t->estado])</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('admin.trabajadores.edit', $t) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                                <form method="POST" action="{{ route('admin.trabajadores.estado', $t) }}" class="d-inline">
                                    @csrf
                                    @method('PATCH')
                                    <input type="hidden" name="estado" value="{{ $t->estado === 'Activo' ? 'Inactivo' : 'Activo' }}">
                                    <button type="submit" class="btn btn-sm btn-outline-{{ $t->estado === 'Activo' ? 'warning' : 'success' }}">
                                        {{ $t->estado === 'Activo' ? 'Desactivar' : 'Activar' }}
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="6" titulo="No se encontraron trabajadores">
                            @if (request()->hasAny(['q', 'id_area', 'estado']))
                                <a href="{{ route('admin.trabajadores.index') }}" class="btn btn-outline-secondary">Quitar filtros</a>
                            @else
                                <a href="{{ route('admin.trabajadores.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo trabajador</a>
                            @endif
                        </x-vacio>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $trabajadores->links() }}</div>
@endsection
