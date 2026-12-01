<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('concursos', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->string('clave', 20)->unique();
            $table->string('nombre', 200);
            $table->string('edicion', 50);
            $table->date('fecha_inicio');
            $table->date('fecha_fin');
            $table->date('fecha_corte_edad');
            $table->decimal('cuota_inscripcion', 10, 2);
            $table->smallInteger('diferencia_edad_maxima');
            $table->integer('total_tarjetas');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_fechas_check CHECK (fecha_fin >= fecha_inicio)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_cuota_check CHECK (cuota_inscripcion >= 0)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_diferencia_edad_check CHECK (diferencia_edad_maxima >= 0)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_total_tarjetas_check CHECK (total_tarjetas >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('concursos');
    }
};
