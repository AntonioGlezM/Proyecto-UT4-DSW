<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Actividad extends Model
{
    // El pluralizador ingles no acierta con "Actividad": se fija a mano.
    protected $table = 'actividades';

    protected $fillable = ['titulo', 'descripcion', 'fecha', 'lugar', 'plazas_disponibles'];

    protected function casts(): array
    {
        return [
            'fecha'              => 'date',
            'plazas_disponibles' => 'integer',
        ];
    }
}
