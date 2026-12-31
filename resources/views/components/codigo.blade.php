{{-- Código de registro y, debajo, el tipo de documento. --}}
@props(['documento', 'detalle' => null])
<span class="codigo">
    <strong class="codigo-numero">{{ $documento->codigo_registro }}</strong>
    @if ($detalle) <span class="detalle">{{ $detalle }}</span> @endif
</span>
