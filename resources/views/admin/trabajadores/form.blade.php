@extends('layouts.app')

@section('titulo', $trabajador->exists ? 'Editar trabajador' : 'Nuevo trabajador')

@section('encabezado')
    <x-encabezado :titulo="$trabajador->exists ? 'Editar trabajador' : 'Nuevo trabajador'" />
@endsection

@section('contenido')
    <form method="POST" novalidate
          action="{{ $trabajador->exists ? route('admin.trabajadores.update', $trabajador) : route('admin.trabajadores.store') }}">
        @csrf
        @if ($trabajador->exists) @method('PUT') @endif

        <div class="row g-3">
            <div class="col-12 col-lg-7">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-md-6">
                                <label for="nombres" class="form-label">Nombres *</label>
                                <input type="text" id="nombres" name="nombres" maxlength="80" autofocus required
                                       value="{{ old('nombres', $trabajador->nombres) }}"
                                       class="form-control @error('nombres') is-invalid @enderror">
                                @error('nombres') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="apellidos" class="form-label">Apellidos *</label>
                                <input type="text" id="apellidos" name="apellidos" maxlength="80" required
                                       value="{{ old('apellidos', $trabajador->apellidos) }}"
                                       class="form-control @error('apellidos') is-invalid @enderror">
                                @error('apellidos') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="cargo" class="form-label">Cargo</label>
                                <input type="text" id="cargo" name="cargo" maxlength="80"
                                       value="{{ old('cargo', $trabajador->cargo) }}"
                                       class="form-control @error('cargo') is-invalid @enderror">
                                @error('cargo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-md-6">
                                <label for="id_area" class="form-label">Área *</label>
                                <select id="id_area" name="id_area" required class="form-select @error('id_area') is-invalid @enderror">
                                    <option value="">— Elija un área —</option>
                                    @foreach ($areas as $area)
                                        <option value="{{ $area->id_area }}" @selected((string) old('id_area', $trabajador->id_area) === (string) $area->id_area)>
                                            {{ $area->nombre }} ({{ $area->ubicacion }})
                                        </option>
                                    @endforeach
                                </select>
                                <div class="form-text">La ubicación del trabajador es la de su área.</div>
                                @error('id_area') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12">
                                <label for="correo" class="form-label">Correo electrónico</label>
                                <input type="email" id="correo" name="correo" maxlength="120"
                                       value="{{ old('correo', $trabajador->correo) }}"
                                       class="form-control @error('correo') is-invalid @enderror">
                                <div class="form-text">Se usa para avisarle cuando se le derive un documento. Sin correo, solo verá el aviso en su bandeja.</div>
                                @error('correo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-5">
                <div class="card shadow-sm">
                    <div class="card-body">
                        <h2 class="h6">Proyectos asignados</h2>
                        @forelse ($proyectos as $proyecto)
                            @php $asignado = in_array($proyecto->id_proyecto, $asignados, true); @endphp
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="proyectos[]"
                                       id="proyecto-{{ $proyecto->id_proyecto }}" value="{{ $proyecto->id_proyecto }}"
                                       @checked($asignado || in_array((string) $proyecto->id_proyecto, (array) old('proyectos', []), true))
                                       @disabled($asignado)>
                                <label class="form-check-label" for="proyecto-{{ $proyecto->id_proyecto }}">
                                    {{ $proyecto->nombre }}
                                    @if ($proyecto->estado !== 'En ejecución')
                                        <span class="text-secondary small">({{ $proyecto->estado }})</span>
                                    @endif
                                </label>
                            </div>
                        @empty
                            <p class="text-secondary mb-0">No hay proyectos registrados.</p>
                        @endforelse
                        @error('proyectos.*') <div class="text-danger small">{{ $message }}</div> @enderror
                    </div>
                </div>
            </div>
        </div>

        <div class="mt-3">
            <button type="submit" class="btn btn-primary">Guardar</button>
            <a href="{{ route('admin.trabajadores.index') }}" class="btn btn-link">Cancelar</a>
        </div>
    </form>
@endsection
