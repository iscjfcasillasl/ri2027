# Sistema de Diseño Visual Único — Plataforma Reto Iguana ITNN

> **PLA-041** · Documento normativo de la identidad visual institucional.
> Aplica a **todo** el proyecto: portal público (Livewire/Blade), autenticación,
> dashboards, sala de examen, correos, PDFs y paneles Filament. Cualquier
> excepción debe justificarse aquí y en el plan de acción.

---

## 1. Fuentes únicas de verdad

| Capa | Archivo | Responsabilidad |
|---|---|---|
| Tokens (paleta, semánticos claro/oscuro, tipografía, radios, sombras) | `api/resources/css/tokens.css` | **Única** definición de valores de color. |
| Componentes heredables (shell, tarjetas, botones, inputs, badges, alertas, tablas, auth) | `api/resources/css/themes/theme-default.css` | Clases reutilizables; **cero** hexadecimales sueltos. |
| Compilación Tailwind/Vite | `api/resources/css/app.css` | `@import` de los dos anteriores. |
| Bundle servido a vistas legacy / tests visuales | `api/public/css/theme-default.css` | **Generado**; nunca se edita a mano. |
| Generador | `php artisan retoiguana:publicar-tema` (`--check` para CI) | Concatena tokens + tema → public. |

**Regla:** un cambio de identidad visual se hace en `tokens.css` y/o
`theme-default.css`, se ejecuta `php artisan retoiguana:publicar-tema` y
`npm run build` en `api/`. Los archivos generados (`public/css/theme-default.css`,
`public/build/**`) no se editan.

---

## 2. Paleta canónica y roles

Paleta oficial extraída del póster de la convocatoria (`docs/Convocatoria_.png`),
con los acentos institucionales de `AGENTS.md` (teal `#0F766E`, amarillo `#FACC15`).

| Rol | Token | Valor | Uso |
|---|---|---|---|
| Primario (navegación/profundo) | `--ri-primary` | `#11244d` | Barra de menú, sidebar oscuro, títulos de marca, footer. |
| Primario claro | `--ri-primary-light` | `#1b396a` | Degradados, hover, encabezados. |
| Acento institucional | `--ri-accent` | `#0f766e` | Botones primarios, iconos, enlaces, foco, sidebar activo (claro). |
| Acento hover | `--ri-accent-hover` | `#0d9488` | Estados hover del acento. |
| Amarillo institucional | `--ri-gold` | `#facc15` | CTA sobre navy, iconos de navegación, premios. |
| Ámbar de estado | `--ri-amber` | `#f59e0b` | Advertencias, bordes de énfasis. |
| Verde iguana | `--ri-iguana` | `#458d1e` | Mascota, Ciencias Naturales, confirmaciones suaves. |
| Guinda institucional | `--ri-danger` | `#9d2449` | Errores, acciones destructivas. |
| Azul rey / naranja / celeste | `--ri-rey-*`, `--ri-naranja-*`, `--ri-cielo-*` | escalas | Secciones del póster, ilustraciones, fondos informativos. |

Escalas completas (`rey`, `marino`, `naranja`, `iguana`, `oro`, `cielo`, 50→950)
disponibles como utilidades Tailwind (`bg-marino-800`, `text-oro-400`, …).

**Prohibido** en vistas nuevas: hex sueltos de interfaz (`#142340`, `#1b396a`,
`style="background: #..."`, `!important` cromático). Usar tokens o clases del tema.

---

## 3. Modo claro y modo oscuro

- **Claro (default):** header, sidebar y contenido en `#FFFFFF`; lienzo
  `--ri-canvas` (`#f8fafc`); acentos teal/azul; texto `#0f172a`.
- **Oscuro (`html.dark`):** header y sidebar en `--ri-primary` (`#11244d`);
  texto e iconos claros (`#ffffff`, `#2dd4bf`, `#facc15`); **contenido en
  off-white** (`#f8fafc`) según PLA-040; tarjetas blancas con borde slate.
- Persistencia: `localStorage.theme_mode` (`light|dark|system`) + sincronización
  con `/usuario/preferencias`; script anti-FOUC en los layouts.
- La **paleta dinámica por convocatoria** (`PerfilColorConvocatoria`) sólo puede
  sobreescribir acentos (`--ri-primary`, `--ri-accent`, `--ri-gold`, `--ri-amber`);
  **nunca** `--ri-header-*` ni `--ri-sidebar-*`, para no romper los esquemas
  claro/oscuro.

---

## 4. Tipografía

| Uso | Token | Fuente |
|---|---|---|
| Texto general, UI, formularios | `--ri-font-sans` | **Inter** (400–800) |
| Títulos, marca, métricas | `--ri-font-heading` / `--ri-font-display` | **Montserrat** (600–900) |

Cargar únicamente Inter + Montserrat (Google Fonts) en **todos** los layouts.
Quedan retiradas para la interfaz: Nunito, Lilita One, Kalam y Plus Jakarta Sans
(sólo podrán usarse dentro de ilustraciones/PDF institucionales ya aprobados).
Tamaño base 16px; cuerpo de tablas 14px; sidebar 14px; iconografía Heroicons 24px
(SVG locales) o Font Awesome sólo como apoyo puntual.

---

## 5. Estructura y componentes

Clases disponibles en `theme-default.css` (usar antes que Tailwind ad-hoc):

- **Shell:** `ri-page`, `ri-main`, `ri-logo-strip`, `ri-nav-principal`,
  `ri-nav-link`, `ri-nav-icon`, `topbar-header`, `sidebar-institucional`,
  `ri-footer`.
- **Encabezados:** `ri-page-header`, `ri-page-kicker`, `ri-page-title`,
  `ri-page-subtitle`, `ri-section-title`, `ri-section-kicker`, `ri-divider`.
- **Superficies:** `ri-card`, `ri-card-flat`, `ri-card-header`, `ri-card-body`,
  `ri-stat-card`, `ri-stat-value`, `ri-stat-label`, `theme-card` (legacy).
- **Formularios:** `ri-field`, `ri-label`, `ri-input`, `ri-select`, `ri-textarea`,
  `ri-help`, `ri-error`, `ri-btn`, `ri-btn-primary`, `ri-btn-secondary`,
  `ri-btn-gold`, `ri-btn-outline`, `ri-btn-ghost`, `ri-btn-danger`.
  Para inputs con icono usar **`ri-input--icon-left`** y **`ri-input--icon-right`**
  (reservan el espacio del icono; las utilidades `pl-*`/`pr-*` no bastan porque
  esta hoja es CSS sin capa y gana en cascada — corregido en PLA-044).
- **Autenticación:** `ri-auth-card`, `ri-auth-header`, `ri-auth-body`,
  `ri-auth-footer` para Recuperación y Restablecimiento; el **Login home** usa
  el layout split `login-shell`/`login-hero`/`login-panel` (PLA-043/044).
- **Datos:** `ri-table`, `ri-badge` (+ `-primary`, `-accent`, `-gold`,
  `-danger`, `-muted`), `ri-chip`, `ri-alert` (+ `-success`, `-warning`,
  `-danger`, `-info`), `ri-empty`, `ri-empty-title`, `ri-tabs`, `ri-tab`.

### Layouts (un único shell por experiencia)

| Experiencia | Layout | Notas |
|---|---|---|
| Portal público | `resources/views/components/layouts/app.blade.php` | Franja de logos (TecNM + ITNN) + barra navy + footer. |
| **Login / acceso a plataforma** | `resources/views/components/layouts/auth.blade.php` | **Split-screen sin scroll** (PLA-043/044/045): hero izquierdo con la imagen de la convocatoria (nítida arriba + `login-hero__scrim`) y **tarjeta glass** `login-hero__card` con el logo del evento transparente, título, subtítulo y chips de estado (`login-hero__chip`); panel derecho `login-panel` angosto (29–31 %) con icono ITNN + distintivo de seguridad, formulario con etiquetas `login-label`, inputs `ri-input--icon-left/right`, botón con profundidad, enlaces con iconos y nota de conexión segura. En móvil se oculta el hero y se muestran ambos logos. Capturas en `docs/capturas/login-home-2027-*.png`. |
| Dashboard institucional | `resources/views/layouts/dashboard.blade.php` | Header + sidebar (full-height) + contenido off-white/blanco. |
| Sala de examen | `resources/views/layouts/app.blade.php` | Shell sobrio protegido, misma tipografía/paleta navy. |
| Paneles Filament (admin/director) | `AdminPanelProvider` / `DirectorPanelProvider` | Carga `theme-default.css` por `HEAD_START`; estilos sólo por variables. |

Los layouts **no** contienen bloques `<style>` con colores: sólo estructura
(layout de sidebar, transiciones) referenciando `var(--ri-*)` cuando es necesario.
Los estilos de componente viven en `theme-default.css`.

---

## 6. Logos y activos institucionales

Rutas oficiales únicas en `api/public/images/logos/`:

| Archivo | Uso | Alt obligatorio |
|---|---|---|
| `logo-tecnm.png` | TecNM (izquierda) | `Tecnológico Nacional de México` |
| `logo_itnn.png` | ITNN (a la derecha del TecNM) | `Instituto Tecnológico del Norte de Nayarit` |
| `logo-reto-iguana.png` | Marca Reto Iguana 2027 (derecha) | `Reto Iguana 2027` |

- Altura consistente en franja de logos: 36–44 px (TecNM/ITNN) y 40–48 px
  (Reto Iguana), `object-contain`, sin deformar proporción.
- Prohibido referenciar duplicados (`public/img/TecNM.png`,
  `public/img/logo_reto_iguana_oficial.png`, `public/img/logo_itnn*.png`) en
  vistas nuevas; los respaldos históricos se conservan sin uso.
- Imágenes de convocatoria/banner salen de `convocatorias`/`identidad_institucional`
  vía los servicios existentes, con fallback a `public/img/convocatoria_2027.png`.

---

## 7. Accesibilidad (WCAG 2.1 AA)

- Contraste mínimo 4.5:1 en texto normal y 3:1 en texto grande/iconos.
- Nunca texto blanco sobre fondos claros ni gris claro sobre blanco.
- Foco visible con `--ri-focus-ring`; navegación por teclado en sidebar/menús.
- `aria-label` en botones icónicos; `alt` descriptivo en logos e imágenes.
- Respetar `prefers-reduced-motion` en animaciones no esenciales.

---

## 8. Excepciones documentadas

- `resources/views/emails/**`: requieren CSS inline por compatibilidad de
  clientes de correo. Deben usar **exactamente** los valores de esta paleta.
- `resources/views/exports/**` y vistas PDF (DomPDF): CSS inline/limitado por
  el motor de PDF; usan la misma paleta e identidad.
- `resources/views/dashboard/reconocimiento*.blade.php`: documentos oficiales
  con arte propio aprobado (firmas, sellos, QR); la tipografía/paleta se alinea,
  pero el arte del diploma se respeta.

---

## 9. Validación

1. `php artisan retoiguana:publicar-tema --check` → bundle sincronizado.
2. `npm run build` (en `api/`) → Tailwind compila sin errores.
3. Test de guardia `tests/Feature/HomogeneizacionVisualConfiguracionTest.php`
   (PLA-041) → falla si una vista de interfaz introduce hex fuera de la lista
   de excepciones o si `theme-default.css` se desfasa.
4. `php artisan test` → suite completa en verde con la BD `reto_iguanas`.

---

## 10. Migración rápida desde el diseño anterior

| Legado | Reemplazo |
|---|---|
| `#142340`, `#0a1122`, `#0b132b` (navy ad-hoc) | `var(--ri-primary)` / `var(--ri-sidebar-bg)` |
| `#1b396a` (azul TecNM) | `var(--ri-primary-light)` |
| `#1b396a`, `#0284c7`, `#2563eb` en botones | `ri-btn-primary` / `var(--ri-accent)` |
| `#0f766e`, `#14b8a6`, `#059669` | `var(--ri-accent)` / `var(--ri-accent-hover)` |
| `#f59e0b`, `#fbbf24`, `#d97706` | `var(--ri-amber)` |
| `#facc15`, `#ffc81f` | `var(--ri-gold)` / `var(--ri-oro-400)` |
| `#9d2449` | `var(--ri-danger)` |
| `style="background:#...!important"` | clase del tema (`ri-nav-principal`, `sidebar-institucional`, …) |
| Gradientes inline `#11244d → #0f766e` | `ri-page-header` (usa tokens) |
| `bg-slate-950`, `bg-slate-900` (sala examen) | `var(--ri-marino-950)` / `var(--ri-marino-900)` |
| `font-family: 'Lilita One' / Nunito` | `--ri-font-heading` / `--ri-font-sans` |

---

## 11. Estado

- **Vigente desde:** 2026-10-22 · PLA-041.
- **Ámbito:** todo el proyecto (`api/resources/views/**`, `api/resources/css/**`,
  paneles Filament, layouts y correos/PDF como excepción).
- **Validación automática activa:** `HomogeneizacionVisualConfiguracionTest`
  (8 casos: bundle sincronizado, tokens canónicos, BD `reto_iguanas`, URL sin
  `ciencias-basicas`, cero hex heredados, cero fuentes retiradas y estructura de
  layouts/auth) + `retoiguana:publicar-tema --check`.
- **Resultado PLA-041:** suite completa 221 tests en verde sobre `reto_iguanas`
  (ver `planes/v41_homogeneizacion_visual_configuracion_reto_iguanas/reporte_qa.md`).
- **Deuda de transición:** aliases `--primary`/`--color-*`/`--sidebar-bg` en
  `partials/estilos-paleta-convocatoria.blade.php`; retirar cuando ninguna vista
  los consuma.

---

## 12. Regla de Diseño para Data-Grids y Tablas Interactivas (PLA-069)

En cumplimiento a las directrices de ergonomía visual y desempeño del sistema, **todo Data-Grid o tabla interactiva con colección de datos de tamaño variable debe aplicar obligatoriamente**:

1. **Paginación Obligatoria**:
   - Queda estrictamente prohibido el renderizado masivo no paginado que genere scrolls verticales infinitos en el navegador.
   - Toda tabla interactiva debe incorporar el pie institucional `.ri-datagrid-footer`.

2. **Selector de Filas por Página Configurable por el Usuario**:
   - Cada data-grid debe ofrecer un selector de filas por página (`.ri-datagrid-per-page`) donde el usuario pueda elegir a su propio criterio la cantidad de registros visibles:
     - Opciones canónicas obligatorias: **`10`**, **`25`**, **`50`**, **`100`** filas por página.
     - Valor predeterminado recomendado: `10` o `25` según la densidad de información de la tabla.

3. **Resumen Métrico y Navegación**:
   - Resumen numérico claro (`.ri-datagrid-info`): *"Mostrando {desde} a {hasta} de {total} registros"*.
   - Botonera de paginación (`.ri-datagrid-pagination`):
     - Botón "Anterior" (`.ri-pagination-btn`): con icono `fa-chevron-left`, deshabilitado en página 1.
     - Indicador o botones de página: indicador destacado con token `--ri-accent` o `--ri-primary`.
     - Botón "Siguiente" (`.ri-pagination-btn`): con icono `fa-chevron-right`, deshabilitado en la última página.

4. **Clases CSS Canónicas del Tema**:
   - `.ri-datagrid-footer`: pie de tabla responsivo flex (`flex-col sm:flex-row items-center justify-between`).
   - `.ri-datagrid-per-page`: bloque contenedor con etiqueta y `ri-select` compacto.
   - `.ri-datagrid-info`: texto semántico informativo con números en fuente monoespaciada de alto contraste.
   - `.ri-datagrid-pagination`: contenedor de controles de navegación con bordes y estados `:hover`/`:disabled`.

