<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GatewayCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DetalleRutaController extends Controller
{
    public function __construct(private GatewayCliente $gateway) {}

    /**
     * Detalle de una ruta con sus paradas e incidencias. La ruta es la
     * fuente principal: si no existe, 404. Las otras dos son secundarias:
     * si fallan, el detalle se devuelve parcial.
     */
    public function __invoke(Request $peticion, int $id): JsonResponse
    {
        $concurrente = $peticion->boolean('concurrente');

        if ($concurrente) {
            $resultados  = $this->gateway->detalleConcurrente($id);
            $ruta        = $resultados['ruta'];
            $paradas     = $resultados['paradas'];
            $incidencias = $resultados['incidencias'];
        } else {
            $ruta        = $this->gateway->ruta($id);
            $paradas     = $this->gateway->paradas(['ruta_id' => $id]);
            $incidencias = $this->gateway->incidencias(['ruta_id' => $id]);
        }

        if (! $ruta->ok) {
            // 404 de la ruta principal, o fallo de la pasarela: se traslada.
            return response()->json(['message' => $ruta->error], $ruta->estado);
        }

        $advertencias = [];

        if (! $paradas->ok) {
            $advertencias[] = 'No se pudieron obtener las paradas: ' . $paradas->error;
        }

        if (! $incidencias->ok) {
            $advertencias[] = 'No se pudieron obtener las incidencias: ' . $incidencias->error;
        }

        $listaParadas     = $paradas->ok ? $paradas->lista() : [];
        $listaIncidencias = $incidencias->ok ? $incidencias->lista() : [];

        return response()->json([
            'ruta'        => $ruta->datos['data'] ?? $ruta->datos,
            'paradas'     => $listaParadas,
            'incidencias' => $listaIncidencias,
            'resumen'     => [
                'paradas'             => count($listaParadas),
                'incidencias'         => count($listaIncidencias),
                'incidencias_activas' => count(array_filter(
                    $listaIncidencias, fn ($i) => ($i['estado'] ?? null) === 'activa'
                )),
                'modo' => $concurrente ? 'concurrente' : 'secuencial',
            ],
            'estado_fuentes' => [
                'rutas'       => 'ok',
                'paradas'     => $paradas->ok ? 'ok' : 'no_disponible',
                'incidencias' => $incidencias->ok ? 'ok' : 'no_disponible',
            ],
            'advertencias' => $advertencias,
            'parcial'      => $advertencias !== [],
            'correlacion'  => $this->gateway->correlacion(),
        ], 200);
    }
}
