# Security UseCases (`App\Application\UseCases\Security`)

## Overview
Caso de uso de autenticación federada mediante Google Workspace SSO con validación de dominio institucional y estado de cuenta.

## Interface
- `[AuthenticateWithGoogleSsoUseCase.php:AuthenticateWithGoogleSsoUseCase]` (`final class`)
  - `__construct(SecurityRepositoryPort $securityRepository, string $allowedDomain = 'nortenayarit.tecnm.mx')`
  - `execute(string $email, string $googleSubjectId, ?string $hostedDomain = null): AuthenticatedPrincipal`: Valida la identidad de Google y retorna el `AuthenticatedPrincipal` autenticado.

## Invariants
- `[AuthenticateWithGoogleSsoUseCase.php:execute]`: Lanza `UnauthorizedDomainActionException` si el correo limpio (`strtolower(trim($email))`) está vacío.
- `[AuthenticateWithGoogleSsoUseCase.php:execute]`: Exige que el correo termine en `'@' . $this->allowedDomain`, termine en `'tecnm.mx'`, o que `$hostedDomain` contenga `'tecnm.mx'`; en caso contrario lanza `UnauthorizedDomainActionException`.
- `[AuthenticateWithGoogleSsoUseCase.php:execute]`: Lanza `UnauthorizedDomainActionException` si el repositorio no localiza un principal vinculado o si `$principal->isActive` es `false`.

## Side Effects
- `[AuthenticateWithGoogleSsoUseCase.php:execute]`: Invoca `SecurityRepositoryPort::verifyAndFetchPrincipalByGoogleSso($cleanEmail, $googleSubjectId)`.

## Verification
- Run: `cd api && php artisan test`
