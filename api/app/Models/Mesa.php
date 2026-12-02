<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\MesaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Mesa de inscripción (una por categoría). Su rango de tarjetas es configurable: vive aquí.
 *
 * @property-read Categoria $categoria categoria_id es NOT NULL
 */
#[Table('mesas')]
#[Fillable(['concurso_id', 'categoria_id', 'nombre', 'tarjeta_desde', 'tarjeta_hasta', 'activo'])]
class Mesa extends Model
{
    /** @use HasFactory<MesaFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'tarjeta_desde' => 'integer',
            'tarjeta_hasta' => 'integer',
            'activo' => 'boolean',
        ];
    }

    /**
     * @return BelongsTo<Concurso, $this>
     */
    public function concurso(): BelongsTo
    {
        return $this->belongsTo(Concurso::class);
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /**
     * @return HasMany<Tarjeta, $this>
     */
    public function tarjetas(): HasMany
    {
        return $this->hasMany(Tarjeta::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function capturadores(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
