{{-- Cabecera de página. Sin título, saluda al usuario: es la primera pantalla de su rol. --}}
@props(['titulo' => null, 'subtitulo' => null])
@php
    $titulo ??= match (true) {
        now()->hour < 12 => 'Buenos días',
        now()->hour < 19 => 'Buenas tardes',
        default => 'Buenas noches',
    }.', '.\Illuminate\Support\Str::before(auth()->user()->trabajador->nombres, ' ');
@endphp
<div class="encabezado">
    <div class="encabezado-texto">
        <h1>{{ $titulo }}</h1>
        @if ($subtitulo) <p>{{ $subtitulo }}</p> @endif
    </div>
    @if ($slot->isNotEmpty())
        <div class="encabezado-acciones">{{ $slot }}</div>
    @endif
</div>
