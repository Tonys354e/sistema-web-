@extends('layouts.app')

@section('titulo', 'Documentos registrados')

@section('encabezado')
    <x-encabezado subtitulo="Esto es lo que ingresó por Mesa de Partes.">
        <a href="{{ route('documentos.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo registro</a>
    </x-encabezado>
@endsection

@section('contenido')
    {{-- Las cifras son el filtro por estado. --}}
    @include('partials.conteos-documentos', ['cifras' => [
        ['En total', 'documentos', array_sum($conteos), route('documentos.index'), ! request('estado')],
        ['Por derivar', 'bandeja', $conteos['Registrado'], route('documentos.index', ['estado' => 'Registrado']), request('estado') === 'Registrado'],
        ['En atención', 'proceso', $conteos['Derivado'], route('documentos.index', ['estado' => 'Derivado']), request('estado') === 'Derivado'],
        ['Atendidos', 'atendido', $conteos['Atendido'], route('documentos.index', ['estado' => 'Atendido']), request('estado') === 'Atendido'],
    ]])

    <div class="card shadow-sm">
        <div class="card-header"><h2 class="h6 mb-0">Documentos registrados</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Código</th>
                        <th>Asunto y remitente</th>
                        <th>Recibido</th>
                        <th>Estado</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $doc)
                        <tr>
                            <td><x-codigo :documento="$doc" :detalle="$doc->tipo->nombre" /></td>
                            <td><span class="principal-texto">{{ \Illuminate\Support\Str::limit($doc->asunto, 70) }}</span> <span class="detalle">{{ $doc->remitente }}</span></td>
                            <td class="text-nowrap">{{ $doc->fecha_recepcion->format('d/m/Y') }}</td>
                            <td>@include('partials.estado-documento', ['estado' => $doc->estado])</td>
                            <td class="text-end text-nowrap">
                                @can('update', $doc)
                                    <a href="{{ route('documentos.edit', $doc) }}" class="btn btn-sm btn-outline-secondary">Corregir</a>
                                @endcan
                                <a href="{{ route('documentos.show', $doc) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Ver</a>
                            </td>
                        </tr>
                    @empty
                        @if (request('estado'))
                            <x-vacio columnas="5" titulo="No hay documentos en este estado" texto="Elija otro estado para ver más documentos.">
                                <a href="{{ route('documentos.index') }}" class="btn btn-outline-secondary">Quitar filtros</a>
                            </x-vacio>
                        @else
                            <x-vacio columnas="5" titulo="Aún no hay documentos registrados" texto="Registre el primero y el sistema le asignará su número.">
                                <a href="{{ route('documentos.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Nuevo registro</a>
                            </x-vacio>
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $documentos->links() }}</div>
@endsection
