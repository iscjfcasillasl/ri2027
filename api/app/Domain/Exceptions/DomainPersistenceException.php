<?php

namespace App\Domain\Exceptions;

use RuntimeException;
use Throwable;

class DomainPersistenceException extends RuntimeException
{
    public function __construct(
        string $message = '',
        public readonly string $alertType = 'error',
        public readonly ?string $sqlStateCode = null,
        public readonly ?int $driverCode = null,
        ?Throwable $previous = null
    ) {
        parent::__construct($message, $driverCode ?? 0, $previous);
    }

    public static function fromBusinessConstraint(string $message): self
    {
        return new self($message, alertType: 'warning', sqlStateCode: '45000', driverCode: 1644);
    }

    public static function fromDuplicateKey(string $keyDescription = 'El registro ya existe en el sistema.'): self
    {
        return new self($keyDescription, alertType: 'warning', driverCode: 1062);
    }

    public static function fromForeignKeyConstraint(string $relationDescription = 'No es posible modificar o eliminar el registro porque tiene datos vinculados.'): self
    {
        return new self($relationDescription, alertType: 'error', driverCode: 1451);
    }
}
