<?php

namespace Tests\Feature;

use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\Usuario;
use App\Services\AtencionService;
use App\Services\BandejaService;
use App\Services\DerivacionService;
use App\Services\RegistroDocumentoService;
use App\Services\RespuestaService;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\PruebaCargaSeeder;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * H7 — Búsqueda y recorrido (CU-07): CP-13, CP-15, CP-21 y CP-22.
 * Usa DatabaseTruncation: el índice FULLTEXT de InnoDB no ve filas de una transacción sin confirmar.
 */
class BusquedaTest extends TestCase
{
    use DatabaseTruncation;

    protected $seeder = DatabaseSeeder::class;

    private Usuario $mesaPartes;

    protected function setUp(): void
    {
        parent::setUp();

        Notification::fake();
        $this->mesaPartes = Usuario::factory()->conRol(RolNombre::MesaDePartes)->create();
        $this->actingAs($this->mesaPartes);
    }

    protected function tearDown(): void
    {
        // Las demás pruebas usan transacciones y esperan solo los datos iniciales.
        $this->truncateTablesForAllConnections();
        $this->seed(DatabaseSeeder::class);

        parent::tearDown();
    }

    public function test_cp13_trabajador_no_encuentra_ni_abre_un_documento_ajeno(): void
    {
        $principal = Usuario::factory()->create();
        $informado = Usuario::factory()->create();
        $documento = $this->derivado($principal, $informado);

        foreach ([$principal, $informado] as $usuario) {
            $this->actingAs($usuario);
            $this->assertResultados([$documento], []);
        }

        $this->actingAs(Usuario::factory()->create());
        $this->assertResultados([], ['numero' => $documento->codigo_registro]);
        $this->get(route('documentos.show', $documento))->assertForbidden();
    }

    public function test_cada_filtro_devuelve_solo_lo_que_corresponde(): void
    {
        $proyecto = Proyecto::factory()->create();
        $responsable = Usuario::factory()->create();
        $responsable->trabajador->update(['nombres' => 'Rosa Elvira', 'apellidos' => 'Quispe Huamán']);

        $a = Documento::factory()->create([
            'numero_documento' => 'Oficio N.º 77777-2026', 'remitente' => 'UGEL Abancay 100%', 'asunto' => 'Solicita relación de beneficiarios de riego',
            'fecha_recepcion' => '2026-03-10', 'id_proyecto' => $proyecto->id_proyecto,
        ]);
        $b = Documento::factory()->create([
            'numero_documento' => 'Carta 1', 'remitente' => 'Parroquia', 'asunto' => 'Comunica actividades de Navidad', 'fecha_recepcion' => '2026-05-20',
        ]);
        $this->derivar($b, $responsable);

        $this->assertResultados([$a, $b], []);
        $this->assertResultados([$a], ['numero' => $a->refresh()->codigo_registro]);
        $this->assertResultados([$a], ['numero' => '77777']);
        $this->assertResultados([$a], ['remitente' => 'abancay']);
        $this->assertResultados([$a], ['remitente' => '100%']);
        $this->assertResultados([], ['remitente' => 'U%L']);
        $this->assertResultados([$a], ['asunto' => 'beneficiarios riego']);
        $this->assertResultados([$a], ['asunto' => 'benef']);
        $this->assertResultados([$a], ['asunto' => 'relacion de riego']);
        $this->assertResultados([], ['asunto' => 'riego Navidad']);
        $this->assertResultados([], ['asunto' => '+-*"(']);
        $this->assertResultados([$b], ['trabajador' => 'rosa quispe']);
        $this->assertResultados([$a], ['id_proyecto' => $proyecto->id_proyecto]);
        $this->assertResultados([$a], ['desde' => '2026-03-10', 'hasta' => '2026-03-10']);
        $this->assertResultados([$b], ['desde' => '2026-03-11']);
        $this->assertResultados([$b], ['estado' => 'Derivado']);
        $this->get(route('busqueda.index', ['numero' => 'no-existe']))->assertSee('No se encontraron documentos');
    }

    public function test_rango_de_fechas_invertido_muestra_el_error(): void
    {
        $this->followingRedirects()->get(route('busqueda.index', ['desde' => '2026-05-02', 'hasta' => '2026-05-01']))
            ->assertOk()->assertSee('no puede ser anterior a «Desde»');
    }

    public function test_cp15_buscar_con_5000_documentos_en_menos_de_3_segundos(): void
    {
        $this->seed(PruebaCargaSeeder::class);

        foreach ([['remitente' => 'Institución 77'], ['asunto' => 'información expediente'], []] as $filtros) {
            $inicio = microtime(true);
            $this->get(route('busqueda.index', $filtros))->assertOk();
            $this->assertLessThan(3, microtime(true) - $inicio);
        }

        $this->assertSame(20, $this->get(route('busqueda.index', ['remitente' => 'Institución 77']))->viewData('documentos')->total());
    }

    public function test_cp21_recorrido_completo_de_un_documento_atendido(): void
    {
        $principal = Usuario::factory()->create();
        $documento = app(RegistroDocumentoService::class)->registrar([
            'fecha_recepcion' => now()->toDateString(), 'id_tipo' => 1, 'remitente' => 'DIRESA', 'asunto' => 'Solicita informe',
        ], null, $this->mesaPartes);
        $secretaria = $this->derivar($documento, $principal);
        app(BandejaService::class)->registrarPrimeraConsulta($documento, $principal);
        app(RespuestaService::class)->registrar($documento, ['tipo' => 'Informe', 'numero' => '010-2026', 'fecha' => now()->toDateString()], null, $principal);
        app(AtencionService::class)->marcarAtendido($documento, 'Informe entregado.', $principal);

        $this->get(route('documentos.show', $documento))->assertOk()->assertSeeInOrder([
            'Recorrido del documento',
            'Registro', $this->mesaPartes->trabajador->nombreCompleto(),
            'Derivación', $secretaria->trabajador->nombreCompleto(),
            'Primera consulta', $principal->trabajador->nombreCompleto(),
            'Respuesta registrada', 'Informe 010-2026',
            'Atendido', 'Informe entregado.',
        ]);
    }

    public function test_cp22_antiguedad_de_un_documento_derivado_hace_tres_dias(): void
    {
        $principal = Usuario::factory()->create();
        $documento = $this->derivado($principal, Usuario::factory()->create());
        $documento->derivacion->update(['fecha_derivacion' => now()->subDays(3)]);

        foreach ([route('busqueda.index'), route('documentos.show', $documento)] as $url) {
            $this->get($url)->assertOk()->assertSee('3 días')->assertDontSee('vencid');
        }
        $this->actingAs($principal)->get(route('bandeja.index'))->assertSee('3 días');

        app(AtencionService::class)->marcarAtendido($documento, null, $principal);
        $this->assertSame('—', $documento->refresh()->antiguedad());
    }

    /** @param  array<int, Documento>  $esperados */
    private function assertResultados(array $esperados, array $filtros): void
    {
        $encontrados = $this->get(route('busqueda.index', $filtros))->assertOk()->viewData('documentos')->pluck('id_documento');

        $this->assertEqualsCanonicalizing(collect($esperados)->pluck('id_documento')->all(), $encontrados->all(), json_encode($filtros, JSON_UNESCAPED_UNICODE));
    }

    private function derivado(Usuario $principal, Usuario $informado): Documento
    {
        $documento = Documento::factory()->create(['fecha_registro' => now()->subDays(3)])->refresh();
        $this->derivar($documento, $principal, [$informado->id_trabajador]);
        $this->assertSame(EstadoDocumento::Derivado, $documento->refresh()->estado);

        return $documento;
    }

    private function derivar(Documento $documento, Usuario $principal, array $informativos = []): Usuario
    {
        $secretaria = Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create();
        app(DerivacionService::class)->derivar($documento, 'Atender.', $principal->id_trabajador, $informativos, $secretaria);

        return $secretaria;
    }
}
