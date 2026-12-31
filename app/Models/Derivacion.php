<?php

namespace App\Models;

use App\Enums\TipoDestinatario;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * Proveído y derivación de Secretaría General: una por documento (SPEC §3, RN-06).
 */
class Derivacion extends Model
{
    protected $table = 'derivacion';

    protected $primaryKey = 'id_derivacion';

    public $timestamps = false;

    protected $fillable = ['id_documento', 'id_usuario', 'proveido', 'fecha_derivacion'];

    protected function casts(): array
    {
        return [
            'fecha_derivacion' => 'datetime',
        ];
    }

    public function documento(): BelongsTo
    {
        return $this->belongsTo(Documento::class, 'id_documento', 'id_documento');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario', 'id_usuario');
    }

    public function destinatarios(): HasMany
    {
        return $this->hasMany(Destinatario::class, 'id_derivacion', 'id_derivacion');
    }

    public function principal(): HasOne
    {
        return $this->hasOne(Destinatario::class, 'id_derivacion', 'id_derivacion')
            ->where('tipo', TipoDestinatario::Principal->value);
    }

    public function informativos(): HasMany
    {
        return $this->hasMany(Destinatario::class, 'id_derivacion', 'id_derivacion')
            ->where('tipo', TipoDestinatario::Informativo->value);
    }
}
