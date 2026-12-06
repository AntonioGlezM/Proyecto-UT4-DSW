<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreIncidenciaRequest;
use App\Http\Requests\UpdateIncidenciaRequest;
use App\Http\Resources\IncidenciaResource;
use App\Models\Incidencia;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class IncidenciaController extends Controller
{
    /** Listado con filtros por estado y por ruta. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'estado'  => ['nullable', 'in:activa,resuelta'],
            'ruta_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $incidencias = Incidencia::query()
            ->when($datos['estado'] ?? null,  fn ($q, $v) => $q->where('estado', $v))
            ->when($datos['ruta_id'] ?? null, fn ($q, $v) => $q->where('ruta_id', $v))
            ->orderBy('id')
            ->get();

        return IncidenciaResource::collection($incidencias);
    }

    public function show(Incidencia $incidencia)
    {
        return new IncidenciaResource($incidencia);
    }

    public function store(StoreIncidenciaRequest $request): JsonResponse
    {
        $incidencia = Incidencia::create($request->validated());

        return (new IncidenciaResource($incidencia))->response()->setStatusCode(201);
    }

    public function update(UpdateIncidenciaRequest $request, Incidencia $incidencia)
    {
        $incidencia->update($request->validated());

        return new IncidenciaResource($incidencia->fresh());
    }
}
