<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Incidencia extends Model
{
    protected $table = 'incidencias';

    protected $fillable = ['ruta_id', 'descripcion', 'estado', 'fecha'];

    protected function casts(): array
    {
        return [
            'ruta_id' => 'integer',
            'fecha'   => 'date',
        ];
    }
}
