<?php

namespace Database\Seeders;

use App\Models\Incidencia;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 6 incidencias: 4 activas y 2 resueltas, sobre 4 rutas distintas.
        $incidencias = [
            ['ruta_id' => 1, 'descripcion' => 'Obras en la avenida principal',          'estado' => 'activa',   'fecha' => '2026-11-20'],
            ['ruta_id' => 1, 'descripcion' => 'Semaforo averiado en la salida',         'estado' => 'resuelta', 'fecha' => '2026-10-05'],
            ['ruta_id' => 2, 'descripcion' => 'Ascensor fuera de servicio en Hospital', 'estado' => 'activa',   'fecha' => '2026-11-11'],
            ['ruta_id' => 3, 'descripcion' => 'Parada sin rampa de acceso',             'estado' => 'activa',   'fecha' => '2026-11-28'],
            ['ruta_id' => 4, 'descripcion' => 'Desvio por feria de la zona sur',        'estado' => 'resuelta', 'fecha' => '2026-09-14'],
            ['ruta_id' => 5, 'descripcion' => 'Retrasos por obras en el acceso',        'estado' => 'activa',   'fecha' => '2026-12-01'],
        ];

        foreach ($incidencias as $datos) {
            Incidencia::create($datos);
        }
    }
}
