<?php

namespace Database\Seeders;

use App\Models\Actividad;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 6 actividades con fechas variadas (enunciado: minimo 6).
        $filas = [
            ['Club de lectura',        'Tertulia mensual sobre novela contemporanea.', '2026-12-10', 'Sala A',       20],
            ['Taller de poesia',       'Introduccion a la metrica y el ritmo.',        '2026-12-15', 'Sala B',       15],
            ['Cuentacuentos infantil', 'Sesion para publico de 3 a 8 anos.',           '2026-12-18', 'Sala infantil', 30],
            ['Encuentro con autor',    'Presentacion y firma de ejemplares.',          '2027-01-09', 'Auditorio',    80],
            ['Cine foro',              'Proyeccion y debate posterior.',               '2027-01-20', 'Auditorio',    60],
            ['Taller de comic',        'Guion y entintado para principiantes.',        '2027-02-03', 'Sala B',       12],
        ];

        foreach ($filas as [$titulo, $descripcion, $fecha, $lugar, $plazas]) {
            Actividad::create([
                'titulo'             => $titulo,
                'descripcion'        => $descripcion,
                'fecha'              => $fecha,
                'lugar'              => $lugar,
                'plazas_disponibles' => $plazas,
            ]);
        }
    }
}
