# Guía de PostgreSQL

- Versión mayor fija (17) y **última menor disponible** al crear el entorno.
- Fechas `timestamptz` en UTC. Dinero en `numeric(10,2)`. Nada de `float` para dinero.
- Llaves primarias de **identidad**; llaves foráneas **siempre declaradas**.
- Estados como `varchar` + `CHECK`; no tipos `ENUM` nativos (son difíciles de migrar).
- Reglas de integridad **en la base**: `NOT NULL`, `UNIQUE`, `CHECK`, exclusión para rangos (`btree_gist`).
- Índices para cada filtro y unión frecuente; GIN con `pg_trgm` para búsquedas por texto. No indexar por costumbre.
- Texto de búsqueda normalizado (`unaccent` + minúsculas) en columnas `*_norm`.
- Operaciones críticas en **transacción**; `SELECT … FOR UPDATE` o actualización atómica para asignaciones (tarjetas, folios).
- **Sin `DELETE`** sobre datos de negocio. Bitácora solo de inserción (trigger).
- Migraciones (`api/database/migrations/`): una idea por archivo, **reversibles**, sin datos de negocio. Mientras no haya nada desplegado, un cambio de esquema se hace **editando la migración original** (y `make fresh`); cuando exista una base real, solo **migraciones nuevas**.
- Evitar bloqueos largos: en tablas grandes, crear índices con `CONCURRENTLY` (en este proyecto el volumen es pequeño, pero se documenta).
- Usuario de la aplicación con **mínimo privilegio**; usuario de migraciones aparte (previsto para el evento: hoy hay un solo usuario, `DB_USERNAME`).
- Respaldos con `make backup` (`pg_dump`, formato custom) programado; **probar la restauración** (`make restore`) antes del evento.
- Pruebas siempre contra PostgreSQL real (base `huapango_test`), no SQLite.
- No exponer el puerto fuera de la máquina (la base no publica puertos; se entra con `make psql`); contraseñas largas y generadas (`make setup` genera `DB_PASSWORD`).
