<?php

namespace App\Models;

use App\Enums\EstadoUsuario;
use App\Enums\Rol;
use Carbon\CarbonInterface;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;

/**
 * Usuario del sistema: usuario + PIN de 6 dígitos (password guarda el hash del PIN) y un rol.
 * Un capturador siempre tiene mesa y ningún otro rol la tiene (users_capturador_mesa_check).
 *
 * intentos_fallidos y bloqueado_hasta llevan el bloqueo por intentos (App\Actions\Acceso\IniciarSesion).
 *
 * @property int $id
 * @property string $username
 * @property string $nombre
 * @property Rol $role
 * @property int|null $mesa_id
 * @property EstadoUsuario $estado
 * @property int $intentos_fallidos
 * @property CarbonInterface|null $bloqueado_hasta
 * @property CarbonInterface|null $ultimo_acceso_at
 */
#[Fillable(['username', 'nombre', 'password', 'role', 'mesa_id', 'estado', 'created_by'])]
#[Hidden(['password'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasApiTokens, HasFactory;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'role' => Rol::class,
            'estado' => EstadoUsuario::class,
            'intentos_fallidos' => 'integer',
            'bloqueado_hasta' => 'datetime',
            'ultimo_acceso_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Mesa, $this>
     */
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }
}
