# Herramientas del MCP de Laravel Boost

El servidor MCP `laravel-boost` está definido en `.mcp.json` (raíz) y arranca con `docker compose exec -T app php artisan boost:mcp`: corre **dentro del contenedor `app`**, así que necesita el perfil `dev` levantado (`make up`). En el perfil `evento` no existe (Boost es dependencia de desarrollo y el servicio se llama `app-evento`).

Esta guía se mantiene a mano: `boost.json` tiene `"mcp": false` para que Boost no reescriba `.mcp.json`, y con eso Boost deja de generar su propia guía de herramientas.

## Cómo usarlas
- Las herramientas se llaman **desde el agente, por MCP**; no son comandos de terminal. Prefiérelas a alternativas manuales (comandos o lectura de archivos).
- Si el MCP no responde (perfil `dev` abajo, contenedor reiniciándose), usa el equivalente de la tabla, **siempre con `docker compose exec app` desde la raíz**. Nunca `php`, `composer` ni `artisan` en el host.

| Herramienta | Para qué | Sin MCP |
|---|---|---|
| `search-docs` | Documentación de Laravel y sus paquetes **en la versión instalada**. Úsala antes de cambios que dependan de APIs, configuración o sintaxis del ecosistema; omítela en cambios de solo texto. | Documentación oficial de la versión que da `docker compose exec app composer show <paquete>` |
| `database-schema` | Tablas, columnas, índices y llaves foráneas. Úsala antes de escribir migraciones o modelos: primero con `summary`, luego con `filter` para las tablas que te interesan. | `docker compose exec app php artisan db:show` y `docker compose exec app php artisan db:table <tabla>` |
| `database-query` | Consultas SQL **de solo lectura**. Úsala en vez de escribir SQL a mano en Tinker. | `make psql` (solo para leer) |
| `database-connections` | Nombres de las conexiones configuradas (hoy, `pgsql`). | `docker compose exec app php artisan config:show database.connections` |
| `get-absolute-url` | URL absoluta (esquema, host y puerto) de una ruta o ruta con nombre. Úsala antes de compartir una URL. | `APP_URL` de `api/.env` y `docker compose exec app php artisan route:list` |
| `last-error` | Último error o excepción del backend. | `docker compose exec app tail -n 100 storage/logs/laravel.log` |
| `read-log-entries` | Últimas N entradas del log de la aplicación (entiende entradas de varias líneas). | El mismo `tail` sobre `storage/logs/laravel.log` |
| `browser-logs` | Log del navegador. Hoy no aplica: no hay frontend (`web/` pendiente). | — |
| `record-rule` | Registra una regla del proyecto en `.ai/rules`. **Solo si la persona lo pide expresamente**, nunca por iniciativa propia. Dentro del contenedor esa carpeta es `api/.ai/rules/`; las guías del equipo viven en `.ai/guidelines/` de la raíz. | — |

El MCP **no** expone Tinker (`boost.tinker_tool_enabled` está apagado). Para ejecutar PHP en el contexto de la aplicación: `docker compose exec app php artisan tinker --execute '...'`, con comillas simples por fuera y dobles para las cadenas de PHP. Prefiere pruebas con factories a crear datos en Tinker.

## Datos
- `database-query`, `database-schema` y `database-connections` leen la base de **desarrollo** (`DB_DATABASE` del `.env` de la raíz), no la de pruebas (`huapango_test`).
- Solo lectura: los datos de negocio se cambian a través de la aplicación (acciones, seeders o pruebas), nunca con SQL suelto.
- Aunque los datos de desarrollo son falsos, no copies registros completos de personas a respuestas, issues ni otros sistemas.

## Búsqueda con `search-docs`
- Pasa `packages` para acotar cuando sepas qué paquetes aplican.
- Usa varias consultas amplias por tema: `['rate limiting', 'routing rate limiting', 'routing']`. Los resultados más relevantes salen primero.
- No pongas el nombre del paquete en la consulta: `test resource table`, no `filament 4 test resource table`.
- Sintaxis: palabras sueltas = Y lógico con raíces (`rate limit`); `"frase entre comillas"` = coincidencia exacta en orden; se pueden mezclar (`middleware "rate limit"`); varias consultas = O lógico (`queries=["authentication", "middleware"]`).
- Reutiliza resultados que ya tengas en contexto en vez de repetir la búsqueda.
