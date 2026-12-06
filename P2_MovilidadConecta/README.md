# P2 MovilidadConecta

API Gateway propia en Laravel que centraliza el acceso a tres servicios de
movilidad urbana accesible, con una aplicación integradora que combina sus
datos sin conocer ninguno de ellos.

## Aplicaciones

| Aplicación | Puerto | Base de datos | Responsabilidad |
|---|---|---|---|
| `api-integradora` | 8000 | ninguna | Combina datos, filtros y detalle de ruta. Solo conoce la Gateway. |
| `api-gateway` | 8001 | ninguna | Enruta, reenvía, controla errores, limita peticiones y registra trazabilidad. |
| `api-rutas` | 8002 | `mov_rutas` | 5 rutas en 3 zonas. |
| `api-paradas` | 8003 | `mov_paradas` | 8 paradas, dos compartidas entre rutas. |
| `api-incidencias` | 8004 | `mov_incidencias` | 6 incidencias, 4 activas y 2 resueltas. |

Las tres bases son independientes. La relación entre servicios se hace con
identificadores pactados en los seeders (`ruta_id`, `rutas_asociadas`), nunca
con claves foráneas entre bases distintas.

## Requisitos

- PHP 8.3 o superior, con `pdo_mysql` y `pdo_sqlite`
- Composer 2
- MariaDB o MySQL

## Instalación

```
composer install
cp .env.example .env
php artisan key:generate
```

En los tres backends, además:

```
php artisan migrate --seed
```

La Gateway y la integradora no tienen base de datos propia: en su `.env` basta
`DB_CONNECTION=sqlite`, `SESSION_DRIVER=file` y `CACHE_STORE=file`.

Las variables específicas de cada aplicación están en su `.env.example`.

## Arranque

Una terminal por aplicación:

```
cd api-rutas        && php artisan serve --port=8002
cd api-paradas      && php artisan serve --port=8003
cd api-incidencias  && php artisan serve --port=8004
cd api-gateway      && php artisan serve --port=8001
cd api-integradora  && php artisan serve --port=8000
```

## Endpoints

### Backends y sus equivalentes en la Gateway

| Método y ruta | Operación |
|---|---|
| `GET /api/rutas` | Listado; filtros `zona`, `accesible`. |
| `GET /api/rutas/{id}` | Detalle. |
| `GET /api/paradas` | Listado; filtros `zona`, `ruta_id`. |
| `GET /api/paradas/{id}` | Detalle. |
| `GET /api/incidencias` | Listado; filtros `estado`, `ruta_id`. |
| `GET /api/incidencias/{id}` | Detalle. |
| `POST /api/incidencias` | Crear con `ruta_id`, `descripcion`, `estado`, `fecha`. |
| `PATCH /api/incidencias/{id}` | Modificar `estado` o `descripcion`. |

### Solo en la Gateway

| Método y ruta | Operación |
|---|---|
| `GET /api/health` | Estado propio, sin consultar a nadie. |
| `GET /api/servicios/estado` | Sondeo real de cada backend registrado. |

### Integradora

| Método y ruta | Operación |
|---|---|
| `GET /api/movilidad` | Datos de los tres servicios; filtro `zona`. |
| `GET /api/rutas/{id}/detalle` | Ruta, paradas e incidencias asociadas. Con `?concurrente=1` usa `Http::pool()`. |
| `GET /api/incidencias-activas` | Incidencias activas. |
| `POST /api/incidencias` | Valida que la ruta existe y delega la creación. |
| `PATCH /api/incidencias/{id}` | Delega la actualización. |

## Cómo funciona la Gateway

El registro de destinos está en `api-gateway/config/destinos.php`. Para cada
recurso declara el servicio al que pertenece, los métodos permitidos sobre la
colección y sobre el elemento, y los filtros que pueden viajar.

- El cliente solo puede nombrar un recurso en minúsculas y un identificador
  numérico. Las restricciones de la ruta impiden que llegue una URL, un
  esquema o un host.
- Un recurso no registrado da **404** y un método no registrado da **405**, y
  en ninguno de los dos casos sale una petición hacia el backend.
- Solo viajan los filtros declarados. Cualquier otro parámetro se descarta.
- No se copian las cabeceras del cliente. Solo se envían `Accept`,
  `Content-Type` cuando hay cuerpo, y el identificador de correlación.
- No se siguen redirecciones.
- Los estados 200, 201, 204, 400, 404, 405, 409 y 422 se trasladan tal cual.
  Cualquier otro, o un cuerpo que no sea JSON, se traduce a **502**.
- Una caída da **503** y un tiempo agotado **504**.
- Nunca se devuelven trazas internas, ni con `APP_DEBUG` activo.

## Trazabilidad

Cada petición lleva un `X-Correlation-Id`. La integradora genera uno y lo envía
a la Gateway; la Gateway lo acepta si tiene forma inocua y lo reenvía al
backend, además de devolverlo en la respuesta.

Los registros salen en `storage/logs/laravel.log` de cada aplicación:

```
[gateway]     pasarela  correlacion, servicio, metodo, destino, duracion_ms, estado, error
[integradora] integradora  correlacion, destino, recurso, duracion_ms, estado, error
```

Ninguno de los dos registra cuerpos, cabeceras del cliente ni secretos.

## Límite de peticiones

Configurable con `GATEWAY_RATE_LIMIT` y `GATEWAY_RATE_MINUTES`. Por defecto, 60
peticiones por minuto y por IP sobre las rutas de reenvío. Al superarlo, la
Gateway responde **429** en JSON. `/api/health` y `/api/servicios/estado`
quedan fuera del límite.

## Pruebas

```
php artisan test
```

39 pruebas en total: 4 en Rutas, 4 en Paradas, 5 en Incidencias, 15 en la
Gateway y 11 en la integradora. Entre ellas hay cinco de fallo de dependencia
(caída, tiempo agotado y respuesta inesperada).

## Experimento de concurrencia

```
cd api-integradora
php artisan experimento:pool --ruta=1 --repeticiones=5
```

Compara el detalle de ruta en modo secuencial y con `Http::pool()`, con cinco
mediciones por modo y sus medianas.

`php artisan serve` usa el servidor embebido de PHP, que atiende las peticiones
de una en una: con un solo trabajador la versión concurrente no puede solapar
nada. Para contrastarlo, los backends se pueden arrancar con varios:

```
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=8002
```

## Colección y scripts de prueba

- `coleccion/P2_MovilidadConecta.postman_collection.json` — colección importable.
- `coleccion/pruebas_p2.sh` — P01 a P07, P11 y P12.
- `coleccion/pruebas_p2_fallos.sh` — P08, P09 y P10.
