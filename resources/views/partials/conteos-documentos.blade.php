{{-- Conteos reales por estado, para los roles que ven todos los documentos (SPEC §5.4). --}}
<nav class="conteos" aria-label="Documentos por estado">
    @foreach ($cifras as [$etiqueta, $icono, $numero, $href, $activo])
        <x-conteo :etiqueta="$etiqueta" :icono="$icono" :numero="$numero" :href="$href" :activo="$activo" />
    @endforeach
</nav>
