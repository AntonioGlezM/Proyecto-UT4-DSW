<?php

return [

    /*
    |---------------------------------------------------------------------
    | Registro de destinos
    |---------------------------------------------------------------------
    | La pasarela SOLO enruta lo que aparece aqui. El cliente nunca indica
    | una URL, un esquema ni un host: solo un nombre de recurso y un id
    | numerico. Todo lo demas se rechaza antes de salir ninguna peticion.
    */

    'recursos' => [
        'rutas' => [
            'servicio' => 'rutas',
            'metodos'  => [
                'coleccion' => ['GET'],
                'elemento'  => ['GET'],
            ],
            'filtros' => ['zona', 'accesible'],
        ],

        'paradas' => [
            'servicio' => 'paradas',
            'metodos'  => [
                'coleccion' => ['GET'],
                'elemento'  => ['GET'],
            ],
            'filtros' => ['zona', 'ruta_id'],
        ],

        'incidencias' => [
            'servicio' => 'incidencias',
            'metodos'  => [
                'coleccion' => ['GET', 'POST'],
                'elemento'  => ['GET', 'PATCH'],
            ],
            'filtros' => ['estado', 'ruta_id'],
        ],
    ],

    'servicios' => [
        'rutas' => [
            'url'     => env('RUTAS_URL', 'http://127.0.0.1:8002'),
            'timeout' => (int) env('RUTAS_TIMEOUT', 5),
        ],
        'paradas' => [
            'url'     => env('PARADAS_URL', 'http://127.0.0.1:8003'),
            'timeout' => (int) env('PARADAS_TIMEOUT', 5),
        ],
        'incidencias' => [
            'url'     => env('INCIDENCIAS_URL', 'http://127.0.0.1:8004'),
            'timeout' => (int) env('INCIDENCIAS_TIMEOUT', 5),
        ],
    ],

    // Estados del backend que la pasarela traslada tal cual. Cualquier otro
    // se traduce a 502: respuesta inesperada del destino.
    'estados_trasladables' => [200, 201, 204, 400, 404, 405, 409, 422],

    'limite' => [
        'peticiones' => (int) env('GATEWAY_RATE_LIMIT', 60),
        'minutos'    => (int) env('GATEWAY_RATE_MINUTES', 1),
    ],

    // Tiempo corto para /api/servicios/estado: es un sondeo, no una consulta.
    'sondeo_timeout' => (int) env('GATEWAY_SONDEO_TIMEOUT', 2),
];
