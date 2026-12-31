@extends('layouts.app')

@section('titulo', $proyecto->exists ? 'Editar proyecto' : 'Nuevo proyecto')

@section('encabezado')
    <x-encabezado :titulo="$proyecto->exists ? 'Editar proyecto' : 'Nuevo proyecto'" />
@endsection

@section('contenido')
    <div class="card shadow-sm col-12 col-lg-7">
        <div class="card-body">
            <form method="POST" novalidate
                  action="{{ $proyecto->exists ? route('admin.proyectos.update', $proyecto) : route('admin.proyectos.store') }}">
                @csrf
                @if ($proyecto->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" maxlength="150" autofocus required
                           value="{{ old('nombre', $proyecto->nombre) }}"
                           class="form-control @error('nombre') is-invalid @enderror">
                    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="descripcion" class="form-label">Descripción</label>
                    <textarea id="descripcion" name="descripcion" rows="3"
                              class="form-control @error('descripcion') is-invalid @enderror">{{ old('descripcion', $proyecto->descripcion) }}</textarea>
                    @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <label for="fecha_aprobacion" class="form-label">Fecha de aprobación</label>
                        <input type="date" id="fecha_aprobacion" name="fecha_aprobacion" max="{{ now()->toDateString() }}"
                               value="{{ old('fecha_aprobacion', $proyecto->fecha_aprobacion?->toDateString()) }}"
                               class="form-control @error('fecha_aprobacion') is-invalid @enderror">
                        @error('fecha_aprobacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-md-6">
                        <label for="estado" class="form-label">Estado *</label>
                        <select id="estado" name="estado" class="form-select @error('estado') is-invalid @enderror">
                            @foreach (['En ejecución', 'Concluido'] as $opcion)
                                <option value="{{ $opcion }}" @selected(old('estado', $proyecto->estado) === $opcion)>{{ $opcion }}</option>
                            @endforeach
                        </select>
                        @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Guardar</button>
                <a href="{{ $proyecto->exists ? route('admin.proyectos.show', $proyecto) : route('admin.proyectos.index') }}" class="btn btn-link">Cancelar</a>
            </form>
        </div>
    </div>
@endsection
