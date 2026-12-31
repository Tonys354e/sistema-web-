@php $erroresRespuesta = $errors->hasAny(['tipo', 'numero', 'fecha', 'destinatario', 'descripcion', 'pdf_respuesta']); @endphp
<div class="modal fade" id="modal-respuesta" tabindex="-1" aria-labelledby="titulo-respuesta" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="POST" action="{{ route('respuestas.store', $documento) }}" enctype="multipart/form-data" class="modal-content" novalidate>
            @csrf
            <div class="modal-header">
                <h2 class="modal-title h5" id="titulo-respuesta">Registrar respuesta</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body row g-3">
                <div class="col-md-4">
                    <label for="r-tipo" class="form-label">Tipo *</label>
                    <select id="r-tipo" name="tipo" class="form-select @error('tipo') is-invalid @enderror" required>
                        <option value="">— Elija —</option>
                        @foreach (\App\Models\Respuesta::TIPOS as $tipo)
                            <option @selected(old('tipo') === $tipo)>{{ $tipo }}</option>
                        @endforeach
                    </select>
                    @error('tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="r-numero" class="form-label">Número</label>
                    <input id="r-numero" name="numero" maxlength="60" value="{{ old('numero') }}" class="form-control @error('numero') is-invalid @enderror">
                    @error('numero') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-md-4">
                    <label for="r-fecha" class="form-label">Fecha *</label>
                    <input type="date" id="r-fecha" name="fecha" max="{{ now()->toDateString() }}" value="{{ old('fecha', now()->toDateString()) }}" class="form-control @error('fecha') is-invalid @enderror" required>
                    @error('fecha') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="r-destinatario" class="form-label">Destinatario</label>
                    <input id="r-destinatario" name="destinatario" maxlength="150" value="{{ old('destinatario') }}" class="form-control @error('destinatario') is-invalid @enderror">
                    @error('destinatario') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="r-descripcion" class="form-label">Descripción</label>
                    <input id="r-descripcion" name="descripcion" maxlength="255" value="{{ old('descripcion') }}" class="form-control @error('descripcion') is-invalid @enderror">
                    @error('descripcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12">
                    <label for="r-pdf" class="form-label">PDF <span class="text-secondary">(opcional, máx. 10 MB)</span></label>
                    <input type="file" id="r-pdf" name="pdf_respuesta" accept="application/pdf,.pdf" class="form-control @error('pdf_respuesta') is-invalid @enderror">
                    @error('pdf_respuesta') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-primary">Guardar respuesta</button>
            </div>
        </form>
    </div>
</div>

@if ($erroresRespuesta)
    @push('scripts')
        <script type="module">
            // Si la validación falló, el formulario se vuelve a abrir con los datos escritos.
            bootstrap.Modal.getOrCreateInstance(document.getElementById('modal-respuesta')).show();
        </script>
    @endpush
@endif
