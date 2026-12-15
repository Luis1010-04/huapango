<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/*
 * La hoja de pre-registro ya no es un documento requerido (SRS v1.7, RF-INS-10): se quita su marca.
 *
 * Es una migración aparte, y no una edición de la que crea integrantes (la regla mientras no haya nada
 * desplegado, docs/DATABASE.md §1), para que las bases de desarrollo que ya tienen parejas la apliquen con
 * `make migrate` sin recrearse. Revertirla devuelve la columna con todas las marcas en false: las que
 * había se pierden al aplicarla.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('integrantes', function (Blueprint $table) {
            $table->dropColumn('doc_hoja_preregistro');
        });
    }

    public function down(): void
    {
        Schema::table('integrantes', function (Blueprint $table) {
            $table->boolean('doc_hoja_preregistro')->default(false);
        });
    }
};
