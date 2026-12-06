<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AgendaCliente;
use App\Services\BibliotecaCliente;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ConsultaController extends Controller
{
    public function __construct(
        private BibliotecaCliente $biblioteca,
        private AgendaCliente $agenda,
    ) {}

    /** Catalogo publico, con el filtro de categoria trasladado tal cual. */
    public function catalogo(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'categoria' => ['nullable', 'string', 'max:60'],
        ]);

        $respuesta = $this->biblioteca->catalogo(array_filter($datos));

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }

    /** Agenda publica, con los filtros de fecha. */
    public function agenda(Request $request): JsonResponse
    {
        $datos = $request->validate([
            'fecha'       => ['nullable', 'date'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date'],
        ]);

        $respuesta = $this->agenda->actividades(array_filter($datos));

        return $respuesta->ok
            ? response()->json($respuesta->datos, 200)
            : response()->json(['message' => $respuesta->error], $respuesta->estado);
    }
}
