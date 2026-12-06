<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VoluntariadoCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    public function __construct(private VoluntariadoCliente $voluntariado) {}

    public function store(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $datos = $request->validate([
            'oportunidad_id' => ['required', 'integer', 'min:1'],
        ]);

        $respuesta = $this->voluntariado->inscribirse($token, (int) $datos['oportunidad_id']);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 201)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    public function cancelar(Request $request, int $id): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $respuesta = $this->voluntariado->cancelar($token, $id);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
