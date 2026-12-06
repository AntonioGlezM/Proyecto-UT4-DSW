<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\RutaResource;
use App\Models\Ruta;
use Illuminate\Http\Request;

class RutaController extends Controller
{
    /** Listado publico con filtro opcional por zona. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'zona'      => ['nullable', 'string', 'max:40'],
            'accesible' => ['nullable', 'boolean'],
        ]);

        $rutas = Ruta::query()
            ->when($datos['zona'] ?? null, fn ($q, $v) => $q->where('zona', $v))
            ->when(array_key_exists('accesible', $datos),
                   fn ($q) => $q->where('accesible', (bool) $datos['accesible']))
            ->orderBy('id')
            ->get();

        return RutaResource::collection($rutas);
    }

    /** Detalle. Un id inexistente devuelve 404. */
    public function show(Ruta $ruta)
    {
        return new RutaResource($ruta);
    }
}
