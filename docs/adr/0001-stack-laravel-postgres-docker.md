# ADR-0001 — Stack: Laravel 13, PostgreSQL y Docker

- **Estado:** Propuesto (pasa a *Aceptado* cuando el equipo lo apruebe en PR)
- **Fecha:** 30-nov-2026 · **Actualizado:** 1-dic-2026 (decisiones complementarias y ajuste al monorepo)
- **Reemplaza:** la sección de stack de [`ARQUITECTURA.md`](../ARQUITECTURA.md) v0.3 (Node.js, Fastify, SQLite)

## Contexto
El sistema operará el 5 y 6 de febrero de 2027 en una **red local sin internet**, con tabletas y celulares como clientes y una laptop (Windows) o mini PC (Linux) como servidor. El equipo son varias personas, todas en Windows, con experiencia en Laravel y Swagger. El primer ciclo cubre usuarios por rol y registro de parejas. Los datos incluyen **menores de edad**.

El código vive en un monorepo: el API en `api/` y el frontend en `web/` (pendiente, stack por definir).

## Decisión
| Tema | Decisión |
|---|---|
| Framework | **Laravel 13** sobre **PHP 8.4**, la única versión soportada: el sistema corre en nuestro contenedor (imagen `php:8.4-fpm-alpine`), así que no se mantiene compatibilidad con 8.3. Laravel 13 tiene soporte de correcciones hasta Q3 2027 y de seguridad hasta Q1 2028. |
| Base de datos | **PostgreSQL 17** (versión fija, última menor al crear el entorno). Soportada hasta noviembre de 2029. |
| Empaquetado | **Docker Compose** (`docker-compose.yml` en la raíz), con perfiles `dev` y `evento`, y un `Makefile` para todo el ciclo de vida. Funciona en Windows (Docker Desktop + WSL2) y en Linux. |
| Servicios | `db` (PostgreSQL), `app` / `app-evento` (PHP-FPM; uno por perfil) y `proxy` (Nginx). El nombre `web` queda para el frontend. Sin Redis en el ciclo 1. |
| Autenticación | **Sanctum** con un token por dispositivo (`Authorization: Bearer`) que **caduca a las 12 horas**; usuario + PIN de 6 dígitos con límite de intentos. **Sin sesiones ni cookies de SPA.** |
| Autorización | Enum de roles + Policies + habilidades de token. Sin Spatie. |
| Documentación de API | **l5-swagger** (atributos de PHP). Es lo que el equipo ya conoce. Swagger UI solo en `dev`; **apagado en el perfil `evento`**. |
| Errores y validación | `application/problem+json` con códigos estables; mensajes de validación en español de México (`es_MX`). |
| PDF | **barryvdh/laravel-dompdf**. |
| Pruebas | **Pest 4** (por ahora) contra PostgreSQL. |
| Esquema | Mientras no haya nada desplegado, los cambios de esquema se hacen **editando la migración original**; cuando exista una base real, con **migraciones nuevas**. |
| Agentes de IA | Laravel Boost dentro del contenedor: sus comandos se ejecutan siempre con `docker compose exec app php artisan boost:…`. |
| Entorno de trabajo | Windows: repositorio **dentro de WSL2 (Ubuntu)** con Docker Desktop. Git Bash queda como solución alterna. |
| Idioma | Dominio en español; infraestructura en inglés. |
| Licencia | Código **propietario** (`proprietary`). |
| Flujo | Git con `main`/`develop`, PR, Conventional Commits, `CHANGELOG.md`, GitHub Actions. |

## Alternativas consideradas
- **Node + Fastify + SQLite** (plan anterior): válido, pero el equipo trabaja en Laravel. Se descarta.
- **Scramble** para documentar: infiere desde el código y evita desfases, pero su interfaz es Stoplight, no Swagger UI. Se elige l5-swagger por conocimiento del equipo, mitigando el desfase con una verificación en CI.
- **Spatie permission**: los ocho roles son fijos y los permisos están en el SRS. Un enum con policies es más simple y más fácil de auditar.
- **Browsershot / Chromium para PDF**: mejor fidelidad, pero pesa mucho en Docker y complica el modo sin internet. Las hojas de confirmación son formularios sencillos; dompdf alcanza.
- **SQLite**: sin concurrencia real para varias mesas ni restricciones avanzadas. Se descarta.
- **Matriz PHP 8.3 / 8.4**: no aporta, porque el sistema solo corre en nuestra imagen. Se soporta únicamente 8.4.
- **Sesiones y cookies de SPA de Sanctum**: no hacen falta; cada dispositivo usa su propio token.

## Consecuencias
**Buenas:** stack conocido, restricciones fuertes en la base, entorno reproducible, API documentada.
**Costos y riesgos:**
- Docker en Windows depende de Docker Desktop y WSL2; el arranque tras un apagón debe probarse. Mitigación: perfil `evento` con reinicio automático, laptop de reserva y simulacro de corte de luz. En Linux es más estable.
- **Operación sin internet:** las imágenes y dependencias se empaquetan antes del evento (pendiente: objetivo de `make` para hacerlo).
- dompdf soporta CSS limitado; las plantillas usan tablas y estilos simples.
- l5-swagger exige mantener atributos; se mitiga con CI (pendiente: verificación del OpenAPI generado).
- Con tokens de 12 horas, un dispositivo que trabaje más de ese tiempo debe volver a iniciar sesión.

**Decididas y pendientes de implementar** (cada una en su propia tarea):
1. Caducidad de 12 horas de los tokens (`expiration` de Sanctum).
2. Swagger UI apagado en el perfil `evento`.
3. Mensajes de validación en `es_MX` con respuestas `application/problem+json`.
4. Quitar PHP 8.3 de la configuración que aún lo declara (requisito de Composer y matriz de CI).

## Qué se conserva de la arquitectura anterior
Las reglas de negocio, el borrado lógico, la bitácora, los respaldos, la impresión de hojas, el trabajo sin red en las tabletas (cola local con folio idempotente) y el tiempo real. **Tiempo real** (pantallas de jurado, maestro y pública) se resolverá en ciclos posteriores, con Laravel Reverb o consulta periódica; no se decide ahora.

## Pendiente de confirmar por el equipo
1. PostgreSQL 17 frente a 18.
2. Dominio en español en tablas y clases.
3. Que `concurso_id` esté presente en las tablas desde el inicio (reutilización del sistema).
