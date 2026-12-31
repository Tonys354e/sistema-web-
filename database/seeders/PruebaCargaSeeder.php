<?php

namespace Database\Seeders;

use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * SOLO DESARROLLO (SPEC §20): 5 000 documentos del año 2020 para medir la búsqueda (CP-15, RNF-05).
 * Se insertan directamente, sin historial ni derivación. Úsese en una base de pruebas, no en la de demostración.
 */
class PruebaCargaSeeder extends Seeder
{
    public const TOTAL = 5000;

    public const ANIO = 2020;

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('PruebaCargaSeeder es solo para desarrollo.');
        }

        $usuario = Usuario::factory()->conRol(RolNombre::MesaDePartes)->create()->id_usuario;
        $tipos = TipoDocumento::query()->pluck('id_tipo')->all();

        foreach (array_chunk(range(1, self::TOTAL), 500) as $bloque) {
            DB::table('documento')->insert(array_map(function (int $n) use ($usuario, $tipos) {
                $fecha = now()->setDate(self::ANIO, 1, 1)->addDays($n % 365);

                return [
                    'numero_registro' => $n,
                    'anio' => self::ANIO,
                    'id_tipo' => $tipos[$n % count($tipos)],
                    'numero_documento' => "Oficio N.º {$n}-".self::ANIO,
                    'remitente' => 'Institución '.($n % 250),
                    'asunto' => "Solicita información del expediente {$n}",
                    'fecha_recepcion' => $fecha->toDateString(),
                    'fecha_registro' => $fecha->toDateTimeString(),
                    'estado' => EstadoDocumento::Registrado->value,
                    'id_usuario_registro' => $usuario,
                ];
            }, $bloque));
        }
    }
}
