<?php

declare(strict_types=1);

namespace App\Http\Controllers\Acceso;

use App\Actions\Acceso\CerrarSesion;
use App\Actions\Acceso\IniciarSesion;
use App\Http\Controllers\Controller;
use App\Http\Requests\Acceso\LoginRequest;
use App\Http\Resources\SesionResource;
use App\Http\Resources\UsuarioActualResource;
use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Laravel\Sanctum\Contracts\HasAbilities;
use Laravel\Sanctum\PersonalAccessToken;
use OpenApi\Attributes as OA;

/**
 * Acceso con usuario + PIN (docs/API.md §3). Login, logout y me no exigen ningún permiso de la tabla
 * central: login es público (con límite de peticiones) y los otros dos solo piden un token válido.
 */
final class AuthController extends Controller
{
    #[OA\Post(
        path: '/api/v1/auth/login',
        operationId: 'authLogin',
        description: 'Público, con límite de peticiones por IP. Devuelve un token por dispositivo (caduca a las 12 horas) '
            .'con las habilidades del rol; vuelve a entrar con el mismo device_name y el token anterior de ese '
            .'dispositivo deja de servir. Tras varios intentos fallidos seguidos, el acceso se bloquea unos minutos (429). '
            .'Usuario inexistente, inactivo o PIN incorrecto reciben la misma respuesta.',
        summary: 'Iniciar sesión con usuario y PIN',
        requestBody: new OA\RequestBody(required: true, content: new OA\JsonContent(
            required: ['username', 'pin', 'device_name'],
            properties: [
                new OA\Property(property: 'username', type: 'string', maxLength: 50, example: 'cap-infantil'),
                new OA\Property(property: 'pin', description: 'Texto de 6 dígitos (puede empezar con 0).', type: 'string', pattern: '^\d{6}$', example: '012345'),
                new OA\Property(property: 'device_name', description: 'Nombre del dispositivo; identifica su token. Letras sin acentos, números, espacios, punto, guion y guion bajo.', type: 'string', maxLength: 100, pattern: '^[A-Za-z0-9 ._-]{1,100}$', example: 'tableta-mesa-infantil'),
            ],
        )),
        tags: ['Acceso'],
        responses: [
            new OA\Response(
                response: 200,
                description: 'Sesión iniciada. Como todas las respuestas del login, con Cache-Control: no-store.',
                headers: [new OA\Header(header: 'Cache-Control', description: 'no-store: la respuesta trae el token.', schema: new OA\Schema(type: 'string', example: 'no-store, private'))],
                content: new OA\JsonContent(
                    properties: [new OA\Property(property: 'data', ref: '#/components/schemas/Sesion')],
                ),
            ),
            new OA\Response(response: 401, description: 'Usuario o PIN incorrectos (también usuario inexistente o inactivo).', headers: [
                new OA\Header(header: 'WWW-Authenticate', description: 'Siempre "Bearer".', schema: new OA\Schema(type: 'string', example: 'Bearer')),
            ], content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'Credenciales inválidas', 'status' => 401, 'detail' => 'Usuario o PIN incorrectos.', 'codigo' => 'credenciales_invalidas'],
            )),
            new OA\Response(response: 422, description: 'Datos con formato inválido (no cuenta como intento fallido).', content: new OA\MediaType(
                mediaType: 'application/problem+json',
                schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                example: ['type' => 'about:blank', 'title' => 'Datos inválidos', 'status' => 422, 'detail' => 'Revisa los datos enviados.', 'codigo' => 'validacion', 'errores' => ['pin' => ['El PIN debe tener exactamente 6 dígitos.']]],
            )),
            new OA\Response(
                response: 429,
                description: 'acceso_bloqueado: demasiados intentos fallidos seguidos. demasiadas_peticiones: límite por IP.',
                headers: [new OA\Header(header: 'Retry-After', description: 'Segundos que hay que esperar.', schema: new OA\Schema(type: 'integer'))],
                content: new OA\MediaType(
                    mediaType: 'application/problem+json',
                    schema: new OA\Schema(ref: '#/components/schemas/Problema'),
                    example: ['type' => 'about:blank', 'title' => 'Acceso bloqueado', 'status' => 429, 'detail' => 'Demasiados intentos fallidos. Intenta de nuevo en 15 minutos.', 'codigo' => 'acceso_bloqueado'],
                ),
            ),
        ],
    )]
    public function login(LoginRequest $request, IniciarSesion $iniciarSesion): SesionResource
    {
        $sesion = $iniciarSesion->handle($request->username(), $request->pin(), $request->dispositivo(), $request->ip());
        $sesion->usuario->loadMissing('mesa.categoria');

        return new SesionResource($sesion);
    }

    #[OA\Post(
        path: '/api/v1/auth/logout',
        operationId: 'authLogout',
        description: 'Cualquier rol con un token válido. Revoca solo el token de este dispositivo; los de otros dispositivos siguen sirviendo.',
        summary: 'Cerrar la sesión de este dispositivo',
        security: [['sanctum' => []]],
        tags: ['Acceso'],
        responses: [
            new OA\Response(response: 204, description: 'Sesión cerrada'),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function logout(Request $request, CerrarSesion $cerrarSesion): Response
    {
        $usuario = $this->usuarioAutenticado($request);
        /** @var HasAbilities|null $token Nulo si el usuario no se autenticó con un token. */
        $token = $usuario->currentAccessToken();

        if (! $token instanceof PersonalAccessToken) {
            throw new AuthenticationException;
        }

        $cerrarSesion->handle($usuario, $token, $request->ip());

        return response()->noContent();
    }

    #[OA\Get(
        path: '/api/v1/auth/me',
        operationId: 'authMe',
        description: 'Cualquier rol con un token válido. Usuario, rol, mesa (solo el capturador) y habilidades del token.',
        summary: 'Usuario y sesión actuales',
        security: [['sanctum' => []]],
        tags: ['Acceso'],
        responses: [
            new OA\Response(response: 200, description: 'Usuario autenticado', content: new OA\JsonContent(
                properties: [new OA\Property(property: 'data', ref: '#/components/schemas/UsuarioActual')],
            )),
            new OA\Response(ref: '#/components/responses/NoAutenticado', response: 401),
            new OA\Response(ref: '#/components/responses/DemasiadasPeticiones', response: 429),
        ],
    )]
    public function me(Request $request): UsuarioActualResource
    {
        $usuario = $this->usuarioAutenticado($request);
        $usuario->loadMissing('mesa.categoria');

        return new UsuarioActualResource($usuario);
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
