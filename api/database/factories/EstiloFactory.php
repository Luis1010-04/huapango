<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Concurso;
use App\Models\Estilo;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Estilo>
 */
class EstiloFactory extends Factory
{
    private static int $siguiente = 0;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = ++self::$siguiente;

        return [
            'concurso_id' => Concurso::factory(),
            'clave' => "estilo-{$numero}",
            'nombre' => "Estilo {$numero}",
            'orden' => $numero,
            'activo' => true,
        ];
    }
}
