<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Enums\Rol;
use RuntimeException;

/**
 * Lee la matriz de permisos de docs/SRS.md §7 para compararla con la tabla central
 * (App\Domain\Acceso\MatrizPermisos). Es estricto a propósito: si cambia el formato de la tabla,
 * falla diciendo qué cambió, en vez de leer mal en silencio. Si el cambio es intencional, ajusta
 * este lector y la tabla central en el mismo PR.
 *
 * Formato esperado (una fila por módulo, una columna por rol):
 *
 *     | Módulo | ADT | ENC | ORG | AUD | JUR | MC | CAP | COB |
 *     |---|---|---|---|---|---|---|---|---|
 *     | M03 Inscripciones | C (importar CSV) | V,E,A | V | V (filtros, imprime) | — | — | V,C,E (su mesa) | V (datos) |
 *
 * Cada celda: letras de la leyenda (V, C, E, A, S) separadas por coma, o "—" (sin acceso), con una
 * nota opcional entre paréntesis al final, que se ignora.
 */
final class LectorMatrizSrs
{
    public const TITULO = '## 7. Matriz de permisos';

    /**
     * Encabezado esperado: sigla de cada columna => rol.
     *
     * @var array<string, Rol>
     */
    private const COLUMNAS = [
        'ADT' => Rol::AdministradorTecnico,
        'ENC' => Rol::EncargadoEvento,
        'ORG' => Rol::Organizador,
        'AUD' => Rol::Auditor,
        'JUR' => Rol::Jurado,
        'MC' => Rol::MaestroCeremonia,
        'CAP' => Rol::Capturador,
        'COB' => Rol::Cobrador,
    ];

    /**
     * @return array<string, array<string, string>> clave del módulo => valor del rol => letras ('V,E'; '' sin acceso)
     *
     * @throws RuntimeException si no encuentra la sección o la tabla cambió de formato.
     */
    public static function leer(string $markdown): array
    {
        $filas = self::filasDeLaTabla($markdown);

        $esperado = '| Módulo | '.implode(' | ', array_keys(self::COLUMNAS)).' |';
        if (self::normalizar($filas[0]) !== $esperado) {
            throw self::formato("el encabezado cambió.\n  Esperado:   {$esperado}\n  Encontrado: {$filas[0]}");
        }

        if (preg_match('/^\|(\s*:?-+:?\s*\|)+$/', $filas[1]) !== 1) {
            throw self::formato("la segunda línea de la tabla debe ser el separador |---|---|…; es: {$filas[1]}");
        }

        $matriz = [];

        foreach (array_slice($filas, 2) as $fila) {
            $celdas = self::celdas($fila);

            if (count($celdas) !== count(self::COLUMNAS) + 1) {
                throw self::formato(sprintf(
                    'la fila «%s» tiene %d columnas; se esperaban %d (módulo y 8 roles).',
                    $fila,
                    count($celdas),
                    count(self::COLUMNAS) + 1,
                ));
            }

            if (preg_match('/^(M\d{2})\s/u', $celdas[0], $coincidencia) !== 1) {
                throw self::formato("la fila «{$fila}» no empieza con la clave del módulo (M01, M02…).");
            }

            $clave = $coincidencia[1];

            if (isset($matriz[$clave])) {
                throw self::formato("el módulo {$clave} aparece dos veces.");
            }

            foreach (array_values(self::COLUMNAS) as $i => $rol) {
                $matriz[$clave][$rol->value] = self::letras($celdas[$i + 1], $clave, array_keys(self::COLUMNAS)[$i]);
            }
        }

        return $matriz;
    }

    /**
     * Líneas de la primera tabla de la sección §7.
     *
     * @return non-empty-list<string>
     */
    private static function filasDeLaTabla(string $markdown): array
    {
        $lineas = preg_split('/\R/u', $markdown) ?: [];
        $inicio = null;

        foreach ($lineas as $i => $linea) {
            if (str_starts_with($linea, self::TITULO)) {
                $inicio = $i;
                break;
            }
        }

        if ($inicio === null) {
            throw self::formato('no encuentro el título «'.self::TITULO.'».');
        }

        $filas = [];

        foreach (array_slice($lineas, $inicio + 1) as $linea) {
            if (str_starts_with($linea, '## ')) {
                break;
            }

            if (str_starts_with(trim($linea), '|')) {
                $filas[] = trim($linea);
            } elseif ($filas !== []) {
                break;
            }
        }

        if (count($filas) < 3) {
            throw self::formato('no encuentro la tabla (encabezado, separador y al menos una fila) bajo «'.self::TITULO.'».');
        }

        return $filas;
    }

    /**
     * "V,E (con motivo)" → "V,E"; "—" o "— (nota)" → "".
     */
    private static function letras(string $celda, string $modulo, string $sigla): string
    {
        $sinNota = trim((string) preg_replace('/\s*\(.*\)$/u', '', $celda));

        if ($sinNota === '—') {
            return '';
        }

        if (preg_match('/^[VCEAS](,[VCEAS])*$/', $sinNota) !== 1) {
            throw self::formato(
                "la celda «{$celda}» (módulo {$modulo}, columna {$sigla}) no es una lista de letras de la "
                .'leyenda (V, C, E, A, S) separadas por coma ni «—».',
            );
        }

        return $sinNota;
    }

    /**
     * @return list<string>
     */
    private static function celdas(string $fila): array
    {
        return array_map(trim(...), explode('|', trim($fila, " \t|")));
    }

    private static function normalizar(string $fila): string
    {
        return '| '.implode(' | ', self::celdas($fila)).' |';
    }

    private static function formato(string $detalle): RuntimeException
    {
        return new RuntimeException('La matriz de permisos de docs/SRS.md §7 cambió de formato: '.$detalle);
    }
}
