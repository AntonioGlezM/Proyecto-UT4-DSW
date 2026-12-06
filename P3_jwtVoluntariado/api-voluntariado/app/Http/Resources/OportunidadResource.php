<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class OportunidadResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'titulo'             => $this->titulo,
            'descripcion'        => $this->descripcion,
            'fecha'              => $this->fecha?->toDateString(),
            'lugar'              => $this->lugar,
            'plazas_disponibles' => $this->plazas_disponibles,
            'estado'             => $this->estado,
        ];
    }
}
