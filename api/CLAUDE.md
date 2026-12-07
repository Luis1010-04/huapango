<laravel-boost-guidelines>
=== .ai/api-seguridad rules ===

# Guía de API y seguridad

## API

- Versionada (`/api/v1`). Rutas y campos en español `snake_case`.
- Controladores delgados; validación en `FormRequest`; casos de uso en `Actions`; reglas puras en `Domain` (todo bajo `api/app/`).
- Respuestas con `API Resources`. Nunca modelos crudos.
- Errores `application/problem+json` con `codigo` estable y mensajes en español de México (`App\Exceptions\RenderizadorDeProblemas`; un error de negocio extiende `App\Exceptions\ProblemaHttp` con su código). Los mensajes de validación también, en `es_MX` y dentro de la misma respuesta (decisión; pendiente de implementar: hoy cada `FormRequest` trae sus `messages()` en español).
- Avisos no bloqueantes en `avisos`.
- Altas idempotentes con `Idempotency-Key`.
- Paginación estándar; máximo 100 por página.
- Cada endpoint se documenta con atributos de OpenAPI al crearlo (roles, errores, ejemplos); `make docs` debe generar la especificación sin errores. Pendiente: verificación en CI de que el OpenAPI generado esté al día.
- Los PDF se generan al momento y no se almacenan.

## Autenticación y autorización

- Sanctum con **un token por dispositivo** (`Authorization: Bearer`); habilidades según el rol.
- **Sin sesiones ni cookies de SPA:** no se usa el modo *stateful* de Sanctum.
- PIN de 6 dígitos con `Hash`; límite de intentos y bloqueo temporal; mensajes que no revelan si existe el usuario.
- **Denegar por defecto.** Policy + habilidad del token en cada endpoint. El 403 se prueba para cada rol.
- Cada ruta lleva `auth:sanctum` y declara su permiso con `ExigirPermiso::para(Modulo::..., Accion::...)`. El permiso del rol sale de la tabla central `App\Domain\Acceso\MatrizPermisos` (la matriz del SRS §7; una prueba la compara con el SRS) y la habilidad de token que exige, de la misma tabla. No se autoriza con comparaciones sueltas de `role`. Las reglas finas (su mesa) van en la Policy.
- El capturador solo accede a parejas de **su mesa**.
- Los tokens **caducan a las 12 horas** de emitirse (`SANCTUM_TOKEN_EXPIRATION`; vacío o 0 también usan 720 minutos). Además se revocan al cerrar sesión, y el de un usuario inactivo deja de servir de inmediato. Una caducidad por rol se agrega en `App\Actions\Acceso\ValidarTokenDeAcceso`, sin quitar la caducidad global.
- La IP de cada petición es la del dispositivo (`TRUSTED_PROXIES` solo con la red de Docker; Nginx reemplaza los `X-Forwarded-*` del cliente). No leas encabezados de IP a mano: usa `$request->ip()`.

## Datos personales

- Hay **menores de edad**. Minimizar: no guardar copias de documentos ni fotografías; solo marcas de "recibido".
- No registrar PIN, tokens ni datos completos en logs.
- Datos de prueba falsos (faker `es_MX`). El CSV real del pre-registro nunca se sube al repositorio.
- Aviso de privacidad visible para el equipo de inscripción.

## Secretos

- `.env` (raíz, Compose) y `api/.env` (Laravel) fuera del repositorio. Sus `.env.example` solo con ejemplos.
- Credenciales de desarrollo se imprimen únicamente con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`.
- Si se filtra un secreto, se **rota**; borrar el commit no basta.

## Red del evento

- HTTP en red cerrada WPA2/WPA3 en el MVP. HTTPS queda como mejora.
- Base de datos sin puertos publicados. `APP_DEBUG=false` (el perfil `evento` lo fuerza).
- Swagger UI y su JSON no existen en el perfil `evento` (`L5_SWAGGER_ENABLED=false`, lo fija Compose).

=== .ai/docker rules ===

# Guía de Docker

- Imágenes con **versión fija** (por ejemplo `postgres:17.12-alpine3.24`); nunca `latest`. Dependabot propondrá las actualizaciones (pendiente de configurar).
- `api/Dockerfile` **por etapas** (`base`, `dev`, `build`, `prod`). La imagen `prod`, la del perfil `evento`, no incluye herramientas de desarrollo.
- Ejecutar como **usuario sin privilegios**, no como `root`.
- `HEALTHCHECK` en cada servicio; `depends_on` con condición de salud.
- **Sin secretos en imágenes ni en el repositorio.** Variables vía `.env` (raíz, Compose) y `api/.env` (Laravel).
- `api/.dockerignore` completo (`.git`, `.env`, `vendor/`, `node_modules`, `storage/logs`, pruebas y archivos de agentes).
- **Volúmenes nombrados** para los datos de PostgreSQL (`db-data`); montajes del código solo en `dev`.
- El puerto de la base de datos **no se publica** en ningún perfil (se entra con `make psql`). Si en `dev` hace falta, se publica en un `docker-compose.override.yml` local (fuera de Git) y solo en `127.0.0.1`; en `evento`, nunca.
- `restart: unless-stopped`, límite de memoria (`mem_limit`) y rotación de logs (`json-file`, 5 archivos de 10 MB) en todos los servicios.
- Una sola preocupación por contenedor: `db`, `app` / `app-evento` (PHP-FPM, uno por perfil), `proxy` (Nginx) y, cuando exista el frontend, `web`.
- Usar `docker compose` (v2). Un solo `docker-compose.yml` en la raíz con **perfiles** `dev` y `evento` (uno a la vez, con `COMPOSE_PROFILES` en `.env`).
- Las imágenes y dependencias de `composer` deben poder **empaquetarse** para trabajar sin internet (pendiente: objetivo de `make` para hacerlo).
- Comandos dentro del contenedor con `docker compose exec app ...` (perfil `dev`), nunca en el host.
- Probar que las imágenes construyen en CI (job `docker-build`, objetivos `dev` y `prod`).

=== .ai/herramientas-mcp rules ===

# Herramientas del MCP de Laravel Boost

El servidor MCP `laravel-boost` está definido en `.mcp.json` (raíz) y arranca con `docker compose exec -T app php artisan boost:mcp`: corre **dentro del contenedor `app`**, así que necesita el perfil `dev` levantado (`make up`). En el perfil `evento` no existe (Boost es dependencia de desarrollo y el servicio se llama `app-evento`).

Esta guía se mantiene a mano: `boost.json` tiene `"mcp": false` para que Boost no reescriba `.mcp.json`, y con eso Boost deja de generar su propia guía de herramientas.

## Cómo usarlas

- Las herramientas se llaman **desde el agente, por MCP**; no son comandos de terminal. Prefiérelas a alternativas manuales (comandos o lectura de archivos).
- Si el MCP no responde (perfil `dev` abajo, contenedor reiniciándose), usa el equivalente de la tabla, **siempre con `docker compose exec app` desde la raíz**. Nunca `php`, `composer` ni `artisan` en el host.

| Herramienta | Para qué | Sin MCP |
|---|---|---|
| `search-docs` | Documentación de Laravel y sus paquetes **en la versión instalada**. Úsala antes de cambios que dependan de APIs, configuración o sintaxis del ecosistema; omítela en cambios de solo texto. | Documentación oficial de la versión que da `docker compose exec app composer show <paquete>` |
| `database-schema` | Tablas, columnas, índices y llaves foráneas. Úsala antes de escribir migraciones o modelos: primero con `summary`, luego con `filter` para las tablas que te interesan. | `docker compose exec app php artisan db:show` y `docker compose exec app php artisan db:table <tabla>` |
| `database-query` | Consultas SQL **de solo lectura**. Úsala en vez de escribir SQL a mano en Tinker. | `make psql` (solo para leer) |
| `database-connections` | Nombres de las conexiones configuradas (hoy, `pgsql`). | `docker compose exec app php artisan config:show database.connections` |
| `get-absolute-url` | URL absoluta (esquema, host y puerto) de una ruta o ruta con nombre. Úsala antes de compartir una URL. | `APP_URL` de `api/.env` y `docker compose exec app php artisan route:list` |
| `last-error` | Último error o excepción del backend. | `docker compose exec app tail -n 100 storage/logs/laravel.log` |
| `read-log-entries` | Últimas N entradas del log de la aplicación (entiende entradas de varias líneas). | El mismo `tail` sobre `storage/logs/laravel.log` |
| `browser-logs` | Log del navegador. Hoy no aplica: no hay frontend (`web/` pendiente). | — |
| `record-rule` | Registra una regla del proyecto en `.ai/rules`. **Solo si la persona lo pide expresamente**, nunca por iniciativa propia. Dentro del contenedor esa carpeta es `api/.ai/rules/`; las guías del equipo viven en `.ai/guidelines/` de la raíz. | — |

El MCP **no** expone Tinker (`boost.tinker_tool_enabled` está apagado). Para ejecutar PHP en el contexto de la aplicación: `docker compose exec app php artisan tinker --execute '...'`, con comillas simples por fuera y dobles para las cadenas de PHP. Prefiere pruebas con factories a crear datos en Tinker.

## Datos

- `database-query`, `database-schema` y `database-connections` leen la base de **desarrollo** (`DB_DATABASE` del `.env` de la raíz), no la de pruebas (`huapango_test`).
- Solo lectura: los datos de negocio se cambian a través de la aplicación (acciones, seeders o pruebas), nunca con SQL suelto.
- Aunque los datos de desarrollo son falsos, no copies registros completos de personas a respuestas, issues ni otros sistemas.

## Búsqueda con `search-docs`

- Pasa `packages` para acotar cuando sepas qué paquetes aplican.
- Usa varias consultas amplias por tema: `['rate limiting', 'routing rate limiting', 'routing']`. Los resultados más relevantes salen primero.
- No pongas el nombre del paquete en la consulta: `test resource table`, no `filament 4 test resource table`.
- Sintaxis: palabras sueltas = Y lógico con raíces (`rate limit`); `"frase entre comillas"` = coincidencia exacta en orden; se pueden mezclar (`middleware "rate limit"`); varias consultas = O lógico (`queries=["authentication", "middleware"]`).
- Reutiliza resultados que ya tengas en contexto en vez de repetir la búsqueda.

=== .ai/postgres rules ===

# Guía de PostgreSQL

- Versión mayor fija (17) y **última menor disponible** al crear el entorno.
- Fechas `timestamptz` en UTC. Dinero en `numeric(10,2)`. Nada de `float` para dinero.
- Llaves primarias de **identidad**; llaves foráneas **siempre declaradas**.
- Estados como `varchar` + `CHECK`; no tipos `ENUM` nativos (son difíciles de migrar).
- Reglas de integridad **en la base**: `NOT NULL`, `UNIQUE`, `CHECK`, exclusión para rangos (`btree_gist`).
- Índices para cada filtro y unión frecuente; GIN con `pg_trgm` para búsquedas por texto. No indexar por costumbre.
- Texto de búsqueda normalizado (`unaccent` + minúsculas) en columnas `*_norm`.
- Operaciones críticas en **transacción**; `SELECT … FOR UPDATE` o actualización atómica para asignaciones (tarjetas, folios).
- **Sin `DELETE`** sobre datos de negocio. Bitácora solo de inserción (trigger).
- Migraciones (`api/database/migrations/`): una idea por archivo, **reversibles**, sin datos de negocio. Mientras no haya nada desplegado, un cambio de esquema se hace **editando la migración original** (y `make fresh`); cuando exista una base real, solo **migraciones nuevas**.
- Evitar bloqueos largos: en tablas grandes, crear índices con `CONCURRENTLY` (en este proyecto el volumen es pequeño, pero se documenta).
- Usuario de la aplicación con **mínimo privilegio**; usuario de migraciones aparte (previsto para el evento: hoy hay un solo usuario, `DB_USERNAME`).
- Respaldos con `make backup` (`pg_dump`, formato custom) programado; **probar la restauración** (`make restore`) antes del evento.
- Pruebas siempre contra PostgreSQL real (base `huapango_test`), no SQLite.
- No exponer el puerto fuera de la máquina (la base no publica puertos; se entra con `make psql`); contraseñas largas y generadas (`make setup` genera `DB_PASSWORD`).

=== foundation rules ===

# Laravel Boost Guidelines

## Foundational Context

This application is a Laravel application running on PHP 8.4. Always use the APIs that match the installed major version of each package — do not assume a version.

Before relying on a package's API, confirm its installed version:
- PHP packages: run `composer show --direct` to list direct dependencies with versions, or `composer show <vendor/package>` for a single package.
- JS packages: check `package.json` for the installed versions.

## Skills Activation

This project has domain-specific skills available in `**/skills/**`. You MUST activate the relevant skill whenever you work in that domain—don't wait until you're stuck.

## Conventions

- You must follow all existing code conventions used in this application. When creating or editing a file, check sibling files for the correct structure, approach, and naming.
- Use descriptive names for variables and methods. For example, `isRegisteredForDiscounts`, not `discount()`.
- Check for existing components to reuse before writing a new one.

## Verification Scripts

- Do not create verification scripts or tinker when tests cover that functionality and prove they work. Unit and feature tests are more important.

## Application Structure & Architecture

- Stick to existing directory structure; don't create new base folders without approval.
- Do not change the application's dependencies without approval.

## Frontend Bundling

- If a frontend change doesn't show in the UI or you get a "Unable to locate file in Vite manifest" error, run `npm run build` or ask the user to run `npm run dev`.

## Documentation Files

- You must only create documentation files if explicitly requested by the user.

=== boost rules ===

# Laravel Boost

## Project Rules

- This project contains committed, area-grouped rules in `.ai/rules` when that directory exists, including path-scoped framework guidelines under `.ai/rules/boost`. Before you enter plan mode or create/edit any file, you MUST first: open @.ai/rules/index.md (it maps file globs to rule files), read every rule file whose globs cover the path(s) in scope, and run `grep -rin 'keyword' .ai/rules` to catch what a path match alone misses. Do not write code until you have read and are following every matching rule. If `.ai/rules` does not exist, continue without it.

## Artisan

- Run Artisan commands directly via the command line (e.g., `php artisan route:list`). Use `php artisan list` to discover available commands and `php artisan [command] --help` to check parameters.
- Inspect routes with `php artisan route:list`. Filter with: `--method=GET`, `--name=users`, `--path=api`, `--except-vendor`, `--only-vendor`.
- Read configuration values using dot notation: `php artisan config:show app.name`, `php artisan config:show database.default`. Or read config files directly from the `config/` directory.

## Tinker

- Execute PHP in app context for debugging and testing code. Do not create models without user approval, prefer tests with factories instead. Prefer existing Artisan commands over custom tinker code.
- Always use single quotes to prevent shell expansion: `php artisan tinker --execute 'Your::code();'`
  - Double quotes for PHP strings inside: `php artisan tinker --execute 'User::where("active", true)->count();'`

=== php rules ===

# PHP

- Always use curly braces for control structures, even for single-line bodies.
- Use PHP 8 constructor property promotion: `public function __construct(public GitHub $github) { }`. Do not leave empty zero-parameter `__construct()` methods unless the constructor is private.
- Use explicit return type declarations and type hints for all method parameters: `function isAccessible(User $user, ?string $path = null): bool`
- Use TitleCase for Enum keys: `FavoritePerson`, `BestLake`, `Monthly`.
- Prefer PHPDoc blocks over inline comments. Only add inline comments for exceptionally complex logic.
- Use array shape type definitions in PHPDoc blocks.

=== deployments rules ===

# Deployment

- Laravel can be deployed using [Laravel Cloud](https://cloud.laravel.com/), which is the fastest way to deploy and scale production Laravel applications.

=== tests rules ===

# Test Enforcement

- Add or update tests for behavior and logic changes when a test provides meaningful regression coverage.
- Pure copy, styling, and layout-only changes do not require new or updated tests.
- When test coverage applies, run the affected tests and ensure they pass.
- Test the changed behavior and its important failure modes, but do not add tests beyond them.
- Read the `testing-best-practices` skill before writing tests.

=== laravel/core rules ===

# Do Things the Laravel Way

- Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
- If you're creating a generic PHP class, use `php artisan make:class`.
- Pass `--no-interaction` to all Artisan commands to ensure they work without user input. You should also pass the correct `--options` to ensure correct behavior.

### Model Creation

- When creating new models, create useful factories and seeders for them too. Ask the user if they need any other things, using `php artisan make:model --help` to check the available options.

## APIs & Eloquent Resources

- For APIs, default to using Eloquent API Resources and API versioning unless existing API routes do not, then you should follow existing application convention.

## URL Generation

- When generating links to other pages, prefer named routes and the `route()` function.

## Testing

- When creating models for tests, use the factories for the models. Check if the factory has custom states that can be used before manually setting up the model.
- Faker: Use methods such as `$this->faker->word()` or `fake()->randomDigit()`. Follow existing conventions whether to use `$this->faker` or `fake()`.
- When creating tests, make use of `php artisan make:test [options] {name}` to create a feature test, and pass `--unit` to create a unit test. Most tests should be feature tests.

=== pint/core rules ===

# Laravel Pint Code Formatter

- If you have modified any PHP files, you must run `vendor/bin/pint --dirty --format agent` before finalizing changes to ensure your code matches the project's expected style.
- Do not run `vendor/bin/pint --test --format agent`, simply run `vendor/bin/pint --format agent` to fix any formatting issues.

=== pest/core rules ===

# Pest

- This project uses Pest. Create tests with `php artisan make:test --pest {name}`.
- Do not include the test suite directory in `{name}`. Use `SomeFeatureTest`, not `Feature/SomeFeatureTest`.
- Read the `testing-best-practices` skill for guidance on coverage, naming, structure, dependency isolation, and review.
- Do not delete tests or test files without approval. They are part of the application.

## Running Tests

- Run the narrowest set of tests that covers the change. Pass a file path or `--filter=testName` to `php artisan test --compact`.
- Rerun a test after each change to it.
- Run `vendor/bin/pest` to call the test runner directly. It accepts the same file path and `--filter=testName` arguments.

</laravel-boost-guidelines>
