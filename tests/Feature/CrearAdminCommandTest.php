<?php

namespace Tests\Feature;

use App\Enums\RolNombre;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * Comando caritas:crear-admin (SPEC §20).
 */
class CrearAdminCommandTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_crea_trabajador_y_usuario_administrador_que_debe_cambiar_contrasena(): void
    {
        $this->ejecutar('admin', 'ClaveSegura2026', 'ClaveSegura2026')
            ->expectsOutputToContain('Administrador TI «admin» creado')
            ->assertSuccessful();

        $usuario = Usuario::query()->where('nombre_usuario', 'admin')->firstOrFail();

        $this->assertSame(RolNombre::AdministradorTI, $usuario->rol->nombre);
        $this->assertTrue($usuario->debe_cambiar_contrasena);
        $this->assertSame('Activo', $usuario->estado);
        $this->assertNotSame('ClaveSegura2026', $usuario->contrasena_hash);
        $this->assertTrue(Hash::check('ClaveSegura2026', $usuario->contrasena_hash));
        $this->assertSame('Ana', $usuario->trabajador->nombres);
        $this->assertSame('Mesa de Partes', $usuario->trabajador->area->nombre);
        $this->assertTrue($usuario->estaActivo());
    }

    public function test_la_cuenta_creada_puede_autenticarse_por_nombre_de_usuario(): void
    {
        $this->ejecutar('admin', 'ClaveSegura2026', 'ClaveSegura2026')->assertSuccessful();

        $this->assertTrue(Auth::attempt(['nombre_usuario' => 'admin', 'password' => 'ClaveSegura2026']));
        $this->assertSame('admin', Auth::user()->nombre_usuario);
    }

    public function test_rechaza_contrasena_corta_o_distinta_y_no_crea_nada(): void
    {
        $this->ejecutar('admin', 'corta', 'corta')->assertFailed();
        $this->ejecutar('admin', 'ClaveSegura2026', 'OtraClave2026')->assertFailed();

        $this->assertSame(0, Usuario::query()->count());
        $this->assertDatabaseCount('trabajador', 0);
    }

    public function test_rechaza_nombre_de_usuario_repetido(): void
    {
        Usuario::factory()->create(['nombre_usuario' => 'admin']);

        $this->ejecutar('admin', 'ClaveSegura2026', 'ClaveSegura2026')->assertFailed();

        $this->assertSame(1, Usuario::query()->count());
    }

    private function ejecutar(string $usuario, string $clave, string $confirmacion)
    {
        return $this->artisan('caritas:crear-admin')
            ->expectsQuestion('Nombres del trabajador', 'Ana')
            ->expectsQuestion('Apellidos del trabajador', 'Quispe Huamán')
            ->expectsQuestion('Cargo', 'Administrador TI')
            ->expectsQuestion('Correo (opcional)', '')
            ->expectsQuestion('Área del trabajador', 'Mesa de Partes')
            ->expectsQuestion('Nombre de usuario', $usuario)
            ->expectsQuestion('Contraseña inicial (mínimo 8 caracteres)', $clave)
            ->expectsQuestion('Repita la contraseña', $confirmacion);
    }
}
