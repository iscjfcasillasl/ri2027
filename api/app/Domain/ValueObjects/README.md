# Domain ValueObjects (`App\Domain\ValueObjects`)

## Overview
Objetos de valor (Value Objects) para claves naturales compuestas que garantizan la prohibición de claves primarias autoincrementales y estandarizan el orden de parámetros hacia procedimientos almacenados.

## Interface
- `[CompositeKeyInterface.php:CompositeKeyInterface]`
  - `toOrderedSpParams(): array`
  - `toAssociativeArray(): array`
  - `toCompositeString(): string`
  - `equals(CompositeKeyInterface $other): bool`
- `[AbstractCompositeKey.php:AbstractCompositeKey]` (`abstract class implements CompositeKeyInterface`)
  - `toCompositeString(): string`: Une `toOrderedSpParams()` con el separador `'::'`.
  - `equals(CompositeKeyInterface $other): bool`: Verifica igualdad de clase exacta y representación `toCompositeString()`.
  - `__toString(): string`: Alias de `toCompositeString()`.
- `[PlantelIdentityKey.php:PlantelIdentityKey]` (`final class extends AbstractCompositeKey`)
  - `__construct(string $clavePlantel, string $tenantKey = 'ITNN')`
  - `toOrderedSpParams(): array`: Retorna `[$this->tenantKey, $this->clavePlantel]`.
  - `toAssociativeArray(): array`: Retorna `['tenantKey' => ..., 'clavePlantel' => ...]`.
- `[UserIdentityKey.php:UserIdentityKey]` (`final class extends AbstractCompositeKey`)
  - `__construct(string $curp, string $tenantKey = 'ITNN')`
  - `toOrderedSpParams(): array`: Retorna `[$this->tenantKey, $this->curp]`.
  - `toAssociativeArray(): array`: Retorna `['tenantKey' => ..., 'curp' => ...]`.

## Invariants
- `[AbstractCompositeKey.php:toCompositeString]`: Serializa siempre los componentes en el orden de `toOrderedSpParams()` separados por `'::'`.
- `[AbstractCompositeKey.php:equals]`: Retorna `false` si las instancias no pertenecen exactamente a la misma clase (`get_class($this) !== get_class($other)`).
- `[PlantelIdentityKey.php:__construct]`, `[UserIdentityKey.php:__construct]`: El código de tenant por defecto es `'ITNN'`.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
