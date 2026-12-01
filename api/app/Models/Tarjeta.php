<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\TarjetaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Tarjeta preimpresa. mesa_id nulo = reserva central (asignable solo por encargado_evento).
 * No tiene estado: está ocupada si una pareja ACTIVA la tiene (índice único parcial en parejas).
 */
#[Table('tarjetas')]
#[Fillable(['concurso_id', 'numero', 'mesa_id'])]
class Tarjeta extends Model
{
    /** @use HasFactory<TarjetaFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'numero' => 'integer',
        ];
    }

    public function esReserva(): bool
    {
        return $this->mesa_id === null;
    }

    /**
     * @return BelongsTo<Concurso, $this>
     */
    public function concurso(): BelongsTo
    {
        return $this->belongsTo(Concurso::class);
    }

    /**
     * @return BelongsTo<Mesa, $this>
     */
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    /**
     * @return HasMany<Pareja, $this>
     */
    public function parejas(): HasMany
    {
        return $this->hasMany(Pareja::class);
    }
}
