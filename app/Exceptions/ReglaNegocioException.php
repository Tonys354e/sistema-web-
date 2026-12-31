<?php

namespace App\Exceptions;

use DomainException;

/**
 * Una regla del trámite impide la acción (p. ej. el documento cambió de estado mientras
 * el usuario tenía abierto el formulario). El mensaje se muestra tal cual al usuario.
 */
class ReglaNegocioException extends DomainException {}
