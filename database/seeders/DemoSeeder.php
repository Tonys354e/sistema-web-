<?php

namespace Database\Seeders;

use App\Enums\RolNombre;
use App\Models\Derivacion;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\TipoDocumento;
use App\Models\Trabajador;
use App\Models\Usuario;
use App\Services\AtencionService;
use App\Services\BandejaService;
use App\Services\DerivacionService;
use App\Services\RegistroDocumentoService;
use App\Services\RespuestaService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * SOLO DESARROLLO (SPEC §20). Nunca ejecutar en producción.
 *   php artisan db:seed --class=DemoSeeder
 *
 * Crea una cuenta por rol, 6 trabajadores (4 con cuenta «Trabajador»), 2 proyectos
 * y 20 documentos: 8 «Registrado», 7 «Derivado» y 5 «Atendido», creados con los servicios reales.
 * Si ya había documentos de demostración, no los borra: completa los que falten.
 */
class DemoSeeder extends Seeder
{
    /** Contraseña de TODAS las cuentas de demostración. Solo para desarrollo. */
    public const CLAVE_DEMO = 'password';

    /** En la publicación de prueba la clave llega por la variable CLAVE_PRUEBA. */
    private static function clave(): string
    {
        return config('publicacion.clave') ?: self::CLAVE_DEMO;
    }

    /** Cuentas de demostración: usuario => [rol, nombres, apellidos, área]. */
    public const CUENTAS = [
        'mpartes' => [RolNombre::MesaDePartes, 'Carmen', 'Rojas Valer', 'Mesa de Partes'],
        'sgeneral' => [RolNombre::SecretariaGeneral, 'Jorge', 'Alarcón Peña', 'Secretaría General'],
        'trabajador' => [RolNombre::Trabajador, 'Lucía', 'Céspedes Mora', 'Logística'],
        'admin' => [RolNombre::AdministradorTI, 'Raúl', 'Medina Torres', 'Gerencia de Administración'],
    ];

    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('DemoSeeder es solo para desarrollo.');
        }

        $this->call(DatabaseSeeder::class);

        foreach (self::CUENTAS as $nombreUsuario => [$rol, $nombres, $apellidos, $area]) {
            if (Usuario::query()->where('nombre_usuario', $nombreUsuario)->exists()) {
                continue;
            }

            Usuario::factory()->conRol($rol)->create([
                'nombre_usuario' => $nombreUsuario,
                'contrasena_hash' => self::clave(),
                'id_trabajador' => Trabajador::factory()->enArea($area)->create([
                    'nombres' => $nombres,
                    'apellidos' => $apellidos,
                ]),
            ]);
        }

        $yaHabiaDocumentos = Documento::query()->exists();

        $this->crearTrabajadoresYProyectos();
        $this->crearTramitesDerivados();   // con fechas de días anteriores: van primero en la numeración

        if (! $yaHabiaDocumentos) {
            $this->crearDocumentos();
        }
    }

    private function crearTrabajadoresYProyectos(): void
    {
        if (Proyecto::query()->exists()) {
            return;
        }

        // 6 trabajadores: 4 con cuenta (pueden ser Responsable Principal) y 2 sin cuenta (solo informados).
        $conCuenta = collect(['Tesorería', 'Jefatura de Contabilidad', 'Proyectos', 'Infraestructura'])
            ->map(fn (string $area) => Usuario::factory()->create([
                'id_trabajador' => Trabajador::factory()->enArea($area),
                'contrasena_hash' => self::clave(),
            ])->trabajador);

        $sinCuenta = collect(['Proyectos', 'Asesoría Legal'])
            ->map(fn (string $area) => Trabajador::factory()->enArea($area)->create());

        $agua = Proyecto::factory()->create(['nombre' => 'Agua segura para comunidades altoandinas']);
        $nutricion = Proyecto::factory()->create(['nombre' => 'Nutrición infantil Apurímac']);

        $agua->asignarTrabajadores([$conCuenta[2]->id_trabajador, $sinCuenta[0]->id_trabajador]);
        $nutricion->asignarTrabajadores([$conCuenta[2]->id_trabajador, $conCuenta[3]->id_trabajador]);
    }

    /** Documentos «Registrado» creados con el servicio real (consumen el correlativo de desarrollo). */
    private function crearDocumentos(): void
    {
        $mesaPartes = Usuario::query()->where('nombre_usuario', 'mpartes')->firstOrFail();
        $tipos = TipoDocumento::query()->pluck('id_tipo', 'nombre');
        $registro = app(RegistroDocumentoService::class);

        $ejemplos = [
            ['Oficio', 'Dirección Regional de Salud Apurímac', 'Solicita información sobre campañas de salud 2026'],
            ['Solicitud', 'Comunidad campesina de Huanipaca', 'Solicita apoyo con víveres por heladas'],
            ['Carta', 'Cáritas del Perú', 'Convocatoria a reunión nacional de directores'],
            ['Oficio múltiple', 'Gobierno Regional de Apurímac', 'Invitación a mesa de concertación'],
            ['Informe', 'Municipalidad Provincial de Abancay', 'Informe de avance de obra de saneamiento'],
            ['Proyecto', 'Asociación de productores de Tamburco', 'Presenta perfil de proyecto de riego tecnificado'],
            ['Oficio', 'UGEL Abancay', 'Solicita relación de beneficiarios del programa escolar'],
            ['Otro', 'Parroquia San Francisco de Asís', 'Comunica actividades de Navidad'],
        ];

        foreach ($ejemplos as $i => [$tipo, $remitente, $asunto]) {
            $registro->registrar([
                'fecha_recepcion' => now()->subDays(count($ejemplos) - $i)->toDateString(),
                'id_tipo' => $tipos[$tipo],
                'numero_documento' => "{$tipo} N.º ".str_pad((string) (100 + $i * 7), 5, '0', STR_PAD_LEFT).'-'.now()->format('Y'),
                'remitente' => $remitente,
                'asunto' => $asunto,
                'dirigido_a' => 'Secretaría General',
            ], null, $mesaPartes);
        }
    }

    /**
     * 12 trámites ya derivados por Secretaría General: 7 en curso y 5 atendidos.
     * La cuenta «trabajador» es Principal de la mayoría e informada de algunos, para poder mostrar su bandeja.
     */
    private function crearTramitesDerivados(): void
    {
        if (Derivacion::query()->exists()) {
            return;
        }

        $cuenta = fn (string $nombre) => Usuario::query()->where('nombre_usuario', $nombre)->firstOrFail();
        $mesaPartes = $cuenta('mpartes');
        $secretaria = $cuenta('sgeneral');
        $lucia = $cuenta('trabajador');
        $otro = Usuario::query()->whereNotIn('nombre_usuario', array_keys(self::CUENTAS))
            ->where('estado', 'Activo')
            ->whereHas('trabajador', fn ($q) => $q->where('estado', 'Activo'))
            ->first() ?? $mesaPartes;
        $tipos = TipoDocumento::query()->pluck('id_tipo', 'nombre');

        // [tipo, remitente, asunto, proveído, ¿principal es «trabajador»?, ¿atendido?]
        $ejemplos = [
            ['Oficio', 'Hospital Regional Guillermo Díaz de la Vega', 'Solicita donación de frazadas para pacientes', 'Atender según disponibilidad de almacén.', true, true],
            ['Carta', 'Cáritas del Perú', 'Remite lineamientos de rendición de cuentas', 'Para su conocimiento y aplicación.', false, true],
            ['Solicitud', 'Comunidad campesina de Circa', 'Solicita semillas para la campaña agrícola', 'Evaluar y responder al solicitante.', true, true],
            ['Oficio', 'Municipalidad Distrital de Curahuasi', 'Solicita convenio de cooperación', 'Preparar informe.', false, true],
            ['Informe', 'Consultora Los Andes', 'Informe final de capacitación a promotores', 'Revisar y dar conformidad.', true, true],
            ['Oficio', 'Dirección Regional de Agricultura', 'Solicita información de beneficiarios de riego', 'Elaborar la respuesta.', true, false],
            ['Solicitud', 'Asociación de mujeres de Pichirhua', 'Solicita taller de nutrición infantil', 'Coordinar fecha con la asociación.', false, false],
            ['Oficio múltiple', 'Gobierno Regional de Apurímac', 'Convoca a reunión de defensa civil', 'Asistir en representación de la institución.', true, false],
            ['Carta', 'Proveedor Ferretería Abancay', 'Presenta cotización de materiales', 'Evaluar la cotización.', true, false],
            ['Proyecto', 'Comunidad campesina de Lambrama', 'Presenta perfil de agua y saneamiento', 'Evaluar la viabilidad técnica.', false, false],
            ['Oficio', 'Dirección Regional de Educación', 'Solicita apoyo con útiles escolares', 'Atender e informar.', true, false],
            ['Otro', 'Diócesis de Abancay', 'Comunica cronograma de actividades', 'Coordinar la participación.', false, false],
        ];

        // Los avisos de demostración no se envían.
        $cola = config('queue.default');
        config(['queue.default' => 'null']);
        $inicio = now()->subDays(count($ejemplos))->setTime(9, 0);

        try {
            foreach ($ejemplos as $i => [$tipo, $remitente, $asunto, $proveido, $esLucia, $atendido]) {
                $dia = $inicio->copy()->addDays($i);
                $principal = $esLucia ? $lucia : $otro;
                $informado = $esLucia ? $otro : $lucia;

                Carbon::setTestNow($dia);
                $documento = app(RegistroDocumentoService::class)->registrar([
                    'fecha_recepcion' => $dia->toDateString(),
                    'id_tipo' => $tipos[$tipo],
                    'numero_documento' => "{$tipo} N.º ".str_pad((string) (300 + $i * 11), 5, '0', STR_PAD_LEFT).'-'.$dia->format('Y'),
                    'remitente' => $remitente,
                    'asunto' => $asunto,
                    'dirigido_a' => 'Secretaría General',
                ], null, $mesaPartes);

                Carbon::setTestNow($dia->copy()->addHours(2));
                app(DerivacionService::class)->derivar($documento, $proveido, $principal->id_trabajador, [$informado->id_trabajador], $secretaria);

                if (! $atendido) {
                    continue;
                }

                Carbon::setTestNow($dia->copy()->addHours(5));
                app(BandejaService::class)->registrarPrimeraConsulta($documento, $principal);

                Carbon::setTestNow($dia->copy()->addDay());
                app(RespuestaService::class)->registrar($documento, [
                    'tipo' => 'Oficio',
                    'numero' => 'N.º '.str_pad((string) (40 + $i), 3, '0', STR_PAD_LEFT).'-'.$dia->format('Y'),
                    'fecha' => $dia->copy()->addDay()->toDateString(),
                    'destinatario' => $remitente,
                    'descripcion' => 'Respuesta al documento recibido',
                ], null, $principal);
                app(AtencionService::class)->marcarAtendido($documento, 'Atendido y respondido al remitente.', $principal);
            }
        } finally {
            Carbon::setTestNow();
            config(['queue.default' => $cola]);
        }
    }
}
