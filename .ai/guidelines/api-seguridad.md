# Guía de API y seguridad

## API
- Versionada (`/api/v1`). Rutas y campos en español `snake_case`.
- Controladores delgados; validación en `FormRequest`; casos de uso en `Actions`; reglas puras en `Domain` (todo bajo `api/app/`).
- Respuestas con `API Resources`. Nunca modelos crudos.
- Errores `application/problem+json` con `codigo` estable y mensajes en español de México. Los mensajes de validación también, en `es_MX` y dentro de la misma respuesta (decisión; pendiente de implementar).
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
- El capturador solo accede a parejas de **su mesa**.
- Los tokens **caducan a las 12 horas** de emitirse (`SANCTUM_TOKEN_EXPIRATION`; vacío o 0 también usan 720 minutos). Además se revocan al cerrar sesión o al inactivar al usuario. Si un rol necesita tokens más largos, se resuelve por rol, sin quitar la caducidad global.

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
