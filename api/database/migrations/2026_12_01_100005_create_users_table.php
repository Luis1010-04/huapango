<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/*
 * Usuarios del sistema (docs/DATABASE.md §4). Era la migración por defecto de Laravel; se editó
 * en lugar de crear un "alter" porque aún no hay nada desplegado, y se renombró para que corra
 * después de mesas (llave foránea users.mesa_id).
 *
 * Sin password_reset_tokens (sin correo en red local) ni sessions (autenticación solo por token).
 * La columna password guarda el hash del PIN; se llama así por compatibilidad con Laravel.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id()->generatedAs();
            $table->string('username', 50)->unique();
            $table->string('nombre', 150);
            $table->string('password');
            $table->string('role', 30);
            $table->foreignId('mesa_id')->nullable()->constrained('mesas');
            $table->string('estado', 20)->default('activo');
            $table->smallInteger('intentos_fallidos')->default(0);
            $table->timestampTz('bloqueado_hasta')->nullable();
            $table->timestampTz('ultimo_acceso_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users');
            $table->timestampsTz();
        });

        // ~ '\S': al menos un carácter que no sea blanco (btrim() solo quitaría el espacio).
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_username_check CHECK (username = lower(username) AND username ~ '\\S')");
        DB::statement(<<<'SQL'
            ALTER TABLE users ADD CONSTRAINT users_role_check CHECK (role IN (
                'administrador_tecnico', 'encargado_evento', 'organizador', 'auditor',
                'jurado', 'maestro_ceremonia', 'capturador', 'cobrador'
            ))
            SQL);
        // Un capturador siempre tiene mesa; ningún otro rol la tiene.
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_capturador_mesa_check CHECK ((role = 'capturador') = (mesa_id IS NOT NULL))");
        DB::statement("ALTER TABLE users ADD CONSTRAINT users_estado_check CHECK (estado IN ('activo', 'inactivo'))");
        DB::statement('ALTER TABLE users ADD CONSTRAINT users_intentos_fallidos_check CHECK (intentos_fallidos >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('users');
    }
};
