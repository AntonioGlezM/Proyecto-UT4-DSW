<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Base comun de los clientes. Traduce los fallos de red a la politica
 * de estados del enunciado: 503 caida, 504 timeout, 502 respuesta rara.
 */
abstract class ClienteHttp
{
    public function __construct(
        protected string $base,
        protected int $timeout,
        protected string $nombre,
    ) {}

    protected function peticion(?string $token = null): PendingRequest
    {
        $peticion = Http::baseUrl($this->base)
            ->timeout($this->timeout)
            ->acceptJson()
            ->withoutRedirecting();

        // El token solo se adjunta cuando el servicio lo exige.
        return $token ? $peticion->withToken($token) : $peticion;
    }

    /** Ejecuta la llamada y normaliza cualquier fallo. */
    protected function ejecutar(callable $llamada): RespuestaServicio
    {
        try {
            $respuesta = $llamada();
        } catch (ConnectionException $e) {
            // Distinguir timeout de servicio caido por el texto del error.
            $esTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                || str_contains(strtolower($e->getMessage()), 'timeout');

            $this->registrar($esTimeout ? 'timeout' : 'conexion');

            return $esTimeout
                ? RespuestaServicio::fallo("Tiempo de espera agotado con {$this->nombre}.", 504)
                : RespuestaServicio::fallo("El servicio {$this->nombre} no responde.", 503);
        }

        return $this->interpretar($respuesta);
    }

    private function interpretar(Response $respuesta): RespuestaServicio
    {
        $cuerpo = $respuesta->json();

        if ($respuesta->successful() || in_array($respuesta->status(), [401, 403, 404, 409, 422], true)) {
            if (! is_array($cuerpo)) {
                $this->registrar('json_invalido');

                return RespuestaServicio::fallo("Respuesta no valida de {$this->nombre}.", 502);
            }

            return $respuesta->successful()
                ? RespuestaServicio::exito($cuerpo, $respuesta->status())
                : RespuestaServicio::fallo($cuerpo['message'] ?? 'Error remoto.', $respuesta->status());
        }

        $this->registrar('estado_' . $respuesta->status());

        return RespuestaServicio::fallo("Respuesta inesperada de {$this->nombre}.", 502);
    }

    /** Traza sin secretos: nunca se registra el token. */
    private function registrar(string $motivo): void
    {
        Log::warning('fallo_dependencia', [
            'servicio' => $this->nombre,
            'motivo'   => $motivo,
        ]);
    }
}
