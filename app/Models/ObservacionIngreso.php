<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Documento observado o rechazado en Mesa de Partes (SPEC §3, R8).
 * No es un documento: no tiene número ni flujo.
 */
class ObservacionIngreso extends Model
{
    protected $table = 'observacion_ingreso';

    protected $primaryKey = 'id_observacion';

    public $timestamps = false;

    protected $fillable = ['id_usuario', 'id_tipo', 'remitente', 'asunto', 'tipo', 'motivo', 'fecha'];

    protected function casts(): array
    {
        return [
            'fecha' => 'datetime',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function tipoDocumento(): BelongsTo
    {
        return $this->belongsTo(TipoDocumento::class, 'id_tipo', 'id_tipo');
    }
}
