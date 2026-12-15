# Public Portal Livewire Views (`api/resources/views/livewire/paginas`)

## Overview
Blade templates backing the public-facing Livewire page components (`App\Livewire\Paginas\*`) rendered inside `components.layouts.app` for the Reto Iguana 2027 portal.

## Responsibility
- Render the interactive 6-slide landing carousel (`inicio.blade.php`), call guidelines (`convocatorias.blade.php`), disciplinary categories (`categorias.blade.php`), schedule (`cronograma.blade.php`), awards (`premiacion.blade.php`), validated EMS plantel directory (`planteles.blade.php`), collegiate results (`resultados.blade.php`), QR document verification (`verificar-documento.blade.php`), contact info (`contacto.blade.php`), privacy notice (`privacidad.blade.php`), and terms of use (`terminos.blade.php`).

## Interface
- `inicio.blade.php`: 500px-height Alpine.js 6-slide hero carousel (`slideActual`, `iniciarAutoPlay`) with countdown, infographic modals, STEM tracks, schedule preview, awards, and FAQ `[inicio.blade.php:iniciarAutoPlay]`.
- `categorias.blade.php`: Displays `$convocatoria->tracks` (`TRACKTIC`, `TRACKIGE`, `TRACKIDC`) with disciplinary breakdowns and registration CTA (`route('registro.aspirante')`) `[categorias.blade.php:$convocatoria]`.
- `convocatorias.blade.php`: Official call rules, eligibility checklist, downloadable `.docx` / poster assets, and Alpine.js preview modals (`verPosterModal`, `verBannerModal`) `[convocatorias.blade.php:verPosterModal]`.
- `cronograma.blade.php`: Milestone table iterating `$convocatoria->cronograma` with live status badges (`En Curso`, `Programado`, `Concluido`) `[cronograma.blade.php:$convocatoria]`.
- `planteles.blade.php`: Client-side Alpine.js filterable directory (`@js($plantelesValidados)`, `busqueda`, `subsistemaSeleccionado`) of validated EMS schools with Rule 9 exclusion notice `[planteles.blade.php:plantelesFiltrados]`.
- `premiacion.blade.php`: Displays awards and scholarships (`EST6TO`, `ESTMENOR`, `ESTDOCENTE`, `ESTPLANTEL`) from `$convocatoria->estimulos` `[premiacion.blade.php:$est6to]`.
- `resultados.blade.php`: Public results table (`$resultados`, `$ejes`, `wire:click="cambiarEje"`) gated by `$totalPublicados === 0` reserve notice `[resultados.blade.php:$totalPublicados]`.
- `verificar-documento.blade.php`: Public QR verification card displaying `$documento->folio_documento`, `$documento->nombre_impreso_destinatario`, `$documento->texto_distincion`, and `$documento->sello_digital_hash` when `$encontrado` is true `[verificar-documento.blade.php:$documento]`.
- `contacto.blade.php`: Institutional contact channels (`$convocatoria->correo_contacto`), campus address, and ITNN social media links `[contacto.blade.php:$convocatoria]`.
- `privacidad.blade.php`: ARCO data protection notice detailing CURP identity usage, plantel exclusion, and Bcrypt/Argon2 + MFA security `[privacidad.blade.php:ri-prosa]`.
- `terminos.blade.php`: Academic integrity rules, plantel exclusion policy, subsystem segmentation, and timed exam terms `[terminos.blade.php:ri-prosa]`.

## Key Invariants & Rules
- **Collegiate Publication Reserve**: `resultados.blade.php` displays a locked reserve notice whenever `$totalPublicados === 0` or `$resultados->isEmpty()`, preventing premature score disclosure `[resultados.blade.php:$totalPublicados]`.
- **Fixed Hero Carousel Geometry**: `inicio.blade.php` enforces a strict `500px` height (`h-[500px] min-h-[500px] max-h-[500px]`) across all 6 slides `[inicio.blade.php:slideActual]`.

## Side Effects & I/O
- Triggers SPA navigation via `wire:navigate` to `route('registro.aspirante')` and `route('cronograma')`, and dispatches `wire:click="cambiarEje"` in `resultados.blade.php` `[resultados.blade.php:cambiarEje]`.
