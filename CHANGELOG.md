# Changelog

Todos los cambios relevantes de este proyecto se documentan en este archivo.

El formato se basa en [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/)
y el proyecto se adhiere a [Versionado Semántico](https://semver.org/lang/es/).

## [Unreleased]

### Added

- Esqueleto del monorepo: `api/` (Laravel 13), `web/` (pendiente), `docs/`, `docs/adr/`, `.ai/guidelines/`.
- API únicamente bajo el prefijo `/api/v1`, con Laravel Sanctum, l5-swagger (atributos PHP) y laravel-dompdf.
- Docker Compose con PostgreSQL 17, PHP-FPM 8.4 y Nginx (puerto 8080); perfiles `dev` y `evento`,
  healthchecks, política de reinicio y volumen persistente para la base.
- Dockerfile multietapa (`dev` y `prod`) con usuario no root y sin secretos en la imagen.
- Configuración en UTC con visualización en America/Mexico_City e idioma es-MX (ICU `es-MX` en PostgreSQL).
- Esqueleto de `DevelopmentSeeder` con salvaguarda (`APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`).
- Pruebas con Pest contra PostgreSQL real, Pint y Larastan (nivel 8).
- Laravel Boost para Claude Code con servidor MCP vía Docker.
- Makefile con objetivos para el ciclo de vida, calidad, respaldos y limpieza.
- Workflow de CI para el API con filtros por ruta: lint, análisis, pruebas (PHP 8.3 y 8.4), auditoría y
  construcción de imágenes.
