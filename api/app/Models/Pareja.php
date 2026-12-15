<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\EstadoInscripcion;
use App\Enums\EstadoPareja;
use App\Enums\OrigenCategoria;
use App\Enums\OrigenRegistro;
use Database\Factories\ParejaFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Pareja inscrita. id y uuid son referencias técnicas internas; el API identifica a la pareja por
 * su folio (las pre-registradas aún no tienen). Borrado lógico con estado.
 * municipio_norm y grupo_norm las calcula la base (columnas generadas).
 *
 * @property OrigenCategoria $categoria_origen
 * @property OrigenRegistro $origen_registro
 * @property EstadoInscripcion $estado_inscripcion
 * @property EstadoPareja $estado
 */
#[Table('parejas')]
#[Fillable([
    'concurso_id', 'estilo_id', 'folio', 'tarjeta_id', 'mesa_id', 'categoria_id', 'categoria_calculada_id',
    'categoria_origen', 'categoria_observacion', 'promedio_edad', 'diferencia_edad', 'municipio', 'grupo',
    'telefono', 'observaciones', 'origen_registro', 'estado_inscripcion', 'estado', 'inactivada_at',
    'inactivada_por', 'motivo_inactivacion', 'registrada_por', 'idempotency_key',
])]
class Pareja extends Model
{
    /** @use HasFactory<ParejaFactory> */
    use HasFactory;

    use HasUuids;

    /**
     * Solo uuid se genera como identificador único; la llave primaria sigue siendo id.
     *
     * @return list<string>
     */
    public function uniqueIds(): array
    {
        return ['uuid'];
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'categoria_origen' => OrigenCategoria::class,
            'origen_registro' => OrigenRegistro::class,
            'estado_inscripcion' => EstadoInscripcion::class,
            'estado' => EstadoPareja::class,
            'promedio_edad' => 'decimal:2',
            'diferencia_edad' => 'integer',
            'inactivada_at' => 'datetime',
        ];
    }

    /**
     * Solo las parejas que el usuario puede ver (docs/SRS.md §7): el capturador, las de su mesa; las
     * dadas de baja, solo ENC y AUD. La mesa sale del usuario, nunca de la petición. Es la misma regla
     * que esVisiblePara(); si el rol consulta parejas o no, lo decide antes el permiso de la ruta.
     *
     * @param  Builder<Pareja>  $consulta
     */
    #[Scope]
    protected function visiblePara(Builder $consulta, User $usuario): void
    {
        if ($usuario->role->requiereMesa()) {
            // Sin mesa no ve ninguna (la base no lo permite): where(..., null) buscaría las que no tienen mesa.
            $consulta->where('parejas.mesa_id', $usuario->mesa_id ?? 0);
        }

        if (! $usuario->role->veParejasInactivas()) {
            $consulta->where('parejas.estado', EstadoPareja::Activa);
        }
    }

    /**
     * Las que contienen todas las palabras del texto, cada una en el folio, el número de tarjeta, el
     * municipio, el grupo o el nombre completo de un integrante, sin distinguir mayúsculas ni acentos
     * (docs/API.md §4.4).
     *
     * Compara con strpos() y no con LIKE: el texto es literal, así que % y _ no son comodines ni hay nada
     * que escapar. Recorre las parejas visibles (unas 800 por concurso) sin índice, en milisegundos; con
     * muchas más convendría LIKE con los índices de trigramas de las columnas *_norm.
     *
     * @param  Builder<Pareja>  $consulta
     */
    #[Scope]
    protected function buscar(Builder $consulta, string $texto): void
    {
        $palabras = preg_split('/\s+/u', $texto, flags: PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (array_unique($palabras) as $palabra) {
            $consulta->whereRaw(<<<'SQL'
                strpos(
                    concat_ws(
                        ' ',
                        lower(parejas.folio),
                        (select tarjetas.numero from tarjetas where tarjetas.id = parejas.tarjeta_id),
                        parejas.municipio_norm,
                        parejas.grupo_norm,
                        (select string_agg(integrantes.nombre_norm, ' ') from integrantes where integrantes.pareja_id = parejas.id)
                    ),
                    public.normalizar_texto(?::text)
                ) > 0
                SQL, [$palabra]);
        }
    }

    /**
     * Si el usuario puede ver esta pareja: la regla de visiblePara() para una ya cargada.
     */
    public function esVisiblePara(User $usuario): bool
    {
        $deSuMesa = ! $usuario->role->requiereMesa()
            || ($usuario->mesa_id !== null && $this->mesa_id === $usuario->mesa_id);

        return $deSuMesa && ($this->estado === EstadoPareja::Activa || $usuario->role->veParejasInactivas());
    }

    /**
     * @return BelongsTo<Concurso, $this>
     */
    public function concurso(): BelongsTo
    {
        return $this->belongsTo(Concurso::class);
    }

    /**
     * @return BelongsTo<Estilo, $this>
     */
    public function estilo(): BelongsTo
    {
        return $this->belongsTo(Estilo::class);
    }

    /**
     * @return BelongsTo<Tarjeta, $this>
     */
    public function tarjeta(): BelongsTo
    {
        return $this->belongsTo(Tarjeta::class);
    }

    /**
     * @return BelongsTo<Mesa, $this>
     */
    public function mesa(): BelongsTo
    {
        return $this->belongsTo(Mesa::class);
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class);
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoriaCalculada(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_calculada_id');
    }

    /**
     * @return HasMany<Integrante, $this>
     */
    public function integrantes(): HasMany
    {
        return $this->hasMany(Integrante::class)->orderBy('posicion');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function registradaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrada_por');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inactivadaPor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'inactivada_por');
    }
}
