<?php

/*
|--------------------------------------------------------------------------
| Acceso: usuario + PIN de 6 dígitos (docs/API.md §3, "Acceso")
|--------------------------------------------------------------------------
|
| Vacío o 0 en una variable usa el valor por defecto: no hay forma de quitar la protección por
| error en el .env.
|
*/

return [
    /*
     * Intentos fallidos seguidos antes de bloquear al usuario, y minutos que dura el bloqueo.
     * Entrar bien reinicia el contador; `make desbloquear USUARIO=... QUIEN=... MOTIVO=...` quita el
     * bloqueo antes.
     */
    'max_intentos' => (int) (env('LOGIN_MAX_INTENTOS') ?: 5),
    'bloqueo_minutos' => (int) (env('LOGIN_BLOQUEO_MINUTOS') ?: 15),

    /*
     * Peticiones a /auth/login por minuto, además del bloqueo por usuario:
     * - login_por_minuto: desde una misma IP con un mismo usuario (frena probar PIN contra una cuenta).
     * - login_por_minuto_ip: desde una misma IP con cualquier usuario, más alto (frena probar muchos
     *   usuarios). Con Docker Desktop todas las tabletas pueden llegar con la misma IP y compartirlo
     *   (docs/ENTORNO.md §8).
     */
    'login_por_minuto' => (int) (env('LOGIN_LIMITE_POR_MINUTO') ?: 10),
    'login_por_minuto_ip' => (int) (env('LOGIN_LIMITE_POR_MINUTO_IP') ?: 60),

    /*
     * Peticiones por minuto al resto del API, por usuario autenticado (por IP si no trae token).
     */
    'api_por_minuto' => 120,

    /*
     * Duración mínima, en milisegundos, de un intento de login que falla. Iguala el tiempo de
     * "usuario inexistente" y "PIN incorrecto" para no revelar qué usuarios existen. Debe superar
     * lo que tarda verificar un PIN (bcrypt con BCRYPT_ROUNDS=12: unos 200 a 300 ms).
     */
    'tiempo_minimo_fallo_ms' => 500,
];
