<?php

declare(strict_types=1);

namespace App\Actions\Inscripcion;

use App\Models\Concurso;
use Illuminate\Support\Facades\DB;

/**
 * Asigna el siguiente folio de un concurso: clave + consecutivo de 5 dígitos (ej. NF27-00123).
 *
 * Un solo INSERT ... ON CONFLICT DO UPDATE ... RETURNING crea o incrementa el contador y bloquea
 * su fila hasta que termina la transacción: dos peticiones a la vez nunca reciben el mismo número.
 * Si la transacción se revierte, el incremento también; se aceptan saltos, nunca duplicados.
 */
final class GenerarFolio
{
    public const CONTADOR = 'folio';

    public function handle(Concurso $concurso): string
    {
        /** @var object{valor: int|string} $fila */
        $fila = DB::selectOne(<<<'SQL'
            INSERT INTO contadores (concurso_id, nombre, valor) VALUES (?, ?, 1)
            ON CONFLICT (concurso_id, nombre) DO UPDATE SET valor = contadores.valor + 1
            RETURNING valor
            SQL, [$concurso->id, self::CONTADOR]);

        return sprintf('%s-%05d', $concurso->clave, (int) $fila->valor);
    }
}
