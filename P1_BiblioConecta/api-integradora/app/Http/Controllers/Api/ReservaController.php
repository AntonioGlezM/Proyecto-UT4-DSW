<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\BibliotecaCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReservaController extends Controller
{
    public function __construct(private BibliotecaCliente $biblioteca) {}

    /** Delega la creacion en Biblioteca conservando el estado remoto. */
    public function store(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $datos = $request->validate([
            'libro_id' => ['required', 'integer', 'min:1'],
        ]);

        $respuesta = $this->biblioteca->crearReserva($token, (int) $datos['libro_id']);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 201)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Delega la cancelacion propia. */
    public function cancelar(Request $request, int $id): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $respuesta = $this->biblioteca->cancelarReserva($token, $id);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
