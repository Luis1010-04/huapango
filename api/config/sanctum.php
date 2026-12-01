<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Stateful Domains
    |--------------------------------------------------------------------------
    |
    | Sin sesiones ni cookies de SPA: la autenticación es solo por token
    | (Authorization: Bearer), uno por dispositivo. Ningún dominio recibe
    | autenticación con estado (ADR-0001).
    |
    */

    'stateful' => [],

    /*
    |--------------------------------------------------------------------------
    | Rutas de Sanctum
    |--------------------------------------------------------------------------
    |
    | false: no se registra /sanctum/csrf-cookie, que solo sirve a una SPA
    | con cookies.
    |
    */

    'routes' => false,

    /*
    |--------------------------------------------------------------------------
    | Sanctum Guards
    |--------------------------------------------------------------------------
    |
    | Guards que Sanctum consulta antes del token. Vacío a propósito: no se
    | intenta la sesión ("web") y se va directo al token Bearer.
    |
    */

    'guard' => [],

    /*
    |--------------------------------------------------------------------------
    | Expiration Minutes
    |--------------------------------------------------------------------------
    |
    | Minutos de vida de cada token desde que se emite: 720 (12 horas) por
    | decisión del ADR-0001. Se lee de SANCTUM_TOKEN_EXPIRATION.
    |
    | Un valor vacío o 0 usa 720 A PROPÓSITO: un .env mal llenado no debe dejar
    | tokens que nunca caducan. Si más adelante algún rol necesita tokens más
    | largos (por ejemplo, la pantalla pública), se resolverá por rol, no
    | quitando esta caducidad global. Ojo: el expires_at de cada token solo
    | acorta este plazo; para alargarlo a un rol hará falta
    | Sanctum::authenticateAccessTokensUsing().
    |
    */

    'expiration' => (int) (env('SANCTUM_TOKEN_EXPIRATION') ?: 720),

    /*
    |--------------------------------------------------------------------------
    | Token Prefix
    |--------------------------------------------------------------------------
    |
    | Sanctum can prefix new tokens in order to take advantage of numerous
    | security scanning initiatives maintained by open source platforms
    | that notify developers if they commit tokens into repositories.
    |
    | See: https://docs.github.com/en/code-security/secret-scanning/about-secret-scanning
    |
    */

    'token_prefix' => env('SANCTUM_TOKEN_PREFIX', ''),

];
