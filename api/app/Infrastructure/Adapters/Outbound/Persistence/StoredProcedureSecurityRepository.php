<?php

namespace App\Infrastructure\Adapters\Outbound\Persistence;

use App\Application\Ports\Outbound\SecurityRepositoryPort;
use App\Domain\Entities\Security\AuthenticatedPrincipal;
use App\Domain\ValueObjects\UserIdentityKey;
use App\Infrastructure\Adapters\Outbound\Persistence\Concerns\HandlesStoredProcedureCalls;

class StoredProcedureSecurityRepository implements SecurityRepositoryPort
{
    use HandlesStoredProcedureCalls;

    public function findByIdentifier(string $identifier): ?AuthenticatedPrincipal
    {
        $rows = $this->executeReadSp('sp_seguridad_buscar_principal_identificador', [
            trim($identifier),
        ]);

        if (empty($rows)) {
            return null;
        }

        return $this->hydratePrincipal($rows[0]);
    }

    public function findByIdentityKey(UserIdentityKey $identityKey): ?AuthenticatedPrincipal
    {
        $rows = $this->executeReadSp('sp_seguridad_buscar_principal_clave', [
            $identityKey->curp,
        ]);

        if (empty($rows)) {
            return null;
        }

        return $this->hydratePrincipal($rows[0]);
    }

    public function verifyAndFetchPrincipalByGoogleSso(string $email, string $googleSub): ?AuthenticatedPrincipal
    {
        $rows = $this->executeReadSp('sp_seguridad_autenticar_sso_google', [
            strtolower(trim($email)),
            trim($googleSub),
        ]);

        if (empty($rows)) {
            return null;
        }

        return $this->hydratePrincipal($rows[0]);
    }

    public function recordAccessLog(UserIdentityKey $identityKey, string $ipAddress, string $userAgent): void
    {
        // Registro de auditoría si está disponible
    }

    private function hydratePrincipal(object $row): AuthenticatedPrincipal
    {
        $curp = (string) $row->curp;
        $permRows = $this->executeReadSp('sp_seguridad_obtener_permisos_usuario', [$curp]);
        $permissions = [];
        if (!empty($permRows)) {
            if (isset($permRows[0]->permisos_csv)) {
                $permissions = array_values(array_filter(array_map('trim', explode(',', (string) $permRows[0]->permisos_csv))));
            } else {
                $permissions = array_values(array_filter(array_map(fn(object $p) => (string) ($p->permiso ?? $p->codigo_permiso ?? ''), $permRows)));
            }
        }

        return new AuthenticatedPrincipal(
            identityKey: new UserIdentityKey($curp),
            curp: $curp,
            email: (string) $row->correo_acceso,
            fullName: (string) $row->nombre_completo,
            primaryRole: (string) $row->codigo_rol,
            roles: [(string) $row->codigo_rol],
            permissions: $permissions,
            clavePlantel: !empty($row->clave_plantel) ? (string) $row->clave_plantel : null,
            avatarUrl: !empty($row->avatar_url) ? (string) $row->avatar_url : null,
            isActive: (bool) $row->activo
        );
    }
}
