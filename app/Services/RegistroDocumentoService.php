<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Exceptions\ReglaNegocioException;
use App\Models\CorrelativoAnual;
use App\Models\Documento;
use App\Models\Proyecto;
use App\Models\TipoDocumento;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * CU-02 — Registro de documentos por Mesa de Partes (SPEC §10, §17, RN-01, RN-02, RN-07).
 */
class RegistroDocumentoService
{
    /** El código tiene 4 dígitos (LPAD 4): más allá de 9999 el código sería erróneo (§11). */
    public const NUMERO_MAXIMO = 9999;

    /** Campos que Mesa de Partes puede corregir y su nombre para el historial. */
    private const CAMPOS_CORREGIBLES = [
        'fecha_recepcion' => 'Fecha de recepción',
        'id_tipo' => 'Tipo de documento',
        'numero_documento' => 'N.º del documento',
        'remitente' => 'Remitente',
        'dirigido_a' => 'Dirigido a',
        'asunto' => 'Asunto',
        'id_proyecto' => 'Proyecto',
    ];

    public function __construct(
        private readonly HistorialService $historial,
        private readonly ArchivoService $archivos,
    ) {}

    /**
     * Registra un documento con el siguiente correlativo del año (§17).
     * El año es el de la fecha de registro en el servidor (America/Lima), no el de recepción.
     *
     * @param  array{fecha_recepcion: string, id_tipo: int, numero_documento?: ?string, remitente: string, asunto: string, dirigido_a?: ?string, id_proyecto?: ?int}  $datos
     */
    public function registrar(array $datos, ?UploadedFile $pdf, Usuario $usuario): Documento
    {
        $ahora = now();
        $anio = (int) $ahora->format('Y');
        $rutaPdf = null;

        try {
            return DB::transaction(function () use ($datos, $pdf, $usuario, $ahora, $anio, &$rutaPdf) {
                // 1-2) Asegura la fila del año y la bloquea hasta el final de la transacción.
                DB::table('correlativo_anual')->insertOrIgnore(['anio' => $anio, 'ultimo_numero' => 0]);
                $correlativo = CorrelativoAnual::query()->whereKey($anio)->lockForUpdate()->firstOrFail();

                // 3) Siguiente número.
                $numero = $correlativo->ultimo_numero + 1;
                if ($numero > self::NUMERO_MAXIMO) {
                    throw new ReglaNegocioException("Se alcanzó el número máximo de registros del año {$anio} (9999).");
                }

                // 4) Consume el número.
                $correlativo->update(['ultimo_numero' => $numero]);

                // 5) PDF (si hay) y documento en estado «Registrado».
                if ($pdf !== null) {
                    $rutaPdf = $this->archivos->guardarPdfDocumento($pdf, $anio);
                }

                $documento = Documento::query()->create([
                    'numero_registro' => $numero,
                    'anio' => $anio,
                    'id_tipo' => $datos['id_tipo'],
                    'numero_documento' => $datos['numero_documento'] ?? null,
                    'remitente' => $datos['remitente'],
                    'asunto' => $datos['asunto'],
                    'dirigido_a' => $datos['dirigido_a'] ?? null,
                    'fecha_recepcion' => $datos['fecha_recepcion'],
                    'ruta_pdf' => $rutaPdf,
                    'estado' => EstadoDocumento::Registrado,
                    'id_usuario_registro' => $usuario->id_usuario,
                    'id_proyecto' => $datos['id_proyecto'] ?? null,
                    'fecha_registro' => $ahora,
                ]);

                // 6) Historial.
                $this->historial->registrar($documento, AccionHistorial::Registro, 'Registrado por '.$this->nombre($usuario), $usuario);

                return $documento->refresh();   // trae codigo_registro (columna generada)
            });
        } catch (Throwable $e) {
            // Se revierte todo y el número no se consume; el PDF guardado se elimina.
            $this->archivos->descartar($rutaPdf);

            throw $e;
        }
    }

    /**
     * Corrige datos mientras el documento está «Registrado» (RN-07). Guarda antes → después en el historial.
     */
    public function corregir(Documento $documento, array $datos, Usuario $usuario): Documento
    {
        return DB::transaction(function () use ($documento, $datos, $usuario) {
            $documento = $this->bloquear($documento);

            if ($documento->estado !== EstadoDocumento::Registrado) {
                throw new ReglaNegocioException("El documento {$documento->codigo_registro} ya fue derivado: sus datos ya no se pueden corregir.");
            }

            $cambios = [];
            foreach (self::CAMPOS_CORREGIBLES as $campo => $etiqueta) {
                if (! array_key_exists($campo, $datos)) {
                    continue;
                }

                $antes = $this->valorComparable($campo, $documento->{$campo});
                $despues = $this->valorComparable($campo, $datos[$campo]);

                if ($antes !== $despues) {
                    $cambios[] = sprintf('%s: «%s» → «%s»', $etiqueta, $this->valorLegible($campo, $antes), $this->valorLegible($campo, $despues));
                    $documento->{$campo} = $datos[$campo] === '' ? null : $datos[$campo];
                }
            }

            if ($cambios === []) {
                return $documento;
            }

            $documento->save();
            $this->historial->registrar($documento, AccionHistorial::Correccion, implode("\n", $cambios), $usuario);

            return $documento;
        });
    }

    /**
     * Adjunta el PDF después del registro, mientras el documento no esté «Atendido» (§23 [Decisión]).
     *
     * TODO(SPEC): si el documento ya tiene PDF, ¿se puede reemplazar? Hoy no se permite.
     */
    public function adjuntarPdf(Documento $documento, UploadedFile $pdf, Usuario $usuario): void
    {
        $rutaPdf = null;

        try {
            DB::transaction(function () use ($documento, $pdf, $usuario, &$rutaPdf) {
                $documento = $this->bloquear($documento);

                if ($documento->estado === EstadoDocumento::Atendido) {
                    throw new ReglaNegocioException("El documento {$documento->codigo_registro} ya está atendido: no se le puede adjuntar el PDF.");
                }
                if ($documento->ruta_pdf !== null) {
                    throw new ReglaNegocioException("El documento {$documento->codigo_registro} ya tiene un PDF adjunto.");
                }

                $rutaPdf = $this->archivos->guardarPdfDocumento($pdf, (int) $documento->anio);
                $documento->update(['ruta_pdf' => $rutaPdf]);

                $this->historial->registrar($documento, AccionHistorial::PdfAdjunto, 'PDF adjuntado', $usuario);
            });
        } catch (Throwable $e) {
            $this->archivos->descartar($rutaPdf);

            throw $e;
        }
    }

    /** Código que tendrá el próximo registro. Solo informativo: no reserva el número (§16.2, §17). */
    public function siguienteCodigo(): string
    {
        $anio = (int) now()->format('Y');
        $ultimo = (int) CorrelativoAnual::query()->whereKey($anio)->value('ultimo_numero');

        return sprintf('%04d-%d', $ultimo + 1, $anio);
    }

    private function bloquear(Documento $documento): Documento
    {
        return Documento::query()->whereKey($documento->getKey())->lockForUpdate()->firstOrFail();
    }

    private function valorComparable(string $campo, mixed $valor): ?string
    {
        if ($valor === null || $valor === '') {
            return null;
        }

        if ($campo === 'fecha_recepcion') {
            return Carbon::parse($valor)->toDateString();
        }

        return trim((string) $valor);
    }

    private function valorLegible(string $campo, ?string $valor): string
    {
        if ($valor === null) {
            return '—';
        }

        return match ($campo) {
            'fecha_recepcion' => Carbon::parse($valor)->format('d/m/Y'),
            'id_tipo' => (string) TipoDocumento::query()->whereKey($valor)->value('nombre'),
            'id_proyecto' => (string) Proyecto::query()->whereKey($valor)->value('nombre'),
            default => $valor,
        };
    }

    private function nombre(Usuario $usuario): string
    {
        return $usuario->trabajador?->nombreCompleto() ?? $usuario->nombre_usuario;
    }
}
