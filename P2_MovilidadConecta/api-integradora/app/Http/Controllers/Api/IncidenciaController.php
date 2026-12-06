<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GatewayCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidenciaController extends Controller
{
    public function __construct(private GatewayCliente $gateway) {}

    /** Incidencias activas de todas las rutas. */
    public function activas(): JsonResponse
    {
        $respuesta = $this->gateway->incidencias(['estado' => 'activa']);

        if (! $respuesta->ok) {
            return response()->json(['message' => $respuesta->error], $respuesta->estado);
        }

        $lista = $respuesta->lista();

        return response()->json([
            'incidencias' => $lista,
            'resumen'     => ['total' => count($lista)],
            'correlacion' => $this->gateway->correlacion(),
        ], 200);
    }

    /** Crea una incidencia comprobando antes que la ruta existe. */
    public function store(Request $peticion): JsonResponse
    {
        $datos = $peticion->validate([
            'ruta_id'     => ['required', 'integer', 'min:1'],
            'descripcion' => ['required', 'string', 'min:5', 'max:255'],
            'estado'      => ['required', 'in:activa,resuelta'],
            'fecha'       => ['required', 'date'],
        ]);

        // Las bases son independientes: la comprobacion de que la ruta
        // existe la hace la integradora, consultando al servicio de Rutas.
        $ruta = $this->gateway->ruta((int) $datos['ruta_id']);

        if (! $ruta->ok) {
            return $ruta->estado === 404
                ? response()->json([
                    'message' => 'La ruta indicada no existe.',
                    'errors'  => ['ruta_id' => ['La ruta indicada no existe.']],
                  ], 422)
                : response()->json(['message' => $ruta->error], $ruta->estado);
        }

        $respuesta = $this->gateway->crearIncidencia($datos);

        return $respuesta->ok
            ? response()->json($respuesta->datos + ['correlacion' => $this->gateway->correlacion()], 201)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Delega la actualizacion de estado o descripcion. */
    public function update(Request $peticion, int $id): JsonResponse
    {
        $datos = $peticion->validate([
            'descripcion' => ['sometimes', 'string', 'min:5', 'max:255'],
            'estado'      => ['sometimes', 'in:activa,resuelta'],
        ]);

        if ($datos === []) {
            return response()->json([
                'message' => 'Hay que enviar descripcion o estado.',
                'errors'  => ['estado' => ['Hay que enviar descripcion o estado.']],
            ], 422);
        }

        $respuesta = $this->gateway->actualizarIncidencia($id, $datos);

        return $respuesta->ok
            ? response()->json($respuesta->datos + ['correlacion' => $this->gateway->correlacion()], 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
