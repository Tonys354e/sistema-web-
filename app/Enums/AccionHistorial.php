<?php

namespace App\Enums;

/**
 * Acciones que se registran en el historial (SPEC §15, §18).
 */
enum AccionHistorial: string
{
    case Registro = 'REGISTRO';
    case Correccion = 'CORRECCION';
    case PdfAdjunto = 'PDF_ADJUNTO';
    case Derivacion = 'DERIVACION';
    case ConsultaPrincipal = 'CONSULTA_PRINCIPAL';
    case Respuesta = 'RESPUESTA';
    case Atencion = 'ATENCION';

    public function etiqueta(): string
    {
        return match ($this) {
            self::Registro => 'Registro',
            self::Correccion => 'Corrección de datos',
            self::PdfAdjunto => 'PDF adjuntado',
            self::Derivacion => 'Derivación',
            self::ConsultaPrincipal => 'Primera consulta del Responsable Principal',
            self::Respuesta => 'Respuesta registrada',
            self::Atencion => 'Atendido',
        };
    }
}
