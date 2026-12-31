@extends('layouts.app')

@section('titulo', 'Áreas')

@section('encabezado')
    <x-encabezado titulo="Áreas" subtitulo="Oficinas de Cáritas Abancay y su ubicación.">
        <a href="{{ route('admin.areas.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nueva área</a>
    </x-encabezado>
@endsection

@section('contenido')
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Nombre</th>
                        <th>Ubicación</th>
                        <th class="text-end">Trabajadores</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($areas as $area)
                        <tr>
                            <td><strong>{{ $area->nombre }}</strong></td>
                            <td>{{ $area->ubicacion }}</td>
                            <td class="text-end">{{ $area->trabajadores_count }}</td>
                            <td>@include('partials.estado', ['estado' => $area->estado])</td>
                            <td class="text-end">
                                <a href="{{ route('admin.areas.edit', $area) }}" class="btn btn-sm btn-outline-secondary">Editar</a>
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="5" titulo="No hay áreas registradas" texto="Cree la primera para poder asignarle trabajadores.">
                            <a href="{{ route('admin.areas.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nueva área</a>
                        </x-vacio>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $areas->links() }}</div>
@endsection
