<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use RuntimeException;

/**
 * Datos de desarrollo: usuarios de prueba y, en consola, sus usuarios, PIN y un token para Swagger.
 *
 * Salvaguarda: solo corre con APP_ENV=local y SEED_PRINT_CREDENTIALS=true. En cualquier otro
 * caso se niega a ejecutarse (lanza excepción y `db:seed` termina con error).
 *
 * El contenido llega con los documentos del dominio. Uso: make seed SEEDER=DevelopmentSeeder
 */
final class DevelopmentSeeder extends Seeder
{
    public function run(): void
    {
        self::ensureAllowed();

        // Pendiente (documentos del dominio): crear usuarios y roles de desarrollo e imprimir
        // en consola usuario, PIN y un token de Sanctum para probar en Swagger UI.
        $this->command?->warn('DevelopmentSeeder: esqueleto sin contenido todavía.');
    }

    /**
     * @throws RuntimeException si no se cumplen APP_ENV=local y SEED_PRINT_CREDENTIALS=true.
     */
    public static function ensureAllowed(): void
    {
        if (! app()->environment('local')) {
            throw new RuntimeException(sprintf(
                'DevelopmentSeeder se niega a ejecutarse: requiere APP_ENV=local (actual: %s).',
                app()->environment(),
            ));
        }

        if (config('seeding.print_credentials') !== true) {
            throw new RuntimeException(
                'DevelopmentSeeder se niega a ejecutarse: requiere SEED_PRINT_CREDENTIALS=true.',
            );
        }
    }
}
