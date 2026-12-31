<?php

namespace Database\Seeders;

use App\Enums\RolNombre;
use App\Models\Rol;
use Illuminate\Database\Seeder;

/**
 * Los 4 roles fijos (SPEC §12, §20).
 */
class RolSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RolNombre::cases() as $rol) {
            Rol::query()->firstOrCreate(
                ['nombre' => $rol->value],
                ['descripcion' => $rol->descripcion()],
            );
        }
    }
}
