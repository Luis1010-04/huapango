<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Estados de la inscripción de una pareja (docs/DATABASE.md §5).
 */
enum EstadoInscripcion: string
{
    case Preregistrada = 'preregistrada';
    case Registrada = 'registrada';
    case DocumentosVerificados = 'documentos_verificados';
    case HojaImpresa = 'hoja_impresa';
    case Confirmada = 'confirmada';
    case Pagada = 'pagada';
}
