<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RutaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'        => $this->id,
            'nombre'    => $this->nombre,
            'origen'    => $this->origen,
            'destino'   => $this->destino,
            'zona'      => $this->zona,
            'accesible' => $this->accesible,
        ];
    }
}
