@extends('layouts.app')

@section('titulo', 'Correlativo anual')

@section('encabezado')
    <x-encabezado titulo="Correlativo anual" subtitulo="Desde qué número continúa el registro de cada año." />
@endsection

@section('contenido')
    <div class="row g-3">
        <div class="col-12 col-lg-5">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Continuar la numeración del cuaderno</h2></div>
                <div class="card-body">
                    <p class="text-secondary small">
                        Escriba el <strong>último número anotado en el cuaderno</strong>. El sistema seguirá desde el siguiente.
                        Solo se puede cambiar mientras no haya documentos registrados en ese año.
                    </p>

                    <form method="POST" action="{{ route('admin.correlativo.update') }}" novalidate>
                        @csrf
                        @method('PUT')

                        <div class="mb-3">
                            <label for="anio" class="form-label">Año *</label>
                            <select id="anio" name="anio" class="form-select @error('anio') is-invalid @enderror">
                                @foreach ($anios as $anio)
                                    <option value="{{ $anio }}" @selected((int) old('anio', $anios[0]) === $anio)>{{ $anio }}</option>
                                @endforeach
                            </select>
                            @error('anio') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="ultimo_numero" class="form-label">Último número del cuaderno *</label>
                            <input type="number" id="ultimo_numero" name="ultimo_numero" min="0" max="9998" required
                                   value="{{ old('ultimo_numero', $actual?->ultimo_numero) }}"
                                   class="form-control @error('ultimo_numero') is-invalid @enderror">
                            @error('ultimo_numero') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>

                        <button type="submit" class="btn btn-primary">Guardar</button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-7">
            <div class="card shadow-sm">
                <div class="card-header"><h2 class="h6 mb-0">Correlativos registrados</h2></div>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr><th>Año</th><th class="text-end">Último número</th><th>Siguiente código</th><th class="text-end">Documentos</th></tr>
                        </thead>
                        <tbody>
                            @forelse ($correlativos as $c)
                                <tr>
                                    <td>{{ $c['anio'] }}</td>
                                    <td class="text-end">{{ $c['ultimo_numero'] }}</td>
                                    <td><strong>{{ $c['siguiente'] }}</strong></td>
                                    <td class="text-end">{{ $c['documentos'] }}</td>
                                </tr>
                            @empty
                                <x-vacio columnas="4" titulo="Aún no hay correlativos" texto="Se crean al guardar el último número del cuaderno." />
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
@endsection
