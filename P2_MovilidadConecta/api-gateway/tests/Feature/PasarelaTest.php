<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PasarelaTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ninguna peticion puede escaparse sin estar simulada.
        Http::preventStrayRequests();
    }

    private function url(string $servicio, string $ruta = '*'): string
    {
        return rtrim(config("destinos.servicios.$servicio.url"), '/') . "/api/$ruta";
    }

    /** P01: GET a un backend a traves de la pasarela. */
    public function test_reenvia_el_listado_de_rutas(): void
    {
        Http::fake([
            $this->url('rutas', 'rutas*') => Http::response(['data' => [['id' => 1, 'zona' => 'norte']]], 200),
        ]);

        $this->getJson('/api/rutas')
            ->assertStatus(200)
            ->assertJsonPath('data.0.id', 1);

        Http::assertSent(fn ($p) => str_starts_with($p->url(), $this->url('rutas', 'rutas')));
    }

    /** P02: los filtros registrados viajan; el resto no. */
    public function test_conserva_los_filtros_registrados_y_descarta_el_resto(): void
    {
        Http::fake([$this->url('rutas', 'rutas*') => Http::response(['data' => []], 200)]);

        $this->getJson('/api/rutas?zona=norte&url=http://destino-ajeno.test&limit=999')
            ->assertStatus(200);

        Http::assertSent(function ($p) {
            return str_contains($p->url(), 'zona=norte')
                && ! str_contains($p->url(), 'destino-ajeno')
                && ! str_contains($p->url(), 'limit');
        });
    }

    /** P02: el identificador de un elemento se conserva. */
    public function test_conserva_el_identificador_del_elemento(): void
    {
        Http::fake([$this->url('rutas', 'rutas/3') => Http::response(['data' => ['id' => 3]], 200)]);

        $this->getJson('/api/rutas/3')->assertStatus(200)->assertJsonPath('data.id', 3);

        Http::assertSent(fn ($p) => str_ends_with($p->url(), '/api/rutas/3'));
    }

    /** P03: POST y PATCH conservan cuerpo y estado. */
    public function test_reenvia_post_y_patch_de_incidencias(): void
    {
        Http::fake([
            $this->url('incidencias', 'incidencias')   => Http::response(['data' => ['id' => 7]], 201),
            $this->url('incidencias', 'incidencias/7') => Http::response(['data' => ['id' => 7, 'estado' => 'resuelta']], 200),
        ]);

        $this->postJson('/api/incidencias', [
            'ruta_id' => 1, 'descripcion' => 'Prueba de reenvio', 'estado' => 'activa', 'fecha' => '2026-12-01',
        ])->assertStatus(201)->assertJsonPath('data.id', 7);

        $this->patchJson('/api/incidencias/7', ['estado' => 'resuelta'])
            ->assertStatus(200)
            ->assertJsonPath('data.estado', 'resuelta');

        Http::assertSent(fn ($p) => $p->method() === 'POST' && ($p->data()['descripcion'] ?? null) === 'Prueba de reenvio');
    }

    /** P04: un 422 del backend llega al cliente tal cual. */
    public function test_traslada_el_422_del_backend(): void
    {
        Http::fake([
            $this->url('incidencias', 'incidencias') => Http::response(
                ['message' => 'Datos invalidos.', 'errors' => ['estado' => ['invalido']]], 422
            ),
        ]);

        $this->postJson('/api/incidencias', ['ruta_id' => 1])
            ->assertStatus(422)
            ->assertJsonPath('errors.estado.0', 'invalido');
    }

    /** P05: recurso desconocido -> 404 y ninguna peticion saliente. */
    public function test_recurso_desconocido_no_sale_de_la_pasarela(): void
    {
        Http::fake();

        $this->getJson('/api/vehiculos')->assertStatus(404);

        Http::assertNothingSent();
    }

    /** P05: metodo no registrado -> 405 y ninguna peticion saliente. */
    public function test_metodo_no_permitido_no_sale_de_la_pasarela(): void
    {
        Http::fake();

        $this->postJson('/api/rutas', ['nombre' => 'L9'])->assertStatus(405);
        $this->patchJson('/api/incidencias', ['estado' => 'activa'])->assertStatus(405);

        Http::assertNothingSent();
    }

    /** P06: no se admiten destinos arbitrarios del cliente. */
    public function test_rechaza_destinos_arbitrarios(): void
    {
        Http::fake();

        // Mayusculas, varios segmentos e identificadores no numericos no
        // encajan con las restricciones de la ruta: ni llegan al controlador.
        $this->getJson('/api/RUTAS')->assertStatus(404);
        $this->getJson('/api/rutas/abc')->assertStatus(404);
        $this->getJson('/api/rutas/1/extra')->assertStatus(404);

        Http::assertNothingSent();
    }

    /** P08 (fallo de dependencia): backend caido -> 503. */
    public function test_backend_caido_devuelve_503(): void
    {
        Http::fake([
            $this->url('rutas', 'rutas*') => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $respuesta = $this->getJson('/api/rutas')->assertStatus(503);

        $this->assertStringNotContainsString('Exception', (string) $respuesta->json('message'));
    }

    /** P09: timeout -> 504, distinto de caida. */
    public function test_timeout_devuelve_504(): void
    {
        Http::fake([
            $this->url('paradas', 'paradas*') => fn () => throw new \Illuminate\Http\Client\ConnectionException('Operation timed out after 5000 milliseconds'),
        ]);

        $this->getJson('/api/paradas')->assertStatus(504);
    }

    /** P09: respuesta inesperada del backend -> 502. */
    public function test_json_inesperado_devuelve_502(): void
    {
        Http::fake([
            $this->url('rutas', 'rutas*') => Http::response('<html>Error interno</html>', 500),
        ]);

        $this->getJson('/api/rutas')->assertStatus(502);
    }

    /** P12: el identificador de correlacion viaja y vuelve. */
    public function test_propaga_el_identificador_de_correlacion(): void
    {
        Http::fake([$this->url('rutas', 'rutas*') => Http::response(['data' => []], 200)]);

        $correlacion = 'prueba-correlacion-123';

        $this->withHeaders(['X-Correlation-Id' => $correlacion])
            ->getJson('/api/rutas')
            ->assertStatus(200)
            ->assertHeader('X-Correlation-Id', $correlacion);

        Http::assertSent(fn ($p) => $p->header('X-Correlation-Id')[0] === $correlacion);
    }

    /** La pasarela no copia cabeceras del cliente sin control. */
    public function test_no_copia_cabeceras_del_cliente(): void
    {
        Http::fake([$this->url('rutas', 'rutas*') => Http::response(['data' => []], 200)]);

        $this->withHeaders([
            'Authorization' => 'Bearer secreto-que-no-debe-viajar',
            'Cookie'        => 'sesion=secreta',
        ])->getJson('/api/rutas')->assertStatus(200);

        Http::assertSent(fn ($p) => ! $p->hasHeader('Authorization') && ! $p->hasHeader('Cookie'));
    }

    /** P11: el limite de peticiones es configurable y responde 429. */
    public function test_limite_de_peticiones_devuelve_429(): void
    {
        Http::fake([$this->url('rutas', 'rutas*') => Http::response(['data' => []], 200)]);

        config(['destinos.limite.peticiones' => 3, 'destinos.limite.minutos' => 1]);

        for ($i = 0; $i < 3; $i++) {
            $this->getJson('/api/rutas')->assertStatus(200);
        }

        // La cuarta se pasa del limite: 429 en JSON, no un error interno.ss
        $this->getJson('/api/rutas')
            ->assertStatus(429)
            ->assertJsonPath('message', 'Demasiadas peticiones a la pasarela.');
    }

    /** /api/health responde sin consultar a nadie. */
    public function test_health_no_consulta_backends(): void
    {
        Http::fake();

        $this->getJson('/api/health')->assertStatus(200)->assertJsonPath('estado', 'ok');

        Http::assertNothingSent();
    }

    /** P12: /api/servicios/estado sondea de verdad cada backend. */
    public function test_estado_de_servicios_sondea_de_verdad(): void
    {
        Http::fake([
            $this->url('rutas', 'rutas*')             => Http::response(['data' => []], 200),
            $this->url('paradas', 'paradas*')         => Http::response(['data' => []], 200),
            $this->url('incidencias', 'incidencias*') => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $this->getJson('/api/servicios/estado')
            ->assertStatus(200)
            ->assertJsonPath('servicios.rutas.estado', 'ok')
            ->assertJsonPath('servicios.paradas.estado', 'ok')
            ->assertJsonPath('servicios.incidencias.estado', 'no_disponible')
            ->assertJsonPath('global', 'degradado');

        Http::assertSent(fn ($p) => str_contains($p->url(), '/api/rutas'));
        Http::assertSent(fn ($p) => str_contains($p->url(), '/api/paradas'));

        // El sondeo de incidencias lanza ConnectionException, y una peticion
        // que falla asi no queda en el historial de Http::fake(). Lo que
        // demuestra que se intento es el no_disponible de la respuesta.
    }
}
