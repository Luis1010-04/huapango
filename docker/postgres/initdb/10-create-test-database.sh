#!/bin/sh
# Se ejecuta SOLO la primera vez que se inicializa el volumen de la base.
# Crea la base de datos para las pruebas (Pest) si DB_TEST_DATABASE está definida.
set -e

if [ -n "${DB_TEST_DATABASE:-}" ]; then
    echo "Creando base de datos de pruebas: ${DB_TEST_DATABASE}"
    psql -v ON_ERROR_STOP=1 --username "$POSTGRES_USER" --dbname "$POSTGRES_DB" <<EOSQL
CREATE DATABASE "${DB_TEST_DATABASE}" OWNER "${POSTGRES_USER}";
EOSQL
fi
