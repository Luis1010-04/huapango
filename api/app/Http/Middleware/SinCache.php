<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Cache-Control: no-store en la respuesta, sea éxito o error: ningún navegador ni proxy la guarda.
 * Va en /auth/login, cuya respuesta trae el token, y en la consulta de parejas, que trae datos
 * personales. Se declara antes del límite de peticiones para que el 429 también lo lleve.
 */
final class SinCache
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store');

        return $response;
    }
}
