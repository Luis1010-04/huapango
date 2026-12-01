<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Los rangos de tarjetas viven aquí (configurables por concurso), no en código.
 *
 * Ningún rango de mesa puede invadir la reserva central del concurso (concursos.reserva_desde–
 * reserva_hasta). Lo vigilan dos triggers, uno por cada lado:
 * - mesas_fuera_de_reserva, al crear una mesa o cambiar su rango. Lee la reserva con FOR SHARE para
 *   que un cambio simultáneo de la reserva espere a que la mesa se confirme;
 * - concursos_reserva_sin_mesas, al cambiar la reserva de un concurso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mesas', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->bigInteger('categoria_id');
            $table->string('nombre', 100);
            $table->integer('tarjeta_desde');
            $table->integer('tarjeta_hasta');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();

            $table->unique(['concurso_id', 'nombre']);
            $table->unique(['concurso_id', 'id']);
            $table->foreign(['concurso_id', 'categoria_id'])->references(['concurso_id', 'id'])->on('categorias');
        });

        DB::statement('ALTER TABLE mesas ADD CONSTRAINT mesas_rango_check CHECK (tarjeta_desde >= 1 AND tarjeta_hasta >= tarjeta_desde)');
        DB::statement(<<<'SQL'
            ALTER TABLE mesas ADD CONSTRAINT mesas_rangos_sin_traslape
            EXCLUDE USING gist (concurso_id WITH =, int4range(tarjeta_desde, tarjeta_hasta, '[]') WITH &&)
            SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.mesas_fuera_de_reserva()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            DECLARE
                desde integer;
                hasta integer;
            BEGIN
                SELECT c.reserva_desde, c.reserva_hasta INTO desde, hasta
                FROM public.concursos c
                WHERE c.id = NEW.concurso_id
                FOR SHARE;

                IF desde IS NOT NULL
                    AND int4range(NEW.tarjeta_desde, NEW.tarjeta_hasta, '[]') && int4range(desde, hasta, '[]') THEN
                    RAISE EXCEPTION 'mesas_fuera_de_reserva: el rango %–% de la mesa invade la reserva central %–%',
                        NEW.tarjeta_desde, NEW.tarjeta_hasta, desde, hasta
                        USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$
            SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER mesas_fuera_de_reserva
            BEFORE INSERT OR UPDATE OF concurso_id, tarjeta_desde, tarjeta_hasta ON mesas
            FOR EACH ROW EXECUTE FUNCTION public.mesas_fuera_de_reserva()
            SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.concursos_reserva_sin_mesas()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                IF NEW.reserva_desde IS NOT NULL AND EXISTS (
                    SELECT 1
                    FROM public.mesas m
                    WHERE m.concurso_id = NEW.id
                        AND int4range(m.tarjeta_desde, m.tarjeta_hasta, '[]') && int4range(NEW.reserva_desde, NEW.reserva_hasta, '[]')
                ) THEN
                    RAISE EXCEPTION 'concursos_reserva_sin_mesas: la reserva central %–% cae sobre el rango de una mesa',
                        NEW.reserva_desde, NEW.reserva_hasta
                        USING ERRCODE = 'check_violation';
                END IF;

                RETURN NEW;
            END;
            $$
            SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER concursos_reserva_sin_mesas
            BEFORE UPDATE OF reserva_desde, reserva_hasta ON concursos
            FOR EACH ROW EXECUTE FUNCTION public.concursos_reserva_sin_mesas()
            SQL);
    }

    public function down(): void
    {
        DB::statement('DROP TRIGGER IF EXISTS concursos_reserva_sin_mesas ON concursos');
        DB::statement('DROP FUNCTION IF EXISTS public.concursos_reserva_sin_mesas()');
        Schema::dropIfExists('mesas');
        DB::statement('DROP FUNCTION IF EXISTS public.mesas_fuera_de_reserva()');
    }
};
