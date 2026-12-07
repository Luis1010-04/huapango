<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Registro de la bitácora. Solo inserción: la base rechaza UPDATE y DELETE con un trigger.
 * hash_anterior y hash quedan nulos hasta que se implemente la cadena de integridad.
 * Se escribe con App\Actions\Bitacora\RegistrarEnBitacora.
 *
 * @property int $id
 * @property int|null $concurso_id
 * @property int|null $user_id
 * @property string $accion
 * @property string $entidad
 * @property int|null $entidad_id
 * @property array<string, mixed>|null $antes
 * @property array<string, mixed>|null $despues
 * @property string|null $motivo
 * @property string|null $ip
 * @property string|null $dispositivo
 */
#[Table('bitacora')]
#[Fillable([
    'concurso_id', 'user_id', 'accion', 'entidad', 'entidad_id', 'antes', 'despues', 'motivo', 'ip', 'dispositivo',
])]
class Bitacora extends Model
{
    public const UPDATED_AT = null;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'antes' => 'array',
            'despues' => 'array',
            'entidad_id' => 'integer',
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
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
