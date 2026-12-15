# Export Views (`api/resources/views/exports`)

## Overview
Print-formatted HTML/PDF export templates for official institutional rosters and reports.

## Responsibility
- Render letter-sized printable rosters with TecNM/ITNN/Reto Iguana letterheads, plantel metadata, student tables, and signature blocks for EMS directors.

## Interface
- `pre_registros_oficial_pdf.blade.php`: Official pre-registration roster (`Cédula Oficial de Alumnos Pre-Registrados`) accepting `$plantel` and `$inscripciones`, with print toolbar (`window.print()`) and Excel download link (`route('exportar.pre_registros.excel')`) `[pre_registros_oficial_pdf.blade.php:$inscripciones]`.

## Key Invariants & Rules
- **Print Media Isolation**: Interactive controls (`.no-print`) are hidden under `@media print`, forcing a clean white background and `11pt` typography for PDF generation or physical printing `[pre_registros_oficial_pdf.blade.php:no-print]`.

## Side Effects & I/O
- Links to `route('exportar.pre_registros.excel')` and invokes `window.print()` / `window.close()` in browser contexts `[pre_registros_oficial_pdf.blade.php:exportar.pre_registros.excel]`.
