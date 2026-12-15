# AGENTS.md — Guía para agentes de código y colaboradores

> Este archivo lo leen los agentes de IA (Claude Code, Codex, Cursor, etc.) y las personas del equipo, y **se mantiene a mano**. Las guías que genera Laravel Boost viven aparte, en `api/CLAUDE.md`: no se editan a mano y se regeneran con `docker compose exec app php artisan boost:update`.

## 1. Rol y actitud
Actúa como **ingeniero/a senior de software**. Antes de escribir código: lee el requerimiento, propón el enfoque, señala riesgos y haz preguntas si algo es ambiguo. No inventes reglas del concurso. Si tu cambio contradice un documento de `docs/`, **detente y pregunta**.

## 2. Estructura del repositorio (monorepo)
| Ruta | Contenido |
|---|---|
| `api/` | API Laravel 13 (PHP-FPM). Todo lo de Laravel vive aquí: `app/`, `config/`, `database/`, `routes/`, `tests/`, `composer.json`, `artisan`. |
| `web/` | Frontend: **pendiente, stack por definir**. |
| `docs/` | Documentos de verdad y decisiones (`docs/adr/`). |
| `docker/` | Configuración de Nginx (proxy) y PostgreSQL. |
| `.ai/guidelines/` | Guías propias para agentes (Laravel Boost las lee). |
| `.github/` | Workflows de CI y plantilla de PR. |
| Raíz | `docker-compose.yml`, `Makefile`, `.env.example` (Compose), `AGENTS.md`, `CONTRIBUTING.md`, `CHANGELOG.md`, `README.md`. |

Hay **dos** `.env.example`: el de la raíz (Docker Compose: perfil, puerto, credenciales de PostgreSQL, UID/GID) y `api/.env.example` (Laravel). `make setup` crea los dos `.env`.

## 3. Fuentes de verdad (en orden de autoridad)
1. [`docs/convocatoria/`](docs/convocatoria/LEEME.md) — Convocatoria 2027 (reglas del concurso).
2. [`docs/SRS.md`](docs/SRS.md) — Qué debe hacer el sistema. **Manda sobre cualquier otro documento técnico.**
3. [`docs/GLOSARIO.md`](docs/GLOSARIO.md) — Significado de cada término. Usa estos nombres.
4. [`docs/DATABASE.md`](docs/DATABASE.md), [`docs/API.md`](docs/API.md), [`docs/adr/`](docs/adr/) — Decisiones técnicas vigentes.
5. [`docs/REQUERIMIENTOS.md`](docs/REQUERIMIENTOS.md), [`docs/DISENO.md`](docs/DISENO.md), [`docs/ARQUITECTURA.md`](docs/ARQUITECTURA.md) — Contexto histórico. **Del ARQUITECTURA.md solo siguen vigentes las reglas de negocio; el stack lo reemplaza [`docs/adr/0001`](docs/adr/0001-stack-laravel-postgres-docker.md).**

Los documentos cambian con el proyecto. Un cambio de reglas se hace por PR **sobre el documento** antes o junto con el código.

## 4. Stack (no cambiar sin ADR)
| Pieza | Decisión |
|---|---|
| Lenguaje / framework | **PHP 8.4** (única versión soportada: el sistema corre en nuestro contenedor), Laravel 13 |
| Base de datos | PostgreSQL 17 (versión fija) en Docker |
| Autenticación | Laravel Sanctum, usuario + PIN de 6 dígitos, **un token por dispositivo** con caducidad de **12 horas**. **Sin sesiones ni cookies de SPA.** |
| Autorización | Enum de roles + Policies. **Sin paquete de permisos.** |
| Documentación API | l5-swagger (atributos de PHP / swagger-php), Swagger UI en `/api/documentation` **solo en el perfil `dev`** |
| PDF | barryvdh/laravel-dompdf (plantillas Blade, sin recursos remotos) |
| Pruebas | Pest 4 (por ahora), contra **PostgreSQL real** (no SQLite) |
| Estilo / análisis | Laravel Pint, Larastan (nivel 8) |
| Entorno | Docker Compose + Makefile. Windows: repositorio **dentro de WSL2 (Ubuntu)**; Git Bash es solo la alternativa |
| Licencia | Código propietario (`proprietary`) |

**Ya implementadas:** caducidad de 12 horas de los tokens (`SANCTUM_TOKEN_EXPIRATION`, en minutos; vacío o 0 usan 720); Swagger UI apagado en el perfil `evento` (`L5_SWAGGER_ENABLED=false`: `/api/documentation` y `/docs` no existen); acceso con usuario + PIN, un token por dispositivo y bloqueo por intentos; autorización con la tabla central de permisos; errores en `application/problem+json` con `codigo` estable ([`docs/API.md`](docs/API.md) §2, §3 y §6).

**Decidida y pendiente de implementar** (no la des por hecha; llega en su propia tarea):
- Mensajes de validación en español de México (`es_MX`) en todas las respuestas `422` (el formato `application/problem+json` ya existe; hoy solo el login trae sus mensajes en español).

## 5. Comandos (siempre vía `make`, desde la raíz; ver [`docs/ENTORNO.md`](docs/ENTORNO.md))
`make setup` · `make up` · `make down` · `make restart` · `make build` · `make ps` · `make logs` · `make vendor` · `make shell` · `make tinker` · `make psql` · `make migrate` · `make seed` · `make fresh` · `make desbloquear` · `make test` · `make lint` · `make lint-fix` · `make analyse` · `make docs` · `make ci` · `make backup` · `make restore` · `make clean`. `make help` los lista.

Nunca ejecutes `php`, `composer` ni `artisan` en tu máquina. Lo que no tenga objetivo de `make` se corre dentro del contenedor, desde la raíz:

```sh
docker compose exec app php artisan route:list
docker compose exec app composer show --direct
docker compose exec app php artisan boost:update
```

- Los comandos de **Laravel Boost** también van siempre con `docker compose exec app`.
- Si una guía generada (`api/CLAUDE.md`) indica `php artisan …` o `vendor/bin/…`, antepón `docker compose exec app`.
- `app` es el servicio del perfil `dev`. En el perfil `evento` se llama `app-evento` y no trae dependencias de desarrollo (sin pruebas, Pint ni Larastan).
- En `dev`, `vendor/` vive en el volumen `api-vendor`, no en el `api/vendor` de tu disco (por rendimiento: [`docs/ENTORNO.md`](docs/ENTORNO.md) §10). `make up` lo instala si falta o si cambió `composer.lock`; `composer require`/`update` van dentro del contenedor y actualizan los dos. Si el entorno va lento, sigue el diagnóstico de esa misma sección, que también tiene la tabla de tiempos.

## 6. Convenciones de código
- **Idioma:** el dominio va en **español** (tablas, columnas, clases de negocio: `Pareja`, `Integrante`, `Tarjeta`, `Mesa`), según el glosario. La infraestructura de Laravel va en inglés (`Controller`, `Request`, `Policy`). Mensajes al usuario en español de México.
- **Capas:** controladores delgados → `FormRequest` valida → `Action` (un caso de uso por clase, en `api/app/Actions/<Modulo>/`) → modelos/consultas. Las reglas puras (categoría, avisos de edad, folio) viven en `api/app/Domain/<Modulo>/` **sin acceso a base de datos ni HTTP** y con pruebas unitarias.
- **Respuestas:** `API Resources`; nunca devolver modelos crudos.
- **Enums de PHP** para roles y estados. En la base: `varchar` + `CHECK`, no tipos ENUM nativos.
- **Tipos estrictos** (`declare(strict_types=1)`), tipos de retorno siempre, `readonly` donde aplique.
- **Zona horaria:** se guarda UTC (`timestamptz`); se muestra `America/Mexico_City` (`APP_DISPLAY_TIMEZONE`).
- Sin lógica en migraciones, rutas ni plantillas.

## 7. Seguridad y mínimo privilegio (innegociable)
- Todo está **denegado por defecto**. Cada endpoint declara el rol permitido, y el servidor lo valida (Policy + habilidad del token). Esconder un botón no es seguridad.
- Cada ruta nueva lleva `auth:sanctum` y declara su permiso de la **tabla central** con `ExigirPermiso::para(Modulo::..., Accion::...)`: los roles se autorizan ahí (`api/app/Domain/Acceso/MatrizPermisos.php`, la matriz del SRS §7), nunca con `if ($user->role === ...)` sueltos. Ver [`docs/API.md`](docs/API.md) §6. Una prueba falla si una ruta no lo hace.
- Autenticación **solo por token por dispositivo** (`Authorization: Bearer`). Sin sesiones ni cookies de SPA.
- Un capturador solo ve y modifica **parejas de su mesa**.
- `403` para rol sin permiso, `401` sin token. Nunca `404` para ocultar permisos salvo recursos de otra mesa.
- PIN: hash con el `Hash` de Laravel, límite de intentos y bloqueo temporal; mensajes de error que no revelan si el usuario existe.
- Nunca registres PIN, tokens ni datos personales completos en logs.
- **Nunca subas secretos.** `.env` y `api/.env` están en `.gitignore`; los dos `.env.example` solo traen valores de ejemplo.
- Los datos personales incluyen **menores de edad**. No se guardan copias de documentos ni fotografías; solo marcas de "recibido". Los datos de prueba son **falsos** (faker `es_MX`).

## 8. Datos
- **Borrado lógico siempre.** Prohibido `DELETE` sobre datos de negocio. Se usa `estado` + fecha + usuario + motivo.
- Cambios sensibles (categoría, tarjeta, estados, inactivaciones) escriben en **`bitacora`** con valor anterior y nuevo.
- Reglas de integridad en la **base de datos** (restricciones, únicos, llaves foráneas), no solo en PHP.
- Operaciones críticas (asignar tarjeta, generar folio) en **transacción** con bloqueo de fila.
- **Cambios de esquema** (`api/database/migrations/`): mientras no haya nada desplegado, se **edita la migración original** (y se recrea la base con `make fresh`). Cuando exista una base real, ya no se edita ninguna migración integrada: se crea una nueva.
- Los datos de referencia (estilos, categorías, mesas) y los usuarios de prueba van en **seeders idempotentes** (`api/database/seeders/`), no en migraciones.

## 9. API
- Prefijo `/api/v1`. Rutas y campos en español `snake_case`.
- Errores en formato `application/problem+json` con códigos estables (`tarjeta_ocupada`, etc.). Los mensajes de validación, en español de México (`es_MX`) dentro de la misma respuesta (pendiente de implementar).
- Avisos no bloqueantes (diferencia de edad, nombre duplicado) viajan en `avisos`, **no** como error.
- Altas con `Idempotency-Key`.
- **Cada endpoint se documenta con atributos de OpenAPI al crearlo**, incluidos roles, errores y ejemplos. La especificación base está en `api/app/OpenApi/ApiSpec.php`; `make docs` la genera. Pendiente: una verificación en CI de que el OpenAPI generado esté al día.

## 10. Pruebas (obligatorias)
- Viven en `api/tests/` y corren con `make test` (filtrar: `make test ARGS="--filter=..."`), contra la base `huapango_test`.
- Unitarias para `api/app/Domain`. De funcionalidad para cada endpoint (éxito, validación, permisos).
- **Prueba de matriz de permisos:** recorre rol × endpoint y compara con [`docs/SRS.md`](docs/SRS.md) §7.
- Casos mínimos de categoría: 16+18 → Adulto; 12+13 → Juvenil; 5+8 → rechazo; 12+12 → Infantil.
- Prueba de concurrencia: dos peticiones con la misma tarjeta; solo una gana.

## 11. Git, PR y changelog
- Ramas: `main` (estable, solo desde `develop` con etiqueta) y `develop` (integración). Trabajo en `feature/…`, `fix/…`, `docs/…`.
- **Todo por PR.** Nunca commits directos a `main` ni `develop`.
- Commits en **Conventional Commits** (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`, `ci:`, `build:`), descripción en español y alcance cuando aplique (`feat(api): …`, `chore(infra): …`).
- Cada PR actualiza [`CHANGELOG.md`](CHANGELOG.md) (sección *Unreleased*), pasa `make ci` y el check `gate` de CI (el único obligatorio).
- Un PR hace una cosa y es revisable (idealmente menos de 400 líneas).
- Detalles en [`CONTRIBUTING.md`](CONTRIBUTING.md).

## 12. Definición de terminado
- [ ] Cumple los requisitos citados del SRS (`RF-…`, `CA-…`).
- [ ] Pruebas nuevas y existentes pasan; `make ci` limpio.
- [ ] Permisos verificados por rol.
- [ ] Endpoint documentado en Swagger.
- [ ] Bitácora donde corresponde; sin borrados físicos.
- [ ] `CHANGELOG.md` y documentos actualizados.
- [ ] Sin secretos ni datos personales reales.

## 13. Lo que nunca debes hacer
- Inventar reglas del concurso o contradecir el SRS sin preguntar.
- Saltarte hooks, CI o la revisión.
- Ejecutar `php`, `composer` o `artisan` fuera del contenedor.
- Añadir dependencias sin justificar (licencia, mantenimiento, compatibilidad con Laravel 13 y PHP 8.4).
- Imprimir secretos fuera de `APP_ENV=local`.
- Exponer el puerto de la base de datos. No se publica en ningún perfil (se entra con `make psql`); si en desarrollo hace falta, se publica en un `docker-compose.override.yml` local y solo en `127.0.0.1`. En el perfil `evento`, nunca.

## 14. Cómo pedir trabajo a un agente
Cita el requisito (`RF-INS-06`), el criterio de aceptación (`CA-02`) y el documento. Ejemplo: "Implementa la regla de categoría de `RF-INS-06` en `api/app/Domain/Inscripcion`, con pruebas de `CA-02`. No toques la base de datos."

## 15. Guías adicionales
[`.ai/guidelines/docker.md`](.ai/guidelines/docker.md) · [`.ai/guidelines/postgres.md`](.ai/guidelines/postgres.md) · [`.ai/guidelines/api-seguridad.md`](.ai/guidelines/api-seguridad.md) · [`.ai/guidelines/herramientas-mcp.md`](.ai/guidelines/herramientas-mcp.md).

Viven en la raíz; el contenedor `dev` las monta en `/var/www/html/.ai/guidelines`, donde Laravel Boost las busca. Al cambiarlas, regenera `api/CLAUDE.md` con `docker compose exec app php artisan boost:update`. Además, consulta el MCP de Boost (`laravel-boost`, definido en `.mcp.json`) para la documentación de la versión instalada; requiere el perfil `dev` levantado. Cómo usar cada herramienta del MCP: [`herramientas-mcp.md`](.ai/guidelines/herramientas-mcp.md).
