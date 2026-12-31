<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Año de implantación: continúa la numeración del cuaderno (SPEC §17, §20, RN-02).
 * El primer documento será 0394-2026. Ajustar al último número anotado el día de implantación
 * (también desde /admin/correlativo mientras no haya documentos de ese año).
 * No sobrescribe un valor ya existente.
 */
class CorrelativoAnualSeeder extends Seeder
{
    public const ANIO_IMPLANTACION = 2026;

    public const ULTIMO_NUMERO_CUADERNO = 393;

    public function run(): void
    {
        DB::table('correlativo_anual')->insertOrIgnore([
            'anio' => self::ANIO_IMPLANTACION,
            'ultimo_numero' => self::ULTIMO_NUMERO_CUADERNO,
        ]);
    }
}
