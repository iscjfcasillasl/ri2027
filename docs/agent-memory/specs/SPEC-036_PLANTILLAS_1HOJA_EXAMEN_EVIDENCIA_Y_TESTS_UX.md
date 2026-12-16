# SPEC-036 — Plantillas Oficiales 1:1 en 1 Hoja, Examen Multieje con Evidencia Obligatoria y Tests UX (4 Expresiones Reales Tekí)

- **Estado:** `CERRADA` (`CUMPLE` verificado independientemente por Agente 08; pendiente aprobación explícita de `git commit`/`git push`)
- **Fecha:** `2026-12-16`
- **Subagentes convocados:** `00-orquestador`, `11-arquitecto-datos-full`, `02-dba-mysql8`, `03-backend-motores`, `04-ui-ux-microjuegos`, `10-guardian-diseno-ux`, `05-seguridad-qa-visual`, `08-validador-cumplimiento`

## 1. Objetivo
1. Garantizar paridad 1:1 entre los documentos oficiales descargados/enviados desde el Centro de Descarga (`Carta Oficial de Aceptación y Pase`, `Reconocimiento`, `Pase Directo`, etc.) y las plantillas activas diseñadas en Estudio Visual v3.4 (`doc_plantillas` + `DocumentRenderService`), en **exactamente 1 hoja** y sin inventar fondos cuando la plantilla no los tiene.
2. Fortalecer la Sala Virtual de Examen (`aplicacion-fase1`): marcado prominente de reactivos con evidencia obligatoria (`requiere_evidencia = 1`), validación backend bloqueante al concluir manualmente sin evidencias, avance visible por eje temático, reanudación automática exacta donde se quedó el aspirante y saneamiento monoeje de todos los exámenes Sandbox (`EX-SBX-*`).
3. Evolucionar los tests Vocacional (`seccion_test_vocacional`) y Razonamiento Lógico (`seccion_test_iq`): corregir bug de 4 palomas simultáneas (`.fas` unlayered vs Tailwind `.hidden`), incorporar **4 retratos reales expresivos de Tekí** con escala juvenil natural, ancho completo sin scroll vertical ni horizontal, soporte de imagen en BD + UI para ambos tests, autoguardado con reanudación automática, CSP estricto en `test-iq.js` y botones icono-primero con lenguaje natural.

## 2. Cambios Implementados
### Base de Datos (`2026_12_16_000184_spec036_tests_imagenes_progreso_y_sandbox_ejes.php`)
- `reactivos_psicometricos`: columna `texto_alt_imagen VARCHAR(180) NULL` junto a `ruta_imagen` (ambos tests: `VOCACIONAL_RIASEC` e `IQ_LOGICO`).
- `evaluaciones_aspirantes`: columnas `ultimo_reactivo_clave VARCHAR(25) NULL` y `updated_at DATETIME NULL`.
- Vistas actualizadas: `vw_reactivos_psicometricos_catalogo` y `vw_evaluaciones_aspirantes`.
- SPs: `sp_guardar_respuesta_psicometrica` (actualiza `ultimo_reactivo_clave` y `updated_at` en cada autoguardado) y `sp_actualizar_imagen_reactivo_psicometrico`.
- Saneamiento monoeje de `examenes_reactivos` para los 14 exámenes Sandbox `EX-SBX-*` (5/5 reactivos del mismo eje con 1–2 reactivos `requiere_evidencia = 1`).

### Documentos Oficiales 1:1 (`DocumentRenderService`, `PsicometricoEstudianteController`, `reconocimiento_carta_pdf`, `seccion_reconocimiento_alumno`, `centro-documentos-alumno`)
- `PsicometricoEstudianteController::prepararDocumentoPdf()` prioriza siempre la plantilla activa de `vw_doc_plantillas` (`01JPLT34CARTAACEPTAC10N007`, `01JPLT34REC0PART1C1PANT001`, `01JPLT34PASED1RECT01TNN006`, etc.) hidratando datos reales vía `DynamicTokenHydratorService` y renderizando vía `DocumentRenderService::renderizarPdfProtegido()`.
- Eliminación total de respaldos fantasma (`img/background_frame.jpg`) en `PsicometricoEstudianteController` y `seccion_reconocimiento_alumno.blade.php`.
- `DocumentRenderService`: `.doc-sheet` acotado a `$h - 0.6mm` + `setPaper([0, 0, $wPt, $hPt], 'portrait')` en DomPDF (cero desbordamiento a hoja 2) + hidratación dinámica de Director vigente y firma en `signature_block`.

### Sala Virtual de Examen (`ExamenCronometradoService`, `PreferenciaUsuarioController`, `seccion_aplicacion_fase1`, `sala-examen-dashboard.js`)
- Validación backend obligatoria en `ExamenCronometradoService::finalizarExamen()` (bloquea cierre manual con `DomainException` -> HTTP `422` si faltan evidencias; exenta únicamente expiración real verificada por servidor).
- `obtenerOSincronizarSesion()` incluye `resumen_evidencias`.
- Badge de cabecera `#badgeRequiereEvidenciaHeader`, resumen lateral `#resumenEvidenciasLateral`, botón rápido `"Ir a evidencia pendiente"`, navegador con clip rojo/esmeralda, progreso por pestaña de eje (`contestadas/total`) y botón `"Continuar con <siguiente eje>"` al finalizar un eje.
- Reanudación automática exacta al primer reactivo sin contestar o con evidencia obligatoria pendiente.

### Tests Vocacional y Razonamiento (`theme-default.css`, `mision-instinto-consola.css`, `heroicon.blade.php`, `seccion_test_vocacional`, `test-vocacional.js`, `seccion_test_iq`, `test-iq.js`)
- Corrección definitiva del bug de 4 palomas simultáneas: regla `.ri-opt-check` controlada exclusivamente por `.is-selected` + blindaje `.fas.hidden { display: none !important; }`.
- 4 expresiones reales de Tekí (`api/public/images/teki/teki-likert-{a,b,c,d}.webp`) y escala juvenil natural (`Nada que ver conmigo`, `Mmm, no mucho`, `Sí me late`, `¡Totalmente yo!`).
- Layout ancho completo (`w-full`, 0 scroll vertical/horizontal) con soporte de imagen lateral en ambos tests.
- Reanudación automática (`indiceInicial` / `abrirConclusion`) desde el primer reactivo pendiente en ambos tests.
- Extracción 100 % CSP-safe de `seccion_test_iq` hacia `api/public/js/mision-instinto/test-iq.js` (cero `<script>` inline, cero `onclick=`, cero `style=`) y botones icono-primero con Heroicons v2.0.0.

## 3. Verificación
- Suite `Spec036PlantillasPdfExamenEvidenciaYTestsUxTest` + regresión completa + validación independiente de Agente `08`.
