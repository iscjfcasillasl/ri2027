<?php

namespace App\Application\UseCases\Security;

use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\Exceptions\UnauthorizedDomainActionException;

final class AuthenticateWithGoogleSsoUseCase
{
    public function __construct(
        private readonly SecurityRepositoryPort $securityRepository,
        private readonly string $allowedDomain = 'nortenayarit.tecnm.mx'
    ) {}

    public function execute(string $email, string $googleSubjectId, ?string $hostedDomain = null): AuthenticatedPrincipal
    {
        $cleanEmail = strtolower(trim($email));

        if (empty($cleanEmail)) {
            throw new UnauthorizedDomainActionException('El correo proporcionado por Google no es válido.');
        }

        // Validación de dominio institucional ITNN / TecNM
        $isTecnmDomain = str_ends_with($cleanEmail, '@' . $this->allowedDomain) 
            || str_ends_with($cleanEmail, 'tecnm.mx') 
            || ($hostedDomain && str_contains($hostedDomain, 'tecnm.mx'));

        if (!$isTecnmDomain) {
            throw new UnauthorizedDomainActionException(
                "Acceso restringido: El correo [{$cleanEmail}] no pertenece al dominio oficial @{$this->allowedDomain}."
            );
        }

        $principal = $this->securityRepository->verifyAndFetchPrincipalByGoogleSso($cleanEmail, $googleSubjectId);

        if (!$principal) {
            throw new UnauthorizedDomainActionException(
                'No se localizó una cuenta institucional activa vinculada a esta identidad de Google.'
            );
        }

        if (!$principal->isActive) {
            throw new UnauthorizedDomainActionException(
                'La cuenta institucional vinculada a Google se encuentra inactiva o suspendida.'
            );
        }

        return $principal;
    }
}
