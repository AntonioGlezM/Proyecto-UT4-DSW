# P1 · BiblioConecta

Integración de bibliotecas y agenda cultural con autenticación mediante tokens
personales de Laravel Sanctum.

## Arquitectura

```
Cliente HTTP → api-integradora (8000)
                 ├─ api-biblioteca + Sanctum (8001) → BD propia
                 └─ api-agenda (8002)               → BD propia
```

| Aplicación | Puerto | Base de datos | Responsabilidad |
|---|---|---|---|
| api-integradora | 8000 | — | Login delegado, catálogo, agenda, panel, reservas, logout |
| api-biblioteca | 8001 | `biblioteca` | Identidad, tokens Sanctum, catálogo, reservas |
| api-agenda | 8002 | `agenda` | Actividades públicas |

La integradora **no tiene base de datos** y **no almacena el token**: lo recibe del
cliente y lo reenvía a Biblioteca, que es quien lo emitió y quien decide.
Agenda **nunca recibe el token**: está fuera de la frontera de confianza.

## Requisitos

- PHP 8.3 o superior
- Composer 2
- MariaDB o MySQL
- Extensiones PHP: `mbstring`, `xml`, `curl`, `zip`, `pdo_mysql`, `sqlite3` (para los tests)

## Instalación

### 1 · Crear las tres aplicaciones

```
cd ~/UT4/P1_BiblioConecta
laravel new api-biblioteca
laravel new api-agenda
laravel new api-integradora
```

En las tres: starter kit **None**, base de datos **MySQL**, migraciones **No**.

### 2 · Copiar los archivos de este paquete

Descomprime el ZIP y copia el contenido de cada carpeta sobre su aplicación,
respetando las rutas.

### 3 · Sanctum en api-biblioteca

```
cd api-biblioteca
composer require laravel/sanctum
php artisan install:api
```

`install:api` publica la migración de `personal_access_tokens` y crea
`routes/api.php`. Si pregunta si quiere ejecutar las migraciones, responde **No**.

### 4 · Rutas de API en las otras dos

```
cd ../api-agenda && php artisan install:api
cd ../api-integradora && php artisan install:api
```

### 5 · Bases de datos

```
mariadb -u antonio -p -e "CREATE DATABASE IF NOT EXISTS biblioteca CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
mariadb -u antonio -p -e "CREATE DATABASE IF NOT EXISTS agenda CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
```

### 6 · Configuración

En `api-biblioteca/.env`:

```
DB_CONNECTION=mysql
DB_DATABASE=biblioteca
DB_USERNAME=antonio
DB_PASSWORD=tu_clave
SESSION_DRIVER=file
CACHE_STORE=file
```

En `api-agenda/.env`: lo mismo con `DB_DATABASE=agenda`.

En `api-integradora/.env` **no hace falta base de datos**, pero sí los destinos:

```
DB_CONNECTION=sqlite
SESSION_DRIVER=file
CACHE_STORE=file

BIBLIOTECA_URL=http://127.0.0.1:8001
BIBLIOTECA_TIMEOUT=5
AGENDA_URL=http://127.0.0.1:8002
AGENDA_TIMEOUT=5
```

Después, en cada una:

```
php artisan config:clear
```

### 7 · Migraciones y datos de prueba

```
cd api-biblioteca && php artisan migrate --seed
cd ../api-agenda  && php artisan migrate --seed
```

Datos que deja el seeder:

- **Biblioteca**: 3 usuarios, 8 libros (uno agotado) y 4 reservas de usuarios distintos.
- **Agenda**: 6 actividades con fechas variadas.

Usuarios: `ana@example.com`, `bruno@example.com`, `carla@example.com`.
Contraseña de todos: `Password123!`

### 8 · Arrancar las tres

Cada una en su terminal:

```
cd api-biblioteca  && php artisan serve --port=8001
cd api-agenda      && php artisan serve --port=8002
cd api-integradora && php artisan serve --port=8000
```

## Pruebas automatizadas

```
cd api-biblioteca  && php artisan test
cd api-agenda      && php artisan test
cd api-integradora && php artisan test
```

16 pruebas en total. Las de `api-integradora` incluyen dos de **fallo de dependencia**
(Agenda caída y Biblioteca caída) usando `Http::fake()` con `ConnectionException`,
y una que comprueba que **Agenda no recibe nunca el token**.

## Colección HTTP

`coleccion/P1_BiblioConecta.postman_collection.json`, importable en Thunder Client
o Postman. El login guarda el token en la variable `token` de la colección, así que
las peticiones protegidas funcionan sin copiarlo a mano.

## Política de errores

| Situación | Estado |
|---|---|
| Credenciales inválidas, token ausente, inválido o revocado | 401 |
| Reserva ajena | 404 (se trata como inexistente) |
| Libro agotado o reserva duplicada | 409 |
| Entrada inválida | 422 |
| Dependencia caída | 503 |
| Tiempo de espera agotado | 504 |
| Respuesta no válida de la dependencia | 502 |

Ni los tokens ni las contraseñas aparecen en los registros.
