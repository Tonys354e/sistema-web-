@extends('layouts.app')

@section('titulo', 'Búsqueda')

@section('encabezado')
    <x-encabezado titulo="Búsqueda" subtitulo="Combine los datos que recuerde: no hace falta llenarlos todos." />
@endsection

@section('contenido')
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">{{ $errors->first() }}</div>
    @endif

    <form method="GET" action="{{ route('busqueda.index') }}" class="card shadow-sm mb-3">
        <div class="card-body row g-3">
            <div class="col-sm-6 col-lg-3">
                <label for="numero" class="form-label">Código o número</label>
                <input id="numero" name="numero" maxlength="60" value="{{ request('numero', old('numero')) }}" class="form-control" placeholder="0394-2026">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="remitente" class="form-label">Remitente</label>
                <input id="remitente" name="remitente" maxlength="150" value="{{ request('remitente', old('remitente')) }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="asunto" class="form-label">Asunto</label>
                <input id="asunto" name="asunto" maxlength="255" value="{{ request('asunto', old('asunto')) }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="trabajador" class="form-label">Trabajador destinatario</label>
                <input id="trabajador" name="trabajador" maxlength="160" value="{{ request('trabajador', old('trabajador')) }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="id_proyecto" class="form-label">Proyecto</label>
                <select id="id_proyecto" name="id_proyecto" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($proyectos as $id => $nombre)
                        <option value="{{ $id }}" @selected((string) request('id_proyecto', old('id_proyecto')) === (string) $id)>{{ $nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="desde" class="form-label">Recibido desde</label>
                <input type="date" id="desde" name="desde" value="{{ request('desde', old('desde')) }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="hasta" class="form-label">Hasta</label>
                <input type="date" id="hasta" name="hasta" value="{{ request('hasta', old('hasta')) }}" class="form-control">
            </div>
            <div class="col-sm-6 col-lg-2">
                <label for="estado" class="form-label">Estado</label>
                <select id="estado" name="estado" class="form-select">
                    <option value="">Todos</option>
                    @foreach ($estados as $estado)
                        <option @selected(request('estado', old('estado')) === $estado->value)>{{ $estado->value }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-lg-3 d-flex align-items-end gap-2">
                <button type="submit" class="btn btn-primary">Buscar</button>
                <a href="{{ route('busqueda.index') }}" class="btn btn-outline-secondary">Limpiar</a>
            </div>
        </div>
    </form>

    <p class="text-secondary mb-2">{{ $documentos->total() }} {{ $documentos->total() === 1 ? 'documento encontrado' : 'documentos encontrados' }}</p>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Código</th><th>Asunto y remitente</th><th>Recibido</th><th>Responsable</th><th>Estado</th><th>Antigüedad</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $doc)
                        <tr>
                            <td><x-codigo :documento="$doc" /></td>
                            <td><span class="principal-texto">{{ \Illuminate\Support\Str::limit($doc->asunto, 70) }}</span> <span class="detalle">{{ $doc->remitente }}</span></td>
                            <td class="text-nowrap">{{ $doc->fecha_recepcion->format('d/m/Y') }}</td>
                            <td>@if ($doc->derivacion?->principal) <x-persona :nombre="$doc->derivacion->principal->trabajador->nombreCompleto()" /> @else — @endif</td>
                            <td>@include('partials.estado-documento', ['estado' => $doc->estado])</td>
                            <td class="antiguedad text-nowrap">{{ $doc->antiguedad() }}</td>
                            <td class="text-end"><a href="{{ route('documentos.show', $doc) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Ver</a></td>
                        </tr>
                    @empty
                        <x-vacio columnas="7" titulo="No se encontraron documentos" texto="Pruebe con menos datos o con otras fechas." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $documentos->links() }}</div>
@endsection
