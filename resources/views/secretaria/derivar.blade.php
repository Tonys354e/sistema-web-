@extends('layouts.app')

@section('titulo', "Derivar {$documento->codigo_registro}")

@section('encabezado')
    <x-encabezado :titulo="'Derivar documento '.$documento->codigo_registro" :subtitulo="$documento->asunto" />
@endsection

@section('contenido')
    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <p class="mb-1"><strong>Remitente:</strong> {{ $documento->remitente }}</p>
            <p class="mb-1"><strong>Asunto:</strong> {{ $documento->asunto }}</p>
            <p class="mb-0">
                <strong>Recibido:</strong> {{ $documento->fecha_recepcion->format('d/m/Y') }}
                @if ($documento->numero_documento) · {{ $documento->numero_documento }} @endif
                @if ($documento->ruta_pdf) · <a href="{{ route('documentos.pdf', $documento) }}">Ver PDF</a> @endif
            </p>
        </div>
    </div>

    <form method="POST" action="{{ route('derivaciones.store', $documento) }}" novalidate>
        @csrf

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <label for="proveido" class="form-label">1. Proveído (instrucción) *</label>
                <textarea id="proveido" name="proveido" rows="3" maxlength="5000" required autofocus
                          class="form-control @error('proveido') is-invalid @enderror">{{ old('proveido') }}</textarea>
                @error('proveido') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-body">
                <label for="id_principal" class="form-label">2. Responsable Principal (uno solo) *</label>
                <div class="row g-2 mb-2">
                    <div class="col-12 col-md-auto d-flex align-items-center gap-3">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="filtro" form="sin-envio" id="filtro-area" value="area" checked>
                            <label class="form-check-label" for="filtro-area">Área</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="radio" name="filtro" form="sin-envio" id="filtro-proyecto" value="proyecto">
                            <label class="form-check-label" for="filtro-proyecto">Proyecto</label>
                        </div>
                    </div>
                    <div class="col-12 col-md">
                        <select id="lista-area" class="form-select" aria-label="Filtrar por área">
                            <option value="">Todas las áreas</option>
                            @foreach ($areas as $id => $nombre) <option value="{{ $id }}">{{ $nombre }}</option> @endforeach
                        </select>
                        <select id="lista-proyecto" class="form-select d-none" aria-label="Filtrar por proyecto">
                            <option value="">Todos los proyectos</option>
                            @foreach ($proyectos as $id => $nombre) <option value="{{ $id }}">{{ $nombre }}</option> @endforeach
                        </select>
                    </div>
                    <div class="col-12 col-md">
                        <input type="search" id="buscar-principal" class="form-control" placeholder="Buscar por nombre" aria-label="Buscar responsable por nombre">
                    </div>
                </div>
                <select id="id_principal" name="id_principal" required class="form-select @error('id_principal') is-invalid @enderror">
                    <option value="">— Elija —</option>
                    @foreach ($principales as $t)
                        <option value="{{ $t->id_trabajador }}" data-area="{{ $t->id_area }}" data-proyectos="{{ $t->proyectos->pluck('id_proyecto')->implode(',') }}"
                                @selected((string) old('id_principal') === (string) $t->id_trabajador)>{{ $t->nombreCompleto() }} – {{ $t->area->nombre }}</option>
                    @endforeach
                </select>
                @error('id_principal') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">Solo aparecen trabajadores activos con cuenta activa.</div>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <fieldset class="card-body">
                <legend class="form-label fs-6">3. Destinatarios informativos (opcional)</legend>
                <input type="search" id="buscar-informativos" class="form-control mb-2" placeholder="Buscar por nombre o área" aria-label="Buscar destinatarios informativos">
                <div class="lista-casillas">
                    @foreach ($trabajadores as $t)
                        <div class="form-check" data-informativo>
                            <input class="form-check-input" type="checkbox" name="informativos[]" id="inf-{{ $t->id_trabajador }}" value="{{ $t->id_trabajador }}"
                                   @checked(in_array((string) $t->id_trabajador, array_map('strval', (array) old('informativos', [])), true))>
                            <label class="form-check-label" for="inf-{{ $t->id_trabajador }}">{{ $t->nombreCompleto() }} – {{ $t->area->nombre }}</label>
                        </div>
                    @endforeach
                </div>
                @if ($errors->has('informativos') || $errors->has('informativos.*'))
                    <div class="text-danger small mt-1">{{ $errors->first('informativos') ?: $errors->first('informativos.*') }}</div>
                @endif
                <div class="form-text">Recibirán solo la copia de la primera cara.</div>
            </fieldset>
        </div>

        <div class="d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-primary btn-lg">Confirmar derivación</button>
            <a href="{{ route('secretaria.bandeja') }}" class="btn btn-outline-secondary btn-lg">Cancelar</a>
        </div>
        <p class="text-secondary small mt-2 mb-0">Se avisará al responsable y a los informados (bandeja y correo).</p>
    </form>
@endsection

@push('scripts')
    <script>
        (function () {
            const $ = (id) => document.getElementById(id);
            const normalizar = (texto) => texto.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLowerCase();
            const principal = $('id_principal');
            const opciones = Array.from(principal.options);
            const informativos = Array.from(document.querySelectorAll('[data-informativo]'));

            // Limita la lista de responsables por área o proyecto y por nombre. El ya elegido nunca se pierde.
            function filtrarPrincipales() {
                const porProyecto = $('filtro-proyecto').checked;
                $('lista-area').classList.toggle('d-none', porProyecto);
                $('lista-proyecto').classList.toggle('d-none', !porProyecto);

                const grupo = (porProyecto ? $('lista-proyecto') : $('lista-area')).value;
                const texto = normalizar($('buscar-principal').value.trim());
                const elegido = principal.value;

                principal.replaceChildren(...opciones.filter((o) => {
                    if (o.value === '' || o.value === elegido) return true;
                    const enGrupo = grupo === '' || (porProyecto ? o.dataset.proyectos.split(',').includes(grupo) : o.dataset.area === grupo);
                    return enGrupo && normalizar(o.textContent).includes(texto);
                }));
                principal.value = elegido;
            }

            // El Principal elegido no puede marcarse también como informativo.
            function filtrarInformativos() {
                const texto = normalizar($('buscar-informativos').value.trim());
                informativos.forEach((fila) => {
                    const casilla = fila.querySelector('input');
                    const esPrincipal = principal.value !== '' && casilla.value === principal.value;
                    if (esPrincipal) casilla.checked = false;
                    casilla.disabled = esPrincipal;
                    fila.classList.toggle('d-none', esPrincipal || (!casilla.checked && !normalizar(fila.textContent).includes(texto)));
                });
            }

            ['filtro-area', 'filtro-proyecto', 'lista-area', 'lista-proyecto'].forEach((id) => $(id).addEventListener('change', filtrarPrincipales));
            $('buscar-principal').addEventListener('input', filtrarPrincipales);
            $('buscar-informativos').addEventListener('input', filtrarInformativos);
            principal.addEventListener('change', filtrarInformativos);
            filtrarPrincipales();
            filtrarInformativos();
        })();
    </script>
@endpush
