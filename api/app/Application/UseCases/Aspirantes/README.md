# Aspirantes UseCases (`App\Application\UseCases\Aspirantes`)

## Overview
Caso de uso de aplicación que coordina la validación de unicidad, generación de folios compactos, hashing de contraseña y registro atómico de aspirantes en el certamen Reto Iguana.

## Interface
- `[RegisterAspiranteUseCase.php:RegisterAspiranteUseCase]` (`final readonly class`)
  - `__construct(AspiranteRepositoryPort $aspiranteRepository, RegistroParticipanteService $registroParticipanteService)`
  - `execute(AspiranteRegistrationDTO $dto): array`: Registra un aspirante y retorna `['folio', 'folio_participante', 'curp', 'nombre_completo', 'correo']`.

## Invariants
- `[RegisterAspiranteUseCase.php:execute]`: Lanza `DomainException` si `$this->aspiranteRepository->yaInscritoEnConvocatoria($dto->curp, $dto->codigoConvocatoria)` es verdadero.
- `[RegisterAspiranteUseCase.php:execute]`: Lanza `DomainException` si `$this->aspiranteRepository->correoRegistradoPorOtroUsuario($dto->correoElectronico, $dto->curp)` es verdadero.
- `[RegisterAspiranteUseCase.php:execute]`: Genera siempre un hash de contraseña inicial mediante `password_hash(bin2hex(random_bytes(16)), PASSWORD_BCRYPT)` (nunca almacena texto plano).

## Side Effects
- `[RegisterAspiranteUseCase.php:execute]`: Invoca `$this->aspiranteRepository->registrarAspiranteAtomico(...)` para persistir al aspirante, su inscripción, sus ejes y su cuenta de acceso.

## Verification
- Run: `cd api && php artisan test`
