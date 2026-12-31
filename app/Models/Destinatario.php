<?php

namespace App\Models;

use App\Enums\TipoDestinatario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Responsable Principal o Destinatario Informativo de una derivación (SPEC §3).
 * principal_de es columna generada: no está en $fillable.
 */
class Destinatario extends Model
{
    protected $table = 'destinatario';

    protected $primaryKey = 'id_destinatario';

    public $timestamps = false;

    protected $fillable = ['id_derivacion', 'id_trabajador', 'tipo', 'fecha_visto'];

    protected function casts(): array
    {
        return [
            'tipo' => TipoDestinatario::class,
            'fecha_visto' => 'datetime',
        ];
    }

    public function derivacion(): BelongsTo
    {
        return $this->belongsTo(Derivacion::class, 'id_derivacion', 'id_derivacion');
    }

    public function trabajador(): BelongsTo
    {
        return $this->belongsTo(Trabajador::class, 'id_trabajador', 'id_trabajador');
    }

    public function esPrincipal(): bool
    {
        return $this->tipo === TipoDestinatario::Principal;
    }
}
