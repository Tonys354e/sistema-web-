<?php

namespace Tests\Feature;

use App\Enums\RolNombre;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * H2 — Acceso (CU-01, RNF-01): CP-01, CP-02 y permisos por rol.
 */
class AccesoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_cp01_ingresar_con_credenciales_validas_muestra_el_menu_del_rol(): void
    {
        $casos = [
            [RolNombre::MesaDePartes, '/documentos', ['Nuevo registro', 'Documentos registrados', 'Observaciones', 'Búsqueda', 'Mis documentos']],
            [RolNombre::SecretariaGeneral, '/secretaria/bandeja', ['Bandeja', 'Documentos derivados', 'Observaciones', 'Búsqueda', 'Proyectos', 'Mis documentos']],
            [RolNombre::Trabajador, '/mis-documentos', ['Mis documentos', 'Búsqueda']],
            [RolNombre::AdministradorTI, '/admin/usuarios', ['Usuarios', 'Trabajadores', 'Áreas', 'Proyectos', 'Correlativo', 'Mis documentos']],
        ];

        foreach ($casos as [$rol, $inicio, $menu]) {
            $usuario = Usuario::factory()->conRol($rol)->create();

            $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password'])
                ->assertRedirect('/');
            $this->assertAuthenticatedAs($usuario);

            $this->get('/')->assertRedirect($inicio);
            $this->get($inicio)->assertOk()->assertSee($rol->value)->assertSeeInOrder($menu);

            $this->post('/logout')->assertRedirect('/login');
            $this->assertGuest();
        }
    }

    public function test_trabajador_no_ve_opciones_de_otros_roles(): void
    {
        $this->actingAs(Usuario::factory()->create())
            ->get('/mis-documentos')
            ->assertOk()
            ->assertDontSee('Nuevo registro')
            ->assertDontSee('Documentos derivados')
            ->assertDontSee('Usuarios');
    }

    public function test_admin_ti_no_tiene_busqueda(): void
    {
        $this->actingAs(Usuario::factory()->conRol(RolNombre::AdministradorTI)->create())
            ->get('/admin/usuarios')
            ->assertDontSee('Búsqueda');
    }

    public function test_al_ingresar_guarda_el_acceso_previo_y_actualiza_ultimo_acceso(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(9, 15));
        $usuario = Usuario::factory()->create(['ultimo_acceso' => now()->subDay()]);
        $anterior = $usuario->ultimo_acceso->toDateTimeString();

        $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password']);

        $this->assertSame($anterior, session('acceso_previo'));
        $this->assertSame(now()->toDateTimeString(), $usuario->fresh()->ultimo_acceso->toDateTimeString());
    }

    public function test_primer_ingreso_tiene_acceso_previo_nulo(): void
    {
        $usuario = Usuario::factory()->create(['ultimo_acceso' => null]);

        $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password']);

        $this->assertTrue(session()->exists('acceso_previo'));
        $this->assertNull(session('acceso_previo'));
    }

    public function test_credenciales_incorrectas_muestran_mensaje_generico(): void
    {
        $usuario = Usuario::factory()->create();

        $this->from('/login')->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'equivocada'])
            ->assertRedirect('/login')
            ->assertSessionHasErrors(['nombre_usuario' => 'Usuario o contraseña incorrectos.']);

        $this->from('/login')->post('/login', ['nombre_usuario' => 'no-existe', 'contrasena' => 'password'])
            ->assertSessionHasErrors(['nombre_usuario' => 'Usuario o contraseña incorrectos.']);

        $this->assertGuest();
    }

    public function test_la_contrasena_no_se_devuelve_al_formulario(): void
    {
        $this->from('/login')->post('/login', ['nombre_usuario' => 'alguien', 'contrasena' => 'secreta123']);

        $this->assertSame('alguien', session()->getOldInput('nombre_usuario'));
        $this->assertNull(session()->getOldInput('contrasena'));
    }

    public function test_cp02_cinco_fallos_seguidos_bloquean_la_cuenta_15_minutos(): void
    {
        $usuario = Usuario::factory()->create(['nombre_usuario' => 'mpartes']);

        for ($i = 1; $i <= 4; $i++) {
            $this->post('/login', ['nombre_usuario' => 'mpartes', 'contrasena' => 'mala'])
                ->assertSessionHasErrors(['nombre_usuario' => 'Usuario o contraseña incorrectos.']);
        }

        // 5.º fallo: queda bloqueada.
        $this->post('/login', ['nombre_usuario' => 'mpartes', 'contrasena' => 'mala'])
            ->assertSessionHasErrors(['nombre_usuario' => 'Cuenta bloqueada por demasiados intentos fallidos. Intente de nuevo en 15 minutos.']);

        // Ni con la contraseña correcta (ni cambiando mayúsculas) entra durante el bloqueo.
        $this->travel(14)->minutes();
        $this->post('/login', ['nombre_usuario' => 'MPartes', 'contrasena' => 'password'])
            ->assertSessionHasErrors(['nombre_usuario' => 'Cuenta bloqueada por demasiados intentos fallidos. Intente de nuevo en 1 minuto.']);
        $this->assertGuest();

        // Pasados los 15 minutos, ingresa.
        $this->travel(2)->minutes();
        $this->post('/login', ['nombre_usuario' => 'mpartes', 'contrasena' => 'password'])->assertRedirect('/');
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_un_ingreso_correcto_reinicia_el_contador_de_fallos(): void
    {
        $usuario = Usuario::factory()->create();
        $credenciales = fn (string $clave) => ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => $clave];

        foreach (range(1, 4) as $i) {
            $this->post('/login', $credenciales('mala'));
        }
        $this->post('/login', $credenciales('password'))->assertRedirect('/');
        $this->post('/logout');

        foreach (range(1, 4) as $i) {
            $this->post('/login', $credenciales('mala'))
                ->assertSessionHasErrors(['nombre_usuario' => 'Usuario o contraseña incorrectos.']);
        }
    }

    public function test_cuenta_o_trabajador_desactivados_no_pueden_ingresar(): void
    {
        $cuentaInactiva = Usuario::factory()->inactivo()->create();
        $trabajadorInactivo = Usuario::factory()->create();
        $trabajadorInactivo->trabajador->update(['estado' => 'Inactivo']);

        foreach ([$cuentaInactiva, $trabajadorInactivo] as $usuario) {
            $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password'])
                ->assertSessionHasErrors(['nombre_usuario' => 'Su cuenta está desactivada. Comuníquese con el Administrador TI.']);
            $this->assertGuest();
        }
    }

    public function test_si_desactivan_la_cuenta_con_la_sesion_abierta_se_cierra_la_sesion(): void
    {
        $usuario = Usuario::factory()->create();
        $this->actingAs($usuario)->get('/mis-documentos')->assertOk();

        $usuario->update(['estado' => 'Inactivo']);

        $this->get('/mis-documentos')->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_invitado_es_enviado_al_login(): void
    {
        foreach (['/', '/mis-documentos', '/documentos', '/admin/usuarios', '/perfil/contrasena'] as $ruta) {
            $this->get($ruta)->assertRedirect('/login');
        }
    }

    public function test_usuario_autenticado_no_ve_el_login(): void
    {
        $this->actingAs(Usuario::factory()->create())->get('/login')->assertRedirect('/');
    }

    public function test_cada_rol_recibe_403_en_rutas_de_otros_roles(): void
    {
        $prohibidas = [
            RolNombre::MesaDePartes->value => ['/secretaria/bandeja', '/admin/usuarios'],
            RolNombre::SecretariaGeneral->value => ['/documentos', '/documentos/create', '/admin/usuarios', '/admin/trabajadores', '/admin/areas', '/admin/correlativo'],
            RolNombre::Trabajador->value => ['/documentos', '/observaciones', '/secretaria/bandeja', '/admin/areas'],
            RolNombre::AdministradorTI->value => ['/documentos', '/observaciones', '/secretaria/derivados', '/busqueda'],
        ];

        foreach ($prohibidas as $rol => $rutas) {
            $this->actingAs(Usuario::factory()->conRol(RolNombre::from($rol))->create());

            foreach ($rutas as $ruta) {
                $this->get($ruta)->assertForbidden();
            }
        }
    }

    public function test_todos_los_roles_tienen_mis_documentos(): void
    {
        foreach (RolNombre::cases() as $rol) {
            $this->actingAs(Usuario::factory()->conRol($rol)->create())->get('/mis-documentos')->assertOk();
        }
    }

    public function test_debe_cambiar_contrasena_en_el_primer_ingreso(): void
    {
        $usuario = Usuario::factory()->debeCambiarContrasena()->create();

        $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password']);

        $this->get('/')->assertRedirect('/perfil/contrasena');
        $this->get('/mis-documentos')->assertRedirect('/perfil/contrasena');
        $this->get('/perfil/contrasena')->assertOk()->assertDontSee('Mis documentos');

        $this->put('/perfil/contrasena', [
            'contrasena_actual' => 'password',
            'contrasena_nueva' => 'NuevaClave2026',
            'contrasena_nueva_confirmation' => 'NuevaClave2026',
        ])->assertRedirect('/')->assertSessionHas('exito');

        $usuario->refresh();
        $this->assertFalse($usuario->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check('NuevaClave2026', $usuario->contrasena_hash));
        $this->get('/mis-documentos')->assertOk();
    }

    public function test_cambio_de_contrasena_valida_actual_longitud_confirmacion_y_diferencia(): void
    {
        $usuario = Usuario::factory()->debeCambiarContrasena()->create();
        $this->actingAs($usuario);

        $this->put('/perfil/contrasena', [
            'contrasena_actual' => 'equivocada',
            'contrasena_nueva' => 'NuevaClave2026',
            'contrasena_nueva_confirmation' => 'NuevaClave2026',
        ])->assertSessionHasErrors(['contrasena_actual' => 'La contraseña actual no es correcta.']);

        $this->put('/perfil/contrasena', [
            'contrasena_actual' => 'password',
            'contrasena_nueva' => 'corta',
            'contrasena_nueva_confirmation' => 'corta',
        ])->assertSessionHasErrors('contrasena_nueva');

        $this->put('/perfil/contrasena', [
            'contrasena_actual' => 'password',
            'contrasena_nueva' => 'NuevaClave2026',
            'contrasena_nueva_confirmation' => 'OtraClave2026',
        ])->assertSessionHasErrors('contrasena_nueva');

        $this->put('/perfil/contrasena', [
            'contrasena_actual' => 'password',
            'contrasena_nueva' => 'password',
            'contrasena_nueva_confirmation' => 'password',
        ])->assertSessionHasErrors(['contrasena_nueva' => 'La nueva contraseña debe ser distinta de la actual.']);

        $this->assertTrue($usuario->fresh()->debe_cambiar_contrasena);
    }
}
