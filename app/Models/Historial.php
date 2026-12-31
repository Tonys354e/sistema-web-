<?php

namespace App\Models;

use App\Enums\AccionHistorial;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

/**
 * Auditoría inmutable (SPEC §18, RNF-03).
 * Solo HistorialService escribe aquí. Nunca se actualiza ni se borra.
 */
class Historial extends Model
{
    protected $table = 'historial';

    protected $primaryKey = 'id_historial';

    public $timestamps = false;

    protected $fillable = ['id_documento', 'id_usuario', 'accion', 'detalle', 'fecha_hora'];

    protected function casts(): array
    {
        return [
            'accion' => AccionHistorial::class,
            'fecha_hora' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::updating(function () {
            throw new LogicException('El historial no se puede modificar.');
        });

        static::deleting(function () {
            throw new LogicException('El historial no se puede eliminar.');
        });
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'id_documento', 'id_documento');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }
}
