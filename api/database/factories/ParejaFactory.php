<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use App\Models\Categoria;
use App\Models\Concurso;
use App\Models\Estilo;
use App\Models\Mesa;
use App\Models\Pareja;
use App\Models\Tarjeta;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * Pareja registrada y activa. Estilo, categoría, mesa y tarjeta se crean en el mismo concurso.
 *
 * @extends Factory<Pareja>
 */
class ParejaFactory extends Factory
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
            'estilo_id' => fn (array $atributos) => Estilo::factory()->create(['concurso_id' => $atributos['concurso_id']])->id,
            'categoria_id' => fn (array $atributos) => Categoria::factory()->create(['concurso_id' => $atributos['concurso_id']])->id,
            'categoria_calculada_id' => fn (array $atributos) => $atributos['categoria_id'],
            'mesa_id' => fn (array $atributos) => Mesa::factory()->create([
                'concurso_id' => $atributos['concurso_id'],
                'categoria_id' => $atributos['categoria_id'],
            ])->id,
            'tarjeta_id' => fn (array $atributos) => Tarjeta::factory()->create([
                'concurso_id' => $atributos['concurso_id'],
                'mesa_id' => $atributos['mesa_id'],
            ])->id,
            'folio' => sprintf('T-%05d', $numero),
            'categoria_origen' => OrigenCategoria::Sistema,
            'promedio_edad' => '20.00',
            'diferencia_edad' => 0,
            'municipio' => 'Nicolás Flores',
            'grupo' => null,
            'origen_registro' => OrigenRegistro::Mesa,
            'estado_inscripcion' => EstadoInscripcion::Registrada,
            'estado' => EstadoPareja::Activa,
            'registrada_por' => User::factory(),
        ];
    }

    /**
     * Pareja que usa una tarjeta existente (en el concurso de esa tarjeta).
     */
    public function conTarjeta(Tarjeta $tarjeta): static
    {
        return $this->state(fn () => [
            'concurso_id' => $tarjeta->concurso_id,
            'tarjeta_id' => $tarjeta->id,
        ]);
    }

    /**
     * Registrada en esa mesa, con su categoría y una tarjeta nueva suya. El estilo se crea aparte si no
     * se indica.
     */
    public function enMesa(Mesa $mesa): static
    {
        return $this->state(fn () => [
            'concurso_id' => $mesa->concurso_id,
            'mesa_id' => $mesa->id,
            'categoria_id' => $mesa->categoria_id,
        ]);
    }

    /**
     * Pareja dada de baja (borrado lógico) con fecha, usuario y motivo.
     */
    public function inactiva(string $motivo = 'Baja solicitada por la pareja'): static
    {
        return $this->state(fn () => [
            'estado' => EstadoPareja::Inactiva,
            'inactivada_at' => now(),
            'inactivada_por' => User::factory(),
            'motivo_inactivacion' => $motivo,
        ]);
    }
}
