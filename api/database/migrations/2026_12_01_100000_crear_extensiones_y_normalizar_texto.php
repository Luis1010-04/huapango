<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/*
 * Extensiones de PostgreSQL y la función de normalización de texto (docs/DATABASE.md §1 y §2).
 *
 * normalizar_texto() quita acentos (unaccent), convierte cada racha de blancos (espacio, tabulador,
 * salto de línea, NBSP) en un espacio, recorta los extremos y pasa a minúsculas. El orden importa:
 * btrim() sin segundo argumento solo quita el espacio, así que se recorta DESPUÉS de colapsar; si
 * no, "Zimapán\t" quedaría como "zimapan " y no coincidiría con "Zimapán".
 *
 * Es IMMUTABLE para poder usarse en columnas generadas (*_norm). Todo va calificado con su
 * esquema, incluido el diccionario de unaccent: pg_restore corre con search_path vacío y, al
 * recalcular las columnas generadas, no encontraría unaccent sin calificar (make restore fallaría).
 *
 * Ojo: lower() y \s dependen de la versión de ICU. Si cambia la imagen de PostgreSQL, hay que
 * recalcular las columnas *_norm (docs/DATABASE.md §2).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::statement('CREATE EXTENSION IF NOT EXISTS unaccent');
        DB::statement('CREATE EXTENSION IF NOT EXISTS pg_trgm');
        DB::statement('CREATE EXTENSION IF NOT EXISTS btree_gist');

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.normalizar_texto(texto text)
            RETURNS text
            LANGUAGE sql
            IMMUTABLE
            STRICT
            PARALLEL SAFE
            AS $$
                SELECT pg_catalog.lower(
                    pg_catalog.btrim(
                        pg_catalog.regexp_replace(
                            public.unaccent('public.unaccent'::regdictionary, texto),
                            '\s+', ' ', 'g'
                        )
                    )
                )
            $$
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP FUNCTION IF EXISTS public.normalizar_texto(text)');
        DB::statement('DROP EXTENSION IF EXISTS btree_gist');
        DB::statement('DROP EXTENSION IF EXISTS pg_trgm');
        DB::statement('DROP EXTENSION IF EXISTS unaccent');
    }
};
