@extends('layouts.app')

@section('titulo', $documento->codigo_registro)

@section('encabezado')
    <div class="encabezado">
        <div class="encabezado-texto">
            <p class="encabezado-tipo">{{ $documento->tipo->nombre }}{{ $documento->numero_documento ? ' · '.$documento->numero_documento : '' }}</p>
            <h1 class="encabezado-codigo">{{ $documento->codigo_registro }}</h1>
            <p class="encabezado-asunto">{{ $documento->asunto }}</p>
            <p>
                Registrado hace {{ \App\Models\Documento::textoDias($documento->diasDesdeRegistro()) }}{{ $documento->derivacion ? ' · Derivado hace '.\App\Models\Documento::textoDias($documento->diasDesdeDerivacion()) : '' }}
            </p>
        </div>
        <div class="encabezado-acciones">
        @can('update', $documento)
            <a href="{{ route('documentos.edit', $documento) }}" class="btn btn-outline-secondary">Corregir datos</a>
        @endcan
        @can('derivar', $documento)
            <a href="{{ route('derivaciones.create', $documento) }}" class="btn btn-primary">Derivar</a>
        @endcan
        @can('responder', $documento)
            <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modal-respuesta"><x-icono nombre="agregar" />Registrar respuesta</button>
        @endcan
        @can('atender', $documento)
            <button type="button" class="btn btn-success" data-bs-toggle="modal" data-bs-target="#modal-atender">Marcar como atendido</button>
        @endcan
        </div>
    </div>
@endsection

@section('contenido')
    @include('documentos._avance')

    @if ($papel === \App\Enums\TipoDestinatario::Informativo)
        <div class="alert alert-info" role="status">
            Usted recibió copia informativa de la primera cara. No requiere atender ni responder.
            Recoja la copia de la primera cara en Mesa de Partes.
        </div>
    @elseif ($papel === \App\Enums\TipoDestinatario::Principal && $documento->estado === \App\Enums\EstadoDocumento::Derivado)
        <div class="alert alert-info" role="status">
            Usted es el Responsable Principal. Recoja el original completo en Mesa de Partes.
            Marcar como atendido es el paso obligatorio para cerrar el trámite.
        </div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm mb-3">
                <div class="card-header"><h2 class="h6 mb-0">Datos del registro</h2></div>
                <div class="card-body">
                    <dl class="datos">
                        <div><dt>Tipo</dt><dd>{{ $documento->tipo->nombre }}</dd></div>
                        <div><dt>N.º del documento</dt><dd>{{ $documento->numero_documento ?? '—' }}</dd></div>
                        <div><dt>Remitente</dt><dd>{{ $documento->remitente }}</dd></div>
                        <div><dt>Dirigido a</dt><dd>{{ $documento->dirigido_a ?? '—' }}</dd></div>
                        <div class="ancho"><dt>Asunto</dt><dd>{{ $documento->asunto }}</dd></div>
                        <div><dt>Proyecto</dt><dd>{{ $documento->proyecto?->nombre ?? '—' }}</dd></div>
                        <div><dt>Recibido el</dt><dd>{{ $documento->fecha_recepcion->format('d/m/Y') }}</dd></div>
                        <div class="ancho"><dt>Registrado el</dt><dd>
                            {{ $documento->fecha_registro->format('d/m/Y H:i') }}
                            por {{ $documento->usuarioRegistro->trabajador->nombreCompleto() }}
                        </dd></div>
                        @if ($documento->fecha_cierre)
                            <div><dt>Cerrado el</dt><dd>{{ $documento->fecha_cierre->format('d/m/Y H:i') }}</dd></div>
                        @endif
                    </dl>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            @if ($documento->derivacion)
                @include('documentos._derivacion', ['derivacion' => $documento->derivacion])
            @endif
            <div class="card shadow-sm mb-3">
                <div class="card-header"><h2 class="h6 mb-0">PDF del documento</h2></div>
                <div class="card-body">
                    @if ($documento->ruta_pdf)
                        @can('viewPdf', $documento)
                            <a href="{{ route('documentos.pdf', $documento) }}" class="btn btn-outline-primary"><x-icono nombre="descargar" />Descargar PDF</a>
                        @else
                            <p class="mb-0 text-secondary">El PDF solo lo ve el Responsable Principal.</p>
                        @endcan
                    @else
                        <p class="text-secondary">Sin PDF adjunto.</p>
                        @can('adjuntarPdf', $documento)
                            <form method="POST" action="{{ route('documentos.pdf.adjuntar', $documento) }}" enctype="multipart/form-data" novalidate>
                                @csrf
                                <label for="pdf" class="form-label">Adjuntar PDF (máx. 10 MB)</label>
                                <input type="file" id="pdf" name="pdf" accept="application/pdf,.pdf" required
                                       class="form-control mb-2 @error('pdf') is-invalid @enderror">
                                @error('pdf') <div class="invalid-feedback mb-2">{{ $message }}</div> @enderror
                                <button type="submit" class="btn btn-primary">Adjuntar</button>
                            </form>
                        @endcan
                    @endif
                </div>
            </div>
        </div>
    </div>

    @if ($respuestas !== null && $documento->derivacion)
        @include('documentos._respuestas')
    @endif

    @if ($historial !== null)
        <div class="card shadow-sm">
            <div class="card-header"><h2 class="h6 mb-0">Recorrido del documento</h2></div>
            <ol class="recorrido">
                @foreach ($historial as $h)
                    <li>
                        <div>
                            <strong>{{ $h->accion->etiqueta() }}</strong>
                            <div class="text-secondary">{{ $h->usuario->trabajador->nombreCompleto() }} ({{ $h->usuario->rol->nombre->value }})</div>
                            @if ($h->detalle) <div class="mt-1">{!! nl2br(e($h->detalle)) !!}</div> @endif
                        </div>
                        <time datetime="{{ $h->fecha_hora->toIso8601String() }}">{{ $h->fecha_hora->format('d/m/Y H:i') }}</time>
                    </li>
                @endforeach
            </ol>
        </div>
    @endif

    @can('responder', $documento)
        @include('documentos._modal_respuesta')
    @endcan
    @can('atender', $documento)
        @include('documentos._modal_atender')
    @endcan
@endsection
