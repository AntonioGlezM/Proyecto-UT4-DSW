<?php

namespace App\Services;

class BibliotecaCliente extends ClienteHttp
{
    public function __construct()
    {
        parent::__construct(
            (string) config('servicios.biblioteca.url'),
            (int) config('servicios.biblioteca.timeout'),
            'Biblioteca',
        );
    }

    public function login(string $email, string $password): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion()->post('/api/login', [
            'email'    => $email,
            'password' => $password,
        ]));
    }

    public function me(string $token): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion($token)->get('/api/me'));
    }

    public function logout(string $token): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion($token)->post('/api/logout'));
    }

    public function catalogo(array $filtros): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion()->get('/api/libros', $filtros));
    }

    public function reservas(string $token): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion($token)->get('/api/reservas'));
    }

    public function crearReserva(string $token, int $libroId): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion($token)->post('/api/reservas', [
            'libro_id' => $libroId,
        ]));
    }

    public function cancelarReserva(string $token, int $id): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion($token)->patch("/api/reservas/{$id}/cancelar"));
    }
}
