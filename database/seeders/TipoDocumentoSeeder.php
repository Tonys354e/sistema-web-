<?php

namespace Database\Seeders;

use App\Models\TipoDocumento;
use Illuminate\Database\Seeder;

/**
 * Catálogo de tipos de documento (SPEC §12, §20).
 */
class TipoDocumentoSeeder extends Seeder
{
    public const TIPOS = ['Oficio', 'Oficio múltiple', 'Solicitud', 'Proyecto', 'Informe', 'Carta', 'Otro'];

    public function run(): void
    {
        foreach (self::TIPOS as $nombre) {
            TipoDocumento::query()->firstOrCreate(['nombre' => $nombre]);
        }
    }
}
