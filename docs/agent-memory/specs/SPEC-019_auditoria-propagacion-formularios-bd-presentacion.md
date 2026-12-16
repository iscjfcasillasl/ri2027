# SPEC-019 — Auditoría y Corrección de Propagación Formularios → BD → Presentación

- **Fecha:** 2026-12-15 | **Tipo:** Corrección Transversal Full-Stack (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `724088c`)
- **Origen:** Solicitud `#5` del usuario (cambios realizados en formularios/BD no se reflejaban en topbar, paleta de convocatoria, cachés o vistas finales).

## 1. Objetivo
- **Para quién:** Todos los roles del dashboard y visitantes públicos del portal Reto Iguana.
- **Resultado esperado:** Garantizar propagación reactiva de cambios desde formularios hacia BD, invalidación de cachés (`NS_PLANTELES`, `NS_CONVOCATORIAS`), topbar ITNN/Planteles, paleta de convocatoria en Dashboard, perfil de usuario y logos en adaptadores documentales.

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Servicios Laravel (`CacheInstitucionalService`, `PerfilInstitucionalService`, `PlantillaDisenoService`), adapters, comandos Artisan y vistas Blade.
- **Fuera de alcance:** Modificar `landing-home` ni `login-home`.
- **Candados aplicables:** Lecturas CQRS vía `vw_*`, invalidación explícita de caché, CSP estricto.

## 3. Pronto Cuando
- [x] **Criterio 1:** Toda mutación en Perfil Institucional, Planteles EMS, Convocatorias y Preferencias de Usuario invalida caché y actualiza presentación inmediatamente.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec019*Test`).

## 4. Afectaciones Quirúrgicas
- **Código:** `CacheInstitucionalService`, `PerfilInstitucionalService`, `PlantillaDisenoService`, `RetoIguanaPerfilAdapter`, `layouts/dashboard.blade.php`, `topbar-header-brand.blade.php`, `PlantelEdicionYNotificacionService`, `PlantelesEmsController`, `FasesYDictamenesController`, `EditConvocatoria`, `DesactivarConvocatoriasVencidasCommand`, `PreferenciaUsuarioController`, `seccion_perfil.blade.php`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec019*Test` en verde; commit `724088c`.
- **Mapa:** Documentado en `05_INDEX_PLANES_Y_SPECS.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde `05_INDEX_PLANES_Y_SPECS.md`.
- **Desconocidos / Pendientes:** Ninguno.
