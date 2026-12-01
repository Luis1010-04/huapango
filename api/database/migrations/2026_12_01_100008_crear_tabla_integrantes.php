<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Integrantes de cada pareja (posiciones 1 y 2). Nombre en tres campos: nombres, apellido paterno
 * y apellido materno (opcional). nombre_norm la calcula la base para duplicados y búsquedas.
 * Que toda pareja tenga exactamente dos integrantes se valida en la acción de alta.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('integrantes', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->foreignId('pareja_id')->constrained('parejas');
            $table->smallInteger('posicion');
            $table->string('nombres', 100);
            $table->string('apellido_paterno', 100);
            $table->string('apellido_materno', 100)->nullable();
            $table->text('nombre_norm')->storedAs(
                "public.normalizar_texto(nombres::text || ' ' || apellido_paterno::text || ' ' || coalesce(apellido_materno::text, ''))"
            );
            $table->smallInteger('edad');
            $table->foreignId('categoria_edad_id')->nullable()->constrained('categorias');
            $table->boolean('doc_acta')->default(false);
            $table->boolean('doc_curp')->default(false);
            $table->boolean('doc_ine')->default(false);
            $table->boolean('doc_foto')->default(false);
            $table->boolean('doc_hoja_preregistro')->default(false);
            $table->boolean('firma_tutor')->default(false);
            $table->timestampsTz();

            $table->unique(['pareja_id', 'posicion']);
        });

        DB::statement('ALTER TABLE integrantes ADD CONSTRAINT integrantes_posicion_check CHECK (posicion IN (1, 2))');
        // El mínimo de 6 años lo valida la regla de categorías, no la base.
        DB::statement('ALTER TABLE integrantes ADD CONSTRAINT integrantes_edad_check CHECK (edad BETWEEN 0 AND 120)');
        // ~ '\S': al menos un carácter que no sea blanco (btrim() solo quitaría el espacio).
        DB::statement("ALTER TABLE integrantes ADD CONSTRAINT integrantes_nombre_check CHECK (nombres ~ '\\S' AND apellido_paterno ~ '\\S')");
        DB::statement('CREATE INDEX integrantes_nombre_norm_trgm ON integrantes USING gin (nombre_norm gin_trgm_ops)');
    }

    public function down(): void
    {
        Schema::dropIfExists('integrantes');
    }
};
