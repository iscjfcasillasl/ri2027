# SPEC-017 — Persistencia Bidireccional de Logotipos en BD, Cabecera Real de Kárdex, Embebido Base64 y Vista Previa Pantalla Completa

- **Fecha:** 2026-12-15 | **Tipo:** Mejora Incremental (`P0`)
- **Estado:** `CERRADA` (`CUMPLE` — Veredicto Agente `08`, commit `724088c`)
- **Origen:** Incidencias `#1` y `#4` reportadas por el usuario (logotipos no persistían en BD, cabecera del Kárdex incompleta y vista previa con enlaces rotos / pantalla reducida).

## 1. Objetivo
- **Para quién:** Administradores (`SUPER_ADMIN` / `DIR_ITNN`), diseñadores del Estudio Visual y evaluados/planteles que visualizan documentos oficiales.
- **Resultado esperado:** Garantizar persistencia bidireccional de logotipos entre Perfil Institucional y Estudio de Plantillas, cabecera real editable en Kárdex (`lugar/fecha`, `oficio`, `asunto`, `certamen`), embebido Base64 sin imágenes rotas y vista previa a pantalla completa (`96vw × 92vh`).

## 2. Restricciones (Qué SÍ y qué NO)
- **Permitido / Herramientas:** Stack nativo (Laravel 13, MySQL/MariaDB CQRS `sp_*` -> `vw_*`, Blade/CSS externo CSP-safe, Pest).
- **Fuera de alcance:** Modificar `landing-home`, `login-home` o módulos InnovaTec/ferias.
- **Candados aplicables:** Cero `ENUM`/`AUTO_INCREMENT`, CSP estricto `0 style=`/`0 onclick=`, `0` datos ficticios.

## 3. Pronto Cuando
- [x] **Criterio 1:** Carga/actualización de logos persiste en BD y se propaga al Estudio Visual y documentos expedidos.
- [x] **Criterio 2:** Cabecera de Kárdex separa metadatos reales y vista previa renderiza Base64 en pantalla completa sin enlaces rotos.
- [x] **Sistema de Diseño (`09`):** `editor-reconocimientos` actualizado a `v1.3.0 (v3.4)`.
- [x] **Validación Independiente (`08`):** `CUMPLE` (`Spec017*Test`).

## 4. Afectaciones Quirúrgicas
- **BD:** Migración `2026_12_15_000171` (`vw_institucional_recursos_graficos`, SPs de carga y versiones de plantilla).
- **Código:** `PerfilInstitucionalController`, `ReconocimientosStudioController`, `DocumentRenderService`, `seccion_plantillas_documentos.blade.php`, `estudio-visual-v34.css`.
- **UI/Diseño (`09`):** `editor-reconocimientos` `v1.3.0 (v3.4)`.

## 5. Cierre REA
- **Evidencia:** Suite `Spec017*Test` en verde; commit `724088c` en `dev`.
- **Mapa:** Registro consolidado en `05_INDEX_PLANES_Y_SPECS.md` y `09_SISTEMA_DISENO_Y_VERSIONAMIENTO_UI.md`.
- **Límites:** Ficha regularizada retrospectivamente en `2026-12-16` desde bitácoras verificadas.
- **Desconocidos / Pendientes:** Ninguno.
