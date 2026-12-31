@extends('layouts.app')

@section('titulo', 'Editar cuenta')

@section('encabezado')
    <x-encabezado :titulo="'Cuenta «'.$usuario->nombre_usuario.'»'" :subtitulo="$usuario->trabajador->nombreCompleto().' – '.$usuario->trabajador->area->nombre">
        @include('partials.estado', ['estado' => $usuario->estado])
    </x-encabezado>
@endsection

@section('contenido')
    <div class="row g-3">
        <div class="col-12 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Datos de la cuenta</h2></div>
                <div class="card-body">
                    <form method="POST" action="{{ route('admin.usuarios.update', $usuario) }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="nombre_usuario" class="form-label">Nombre de usuario *</label>
                            <input type="text" id="nombre_usuario" name="nombre_usuario" maxlength="40" required autocomplete="off"
                                   value="{{ old('nombre_usuario', $usuario->nombre_usuario) }}"
                                   class="form-control @error('nombre_usuario') is-invalid @enderror">
                            @error('nombre_usuario') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="id_rol" class="form-label">Rol *</label>
                            <select id="id_rol" name="id_rol" required class="form-select @error('id_rol') is-invalid @enderror"
                                    @disabled($usuario->is(auth()->user()))>
                                @foreach ($roles as $rol)
                                    <option value="{{ $rol->id_rol }}" @selected((string) old('id_rol', $usuario->id_rol) === (string) $rol->id_rol)>{{ $rol->nombre->value }}</option>
                                @endforeach
                            </select>
                            @if ($usuario->is(auth()->user()))
                                <input type="hidden" name="id_rol" value="{{ $usuario->id_rol }}">
                                <div class="form-text">No puede cambiar el rol de su propia cuenta.</div>
                            @endif
                            @error('id_rol') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Guardar</button>
                        <a href="{{ route('admin.usuarios.index') }}" class="btn btn-link">Cancelar</a>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Restablecer contraseña</h2></div>
                <div class="card-body">
                    <p class="text-secondary small">
                        Fije una contraseña temporal y entréguela al trabajador. Deberá cambiarla en su siguiente ingreso.
                    </p>
                    <form method="POST" action="{{ route('admin.usuarios.contrasena', $usuario) }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="contrasena" class="form-label">Contraseña temporal *</label>
                            <input type="password" id="contrasena" name="contrasena" minlength="8" required autocomplete="new-password"
                                   class="form-control @error('contrasena') is-invalid @enderror">
                            @error('contrasena') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="mb-3">
                            <label for="contrasena_confirmation" class="form-label">Repita la contraseña *</label>
                            <input type="password" id="contrasena_confirmation" name="contrasena_confirmation" required autocomplete="new-password" class="form-control">
                        </div>

                        <button type="submit" class="btn btn-outline-primary">Restablecer contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
