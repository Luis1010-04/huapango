<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Tarjetas preimpresas, una fila por número. mesa_id es la mesa a la que se repartió (nulo: ninguna,
 * como las de la reserva central). Qué números son de la reserva lo decide el rango del concurso
 * (concursos.reserva_desde–reserva_hasta), no mesa_id; solo los asigna encargado_evento (regla de la
 * aplicación). Sin estado ni "anulada": que una tarjeta esté ocupada lo decide el índice único parcial
 * de parejas (una sola pareja ACTIVA por tarjeta).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tarjetas', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->integer('numero');
            $table->bigInteger('mesa_id')->nullable()->comment('Mesa a la que se repartió; nulo = ninguna. La reserva la decide el rango del concurso');
            $table->timestampsTz();

            $table->unique(['concurso_id', 'numero']);
            $table->unique(['concurso_id', 'id']);
            $table->foreign(['concurso_id', 'mesa_id'])->references(['concurso_id', 'id'])->on('mesas');
            $table->index('mesa_id');
        });

        DB::statement('ALTER TABLE tarjetas ADD CONSTRAINT tarjetas_numero_check CHECK (numero >= 1)');
    }

    public function down(): void
    {
        Schema::dropIfExists('tarjetas');
    }
};
