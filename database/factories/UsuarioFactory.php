<?php

namespace Database\Factories;

use App\Enums\RolNombre;
use App\Models\Rol;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;

/**
 * Solo para pruebas y DemoSeeder. Requiere los roles sembrados (RolSeeder).
 * Contraseña por defecto de las cuentas de prueba: «password».
 *
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    protected static ?string $hash = null;

    public function definition(): array
    {
        return [
            'id_trabajador' => Trabajador::factory(),
            'id_rol' => fn () => Rol::idDe(RolNombre::Trabajador),
            'nombre_usuario' => fake()->unique()->userName(),
            'contrasena_hash' => static::$hash ??= Hash::make('password'),
            'estado' => 'Activo',
            'debe_cambiar_contrasena' => false,
        ];
    }

    public function conRol(RolNombre $rol): static
    {
        return $this->state(fn () => ['id_rol' => Rol::idDe($rol)]);
    }

    public function inactivo(): static
    {
        return $this->state(fn () => ['estado' => 'Inactivo']);
    }

    public function debeCambiarContrasena(): static
    {
        return $this->state(fn () => ['debe_cambiar_contrasena' => true]);
    }
}
