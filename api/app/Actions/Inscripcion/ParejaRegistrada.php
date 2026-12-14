<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Domain\Inscripcion\Aviso;
use App\Models\Pareja;

/**
 * Resultado de RegistrarPareja: la pareja, sus avisos y si es la repetición de un alta anterior
 * con la misma Idempotency-Key (entonces no se creó nada).
 */
final readonly class ParejaRegistrada
{
    /**
     * @param  list<Aviso>  $avisos
     */
    public function __construct(
        public Pareja $pareja,
        public array $avisos,
        public bool $repetida,
    ) {}
}
