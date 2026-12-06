<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RutaTest extends TestCase
{
    use RefreshDatabase;

    public function test_listado_publico(): void
    {
        $this->seed();

        $this->getJson('/api/rutas')->assertStatus(200)->assertJsonCount(5, 'data');
    }

    public function test_filtro_por_zona(): void
    {
        $this->seed();

        $respuesta = $this->getJson('/api/rutas?zona=norte')->assertStatus(200);

        $this->assertNotEmpty($respuesta->json('data'));

        foreach ($respuesta->json('data') as $ruta) {
            $this->assertSame('norte', $ruta['zona']);
        }
    }

    public function test_detalle_y_404(): void
    {
        $this->seed();

        $this->getJson('/api/rutas/1')->assertStatus(200)->assertJsonPath('data.id', 1);
        $this->getJson('/api/rutas/999')->assertStatus(404);
    }

    public function test_filtro_invalido_devuelve_422(): void
    {
        $this->seed();

        $this->getJson('/api/rutas?accesible=quiza')->assertStatus(422);
    }
}
