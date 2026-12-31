<?php

namespace Database\Factories;

use App\Models\Proyecto;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas y DemoSeeder.
 *
 * @extends Factory<Proyecto>
 */
class ProyectoFactory extends Factory
{
    protected $model = Proyecto::class;

    public function definition(): array
    {
        return [
            'nombre' => 'Proyecto '.fake()->words(3, true),
            'descripcion' => fake()->sentence(),
            'fecha_aprobacion' => fake()->dateTimeBetween('-2 years', 'now')->format('Y-m-d'),
            'estado' => 'En ejecución',
        ];
    }
}
