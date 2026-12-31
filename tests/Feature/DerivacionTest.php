<?php

namespace Tests\Feature;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Enums\TipoDestinatario;
use App\Models\Derivacion;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Historial;
use App\Models\Trabajador;
use App\Models\Usuario;
use App\Notifications\DocumentoDerivadoNotification;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * H5 — Derivación (CU-03): CP-08, CP-09, CP-10, CP-23 y CP-25.
 */
class DerivacionTest extends TestCase
{
    use RefreshDatabase;

    protected $seed = true;

    private Usuario $secretaria;

    private Documento $documento;

    protected function setUp(): void
    {
        parent::setUp();

        $this->secretaria = Usuario::factory()->conRol(RolNombre::SecretariaGeneral)->create();
        $this->documento = Documento::factory()->create()->refresh();
        $this->actingAs($this->secretaria);
    }

    public function test_bandeja_muestra_solo_registrados_los_mas_antiguos_primero(): void
    {
        $this->documento->update(['fecha_registro' => now()]);
        $antiguo = Documento::factory()->create(['fecha_registro' => now()->subDays(3)])->refresh();
        $derivado = Documento::factory()->create(['estado' => EstadoDocumento::Derivado])->refresh();

        $this->get(route('secretaria.bandeja'))->assertOk()
            ->assertSeeInOrder([$antiguo->codigo_registro, $this->documento->codigo_registro])
            ->assertDontSee($derivado->codigo_registro);
    }

    public function test_cp08_derivar_sin_principal_no_se_permite(): void
    {
        $this->from(route('derivaciones.create', $this->documento))
            ->post(route('derivaciones.store', $this->documento), ['proveido' => 'Atender.'])
            ->assertRedirect(route('derivaciones.create', $this->documento))
            ->assertSessionHasErrors('id_principal')
            ->assertSessionHasInput('proveido', 'Atender.');

        $this->assertSinDerivar();
    }

    public function test_proveido_es_obligatorio(): void
    {
        $this->derivar(Usuario::factory()->create()->id_trabajador, [], '')->assertSessionHasErrors('proveido');
        $this->assertSinDerivar();
    }

    public function test_cp09_derivar_con_un_principal_y_dos_informados(): void
    {
        Notification::fake();
        $principal = Usuario::factory()->create();
        $informados = Usuario::factory()->count(2)->create();

        $this->derivar($principal->id_trabajador, $informados->pluck('id_trabajador')->all())
            ->assertRedirect(route('secretaria.bandeja'))->assertSessionHas('exito');

        $this->assertSame(EstadoDocumento::Derivado, $this->documento->refresh()->estado);
        $derivacion = Derivacion::query()->sole();
        $this->assertSame($this->secretaria->id_usuario, $derivacion->id_usuario);
        $this->assertSame($principal->id_trabajador, $derivacion->principal->id_trabajador);
        $this->assertCount(2, $derivacion->informativos);

        $historial = Historial::query()->sole();
        $this->assertSame(AccionHistorial::Derivacion, $historial->accion);
        $this->assertStringContainsString("Principal: {$principal->trabajador->nombreCompleto()}.", $historial->detalle);

        // Los tres lo ven en su bandeja y reciben un aviso según su papel.
        $this->actingAs($principal)->get(route('bandeja.index'))->assertSee($this->documento->codigo_registro);
        Notification::assertSentTo($principal->trabajador, DocumentoDerivadoNotification::class,
            fn ($aviso) => $aviso->papel === TipoDestinatario::Principal
                && $aviso->toMail($principal->trabajador)->subject === "Documento {$this->documento->codigo_registro} derivado a usted (Principal)");
        foreach ($informados as $informado) {
            $this->actingAs($informado)->get(route('bandeja.index', ['pestana' => 'informativos']))->assertSee($this->documento->codigo_registro);
            Notification::assertSentTo($informado->trabajador, DocumentoDerivadoNotification::class,
                fn ($aviso) => $aviso->papel === TipoDestinatario::Informativo);
        }
        Notification::assertCount(3);
    }

    public function test_trabajador_sin_correo_solo_lo_ve_en_su_bandeja(): void
    {
        Notification::fake();
        $principal = Usuario::factory()->create(['id_trabajador' => Trabajador::factory()->sinCorreo()]);

        $this->derivar($principal->id_trabajador);

        Notification::assertNothingSent();
        $this->actingAs($principal)->get(route('bandeja.index'))->assertSee($this->documento->codigo_registro);
    }

    public function test_cp10_mesa_de_partes_no_puede_derivar(): void
    {
        $principal = Usuario::factory()->create();
        $this->actingAs(Usuario::factory()->conRol(RolNombre::MesaDePartes)->create());

        $this->get(route('documentos.show', $this->documento))->assertOk()->assertDontSee(route('derivaciones.create', $this->documento));
        $this->get(route('derivaciones.create', $this->documento))->assertForbidden();
        $this->derivar($principal->id_trabajador)->assertForbidden();
        $this->assertSinDerivar();
    }

    public function test_cp23_trabajador_sin_cuenta_activa_no_puede_ser_principal_pero_si_informado(): void
    {
        $sinCuenta = Trabajador::factory()->create();
        $cuentaInactiva = Usuario::factory()->inactivo()->create()->trabajador;

        $vista = $this->get(route('derivaciones.create', $this->documento))->assertOk();
        $this->assertFalse($vista->viewData('principales')->contains($sinCuenta));
        $this->assertFalse($vista->viewData('principales')->contains($cuentaInactiva));
        $this->assertTrue($vista->viewData('trabajadores')->contains($sinCuenta));

        $this->derivar($sinCuenta->id_trabajador)->assertSessionHasErrors('id_principal');
        $this->derivar($cuentaInactiva->id_trabajador)->assertSessionHasErrors('id_principal');
        $this->assertSinDerivar();

        Notification::fake();
        $this->derivar(Usuario::factory()->create()->id_trabajador, [$sinCuenta->id_trabajador])->assertSessionHas('exito');
    }

    public function test_principal_no_puede_ser_informado_ni_informado_inactivo(): void
    {
        $principal = Usuario::factory()->create()->id_trabajador;

        $this->derivar($principal, [$principal])->assertSessionHasErrors('informativos.0');
        $this->derivar($principal, [Trabajador::factory()->inactivo()->create()->id_trabajador])->assertSessionHasErrors('informativos.0');
        $this->assertSinDerivar();
    }

    public function test_segunda_derivacion_se_rechaza(): void
    {
        Notification::fake();
        $this->derivar(Usuario::factory()->create()->id_trabajador);

        $this->derivar(Usuario::factory()->create()->id_trabajador)->assertSessionHas('error');
        $this->assertSame(1, Derivacion::query()->count());
        $this->assertSame(1, Destinatario::query()->count());
        $this->get(route('derivaciones.create', $this->documento))->assertRedirect(route('documentos.show', $this->documento));
    }

    public function test_cp25_si_falla_el_correo_la_derivacion_se_conserva(): void
    {
        // Cola «sync» y un servidor SMTP que no existe: el envío falla de inmediato.
        config(['mail.default' => 'smtp', 'mail.mailers.smtp.host' => '127.0.0.1', 'mail.mailers.smtp.port' => 1]);
        Log::spy();
        $principal = Usuario::factory()->create();
        $informado = Usuario::factory()->create();

        $this->derivar($principal->id_trabajador, [$informado->id_trabajador])->assertSessionHas('exito');

        $this->assertSame(EstadoDocumento::Derivado, $this->documento->refresh()->estado);
        $this->actingAs($principal)->get(route('bandeja.index'))->assertSee($this->documento->codigo_registro);
        Log::shouldHaveReceived('error')->withArgs(fn ($mensaje) => str_contains($mensaje, $this->documento->codigo_registro))->atLeast()->times(2);
    }

    public function test_demo_seeder_completa_el_tramite_y_se_puede_repetir(): void
    {
        Documento::query()->delete();
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);

        $porEstado = Documento::query()->toBase()->selectRaw('estado, COUNT(*) AS total')->groupBy('estado')->pluck('total', 'estado');
        $this->assertEquals(['Registrado' => 8, 'Derivado' => 7, 'Atendido' => 5], $porEstado->all());
        $this->assertSame(0, Historial::query()->where('fecha_hora', '>', now())->count());
        $this->get(route('secretaria.derivados'))->assertOk();
    }

    private function derivar(int $idPrincipal, array $informativos = [], string $proveido = 'Atender y responder.')
    {
        return $this->post(route('derivaciones.store', $this->documento), [
            'proveido' => $proveido,
            'id_principal' => $idPrincipal,
            'informativos' => $informativos,
        ]);
    }

    private function assertSinDerivar(): void
    {
        $this->assertSame(EstadoDocumento::Registrado, $this->documento->refresh()->estado);
        $this->assertSame(0, Derivacion::query()->count());
        $this->assertSame(0, Historial::query()->count());
    }
}
