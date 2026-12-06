<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ActividadResource;
use App\Models\Actividad;
use Illuminate\Http\Request;

class ActividadController extends Controller
{
    /** Listado publico con filtros opcionales por fecha. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'fecha'       => ['nullable', 'date'],
            'fecha_desde' => ['nullable', 'date'],
            'fecha_hasta' => ['nullable', 'date'],
        ]);

        $actividades = Actividad::query()
            ->when($datos['fecha'] ?? null,       fn ($q, $v) => $q->whereDate('fecha', $v))
            ->when($datos['fecha_desde'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '>=', $v))
            ->when($datos['fecha_hasta'] ?? null, fn ($q, $v) => $q->whereDate('fecha', '<=', $v))
            ->orderBy('fecha')
            ->get();

        return ActividadResource::collection($actividades);
    }

    /** Detalle publico. Un id inexistente devuelve 404. */
    public function show(Actividad $actividad)
    {
        return new ActividadResource($actividad);
    }
}
