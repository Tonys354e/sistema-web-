<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Proyecto extends Model
{
    use HasFactory;

    protected $table = 'proyecto';

    protected $primaryKey = 'id_proyecto';

    public $timestamps = false;

    protected $fillable = ['nombre', 'descripcion', 'fecha_aprobacion', 'estado'];

    protected function casts(): array
    {
        return [
            'fecha_aprobacion' => 'date',
        ];
    }

    public function trabajadores(): BelongsToMany
    {
        return $this->belongsToMany(Trabajador::class, 'trabajador_proyecto', 'id_proyecto', 'id_trabajador')
            ->withPivot('fecha_asignacion');
    }

    /**
     * Asigna trabajadores nuevos con fecha de hoy; conserva las asignaciones existentes y su fecha.
     *
     * @param  array<int, int|string>  $idsTrabajador
     */
    public function asignarTrabajadores(array $idsTrabajador): void
    {
        $nuevos = array_diff(array_map('intval', $idsTrabajador), $this->trabajadores()->pluck('trabajador.id_trabajador')->all());

        $this->trabajadores()->attach(array_fill_keys($nuevos, ['fecha_asignacion' => now()->toDateString()]));
    }

    public function documentos(): HasMany
    {
        return $this->hasMany(Documento::class, 'id_proyecto', 'id_proyecto');
    }
}
