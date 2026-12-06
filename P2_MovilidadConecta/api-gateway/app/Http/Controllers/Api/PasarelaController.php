<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Pasarela;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class PasarelaController extends Controller
{
    public function __construct(private Pasarela $pasarela) {}

    public function __invoke(Request $peticion, string $recurso, ?string $id = null): JsonResponse
    {
        return $this->pasarela->reenviar($peticion, $recurso, $id);
    }
}
