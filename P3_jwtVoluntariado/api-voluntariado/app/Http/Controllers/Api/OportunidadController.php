<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreOportunidadRequest;
use App\Http\Resources\OportunidadResource;
use App\Models\Oportunidad;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OportunidadController extends Controller
{
    /** Publico, con filtros por fecha y estado. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'estado'      => ['nullable', 'in:abierta,cerrada'],
            'fecha'       => ['nullable', 'date'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date'],
        ]);

        $oportunidades = Oportunidad::query()
            ->when($datos['estado'] ?? null,      fn ($q, $v) => $q->where('estado', $v))
            ->when($datos['fecha'] ?? null,       fn ($q, $v) => $q->whereDate('fecha', $v))
            ->when($datos['fecha_desde'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($datos['fecha_hasta'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->orderBy('fecha')
            ->get();

        return OportunidadResource::collection($oportunidades);
    }

    /** Publico. */
    public function show(Oportunidad $oportunidad)
    {
        return new OportunidadResource($oportunidad);
    }

    /** Solo gestor: el rol lo comprueba el middleware con el usuario real. */
    public function store(StoreOportunidadRequest $request): JsonResponse
    {
        $oportunidad = Oportunidad::create($request->validated());

        return (new OportunidadResource($oportunidad))->response()->setStatusCode(201);
    }
}
