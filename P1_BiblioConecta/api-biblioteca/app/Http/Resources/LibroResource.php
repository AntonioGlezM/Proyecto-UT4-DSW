<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class LibroResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                     => $this->id,
            'titulo'                 => $this->titulo,
            'autor'                  => $this->autor,
            'categoria'              => $this->categoria,
            'ejemplares_disponibles' => $this->ejemplares_disponibles,
        ];
    }
}
