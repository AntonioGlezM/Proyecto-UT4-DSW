<?php

namespace Tests\Feature;

use App\Models\Oportunidad;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RolTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.clave' => 'clave-solo-para-pruebas-0123456789abcdef']);
    }

    private function tokenDe(string $email, array $extra = []): string
    {
        $usuario = User::where('email', $email)->firstOrFail();
        $ahora   = time();

        return JWT::encode([
            'iss' => config('jwt.emisor'),
            'aud' => config('jwt.destinatario'),
            'sub' => (string) $usuario->id,
            'iat' => $ahora,
            'exp' => $ahora + 3600,
        ] + $extra, config('jwt.clave'), 'HS256');
    }

    private function nueva(): array
    {
        return [
            'titulo'             => 'Recogida de ropa de abrigo',
            'descripcion'        => 'Clasificacion y reparto de ropa donada.',
            'fecha'              => '2027-03-01',
            'lugar'              => 'Nave municipal',
            'plazas_disponibles' => 10,
            'estado'             => 'abierta',
        ];
    }

    /** P10: un usuario normal no crea oportunidades. */
    public function test_usuario_normal_recibe_403(): void
    {
        $this->seed();
        $antes = Oportunidad::count();

        $this->withToken($this->tokenDe('ana@example.com'))
            ->postJson('/api/oportunidades', $this->nueva())
            ->assertStatus(403);

        $this->assertSame($antes, Oportunidad::count());
    }

    /** P11: el gestor si, y la nueva aparece en la consulta publica. */
    public function test_gestor_crea_y_aparece_en_el_listado(): void
    {
        $this->seed();

        $this->withToken($this->tokenDe('carla@example.com'))
            ->postJson('/api/oportunidades', $this->nueva())
            ->assertStatus(201)
            ->assertJsonPath('data.titulo', 'Recogida de ropa de abrigo');

        $titulos = array_column(
            $this->getJson('/api/oportunidades')->assertStatus(200)->json('data'),
            'titulo'
        );

        $this->assertContains('Recogida de ropa de abrigo', $titulos);
    }

    /** El rol no se toma del cuerpo de la peticion. */
    public function test_el_rol_del_cuerpo_se_ignora(): void
    {
        $this->seed();

        $this->withToken($this->tokenDe('ana@example.com'))
            ->postJson('/api/oportunidades', $this->nueva() + ['rol' => 'gestor'])
            ->assertStatus(403);
    }

    /** Ni de una claim inventada en el token. */
    public function test_una_claim_de_rol_en_el_token_se_ignora(): void
    {
        $this->seed();

        // El token esta firmado con nuestra clave y lleva rol=gestor,
        // pero el rol se lee de la base de datos, no del token.
        $this->withToken($this->tokenDe('ana@example.com', ['rol' => 'gestor']))
            ->postJson('/api/oportunidades', $this->nueva())
            ->assertStatus(403);
    }

    /** Sin token tampoco, y antes que el rol se comprueba la identidad. */
    public function test_sin_token_devuelve_401_no_403(): void
    {
        $this->seed();

        $this->postJson('/api/oportunidades', $this->nueva())->assertStatus(401);
    }
}
