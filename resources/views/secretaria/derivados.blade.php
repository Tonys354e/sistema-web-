@extends('layouts.app')

@section('titulo', 'Documentos derivados')

@section('encabezado')
    <x-encabezado titulo="Documentos derivados" subtitulo="Lo que ya tiene responsable, del más reciente al más antiguo." />
@endsection

@section('contenido')
    @include('partials.conteos-documentos', ['cifras' => [
        ['Por derivar', 'bandeja', $conteos['Registrado'], route('secretaria.bandeja'), false],
        ['En atención', 'proceso', $conteos['Derivado'], route('secretaria.derivados'), false],
        ['Atendidos', 'atendido', $conteos['Atendido'], route('secretaria.derivados'), false],
    ]])

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Código</th><th>Asunto y remitente</th><th>Derivado</th><th>Responsable</th><th>Estado</th><th>Antigüedad</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $doc)
                        <tr>
                            <td><x-codigo :documento="$doc" /></td>
                            <td><span class="principal-texto">{{ \Illuminate\Support\Str::limit($doc->asunto, 70) }}</span> <span class="detalle">{{ $doc->remitente }}</span></td>
                            <td class="text-nowrap">{{ $doc->derivacion->fecha_derivacion->format('d/m/Y') }} <span class="detalle">{{ $doc->derivacion->fecha_derivacion->format('H:i') }}</span></td>
                            <td>@if ($doc->derivacion->principal) <x-persona :nombre="$doc->derivacion->principal->trabajador->nombreCompleto()" /> @else — @endif</td>
                            <td>@include('partials.estado-documento', ['estado' => $doc->estado])</td>
                            <td class="antiguedad text-nowrap">{{ $doc->antiguedad() }}</td>
                            <td class="text-end"><a href="{{ route('documentos.show', $doc) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Ver</a></td>
                        </tr>
                    @empty
                        <x-vacio columnas="7" titulo="Aún no hay documentos derivados" texto="Los que derive desde la bandeja aparecerán aquí." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $documentos->links() }}</div>
@endsection
