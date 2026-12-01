<?php

use Illuminate\Support\Facades\File;

/*
 * Las rutas de l5-swagger se registran al arrancar la aplicación, así que cada prueba fija
 * L5_SWAGGER_ENABLED y la reinicia. En ambos casos el JSON se genera al pedirlo, en un
 * directorio temporal (no se toca storage/api-docs): si la ruta da 404 es porque no existe.
 */

dataset('rutas de swagger', [
    'Swagger UI' => ['/api/documentation'],
    'JSON de OpenAPI' => ['/docs'],
    'recursos de la UI' => ['/docs/asset/swagger-ui.css'],
]);

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/api-docs'));
});

it('responde 200 en la ruta de Swagger si L5_SWAGGER_ENABLED es true o no está definida', function (?string $valor, string $ruta) {
    conVariableDeEntorno('L5_SWAGGER_ENABLED', $valor, fn () => $this->refreshApplication());
    config([
        'l5-swagger.defaults.paths.docs' => storage_path('framework/testing/api-docs'),
        'l5-swagger.defaults.generate_always' => true,
    ]);

    $response = $this->get($ruta);

    $response->assertOk();
})->with([
    'true' => ['true'],
    'sin definir' => [null],
])->with('rutas de swagger');

it('responde 404 en la ruta de Swagger si L5_SWAGGER_ENABLED es false', function (string $ruta) {
    conVariableDeEntorno('L5_SWAGGER_ENABLED', 'false', fn () => $this->refreshApplication());
    config([
        'l5-swagger.defaults.paths.docs' => storage_path('framework/testing/api-docs'),
        'l5-swagger.defaults.generate_always' => true,
    ]);

    $response = $this->get($ruta);

    $response->assertNotFound();
})->with('rutas de swagger');
