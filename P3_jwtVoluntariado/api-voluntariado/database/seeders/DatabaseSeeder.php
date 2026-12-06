<?php

namespace Database\Seeders;

use App\Models\Inscripcion;
use App\Models\Oportunidad;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 3 usuarios, uno con rol de gestor.
        $usuarios = [];

        foreach ([
            ['nombre' => 'Ana Ruiz',    'email' => 'ana@example.com',   'rol' => 'usuario'],
            ['nombre' => 'Bruno Mesa',  'email' => 'bruno@example.com', 'rol' => 'usuario'],
            ['nombre' => 'Carla Nieto', 'email' => 'carla@example.com', 'rol' => 'gestor'],
        ] as $datos) {
            $usuarios[] = User::create($datos + ['password' => Hash::make('Password123!')]);
        }

        // 6 oportunidades, una sin plazas.
        $oportunidades = [];

        foreach ([
            ['titulo' => 'Reparto de alimentos',      'descripcion' => 'Apoyo en el reparto semanal del banco de alimentos.', 'fecha' => '2027-01-10', 'lugar' => 'Centro civico',      'plazas_disponibles' => 8, 'estado' => 'abierta'],
            ['titulo' => 'Limpieza de playa',         'descripcion' => 'Recogida de residuos en el litoral.',                 'fecha' => '2027-01-17', 'lugar' => 'Playa del Sur',      'plazas_disponibles' => 12, 'estado' => 'abierta'],
            ['titulo' => 'Acompanamiento a mayores',  'descripcion' => 'Visitas de compania en la residencia municipal.',     'fecha' => '2027-01-24', 'lugar' => 'Residencia Norte',   'plazas_disponibles' => 4, 'estado' => 'abierta'],
            ['titulo' => 'Clases de refuerzo',        'descripcion' => 'Apoyo escolar a alumnado de primaria.',               'fecha' => '2027-02-07', 'lugar' => 'Biblioteca Central', 'plazas_disponibles' => 6, 'estado' => 'abierta'],
            ['titulo' => 'Reforestacion del barranco','descripcion' => 'Plantacion de especies autoctonas.',                  'fecha' => '2027-02-14', 'lugar' => 'Barranco Alto',      'plazas_disponibles' => 0, 'estado' => 'abierta'],
            ['titulo' => 'Taller de informatica',     'descripcion' => 'Alfabetizacion digital para personas mayores.',       'fecha' => '2026-11-15', 'lugar' => 'Centro civico',      'plazas_disponibles' => 5, 'estado' => 'cerrada'],
        ] as $datos) {
            $oportunidades[] = Oportunidad::create($datos);
        }

        // 4 inscripciones de usuarios distintos.
        $inscripciones = [
            [$usuarios[0], $oportunidades[0], 'activa'],
            [$usuarios[1], $oportunidades[1], 'activa'],
            [$usuarios[2], $oportunidades[2], 'activa'],
            [$usuarios[0], $oportunidades[3], 'cancelada'],
        ];

        foreach ($inscripciones as [$usuario, $oportunidad, $estado]) {
            Inscripcion::create([
                'usuario_id'     => $usuario->id,
                'oportunidad_id' => $oportunidad->id,
                'fecha'          => now()->toDateString(),
                'estado'         => $estado,
            ]);

            // Las activas ya consumieron plaza: los datos quedan coherentes.
            if ($estado === 'activa') {
                $oportunidad->decrement('plazas_disponibles');
            }
        }
    }
}
