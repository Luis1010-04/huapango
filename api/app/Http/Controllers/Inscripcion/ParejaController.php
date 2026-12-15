<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inscripcion;

use App\Actions\Inscripcion\PrevisualizarPareja;
use App\Actions\Inscripcion\RegistrarPareja;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\PrevisualizarParejaRequest;
use App\Http\Requests\Inscripcion\RegistrarParejaRequest;
use App\Http\Resources\AvisoResource;
use App\Http\Resources\ParejaResource;
use App\Http\Resources\PrevisualizacionParejaResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

/**
 * Parejas (docs/API.md §3, "Parejas"). Solo el capturador, con el permiso de la tabla central y la
 * habilidad de su token, que declara cada ruta.
 */
final class ParejaController extends Controller
{
    #[OA\Post(
        path: '/api/v1/parejas/previsualizacion',
        operationId: 'parejasPrevisualizar',
        description: 'Solo el capturador (inscripciones.crear, habilidad registro:escribir). **No guarda nada.** '
            .'Calcula la categoría de la pareja con las categorías del concurso de su mesa: la del integrante mayor '
            .'(RF-INS-06), con el promedio y la diferencia de edad. Avisos (no bloquean): categoria_del_mayor, '
            .'diferencia_edad, categoria_distinta_a_mesa; si viene numero_tarjeta y la tarjeta existe, tarjeta_de_reserva '
            .'(es de la reserva central: el alta la rechazará) o tarjeta_fuera_de_rango (no es del rango de su mesa); y si '
            .'vienen los dos nombres, integrantes_repetidos (se llaman igual). Un integrante menor que la edad mínima (6) da 422 '
            .'edad_fuera_de_rango. Recibe la misma forma que el alta (esquema AltaPareja), con la misma normalización y las '
            .'mismas reglas, pero solo la edad de cada integrante es obligatoria: lo demás se valida si viene.',
        summary: 'Previsualizar la categoría de una pareja',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['integrantes'],
            properties: [
                new OA\Property(
                    property: 'integrantes',
                    description: 'Lista JSON ([...]) de exactamente 2 integrantes; un objeto como {"0": ..., "1": ...} da 422 validacion.',
                    type: 'array',
                    items: new OA\Items(required: ['edad'], properties: [
                        new OA\Property(property: 'nombres', type: 'string', maxLength: 100, nullable: true, example: 'Ana Sofía'),
                        new OA\Property(property: 'apellido_paterno', type: 'string', maxLength: 100, nullable: true, example: 'Hernández'),
                        new OA\Property(property: 'apellido_materno', type: 'string', maxLength: 100, nullable: true, example: 'Ruiz'),
                        new OA\Property(property: 'edad', description: 'Años cumplidos al día del concurso (entero, 0 a 120).', type: 'integer', maximum: 120, minimum: 0, example: 16),
                    ], type: 'object'),
                    maxItems: 2,
                    minItems: 2,
                ),
                new OA\Property(
                    property: 'numero_tarjeta',
                    description: 'Opcional. Solo para avisar tarjeta_de_reserva o tarjeta_fuera_de_rango; que exista y esté libre lo valida el alta.',
                    type: 'integer',
                    nullable: true,
                    example: 10,
                ),
            ],
            example: ['integrantes' => [['edad' => 16], ['edad' => 18]], 'numero_tarjeta' => 10],
        )),
        tags: ['Parejas'],
        responses: [
            new OA\Response(response: 200, description: 'Categoría calculada (no se guardó nada)', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'data', ref: '#/components/schemas/PrevisualizacionPareja')],
            )),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SinPermiso', response: 403),
            new OA\Response(
                response: 422,
                description: 'validacion: datos con formato inválido. edad_fuera_de_rango: algún integrante no cae en ninguna categoría (menor de 6); `errores` dice cuál.',
                content: new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                    example: [
                        'type' => 'about:blank',
                        'title' => 'Edad fuera de rango',
                        'status' => 422,
                        'detail' => 'La edad de algún integrante no corresponde a ninguna categoría del concurso.',
                        'codigo' => 'edad_fuera_de_rango',
                        'errores' => ['integrantes.0.edad' => ['La edad mínima para inscribirse es de 6 años.']],
                    ],
                ),
            ),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function previsualizar(PrevisualizarParejaRequest $request, PrevisualizarPareja $previsualizarPareja): PrevisualizacionParejaResource
    {
        [$edad1, $edad2] = $request->edades();

        return new PrevisualizacionParejaResource($previsualizarPareja->handle(
            $this->usuarioAutenticado($request),
            $edad1,
            $edad2,
            $request->numeroTarjeta(),
            $request->nombresCompletos(),
        ));
    }

    #[OA\Post(
        path: '/api/v1/parejas',
        operationId: 'parejasRegistrar',
        description: 'Solo el capturador (inscripciones.crear, habilidad registro:escribir). Registra la pareja en su mesa con sus '
            .'dos integrantes y la tarjeta, en una transacción: calcula la categoría (la del integrante mayor; categoria_manual '
            .'exige categoria_observacion y solo puede subirla: una menor da 422 categoria_menor_a_la_calculada), asigna el folio y escribe la bitácora. La tarjeta debe existir, '
            .'estar libre y no ser de la reserva central; puede ser del rango de cualquier mesa. Si no, 422 y no se registra nada. Avisos (no bloquean): categoria_del_mayor, '
            .'diferencia_edad, categoria_distinta_a_mesa (la categoría registrada, también la manual, no es la de su mesa), tarjeta_fuera_de_rango (la tarjeta no es del rango de su mesa), integrantes_repetidos (los dos se llaman igual) y nombre_duplicado (uno por integrante; el mensaje dice cuál). Idempotency-Key es obligatoria (sin ella o vacía, 422): repetir la misma clave con los mismos datos devuelve '
            .'la pareja ya registrada (200); con otros datos, 409. Los textos no admiten caracteres Unicode de control ni de formato '
            .'(Cc y Cf, como el byte nulo, U+001C o U+200B): 422 validacion; observaciones admite salto de línea y tabulador.',
        summary: 'Registrar una pareja',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(ref: '#/components/schemas/AltaPareja')),
        tags: ['Parejas'],
        parameters: [
            new OA\Parameter(
                name: 'Idempotency-Key',
                description: 'UUID obligatorio, uno nuevo por cada alta: reintentar con el mismo no duplica la pareja. Único por capturador. Sin él o vacío, 422 validacion.',
                in: 'header',
                required: true,
                schema: new OA\Schema(type: 'string', format: 'uuid', example: '3f1c2a7e-8b4d-4c1e-9f2a-6d5b7c8e9a01'),
            ),
        ],
        responses: [
            new OA\Response(response: 201, description: 'Pareja registrada', content: new OA\JsonContent(ref: '#/components/schemas/ParejaConAvisos')),
            new OA\Response(response: 200, description: 'Repetición con la misma Idempotency-Key y los mismos datos: la pareja ya registrada, sin crear otra.', content: new OA\JsonContent(ref: '#/components/schemas/ParejaConAvisos')),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SinPermiso', response: 403),
            new OA\Response(
                response: 409,
                description: 'idempotencia_en_conflicto: la Idempotency-Key ya se usó para una pareja con otros datos.',
                content: new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                    example: ['type' => 'about:blank', 'title' => 'Clave de idempotencia ya usada', 'status' => 409, 'detail' => 'Esta Idempotency-Key ya se usó para registrar otra pareja con datos distintos. Usa una clave nueva.', 'codigo' => 'idempotencia_en_conflicto'],
                ),
            ),
            new OA\Response(
                response: 422,
                description: 'validacion (formato, o falta la Idempotency-Key o viene vacía), edad_fuera_de_rango (menor de 6), categoria_menor_a_la_calculada (categoria_manual baja la categoría), tarjeta_inexistente, tarjeta_de_reserva (751 a 800, solo el encargado del evento) o tarjeta_ocupada; `errores` dice qué campo. No se registra nada.',
                content: new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                    example: ['type' => 'about:blank', 'title' => 'Tarjeta ocupada', 'status' => 422, 'detail' => 'El número de tarjeta ya está asignado a otra pareja.', 'codigo' => 'tarjeta_ocupada', 'errores' => ['numero_tarjeta' => ['La tarjeta 251 ya está asignada a otra pareja; toma otra.']]],
                ),
            ),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function registrar(RegistrarParejaRequest $request, RegistrarPareja $registrarPareja): JsonResponse
    {
        $usuario = $this->usuarioAutenticado($request);
        /** @var HasAbilities|null $token Nulo si el usuario no se autenticó con un token. */
        $token = $usuario->currentAccessToken();

        $registro = $registrarPareja->handle(
            $usuario,
            $request->datos(),
            $request->idempotencyKey(),
            $request->ip(),
            $token instanceof PersonalAccessToken ? $token->name : null,
        );

        return (new ParejaResource($registro->pareja))
            ->additional(['avisos' => AvisoResource::lista($registro->avisos)])
            ->response()
            ->setStatusCode($registro->repetida ? 200 : 201);
    }

    /**
     * @throws AuthenticationException
     */
    private function usuarioAutenticado(Request $request): User
    {
        $usuario = $request->user();

        if (! $usuario instanceof User) {
            throw new AuthenticationException;
        }

        return $usuario;
    }
}
