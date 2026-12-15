<?php

namespace App\Domain\Exceptions;

use RuntimeException;
use Throwable;

class UnauthorizedDomainActionException extends RuntimeException
{
    public function __construct(
        string $message = 'No tienes autorización para realizar esta acción en el dominio.',
        int $code = 403,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $code, $previous);
    }
}
