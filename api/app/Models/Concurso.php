<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\ConcursoFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Table('concursos')]
#[Fillable([
    'clave', 'nombre', 'edicion', 'fecha_inicio', 'fecha_fin', 'fecha_corte_edad',
    'cuota_inscripcion', 'diferencia_edad_maxima', 'total_tarjetas', 'reserva_desde', 'reserva_hasta', 'activo',
])]
class Concurso extends Model
{
    /** @use HasFactory<ConcursoFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fecha_inicio' => 'date',
            'fecha_fin' => 'date',
            'fecha_corte_edad' => 'date',
            'cuota_inscripcion' => 'decimal:2',
            'diferencia_edad_maxima' => 'integer',
            'total_tarjetas' => 'integer',
            'reserva_desde' => 'integer',
            'reserva_hasta' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * Si el número es de la reserva central (reserva_desde–reserva_hasta, extremos incluidos), que solo
     * asigna encargado_evento. Es la única fuente: el mesa_id de la tarjeta no cuenta. Los triggers de
     * mesas impiden que un rango de mesa la invada.
     */
    public function esDeReserva(int $numero): bool
    {
        return $this->reserva_desde !== null
            && $this->reserva_hasta !== null
            && $numero >= $this->reserva_desde
            && $numero <= $this->reserva_hasta;
    }

    /**
     * @return HasMany<Estilo, $this>
     */
    public function estilos(): HasMany
    {
        return $this->hasMany(Estilo::class);
    }

    /**
     * @return HasMany<Categoria, $this>
     */
    public function categorias(): HasMany
    {
        return $this->hasMany(Categoria::class);
    }

    /**
     * @return HasMany<Mesa, $this>
     */
    public function mesas(): HasMany
    {
        return $this->hasMany(Mesa::class);
    }

    /**
     * @return HasMany<Tarjeta, $this>
     */
    public function tarjetas(): HasMany
    {
        return $this->hasMany(Tarjeta::class);
    }

    /**
     * @return HasMany<Pareja, $this>
     */
    public function parejas(): HasMany
    {
        return $this->hasMany(Pareja::class);
    }
}
