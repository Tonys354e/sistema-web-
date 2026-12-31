@extends('layouts.app')

@section('titulo', 'Corregir '.$documento->codigo_registro)

@section('encabezado')
    <x-encabezado :titulo="'Corregir datos de '.$documento->codigo_registro" subtitulo="Solo es posible mientras el documento está «Registrado». Cada cambio queda en el historial." />
@endsection

@section('contenido')
    <form method="POST" action="{{ route('documentos.update', $documento) }}" novalidate>
        @csrf
        @method('PUT')

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                @include('documentos._campos', ['documento' => $documento])
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Guardar corrección</button>
        <a href="{{ route('documentos.show', $documento) }}" class="btn btn-link">Cancelar</a>
    </form>
@endsection
