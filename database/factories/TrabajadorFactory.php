<?php

namespace Database\Factories;

use App\Models\Area;
use App\Models\Trabajador;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Solo para pruebas y DemoSeeder. Requiere las áreas sembradas (AreaSeeder).
 *
 * @extends Factory<Trabajador>
 */
class TrabajadorFactory extends Factory
{
    protected $model = Trabajador::class;

    public function definition(): array
    {
        return [
            'id_area' => fn () => Area::query()->inRandomOrder()->value('id_area'),
            'nombres' => fake()->firstName(),
            'apellidos' => fake()->lastName().' '.fake()->lastName(),
            'cargo' => fake()->randomElement(['Asistente', 'Coordinador', 'Especialista', 'Técnico', 'Jefe de área']),
            'correo' => fake()->unique()->safeEmail(),
            'estado' => 'Activo',
        ];
    }

    public function enArea(string $nombreArea): static
    {
        return $this->state(fn () => [
            'id_area' => Area::query()->where('nombre', $nombreArea)->value('id_area'),
        ]);
    }

    public function sinCorreo(): static
    {
        return $this->state(fn () => ['correo' => null]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => 'Inactivo']);
    }
}
