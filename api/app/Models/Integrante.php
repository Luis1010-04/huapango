<?php

declare(strict_types=1);

namespace App\Models;

use App\Domain\Inscripcion\TextoDeCaptura;
use Database\Factories\IntegranteFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Integrante de una pareja (posición 1 o 2). Nombre en tres campos; nombre_norm la calcula la base.
 */
#[Table('integrantes')]
#[Fillable([
    'concurso_id', 'pareja_id', 'posicion', 'nombres', 'apellido_paterno', 'apellido_materno', 'edad', 'categoria_edad_id',
    'doc_acta', 'doc_curp', 'doc_ine', 'doc_foto', 'doc_hoja_preregistro', 'firma_tutor',
])]
class Integrante extends Model
{
    /** @use HasFactory<IntegranteFactory> */
    use HasFactory;

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'posicion' => 'integer',
            'edad' => 'integer',
            'doc_acta' => 'boolean',
            'doc_curp' => 'boolean',
            'doc_ine' => 'boolean',
            'doc_foto' => 'boolean',
            'doc_hoja_preregistro' => 'boolean',
            'firma_tutor' => 'boolean',
        ];
    }

    /**
     * Nombres, apellido paterno y apellido materno (si tiene), como un solo texto.
     */
    public function nombreCompleto(): string
    {
        return TextoDeCaptura::nombreCompleto($this->nombres, $this->apellido_paterno, $this->apellido_materno);
    }

    /**
     * @return BelongsTo<Concurso, $this>
     */
    public function concurso(): BelongsTo
    {
        return $this->belongsTo(Concurso::class);
    }

    /**
     * @return BelongsTo<Pareja, $this>
     */
    public function pareja(): BelongsTo
    {
        return $this->belongsTo(Pareja::class);
    }

    /**
     * @return BelongsTo<Categoria, $this>
     */
    public function categoriaEdad(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_edad_id');
    }
}
