<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\LibroResource;
use App\Models\Libro;
use Illuminate\Http\Request;

class LibroController extends Controller
{
    /** Catalogo publico, con filtro opcional por categoria. */
    public function index(Request $request)
    {
        $datos = $request->validate([
            'categoria' => ['nullable', 'string', 'max:60'],
        ]);

        $libros = Libro::query()
            ->when($datos['categoria'] ?? null, fn ($q, $c) => $q->where('categoria', $c))
            ->orderBy('titulo')
            ->get();

        return LibroResource::collection($libros);
    }
}
