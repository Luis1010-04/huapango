<?php

declare(strict_types=1);

namespace App\Exceptions;

use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Error del API con un código estable (docs/API.md §2). RenderizadorDeProblemas lo convierte en
 * application/problem+json. Las excepciones de negocio extienden esta clase y fijan su código.
 * Si el problema es de campos concretos, $errores los nombra con el mismo formato que la validación
 * ("integrantes.0.edad" => [mensajes]) y la respuesta los trae en `errores`.
 *
 * Es una HttpException: Laravel no la registra en el log, porque no es una falla del sistema.
 */
class ProblemaHttp extends HttpException
{
    /**
     * @param  array<string, string>  $headers
     * @param  array<string, list<string>>  $errores
     */
    public function __construct(
        int $estado,
        public readonly string $codigo,
        public readonly string $titulo,
        public readonly string $detalle,
        array $headers = [],
        ?Throwable $previa = null,
        public readonly array $errores = [],
    ) {
        parent::__construct($estado, $detalle, $previa, $headers);
    }
}
