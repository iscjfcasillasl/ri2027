# Examenes UseCases (`App\Application\UseCases\Examenes`)

## Overview
Casos de uso de aplicación que orquestan el inicio o sincronización de sesión, el guardado incremental de respuestas y la finalización/calificación de exámenes cronometrados.

## Interface
- `[FinalizarExamenUseCase.php:FinalizarExamenUseCase]` (`final readonly class`)
  - `__construct(ExamenRepositoryPort $examenRepository, ExamenCronometradoService $examenService)`
  - `execute(string $folioExamen, bool $porExpiracion = false): array`: Finaliza el examen y retorna `['folio_examen', 'codigo_estado', 'calificacion_obtenida']`.
- `[GuardarRespuestaExamenUseCase.php:GuardarRespuestaExamenUseCase]` (`final readonly class`)
  - `__construct(ExamenRepositoryPort $examenRepository, ExamenCronometradoService $examenService)`
  - `execute(string $folioExamen, string $claveReactivo, string $letraOpcion, ?int $tiempoSegundos = null): array`: Registra la respuesta del alumno y retorna `['folio_examen', 'clave_reactivo', 'letra_opcion_seleccionada', 'es_correcta']`.
- `[IniciarOSincronizarExamenUseCase.php:IniciarOSincronizarExamenUseCase]` (`final readonly class`)
  - `__construct(ExamenRepositoryPort $examenRepository, ExamenCronometradoService $examenService)`
  - `execute(string $folioExamen): ExamenSesionDTO`: Inicia o recupera la sesión del examen retornando un `ExamenSesionDTO`.

## Invariants
- `[FinalizarExamenUseCase.php:execute]`: Lanza `DomainException` si `trim($folioExamen)` está vacío.
- `[GuardarRespuestaExamenUseCase.php:execute]`: Normaliza `$letraOpcion` a mayúsculas (`strtoupper(trim($letraOpcion))`) y lanza `DomainException` si el folio, la clave del reactivo o la opción están vacíos.
- `[IniciarOSincronizarExamenUseCase.php:execute]`: Lanza `DomainException` si `trim($folioExamen)` está vacío.

## Side Effects
- `[FinalizarExamenUseCase.php:execute]`: Delega la mutación de estado y calificación en `ExamenCronometradoService::finalizarExamen`.
- `[GuardarRespuestaExamenUseCase.php:execute]`: Delega la persistencia de la respuesta en `ExamenCronometradoService::guardarRespuesta`.
- `[IniciarOSincronizarExamenUseCase.php:execute]`: Delega la inicialización o lectura de sesión en `ExamenCronometradoService::iniciarOSincronizarSesion`.

## Verification
- Run: `cd api && php artisan test`
