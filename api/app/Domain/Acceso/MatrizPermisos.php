<?php

declare(strict_types=1);

namespace App\Domain\Acceso;

use App\Enums\Accion;
use App\Enums\Modulo;
use App\Enums\Rol;
use LogicException;

/**
 * Tabla central de permisos: la matriz de docs/SRS.md §7, celda por celda. Es la única fuente de
 * autorización por rol. Cada permiso es un Gate (AppServiceProvider) y cada endpoint declara el
 * suyo con el middleware "permiso" (ExigirPermiso). Una prueba la compara con el SRS.
 *
 * Hay dos capas, las dos obligatorias:
 * 1. Esta tabla dice qué puede hacer cada rol en todo el sistema (SRS §7).
 * 2. HABILIDADES dice qué habilidad de token exige cada permiso en el ciclo actual. Un permiso sin
 *    habilidad no tiene endpoints todavía y se niega a todos. Los tokens reciben las habilidades
 *    de Rol::habilidades() (docs/API.md §6).
 *
 * Las notas entre paréntesis del SRS (p. ej. "su mesa" del capturador) son reglas finas: las
 * aplica la Policy de cada endpoint, no esta tabla. Sin superusuario: el ADT no tiene Gate::before.
 */
final class MatrizPermisos
{
    /**
     * Filas: clave del módulo. Columnas, en el orden del SRS: ADT, ENC, ORG, AUD, JUR, MC, CAP, COB.
     * Celdas: letras de la leyenda (V ver, C crear, E editar, A aprobar, S solicitar); '' sin acceso.
     *
     * @var array<string, list<string>>
     */
    private const TABLA = [
        // ADT     ENC      ORG    AUD      JUR    MC   CAP    COB
        'M01' => ['V,E', 'V,E', 'V', '', '', '', 'V', ''],         // ENC: con motivo · CAP: solo lo que necesita la captura (estilos, categorías, rangos de edad, cuota y su mesa)
        'M02' => ['C,E', 'V', '', '', '', '', '', ''],
        'M03' => ['C', 'V,E,A', 'V', 'V', '', '', 'V,C,E', 'V'],   // ADT: importar CSV · AUD: filtros, imprime · CAP: su mesa · COB: datos
        'M16' => ['', 'V,A', 'V', 'V', '', '', '', 'C,E'],         // ENC: anular, excepciones · ORG: solo estado de pago · COB: sus cobros
        'M04' => ['', 'V,A', 'C,E', 'V,A', '', '', '', ''],        // ENC y AUD: autorizan, imprimen · ORG: solo pagadas
        'M05' => ['', 'V,A', 'C,E', 'V', '', '', '', ''],          // ENC: excepciones
        'M06' => ['', '', '', '', 'V,C', '', '', ''],              // JUR: solo su hoja, sin nombres
        'M07' => ['', '', '', '', '', 'V', '', ''],
        'M08' => ['', 'V,A', '', 'V', '', '', 'C', ''],
        'M09' => ['', 'V,A', '', 'V,C,A', '', '', '', ''],         // ENC: visto bueno final
        'M10' => ['', 'V', '', 'V', '', '', '', ''],               // ORG: solo estado de hojas (fuera del módulo)
        'M11' => ['', 'V,A', '', 'V,C,A', '', '', '', ''],
        'M12' => ['', 'V,A', 'V', 'V,A', '', '', '', ''],
        'M13' => ['V,E', 'V', '', 'V', '', '', '', ''],            // ADT: restaurar
        'M14' => ['E', 'V', '', '', '', '', '', ''],               // ADT: enlace
        'M15' => ['', 'V,C', '', 'V', '', '', '', ''],
        'M17' => ['', 'V,C', 'V', 'V,C', '', '', '', 'V,C'],       // ORG: listado de bloques · COB: su corte de caja
    ];

    /**
     * Habilidad de token que exige cada permiso en el ciclo actual (docs/API.md §6). Las lecturas
     * (catálogos, su mesa, tarjetas, parejas) piden registro:leer.
     *
     * Ojo con configuracion.ver: el capturador lo tiene "solo para lo que necesita la captura". Un
     * endpoint que exponga más configuración (rubros, premios) debe negarle el acceso en su Policy.
     *
     * Ojo con inscripciones.ver: ENC, ORG, AUD y COB también traen registro:leer. Un endpoint nuevo
     * que lo declare debe aplicar Pareja::visiblePara() y el perfil del rol (Rol::perfilDePareja()).
     *
     * @var array<string, string>
     */
    private const HABILIDADES = [
        'configuracion.ver' => 'registro:leer',
        'inscripciones.ver' => 'registro:leer',
        'inscripciones.crear' => 'registro:escribir',
        'inscripciones.editar' => 'registro:escribir',
    ];

    public static function permite(Rol $rol, Permiso $permiso): bool
    {
        return in_array($permiso->accion, self::acciones($rol, $permiso->modulo), true);
    }

    /**
     * Acciones del rol en el módulo, en el orden de la celda.
     *
     * @return list<Accion>
     */
    public static function acciones(Rol $rol, Modulo $modulo): array
    {
        $celda = self::TABLA[$modulo->clave()][self::columna($rol)];

        if ($celda === '') {
            return [];
        }

        return array_map(
            static fn (string $letra): Accion => Accion::desdeLetra($letra)
                ?? throw new LogicException("Letra «{$letra}» fuera de la leyenda en {$modulo->clave()}."),
            explode(',', $celda),
        );
    }

    /**
     * Habilidad de token que exige el permiso; null si el permiso no tiene endpoints en este ciclo.
     */
    public static function habilidadDeToken(Permiso $permiso): ?string
    {
        return self::HABILIDADES[$permiso->clave()] ?? null;
    }

    /**
     * Todas las habilidades que algún permiso exige.
     *
     * @return list<string>
     */
    public static function habilidadesConocidas(): array
    {
        return array_values(array_unique(self::HABILIDADES));
    }

    private static function columna(Rol $rol): int
    {
        return match ($rol) {
            Rol::AdministradorTecnico => 0,
            Rol::EncargadoEvento => 1,
            Rol::Organizador => 2,
            Rol::Auditor => 3,
            Rol::Jurado => 4,
            Rol::MaestroCeremonia => 5,
            Rol::Capturador => 6,
            Rol::Cobrador => 7,
        };
    }
}
