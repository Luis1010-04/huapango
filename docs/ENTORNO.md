# Entorno de trabajo

Versión 0.1 · 30-nov-2026. Sin código: pasos, objetivos de `make` y reglas.

## 1. Requisitos (Windows)
1. Windows 10/11 con **WSL2** y una distribución **Ubuntu**.
2. **Docker Desktop** con integración WSL2 activada para Ubuntu.
3. **Git**, dentro de WSL.
4. `make`, dentro de WSL (`build-essential`).
5. Un editor con soporte WSL (VS Code o PhpStorm).

**Regla clave:** clona el repositorio **dentro del sistema de archivos de WSL** (por ejemplo `~/proyectos/huapango-api`), no en `C:\`. En `C:\` la lectura de archivos desde Docker es mucho más lenta.

Linux: Docker Engine + Docker Compose v2 + `make`.

## 2. Primer arranque
1. Clonar el repositorio.
2. `make setup`.
3. Abrir `http://localhost:8080/api/documentation` y pulsar **Authorize** con el token del usuario deseado.

### Qué hace `make setup`
1. Copia `.env.example` a `.env` si no existe.
2. Genera `APP_KEY` y las contraseñas de la base de datos, y las escribe en `.env`.
3. Construye las imágenes y levanta los servicios.
4. Espera a que la base de datos esté sana.
5. Ejecuta migraciones y seeders.
6. Imprime **una sola vez** usuarios, PIN y tokens de desarrollo (solo en `local`).
7. Genera el JSON de Swagger.

## 3. Servicios de Docker
| Servicio | Función | Puerto |
|---|---|---|
| `app` | PHP-FPM con la aplicación | interno |
| `web` | Nginx | 8080 |
| `db` | PostgreSQL 17 | solo `127.0.0.1:5432` en `dev`; **sin publicar** en `evento` |

**Perfiles:** `dev` (código montado, depuración, puerto de base de datos en local) y `evento` (código dentro de la imagen, sin depuración, reinicio automático, sin puertos de base de datos).

## 4. Objetivos de `make`
| Objetivo | Para qué |
|---|---|
| `help` | Lista los objetivos |
| `setup` | Primer arranque completo |
| `up` / `down` / `restart` | Levantar, bajar, reiniciar servicios |
| `build` | Construir imágenes |
| `ps` / `logs` | Estado y registros |
| `shell` | Terminal dentro del contenedor `app` |
| `tinker` | Consola de Laravel |
| `psql` | Consola de PostgreSQL |
| `migrate` / `seed` | Migraciones y seeders |
| `fresh` | Reiniciar la base (solo `local`): migra, siembra e imprime credenciales |
| `test` | Pruebas |
| `lint` / `lint-fix` | Revisar o corregir estilo (Pint) |
| `analyse` | Análisis estático (Larastan) |
| `docs` | Generar el JSON de Swagger |
| `docs-check` | Falla si el JSON generado difiere del comprometido |
| `ci` | `lint` + `analyse` + `test` + `docs-check` |
| `backup` / `restore` | Respaldo y restauración de la base |
| `offline-pack` | Guardar imágenes para operar sin internet |
| `clean` | Limpiar contenedores y volúmenes (pide confirmación) |

## 5. Variables de entorno (`.env.example`)
Solo valores de ejemplo; las claves reales se generan en `setup`.

| Variable | Uso |
|---|---|
| `APP_NAME`, `APP_ENV`, `APP_DEBUG`, `APP_URL` | General (`APP_DEBUG=false` en `evento`) |
| `APP_KEY` | Se genera |
| `APP_TIMEZONE=America/Mexico_City`, `APP_LOCALE=es`, `APP_FAKER_LOCALE=es_MX` | Regionalización |
| `DB_CONNECTION=pgsql`, `DB_HOST=db`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` | Base de datos (`DB_PASSWORD` se genera) |
| `CONCURSO_CLAVE=NF27` | Concurso activo |
| `LOGIN_MAX_INTENTOS`, `LOGIN_BLOQUEO_MINUTOS` | Protección del PIN (5 y 5 por defecto) |
| `SANCTUM_TOKEN_EXPIRATION` | Vacío = no caduca |
| `SEED_PRINT_CREDENTIALS` | `true` solo en desarrollo |
| `L5_SWAGGER_GENERATE_ALWAYS` | `true` solo en desarrollo |

`.env` **nunca** se sube al repositorio.

## 6. Archivos del repositorio
- `.gitattributes` y `.editorconfig`: fuerzan saltos de línea **LF**. Si no, los scripts fallan dentro de los contenedores.
- `.dockerignore`, `Dockerfile` por etapas, `compose.yaml`, `Makefile`.
- `.ai/guidelines/`: guías para agentes.
- `.github/`: plantilla de PR, flujos de Actions, `CODEOWNERS`, Dependabot.

## 7. Integración continua (GitHub Actions)
Se ejecuta en cada PR hacia `develop` y `main`, y en cada push a esas ramas.

| Trabajo | Qué verifica |
|---|---|
| `lint` | Pint |
| `analyse` | Larastan |
| `test` | Pest con PostgreSQL como servicio; matriz PHP 8.3 y 8.4 |
| `docs-check` | El OpenAPI generado coincide con el comprometido |
| `security` | `composer audit` |
| `docker-build` | Que la imagen construya |
| `changelog` | Que el PR modifique `CHANGELOG.md` |

En CI **no se imprimen secretos ni credenciales**; las claves son efímeras. Verificaciones obligatorias en la protección de ramas.

## 8. Operación sin internet (día del evento)
1. Construir las imágenes y ejecutar `make offline-pack` con internet.
2. Cargar las imágenes en el equipo servidor (laptop o mini PC) y verificar que arranque **sin red**.
3. Perfil `evento`, con reinicio automático de contenedores.
4. Windows: Docker Desktop configurado para iniciar con la sesión, y la sesión con inicio automático. **Probar un corte de luz.**
5. Respaldo de la base cada pocos minutos a un USB (`make backup` programado) y laptop de reserva con la misma instalación.
6. UPS para el servidor y el router.
7. Reloj del servidor correcto (se usa en folios, bitácora y reportes).

## 9. Problemas comunes
| Síntoma | Causa probable |
|---|---|
| Todo va muy lento | Repositorio en `C:\` en vez de WSL |
| `bad interpreter` o `^M` | Saltos de línea CRLF |
| Puerto ocupado | Otro servicio en 8080 o 5432 |
| Docker se queda sin memoria | Limitar o aumentar memoria de WSL2 |
| No aparece Swagger | Falta `make docs` o `L5_SWAGGER_GENERATE_ALWAYS` |
