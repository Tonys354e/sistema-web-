<?php

namespace Database\Seeders;

use App\Models\Area;
use Illuminate\Database\Seeder;

/**
 * Las 10 áreas de Cáritas Abancay y su ubicación (SPEC §12, §20).
 */
class AreaSeeder extends Seeder
{
    public const AREAS = [
        'Mesa de Partes' => 'Piso 1',
        'Gerencia de Administración' => 'Piso 1',
        'Jefatura de Contabilidad' => 'Piso 1',
        'Tesorería' => 'Piso 1',
        'Logística' => 'Piso 1',
        'Secretaría General' => 'Piso 2',
        'Pre-inversión' => 'Piso 2',
        'Proyectos' => 'Pisos 2 y 3, y edificio de al frente',
        'Infraestructura' => 'Piso 3',
        'Asesoría Legal' => 'Piso 3',
    ];

    public function run(): void
    {
        foreach (self::AREAS as $nombre => $ubicacion) {
            Area::query()->firstOrCreate(['nombre' => $nombre], ['ubicacion' => $ubicacion]);
        }
    }
}
