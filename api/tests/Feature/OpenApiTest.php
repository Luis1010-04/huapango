<?php

use Illuminate\Support\Facades\File;

/*
 * La especificación OpenAPI generada (make docs) documenta los endpoints de acceso con el esquema
 * bearer: así Swagger UI muestra "Authorize" y manda el token en las rutas protegidas.
 * Se genera en un directorio temporal para no tocar storage/api-docs.
 */

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/openapi'));
});

/**
 * @return array<string, mixed>
 */
function especificacionOpenApi(): array
{
    config(['l5-swagger.defaults.paths.docs' => storage_path('framework/testing/openapi')]);
    test()->artisan('l5-swagger:generate')->assertSuccessful();

    return json_decode((string) file_get_contents(storage_path('framework/testing/openapi/api-docs.json')), true, flags: JSON_THROW_ON_ERROR);
}

it('declara el esquema bearer de Sanctum para el botón Authorize', function () {
    $especificacion = especificacionOpenApi();

    expect($especificacion['components']['securitySchemes']['sanctum'] ?? null)
        ->toMatchArray(['type' => 'http', 'scheme' => 'bearer']);
});

it('documenta login como público y logout y me con el token bearer', function () {
    $paths = especificacionOpenApi()['paths'];

    expect($paths['/api/v1/auth/login']['post'])->not->toHaveKey('security')
        ->and($paths['/api/v1/auth/logout']['post']['security'])->toBe([['sanctum' => []]])
        ->and($paths['/api/v1/auth/me']['get']['security'])->toBe([['sanctum' => []]]);
});

it('documenta las respuestas de error de cada endpoint de acceso', function (string $ruta, string $metodo, array $estados) {
    $respuestas = especificacionOpenApi()['paths'][$ruta][$metodo]['responses'];

    expect(array_map('strval', array_keys($respuestas)))->toEqualCanonicalizing($estados);
})->with([
    'login' => ['/api/v1/auth/login', 'post', ['200', '401', '422', '429']],
    'logout' => ['/api/v1/auth/logout', 'post', ['204', '401', '429']],
    'me' => ['/api/v1/auth/me', 'get', ['200', '401', '429']],
]);
