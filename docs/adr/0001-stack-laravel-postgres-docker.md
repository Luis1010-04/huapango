# ADR-0001 — Stack: Laravel 13, PostgreSQL y Docker

- **Estado:** Propuesto (pasa a *Aceptado* cuando el equipo lo apruebe en PR)
- **Fecha:** 30-nov-2026
- **Reemplaza:** la sección de stack de `ARQUITECTURA.md` v0.3 (Node.js, Fastify, SQLite)

## Contexto
El sistema operará el 5 y 6 de febrero de 2027 en una **red local sin internet**, con tabletas y celulares como clientes y una laptop (Windows) o mini PC (Linux) como servidor. El equipo son varias personas, todas en Windows, con experiencia en Laravel y Swagger. El primer ciclo cubre usuarios por rol y registro de parejas. Los datos incluyen **menores de edad**.

## Decisión
| Tema | Decisión |
|---|---|
| Framework | **Laravel 13** (requiere PHP 8.3 como mínimo; usamos **PHP 8.4**, que Laravel 14 pedirá). Soporte de correcciones hasta Q3 2027 y de seguridad hasta Q1 2028. |
| Base de datos | **PostgreSQL 17** (versión fija, última menor al crear el entorno). Soportada hasta noviembre de 2029. |
| Empaquetado | **Docker Compose**, con perfiles `dev` y `evento`. Funciona en Windows (Docker Desktop + WSL2) y en Linux. |
| Servicios | `app` (PHP-FPM), `web` (Nginx), `db` (PostgreSQL). Sin Redis en el ciclo 1. |
| Autenticación | **Sanctum** con tokens por dispositivo; usuario + PIN de 6 dígitos con límite de intentos. |
| Autorización | Enum de roles + Policies + habilidades de token. Sin Spatie. |
| Documentación de API | **l5-swagger** (atributos de PHP). Es lo que el equipo ya conoce. |
| PDF | **barryvdh/laravel-dompdf**. |
| Pruebas | Pest contra PostgreSQL. |
| Idioma | Dominio en español; infraestructura en inglés. |
| Flujo | Git con `main`/`develop`, PR, Conventional Commits, `CHANGELOG.md`, GitHub Actions. |

## Alternativas consideradas
- **Node + Fastify + SQLite** (plan anterior): válido, pero el equipo trabaja en Laravel. Se descarta.
- **Scramble** para documentar: infiere desde el código y evita desfases, pero su interfaz es Stoplight, no Swagger UI. Se elige l5-swagger por conocimiento del equipo, mitigando el desfase con una verificación en CI.
- **Spatie permission**: los ocho roles son fijos y los permisos están en el SRS. Un enum con policies es más simple y más fácil de auditar.
- **Browsershot / Chromium para PDF**: mejor fidelidad, pero pesa mucho en Docker y complica el modo sin internet. Las hojas de confirmación son formularios sencillos; dompdf alcanza.
- **SQLite**: sin concurrencia real para varias mesas ni restricciones avanzadas. Se descarta.

## Consecuencias
**Buenas:** stack conocido, restricciones fuertes en la base, entorno reproducible, API documentada.
**Costos y riesgos:**
- Docker en Windows depende de Docker Desktop y WSL2; el arranque tras un apagón debe probarse. Mitigación: perfil `evento` con reinicio automático, laptop de reserva y simulacro de corte de luz. En Linux es más estable.
- **Operación sin internet:** las imágenes y dependencias se empaquetan antes del evento (`make offline-pack`).
- dompdf soporta CSS limitado; las plantillas usan tablas y estilos simples.
- l5-swagger exige mantener atributos; se mitiga con CI.

## Qué se conserva de la arquitectura anterior
Las reglas de negocio, el borrado lógico, la bitácora, los respaldos, la impresión de hojas, el trabajo sin red en las tabletas (cola local con folio idempotente) y el tiempo real. **Tiempo real** (pantallas de jurado, maestro y pública) se resolverá en ciclos posteriores, con Laravel Reverb o consulta periódica; no se decide ahora.

## Pendiente de confirmar por el equipo
1. PostgreSQL 17 frente a 18.
2. Dominio en español en tablas y clases.
3. Que `concurso_id` esté presente en las tablas desde el inicio (reutilización del sistema).
