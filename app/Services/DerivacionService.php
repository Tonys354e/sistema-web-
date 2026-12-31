<?php

namespace App\Services;

use App\Enums\AccionHistorial;
use App\Enums\EstadoDocumento;
use App\Enums\TipoDestinatario;
use App\Exceptions\ReglaNegocioException;
use App\Models\Derivacion;
use App\Models\Documento;
use App\Models\Trabajador;
use App\Models\Usuario;
use App\Notifications\DocumentoDerivadoNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * CU-03 — Proveído y derivación por Secretaría General (SPEC §10, RN-03, RN-06, RN-11, RN-14).
 */
class DerivacionService
{
    public function __construct(private readonly HistorialService $historial) {}

    /**
     * Deriva a un único Responsable Principal y a cero o más Destinatarios Informativos.
     * Los avisos se envían después de confirmar la transacción: si fallan, la derivación se conserva (RN-14).
     *
     * @param  array<int, int|string>  $idsInformativos
     */
    public function derivar(Documento $documento, string $proveido, int $idPrincipal, array $idsInformativos, Usuario $usuario): Derivacion
    {
        $idsInformativos = array_values(array_unique(array_map('intval', $idsInformativos)));

        $derivacion = DB::transaction(function () use ($documento, $proveido, $idPrincipal, $idsInformativos, $usuario) {
            $documento = Documento::query()->whereKey($documento->getKey())->lockForUpdate()->firstOrFail();

            if (! $documento->estado->puedeTransicionarA(EstadoDocumento::Derivado)) {
                throw new ReglaNegocioException("El documento {$documento->codigo_registro} ya fue derivado. No se guardó una segunda derivación.");
            }

            // RN-11: el Principal necesita trabajador activo y cuenta activa.
            $principal = Trabajador::query()->activos()->conCuentaActiva()->find($idPrincipal)
                ?? throw new ReglaNegocioException('El Responsable Principal debe ser un trabajador activo con cuenta activa.');

            if (in_array($idPrincipal, $idsInformativos, true)) {
                throw new ReglaNegocioException('El Responsable Principal no puede ser también Destinatario Informativo.');
            }

            $informativos = Trabajador::query()->activos()->whereKey($idsInformativos)
                ->orderBy('apellidos')->orderBy('nombres')->get();

            if ($informativos->count() !== count($idsInformativos)) {
                throw new ReglaNegocioException('Alguno de los destinatarios informativos ya no está activo. Revise la lista.');
            }

            $derivacion = Derivacion::query()->create([
                'id_documento' => $documento->id_documento,
                'id_usuario' => $usuario->id_usuario,
                'proveido' => $proveido,
                'fecha_derivacion' => now(),
            ]);

            $derivacion->destinatarios()->create(['id_trabajador' => $principal->id_trabajador, 'tipo' => TipoDestinatario::Principal]);
            foreach ($informativos as $informativo) {
                $derivacion->destinatarios()->create(['id_trabajador' => $informativo->id_trabajador, 'tipo' => TipoDestinatario::Informativo]);
            }

            $documento->update(['estado' => EstadoDocumento::Derivado]);

            $nombres = $informativos->map->nombreCompleto()->implode(', ') ?: 'ninguno';
            $this->historial->registrar(
                $documento,
                AccionHistorial::Derivacion,
                "Principal: {$principal->nombreCompleto()}. Informados: {$nombres}.",
                $usuario,
            );

            return $derivacion;
        });

        $this->avisar($derivacion);

        return $derivacion;
    }

    /** Aviso por correo a cada destinatario con correo. Quien no tiene correo solo lo ve en su bandeja (7a). */
    private function avisar(Derivacion $derivacion): void
    {
        $derivacion->load(['documento', 'destinatarios.trabajador']);

        foreach ($derivacion->destinatarios as $destinatario) {
            if (blank($destinatario->trabajador->correo)) {
                continue;
            }

            try {
                $destinatario->trabajador->notify(new DocumentoDerivadoNotification($derivacion->documento, $derivacion->proveido, $destinatario->tipo));
            } catch (Throwable $e) {
                // RN-14: un fallo del aviso nunca deshace la derivación ni impide los demás avisos.
                Log::error("No se pudo enviar el aviso de derivación del documento {$derivacion->documento->codigo_registro}.", [
                    'id_trabajador' => $destinatario->id_trabajador,
                    'error' => $e->getMessage(),
                ]);
            }
        }
    }
}
