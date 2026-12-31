<div class="card shadow-sm mb-3">
    <div class="card-header"><h2 class="h6 mb-0">Respuestas</h2></div>
    @if ($respuestas->isEmpty())
        <div class="card-body text-secondary">Aún no hay respuestas registradas.</div>
    @else
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead class="table-light">
                    <tr><th>Fecha</th><th>Documento</th><th>Destinatario</th><th>Descripción</th><th>Registrada por</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($respuestas as $r)
                        <tr>
                            <td class="text-nowrap">{{ $r->fecha->format('d/m/Y') }}</td>
                            <td>{{ $r->tipo }} {{ $r->numero }}</td>
                            <td>{{ $r->destinatario ?? '—' }}</td>
                            <td>{{ $r->descripcion ?? '—' }}</td>
                            <td>{{ $r->trabajador->nombreCompleto() }}</td>
                            <td class="text-end">
                                @if ($r->ruta_pdf)
                                    <a href="{{ route('respuestas.pdf', $r) }}" class="btn btn-sm btn-outline-primary">PDF</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
