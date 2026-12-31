<?php

namespace App\Enums;

/**
 * Papel de un trabajador en una derivación (SPEC §3, §5.2).
 */
enum TipoDestinatario: string
{
    case Principal = 'Principal';
    case Informativo = 'Informativo';
}
