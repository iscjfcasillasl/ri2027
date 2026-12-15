# Security Entities (`App\Domain\Entities\Security`)

## Overview
Entidad de dominio inmutable que representa al usuario (principal) autenticado junto con su identidad natural (`CURP`), roles y permisos efectivos.

## Interface
- `[AuthenticatedPrincipal.php:AuthenticatedPrincipal]` (`final readonly class`)
  - `__construct(UserIdentityKey $identityKey, string $curp, string $email, string $fullName, string $primaryRole, array $roles = [], array $permissions = [], ?string $clavePlantel = null, ?string $avatarUrl = null, bool $isActive = true)`
  - `hasRole(string $role): bool`: Verifica de forma insensible a mayúsculas si el rol coincide con `primaryRole` o pertenece a `roles`.
  - `hasPermission(string $permission): bool`: Verifica si el usuario posee el permiso indicado o es superadministrador.
  - `isSuperAdmin(): bool`: Determina si el principal tiene privilegios totales de administración.

## Invariants
- `[AuthenticatedPrincipal.php:isSuperAdmin]`: Retorna `true` si el principal posee el rol `'SUPER_ADMIN'`, el rol `'ADM'`, o si su CURP es exactamente `'ADMI010101HNNSXX01'`.
- `[AuthenticatedPrincipal.php:hasPermission]`: Concede automáticamente cualquier permiso cuando `isSuperAdmin()` es `true`; en caso contrario compara en minúsculas sin espacios laterales (`strtolower(trim(...))`).

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
