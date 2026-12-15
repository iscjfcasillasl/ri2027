<?php

namespace App\Application\Ports\Outbound;

use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\ValueObjects\UserIdentityKey;

interface SecurityRepositoryPort
{
    /**
     * Busca y construye el Principal a partir de su identificador (CURP o Correo).
     */
    public function findByIdentifier(string $identifier): ?AuthenticatedPrincipal;

    /**
     * Busca y construye el Principal a partir de su clave de identidad compuesta.
     */
    public function findByIdentityKey(UserIdentityKey $identityKey): ?AuthenticatedPrincipal;

    /**
     * Valida y construye el Principal federado vía Google Workspace SSO.
     */
    public function verifyAndFetchPrincipalByGoogleSso(string $email, string $googleSub): ?AuthenticatedPrincipal;

    /**
     * Registra la bitácora de acceso y actualiza último ingreso del usuario.
     */
    public function recordAccessLog(UserIdentityKey $identityKey, string $ipAddress, string $userAgent): void;
}
