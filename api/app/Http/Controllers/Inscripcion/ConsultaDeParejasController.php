<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inscripcion;

use App\Actions\Inscripcion\ConsultarPareja;
use App\Http\Controllers\Controller;
use App\Http\Resources\ParejaDetalladaResource;
use App\OpenApi\Ejemplos;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Consulta de las parejas registradas (docs/API.md §4.2 y §4.3). La ruta exige inscripciones.ver con la
 * habilidad registro:leer; qué parejas ve cada rol lo decide ParejaPolicy y qué campos,
 * Rol::perfilDePareja().
 */
final class ConsultaDeParejasController extends Controller
{
    #[OA\Get(
        path: '/api/v1/parejas/{folio}',
        operationId: 'parejasMostrar',
        description: 'Capturador (solo las de su mesa), encargado del evento, organizador, auditor y cobrador (inscripciones.ver, '
            .'habilidad registro:leer). Una pareja de otra mesa, o dada de baja si el rol no las ve (solo el encargado y el '
            .'auditor), responde 404 igual que un folio que no existe. **Perfil completo:** capturador, encargado y auditor. '
            .'**Perfil reducido:** organizador y cobrador, sin telefono, observaciones, categoria_observacion, registrada_por ni, '
            .'por integrante, documentos y firma_tutor (los campos no aparecen).',
        summary: 'Ver el detalle de una pareja',
        security: [['sanctum' => []]],
        tags: ['Parejas'],
        parameters: [
            new OA\Parameter(name: 'folio', description: 'El folio que devolvió el alta o el listado.', in: 'path', required: true, schema: new OA\Schema(type: 'string'), example: 'NF27-00001'),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'La pareja, con los campos del perfil del rol',
                headers: [new OA\Header(header: 'Cache-Control', description: 'no-store: datos personales.', schema: new OA\Schema(type: 'string', example: 'no-store, private'))],
                content: new OA\JsonContent(
                    examples: [
                        new OA\Examples(example: 'completo', summary: 'Perfil completo: capturador, encargado del evento y auditor', value: ['data' => Ejemplos::PAREJA_DETALLADA]),
                        new OA\Examples(example: 'reducido', summary: 'Perfil reducido: organizador y cobrador', value: ['data' => Ejemplos::PAREJA_DETALLADA_REDUCIDA]),
                    ],
                    properties: [new OA\Property(property: 'data', ref: '#/components/schemas/ParejaDetallada')],
                ),
            ),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SinPermiso', response: 403),
            new OA\Response(ref: '#/components/responses/NoEncontrado', response: 404),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function mostrar(Request $request, ConsultarPareja $consultarPareja, string $folio): ParejaDetalladaResource
    {
        $usuario = $this->usuarioAutenticado($request);

        return new ParejaDetalladaResource($consultarPareja->handle($usuario, $folio), $usuario->role->perfilDePareja());
    }
}
