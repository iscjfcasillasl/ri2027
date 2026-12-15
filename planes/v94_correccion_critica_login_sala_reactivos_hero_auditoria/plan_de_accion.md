# Plan de Acción PLA-094: Corrección Crítica Visual y Estructural (Login, Sala Virtual, Hero y Transiciones) y Auditoría Integral de Plataforma

- **ID del Plan**: `PLA-094`
- **Versión**: `v1.0`
- **Fecha**: 2026-11-04
- **Agentes Responsables**: `orquestador`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `arquitecto-datos`, `qa-tester`.
- **Estado**: **Completado**

---

## 1. Diagnóstico de Causa Raíz
1. **Login (/login)**: Colapso de ancho del formulario derivado de un CSS Grid (`grid-cols-1 md:grid-cols-12`) no compilado o desalineado con los anchos internos flexbox, provocando que los inputs y botones se encimaran en una franja de ~30px.
2. **Sala Virtual (/examen/{folio})**: Reactivos sin opciones de respuesta en la base de datos para la evaluación en curso, ausencia de fallback estructurado en el servicio, y carencia de tarjetas interactivas de respuesta (hover, selected, focus) y soporte de fórmulas matemáticas (LaTeX/MathJax).
3. **Landing / Hero**: Contraste severo deficiente por el uso de `text-teal-800` y `text-slate-700` sobre gradientes oscuros institucionales, incumpliendo WCAG AAA.
4. **Transición Asíncrona**: Ausencia de barra de progreso y skeleton loader durante la navegación SPA (`wire:navigate`), generando saltos visuales perceptibles.

---

## 2. Acciones Ejecutadas
1. **Reparación del Contenedor de Login (`login_plataforma.blade.php`)**:
   - Flexbox desacoplado e inmune a colapsos (`login-card-container` max-w-4xl, columna izquierda 45%, columna derecha 55% con ancho mínimo blindado `min-w-[340px]`).
   - Viewport Lock `100vh`/`100vw` con `overflow: hidden !important`.
   - Fondo institucional del Campus ITNN con overlay fotográfico en gradiente oscuro.
2. **Rediseño de Sala Virtual y Card de Reactivos (`sala-examen.blade.php`, `ExamenCronometradoService.php`)**:
   - Inclusión oficial de MathJax v3 para renderizado de fórmulas LaTeX inline (`$...$`, `\(...\)`) y display (`$$...$$`).
   - Re-renderizado reactivo en transiciones Livewire con hook `Livewire.hook('commit')`.
   - Badges de alto contraste para estados: "Nivel 2", "Pendiente" (oro `#ffcd65`), "Respondida" (esmeralda `#10b981`).
   - Cards interactivas de respuesta con microinteracciones de estado (`hover`, `focus`, `selected`) e insignias de letras A, B, C, D.
   - Población de opciones pedagógicas reales en base de datos para `REA_AJENO_01` a `REA_AJENO_08` con límites, derivadas e integrales.
   - Fallback resiliente defensivo en `ExamenCronometradoService.php` para que ningún reactivo jamás carezca de opciones.
   - Entrada directa al simulador sin login en `/simulador` con auto-login de simulación transparente.
3. **Corrección de Contraste y Navegación en Hero (`inicio.blade.php`, `app.blade.php`)**:
   - Corrección de textos secundarios a `text-[#0f766e]`, `text-[#ffcd65]` y `text-slate-800 / text-white` cumpliendo WCAG AAA.
   - Enlace "Notas" integrado en la barra de navegación y botón de Pre-Registro con insignia destacada.
   - Barra de carga SPA animada en `app.blade.php` con eventos `livewire:navigating` y `livewire:navigated`.
4. **Harness Loop y Suite de Pruebas**:
   - Resolución del error SQL 1305 (`sp_guardar_respuesta_alumno does not exist` -> `sp_guardar_respuesta_examen`).
   - Creación de procedimiento alias y corrección de llaves de retorno en `guardarRespuesta()`.
   - `SalaExamenCronometradoTest`: 6/6 tests aprobados al 100%.
