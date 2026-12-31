@extends('layouts.app')

@section('titulo', 'Observaciones de ingreso')

@section('encabezado')
    <x-encabezado titulo="Observaciones de ingreso" subtitulo="Documentos observados o rechazados: no recibieron número.">
        @if (auth()->user()->tieneRol(\App\Enums\RolNombre::MesaDePartes))
            <a href="{{ route('observaciones.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Registrar observación</a>
        @endif
    </x-encabezado>
@endsection

@section('contenido')
    <div class="card shadow-sm">
        <form method="GET" class="row g-2 barra-filtros">
            <div class="col-12 col-md-3">
                <select name="tipo" class="form-select" aria-label="Resultado">
                    <option value="">Observados y rechazados</option>
                    @foreach (['Observado', 'Rechazado'] as $tipo)
                        <option value="{{ $tipo }}" @selected(request('tipo') === $tipo)>{{ $tipo }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-3">
                <label class="visually-hidden" for="desde">Desde</label>
                <input type="date" id="desde" name="desde" value="{{ request('desde') }}" class="form-control @error('desde') is-invalid @enderror" title="Desde">
            </div>
            <div class="col-6 col-md-3">
                <label class="visually-hidden" for="hasta">Hasta</label>
                <input type="date" id="hasta" name="hasta" value="{{ request('hasta') }}" class="form-control @error('hasta') is-invalid @enderror" title="Hasta">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-outline-secondary">Filtrar</button>
                <a href="{{ route('observaciones.index') }}" class="btn btn-link">Limpiar</a>
            </div>
            @error('hasta') <div class="col-12 text-danger small">{{ $message }}</div> @enderror
        </form>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Fecha</th>
                        <th>Resultado</th>
                        <th>Tipo de documento</th>
                        <th>Remitente</th>
                        <th>Asunto</th>
                        <th>Motivo</th>
                        <th>Registró</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($observaciones as $obs)
                        <tr>
                            <td class="text-nowrap">{{ $obs->fecha->format('d/m/Y H:i') }}</td>
                            <td><span @class(['etiqueta', 'etiqueta-proceso' => $obs->tipo === 'Observado'])>{{ $obs->tipo }}</span></td>
                            <td>{{ $obs->tipoDocumento->nombre }}</td>
                            <td>{{ $obs->remitente }}</td>
                            <td>{{ $obs->asunto ?? '—' }}</td>
                            <td class="small">{!! nl2br(e($obs->motivo)) !!}</td>
                            <td class="small">{{ $obs->usuario->trabajador->nombreCompleto() }}</td>
                        </tr>
                    @empty
                        <x-vacio columnas="7" titulo="No hay observaciones registradas" texto="Aquí quedan los documentos observados o rechazados al ingresar.">
                            @if (request()->hasAny(['tipo', 'desde', 'hasta']))
                                <a href="{{ route('observaciones.index') }}" class="btn btn-outline-secondary">Quitar filtros</a>
                            @elseif (auth()->user()->tieneRol(\App\Enums\RolNombre::MesaDePartes))
                                <a href="{{ route('observaciones.create') }}" class="btn btn-primary"><x-icono nombre="agregar" />Registrar observación</a>
                            @endif
                        </x-vacio>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $observaciones->links() }}</div>
@endsection
