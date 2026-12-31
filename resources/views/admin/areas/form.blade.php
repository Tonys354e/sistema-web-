@extends('layouts.app')

@section('titulo', $area->exists ? 'Editar área' : 'Nueva área')

@section('encabezado')
    <x-encabezado :titulo="$area->exists ? 'Editar área' : 'Nueva área'" />
@endsection

@section('contenido')
    <div class="card shadow-sm col-12 col-lg-6">
        <div class="card-body">
            <form method="POST" action="{{ $area->exists ? route('admin.areas.update', $area) : route('admin.areas.store') }}" novalidate>
                @csrf
                @if ($area->exists) @method('PUT') @endif

                <div class="mb-3">
                    <label for="nombre" class="form-label">Nombre *</label>
                    <input type="text" id="nombre" name="nombre" maxlength="80" autofocus required
                           value="{{ old('nombre', $area->nombre) }}"
                           class="form-control @error('nombre') is-invalid @enderror">
                    @error('nombre') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-3">
                    <label for="ubicacion" class="form-label">Ubicación *</label>
                    <input type="text" id="ubicacion" name="ubicacion" maxlength="60" required
                           value="{{ old('ubicacion', $area->ubicacion) }}" placeholder="Piso 1, Piso 2, Piso 3, Edificio de al frente"
                           class="form-control @error('ubicacion') is-invalid @enderror">
                    @error('ubicacion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <div class="mb-4">
                    <label for="estado" class="form-label">Estado *</label>
                    <select id="estado" name="estado" class="form-select @error('estado') is-invalid @enderror">
                        @foreach (['Activo', 'Inactivo'] as $opcion)
                            <option value="{{ $opcion }}" @selected(old('estado', $area->estado) === $opcion)>{{ $opcion }}</option>
                        @endforeach
                    </select>
                    @error('estado') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>

                <button type="submit" class="btn btn-primary">Guardar</button>
                <a href="{{ route('admin.areas.index') }}" class="btn btn-link">Cancelar</a>
            </form>
        </div>
    </div>
@endsection
