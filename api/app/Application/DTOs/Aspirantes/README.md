# Aspirantes DTOs (`App\Application\DTOs\Aspirantes`)

## Overview
Objetos de transferencia de datos (DTO) inmutables para el flujo de pre-registro e inscripción de aspirantes.

## Interface
- `[AspiranteRegistrationDTO.php:AspiranteRegistrationDTO]` (`final readonly class`)
  - `__construct(string $curp, string $nombre, string $primerApellido, ?string $segundoApellido, string $codigoGenero, ?string $fechaNacimiento, string $telefono, string $correoElectronico, string $codigoPostal, string $idAsentamiento, string $calle, string $numeroExterior, ?string $numeroInterior, string $clavePlantel, int $semestre, ?float $promedioGeneral, string $codigoConvocatoria, array $codigosEjes)`
  - `fromArray(array $data): self`: Construye y normaliza una instancia desde un arreglo asociativo.

## Invariants
- `[AspiranteRegistrationDTO.php:fromArray]`: Normaliza `curp` a mayúsculas (`strtoupper`), nombres y vialidades a mayúsculas multibyte (`mb_strtoupper(..., 'UTF-8')`), y `correoElectronico` a minúsculas (`strtolower`).
- `[AspiranteRegistrationDTO.php:fromArray]`: Aplica valores por defecto cuando no se proveen en `$data`: `codigo_genero = 'M'`, `telefono = '3110000000'`, `id_asentamiento = '00001'`, `calle = 'CONOCIDO'`, `numero_exterior = 'S/N'`, `semestre = 6`, `codigo_convocatoria = 'CONV2027'`, `codigos_ejes = ['MAT']`.

## Side Effects
- `None`

## Verification
- Run: `cd api && php artisan test`
