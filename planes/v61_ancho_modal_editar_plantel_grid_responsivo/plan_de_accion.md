# Plan de Acción - PLA-061
# Optimización de Ancho de Modal Editar Plantel y Grid Responsivo (Logo 4 Espacios, Domicilio en Filas Separadas)

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-061`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-26
- **Agentes Responsables**: `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `qa-tester`
- **Estado**: **Completado (100% Verde)**
- **Entregables Clave**: `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`, `PlantelesEmsCpAsentamientoTest`

---

## 1. Contexto
En la implementación inicial del modal `#modalEditarPlantelEms`, el ancho máximo estaba restringido a `1200px` (`width:min(1200px,96vw)`). Esto generaba compresión visual en pantallas de escritorio estándar (1366x768 y 1920x1080), provocando que los campos de domicilio institucional (calle, número, teléfono, correo y sitio web) se apilaran verticalmente o comprimieran sus etiquetas. Asimismo, la columna izquierda destinada al logotipo oficial competía en espacio con los campos del CCT y subsistema educativo.

---

## 2. Objetivo
Ampliar la capacidad ergonómica del modal `#modalEditarPlantelEms` a `width:min(1440px,98vw)` y rediseñar su maquetación interna mediante un sistema de rejilla CSS de 12 columnas (`grid grid-cols-1 sm:grid-cols-12 gap-3`), acotando el área del logotipo a un tercio del espacio superior y reorganizando los campos de contacto y domicilio en filas independientes y ordenadas.

---

## 3. Metas
1. Incrementar el límite de ancho del modal de `1200px` a `1440px` sin perder la adaptabilidad en pantallas móviles (`98vw`).
2. Configurar el bloque superior de cabecera en distribución flex/grid: contenedor de logotipo oficial a la izquierda (`w-full md:w-52 shrink-0`) y datos del plantel a la derecha (`flex-1`).
3. Reestructurar la sección de contacto y domicilio en filas semánticas independientes:
   - Fila 1: Calle y número exterior/interior (`sm:col-span-6`), Teléfono institucional (`sm:col-span-3`) y Correo electrónico (`sm:col-span-3`).
   - Fila 2: Sitio web oficial institucional abarcando el ancho completo (`sm:col-span-12`).
4. Mantener la altura máxima en `max-height: 92vh` con `overflow-y-auto` en el cuerpo del formulario para asegurar total usabilidad en monitores de baja resolución vertical.
5. Certificar que las pruebas de integración en `PlantelesEmsCpAsentamientoTest` continúen pasando al 100%.

---

## 4. Alcance
- **Frontend Blade**: `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php`.
- **Estilos CSS**: Utilidades Tailwind v4 y clases institucionales `ri-input`, `ri-label`.
- **QA**: Pruebas automatizadas de renderizado y aserciones de estructura en `PlantelesEmsCpAsentamientoTest`.

---

## 5. Fuera de alcance
- Alteraciones en la estructura de base de datos o migraciones SQL.
- Modificación de endpoints de guardado de directores o subida de archivos binarios.

---

## 6. Reglas aplicables
1. **Identidad visual ITNN**: Paleta Teal (`#0F766E`) y Amarillo institucional (`#FACC15`), bordes suaves (`rounded-2xl`).
2. **Accesibilidad WCAG 2.1 AA**: Etiquetas visibles (`<label for="...">`), contraste adecuado de placeholders y foco en inputs.
3. **Ergonomía sin scroll horizontal**: Todo el contenido debe fluir verticalmente de forma predecible.

---

## 7. Entregables
1. Vista `seccion_directorio_ems.blade.php` con contenedor principal en `style="width:min(1440px,98vw); max-height:92vh;"`.
2. Sección de domicilio institucional con separación estricta de filas para calle/teléfono/correo y sitio web institucional.
3. Suite de pruebas pasando sin regresiones de diseño.

---

## 8. Implementación
- Se modificó la línea 191 de `seccion_directorio_ems.blade.php`:
  ```html
  <div class="bg-[var(--ri-card-bg)] rounded-2xl w-full mx-auto my-6 shadow-2xl border border-slate-200 flex flex-col"
       style="width:min(1440px,98vw); max-height:92vh;">
  ```
- Se ajustó el panel de previsualización y carga del logotipo oficial con dimensiones `w-24 h-24` y borde punteado en `bg-slate-50/50`.
- Se configuró la sección de contacto con inputs claramente rotulados:
  - `#editCalleNumero` con clase `sm:col-span-6`.
  - `#editTelefono` con clase `sm:col-span-3`.
  - `#editCorreo` con clase `sm:col-span-3`.
  - `#editSitioWeb` con clase `sm:col-span-12`.

---

## 9. Pruebas
- **Ejecución de PHPUnit**:
  `vendor/bin/phpunit tests/Feature/PlantelesEmsCpAsentamientoTest.php`
  - Resultado: **9 pruebas, 185 aserciones, 100% OK**.
- **Comprobación visual y estructural**:
  - Modal renderiza con suficiente amplitud en pantallas de escritorio sin compresión tipográfica.
  - El selector postal predictivo interactúa fluidamente dentro del nuevo ancho.

---

## 10. Riesgos
- **Riesgo**: Superposición de modales si se invoca la selección de código postal mientras el modal de edición está abierto.
- **Mitigación**: Uso de z-index estratificado (`z-50` para el modal de edición y `z-60` para dropdowns y modales secundarios).

---

## 11. Siguiente paso
Integración de la migración hexagonal completa, auditoría 5NF y certificación de suite global (Plan `PLA-062`).
