# P3 jwtVoluntariado

Gestión de oportunidades e inscripciones de voluntariado con autenticación
mediante JWT firmados entre dos aplicaciones Laravel.

## Aplicaciones

| Aplicación | Puerto | Base de datos | Responsabilidad |
|---|---|---|---|
| `api-integradora` | 8000 | ninguna | Delega el login, reenvía el Bearer, consulta actividades, perfil e inscripciones. |
| `api-voluntariado` | 8001 | `voluntariado` | Identidad, firma y validación JWT, autorización y persistencia. |

**La clave de firma vive sólo en `api-voluntariado`.** La integradora no la
tiene y no podría verificar un token aunque quisiera: lo reenvía y acepta el
veredicto del servicio emisor.

## Biblioteca JWT

`firebase/php-jwt` ^6.10. Es la implementación de referencia en PHP, está
mantenida y es compatible con Laravel vía Composer. No se implementa
criptografía propia.

```
cd api-voluntariado
composer require firebase/php-jwt
composer show firebase/php-jwt | head -3
```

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

En `api-voluntariado`, además:

```
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

El valor que salga va en `JWT_SECRET`. Después:

```
php artisan migrate --seed
```

Datos sembrados: 3 usuarios (Carla es gestora), 6 oportunidades (una sin
plazas, una cerrada) y 4 inscripciones. Contraseña de todos: `Password123!`

## Arranque

```
cd api-voluntariado && php artisan serve --port=8001
cd api-integradora  && php artisan serve --port=8000
```

## Endpoints

### Servicio de Voluntariado

| Método y ruta | Acceso y operación |
|---|---|
| `POST /api/auth/login` | Público; emite JWT con credenciales válidas. |
| `GET /api/oportunidades` | Público; filtros `estado`, `fecha`, `fecha_desde`, `fecha_hasta`. |
| `GET /api/oportunidades/{id}` | Público; detalle. |
| `GET /api/me` | JWT; identidad y claims del token. |
| `GET /api/inscripciones` | JWT; sólo las propias. |
| `POST /api/inscripciones` | JWT; `oportunidad_id`. |
| `PATCH /api/inscripciones/{id}/cancelar` | JWT; sólo la propia. |
| `POST /api/oportunidades` | JWT; sólo gestor. |

### Integradora

| Método y ruta | Operación |
|---|---|
| `POST /api/login` | Delega el login. |
| `GET /api/actividades` · `GET /api/actividades/{id}` | Consulta pública y filtros. |
| `GET /api/mi-perfil` · `GET /api/mis-actividades` | Consulta privada. |
| `POST /api/inscripciones` · `PATCH /api/inscripciones/{id}/cancelar` | Escritura propia. |
| `POST /api/actividades` | Creación; el servicio comprueba el rol. |

## Cómo se valida el token

En `app/Services/ServicioJwt.php`:

1. Se lee el `alg` de la cabecera y se comprueba contra una **lista blanca**
   (`HS256`). Un token con `alg: none` o con otro algoritmo se rechaza antes
   de mirar nada más — es el ataque descrito en la RFC 8725.
2. `JWT::decode` verifica **criptográficamente** la firma, y de paso `exp` y
   `nbf` si está presente, con la tolerancia de `JWT_MARGEN_SEGUNDOS`.
3. Se exige la presencia de `iss`, `aud`, `sub`, `iat` y `exp`, y que `iat` y
   `exp` sean numéricos.
4. Se comprueba que `iss` es el emisor configurado y que `aud` contiene al
   destinatario configurado. `aud` admite texto o lista, según la RFC 7519.
5. Se comprueba que el `sub` corresponde a un usuario que **todavía existe**.

**Decodificar no es verificar.** El contenido de un JWT va en base64, no
cifrado: cualquiera puede leerlo. Lo que lo hace fiable es la firma. Hay una
prueba dedicada a esto, `test_decodificar_no_es_verificar`.

Un token rechazado siempre devuelve el mismo 401 genérico. El motivo concreto
queda en el registro del servidor, no en la respuesta: detallar por qué falla
un token ayuda a quien lo está fabricando.

## Autorización por rol

El rol se lee del usuario de la base de datos, nunca del cuerpo de la petición
ni de una claim del token. Hay pruebas que lo demuestran para los dos casos:
`test_el_rol_del_cuerpo_se_ignora` y `test_una_claim_de_rol_en_el_token_se_ignora`.

## Errores

| Situación | Estado |
|---|---|
| Sin autenticación válida | 401 |
| Rol no permitido | 403 |
| Recurso ajeno | 404 (política documentada: no se confirma que exista) |
| Datos inválidos | 422 |
| Duplicado o sin plazas | 409 |
| Servicio caído | 503 |
| Tiempo agotado | 504 |
| Respuesta inesperada | 502 |

## Caducidad y revocación

Los tokens caducan a los `JWT_TTL_MINUTOS` (60 por defecto) y la duración se
documenta en la respuesta del login (`expires_in`).

**No hay revocación anticipada, y es una decisión, no un olvido.** Un JWT
firmado es autocontenido: el servicio lo valida con la clave, sin consultar
ninguna tabla. Borrar el token en el cliente no invalida una copia que alguien
hubiera guardado antes. Para revocar de verdad haría falta una lista de
revocación consultada en cada petición —lo que devuelve el estado al servidor
y elimina buena parte de la ventaja del JWT— o tokens de vida muy corta con
refresco. El enunciado pide investigarlo, no implementarlo.

## Pruebas

```
php artisan test
```

43 pruebas: 30 en el servicio y 13 en la integradora. Tres son de fallo de
dependencia (caída, tiempo agotado y respuesta inesperada).

## Tokens de ensayo

```
cd api-voluntariado
php artisan jwt:ensayo
```

Genera ocho tokens en un entorno controlado: válido, caducado, con la firma
alterada, con `alg: none`, con emisor ajeno, con audiencia ajena, con un `sub`
inexistente y sin `exp`. Por pantalla sólo muestra las claims y el token
truncado; los tokens completos se escriben en `/tmp/jwt_ensayo.sh`, fuera del
repositorio.

## Colección y scripts

- `coleccion/P3_jwtVoluntariado.postman_collection.json`
- `coleccion/pruebas_p3.sh` — P01 a P12.
- `coleccion/pruebas_p3_fallos.sh` — P13.

P14, la comparación conceptual entre Sanctum y JWT, se desarrolla en la memoria.
