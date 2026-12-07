<?php

/*
|--------------------------------------------------------------------------
| CORS: peticiones de otro origen desde un navegador (docs/API.md §1)
|--------------------------------------------------------------------------
|
| Cerrado por defecto: con CORS_ALLOWED_ORIGINS vacía no hay rutas con CORS ('paths' vacío) y el
| navegador bloquea cualquier página de otro origen. Para el frontend (web/, pendiente), pon su
| origen exacto (esquema, host y puerto) en CORS_ALLOWED_ORIGINS; varios, separados por coma.
|
| Solo las cabeceras que usa el API. Sin credenciales: la autenticación es por token Bearer, sin
| cookies. Retry-After se expone para que el frontend lea cuánto esperar tras un 429.
|
*/

$origenes = array_values(array_filter(
    array_map(trim(...), explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))),
    static fn (string $origen): bool => $origen !== '',
));

return [

    'paths' => $origenes === [] ? [] : ['api/*'],

    'allowed_methods' => ['GET', 'POST', 'PUT', 'PATCH', 'DELETE'],

    'allowed_origins' => $origenes,

    'allowed_origins_patterns' => [],

    'allowed_headers' => ['Authorization', 'Content-Type', 'Accept', 'Idempotency-Key'],

    'exposed_headers' => ['Retry-After'],

    'max_age' => 0,

    'supports_credentials' => false,

];
