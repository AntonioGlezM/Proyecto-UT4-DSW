<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegracionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Http::preventStrayRequests();
    }

    private function gw(string $ruta = '*'): string
    {
        return rtrim(config('servicios.gateway.url'), '/') . "/api/$ruta";
    }

    private function fakeCompleto(): void
    {
        Http::fake([
            $this->gw('rutas?*') => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'L1', 'zona' => 'norte'],
                ['id' => 2, 'nombre' => 'L2', 'zona' => 'norte'],
            ]], 200),
            $this->gw('rutas') => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'L1', 'zona' => 'norte'],
                ['id' => 2, 'nombre' => 'L2', 'zona' => 'norte'],
            ]], 200),
            $this->gw('paradas*') => Http::response(['data' => [
                ['id' => 1, 'nombre' => 'Plaza Mayor', 'rutas_asociadas' => [1, 2]],
            ]], 200),
            $this->gw('incidencias*') => Http::response(['data' => [
                ['id' => 1, 'ruta_id' => 1, 'estado' => 'activa'],
                ['id' => 2, 'ruta_id' => 9, 'estado' => 'resuelta'],
            ]], 200),
        ]);
    }

    /** P07: la consulta de zona combina los tres servicios. */
    public function test_movilidad_combina_las_tres_fuentes(): void
    {
        $this->fakeCompleto();

        $this->getJson('/api/movilidad?zona=norte')
            ->assertStatus(200)
            ->assertJsonPath('estado_fuentes.rutas', 'ok')
            ->assertJsonPath('estado_fuentes.paradas', 'ok')
            ->assertJsonPath('estado_fuentes.incidencias', 'ok')
            ->assertJsonPath('parcial', false)
            ->assertJsonPath('resumen.rutas', 2)
            // La incidencia de la ruta 9 queda fuera: esa ruta no es de la zona.
            ->assertJsonPath('resumen.incidencias', 1);
    }

    /** C2.4: la integradora solo habla con la pasarela. */
    public function test_solo_llama_a_la_pasarela(): void
    {
        $this->fakeCompleto();

        $this->getJson('/api/movilidad')->assertStatus(200);

        $base = rtrim(config('servicios.gateway.url'), '/');

        Http::assertSent(fn ($p) => str_starts_with($p->url(), $base));
    }

    /** P07: el detalle de ruta consulta las tres fuentes. */
    public function test_detalle_de_ruta_consulta_las_tres_fuentes(): void
    {
        Http::fake([
            $this->gw('rutas/1')      => Http::response(['data' => ['id' => 1, 'nombre' => 'L1']], 200),
            $this->gw('paradas*')     => Http::response(['data' => [['id' => 1], ['id' => 2]]], 200),
            $this->gw('incidencias*') => Http::response(['data' => [['id' => 1, 'estado' => 'activa']]], 200),
        ]);

        $this->getJson('/api/rutas/1/detalle')
            ->assertStatus(200)
            ->assertJsonPath('ruta.nombre', 'L1')
            ->assertJsonPath('resumen.paradas', 2)
            ->assertJsonPath('resumen.incidencias_activas', 1)
            ->assertJsonPath('resumen.modo', 'secuencial')
            ->assertJsonPath('parcial', false);

        Http::assertSentCount(3);
    }

    /** La ruta principal inexistente devuelve 404. */
    public function test_ruta_inexistente_devuelve_404(): void
    {
        Http::fake([
            $this->gw('rutas/99')     => Http::response(['message' => 'No encontrado.'], 404),
            $this->gw('paradas*')     => Http::response(['data' => []], 200),
            $this->gw('incidencias*') => Http::response(['data' => []], 200),
        ]);

        $this->getJson('/api/rutas/99/detalle')->assertStatus(404);
    }

    /** P08 (fallo de dependencia): una fuente secundaria caida da detalle parcial. */
    public function test_fuente_secundaria_caida_da_resultado_parcial(): void
    {
        Http::fake([
            $this->gw('rutas/1')      => Http::response(['data' => ['id' => 1, 'nombre' => 'L1']], 200),
            $this->gw('paradas*')     => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
            $this->gw('incidencias*') => Http::response(['data' => []], 200),
        ]);

        $respuesta = $this->getJson('/api/rutas/1/detalle')
            ->assertStatus(200)
            ->assertJsonPath('estado_fuentes.paradas', 'no_disponible')
            ->assertJsonPath('parcial', true);

        $this->assertNotEmpty($respuesta->json('advertencias'));
    }

    /** P10 (fallo de dependencia): si cae la pasarela no hay via alternativa. */
    public function test_pasarela_caida_no_tiene_alternativa(): void
    {
        Http::fake([
            $this->gw() => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $this->getJson('/api/movilidad')->assertStatus(503);
        $this->getJson('/api/incidencias-activas')->assertStatus(503);
    }

    /** P03: crear incidencia valida se delega y devuelve 201. */
    public function test_crear_incidencia_valida(): void
    {
        Http::fake([
            $this->gw('rutas/1')    => Http::response(['data' => ['id' => 1]], 200),
            $this->gw('incidencias') => Http::response(['data' => ['id' => 7]], 201),
        ]);

        $this->postJson('/api/incidencias', [
            'ruta_id' => 1, 'descripcion' => 'Obras en la calle', 'estado' => 'activa', 'fecha' => '2026-12-01',
        ])->assertStatus(201)->assertJsonPath('data.id', 7);
    }

    /** P04: una ruta inexistente se rechaza antes de crear nada. */
    public function test_crear_incidencia_con_ruta_inexistente_devuelve_422(): void
    {
        Http::fake([
            $this->gw('rutas/99')    => Http::response(['message' => 'No encontrado.'], 404),
            $this->gw('incidencias') => Http::response(['data' => ['id' => 8]], 201),
        ]);

        $this->postJson('/api/incidencias', [
            'ruta_id' => 99, 'descripcion' => 'Ruta que no existe', 'estado' => 'activa', 'fecha' => '2026-12-01',
        ])->assertStatus(422);

        // No se llego a crear: solo se consulto la ruta.
        Http::assertSentCount(1);
    }

    /** P04: entrada invalida -> 422 sin salir de la integradora. */
    public function test_entrada_invalida_devuelve_422(): void
    {
        Http::fake();

        $this->postJson('/api/incidencias', [])->assertStatus(422);
        $this->patchJson('/api/incidencias/1', [])->assertStatus(422);

        Http::assertNothingSent();
    }

    /** P03: la actualizacion se delega conservando el estado. */
    public function test_actualizar_incidencia_delega(): void
    {
        Http::fake([
            $this->gw('incidencias/3') => Http::response(['data' => ['id' => 3, 'estado' => 'resuelta']], 200),
        ]);

        $this->patchJson('/api/incidencias/3', ['estado' => 'resuelta'])
            ->assertStatus(200)
            ->assertJsonPath('data.estado', 'resuelta');

        Http::assertSent(fn ($p) => $p->method() === 'PATCH');
    }

    /** Incidencias activas: se pide el filtro a la pasarela, no se filtra aqui. */
    public function test_incidencias_activas_pide_el_filtro_a_la_pasarela(): void
    {
        Http::fake([
            $this->gw('incidencias*') => Http::response(['data' => [
                ['id' => 1, 'ruta_id' => 1, 'estado' => 'activa'],
            ]], 200),
        ]);

        $this->getJson('/api/incidencias-activas')
            ->assertStatus(200)
            ->assertJsonPath('resumen.total', 1);

        Http::assertSent(fn ($p) => str_contains($p->url(), 'estado=activa'));
    }
}
