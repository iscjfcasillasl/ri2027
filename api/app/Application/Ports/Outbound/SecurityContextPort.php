<?php

namespace App\Application\Ports\Outbound;

use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\ValueObjects\UserIdentityKey;

interface SecurityContextPort
{
    /**
     * Retorna el Principal autenticado en la sesión actual.
     */
    public function getPrincipal(): ?AuthenticatedPrincipal;

    /**
     * Garantiza que el usuario cuente con el permiso requerido; lanza excepción en caso contrario.
     */
    public function ensureHasPermission(string $permission): void;

    /**
     * Garantiza que el usuario cuente con el rol requerido; lanza excepción en caso contrario.
     */
    public function ensureHasRole(string $role): void;

    /**
     * Retorna la clave compuesta del operador en sesión para trazabilidad en SPs de mutación.
     */
    public function getOperatorIdentityKey(): UserIdentityKey;
}
