<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Concurso;
use App\Models\Mesa;
use App\Models\Tarjeta;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto, una tarjeta sin mesa con número que no se repite. Si es de la reserva central lo decide
 * el rango del concurso, no la falta de mesa.
 *
 * @extends Factory<Tarjeta>
 */
class TarjetaFactory extends Factory
{
    /** Lejos de los números reales (1–800) para no chocar con el catálogo sembrado. */
    private static int $siguiente = 100000;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'concurso_id' => Concurso::factory(),
            'numero' => ++self::$siguiente,
            'mesa_id' => null,
        ];
    }

    /**
     * Tarjeta de una mesa, en su mismo concurso.
     */
    public function deMesa(Mesa $mesa): static
    {
        return $this->state(fn () => [
            'concurso_id' => $mesa->concurso_id,
            'mesa_id' => $mesa->id,
        ]);
    }
}
