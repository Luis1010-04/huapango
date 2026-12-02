<?php

use Illuminate\Testing\TestResponse;

/*
 * CORS (config/cors.php): cerrado si CORS_ALLOWED_ORIGINS está vacía; con orígenes, solo esos, con las
 * cabeceras del API y sin credenciales. Cada prueba carga config/cors.php con el valor de la variable,
 * como lo haría Laravel al arrancar.
 */

/**
 * Carga config/cors.php con CORS_ALLOWED_ORIGINS = $origenes y la aplica.
 */
function corsCon(?string $origenes): void
{
    config(['cors' => conVariableDeEntorno('CORS_ALLOWED_ORIGINS', $origenes, fn () => require config_path('cors.php'))]);
}

/**
 * Petición previa (preflight) del navegador antes de un POST con token desde $origen.
 */
function peticionPrevia(string $origen): TestResponse
{
    return test()->withHeaders([
        'Origin' => $origen,
        'Access-Control-Request-Method' => 'POST',
        'Access-Control-Request-Headers' => 'authorization, content-type, idempotency-key',
    ])->options('/api/v1/auth/login');
}

it('no deja pasar a ningún origen si CORS_ALLOWED_ORIGINS no está definida o está vacía', function (?string $valor) {
    corsCon($valor);

    $previa = peticionPrevia('http://192.168.1.10:5173');
    $directa = $this->withHeader('Origin', 'http://192.168.1.10:5173')->getJson('/api/v1/auth/me');

    $previa->assertHeaderMissing('Access-Control-Allow-Origin');
    $directa->assertUnauthorized()->assertHeaderMissing('Access-Control-Allow-Origin');
})->with([
    'sin definir' => [null],
    'vacía' => [''],
    'solo espacios y comas' => [' , '],
]);

it('permite solo los orígenes configurados, con las cabeceras del API y sin credenciales', function () {
    corsCon('http://192.168.1.10:5173, http://huapango.local');

    $previa = peticionPrevia('http://huapango.local');

    $previa->assertSuccessful()
        ->assertHeader('Access-Control-Allow-Origin', 'http://huapango.local')
        ->assertHeaderMissing('Access-Control-Allow-Credentials');
    expect(array_map(trim(...), explode(',', strtolower((string) $previa->headers->get('Access-Control-Allow-Headers')))))
        ->toEqualCanonicalizing(['authorization', 'content-type', 'accept', 'idempotency-key']);
});

// Con un solo origen configurado, la librería de CORS siempre responde con ese origen (el navegador
// bloquea porque no es el suyo); con varios, omite la cabecera. En los dos casos, nunca el que pregunta.
it('no deja pasar a un origen que no está en la lista', function (string $configurados) {
    corsCon($configurados);

    $previa = peticionPrevia('http://192.168.1.10:8080');

    expect($previa->headers->get('Access-Control-Allow-Origin'))->not->toBe('http://192.168.1.10:8080');
})->with([
    'un origen configurado' => ['http://192.168.1.10:5173'],
    'varios orígenes configurados' => ['http://192.168.1.10:5173, http://huapango.local'],
]);

it('expone Retry-After al origen permitido para que lea cuánto esperar tras un 429', function () {
    corsCon('http://192.168.1.10:5173');

    $response = $this->withHeader('Origin', 'http://192.168.1.10:5173')->getJson('/api/v1/auth/me');

    $response->assertUnauthorized()
        ->assertHeader('Access-Control-Allow-Origin', 'http://192.168.1.10:5173')
        ->assertHeader('Access-Control-Expose-Headers', 'Retry-After');
});
