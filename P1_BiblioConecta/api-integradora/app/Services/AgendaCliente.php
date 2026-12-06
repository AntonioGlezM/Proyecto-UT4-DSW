<?php

namespace App\Services;

class AgendaCliente extends ClienteHttp
{
    public function __construct()
    {
        parent::__construct(
            (string) config('servicios.agenda.url'),
            (int) config('servicios.agenda.timeout'),
            'Agenda',
        );
    }

    // Ningun metodo recibe token: Agenda es publica y queda
    // fuera de la frontera de confianza de Biblioteca.

    public function actividades(array $filtros = []): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion()->get('/api/actividades', $filtros));
    }

    public function actividad(int $id): RespuestaServicio
    {
        return $this->ejecutar(fn () => $this->peticion()->get("/api/actividades/{$id}"));
    }
}
