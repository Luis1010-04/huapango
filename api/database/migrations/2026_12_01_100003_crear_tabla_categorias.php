<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->string('clave', 30);
            $table->string('nombre', 100);
            $table->smallInteger('edad_min');
            $table->smallInteger('edad_max')->nullable()->comment('Nulo = sin tope');
            $table->smallInteger('orden');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();

            $table->unique(['concurso_id', 'clave']);
            $table->unique(['concurso_id', 'id']);
        });

        DB::statement('ALTER TABLE categorias ADD CONSTRAINT categorias_edad_min_check CHECK (edad_min >= 0)');
        DB::statement('ALTER TABLE categorias ADD CONSTRAINT categorias_edad_max_check CHECK (edad_max IS NULL OR edad_max >= edad_min)');
        // Rangos de edad sin traslape dentro del concurso ([min, max], max nulo = sin tope).
        DB::statement(<<<'SQL'
            ALTER TABLE categorias ADD CONSTRAINT categorias_rangos_sin_traslape
            EXCLUDE USING gist (concurso_id WITH =, int4range(edad_min, edad_max, '[]') WITH &&)
            SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};
