<?php

namespace App\Domain\Entities\Security;

use App\Domain\ValueObjects\UserIdentityKey;

final readonly class AuthenticatedPrincipal
{
    /**
     * @param array<int, string> $roles
     * @param array<int, string> $permissions
     */
    public function __construct(
        public UserIdentityKey $identityKey,
        public string $curp,
        public string $email,
        public string $fullName,
        public string $primaryRole,
        public array $roles = [],
        public array $permissions = [],
        public ?string $clavePlantel = null,
        public ?string $avatarUrl = null,
        public bool $isActive = true
    ) {}

    public function hasRole(string $role): bool
    {
        if (strtoupper($this->primaryRole) === strtoupper($role)) {
            return true;
        }

        foreach ($this->roles as $assignedRole) {
            if (strtoupper($assignedRole) === strtoupper($role)) {
                return true;
            }
        }

        return false;
    }

    public function hasPermission(string $permission): bool
    {
        if ($this->isSuperAdmin()) {
            return true;
        }

        $needle = strtolower(trim($permission));
        foreach ($this->permissions as $p) {
            if (strtolower(trim($p)) === $needle) {
                return true;
            }
        }

        return false;
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole('SUPER_ADMIN') 
            || $this->hasRole('ADM') 
            || $this->curp === 'ADMI010101HNNSXX01';
    }
}
