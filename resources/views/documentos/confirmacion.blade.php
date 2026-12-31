@extends('layouts.app')

@section('titulo', 'Documento registrado '.$documento->codigo_registro)

@section('contenido')
    <div class="row justify-content-center">
        <div class="col-12 col-md-10 col-lg-7">
            <div class="card shadow-sm text-center confirmacion">
                <div class="card-body py-5">
                    <x-icono nombre="atendido" class="confirmacion-icono mb-2" />
                    <p class="fw-semibold mb-1">Documento registrado</p>
                    <p class="confirmacion-codigo" aria-label="Código de registro">{{ $documento->codigo_registro }}</p>
                    <p class="fs-5 mb-1">Anote <strong>{{ $documento->codigo_registro }}</strong> en el documento y archive su copia.</p>
                    <p class="text-secondary mb-4">{{ $documento->remitente }} — {{ $documento->asunto }}</p>

                    <div class="d-flex flex-wrap justify-content-center gap-2">
                        <a href="{{ route('documentos.create') }}" class="btn btn-primary" autofocus><x-icono nombre="agregar" />Nuevo registro</a>
                        <a href="{{ route('documentos.show', $documento) }}" class="btn btn-outline-secondary">Ver documento</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
