<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ParadaTest extends TestCase
{
    use RefreshDatabase;

    public function test_listado_publico(): void
    {
        $this->seed();

        $this->getJson('/api/paradas')->assertStatus(200)->assertJsonCount(8, 'data');
    }

    public function test_filtro_por_zona(): void
    {
        $this->seed();

        $respuesta = $this->getJson('/api/paradas?zona=sur')->assertStatus(200);

        foreach ($respuesta->json('data') as $parada) {
            $this->assertSame('sur', $parada['zona']);
        }
    }

    /** Una parada compartida tiene que salir en las dos rutas. */
    public function test_filtro_por_ruta_incluye_las_compartidas(): void
    {
        $this->seed();

        $deLa1 = $this->getJson('/api/paradas?ruta_id=1')->assertStatus(200)->json('data');
        $deLa2 = $this->getJson('/api/paradas?ruta_id=2')->assertStatus(200)->json('data');

        $nombres1 = array_column($deLa1, 'nombre');
        $nombres2 = array_column($deLa2, 'nombre');

        $this->assertContains('Plaza Mayor', $nombres1);
        $this->assertContains('Plaza Mayor', $nombres2);
    }

    public function test_detalle_y_404(): void
    {
        $this->seed();

        $this->getJson('/api/paradas/1')->assertStatus(200)->assertJsonPath('data.id', 1);
        $this->getJson('/api/paradas/999')->assertStatus(404);
    }
}
