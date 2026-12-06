<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParadaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'              => $this->id,
            'nombre'          => $this->nombre,
            'zona'            => $this->zona,
            'accesible'       => $this->accesible,
            'rutas_asociadas' => $this->rutas_asociadas,
        ];
    }
}
