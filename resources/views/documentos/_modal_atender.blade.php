<div class="modal fade" id="modal-atender" tabindex="-1" aria-labelledby="titulo-atender" aria-hidden="true">
    <div class="modal-dialog">
        <form method="POST" action="{{ route('documentos.atender', $documento) }}" class="modal-content">
            @csrf
            @method('PATCH')
            <div class="modal-header">
                <h2 class="modal-title h5" id="titulo-atender">Marcar {{ $documento->codigo_registro }} como atendido</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Cerrar"></button>
            </div>
            <div class="modal-body">
                <p>Esta acción cierra el trámite y no se puede deshacer.</p>
                <label for="comentario" class="form-label">Comentario <span class="text-secondary">(opcional)</span></label>
                <textarea id="comentario" name="comentario" rows="3" maxlength="1000" class="form-control">{{ old('comentario') }}</textarea>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancelar</button>
                <button type="submit" class="btn btn-success">Marcar como atendido</button>
            </div>
        </form>
    </div>
</div>
