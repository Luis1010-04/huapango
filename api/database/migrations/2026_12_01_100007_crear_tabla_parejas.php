<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Query\Expression;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Parejas inscritas (docs/DATABASE.md §4). Borrado lógico con estado + datos de inactivación.
 * Las referencias a estilo, categoría, mesa y tarjeta son llaves compuestas con concurso_id:
 * todo lo que usa una pareja es de su mismo concurso.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parejas', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->uuid('uuid')->default(new Expression('gen_random_uuid()'))->unique();
            $table->foreignId('concurso_id')->constrained('concursos');
            $table->bigInteger('estilo_id');
            $table->string('folio', 30)->nullable();
            $table->bigInteger('tarjeta_id')->nullable();
            $table->bigInteger('mesa_id')->nullable();
            $table->bigInteger('categoria_id')->nullable()->comment('Categoría vigente');
            $table->bigInteger('categoria_calculada_id')->nullable()->comment('La que propuso el sistema');
            $table->string('categoria_origen', 20)->default('sistema');
            $table->text('categoria_observacion')->nullable();
            $table->decimal('promedio_edad', 5, 2)->nullable();
            $table->smallInteger('diferencia_edad')->nullable();
            $table->string('municipio', 150);
            $table->text('municipio_norm')->storedAs('public.normalizar_texto(municipio::text)');
            $table->string('grupo', 150)->nullable();
            $table->text('grupo_norm')->nullable()->storedAs('public.normalizar_texto(grupo::text)');
            $table->string('telefono', 20)->nullable();
            $table->text('observaciones')->nullable();
            $table->string('origen_registro', 20)->default('mesa');
            $table->string('estado_inscripcion', 30)->default('registrada');
            $table->string('estado', 20)->default('activa');
            $table->timestampTz('inactivada_at')->nullable();
            $table->foreignId('inactivada_por')->nullable()->constrained('users');
            $table->text('motivo_inactivacion')->nullable();
            $table->foreignId('registrada_por')->nullable()->constrained('users');
            $table->uuid('idempotency_key')->nullable();
            $table->timestampsTz();

            $table->unique(['concurso_id', 'folio']);
            $table->unique(['concurso_id', 'id']);
            // La clave de idempotencia es única por capturador, no global: la misma clave de otro
            // capturador nunca devuelve una pareja ajena.
            $table->unique(['registrada_por', 'idempotency_key']);
            $table->foreign(['concurso_id', 'estilo_id'])->references(['concurso_id', 'id'])->on('estilos');
            $table->foreign(['concurso_id', 'categoria_id'])->references(['concurso_id', 'id'])->on('categorias');
            $table->foreign(['concurso_id', 'categoria_calculada_id'])->references(['concurso_id', 'id'])->on('categorias');
            $table->foreign(['concurso_id', 'mesa_id'])->references(['concurso_id', 'id'])->on('mesas');
            $table->foreign(['concurso_id', 'tarjeta_id'])->references(['concurso_id', 'id'])->on('tarjetas');

            $table->index(['concurso_id', 'estilo_id', 'categoria_id']);
            $table->index(['mesa_id', 'estado_inscripcion']);
            $table->index('grupo_norm');
        });

        // "No vacío" es ~ '\S' (al menos un carácter que no sea blanco): btrim() solo quita el
        // espacio y dejaría pasar un tabulador o un NBSP.
        $checks = [
            'parejas_categoria_origen_check' => "categoria_origen IN ('sistema', 'capturador')",
            // Un cambio manual de categoría siempre trae observación.
            'parejas_observacion_capturador_check' => "categoria_origen <> 'capturador' OR (categoria_observacion IS NOT NULL AND categoria_observacion ~ '\\S')",
            // Si la categoría la puso el sistema, la vigente es la calculada (el filtro de cambios a
            // mano de RF-INS-16 depende de categoria_origen).
            'parejas_categoria_sistema_check' => "categoria_origen <> 'sistema' OR categoria_id IS NOT DISTINCT FROM categoria_calculada_id",
            'parejas_origen_registro_check' => "origen_registro IN ('mesa', 'preregistro')",
            'parejas_estado_inscripcion_check' => "estado_inscripcion IN ('preregistrada', 'registrada', 'documentos_verificados', 'hoja_impresa', 'confirmada', 'pagada')",
            'parejas_estado_check' => "estado IN ('activa', 'inactiva')",
            // Una pareja inactiva siempre trae fecha, usuario y motivo.
            'parejas_inactiva_con_motivo_check' => "estado <> 'inactiva' OR (inactivada_at IS NOT NULL AND inactivada_por IS NOT NULL AND motivo_inactivacion IS NOT NULL AND motivo_inactivacion ~ '\\S')",
            // Las pre-registradas no consumen número; desde "registrada" hay tarjeta, folio, mesa, categoría y capturador.
            'parejas_preregistrada_sin_tarjeta_check' => "estado_inscripcion <> 'preregistrada' OR tarjeta_id IS NULL",
            'parejas_registro_completo_check' => "estado_inscripcion = 'preregistrada' OR (tarjeta_id IS NOT NULL AND folio IS NOT NULL AND mesa_id IS NOT NULL AND categoria_id IS NOT NULL AND categoria_calculada_id IS NOT NULL AND registrada_por IS NOT NULL)",
            'parejas_edades_check' => '(promedio_edad IS NULL OR promedio_edad >= 0) AND (diferencia_edad IS NULL OR diferencia_edad >= 0)',
            'parejas_municipio_check' => "municipio ~ '\\S'",
        ];

        foreach ($checks as $nombre => $condicion) {
            DB::statement("ALTER TABLE parejas ADD CONSTRAINT {$nombre} CHECK ({$condicion})");
        }

        // Una tarjeta pertenece a una sola pareja ACTIVA; al inactivar una pareja su número se libera.
        DB::statement("CREATE UNIQUE INDEX parejas_tarjeta_activa_unique ON parejas (tarjeta_id) WHERE estado = 'activa'");

        DB::statement('CREATE INDEX parejas_municipio_norm_trgm ON parejas USING gin (municipio_norm gin_trgm_ops)');
        DB::statement('CREATE INDEX parejas_grupo_norm_trgm ON parejas USING gin (grupo_norm gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('parejas');
    }
};
