# Guía de Docker

- Imágenes con **versión fija** (por ejemplo `postgres:17.12-alpine3.24`); nunca `latest`. Dependabot propondrá las actualizaciones (pendiente de configurar).
- `api/Dockerfile` **por etapas** (`base`, `dev`, `build`, `prod`). La imagen `prod`, la del perfil `evento`, no incluye herramientas de desarrollo.
- Ejecutar como **usuario sin privilegios**, no como `root`.
- `HEALTHCHECK` en cada servicio; `depends_on` con condición de salud.
- **Sin secretos en imágenes ni en el repositorio.** Variables vía `.env` (raíz, Compose) y `api/.env` (Laravel).
- `api/.dockerignore` completo (`.git`, `.env`, `vendor/`, `node_modules`, `storage/logs`, pruebas y archivos de agentes).
- **Volúmenes nombrados** para los datos de PostgreSQL (`db-data`); montajes del código solo en `dev`.
- El puerto de la base de datos **no se publica** en ningún perfil (se entra con `make psql`). Si en `dev` hace falta, se publica en un `docker-compose.override.yml` local (fuera de Git) y solo en `127.0.0.1`; en `evento`, nunca.
- `restart: unless-stopped` (todos los servicios). Límites de memoria y rotación de logs configurados (pendiente: aún no están en `docker-compose.yml`).
- Una sola preocupación por contenedor: `db`, `app` / `app-evento` (PHP-FPM, uno por perfil), `proxy` (Nginx) y, cuando exista el frontend, `web`.
- Usar `docker compose` (v2). Un solo `docker-compose.yml` en la raíz con **perfiles** `dev` y `evento` (uno a la vez, con `COMPOSE_PROFILES` en `.env`).
- Las imágenes y dependencias de `composer` deben poder **empaquetarse** para trabajar sin internet (pendiente: objetivo de `make` para hacerlo).
- Comandos dentro del contenedor con `docker compose exec app ...` (perfil `dev`), nunca en el host.
- Probar que las imágenes construyen en CI (job `docker-build`, objetivos `dev` y `prod`).
