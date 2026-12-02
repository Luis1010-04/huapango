<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Módulos del sistema (docs/SRS.md §4), en el orden de las filas de la matriz de permisos (§7).
 * El valor forma el nombre del permiso (inscripciones.crear); clave() es la del SRS (M03).
 */
enum Modulo: string
{
    case Configuracion = 'configuracion';
    case Usuarios = 'usuarios';
    case Inscripciones = 'inscripciones';
    case CajaPago = 'caja';
    case ArmadoBloques = 'bloques';
    case ControlEscena = 'escena';
    case PanelJurado = 'panel_jurado';
    case PantallaMc = 'pantalla_mc';
    case CapturaPapel = 'captura_papel';
    case Auditoria = 'auditoria';
    case CalculoRanking = 'ranking';
    case ReunionEvaluacion = 'reunion_evaluacion';
    case Premiacion = 'premiacion';
    case RespaldoBitacora = 'respaldo_bitacora';
    case PantallaPublica = 'pantalla_publica';
    case Certificados = 'certificados';
    case Reportes = 'reportes';

    /**
     * Clave del módulo en el SRS.
     */
    public function clave(): string
    {
        return match ($this) {
            self::Configuracion => 'M01',
            self::Usuarios => 'M02',
            self::Inscripciones => 'M03',
            self::CajaPago => 'M16',
            self::ArmadoBloques => 'M04',
            self::ControlEscena => 'M05',
            self::PanelJurado => 'M06',
            self::PantallaMc => 'M07',
            self::CapturaPapel => 'M08',
            self::Auditoria => 'M09',
            self::CalculoRanking => 'M10',
            self::ReunionEvaluacion => 'M11',
            self::Premiacion => 'M12',
            self::RespaldoBitacora => 'M13',
            self::PantallaPublica => 'M14',
            self::Certificados => 'M15',
            self::Reportes => 'M17',
        };
    }
}
