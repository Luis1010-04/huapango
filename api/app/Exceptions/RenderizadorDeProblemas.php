<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Convierte cualquier error del API en application/problem+json (RFC 9457) con `type`, `title`,
 * `status`, `detail` y un `codigo` estable (docs/API.md §2); los de validación traen `errores`
 * por campo. Lo usa bootstrap/app.php para toda ruta bajo /api.
 *
 * Laravel ya convirtió las excepciones conocidas: AuthorizationException llega como 403,
 * ModelNotFoundException como 404 y el límite de peticiones como 429 (con Retry-After).
 * Un 500 nunca muestra detalles internos, salvo con APP_DEBUG=true (el perfil evento lo apaga).
 */
final class RenderizadorDeProblemas
{
    public const TIPO_DE_CONTENIDO = 'application/problem+json';

    /**
     * Código, título y detalle por estado HTTP.
     *
     * @var array<int, array{0: string, 1: string, 2: string}>
     */
    private const POR_ESTADO = [
        400 => ['peticion_invalida', 'Petición inválida', 'La petición no se pudo interpretar.'],
        401 => ['no_autenticado', 'No autenticado', 'Inicia sesión para continuar.'],
        403 => ['sin_permiso', 'Sin permiso', 'No tienes permiso para realizar esta acción.'],
        404 => ['no_encontrado', 'No encontrado', 'El recurso solicitado no existe.'],
        405 => ['metodo_no_permitido', 'Método no permitido', 'La ruta no acepta este método.'],
        409 => ['conflicto', 'Conflicto', 'El estado actual no permite la acción.'],
        413 => ['contenido_demasiado_grande', 'Contenido demasiado grande', 'La petición excede el tamaño permitido.'],
        415 => ['tipo_no_soportado', 'Tipo de contenido no soportado', 'Envía los datos como JSON.'],
        422 => ['validacion', 'Datos inválidos', 'Revisa los datos enviados.'],
        429 => ['demasiadas_peticiones', 'Demasiadas peticiones', 'Espera un momento antes de volver a intentarlo.'],
        503 => ['servicio_no_disponible', 'Servicio no disponible', 'El sistema está en mantenimiento. Intenta más tarde.'],
    ];

    private const OTRO_4XX = ['peticion_rechazada', 'Petición rechazada', 'El servidor rechazó la petición.'];

    private const OTRO_5XX = ['error_interno', 'Error interno', 'Ocurrió un error inesperado. Intenta de nuevo.'];

    public function render(Throwable $e): JsonResponse
    {
        $problema = $this->problemaDe($e);

        $cuerpo = [
            'type' => 'about:blank',
            'title' => $problema->titulo,
            'status' => $problema->getStatusCode(),
            'detail' => $problema->detalle,
            'codigo' => $problema->codigo,
        ];

        // Errores por campo: los de la validación, o los de un problema propio que nombra campos
        // (por ejemplo, edad_fuera_de_rango con la edad de cada integrante que falla).
        if ($e instanceof ValidationException) {
            $cuerpo['errores'] = $e->errors();
        } elseif ($problema->errores !== []) {
            $cuerpo['errores'] = $problema->errores;
        }

        if ($problema->getStatusCode() >= 500 && config('app.debug') === true) {
            $cuerpo['depuracion'] = ['excepcion' => $e::class, 'mensaje' => $e->getMessage()];
        }

        // Todo 401 dice cómo autenticarse (RFC 9110 §15.5.2): con un token Bearer.
        $desafio = $problema->getStatusCode() === 401 ? ['WWW-Authenticate' => 'Bearer'] : [];

        return new JsonResponse(
            $cuerpo,
            $problema->getStatusCode(),
            ['Content-Type' => self::TIPO_DE_CONTENIDO] + $desafio + $problema->getHeaders(),
        );
    }

    private function problemaDe(Throwable $e): ProblemaHttp
    {
        return match (true) {
            $e instanceof ProblemaHttp => $e,
            $e instanceof AuthenticationException => $this->porEstado(401),
            $e instanceof ValidationException => $this->porEstado($e->status),
            // El límite de peticiones (429) trae Retry-After en sus encabezados: se conservan.
            $e instanceof HttpExceptionInterface => $this->porEstado($e->getStatusCode(), $e->getHeaders()),
            default => $this->porEstado(500),
        };
    }

    /**
     * @param  array<array-key, mixed>  $headers
     */
    private function porEstado(int $estado, array $headers = []): ProblemaHttp
    {
        [$codigo, $titulo, $detalle] = self::POR_ESTADO[$estado] ?? ($estado >= 500 ? self::OTRO_5XX : self::OTRO_4XX);

        /** @var array<string, string> $headers */
        return new ProblemaHttp($estado, $codigo, $titulo, $detalle, $headers);
    }
}
