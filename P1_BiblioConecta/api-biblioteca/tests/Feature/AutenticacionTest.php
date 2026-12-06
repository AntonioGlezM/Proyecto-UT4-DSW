<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AutenticacionTest extends TestCase
{
    use RefreshDatabase;

    /** P02: credenciales validas devuelven un token Bearer. */
    public function test_login_valido_emite_token(): void
    {
        $this->seed();

        $respuesta = $this->postJson('/api/login', [
            'email'    => 'ana@example.com',
            'password' => 'Password123!',
        ]);

        $respuesta->assertStatus(200)
            ->assertJsonStructure(['access_token', 'token_type', 'usuario' => ['id', 'nombre', 'email']])
            ->assertJsonPath('token_type', 'Bearer');

        $this->assertNotEmpty($respuesta->json('access_token'));
    }

    /** P02: credenciales incorrectas devuelven 401 generico. */
    public function test_login_invalido_devuelve_401(): void
    {
        $this->seed();

        $this->postJson('/api/login', [
            'email'    => 'ana@example.com',
            'password' => 'incorrecta',
        ])->assertStatus(401);
    }

    /** P03: sin token no se accede a rutas privadas. */
    public function test_rutas_privadas_exigen_token(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/reservas')->assertStatus(401);
    }

       /** P10: logout revoca solo el token usado; un segundo sigue valido. */
    public function test_logout_revoca_solo_el_token_actual(): void
    {
        $this->seed();
        $usuario = User::where('email', 'ana@example.com')->first();

        $primero = $usuario->createToken('uno')->plainTextToken;
        $segundo = $usuario->createToken('dos')->plainTextToken;

        $this->assertDatabaseCount('personal_access_tokens', 2);

        $this->withToken($primero)->postJson('/api/logout')->assertStatus(200);

        // Solo se borro el token usado en el logout.
        $this->assertDatabaseCount('personal_access_tokens', 1);

        // El guard memoriza al usuario resuelto, asi que hay que vaciarlo
        // entre peticiones o la siguiente no llegaria a mirar el token.
        $this->app['auth']->forgetGuards();

        // El revocado ya no sirve...
        $this->withToken($primero)->getJson('/api/me')->assertStatus(401);

        $this->app['auth']->forgetGuards();

        // ...pero el otro token del mismo usuario si.
        $this->withToken($segundo)->getJson('/api/me')->assertStatus(200);
    }
}
