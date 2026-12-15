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
- Workflow de CI para el API con filtros por ruta: lint, análisis, pruebas con PostgreSQL 17, auditoría y
  construcción de imágenes.
- Documentación inicial: `AGENTS.md`, `CONTRIBUTING.md`, plantilla de PR, guías de `.ai/guidelines/`
  (Docker, PostgreSQL, API y seguridad) y, en `docs/`, SRS, glosario, requerimientos, diseño, arquitectura
  (histórica), `DATABASE.md`, `API.md`, `ENTORNO.md`, ADR-0001 y la carpeta de la convocatoria.
- Decisiones registradas en el ADR-0001: PHP 8.4 como única versión soportada, Pest 4, tokens de Sanctum con
  caducidad de 12 horas, sin sesiones ni cookies de SPA, Swagger UI apagado en el perfil `evento`, mensajes de
  validación en `es_MX` con `application/problem+json`, cambios de esquema en la migración original hasta el
  primer despliegue, licencia propietaria y WSL2 como entorno recomendado en Windows. Las que requieren
  código quedan marcadas como pendientes de implementar.
- CI: job `changes` (detección de cambios con `dorny/paths-filter`) y job `gate`, único check obligatorio
  en la protección de ramas; falla si `changes` no termina bien o si algún job falla, se cancela o se omite
  habiendo cambios relevantes.
- `SANCTUM_TOKEN_EXPIRATION` (minutos, 720 por defecto) en `api/.env.example`.
- `L5_SWAGGER_ENABLED` en `api/.env.example`: con `false` no existen `/api/documentation`, `/docs` ni sus
  recursos.
- Docker Compose: límite de memoria por servicio y rotación de logs (`json-file`, 5 archivos de 10 MB).
- Pruebas de caducidad de tokens, de autenticación solo por token y de Swagger activo/apagado.
- Base de datos del ciclo 1: `concursos`, `estilos`, `categorias`, `mesas`, `tarjetas`, `parejas`,
  `integrantes`, `contadores` y `bitacora`, con llaves de identidad, `timestamptz`, llaves foráneas
  compuestas por concurso, `CHECK` con nombre, exclusiones `gist` para rangos de edad y de tarjetas sin
  traslape, índice único parcial de tarjeta por pareja activa y columnas `*_norm` generadas con
  `normalizar_texto()` (IMMUTABLE, `unaccent` calificado; compatible con `make restore`).
- Bitácora de solo inserción (trigger que rechaza `UPDATE` y `DELETE`).
- Enums `Rol` (8 roles), `EstadoInscripcion`, `EstadoPareja`, `EstadoUsuario`, `OrigenCategoria` y
  `OrigenRegistro`; modelos mínimos y factories.
- `GenerarFolio`: folio por concurso (`NF27-00001`) con un contador atómico, sin duplicados en concurrencia.
- `CatalogoSeeder`: NF27, 6 estilos, 3 categorías, 3 mesas (1–250, 251–500, 501–750) y tarjetas 1–800 con la
  reserva central 751–800 sin mesa.
- `DevelopmentSeeder` con contenido: 10 usuarios (7 roles y 3 capturadores) con PIN aleatorio y token
  `swagger-dev`; `make fresh` los crea e imprime sus credenciales en desarrollo.
- Pruebas de las restricciones de la base, de los seeders y suite `tests/Concurrencia` (procesos en paralelo
  pidiendo folios), que también corre en CI.
- Reserva central de tarjetas en `concursos` (`reserva_desde`, `reserva_hasta`) y triggers
  `mesas_fuera_de_reserva` y `concursos_reserva_sin_mesas`: ningún rango de mesa la invade.
- `concursos_un_solo_activo`: solo un concurso activo a la vez.
- `integrantes.concurso_id` con llaves compuestas hacia `parejas` y `categorias`.
- `parejas_categoria_sistema_check`: con categoría de origen `sistema`, la vigente es la calculada.
- Datasets de prueba para cada condición de las restricciones y para los bordes del catálogo (edades y
  números de tarjeta).
- Acceso (`POST /api/v1/auth/login`, `POST /auth/logout`, `GET /auth/me`): usuario + PIN de 6 dígitos, un
  token de Sanctum por dispositivo (`device_name`) con las habilidades del rol; volver a entrar desde el mismo
  dispositivo reemplaza solo el token anterior de ese usuario. `me` devuelve usuario, rol, mesa (capturador)
  y habilidades; `logout` revoca solo el token actual.
- Bloqueo por intentos fallidos (`LOGIN_MAX_INTENTOS=5`, `LOGIN_BLOQUEO_MINUTOS=15`) con
  `users.intentos_fallidos` y `bloqueado_hasta`: `429 acceso_bloqueado` con `Retry-After`. Entrar bien
  reinicia el contador. Comando `usuarios:desbloquear` y objetivo
  `make desbloquear USUARIO=... QUIEN=... MOTIVO=...`: exige el motivo y quién lo autoriza (ADT o ENC activo),
  y los dos quedan en la bitácora.
- Límite de peticiones en `/auth/login`: 10 por minuto por IP y usuario (`LOGIN_LIMITE_POR_MINUTO`) y 60 por
  minuto por IP con cualquier usuario (`LOGIN_LIMITE_POR_MINUTO_IP`); 120 por minuto por usuario en el resto
  del API.
- Autorización: tabla central de permisos (`App\Domain\Acceso\MatrizPermisos`, la matriz del SRS §7 celda
  por celda), un Gate por permiso y middleware `permiso` (`ExigirPermiso::para(Modulo, Accion)`) que exige
  además la habilidad del token. Prueba que compara la tabla con el SRS y otra que exige token y permiso en
  toda ruta nueva de `/api/v1`.
- El capturador lee catálogos, su mesa, tarjetas y las parejas de su mesa con `registro:leer`
  (`configuracion.ver` e `inscripciones.ver`); ENC, ORG, AUD y COB siguen recibiendo 403 en esas lecturas.
- Pruebas de la capa del Gate: aunque el token traiga la habilidad, la tabla niega a JUR, MC y ADT las
  lecturas de M03 y a JUR, MC, ORG, AUD, COB y ENC el alta de parejas (`403 sin_permiso` en
  `application/problem+json`). Prueba unitaria: cada habilidad de un rol la exige un permiso que ese rol
  tiene en la tabla.
- Pruebas de la caducidad del token en el borde (sirve a las 11 h 59 min 59 s, 401 a las 12 h 00 min 01 s) y
  del desbloqueo de punta a punta (bloqueo, `usuarios:desbloquear` y login 200 antes de los 15 minutos).
- Errores del API en `application/problem+json` con `codigo` estable (`docs/API.md` §2).
- Bitácora de acceso: login exitoso, login fallido (con motivo), bloqueo, desbloqueo y logout, con IP,
  dispositivo y origen (`despues.origen`: `api` o `consola`, sin cambiar el esquema).
- OpenAPI de los endpoints de acceso con el esquema bearer (botón Authorize) y esquemas compartidos
  (`Problema`, `UsuarioActual`, `Sesion`, `Mesa`).
- Subred fija para la red de Docker (`DOCKER_SUBNET`, `172.30.0.0/24`) y `TRUSTED_PROXIES`: Laravel solo
  confía en `X-Forwarded-For`/`-Proto` desde esa red, y así `request()->ip()` es la IP del dispositivo.
- `docs/` montado de solo lectura en el contenedor `app` (`/var/www/docs`) para las pruebas que leen el SRS;
  un cambio en `docs/SRS.md` dispara la CI del API.
- Regla de categoría de la pareja (`App\Domain\Inscripcion\CalculadoraCategoria`, RF-INS-06, RF-INS-07,
  RF-INS-09): la categoría del integrante mayor, con el promedio, la diferencia y los avisos
  `categoria_del_mayor`, `diferencia_edad` y `categoria_distinta_a_mesa`; una edad sin categoría (menor de 6)
  rechaza la pareja. Las categorías vienen de la base, no del código.
- `POST /api/v1/parejas/previsualizacion` (capturador, `inscripciones.crear`): calcula la categoría con las del
  concurso de su mesa, sin guardar nada. `422 edad_fuera_de_rango` con `errores` por integrante. Con
  `numero_tarjeta` opcional, avisa `tarjeta_fuera_de_rango` si la tarjeta existe y no es del rango de su mesa.
- Los errores propios del API pueden traer `errores` por campo, como la validación.
- `POST /api/v1/parejas` (capturador, `inscripciones.crear`): alta de la pareja en su mesa con sus dos
  integrantes, la tarjeta (bloqueada `FOR UPDATE`; `422 tarjeta_inexistente`, `tarjeta_de_reserva` o
  `tarjeta_ocupada`), el folio y la bitácora (`inscripcion.pareja_registrada`), en una transacción. Categoría
  manual con observación obligatoria (CA-03). Avisos `tarjeta_fuera_de_rango` (la tarjeta no es del rango de la
  mesa del capturador) y `nombre_duplicado`, además de los de la categoría.
  `Idempotency-Key` obligatoria (sin ella o vacía, `422 validacion`): la misma clave con los mismos datos devuelve
  la pareja ya registrada (200); con otros, `409 idempotencia_en_conflicto`. Prueba de concurrencia: 6 altas
  simultáneas con la misma tarjeta, gana una.
- Prueba de que la mesa de la pareja sale del usuario autenticado: un `mesa_id` en el cuerpo del alta se ignora
  y tampoco cambia el aviso `tarjeta_fuera_de_rango`.
- Prueba de que `API.md` y `DATABASE.md` citan la versión vigente del SRS y de que la especificación OpenAPI lleva la
  versión de `API.md`.
- Aviso `integrantes_repetidos` en el alta y en la previsualización: los dos integrantes de la pareja tienen el mismo
  nombre completo, sin distinguir acentos ni mayúsculas (RF-INS-12).
- La previsualización avisa `tarjeta_de_reserva` si el número cae en la reserva central del concurso; el alta lo sigue
  rechazando con `422` y el mismo código.
- Fuera de producción, leer una relación de Eloquent que no se cargó lanza una excepción (`Model::preventLazyLoading()`): una consulta por fila (N+1) hace fallar las pruebas. En el perfil `evento` no se bloquea.
- `GET /parejas/{folio}`: detalle de una pareja registrada (SRS §7, M03). El capturador ve las de su mesa; el encargado del evento, el organizador, el auditor y el cobrador, todas; las dadas de baja, solo el encargado y el auditor (`ParejaPolicy`, `Pareja::visiblePara()`). Una pareja fuera del alcance del usuario responde `404`, igual que un folio que no existe. El organizador y el cobrador reciben el perfil reducido: sin teléfono, observaciones, observación de la categoría, quién registró, documentos ni firma de tutor. Respuestas con `Cache-Control: no-store`.
- `GET /parejas`: listado paginado en el servidor (DataTables), con el mismo alcance y los mismos perfiles que el detalle. Búsqueda `q` sin distinguir mayúsculas ni acentos en folio, tarjeta, municipio, grupo y nombre completo (todas las palabras); filtros `estilo`, `categoria`, `mesa`, `estado`, `estado_inscripcion` y `categoria_origen`; `orden` por una lista fija de columnas, y `meta` con `total` y `total_filtrado`. Un parámetro inválido da `422`.
- `ParejasDemoSeeder`: 50 parejas ficticias para probar el listado (`make seed SEEDER=ParejasDemoSeeder`). Solo con `APP_ENV=local` y a petición: ningún otro seeder las crea. Deja libres las primeras tarjetas de cada mesa.

### Changed

- `users`: estructura definitiva (usuario, nombre, hash del PIN, rol, mesa, estado, bloqueo); sin `email` ni
  `remember_token`. Su migración se editó (sin `alter`) y se renombró para correr después de `mesas`.
- Tarjetas sin estado ni "anulada": el número es único entre parejas activas y se libera al dar de baja una
  pareja; la corrección del número es un `UPDATE` que queda en bitácora.
- `CatalogoSeeder`: manda la base. Crea lo que falta y no sobrescribe lo existente (cuota, fechas, rangos,
  estilos desactivados, reserva); crea solo las tarjetas que falten y avisa, sin corregir, de las que ya no
  coinciden con el rango de su mesa.
- `idempotency_key` única por capturador (`registrada_por`, `idempotency_key`), ya no global.
- La suite `tests/Concurrencia` ya no usa `DatabaseTruncation`: cada prueba borra solo las filas que creó.
- SRS: RF-INS-13, RF-INS-14 (rangos, reserva y número libre tras la baja), RNF-07 (750 parejas), RN-01,
  RN-03, RF-RES-01 (cadena de hash pendiente) y pendiente 7 resuelto. Glosario y arquitectura: el número es
  único entre parejas activas.
- `API.md`: login, logout y me no piden habilidades; los roles distintos de capturador no tienen ninguna.
  Las parejas se identifican por folio; el `uuid` es interno.
- `API.md` v0.3: detalle del acceso, tabla de códigos de error, autorización en dos capas y explícito que
  ENC, ORG, AUD y COB reciben 403 en registro en este ciclo porque su token no trae habilidades. Cada
  endpoint de catálogos y parejas indica el permiso que declara.
- SRS v1.3, con una sección "Historial de cambios" que resume esta versión (rangos de tarjetas y reserva,
  baja sin reasignación automática, matriz del capturador y "enlace" de la pantalla pública). `API.md` y
  `DATABASE.md` lo citan como v1.3.
- SRS v1.4 (RF-INS-13, RF-INS-14): cualquier mesa usa cualquier número libre, aunque sea del rango de otra,
  sin aviso (se quita `tarjeta_fuera_de_rango`). Un número de la reserva central se rechaza con
  `422 tarjeta_de_reserva` y la pareja no se registra; antes era un aviso.
- SRS v1.5 (RF-INS-13, RF-INS-14): un número libre que no es del rango de la mesa del capturador se acepta con
  el aviso `tarjeta_fuera_de_rango`, que no bloquea; en v1.4 era sin aviso. `API.md` y `DATABASE.md` citan v1.5.
- SRS §7: el capturador tiene `V` en M01 (solo lo que necesita la captura: estilos, categorías, rangos de
  edad, cuota y su mesa) y `V,C,E (su mesa)` en M03, antes `—` y `C,E`.
- El "token" de la pantalla pública se llama ahora "enlace" (SRS §3, RF-PUB-01, fila M14 de §7; y en
  `REQUERIMIENTOS.md`: rol pantalla pública, RF-PUB-01, modelo de datos y CA-37) y la entrada del glosario,
  "Enlace de pantalla pública", para no confundirlo con el token de acceso.
- Una petición sin token responde `401` aunque no pida JSON (antes intentaba redirigir a `route('login')`).
- Recrear la red de Docker una vez por la subred fija: `make down && make up`.
- SRS v1.6 (RF-INS-08): el capturador solo puede cambiar la categoría hacia una superior; bajarla requiere al
  encargado del evento. `API.md` y `DATABASE.md` citan v1.6.
- `POST /parejas`: una `categoria_manual` menor que la categoría calculada (orden por rango de edad: Infantil,
  Juvenil, Adulto) responde `422 categoria_menor_a_la_calculada` con el error en `categoria_manual`, y no se
  registra nada. Subirla o elegir la misma sigue permitido. Antes se aceptaba cualquier categoría.
- `POST /parejas`: una `categoria_manual` igual a la calculada no cuenta como cambio: `categoria_origen` queda en
  `sistema`, no se guarda `categoria_observacion` y la bitácora no lleva motivo (SRS v1.6, RF-INS-08). Antes
  quedaba como cambio del capturador.
- `POST /parejas`: el aviso `categoria_distinta_a_mesa` compara la mesa con la categoría registrada (la de
  `categoria_manual` si el capturador la cambió) y su mensaje nombra esa categoría (SRS v1.6, RF-INS-07). Antes
  comparaba con la calculada.
- `POST /parejas` lee la mesa, el concurso y las categorías una sola vez por alta (antes, dos o tres veces), con
  el mismo filtro de categorías activas que la previsualización.
- SRS v1.7: la hoja de pre-registro ya no es un documento requerido (RF-INS-10, CA-17); nombre en tres campos con el
  apellido materno opcional (RF-INS-05); solo el administrador técnico gestiona el alta masiva por CSV, antes también
  el encargado (RF-INS-01); aviso si los dos integrantes se llaman igual (RF-INS-12); alcance y perfiles de la consulta
  de parejas (§7). `API.md` (v0.4) y `DATABASE.md` (v0.5) citan v1.7, y la especificación OpenAPI declara 0.4.0.
- `POST /parejas` y `POST /parejas/previsualizacion` comparten normalización, reglas y mensajes
  (`DatosDeParejaRequest`). Nombres, apellidos, municipio y grupo se guardan en Unicode NFC, con un solo espacio entre
  palabras, y deben tener al menos una letra; `telefono` exige al menos 7 dígitos; `estilo` no distingue mayúsculas.
  La previsualización valida ahora todos los campos del alta que vengan; solo la edad es obligatoria.
- `categoria_observacion` sin `categoria_manual` responde `422 validacion`; antes se ignoraba en silencio.
- El mensaje del aviso `nombre_duplicado` dice a qué integrante se refiere ("El integrante 2 (…) ya está inscrito…");
  antes, si los dos se llamaban igual, salían dos avisos idénticos.
- La hoja de pre-registro deja de ser un documento de la inscripción (SRS v1.7, RF-INS-10): `documentos` ya no trae `hoja_preregistro` ni la acepta (se ignora si se envía), y una migración con reversa elimina `integrantes.doc_hoja_preregistro`. Las llaves `acta`, `curp`, `ine` y `foto` no cambian. Las bases de desarrollo que ya existen la aplican con `make migrate`.
- Los tokens del encargado del evento, el organizador, el auditor y el cobrador traen la habilidad `registro:leer` (antes, ninguna), para consultar parejas. Los emitidos antes no la tienen: hay que volver a entrar, o volver a sembrar los usuarios de desarrollo.

### Fixed

- `POST /parejas` y `POST /parejas/previsualizacion` rechazan con `422 validacion` los `integrantes` enviados
  como objeto (`{"0": ..., "1": ...}`) en vez de lista. La regla `list` no lo detectaba porque PHP decodifica
  los dos igual; la nueva regla `App\Rules\ListaEnJson` lee el cuerpo original. Antes, el alta respondía `201`.
- `POST /parejas` rechaza con `422 validacion` los caracteres Unicode de control (Cc) y de formato (Cf) en
  nombres, apellidos, municipio, grupo, teléfono y `categoria_observacion`; en `observaciones` solo admite el
  salto de línea y el tabulador. Nueva regla reutilizable `App\Rules\SinCaracteresDeControl`. Antes, U+001C a
  U+001F daban `500` (el `CHECK` de "no vacío" de PostgreSQL los cuenta como blancos), un byte nulo hacía que
  repetir la `Idempotency-Key` con los mismos datos diera `409` (el driver corta el texto en el byte nulo) y un
  U+200B, U+200D o U+00AD dentro del nombre evitaba el aviso `nombre_duplicado`.
- La reserva central tiene una sola fuente: `POST /parejas` decide si un número es de la reserva con el rango
  del concurso (`reserva_desde`–`reserva_hasta`, protegido por triggers), no con `tarjetas.mesa_id IS NULL`.
  Si Adulto pasa a 501–700 y la reserva a 701–800, las tarjetas 701–750 que conservan la mesa de Adulto dan
  `422 tarjeta_de_reserva`; antes el capturador podía usarlas.
- `POST /parejas` reconoce que el índice de la tarjeta activa ganó a otra alta por el SQLSTATE `23505` y el
  nombre de la restricción en el mensaje del servidor. Antes buscaba el nombre en todo el mensaje de la
  excepción, que incluye los datos enviados: unas observaciones con ese texto convertían otra violación de
  unicidad en `422 tarjeta_ocupada`.
- `normalizar_texto()` recorta tabulador, salto de línea y NBSP en los extremos (antes dejaba un espacio
  sobrante). Los `CHECK` de "no vacío" usan `~ '\S'`, que no acepta un texto hecho solo de blancos.
- La bitácora rechaza `TRUNCATE`, también en cascada desde `concursos` o `users`.
- PHP 8.4 como única versión: `composer.json` (`^8.4`, plataforma 8.4.0) y CI sin la matriz 8.3/8.4.
- CI: corre en todo PR hacia `main` y `develop` y en push a esas ramas (antes, solo con cambios en `api/**`).
  Las actions de terceros se fijan por SHA de commit.
- Swagger UI y su JSON apagados en el perfil `evento` (`L5_SWAGGER_ENABLED=false` en Compose).
- `docs/ENTORNO.md` §8: lista de verificación de la red del evento (Wi-Fi exclusivo del personal, WPA2/WPA3,
  clave limitada y red aparte para el público) y el sistema operativo del servidor como decisión pendiente.
- `POST /parejas` acepta `observaciones` con saltos de línea de Windows (`\r\n`) y los guarda como `\n`; antes daba 422.
- Repetir la `Idempotency-Key` con el mismo contenido escrito con otros espacios, otra forma Unicode u otro tipo de
  salto de línea responde `200` con la misma pareja; antes daba `409`.
- Swagger ya no propone un `Idempotency-Key` fijo en `POST /parejas`: al probar dos altas seguidas con él, la segunda devolvía la primera pareja o daba `409`. Ahora solo indica el formato UUID. Los ejemplos del alta usan un teléfono del rango reservado `000`.

### Security

- Los tokens de Sanctum caducan a las 12 horas; un valor vacío o 0 también usa 720 minutos.
- Sanctum autentica solo por token Bearer: sin dominios *stateful* ni guard de sesión, sin el middleware
  de cookies y CSRF de SPA, y sin la ruta `/sanctum/csrf-cookie` (404).
- Login sin enumeración de usuarios: misma respuesta (`401 credenciales_invalidas`) y mismo tiempo mínimo
  para usuario inexistente, inactivo o PIN incorrecto; los usuarios inexistentes también se "bloquean".
- Los intentos de login contra un mismo usuario se atienden de uno en uno, exista o no (bloqueo consultivo
  `pg_advisory_xact_lock` por usuario, con el bcrypt real o señuelo dentro): el contador del usuario
  inexistente ya no pierde fallos con peticiones simultáneas, y con peticiones simultáneas el tiempo de
  respuesta tampoco revela si el usuario existe. Pruebas con procesos en paralelo en `tests/Concurrencia`.
- El token de un usuario inactivo deja de servir de inmediato (una sola regla en
  `Sanctum::authenticateAccessTokensUsing`, preparada para una caducidad por rol).
- El comodín `*` de Sanctum no concede habilidades en el middleware `permiso`.
- Un token con alguna habilidad que su rol no tiene (incluido el comodín `*`) no autentica: `401` desde
  `ValidarTokenDeAcceso`, antes de llegar a la tabla de permisos.
- Nginx reemplaza los `X-Forwarded-*` del cliente: nadie puede inventar su IP para saltarse los límites ni
  ensuciar la bitácora.
- La bitácora nunca guarda el PIN ni el token.
- `usuarios:desbloquear` exige el motivo y quién lo autoriza (`--quien`, validado contra un administrador
  técnico o encargado de evento activo); la bitácora guarda su `user_id`. `make desbloquear` pasa el usuario,
  quién y el motivo como variables de entorno con su texto literal: un `$` o unas comillas en el motivo no se
  interpretan ni rompen el comando.
- Sin rutas `storage/{path}` (GET ni PUT): el disco `local` ya no sirve archivos (`serve` en `false`, RN-07).
  La prueba de rutas recorre todas las rutas registradas, con una lista blanca (método y URI) de las que no
  son del API, y exige que ninguna ruta del API excluya middleware.
- CORS cerrado por defecto (`config/cors.php` publicado): antes, sin publicarlo, el framework aceptaba
  cualquier origen y cabecera en `api/*`. Ahora solo los orígenes de `CORS_ALLOWED_ORIGINS` (vacía: ninguna
  ruta con CORS), con las cabeceras `Authorization`, `Content-Type`, `Accept` e `Idempotency-Key`, sin
  credenciales y exponiendo `Retry-After`.
- `device_name` del login solo acepta letras sin acentos, números, espacios, punto, guion y guion bajo (de 1
  a 100): nada de caracteres de control, saltos de línea ni símbolos en la bitácora.
- Todas las respuestas del login, también los errores y el `429`, llevan `Cache-Control: no-store`
  (middleware `SinCache`, por fuera de los límites de peticiones). Todo `401` lleva `WWW-Authenticate: Bearer`.
- `nesbot/carbon` 3.15.1 → 3.15.2 (CVE-2026-141398 y CVE-2026-140253: tiempo cuadrático en `isoFormat()`,
  `translatedFormat()` y `CarbonInterval::fromString()`), con `symfony/translation` 7.4.26 y los polyfills
  1.44.1; Symfony se queda en la rama 7.4.
- `guzzlehttp/guzzle` 8.6.0 → 8.6.5 (GHSA-q8xj-qg45-4pvq: líneas de encabezado de respuesta leídas como
  encabezados aparte; GHSA-fhrc-5gm6-wm85: credenciales del proxy enviadas al origen por el túnel), con
  `guzzlehttp/psr7` 3.6.1. El API no hace peticiones HTTP salientes.
- `laravel/framework` 13.44.1 → 13.46.0: corrige 10 avisos de severidad media (suplantación de IP con
  `X-Forwarded-For` cuando se confía en `*`; `X-Forwarded-Prefix` sin validar en URL generadas y etiquetas de
  Vite; redirección abierta en `enforceSameOrigin()`; operador inyectado en la forma corta de
  `whereRelation()`, `wherePivot()` y `whereNot()`; memoria agotada al formatear mensajes de validación con
  comodines; tres fallos de la regla `distinct`). Arrastra parches de Symfony 7.4.26, `league/commonmark`
  2.10.12, `laravel/prompts` 0.3.29 y `webmozart/assert` 2.6.0. Ningún componente de Symfony salta a 8.0.
