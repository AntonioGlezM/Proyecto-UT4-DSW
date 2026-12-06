<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GatewayCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MovilidadController extends Controller
{
    public function __construct(private GatewayCliente $gateway) {}

    /**
     * Vista combinada de los tres servicios, opcionalmente por zona.
     * Las incidencias se relacionan con las rutas por ruta_id, que es un
     * identificador pactado en los seeders, no una clave foranea.
     */
    public function __invoke(Request $peticion): JsonResponse
    {
        $datos = $peticion->validate([
            'zona' => ['nullable', 'string', 'max:40'],
        ]);

        $zona    = $datos['zona'] ?? null;
        $filtros = $zona ? ['zona' => $zona] : [];

        $rutas   = $this->gateway->rutas($filtros);
        $paradas = $this->gateway->paradas($filtros);

        // Si cae la pasarela no hay alternativa: se corta aqui.
        if (! $rutas->ok && in_array($rutas->estado, [502, 503, 504], true)) {
            return response()->json(['message' => $rutas->error], $rutas->estado);
        }

        $listaRutas = $rutas->ok ? $rutas->lista() : [];
        $idsRuta    = array_column($listaRutas, 'id');

        $incidencias = $this->gateway->incidencias();

        $advertencias = [];

        if (! $rutas->ok) {
            $advertencias[] = 'No se pudieron obtener las rutas: ' . $rutas->error;
        }

        if (! $paradas->ok) {
            $advertencias[] = 'No se pudieron obtener las paradas: ' . $paradas->error;
        }

        if (! $incidencias->ok) {
            $advertencias[] = 'No se pudieron obtener las incidencias: ' . $incidencias->error;
        }

        // Las incidencias se recortan a las rutas de la zona consultada.
        $listaIncidencias = $incidencias->ok ? $incidencias->lista() : [];

        if ($zona !== null) {
            $listaIncidencias = array_values(array_filter(
                $listaIncidencias,
                fn ($i) => in_array($i['ruta_id'] ?? null, $idsRuta, true)
            ));
        }

        $listaParadas = $paradas->ok ? $paradas->lista() : [];

        return response()->json([
            'zona'        => $zona,
            'rutas'       => $listaRutas,
            'paradas'     => $listaParadas,
            'incidencias' => $listaIncidencias,
            'resumen'     => [
                'rutas'              => count($listaRutas),
                'paradas'            => count($listaParadas),
                'incidencias'        => count($listaIncidencias),
                'incidencias_activas' => count(array_filter(
                    $listaIncidencias, fn ($i) => ($i['estado'] ?? null) === 'activa'
                )),
            ],
            'estado_fuentes' => [
                'rutas'       => $rutas->ok ? 'ok' : 'no_disponible',
                'paradas'     => $paradas->ok ? 'ok' : 'no_disponible',
                'incidencias' => $incidencias->ok ? 'ok' : 'no_disponible',
            ],
            'advertencias' => $advertencias,
            'parcial'      => $advertencias !== [],
            'correlacion'  => $this->gateway->correlacion(),
        ], 200);
    }
}
