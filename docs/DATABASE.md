# Diseño de base de datos — Ciclo 1

Versión 0.1 · 30-nov-2026 · Complementa [`SRS.md`](SRS.md) v1.2 (§5.3, §6) y [`adr/0001`](adr/0001-stack-laravel-postgres-docker.md).
Motor: PostgreSQL 17. Migraciones de Laravel en `api/database/migrations/`; seeders en `api/database/seeders/`. Sin código: aquí solo el diseño.

## 1. Convenciones
- Tablas y columnas en **español `snake_case`**, plural para tablas (`parejas`), salvo `users` y `personal_access_tokens`, que mantienen el nombre del framework.
- Llave primaria: `id` bigint de identidad. Las entidades expuestas llevan además `uuid`.
- Fechas: `timestamptz` en UTC. Dinero: `numeric(10,2)`.
- Estados: `varchar` + `CHECK` (no tipos ENUM nativos).
- **Borrado lógico:** columna `estado` y datos de inactivación; **no** se usa `SoftDeletes`. Ninguna tabla de negocio permite `DELETE`.
- `concurso_id` en todas las tablas de negocio, para reutilizar el sistema en otros concursos o ediciones.
- Texto normalizado (`*_norm`): minúsculas, sin acentos, espacios colapsados. Sirve para duplicados, sugerencias y repartir bloques.
- **Cambios de esquema:** mientras no haya nada desplegado, se edita la migración original (y se recrea la base con `make fresh`); cuando exista una base real, solo migraciones nuevas.

## 2. Extensiones
`unaccent` (normalizar), `pg_trgm` (sugerencias y duplicados), `btree_gist` (evitar rangos traslapados). Se activan en la primera migración; vienen en la imagen oficial.

## 3. Diagrama

```mermaid
erDiagram
  concursos ||--o{ estilos : tiene
  concursos ||--o{ categorias : tiene
  concursos ||--o{ mesas : tiene
  categorias ||--o{ mesas : atiende
  mesas ||--o{ users : "capturadores"
  concursos ||--o{ tarjetas : tiene
  mesas ||--o{ tarjetas : "rango"
  concursos ||--o{ parejas : tiene
  estilos ||--o{ parejas : compite
  categorias ||--o{ parejas : clasifica
  mesas ||--o{ parejas : registra
  tarjetas ||--o| parejas : asignada
  users ||--o{ parejas : captura
  parejas ||--|{ integrantes : "2"
  users ||--o{ personal_access_tokens : tokens
  users ||--o{ bitacora : acciones
```

## 4. Tablas

### concursos
`id`, `clave` (único, ej. `NF27`), `nombre`, `edicion`, `fecha_inicio`, `fecha_fin`, **`fecha_corte_edad`**, **`cuota_inscripcion`**, **`diferencia_edad_maxima`** (4), `total_tarjetas` (450), `activo`, timestamps.

### estilos
`id`, `concurso_id`, `clave`, `nombre`, `orden`, `activo`. Único `(concurso_id, clave)`.

### categorias
`id`, `concurso_id`, `clave`, `nombre`, `edad_min`, `edad_max` (nulo = sin tope), `orden`, `activo`.
Restricciones: `edad_min >= 0`; `edad_max` nulo o `>= edad_min`; **rangos de edad sin traslape** dentro del concurso (exclusión con `btree_gist`). Único `(concurso_id, clave)`.

### mesas
`id`, `concurso_id`, `categoria_id`, `nombre`, `tarjeta_desde`, `tarjeta_hasta`, `activo`.
Restricciones: `tarjeta_desde <= tarjeta_hasta`; **rangos de tarjetas sin traslape** dentro del concurso. Único `(concurso_id, nombre)`.

### users
`id`, `username` (único, minúsculas), `nombre`, `password` (**hash del PIN**; se llama así por compatibilidad con Laravel, el API lo llama `pin`), `role`, `mesa_id` (nulo), `estado` (`activo`/`inactivo`), `intentos_fallidos`, `bloqueado_hasta`, `ultimo_acceso_at`, `created_by`, timestamps.
Restricciones: `role` ∈ {administrador_tecnico, encargado_evento, organizador, auditor, jurado, maestro_ceremonia, capturador, cobrador}; **`(role = 'capturador')` si y solo si `mesa_id` no es nulo**.

### personal_access_tokens
Tabla estándar de Sanctum. `name` = nombre del dispositivo, `abilities` según el rol. Caducan a las **12 horas** de emitirse: lo aplica la configuración global de Sanctum (`expiration`, variable `SANCTUM_TOKEN_EXPIRATION`) a partir de `created_at`, así que `expires_at` queda nulo; solo serviría para acortar el plazo de un token concreto. Además se revocan al cerrar sesión o al inactivar al usuario.

### tarjetas
`id`, `concurso_id`, `numero`, `mesa_id` (nulo = reserva central), `estado` (`libre`/`asignada`/`anulada`), `motivo_anulacion`, timestamps. Único `(concurso_id, numero)`. Se **precargan** del 1 a `total_tarjetas` con el seeder, según los rangos de las mesas.
Regla: un número entregado **nunca se reutiliza**; si algo se anula, queda `anulada`.

### parejas
| Columna | Notas |
|---|---|
| `id`, `uuid` | `uuid` es la referencia pública |
| `concurso_id`, `estilo_id` | |
| `folio` | Único por concurso. Legible: clave + consecutivo, ej. `NF27-00123` |
| `tarjeta_id` | Único, `NOT NULL` desde `registrada` |
| `mesa_id` | Mesa donde se registró |
| `categoria_id` | Categoría vigente |
| `categoria_calculada_id` | La que propuso el sistema |
| `categoria_origen` | `sistema` / `capturador` |
| `categoria_observacion` | **Obligatoria** si el origen es `capturador` (`CHECK`) |
| `promedio_edad`, `diferencia_edad` | Guardados al registrar |
| `municipio`, `municipio_norm` | Texto libre |
| `grupo`, `grupo_norm` | Texto libre, opcional |
| `telefono`, `observaciones` | |
| `origen_registro` | `mesa` / `preregistro` |
| `estado_inscripcion` | Ver §5 |
| `estado` | `activa` / `inactiva` |
| `inactivada_at`, `inactivada_por`, `motivo_inactivacion` | Motivo obligatorio si está inactiva (`CHECK`) |
| `registrada_por` | Usuario capturador |
| `idempotency_key` | Único, evita duplicados por reintento |

### integrantes
`id`, `pareja_id`, `posicion` (1 o 2), `nombres`, `apellido_paterno`, `apellido_materno` (nulo), `nombre_norm`, `edad`, `categoria_edad_id` (por la edad propia), y marcas: `doc_acta`, `doc_curp`, `doc_ine`, `doc_foto`, `doc_hoja_preregistro`, `firma_tutor`. Único `(pareja_id, posicion)`. `edad` entre 0 y 120 (el mínimo de 6 lo valida la regla de categorías).

### contadores
`concurso_id`, `nombre`, `valor`. Llave `(concurso_id, nombre)`. Sirve para el **folio** con bloqueo de fila.

### bitacora
`id`, `concurso_id`, `user_id`, `accion`, `entidad`, `entidad_id`, `antes` (jsonb), `despues` (jsonb), `motivo`, `ip`, `dispositivo`, `created_at`, `hash_anterior`, `hash` (cadena de integridad; se calcula en un ciclo posterior). **Solo inserción**: un trigger impide `UPDATE` y `DELETE`.

## 5. Estados de la inscripción
`registrada` → `documentos_verificados` → `hoja_impresa` → `confirmada` → `pagada` (la caja, ciclo 2). Existe también `preregistrada` (importación, ciclo 2).
- Solo se edita datos en `registrada` y `documentos_verificados`.
- `documentos_verificados` exige que **cada integrante** tenga sus documentos:
  - menor de 18: acta, CURP, foto, hoja de pre-registro (si hubo pre-registro) y **firma de tutor**;
  - 18 o más: INE, foto y hoja de pre-registro (si hubo pre-registro).
- Todo cambio de estado escribe en la bitácora.

## 6. Índices
- `parejas (concurso_id, estilo_id, categoria_id)`, `parejas (mesa_id, estado_inscripcion)`, `parejas (grupo_norm)`.
- GIN con `pg_trgm` en `integrantes.nombre_norm`, `parejas.municipio_norm` y `parejas.grupo_norm`.
- `bitacora (entidad, entidad_id)` y `bitacora (created_at)`.

## 7. Invariantes que la base debe garantizar
1. Una tarjeta pertenece a una sola pareja, y el número es único por concurso.
2. Un capturador siempre tiene mesa; los demás roles no.
3. Categorías y rangos de tarjetas sin traslape.
4. Un cambio manual de categoría siempre trae observación.
5. Una pareja inactiva siempre trae motivo.
6. Toda pareja tiene exactamente dos integrantes (posiciones 1 y 2), validado en la acción de alta, dentro de una transacción.
7. La bitácora no se modifica.

## 8. Concurrencia
- **Asignar tarjeta:** actualización atómica `libre → asignada` con bloqueo de fila, dentro de la misma transacción que crea la pareja.
- **Folio:** incrementar `contadores` con bloqueo de fila. Se aceptan saltos, no duplicados.

## 9. Seeders (idempotentes)
Los catálogos (concurso, estilos, categorías, mesas, tarjetas) van en `DatabaseSeeder`. Los usuarios de desarrollo van en `DevelopmentSeeder` (`make seed SEEDER=DevelopmentSeeder`), que solo corre con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`.

- **Concurso 2027:** clave `NF27`, 5 y 6 de febrero de 2027, corte de edad 5-feb-2027, cuota $300, 450 tarjetas, diferencia de edad 4.
- **Estilos** (orden de la convocatoria): Tamaulipeco, Veracruzano, Queretano, Hidalguense, Potosino, Poblano.
- **Categorías:** Infantil 6–12, Juvenil 13–17, Adulto 18 en adelante.
- **Mesas:** una por categoría, con rangos provisionales (**pendiente de definir por volumen esperado**).
- **Usuarios de desarrollo:** uno por cada rol (administrador técnico, encargado, organizador, auditor, jurado, maestro de ceremonia, cobrador) y **tres capturadores**, uno por mesa. El rol de capturador requiere mesa, por lo que los tres cubren ese rol.
- Datos de parejas de prueba: opcionales, con faker `es_MX`.

## 10. Fuera de este ciclo (se prevé el espacio)
`preregistros` (importación del CSV), `pagos` (caja), `bloques`, `hojas`, `calificaciones`, reuniones y premios. El estado `preregistrada` y `origen_registro` ya dejan el camino abierto.

## 11. Endurecimiento para el evento (opcional)
Usuario de base de datos de la aplicación **sin permiso de `DELETE`** sobre las tablas de negocio, y un usuario distinto, con más privilegios, solo para migrar.

## 12. Decisiones por confirmar
1. Nombre del integrante en tres campos (nombres y dos apellidos) frente a uno solo. **Recomendado: tres**, por duplicados y certificados.
2. Qué hacer con una tarjeta tecleada por error al corregirla: propuesta, queda `anulada` y se pide motivo.
3. Rangos de tarjetas por mesa y tamaño de la reserva central.
