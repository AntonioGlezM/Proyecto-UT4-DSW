<?php

namespace Tests\Feature;

use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JwtTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        // Clave de pruebas: no se depende del .env para ejecutar los tests.
        config(['jwt.clave' => 'clave-solo-para-pruebas-0123456789abcdef']);
    }

    /** Construye un token a medida para cada experimento. */
    private function token(User $usuario, array $cambios = [], ?string $clave = null): string
    {
        $ahora = time();

        $claims = [
            'iss' => config('jwt.emisor'),
            'aud' => config('jwt.destinatario'),
            'sub' => (string) $usuario->id,
            'iat' => $ahora,
            'exp' => $ahora + 3600,
        ];

        foreach ($cambios as $clave_ => $valor) {
            if ($valor === null) {
                unset($claims[$clave_]);
            } else {
                $claims[$clave_] = $valor;
            }
        }

        return JWT::encode($claims, $clave ?? config('jwt.clave'), 'HS256');
    }

    private function ana(): User
    {
        return User::where('email', 'ana@example.com')->firstOrFail();
    }

    /** P02: credenciales validas emiten un JWT con las claims minimas. */
    public function test_login_valido_emite_jwt(): void
    {
        $this->seed();

        $respuesta = $this->postJson('/api/auth/login', [
            'email' => 'ana@example.com', 'password' => 'Password123!',
        ])->assertStatus(200)
          ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'usuario' => ['id', 'nombre', 'email', 'rol']])
          ->assertJsonPath('token_type', 'Bearer');

        // El token tiene las tres partes de un JWT.
        $this->assertCount(3, explode('.', $respuesta->json('access_token')));

        // La duracion viene documentada en la respuesta.
        $this->assertSame(config('jwt.ttl_minutos') * 60, $respuesta->json('expires_in'));
    }

    /** P02: credenciales incorrectas no emiten nada. */
    public function test_login_invalido_devuelve_401(): void
    {
        $this->seed();

        $this->postJson('/api/auth/login', [
            'email' => 'ana@example.com', 'password' => 'incorrecta',
        ])->assertStatus(401);
    }

    /** P03: sin token no se entra. */
    public function test_sin_token_devuelve_401(): void
    {
        $this->seed();

        $this->getJson('/api/me')->assertStatus(401);
        $this->getJson('/api/inscripciones')->assertStatus(401);
    }

    /** P03: con token valido si. */
    public function test_token_valido_da_acceso(): void
    {
        $this->seed();

        $this->withToken($this->token($this->ana()))
            ->getJson('/api/me')
            ->assertStatus(200)
            ->assertJsonPath('email', 'ana@example.com')
            ->assertJsonPath('claims.iss', config('jwt.emisor'));
    }

    /** P04: firma alterada -> 401 y ningun dato privado. */
    public function test_firma_alterada_devuelve_401(): void
    {
        $this->seed();

        $token = $this->token($this->ana());
        [$cabecera, $cuerpo, $firma] = explode('.', $token);
        $roto = $cabecera . '.' . $cuerpo . '.' . substr($firma, 0, -1) . (substr($firma, -1) === 'A' ? 'B' : 'A');

        $respuesta = $this->withToken($roto)->getJson('/api/me')->assertStatus(401);

        $this->assertNull($respuesta->json('email'));
    }

    /** P04: firma de otra clave -> 401 aunque las claims sean correctas. */
    public function test_firmado_con_otra_clave_devuelve_401(): void
    {
        $this->seed();

        $ajeno = $this->token($this->ana(), [], 'otra-clave-distinta-de-la-nuestra');

        $this->withToken($ajeno)->getJson('/api/me')->assertStatus(401);
    }

    /** P04: algoritmo "none" -> 401 (RFC 8725). */
    public function test_algoritmo_none_devuelve_401(): void
    {
        $this->seed();

        $b64 = fn (array $d) => rtrim(strtr(base64_encode(json_encode($d)), '+/', '-_'), '=');

        $sinFirma = $b64(['typ' => 'JWT', 'alg' => 'none']) . '.' . $b64([
            'iss' => config('jwt.emisor'),
            'aud' => config('jwt.destinatario'),
            'sub' => (string) $this->ana()->id,
            'iat' => time(),
            'exp' => time() + 3600,
        ]) . '.';

        $this->withToken($sinFirma)->getJson('/api/me')->assertStatus(401);
    }

    /** P05: token caducado -> 401. */
    public function test_token_caducado_devuelve_401(): void
    {
        $this->seed();

        $caducado = $this->token($this->ana(), ['iat' => time() - 7200, 'exp' => time() - 3600]);

        $this->withToken($caducado)->getJson('/api/me')->assertStatus(401);
    }

    /** P06: emisor incorrecto -> 401 aun con firma valida. */
    public function test_emisor_incorrecto_devuelve_401(): void
    {
        $this->seed();

        $this->withToken($this->token($this->ana(), ['iss' => 'otro-emisor']))
            ->getJson('/api/me')->assertStatus(401);
    }

    /** P06: audiencia incorrecta -> 401 aun con firma valida. */
    public function test_audiencia_incorrecta_devuelve_401(): void
    {
        $this->seed();

        $this->withToken($this->token($this->ana(), ['aud' => 'otra-aplicacion']))
            ->getJson('/api/me')->assertStatus(401);
    }

    /** El sujeto tiene que existir todavia. */
    public function test_sujeto_inexistente_devuelve_401(): void
    {
        $this->seed();

        $this->withToken($this->token($this->ana(), ['sub' => '999999']))
            ->getJson('/api/me')->assertStatus(401);
    }

    /** Un token sin caducidad no se acepta. */
    public function test_token_sin_exp_devuelve_401(): void
    {
        $this->seed();

        $this->withToken($this->token($this->ana(), ['exp' => null]))
            ->getJson('/api/me')->assertStatus(401);
    }

    /**
     * Decodificar no es verificar: las claims de un token manipulado se
     * leen perfectamente, y aun asi el servicio lo rechaza.
     */
    public function test_decodificar_no_es_verificar(): void
    {
        $this->seed();

        $token = $this->token($this->ana());
        [$cabecera, $cuerpo, $firma] = explode('.', $token);
        $roto = $cabecera . '.' . $cuerpo . '.' . substr($firma, 0, -1) . (substr($firma, -1) === 'A' ? 'B' : 'A');

        // Cualquiera puede leer el contenido: va en base64, no cifrado.
        $claims = json_decode(base64_decode(strtr($cuerpo, '-_', '+/')), true);

        $this->assertSame((string) $this->ana()->id, $claims['sub']);
        $this->assertSame(config('jwt.emisor'), $claims['iss']);

        // Pero leerlas no las hace ciertas: sin firma valida, 401.
        $this->withToken($roto)->getJson('/api/me')->assertStatus(401);
    }

    /** El 401 no explica por que falla el token. */
    public function test_el_401_no_detalla_el_motivo(): void
    {
        $this->seed();

        $respuesta = $this->withToken($this->token($this->ana(), ['aud' => 'otra']))
            ->getJson('/api/me')->assertStatus(401);

        $mensaje = (string) $respuesta->json('message');

        $this->assertStringNotContainsString('aud', strtolower($mensaje));
        $this->assertStringNotContainsString('exception', strtolower($mensaje));
    }
}
