<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Enums\TipoDestinatario;
use App\Models\Area;
use App\Models\CorrelativoAnual;
use App\Models\Derivacion;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\Proyecto;
use App\Models\Rol;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

/**
 * H3 — Administración (CU-08, CU-09): CP-17, CP-18, CP-24.
 */
class AdministracionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Usuario $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = Usuario::factory()->conRol(RolNombre::AdministradorTI)->create();
        $this->actingAs($this->admin);
    }

    // ---------------------------------------------------------------- CP-17

    public function test_cp17_desactivar_usuario_con_historial_impide_ingresar_y_conserva_el_historial(): void
    {
        $usuario = Usuario::factory()->conRol(RolNombre::MesaDePartes)->create();
        $doc = Documento::factory()->create(['id_usuario_registro' => $usuario->id_usuario]);
        Historial::query()->create(['id_documento' => $doc->id_documento, 'id_usuario' => $usuario->id_usuario, 'accion' => AccionHistorial::Registro]);

        $this->patch(route('admin.usuarios.estado', $usuario), ['estado' => 'Inactivo'])->assertSessionHas('exito');
        $this->assertSame('Inactivo', $usuario->fresh()->estado);

        // No existe «eliminar»: DELETE no está permitido.
        $this->delete('/admin/usuarios/'.$usuario->id_usuario)->assertStatus(405);
        $this->assertDatabaseHas('usuario', ['id_usuario' => $usuario->id_usuario]);
        $this->assertSame(1, Historial::query()->where('id_usuario', $usuario->id_usuario)->count());

        $this->post('/logout');
        $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'password'])
            ->assertSessionHasErrors(['nombre_usuario' => 'Su cuenta está desactivada. Comuníquese con el Administrador TI.']);
        $this->assertGuest();
    }

    public function test_no_hay_rutas_de_eliminacion_en_administracion(): void
    {
        $eliminar = collect(Route::getRoutes()->getRoutes())
            ->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'admin') && in_array('DELETE', $ruta->methods(), true));

        $this->assertCount(0, $eliminar);
    }

    // ---------------------------------------------------------------- CP-18

    public function test_cp18_trabajador_en_dos_proyectos_aparece_en_ambos(): void
    {
        [$p1, $p2] = Proyecto::factory()->count(2)->create();

        $this->post(route('admin.trabajadores.store'), [
            'nombres' => 'Rosa',
            'apellidos' => 'Huamán Quispe',
            'cargo' => 'Coordinadora',
            'id_area' => Area::query()->where('nombre', 'Proyectos')->value('id_area'),
            'correo' => 'rosa@example.com',
            'proyectos' => [$p1->id_proyecto, $p2->id_proyecto],
        ])->assertRedirect(route('admin.trabajadores.index'));

        $rosa = Trabajador::query()->where('nombres', 'Rosa')->firstOrFail();
        $this->assertEqualsCanonicalizing([$p1->id_proyecto, $p2->id_proyecto], $rosa->proyectos->pluck('id_proyecto')->all());

        $this->get(route('admin.proyectos.show', $p1))->assertOk()->assertSee('Huamán Quispe, Rosa');
        $this->get(route('admin.proyectos.show', $p2))->assertOk()->assertSee('Huamán Quispe, Rosa');
        $this->assertSame('Activo', $rosa->estado);   // disponible para derivar (con cuenta activa, H5)
    }

    public function test_asignar_trabajadores_desde_el_proyecto_conserva_la_fecha_original(): void
    {
        $proyecto = Proyecto::factory()->create();
        $t1 = Trabajador::factory()->create();
        $t2 = Trabajador::factory()->create();

        $this->travelTo(now()->setDate(2026, 3, 1));
        $this->post(route('admin.proyectos.asignar', $proyecto), ['trabajadores' => [$t1->id_trabajador]])->assertSessionHas('exito');

        $this->travelTo(now()->setDate(2026, 6, 1));
        $this->post(route('admin.proyectos.asignar', $proyecto), ['trabajadores' => [$t1->id_trabajador, $t2->id_trabajador]]);

        $fechas = $proyecto->trabajadores()->pluck('fecha_asignacion', 'trabajador.id_trabajador');
        $this->assertSame('2026-03-01', (string) $fechas[$t1->id_trabajador]);
        $this->assertSame('2026-06-01', (string) $fechas[$t2->id_trabajador]);
    }

    public function test_no_se_asignan_trabajadores_inactivos_a_un_proyecto(): void
    {
        $proyecto = Proyecto::factory()->create();
        $inactivo = Trabajador::factory()->inactivo()->create();

        $this->post(route('admin.proyectos.asignar', $proyecto), ['trabajadores' => [$inactivo->id_trabajador]])
            ->assertSessionHasErrors('trabajadores.0');
        $this->assertSame(0, $proyecto->trabajadores()->count());
    }

    public function test_secretaria_general_y_admin_ti_gestionan_proyectos(): void
    {
        foreach ([RolNombre::SecretariaGeneral, RolNombre::AdministradorTI] as $rol) {
            $this->actingAs(Usuario::factory()->conRol($rol)->create());
            $trabajador = Trabajador::factory()->create();

            $this->get(route('admin.proyectos.index'))->assertOk();
            $this->get(route('admin.proyectos.create'))->assertOk();
            $this->post(route('admin.proyectos.store'), ['nombre' => "Riego {$rol->value}", 'estado' => 'En ejecución'])->assertSessionHas('exito');

            $proyecto = Proyecto::query()->where('nombre', "Riego {$rol->value}")->firstOrFail();
            $this->get(route('admin.proyectos.show', $proyecto))->assertOk();
            $this->get(route('admin.proyectos.edit', $proyecto))->assertOk();
            $this->put(route('admin.proyectos.update', $proyecto), ['nombre' => $proyecto->nombre, 'estado' => 'Concluido'])->assertSessionHas('exito');
            $this->post(route('admin.proyectos.asignar', $proyecto), ['trabajadores' => [$trabajador->id_trabajador]])->assertSessionHas('exito');

            $this->assertSame('Concluido', $proyecto->fresh()->estado);
            $this->assertSame(1, $proyecto->trabajadores()->count());
        }
    }

    public function test_mesa_de_partes_y_trabajador_no_gestionan_proyectos(): void
    {
        $proyecto = Proyecto::factory()->create();
        $total = Proyecto::query()->count();

        foreach ([RolNombre::MesaDePartes, RolNombre::Trabajador] as $rol) {
            $this->actingAs(Usuario::factory()->conRol($rol)->create());

            $this->get(route('admin.proyectos.index'))->assertForbidden();
            $this->get(route('admin.proyectos.create'))->assertForbidden();
            $this->get(route('admin.proyectos.show', $proyecto))->assertForbidden();
            $this->get(route('admin.proyectos.edit', $proyecto))->assertForbidden();
            $this->post(route('admin.proyectos.store'), ['nombre' => 'No', 'estado' => 'En ejecución'])->assertForbidden();
            $this->put(route('admin.proyectos.update', $proyecto), ['nombre' => 'No', 'estado' => 'Concluido'])->assertForbidden();
            $this->post(route('admin.proyectos.asignar', $proyecto), ['trabajadores' => [1]])->assertForbidden();
        }

        $this->assertSame($total, Proyecto::query()->count());
        $this->assertSame($proyecto->nombre, $proyecto->fresh()->nombre);
    }

    public function test_secretaria_general_no_modifica_el_resto_de_la_administracion(): void
    {
        $trabajador = Trabajador::factory()->create();
        $this->actingAs(Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create());

        $this->post(route('admin.usuarios.store'), [])->assertForbidden();
        $this->post(route('admin.trabajadores.store'), [])->assertForbidden();
        $this->patch(route('admin.trabajadores.estado', $trabajador), ['estado' => 'Inactivo'])->assertForbidden();
        $this->post(route('admin.areas.store'), [])->assertForbidden();
        $this->put(route('admin.correlativo.update'), [])->assertForbidden();
    }

    // ---------------------------------------------------------------- CP-24 / RN-15

    public function test_cp24_no_se_desactiva_trabajador_principal_de_documentos_derivados(): void
    {
        $trabajador = Trabajador::factory()->create();
        $doc = $this->documentoDerivadoA($trabajador);

        $this->from(route('admin.trabajadores.index'))
            ->patch(route('admin.trabajadores.estado', $trabajador), ['estado' => 'Inactivo'])
            ->assertRedirect(route('admin.trabajadores.index'))
            ->assertSessionHas('error')
            ->assertSessionHas('pendientes', [['codigo_registro' => $doc->codigo_registro, 'asunto' => $doc->asunto]]);

        $this->assertSame('Activo', $trabajador->fresh()->estado);

        $this->get(route('admin.trabajadores.index'))->assertSee($doc->codigo_registro);
    }

    public function test_cp24_no_se_desactiva_la_cuenta_del_principal_de_documentos_derivados(): void
    {
        $usuario = Usuario::factory()->create();
        $doc = $this->documentoDerivadoA($usuario->trabajador);

        $this->patch(route('admin.usuarios.estado', $usuario), ['estado' => 'Inactivo'])
            ->assertSessionHas('pendientes', [['codigo_registro' => $doc->codigo_registro, 'asunto' => $doc->asunto]]);

        $this->assertSame('Activo', $usuario->fresh()->estado);
    }

    public function test_se_puede_desactivar_si_sus_documentos_ya_estan_atendidos_o_solo_es_informado(): void
    {
        $trabajador = Trabajador::factory()->create();
        $this->documentoDerivadoA($trabajador, EstadoDocumento::Atendido);
        $this->documentoDerivadoA($trabajador, EstadoDocumento::Derivado, TipoDestinatario::Informativo);

        $this->patch(route('admin.trabajadores.estado', $trabajador), ['estado' => 'Inactivo'])->assertSessionHas('exito');

        $this->assertSame('Inactivo', $trabajador->fresh()->estado);

        $this->patch(route('admin.trabajadores.estado', $trabajador), ['estado' => 'Activo']);
        $this->assertSame('Activo', $trabajador->fresh()->estado);
    }

    // ---------------------------------------------------------------- Áreas

    public function test_crear_y_editar_area_sin_nombres_repetidos(): void
    {
        $this->post(route('admin.areas.store'), ['nombre' => 'Informática', 'ubicacion' => 'Piso 3', 'estado' => 'Activo'])
            ->assertRedirect(route('admin.areas.index'));
        $area = Area::query()->where('nombre', 'Informática')->firstOrFail();

        $this->post(route('admin.areas.store'), ['nombre' => 'Tesorería', 'ubicacion' => 'Piso 1', 'estado' => 'Activo'])
            ->assertSessionHasErrors('nombre');

        $this->put(route('admin.areas.update', $area), ['nombre' => 'Informática', 'ubicacion' => 'Piso 2', 'estado' => 'Inactivo'])
            ->assertRedirect(route('admin.areas.index'));
        $this->assertSame('Piso 2', $area->fresh()->ubicacion);
        $this->assertSame('Inactivo', $area->fresh()->estado);

        $this->get(route('admin.areas.index'))->assertOk()->assertSee('Informática');
    }

    public function test_trabajador_solo_puede_ir_a_un_area_activa(): void
    {
        $area = Area::query()->where('nombre', 'Logística')->firstOrFail();
        $area->update(['estado' => 'Inactivo']);

        $this->post(route('admin.trabajadores.store'), [
            'nombres' => 'Luis', 'apellidos' => 'Pérez', 'id_area' => $area->id_area,
        ])->assertSessionHasErrors('id_area');
    }

    // ---------------------------------------------------------------- Usuarios

    public function test_crear_cuenta_para_trabajador_sin_cuenta(): void
    {
        $trabajador = Trabajador::factory()->create();

        $this->post(route('admin.usuarios.store'), [
            'id_trabajador' => $trabajador->id_trabajador,
            'id_rol' => Rol::idDe(RolNombre::SecretariaGeneral),
            'nombre_usuario' => 'sgeneral',
            'contrasena' => 'Inicial2026',
            'contrasena_confirmation' => 'Inicial2026',
        ])->assertRedirect(route('admin.usuarios.index'));

        $usuario = $trabajador->usuario()->firstOrFail();
        $this->assertSame('sgeneral', $usuario->nombre_usuario);
        $this->assertSame(RolNombre::SecretariaGeneral, $usuario->rol->nombre);
        $this->assertTrue($usuario->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check('Inicial2026', $usuario->contrasena_hash));

        $this->get(route('admin.usuarios.create'))->assertDontSee($trabajador->apellidos.', '.$trabajador->nombres);
    }

    public function test_cp_alterno_3a_nombre_de_usuario_repetido_o_trabajador_con_cuenta(): void
    {
        $existente = Usuario::factory()->create(['nombre_usuario' => 'tesoreria']);

        $this->post(route('admin.usuarios.store'), [
            'id_trabajador' => Trabajador::factory()->create()->id_trabajador,
            'id_rol' => Rol::idDe(RolNombre::Trabajador),
            'nombre_usuario' => 'tesoreria',
            'contrasena' => 'Inicial2026',
            'contrasena_confirmation' => 'Inicial2026',
        ])->assertSessionHasErrors(['nombre_usuario' => 'Ese nombre de usuario ya está en uso. Elija otro.']);

        $this->post(route('admin.usuarios.store'), [
            'id_trabajador' => $existente->id_trabajador,
            'id_rol' => Rol::idDe(RolNombre::Trabajador),
            'nombre_usuario' => 'otro',
            'contrasena' => 'Inicial2026',
            'contrasena_confirmation' => 'Inicial2026',
        ])->assertSessionHasErrors(['id_trabajador' => 'Ese trabajador ya tiene una cuenta.']);
    }

    public function test_cambiar_rol_de_una_cuenta(): void
    {
        $usuario = Usuario::factory()->create();

        $this->put(route('admin.usuarios.update', $usuario), [
            'nombre_usuario' => $usuario->nombre_usuario,
            'id_rol' => Rol::idDe(RolNombre::MesaDePartes),
        ])->assertRedirect(route('admin.usuarios.index'));

        $this->assertSame(RolNombre::MesaDePartes, $usuario->fresh()->rol->nombre);
    }

    public function test_el_admin_no_puede_desactivarse_ni_quitarse_el_rol(): void
    {
        $this->patch(route('admin.usuarios.estado', $this->admin), ['estado' => 'Inactivo'])
            ->assertSessionHas('error', 'No puede desactivar su propia cuenta.');

        $this->put(route('admin.usuarios.update', $this->admin), [
            'nombre_usuario' => $this->admin->nombre_usuario,
            'id_rol' => Rol::idDe(RolNombre::Trabajador),
        ])->assertSessionHas('error', 'No puede cambiar el rol de su propia cuenta.');

        $this->admin->refresh();
        $this->assertSame('Activo', $this->admin->estado);
        $this->assertSame(RolNombre::AdministradorTI, $this->admin->rol->nombre);
    }

    public function test_restablecer_contrasena_obliga_a_cambiarla_al_ingresar(): void
    {
        $usuario = Usuario::factory()->create();

        $this->put(route('admin.usuarios.contrasena', $usuario), [
            'contrasena' => 'Temporal2026',
            'contrasena_confirmation' => 'Temporal2026',
        ])->assertRedirect(route('admin.usuarios.index'));

        $usuario->refresh();
        $this->assertTrue($usuario->debe_cambiar_contrasena);
        $this->assertTrue(Hash::check('Temporal2026', $usuario->contrasena_hash));

        $this->post('/logout');
        $this->post('/login', ['nombre_usuario' => $usuario->nombre_usuario, 'contrasena' => 'Temporal2026']);
        $this->get('/')->assertRedirect('/perfil/contrasena');
    }

    // ---------------------------------------------------------------- Correlativo (RN-02)

    public function test_fijar_correlativo_mientras_no_hay_documentos_del_anio(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 11));

        $this->put(route('admin.correlativo.update'), ['anio' => 2026, 'ultimo_numero' => 401])
            ->assertSessionHas('exito', 'Correlativo de 2026 fijado. El primer documento será 0402-2026.');

        $this->assertSame(401, CorrelativoAnual::query()->find(2026)->ultimo_numero);
        $this->get(route('admin.correlativo.edit'))->assertOk()->assertSee('0402-2026');
    }

    public function test_no_se_cambia_el_correlativo_si_ya_hay_documentos_del_anio(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 11));
        Documento::factory()->create(['anio' => 2026, 'numero_registro' => 394]);

        $this->put(route('admin.correlativo.update'), ['anio' => 2026, 'ultimo_numero' => 500])
            ->assertSessionHas('error');

        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    public function test_correlativo_valida_anio_y_limite_de_cuatro_digitos(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 11));

        $this->put(route('admin.correlativo.update'), ['anio' => 2025, 'ultimo_numero' => 10])->assertSessionHasErrors('anio');
        $this->put(route('admin.correlativo.update'), ['anio' => 2026, 'ultimo_numero' => 9999])->assertSessionHasErrors('ultimo_numero');
        $this->put(route('admin.correlativo.update'), ['anio' => 2027, 'ultimo_numero' => 0])->assertSessionHas('exito');

        $this->assertSame(0, CorrelativoAnual::query()->find(2027)->ultimo_numero);
    }

    // ---------------------------------------------------------------- Acceso y pantallas

    public function test_otros_roles_no_entran_a_administracion(): void
    {
        $this->actingAs(Usuario::factory()->conRol(RolNombre::MesaDePartes)->create());

        $this->get(route('admin.trabajadores.create'))->assertForbidden();
        $this->post(route('admin.areas.store'), ['nombre' => 'X', 'ubicacion' => 'Y', 'estado' => 'Activo'])->assertForbidden();
        $this->put(route('admin.correlativo.update'), ['anio' => 2026, 'ultimo_numero' => 1])->assertForbidden();
    }

    public function test_las_pantallas_de_administracion_cargan(): void
    {
        $trabajador = Trabajador::factory()->create();
        $usuario = Usuario::factory()->create();
        $proyecto = Proyecto::factory()->create();
        $area = Area::query()->first();

        foreach ([
            route('admin.areas.index'), route('admin.areas.create'), route('admin.areas.edit', $area),
            route('admin.trabajadores.index'), route('admin.trabajadores.create'), route('admin.trabajadores.edit', $trabajador),
            route('admin.proyectos.index'), route('admin.proyectos.create'), route('admin.proyectos.show', $proyecto), route('admin.proyectos.edit', $proyecto),
            route('admin.usuarios.index'), route('admin.usuarios.create'), route('admin.usuarios.edit', $usuario),
            route('admin.correlativo.edit'),
            route('admin.trabajadores.index', ['q' => 'a', 'estado' => 'Activo']),
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    private function documentoDerivadoA(
        Trabajador $trabajador,
        EstadoDocumento $estado = EstadoDocumento::Derivado,
        TipoDestinatario $tipo = TipoDestinatario::Principal,
    ): Documento {
        $doc = Documento::factory()->create(['estado' => $estado]);
        $derivacion = Derivacion::query()->create([
            'id_documento' => $doc->id_documento,
            'id_usuario' => Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create()->id_usuario,
            'proveido' => 'Atender.',
        ]);
        Destinatario::query()->create([
            'id_derivacion' => $derivacion->id_derivacion,
            'id_trabajador' => $trabajador->id_trabajador,
            'tipo' => $tipo,
        ]);

        return $doc->fresh();
    }
}
