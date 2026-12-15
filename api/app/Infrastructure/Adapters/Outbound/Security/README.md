# Outbound Security Adapters (`App\Infrastructure\Adapters\Outbound\Security`)

## Overview
Adaptadores de salida de seguridad que conectan el sistema de autenticación de sesiones de Laravel (`Auth`, `Authenticatable`, `UserProvider`) con las entidades y puertos del dominio (`AuthenticatedPrincipal`, `SecurityContextPort`, `SecurityRepositoryPort`).

## Interface
- `[LaravelSecurityContext.php:LaravelSecurityContext]` (`class implements SecurityContextPort`)
  - `__construct(SecurityRepositoryPort $securityRepository)`
  - `getPrincipal(): ?AuthenticatedPrincipal`
  - `ensureHasPermission(string $permission): void`
  - `ensureHasRole(string $role): void`
  - `getOperatorIdentityKey(): UserIdentityKey`
- `[LaravelSessionUserAdapter.php:LaravelSessionUserAdapter]` (`class implements Authenticatable`)
  - `__construct(AuthenticatedPrincipal $principal)`
  - `getPrincipal(): AuthenticatedPrincipal`
  - `getAuthIdentifierName(): string`, `getAuthIdentifier(): mixed`, `getAuthPasswordName(): string`, `getAuthPassword(): string`, `getRememberToken(): ?string`, `setRememberToken($value): void`, `getRememberTokenName(): string`
  - `hasPermission(string $permission): bool`, `hasRole(string $role): bool`
  - `__get(string $name): mixed`, `__isset(string $name): bool`
- `[StoredProcedureUserProvider.php:StoredProcedureUserProvider]` (`class implements UserProvider`)
  - `__construct(SecurityRepositoryPort $securityRepository)`
  - `retrieveById($identifier): ?Authenticatable`
  - `retrieveByToken($identifier, $token): ?Authenticatable`
  - `updateRememberToken(Authenticatable $user, $token): void`
  - `retrieveByCredentials(array $credentials): ?Authenticatable`
  - `validateCredentials(Authenticatable $user, array $credentials): bool`
  - `rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void`

## Invariants
- `[LaravelSessionUserAdapter.php:getAuthIdentifierName]`: La clave natural de autenticación de sesión es siempre `'curp'`.
- `[LaravelSessionUserAdapter.php:getAuthPassword]`: Retorna siempre cadena vacía `''` para no exponer hashes de contraseña en el adaptador de sesión.
- `[LaravelSecurityContext.php:ensureHasPermission]`, `[LaravelSecurityContext.php:ensureHasRole]`: Lanzan `UnauthorizedDomainActionException` si no existe sesión activa o si el principal carece del permiso/rol requerido.
- `[LaravelSecurityContext.php:getOperatorIdentityKey]`: Si no hay principal autenticado en sesión, retorna `new UserIdentityKey('SISTEMA')`.
- `[StoredProcedureUserProvider.php:validateCredentials]`: Verifica la contraseña en texto plano contra `contrasena_hash` usando `Hash::check($plainPassword, $storedHash)`.

## Side Effects
- `[LaravelSecurityContext.php:getPrincipal]`: Lee la sesión activa mediante `Auth::user()` y, si el usuario no es instancia de `LaravelSessionUserAdapter`, consulta `SecurityRepositoryPort::findByIdentifier`.
- `[StoredProcedureUserProvider.php:validateCredentials]`: Ejecuta `CALL sp_buscar_usuario_por_identificador(?)` en la base de datos para recuperar el hash de contraseña almacenado.

## Verification
- Run: `cd api && php artisan test`
