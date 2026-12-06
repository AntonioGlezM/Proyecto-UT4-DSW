<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\ParadaResource;
use App\Models\Parada;
use Illuminate\Http\Request;

class ParadaController extends Controller
{
    /** Listado publico con filtros por zona y por ruta asociada. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'zona'    => ['nullable', 'string', 'max:40'],
            'ruta_id' => ['nullable', 'integer', 'min:1'],
        ]);

        $paradas = Parada::query()
            ->when($datos['zona'] ?? null, fn ($q, $v) => $q->where('zona', $v))
            ->when($datos['ruta_id'] ?? null,
                   fn ($q, $v) => $q->whereJsonContains('rutas_asociadas', (int) $v))
            ->orderBy('id')
            ->get();

        return ParadaResource::collection($paradas);
    }

    public function show(Parada $parada)
    {
        return new ParadaResource($parada);
    }
}
