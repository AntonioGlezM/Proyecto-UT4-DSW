<?php

namespace Tests\Feature;

use App\Models\Inscripcion;
use App\Models\Oportunidad;
use App\Models\User;
use Firebase\JWT\JWT;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InscripcionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        config(['jwt.clave' => 'clave-solo-para-pruebas-0123456789abcdef']);
    }

    private function tokenDe(string $email): string
    {
        $usuario = User::where('email', $email)->firstOrFail();
        $ahora   = time();

        return JWT::encode([
            'iss' => config('jwt.emisor'),
            'aud' => config('jwt.destinatario'),
            'sub' => (string) $usuario->id,
            'iat' => $ahora,
            'exp' => $ahora + 3600,
        ], config('jwt.clave'), 'HS256');
    }

    /** P07: inscripcion valida, 201 y una plaza menos. */
    public function test_inscripcion_valida_descuenta_plaza(): void
    {
        $this->seed();
        $ana = User::where('email', 'ana@example.com')->firstOrFail();

        $oportunidad = Oportunidad::where('estado', 'abierta')
            ->where('plazas_disponibles', '>', 0)
            ->whereDoesntHave('inscripciones', fn ($q) => $q
                ->where('usuario_id', $ana->id)->where('estado', 'activa'))
            ->firstOrFail();

        $antes = $oportunidad->plazas_disponibles;

        $this->withToken($this->tokenDe('ana@example.com'))
            ->postJson('/api/inscripciones', ['oportunidad_id' => $oportunidad->id])
            ->assertStatus(201);

        $this->assertSame($antes - 1, $oportunidad->fresh()->plazas_disponibles);
    }

    /** P08: inscripcion duplicada -> 409. */
    public function test_inscripcion_duplicada_devuelve_409(): void
    {
        $this->seed();
        $ana   = User::where('email', 'ana@example.com')->firstOrFail();
        $token = $this->tokenDe('ana@example.com');

        $oportunidad = Oportunidad::where('estado', 'abierta')
            ->where('plazas_disponibles', '>', 1)
            ->whereDoesntHave('inscripciones', fn ($q) => $q
                ->where('usuario_id', $ana->id)->where('estado', 'activa'))
            ->firstOrFail();

        $this->withToken($token)->postJson('/api/inscripciones', ['oportunidad_id' => $oportunidad->id])
            ->assertStatus(201);

        $this->withToken($token)->postJson('/api/inscripciones', ['oportunidad_id' => $oportunidad->id])
            ->assertStatus(409);

        $this->assertSame(1, Inscripcion::where('usuario_id', $ana->id)
            ->where('oportunidad_id', $oportunidad->id)
            ->where('estado', 'activa')->count());
    }

    /** P08: sin plazas -> 409 y nada cambia. */
    public function test_sin_plazas_devuelve_409(): void
    {
        $this->seed();

        $llena = Oportunidad::where('plazas_disponibles', 0)
            ->where('estado', 'abierta')->firstOrFail();

        $this->withToken($this->tokenDe('ana@example.com'))
            ->postJson('/api/inscripciones', ['oportunidad_id' => $llena->id])
            ->assertStatus(409);

        $this->assertSame(0, $llena->fresh()->plazas_disponibles);
    }

    /** P12: entrada invalida -> 422 sin efectos. */
    public function test_entrada_invalida_devuelve_422(): void
    {
        $this->seed();
        $token = $this->tokenDe('ana@example.com');
        $antes = Inscripcion::count();

        $this->withToken($token)->postJson('/api/inscripciones', [])->assertStatus(422);
        $this->withToken($token)->postJson('/api/inscripciones', ['oportunidad_id' => 99999])->assertStatus(422);

        $this->assertSame($antes, Inscripcion::count());
    }

    /** P09: solo se ven las inscripciones propias. */
    public function test_solo_se_ven_las_propias(): void
    {
        $this->seed();
        $bruno = User::where('email', 'bruno@example.com')->firstOrFail();

        $respuesta = $this->withToken($this->tokenDe('bruno@example.com'))
            ->getJson('/api/inscripciones')->assertStatus(200);

        $ids = array_column($respuesta->json('data'), 'id');
        $suyas = Inscripcion::where('usuario_id', $bruno->id)->pluck('id')->all();

        sort($ids);
        sort($suyas);

        $this->assertSame($suyas, $ids);
    }

    /** P09: no se cancela una inscripcion ajena. */
    public function test_no_se_cancela_una_ajena(): void
    {
        $this->seed();

        $ajena = Inscripcion::whereHas('usuario', fn ($q) => $q->where('email', 'ana@example.com'))
            ->where('estado', 'activa')->firstOrFail();

        $this->withToken($this->tokenDe('bruno@example.com'))
            ->patchJson("/api/inscripciones/{$ajena->id}/cancelar")
            ->assertStatus(404);

        $this->assertSame('activa', $ajena->fresh()->estado);
    }

    /** P09: cancelar dos veces no devuelve la plaza por duplicado. */
    public function test_cancelar_dos_veces_no_duplica_plazas(): void
    {
        $this->seed();

        $inscripcion = Inscripcion::whereHas('usuario', fn ($q) => $q->where('email', 'ana@example.com'))
            ->where('estado', 'activa')->firstOrFail();

        $oportunidad = $inscripcion->oportunidad;
        $antes       = $oportunidad->plazas_disponibles;
        $token       = $this->tokenDe('ana@example.com');

        $this->withToken($token)->patchJson("/api/inscripciones/{$inscripcion->id}/cancelar")
            ->assertStatus(200);

        $this->assertSame($antes + 1, $oportunidad->fresh()->plazas_disponibles);

        $this->withToken($token)->patchJson("/api/inscripciones/{$inscripcion->id}/cancelar")
            ->assertStatus(409);

        $this->assertSame($antes + 1, $oportunidad->fresh()->plazas_disponibles);
    }
}
