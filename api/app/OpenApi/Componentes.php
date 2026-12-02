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
                        .'demasiadas_peticiones, credenciales_invalidas, acceso_bloqueado, error_interno…',
                    type: 'string',
                    example: 'no_autenticado',
                ),
                new OA\Property(
                    property: 'errores',
                    description: 'Solo en 422: mensajes por campo.',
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
    ],
    responses: [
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
