# Guía de Docker

- Imágenes con **versión fija** (por ejemplo `postgres:17.x`); nunca `latest`. Dependabot propone las actualizaciones.
- `Dockerfile` **por etapas** (dependencias, construcción, ejecución). La imagen final no incluye herramientas de desarrollo en el perfil `evento`.
- Ejecutar como **usuario sin privilegios**, no como `root`.
- `HEALTHCHECK` en cada servicio; `depends_on` con condición de salud.
- **Sin secretos en imágenes ni en el repositorio.** Variables vía `.env` o secretos del compose.
- `.dockerignore` completo (`.git`, `.env`, `node_modules`, `storage/logs`, respaldos).
- **Volúmenes nombrados** para los datos de PostgreSQL; montajes del código solo en `dev`.
- El puerto de la base de datos: `127.0.0.1` en `dev`, **no se publica** en `evento`.
- `restart: unless-stopped` en `evento`. Límites de memoria y rotación de logs configurados.
- Una sola preocupación por contenedor (app, web, db).
- Usar `docker compose` (v2). Un `compose.yaml` con **perfiles** `dev` y `evento`.
- Las imágenes y dependencias de `composer` deben poder **empaquetarse** para trabajar sin internet (`make offline-pack`).
- Probar que la imagen construye en CI en cada PR.
