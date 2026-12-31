<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoDocumento extends Model
{
    protected $table = 'tipo_documento';

    protected $primaryKey = 'id_tipo';

    public $timestamps = false;

    protected $fillable = ['nombre'];

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'id_tipo', 'id_tipo');
    }

    public function observaciones(): HasMany
    {
        return $this->hasMany(ObservacionIngreso::class, 'id_tipo', 'id_tipo');
    }
}
