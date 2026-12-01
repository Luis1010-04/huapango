# API — Ciclo 1 (acceso y registro de parejas)

Versión 0.2 · 1-dic-2026 · Complementa [`SRS.md`](SRS.md) v1.2 (§5.3) y [`DATABASE.md`](DATABASE.md).
Base: `/api/v1`. Documentación interactiva: `/api/documentation` (Swagger UI, generado con l5-swagger) **solo en el perfil `dev`**; en `evento` no existe (`L5_SWAGGER_ENABLED=false`: `/api/documentation` y `/docs` dan 404). La especificación base está en `api/app/OpenApi/ApiSpec.php` y se genera con `make docs`. Sin código: contrato de diseño.

## 1. Convenciones
- JSON en UTF-8. Campos en español `snake_case`. Fechas ISO 8601 en UTC.
- Autenticación: `Authorization: Bearer <token>` (Sanctum). Un token por dispositivo, que caduca a las **12 horas** de emitirse (`SANCTUM_TOKEN_EXPIRATION`); un token caducado recibe `401`. **Sin sesiones ni cookies de SPA.**
- **Todo está prohibido por defecto.** En este ciclo, solo el rol **capturador** tiene los endpoints de registro; los demás roles reciben **403**.
- Errores: `application/problem+json` con `type`, `title`, `status`, `detail`, `codigo` (estable) y `errores` por campo. Mensajes en español de México; los de validación (`422`), en `es_MX` dentro de la misma respuesta (pendiente de implementar).
- **Avisos** (no bloquean): arreglo `avisos` en la respuesta, cada uno con `codigo` y `mensaje`.
- Altas (`POST /parejas`) aceptan `Idempotency-Key` (UUID). Repetir la misma clave con el mismo contenido devuelve el mismo resultado; con distinto contenido, `409`. La clave es única **por capturador** (la base guarda `(registrada_por, idempotency_key)`): la de otro capturador nunca devuelve una pareja ajena.
- Las parejas se identifican por **folio** en las rutas (`/parejas/{folio}`); el `uuid` de la base es interno.
- Listas con paginación: `page`, `per_page` (máx. 100) y bloque `meta`.
- Límite de peticiones: estricto en `/auth/login`, estándar en el resto.

## 2. Códigos de estado
`200`, `201`, `204`, `401` sin token, `403` sin permiso, `404` no existe o es de otra mesa, `409` conflicto (idempotencia, estado no permite la acción), `422` validación, `429` demasiados intentos.

## 3. Endpoints

### Acceso
| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/auth/login` | Público (limitado) | `username`, `pin`, `device_name` → token y datos del usuario. Bloqueo temporal tras N intentos fallidos. |
| POST | `/auth/logout` | Autenticado | Revoca el token actual. |
| GET | `/auth/me` | Autenticado | Usuario, rol, mesa y habilidades. |

### Catálogos y apoyo
| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| GET | `/configuracion` | Capturador | Valores públicos: fecha de corte de edad, cuota, diferencia máxima de edad, edad mínima. |
| GET | `/catalogos/estilos` | Capturador | Estilos activos. |
| GET | `/catalogos/categorias` | Capturador | Categorías con rangos de edad. |
| GET | `/mesa` | Capturador | Mesa propia: categoría, rango de tarjetas, disponibles. |
| GET | `/tarjetas/{numero}` | Capturador | Estado de una tarjeta: `libre` o `asignada` (la tiene una pareja **activa**; no existe "anulada"), si está fuera del rango de la mesa y si es de la reserva central (751–800). |
| GET | `/sugerencias/municipios?q=` | Capturador | Valores ya capturados (autocompletar). |
| GET | `/sugerencias/grupos?q=` | Capturador | Ídem para grupos. |

### Parejas
| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/parejas/previsualizacion` | Capturador | **No guarda.** Calcula categoría, avisos y valida la tarjeta con los mismos datos del alta. |
| POST | `/parejas` | Capturador | Registra la pareja con sus dos integrantes y la tarjeta. Devuelve la pareja y `avisos`. |
| GET | `/parejas` | Capturador | Parejas **de su mesa**. Filtros: `q` (nombre, folio o tarjeta), `estilo`, `categoria`, `estado_inscripcion`. |
| GET | `/parejas/{folio}` | Capturador | Detalle. |
| PATCH | `/parejas/{folio}` | Capturador | Corrige datos mientras esté en `registrada` o `documentos_verificados`. Si cambia la categoría o la tarjeta pide `motivo`. La corrección del número de tarjeta es un `UPDATE` que queda en bitácora (valor anterior y nuevo); el número anterior queda libre. |
| POST | `/parejas/{folio}/verificar-documentos` | Capturador | Pasa a `documentos_verificados` si todo lo requerido está marcado. |
| POST | `/parejas/{folio}/marcar-hoja-impresa` | Capturador | Pasa a `hoja_impresa`. |
| POST | `/parejas/{folio}/confirmar` | Capturador | Pasa a `confirmada` (hoja firmada). |
| GET | `/parejas/{folio}/hoja` | Capturador | **PDF** de la hoja de confirmación y pago. No cambia el estado; sí deja bitácora. |

Fuera del ciclo: inactivar o reactivar parejas, importar el pre-registro, caja, bloques, calificaciones.

## 4. Alta de pareja (`POST /parejas`)
Campos:
- `estilo` (clave del catálogo).
- `integrantes` (exactamente 2): `nombres`, `apellido_paterno`, `apellido_materno` (opcional), `edad`, `documentos` (`acta`, `curp`, `ine`, `foto`, `hoja_preregistro`, todos booleanos), `firma_tutor` (booleano).
- `municipio`, `grupo` (opcional), `telefono` (opcional), `observaciones` (opcional).
- `numero_tarjeta`.
- `categoria_manual` (opcional, clave) y `categoria_observacion` (**obligatoria** si hay `categoria_manual`).

Reglas:
1. Cada integrante debe tener al menos la edad mínima de la menor categoría (6). Si no, `422` (`edad_fuera_de_rango`).
2. **Categoría:** se calcula la de cada integrante y el promedio; si alguno excede el límite de la categoría del promedio, **se toma la del integrante mayor** (16 y 18 → Adulto).
3. La tarjeta debe existir y estar `libre` (ninguna pareja **activa** la tiene); si no, `422` (`tarjeta_ocupada` o `tarjeta_inexistente`). Fuera del rango de la mesa es **aviso**, no error. Los números de la reserva central (751–800) solo los asigna `encargado_evento` (regla pendiente de implementar). Rangos 2027: Infantil 1–250, Juvenil 251–500, Adulto 501–750, configurables por mesa; la reserva central (751–800) se configura en el concurso.
4. Se asigna el **folio** y se escribe la bitácora, todo en una transacción.

**Avisos posibles:** `diferencia_edad` (más de 4 años), `nombre_duplicado` (coincidencia con otra pareja), `categoria_distinta_a_mesa`, `tarjeta_fuera_de_rango`.

## 5. Hoja de confirmación y pago (`GET /parejas/{folio}/hoja`)
- Se busca por **folio** (también acepta el número de tarjeta como alternativa en la búsqueda del listado).
- Respuesta: `application/pdf`, tamaño **Carta**.
- Contenido: concurso y folio, número de tarjeta en grande, estilo y categoría con su origen, ambos integrantes (nombre, edad, documentos recibidos), municipio y grupo, teléfono, observaciones, mesa y capturador, fecha y hora, cuota a pagar, leyenda *"Verifica la ortografía de tu nombre"*, y espacios de firma (participante y, para menores, tutor).
- Se genera con **dompdf** desde una plantilla Blade; sin recursos remotos; tipografía con soporte de acentos y eñe; logotipos locales.
- Los datos se leen de la base **al momento de imprimir**, no se guarda el PDF.
- Pruebas: la plantilla HTML se valida con texto esperado; el PDF se valida por tipo, tamaño y que no esté vacío.

## 6. Mapa de roles y habilidades de token
| Rol | Habilidades en el ciclo 1 |
|---|---|
| capturador | `registro:leer`, `registro:escribir` |
| todos los demás | ninguna (reciben 403 en registro) |

Las habilidades salen de `App\Enums\Rol::habilidades()`. `/auth/login` es público, y `/auth/logout` y `/auth/me` solo exigen un token válido: no piden ninguna habilidad, así que funcionan para cualquier rol. Sanctum compara las habilidades de forma literal (`auth:*` no sería un comodín), por eso no se usa.

La **prueba de matriz de permisos** recorre rol × endpoint y compara con [`SRS.md`](SRS.md) §7.

## 7. Credenciales de desarrollo
`make fresh` (o `make seed SEEDER=DevelopmentSeeder`) crea los 10 usuarios de desarrollo (uno por rol y tres capturadores, uno por mesa) e imprime una tabla con usuario, rol, mesa, PIN y token por dispositivo `swagger-dev`. Solo ocurre si `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`; si no, `make fresh` solo siembra catálogos y `DevelopmentSeeder` llamado directamente se niega. Los PIN son aleatorios en cada corrida. `make setup` no siembra. Los tokens se guardan con hash, así que se ven solo en ese momento, y caducan a las 12 horas.
