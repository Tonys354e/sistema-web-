<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Último número usado por año (SPEC §17). Se bloquea con lockForUpdate() al registrar.
 */
class CorrelativoAnual extends Model
{
    protected $table = 'correlativo_anual';

    protected $primaryKey = 'anio';

    public $incrementing = false;

    protected $keyType = 'int';

    public $timestamps = false;

    protected $fillable = ['anio', 'ultimo_numero'];

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'ultimo_numero' => 'integer',
        ];
    }
}
