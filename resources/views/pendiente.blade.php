@extends('layouts.app')

@section('titulo', $titulo)

@section('encabezado')
    <x-encabezado :titulo="$titulo" />
@endsection

@section('contenido')
    <div class="alert alert-secondary" role="status">
        Esta pantalla se construye en el hito {{ $hito }}.
    </div>
@endsection
