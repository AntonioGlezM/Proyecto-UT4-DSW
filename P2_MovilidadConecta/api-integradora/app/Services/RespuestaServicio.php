<?php

namespace App\Services;

/**
 * Resultado de una llamada a la pasarela. Evita que los controladores
 * tengan que distinguir excepciones de respuestas HTTP.
 */
class RespuestaServicio
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?array $datos = null,
        public readonly int $estado = 0,
        public readonly ?string $error = null,
        public readonly int $duracionMs = 0,
    ) {}

    public static function exito(array $datos, int $estado = 200, int $duracionMs = 0): self
    {
        return new self(true, $datos, $estado, null, $duracionMs);
    }

    public static function fallo(string $error, int $estado, int $duracionMs = 0): self
    {
        return new self(false, null, $estado, $error, $duracionMs);
    }

    /** Lista contenida en "data", o el cuerpo entero si no viene envuelto. */
    public function lista(): array
    {
        return $this->datos['data'] ?? $this->datos ?? [];
    }
}
