<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Los rangos de tarjetas viven aquí (configurables por concurso), no en código.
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
    }

    public function down(): void
    {
        Schema::dropIfExists('mesas');
    }
};
