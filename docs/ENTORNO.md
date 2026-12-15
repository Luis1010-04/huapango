# Entorno de trabajo

Versión 0.4 · 14-dic-2026. Pasos, objetivos de `make` y reglas. Los archivos que mandan son el [`Makefile`](../Makefile), [`docker-compose.yml`](../docker-compose.yml) y los dos `.env.example`; si este documento difiere de ellos, hay que corregir este documento.

## 1. Requisitos

### Windows (forma recomendada: WSL2)
1. Windows 10/11 con **WSL2** y una distribución **Ubuntu** (`wsl --install -d Ubuntu`).
2. **Docker Desktop** con backend WSL2 y la integración activada para Ubuntu.
3. **Git** y **`make`**, dentro de Ubuntu (`sudo apt install git make`).
4. Un editor con soporte WSL (VS Code con la extensión WSL, o PhpStorm).

**Regla clave:** clona y trabaja el repositorio **dentro del sistema de archivos de WSL** (por ejemplo `~/proyectos/huapango`), no en `C:\` ni en `/mnt/c/...`. Ahí los volúmenes montados son mucho más rápidos y los permisos coinciden (`make setup` pone tu `APP_UID`/`APP_GID` en `.env`).

**Solución alterna: Git Bash.** Con el repositorio en `C:\`, el perfil `dev` responde en unos 0,1 s gracias al volumen de `vendor/` y a OPcache (§10). Funciona con el `make` nativo de Windows (por ejemplo `winget install ezwinports.make`). Si `docker compose build` falla con `additional privileges requested: --allow=fs.read=...`, la terminal arrancó con la unidad en minúscula (`c:\`, pasa en la terminal de VS Code): entra con `cd "C:/ruta/al/huapango"` (C mayúscula). Es un bug de Compose/buildx con la letra de unidad.

### Linux
Docker Engine con Compose v2 y GNU Make.

No se necesita PHP, Composer ni PostgreSQL en la máquina: todo corre en contenedores.

## 2. Primer arranque
1. Clonar el repositorio (en Windows, dentro de WSL).
2. `make setup`.
3. Comprobar `http://localhost:8080/up` y abrir Swagger UI en `http://localhost:8080/api/documentation`.
4. Opcional: con `SEED_PRINT_CREDENTIALS=true` en `api/.env` (y `APP_ENV=local`), `make fresh` siembra catálogos y 10 usuarios de desarrollo, e imprime usuario, rol, mesa, PIN aleatorio y un token `swagger-dev` para usar en **Authorize**. `make seed SEEDER=DevelopmentSeeder` hace solo la parte de usuarios (sin borrar la base); fuera de esas condiciones se niega.

### Qué hace `make setup`
1. Copia `.env.example` a `.env` (raíz) si no existe, con una `DB_PASSWORD` aleatoria y, en Linux/WSL, tu `APP_UID`/`APP_GID`.
2. Copia `api/.env.example` a `api/.env` si no existe.
3. Construye las imágenes del perfil activo.
4. En el perfil `dev`, instala las dependencias de Composer en el volumen `api-vendor`, no en el `api/vendor` de tu disco (§10).
5. Genera `APP_KEY` en `api/.env` si está vacía.
6. Levanta los servicios y espera a que estén sanos.
7. Ejecuta las migraciones.
8. Genera la especificación OpenAPI (Swagger).

`make setup` **no** ejecuta seeders.

## 3. Servicios de Docker
| Servicio | Perfil | Función | Puerto |
|---|---|---|---|
| `db` | `dev`, `evento` | PostgreSQL 17 (volumen `db-data`) | **No se publica**; se entra con `make psql` |
| `app` | `dev` | PHP-FPM 8.4 con el código montado desde `api/`, `vendor/` en el volumen `api-vendor` (§10) y dependencias de desarrollo | Interno (9000) |
| `app-evento` | `evento` | PHP-FPM 8.4, imagen inmutable sin dependencias de desarrollo (volumen `api-storage`) | Interno (9000) |
| `proxy` | `dev`, `evento` | Nginx sin privilegios | `HTTP_BIND:HTTP_PORT` → 8080 (por defecto `127.0.0.1:8080`) |

El frontend (`web/`) se agregará como el servicio `web` detrás del proxy; hoy está comentado en `docker-compose.yml`. Todos los servicios usan `restart: unless-stopped`, rotación de logs (`json-file`, 5 archivos de 10 MB) y un límite de memoria (`mem_limit`): `db` 1g, `app` 2g (Larastan corre con `--memory-limit=1G` y Composer usa ese contenedor), `app-evento` 1g y `proxy` 128m.

**IP de cada dispositivo.** Los límites de peticiones y la bitácora usan la IP del dispositivo (`request()->ip()`). Nginx la pasa a PHP-FPM en `REMOTE_ADDR` y **reemplaza** los `X-Forwarded-*` que mande el cliente (`docker/nginx/default.conf`); Laravel solo confía en `X-Forwarded-For` y `X-Forwarded-Proto` si la petición viene de la red de Docker (`TRUSTED_PROXIES`). Así nadie puede inventar su IP. Ojo: Docker ve como origen la IP que le entrega el sistema. Desde el propio servidor se ve la puerta de enlace de Docker (`172.30.0.1`), y en Docker Desktop (Windows) las conexiones que llegan de la red local por un puerto publicado pueden verse igual: entonces todas las tabletas compartirían la misma IP y el mismo límite de `/auth/login`. **Hay que medirlo en el equipo del evento** (ver §8).

**Perfiles** (uno a la vez, con `COMPOSE_PROFILES` en `.env` o `make <objetivo> PROFILE=dev|evento`):
- `dev`: código montado, dependencias de desarrollo, `APP_ENV` de `api/.env`, proxy solo en `127.0.0.1`. Swagger UI disponible. Pruebas, lint, análisis y `fresh` solo existen aquí.
- `evento`: imagen inmutable (OPcache sin revalidar), `APP_ENV=production` y `APP_DEBUG=false` forzados por Compose. Swagger UI y su JSON no existen: Compose fija `L5_SWAGGER_ENABLED=false` y `/api/documentation` y `/docs` dan 404.

## 4. Objetivos de `make`
| Objetivo | Para qué |
|---|---|
| `help` | Lista los objetivos y el perfil activo |
| `setup` | Primer arranque completo (ver §2) |
| `up` / `down` / `restart` | Levantar y esperar a que estén sanos (en `dev`, además instala `vendor/` si falta o si cambió `composer.lock`) / bajar (conserva la base) / reiniciar |
| `build` | Construir las imágenes del perfil activo |
| `ps` / `logs` | Estado y registros (`make logs S=<servicio> TAIL=200`) |
| `vendor` | `composer install` en el volumen `api-vendor`, según `composer.lock`. `make up` lo corre solo cuando hace falta. Solo `dev` (§10) |
| `shell` | Shell en el contenedor del API (`app` o `app-evento`, según el perfil) |
| `tinker` | Laravel Tinker |
| `psql` | psql en la base de la aplicación |
| `migrate` | Ejecuta las migraciones pendientes |
| `seed` | Ejecuta seeders (`make seed SEEDER=DevelopmentSeeder` para uno en concreto) |
| `fresh` | Borra y recrea la base con `DatabaseSeeder` (**solo perfil `dev`**): catálogos y, con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`, los usuarios de desarrollo con sus credenciales impresas |
| `desbloquear` | Quita el bloqueo por intentos fallidos de un usuario y lo deja en la bitácora: `make desbloquear USUARIO=<username> QUIEN=<username> MOTIVO="..."`: `QUIEN` es quien lo autoriza (administrador técnico o encargado de evento activo) y el motivo es obligatorio; los dos quedan en la bitácora. El motivo se pasa tal cual, aunque traiga `$` o comillas. Funciona en los dos perfiles |
| `test` | Pest contra PostgreSQL (`make test ARGS="--filter=..."`). Solo `dev` |
| `lint` / `lint-fix` | Revisar o corregir estilo (Pint). Solo `dev` |
| `analyse` | Análisis estático (Larastan, nivel 8). Solo `dev` |
| `docs` | Genera la especificación OpenAPI (Swagger UI en `/api/documentation`) |
| `ci` | Lo mismo que CI: `composer validate` + `lint` + `analyse` + `test` + `composer audit`. Solo `dev` |
| `backup` | Respaldo con `pg_dump` (formato custom) en `backups/huapango-<fecha UTC>.dump` |
| `restore` | `make restore FILE=backups/<archivo>.dump` (pide confirmación, o `CONFIRM=yes`) |
| `clean` | Elimina contenedores, red y cachés locales. `VOLUMES=1` borra también la base (pide confirmación) |

Pendientes (todavía no existen): un objetivo para empaquetar imágenes y dependencias para trabajar sin internet (§8) y otro que verifique que el OpenAPI generado está al día. Además, `make setup` y `make up` imprimen la URL de Swagger también en el perfil `evento`, donde da 404.

### Comandos sin objetivo de `make`
Artisan y Composer se ejecutan **siempre dentro del contenedor**, desde la raíz:

```sh
docker compose exec app php artisan route:list
docker compose exec app php artisan about
docker compose exec app composer show --direct
```

- **Laravel Boost**, igual: `docker compose exec app php artisan boost:update` regenera `api/CLAUDE.md` y las skills. El servidor MCP (`.mcp.json`) corre `docker compose exec -T app php artisan boost:mcp`, así que necesita el perfil `dev` levantado.
- `app` solo existe en `dev`. En `evento` el servicio es `app-evento` (`docker compose exec app-evento php artisan ...`), sin dependencias de desarrollo.

## 5. Variables de entorno
Hay **dos** `.env.example`, cada uno con su `.env`. `make setup` crea ambos. Ninguno de los `.env` se sube al repositorio y los `.env.example` solo traen valores de ejemplo.

### `.env` (raíz): Docker Compose
| Variable | Uso |
|---|---|
| `COMPOSE_PROFILES` | Perfil activo: `dev` o `evento` |
| `HTTP_BIND`, `HTTP_PORT` | Dónde escucha el proxy (`127.0.0.1:8080`; en el evento, `HTTP_BIND=0.0.0.0`) |
| `DOCKER_SUBNET` | Subred fija de la red interna de Docker (`172.30.0.0/24`). Compose la pasa a `app`/`app-evento` como `TRUSTED_PROXIES`. **No debe coincidir con la red local del evento.** Si la cambias: `make down && make up` |
| `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Fuente única de la base: inicializan `db` y Compose las inyecta en `app`/`app-evento`, donde tienen prioridad sobre `api/.env`. `make setup` genera `DB_PASSWORD` |
| `DB_TEST_DATABASE` | Base de pruebas (`huapango_test`), creada al inicializar el volumen. Vacía en el evento |
| `APP_UID`, `APP_GID` | Usuario de la imagen `dev`. En Linux/WSL, los tuyos (`make setup` los pone); en Windows sin WSL se quedan en 1000 |
| `COMPOSE_PROJECT_NAME` | Opcional, comentada en el ejemplo. Solo para levantar otra copia del repositorio a la vez, con contenedores y volúmenes propios (§10). Sin ella, el proyecto se llama `huapango` |

Si cambias `DB_PASSWORD` después de crear el volumen, PostgreSQL conserva la anterior: bórralo con `make clean VOLUMES=1`.

### `api/.env`: Laravel
| Variable | Uso |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | General. En `evento`, Compose fuerza `APP_ENV=production` y `APP_DEBUG=false` |
| `APP_KEY` | La genera `make setup` |
| `APP_TIMEZONE=UTC`, `APP_DISPLAY_TIMEZONE=America/Mexico_City` | Se guarda en UTC (no cambiar); se muestra en hora del centro de México (`config('app.display_timezone')`) |
| `APP_LOCALE=es_MX`, `APP_FALLBACK_LOCALE=en`, `APP_FAKER_LOCALE=es_MX` | Idioma. Sin traducciones propias, los mensajes caen al respaldo `en` (pendiente: validación en `es_MX`) |
| `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Solo cuentan fuera de Docker (por ejemplo, en CI); dentro, Compose las sustituye por las de la raíz |
| `SESSION_DRIVER=array`, `QUEUE_CONNECTION=sync`, `CACHE_STORE=database` | API sin estado: sin sesiones (autenticación solo por token) ni colas persistentes por ahora |
| `SANCTUM_TOKEN_EXPIRATION` | Caducidad de los tokens en minutos desde que se emiten: `720` (12 horas). Vacío o `0` también usan 720 (no hay tokens sin caducidad) |
| `LOGIN_MAX_INTENTOS`, `LOGIN_BLOQUEO_MINUTOS` | Bloqueo por intentos: fallos seguidos antes de bloquear (5) y minutos que dura (15). Vacío o `0` usan esos valores. `make desbloquear` lo quita antes |
| `LOGIN_LIMITE_POR_MINUTO`, `LOGIN_LIMITE_POR_MINUTO_IP` | Peticiones a `/auth/login` por minuto, además del bloqueo por usuario: desde una misma IP con un mismo usuario (10) y desde una misma IP con cualquier usuario (60). Vacío o `0` usan esos valores |
| `TRUSTED_PROXIES` | Proxies de confianza (IP o subred). Dentro de Docker la fija Compose con `DOCKER_SUBNET`; vacía, no se confía en ninguno. Ver §3, "IP de cada dispositivo" |
| `CORS_ALLOWED_ORIGINS` | Orígenes que pueden llamar al API desde un navegador (esquema, host y puerto exactos, separados por coma). Vacía: ninguno, CORS cerrado. Se llena cuando exista el frontend |
| `SEED_PRINT_CREDENTIALS` | `true` solo en desarrollo; junto con `APP_ENV=local` habilita `DevelopmentSeeder` |
| `L5_SWAGGER_ENABLED` | `true` en desarrollo. Con `false` no existen `/api/documentation`, `/docs` ni sus recursos (404); Compose lo fuerza a `false` en `evento` |
| `L5_SWAGGER_GENERATE_ALWAYS` | `true` en desarrollo; Compose lo fuerza a `false` en `evento` |

El resto (`LOG_*`, `BCRYPT_ROUNDS`, `MAIL_MAILER`, …) conserva los valores del ejemplo.

### Previstas (aún no existen en los `.env.example`)
| Variable o ajuste | Uso |
|---|---|
| `CONCURSO_CLAVE=NF27` | Concurso activo |

## 6. Archivos del repositorio
- `.gitattributes` y `.editorconfig`: fuerzan saltos de línea **LF**, aunque Git tenga `core.autocrlf=true`. Si no, los scripts fallan dentro de los contenedores.
- Raíz: `docker-compose.yml`, `Makefile`, `.env.example` (Compose), `.mcp.json` (MCP de Laravel Boost).
- `api/`: `Dockerfile` por etapas (`base`, `dev`, `build`, `prod`), `.dockerignore`, `.env.example` (Laravel).
- `docker/nginx/default.conf` (proxy) y `docker/postgres/initdb/` (crea la base de pruebas).
- `.ai/guidelines/`: guías para agentes; el contenedor `dev` las monta donde Laravel Boost las busca.
- `.github/`: workflow `api-ci.yml` y plantilla de PR. Pendientes: `CODEOWNERS` y Dependabot.
- `backups/`: respaldos de `make backup` (fuera de Git).

## 7. Integración continua (GitHub Actions)
Workflow `.github/workflows/api-ci.yml`. Corre en **todo PR** hacia `main` y `develop`, en cada push a esas ramas y a mano (`workflow_dispatch`). El job `changes` decide si hay cambios relevantes (`api/**`, `docker-compose.yml`, `docker/**` o el propio workflow); si no los hay, por ejemplo en un PR que solo toca documentación, los demás trabajos se omiten. En una ejecución manual corre todo.

**El único check obligatorio en la protección de ramas es `gate`.** Siempre corre y depende de todos los trabajos:
- Falla si `changes` no terminó bien, o si algún trabajo falló o se canceló.
- Solo acepta trabajos omitidos cuando `changes` terminó bien y no detectó cambios relevantes.

El frontend (`web/`) se agregará a este mismo workflow (otro filtro en `changes` y sus trabajos en `gate`), no en uno aparte, para que `gate` lo cubra.

| Trabajo | Qué verifica |
|---|---|
| `changes` | Detecta cambios relevantes (`dorny/paths-filter`) |
| `lint` | Pint |
| `analyse` | Larastan |
| `test` | Pest con PostgreSQL 17 como servicio (base `huapango_test`) |
| `security` | `composer validate --strict` y `composer audit` |
| `docker-build` | Que construyan las imágenes `dev` y `prod`, que corran sin root, que PHP-FPM arranque y, en `prod`, que Laravel arranque |
| `gate` | Resultado final; check obligatorio |

PHP 8.4 es la única versión soportada (sin matriz). Las actions de terceros se fijan por SHA de commit, con la versión en un comentario; las de GitHub (`actions/*`), por versión mayor. Pendientes: verificar que el OpenAPI generado esté al día y que cada PR modifique `CHANGELOG.md`.

En CI **no se imprimen secretos ni credenciales**; la base de pruebas es efímera. En la protección de `main` y `develop`, marca `gate` como check obligatorio (solo ese).

## 8. Operación sin internet (día del evento)
1. Con internet, construir las imágenes del perfil `evento` (`make build PROFILE=evento`) y empaquetarlas (pendiente: objetivo de `make` para hacerlo).
2. Cargar las imágenes en el equipo servidor (laptop o mini PC) y verificar que arranque **sin red**.
3. En `.env`: `COMPOSE_PROFILES=evento`, `HTTP_BIND=0.0.0.0` y `DB_TEST_DATABASE` vacía; después, `make setup`. Los contenedores se reinician solos (`unless-stopped`).
4. Windows: Docker Desktop configurado para iniciar con la sesión, y la sesión con inicio automático. **Probar un corte de luz.**
5. Respaldo de la base cada pocos minutos a un USB (`make backup` programado) y laptop de reserva con la misma instalación. Probar `make restore` antes del evento.
6. UPS para el servidor y el router.
7. Reloj del servidor correcto (se usa en folios, bitácora y reportes).
8. Verificar qué IP ve el servidor de cada tableta: entrar desde dos tabletas y revisar la columna `ip` de la bitácora (`acceso.login_exitoso`). **Con Docker Desktop (Windows o macOS) las tabletas pueden compartir IP:** todas llegan con la de la puerta de enlace de Docker (`172.30.0.1` con la subred por defecto). Entonces comparten el tope por IP de `/auth/login` (`LOGIN_LIMITE_POR_MINUTO_IP`, 60 por minuto; el de IP y usuario sigue separando a cada usuario), y la columna `ip` de la bitácora no distingue una tableta de otra: **la trazabilidad por IP depende del servidor**. En un servidor Linux, Docker conserva la IP de origen. La subred de Docker (`DOCKER_SUBNET`) no debe coincidir con la de la red del evento.
9. **Sistema operativo del servidor: decisión pendiente.** Windows con Docker Desktop (como en desarrollo) o Linux. Afecta los puntos 4 y 8: con Linux no hace falta Docker Desktop y la bitácora distingue la IP de cada tableta. Se decide antes del evento y se registra en un ADR.

### Red del evento: lista de verificación
El MVP usa HTTP dentro de una red cerrada (HTTPS queda como mejora, ver `.ai/guidelines/api-seguridad.md`): la seguridad de la red es parte de la del sistema.
- [ ] Wi-Fi **exclusivo del personal**: solo el servidor y los dispositivos del equipo (tabletas de captura, jurado, caja). Ningún dispositivo del público se conecta a esta red.
- [ ] Cifrado **WPA2 o WPA3**; nunca una red abierta.
- [ ] **Clave limitada**: solo la tiene el personal que la necesita; no se publica ni se deja a la vista.
- [ ] **Red aparte para el público** (otro nombre de red o un router distinto), sin acceso a la red del personal ni al servidor.
- [ ] La subred de la red del personal no coincide con `DOCKER_SUBNET` (punto 8).

## 9. Problemas comunes
| Síntoma | Causa probable |
|---|---|
| Todo va muy lento | Repositorio en `C:\` o `/mnt/c/...` en vez del sistema de archivos de WSL: cada archivo leído desde el montaje cuesta caro. Ver §10 |
| `bad interpreter` o `^M` | Saltos de línea CRLF |
| Puerto ocupado | Otro servicio en el `HTTP_PORT` (8080); cámbialo en `.env` |
| Docker se queda sin memoria | Limitar o aumentar la memoria de WSL2 |
| Un contenedor se reinicia solo (`OOMKilled` en `docker inspect`) | Superó su `mem_limit`; súbelo en `docker-compose.yml` |
| No aparece Swagger | Falta `make docs`, `L5_SWAGGER_GENERATE_ALWAYS`, o estás en el perfil `evento` |
| `additional privileges requested: --allow=fs.read=...` al construir | Git Bash con la unidad en minúscula; ver §1 |
| `ERROR: falta ... en vendor/bin` | Faltan las dependencias de desarrollo en el volumen `api-vendor`: `make vendor` |
| `el volumen api-vendor no es escribible` | La imagen `dev` es anterior al volumen `api-vendor`: `make build && make up` |
| `el servicio 'app' no esta corriendo` | Los servicios están abajo: `make up` |
| Un cambio en el código no se ve en el API | OPcache revisa los archivos cada 2 s: espera unos 3 s y repite la petición (§10). Las pruebas siempre ven el código actual |
| Otra copia del repositorio dejó de responder al levantar esta | Las dos usan el proyecto `huapango`: dale a una su propio `COMPOSE_PROJECT_NAME`, `HTTP_PORT` y `DOCKER_SUBNET` (§10) |
| Las pruebas se niegan a correr | La salvaguarda de `api/tests/TestCase.php` exige una base que termine en `_test` |
| Acentos corruptos en mensajes de `make` | El `make` nativo de Windows; por eso las recetas del Makefile van sin acentos |

## 10. Rendimiento del perfil `dev` en Windows

Con Docker Desktop, un repositorio en `C:\` llega al contenedor por un montaje **9p** (`drvfs`): cada `stat()` o lectura de un archivo cruza de Windows a la máquina virtual de Docker. Medido: un `stat()` cuesta entre 1,2 y 1,7 ms en el montaje y 4 µs en el disco del contenedor. Cada petición a Laravel carga unos 600 archivos PHP, casi todos de `vendor/`, así que cualquier petición tardaba segundos aunque no hiciera nada (`/up` incluido). Dentro del sistema de archivos de WSL o en Linux el montaje no tiene ese costo.

### `vendor/` en un volumen (`api-vendor`)
En el perfil `dev`, `vendor/` vive en el volumen nombrado `api-vendor`, montado sobre `/var/www/html/vendor`. El resto de `api/` sigue montado desde tu disco. Solo con esto, `GET /auth/me` bajó de 2,7 s a 0,25 s (mediana).
- **Cómo se llena.** `make setup` instala las dependencias en el volumen. Después, `make up` corre `make vendor` (`composer install`) si `vendor/` está vacío o si `composer.lock` es más nuevo que la última instalación, por ejemplo tras un `git pull` o un cambio de rama. `make vendor` lo hace a mano.
- **Agregar o actualizar paquetes.** Dentro del contenedor, como siempre: `docker compose exec app composer require <paquete>` o `docker compose exec app composer update <paquete>`. Composer escribe `composer.json` y `composer.lock` en tu disco (se suben a Git) y los paquetes en el volumen.
- **Borrarlo.** `make clean VOLUMES=1` también borra `api-vendor` (y la base); el siguiente `make up` lo vuelve a llenar.
- **El IDE.** El contenedor ya no usa el `api/vendor` de tu disco: en un clon nuevo queda vacío y, si venías de antes, conserva una copia vieja que puedes borrar. Para que el IDE (Intelephense, PhpStorm) encuentre las clases de los paquetes, copia el volumen a tu disco, y repítelo cuando cambien las dependencias:

  ```sh
  docker compose cp app:/var/www/html/vendor/. api/vendor/
  ```

  Sin copia: abre el proyecto dentro del contenedor (VS Code Dev Containers) o trabaja dentro de WSL (§1).
- **Imagen.** La imagen `dev` crea `/var/www/html/vendor` con dueño `app` para que el volumen nazca escribible. Si al actualizar aparece `el volumen api-vendor no es escribible`, reconstruye la imagen: `make build && make up`.
- **Perfil `evento`.** No cambia: `vendor/` va dentro de la imagen `prod` y no hay montaje de código.

### OPcache y caché de rutas en `dev`
`api/docker/php/conf.d/zz-dev.ini` (dentro de la imagen `dev`; tras cambiarlo, `make build && make up`):
- `opcache.revalidate_freq = 2`: OPcache revisa si un archivo cambió cada 2 s, no en cada petición (antes, `0`: un `stat()` al montaje por cada uno de los ~600 archivos, en cada petición). **Un cambio en el código se ve en el API como mucho unos 3 s después** (medido editando desde Windows); si una prueba manual muestra el código anterior, repite la petición.
- `opcache.interned_strings_buffer = 16`, `opcache.max_accelerated_files = 20000` (en `vendor/` hay unos 10 000 archivos PHP), JIT apagado (`opcache.jit = disable`, `jit_buffer_size = 0`).
- `realpath_cache_size = 4096K` y `realpath_cache_ttl = 600`: cada proceso de PHP-FPM recuerda 10 minutos las rutas ya resueltas (antes, 2).
- Las pruebas y Artisan corren en el CLI, sin OPcache (`opcache.enable_cli = 0`), así que siempre ven el código actual.

### Mediciones
Mismo equipo para todas: Windows 11, Docker Desktop con backend WSL2, repositorio en `C:\`, 8 CPU. `curl` desde Git Bash a `127.0.0.1`: 3 logins (`cap-juvenil`) y 20 peticiones de cada ruta, una tras otra. Varían entre corridas: tómalas como orden de magnitud.

| Medida | Antes | + `vendor/` en volumen | + OPcache cada 2 s | Perfil `evento` |
|---|---|---|---|---|
| `POST /auth/login`, mediana | 11 153 ms | 752 ms | 366 ms | 332 ms |
| `GET /auth/me`, mediana | 2 743 ms | 254 ms | 107 ms | 51 ms |
| `GET /auth/me`, p95 | 4 962 ms | 314 ms | 173 ms | 62 ms |
| `GET /up` (sin token ni base), mediana | 2 240 ms | 161 ms | 69 ms | 10 ms |
| `GET /healthz` (solo Nginx), mediana | 4 ms | 5 ms | 3 ms | 3 ms |
| `php artisan about` | 10,0 s | 1,6 s | 1,1 s | — |
| `make ci` completo | 824 s | 146 s | 142 s | — |

El login no baja de unos 0,3 s, tampoco en `evento`: casi todo es el hash del PIN (`BCRYPT_ROUNDS=12`), que es deliberado y no se toca. Las pruebas usan 4 rondas (`api/phpunit.xml`).

### Si el entorno va lento: cómo diagnosticarlo
1. **Separa Nginx de PHP.** Compara `/healthz` (solo Nginx) con `/up` (Laravel, sin token ni base de datos):

   ```sh
   for i in 1 2 3 4 5; do curl -s -o /dev/null -w '%{time_total}\n' http://127.0.0.1:8080/healthz; done
   for i in 1 2 3 4 5; do curl -s -o /dev/null -w '%{time_total}\n' http://127.0.0.1:8080/up; done
   ```

   `/healthz` debe tardar milisegundos. Si `/up` tarda más de unos 0,2 s, el problema está en PHP o en el montaje, no en tu código ni en la base.
2. **`vendor/` debe estar en el volumen (ext4), no en el montaje (9p).** Si no sale ninguna línea, la imagen o los contenedores son anteriores a este cambio: `make build && make up`.

   ```sh
   docker compose exec app sh -c 'grep " /var/www/html/vendor " /proc/mounts'
   ```

3. **OPcache y caché de rutas.** Deben verse `opcache.revalidate_freq => 2` y `realpath_cache_ttl => 600`. El CLI lee los mismos `.ini` que PHP-FPM, salvo `opcache.enable_cli`.

   ```sh
   docker compose exec app php -i | grep -E 'opcache.revalidate_freq|realpath_cache_ttl'
   ```

4. **Costo del montaje.** Un `stat()` en el montaje de `C:\` cuesta alrededor de 1 ms; en WSL o Linux, microsegundos.

   ```sh
   docker compose exec app php -r '$t = hrtime(true); for ($i = 0; $i < 1000; $i++) { clearstatcache(); filemtime("artisan"); } echo (hrtime(true) - $t) / 1e6, " us por stat\n";'
   ```

5. **Xdebug.** La imagen no lo instala (`docker compose exec app php -m` no lo lista). Si alguien lo agrega, que quede apagado por defecto (`XDEBUG_MODE=off`) y se encienda solo para depurar: con Xdebug activo, cada petición es varias veces más lenta.
6. **Otra copia del repositorio levantada.** Varias copias con el mismo nombre de proyecto comparten contenedores y volúmenes; ver la sección siguiente.

### Varias copias a la vez (otro clon o un worktree)
`docker-compose.yml` fija el nombre de proyecto `huapango`: dos copias levantadas con la configuración por omisión usan los **mismos** contenedores y volúmenes (la base, `api-vendor`), y la segunda reemplaza a la primera. Para tener otra copia levantada a la vez, crea su `.env` **antes** de `make setup`, con nombre de proyecto, puerto y subred propios:

```sh
cp .env.example .env
sed -i "s/^DB_PASSWORD=.*/DB_PASSWORD=$(od -An -N24 -tx1 /dev/urandom | tr -d ' \n')/" .env
# En .env: COMPOSE_PROJECT_NAME=huapango-2, HTTP_PORT=8082, DOCKER_SUBNET=172.30.1.0/24
make setup
```

Las imágenes sí son comunes a todas las copias (`huapango-api:dev` y `huapango-api:evento`): construir en una cambia la imagen que la otra usará en su próximo `make up`.

### El repositorio dentro de WSL (evaluado; no hace falta con lo anterior)
Clonar en el disco de WSL (`~/proyectos/huapango`, §1) quita el costo del montaje para todo `api/`, no solo para `vendor/`, y los permisos coinciden (`make setup` pone tu `APP_UID`/`APP_GID`). A cambio, cada persona instala WSL2 con Ubuntu y trabaja desde ahí: `git`, `make` y sus credenciales dentro de WSL, el editor conectado a WSL (VS Code con la extensión WSL o PhpStorm) y los archivos visibles desde Windows en `\\wsl$\Ubuntu\...`, donde el Explorador va lento. El `.env` y el `api/.env` se vuelven a crear en la copia nueva (`make setup`). Con `vendor/` en el volumen y OPcache cada 2 s, el repositorio en `C:\` ya responde en unos 0,1 s, así que WSL queda como mejora, no como requisito.

### El evento
El rendimiento del evento no depende del montaje: el perfil `evento` no monta código (`app-evento` solo monta el volumen `api-storage` en `storage/`), `vendor/` va dentro de la imagen `prod` y OPcache no revalida. Medido en este mismo equipo con Docker Desktop: `GET /auth/me` en 51 ms y `/up` en 10 ms (tabla de arriba). Para el evento, el servidor debe correr en **Linux sin montajes de código**: además de no tener la capa de Docker Desktop, conserva la IP de cada tableta (§8).
