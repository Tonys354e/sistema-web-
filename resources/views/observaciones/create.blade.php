@extends('layouts.app')

@section('titulo', 'Registrar observación')

@section('encabezado')
    <x-encabezado titulo="Registrar observación o rechazo" subtitulo="El documento no ingresa al trámite ni recibe número. Queda constancia del motivo y la fecha." />
@endsection

@section('contenido')
    <form method="POST" action="{{ route('observaciones.store') }}" novalidate>
        @csrf

        <div class="card shadow-sm mb-3 col-12 col-lg-9">
            <div class="card-body">
                <fieldset class="mb-3">
                    <legend class="form-label fs-6">Resultado *</legend>
                    @foreach (['Observado' => 'Observado (debe corregirse y volver a presentarse)', 'Rechazado' => 'Rechazado (no se acepta)'] as $valor => $texto)
                        <div class="form-check form-check-inline">
                            <input class="form-check-input @error('tipo') is-invalid @enderror" type="radio" name="tipo"
                                   id="tipo-{{ $valor }}" value="{{ $valor }}" @checked(old('tipo', 'Observado') === $valor)>
                            <label class="form-check-label" for="tipo-{{ $valor }}">{{ $texto }}</label>
                        </div>
                    @endforeach
                    @error('tipo') <div class="text-danger small">{{ $message }}</div> @enderror
                </fieldset>

                <div class="row g-3">
                    <div class="col-md-5">
                        <label for="id_tipo" class="form-label">Tipo de documento *</label>
                        <select id="id_tipo" name="id_tipo" required class="form-select @error('id_tipo') is-invalid @enderror">
                            <option value="">— Elija —</option>
                            @foreach ($tipos as $id => $nombre)
                                <option value="{{ $id }}" @selected((string) old('id_tipo', $previo['id_tipo'] ?? '') === (string) $id)>{{ $nombre }}</option>
                            @endforeach
                        </select>
                        @error('id_tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-md-7">
                        <label for="remitente" class="form-label">Remitente *</label>
                        <input type="text" id="remitente" name="remitente" maxlength="150" required
                               value="{{ old('remitente', $previo['remitente'] ?? '') }}"
                               class="form-control @error('remitente') is-invalid @enderror">
                        @error('remitente') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="asunto" class="form-label">Asunto</label>
                        <input type="text" id="asunto" name="asunto" maxlength="255"
                               value="{{ old('asunto', $previo['asunto'] ?? '') }}"
                               class="form-control @error('asunto') is-invalid @enderror">
                        @error('asunto') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="col-12">
                        <label for="motivo" class="form-label">Motivo *</label>
                        <textarea id="motivo" name="motivo" rows="4" required autofocus
                                  class="form-control @error('motivo') is-invalid @enderror"
                                  placeholder="Qué falta o por qué no se acepta">{{ old('motivo') }}</textarea>
                        @error('motivo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <button type="submit" class="btn btn-primary">Registrar constancia</button>
        <a href="{{ route('documentos.create') }}" class="btn btn-link">Volver al registro</a>
    </form>
@endsection
