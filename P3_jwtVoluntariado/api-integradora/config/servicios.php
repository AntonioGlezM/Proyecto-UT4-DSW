<?php

return [

    /*
    |---------------------------------------------------------------------
    | La integradora NO tiene la clave de firma
    |---------------------------------------------------------------------
    | Aqui no hay JWT_SECRET ni nada parecido. La integradora recibe el
    | token del cliente y lo reenvia: quien lo emitio y quien lo verifica
    | es el servicio de Voluntariado.
    */

    'voluntariado' => [
        'url'     => env('VOLUNTARIADO_URL', 'http://127.0.0.1:8001'),
        'timeout' => (int) env('VOLUNTARIADO_TIMEOUT', 5),
    ],
];
