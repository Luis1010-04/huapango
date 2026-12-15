<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Esquemas y respuestas de OpenAPI que comparten los endpoints (#/components/...).
 *
 * Van en un OA\Components explícito y en su propia clase: swagger-php anida en una operación las
 * respuestas declaradas junto a ella en la misma clase, y dejarían de ser componentes.
 */
#[OA\Components(
    schemas: [
        new OA\Schema(
            schema: 'Problema',
            description: 'Error en formato application/problem+json (RFC 9457).',
            required: ['type', 'title', 'status', 'detail', 'codigo'],
            properties: [
                new OA\Property(property: 'type', type: 'string', example: 'about:blank'),
                new OA\Property(property: 'title', type: 'string', example: 'No autenticado'),
                new OA\Property(property: 'status', type: 'integer', example: 401),
                new OA\Property(property: 'detail', type: 'string', example: 'Inicia sesión para continuar.'),
                new OA\Property(
                    property: 'codigo',
                    description: 'Código estable para el cliente: no_autenticado, sin_permiso, no_encontrado, validacion, '
                        .'demasiadas_peticiones, credenciales_invalidas, acceso_bloqueado, edad_fuera_de_rango, error_interno…',
                    type: 'string',
                    example: 'no_autenticado',
                ),
                new OA\Property(
                    property: 'errores',
                    description: 'Solo en 422 (validacion o un error propio de ciertos campos, como edad_fuera_de_rango): mensajes por campo.',
                    type: 'object',
                    example: ['pin' => ['El PIN debe tener exactamente 6 dígitos.']],
                    additionalProperties: new OA\AdditionalProperties(type: 'array', items: new OA\Items(type: 'string')),
                ),
            ],
        ),
        new OA\Schema(
            schema: 'Mesa',
            required: ['id', 'nombre', 'categoria', 'tarjeta_desde', 'tarjeta_hasta'],
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 1),
                new OA\Property(property: 'nombre', type: 'string', example: 'Mesa Infantil'),
                new OA\Property(property: 'categoria', required: ['clave', 'nombre'], properties: [
                    new OA\Property(property: 'clave', type: 'string', example: 'infantil'),
                    new OA\Property(property: 'nombre', type: 'string', example: 'Infantil'),
                ], type: 'object'),
                new OA\Property(property: 'tarjeta_desde', type: 'integer', example: 1),
                new OA\Property(property: 'tarjeta_hasta', type: 'integer', example: 250),
            ],
        ),
        new OA\Schema(
            schema: 'UsuarioActual',
            required: ['id', 'username', 'nombre', 'rol', 'mesa', 'habilidades', 'dispositivo', 'expira_at'],
            properties: [
                new OA\Property(property: 'id', type: 'integer', example: 8),
                new OA\Property(property: 'username', type: 'string', example: 'cap-infantil'),
                new OA\Property(property: 'nombre', type: 'string', example: 'Capturador mesa Infantil'),
                new OA\Property(
                    property: 'rol',
                    type: 'string',
                    enum: ['administrador_tecnico', 'encargado_evento', 'organizador', 'auditor', 'jurado', 'maestro_ceremonia', 'capturador', 'cobrador'],
                    example: 'capturador',
                ),
                new OA\Property(
                    property: 'mesa',
                    description: 'Solo el capturador tiene mesa; los demás roles, null.',
                    nullable: true,
                    allOf: [new OA\Schema(ref: '#/components/schemas/Mesa')],
                ),
                new OA\Property(
                    property: 'habilidades',
                    description: 'Habilidades del token: registro:leer y registro:escribir el capturador; registro:leer el encargado del evento, el organizador, el auditor y el cobrador; ninguna los demás (docs/API.md §6).',
                    type: 'array',
                    items: new OA\Items(type: 'string'),
                    example: ['registro:leer', 'registro:escribir'],
                ),
                new OA\Property(property: 'dispositivo', description: 'Nombre del dispositivo (device_name del login).', type: 'string', example: 'tableta-mesa-infantil'),
                new OA\Property(property: 'expira_at', description: 'Caducidad del token (UTC).', type: 'string', format: 'date-time', example: '2027-02-05T22:00:00Z'),
            ],
        ),
        new OA\Schema(
            schema: 'Sesion',
            required: ['token', 'tipo_token', 'usuario'],
            properties: [
                new OA\Property(property: 'token', description: 'Solo se entrega aquí; la base guarda su hash.', type: 'string', example: '12|Xb3k9QeT…'),
                new OA\Property(property: 'tipo_token', type: 'string', example: 'Bearer'),
                new OA\Property(property: 'usuario', ref: '#/components/schemas/UsuarioActual'),
            ],
        ),
        new OA\Schema(
            schema: 'CategoriaResumen',
            required: ['clave', 'nombre'],
            properties: [
                new OA\Property(property: 'clave', type: 'string', example: 'adulto'),
                new OA\Property(property: 'nombre', type: 'string', example: 'Adulto'),
            ],
        ),
        new OA\Schema(
            schema: 'Aviso',
            description: 'Aviso de la inscripción: no bloquea. tarjeta_de_reserva solo sale en la previsualización: el alta responde 422 con ese mismo código.',
            required: ['codigo', 'mensaje'],
            properties: [
                new OA\Property(
                    property: 'codigo',
                    type: 'string',
                    enum: ['categoria_del_mayor', 'diferencia_edad', 'categoria_distinta_a_mesa', 'nombre_duplicado', 'tarjeta_fuera_de_rango', 'tarjeta_de_reserva', 'integrantes_repetidos'],
                    example: 'categoria_distinta_a_mesa',
                ),
                new OA\Property(property: 'mensaje', type: 'string', example: 'Esta pareja corresponde a Adulto, llévala a la mesa Adulto.'),
            ],
        ),
        new OA\Schema(
            schema: 'PrevisualizacionPareja',
            required: ['categoria_sugerida', 'promedio_edad', 'diferencia_edad', 'categoria_mesa', 'coincide_con_mesa', 'integrantes', 'avisos'],
            properties: [
                new OA\Property(property: 'categoria_sugerida', ref: '#/components/schemas/CategoriaResumen'),
                new OA\Property(property: 'promedio_edad', type: 'number', format: 'float', example: 17),
                new OA\Property(property: 'diferencia_edad', type: 'integer', example: 2),
                new OA\Property(property: 'categoria_mesa', description: 'La categoría de la mesa del capturador.', nullable: true, allOf: [new OA\Schema(ref: '#/components/schemas/CategoriaResumen')]),
                new OA\Property(property: 'coincide_con_mesa', description: 'Si es falso, va el aviso categoria_distinta_a_mesa.', type: 'boolean', example: false),
                new OA\Property(
                    property: 'integrantes',
                    description: 'En el orden recibido. fuera_de_categoria: el integrante no cabe en la categoría sugerida (por ejemplo, 16 años en Adulto).',
                    type: 'array',
                    items: new OA\Items(required: ['edad', 'categoria', 'fuera_de_categoria'], properties: [
                        new OA\Property(property: 'edad', type: 'integer', example: 16),
                        new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen'),
                        new OA\Property(property: 'fuera_de_categoria', type: 'boolean', example: true),
                    ], type: 'object'),
                ),
                new OA\Property(property: 'avisos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Aviso')),
            ],
            example: [
                'categoria_sugerida' => ['clave' => 'adulto', 'nombre' => 'Adulto'],
                'promedio_edad' => 17,
                'diferencia_edad' => 2,
                'categoria_mesa' => ['clave' => 'juvenil', 'nombre' => 'Juvenil'],
                'coincide_con_mesa' => false,
                'integrantes' => [
                    ['edad' => 16, 'categoria' => ['clave' => 'juvenil', 'nombre' => 'Juvenil'], 'fuera_de_categoria' => true],
                    ['edad' => 18, 'categoria' => ['clave' => 'adulto', 'nombre' => 'Adulto'], 'fuera_de_categoria' => false],
                ],
                'avisos' => [
                    ['codigo' => 'categoria_del_mayor', 'mensaje' => 'La pareja va en Adulto, la categoría del integrante mayor (el promedio de edad es 17).'],
                    ['codigo' => 'categoria_distinta_a_mesa', 'mensaje' => 'Esta pareja corresponde a Adulto, llévala a la mesa Adulto.'],
                ],
            ],
        ),
        new OA\Schema(
            schema: 'AltaPareja',
            description: 'Datos del alta (docs/API.md §4). La mesa y el capturador salen del token; la categoría la calcula el sistema. Nombres, apellidos, municipio y grupo se normalizan (Unicode NFC, un solo espacio entre palabras) y deben tener al menos una letra.',
            required: ['estilo', 'integrantes', 'municipio', 'numero_tarjeta'],
            properties: [
                new OA\Property(property: 'estilo', description: 'Clave del estilo en el catálogo del concurso, sin distinguir mayúsculas. En 2027: tamaulipeco, veracruzano, queretano, hidalguense, potosino, poblano.', type: 'string', example: 'hidalguense'),
                new OA\Property(
                    property: 'integrantes',
                    description: 'Lista JSON ([...]) de exactamente 2; un objeto como {"0": ..., "1": ...} da 422 validacion.',
                    type: 'array',
                    items: new OA\Items(required: ['nombres', 'apellido_paterno', 'edad'], properties: [
                        new OA\Property(property: 'nombres', type: 'string', maxLength: 100, example: 'Ana Sofía'),
                        new OA\Property(property: 'apellido_paterno', type: 'string', maxLength: 100, example: 'Hernández'),
                        new OA\Property(property: 'apellido_materno', type: 'string', maxLength: 100, nullable: true, example: 'Ruiz'),
                        new OA\Property(property: 'edad', description: 'Años cumplidos al día del concurso (entero, 0 a 120; mínimo 6 para inscribirse).', type: 'integer', example: 16),
                        new OA\Property(
                            property: 'documentos',
                            description: 'Marcas de recibido (no se guardan copias). Omitidas valen false. Infantil y Juvenil: acta, CURP y foto; Adulto: INE y foto.',
                            properties: [
                                new OA\Property(property: 'acta', type: 'boolean', example: true),
                                new OA\Property(property: 'curp', type: 'boolean', example: true),
                                new OA\Property(property: 'ine', type: 'boolean', example: false),
                                new OA\Property(property: 'foto', type: 'boolean', example: true),
                            ],
                            type: 'object',
                        ),
                        new OA\Property(property: 'firma_tutor', description: 'Marca de firma de tutor (menores de 18). Omitida vale false.', type: 'boolean', example: true),
                    ], type: 'object'),
                    maxItems: 2,
                    minItems: 2,
                ),
                new OA\Property(property: 'municipio', type: 'string', maxLength: 150, example: 'Huejutla de Reyes'),
                new OA\Property(property: 'grupo', type: 'string', maxLength: 150, nullable: true, example: 'Grupo Xochitl'),
                new OA\Property(property: 'telefono', description: 'Números, espacios, +, guiones y paréntesis, con al menos 7 dígitos. Se guarda con el formato en que llega.', type: 'string', maxLength: 20, nullable: true, example: '771 123 4567'),
                new OA\Property(property: 'observaciones', description: 'Admite saltos de línea (\\r\\n y \\r se guardan como \\n) y tabuladores; ningún otro carácter de control ni invisible.', type: 'string', maxLength: 1000, nullable: true),
                new OA\Property(property: 'numero_tarjeta', description: 'Número de la tarjeta preimpresa que tomó el capturador. Cualquier número libre, salvo los de la reserva central; si no es del rango de su mesa, avisa tarjeta_fuera_de_rango.', type: 'integer', example: 251),
                new OA\Property(property: 'categoria_manual', description: 'Clave de la categoría si el capturador la cambia (RF-INS-08). Solo igual o superior a la calculada; una menor da 422 categoria_menor_a_la_calculada (bajarla lo decide el encargado del evento). La misma calculada no cuenta como cambio: categoria_origen queda en sistema y no se guarda categoria_observacion.', type: 'string', nullable: true, example: null),
                new OA\Property(property: 'categoria_observacion', description: 'Obligatoria si viene categoria_manual, aunque sea la calculada; sin categoria_manual da 422 validacion.', type: 'string', nullable: true, example: null),
            ],
            example: [
                'estilo' => 'hidalguense',
                'integrantes' => [
                    ['nombres' => 'Ana Sofía', 'apellido_paterno' => 'Hernández', 'apellido_materno' => 'Ruiz', 'edad' => 15, 'documentos' => ['acta' => true, 'curp' => true, 'foto' => true], 'firma_tutor' => true],
                    ['nombres' => 'Luis', 'apellido_paterno' => 'Martínez', 'apellido_materno' => null, 'edad' => 16, 'documentos' => ['acta' => true, 'curp' => true, 'foto' => true], 'firma_tutor' => true],
                ],
                'municipio' => 'Huejutla de Reyes',
                'grupo' => null,
                'telefono' => '771 123 4567',
                'observaciones' => null,
                'numero_tarjeta' => 251,
            ],
        ),
        new OA\Schema(
            schema: 'Pareja',
            required: ['folio', 'estado_inscripcion', 'estilo', 'categoria', 'categoria_calculada', 'categoria_origen', 'numero_tarjeta', 'integrantes'],
            properties: [
                new OA\Property(property: 'folio', description: 'Identifica a la pareja en el API.', type: 'string', example: 'NF27-00001'),
                new OA\Property(property: 'estado_inscripcion', type: 'string', example: 'registrada'),
                new OA\Property(property: 'estilo', ref: '#/components/schemas/CategoriaResumen', description: 'Clave y nombre del estilo.'),
                new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen', description: 'Categoría vigente.'),
                new OA\Property(property: 'categoria_calculada', ref: '#/components/schemas/CategoriaResumen', description: 'La que propuso el sistema.'),
                new OA\Property(property: 'categoria_origen', type: 'string', enum: ['sistema', 'capturador'], example: 'sistema'),
                new OA\Property(property: 'categoria_observacion', type: 'string', nullable: true, example: null),
                new OA\Property(property: 'promedio_edad', type: 'number', format: 'float', example: 15.5),
                new OA\Property(property: 'diferencia_edad', type: 'integer', example: 1),
                new OA\Property(property: 'numero_tarjeta', type: 'integer', example: 251),
                new OA\Property(property: 'mesa', description: 'Nombre de la mesa donde se registró.', type: 'string', example: 'Mesa Juvenil'),
                new OA\Property(property: 'municipio', type: 'string', example: 'Huejutla de Reyes'),
                new OA\Property(property: 'grupo', type: 'string', nullable: true),
                new OA\Property(property: 'telefono', type: 'string', nullable: true),
                new OA\Property(property: 'observaciones', type: 'string', nullable: true),
                new OA\Property(
                    property: 'integrantes',
                    type: 'array',
                    items: new OA\Items(properties: [
                        new OA\Property(property: 'posicion', type: 'integer', example: 1),
                        new OA\Property(property: 'nombres', type: 'string', example: 'Ana Sofía'),
                        new OA\Property(property: 'apellido_paterno', type: 'string', example: 'Hernández'),
                        new OA\Property(property: 'apellido_materno', type: 'string', nullable: true, example: 'Ruiz'),
                        new OA\Property(property: 'edad', type: 'integer', example: 15),
                        new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen', description: 'La de su propia edad.'),
                        new OA\Property(property: 'documentos', type: 'object', example: ['acta' => true, 'curp' => true, 'ine' => false, 'foto' => true]),
                        new OA\Property(property: 'firma_tutor', type: 'boolean', example: true),
                    ], type: 'object'),
                ),
                new OA\Property(property: 'registrada_at', type: 'string', format: 'date-time', example: '2027-02-05T22:15:00Z'),
            ],
        ),
        new OA\Schema(
            schema: 'ParejaListada',
            description: 'Una pareja en GET /parejas. Los campos marcados "solo perfil completo" no aparecen para el organizador ni el cobrador.',
            required: ['folio', 'estado', 'estado_inscripcion', 'estilo', 'categoria', 'numero_tarjeta', 'mesa', 'municipio', 'grupo', 'integrantes', 'registrada_at'],
            properties: [
                new OA\Property(property: 'folio', description: 'Identifica a la pareja en el API. Nulo en las preregistradas, que aún no tienen.', type: 'string', nullable: true, example: 'NF27-00001'),
                new OA\Property(property: 'estado', description: 'inactiva: dada de baja; solo la ven el encargado del evento y el auditor.', type: 'string', enum: ['activa', 'inactiva'], example: 'activa'),
                new OA\Property(property: 'estado_inscripcion', type: 'string', enum: ['preregistrada', 'registrada', 'documentos_verificados', 'hoja_impresa', 'confirmada', 'pagada'], example: 'registrada'),
                new OA\Property(property: 'estilo', ref: '#/components/schemas/CategoriaResumen', description: 'Clave y nombre del estilo.'),
                new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen', description: 'Categoría vigente.'),
                new OA\Property(property: 'numero_tarjeta', type: 'integer', nullable: true, example: 251),
                new OA\Property(property: 'mesa', description: 'Nombre de la mesa donde se registró.', type: 'string', nullable: true, example: 'Mesa Juvenil'),
                new OA\Property(property: 'municipio', type: 'string', example: 'Huejutla de Reyes'),
                new OA\Property(property: 'grupo', type: 'string', nullable: true, example: 'Grupo Xochitl'),
                new OA\Property(property: 'telefono', description: 'Solo perfil completo.', type: 'string', nullable: true, example: '000 123 4567'),
                new OA\Property(
                    property: 'integrantes',
                    type: 'array',
                    items: new OA\Items(properties: [
                        new OA\Property(property: 'posicion', type: 'integer', example: 1),
                        new OA\Property(property: 'nombres', type: 'string', example: 'Ana Sofía'),
                        new OA\Property(property: 'apellido_paterno', type: 'string', example: 'Hernández'),
                        new OA\Property(property: 'apellido_materno', type: 'string', nullable: true, example: 'Ruiz'),
                        new OA\Property(property: 'nombre_completo', type: 'string', example: 'Ana Sofía Hernández Ruiz'),
                        new OA\Property(property: 'edad', type: 'integer', example: 15),
                    ], type: 'object'),
                ),
                new OA\Property(property: 'registrada_at', type: 'string', format: 'date-time', example: '2027-02-05T22:15:00Z'),
                new OA\Property(property: 'registrada_por', description: 'Nombre de quien la registró. Solo perfil completo.', type: 'string', nullable: true, example: 'Capturador mesa Juvenil'),
            ],
        ),
        new OA\Schema(
            schema: 'PaginaDeParejas',
            required: ['data', 'meta'],
            properties: [
                new OA\Property(property: 'data', type: 'array', items: new OA\Items(ref: '#/components/schemas/ParejaListada')),
                new OA\Property(property: 'meta', required: ['total', 'total_filtrado', 'pagina', 'por_pagina', 'paginas'], properties: [
                    new OA\Property(property: 'total', description: 'Parejas que ve el usuario, sin filtros.', type: 'integer', example: 312),
                    new OA\Property(property: 'total_filtrado', description: 'De esas, las que cumplen la búsqueda y los filtros.', type: 'integer', example: 1),
                    new OA\Property(property: 'pagina', type: 'integer', example: 1),
                    new OA\Property(property: 'por_pagina', type: 'integer', example: 25),
                    new OA\Property(property: 'paginas', description: 'Páginas de total_filtrado; 0 si no hay resultados.', type: 'integer', example: 1),
                ], type: 'object'),
            ],
        ),
        new OA\Schema(
            schema: 'ParejaDetallada',
            description: 'Una pareja en GET /parejas/{folio}. Los campos marcados "solo perfil completo" no aparecen para el organizador ni el cobrador.',
            required: ['folio', 'estado', 'estado_inscripcion', 'estilo', 'categoria', 'categoria_calculada', 'categoria_origen', 'promedio_edad', 'diferencia_edad', 'numero_tarjeta', 'mesa', 'municipio', 'grupo', 'integrantes', 'registrada_at'],
            properties: [
                new OA\Property(property: 'folio', description: 'Identifica a la pareja en el API.', type: 'string', example: 'NF27-00001'),
                new OA\Property(property: 'estado', description: 'inactiva: dada de baja; solo la ven el encargado del evento y el auditor.', type: 'string', enum: ['activa', 'inactiva'], example: 'activa'),
                new OA\Property(property: 'estado_inscripcion', type: 'string', enum: ['preregistrada', 'registrada', 'documentos_verificados', 'hoja_impresa', 'confirmada', 'pagada'], example: 'registrada'),
                new OA\Property(property: 'estilo', ref: '#/components/schemas/CategoriaResumen', description: 'Clave y nombre del estilo.'),
                new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen', description: 'Categoría vigente.'),
                new OA\Property(property: 'categoria_calculada', ref: '#/components/schemas/CategoriaResumen', description: 'La que propuso el sistema.'),
                new OA\Property(property: 'categoria_origen', type: 'string', enum: ['sistema', 'capturador'], example: 'sistema'),
                new OA\Property(property: 'categoria_observacion', description: 'Solo perfil completo.', type: 'string', nullable: true),
                new OA\Property(property: 'promedio_edad', type: 'number', format: 'float', example: 15.5),
                new OA\Property(property: 'diferencia_edad', type: 'integer', example: 1),
                new OA\Property(property: 'numero_tarjeta', type: 'integer', nullable: true, example: 251),
                new OA\Property(property: 'mesa', description: 'Nombre de la mesa donde se registró.', type: 'string', nullable: true, example: 'Mesa Juvenil'),
                new OA\Property(property: 'municipio', type: 'string', example: 'Huejutla de Reyes'),
                new OA\Property(property: 'grupo', type: 'string', nullable: true, example: 'Grupo Xochitl'),
                new OA\Property(property: 'telefono', description: 'Solo perfil completo.', type: 'string', nullable: true, example: '000 123 4567'),
                new OA\Property(property: 'observaciones', description: 'Solo perfil completo.', type: 'string', nullable: true),
                new OA\Property(
                    property: 'integrantes',
                    type: 'array',
                    items: new OA\Items(properties: [
                        new OA\Property(property: 'posicion', type: 'integer', example: 1),
                        new OA\Property(property: 'nombres', type: 'string', example: 'Ana Sofía'),
                        new OA\Property(property: 'apellido_paterno', type: 'string', example: 'Hernández'),
                        new OA\Property(property: 'apellido_materno', type: 'string', nullable: true, example: 'Ruiz'),
                        new OA\Property(property: 'nombre_completo', type: 'string', example: 'Ana Sofía Hernández Ruiz'),
                        new OA\Property(property: 'edad', type: 'integer', example: 15),
                        new OA\Property(property: 'categoria', ref: '#/components/schemas/CategoriaResumen', description: 'La de su propia edad.'),
                        new OA\Property(property: 'documentos', description: 'Solo perfil completo.', type: 'object', example: ['acta' => true, 'curp' => true, 'ine' => false, 'foto' => true]),
                        new OA\Property(property: 'firma_tutor', description: 'Solo perfil completo.', type: 'boolean', example: true),
                    ], type: 'object'),
                ),
                new OA\Property(property: 'registrada_at', type: 'string', format: 'date-time', example: '2027-02-05T22:15:00Z'),
                new OA\Property(property: 'registrada_por', description: 'Nombre de quien la registró. Solo perfil completo.', type: 'string', nullable: true, example: 'Capturador mesa Juvenil'),
            ],
        ),
        new OA\Schema(
            schema: 'ParejaConAvisos',
            required: ['data', 'avisos'],
            properties: [
                new OA\Property(property: 'data', ref: '#/components/schemas/Pareja'),
                new OA\Property(property: 'avisos', type: 'array', items: new OA\Items(ref: '#/components/schemas/Aviso')),
            ],
        ),
    ],
    responses: [
        new OA\Response(
            response: 'SinPermiso',
            description: 'El rol no tiene el permiso en la tabla central, o el token no trae la habilidad que exige.',
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'Sin permiso', 'status' => 403, 'detail' => 'No tienes permiso para realizar esta acción.', 'codigo' => 'sin_permiso'],
            ),
        ),
        new OA\Response(
            response: 'NoEncontrado',
            description: 'No existe, o está fuera del alcance del usuario: la respuesta es la misma, para no revelar si existe.',
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'No encontrado', 'status' => 404, 'detail' => 'El recurso solicitado no existe.', 'codigo' => 'no_encontrado'],
            ),
        ),
        new OA\Response(
            response: 'NoAutenticado',
            description: 'Sin token, con un token caducado (12 horas), revocado, de un usuario inactivo o con habilidades que su rol no tiene.',
            headers: [new OA\Header(header: 'WWW-Authenticate', description: 'Siempre "Bearer".', schema: new OA\Schema(type: 'string', example: 'Bearer'))],
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'No autenticado', 'status' => 401, 'detail' => 'Inicia sesión para continuar.', 'codigo' => 'no_autenticado'],
            ),
        ),
        new OA\Response(
            response: 'DemasiadasPeticiones',
            description: 'Límite de peticiones superado. Retry-After indica cuántos segundos esperar.',
            headers: [new OA\Header(header: 'Retry-After', description: 'Segundos que hay que esperar.', schema: new OA\Schema(type: 'integer'))],
            content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'Demasiadas peticiones', 'status' => 429, 'detail' => 'Espera un momento antes de volver a intentarlo.', 'codigo' => 'demasiadas_peticiones'],
            ),
        ),
    ],
)]
final class Componentes {}
