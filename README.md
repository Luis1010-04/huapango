# Huapango

Plataforma del **XLII Concurso Nacional de Huapango Profesional** (5 y 6 de febrero de 2027).
Opera en **red local, sin internet**.

Monorepo: el API (Laravel) y el frontend viven en el mismo repositorio.

```
huapango/
├─ api/                 API Laravel 13 (PHP-FPM) — prefijo /api/v1
├─ web/                 Frontend (pendiente, stack por definir)
├─ docs/                Documentación del proyecto (SRS, base de datos, API…)
│  └─ adr/              Registros de decisiones de arquitectura
├─ docker/              Configuración de Nginx (proxy) y PostgreSQL
├─ .ai/guidelines/      Guías propias para agentes (Laravel Boost las lee)
├─ .github/workflows/   CI
├─ docker-compose.yml   db · app (dev) / app-evento (evento) · proxy
└─ Makefile             Atajos para todo el ciclo de vida (make help)
```

## Requisitos

- **Windows**: Docker Desktop con backend WSL2, una distro Linux en WSL (p. ej. `wsl --install -d Ubuntu`)
  con la integración de Docker Desktop activada, y `make` dentro de esa distro (`sudo apt install make`).
- **Linux**: Docker Engine con Compose v2 y GNU Make.

No se necesita PHP, Composer ni PostgreSQL en la máquina: todo corre en contenedores.

> En Windows, clona el repositorio **dentro del sistema de archivos de WSL** (`~/proyectos/huapango`),
> no en `/mnt/c/...`: los volúmenes montados son mucho más rápidos y los permisos coinciden.

## Inicio rápido

```sh
make setup      # crea .env y api/.env, construye imágenes, instala dependencias, APP_KEY, migra y genera docs
```

- Salud: <http://localhost:8080/up>
- Swagger UI: <http://localhost:8080/api/documentation>
- Rutas del API: `http://localhost:8080/api/v1/...`

`make help` lista todos los objetivos. Los más usados: `up`, `down`, `logs`, `shell`, `tinker`, `psql`,
`migrate`, `test`, `lint`, `analyse`, `ci`, `backup`.

## Perfiles de Docker Compose

Se eligen con `COMPOSE_PROFILES` en `.env` (o `make <objetivo> PROFILE=...`). Uno a la vez.

| Perfil   | Servicio PHP | Qué es |
|----------|--------------|--------|
| `dev`    | `app`        | Código montado desde `api/`, dependencias de desarrollo, `APP_ENV` de `api/.env`, puerto solo en `127.0.0.1`. |
| `evento` | `app-evento` | Imagen inmutable (sin dependencias dev, OPcache sin revalidar), `APP_ENV=production`, `APP_DEBUG=false`. |

Para el evento en la red local: en `.env` pon `COMPOSE_PROFILES=evento` y `HTTP_BIND=0.0.0.0`, deja
`DB_TEST_DATABASE` vacía y ejecuta `make setup`. Pruebas, lint, análisis y `fresh` solo existen en `dev`.

Servicios: `db` (PostgreSQL 17, volumen `db-data`), `app`/`app-evento` (PHP-FPM 8.4, usuario no root) y
`proxy` (Nginx sin privilegios en el puerto 8080). La base no se publica al host; usa `make psql`.
El frontend se agregará como un servicio más detrás del proxy (ver comentarios en `docker-compose.yml`
y `docker/nginx/default.conf`).

## Configuración

| Archivo        | Para qué |
|----------------|----------|
| `.env`         | Docker Compose: perfil, puerto, credenciales de PostgreSQL (fuente única), UID/GID. |
| `api/.env`     | Laravel: app, zona horaria, idioma, `SEED_PRINT_CREDENTIALS`, Swagger. |

Ambos se generan desde sus `.env.example` (sin secretos reales) y están fuera de Git. `make setup` crea una
contraseña aleatoria para la base. Si cambias la contraseña después de crear el volumen, PostgreSQL
conserva la anterior (bórralo con `make clean VOLUMES=1`).

- **Zona horaria**: la aplicación, PHP y PostgreSQL trabajan en **UTC**; se muestra en
  `APP_DISPLAY_TIMEZONE=America/Mexico_City` (`config('app.display_timezone')`).
- **Idioma**: `es_MX` (faker e ICU incluidos). La base usa intercalación ICU `es-MX` (la Ñ se ordena después de la N).

## Pruebas y calidad

```sh
make test       # Pest contra PostgreSQL real (base huapango_test; nunca SQLite)
make lint       # Pint (make lint-fix para corregir)
make analyse    # Larastan, nivel 8
make ci         # composer validate + lint + analyse + test + composer audit
```

Una salvaguarda en `tests/TestCase.php` impide correr pruebas contra una base que no termine en `_test`.

CI (`.github/workflows/api-ci.yml`) corre solo si cambian `api/**`, `docker-compose.yml` o el propio
workflow: lint, análisis, pruebas (PHP 8.3 y 8.4 con PostgreSQL 17), `composer audit` y construcción de
las imágenes `dev` y `prod`.

## Datos de desarrollo

```sh
make seed SEEDER=DevelopmentSeeder
```

Solo corre con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true` en `api/.env`; en otro caso se niega.
Imprimirá usuarios, PIN y un token para Swagger (contenido pendiente).

## Respaldos

```sh
make backup                                   # backups/huapango-<fecha UTC>.dump (pg_dump, formato custom)
make restore FILE=backups/huapango-....dump   # pide confirmación (o CONFIRM=yes)
```

## Agentes de IA (Laravel Boost)

Boost está configurado para **Claude Code**: guías en `api/CLAUDE.md`, skills en `api/.claude/skills` y
el servidor MCP en `.mcp.json` (raíz), que corre `docker compose exec -T app php artisan boost:mcp`.
Abre Claude Code en la **raíz del monorepo** con el perfil `dev` levantado.

- Las guías propias van en `.ai/guidelines/` (raíz); el contenedor `dev` las monta donde Boost las busca.
- Boost asume PHP en el host para el MCP, por eso `boost.json` tiene `"mcp": false` y `.mcp.json` se
  mantiene a mano. Para regenerar guías y skills: `docker compose exec app php artisan boost:update`.

## Notas para Windows

- `.gitattributes` y `.editorconfig` fuerzan **LF** aunque Git tenga `core.autocrlf=true`.
- Si usas Git Bash en lugar de WSL: `make` de Windows (p. ej. `winget install ezwinports.make`) funciona.
  Si `docker compose build` falla con `additional privileges requested: --allow=fs.read=...`, la terminal
  arrancó con la unidad en minúscula (`c:\`, pasa en la terminal de VS Code); entra con
  `cd "C:/ruta/al/huapango"` (C mayúscula). Es un bug de Compose/buildx con la letra de unidad.
- Los mensajes de las recetas del Makefile van sin acentos: el `make` nativo de Windows los corrompe.

## Flujo de Git

- `main`: versiones estables. `develop`: integración.
- Commits con [Conventional Commits](https://www.conventionalcommits.org/es/) en español y alcance:
  `feat(api): ...`, `fix(api): ...`, `chore(infra): ...`, `ci: ...`, `docs: ...`.
- Cambios registrados en [CHANGELOG.md](CHANGELOG.md).

## Versiones

| Componente | Versión |
|------------|---------|
| PHP | 8.4.28 (mínimo 8.3) |
| Laravel | 13.44 |
| PostgreSQL | 17.12 |
| Nginx | 1.30.6 (estable, sin privilegios) |
| Composer | 2.11.3 |
| Sanctum · l5-swagger · laravel-dompdf | 4.5 · 12.0 · 3.1 |
| Pest · Pint · Larastan · Boost | 4.7 · 1.32 · 3.15 · 2.10 |
