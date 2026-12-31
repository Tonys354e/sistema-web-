{{-- Tabla sin registros: mensaje y, si corresponde, el botón para crear el primero. --}}
@props(['columnas', 'titulo', 'texto' => null])
<tr class="vacio">
    <td colspan="{{ $columnas }}">
        <strong class="d-block">{{ $titulo }}</strong>
        @if ($texto) <span class="text-secondary">{{ $texto }}</span> @endif
        @if ($slot->isNotEmpty()) <div class="mt-3">{{ $slot }}</div> @endif
    </td>
</tr>
