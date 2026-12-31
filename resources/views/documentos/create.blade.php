@extends('layouts.app')

@section('titulo', 'Nuevo registro')

@section('encabezado')
    <x-encabezado titulo="Nuevo registro" subtitulo="Complete los datos del documento que recibe.">
        <span class="numero-siguiente">Siguiente número: <strong>{{ $siguiente }}</strong> <span>(se asigna al guardar)</span></span>
    </x-encabezado>
@endsection

@section('contenido')
    <form method="POST" action="{{ route('documentos.store') }}" enctype="multipart/form-data" novalidate id="form-registro">
        @csrf

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h2 class="h6 mb-0">1. Datos del documento</h2></div>
            <div class="card-body">
                @include('documentos._campos', ['documento' => null])
            </div>
        </div>

        <div class="card shadow-sm mb-4">
            <div class="card-header"><h2 class="h6 mb-0">2. Archivo escaneado</h2></div>
            <div class="card-body">
                <label for="pdf" class="form-label">PDF del documento <span class="text-secondary">(opcional, máx. 10 MB)</span></label>
                <input type="file" id="pdf" name="pdf" accept="application/pdf,.pdf"
                       class="form-control @error('pdf') is-invalid @enderror">
                @error('pdf')
                    <div class="invalid-feedback">{{ $message }} Los demás datos se conservaron; vuelva a elegir el archivo.</div>
                @enderror
                <div class="form-text">Si no tiene escáner, registre sin PDF y adjúntelo después desde la ficha del documento.</div>
            </div>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-lg">Registrar</button>
            <a href="{{ route('observaciones.create') }}" class="btn btn-outline-secondary btn-lg" id="btn-observacion">Registrar observación</a>
        </div>
        <p class="text-secondary small mt-2 mb-0">
            Use «Registrar observación» si el documento está incompleto o no se acepta: no recibe número.
        </p>
    </form>
@endsection

@push('scripts')
    <script>
        // «Registrar observación» conserva tipo, remitente y asunto ya escritos (SPEC §16.2).
        document.getElementById('btn-observacion').addEventListener('click', function (evento) {
            evento.preventDefault();
            const formulario = document.getElementById('form-registro');
            const parametros = new URLSearchParams();
            for (const campo of ['id_tipo', 'remitente', 'asunto']) {
                const valor = formulario.elements[campo].value.trim();
                if (valor !== '') parametros.set(campo, valor);
            }
            window.location.href = this.href + (parametros.toString() ? '?' + parametros.toString() : '');
        });
    </script>
@endpush
