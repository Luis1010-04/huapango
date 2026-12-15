<?php

declare(strict_types=1);

namespace App\Enums;

/**
 * Columnas por las que se ordena el listado de parejas (docs/API.md §4.4). Es la lista blanca del
 * parámetro orden: el SQL sale de aquí, nunca de la petición.
 */
enum OrdenDeParejas: string
{
    case Folio = 'folio';
    case NumeroTarjeta = 'numero_tarjeta';
    case Categoria = 'categoria';
    case Estilo = 'estilo';
    case Municipio = 'municipio';
    case RegistradaAt = 'registrada_at';

    public const POR_DEFECTO = '-registrada_at';

    /**
     * Todos los valores que acepta el parámetro: cada columna, y con - al inicio para descendente.
     *
     * @return list<string>
     */
    public static function parametros(): array
    {
        $columnas = array_column(self::cases(), 'value');

        return [...$columnas, ...array_map(static fn (string $columna): string => "-{$columna}", $columnas)];
    }

    /**
     * Expresión de SQL sobre parejas. La categoría va por edad (Infantil, Juvenil, Adulto), no por letra;
     * estilo y municipio, sin distinguir acentos ni mayúsculas.
     *
     * @return literal-string
     */
    public function sql(): string
    {
        return match ($this) {
            self::Folio => 'parejas.folio',
            self::NumeroTarjeta => '(select tarjetas.numero from tarjetas where tarjetas.id = parejas.tarjeta_id)',
            self::Categoria => '(select categorias.orden from categorias where categorias.id = parejas.categoria_id)',
            self::Estilo => '(select public.normalizar_texto(estilos.nombre::text) from estilos where estilos.id = parejas.estilo_id)',
            self::Municipio => 'parejas.municipio_norm',
            self::RegistradaAt => 'parejas.created_at',
        };
    }
}
