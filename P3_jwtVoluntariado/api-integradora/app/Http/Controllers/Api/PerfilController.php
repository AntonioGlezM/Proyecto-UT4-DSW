<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VoluntariadoCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PerfilController extends Controller
{
    public function __construct(private VoluntariadoCliente $voluntariado) {}

    /** Identidad del portador del token. */
    public function perfil(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $respuesta = $this->voluntariado->me($token);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Inscripciones propias del portador del token. */
    public function misActividades(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $respuesta = $this->voluntariado->inscripciones($token);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
