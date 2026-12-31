{{-- Campos del documento, compartidos por registro y corrección (SPEC §16.2). --}}
<div class="row g-3">
    <div class="col-md-4">
        <label for="fecha_recepcion" class="form-label">Fecha de recepción *</label>
        <input type="date" id="fecha_recepcion" name="fecha_recepcion" required max="{{ now()->toDateString() }}"
               value="{{ old('fecha_recepcion', $documento?->fecha_recepcion?->toDateString() ?? now()->toDateString()) }}"
               class="form-control @error('fecha_recepcion') is-invalid @enderror">
        @error('fecha_recepcion') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="id_tipo" class="form-label">Tipo de documento *</label>
        <select id="id_tipo" name="id_tipo" required class="form-select @error('id_tipo') is-invalid @enderror"
                @if (! $documento) autofocus @endif>
            <option value="">— Elija —</option>
            @foreach ($tipos as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_tipo', $documento?->id_tipo) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
        @error('id_tipo') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-4">
        <label for="numero_documento" class="form-label">N.º del documento</label>
        <input type="text" id="numero_documento" name="numero_documento" maxlength="60" placeholder="Oficio N.º 00582-2026"
               value="{{ old('numero_documento', $documento?->numero_documento) }}"
               class="form-control @error('numero_documento') is-invalid @enderror">
        @error('numero_documento') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="remitente" class="form-label">Remitente *</label>
        <input type="text" id="remitente" name="remitente" maxlength="150" required
               value="{{ old('remitente', $documento?->remitente) }}"
               class="form-control @error('remitente') is-invalid @enderror">
        @error('remitente') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="dirigido_a" class="form-label">Dirigido a</label>
        <input type="text" id="dirigido_a" name="dirigido_a" maxlength="150"
               value="{{ old('dirigido_a', $documento?->dirigido_a) }}"
               class="form-control @error('dirigido_a') is-invalid @enderror">
        @error('dirigido_a') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label for="asunto" class="form-label">Asunto *</label>
        <input type="text" id="asunto" name="asunto" maxlength="255" required
               value="{{ old('asunto', $documento?->asunto) }}"
               class="form-control @error('asunto') is-invalid @enderror">
        @error('asunto') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-md-6">
        <label for="id_proyecto" class="form-label">Proyecto relacionado</label>
        <select id="id_proyecto" name="id_proyecto" class="form-select @error('id_proyecto') is-invalid @enderror">
            <option value="">— Ninguno —</option>
            @foreach ($proyectos as $id => $nombre)
                <option value="{{ $id }}" @selected((string) old('id_proyecto', $documento?->id_proyecto) === (string) $id)>{{ $nombre }}</option>
            @endforeach
        </select>
        @error('id_proyecto') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
