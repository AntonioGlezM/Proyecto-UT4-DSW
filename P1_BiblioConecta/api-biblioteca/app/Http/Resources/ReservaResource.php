<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ReservaResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'     => $this->id,
            'fecha'  => $this->fecha?->toDateString(),
            'estado' => $this->estado,
            'libro'  => [
                'id'     => $this->libro->id,
                'titulo' => $this->libro->titulo,
                'autor'  => $this->libro->autor,
            ],
        ];
    }
}
