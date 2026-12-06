<?php

namespace Tests\Feature;

use App\Models\Incidencia;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class IncidenciaTest extends TestCase
{
    use RefreshDatabase;

    public function test_listado_y_filtros(): void
    {
        $this->seed();

        $this->getJson('/api/incidencias')->assertStatus(200)->assertJsonCount(6, 'data');

        $activas = $this->getJson('/api/incidencias?estado=activa')->assertStatus(200)->json('data');

        foreach ($activas as $incidencia) {
            $this->assertSame('activa', $incidencia['estado']);
        }

        $deLa1 = $this->getJson('/api/incidencias?ruta_id=1')->assertStatus(200)->json('data');

        foreach ($deLa1 as $incidencia) {
            $this->assertSame(1, $incidencia['ruta_id']);
        }
    }

    public function test_detalle_y_404(): void
    {
        $this->seed();

        $this->getJson('/api/incidencias/1')->assertStatus(200)->assertJsonPath('data.id', 1);
        $this->getJson('/api/incidencias/999')->assertStatus(404);
    }

    public function test_crear_incidencia(): void
    {
        $this->seed();

        $this->postJson('/api/incidencias', [
            'ruta_id'     => 2,
            'descripcion' => 'Corte de trafico por obras',
            'estado'      => 'activa',
            'fecha'       => '2026-12-02',
        ])->assertStatus(201)->assertJsonPath('data.ruta_id', 2);

        $this->assertSame(7, Incidencia::count());
    }

    public function test_entrada_invalida_devuelve_422(): void
    {
        $this->seed();

        $this->postJson('/api/incidencias', [])->assertStatus(422);
        $this->postJson('/api/incidencias', [
            'ruta_id' => 1, 'descripcion' => 'ok vale', 'estado' => 'inventado', 'fecha' => '2026-12-02',
        ])->assertStatus(422);

        $this->assertSame(6, Incidencia::count());
    }

    public function test_actualizar_estado(): void
    {
        $this->seed();

        $this->patchJson('/api/incidencias/1', ['estado' => 'resuelta'])
            ->assertStatus(200)
            ->assertJsonPath('data.estado', 'resuelta');

        $this->patchJson('/api/incidencias/1', [])->assertStatus(422);
    }
}
