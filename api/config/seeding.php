<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Credenciales de desarrollo
    |--------------------------------------------------------------------------
    |
    | Permite que DevelopmentSeeder imprima en consola usuarios, PIN y un token
    | de Swagger. Solo tiene efecto con APP_ENV=local; en otro entorno el seeder
    | se niega a ejecutarse.
    |
    */

    'print_credentials' => (bool) env('SEED_PRINT_CREDENTIALS', false),

];
