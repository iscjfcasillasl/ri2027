# Plan de Acción - PLA-070
# Modularización y Desacoplamiento Integral de Scripts JS y CSS en Toda la Plataforma: Módulos del Dashboard, Perfil Institucional, Core de Navegación, Examen, Evaluador, Admin y Componentes con JSDoc, Namespaces y Zero-Downtime Cache-Busting

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-070`
- **Versión**: `v1.0 (Completado)`
- **Fecha**: 2026-10-29
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `devops` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Archivos Entregables Creados / Modificados**:
  - `api/public/js/core/dashboard-shell.js` (811 líneas, navegación SPA, modales institucionales accesibles, temas, avatar, fetchAPI, showAlert)
  - `api/public/js/componentes/buscador-postal.js` (Cliente SEPOMEX con caché en memoria)
  - `api/public/js/modulos/coordinadores.js` (557 líneas, namespace `window.RetoIguana.Coordinadores`, JSDoc completo, aliases globales)
  - `api/public/js/modulos/banco-reactivos.js` (667 líneas, namespace `window.RetoIguana.BancoReactivos`, retrocompatibilidad bancoState)
  - `api/public/js/modulos/alumnos.js` (350+ líneas, namespace `window.RetoIguana.Alumnos`, ABAC, paginación, filtros)
  - `api/public/js/modulos/tipos-usuario.js` (namespace `window.RetoIguana.TiposUsuario`, simulación de rol RBAC)
  - `api/public/js/modulos/perfil-institucional.js` (700+ líneas, namespace `window.RetoIguana.PerfilInstitucional`, stepper, simulador, editor CSS)
  - `api/public/js/modulos/evaluador.js` (600+ líneas, namespace `window.RetoIguana.Evaluador`, dictámenes, zoom de imagen, certificados)
  - `api/public/css/modulos/examen.css` (299 líneas, estilos modulares del examen, wizard, timer, drop box de justificaciones)
  - `api/public/js/modulos/examen.js` (843 líneas, namespace `window.RetoIguana.Examen`, reloj en vivo, autoguardado, subida de desarrollos, MathJax)
  - `api/public/js/modulos/admin.js` (750+ líneas, namespace `window.RetoIguana.Admin`, gestión de usuarios, eventos, reactivos con Quill, ranking)
  - `api/public/js/modulos/resultados.js` (namespace `window.RetoIguana.Resultados`, filtrado dinámico por eje temático)
  - `api/public/js/modulos/simulacros.js` (namespace `window.RetoIguana.Simulacros`, control de sesiones demo)
  - `api/public/js/modulos/psicometrico.js` (namespace `window.RetoIguana.Psicometrico`, filtrado de tests IQ y vocacionales)
  - `api/public/js/modulos/reconocimiento.js` (namespace `window.RetoIguana.Reconocimiento`, generación y descarga de diploma PDF vía html2pdf)
  - `api/resources/views/layouts/dashboard.blade.php` (Desacoplado, 367 líneas)
  - `api/resources/views/dashboard/admin.blade.php` (Desacoplado, reducido de 1,576 a 545 líneas)
  - `api/resources/views/dashboard/evaluador.blade.php` (Desacoplado, reducido de 809 a 122 líneas)
  - `api/resources/views/dashboard/examen.blade.php` (Desacoplado, reducido de 742 a 107 líneas)
  - `api/resources/views/dashboard/reconocimiento.blade.php` (Desacoplado de inline script)
  - `api/resources/views/dashboard/perfil_institucional/formulario.blade.php` (Desacoplado, reducido en >670 líneas)
  - `api/resources/views/dashboard/modulos/seccion_coordinadores.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_tipos_usuario.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_resultados.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_simulacros.blade.php` (Desacoplado)
  - `api/resources/views/dashboard/modulos/seccion_psicometrico_vocacional.blade.php` (Desacoplado)

---

## 1. Contexto
Tras el éxito de **PLA-065** en el módulo Directorio EMS (donde se desacoplaron más de 1,700 líneas de JS hacia un asset independiente con JSDoc reduciendo el tamaño de la plantilla Blade en un 70.4%), el usuario solicitó formalmente extender esta arquitectura a toda la plataforma:
> *"adelante, pero lo aplicaremos a toda la plataforma, a todos los modulos"*

Se abordaron de forma exhaustiva todos los módulos operativos del dashboard, el perfil institucional, el shell central, los componentes y las vistas de examen, evaluación docente y administración general.

---

## 2. Objetivo
Desacoplar, modularizar y documentar el 100% de la lógica JavaScript y estilos CSS de todos los módulos y vistas estructurales de la plataforma Reto Iguana ITNN, organizándolos en bundles independientes bajo el namespace institucional `window.RetoIguana.<Modulo>`, comentando exhaustivamente cada función con especificación formal **JSDoc**, preservando la compatibilidad retroactiva mediante aliases globales en `window` para evitar cualquier rotura en invocaciones HTML (`onclick`, `onchange`, `onsubmit`), y garantizando *zero-downtime cache-busting* con el parámetro dinámico `?v={{ filemtime(...) }}`.

---

## 3. Metas Cumplidas
1. **Fase 1 - Módulos Operativos del Dashboard**:
   - [x] Crear `coordinadores.js` (con JSDoc, namespace `window.RetoIguana.Coordinadores` y aliases globales) y desacoplar `seccion_coordinadores.blade.php`.
   - [x] Crear `banco-reactivos.js` (con JSDoc, namespace `window.RetoIguana.BancoReactivos` y aliases globales) y desacoplar `seccion_banco_reactivos.blade.php`.
   - [x] Crear `alumnos.js` (con JSDoc, namespace `window.RetoIguana.Alumnos` y aliases globales) y desacoplar `seccion_alumnos.blade.php`.
   - [x] Crear `tipos-usuario.js` (con JSDoc, namespace `window.RetoIguana.TiposUsuario` y aliases globales) y desacoplar `seccion_tipos_usuario.blade.php`.
2. **Fase 2 - Perfil Institucional ITNN**:
   - [x] Crear `perfil-institucional.js` (con JSDoc exhaustivo, namespace `window.RetoIguana.PerfilInstitucional`, stepper, simulador en vivo, editor cromático y aliases globales) y desacoplar `formulario.blade.php`.
3. **Fase 3 - Core de Navegación, Componentes Compartidos y Vistas Clave**:
   - [x] Crear `dashboard-shell.js` (con JSDoc, namespace `window.RetoIguana.DashboardShell`, sidebar colapsable, acordeones, tema y cargador SPA) y desacoplar `dashboard.blade.php`.
   - [x] Crear `buscador-postal.js` (con JSDoc, namespace `window.RetoIguana.BuscadorPostal`, cliente API SEPOMEX con caché).
   - [x] Crear `evaluador.js` (con JSDoc, namespace `window.RetoIguana.Evaluador`, zoom, revisión, dictámenes) y desacoplar `evaluador.blade.php`.
   - [x] Crear `examen.css` y `examen.js` (con JSDoc, namespace `window.RetoIguana.Examen`, temporizador, autoguardado, justificaciones) y desacoplar `examen.blade.php`.
   - [x] Crear `admin.js` (con JSDoc, namespace `window.RetoIguana.Admin`, usuarios, eventos, Quill con fórmulas, ranking) y desacoplar `admin.blade.php`.
   - [x] Crear `resultados.js` y desacoplar `seccion_resultados.blade.php`.
   - [x] Crear `simulacros.js` y desacoplar `seccion_simulacros.blade.php`.
   - [x] Crear `psicometrico.js` y desacoplar `seccion_psicometrico_vocacional.blade.php`.
   - [x] Crear `reconocimiento.js` y desacoplar `reconocimiento.blade.php`.
4. **Fase 4 - Aseguramiento de Calidad y Registro en Bitácora**:
   - [x] Compatibilidad total preservada sin errores de referencia JavaScript (`ReferenceError`).
   - [x] Integración de `?v={{ filemtime(...) }}` en todas las llamadas de assets.
   - [x] Registro maestro en `planes/bitacora.md`.

---

## 4. Alcance
- **Módulos Cubiertos**: Coordinadores, Banco de Reactivos, Alumnos, Tipos de Usuario, Perfil Institucional, Core Dashboard, Buscador Postal, Evaluador Docente, Examen en Vivo, Administración Central, Resultados Dictaminados, Simulador, Evaluaciones Psicométricas y Generador de Reconocimientos.
- **Assets Públicos**: `public/js/core/`, `public/js/componentes/`, `public/js/modulos/`, `public/css/modulos/`.
- **Integración Blade**: Carga con cache-busting dinámico (`?v={{ filemtime(...) }}`).

---

## 5. Fuera de alcance
- Reescritura de endpoints backend o migraciones de base de datos relacional.
- Módulos del concurso InnovaTec (estrictamente fuera de alcance según `AGENTS.md`).

---

## 6. Reglas aplicables
1. **Regla de Cero Colapso**: Toda función llamada desde atributos HTML (`onclick`, `onchange`, `oninput`, `onsubmit`) preserva su alias global en `window`.
2. **Estándar JSDoc Obligatorio**: 100% de las funciones cuentan con especificación `@function`, `@param`, `@returns`, `@description`.
3. **Identidad Visual**: Uso estricto de variables `--ri-*` y diseño institucional ITNN.
4. **Dominio en Español**: Variables, estados y funciones con nombres semánticos 100% en español.
5. **Zero-Downtime Cache-Busting**: Toda inclusión en Blade cuenta con `?v={{ filemtime(public_path(...)) }}`.

---

## 7. Entregables
1. Bundles de JavaScript modularizados con JSDoc (14 módulos):
   - `public/js/core/dashboard-shell.js`
   - `public/js/componentes/buscador-postal.js`
   - `public/js/modulos/coordinadores.js`
   - `public/js/modulos/banco-reactivos.js`
   - `public/js/modulos/alumnos.js`
   - `public/js/modulos/tipos-usuario.js`
   - `public/js/modulos/perfil-institucional.js`
   - `public/js/modulos/evaluador.js`
   - `public/js/modulos/examen.js`
   - `public/js/modulos/admin.js`
   - `public/js/modulos/resultados.js`
   - `public/js/modulos/simulacros.js`
   - `public/js/modulos/psicometrico.js`
   - `public/js/modulos/reconocimiento.js`
2. Hojas de estilos modulares complementarias:
   - `public/css/modulos/examen.css`
3. Vistas Blade refactorizadas, limpias y desacopladas (11 vistas).

---

## 8. Implementación Realizada
- **Fase 1**: Módulos Operativos del Dashboard (`coordinadores`, `banco-reactivos`, `alumnos`, `tipos-usuario`) completados.
- **Fase 2**: Perfil Institucional ITNN (`perfil-institucional`) completado.
- **Fase 3**: Core de Navegación del Dashboard (`dashboard-shell`), Buscador Postal, Examen, Evaluador, Admin, Resultados, Simulacros, Psicométrico y Reconocimientos completados.
- **Fase 4**: Cierre y verificación de compatibilidad completada.

---

## 9. Pruebas
1. Verificación sintáctica y estructural de todos los archivos `.js` y `.css` generados.
2. Comprobación de que no hay scripts embebidos con lógica de negocio en las plantillas Blade refactorizadas.
3. Validación de invocaciones retrocompatibles en `window` para eventos HTML nativos.

---

## 10. Riesgos Mitigados
- **Riesgo**: Que una vista inyectada por AJAX en el dashboard no ejecute el script desacoplado.
- **Mitigación**: `cargarModuloAsincrono()` en `dashboard-shell.js` recrea y reevalúa los `<script>` inyectados; además, cada módulo implementa `document.readyState` para auto-inicializarse de inmediato al montarse.

---

## 11. Conclusión y Siguiente paso
Plan de acción **PLA-070** completado al 100%. La plataforma Reto Iguana cuenta ahora con una arquitectura de front-end completamente desacoplada, modularizada, legible, documentada con JSDoc y optimizada para producción con zero-downtime cache-busting.
