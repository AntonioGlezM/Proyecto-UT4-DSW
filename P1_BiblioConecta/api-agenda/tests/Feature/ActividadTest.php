<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ActividadTest extends TestCase
{
    use RefreshDatabase;

    /** P01: listado publico sin token. */
    public function test_listado_publico(): void
    {
        $this->seed();

        $this->getJson('/api/actividades')
            ->assertStatus(200)
            ->assertJsonCount(6, 'data');
    }

    /** P01: filtro por rango de fechas devuelve un subconjunto. */
    public function test_filtro_por_fecha(): void
    {
        $this->seed();

        $respuesta = $this->getJson('/api/actividades?fecha_desde=2027-01-01')->assertStatus(200);

        $this->assertLessThan(6, count($respuesta->json('data')));

        foreach ($respuesta->json('data') as $actividad) {
            $this->assertGreaterThanOrEqual('2027-01-01', $actividad['fecha']);
        }
    }

    /** Detalle publico de una actividad existente. */
    public function test_detalle_existente(): void
    {
        $this->seed();

        $this->getJson('/api/actividades/1')
            ->assertStatus(200)
            ->assertJsonStructure(['data' => ['id', 'titulo', 'fecha', 'lugar', 'plazas_disponibles']]);
    }

    /** Un identificador inexistente devuelve 404. */
    public function test_detalle_inexistente_devuelve_404(): void
    {
        $this->seed();

        $this->getJson('/api/actividades/9999')->assertStatus(404);
    }

    /** Una fecha mal formada devuelve 422. */
    public function test_filtro_invalido_devuelve_422(): void
    {
        $this->seed();

        $this->getJson('/api/actividades?fecha=no-es-fecha')->assertStatus(422);
    }
}
