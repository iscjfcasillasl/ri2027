# Livewire Component Views (`api/resources/views/livewire`)

## Overview
Blade templates for core interactive Livewire workflows in the Reto Iguana ITNN platform, including account activation with MFA enrollment, student pre-registration, psychometric/vocational assessment (RIASEC + optional IQ), and the synchronous timed exam room.

## Responsibility
- Render multi-step reactive forms and real-time assessment interfaces bound to `App\Livewire\*` components.
- Organize specialized Livewire view namespaces for public portal pages (`paginas`), EMS plantel directories (`planteles`), and workspace inspection (`workspace`).

## Interface
- `activar-cuenta.blade.php`: Account activation and 2FA/MFA setup view (`wire:submit="activarCuenta"`, `contrasena`, `codigo_totp`, `$codigo_recuperacion`) (`App\Livewire\ActivarCuenta`) `[activar-cuenta.blade.php:activarCuenta]`.
- `evaluacion-psicometrica-aspirante.blade.php`: 3-step psychometric evaluation runner (`$paso_actual`: `VOCACIONAL` -> `INVITACION_IQ`/`IQ_TEST` -> `RESULTADOS`) binding `seleccionarRespuestaVocacional`, `guardarVocacional`, `aceptarTestIQ`, `omitirTestIQ`, and `finalizarTestIQ` (`App\Livewire\EvaluacionPsicometricaAspirante`) `[evaluacion-psicometrica-aspirante.blade.php:$paso_actual]`.
- `registro-aspirante.blade.php`: Student pre-registration wizard with CURP lookup, SEPOMEX postal code resolution, EMS plantel autocomplete/manual entry, multi-category track selection, and receipt summary (`$resumen_registro`) (`App\Livewire\RegistroAspirante`) `[registro-aspirante.blade.php:$resumen_registro]`.
- `sala-examen.blade.php`: Synchronous exam room polling `wire:poll.30s="sincronizarEstado"` with Alpine.js countdown `temporizadorExamen`, KaTeX math rendering, instant answer saving, and collegiate confidentiality gate (`$resultados_publicados`) (`App\Livewire\SalaExamen`) `[sala-examen.blade.php:sincronizarEstado]`.
- Subdirectory [`./paginas/README.md`](./paginas/README.md): Public portal Livewire page templates (`inicio`, `convocatorias`, `categorias`, `cronograma`, `planteles`, `premiacion`, `resultados`, `verificar-documento`, `contacto`, `privacidad`, `terminos`).
- Subdirectory [`./planteles/README.md`](./planteles/README.md): Reactive EMS plantel directory table hydrated from read models (`plantel-directory.blade.php`).
- Subdirectory [`./workspace/README.md`](./workspace/README.md): Read-only workspace file explorer and snapshot diff templates (`explorador-workspace.blade.php`).

## Key Invariants & Rules
- **Password Policy on Activation**: `activar-cuenta.blade.php` enforces an 8-to-14 character password constraint (`maxlength="14"`) alongside mandatory TOTP verification before issuing `$codigo_recuperacion` `[activar-cuenta.blade.php:activar_contrasena]`.
- **Optional IQ Assessment**: In `evaluacion-psicometrica-aspirante.blade.php`, the logical IQ test step (`INVITACION_IQ`) is explicitly optional and does not block olympiad enrollment `[evaluacion-psicometrica-aspirante.blade.php:INVITACION_IQ]`.
- **Server-Synchronized Exam Timer & Confidentiality**: `sala-examen.blade.php` syncs remaining seconds via `wire:poll.30s="sincronizarEstado"` and withholds final scores until `$resultados_publicados` is true `[sala-examen.blade.php:temporizadorExamen]`, `[sala-examen.blade.php:$resultados_publicados]`.

## Side Effects & I/O
- Dispatches Livewire actions (`activarCuenta`, `guardarVocacional`, `sincronizarEstado`, etc.) and polls `/livewire/update` every 30 seconds during active exams `[sala-examen.blade.php:sincronizarEstado]`.
