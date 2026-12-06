<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Unico cliente de la integradora. Todo sale por la pasarela: no hay
 * ninguna llamada directa a Rutas, Paradas ni Incidencias.
 */
class GatewayCliente
{
    public const CABECERA = 'X-Correlation-Id';

    private string $base;
    private int $timeout;
    private string $correlacion;

    public function __construct()
    {
        $this->base        = rtrim((string) config('servicios.gateway.url'), '/');
        $this->timeout     = (int) config('servicios.gateway.timeout');
        $this->correlacion = (string) Str::uuid();
    }

    public function correlacion(): string
    {
        return $this->correlacion;
    }

    private function cliente(): PendingRequest
    {
        return Http::baseUrl($this->base . '/api')
            ->timeout($this->timeout)
            ->acceptJson()
            ->withoutRedirecting()
            ->withHeaders([self::CABECERA => $this->correlacion]);
    }

    // --- Consultas -------------------------------------------------------

    public function rutas(array $filtros = []): RespuestaServicio
    {
        return $this->ejecutar('rutas', fn () => $this->cliente()->get('rutas', $filtros));
    }

    public function ruta(int $id): RespuestaServicio
    {
        return $this->ejecutar('rutas', fn () => $this->cliente()->get("rutas/$id"));
    }

    public function paradas(array $filtros = []): RespuestaServicio
    {
        return $this->ejecutar('paradas', fn () => $this->cliente()->get('paradas', $filtros));
    }

    public function incidencias(array $filtros = []): RespuestaServicio
    {
        return $this->ejecutar('incidencias', fn () => $this->cliente()->get('incidencias', $filtros));
    }

    // --- Escritura -------------------------------------------------------

    public function crearIncidencia(array $datos): RespuestaServicio
    {
        return $this->ejecutar('incidencias', fn () => $this->cliente()->asJson()->post('incidencias', $datos));
    }

    public function actualizarIncidencia(int $id, array $datos): RespuestaServicio
    {
        return $this->ejecutar('incidencias', fn () => $this->cliente()->asJson()->patch("incidencias/$id", $datos));
    }

    // --- Experimento: las tres fuentes a la vez --------------------------

    /**
     * Las tres consultas del detalle de ruta en paralelo con Http::pool().
     * Devuelve ['ruta'=>..., 'paradas'=>..., 'incidencias'=>...].
     */
    public function detalleConcurrente(int $id): array
    {
        $base        = $this->base . '/api';
        $timeout     = $this->timeout;
        $correlacion = $this->correlacion;

        try {
            $respuestas = Http::pool(fn ($pool) => [
                $pool->as('ruta')->timeout($timeout)->acceptJson()
                     ->withHeaders([self::CABECERA => $correlacion])
                     ->get("$base/rutas/$id"),
                $pool->as('paradas')->timeout($timeout)->acceptJson()
                     ->withHeaders([self::CABECERA => $correlacion])
                     ->get("$base/paradas", ['ruta_id' => $id]),
                $pool->as('incidencias')->timeout($timeout)->acceptJson()
                     ->withHeaders([self::CABECERA => $correlacion])
                     ->get("$base/incidencias", ['ruta_id' => $id]),
            ]);
        } catch (ConnectionException $e) {
            return [
                'ruta'        => RespuestaServicio::fallo('La pasarela no responde.', 503),
                'paradas'     => RespuestaServicio::fallo('La pasarela no responde.', 503),
                'incidencias' => RespuestaServicio::fallo('La pasarela no responde.', 503),
            ];
        }

        $resultado = [];

        foreach (['ruta', 'paradas', 'incidencias'] as $clave) {
            $r = $respuestas[$clave] ?? null;

            $resultado[$clave] = $r instanceof Response
                ? $this->interpretar($clave, $r, 0)
                : RespuestaServicio::fallo('La pasarela no responde.', 503);
        }

        return $resultado;
    }

    // --- Nucleo ----------------------------------------------------------

    private function ejecutar(string $recurso, callable $llamada): RespuestaServicio
    {
        $arranque = microtime(true);

        try {
            $respuesta = $llamada();
        } catch (ConnectionException $e) {
            $esTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                      || str_contains(strtolower($e->getMessage()), 'timeout');

            $ms = $this->ms($arranque);
            $this->registrar($recurso, $esTimeout ? 'timeout' : 'conexion', $ms, $esTimeout ? 504 : 503);

            // Si cae la pasarela no hay acceso directo alternativo: se informa del fallo.
            return RespuestaServicio::fallo(
                $esTimeout ? 'Tiempo de espera agotado con la pasarela.' : 'La pasarela no responde.',
                $esTimeout ? 504 : 503,
                $ms
            );
        }

        return $this->interpretar($recurso, $respuesta, $this->ms($arranque));
    }

    private function interpretar(string $recurso, Response $respuesta, int $ms): RespuestaServicio
    {
        $cuerpo = $respuesta->json();
        $estado = $respuesta->status();

        if (! is_array($cuerpo)) {
            $this->registrar($recurso, 'json_invalido', $ms, 502);

            return RespuestaServicio::fallo('Respuesta no valida de la pasarela.', 502, $ms);
        }

        $this->registrar($recurso, null, $ms, $estado);

        return $respuesta->successful()
            ? RespuestaServicio::exito($cuerpo, $estado, $ms)
            : RespuestaServicio::fallo($cuerpo['message'] ?? 'Error remoto.', $estado, $ms);
    }

    private function ms(float $arranque): int
    {
        return (int) round((microtime(true) - $arranque) * 1000);
    }

    /** Traza correlacionable con la de la pasarela. Sin secretos. */
    private function registrar(string $recurso, ?string $error, int $ms, int $estado): void
    {
        Log::info('integradora', [
            'correlacion' => $this->correlacion,
            'destino'     => 'gateway',
            'recurso'     => $recurso,
            'duracion_ms' => $ms,
            'estado'      => $estado,
            'error'       => $error,
        ]);
    }
}
