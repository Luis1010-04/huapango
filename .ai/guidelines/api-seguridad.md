# Guía de API y seguridad

## API
- Versionada (`/api/v1`). Rutas y campos en español `snake_case`.
- Controladores delgados; validación en `FormRequest`; casos de uso en `Actions`; reglas puras en `Domain` (todo bajo `api/app/`).
- Respuestas con `API Resources`. Nunca modelos crudos.
- Errores `application/problem+json` con `codigo` estable y mensajes en español de México (`App\Exceptions\RenderizadorDeProblemas`; un error de negocio extiende `App\Exceptions\ProblemaHttp` con su código). Los mensajes de validación también, en `es_MX` y dentro de la misma respuesta (decisión; pendiente de implementar: hoy cada `FormRequest` trae sus `messages()` en español).
- Avisos no bloqueantes en `avisos`.
- Altas idempotentes con `Idempotency-Key`.
- Paginación estándar; máximo 100 por página.
- Cada endpoint se documenta con atributos de OpenAPI al crearlo (roles, errores, ejemplos); `make docs` debe generar la especificación sin errores. Pendiente: verificación en CI de que el OpenAPI generado esté al día.
- Los PDF se generan al momento y no se almacenan.

## Autenticación y autorización
- Sanctum con **un token por dispositivo** (`Authorization: Bearer`); habilidades según el rol.
- **Sin sesiones ni cookies de SPA:** no se usa el modo *stateful* de Sanctum.
- PIN de 6 dígitos con `Hash`; límite de intentos y bloqueo temporal; mensajes que no revelan si existe el usuario.
- **Denegar por defecto.** Policy + habilidad del token en cada endpoint. El 403 se prueba para cada rol.
- Cada ruta lleva `auth:sanctum` y declara su permiso con `ExigirPermiso::para(Modulo::..., Accion::...)`. El permiso del rol sale de la tabla central `App\Domain\Acceso\MatrizPermisos` (la matriz del SRS §7; una prueba la compara con el SRS) y la habilidad de token que exige, de la misma tabla. No se autoriza con comparaciones sueltas de `role`. Las reglas finas (su mesa) van en la Policy.
- El capturador solo accede a parejas de **su mesa**.
- Los tokens **caducan a las 12 horas** de emitirse (`SANCTUM_TOKEN_EXPIRATION`; vacío o 0 también usan 720 minutos). Además se revocan al cerrar sesión, y el de un usuario inactivo deja de servir de inmediato. Una caducidad por rol se agrega en `App\Actions\Acceso\ValidarTokenDeAcceso`, sin quitar la caducidad global.
- La IP de cada petición es la del dispositivo (`TRUSTED_PROXIES` solo con la red de Docker; Nginx reemplaza los `X-Forwarded-*` del cliente). No leas encabezados de IP a mano: usa `$request->ip()`.

## Datos personales
- Hay **menores de edad**. Minimizar: no guardar copias de documentos ni fotografías; solo marcas de "recibido".
- No registrar PIN, tokens ni datos completos en logs.
- Datos de prueba falsos (faker `es_MX`). El CSV real del pre-registro nunca se sube al repositorio.
- Aviso de privacidad visible para el equipo de inscripción.

## Secretos
- `.env` (raíz, Compose) y `api/.env` (Laravel) fuera del repositorio. Sus `.env.example` solo con ejemplos.
- Credenciales de desarrollo se imprimen únicamente con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`.
- Si se filtra un secreto, se **rota**; borrar el commit no basta.

## Red del evento
- HTTP en red cerrada WPA2/WPA3 en el MVP. HTTPS queda como mejora.
- Base de datos sin puertos publicados. `APP_DEBUG=false` (el perfil `evento` lo fuerza).
- Swagger UI y su JSON no existen en el perfil `evento` (`L5_SWAGGER_ENABLED=false`, lo fija Compose).
