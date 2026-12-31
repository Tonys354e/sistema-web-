{{-- Avance del trámite: Registrado → Derivado → Atendido (SPEC §9). Solo muestra lo ya ocurrido. --}}
@php
    $etapas = [
        'Registrado' => $documento->fecha_registro,
        'Derivado' => $documento->derivacion?->fecha_derivacion,
        'Atendido' => $documento->fecha_cierre,
    ];
@endphp
<ol class="card shadow-sm card-body mb-3 avance" aria-label="Avance del trámite">
    @foreach ($etapas as $etapa => $fecha)
        <li @class(['pendiente' => ! $fecha])>
            @include('partials.estado-documento', ['estado' => $fecha ? $etapa : null, 'texto' => $etapa])
            <span class="avance-fecha">{{ $fecha?->format('d/m/Y H:i') ?? 'Pendiente' }}</span>
        </li>
    @endforeach
</ol>
