# Plan de Acción PLA-110: Auditoría Integral de Errores, Elaboración Multimedia de Reactivos, Navegación Unitaria 1x1 y Optimización de Consultas

- **ID del Plan:** PLA-110
- **Fecha:** 2026-11-10
- **Agentes Responsables:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`
- **Estado:** Completado (100% Verde — 498/498 PASS, 7084 aserciones)

---

## 1. Contexto y Diagnóstico de Hallazgos (Propose)
Mediante auditoría exhaustiva de código, base de datos MariaDB (`reto_iguanas_v2`), sintaxis JavaScript y ejecución integral de la suite de 493 pruebas automatizadas, se detectaron fallas puntuales y estructurales clave:
1. **Elaboración y Soporte Multimedia Incompleto en Reactivos**:
   - El banco de reactivos (`BancoReactivosController`, `seccion_banco_reactivos.blade.php`) únicamente permitía editar preguntas existentes mediante rutas de texto y un `prompt()` nativo, careciendo de endpoint/UI para elaborar reactivos nuevos y subir archivos de imagen directamente tanto en la pregunta como en cada opción de respuesta.
   - Los procedimientos `sp_actualizar_opcion_respuesta_stem` y `sp_actualizar_opcion_psicometrica` ejecutaban `UPDATE` puro, fallando silenciosamente al agregar nuevas opciones o crear preguntas; asimismo `sp_actualizar_reactivo_stem` truncaba `codigo_tipo_pregunta` a `VARCHAR(10)`.
2. **Omisión de Imágenes en Pantallas de Examen y Test IQ/Vocacional**:
   - `ExamenCronometradoService::prepararReactivosConAleatorizacion` omitía `ruta_imagen` en reactivos y opciones, e impedía su visualización en `sala-examen.blade.php`, `sala-examen-dashboard.js` y `examen.js`.
   - `seccion_test_iq.blade.php` no renderizaba `$op->ruta_imagen` en las respuestas ni actualizaba en vivo la clase visual seleccionada antes del auto-avance; `sala-examen-dashboard.js` tampoco actualizaba `#numReactivoActual_Sub`.
3. **Consultas Pesadas Innecesarias y Bug de Métricas**:
   - `PreferenciaUsuarioController::cargarModulo` ejecutaba más de 12 consultas pesadas (incluyendo ensamble de exámenes, usuarios y planteles completos) al cargar `dashboard` sin importar el rol ni el módulo.
   - `ReactivoAuditoriaResource` multiplicaba por `100` la columna `metricas_reactivos.tasa_error` que ya almacena porcentajes en rango `0.00–100.00` (mostrando valores erróneos como `6,643.0%`).
4. **Inconsistencia en Diálogos, Sintaxis JS y 4 Tests Rotos en Landing**:
   - Módulos como `docentes-plantel.js`, `sala-examen-dashboard.js`, `tipos-usuario.js`, `coordinadores.js`, `simulacros.js`, `seccion_test_iq.blade.php` y `seccion_test_vocacional.blade.php` invocaban `alert()`, `confirm()` o `prompt()` nativos en lugar de `appAlert`/`appConfirm`/`mostrarAvisoInstitucional`.
   - `docentes-plantel.js:203` presentaba un `SyntaxError` al interpolar comillas escapadas en un handler inline `onclick`.
   - Cuatro pruebas en `Convocatoria2027YRecuperacionContrasenaTest` y `PlantillaGlobalNavegacionSpaTest` fallaban por omisión del lema oficial, clase `w-full max-w-none`, enlace a `contacto` y enlace a `plataformadetransparencia.org.mx` en `inicio.blade.php`.

---

## 2. Acciones Implementadas (Probe & Compose)
1. **Capa de Datos y Stored Procedures (`2026_11_10_000107_banco_reactivos_creacion_y_multimedia_pla110.php`)**:
   - Vistas `vw_cat_areas_vocacionales` y `vw_cat_tipos_test_psicometrico`.
   - Nuevos SPs: `sp_crear_reactivo_stem`, `sp_crear_reactivo_psicometrico`, `sp_limpiar_opciones_sobrantes_stem`, `sp_limpiar_opciones_sobrantes_psi`.
   - Conversión a upsert (`INSERT ... ON DUPLICATE KEY UPDATE`) en `sp_actualizar_opcion_respuesta_stem` y `sp_actualizar_opcion_psicometrica`.
2. **Backend y Rutas (`BancoReactivosController.php`, `routes/web.php`, `PreferenciaUsuarioController.php`, `ExamenCronometradoService.php`, `ReactivoAuditoriaResource.php`)**:
   - Nuevos endpoints `POST /dashboard/banco-reactivos/crear` y `POST /dashboard/banco-reactivos/subir-imagen` (con sanitización XSS para SVG y validación MIME/tamaño).
   - Validación multimodal: tanto la pregunta como cada respuesta admiten solo texto, solo imagen o combinación de ambos.
   - Registro de auditoría atómica `'INSERT'` al elaborar reactivos nuevos.
   - Optimización de `PreferenciaUsuarioController::cargarModulo` para limitar consultas estrictamente al módulo y rol activo.
   - Exposición de `ruta_imagen` para preguntas y respuestas en `ExamenCronometradoService` y corrección porcentual (`>= 75.0`) + vista de imágenes en `ReactivoAuditoriaResource`.
3. **Frontend Multimodal, Navegación Unitaria 1x1 y Diálogos Uniformes**:
   - Studio de elaboración y edición multimedia en `seccion_banco_reactivos.blade.php` y `banco-reactivos.js` con contraste claro/oscuro, filtros dinámicos desde catálogos de BD, subida de archivo en pregunta y por cada inciso de respuesta con previsualización instantánea.
   - Renderizado de imágenes en preguntas y respuestas manteniendo estrictamente 1 reactivo por pantalla en `sala-examen.blade.php`, `sala-examen-dashboard.js`, `examen.js`, `seccion_test_iq.blade.php` y `seccion_test_vocacional.blade.php`.
   - Erradicación de `alert`/`confirm`/`prompt` nativos en módulos refactorizados y corrección de DOM event listeners en `docentes-plantel.js`.
   - Restauración de elementos normativos en `inicio.blade.php` (lema oficial, `w-full max-w-none`, enlaces a Contacto y PNT).
4. **Suite de Pruebas Estrictas (`BancoReactivosMultimediaYSalaUnitariaTest.php`)**:
   - Validación automatizada end-to-end de subida de imágenes, sanitización SVG XSS, creación de reactivos multimodales/solo imagen, rechazo de vacíos (422), renderizado unitario 1x1 en Livewire, y verificación regex contra diálogos nativos.
