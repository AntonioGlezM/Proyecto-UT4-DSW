<?php

namespace Database\Seeders;

use App\Models\Libro;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 3 usuarios (enunciado: minimo 3).
        $usuarios = [];
        foreach ([
            ['nombre' => 'Ana Ruiz',    'email' => 'ana@example.com'],
            ['nombre' => 'Bruno Mesa',  'email' => 'bruno@example.com'],
            ['nombre' => 'Carla Nieto', 'email' => 'carla@example.com'],
        ] as $datos) {
            $usuarios[] = User::create($datos + ['password' => Hash::make('Password123!')]);
        }

        // 8 libros, uno agotado (ejemplares_disponibles = 0).
        $libros = [];
        foreach ([
            ['titulo' => 'El nombre del viento',  'autor' => 'P. Rothfuss', 'categoria' => 'fantasia',  'ejemplares_disponibles' => 3],
            ['titulo' => 'Dune',                  'autor' => 'F. Herbert',  'categoria' => 'ciencia',   'ejemplares_disponibles' => 2],
            ['titulo' => 'La sombra del viento',  'autor' => 'C. Ruiz',     'categoria' => 'novela',    'ejemplares_disponibles' => 4],
            ['titulo' => 'Sapiens',               'autor' => 'Y. Harari',   'categoria' => 'ensayo',    'ejemplares_disponibles' => 1],
            ['titulo' => 'Fundacion',             'autor' => 'I. Asimov',   'categoria' => 'ciencia',   'ejemplares_disponibles' => 2],
            ['titulo' => 'Rayuela',               'autor' => 'J. Cortazar', 'categoria' => 'novela',    'ejemplares_disponibles' => 1],
            ['titulo' => 'El Hobbit',             'autor' => 'J. Tolkien',  'categoria' => 'fantasia',  'ejemplares_disponibles' => 5],
            ['titulo' => 'Agotado de ejemplo',    'autor' => 'Varios',      'categoria' => 'ensayo',    'ejemplares_disponibles' => 0],
        ] as $datos) {
            $libros[] = Libro::create($datos);
        }

        // 4 reservas de usuarios distintos.
        $reservas = [
            [$usuarios[0], $libros[0], 'activa'],
            [$usuarios[1], $libros[1], 'activa'],
            [$usuarios[2], $libros[2], 'activa'],
            [$usuarios[0], $libros[3], 'cancelada'],
        ];

        foreach ($reservas as [$usuario, $libro, $estado]) {
            Reserva::create([
                'user_id'  => $usuario->id,
                'libro_id' => $libro->id,
                'fecha'    => now()->toDateString(),
                'estado'   => $estado,
            ]);

            // Las activas descuentan existencias, para que los datos sean coherentes.
            if ($estado === 'activa') {
                $libro->decrement('ejemplares_disponibles');
            }
        }
    }
}
