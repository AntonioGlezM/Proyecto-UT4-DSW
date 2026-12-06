<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\VoluntariadoCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ActividadController extends Controller
{
    public function __construct(private VoluntariadoCliente $voluntariado) {}

    /** Consulta publica con filtros. */
    public function index(Request $request): JsonResponse
    {
        $filtros = $request->validate([
            'estado'      => ['nullable', 'in:abierta,cerrada'],
            'fecha'       => ['nullable', 'date'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date'],
        ]);

        $respuesta = $this->voluntariado->oportunidades(array_filter($filtros));

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Detalle publico. */
    public function show(int $id): JsonResponse
    {
        $respuesta = $this->voluntariado->oportunidad($id);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /**
     * Creacion delegada. El rol NO se comprueba aqui: lo verifica el
     * servicio con el usuario que corresponde al sub del token.
     */
    public function store(Request $request): JsonResponse
    {
        $token = AuthController::tokenDe($request);

        if ($token === null) {
            return response()->json(['message' => 'Token ausente.'], 401);
        }

        $datos = $request->validate([
            'titulo'             => ['required', 'string', 'min:5', 'max:120'],
            'descripcion'        => ['required', 'string', 'min:10', 'max:1000'],
            'fecha'              => ['required', 'date'],
            'lugar'              => ['required', 'string', 'max:120'],
            'plazas_disponibles' => ['required', 'integer', 'min:0', 'max:1000'],
            'estado'             => ['required', 'in:abierta,cerrada'],
        ]);

        $respuesta = $this->voluntariado->crearOportunidad($token, $datos);

        return $respuesta->ok
            ? response()->json($respuesta->datos, 201)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
