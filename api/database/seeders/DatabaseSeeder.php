<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Datos base de la aplicación (catálogos), comunes a todos los entornos.
     * Se completan con los documentos del dominio. Los datos de desarrollo
     * viven aparte en DevelopmentSeeder (make seed SEEDER=DevelopmentSeeder).
     */
    public function run(): void
    {
        //
    }
}
