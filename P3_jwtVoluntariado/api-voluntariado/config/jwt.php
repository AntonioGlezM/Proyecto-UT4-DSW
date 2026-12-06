<?php

return [

    /*
    |---------------------------------------------------------------------
    | Firma
    |---------------------------------------------------------------------
    | La clave vive SOLO en este servicio, que es el que emite y el que
    | verifica. La integradora nunca la ve: se limita a reenviar el token.
    */

    'clave' => env('JWT_SECRET'),

    // Lista blanca de algoritmos. Un token que diga venir con otro, "none"
    // incluido, se rechaza antes de mirar su contenido (RFC 8725).
    'algoritmo'            => env('JWT_ALGORITMO', 'HS256'),
    'algoritmos_admitidos' => ['HS256'],

    // Duracion del token, en minutos. Se documenta en la respuesta del login.
    'ttl_minutos' => (int) env('JWT_TTL_MINUTOS', 60),

    // Tolerancia para desfases de reloj entre maquinas, en segundos.
    'margen_segundos' => (int) env('JWT_MARGEN_SEGUNDOS', 5),

    'emisor'       => env('JWT_EMISOR', 'api-voluntariado'),
    'destinatario' => env('JWT_DESTINATARIO', 'jwtvoluntariado-clientes'),
];
