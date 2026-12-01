<?php

declare(strict_types=1);

namespace App\Domain\Acceso;

use Carbon\CarbonImmutable;

/**
 * Contador de intentos fallidos de login y bloqueo temporal (regla pura, sin base de datos).
 *
 * - Cada fallo suma uno; al llegar al máximo, el usuario queda bloqueado por N minutos.
 * - Durante el bloqueo no se evalúa el PIN.
 * - Al vencer el bloqueo, el usuario recupera todos sus intentos.
 * - Entrar bien reinicia el contador (lo hace quien inicia la sesión).
 */
final readonly class EstadoDeIntentos
{
    public function __construct(
        public int $intentosFallidos = 0,
        public ?CarbonImmutable $bloqueadoHasta = null,
    ) {}

    public function bloqueadoEn(CarbonImmutable $ahora): bool
    {
        return $this->bloqueadoHasta !== null && $this->bloqueadoHasta->greaterThan($ahora);
    }

    /**
     * Estado tras un intento fallido en $ahora. Si un bloqueo anterior ya venció, se cuenta desde cero.
     */
    public function conFallo(CarbonImmutable $ahora, int $maxIntentos, int $minutosDeBloqueo): self
    {
        $anteriores = $this->bloqueoVencidoEn($ahora) ? 0 : $this->intentosFallidos;
        $intentos = $anteriores + 1;

        return new self(
            $intentos,
            $intentos >= $maxIntentos ? $ahora->addMinutes($minutosDeBloqueo) : null,
        );
    }

    private function bloqueoVencidoEn(CarbonImmutable $ahora): bool
    {
        return $this->bloqueadoHasta !== null && ! $this->bloqueadoEn($ahora);
    }
}
