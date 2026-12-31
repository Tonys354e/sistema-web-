@extends('layouts.app')

@section('titulo', 'Ingresar')

@section('contenido')
    <div class="ingreso">
        <div class="ingreso-presentacion">
            <img src="{{ Vite::asset('resources/img/emblema-blanco.png') }}" alt="" class="ingreso-emblema">
            <img src="{{ Vite::asset('resources/img/logo-caritas-abancay-blanco.png') }}" alt="Cáritas Abancay" width="640" height="202" class="marca-logo">
            <p class="ingreso-lema">Trámite documentario</p>
        </div>

        <main class="ingreso-formulario">
            <div>
                <h1 class="mb-1">Ingresar al sistema</h1>
                <p class="text-secondary mb-4">Use la cuenta que le entregó el Administrador TI.</p>

                <form method="POST" action="{{ route('login.store') }}" novalidate>
                    @csrf

                    <div class="mb-3">
                        <label for="nombre_usuario" class="form-label">Usuario</label>
                        <input type="text" id="nombre_usuario" name="nombre_usuario"
                               value="{{ old('nombre_usuario') }}" maxlength="40"
                               class="form-control form-control-lg fs-6 @error('nombre_usuario') is-invalid @enderror"
                               autocomplete="username" autofocus required>
                        @error('nombre_usuario')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="contrasena" class="form-label">Contraseña</label>
                        <input type="password" id="contrasena" name="contrasena"
                               class="form-control form-control-lg fs-6 @error('contrasena') is-invalid @enderror"
                               autocomplete="current-password" required>
                        @error('contrasena')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <button type="submit" class="btn btn-primary btn-lg w-100">Ingresar</button>
                </form>

                <p class="text-secondary small mt-4 mb-0">
                    ¿Olvidó su contraseña? Solicítela al Administrador TI.
                </p>
            </div>
        </main>
    </div>
@endsection
