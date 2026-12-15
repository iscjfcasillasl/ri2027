# Admin Filament Resources

## Overview
Defines the Filament `Resource` classes for the Admin panel (`App\Filament\Admin\Resources`), governing official olympiad calls (`ConvocatoriaResource`), foliated certificates (`DocumentoExpedidoResource`), campus evaluator teachers (`EvaluadorPlantelResource`), institutional identity (`IdentidadInstitucionalResource`), campus configurations and authority designations (`PlantelConfiguracionResource`), diploma templates (`PlantillaReconocimientoResource`), immutable pre-registrations (`PreregistroResource`), critical exam item auditing (`ReactivoAuditoriaResource`), and student pre-registration tracking (`SeguimientoPreRegistroResource`).

## Interface
- `[ConvocatoriaResource.php:ConvocatoriaResource]` — Resource for `App\Models\Convocatoria` (`[ConvocatoriaResource.php:form]`, `[ConvocatoriaResource.php:table]`, `[ConvocatoriaResource.php:getRelations]`, `[ConvocatoriaResource.php:getPages]`).
- `[DocumentoExpedidoResource.php:DocumentoExpedidoResource]` — Resource for `App\Models\DocumentoExpedido` (`[DocumentoExpedidoResource.php:form]`, `[DocumentoExpedidoResource.php:table]`, `[DocumentoExpedidoResource.php:getPages]`).
- `[EvaluadorPlantelResource.php:EvaluadorPlantelResource]` — Resource for `App\Models\Docente` (`[EvaluadorPlantelResource.php:getEloquentQuery]`, `[EvaluadorPlantelResource.php:form]`, `[EvaluadorPlantelResource.php:table]`, `[EvaluadorPlantelResource.php:getPages]`).
- `[IdentidadInstitucionalResource.php:IdentidadInstitucionalResource]` — Resource for `App\Models\IdentidadInstitucional` (`[IdentidadInstitucionalResource.php:form]`, `[IdentidadInstitucionalResource.php:table]`, `[IdentidadInstitucionalResource.php:getPages]`).
- `[PlantelConfiguracionResource.php:PlantelConfiguracionResource]` — Resource for `App\Models\PlantelMedioSuperior` (`[PlantelConfiguracionResource.php:getEloquentQuery]`, `[PlantelConfiguracionResource.php:form]`, `[PlantelConfiguracionResource.php:table]`, `[PlantelConfiguracionResource.php:getRelations]`, `[PlantelConfiguracionResource.php:getPages]`).
- `[PlantillaReconocimientoResource.php:PlantillaReconocimientoResource]` — Resource for `App\Models\PlantillaReconocimiento` (`[PlantillaReconocimientoResource.php:form]`, `[PlantillaReconocimientoResource.php:table]`, `[PlantillaReconocimientoResource.php:getPages]`).
- `[PreregistroResource.php:PreregistroResource]` — Read/create resource bound to view model `App\Models\Vistas\VwPreregistroDetalle` (`[PreregistroResource.php:canDelete]`, `[PreregistroResource.php:canDeleteAny]`, `[PreregistroResource.php:form]`, `[PreregistroResource.php:table]`, `[PreregistroResource.php:getPages]`).
- `[ReactivoAuditoriaResource.php:ReactivoAuditoriaResource]` — Resource for `App\Models\Reactivo` (`[ReactivoAuditoriaResource.php:getEloquentQuery]`, `[ReactivoAuditoriaResource.php:form]`, `[ReactivoAuditoriaResource.php:table]`, `[ReactivoAuditoriaResource.php:getPages]`).
- `[SeguimientoPreRegistroResource.php:SeguimientoPreRegistroResource]` — Resource for `App\Models\Inscripcion` (`[SeguimientoPreRegistroResource.php:getEloquentQuery]`, `[SeguimientoPreRegistroResource.php:form]`, `[SeguimientoPreRegistroResource.php:table]`, `[SeguimientoPreRegistroResource.php:getPages]`).
- Subdirectories:
  - `ConvocatoriaResource`: [./ConvocatoriaResource/README.md](./ConvocatoriaResource/README.md)
  - `DocumentoExpedidoResource`: [./DocumentoExpedidoResource/README.md](./DocumentoExpedidoResource/README.md)
  - `EvaluadorPlantelResource`: [./EvaluadorPlantelResource/README.md](./EvaluadorPlantelResource/README.md)
  - `IdentidadInstitucionalResource`: [./IdentidadInstitucionalResource/README.md](./IdentidadInstitucionalResource/README.md)
  - `PlantelConfiguracionResource`: [./PlantelConfiguracionResource/README.md](./PlantelConfiguracionResource/README.md)
  - `PlantillaReconocimientoResource`: [./PlantillaReconocimientoResource/README.md](./PlantillaReconocimientoResource/README.md)
  - `PreregistroResource`: [./PreregistroResource/README.md](./PreregistroResource/README.md)
  - `ReactivoAuditoriaResource`: [./ReactivoAuditoriaResource/README.md](./ReactivoAuditoriaResource/README.md)
  - `SeguimientoPreRegistroResource`: [./SeguimientoPreRegistroResource/README.md](./SeguimientoPreRegistroResource/README.md)

## Invariants
- `[PreregistroResource.php:canDelete]` and `[PreregistroResource.php:canDeleteAny]` always return `false`, enforcing zero-trust immutability over `VwPreregistroDetalle`.
- `[EvaluadorPlantelResource.php:form]` enforces 18-character CURP validation matching `/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/` and requires `clave_plantel_adscripcion` so items authored by the teacher are excluded for students of that campus.
- `[PlantelConfiguracionResource.php:getEloquentQuery]` filters only active campuses (`where('activo', true)`), and `[PlantelConfiguracionResource.php:form]` restricts `ruta_portada_itnn` visibility exclusively to the ITNN host campus (`clave_plantel === '18DIT0005W'` or `es_sede_itnn`).
- `[ReactivoAuditoriaResource.php:table]` flags exam items as critical when `metrica.es_critico` is true or `metrica.tasa_error >= 0.75` ($\ge 75\%$ error rate).
- Natural primary keys (`codigo_convocatoria`, `codigo_institucion`, `clave_plantel`, `codigo_plantilla`, `folio_documento`, `clave_reactivo`) are disabled during edit operations across all resource forms.

## Side Effects
- `[EvaluadorPlantelResource.php:table]` invokes `ActivacionCuentaService::generarEnlaceActivacion` in the `reenviar_enlace_activacion` action.
- `[PlantelConfiguracionResource.php:table]` queries SQL views `vw_cat_asentamientos` and `vw_planteles_medio_superior_detalle`, and invokes `DirectorPlantelService::designar` and `CoordinadorPlantelService::designar` from the `designar_director` and `designar_coordinador` table actions.
- `[PreregistroResource.php:form]` queries SQL views `vw_planteles_medio_superior_detalle` and `vw_cat_ejes_conocimiento_activos`.
- `[ReactivoAuditoriaResource.php:table]` updates `Reactivo` columns (`justificacion`, `codigo_estado` in `['APRO', 'REVI', 'OBSO']`, `fecha_aprobacion`) individually and in bulk actions.
- `[SeguimientoPreRegistroResource.php:table]` sends `NotificacionPreRegistroMailable` emails via `Mail::to($correo)->send(...)` in the `reenviar_correo` action.
- `[IdentidadInstitucionalResource.php:form]`, `[PlantelConfiguracionResource.php:form]`, and `[PlantillaReconocimientoResource.php:form]` upload image assets to the `public` storage disk (`images/logos`, `planteles/logos`, `portadas-itnn`, `planteles/fachadas`, `plantillas/encabezados`, `plantillas/fondos`, `plantillas/pie_paginas`, `plantillas/firmas`).

## Verification
- Run: `cd api && php artisan test`
