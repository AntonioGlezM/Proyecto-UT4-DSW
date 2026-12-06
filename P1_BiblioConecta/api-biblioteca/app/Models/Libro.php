<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Libro extends Model
{
    protected $table = 'libros';

    protected $fillable = ['titulo', 'autor', 'categoria', 'ejemplares_disponibles'];

    protected function casts(): array
    {
        return ['ejemplares_disponibles' => 'integer'];
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class);
    }
}
