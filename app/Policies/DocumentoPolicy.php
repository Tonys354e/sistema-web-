<?php

namespace App\Policies;

use App\Enums\EstadoDocumento;
use App\Enums\RolNombre;
use App\Enums\TipoDestinatario;
use App\Models\Destinatario;
use App\Models\Documento;
use App\Models\Usuario;

/**
 * Matriz de permisos por documento (SPEC §5.4, RNF-02).
 * - Mesa de Partes y Secretaría General ven todo (ver ≠ modificar).
 * - Los demás solo ven los documentos donde son destinatarios, según su papel.
 * - Atender/responder dependen del PAPEL (Principal), no del rol.
 */
class DocumentoPolicy
{
    /** Registrar documentos: solo Mesa de Partes (R1). */
    public function create(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolNombre::MesaDePartes);
    }

    /** Ver ficha, proveído y destinatarios. */
    public function view(Usuario $usuario, Documento $documento): bool
    {
        return $this->veTodo($usuario) || $this->papel($usuario, $documento) !== null;
    }

    /** Ver historial / recorrido y respuestas: el Informativo no (R4). */
    public function viewHistorial(Usuario $usuario, Documento $documento): bool
    {
        return $this->veTodo($usuario) || $this->esPrincipal($usuario, $documento);
    }

    /** Descargar el PDF del documento o de sus respuestas: el Informativo no (R4). */
    public function viewPdf(Usuario $usuario, Documento $documento): bool
    {
        return $this->veTodo($usuario) || $this->esPrincipal($usuario, $documento);
    }

    /** Corregir datos: Mesa de Partes, solo en «Registrado» (RN-07). */
    public function update(Usuario $usuario, Documento $documento): bool
    {
        return $usuario->tieneRol(RolNombre::MesaDePartes)
            && $documento->estado === EstadoDocumento::Registrado;
    }

    /** Adjuntar PDF posterior: Mesa de Partes, si aún no tiene PDF y no está «Atendido». */
    public function adjuntarPdf(Usuario $usuario, Documento $documento): bool
    {
        return $usuario->tieneRol(RolNombre::MesaDePartes)
            && $documento->estado !== EstadoDocumento::Atendido
            && $documento->ruta_pdf === null;
    }

    /** Derivar: solo Secretaría General y una sola vez (RN-06). */
    public function derivar(Usuario $usuario, Documento $documento): bool
    {
        return $usuario->tieneRol(RolNombre::SecretariaGeneral)
            && $documento->estado === EstadoDocumento::Registrado;
    }

    /** Registrar respuestas: el Principal, mientras está «Derivado» (RN-13). */
    public function responder(Usuario $usuario, Documento $documento): bool
    {
        return $documento->estado === EstadoDocumento::Derivado && $this->esPrincipal($usuario, $documento);
    }

    /** Marcar como atendido: el Principal, mientras está «Derivado» (RN-05). */
    public function atender(Usuario $usuario, Documento $documento): bool
    {
        return $documento->estado === EstadoDocumento::Derivado && $this->esPrincipal($usuario, $documento);
    }

    /** Papel del usuario en el documento (Principal / Informativo) o null si no es destinatario. */
    public function papel(Usuario $usuario, Documento $documento): ?TipoDestinatario
    {
        $tipo = Destinatario::query()
            ->where('id_trabajador', $usuario->id_trabajador)
            ->whereHas('derivacion', fn ($q) => $q->where('id_documento', $documento->id_documento))
            ->value('tipo');

        return $tipo instanceof TipoDestinatario || $tipo === null ? $tipo : TipoDestinatario::from($tipo);
    }

    private function esPrincipal(Usuario $usuario, Documento $documento): bool
    {
        return $this->papel($usuario, $documento) === TipoDestinatario::Principal;
    }

    private function veTodo(Usuario $usuario): bool
    {
        return $usuario->tieneRol(RolNombre::MesaDePartes, RolNombre::SecretariaGeneral);
    }
}
