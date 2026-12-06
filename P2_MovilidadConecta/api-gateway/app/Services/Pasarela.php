<?php

namespace App\Services;

use App\Http\Middleware\IdentificadorCorrelacion;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Pasarela HTTP propia. No conoce la logica de negocio de los backends:
 * valida el destino contra el registro, reenvia y normaliza la respuesta.
 */
class Pasarela
{
    /** Reenvia la peticion o explica por que no se reenvia. */
    public function reenviar(Request $peticion, string $recurso, ?string $id = null): JsonResponse
    {
        $registro = config("destinos.recursos.$recurso");

        // Recurso no registrado: 404 y ninguna peticion saliente.
        if ($registro === null) {
            return $this->rechazo($recurso, $peticion, 404, 'Recurso no disponible en la pasarela.');
        }

        $forma    = $id === null ? 'coleccion' : 'elemento';
        $metodo   = strtoupper($peticion->method());
        $permitidos = $registro['metodos'][$forma] ?? [];

        // Metodo no registrado para esa forma: 405 y ninguna peticion saliente.
        if (! in_array($metodo, $permitidos, true)) {
            return $this->rechazo($recurso, $peticion, 405, 'Metodo no permitido para este recurso.')
                ->header('Allow', implode(', ', $permitidos));
        }

        $servicio = $registro['servicio'];
        $destino  = rtrim(config("destinos.servicios.$servicio.url"), '/') . "/api/$recurso"
                    . ($id === null ? '' : "/$id");

        // Solo viajan los filtros declarados en el registro: nada de copiar
        // la cadena de consulta entera.
        $filtros = $id === null
            ? array_filter(
                $peticion->only($registro['filtros'] ?? []),
                fn ($v) => $v !== null && $v !== ''
              )
            : [];

        $correlacion = app()->bound('correlacion') ? app('correlacion') : '-';
        $arranque    = microtime(true);

        try {
            $cliente = Http::timeout((int) config("destinos.servicios.$servicio.timeout"))
                ->acceptJson()
                // No se siguen redirecciones: llevarian a destinos no previstos.
                ->withoutRedirecting()
                ->withHeaders([IdentificadorCorrelacion::CABECERA => $correlacion]);

            $respuesta = match ($metodo) {
                'GET'   => $cliente->get($destino, $filtros),
                'POST'  => $cliente->asJson()->post($destino, $peticion->json()->all()),
                'PATCH' => $cliente->asJson()->patch($destino, $peticion->json()->all()),
                default => null,
            };
        } catch (ConnectionException $e) {
            $esTimeout = str_contains(strtolower($e->getMessage()), 'timed out')
                      || str_contains(strtolower($e->getMessage()), 'timeout');

            $estado  = $esTimeout ? 504 : 503;
            $mensaje = $esTimeout
                ? "Tiempo de espera agotado con el servicio $servicio."
                : "El servicio $servicio no responde.";

            $this->registrar($correlacion, $servicio, $metodo, $destino, $arranque, $estado,
                             $esTimeout ? 'timeout' : 'conexion');

            return response()->json(['message' => $mensaje], $estado);
        }

        $estado = $respuesta->status();
        $cuerpo = $respuesta->json();

        // 204 no lleva cuerpo: se traslada tal cual sin pasar por el control
        // de JSON, que si no lo tomaria por una respuesta invalida.
        if ($estado === 204) {
            $this->registrar($correlacion, $servicio, $metodo, $destino, $arranque, 204, null);

            return response()->json([], 204);
        }

        // Estado no previsto o cuerpo que no es JSON: 502.
        if (! in_array($estado, config('destinos.estados_trasladables'), true) || ! is_array($cuerpo)) {
            $this->registrar($correlacion, $servicio, $metodo, $destino, $arranque, 502,
                             is_array($cuerpo) ? "estado_$estado" : 'json_invalido');

            return response()->json(
                ['message' => "Respuesta inesperada del servicio $servicio."], 502
            );
        }

        $this->registrar($correlacion, $servicio, $metodo, $destino, $arranque, $estado, null);

        return response()->json($cuerpo, $estado);
    }

    /** Rechazo local: se registra, pero no sale ninguna peticion. */
    private function rechazo(string $recurso, Request $peticion, int $estado, string $mensaje): JsonResponse
    {
        $correlacion = app()->bound('correlacion') ? app('correlacion') : '-';

        Log::warning('pasarela_rechazo', [
            'correlacion' => $correlacion,
            'recurso'     => $recurso,
            'metodo'      => strtoupper($peticion->method()),
            'ruta'        => $peticion->path(),
            'estado'      => $estado,
            'reenviado'   => false,
        ]);

        return response()->json(['message' => $mensaje], $estado);
    }

    /** Traza del reenvio. Nunca lleva cuerpos ni cabeceras del cliente. */
    private function registrar(string $correlacion, string $servicio, string $metodo,
                               string $destino, float $arranque, int $estado, ?string $error): void
    {
        Log::info('pasarela', [
            'correlacion' => $correlacion,
            'servicio'    => $servicio,
            'metodo'      => $metodo,
            'destino'     => $destino,
            'duracion_ms' => (int) round((microtime(true) - $arranque) * 1000),
            'estado'      => $estado,
            'error'       => $error,
            'reenviado'   => true,
        ]);
    }
}
