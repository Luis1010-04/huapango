<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Metadatos globales de la especificación OpenAPI (Swagger UI en /api/documentation).
 *
 * Los endpoints del dominio se documentan con atributos #[OA\...] junto a sus controladores.
 * El servidor es relativo ("/") para que la UI funcione igual en localhost y en la red local del evento.
 */
#[OA\Info(
    version: '0.1.0',
    description: 'API del XLII Concurso Nacional de Huapango Profesional. Rutas de negocio bajo /api/v1.',
    title: 'Huapango API',
)]
#[OA\Server(url: '/', description: 'Este servidor')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    description: 'Token personal de Laravel Sanctum: Authorization: Bearer <token>',
    scheme: 'bearer',
)]
#[OA\Tag(name: 'Sistema', description: 'Estado de la plataforma')]
#[OA\Get(
    path: '/up',
    operationId: 'healthCheck',
    description: 'Ruta de salud de Laravel: responde 200 si la aplicación arranca sin errores.',
    summary: 'Estado de la aplicación',
    tags: ['Sistema'],
    responses: [new OA\Response(response: 200, description: 'La aplicación está en línea')],
)]
final class ApiSpec {}
