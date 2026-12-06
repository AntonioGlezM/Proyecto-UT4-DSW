<?php

namespace Database\Seeders;

use App\Models\Ruta;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 5 rutas repartidas en 3 zonas (el enunciado pide minimo 2).
        // Los ids son los que acuerdan los tres servicios: no hay claves
        // foraneas entre bases distintas, solo identificadores pactados.
        $rutas = [
            ['nombre' => 'L1 Centro - Puerto',       'origen' => 'Centro',     'destino' => 'Puerto',   'zona' => 'norte', 'accesible' => true],
            ['nombre' => 'L2 Universidad - Hospital', 'origen' => 'Universidad', 'destino' => 'Hospital', 'zona' => 'norte', 'accesible' => true],
            ['nombre' => 'L3 Playa - Mercado',        'origen' => 'Playa',      'destino' => 'Mercado',  'zona' => 'sur',   'accesible' => false],
            ['nombre' => 'L4 Industrial - Centro',    'origen' => 'Industrial', 'destino' => 'Centro',   'zona' => 'sur',   'accesible' => true],
            ['nombre' => 'L5 Aeropuerto - Centro',    'origen' => 'Aeropuerto', 'destino' => 'Centro',   'zona' => 'este',  'accesible' => true],
        ];

        foreach ($rutas as $datos) {
            Ruta::create($datos);
        }
    }
}
