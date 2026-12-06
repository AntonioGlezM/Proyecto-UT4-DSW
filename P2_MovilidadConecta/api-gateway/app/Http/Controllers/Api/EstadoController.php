<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Http;

class EstadoController extends Controller
{
    /** Estado de la propia pasarela. No consulta a nadie. */
    public function salud(): JsonResponse
    {
        return response()->json([
            'servicio' => 'gateway',
            'estado'   => 'ok',
            'hora'     => now()->toIso8601String(),
        ]);
    }

    /** Sondeo real de cada backend registrado. */
    public function servicios(): JsonResponse
    {
        $timeout = (int) config('destinos.sondeo_timeout');
        $estado  = [];
        $todos   = true;

        foreach (config('destinos.recursos') as $recurso => $registro) {
            $servicio = $registro['servicio'];
            $destino  = rtrim(config("destinos.servicios.$servicio.url"), '/') . "/api/$recurso";
            $arranque = microtime(true);

            try {
                $respuesta = Http::timeout($timeout)->acceptJson()
                    ->withoutRedirecting()->get($destino);

                $vivo = $respuesta->successful();

                $estado[$servicio] = [
                    'estado'      => $vivo ? 'ok' : 'degradado',
                    'codigo'      => $respuesta->status(),
                    'duracion_ms' => (int) round((microtime(true) - $arranque) * 1000),
                ];
            } catch (ConnectionException $e) {
                $vivo = false;

                $estado[$servicio] = [
                    'estado'      => 'no_disponible',
                    'codigo'      => null,
                    'duracion_ms' => (int) round((microtime(true) - $arranque) * 1000),
                ];
            }

            $todos = $todos && $vivo;
        }

        return response()->json([
            'gateway'   => 'ok',
            'servicios' => $estado,
            'global'    => $todos ? 'ok' : 'degradado',
            'hora'      => now()->toIso8601String(),
        ]);
    }
}
