<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('estilos', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->string('clave', 30);
            $table->string('nombre', 100);
            $table->smallInteger('orden');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();

            $table->unique(['concurso_id', 'clave']);
            // Destino de llaves foráneas compuestas: lo que referencia un estilo es del mismo concurso.
            $table->unique(['concurso_id', 'id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('estilos');
    }
};
