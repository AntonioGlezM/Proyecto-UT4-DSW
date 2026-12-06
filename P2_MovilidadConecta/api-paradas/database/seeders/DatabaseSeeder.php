<?php

namespace Database\Seeders;

use App\Models\Parada;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 8 paradas. Plaza Mayor y Mercado Central estan compartidas entre
        // dos rutas, que es lo que pide el enunciado.
        $paradas = [
            ['nombre' => 'Plaza Mayor',     'zona' => 'norte', 'accesible' => true,  'rutas_asociadas' => [1, 2]],
            ['nombre' => 'Puerto',          'zona' => 'norte', 'accesible' => true,  'rutas_asociadas' => [1]],
            ['nombre' => 'Universidad',     'zona' => 'norte', 'accesible' => true,  'rutas_asociadas' => [2]],
            ['nombre' => 'Hospital',        'zona' => 'norte', 'accesible' => false, 'rutas_asociadas' => [2]],
            ['nombre' => 'Playa Grande',    'zona' => 'sur',   'accesible' => true,  'rutas_asociadas' => [3]],
            ['nombre' => 'Mercado Central', 'zona' => 'sur',   'accesible' => true,  'rutas_asociadas' => [3, 4]],
            ['nombre' => 'Poligono',        'zona' => 'sur',   'accesible' => false, 'rutas_asociadas' => [4]],
            ['nombre' => 'Aeropuerto T1',   'zona' => 'este',  'accesible' => true,  'rutas_asociadas' => [5]],
        ];

        foreach ($paradas as $datos) {
            Parada::create($datos);
        }
    }
}
