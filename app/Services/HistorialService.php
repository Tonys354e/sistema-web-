<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\Usuario;

/**
 * Único punto de escritura del historial (SPEC §14, §18, RNF-03).
 * Debe llamarse dentro de la misma transacción que la acción que registra.
 */
class HistorialService
{
    public function registrar(Documento $documento, AccionHistorial $accion, ?string $detalle, Usuario $usuario): Historial
    {
        return Historial::query()->create([
            'id_documento' => $documento->id_documento,
            'id_usuario' => $usuario->id_usuario,
            'accion' => $accion,
            'detalle' => $detalle,
            'fecha_hora' => now(),
        ]);
    }
}
