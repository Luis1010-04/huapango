# Guía de contribución

Gracias por colaborar. Este proyecto prepara el sistema del **XLII Concurso Nacional de Huapango Profesional (5 y 6 de febrero de 2027)**. Un error aquí afecta a personas reales, incluidos menores de edad, así que cuidamos mucho el proceso.

## 1. Antes de empezar
1. Lee [`docs/SRS.md`](docs/SRS.md) y [`docs/GLOSARIO.md`](docs/GLOSARIO.md).
2. Configura tu entorno con [`docs/ENTORNO.md`](docs/ENTORNO.md). En Windows, el repositorio va **dentro de WSL2 (Ubuntu)** con Docker Desktop.
3. Ejecuta `make setup` y abre `http://localhost:8080/api/documentation`.

El repositorio es un monorepo: el API (Laravel) vive en `api/` y el frontend irá en `web/` (pendiente, stack por definir). Todos los comandos se ejecutan desde la raíz con `make`; lo que no tenga objetivo se corre en el contenedor con `docker compose exec app ...` (nunca `php`, `composer` ni `artisan` en tu máquina).

## 2. Ramas
| Rama | Uso |
|---|---|
| `main` | Estable. Solo recibe PR desde `develop` (versión etiquetada) o `hotfix/*`. |
| `develop` | Integración. Todo PR de trabajo apunta aquí. |
| `feature/<tema>` | Funcionalidad nueva. Ej.: `feature/registro-parejas` |
| `fix/<tema>` | Corrección de un error. |
| `docs/<tema>` | Solo documentación. |
| `hotfix/<tema>` | Urgente sobre `main`; se integra también a `develop`. |

Protecciones (configurar en GitHub): sin commits directos, PR obligatorio, al menos 1 aprobación, verificaciones de CI obligatorias, rama actualizada antes de integrar, sin *force push*.

## 3. Commits
Formato: `tipo(alcance): descripción en español`.
Tipos: `feat`, `fix`, `docs`, `refactor`, `test`, `chore`, `ci`, `build`.
Alcance: la parte del monorepo (`api`, `web`, `infra`) o el módulo (`inscripcion`, `tarjetas`).
Ejemplos: `feat(inscripcion): calcular categoría por integrante mayor` · `fix(tarjetas): evitar doble asignación concurrente` · `chore(infra): fijar versión de nginx`.

## 4. Pull requests
- Un PR, una cosa; revisable en menos de 30 minutos.
- Usa la plantilla [`.github/pull_request_template.md`](.github/pull_request_template.md).
- Enlaza el requisito (`RF-…`) y el criterio de aceptación (`CA-…`).
- **Squash merge** hacia `develop`. **Merge commit** de `develop` a `main`, con etiqueta.
- Quien autoriza no es quien escribe: no apruebes tu propio PR.

### Lista de revisión
- [ ] ¿Cumple el SRS? ¿Se actualizó el SRS si la regla cambió?
- [ ] ¿Permisos por rol correctos y probados?
- [ ] ¿Sin borrados físicos? ¿Bitácora donde toca?
- [ ] ¿Migraciones reversibles y sin datos de negocio? ¿Se siguió la regla de §7 (editar la original o crear una nueva)?
- [ ] ¿Pruebas relevantes (incluida la matriz de permisos)?
- [ ] ¿Endpoint documentado con atributos de OpenAPI y `make docs` sin errores?
- [ ] ¿CHANGELOG actualizado?
- [ ] ¿Sin secretos ni datos reales?

## 5. Changelog
Archivo [`CHANGELOG.md`](CHANGELOG.md) en formato [Keep a Changelog](https://keepachangelog.com/es-ES/1.1.0/). Cada PR agrega líneas en `## [Unreleased]` bajo: `Added`, `Changed`, `Fixed`, `Removed`, `Security`. Al publicar una versión, *Unreleased* pasa a `## [x.y.z] - AAAA-MM-DD`.

## 6. Versionado y lanzamientos
SemVer. Antes del evento: `0.x`. Se lanza con un PR `develop → main`, se etiqueta `vX.Y.Z` y se actualiza el changelog. **Congelamiento de código** una semana antes del evento: solo correcciones críticas.

## 7. Migraciones
Viven en `api/database/migrations/`.
- **Mientras no haya nada desplegado**, un cambio de esquema se hace **editando la migración original** y recreando la base con `make fresh`.
- **Cuando exista una base real** (datos que haya que conservar), ya no se edita ninguna migración integrada: se crea una nueva.
- Nombres claros (`crear_tabla_parejas`, `agregar_origen_a_parejas`).
- Reversibles cuando sea posible; sin datos de negocio dentro.
- Restricciones (`CHECK`, `UNIQUE`, llaves foráneas) en la base de datos.
- Revisa [`.ai/guidelines/postgres.md`](.ai/guidelines/postgres.md).

## 8. Cambios a las reglas del concurso
1. Abre un PR de **documentación** modificando `docs/SRS.md` (y lo que aplique).
2. Se revisa con el responsable del proyecto.
3. Después (o junto) va el código.
Si el código y el SRS difieren, gana el SRS hasta que el SRS cambie.

## 9. Trabajo con agentes de IA
- Los agentes siguen [`AGENTS.md`](AGENTS.md). Revisa su salida como la de cualquier colaborador.
- Pídeles cambios pequeños y cita requisitos.
- No pegues datos personales reales en ningún asistente.

## 10. Seguridad
No subas `.env` ni `api/.env`, llaves, volcados de base de datos (`backups/`) ni el CSV real del pre-registro. Si subiste algo por error, **avisa de inmediato**: se rota el secreto, no basta con borrar el commit.

## 11. Licencia
El código es **propietario** (licencia `proprietary`) y el repositorio es privado.
