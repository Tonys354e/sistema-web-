@extends('layouts.app')

@section('titulo', 'Mis documentos')

@section('encabezado')
    {{-- Para el Trabajador es la primera pantalla: lo saluda. --}}
    <x-encabezado :titulo="auth()->user()->rutaInicio() === 'bandeja.index' ? null : 'Mis documentos'" :subtitulo="'Lo que le han derivado'.($nuevos > 0 ? ' ('.$nuevos.' '.($nuevos === 1 ? 'nuevo' : 'nuevos').')' : '').'.'" />
@endsection

@section('contenido')
    <nav class="conteos" aria-label="Mis documentos por situación">
        @foreach (['pendientes' => ['Pendientes', 'proceso', 'Debe atenderlos usted'], 'atendidos' => ['Atendidos', 'atendido', 'Trámites que ya cerró'], 'informativos' => ['Informativos', 'ver', 'Solo para su conocimiento']] as $clave => [$etiqueta, $icono, $nota])
            <x-conteo :etiqueta="$etiqueta" :numero="$totales[$clave]" :icono="$icono" :nota="$nota"
                      :href="route('bandeja.index', ['pestana' => $clave])" :activo="$pestana === $clave" />
        @endforeach
    </nav>

    <div class="card shadow-sm">
        <div class="card-header"><h2 class="h6 mb-0">{{ ['pendientes' => 'Pendientes', 'atendidos' => 'Atendidos', 'informativos' => 'Informativos'][$pestana] }}</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Código</th><th>Asunto</th><th>Mi papel</th><th>Estado</th><th>Antigüedad</th><th></th></tr>
                </thead>
                <tbody>
                    @forelse ($destinos as $destino)
                        @php
                            $doc = $destino->derivacion->documento;
                            $esNuevo = in_array($destino->id_destinatario, $idsNuevos, true);
                        @endphp
                        <tr @class(['fw-bold' => $esNuevo])>
                            <td>
                                <x-codigo :documento="$doc" />
                                @if ($esNuevo) <span class="badge text-bg-dark ms-1">Nuevo</span> @endif
                            </td>
                            <td>{{ \Illuminate\Support\Str::limit($doc->asunto, 80) }}</td>
                            <td>{{ $destino->tipo->value }}</td>
                            <td>@include('partials.estado-documento', ['estado' => $doc->estado])</td>
                            <td class="antiguedad text-nowrap">{{ $doc->antiguedad() }}</td>
                            <td class="text-end"><a href="{{ route('documentos.show', $doc) }}" class="btn btn-sm btn-outline-secondary enlace-fila">Abrir</a></td>
                        </tr>
                    @empty
                        <x-vacio columnas="6" titulo="No tiene documentos en esta pestaña" texto="Cuando le deriven un documento, aparecerá aquí." />
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="mt-3">{{ $destinos->links() }}</div>
@endsection
