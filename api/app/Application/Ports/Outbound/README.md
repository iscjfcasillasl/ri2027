# Outbound Ports (`App\Application\Ports\Outbound`)

## Overview
Puertos de salida (interfaces) de la arquitectura hexagonal que definen los contratos de persistencia, consulta de catálogos y contexto de seguridad requeridos por la capa de aplicación.

## Interface
- `[AspiranteRepositoryPort.php:AspiranteRepositoryPort]`
  - `yaInscritoEnConvocatoria(string $curp, string $codigoConvocatoria): bool`
  - `correoRegistradoPorOtroUsuario(string $correo, string $curp): bool`
  - `registrarAspiranteAtomico(AspiranteRegistrationDTO $dto, string $folioInscripcion, string $folioParticipante, string $hashContrasena): array`
- `[CatalogRepositoryPort.php:CatalogRepositoryPort]`
  - `getByView(string $viewName): array`
- `[ExamenRepositoryPort.php:ExamenRepositoryPort]`
  - `obtenerExamenPorFolio(string $folioExamen): ?object`
  - `iniciarExamenSp(string $folioExamen): ?object`
  - `guardarRespuestaSp(string $folioExamen, string $claveReactivo, string $letraOpcion, bool $esCorrecta, ?int $tiempoSegundos): void`
  - `finalizarExamenSp(string $folioExamen, string $nuevoEstado, float $calificacion): ?object`
  - `bloquearExamenParaFinalizacion(string $folioExamen): ?object`
  - `verificarYPublicarPorComite(string $folioExamen, string $curpEvaluador): ?object`
- `[PlantelRepositoryPort.php:PlantelRepositoryPort]`
  - `searchPaginatedFromView(PlantelFilterCriteriaDTO $criteria): PaginatedResult`
  - `findByClave(string $clavePlantel): ?PlantelDetailViewReadModel`
- `[SecurityContextPort.php:SecurityContextPort]`
  - `getPrincipal(): ?AuthenticatedPrincipal`
  - `ensureHasPermission(string $permission): void`
  - `ensureHasRole(string $role): void`
  - `getOperatorIdentityKey(): UserIdentityKey`
- `[SecurityRepositoryPort.php:SecurityRepositoryPort]`
  - `findByIdentifier(string $identifier): ?AuthenticatedPrincipal`
  - `findByIdentityKey(UserIdentityKey $identityKey): ?AuthenticatedPrincipal`
  - `verifyAndFetchPrincipalByGoogleSso(string $email, string $googleSub): ?AuthenticatedPrincipal`
  - `recordAccessLog(UserIdentityKey $identityKey, string $ipAddress, string $userAgent): void`

## Invariants
- `[AspiranteRepositoryPort.php:registrarAspiranteAtomico]`: Debe retornar un arreglo con las llaves `folio_inscripcion`, `folio_participante` y `hash_contrasena`.
- `[SecurityContextPort.php:ensureHasPermission]`, `[SecurityContextPort.php:ensureHasRole]`: Deben validar la autorización del principal activo y lanzar una excepción de dominio si no se cumple.

## Side Effects
- `None` (Interfaces puras; los efectos secundarios residen en los adaptadores de infraestructura que las implementan).

## Verification
- Run: `cd api && php artisan test`
