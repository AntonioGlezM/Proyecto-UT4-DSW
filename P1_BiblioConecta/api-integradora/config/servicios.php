<?php

/**
 * Destinos externos de la integradora. Solo URL base y timeout:
 * nada de credenciales, que viajan en el token del cliente.
 */
return [
    'biblioteca' => [
        'url'     => env('BIBLIOTECA_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('BIBLIOTECA_TIMEOUT', 5),
    ],
    'agenda' => [
        'url'     => env('AGENDA_URL', 'http://127.0.0.1:8002'),
        'timeout' => (int) env('AGENDA_TIMEOUT', 5),
    ],
];
