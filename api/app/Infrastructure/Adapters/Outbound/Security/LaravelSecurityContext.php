<?php

namespace App\Infrastructure\Adapters\Outbound\Security;

use App\Application\Ports\Outbound\SecurityContextPort;
use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\Exceptions\UnauthorizedDomainActionException;
use App\Domain\ValueObjects\UserIdentityKey;
use Illuminate\Support\Facades\Auth;

class LaravelSecurityContext implements SecurityContextPort
{
    public function __construct(
        protected SecurityRepositoryPort $securityRepository
    ) {}

    public function getPrincipal(): ?AuthenticatedPrincipal
    {
        $user = Auth::user();

        if ($user instanceof LaravelSessionUserAdapter) {
            return $user->getPrincipal();
        }

        if ($user && isset($user->curp)) {
            return $this->securityRepository->findByIdentifier((string) $user->curp);
        }

        return null;
    }

    public function ensureHasPermission(string $permission): void
    {
        $principal = $this->getPrincipal();

        if (!$principal) {
            throw new UnauthorizedDomainActionException('Debes iniciar sesión para realizar esta acción.');
        }

        if (!$principal->hasPermission($permission)) {
            throw new UnauthorizedDomainActionException(
                "No tienes el permiso [{$permission}] para realizar esta operación."
            );
        }
    }

    public function ensureHasRole(string $role): void
    {
        $principal = $this->getPrincipal();

        if (!$principal) {
            throw new UnauthorizedDomainActionException('Debes iniciar sesión para realizar esta acción.');
        }

        if (!$principal->hasRole($role)) {
            throw new UnauthorizedDomainActionException(
                "Esta operación requiere el rol institucional [{$role}]."
            );
        }
    }

    public function getOperatorIdentityKey(): UserIdentityKey
    {
        $principal = $this->getPrincipal();

        return $principal?->identityKey ?? new UserIdentityKey('SISTEMA');
    }
}
