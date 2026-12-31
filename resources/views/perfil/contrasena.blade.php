@extends('layouts.app')

@section('titulo', 'Cambiar contraseña')

@section('encabezado')
    <x-encabezado titulo="Cambiar contraseña" subtitulo="Use al menos 8 caracteres y no la comparta." />
@endsection

@section('contenido')
    <div class="row">
        <div class="col-12 col-md-8 col-lg-5">
            @if (auth()->user()->debe_cambiar_contrasena)
                <div class="alert alert-warning" role="alert">
                    Por seguridad, debe cambiar la contraseña que le entregó el Administrador TI antes de usar el sistema.
                </div>
            @endif

            <div class="card shadow-sm">
                <div class="card-body">
                    <form method="POST" action="{{ route('perfil.contrasena.actualizar') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="contrasena_actual" class="form-label">Contraseña actual</label>
                            <input type="password" id="contrasena_actual" name="contrasena_actual"
                                   class="form-control @error('contrasena_actual') is-invalid @enderror"
                                   autocomplete="current-password" autofocus required>
                            @error('contrasena_actual')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="contrasena_nueva" class="form-label">Nueva contraseña</label>
                            <input type="password" id="contrasena_nueva" name="contrasena_nueva"
                                   class="form-control @error('contrasena_nueva') is-invalid @enderror"
                                   autocomplete="new-password" minlength="8" required>
                            <div class="form-text">Mínimo 8 caracteres.</div>
                            @error('contrasena_nueva')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-4">
                            <label for="contrasena_nueva_confirmation" class="form-label">Repita la nueva contraseña</label>
                            <input type="password" id="contrasena_nueva_confirmation" name="contrasena_nueva_confirmation"
                                   class="form-control" autocomplete="new-password" required>
                        </div>

                        <button type="submit" class="btn btn-primary">Guardar contraseña</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
