<?php

namespace App\Services;

/**
 * Resultado de una llamada al servicio de Voluntariado.
 */
class RespuestaServicio
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?array $datos = null,
        public readonly int $estado = 0,
        public readonly ?string $error = null,
    ) {}

    public static function exito(array $datos, int $estado = 200): self
    {
        return new self(true, $datos, $estado);
    }

    public static function fallo(string $error, int $estado): self
    {
        return new self(false, null, $estado, $error);
    }
}
