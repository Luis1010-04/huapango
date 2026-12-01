<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Concurso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto, rangos de edad que nunca se traslapan entre sí ([n*10, n*10+9], n >= 100).
 * Las pruebas que necesiten edades reales las indican explícitamente.
 *
 * @extends Factory<Categoria>
 */
class CategoriaFactory extends Factory
{
    private static int $siguiente = 99;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $numero = ++self::$siguiente;

        return [
            'concurso_id' => Concurso::factory(),
            'clave' => "categoria-{$numero}",
            'nombre' => "Categoría {$numero}",
            'edad_min' => $numero * 10,
            'edad_max' => $numero * 10 + 9,
            'orden' => $numero,
            'activo' => true,
        ];
    }
}
