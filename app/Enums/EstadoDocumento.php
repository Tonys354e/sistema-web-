<?php

namespace App\Enums;

/**
 * Estados del documento (SPEC §9).
 * Registrado → Derivado → Atendido. No hay transiciones hacia atrás.
 * Observado / Rechazado NO son estados de documento (son observacion_ingreso.tipo).
 */
enum EstadoDocumento: string
{
    case Registrado = 'Registrado';
    case Derivado = 'Derivado';
    case Atendido = 'Atendido';

    public function puedeTransicionarA(self $nuevo): bool
    {
        return match ($this) {
            self::Registrado => $nuevo === self::Derivado,
            self::Derivado => $nuevo === self::Atendido,
            self::Atendido => false,
        };
    }

    public function esFinal(): bool
    {
        return $this === self::Atendido;
    }
}
