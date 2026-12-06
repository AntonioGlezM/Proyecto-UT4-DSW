<?php

return [

    /*
    |---------------------------------------------------------------------
    | La integradora SOLO conoce la pasarela
    |---------------------------------------------------------------------
    | Aqui no hay ninguna URL de Rutas, Paradas ni Incidencias. Si la
    | pasarela cae, no existe camino alternativo: es el punto unico de
    | fallo que el enunciado pide estudiar.
    */

    'gateway' => [
        'url'     => env('GATEWAY_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('GATEWAY_TIMEOUT', 5),
    ],
];
