<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\RolNombre;
use App\Enums\TipoDestinatario;
use App\Models\CorrelativoAnual;
use App\Models\Derivacion;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\Trabajador;
use App\Models\Usuario;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use LogicException;
use Tests\TestCase;

/**
 * H1 — Datos (SPEC §11, §12, §20): columnas generadas, restricciones UNIQUE y seeders.
 */
class EsquemaDatosTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    public function test_seeders_cargan_los_datos_iniciales_del_script(): void
    {
        $this->assertSame(
            ['Mesa de Partes', 'Secretaría General', 'Trabajador', 'Administrador TI'],
            DB::table('rol')->orderBy('id_rol')->pluck('nombre')->all(),
        );
        $this->assertSame(10, DB::table('area')->count());
        $this->assertSame('Pisos 2 y 3, y edificio de al frente', DB::table('area')->where('nombre', 'Proyectos')->value('ubicacion'));
        $this->assertSame(7, DB::table('tipo_documento')->count());
        $this->assertSame(393, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    public function test_seeders_se_pueden_ejecutar_de_nuevo_sin_duplicar_ni_pisar_el_correlativo(): void
    {
        CorrelativoAnual::query()->whereKey(2026)->update(['ultimo_numero' => 410]);

        $this->seed();

        $this->assertSame(4, DB::table('rol')->count());
        $this->assertSame(10, DB::table('area')->count());
        $this->assertSame(7, DB::table('tipo_documento')->count());
        $this->assertSame(410, CorrelativoAnual::query()->find(2026)->ultimo_numero);
    }

    public function test_codigo_registro_es_columna_generada_nnnn_aaaa(): void
    {
        $doc = Documento::factory()->create(['numero_registro' => 394, 'anio' => 2026]);
        $otro = Documento::factory()->create(['numero_registro' => 1, 'anio' => 2027]);

        $this->assertSame('0394-2026', $doc->fresh()->codigo_registro);
        $this->assertSame('0001-2027', $otro->fresh()->codigo_registro);
        $this->assertNotContains('codigo_registro', $doc->getFillable());
    }

    public function test_no_se_repite_el_numero_en_el_mismo_anio(): void
    {
        Documento::factory()->create(['numero_registro' => 500, 'anio' => 2026]);
        Documento::factory()->create(['numero_registro' => 500, 'anio' => 2027]);  // otro año: permitido

        $this->expectException(QueryException::class);
        Documento::factory()->create(['numero_registro' => 500, 'anio' => 2026]);
    }

    public function test_una_sola_derivacion_por_documento(): void
    {
        $doc = Documento::factory()->create();
        $this->derivar($doc);

        $this->expectException(QueryException::class);
        $this->derivar($doc);
    }

    public function test_maximo_un_principal_por_derivacion(): void
    {
        $derivacion = $this->derivar(Documento::factory()->create());
        $this->destinatario($derivacion, TipoDestinatario::Principal);
        $this->destinatario($derivacion, TipoDestinatario::Informativo);
        $this->destinatario($derivacion, TipoDestinatario::Informativo);

        $this->assertSame($derivacion->id_derivacion, $derivacion->principal()->first()->principal_de);
        $this->assertNull($derivacion->informativos()->first()->principal_de);

        $this->expectException(QueryException::class);
        $this->destinatario($derivacion, TipoDestinatario::Principal);
    }

    public function test_un_trabajador_no_se_repite_en_la_misma_derivacion(): void
    {
        $derivacion = $this->derivar(Documento::factory()->create());
        $trabajador = Trabajador::factory()->create();
        $this->destinatario($derivacion, TipoDestinatario::Principal, $trabajador);

        $this->expectException(QueryException::class);
        $this->destinatario($derivacion, TipoDestinatario::Informativo, $trabajador);
    }

    public function test_un_trabajador_tiene_como_maximo_una_cuenta(): void
    {
        $usuario = Usuario::factory()->create();

        $this->expectException(QueryException::class);
        Usuario::factory()->create(['id_trabajador' => $usuario->id_trabajador]);
    }

    public function test_historial_no_se_puede_modificar(): void
    {
        $historial = $this->historial();

        $this->expectException(LogicException::class);
        $historial->update(['detalle' => 'cambiado']);
    }

    public function test_historial_no_se_puede_eliminar(): void
    {
        $historial = $this->historial();

        $this->expectException(LogicException::class);
        $historial->delete();
    }

    public function test_fechas_por_defecto_de_la_base_estan_en_hora_de_lima(): void
    {
        $historial = $this->historial()->fresh();

        $this->assertLessThan(60, abs(now()->diffInSeconds($historial->fecha_hora)));
    }

    public function test_relaciones_principales_del_modelo(): void
    {
        $doc = Documento::factory()->create();
        $derivacion = $this->derivar($doc);
        $principal = $this->destinatario($derivacion, TipoDestinatario::Principal);

        $doc->refresh();
        $this->assertTrue($doc->derivacion->is($derivacion));
        $this->assertTrue($doc->derivacion->principal->trabajador->is($principal->trabajador));
        $this->assertSame(RolNombre::MesaDePartes, $doc->usuarioRegistro->rol->nombre);
        $this->assertNotNull($principal->trabajador->ubicacion());
    }

    private function derivar(Documento $doc): Derivacion
    {
        return Derivacion::query()->create([
            'id_documento' => $doc->id_documento,
            'id_usuario' => Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create()->id_usuario,
            'proveido' => 'Atender y emitir informe.',
        ]);
    }

    private function destinatario(Derivacion $derivacion, TipoDestinatario $tipo, ?Trabajador $trabajador = null): Destinatario
    {
        return Destinatario::query()->create([
            'id_derivacion' => $derivacion->id_derivacion,
            'id_trabajador' => ($trabajador ?? Trabajador::factory()->create())->id_trabajador,
            'tipo' => $tipo,
        ])->fresh();
    }

    private function historial(): Historial
    {
        $doc = Documento::factory()->create();

        return Historial::query()->create([
            'id_documento' => $doc->id_documento,
            'id_usuario' => $doc->id_usuario_registro,
            'accion' => AccionHistorial::Registro,
            'detalle' => 'Registrado por prueba',
        ]);
    }
}
