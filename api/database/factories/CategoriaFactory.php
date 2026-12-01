<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Models\Categoria;
use App\Models\Concurso;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Por defecto, rangos de edad que nunca se traslapan entre sí ([n*10, n*10+9], n >= 100): empiezan
 * en 1000 para no chocar con edades reales (0–120) si una prueba mezcla categorías de la factory
 * con las del catálogo en un mismo concurso. Las pruebas que necesiten edades reales las indican
 * explícitamente.
 *
 * Límite: edad_min y edad_max son smallint (máximo 32 767), así que n*10+9 desborda en n = 3276,
 * es decir, después de unas 3 170 categorías creadas en un mismo proceso de PHP. La suite crea
 * muchas menos; si algún día llega, conviene reiniciar el contador.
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
