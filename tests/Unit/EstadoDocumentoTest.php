<?php

namespace Tests\Unit;

use App\Enums\EstadoDocumento;
use PHPUnit\Framework\TestCase;

/**
 * Transiciones de estado (SPEC §9): solo hacia adelante, sin anulación ni re-derivación.
 */
class EstadoDocumentoTest extends TestCase
{
    public function test_solo_permite_registrado_derivado_atendido(): void
    {
        $this->assertTrue(EstadoDocumento::Registrado->puedeTransicionarA(EstadoDocumento::Derivado));
        $this->assertTrue(EstadoDocumento::Derivado->puedeTransicionarA(EstadoDocumento::Atendido));
    }

    public function test_no_permite_saltos_ni_retrocesos(): void
    {
        $this->assertFalse(EstadoDocumento::Registrado->puedeTransicionarA(EstadoDocumento::Atendido));
        $this->assertFalse(EstadoDocumento::Derivado->puedeTransicionarA(EstadoDocumento::Registrado));
        $this->assertFalse(EstadoDocumento::Derivado->puedeTransicionarA(EstadoDocumento::Derivado));

        foreach (EstadoDocumento::cases() as $estado) {
            $this->assertFalse(EstadoDocumento::Atendido->puedeTransicionarA($estado));
        }
        $this->assertTrue(EstadoDocumento::Atendido->esFinal());
    }
}
