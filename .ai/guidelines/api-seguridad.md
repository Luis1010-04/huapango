# Guía de API y seguridad

## API
- Versionada (`/api/v1`). Rutas y campos en español `snake_case`.
- Controladores delgados; validación en `FormRequest`; casos de uso en `Actions`; reglas puras en `Domain`.
- Respuestas con `API Resources`. Nunca modelos crudos.
- Errores `application/problem+json` con `codigo` estable y mensajes en español.
- Avisos no bloqueantes en `avisos`.
- Altas idempotentes con `Idempotency-Key`.
- Paginación estándar; máximo 100 por página.
- Cada endpoint se documenta con atributos de OpenAPI al crearlo (roles, errores, ejemplos). CI verifica que el JSON generado coincida.
- Los PDF se generan al momento y no se almacenan.

## Autenticación y autorización
- Sanctum con **un token por dispositivo**; habilidades según el rol.
- PIN de 6 dígitos con `Hash`; límite de intentos y bloqueo temporal; mensajes que no revelan si existe el usuario.
- **Denegar por defecto.** Policy + habilidad del token en cada endpoint. El 403 se prueba para cada rol.
- El capturador solo accede a parejas de **su mesa**.
- Los tokens no caducan por defecto; se revocan al cerrar sesión o al inactivar al usuario.

## Datos personales
- Hay **menores de edad**. Minimizar: no guardar copias de documentos ni fotografías; solo marcas de "recibido".
- No registrar PIN, tokens ni datos completos en logs.
- Datos de prueba falsos (faker `es_MX`). El CSV real del pre-registro nunca se sube al repositorio.
- Aviso de privacidad visible para el equipo de inscripción.

## Secretos
- `.env` fuera del repositorio. `.env.example` solo con ejemplos.
- Credenciales de desarrollo se imprimen únicamente con `APP_ENV=local` y `SEED_PRINT_CREDENTIALS=true`.
- Si se filtra un secreto, se **rota**; borrar el commit no basta.

## Red del evento
- HTTP en red cerrada WPA2/WPA3 en el MVP. HTTPS queda como mejora.
- Base de datos sin puertos publicados. `APP_DEBUG=false`.
