<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Contadores por concurso (por ahora, el del folio). Se incrementan con un INSERT ... ON CONFLICT
 * DO UPDATE ... RETURNING, que bloquea la fila: se aceptan saltos, nunca duplicados.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contadores', function (Blueprint $table) {
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->string('nombre', 50);
            $table->bigInteger('valor')->default(0);

            $table->primary(['concurso_id', 'nombre']);
        });

        DB::statement('ALTER TABLE contadores ADD CONSTRAINT contadores_valor_check CHECK (valor >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('contadores');
    }
};
