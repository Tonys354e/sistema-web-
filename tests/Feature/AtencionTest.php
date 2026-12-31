<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\Respuesta;
use App\Models\Usuario;
use App\Services\DerivacionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * H6 — Bandeja y atención (CU-04, CU-05, CU-06): CP-11, CP-12, CP-19, CP-20 y CP-26.
 */
class AtencionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Usuario $principal;

    private Usuario $informado;

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        Notification::fake();
        $this->principal = Usuario::factory()->create();
        $this->informado = Usuario::factory()->create();
        $this->documento = Documento::factory()->create(['ruta_pdf' => 'documentos/2026/prueba.pdf', 'fecha_registro' => now()])->refresh();
        app(DerivacionService::class)->derivar(
            $this->documento,
            'Evaluar y responder.',
            $this->principal->id_trabajador,
            [$this->informado->id_trabajador],
            Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create(),
        );
        $this->documento->refresh();
    }

    public function test_cp11_informativo_no_puede_atender_ni_responder(): void
    {
        $this->actingAs($this->informado);

        $this->get(route('documentos.show', $this->documento))->assertOk()
            ->assertDontSee('Marcar como atendido')->assertDontSee('Registrar respuesta');
        $this->patch(route('documentos.atender', $this->documento))->assertForbidden();
        $this->post(route('respuestas.store', $this->documento), $this->respuesta())->assertForbidden();
        $this->assertSame(EstadoDocumento::Derivado, $this->documento->refresh()->estado);
    }

    public function test_secretaria_y_mesa_de_partes_no_atienden_documentos_ajenos(): void
    {
        foreach ([RolNombre::SecretariaGeneral, RolNombre::MesaDePartes, RolNombre::AdministradorTI] as $rol) {
            $this->actingAs(Usuario::factory()->conRol($rol)->create())
                ->patch(route('documentos.atender', $this->documento))->assertForbidden();
        }
    }

    public function test_cp12_principal_marca_atendido(): void
    {
        $this->actingAs($this->principal)
            ->patch(route('documentos.atender', $this->documento), ['comentario' => 'Se coordinó la entrega.'])
            ->assertRedirect(route('documentos.show', $this->documento))->assertSessionHas('exito');

        $this->documento->refresh();
        $this->assertSame(EstadoDocumento::Atendido, $this->documento->estado);
        $this->assertNotNull($this->documento->fecha_cierre);
        $historial = Historial::query()->where('accion', AccionHistorial::Atencion->value)->sole();
        $this->assertSame('Se coordinó la entrega.', $historial->detalle);
        $this->assertSame($this->principal->id_usuario, $historial->id_usuario);

        $this->assertCount(0, $this->get(route('bandeja.index'))->viewData('destinos'));
        $this->assertCount(1, $this->get(route('bandeja.index', ['pestana' => 'atendidos']))->viewData('destinos'));

        // Estado final: no se atiende dos veces.
        $this->patch(route('documentos.atender', $this->documento))->assertForbidden();
    }

    public function test_cp19_fecha_visto_solo_del_principal_e_informado_sin_pdf(): void
    {
        $this->actingAs($this->informado)->get(route('documentos.show', $this->documento))->assertOk()
            ->assertSee('Usted recibió copia informativa de la primera cara')
            ->assertSee('Evaluar y responder.')
            ->assertDontSee(route('documentos.pdf', $this->documento))
            ->assertDontSee('Recorrido del documento');
        $this->get(route('documentos.pdf', $this->documento))->assertForbidden();
        $this->assertSame(0, Destinatario::query()->whereNotNull('fecha_visto')->count());

        $this->actingAs($this->principal);
        $this->get(route('documentos.show', $this->documento))->assertOk()->assertSee(route('documentos.pdf', $this->documento));
        $visto = $this->documento->derivacion->principal->fecha_visto;
        $this->assertNotNull($visto);

        // La segunda consulta no cambia la fecha ni repite el historial.
        $this->travel(1)->days();
        $this->get(route('documentos.show', $this->documento))->assertOk();
        $this->assertTrue($visto->equalTo($this->documento->derivacion->principal()->first()->fecha_visto));
        $this->assertSame(1, Historial::query()->where('accion', AccionHistorial::ConsultaPrincipal->value)->count());
        $this->assertSame(1, Destinatario::query()->whereNotNull('fecha_visto')->count());
    }

    public function test_cp20_registrar_respuesta_con_pdf(): void
    {
        $this->actingAs($this->principal)
            ->post(route('respuestas.store', $this->documento), $this->respuesta(['pdf_respuesta' => UploadedFile::fake()->create('r.pdf', 200, 'application/pdf')]))
            ->assertRedirect(route('documentos.show', $this->documento))->assertSessionHas('exito');

        $respuesta = Respuesta::query()->sole();
        $this->assertSame($this->principal->id_trabajador, $respuesta->id_trabajador);
        Storage::disk('local')->assertExists($respuesta->ruta_pdf);
        $this->assertSame(EstadoDocumento::Derivado, $this->documento->refresh()->estado);
        $this->assertSame('Informe N.º 012-2026 a DIRESA Apurímac', Historial::query()->where('accion', AccionHistorial::Respuesta->value)->sole()->detalle);

        $this->get(route('documentos.show', $this->documento))->assertSee('N.º 012-2026')->assertSee('Respuesta registrada');
        $this->get(route('respuestas.pdf', $respuesta))->assertOk();
        $this->actingAs($this->informado)->get(route('respuestas.pdf', $respuesta))->assertForbidden();
        $this->get(route('documentos.show', $this->documento))->assertDontSee('N.º 012-2026');
    }

    public function test_envio_mayor_al_limite_de_php_vuelve_al_formulario_con_un_mensaje(): void
    {
        $ficha = route('documentos.show', $this->documento);

        $this->actingAs($this->principal)->from($ficha)
            ->call('POST', route('respuestas.store', $this->documento), server: ['CONTENT_LENGTH' => 1024 ** 4])
            ->assertRedirect($ficha);

        $this->get($ficha)->assertOk()->assertSee('El archivo es demasiado grande');
        $this->assertDatabaseCount('respuesta', 0);
    }

    public function test_respuesta_invalida_conserva_los_datos(): void
    {
        $this->actingAs($this->principal)->from(route('documentos.show', $this->documento))
            ->post(route('respuestas.store', $this->documento), $this->respuesta(['tipo' => 'Memorial', 'fecha' => now()->addDay()->toDateString()]))
            ->assertSessionHasErrors(['tipo', 'fecha'])
            ->assertSessionHasInput('numero', 'N.º 012-2026');
        $this->assertSame(0, Respuesta::query()->count());
    }

    public function test_cp26_no_hay_respuestas_en_un_documento_atendido(): void
    {
        $this->actingAs($this->principal)->patch(route('documentos.atender', $this->documento));

        $this->get(route('documentos.show', $this->documento))->assertOk()->assertDontSee('Registrar respuesta');
        $this->post(route('respuestas.store', $this->documento), $this->respuesta())->assertForbidden();
        $this->assertSame(0, Respuesta::query()->count());
    }

    public function test_nuevo_depende_del_acceso_previo_y_de_la_primera_consulta(): void
    {
        $this->actingAs($this->principal);

        $this->withSession(['acceso_previo' => now()->subDay()->toDateTimeString()])->get(route('bandeja.index'))->assertSee('(1 nuevo)');
        $this->withSession(['acceso_previo' => now()->addMinute()->toDateTimeString()])->get(route('bandeja.index'))->assertDontSee('(1 nuevo)');

        $this->withSession(['acceso_previo' => null]);
        $this->get(route('bandeja.index'))->assertSee('(1 nuevo)');
        $this->get(route('documentos.show', $this->documento));
        $this->get(route('bandeja.index'))->assertDontSee('(1 nuevo)')->assertSee($this->documento->codigo_registro);
    }

    public function test_bandeja_no_muestra_documentos_ajenos(): void
    {
        $this->actingAs(Usuario::factory()->create());

        foreach (['pendientes', 'atendidos', 'informativos', 'otra'] as $pestana) {
            $this->get(route('bandeja.index', ['pestana' => $pestana]))->assertOk()->assertDontSee($this->documento->codigo_registro);
        }
    }

    /** @return array<string, mixed> */
    private function respuesta(array $cambios = []): array
    {
        return array_merge([
            'tipo' => 'Informe',
            'numero' => 'N.º 012-2026',
            'fecha' => now()->toDateString(),
            'destinatario' => 'DIRESA Apurímac',
            'descripcion' => 'Informe solicitado',
        ], $cambios);
    }
}
