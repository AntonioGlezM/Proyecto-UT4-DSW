
# UT4 · Proyectos de investigación · DSW

Antonio González Martel — 2.º DAW A — CIFP Villa de Agüimes — curso 2026/2027

Tres proyectos de investigación sobre comunicación entre APIs REST en Laravel.
Diez aplicaciones independientes, cada una con su puerto y su base de datos
cuando la necesita. Ninguna accede a la base de datos de otra: toda la
comunicación es HTTP real con el cliente de Laravel.

## Qué hay en esta entrega

| Archivo | Contenido |
|---|---|
| `documentación_ut4.pdf` | Memoria de investigación de los tres proyectos. |
| `presentación_ut4.pdf` | Presentación en tres bloques, autoexplicativa. |
| `codigo_ut4.zip` | Las diez aplicaciones Laravel. |
| `README.md` | Este archivo. |

Dentro de `codigo_ut4.zip`:

```
P1_BiblioConecta/     api-integradora  api-biblioteca  api-agenda
P2_MovilidadConecta/  api-integradora  api-gateway  api-rutas  api-paradas  api-incidencias
P3_jwtVoluntariado/   api-integradora  api-voluntariado
```

Cada proyecto tiene su propio `README.md` con el detalle de sus endpoints, su
configuración y sus decisiones de diseño. Este archivo es el índice general.

## Los tres proyectos

### P1 BiblioConecta — tokens personales Sanctum

Una aplicación integradora delega la autenticación en el servicio de Biblioteca
y usa su token para consultar recursos privados. La Agenda Cultural es pública
y **nunca recibe el token**: queda fuera de la frontera de confianza.

| Aplicación | Puerto | Base de datos |
|---|---|---|
| `api-integradora` | 8000 | ninguna |
| `api-biblioteca` | 8001 | `biblioteca` |
| `api-agenda` | 8002 | `agenda` |

### P2 MovilidadConecta — pasarela propia en Laravel

Cinco aplicaciones. Una integradora que sólo conoce la pasarela, una pasarela
escrita en Laravel que enruta, limita y registra, y tres servicios autónomos
con sus bases independientes.

| Aplicación | Puerto | Base de datos |
|---|---|---|
| `api-integradora` | 8000 | ninguna |
| `api-gateway` | 8001 | ninguna |
| `api-rutas` | 8002 | `mov_rutas` |
| `api-paradas` | 8003 | `mov_paradas` |
| `api-incidencias` | 8004 | `mov_incidencias` |

### P3 jwtVoluntariado — tokens JWT firmados

Dos aplicaciones. El servicio de Voluntariado emite y verifica JWT con
`firebase/php-jwt`; la integradora reenvía el token sin persistirlo y **no
tiene la clave de firma**.

| Aplicación | Puerto | Base de datos |
|---|---|---|
| `api-integradora` | 8000 | ninguna |
| `api-voluntariado` | 8001 | `voluntariado` |

## Requisitos

- PHP 8.3 o superior, con las extensiones `pdo_mysql`, `pdo_sqlite`, `mbstring`,
  `xml`, `curl` y `zip`
- Composer 2
- MariaDB o MySQL

Probado sobre Ubuntu en VirtualBox con PHP 8.3.37.

## Instalación

El código se entrega **sin `vendor/` y sin `.env`**, como pide la guía. En cada
una de las diez aplicaciones:

```
composer install
cp .env.example .env
php artisan key:generate
```

Después, la configuración propia de cada aplicación. Las variables están
documentadas en el `.env.example` de cada una y explicadas en el README de su
proyecto. En resumen:

- Los servicios con base de datos necesitan `DB_DATABASE`, `DB_USERNAME` y
  `DB_PASSWORD`.
- Las integradoras y la pasarela no tienen base de datos: les basta
  `DB_CONNECTION=sqlite`, `SESSION_DRIVER=file` y `CACHE_STORE=file`.
- La pasarela de P2 necesita `RUTAS_URL`, `PARADAS_URL` e `INCIDENCIAS_URL`.
- Las integradoras necesitan la URL del servicio al que delegan.
- **Conviene dejar `APP_DEBUG=false`** en las diez: con `true`, Laravel
  devuelve trazas internas en los errores.

### Generación de claves

Las diez aplicaciones necesitan `php artisan key:generate`.

`P3_jwtVoluntariado/api-voluntariado` necesita además una clave de firma para
los JWT, que **no viene en el `.env.example`** porque es un secreto. Se genera
así:

```
php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
```

y el valor va en `JWT_SECRET`. Esa clave vive sólo en ese servicio: la
integradora de P3 no la tiene y no puede verificar ningún token.

### Bases de datos y datos de prueba

```
mariadb -u USUARIO -p -e "CREATE DATABASE IF NOT EXISTS biblioteca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

Una por cada servicio que la necesite: `biblioteca`, `agenda`, `mov_rutas`,
`mov_paradas`, `mov_incidencias` y `voluntariado`.

Después, en cada servicio con base de datos:

```
php artisan config:clear
php artisan migrate --seed
```

Todos los datos son ficticios. La contraseña de todos los usuarios de prueba,
en P1 y en P3, es `Password123!`

| Proyecto | Datos sembrados |
|---|---|
| P1 | 3 usuarios, 8 libros (uno agotado), 4 reservas, 6 actividades |
| P2 | 5 rutas en 3 zonas, 8 paradas (dos compartidas), 6 incidencias |
| P3 | 3 usuarios (una gestora), 6 oportunidades (una sin plazas), 4 inscripciones |

## Arranque

**Los tres proyectos comparten el rango de puertos 8000–8004, así que se
ejecutan de uno en uno.** Para levantar dos a la vez basta con arrancar uno en
otro rango y ajustar las URL de su configuración.

Una terminal por aplicación. En P2, los tres servicios antes que la pasarela,
porque la pasarela los sondea:

```
# P1
cd P1_BiblioConecta/api-biblioteca  && php artisan serve --port=8001
cd P1_BiblioConecta/api-agenda      && php artisan serve --port=8002
cd P1_BiblioConecta/api-integradora && php artisan serve --port=8000

# P2
cd P2_MovilidadConecta/api-rutas       && php artisan serve --port=8002
cd P2_MovilidadConecta/api-paradas     && php artisan serve --port=8003
cd P2_MovilidadConecta/api-incidencias && php artisan serve --port=8004
cd P2_MovilidadConecta/api-gateway     && php artisan serve --port=8001
cd P2_MovilidadConecta/api-integradora && php artisan serve --port=8000

# P3
cd P3_jwtVoluntariado/api-voluntariado && php artisan serve --port=8001
cd P3_jwtVoluntariado/api-integradora  && php artisan serve --port=8000
```

## Pruebas automatizadas

En cada aplicación:

```
php artisan test
```

| Proyecto | Propias | Total con las de ejemplo |
|---|---|---|
| P1 | 26 | 32 |
| P2 | 40 | 50 |
| P3 | 43 | 47 |
| **Total** | **109** | **129** |

Las pruebas corren contra SQLite en memoria, no contra las bases de MariaDB.
Es lo que viene configurado en `phpunit.xml` y es deliberado: usan
`RefreshDatabase`, que borra y vuelve a migrar antes de cada caso, y contra la
base real se llevarían por delante los datos sembrados.

Cada proyecto incluye pruebas de fallo de dependencia: cuatro en P1, cinco en
P2 y tres en P3.

## Comprobación manual

Cada proyecto trae en `coleccion/` una colección HTTP importable en Postman y
scripts que ejecutan las pruebas del enunciado comparando lo esperado con lo
obtenido.

```
cd P1_BiblioConecta/coleccion && bash pruebas_p1.sh         # P01-P10
cd P1_BiblioConecta/coleccion && bash pruebas_p1_fallos.sh  # P11-P13

cd P2_MovilidadConecta/coleccion && bash pruebas_p2.sh         # P01-P07, P11, P12
cd P2_MovilidadConecta/coleccion && bash pruebas_p2_fallos.sh  # P08-P10

cd P3_jwtVoluntariado/coleccion && bash pruebas_p3.sh         # P01-P12
cd P3_jwtVoluntariado/coleccion && bash pruebas_p3_fallos.sh  # P13
```

Los scripts de `_fallos` van parando para que se detengan servicios a mano.
Los tokens salen truncados en la salida.

### Experimentos

```
cd P2_MovilidadConecta/api-integradora
php artisan experimento:pool --ruta=1 --repeticiones=5
```

Compara el detalle de ruta en modo secuencial y con `Http::pool()`, con sus
medianas. Para ver el contraste, repetirlo arrancando la pasarela y los
backends con varios trabajadores:

```
PHP_CLI_SERVER_WORKERS=4 php artisan serve --port=8001
```

```
cd P3_jwtVoluntariado/api-voluntariado
php artisan jwt:ensayo
```

Genera ocho tokens de ensayo —válido, caducado, con la firma alterada, con
`alg: none`, con emisor ajeno, con audiencia ajena, con `sub` inexistente y sin
`exp`— para los experimentos de validación. Por pantalla muestra sólo las
claims y el token truncado; los tokens completos se escriben en
`/tmp/jwt_ensayo.sh`, fuera del repositorio.

## Qué no va en la entrega

No se incluyen `vendor/`, `node_modules/`, ningún `.env` real, claves privadas,
tokens completos ni datos personales reales. Los `.env.example` llevan las
claves sin valor.

## Repositorio

`github.com/AntonioGlezM/Proyecto-UT4-DSW`