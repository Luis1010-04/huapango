<?php

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrdenDeParejas;
use App\Enums\OrigenCategoria;
use App\Enums\Rol;
use App\OpenApi\Ejemplos;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\File;

/*
 * La especificación OpenAPI generada (make docs) documenta los endpoints con el esquema bearer: así
 * Swagger UI muestra "Authorize" y manda el token en las rutas protegidas.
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

it('documenta las respuestas de cada endpoint, también las de error', function (string $ruta, string $metodo, array $estados) {
    $respuestas = especificacionOpenApi()['paths'][$ruta][$metodo]['responses'];

    expect(array_map('strval', array_keys($respuestas)))->toEqualCanonicalizing($estados);
})->with([
    'login' => ['/api/v1/auth/login', 'post', ['200', '401', '422', '429']],
    'logout' => ['/api/v1/auth/logout', 'post', ['204', '401', '429']],
    'me' => ['/api/v1/auth/me', 'get', ['200', '401', '429']],
    'previsualización de pareja' => ['/api/v1/parejas/previsualizacion', 'post', ['200', '401', '403', '422', '429']],
    'alta de pareja' => ['/api/v1/parejas', 'post', ['200', '201', '401', '403', '409', '422', '429']],
    'listado de parejas' => ['/api/v1/parejas', 'get', ['200', '401', '403', '422', '429']],
    'detalle de pareja' => ['/api/v1/parejas/{folio}', 'get', ['200', '401', '403', '404', '429']],
]);

it('da un cuerpo de ejemplo con su codigo a cada respuesta de error de las parejas', function (string $ruta, string $metodo) {
    $especificacion = especificacionOpenApi();
    $errores = collect($especificacion['paths'][$ruta][$metodo]['responses'])->filter(fn (array $respuesta, int|string $estado) => (int) $estado >= 400);

    expect($errores)->not->toBeEmpty();
    foreach ($errores as $estado => $respuesta) {
        $respuesta = isset($respuesta['$ref']) ? $especificacion['components']['responses'][basename($respuesta['$ref'])] : $respuesta;
        $ejemplo = $respuesta['content']['application/problem+json']['example'] ?? [];

        expect($ejemplo['status'] ?? null)->toBe((int) $estado)->and($ejemplo['codigo'] ?? '')->not->toBe('');
    }
})->with([
    'previsualización' => ['/api/v1/parejas/previsualizacion', 'post'],
    'alta' => ['/api/v1/parejas', 'post'],
    'listado' => ['/api/v1/parejas', 'get'],
    'detalle' => ['/api/v1/parejas/{folio}', 'get'],
]);

it('no propone un valor fijo de Idempotency-Key: repetirlo no registraría otra pareja', function () {
    $parametro = collect(especificacionOpenApi()['paths']['/api/v1/parejas']['post']['parameters'])->firstWhere('name', 'Idempotency-Key');

    expect($parametro['required'])->toBeTrue()
        ->and($parametro['schema'])->toBe(['type' => 'string', 'format' => 'uuid'])
        ->and($parametro)->not->toHaveKeys(['example', 'examples']);
});

/**
 * Los campos de un cuerpo JSON, con su ruta ("integrantes.0.edad") y sin sus valores.
 *
 * @param  array<array-key, mixed>  $cuerpo
 * @return list<string>
 */
function camposDe(array $cuerpo): array
{
    return collect(Arr::dot($cuerpo))->keys()->map(strval(...))->sort()->values()->all();
}

it('pone en el ejemplo del detalle los mismos campos que la respuesta real de cada perfil', function (Rol $rol, array $ejemplo) {
    $pareja = parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    $real = $this->withToken(tokenDe(usuarioConRol($rol)))->getJson("/api/v1/parejas/{$pareja->folio}")->assertOk()->json('data');

    expect(camposDe($ejemplo))->toBe(camposDe($real));
})->with([
    'completo' => [Rol::EncargadoEvento, Ejemplos::PAREJA_DETALLADA],
    'reducido' => [Rol::Cobrador, Ejemplos::PAREJA_DETALLADA_REDUCIDA],
]);

it('pone en el ejemplo del listado los mismos campos que la respuesta real de cada perfil', function (Rol $rol, array $ejemplo) {
    parejaDeMesa(mesasDeUnConcurso2027()['juvenil']);

    $real = $this->withToken(tokenDe(usuarioConRol($rol)))->getJson('/api/v1/parejas')->assertOk();

    expect(camposDe($ejemplo))->toBe(camposDe($real->json('data.0')))
        ->and(camposDe(Ejemplos::META))->toBe(camposDe($real->json('meta')));
})->with([
    'completo' => [Rol::EncargadoEvento, Ejemplos::PAREJA_LISTADA],
    'reducido' => [Rol::Cobrador, Ejemplos::PAREJA_LISTADA_REDUCIDA],
]);

it('documenta en el listado los valores que acepta la API en cada parámetro', function () {
    $parametros = collect(especificacionOpenApi()['paths']['/api/v1/parejas']['get']['parameters'])->keyBy('name');

    expect($parametros->keys()->all())->toBe(['page', 'per_page', 'q', 'estilo', 'categoria', 'mesa', 'estado', 'estado_inscripcion', 'categoria_origen', 'orden'])
        ->and($parametros['orden']['schema']['enum'])->toEqualCanonicalizing(OrdenDeParejas::parametros())
        ->and($parametros['orden']['schema']['default'])->toBe(OrdenDeParejas::POR_DEFECTO)
        ->and($parametros['estado']['schema']['enum'])->toBe(array_column(EstadoPareja::cases(), 'value'))
        ->and($parametros['estado_inscripcion']['schema']['enum'])->toBe(array_column(EstadoInscripcion::cases(), 'value'))
        ->and($parametros['categoria_origen']['schema']['enum'])->toBe(array_column(OrigenCategoria::cases(), 'value'));
});
