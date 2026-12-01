# AGENTS.md — Guía para agentes de código y colaboradores

> Este archivo lo leen los agentes de IA (Claude Code, Codex, Cursor, etc.) y las personas del equipo. **Todo lo que está fuera del bloque `<laravel-boost-guidelines>` lo mantenemos a mano.** El bloque lo genera `php artisan boost:install` / `boost:update`; no lo edites.

## 1. Rol y actitud
Actúa como **ingeniero/a senior de software**. Antes de escribir código: lee el requerimiento, propón el enfoque, señala riesgos y haz preguntas si algo es ambiguo. No inventes reglas del concurso. Si tu cambio contradice un documento de `docs/`, **detente y pregunta**.

## 2. Fuentes de verdad (en orden de autoridad)
1. `docs/convocatoria/` — Convocatoria 2027 (reglas del concurso).
2. `docs/SRS.md` — Qué debe hacer el sistema. **Manda sobre cualquier otro documento técnico.**
3. `docs/GLOSARIO.md` — Significado de cada término. Usa estos nombres.
4. `docs/DATABASE.md`, `docs/API.md`, `docs/adr/` — Decisiones técnicas vigentes.
5. `docs/REQUERIMIENTOS.md`, `docs/DISENO.md`, `docs/ARQUITECTURA.md` — Contexto histórico. **Del ARQUITECTURA.md solo siguen vigentes las reglas de negocio; el stack lo reemplaza `docs/adr/0001`.**

Los documentos cambian con el proyecto. Un cambio de reglas se hace por PR **sobre el documento** antes o junto con el código.

## 3. Stack (no cambiar sin ADR)
| Pieza | Decisión |
|---|---|
| Lenguaje / framework | PHP 8.4 (mínimo 8.3), Laravel 13 |
| Base de datos | PostgreSQL 17 (versión fija) en Docker |
| Autenticación | Laravel Sanctum, usuario + PIN de 6 dígitos, un token por dispositivo |
| Autorización | Enum de roles + Policies. **Sin paquete de permisos.** |
| Documentación API | l5-swagger (atributos de PHP / swagger-php), Swagger UI en `/api/documentation` |
| PDF | barryvdh/laravel-dompdf (plantillas Blade, sin recursos remotos) |
| Pruebas | Pest, contra **PostgreSQL real** (no SQLite) |
| Estilo / análisis | Laravel Pint, Larastan |
| Entorno | Docker Compose + Makefile (WSL2 en Windows) |

## 4. Comandos (siempre vía `make`; ver `docs/ENTORNO.md`)
`make setup` · `make up` · `make down` · `make fresh` · `make migrate` · `make seed` · `make test` · `make lint` · `make analyse` · `make docs` · `make ci` · `make shell` · `make psql` · `make logs`
Nunca ejecutes `php`, `composer` ni `artisan` fuera del contenedor.

## 5. Convenciones de código
- **Idioma:** el dominio va en **español** (tablas, columnas, clases de negocio: `Pareja`, `Integrante`, `Tarjeta`, `Mesa`), según el glosario. La infraestructura de Laravel va en inglés (`Controller`, `Request`, `Policy`). Mensajes al usuario en español de México.
- **Capas:** controladores delgados → `FormRequest` valida → `Action` (un caso de uso por clase, en `app/Actions/<Modulo>/`) → modelos/consultas. Las reglas puras (categoría, avisos de edad, folio) viven en `app/Domain/<Modulo>/` **sin acceso a base de datos ni HTTP** y con pruebas unitarias.
- **Respuestas:** `API Resources`; nunca devolver modelos crudos.
- **Enums de PHP** para roles y estados. En la base: `varchar` + `CHECK`, no tipos ENUM nativos.
- **Tipos estrictos** (`declare(strict_types=1)`), tipos de retorno siempre, `readonly` donde aplique.
- **Zona horaria:** se guarda UTC (`timestamptz`); se muestra `America/Mexico_City`.
- Sin lógica en migraciones, rutas ni plantillas.

## 6. Seguridad y mínimo privilegio (innegociable)
- Todo está **denegado por defecto**. Cada endpoint declara el rol permitido, y el servidor lo valida (Policy + habilidad del token). Esconder un botón no es seguridad.
- Un capturador solo ve y modifica **parejas de su mesa**.
- `403` para rol sin permiso, `401` sin token. Nunca `404` para ocultar permisos salvo recursos de otra mesa.
- PIN: hash con el `Hash` de Laravel, límite de intentos y bloqueo temporal; mensajes de error que no revelan si el usuario existe.
- Nunca registres PIN, tokens ni datos personales completos en logs.
- **Nunca subas secretos.** `.env` está en `.gitignore`; `.env.example` solo trae valores de ejemplo.
- Los datos personales incluyen **menores de edad**. No se guardan copias de documentos ni fotografías; solo marcas de "recibido". Los datos de prueba son **falsos** (faker `es_MX`).

## 7. Datos
- **Borrado lógico siempre.** Prohibido `DELETE` sobre datos de negocio. Se usa `estado` + fecha + usuario + motivo.
- Cambios sensibles (categoría, tarjeta, estados, inactivaciones) escriben en **`bitacora`** con valor anterior y nuevo.
- Reglas de integridad en la **base de datos** (restricciones, únicos, llaves foráneas), no solo en PHP.
- Operaciones críticas (asignar tarjeta, generar folio) en **transacción** con bloqueo de fila.
- **Nunca edites una migración ya integrada a `develop`.** Se crea otra.
- Los datos de referencia (estilos, categorías, mesas) y los usuarios de prueba van en **seeders idempotentes**, no en migraciones.

## 8. API
- Prefijo `/api/v1`. Rutas y campos en español `snake_case`.
- Errores en formato `application/problem+json` con códigos estables (`tarjeta_ocupada`, etc.).
- Avisos no bloqueantes (diferencia de edad, nombre duplicado) viajan en `avisos`, **no** como error.
- Altas con `Idempotency-Key`.
- **Cada endpoint se documenta con atributos de OpenAPI al crearlo**, incluidos roles, errores y ejemplos. CI falla si el JSON generado no coincide con el comprometido.

## 9. Pruebas (obligatorias)
- Unitarias para `app/Domain`. De funcionalidad para cada endpoint (éxito, validación, permisos).
- **Prueba de matriz de permisos:** recorre rol × endpoint y compara con `docs/SRS.md` §7.
- Casos mínimos de categoría: 16+18 → Adulto; 12+13 → Juvenil; 5+8 → rechazo; 12+12 → Infantil.
- Prueba de concurrencia: dos peticiones con la misma tarjeta; solo una gana.

## 10. Git, PR y changelog
- Ramas: `main` (estable, solo desde `develop` con etiqueta) y `develop` (integración). Trabajo en `feature/…`, `fix/…`, `docs/…`.
- **Todo por PR.** Nunca commits directos a `main` ni `develop`.
- Commits en **Conventional Commits** (`feat:`, `fix:`, `docs:`, `refactor:`, `test:`, `chore:`, `ci:`, `build:`), descripción en español.
- Cada PR actualiza `CHANGELOG.md` (sección *Unreleased*) y pasa `make ci`.
- Un PR hace una cosa y es revisable (idealmente menos de 400 líneas).

## 11. Definición de terminado
- [ ] Cumple los requisitos citados del SRS (`RF-…`, `CA-…`).
- [ ] Pruebas nuevas y existentes pasan; `make ci` limpio.
- [ ] Permisos verificados por rol.
- [ ] Endpoint documentado en Swagger.
- [ ] Bitácora donde corresponde; sin borrados físicos.
- [ ] `CHANGELOG.md` y documentos actualizados.
- [ ] Sin secretos ni datos personales reales.

## 12. Lo que nunca debes hacer
- Inventar reglas del concurso o contradecir el SRS sin preguntar.
- Saltarte hooks, CI o la revisión.
- Añadir dependencias sin justificar (licencia, mantenimiento, compatibilidad con Laravel 13 y PHP 8.3+).
- Imprimir secretos fuera de `APP_ENV=local`.
- Exponer el puerto de la base de datos fuera de `127.0.0.1` en desarrollo, o en absoluto en el entorno de evento.

## 13. Cómo pedir trabajo a un agente
Cita el requisito (`RF-INS-06`), el criterio de aceptación (`CA-02`) y el documento. Ejemplo: "Implementa la regla de categoría de `RF-INS-06` en `app/Domain/Inscripcion`, con pruebas de `CA-02`. No toques la base de datos."

## 14. Guías adicionales
`.ai/guidelines/docker.md` · `.ai/guidelines/postgres.md` · `.ai/guidelines/api-seguridad.md`. Laravel Boost las incluye al ejecutar `boost:install`; el agente debe además consultar su MCP (`laravel-boost`) para la documentación de la versión instalada.
