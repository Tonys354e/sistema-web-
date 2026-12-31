@extends('layouts.app')

@section('titulo', 'Proyectos')

@section('encabezado')
    <x-encabezado titulo="Proyectos" subtitulo="Proyectos aprobados y el personal asignado a cada uno.">
        <a href="{{ route('admin.proyectos.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo proyecto</a>
    </x-encabezado>
@endsection

@section('contenido')
    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Proyecto</th><th>Trabajadores</th><th>Aprobado</th><th>Estado</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($proyectos as $proyecto)
                        <tr>
                            <td><strong>{{ $proyecto->nombre }}</strong></td>
                            <td>{{ $proyecto->trabajadores_count }}</td>
                            <td class="text-nowrap">{{ $proyecto->fecha_aprobacion?->format('d/m/Y') ?? '—' }}</td>
                            <td><span @class(['etiqueta', 'etiqueta-activo' => $proyecto->estado === 'En ejecución'])>{{ $proyecto->estado }}</span></td>
                            <td class="text-end text-nowrap"><a href="{{ route('admin.proyectos.show', $proyecto) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Ver y asignar</a></td>
                        </tr>
                    @empty
                        <x-vacio columnas="5" titulo="No hay proyectos registrados" texto="Cree el primero para relacionarlo con los documentos.">
                            <a href="{{ route('admin.proyectos.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo proyecto</a>
                        </x-vacio>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $proyectos->links() }}</div>
@endsection
