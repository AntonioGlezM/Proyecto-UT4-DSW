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

    private function vol(string $ruta = '*'): string
    {
        return rtrim(config('servicios.voluntariado.url'), '/') . "/api/$ruta";
    }

    /** P02: el login se delega y el JWT llega al cliente. */
    public function test_login_delegado(): void
    {
        Http::fake([
            $this->vol('auth/login') => Http::response([
                'access_token' => 'cabecera.cuerpo.firma',
                'token_type'   => 'Bearer',
                'expires_in'   => 3600,
                'usuario'      => ['id' => 1, 'nombre' => 'Ana', 'email' => 'ana@example.com', 'rol' => 'usuario'],
            ], 200),
        ]);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'Password123!'])
            ->assertStatus(200)
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonPath('usuario.rol', 'usuario');
    }

    /** P02: credenciales incorrectas se trasladan como 401. */
    public function test_login_invalido_traslada_401(): void
    {
        Http::fake([
            $this->vol('auth/login') => Http::response(['message' => 'Credenciales incorrectas.'], 401),
        ]);

        $this->postJson('/api/login', ['email' => 'ana@example.com', 'password' => 'mal'])
            ->assertStatus(401);
    }

    /** P01: la consulta publica no necesita token. */
    public function test_consulta_publica_sin_token(): void
    {
        Http::fake([
            $this->vol('oportunidades*') => Http::response(['data' => [['id' => 1, 'titulo' => 'Reparto']]], 200),
        ]);

        $this->getJson('/api/actividades')->assertStatus(200)->assertJsonPath('data.0.id', 1);

        Http::assertSent(fn ($p) => ! $p->hasHeader('Authorization'));
    }

    /** P03: sin token no se llega a llamar al servicio. */
    public function test_perfil_sin_token_devuelve_401(): void
    {
        Http::fake();

        $this->getJson('/api/mi-perfil')->assertStatus(401);
        $this->getJson('/api/mis-actividades')->assertStatus(401);

        Http::assertNothingSent();
    }

    /** P03: con token, la integradora lo reenvia tal cual. */
    public function test_perfil_con_token_reenvia_el_bearer(): void
    {
        Http::fake([
            $this->vol('me') => Http::response(['id' => 1, 'email' => 'ana@example.com', 'rol' => 'usuario'], 200),
        ]);

        $this->withToken('cabecera.cuerpo.firma')->getJson('/api/mi-perfil')
            ->assertStatus(200)
            ->assertJsonPath('email', 'ana@example.com');

        Http::assertSent(fn ($p) => $p->header('Authorization')[0] === 'Bearer cabecera.cuerpo.firma');
    }

    /**
     * C3.8: la integradora no tiene la clave de firma. No puede verificar
     * un token, y por eso traslada el 401 del servicio sin juzgarlo.
     */
    public function test_la_integradora_no_tiene_la_clave_de_firma(): void
    {
        $this->assertNull(config('jwt.clave'));
        $this->assertNull(env('JWT_SECRET'));

        Http::fake([
            $this->vol('me') => Http::response(['message' => 'Token no valido.'], 401),
        ]);

        $respuesta = $this->withToken('token.manipulado.aqui')->getJson('/api/mi-perfil')
            ->assertStatus(401);

        $this->assertNull($respuesta->json('email'));
    }

    /** P07: inscripcion delegada. */
    public function test_inscripcion_delegada(): void
    {
        Http::fake([
            $this->vol('inscripciones') => Http::response(['data' => ['id' => 5, 'estado' => 'activa']], 201),
        ]);

        $this->withToken('cabecera.cuerpo.firma')
            ->postJson('/api/inscripciones', ['oportunidad_id' => 2])
            ->assertStatus(201)
            ->assertJsonPath('data.id', 5);
    }

    /** P08: un 409 del servicio se traslada sin convertirse en 500. */
    public function test_duplicada_traslada_409(): void
    {
        Http::fake([
            $this->vol('inscripciones') => Http::response(
                ['message' => 'Ya existe una inscripcion activa en esa oportunidad.'], 409
            ),
        ]);

        $this->withToken('cabecera.cuerpo.firma')
            ->postJson('/api/inscripciones', ['oportunidad_id' => 2])
            ->assertStatus(409);
    }

    /** P10: el 403 por rol lo decide el servicio y la integradora lo traslada. */
    public function test_rol_insuficiente_traslada_403(): void
    {
        Http::fake([
            $this->vol('oportunidades') => Http::response(['message' => 'Hace falta el rol de gestor.'], 403),
        ]);

        $this->withToken('cabecera.cuerpo.firma')->postJson('/api/actividades', [
            'titulo' => 'Actividad nueva de prueba', 'descripcion' => 'Descripcion suficientemente larga.',
            'fecha' => '2027-03-01', 'lugar' => 'Centro', 'plazas_disponibles' => 5, 'estado' => 'abierta',
        ])->assertStatus(403);
    }

    /** P12: entrada invalida -> 422 sin salir de la integradora. */
    public function test_entrada_invalida_devuelve_422(): void
    {
        Http::fake();

        $this->withToken('cabecera.cuerpo.firma')
            ->postJson('/api/inscripciones', [])->assertStatus(422);

        Http::assertNothingSent();
    }

    /** P13 (fallo de dependencia): servicio caido -> 503 sin datos privados. */
    public function test_servicio_caido_devuelve_503(): void
    {
        Http::fake([
            $this->vol() => fn () => throw new \Illuminate\Http\Client\ConnectionException('Connection refused'),
        ]);

        $respuesta = $this->withToken('cabecera.cuerpo.firma')->getJson('/api/mi-perfil')
            ->assertStatus(503);

        $this->assertNull($respuesta->json('email'));
        $this->assertStringNotContainsString('Exception', (string) $respuesta->json('message'));
    }

    /** P13 (fallo de dependencia): tiempo agotado -> 504, distinto de caida. */
    public function test_timeout_devuelve_504(): void
    {
        Http::fake([
            $this->vol() => fn () => throw new \Illuminate\Http\Client\ConnectionException('Operation timed out after 5000 milliseconds'),
        ]);

        $this->getJson('/api/actividades')->assertStatus(504);
    }

    /** Una respuesta inesperada del servicio -> 502. */
    public function test_respuesta_inesperada_devuelve_502(): void
    {
        Http::fake([
            $this->vol('oportunidades*') => Http::response('<html>Error interno</html>', 500),
        ]);

        $this->getJson('/api/actividades')->assertStatus(502);
    }
}
