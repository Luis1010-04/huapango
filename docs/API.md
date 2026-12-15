# API — Ciclo 1 (acceso y registro de parejas)

Versión 0.4 · 15-dic-2026 · Complementa [`SRS.md`](SRS.md) v1.7 (§5.3, §7) y [`DATABASE.md`](DATABASE.md).
Base: `/api/v1`. Documentación interactiva: `/api/documentation` (Swagger UI, generado con l5-swagger) **solo en el perfil `dev`**; en `evento` no existe (`L5_SWAGGER_ENABLED=false`: `/api/documentation` y `/docs` dan 404). La especificación base está en `api/app/OpenApi/ApiSpec.php` (y los esquemas compartidos en `Componentes.php`) y se genera con `make docs`. Implementado: acceso (§3, "Acceso"), autorización (§6) y, de las parejas, el alta (§4), la previsualización (§4.1), el detalle (§4.3) y el listado (§4.4); el resto es contrato de diseño.

## 1. Convenciones
- JSON en UTF-8. Campos en español `snake_case`. Fechas ISO 8601 en UTC.
- Autenticación: `Authorization: Bearer <token>` (Sanctum). Un token por dispositivo, que caduca a las **12 horas** de emitirse (`SANCTUM_TOKEN_EXPIRATION`); un token caducado, revocado, de un usuario inactivo o con alguna habilidad que su rol no tiene (por ejemplo, el comodín `*`) recibe `401`. Todo `401` lleva `WWW-Authenticate: Bearer`. **Sin sesiones ni cookies de SPA.**
- CORS cerrado por defecto: solo los orígenes de `CORS_ALLOWED_ORIGINS` (vacía: ninguno), con las cabeceras `Authorization`, `Content-Type`, `Accept` e `Idempotency-Key`, sin credenciales; se expone `Retry-After`.
- **Todo está prohibido por defecto.** Registrar parejas es solo del **capturador**; consultarlas, también del encargado del evento, el organizador, el auditor y el cobrador. Cualquier otro rol recibe **403** (§6).
- Errores: `application/problem+json` (RFC 9457) con `type` (`about:blank`), `title`, `status`, `detail` y `codigo` (estable, §2); los de validación (`422`) traen además `errores` por campo. Mensajes en español de México. Los mensajes de validación del login ya están en español; la traducción general a `es_MX` está pendiente (hasta entonces, los demás caen al respaldo `en`).
- **Avisos** (no bloquean): arreglo `avisos` en la respuesta, cada uno con `codigo` y `mensaje`.
- Altas (`POST /parejas`) exigen `Idempotency-Key` (UUID, uno nuevo por cada alta); sin ella o vacía, `422 validacion`. Repetir la misma clave con el mismo contenido devuelve el mismo resultado; con distinto contenido, `409`. La clave es única **por capturador** (la base guarda `(registrada_por, idempotency_key)`): la de otro capturador nunca devuelve una pareja ajena.
- Las parejas se identifican por **folio** en las rutas (`/parejas/{folio}`); el `uuid` de la base es interno.
- Listas con paginación: `page`, `per_page` (máx. 100) y bloque `meta`.
- Límite de peticiones: estricto en `/auth/login` (10 por minuto por IP y usuario, `LOGIN_LIMITE_POR_MINUTO`, y 60 por minuto por IP con cualquier usuario, `LOGIN_LIMITE_POR_MINUTO_IP`; además del bloqueo por usuario), estándar en el resto (120 por minuto por usuario autenticado; por IP si no trae token). Superarlo da `429 demasiadas_peticiones` con `Retry-After`. La IP es la del dispositivo, no la del proxy ([`ENTORNO.md`](ENTORNO.md) §3).

## 2. Códigos de estado
`200`, `201`, `204`, `401` sin token (o token caducado, revocado o de un usuario inactivo), `403` sin permiso, `404` no existe, o es una pareja fuera del alcance del usuario (§4.3), `405` método no permitido, `409` conflicto (idempotencia, estado no permite la acción), `422` validación, `429` demasiadas peticiones o acceso bloqueado por intentos fallidos, `500` error interno (sin detalles salvo con `APP_DEBUG=true`).

Valores de `codigo` (estables; el cliente decide por ellos, no por el texto):

| `codigo` | Estado | Cuándo |
|---|---|---|
| `no_autenticado` | 401 | Sin token, o con un token caducado, revocado o de un usuario inactivo |
| `credenciales_invalidas` | 401 | Login: usuario o PIN incorrectos (también usuario inexistente o inactivo) |
| `sin_permiso` | 403 | El rol no tiene el permiso, o el token no trae la habilidad (§6) |
| `no_encontrado` | 404 | El recurso o la ruta no existen, o la pareja está fuera del alcance del usuario (de otra mesa, o dada de baja si su rol no las ve) |
| `metodo_no_permitido` | 405 | La ruta no acepta el método |
| `conflicto` | 409 | Genérico; los endpoints que lo usen definirán códigos más precisos |
| `idempotencia_en_conflicto` | 409 | Alta: la `Idempotency-Key` ya se usó, con este capturador, para una pareja con otros datos |
| `validacion` | 422 | Datos inválidos; detalle en `errores` |
| `edad_fuera_de_rango` | 422 | Alta o previsualización: un integrante no cae en ninguna categoría (menor de 6); `errores` dice cuál |
| `categoria_menor_a_la_calculada` | 422 | Alta: `categoria_manual` es menor que la categoría calculada; el capturador solo la sube y bajarla lo decide `encargado_evento` (`errores.categoria_manual`) |
| `tarjeta_inexistente` | 422 | Alta: el número de tarjeta no existe en el concurso (`errores.numero_tarjeta`) |
| `tarjeta_de_reserva` | 422 | Alta: el número es de la reserva central (751–800), que solo asigna `encargado_evento` (`errores.numero_tarjeta`) |
| `tarjeta_ocupada` | 422 | Alta: una pareja activa ya tiene esa tarjeta (`errores.numero_tarjeta`) |
| `demasiadas_peticiones` | 429 | Límite de peticiones superado (`Retry-After`) |
| `acceso_bloqueado` | 429 | Login: demasiados intentos fallidos seguidos (`Retry-After`) |
| `error_interno` | 500 | Falla inesperada |

Otros, poco frecuentes: `peticion_invalida` (400), `contenido_demasiado_grande` (413), `tipo_no_soportado` (415), `servicio_no_disponible` (503) y `peticion_rechazada` (otro 4xx). Los de negocio (`tarjeta_ocupada`, `edad_fuera_de_rango`…) llegarán con sus endpoints.

## 3. Endpoints

### Acceso
| Método | Ruta | Rol | Descripción |
|---|---|---|---|
| POST | `/auth/login` | Público (limitado) | `username`, `pin`, `device_name` → token y datos del usuario. Bloqueo temporal tras N intentos fallidos. |
| POST | `/auth/logout` | Autenticado | Revoca el token actual. |
| GET | `/auth/me` | Autenticado | Usuario, rol, mesa y habilidades. |

**`POST /auth/login`** (implementado):
- Cuerpo: `username` (texto, hasta 50; se compara en minúsculas y sin espacios alrededor), `pin` (**texto** de exactamente 6 dígitos, puede empezar con 0) y `device_name` (de 1 a 100 caracteres: letras sin acentos, números, espacios, punto, guion y guion bajo, `^[A-Za-z0-9 ._-]{1,100}$`). Un error de formato da `422 validacion` y no cuenta como intento fallido.
- `200`: `{"data": {"token": "12|…", "tipo_token": "Bearer", "usuario": {…}}}`, donde `usuario` es lo mismo que devuelve `/auth/me`. El token solo se ve aquí (la base guarda su hash). Todas las respuestas del login (también los errores y el `429`) llevan `Cache-Control: no-store`.
- **Un token por dispositivo:** el nombre del token es el `device_name`. Entrar de nuevo con el mismo `device_name` revoca el token anterior **de ese usuario** en ese dispositivo; los de sus otros dispositivos, y los de otros usuarios con el mismo nombre de dispositivo, siguen sirviendo.
- Habilidades del token: las de `Rol::habilidades()` (§6).
- `401 credenciales_invalidas` ("Usuario o PIN incorrectos."): la **misma respuesta** para usuario inexistente, usuario inactivo y PIN incorrecto, con el mismo tiempo mínimo de respuesta (0.5 s), para no revelar qué usuarios existen.
- **Bloqueo por intentos:** al llegar a `LOGIN_MAX_INTENTOS` (5) fallos seguidos, el usuario queda bloqueado `LOGIN_BLOQUEO_MINUTOS` (15): `429 acceso_bloqueado` con `Retry-After` en segundos, también si el PIN es correcto. Los intentos durante el bloqueo no cuentan. Al vencer, el usuario recupera sus intentos; entrar bien reinicia el contador. Los usuarios que no existen se "bloquean" igual (contador en caché), para que el 429 tampoco revele cuáles existen. Para quitar un bloqueo antes: `make desbloquear USUARIO=<username> QUIEN=<username> MOTIVO="..."` (comando `usuarios:desbloquear`), con el motivo y quién lo autoriza, que debe ser un ADT o ENC activo; los dos quedan en la bitácora. El endpoint para ADT/ENC es una tarea posterior.
- Límites de peticiones (por IP y usuario, y por IP): `429 demasiadas_peticiones` (§1).

**`POST /auth/logout`** (implementado): `204`. Revoca solo el token con el que llegó la petición.

**`GET /auth/me`** (implementado): `{"data": {"id", "username", "nombre", "rol", "mesa", "habilidades", "dispositivo", "expira_at"}}`. `mesa` (`id`, `nombre`, `categoria` con `clave` y `nombre`, `tarjeta_desde`, `tarjeta_hasta`) solo para el capturador, que siempre la tiene; `null` para los demás roles. `habilidades` son las del token actual; `expira_at`, su caducidad en UTC.

Login, logout y me **no exigen ningún permiso** de la tabla central: login es público y los otros dos solo piden un token válido, así que sirven a cualquier rol.

**Bitácora:** `acceso.login_exitoso`, `acceso.login_fallido` (en `motivo`: `pin_incorrecto`, `usuario_inexistente`, `usuario_inactivo` o `usuario_bloqueado`), `acceso.bloqueo`, `acceso.desbloqueo` y `acceso.logout`, con IP, dispositivo y origen (`despues.origen`: `api` o `consola`). Nunca el PIN ni el token, ni el usuario intentado cuando no existe ([`DATABASE.md`](DATABASE.md) §4, `bitacora`).

### Catálogos y apoyo
Todas son lecturas del capturador con la habilidad `registro:leer`. La columna **Permiso** es el que declara la ruta (§6). ENC, ORG, AUD y COB también traen esa habilidad: al implementar cada endpoint hay que decidir si lo usan, y negarlo en su Policy si no.

| Método | Ruta | Rol | Permiso | Descripción |
|---|---|---|---|---|
| GET | `/configuracion` | Capturador | `configuracion.ver` | Valores públicos: fecha de corte de edad, cuota, diferencia máxima de edad, edad mínima. |
| GET | `/catalogos/estilos` | Capturador | `configuracion.ver` | Estilos activos. |
| GET | `/catalogos/categorias` | Capturador | `configuracion.ver` | Categorías con rangos de edad. |
| GET | `/mesa` | Capturador | `configuracion.ver` | Mesa propia: categoría, rango de tarjetas, disponibles. |
| GET | `/tarjetas/{numero}` | Capturador | `inscripciones.ver` | Estado de una tarjeta: `libre` o `asignada` (la tiene una pareja **activa**; no existe "anulada"), y si es de la reserva central (751–800). |
| GET | `/sugerencias/municipios?q=` | Capturador | `inscripciones.ver` | Valores ya capturados (autocompletar). |
| GET | `/sugerencias/grupos?q=` | Capturador | `inscripciones.ver` | Ídem para grupos. |

### Parejas
| Método | Ruta | Rol | Permiso | Descripción |
|---|---|---|---|---|
| POST | `/parejas/previsualizacion` | Capturador | `inscripciones.crear` | (implementado) **No guarda.** Calcula categoría, promedio, diferencia y avisos con los mismos datos del alta (§4.1); solo las edades son obligatorias. |
| POST | `/parejas` | Capturador | `inscripciones.crear` | (implementado) Registra la pareja con sus dos integrantes y la tarjeta. Devuelve la pareja y `avisos` (§4). |
| GET | `/parejas` | Capturador (su mesa), ENC, ORG, AUD y COB | `inscripciones.ver` | (implementado) Tabla paginada en el servidor, con búsqueda, filtros y orden (§4.2 y §4.4). |
| GET | `/parejas/{folio}` | Capturador (su mesa), ENC, ORG, AUD y COB | `inscripciones.ver` | (implementado) Detalle, con los campos del perfil del rol (§4.2 y §4.3). |
| PATCH | `/parejas/{folio}` | Capturador | `inscripciones.editar` | Corrige datos mientras esté en `registrada` o `documentos_verificados`. Si cambia la categoría o la tarjeta pide `motivo`. La corrección del número de tarjeta es un `UPDATE` que queda en bitácora (valor anterior y nuevo); el número anterior queda libre. |
| POST | `/parejas/{folio}/verificar-documentos` | Capturador | `inscripciones.editar` | Pasa a `documentos_verificados` si todo lo requerido está marcado. |
| POST | `/parejas/{folio}/marcar-hoja-impresa` | Capturador | `inscripciones.editar` | Pasa a `hoja_impresa`. |
| POST | `/parejas/{folio}/confirmar` | Capturador | `inscripciones.editar` | Pasa a `confirmada` (hoja firmada). |
| GET | `/parejas/{folio}/hoja` | Capturador | `inscripciones.ver` | **PDF** de la hoja de confirmación y pago. No cambia el estado; sí deja bitácora. |

Fuera del ciclo: inactivar o reactivar parejas, importar el pre-registro, caja, bloques, calificaciones.

## 4. Alta de pareja (`POST /parejas`, implementada)
Campos:
- `estilo` (clave del catálogo).
- `integrantes` (exactamente 2): `nombres`, `apellido_paterno`, `apellido_materno` (opcional), `edad`, `documentos` (`acta`, `curp`, `ine`, `foto`, todos booleanos; Infantil y Juvenil requieren acta, CURP y foto, y Adulto, INE y foto, RF-INS-10), `firma_tutor` (booleano).
- `municipio`, `grupo` (opcional), `telefono` (opcional), `observaciones` (opcional).
- `numero_tarjeta`.
- `categoria_manual` (opcional, clave; igual o superior a la calculada) y `categoria_observacion` (**obligatoria** si hay `categoria_manual`, aunque sea igual a la calculada; sin `categoria_manual` da `422 validacion` en `errores.categoria_observacion`).

Reglas:
1. Cada integrante debe tener al menos la edad mínima de la menor categoría (6). Si no, `422` (`edad_fuera_de_rango`).
2. **Categoría:** se calcula la de cada integrante y el promedio; si alguno excede el límite de la categoría del promedio, **se toma la del integrante mayor** (16 y 18 → Adulto). Equivale siempre a la categoría del mayor (el promedio nunca supera su edad), y así la calcula `App\Domain\Inscripcion\CalculadoraCategoria`; también cubre el promedio que no cae en ningún rango (12 y 13 dan 12.5 → Juvenil). Las categorías son las activas del concurso de la mesa del capturador. Con `categoria_manual` el capturador **solo puede subir** la categoría (RF-INS-08; se ordenan por rango de edad: Infantil, Juvenil, Adulto). Una menor que la calculada da `422 categoria_menor_a_la_calculada` (`errores.categoria_manual`) antes de revisar la tarjeta, y no se registra nada: bajarla lo decide `encargado_evento`. Una `categoria_manual` igual a la calculada no cuenta como cambio: `categoria_origen` queda en `sistema` y `categoria_observacion` no se guarda (aunque la validación la sigue pidiendo si viene `categoria_manual`); repetir esa alta con la misma `Idempotency-Key` responde `200`.
3. La tarjeta debe existir, estar `libre` (ninguna pareja **activa** la tiene) y no ser de la reserva central; si no, `422` (`tarjeta_inexistente`, `tarjeta_de_reserva` o `tarjeta_ocupada`, en ese orden) y **no se registra nada**. Un número es de la reserva si cae en el rango del concurso (`reserva_desde`–`reserva_hasta`), sin importar el `mesa_id` de su tarjeta ([`DATABASE.md`](DATABASE.md) §4, `tarjetas`). Puede ser del rango de cualquier mesa: si no es del rango de la mesa del capturador, se registra con el aviso `tarjeta_fuera_de_rango` (RF-INS-13). Los números de la reserva central (751–800) solo los asigna `encargado_evento` (su endpoint está pendiente). Rangos 2027: Infantil 1–250, Juvenil 251–500, Adulto 501–750, configurables por mesa; la reserva central (751–800) se configura en el concurso.
4. Se asigna el **folio** y se escribe la bitácora, todo en una transacción.

**Avisos posibles:** `categoria_del_mayor` (la categoría del promedio es otra; se tomó la del integrante mayor, RF-INS-06), `diferencia_edad` (más de 4 años), `nombre_duplicado` (coincidencia con otra pareja; uno por integrante, y el mensaje dice cuál: "El integrante 1 (José Pérez López) ya está inscrito en otra pareja; …"), `integrantes_repetidos` (los dos integrantes de la pareja tienen el mismo nombre completo, RF-INS-12), `categoria_distinta_a_mesa` ("Esta pareja corresponde a Adulto, llévala a la mesa Adulto", RF-INS-07; compara la mesa del capturador con la categoría **registrada**, la que eligió con `categoria_manual` si la cambió, y el mensaje nombra esa categoría), `tarjeta_fuera_de_rango` ("La tarjeta 10 no es del rango de Mesa Juvenil (251 a 500); confirma el número.", RF-INS-13). Este último compara el `mesa_id` de la tarjeta con la mesa del **usuario autenticado**, nunca con datos del cuerpo; una tarjeta sin mesa también avisa. `tarjeta_de_reserva` ("La tarjeta 760 es de la reserva central; toma otra.") solo sale como aviso en la previsualización; el alta la rechaza con `422` y el mismo código.

Detalles de la implementación:
- **Formato:** `integrantes` es una lista JSON (`[...]`); un objeto con claves `"0"` y `"1"` da `422 validacion` ("Los integrantes deben ser una lista."), aunque PHP lo decodifique igual que una lista (regla `App\Rules\ListaEnJson`, que lee el cuerpo original). `edad` y `numero_tarjeta` son enteros (no texto). `documentos` (cada marca) y `firma_tutor` son `true` o `false`; omitidos valen `false` (se completan al verificar documentos). `telefono` acepta números, espacios, `+`, guiones y paréntesis, con al menos 7 dígitos; se guarda con el formato en que llegó. `apellido_materno` puede faltar, ser `null` o venir vacío: queda en `null`. El estilo y `categoria_manual` deben estar activos en el catálogo del concurso de la mesa.
- **Normalización** (antes de validar, igual en el alta y en la previsualización; `App\Http\Requests\Inscripcion\DatosDeParejaRequest`): `nombres`, `apellido_paterno`, `apellido_materno`, `municipio` y `grupo` se guardan en Unicode NFC, con un solo espacio entre palabras (también el NBSP) y sin espacios en los extremos, y deben tener al menos una letra. En `observaciones`, los saltos de línea de Windows (`\r\n`) y los `\r` sueltos pasan a `\n`. `estilo` no distingue mayúsculas: se convierte a minúsculas. Lo que se guarda, lo que se responde y lo que se compara al repetir la `Idempotency-Key` es el texto normalizado: el mismo contenido escrito con otros espacios es la misma petición.
- **Caracteres de control e invisibles:** `nombres`, `apellido_paterno`, `apellido_materno`, `municipio`, `grupo`, `telefono` y `categoria_observacion` rechazan con `422 validacion` (mensaje por campo) cualquier carácter Unicode de control (categoría Cc: byte nulo, BEL, U+001C a U+001F, tabulador, salto de línea, retorno de carro…) o de formato (Cf: U+00AD, U+200B, U+200D, U+202E, U+FEFF…). `observaciones` admite el salto de línea (`\n`) y el tabulador (`\t`) y rechaza el resto (el retorno de carro ya llega convertido, ver "Normalización"). Antes de validar, Laravel recorta los extremos de cada texto (espacios, tabulador, saltos de línea, byte nulo y algunos invisibles como U+200B, U+00AD y U+FEFF), así que esos solo dan error dentro del texto. La regla es `App\Rules\SinCaracteresDeControl`.
- **Respuesta `201`:** `{"data": {pareja}, "avisos": [...]}`. La pareja (`folio`, `estado_inscripcion`, `estilo`, `categoria`, `categoria_calculada`, `categoria_origen`, `categoria_observacion`, `promedio_edad`, `diferencia_edad`, `numero_tarjeta`, `mesa`, `municipio`, `grupo`, `telefono`, `observaciones`, `integrantes` con su categoría por edad y documentos, `registrada_at`) queda `registrada` y `activa`, con `origen_registro = mesa`.
- **`Idempotency-Key` (obligatoria, UUID):** sin ella o vacía, `422 validacion` (`errores.idempotency_key`) y no se registra nada. La misma clave del mismo capturador con los mismos datos responde `200` con la pareja ya registrada, sin crear otra ni escribir bitácora; con otros datos, `409 idempotencia_en_conflicto`.
- **Tarjeta:** la fila se bloquea (`FOR UPDATE`) durante el alta: con dos altas simultáneas del mismo número, solo una gana (prueba de concurrencia).
- **`nombre_duplicado`:** un integrante cuyo nombre normalizado (sin acentos ni mayúsculas) coincide con el de un integrante de otra pareja activa del concurso, en cualquier mesa. El aviso no revela datos de la otra pareja. `integrantes_repetidos` compara igual a los dos integrantes entre sí (`normalizar_texto()` de la base), también sin apellido materno.
- **Bitácora:** `inscripcion.pareja_registrada` (ver [`DATABASE.md`](DATABASE.md) §4).

### 4.1 Previsualización (`POST /parejas/previsualizacion`, implementada)
**No guarda nada.** Recibe la misma forma que el alta, con la misma normalización y las mismas reglas (§4), pero solo son obligatorios los `integrantes` (exactamente 2) con su `edad` (entero de 0 a 120, no texto): los demás campos se validan si vienen, para poder previsualizar a medio llenar el formulario. Usa las edades y, opcional, `numero_tarjeta` (entero). El número solo sirve para avisar, si la tarjeta existe en el concurso: `tarjeta_de_reserva` si cae en la reserva central (`concursos.reserva_desde`–`reserva_hasta`) o, si no, `tarjeta_fuera_de_rango` si no es del rango de la mesa del capturador. Un número que no existe, de la reserva u ocupado no da error aquí; lo rechaza el alta. Con `nombres` y `apellido_paterno` de los dos integrantes avisa `integrantes_repetidos`.

- `200`: `{"data": {"categoria_sugerida", "promedio_edad", "diferencia_edad", "categoria_mesa", "coincide_con_mesa", "integrantes", "avisos"}}`. Las categorías van como `{"clave", "nombre"}`. `integrantes` va en el orden recibido, cada uno con `edad`, su `categoria` y `fuera_de_categoria` (no cabe en la categoría sugerida, como el de 12 años en una pareja Juvenil). Avisos de esta etapa: `categoria_del_mayor`, `diferencia_edad`, `categoria_distinta_a_mesa`; si vino el número, `tarjeta_de_reserva` o `tarjeta_fuera_de_rango`; y, si vinieron los nombres, `integrantes_repetidos`. `nombre_duplicado` solo lo da el alta.
- `422 edad_fuera_de_rango` (regla 1): `errores` nombra a cada integrante que falla, por ejemplo `{"integrantes.0.edad": ["La edad mínima para inscribirse es de 6 años."]}`.
- `422 validacion`: formato inválido (faltan integrantes, no son una lista JSON o no son 2, edad no entera o fuera de 0 a 120, o cualquier otro campo del alta que venga mal), con el mensaje por campo.
- `401` sin token; `403 sin_permiso` para cualquier rol que no sea capturador o un token sin `registro:escribir`.

La excepción de ENC para menores de 6 años (RF-INS-06, [SUPUESTO]) y el cambio manual de categoría quedan fuera de la previsualización: `categoria_manual` se valida si viene, pero no cambia la categoría sugerida ni los avisos.

### 4.2 Consulta de parejas: alcance y perfil por rol
Aplica al detalle (§4.3) y al listado (§4.4). La ruta exige `inscripciones.ver` con la habilidad `registro:leer` (§6); `App\Policies\ParejaPolicy` decide qué parejas ve cada quien y `Rol::perfilDePareja()`, qué campos ([`SRS.md`](SRS.md) §7, "Consulta de parejas").

| Rol | Parejas que ve | Dadas de baja (`estado: inactiva`) | Perfil |
|---|---|---|---|
| `capturador` | Solo las de su mesa | No | Completo |
| `encargado_evento` | Todas | Sí | Completo |
| `auditor` | Todas | Sí | Completo |
| `organizador` | Todas | No | Reducido |
| `cobrador` | Todas | No | Reducido |
| `administrador_tecnico`, `jurado`, `maestro_ceremonia` | Ninguna: `403 sin_permiso` | — | — |

- **Mesa del capturador:** sale siempre del usuario autenticado, nunca de la petición. Es la mesa donde se registró la pareja, aunque su categoría sea de otra.
- **Perfil reducido:** sin `telefono`, `observaciones`, `categoria_observacion`, `registrada_por` ni, por integrante, `documentos` y `firma_tutor`. Esos campos **no aparecen** (no llegan en `null`).
- El `id` y el `uuid` internos no salen en ningún perfil: la pareja se identifica por su `folio`.
- Todas las respuestas llevan `Cache-Control: no-store`, salvo el `401`.

### 4.3 Detalle (`GET /parejas/{folio}`, implementado)
- `200`: `{"data": {pareja}}`. Los campos del alta (§4) más `estado`, `registrada_por` (nombre de quien la registró) y, por integrante, `nombre_completo`.
- `404 no_encontrado`: el folio no existe o la pareja está fuera del alcance del usuario. La respuesta es la misma en los dos casos: un `403` diría que la pareja existe.
- `401` sin token; `403 sin_permiso` si el rol no consulta parejas o el token no trae `registro:leer`.

### 4.4 Listado (`GET /parejas`, implementado)
Pensado para una tabla con paginación en el servidor (DataTables *server-side*).

| Parámetro | Valores | Por defecto |
|---|---|---|
| `page` | Entero desde 1. Después de la última página, `data` llega vacía con su `meta` correcta | `1` |
| `per_page` | Entero de 1 a 100 | `25` |
| `q` | Búsqueda libre, hasta 100 caracteres | — |
| `estilo` | Clave del estilo, sin distinguir mayúsculas | — |
| `categoria` | Clave de la categoría **vigente** de la pareja | — |
| `mesa` | `id` de la mesa donde se registró: el mismo de `data.mesa.id` en `GET /auth/me` | — |
| `estado` | `activa` o `inactiva` | Las que el rol ve |
| `estado_inscripcion` | `preregistrada`, `registrada`, `documentos_verificados`, `hoja_impresa`, `confirmada`, `pagada` | — |
| `categoria_origen` | `sistema` o `capturador` | — |
| `orden` | `folio`, `numero_tarjeta`, `categoria`, `estilo`, `municipio` o `registrada_at`; con `-` al inicio, descendente | `-registrada_at` |

- **Validación:** un parámetro vacío cuenta como no enviado. Uno fuera de rango, con un valor que no existe en el catálogo o con un orden fuera de la lista da `422 validacion` (`errores.<parámetro>`); nada se corrige en silencio. Los parámetros que no están en la tabla se ignoran.
- **Filtros:** se combinan con Y. Se aplican **sobre** lo que el rol ve: un capturador que pide otra mesa, o un rol que pide `estado=inactiva` sin verlas, recibe `200` con la lista vacía.
- **Búsqueda `q`:** en el folio, el número de tarjeta, el municipio, el grupo y el nombre completo de cada integrante, sin distinguir mayúsculas ni acentos. Encuentra partes de palabra. Con varias palabras, la pareja debe tener **todas**, en cualquiera de esos datos: "ana lopez" encuentra a Ana López Ruiz. El `%`, el `_` y la `\` se buscan tal cual. No busca en datos que un perfil no ve (teléfono, observaciones, quién registró).
- **Cómo busca:** compara con las columnas normalizadas (`integrantes.nombre_norm`, `parejas.municipio_norm`, `parejas.grupo_norm`) y `normalizar_texto()` de la base, con `strpos()` ([`DATABASE.md`](DATABASE.md) §6).
- **Orden:** los empates se ordenan por folio en la misma dirección, así las páginas no repiten ni saltan parejas. `categoria` ordena por edad (Infantil, Juvenil, Adulto); las parejas sin el dato van al final.
- `200`: `{"data": [...], "meta": {"total", "total_filtrado", "pagina", "por_pagina", "paginas"}}`. `total` son las parejas que ve el usuario, sin filtros; `total_filtrado`, las que además cumplen la búsqueda y los filtros; `paginas` se calcula con `total_filtrado` y es `0` si no hay resultados.
- **Cada pareja:** `folio`, `estado`, `estado_inscripcion`, `estilo`, `categoria`, `numero_tarjeta`, `mesa` (nombre), `municipio`, `grupo`, `telefono`\*, `integrantes` (`posicion`, `nombres`, `apellido_paterno`, `apellido_materno`, `nombre_completo`, `edad`), `registrada_at`, `registrada_por`\*. Con \*, solo en el perfil completo. El resto está en el detalle.
- `401` sin token; `403 sin_permiso` si el rol no consulta parejas o el token no trae `registro:leer`.

## 5. Hoja de confirmación y pago (`GET /parejas/{folio}/hoja`)
- Se busca por **folio** (también acepta el número de tarjeta como alternativa en la búsqueda del listado).
- Respuesta: `application/pdf`, tamaño **Carta**.
- Contenido: concurso y folio, número de tarjeta en grande, estilo y categoría con su origen, ambos integrantes (nombre, edad, documentos recibidos), municipio y grupo, teléfono, observaciones, mesa y capturador, fecha y hora, cuota a pagar, leyenda *"Verifica la ortografía de tu nombre"*, y espacios de firma (participante y, para menores, tutor).
- Se genera con **dompdf** desde una plantilla Blade; sin recursos remotos; tipografía con soporte de acentos y eñe; logotipos locales.
- Los datos se leen de la base **al momento de imprimir**, no se guarda el PDF.
- Pruebas: la plantilla HTML se valida con texto esperado; el PDF se valida por tipo, tamaño y que no esté vacío.

## 6. Autorización: tabla central, Gates y habilidades de token
Cada endpoint protegido exige **dos capas**, y las dos tienen que dejar pasar:

1. **El permiso del rol** en la tabla central, `App\Domain\Acceso\MatrizPermisos`: la matriz de [`SRS.md`](SRS.md) §7 celda por celda (módulo × acción V, C, E, A, S). Cada permiso es un Gate (`inscripciones.crear`, `configuracion.ver`…). Sin superusuario: el administrador técnico no tiene permisos fuera de la tabla.
2. **La habilidad del token** que ese permiso exige en el ciclo actual. Hoy: `configuracion.ver` e `inscripciones.ver` → `registro:leer`; `inscripciones.crear` e `inscripciones.editar` → `registro:escribir`. Un permiso sin habilidad asignada todavía no tiene endpoints y se niega a todos. La habilidad se compara de forma literal: un token con el comodín `*` no recibe nada. Además, un token con alguna habilidad que su rol no tiene (incluido `*`) no autentica: recibe `401` antes de llegar a la tabla (`ValidarTokenDeAcceso`).

| Rol | Habilidades del token en el ciclo 1 |
|---|---|
| `capturador` | `registro:leer`, `registro:escribir` |
| `encargado_evento`, `organizador`, `auditor`, `cobrador` | `registro:leer` |
| `administrador_tecnico`, `jurado`, `maestro_ceremonia` | ninguna |

Las habilidades se guardan en el token al emitirlo: uno emitido antes de un cambio en esta tabla conserva las de entonces. Para recibir las nuevas hay que volver a entrar.

**ENC, ORG, AUD y COB solo leen.** En M03 consultan las parejas (§4.2); la matriz da a ENC también E y A, pero su token no trae `registro:escribir`, así que recibe `403` al registrar o corregir hasta que exista su endpoint. En M01, la misma habilidad deja pasar a ENC y ORG a las lecturas que declaren `configuracion.ver` (tienen V en la matriz); AUD y COB no tienen el permiso.

**El capturador** tiene en la matriz `V` en M01 (solo lo que necesita la captura: estilos, categorías, rangos de edad, cuota y su mesa) y `V,C,E` en M03 (su mesa). Con `registro:leer` lee catálogos, su mesa, tarjetas y las parejas de su mesa. Con `registro:escribir` las registra y corrige.

Las habilidades salen de `App\Enums\Rol::habilidades()`. `/auth/login` es público, y `/auth/logout` y `/auth/me` solo exigen un token válido: no piden ninguna habilidad, así que funcionan para cualquier rol.

**Cómo declara su permiso un endpoint nuevo** (`routes/api.php`):

```php
Route::post('parejas', [ParejaController::class, 'store'])
    ->middleware(['auth:sanctum', ExigirPermiso::para(Modulo::Inscripciones, Accion::Crear)]);
```

El middleware responde `401` sin token y `403` si falla cualquiera de las dos capas. Las reglas finas del SRS van en la Policy del endpoint. Por ejemplo, el capturador "solo su mesa" en M03 (`ParejaPolicy`), y "solo lo que necesita la captura" en M01: un endpoint futuro que exponga más configuración (rubros, pesos, premios) y declare `configuracion.ver` **debe** negar al capturador en su Policy, porque el permiso y la habilidad por sí solos lo dejarían pasar. Una prueba recorre todas las rutas de `/api/v1` y falla si alguna no lleva `auth:sanctum` y su permiso (salvo las de acceso) o si excluye algún middleware (`withoutMiddleware`). Fuera de `/api/v1` solo pueden existir las rutas de su lista blanca (`up` y, en `dev`, Swagger y Boost): una ruta nueva fuera del API se agrega a esa lista a propósito.

**Pruebas de la matriz:** `tests/Unit/Domain/Acceso/MatrizPermisosTest.php` compara la tabla con la §7 del SRS (lee el markdown y falla con un mensaje claro si cambia el formato de la tabla); `tests/Feature/Acceso/MatrizDePermisosTest.php` recorre rol × permiso contra los Gates; `tests/Feature/Http/Middleware/ExigirPermisoTest.php`, las dos capas del middleware.

## 7. Credenciales de desarrollo
`make fresh` (o `make seed SEEDER=DevelopmentSeeder`) crea los 10 usuarios de desarrollo (uno por rol y tres capturadores, uno por mesa) e imprime una tabla con usuario, rol, mesa, PIN y token por dispositivo `swagger-dev`. Con el usuario y el PIN también se puede entrar por `POST /auth/login` y pegar el token en **Authorize** de Swagger UI. Solo ocurre si `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`; si no, `make fresh` solo siembra catálogos y `DevelopmentSeeder` llamado directamente se niega. Los PIN son aleatorios en cada corrida. `make setup` no siembra. Los tokens se guardan con hash, así que se ven solo en ese momento, y caducan a las 12 horas.

**Parejas de demostración (opcional):** `make seed SEEDER=ParejasDemoSeeder` crea 50 parejas ficticias repartidas entre las tres mesas, los estilos, las categorías y los orígenes, con algunas dadas de baja, para probar el listado y el detalle. Solo corre con `APP_ENV=local`, necesita los usuarios de `DevelopmentSeeder` y nunca se crean solas (`make fresh` no las incluye). Toman las tarjetas del final del rango de cada mesa, así que las primeras quedan libres para probar altas. Correrlo otra vez no las repite; para quitarlas, `make fresh` (borra toda la base).
