<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Exceptions\ReglaNegocioException;
use App\Models\Documento;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;

/**
 * CU-05 — El Responsable Principal cierra el trámite (SPEC §9, §10, RN-05).
 */
class AtencionService
{
    public function __construct(private readonly HistorialService $historial) {}

    public function marcarAtendido(Documento $documento, ?string $comentario, Usuario $usuario): void
    {
        DB::transaction(function () use ($documento, $comentario, $usuario) {
            $documento = Documento::query()->whereKey($documento->getKey())->lockForUpdate()->firstOrFail();

            if (! $documento->estado->puedeTransicionarA(EstadoDocumento::Atendido)) {
                throw new ReglaNegocioException("El documento {$documento->codigo_registro} no está «Derivado»: no se puede marcar como atendido.");
            }

            $documento->update(['estado' => EstadoDocumento::Atendido, 'fecha_cierre' => now()]);

            $this->historial->registrar($documento, AccionHistorial::Atencion, filled($comentario) ? $comentario : 'Marcado como atendido', $usuario);
        });
    }
}
