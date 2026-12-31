<?php

namespace Database\Factories;

use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Models\Documento;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas y DemoSeeder: NO usa el correlativo (eso lo hace RegistroDocumentoService).
 * Usa números altos para no chocar con los que asigna el servicio.
 *
 * @extends Factory<Documento>
 */
class DocumentoFactory extends Factory
{
    protected $model = Documento::class;

    public function definition(): array
    {
        return [
            'numero_registro' => fake()->unique()->numberBetween(5000, 9999),
            'anio' => (int) now()->format('Y'),
            'id_tipo' => fn () => TipoDocumento::query()->inRandomOrder()->value('id_tipo'),
            'numero_documento' => 'Oficio N.º '.fake()->numerify('#####').'-'.now()->format('Y'),
            'remitente' => fake()->company(),
            'asunto' => fake()->sentence(8),
            'dirigido_a' => 'Secretaría General',
            'fecha_recepcion' => now()->toDateString(),
            'estado' => EstadoDocumento::Registrado,
            'id_usuario_registro' => Usuario::factory()->conRol(RolNombre::MesaDePartes),
        ];
    }
}
