<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Enums\TipoDestinatario;
use App\Models\CorrelativoAnual;
use App\Models\Derivacion;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\ObservacionIngreso;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use App\Services\HistorialService;
use App\Services\RegistroDocumentoService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

/**
 * H4 — Registro (CU-02): CP-03 a CP-07 y CP-14.
 */
class RegistroDocumentoTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Usuario $mesaPartes;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->travelTo(now()->setDate(2026, 12, 11)->setTime(9, 15));
        $this->mesaPartes = Usuario::factory()->conRol(RolNombre::MesaDePartes)->create();
        $this->actingAs($this->mesaPartes);
    }

    // ---------------------------------------------------------------- CP-03

    public function test_cp03_registrar_documento_valido_asigna_el_correlativo(): void
    {
        $this->get(route('documentos.create'))->assertOk()->assertSee('Siguiente número: <strong>0394-2026</strong>', false);

        $respuesta = $this->post(route('documentos.store'), $this->datos());

        $doc = Documento::query()->sole();
        $respuesta->assertRedirect(route('documentos.confirmacion', $doc));

        $this->assertSame('0394-2026', $doc->codigo_registro);
        $this->assertSame(394, $doc->numero_registro);
        $this->assertSame(2026, $doc->anio);
        $this->assertSame(EstadoDocumento::Registrado, $doc->estado);
        $this->assertSame($this->mesaPartes->id_usuario, $doc->id_usuario_registro);
        $this->assertSame(394, CorrelativoAnual::query()->find(2026)->ultimo_numero);

        $historial = Historial::query()->where('id_documento', $doc->id_documento)->get();
        $this->assertCount(1, $historial);
        $this->assertSame(AccionHistorial::Registro, $historial[0]->accion);
        $this->assertSame('Registrado por '.$this->mesaPartes->trabajador->nombreCompleto(), $historial[0]->detalle);

        $this->get(route('documentos.confirmacion', $doc))
            ->assertOk()
            ->assertSee('0394-2026')
            ->assertSee('en el documento y archive su copia');
    }

    public function test_registrar_con_pdf_lo_guarda_en_el_disco_privado(): void
    {
        $this->post(route('documentos.store'), $this->datos() + ['pdf' => $this->pdf()]);

        $doc = Documento::query()->sole();
        $this->assertMatchesRegularExpression('#^documentos/2026/[0-9a-f-]{36}\.pdf$#', $doc->ruta_pdf);
        Storage::disk('local')->assertExists($doc->ruta_pdf);
    }

    // ---------------------------------------------------------------- CP-04

    public function test_cp04_primer_documento_del_anio_siguiente_es_0001(): void
    {
        $this->travelTo(now()->setDate(2027, 1, 2)->setTime(8, 0));

        $this->post(route('documentos.store'), $this->datos(['fecha_recepcion' => '2026-12-31']));

        $doc = Documento::query()->sole();
        $this->assertSame('0001-2027', $doc->codigo_registro);
        $this->assertSame(1, CorrelativoAnual::query()->find(2027)->ultimo_numero);
        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    // ---------------------------------------------------------------- CP-05

    public function test_cp05_registros_seguidos_reciben_numeros_distintos_y_consecutivos_con_bloqueo(): void
    {
        $servicio = app(RegistroDocumentoService::class);

        DB::enableQueryLog();
        $a = $servicio->registrar($this->datos(), null, $this->mesaPartes);
        $b = $servicio->registrar($this->datos(), null, $this->mesaPartes);
        $consultas = collect(DB::getQueryLog())->pluck('query');

        $this->assertSame(['0394-2026', '0395-2026'], [$a->codigo_registro, $b->codigo_registro]);
        $this->assertTrue(
            $consultas->contains(fn (string $sql) => str_contains($sql, 'correlativo_anual') && str_contains(strtolower($sql), 'for update')),
            'El correlativo debe leerse con SELECT … FOR UPDATE.',
        );
    }

    public function test_si_se_supera_9999_no_se_registra_ni_se_consume_numero(): void
    {
        CorrelativoAnual::query()->whereKey(2026)->update(['ultimo_numero' => 9999]);

        $this->from(route('documentos.create'))->post(route('documentos.store'), $this->datos())
            ->assertRedirect(route('documentos.create'))
            ->assertSessionHas('error');

        $this->assertSame(0, Documento::query()->count());
        $this->assertSame(9999, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    public function test_si_algo_falla_se_revierte_todo_y_se_borra_el_pdf_subido(): void
    {
        $this->app->instance(HistorialService::class, new class extends HistorialService
        {
            public function registrar(...$args): Historial
            {
                throw new RuntimeException('Falla simulada');
            }
        });

        try {
            app(RegistroDocumentoService::class)->registrar($this->datos(), $this->pdf(), $this->mesaPartes);
            $this->fail('Se esperaba una excepción.');
        } catch (RuntimeException $e) {
            $this->assertSame('Falla simulada', $e->getMessage());
        }

        $this->assertSame(0, Documento::query()->count());
        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);
        $this->assertSame([], Storage::disk('local')->allFiles());
    }

    // ---------------------------------------------------------------- CP-06

    public function test_cp06_archivo_no_pdf_se_rechaza_y_se_conservan_los_datos(): void
    {
        $datos = $this->datos();

        $this->from(route('documentos.create'))
            ->post(route('documentos.store'), $datos + ['pdf' => UploadedFile::fake()->create('foto.jpg', 200, 'image/jpeg')])
            ->assertRedirect(route('documentos.create'))
            ->assertSessionHasErrors(['pdf' => 'El archivo debe ser un PDF.'])
            ->assertSessionHasInput('remitente', $datos['remitente'])
            ->assertSessionHasInput('asunto', $datos['asunto']);

        $this->assertSame(0, Documento::query()->count());
        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    public function test_cp06_pdf_de_mas_de_10_mb_se_rechaza(): void
    {
        $this->post(route('documentos.store'), $this->datos() + ['pdf' => UploadedFile::fake()->create('grande.pdf', 10241, 'application/pdf')])
            ->assertSessionHasErrors(['pdf' => 'El PDF no puede pesar más de 10 MB.']);

        $this->assertSame(0, Documento::query()->count());
    }

    public function test_validaciones_del_registro(): void
    {
        $this->post(route('documentos.store'), $this->datos([
            'fecha_recepcion' => '2026-12-12',
            'remitente' => '',
            'asunto' => str_repeat('a', 256),
        ]))->assertSessionHasErrors(['fecha_recepcion', 'remitente', 'asunto']);

        $this->assertSame(0, Documento::query()->count());
    }

    // ---------------------------------------------------------------- CP-07

    public function test_cp07_registrar_observacion_sin_numero_ni_consumir_correlativo(): void
    {
        $this->get(route('observaciones.create', ['remitente' => 'Municipalidad de Tamburco', 'asunto' => 'Solicitud de apoyo']))
            ->assertOk()
            ->assertSee('value="Municipalidad de Tamburco"', false);

        $this->post(route('observaciones.store'), [
            'tipo' => 'Observado',
            'id_tipo' => TipoDocumento::query()->where('nombre', 'Solicitud')->value('id_tipo'),
            'remitente' => 'Municipalidad de Tamburco',
            'asunto' => 'Solicitud de apoyo',
            'motivo' => 'Falta la firma del alcalde.',
        ])->assertRedirect(route('observaciones.index'))->assertSessionHas('exito');

        $obs = ObservacionIngreso::query()->sole();
        $this->assertSame('Falta la firma del alcalde.', $obs->motivo);
        $this->assertSame($this->mesaPartes->id_usuario, $obs->id_usuario);
        $this->assertNotNull($obs->fecha);
        $this->assertSame(0, Documento::query()->count());
        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);

        $this->get(route('observaciones.index'))->assertOk()->assertSee('Falta la firma del alcalde.');
    }

    public function test_secretaria_ve_observaciones_pero_no_las_registra(): void
    {
        $this->actingAs(Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create());

        $this->get(route('observaciones.index'))->assertOk();
        $this->get(route('observaciones.create'))->assertForbidden();
        $this->post(route('observaciones.store'), [])->assertForbidden();
    }

    // ---------------------------------------------------------------- Corrección (RN-07)

    public function test_corregir_en_registrado_guarda_antes_y_despues_en_el_historial(): void
    {
        $doc = $this->registrar();

        $this->put(route('documentos.update', $doc), $this->datos(['remitente' => 'UGEL Abancay', 'asunto' => 'Asunto corregido']))
            ->assertRedirect(route('documentos.show', $doc));

        $doc->refresh();
        $this->assertSame('UGEL Abancay', $doc->remitente);

        $correccion = Historial::query()->where('id_documento', $doc->id_documento)->where('accion', AccionHistorial::Correccion->value)->sole();
        $this->assertStringContainsString('Remitente: «Dirección Regional de Salud Apurímac» → «UGEL Abancay»', $correccion->detalle);
        $this->assertStringContainsString('Asunto: «Solicita información de proyectos» → «Asunto corregido»', $correccion->detalle);
    }

    public function test_corregir_sin_cambios_no_escribe_historial(): void
    {
        $doc = $this->registrar();

        $this->put(route('documentos.update', $doc), $this->datos());

        $this->assertSame(0, Historial::query()->where('accion', AccionHistorial::Correccion->value)->count());
    }

    public function test_correccion_en_derivado_da_403(): void
    {
        $doc = $this->registrar();
        $doc->update(['estado' => EstadoDocumento::Derivado]);

        $this->get(route('documentos.edit', $doc))->assertForbidden();
        $this->put(route('documentos.update', $doc), $this->datos(['remitente' => 'Otro']))->assertForbidden();
        $this->assertNotSame('Otro', $doc->fresh()->remitente);
    }

    public function test_secretaria_general_no_registra_ni_corrige(): void
    {
        $doc = $this->registrar();
        $this->actingAs(Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create());

        $this->get(route('documentos.create'))->assertForbidden();
        $this->post(route('documentos.store'), $this->datos())->assertForbidden();
        $this->put(route('documentos.update', $doc), $this->datos(['remitente' => 'Otro']))->assertForbidden();
        $this->get(route('documentos.show', $doc))->assertOk()->assertDontSee('Corregir datos');
    }

    // ---------------------------------------------------------------- PDF posterior

    public function test_adjuntar_pdf_despues_registra_pdf_adjunto(): void
    {
        $doc = $this->registrar();

        $this->post(route('documentos.pdf.adjuntar', $doc), ['pdf' => $this->pdf()])
            ->assertRedirect(route('documentos.show', $doc));

        $doc->refresh();
        Storage::disk('local')->assertExists($doc->ruta_pdf);
        $this->assertSame(1, Historial::query()->where('id_documento', $doc->id_documento)->where('accion', AccionHistorial::PdfAdjunto->value)->count());

        // Ya tiene PDF: no se adjunta otro.
        $this->post(route('documentos.pdf.adjuntar', $doc), ['pdf' => $this->pdf()])->assertForbidden();
    }

    public function test_adjuntar_pdf_se_permite_en_derivado_pero_no_en_atendido(): void
    {
        $derivado = $this->registrar();
        $derivado->update(['estado' => EstadoDocumento::Derivado]);
        $this->post(route('documentos.pdf.adjuntar', $derivado), ['pdf' => $this->pdf()])->assertSessionHas('exito');

        $atendido = $this->registrar();
        $atendido->update(['estado' => EstadoDocumento::Atendido]);
        $this->post(route('documentos.pdf.adjuntar', $atendido), ['pdf' => $this->pdf()])->assertForbidden();
    }

    // ---------------------------------------------------------------- CP-14 y visibilidad del PDF

    public function test_cp14_url_del_pdf_sin_sesion_redirige_al_login(): void
    {
        $doc = $this->registrar($this->pdf());
        $this->post('/logout');

        $this->get(route('documentos.pdf', $doc))->assertRedirect('/login');
        $this->get(route('documentos.show', $doc))->assertRedirect('/login');
    }

    public function test_pdf_lo_descargan_mesa_de_partes_secretaria_y_principal_pero_no_informativo_ni_otros(): void
    {
        $doc = $this->registrar($this->pdf());
        $principal = Usuario::factory()->create();
        $informado = Usuario::factory()->create();
        $otro = Usuario::factory()->create();
        $this->derivarA($doc, $principal, $informado);

        $this->get(route('documentos.pdf', $doc))->assertOk()->assertDownload('0394-2026.pdf');

        $this->actingAs(Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create())->get(route('documentos.pdf', $doc))->assertOk();
        $this->actingAs($principal)->get(route('documentos.pdf', $doc))->assertOk();
        $this->actingAs($informado)->get(route('documentos.pdf', $doc))->assertForbidden();
        $this->actingAs($otro)->get(route('documentos.pdf', $doc))->assertForbidden();
    }

    public function test_ficha_segun_papel(): void
    {
        $doc = $this->registrar();
        $principal = Usuario::factory()->create();
        $informado = Usuario::factory()->create();
        $this->derivarA($doc, $principal, $informado);

        $this->get(route('documentos.show', $doc))->assertOk()->assertSee('Recorrido del documento');
        $this->actingAs($principal)->get(route('documentos.show', $doc))->assertOk()->assertSee('Recorrido del documento');
        $this->actingAs($informado)->get(route('documentos.show', $doc))->assertOk()->assertDontSee('Recorrido del documento');
        $this->actingAs(Usuario::factory()->create())->get(route('documentos.show', $doc))->assertForbidden();
        $this->actingAs(Usuario::factory()->conRol(RolNombre::AdministradorTI)->create())->get(route('documentos.show', $doc))->assertForbidden();
    }

    public function test_pantallas_del_registro_cargan(): void
    {
        $doc = $this->registrar();

        foreach ([route('documentos.index'), route('documentos.index', ['estado' => 'Registrado']), route('documentos.show', $doc), route('documentos.edit', $doc), route('observaciones.index', ['tipo' => 'Rechazado'])] as $url) {
            $this->get($url)->assertOk();
        }
    }

    /** @return array<string, mixed> */
    private function datos(array $cambios = []): array
    {
        return array_merge([
            'fecha_recepcion' => '2026-12-11',
            'id_tipo' => TipoDocumento::query()->where('nombre', 'Oficio')->value('id_tipo'),
            'numero_documento' => 'Oficio N.º 00582-2026',
            'remitente' => 'Dirección Regional de Salud Apurímac',
            'asunto' => 'Solicita información de proyectos',
            'dirigido_a' => 'Secretaría General',
            'id_proyecto' => null,
        ], $cambios);
    }

    private function pdf(): UploadedFile
    {
        return UploadedFile::fake()->create('oficio.pdf', 300, 'application/pdf');
    }

    private function registrar(?UploadedFile $pdf = null): Documento
    {
        return app(RegistroDocumentoService::class)->registrar($this->datos(), $pdf, $this->mesaPartes);
    }

    private function derivarA(Documento $doc, Usuario $principal, Usuario $informado): void
    {
        $derivacion = Derivacion::query()->create([
            'id_documento' => $doc->id_documento,
            'id_usuario' => Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create()->id_usuario,
            'proveido' => 'Atender.',
        ]);
        foreach ([[$principal, TipoDestinatario::Principal], [$informado, TipoDestinatario::Informativo]] as [$usuario, $tipo]) {
            Destinatario::query()->create(['id_derivacion' => $derivacion->id_derivacion, 'id_trabajador' => $usuario->id_trabajador, 'tipo' => $tipo]);
        }
        $doc->update(['estado' => EstadoDocumento::Derivado]);
    }
}
