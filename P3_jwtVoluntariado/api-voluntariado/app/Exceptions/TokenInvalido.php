<?php

namespace App\Exceptions;

use RuntimeException;

/**
 * Cualquier motivo por el que un token no es de fiar. El motivo se guarda
 * para el registro, pero al cliente solo se le devuelve un 401 generico:
 * detallar por que falla un token ayuda a quien lo esta fabricando.
 */
class TokenInvalido extends RuntimeException
{
    public function __construct(public readonly string $motivo)
    {
        parent::__construct('Token no valido.');
    }
}
