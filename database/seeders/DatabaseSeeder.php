<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Datos iniciales de producción (SPEC §20). Se pueden ejecutar más de una vez sin duplicar.
     * DemoSeeder y PruebaCargaSeeder son solo para desarrollo y nunca se llaman desde aquí.
     */
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
            AreaSeeder::class,
            TipoDocumentoSeeder::class,
            CorrelativoAnualSeeder::class,
        ]);
    }
}
