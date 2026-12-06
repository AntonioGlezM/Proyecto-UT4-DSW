<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OportunidadTest extends TestCase
{
    use RefreshDatabase;

    /** P01: consulta publica sin JWT. */
    public function test_listado_publico_sin_token(): void
    {
        $this->seed();

        $this->getJson('/api/oportunidades')->assertStatus(200)->assertJsonCount(6, 'data');
    }

    /** P01: filtros por estado y por fecha. */
    public function test_filtros_por_estado_y_fecha(): void
    {
        $this->seed();

        $abiertas = $this->getJson('/api/oportunidades?estado=abierta')->assertStatus(200)->json('data');

        foreach ($abiertas as $oportunidad) {
            $this->assertSame('abierta', $oportunidad['estado']);
        }

        $desde = $this->getJson('/api/oportunidades?fecha_desde=2027-02-01')->assertStatus(200)->json('data');

        foreach ($desde as $oportunidad) {
            $this->assertGreaterThanOrEqual('2027-02-01', $oportunidad['fecha']);
        }
    }

    /** P01: detalle publico y 404. */
    public function test_detalle_y_404(): void
    {
        $this->seed();

        $this->getJson('/api/oportunidades/1')->assertStatus(200)->assertJsonPath('data.id', 1);
        $this->getJson('/api/oportunidades/9999')->assertStatus(404);
    }

    /** P12: filtro invalido -> 422. */
    public function test_filtro_invalido_devuelve_422(): void
    {
        $this->seed();

        $this->getJson('/api/oportunidades?estado=inventado')->assertStatus(422);
    }
}
