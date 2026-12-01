<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Concursos (docs/DATABASE.md §4). La reserva central de tarjetas (reserva_desde–reserva_hasta) se
 * guarda aquí, como los rangos de las mesas: es configuración, no código. Nula en las dos columnas
 * = concurso sin reserva. Que ninguna mesa la invada lo garantizan los triggers de la migración de
 * mesas. Solo puede haber un concurso activo a la vez.
 */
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
            $table->integer('reserva_desde')->nullable()->comment('Reserva central: primer número (nulo = sin reserva)');
            $table->integer('reserva_hasta')->nullable()->comment('Reserva central: último número');
            $table->boolean('activo')->default(true);
            $table->timestampsTz();
        });

        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_fechas_check CHECK (fecha_fin >= fecha_inicio)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_cuota_check CHECK (cuota_inscripcion >= 0)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_diferencia_edad_check CHECK (diferencia_edad_maxima >= 0)');
        DB::statement('ALTER TABLE concursos ADD CONSTRAINT concursos_total_tarjetas_check CHECK (total_tarjetas >= 1)');
        // Las dos columnas de la reserva van juntas (o ninguna) y forman un rango válido. Los IS NOT
        // NULL son necesarios: con una sola columna nula, la comparación daría NULL y un CHECK que
        // da NULL se acepta.
        DB::statement(<<<'SQL'
            ALTER TABLE concursos ADD CONSTRAINT concursos_reserva_check CHECK (
                (reserva_desde IS NULL AND reserva_hasta IS NULL)
                OR (
                    reserva_desde IS NOT NULL AND reserva_hasta IS NOT NULL
                    AND reserva_desde >= 1 AND reserva_hasta >= reserva_desde
                )
            )
            SQL);
        DB::statement('CREATE UNIQUE INDEX concursos_un_solo_activo ON concursos (activo) WHERE activo');
    }

    public function down(): void
    {
        Schema::dropIfExists('concursos');
    }
};
