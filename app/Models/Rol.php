<?php

namespace App\Models;

use App\Enums\RolNombre;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Rol extends Model
{
    protected $table = 'rol';

    protected $primaryKey = 'id_rol';

    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion'];

    protected function casts(): array
    {
        return [
            'nombre' => RolNombre::class,
        ];
    }

    public function usuarios(): HasMany
    {
        return $this->hasMany(Usuario::class, 'id_rol', 'id_rol');
    }

    public static function idDe(RolNombre $rol): int
    {
        return (int) static::query()->where('nombre', $rol->value)->value('id_rol');
    }
}
