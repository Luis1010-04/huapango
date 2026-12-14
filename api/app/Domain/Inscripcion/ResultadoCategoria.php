<?php

declare(strict_types=1);

namespace App\Domain\Inscripcion;

/**
 * Lo que calcula CalculadoraCategoria para las dos edades de una pareja. Si alguna edad no cae en
 * ninguna categoría del concurso, la pareja se rechaza: no hay categoría ni avisos.
 */
final readonly class ResultadoCategoria
{
    public const RECHAZO_EDAD_FUERA_DE_RANGO = 'edad_fuera_de_rango';

    /**
     * @param  array{0: int, 1: int}  $edades  las dos edades, en el orden recibido
     * @param  array{0: CategoriaPorEdad|null, 1: CategoriaPorEdad|null}  $categoriasDeIntegrantes  la de cada edad (nula si no cae en ninguna)
     * @param  list<int>  $integrantesFueraDeRango  posiciones (0 o 1) de las edades que no caben en ninguna categoría
     * @param  list<Aviso>  $avisos
     * @param  int  $edadMinima  la edad mínima de la menor categoría del concurso
     */
    public function __construct(
        public array $edades,
        public float $promedio,
        public int $diferencia,
        public ?CategoriaPorEdad $categoria,
        public array $categoriasDeIntegrantes,
        public array $integrantesFueraDeRango,
        public ?CategoriaPorEdad $categoriaMesa,
        public array $avisos,
        public int $edadMinima,
    ) {}

    /**
     * El mismo resultado con un aviso más al final (por ejemplo, el de la tarjeta en la previsualización).
     */
    public function conAviso(Aviso $aviso): self
    {
        return new self(
            edades: $this->edades,
            promedio: $this->promedio,
            diferencia: $this->diferencia,
            categoria: $this->categoria,
            categoriasDeIntegrantes: $this->categoriasDeIntegrantes,
            integrantesFueraDeRango: $this->integrantesFueraDeRango,
            categoriaMesa: $this->categoriaMesa,
            avisos: [...$this->avisos, $aviso],
            edadMinima: $this->edadMinima,
        );
    }

    public function rechazada(): bool
    {
        return $this->integrantesFueraDeRango !== [];
    }

    /**
     * Motivo del rechazo, o nulo si la pareja tiene categoría.
     */
    public function motivoRechazo(): ?string
    {
        return $this->rechazada() ? self::RECHAZO_EDAD_FUERA_DE_RANGO : null;
    }

    /**
     * Si la categoría sugerida es la de la mesa; nulo si no hay categoría o no se indicó la mesa.
     */
    public function coincideConMesa(): ?bool
    {
        if ($this->categoria === null || $this->categoriaMesa === null) {
            return null;
        }

        return $this->categoria->clave === $this->categoriaMesa->clave;
    }

    /**
     * Si el integrante (0 o 1) queda fuera del rango de la categoría sugerida (por ejemplo, el de 12
     * años en una pareja Juvenil).
     */
    public function fueraDeCategoria(int $integrante): bool
    {
        return $this->categoria !== null && ! $this->categoria->admite($this->edades[$integrante]);
    }
}
