<?php

namespace App\OpenApi;

use OpenApi\Attributes as OA;

/**
 * Metadatos globales de la especificación OpenAPI (Swagger UI en /api/documentation).
 *
 * Los endpoints del dominio se documentan con atributos #[OA\...] junto a sus controladores; los
 * esquemas y respuestas que comparten viven en Componentes.php.
 * El servidor es relativo ("/") para que la UI funcione igual en localhost y en la red local del evento.
 *
 * Para probar en Swagger UI: POST /api/v1/auth/login, copia data.token y pégalo en "Authorize"
 * (solo el token, sin "Bearer ").
 */
#[OA\Info(
    version: '0.4.0',
    description: 'API del XLII Concurso Nacional de Huapango Profesional. Rutas de negocio bajo /api/v1. '
        .'Todo está prohibido por defecto: cada endpoint indica el rol que lo usa. Los errores son '
        .'application/problem+json con un `codigo` estable.',
    title: 'Huapango API',
)]
#[OA\Server(url: '/', description: 'Este servidor')]
#[OA\SecurityScheme(
    securityScheme: 'sanctum',
    type: 'http',
    description: 'Token de Sanctum que devuelve POST /api/v1/auth/login (uno por dispositivo, caduca a las 12 horas). '
        .'Se envía como Authorization: Bearer <token>.',
    bearerFormat: 'Sanctum',
    scheme: 'bearer',
)]
#[OA\Tag(name: 'Acceso', description: 'Inicio y cierre de sesión con usuario y PIN')]
#[OA\Tag(name: 'Parejas', description: 'Inscripción de parejas en la mesa del capturador y consulta de las registradas')]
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
