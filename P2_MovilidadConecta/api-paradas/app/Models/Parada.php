<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Parada extends Model
{
    protected $table = 'paradas';

    protected $fillable = ['nombre', 'zona', 'accesible', 'rutas_asociadas'];

    protected function casts(): array
    {
        return [
            'accesible'       => 'boolean',
            // Ids de rutas pactados con el servicio de Rutas. No es una clave
            // foranea: son bases de datos independientes.
            'rutas_asociadas' => 'array',
        ];
    }
}
