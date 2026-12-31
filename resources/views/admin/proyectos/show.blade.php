@extends('layouts.app')

@section('titulo', $proyecto->nombre)

@section('encabezado')
    <x-encabezado :titulo="$proyecto->nombre" :subtitulo="$proyecto->estado.($proyecto->fecha_aprobacion ? ' · Aprobado el '.$proyecto->fecha_aprobacion->format('d/m/Y') : '')">
        <a href="{{ route('admin.proyectos.edit', $proyecto) }}" class="btn btn-primary"><x-icono nombre="editar" />Editar datos</a>
        <a href="{{ route('admin.proyectos.index') }}" class="btn btn-outline-secondary">Volver</a>
    </x-encabezado>
@endsection

@section('contenido')
    @if ($proyecto->descripcion)
        <div class="card shadow-sm mb-3"><p class="card-body mb-0">{{ $proyecto->descripcion }}</p></div>
    @endif

    <div class="row g-3">
        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Trabajadores asignados ({{ $asignados->count() }})</h2></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Trabajador</th><th>Asignado el</th><th>Estado</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($asignados as $t)
                                <tr>
                                    <td><x-persona :nombre="$t->apellidos.', '.$t->nombres" :detalle="$t->area->nombre" /></td>
                                    <td>{{ \Illuminate\Support\Carbon::parse($t->pivot->fecha_asignacion)->format('d/m/Y') }}</td>
                                    <td>@include('partials.estado', ['estado' => $t->estado])</td>
                                </tr>
                            @empty
                                <x-vacio columnas="3" titulo="Aún no hay trabajadores asignados" texto="Márquelos en la lista «Asignar trabajadores»." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Asignar trabajadores</h2></div>
                <div class="card-body">
                    @if ($disponibles->isEmpty())
                        <p class="text-secondary mb-0">Todos los trabajadores activos ya están asignados.</p>
                    @else
                        <form method="POST" action="{{ route('admin.proyectos.asignar', $proyecto) }}">
                            @csrf
                            <div class="lista-casillas mb-3">
                                @foreach ($disponibles as $t)
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" name="trabajadores[]"
                                               id="trabajador-{{ $t->id_trabajador }}" value="{{ $t->id_trabajador }}">
                                        <label class="form-check-label" for="trabajador-{{ $t->id_trabajador }}">
                                            {{ $t->nombreCompleto() }} <span class="text-secondary small">– {{ $t->area->nombre }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('trabajadores') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                            @error('trabajadores.*') <div class="text-danger small mb-2">{{ $message }}</div> @enderror
                            <button type="submit" class="btn btn-primary">Asignar seleccionados</button>
                        </form>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
