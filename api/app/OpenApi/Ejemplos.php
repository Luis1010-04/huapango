<?php

declare(strict_types=1);

namespace App\OpenApi;

/**
 * Ejemplos largos de la documentación OpenAPI, con datos inventados. Una prueba compara sus campos con los
 * de las respuestas reales (tests/Feature/OpenApiTest.php).
 */
final class Ejemplos
{
    private const CATEGORIA_JUVENIL = ['clave' => 'juvenil', 'nombre' => 'Juvenil'];

    private const DOCUMENTOS = ['acta' => true, 'curp' => true, 'ine' => false, 'foto' => true];

    private const INTEGRANTE_1 = ['posicion' => 1, 'nombres' => 'Ana Sofía', 'apellido_paterno' => 'Hernández', 'apellido_materno' => 'Ruiz', 'nombre_completo' => 'Ana Sofía Hernández Ruiz', 'edad' => 15];

    private const INTEGRANTE_2 = ['posicion' => 2, 'nombres' => 'Luis', 'apellido_paterno' => 'Martínez', 'apellido_materno' => null, 'nombre_completo' => 'Luis Martínez', 'edad' => 16];

    /** Campos que ven todos los roles, antes de integrantes. */
    private const PAREJA = [
        'folio' => 'NF27-00001',
        'estado' => 'activa',
        'estado_inscripcion' => 'registrada',
        'estilo' => ['clave' => 'hidalguense', 'nombre' => 'Hidalguense'],
        'categoria' => self::CATEGORIA_JUVENIL,
        'numero_tarjeta' => 251,
        'mesa' => 'Mesa Juvenil',
        'municipio' => 'Huejutla de Reyes',
        'grupo' => 'Grupo Xochitl',
    ];

    private const CALCULO = [
        'categoria_calculada' => self::CATEGORIA_JUVENIL,
        'categoria_origen' => 'sistema',
        'promedio_edad' => 15.5,
        'diferencia_edad' => 1,
    ];

    public const PAREJA_LISTADA = [
        ...self::PAREJA,
        'telefono' => '000 123 4567',
        'integrantes' => [self::INTEGRANTE_1, self::INTEGRANTE_2],
        'registrada_at' => '2027-02-05T22:15:00Z',
        'registrada_por' => 'Capturador mesa Juvenil',
    ];

    public const PAREJA_LISTADA_REDUCIDA = [
        ...self::PAREJA,
        'integrantes' => [self::INTEGRANTE_1, self::INTEGRANTE_2],
        'registrada_at' => '2027-02-05T22:15:00Z',
    ];

    public const META = ['total' => 312, 'total_filtrado' => 1, 'pagina' => 1, 'por_pagina' => 25, 'paginas' => 1];

    public const PAREJA_DETALLADA = [
        ...self::PAREJA,
        'telefono' => '000 123 4567',
        'integrantes' => [
            [...self::INTEGRANTE_1, 'categoria' => self::CATEGORIA_JUVENIL, 'documentos' => self::DOCUMENTOS, 'firma_tutor' => true],
            [...self::INTEGRANTE_2, 'categoria' => self::CATEGORIA_JUVENIL, 'documentos' => self::DOCUMENTOS, 'firma_tutor' => true],
        ],
        'registrada_at' => '2027-02-05T22:15:00Z',
        'registrada_por' => 'Capturador mesa Juvenil',
        ...self::CALCULO,
        'categoria_observacion' => null,
        'observaciones' => null,
    ];

    public const PAREJA_DETALLADA_REDUCIDA = [
        ...self::PAREJA,
        'integrantes' => [
            [...self::INTEGRANTE_1, 'categoria' => self::CATEGORIA_JUVENIL],
            [...self::INTEGRANTE_2, 'categoria' => self::CATEGORIA_JUVENIL],
        ],
        'registrada_at' => '2027-02-05T22:15:00Z',
        ...self::CALCULO,
    ];
}
