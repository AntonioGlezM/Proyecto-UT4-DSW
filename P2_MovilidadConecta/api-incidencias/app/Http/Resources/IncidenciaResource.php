<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class IncidenciaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'ruta_id'     => $this->ruta_id,
            'descripcion' => $this->descripcion,
            'estado'      => $this->estado,
            'fecha'       => $this->fecha?->toDateString(),
        ];
    }
}
