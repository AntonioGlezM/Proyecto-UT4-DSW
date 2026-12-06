<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class InscripcionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'fecha'       => $this->fecha?->toDateString(),
            'estado'      => $this->estado,
            'oportunidad' => [
                'id'     => $this->oportunidad->id,
                'titulo' => $this->oportunidad->titulo,
                'fecha'  => $this->oportunidad->fecha?->toDateString(),
                'lugar'  => $this->oportunidad->lugar,
            ],
        ];
    }
}
