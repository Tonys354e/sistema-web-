{{-- RN-15: lista de documentos «Derivado» que impiden desactivar al trabajador o su cuenta. --}}
@if (session('pendientes'))
    <div class="alert alert-warning" role="alert">
        <p class="mb-2">
            No se puede desactivar porque es Responsable Principal de documentos que aún están «Derivado».
            Primero deben marcarse como atendidos:
        </p>
        <ul class="mb-0">
            @foreach (session('pendientes') as $doc)
                <li><strong>{{ $doc['codigo_registro'] }}</strong> — {{ $doc['asunto'] }}</li>
            @endforeach
        </ul>
    </div>
@endif
