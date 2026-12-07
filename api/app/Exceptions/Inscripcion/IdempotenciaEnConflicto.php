<?php

declare(strict_types=1);

namespace App\Exceptions\Inscripcion;

use App\Exceptions\ProblemaHttp;

/**
 * 409 idempotencia_en_conflicto (docs/API.md §1): la Idempotency-Key ya se usó, con este capturador,
 * para un alta con otros datos. No se crea nada.
 */
final class IdempotenciaEnConflicto extends ProblemaHttp
{
    public function __construct()
    {
        parent::__construct(
            409,
            'idempotencia_en_conflicto',
            'Clave de idempotencia ya usada',
            'Esta Idempotency-Key ya se usó para registrar otra pareja con datos distintos. Usa una clave nueva.',
        );
    }
}
