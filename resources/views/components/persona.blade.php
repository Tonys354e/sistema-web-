{{-- Nombre de una persona y, debajo, su área o cargo. --}}
@props(['nombre', 'detalle' => null])
<span {{ $attributes->class('persona') }}>
    <span class="persona-nombre">{{ $nombre }}</span>
    @if ($detalle) <span class="detalle">{{ $detalle }}</span> @endif
</span>
