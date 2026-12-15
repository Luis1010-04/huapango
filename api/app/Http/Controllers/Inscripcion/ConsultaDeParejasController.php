<?php

declare(strict_types=1);

namespace App\Http\Controllers\Inscripcion;

use App\Actions\Inscripcion\ConsultarPareja;
use App\Actions\Inscripcion\ListarParejas;
use App\Http\Controllers\Controller;
use App\Http\Requests\Inscripcion\ListarParejasRequest;
use App\Http\Resources\PaginaDeParejasResource;
use App\Http\Resources\ParejaDetalladaResource;
use App\OpenApi\Ejemplos;
use Illuminate\Http\Request;
use OpenApi\Attributes as OA;

/**
 * Consulta de las parejas registradas (docs/API.md §4.2 a §4.4). La ruta exige inscripciones.ver con la
 * habilidad registro:leer; qué parejas ve cada rol lo decide ParejaPolicy y qué campos,
 * Rol::perfilDePareja().
 */
final class ConsultaDeParejasController extends Controller
{
    #[OA\Get(
        path: '/api/v1/parejas',
        operationId: 'parejasListar',
        description: 'Capturador (solo las de su mesa), encargado del evento, organizador, auditor y cobrador (inscripciones.ver, '
            .'habilidad registro:leer). Las dadas de baja solo las ven el encargado y el auditor. Los filtros se combinan (todos '
            .'deben cumplirse) y nunca amplían lo que el rol ve: si piden algo fuera de su alcance, la lista sale vacía. Un '
            .'parámetro vacío cuenta como no enviado; uno inválido da 422 validacion. **Perfil completo:** capturador, encargado y '
            .'auditor. **Perfil reducido:** organizador y cobrador, sin telefono ni registrada_por (los campos no aparecen).',
        summary: 'Listar las parejas registradas',
        security: [['sanctum' => []]],
        tags: ['Parejas'],
        parameters: [
            new OA\Parameter(name: 'page', description: 'Página, desde 1. Después de la última, data llega vacía.', in: 'query', schema: new OA\Schema(type: 'integer', default: 1, minimum: 1)),
            new OA\Parameter(name: 'per_page', description: 'Parejas por página. Fuera de 1 a 100 da 422.', in: 'query', schema: new OA\Schema(type: 'integer', default: 25, maximum: 100, minimum: 1)),
            new OA\Parameter(name: 'q', description: 'Busca en folio, número de tarjeta, municipio, grupo y nombre completo de los integrantes, sin distinguir mayúsculas ni acentos. Con varias palabras, deben estar todas (en cualquiera de esos datos). Los caracteres % y _ se buscan tal cual.', in: 'query', schema: new OA\Schema(type: 'string', maxLength: 100)),
            new OA\Parameter(name: 'estilo', description: 'Clave del estilo, sin distinguir mayúsculas. En 2027: tamaulipeco, veracruzano, queretano, hidalguense, potosino, poblano.', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'categoria', description: 'Clave de la categoría vigente de la pareja. En 2027: infantil, juvenil, adulto.', in: 'query', schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'mesa', description: 'id de la mesa donde se registró (el de data.mesa.id en GET /auth/me).', in: 'query', schema: new OA\Schema(type: 'integer')),
            new OA\Parameter(name: 'estado', description: 'inactiva: dadas de baja; para los roles que no las ven, la lista sale vacía.', in: 'query', schema: new OA\Schema(type: 'string', enum: ['activa', 'inactiva'])),
            new OA\Parameter(name: 'estado_inscripcion', in: 'query', schema: new OA\Schema(type: 'string', enum: ['preregistrada', 'registrada', 'documentos_verificados', 'hoja_impresa', 'confirmada', 'pagada'])),
            new OA\Parameter(name: 'categoria_origen', description: 'Quién decidió la categoría.', in: 'query', schema: new OA\Schema(type: 'string', enum: ['sistema', 'capturador'])),
            new OA\Parameter(
                name: 'orden',
                description: 'Columna, con - al inicio para descendente. Los empates se ordenan por folio. La categoría va por edad (Infantil, Juvenil, Adulto).',
                in: 'query',
                schema: new OA\Schema(type: 'string', default: '-registrada_at', enum: [
                    'folio', 'numero_tarjeta', 'categoria', 'estilo', 'municipio', 'registrada_at',
                    '-folio', '-numero_tarjeta', '-categoria', '-estilo', '-municipio', '-registrada_at',
                ]),
            ),
        ],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Una página de parejas, con los campos del perfil del rol, y los totales',
                headers: [new OA\Header(header: 'Cache-Control', description: 'no-store: datos personales.', schema: new OA\Schema(type: 'string', example: 'no-store, private'))],
                content: new OA\JsonContent(
                    ref: '#/components/schemas/PaginaDeParejas',
                    examples: [
                        new OA\Examples(example: 'completo', summary: 'Perfil completo: capturador, encargado del evento y auditor', value: ['data' => [Ejemplos::PAREJA_LISTADA], 'meta' => Ejemplos::META]),
                        new OA\Examples(example: 'reducido', summary: 'Perfil reducido: organizador y cobrador', value: ['data' => [Ejemplos::PAREJA_LISTADA_REDUCIDA], 'meta' => Ejemplos::META]),
                    ],
                ),
            ),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/SinPermiso', response: 403),
            new OA\Response(
                response: 422,
                description: 'validacion: un parámetro fuera de rango o con un valor que no existe; `errores` dice cuál.',
                content: new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                    example: ['type' => 'about:blank', 'title' => 'Datos inválidos', 'status' => 422, 'detail' => 'Revisa los datos enviados.', 'codigo' => 'validacion', 'errores' => ['per_page' => ['El tamaño de página debe estar entre 1 y 100.']]],
                ),
            ),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function listar(ListarParejasRequest $request, ListarParejas $listarParejas): PaginaDeParejasResource
    {
        $usuario = $this->usuarioAutenticado($request);

        return new PaginaDeParejasResource($listarParejas->handle($usuario, $request->filtros()), $usuario->role->perfilDePareja());
    }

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
