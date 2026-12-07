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
                    description: 'Habilidades del token. En el ciclo 1 solo el capturador trae alguna; los demás roles, ninguna (403 en registro).',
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
            description: 'Aviso de la inscripción: no bloquea.',
            required: ['codigo', 'mensaje'],
            properties: [
                new OA\Property(
                    property: 'codigo',
                    type: 'string',
                    enum: ['categoria_del_mayor', 'diferencia_edad', 'categoria_distinta_a_mesa'],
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
