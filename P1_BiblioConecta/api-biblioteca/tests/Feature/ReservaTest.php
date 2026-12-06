<?php

namespace Tests\Feature;

use App\Models\Libro;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReservaTest extends TestCase
{
    use RefreshDatabase;

    private function tokenDe(string $email): string
    {
        return User::where('email', $email)->first()->createToken('test')->plainTextToken;
    }

    /** P05: reserva valida devuelve 201 y descuenta un ejemplar. */
    public function test_reserva_valida_decrementa_existencias(): void
    {
        $this->seed();
        $token = $this->tokenDe('ana@example.com');

        $libro = Libro::where('ejemplares_disponibles', '>', 0)
            ->whereDoesntHave('reservas', fn ($q) => $q->where('estado', 'activa'))
            ->firstOrFail();

        $antes = $libro->ejemplares_disponibles;

        $this->withToken($token)
            ->postJson('/api/reservas', ['libro_id' => $libro->id])
            ->assertStatus(201);

        $this->assertSame($antes - 1, $libro->fresh()->ejemplares_disponibles);
    }

    /** P06: libro agotado devuelve 409 y no cambia los datos. */
    public function test_libro_agotado_devuelve_409(): void
    {
        $this->seed();
        $token = $this->tokenDe('ana@example.com');

        $agotado = Libro::where('ejemplares_disponibles', 0)->firstOrFail();

        $this->withToken($token)
            ->postJson('/api/reservas', ['libro_id' => $agotado->id])
            ->assertStatus(409);

        $this->assertSame(0, $agotado->fresh()->ejemplares_disponibles);
    }

        /** P06: una segunda reserva activa del mismo libro es 409. */
    public function test_reserva_duplicada_devuelve_409(): void
    {
        $this->seed();
        $ana   = User::where('email', 'ana@example.com')->firstOrFail();
        $token = $ana->createToken('test')->plainTextToken;

        // El libro no puede tener ya una reserva activa de Ana: si no,
        // la duplicada seria la primera peticion y no la segunda.
        $libro = Libro::where('ejemplares_disponibles', '>', 1)
            ->whereDoesntHave('reservas', fn ($q) => $q
                ->where('user_id', $ana->id)
                ->where('estado', 'activa'))
            ->firstOrFail();

        $this->withToken($token)->postJson('/api/reservas', ['libro_id' => $libro->id])->assertStatus(201);
        $this->withToken($token)->postJson('/api/reservas', ['libro_id' => $libro->id])->assertStatus(409);

        // La segunda no descuenta: solo se fue un ejemplar.
        $this->assertSame(1, Reserva::where('user_id', $ana->id)
            ->where('libro_id', $libro->id)
            ->where('estado', 'activa')
            ->count());
    }

        /** P07: entrada invalida devuelve 422 sin efectos. */
    public function test_entrada_invalida_devuelve_422(): void
    {
        $this->seed();
        $token = $this->tokenDe('ana@example.com');

        $this->withToken($token)->postJson('/api/reservas', [])->assertStatus(422);
        $this->withToken($token)->postJson('/api/reservas', ['libro_id' => 99999])->assertStatus(422);
    }

    /** P08: no se puede cancelar una reserva ajena. */
    public function test_no_se_cancela_reserva_ajena(): void
    {
        $this->seed();
        $tokenBruno = $this->tokenDe('bruno@example.com');

        $ajena = Reserva::whereHas('user', fn ($q) => $q->where('email', 'ana@example.com'))
            ->where('estado', 'activa')
            ->firstOrFail();

        $this->withToken($tokenBruno)
            ->patchJson("/api/reservas/{$ajena->id}/cancelar")
            ->assertStatus(404);

        $this->assertSame('activa', $ajena->fresh()->estado);
    }

    /** P09: cancelar dos veces no restaura existencias por duplicado. */
    public function test_cancelar_dos_veces_no_duplica_existencias(): void
    {
        $this->seed();
        $token = $this->tokenDe('ana@example.com');

        $reserva = Reserva::whereHas('user', fn ($q) => $q->where('email', 'ana@example.com'))
            ->where('estado', 'activa')
            ->firstOrFail();

        $libro = $reserva->libro;
        $antes = $libro->ejemplares_disponibles;

        $this->withToken($token)->patchJson("/api/reservas/{$reserva->id}/cancelar")->assertStatus(200);
        $this->assertSame($antes + 1, $libro->fresh()->ejemplares_disponibles);

        // La segunda cancelacion no vuelve a sumar.
        $this->withToken($token)->patchJson("/api/reservas/{$reserva->id}/cancelar")->assertStatus(409);
        $this->assertSame($antes + 1, $libro->fresh()->ejemplares_disponibles);
    }

    /** P01: el catalogo es publico y el filtro por categoria funciona. */
    public function test_catalogo_publico_y_filtro(): void
    {
        $this->seed();

        $this->getJson('/api/libros')->assertStatus(200)->assertJsonCount(8, 'data');

        $respuesta = $this->getJson('/api/libros?categoria=ciencia')->assertStatus(200);

        foreach ($respuesta->json('data') as $libro) {
            $this->assertSame('ciencia', $libro['categoria']);
        }
    }
}
