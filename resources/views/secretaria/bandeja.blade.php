@extends('layouts.app')

@section('titulo', 'Bandeja')

@section('encabezado')
    <x-encabezado />
@endsection

@section('contenido')
    @include('partials.conteos-documentos', ['cifras' => [
        ['Por derivar', 'bandeja', $conteos['Registrado'], route('secretaria.bandeja'), true],
        ['En atención', 'proceso', $conteos['Derivado'], route('secretaria.derivados'), false],
        ['Atendidos', 'atendido', $conteos['Atendido'], route('secretaria.derivados'), false],
    ]])

    <div class="card shadow-sm">
        <div class="card-header"><h2 class="h6 mb-0">Bandeja de documentos registrados</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Código</th><th>Asunto y remitente</th><th>Registrado</th><th>Antigüedad</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($documentos as $doc)
                        <tr>
                            <td><x-codigo :documento="$doc" :detalle="$doc->tipo->nombre" /></td>
                            <td><span class="principal-texto">{{ \Illuminate\Support\Str::limit($doc->asunto, 70) }}</span> <span class="detalle">{{ $doc->remitente }}</span></td>
                            <td class="text-nowrap">{{ $doc->fecha_registro->format('d/m/Y') }} <span class="detalle">{{ $doc->fecha_registro->format('H:i') }}</span></td>
                            <td class="antiguedad text-nowrap">{{ \App\Models\Documento::textoDias($doc->diasDesdeRegistro()) }}</td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('documentos.show', $doc) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Ver</a>
                                <a href="{{ route('derivaciones.create', $doc) }}" class="btn btn-sm btn-primary">Derivar</a>
                            </td>
                        </tr>
                    @empty
                        <x-vacio columnas="5" titulo="No hay documentos por derivar" texto="Todo está al día. Los nuevos registros aparecerán aquí." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $documentos->links() }}</div>
@endsection
