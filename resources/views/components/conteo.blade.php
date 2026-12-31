{{-- Tarjeta con un conteo real. Con enlace, sirve además para filtrar la lista. --}}
@props(['etiqueta', 'numero', 'icono', 'nota' => null, 'href' => null, 'activo' => false])
@php $marca = $href ? 'a' : 'div'; @endphp
<{{ $marca }} @if ($href) href="{{ $href }}" @endif @if ($activo) aria-current="true" @endif {{ $attributes->class(['conteo', 'activo' => $activo]) }}>
    <x-icono :nombre="$icono" />
    <strong class="conteo-numero">{{ $numero }}</strong>
    <span class="conteo-etiqueta">{{ $etiqueta }}</span>
    @if ($nota) <span class="conteo-nota">{{ $nota }}</span> @endif
</{{ $marca }}>
