<?php

use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Http\Request;
use Illuminate\Routing\Router;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Route;
use Illuminate\Testing\TestResponse;
use L5Swagger\L5SwaggerServiceProvider;

/*
 * Por qué estas pruebas NO usan refreshApplication():
 *
 * Laravel guarda las variables de entorno en un repositorio estático (Env::$repository) que
 * comparten todas las aplicaciones del proceso de PHPUnit. Su escritor inmutable de Dotenv no
 * pisa variables definidas "por fuera", pero SÍ las que él mismo cargó de .env. Si .env trae
 * L5_SWAGGER_ENABLED (en CI, .env es copia de .env.example y la trae en true), refreshApplication()
 * vuelve a cargar .env y reescribe el valor que fijó la prueba: el caso "false" recibía 200 en CI
 * y pasaba en local, donde api/.env no trae la variable. También dependía del orden de las pruebas.
 *
 * En su lugar, cada prueba:
 * 1. Lee config/l5-swagger.php con L5_SWAGGER_ENABLED fijada: env() lee $_SERVER, $_ENV y getenv()
 *    directamente, sin Dotenv ni .env.
 * 2. Pone esa configuración y registra las rutas de l5-swagger en un router nuevo, como lo hace su
 *    service provider al arrancar.
 * 3. Despacha la petición en ese router; si lanza una excepción, la convierte en respuesta con el
 *    manejador de excepciones de la aplicación.
 * Así el resultado es el mismo en local, en CI y con o sin la variable en el entorno (Compose la
 * inyecta en el perfil evento). El JSON se genera en un directorio temporal: si una ruta da 404 es
 * porque no existe, no porque falte el archivo.
 */

dataset('rutas de swagger', [
    'Swagger UI' => ['/api/documentation'],
    'JSON de OpenAPI' => ['/docs'],
    'recursos de la UI' => ['/docs/asset/swagger-ui.css'],
]);

/**
 * Registra las rutas de l5-swagger en un router nuevo con la configuración que resulta de
 * L5_SWAGGER_ENABLED=$valor ($valor null = variable sin definir) y despacha $ruta en él.
 */
function pedirASwaggerCon(?string $valor, string $ruta): TestResponse
{
    $config = conVariableDeEntorno('L5_SWAGGER_ENABLED', $valor, fn () => require config_path('l5-swagger.php'));
    $config['defaults']['paths']['docs'] = storage_path('framework/testing/api-docs');
    $config['defaults']['generate_always'] = true;
    config(['l5-swagger' => $config]);

    $router = new Router(app('events'), app());
    Route::swap($router);
    (new L5SwaggerServiceProvider(app()))->boot();
    app('url')->setRoutes($router->getRoutes());

    // Como hace el kernel HTTP: el controlador recibe la Request del contenedor, y el middleware
    // de l5-swagger deja en ella la documentación y su configuración.
    $request = Request::create($ruta);
    app()->instance('request', $request);

    try {
        $response = $router->dispatch($request);
    } catch (Throwable $e) {
        $response = app(ExceptionHandler::class)->render($request, $e);
    }

    return TestResponse::fromBaseResponse($response);
}

afterEach(function () {
    File::deleteDirectory(storage_path('framework/testing/api-docs'));
});

it('responde 200 en la ruta de Swagger si L5_SWAGGER_ENABLED es true o no está definida', function (?string $valor, string $ruta) {
    $response = pedirASwaggerCon($valor, $ruta);

    $response->assertOk();
})->with([
    'true' => ['true'],
    'sin definir' => [null],
])->with('rutas de swagger');

it('responde 404 en la ruta de Swagger si L5_SWAGGER_ENABLED es false o está vacía', function (string $valor, string $ruta) {
    $response = pedirASwaggerCon($valor, $ruta);

    $response->assertNotFound();
})->with([
    'false' => ['false'],
    // Vacía también apaga Swagger: ante una configuración dudosa, falla cerrado.
    'vacía' => [''],
])->with('rutas de swagger');
