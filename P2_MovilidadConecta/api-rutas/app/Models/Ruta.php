<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Ruta extends Model
{
    // Explicito: el pluralizador de Laravel es ingles y no conviene confiarle
    // los nombres de tabla en castellano.
    protected $table = 'rutas';

    protected $fillable = ['nombre', 'origen', 'destino', 'zona', 'accesible'];

    protected function casts(): array
    {
        return ['accesible' => 'boolean'];
    }
}
