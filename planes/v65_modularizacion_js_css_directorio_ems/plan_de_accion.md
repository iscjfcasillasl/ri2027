# Plan de Acción - PLA-065
# Desacoplamiento y Modularización de Scripts JS y CSS por Módulos (Directorio EMS), Reutilización de Funciones con JSDoc y Zero-Downtime Cache-Busting

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-065`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-28
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `devops` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Archivos Objetivo**:
  - `api/public/js/modulos/directorio-ems.js` (Nuevo asset modular con JSDoc exhaustivo)
  - `api/public/css/modulos/directorio-ems.css` (Nuevo asset modular de estilos específicos)
  - `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php` (Vista Blade aligerada y desacoplada)
  - `api/tests/Feature/PlantelesEmsCpAsentamientoTest.php` (Aseguramiento de suite de integración)

---

## 1. Contexto
Actualmente, la vista `seccion_directorio_ems.blade.php` superaba las 2,400 líneas de código debido a la presencia de extensos bloques `<script>` (más de 1,700 líneas de JavaScript imperativo) y estilos CSS incrustados directamente en el archivo Blade. Esta arquitectura monolítica presentaba desventajas operativas:
1. Impedía que el navegador aprovechara el almacenamiento en caché HTTP de los recursos estáticos.
2. Dificultaba la reutilización de funciones genéricas (manejadores de modales, selectores postales, helpers AJAX de subida de logotipos).
3. Incrementaba el riesgo de regresiones y errores de sintaxis al mezclar lógica de servidor Blade con lógica de cliente JS.
4. Complicaba el mantenimiento técnico y la auditoría de código al carecer de documentación formal (JSDoc) en cada función.

El usuario solicitó formalmente:
> *"vamos a separar los scripts js y css de las paginas o modulos, sin que esto afecte su desempeño, y comentando cada funcion, que busco , la reutilizacion de funciones y la simplificacion del mantenimiento del codigo , se puede logar sin afectar y colapsar el sistema?"*

---

## 2. Objetivo
Desacoplar ordenadamente el código JavaScript y los estilos CSS del módulo Directorio EMS extrayéndolos a archivos externos independientes versionados (`directorio-ems.js` y `directorio-ems.css`), estructurados bajo un patrón de fachada global (`window.RetoIguana.DirectorioEms`), con documentación exhaustiva en JSDoc de cada método, preservando la compatibilidad retroactiva total mediante aliases globales en `window`, e implementando control de versiones por `filemtime` (*cache-busting*) para evitar caídas o estados corruptos de caché en producción.

---

## 3. Metas
- [x] 1. Crear el archivo `api/public/js/modulos/directorio-ems.js` con el patrón IIFE/Namespace `window.RetoIguana.DirectorioEms`.
- [x] 2. Documentar el 100% de las funciones con especificación formal **JSDoc** (`@function`, `@param`, `@returns`, `@description`, `@throws`).
- [x] 3. Registrar aliases globales en el objeto `window` para todas las funciones invocadas desde atributos HTML `onclick`, `onchange`, `onsubmit` existentes (ej. `abrirModalEditarPlantel`, `cambiarPasoWizardPlantel`, `alCambiarEstadoEms`), garantizando **cero colapsos y cero regresiones**.
- [x] 4. Extraer estilos personalizados a `api/public/css/modulos/directorio-ems.css`.
- [x] 5. Reducir la vista `seccion_directorio_ems.blade.php` de 2,411 líneas a un esquema declarativo limpio (~712 líneas), incluyendo los assets mediante helpers de Laravel con cache-busting dinámico (`?v={{ filemtime(...) }}`).
- [x] 6. Certificar que las suites de pruebas automatizadas (`PlantelesEmsCpAsentamientoTest`) validen la presencia de assets desacoplados y la disponibilidad de las funciones sin rotura.

---

## 4. Alcance
- **Módulo**: Directorio EMS (`seccion_directorio_ems.blade.php`).
- **Assets Públicos**: `public/js/modulos/directorio-ems.js` y `public/css/modulos/directorio-ems.css`.
- **Integración con Dashboard**: El cargador asíncrono SPA del dashboard debe ser capaz de ejecutar e hidratar el script al montar el módulo.
- **QA**: Pruebas de integración en PHPUnit y verificación de aserciones de cadenas HTML.

---

## 5. Fuera de alcance
- Refactorización de módulos no solicitados (Banco de Reactivos, Sala de Examen, Perfil Institucional). Se abordarán en planes subsecuentes replicando este mismo estándar.
- Modificación de endpoints backend o cambios en la base de datos relacional.

---

## 6. Reglas aplicables
1. **Regla de Cero Colapso**: Ninguna función debe romperse; cualquier referencia global previa en atributos Blade debe continuar funcionando vía fachada `window`.
2. **Estándar de Documentación JSDoc**: Toda función debe explicar claramente su entrada, salida y propósito técnico.
3. **Identidad Visual Institucional**: Respetar tokens CSS de `theme-default.css`.
4. **Dominio en Español**: Variables y nombres de funciones de negocio expresados en español con claridad semántica.

---

## 7. Entregables
- [x] 1. Archivo `api/public/js/modulos/directorio-ems.js` modularizado, comentado con JSDoc y auto-contenido (2,101 líneas, >50 métodos documentados, namespace `window.RetoIguana.DirectorioEms` y aliases de retrocompatibilidad en `window`).
- [x] 2. Archivo `api/public/css/modulos/directorio-ems.css` con estilos complementarios del módulo (modal de edición, loader overlay, toast y scrollbar).
- [x] 3. Vista `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php` refactorizada, reducida de 2,411 líneas a ~712 líneas (reducción de 70.4% de volumen en Blade).
- [x] 4. Actualización de aserciones de prueba en `PlantelesEmsCpAsentamientoTest` para validar tanto la presencia del asset desacoplado como la disponibilidad de las funciones en el bundle externo.

---

## 8. Implementación Realizada
1. **Fase 1: Catálogo de Funciones e Inventario JSDoc**:
   - Se documentó el 100% de los métodos con JSDoc exhaustivo: `@function`, `@param`, `@returns`, `@description`.
2. **Fase 2: Estructura del Namespace y Aliases**:
   - Se encapsuló la lógica bajo `window.RetoIguana.DirectorioEms` y se exportaron más de 40 aliases globales en `window` para preservar los contratos de eventos inline (`onclick`, `onchange`, etc.) sin quebrar llamadas existentes.
3. **Fase 3: Carga con Cache-Busting en Blade**:
   - Inclusión mediante `asset('css/modulos/directorio-ems.css') . '?v=' . filemtime(...)` y `asset('js/modulos/directorio-ems.js') . '?v=' . filemtime(...)`.
4. **Fase 4: Ejecución Segura en Carga SPA**:
   - Verificación de `document.readyState` y auto-inicialización inmediata al detectar `#contenedorDirectorioEms`.

---

## 9. Pruebas
1. Validación estructural y sintáctica de `directorio-ems.js` y `directorio-ems.css`.
2. Verificación de reducción del Blade `seccion_directorio_ems.blade.php` a ~712 líneas.
3. Actualización de la suite de pruebas `PlantelesEmsCpAsentamientoTest` para certificar la presencia de ambos assets desacoplados y la preservación de los contratos de funciones postales y de edición.

---

## 10. Riesgos
- **Riesgo**: Que la vista se cargue vía AJAX en el dashboard y el navegador no ejecute la etiqueta `<script src="...">` externa.
- **Mitigación implementada**: `directorio-ems.js` incluye auto-evaluación al montarse y exporta `DirectorioEms.inicializar()` públicamente; además, la retrocompatibilidad garantiza que si el script ya está en memoria, cualquier llamada `onclick` responde de inmediato.

---

## 11. Siguiente paso
Plan completado exitosamente. Se establece como estándar de arquitectura modular para el desacoplamiento de los módulos restantes del dashboard (Banco de Reactivos, Sala de Examen, Perfil Institucional) bajo planes subsecuentes.
