<?php

namespace App\Domain\ValueObjects;

interface CompositeKeyInterface
{
    /**
     * Retorna los componentes de la clave en el orden exacto requerido por el SP.
     *
     * @return array<int, mixed>
     */
    public function toOrderedSpParams(): array;

    /**
     * Retorna los componentes de la clave como arreglo asociativo semántico.
     *
     * @return array<string, mixed>
     */
    public function toAssociativeArray(): array;

    /**
     * Retorna la representación unívoca serializada usando '::' como separador.
     */
    public function toCompositeString(): string;

    /**
     * Compara la igualdad estructural con otra clave compuesta.
     */
    public function equals(CompositeKeyInterface $other): bool;
}
