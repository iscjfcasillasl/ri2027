<?php

namespace App\Application\DTOs;

interface ReadModelInterface
{
    /**
     * Hidrata el modelo de lectura a partir de una fila estándar (stdClass) de BD o Vista.
     */
    public static function fromDatabaseRow(object $row): self;
}
