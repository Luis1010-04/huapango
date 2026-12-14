<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inscripcion;

use App\Actions\Inscripcion\PrevisualizarPareja;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\PrevisualizarParejaRequest;
use App\Http\Resources\PrevisualizacionParejaResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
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
            .'diferencia_edad y categoria_distinta_a_mesa. Un integrante menor que la edad mínima (6) da 422 '
            .'edad_fuera_de_rango. Recibe la misma forma que el alta; la tarjeta se valida en el alta.',
        summary: 'Previsualizar la categoría de una pareja',
        security: [['sanctum' => []]],
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['integrantes'],
            properties: [
                new OA\Property(
                    property: 'integrantes',
                    description: 'Exactamente 2 integrantes.',
                    type: 'array',
                    items: new OA\Items(required: ['edad'], properties: [
                        new OA\Property(property: 'edad', description: 'Años cumplidos al día del concurso (entero, 0 a 120).', type: 'integer', maximum: 120, minimum: 0, example: 16),
                    ], type: 'object'),
                    maxItems: 2,
                    minItems: 2,
                ),
            ],
            example: ['integrantes' => [['edad' => 16], ['edad' => 18]]],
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

        return new PrevisualizacionParejaResource($previsualizarPareja->handle($this->usuarioAutenticado($request), $edad1, $edad2));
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
