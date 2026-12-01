<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Catálogos, comunes a todos los entornos. Los usuarios de desarrollo (con sus credenciales
     * impresas en consola) solo se crean si APP_ENV=local y SEED_PRINT_CREDENTIALS=true; así
     * make fresh los incluye en desarrollo y nunca en el evento ni en pruebas.
     */
    public function run(): void
    {
        $this->call(CatalogoSeeder::class);

        if (DevelopmentSeeder::permitido()) {
            $this->call(DevelopmentSeeder::class);
        }
    }
}
