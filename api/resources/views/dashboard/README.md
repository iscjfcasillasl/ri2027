# Dashboard Views (`api/resources/views/dashboard`)

## Overview
Primary role-adaptive dashboard views, synchronous exam runner interface, and official digital certificate/recognition verification templates for the Reto Iguana ITNN platform.

## Responsibility
- Render the unified administrative, coordinator, evaluator, and student SPA shell (`admin.blade.php`) extending `layouts.dashboard` `[admin.blade.php:sec-dashboard]`.
- Provide dedicated views for academic evaluators (`evaluador.blade.php`) and live student exam execution (`examen.blade.php`) `[evaluador.blade.php:modalRechazo]`, `[examen.blade.php:timer]`.
- Render interactive HTML and DomPDF-printable recognition certificates with QR verification and SHA-256 digital seals (`reconocimiento.blade.php`, `reconocimiento_pdf.blade.php`, `verificar_reconocimiento.blade.php`) `[reconocimiento.blade.php:cert-frame]`, `[reconocimiento_pdf.blade.php:page]`, `[verificar_reconocimiento.blade.php:badge-valid]`.

## Interface
- `admin.blade.php`: Unified dashboard view extending `layouts.dashboard`, mounting `dashboard.modulos.seccion_dashboard`, `#contenedorModulosDinamicos`, and action modals (`#modalUser`, `#modalValidarInscripcion`, `#modalEditarAlumnoInscrito`), plus `js/dashboard-admin.js` `[admin.blade.php:contenedorModulosDinamicos]`.
- `evaluador.blade.php`: Peer-review interface for accrediting or rejecting submitted exam items (`#modalRechazo`) `[evaluador.blade.php:modalRechazo]`.
- `examen.blade.php`: Timed exam runner with question navigation (`#qNav`), anti-tab-switch proctoring warnings, and AJAX answer submission `[examen.blade.php:timer]`.
- `reconocimiento.blade.php`: Web view of a participant's official recognition with print support and QR code `[reconocimiento.blade.php:cert-frame]`.
- `reconocimiento_pdf.blade.php`: Print-optimized HTML template rendered by DomPDF for official landscape PDF certificates `[reconocimiento_pdf.blade.php:cert-outer]`.
- `verificar_reconocimiento.blade.php`: Public verification page confirming the authenticity of a certificate `$folio` and `$hash` `[verificar_reconocimiento.blade.php:badge-valid]`.
- Subdirectory [`./modulos/README.md`](./modulos/README.md): Asynchronous SPA module partials dispatched by `modulo_dinamico.blade.php`.
- Subdirectory [`./perfil_institucional/README.md`](./perfil_institucional/README.md): Institutional identity, logo, and palette configuration form.

## Key Invariants & Rules
- **Single Unified Entrypoint**: `admin.blade.php` adapts its quick actions, KPI visibility, and dynamic module loading based on the authenticated user's RBAC role (`$user->codigo_rol`) `[admin.blade.php:sec-dashboard]`.
- **Cryptographic Certificate Integrity**: Recognition views require a valid folio and SHA-256 verification hash linked to `url('/verificar/' . $folio)` `[reconocimiento.blade.php:qr-box]`, `[verificar_reconocimiento.blade.php:hash-box]`.

## Side Effects & I/O
- `admin.blade.php` loads `/js/dashboard-admin.js` with `filemtime` cache busting and injects `window.DASHBOARD_BOOT` containing API endpoints and role context `[admin.blade.php:DASHBOARD_BOOT]`.
- `examen.blade.php` polls the countdown timer, listens for `visibilitychange` events, and posts answers to `/api/examen/*` endpoints `[examen.blade.php:timer]`.
