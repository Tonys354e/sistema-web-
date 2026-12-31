{{-- Proveído y destinatarios: los ven todos los que pueden abrir la ficha (SPEC §5.4). --}}
<div class="card shadow-sm mb-3">
    <div class="card-header"><h2 class="h6 mb-0">Proveído y destinatarios</h2></div>
    <div class="card-body">
        <p class="proveido">{{ $derivacion->proveido }}</p>
        <p class="text-secondary small">
            {{ $derivacion->usuario->trabajador->nombreCompleto() }}, {{ $derivacion->fecha_derivacion->format('d/m/Y H:i') }}
        </p>
        <ul class="list-unstyled mb-0">
            @foreach ($derivacion->destinatarios->sortByDesc(fn ($d) => $d->esPrincipal()) as $destinatario)
                <li class="destinatario">
                    <x-persona :nombre="$destinatario->trabajador->nombreCompleto()" :detalle="$destinatario->trabajador->area->nombre" />
                    <span @class(['badge', 'text-bg-dark' => $destinatario->esPrincipal(), 'text-bg-light' => ! $destinatario->esPrincipal()])>{{ $destinatario->tipo->value }}</span>
                    @if ($destinatario->fecha_visto)
                        <span class="text-secondary small">(visto el {{ $destinatario->fecha_visto->format('d/m/Y H:i') }})</span>
                    @endif
                </li>
            @endforeach
        </ul>
    </div>
</div>
