<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class IntegracionTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // Ninguna peticion puede escaparse sin estar simulada.
        Http::preventStrayRequests();
    }

    private function urlBiblioteca(string $ruta = '*'): string
    {
        return rtrim(config('servicios.biblioteca.url'), '/') . '/api/' . $ruta;
    }

    private function urlAgenda(string $ruta = '*'): string
    {
        return rtrim(config('servicios.agenda.url'), '/') . '/api/' . $ruta;
    }

    /** P02: el login se delega y devuelve el token de Biblioteca. */
    public function test_login_delegado(): void
    {
        Http::fake([
            $this->urlBiblioteca('login') => Http::response([
                'access_token' => 'token-de-prueba',
                'token_type'   => 'Bearer',
                'usuario'      => ['id' => 1, 'nombre' => 'Ana', 'email' => 'ana@example.com'],
            ], 200),
        ]);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'Password123!'])
            ->assertStatus(200)
            ->assertJsonPath('token_type', 'Bearer');
    }

    /** P02: unas credenciales malas se trasladan como 401. */
    public function test_login_invalido_traslada_401(): void
    {
        Http::fake([
            $this->urlBiblioteca('login') => Http::response(['message' => 'Credenciales incorrectas.'], 401),
        ]);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'mal'])
            ->assertStatus(401);
    }

    /** P03: el panel sin token no llega siquiera a llamar a Biblioteca. */
    public function test_panel_sin_token_devuelve_401(): void
    {
        Http::fake();

        $this->getJson('/api/mi-panel')->assertStatus(401);

        Http::assertNothingSent();
    }

    /** P04: el panel completo combina las dos fuentes. */
    public function test_panel_valido_combina_fuentes(): void
    {
        Http::fake([
            $this->urlBiblioteca('me')       => Http::response(['id' => 1, 'nombre' => 'Ana', 'email' => 'ana@example.com'], 200),
            $this->urlBiblioteca('reservas') => Http::response(['data' => [['id' => 1, 'estado' => 'activa']]], 200),
            $this->urlAgenda('actividades')  => Http::response(['data' => [['id' => 1, 'titulo' => 'Club de lectura']]], 200),
        ]);

        $this->withToken('token-de-prueba')->getJson('/api/mi-panel')
            ->assertStatus(200)
            ->assertJsonPath('estado_fuentes.biblioteca', 'ok')
            ->assertJsonPath('estado_fuentes.agenda', 'ok')
            ->assertJsonPath('parcial', false);
    }

    /** P11 (fallo de dependencia): Agenda caida da panel parcial. */
    public function test_agenda_caida_devuelve_panel_parcial(): void
    {
        Http::fake([
            $this->urlBiblioteca('me')       => Http::response(['id' => 1, 'nombre' => 'Ana', 'email' => 'ana@example.com'], 200),
            $this->urlBiblioteca('reservas') => Http::response(['data' => []], 200),
            $this->urlAgenda('actividades')  => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $respuesta = $this->withToken('token-de-prueba')->getJson('/api/mi-panel')
            ->assertStatus(200)
            ->assertJsonPath('estado_fuentes.agenda', 'no_disponible')
            ->assertJsonPath('parcial', true);

        $this->assertNotEmpty($respuesta->json('advertencias'));
    }

    /** P12 (fallo de dependencia): Biblioteca caida no devuelve datos privados. */
    public function test_biblioteca_caida_no_devuelve_datos_privados(): void
    {
        Http::fake([
            $this->urlBiblioteca('*') => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $respuesta = $this->withToken('token-de-prueba')->getJson('/api/mi-panel')
            ->assertStatus(503);

        $this->assertNull($respuesta->json('usuario'));
        $this->assertNull($respuesta->json('reservas'));
    }

    /** P13: un timeout se distingue de una caida y da 504. */
    public function test_timeout_de_biblioteca_da_504(): void
    {
        Http::fake([
            $this->urlBiblioteca('*') => fn () => throw new \Illuminate\Http\Client\ConnectionException('Operation timed out after 5000 milliseconds'),
        ]);

        $respuesta = $this->withToken('token-de-prueba')->getJson('/api/mi-panel')
            ->assertStatus(504);

        $this->assertNull($respuesta->json('usuario'));
        $this->assertStringNotContainsString('Exception', (string) $respuesta->json('message'));
    }

    /** P13: una respuesta inesperada de Biblioteca da 502, no un 500 propio. */
    public function test_respuesta_inesperada_de_biblioteca_da_502(): void
    {
        Http::fake([
            $this->urlBiblioteca('*') => Http::response('<html>Error interno</html>', 500),
        ]);

        $respuesta = $this->withToken('token-de-prueba')->getJson('/api/mi-panel')
            ->assertStatus(502);

        $this->assertNull($respuesta->json('usuario'));
    }

    /** P06: un 409 de Biblioteca se traslada sin convertirse en 500. */
    public function test_reserva_duplicada_traslada_409(): void
    {
        Http::fake([
            $this->urlBiblioteca('reservas') => Http::response(['message' => 'Ya existe una reserva activa para ese libro.'], 409),
        ]);

        $this->withToken('token-de-prueba')
            ->postJson('/api/reservas', ['libro_id' => 1])
            ->assertStatus(409);
    }

    /** La agenda publica nunca viaja con el token del usuario. */
    public function test_agenda_no_recibe_el_token(): void
    {
        Http::fake([
            $this->urlAgenda('actividades') => Http::response(['data' => []], 200),
        ]);

        $this->withToken('token-de-prueba')->getJson('/api/agenda')->assertStatus(200);

        Http::assertSent(fn ($peticion) => ! $peticion->hasHeader('Authorization'));
    }
}
