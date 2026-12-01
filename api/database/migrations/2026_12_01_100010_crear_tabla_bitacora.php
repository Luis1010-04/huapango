<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Bitácora de solo inserción: un trigger rechaza UPDATE y DELETE (docs/DATABASE.md §4).
 *
 * hash_anterior y hash (cadena de integridad) quedan nulables y SIN calcular: la cadena debe
 * resistir inserciones concurrentes (pg_advisory_xact_lock por concurso) y se implementará en un
 * ciclo posterior. Mejor nula que una cadena poco confiable.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bitacora', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('concurso_id')->nullable()->constrained('concursos');
            $table->foreignId('user_id')->nullable()->constrained('users');
            $table->string('accion', 100);
            $table->string('entidad', 100);
            $table->bigInteger('entidad_id')->nullable();
            $table->jsonb('antes')->nullable();
            $table->jsonb('despues')->nullable();
            $table->text('motivo')->nullable();
            $table->ipAddress('ip')->nullable();
            $table->string('dispositivo')->nullable();
            $table->timestampTz('created_at')->useCurrent();
            $table->string('hash_anterior', 64)->nullable();
            $table->string('hash', 64)->nullable();

            $table->index(['entidad', 'entidad_id']);
            $table->index('created_at');
        });

        DB::statement(<<<'SQL'
            CREATE OR REPLACE FUNCTION public.bitacora_solo_insercion()
            RETURNS trigger
            LANGUAGE plpgsql
            AS $$
            BEGIN
                RAISE EXCEPTION 'La bitácora es de solo inserción: % no permitido', TG_OP
                    USING ERRCODE = 'insufficient_privilege';
            END;
            $$
            SQL);

        DB::statement(<<<'SQL'
            CREATE TRIGGER bitacora_solo_insercion
            BEFORE UPDATE OR DELETE ON bitacora
            FOR EACH ROW EXECUTE FUNCTION public.bitacora_solo_insercion()
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('bitacora');
        DB::statement('DROP FUNCTION IF EXISTS public.bitacora_solo_insercion()');
    }
};
