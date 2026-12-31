@extends('layouts.app')

@section('titulo', 'Nueva cuenta')

@section('encabezado')
    <x-encabezado titulo="Nueva cuenta de usuario" subtitulo="Elija al trabajador, su rol y una contraseña inicial." />
@endsection

@section('contenido')
    @if ($trabajadores->isEmpty())
        <div class="alert alert-info">
            Todos los trabajadores activos ya tienen cuenta.
            <a href="{{ route('admin.trabajadores.create') }}" class="alert-link">Registre primero al trabajador</a>.
        </div>
    @else
        <div class="card shadow-sm col-12 col-lg-7">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.usuarios.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="id_trabajador" class="form-label">Trabajador *</label>
                        <select id="id_trabajador" name="id_trabajador" autofocus required class="form-select @error('id_trabajador') is-invalid @enderror">
                            <option value="">— Elija un trabajador sin cuenta —</option>
                            @foreach ($trabajadores as $t)
                                <option value="{{ $t->id_trabajador }}" @selected((string) old('id_trabajador') === (string) $t->id_trabajador)>
                                    {{ $t->apellidos }}, {{ $t->nombres }} – {{ $t->area->nombre }}
                                </option>
                            @endforeach
                        </select>
                        @error('id_trabajador') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    <div class="row g-3 mb-3">
                        <div class="col-md-6">
                            <label for="nombre_usuario" class="form-label">Nombre de usuario *</label>
                            <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="40" required autocomplete="off"
                                   value="{{ old('nombre_usuario') }}" class="form-control @error('nombre_usuario') is-invalid @enderror">
                            @error('nombre_usuario') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="id_rol" class="form-label">Rol *</label>
                            <select id="id_rol" name="id_rol" required class="form-select @error('id_rol') is-invalid @enderror">
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id_rol }}" @selected((string) old('id_rol', $roles->firstWhere('nombre', \App\Enums\RolNombre::Trabajador)?->id_rol) === (string) $rol->id_rol)>
                                        {{ $rol->nombre->value }}
                                    </option>
                                @endforeach
                            </select>
                            @error('id_rol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>

                    <div class="row g-3 mb-4">
                        <div class="col-md-6">
                            <label for="contrasena" class="form-label">Contraseña inicial *</label>
                            <input type="password" id="contrasena" name="contrasena" minlength="8" required autocomplete="new-password"
                                   class="form-control @error('contrasena') is-invalid @enderror">
                            <div class="form-text">Mínimo 8 caracteres. El trabajador deberá cambiarla al ingresar.</div>
                            @error('contrasena') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-md-6">
                            <label for="contrasena_confirmation" class="form-label">Repita la contraseña *</label>
                            <input type="password" id="contrasena_confirmation" name="contrasena_confirmation" required autocomplete="new-password" class="form-control">
                        </div>
                    </div>

                    <button type="submit" class="btn btn-primary">Crear cuenta</button>
                    <a href="{{ route('admin.usuarios.index') }}" class="btn btn-link">Cancelar</a>
                </form>
            </div>
        </div>
    @endif
@endsection
