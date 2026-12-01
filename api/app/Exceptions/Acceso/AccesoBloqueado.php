<?php

declare(strict_types=1);

namespace App\Exceptions\Acceso;

use App\Exceptions\ProblemaHttp;
use Carbon\CarbonImmutable;

/**
 * 429 del login tras demasiados intentos fallidos (docs/API.md §2), con Retry-After en segundos.
 * También se responde para un usuario que no existe, para no revelar cuáles existen.
 */
final class AccesoBloqueado extends ProblemaHttp
{
    public function __construct(CarbonImmutable $bloqueadoHasta, CarbonImmutable $ahora)
    {
        $segundos = max(1, (int) ceil($ahora->diffInSeconds($bloqueadoHasta)));
        $minutos = (int) ceil($segundos / 60);

        parent::__construct(
            429,
            'acceso_bloqueado',
            'Acceso bloqueado',
            sprintf(
                'Demasiados intentos fallidos. Intenta de nuevo en %d %s.',
                $minutos,
                $minutos === 1 ? 'minuto' : 'minutos',
            ),
            ['Retry-After' => (string) $segundos],
        );
    }
}
