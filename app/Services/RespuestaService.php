<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Exceptions\ReglaNegocioException;
use App\Models\Documento;
use App\Models\Respuesta;
use App\Models\Usuario;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Throwable;

/**
 * CU-06 — Respuestas o informes del Responsable Principal (SPEC §10, RN-13). No cambia el estado.
 */
class RespuestaService
{
    public function __construct(
        private readonly HistorialService $historial,
        private readonly ArchivoService $archivos,
    ) {}

    /** @param  array{tipo: string, numero?: ?string, fecha: string, destinatario?: ?string, descripcion?: ?string}  $datos */
    public function registrar(Documento $documento, array $datos, ?UploadedFile $pdf, Usuario $usuario): Respuesta
    {
        $rutaPdf = null;

        try {
            return DB::transaction(function () use ($documento, $datos, $pdf, $usuario, &$rutaPdf) {
                $documento = Documento::query()->whereKey($documento->getKey())->lockForUpdate()->firstOrFail();

                if ($documento->estado !== EstadoDocumento::Derivado) {
                    throw new ReglaNegocioException("El documento {$documento->codigo_registro} no está «Derivado»: no admite respuestas.");
                }

                if ($pdf !== null) {
                    $rutaPdf = $this->archivos->guardarPdfRespuesta($pdf, (int) now()->format('Y'));
                }

                $respuesta = $documento->respuestas()->create([
                    'id_trabajador' => $usuario->id_trabajador,
                    'tipo' => $datos['tipo'],
                    'numero' => $datos['numero'] ?? null,
                    'fecha' => $datos['fecha'],
                    'destinatario' => $datos['destinatario'] ?? null,
                    'descripcion' => $datos['descripcion'] ?? null,
                    'ruta_pdf' => $rutaPdf,
                ]);

                $detalle = $respuesta->tipo
                    .(filled($respuesta->numero) ? " {$respuesta->numero}" : '')
                    .(filled($respuesta->destinatario) ? " a {$respuesta->destinatario}" : '');
                $this->historial->registrar($documento, AccionHistorial::Respuesta, $detalle, $usuario);

                return $respuesta;
            });
        } catch (Throwable $e) {
            $this->archivos->descartar($rutaPdf);

            throw $e;
        }
    }
}
