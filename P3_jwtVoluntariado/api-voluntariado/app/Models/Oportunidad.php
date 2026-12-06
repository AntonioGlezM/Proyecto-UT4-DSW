<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Oportunidad extends Model
{
    // El pluralizador ingles haria "oportunidads": se fija a mano.
    protected $table = 'oportunidades';

    protected $fillable = ['titulo', 'descripcion', 'fecha', 'lugar', 'plazas_disponibles', 'estado'];

    protected function casts(): array
    {
        return [
            'fecha'              => 'date',
            'plazas_disponibles' => 'integer',
        ];
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(Inscripcion::class, 'oportunidad_id');
    }
}
