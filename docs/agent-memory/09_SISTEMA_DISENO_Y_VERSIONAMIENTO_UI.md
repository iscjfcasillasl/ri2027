# Sistema de Diseño, Ergonomía UX y Versionamiento Visual — Reto Iguana

> **Custodio:** `.agent/agents/10-guardian-diseno-ux.md` (Skill: `sistema-diseno-ergonomia-ux`)
> **Fuente única en código:** `api/resources/css/tokens.css` + `api/resources/css/themes/theme-default.css` -> `api/public/css/theme-default.css` (`php artisan retoiguana:publicar-tema`) y norma `docs/sistema-diseno-visual.md`.
> **Regla absoluta:** Prohibido usar colores fuera de la Sección 1, exponer nombres de estructuras de BD (`vw_*`, `sp_*`, `trg_*`, `fn_*`, `cat_*`) en UI o crear formularios desacoplados de la Sección 2. Todo cambio visual debe registrar su versión en la Sección 4 con `[YYYY-MM-DD | SPEC-XXX]`.

---

## 1. Mapa Oficial de Colores y Tokens (`[2026-12-08 | PLAN-000]`)

### 1.1 Tokens Semánticos Principales (Claro `:root` / Oscuro `html.dark`)
| Token / Rol | Variable CSS / Clase Tailwind v4 | HEX Claro | HEX Oscuro | Uso Permitido y Contraste |
| :--- | :--- | :---: | :---: | :--- |
| **Primario Institucional (Navy TecNM)** | `var(--ri-primary)` / `bg-ri-primary`, `bg-primario` | `#11244D` | `#11244D` | Header oscuro, navegación principal, títulos de marca, botón secundario (WCAG AAA). |
| **Primario Secundario (Azul TecNM)** | `var(--ri-primary-light)` / `bg-primario-hover` | `#1B396A` | `#1B396A` | Borde superior de pestaña activa `.bs-tab-active` (claro), degradados institucionales. |
| **Primario Profundo** | `var(--ri-primary-dark)` / `bg-primario-oscuro` | `#080D1E` | `#080D1E` | Fondos oscuros de máximo contraste. |
| **Acento Institucional (Teal ITNN)** | `var(--ri-accent)` / `bg-ri-accent`, `bg-acento` (hover `--ri-accent-hover`) | `#0F766E` (`#0D9488`) | `#0F766E` (`#0D9488`) | Botón primario `.ri-btn-primary`, `:focus-visible`, enlaces activos, énfasis STEM (WCAG AA+). |
| **Oro Institucional / Ámbar** | `var(--ri-gold)` (`bg-destacado`) / `var(--ri-amber)` (`bg-ri-amber`) | `#FACC15` / `#F59E0B` | `#FACC15` / `#F59E0B` | CTAs sobre marino, premios, insignias y borde activo de pestaña en `html.dark` (`amber-400`). |
| **Verde Iguana (Mascota Tekí)** | `var(--ri-iguana)` / `bg-exito` (`iguana-600`) | `#458D1E` | `#458D1E` | Identidad Tekí, Ciencias Naturales y confirmaciones suaves. |
| **Guinda / Peligro Institucional** | `var(--ri-danger)` / `bg-ri-danger` (soft `--ri-danger-soft`) | `#9D2449` (`#FDF2F4`) | `#9D2449` | Errores de formulario, validaciones críticas y acciones destructivas. |
| **Semánticos (`success`/`warning`/`info`)** | `--ri-success` / `--ri-warning` / `--ri-info` | `#0F766E` / `#B45309` / `#1F5CAD` | `#0F766E` / `#B45309` / `#1F5CAD` | Badges y alertas (siempre acompañados de icono Heroicon + etiqueta textual). |
| **Superficies y Lienzo** | `--ri-canvas` / `--ri-surface` / `--ri-card-bg` (`bg-fondo`, `bg-superficie`) | `#F8FAFC` / `#FFFFFF` / `#FFFFFF` | `#0B1220` / `#1E293B` / `#1E293B` | Lienzo general, tarjetas `.ri-card` y modales `.ri-modal-shell` sin fatiga visual. |
| **Bordes (`subtle` / `base` / `strong`)** | `--ri-border-subtle` / `--ri-border` / `--ri-border-strong` (`border-borde`) | `#F1F5F9` / `#E2E8F0` / `#CBD5E1` | `#334155` / `#334155` / `#475569` | Contornos de inputs, tablas, separadores y modales. |
| **Jerarquía de Texto** | `--ri-text` / `--ri-text-secondary` / `--ri-text-muted` / `--ri-text-soft` | `#0F172A` / `#334155` / `#475569` / `#64748B` | `#F8FAFC` / `#E2E8F0` / `#CBD5E1` / `#94A3B8` | Lectura principal y subtítulos con contraste $\ge 4.5:1$ garantizado. |
| **Tintas Adaptativas (`*-ink`)** | `--ri-primary-ink` / `--ri-accent-ink` / `--ri-danger-ink` / `--ri-info-ink` | `#11244D` / `#0F766E` / `#9D2449` / `#1F5CAD` | `#93C5FD` / `#5EEAD4` / `#FDA4AF` / `#93C5FD` | Iconos y textos de acento legibles sobre tarjetas oscuras `#1E293B`. |
| **Design-Lock Estudio Visual v3.4** | `--tecnm-navy` / `--itnn-teal` / `--gold-accent` (`estudio-visual-v34.css`) | `#1B396A` / `#0F766E` / `#D4AF37` | `#1B396A` / `#0F766E` / `#D4AF37` | Paleta bloqueada exclusivamente para diplomas, Ribbon e inspector del Estudio v3.4. |

### 1.2 Escalas Institucionales `50–950` (`tokens.css`) y Tipografía Oficial
- **6 Escalas Tailwind (`50..950`):** `rey-*` (`#EEF4FF`..`#0D1D47`), `marino-*` (`#EEF3FB`..`#060F24`), `naranja-*` (`#FFF5ED`..`#401206`), `iguana-*` (`#F2FBEA`..`#122809`), `oro-*` (`#FFFBEA`..`#452002`), `cielo-*` (`#F2F8FF`..`#162A4B`). *(Excepción CSS inline permitida solo en `views/emails/**` y `views/exports/**` usando estos mismos HEX).*
- **Tipografía UI General:** Cuerpo/controles en **`Inter`** (`16px` base, `14px` tablas/sidebar); encabezados/KPIs en **`Montserrat`** (`600–900`). Prohibidas `Nunito`, `Lilita One`, `Kalam` y `Plus Jakarta Sans`.
- **Tipografía Estudio Visual v3.4:** 17 fuentes bloqueadas (8 Sans, 6 Serif, 2 Caligráficas, 1 Monoespaciada `JetBrains Mono` para folios/hashes) en `/fonts/studio/*.woff2`.

---

## 2. Estándar de Formularios Acoplados, Modales y SEPOMEX
- **Modal Institucional Acoplado (`.ri-modal-shell`, modelo *Editar Información del Plantel EMS*):**
  1. Encabezado limpio (`.ri-modal-header`) con título `.ri-modal-title` + subtítulo `.ri-modal-subtitle` y botón de cierre `×` (`.ri-modal-close`), con `role="dialog" aria-modal="true"`.
  2. Pestañas Wizard-Tab tipo carpeta acopladas sin brecha (`<x-wizard-tabs>` / `ul.bs-nav-tabs` con `-mb-px` y `.bs-tab-active` fundida al contenedor `.bs-tab-panel-wrapper`), validación por paso (`novalidate`).
  3. Botonera `.ri-modal-footer` (`Cancelar` `.ri-btn-outline` a la izquierda; `Anterior`/`Siguiente` `.ri-btn-secondary` + acción única `.ri-btn-primary` con bloqueo anti-doble envío a la derecha).
- **Domicilio Predeterminado Obligatorio (`<x-buscador-domicilio-sepomex>`):** Omnibox único (`sepomex-unificado.js`, 100% CSP-safe) para toda entidad con `codigo_postal` e `id_asentamiento`, seguido de `Calle`, `Número` y `Número interior (opcional)`.
- **Data-Grid Institucional (`.ri-datagrid-footer` + `ri-datagrid.js`):** Paginación obligatoria en tablas dinámicas (selector vigente `10/20/30` filas desde `PLA-135`).

---

## 3. Ergonomía Funcional, Psicológica e Interactividad Inteligente
- **Cero filtración técnica en UI:** Prohibido mostrar nombres de vistas (`vw_*`), SPs (`sp_*`), triggers (`trg_*`), funciones (`fn_*`) o tablas (`cat_*`) en etiquetas, tarjetas, gráficas, errores (`ErrorSeguro`) o comentarios HTML.
- **Carga cognitiva baja e iconografía inequívoca:** Máximo 1 objetivo principal por paso/pestaña; iconos SVG descriptivos (Heroicons; ej. Ojo abierto/tachado, Candado resaltado solo al bloquear, Papelera).
- **Neuro-inclusión en Misión Instinto L1/L2:** Viewport Lock absoluto (`h-dvh w-screen overflow-hidden`), cero contadores `n/N`, cero porcentajes `%`, cero cronómetros visibles, lenguaje no clínico (cero etiquetas IQ/TDAH/autismo/dislexia), modo lectura dislexia y TTS activos.
- **Preferencias registradas del usuario (y pendientes detectados en `docs/gemini-code-1796322577125.md`):**
  - `[Base PLA-133/139]` `landing-home` y `login-home` (split 70/30 sin scroll) aprobados y `BLOQUEADOS`.
  - `[Base PLA-145/148/149]` Todos los modales usan pestañas Wizard-Tab acopladas tipo carpeta y omnibox `<x-buscador-domicilio-sepomex>`.
  - `[Base PLA-160/161/162]` Estudio de Plantillas con editor oculto por defecto, apertura desde DataGrid con miniaturas, barra contextual flotante de edición inline e iconos SVG descriptivos.
  - `[Cumplido SPEC-003]` Grid proporcional (`span="xs|sm|md|lg|full"`) + icono Heroicon interno (`<x-ui.input>`, `<x-ui.select>`, `<x-ui.textarea>`, `<x-ui.heroicon>`), protección anti-doble envío / dirty-state (`ri-form-guard.js`) y componente único Drag & Drop (`<x-ui.image-dropzone>` + `ImagenInstitucionalService` con validación binaria/canal alfa/WebP).

---

## 4. Registro de Versionamiento por Elemento y Pantalla
| Elemento / Pantalla | Ruta / Archivo Base Real | Versión Actual | Estado | Último Cambio (`Fecha \| SPEC`) | Notas de Ergonomía / Diseño |
| :--- | :--- | :---: | :---: | :--- | :--- |
| `tokens-y-tema-global` | `api/resources/css/tokens.css`, `api/resources/css/themes/theme-default.css`, `public/css/theme-default.css`, `public/css/fonts-locales.css` | `v1.4.0` | `ACTIVO` | `2026-12-16 \| SPEC-038` | Paleta `--ri-*`, blindaje `.fas.hidden`/`.ri-opt-check`/`.is-selected .ri-opt-check`, contenedor oficial de vista previa Carta sin recorte (`.ri-doc-preview-shell` / `.ri-doc-preview-frame` `min-height: 1056px`) publicado desde fuente única (`retoiguana:publicar-tema --check` = 0) y catálogo Heroicons ampliado. |
| `landing-home` | `/` (`api/resources/views/livewire/paginas/inicio.blade.php`) | `v1.0.0` | `BLOQUEADO` | `2026-12-08 \| PLAN-000` | Zero-scroll hero, carrusel separado y mapa footer (`PLA-139`). |
| `login-home` | `/login` (`api/resources/views/auth/login_plataforma.blade.php`) | `v1.0.0` | `BLOQUEADO` | `2026-12-08 \| PLAN-000` | Split 70/30 sin scroll, CSP Nonce estricto (`PLA-133`). |
| `dashboard-shell` | `/dashboard` (`layouts/dashboard.blade.php`, `dashboard-shell.js`) | `v1.0.0` | `ACTIVO` | `2026-12-08 \| PLAN-000` | Topbar `4rem`, sidebar colapsable `296px/70px`, modo claro/oscuro. |
| `kit-formularios-base` | `components/ui/{heroicon,input,select,textarea,output,action-icon,image-dropzone}.blade.php`, `wizard-tabs.blade.php`, `buscador-domicilio-sepomex.blade.php`, `ri-form-guard.js`, `ri-image-dropzone.js` | `v2.0.0` | `ACTIVO` | `2026-12-15 \| SPEC-021` | **Estándar obligatorio por defecto:** todo `input`, `select`, `textarea` y `output` lleva Heroicon semántico interno (`.ri-input-icon-wrap` + `<x-ui.heroicon>`); toda acción en DataGrid usa botón iconográfico `<x-ui.action-icon>` (`pencil-square`, `trash`, `check-badge`, `x-circle`, `arrow-path`) con `title` y `aria-label` en lugar de textos repetitivos; cero campos duplicados cuando existe un DataGrid normalizado. |
| `datagrid-institucional` | `partials/ri-datagrid-footer.blade.php`, `public/js/core/ri-datagrid.js` | `v1.1.0` | `ACTIVO` | `2026-12-15 \| SPEC-021` | Paginación `10/20/30` (`PLA-135`) + columna de acciones exclusivamente iconográfica (Heroicons `w-8 h-8` con tooltip accesible). |
| `sala-examen-competitivo` | `dashboard/modulos/seccion_aplicacion_fase1.blade.php`, `sala-examen-dashboard.js` | `v1.3.0` | `ACTIVO` | `2026-12-16 \| SPEC-036` | Badge en cabecera (`Requiere evidencia`/`Evidencia sellada`), resumen lateral + salto rápido a evidencia pendiente, bloqueo backend HTTP `422` si faltan evidencias al cierre manual, progreso por eje (`X/Y`), guía automática al siguiente eje y reanudación exacta donde se quedó. |
| `editor-publicaciones` | `publicaciones/editor_publicaciones_v34.blade.php`, `seccion_publicaciones_combo.blade.php`, `noticia-editorial.blade.php`, `publicaciones-v34.js`, `publicaciones-v34.css`, `public/images/marcos/marco_oficial_publicacion.svg` | `v2.4.0` (`v3.4`) | `ACTIVO` | `2026-12-16 \| SPEC-035` | Workspace estilo Word a ancho completo (cinta Ribbon con grupos/iconos SVG, tipografías, resaltado, interlineado, tablas, regla horizontal, escritorio gris + hoja Carta, barra de estado y conmutador `Hoja Word`/`Dividida`/`Vista Previa`) + resolución de imágenes en subruta XAMPP (`base_url`/`asset()`). |
| `comites-evaluacion` | `dashboard/modulos/seccion_comites_evaluacion.blade.php`, `public/js/modulos/comites-evaluacion.js`, `ComitesEvaluacionController.php` | `v1.0.0` | `ACTIVO` | `2026-12-16 \| SPEC-035` | Módulo SPA de conformación de Comités de Evaluación por convocatoria y eje temático con KPIs, filtro por ámbito/eje, exclusión de plantel por adscripción, Heroicons v2.0.0 y `0` `.innerHTML`. |
| `reportes-ejecutivos` | `dashboard/modulos/seccion_reportes_ejecutivos.blade.php`, `modulo_dinamico.blade.php` | `v1.0.0` | `ACTIVO` | `2026-12-15 \| SPEC-022` | Semáforo de verificación de información requisitada (`es_sandbox = 0` vs Sandbox), catálogo de 5 reportes ejecutivos con acciones Heroicon (Excel/CSV/PDF) y tablas vivas por eje y plantel. |
| `editor-reconocimientos` | `reconocimientos/estudio_visual_v34.blade.php`, `seccion_plantillas_documentos.blade.php`, `public/js/modulos/estudio-plantillas-unificado.js`, `DocumentRenderService.php`, `DynamicTokenHydratorService.php`, `PsicometricoEstudianteController.php`, `partials/centro-documentos-alumno.blade.php`, `seccion_reconocimiento_alumno.blade.php`, `storage/plantillas_media/oficiales/*` | `v1.6.0` (`v3.6`) | `ACTIVO` | `2026-12-16 \| SPEC-038` | `parseSchema()` garantiza carga/guardado fiel de `page_config.background_image` en lienzo y miniaturas del catálogo; Pestaña 4 integra selector rápido TecNM, subida directa, ajuste (`fill`/`cover`/`contain`), opacidad y retiro de fondo; `appendRichTextSafely` CSP-safe; vista previa alumno a altura completa (`1056px`) y firma del director RGBA 100 % transparente (`alpha=127`). |
| `verificador-publico-qr` | `/verificar-documento/{folio?}` y `/constancia` (`publico/verificar_documento.blade.php`, `verificar-documento-v34.css`, `QrVerificationController.php`, `RetoIguanaDocumentosBridgeAdapter.php`) | `v1.2.0` (`v3.4`) | `PROTEGIDO` | `2026-12-16 \| SPEC-038` | Validación multi-variante (ASCII-HEX + folio legible) en `vw_verificacion_publica_documentos`, `vw_documentos_expedidos_detalle` y `vw_mision_instinto_pase_oficial`; distinción visual `ENTORNO SANDBOX · PRUEBA` (`.badge-sandbox` + `.sandbox-notice`) en estados `VIGENTE` y `RECTIFICADO`; 100 % CSP-safe y cero exposición CURP/DRM. |
| `mision-instinto-l1-l2` | `seccion_mision_instinto.blade.php`, `seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`, `public/css/mision-instinto-consola.css`, `public/js/mision-instinto/{engine,neuro-inclusion,consola-dashboard,test-vocacional,test-iq}.js`, `public/images/teki/teki-likert-{a,b,c,d}.webp`, `public/images/tests/iq/*.svg` | `v1.6.0` | `ACTIVO` | `2026-12-16 \| SPEC-037` | 100 % CSP-safe en ambos tests, 4 retratos reales expresivos de Tekí con escala juvenil natural, 1 sola paloma activa (`.ri-opt-check`), ancho completo 0 scroll, autoguardado/reanudación y Test IQ enriquecido con 30 diagramas SVG vectoriales institucionales (10 preguntas visuales + 20 opciones visuales en 5 reactivos gráficos). |
