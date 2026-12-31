<?php

namespace App\Console\Commands;

use App\Enums\RolNombre;
use App\Models\Area;
use App\Models\Rol;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Crea el Administrador TI inicial (SPEC §20): un trabajador + su usuario con
 * rol «Administrador TI» y debe_cambiar_contrasena = 1. La contraseña se pide
 * de forma oculta y nunca queda en el repositorio ni en los logs.
 */
class CrearAdminCommand extends Command
{
    protected $signature = 'caritas:crear-admin';

    protected $description = 'Crea la cuenta inicial del Administrador TI';

    public function handle(): int
    {
        if (Rol::idDe(RolNombre::AdministradorTI) === 0) {
            $this->error('No existen los roles. Ejecute primero: php artisan db:seed');

            return self::FAILURE;
        }

        $areas = Area::query()->activas()->orderBy('nombre')->pluck('nombre', 'id_area');

        if ($areas->isEmpty()) {
            $this->error('No existen áreas activas. Ejecute primero: php artisan db:seed');

            return self::FAILURE;
        }

        $datos = [
            'nombres' => $this->ask('Nombres del trabajador'),
            'apellidos' => $this->ask('Apellidos del trabajador'),
            'cargo' => $this->ask('Cargo', 'Administrador TI'),
            'correo' => $this->ask('Correo (opcional)'),
            // TODO(SPEC): §20 dice «crea trabajador en Informática», pero el área Informática
            // no está entre las 10 áreas del script (§12). Mientras se confirma, se elige un área existente.
            'area' => $this->choice('Área del trabajador', $areas->values()->all()),
            'nombre_usuario' => $this->ask('Nombre de usuario'),
            'contrasena' => $this->secret('Contraseña inicial (mínimo 8 caracteres)'),
            'contrasena_confirmation' => $this->secret('Repita la contraseña'),
        ];

        $validador = Validator::make($datos, [
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'cargo' => ['nullable', 'string', 'max:80'],
            'correo' => ['nullable', 'email', 'max:120'],
            'area' => ['required', 'string'],
            'nombre_usuario' => ['required', 'string', 'max:40', 'unique:usuario,nombre_usuario'],
            'contrasena' => ['required', 'string', 'min:8', 'confirmed'],
        ], [], [
            'nombre_usuario' => 'nombre de usuario',
            'contrasena' => 'contraseña',
        ]);

        if ($validador->fails()) {
            foreach ($validador->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $usuario = DB::transaction(function () use ($datos, $areas) {
            $trabajador = Trabajador::query()->create([
                'id_area' => $areas->search($datos['area']),
                'nombres' => $datos['nombres'],
                'apellidos' => $datos['apellidos'],
                'cargo' => $datos['cargo'] ?: null,
                'correo' => $datos['correo'] ?: null,
                'estado' => 'Activo',
            ]);

            return Usuario::query()->create([
                'id_trabajador' => $trabajador->id_trabajador,
                'id_rol' => Rol::idDe(RolNombre::AdministradorTI),
                'nombre_usuario' => $datos['nombre_usuario'],
                'contrasena_hash' => $datos['contrasena'],   // el cast «hashed» aplica bcrypt
                'estado' => 'Activo',
                'debe_cambiar_contrasena' => true,
            ]);
        });

        $this->info("Administrador TI «{$usuario->nombre_usuario}» creado. Deberá cambiar la contraseña en su primer ingreso.");

        return self::SUCCESS;
    }
}
