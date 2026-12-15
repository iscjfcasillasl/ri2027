# Plan de Acción PLA-121: Gobernanza Institucional DocRector, Cierre de Sesión Resiliente, Estabilidad del Motor Misión Instinto y Descarga de Reconocimientos

**Identificador:** PLA-121  
**Fecha:** 2026-11-12  
**Agentes Responsables:** orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / analista-funcional  
**Estado:** Completado (100% Verde en Suite Automatizada)  

---

## 1. Contexto
A partir de la retroalimentación de usuario y la ejecución obligatoria del optimizador `/idea-to-prompt`, se identificaron cinco incidencias funcionales y de gobernanza:
1. Bloqueo del motor *Misión Instinto* (`engine.js`) al montarse en SPA por fallo al intentar acceder a propiedades de `dataset` en elementos `Image` no anclados y falta de ciclo de vida (`destroy`).
2. Descarga y visualización de reconocimientos curriculares interrumpida cuando el sustentante no contaba con documento emitido en caliente o cuando el folio era nulo.
3. Sesiones residuales e irregulares: `cerrarSesionPlataforma()` ejecutaba un `fetch('/logout')` silencioso que, ante tokens CSRF desfasados, abortaba con HTTP 419 sin invalidar la sesión en el servidor, haciendo que al regresar a `/login` el middleware rebotara automáticamente al usuario previo con `redirect()->intended('/dashboard/admin')`.
4. Discrepancias cromáticas y presencia de terminología prohibida `"CI/IQ"` en submenús del sidebar.
5. Desalineación en el flujo de asignación del Documento Rector (*Reto iguana mision instinto.pdf*), el cual estipula que el Departamento de Gestión Tecnológica y Vinculación (`DPTO_VINC`) afilia a los planteles EMS a la convocatoria, y el Director de Plantel EMS (`DIR_PLANT`) designa y coordina a sus docentes Coordinadores (`COORD_EMS`), Evaluadores (`DOC_EVAL`) y Orientadores Vocacionales (`DOC_ORIENT`).

---

## 2. Objetivo
Sanear de forma definitiva el ciclo de vida del videojuego *Misión Instinto*, blindar la destrucción de sesiones tanto en cliente como en servidor (garantizando cero errores 419 en logout y cero redirecciones fantasma), asegurar la expedición atómica y renderizado del reconocimiento foliado, e incorporar la estructura de gobernanza y roles conforme al Documento Rector.

---

## 3. Acciones Ejecutadas
1. **Motor de Videojuego Misión Instinto (`engine.js` y `seccion_mision_instinto.blade.php`):**
   - Reemplazo de `img.dataset.fallbackUsed` por la propiedad nativa `img._fallbackUsed = false` en `loadAssets()`.
   - Adición del método `destroy()` en `MisionInstintoEngine` para cancelar `requestAnimationFrame` y detener temporizadores de telemetría al desmontar el módulo.
   - Guard contra doble instanciación en `window.inicializarMisionInstinto()` y re-enganche controlado en la navegación asíncrona SPA (`arrancarMotorMision`).
2. **Cierre de Sesión Resiliente y Erradicación de Redirecciones Fantasma:**
   - Exención de verificación CSRF en `/logout` dentro de `api/bootstrap/app.php` (`validateCsrfTokens(except: ['api/*', 'logout'])`), asegurando que el logout siempre se procese aun con tokens desfasados en el navegador.
   - En `LoginWebController::logout`: Purga completa de la sesión, eliminación explícita de `url.intended`, e invalidación de cookies con path universal `/`.
   - En `LoginWebController::mostrarLogin`: Soporte para parámetro `?forzar=1` / `?relogin=1` para desautenticar sesiones residuales y mostrar el formulario limpio.
   - En `LoginWebController::redirigirPorRol`: Retiro de redirecciones ciegas por `intended()`, saneando URLs inválidas o ajenas.
   - En `dashboard-shell.js`: Modificación de `cerrarSesionPlataforma()` para enviar sincrónicamente un `<form method="POST" action="/logout">`, garantizando la ejecución del ciclo completo de cookies.
3. **Expedición y Descarga de Reconocimientos Curriculares:**
   - En `seccion_reconocimiento_alumno.blade.php`: Expedición atómica en caliente vía `sp_expedir_documento_foliado` con la plantilla `PLANTILLA-PART-RI2027` en caso de no existir previamente en `documentos_expedidos`.
   - En `PsicometricoEstudianteController::descargarPdfCarta`: Búsqueda y emisión de respaldo si el folio solicitado no existe, evitando respuestas nulas o errores 404, generando un PDF tamaño carta de más de 1 MB con QR y sellos oficiales.
4. **Gobernanza Institucional según Documento Rector:**
   - Migración `2026_11_12_000116_gobernanza_docrector_orientador_y_vinculacion_pla121.php`: Creación del rol `DOC_ORIENT`, perfil `PERFIL_ORIENTADOR_EMS` y asignación en `perfil_roles`.
   - Actualización de `PlantelesEmsController::registrarDocenteInstitucional` para admitir `funcion_institucional = 'ORIENTADOR'` o `'DOC_ORIENT'`, creando la cuenta y asignando su perfil canónico.
   - Actualización de `partials/dashboard-sidebar.blade.php` para incorporar `Inscripción y Afiliación de Planteles` para `DPTO_VINC`, renombrar submenús erradicando la etiqueta `IQ`, e integrar a los Docentes Orientadores Vocacionales.
5. **Paleta de Colores y Compilación:**
   - Publicación y sincronización de hoja de estilos con `php artisan retoiguana:publicar-tema` (65,419 bytes).

---

## 4. Verificación de Calidad
- [x] `node -c api/public/js/mision-instinto/engine.js`: 0 errores de sintaxis.
- [x] `node -c api/public/js/core/dashboard-shell.js`: 0 errores de sintaxis.
- [x] Migración `2026_11_12_000116` aplicada en MariaDB exitosamente.
- [x] Suite `Pla121GobernanzaSesionesYJuegoTest`: **6 passed (51 assertions)** en verde (100%).
- [x] Suite `Pla120RemediacionIntegralTest`: **6 passed (77 assertions)** en verde (100%).
- [x] Cero claves autoincrementales, cero ENUMs, cero contraseñas en texto plano.
