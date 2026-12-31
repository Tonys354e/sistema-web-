<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Area extends Model
{
    protected $table = 'area';

    protected $primaryKey = 'id_area';

    public $timestamps = false;

    protected $fillable = ['nombre', 'ubicacion', 'estado'];

    public function trabajadores(): HasMany
    {
        return $this->hasMany(Trabajador::class, 'id_area', 'id_area');
    }

    public function scopeActivas(Builder $query): Builder
    {
        return $query->where('estado', 'Activo');
    }
}
