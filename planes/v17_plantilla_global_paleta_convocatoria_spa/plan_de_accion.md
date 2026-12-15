# Plan de Acción - PLA-017: Plantilla Global de Colores y Estilo (Paleta Convocatoria 2027), Layout Maestro de 3 Secciones con Navegación SPA y Paneles Filament a Ancho Completo

## 1. Identificación y Metadatos
* **Identificador**: PLA-017
* **Versión**: v1.0
* **Fecha de Planificación y Ejecución**: 2026-10-16
* **Agentes Responsables**: `orquestador` (Coordinación), `disenador-ui-ux` (Design tokens, paleta y accesibilidad), `frontend-livewire-filament` (Layout maestro, páginas Livewire, tema Filament), `backend-laravel` (Rutas y componentes de página), `qa-tester` (Pruebas automatizadas), `devops` (Compilación Vite / Tailwind v4).

---

## 2. Contexto
* Las vistas usaban **Tailwind por CDN** (`cdn.tailwindcss.com`) con configuraciones `tailwind.config` duplicadas y divergentes en cada archivo (teal, lima, navy), sin una fuente única de verdad de estilos.
* La landing (`/`) era una vista Blade aislada con anclas internas; no existía navegación SPA ni layout maestro compartido.
* Los paneles Filament (`/admin`, `/director`) usaban colores genéricos (`Color::Teal`, `Color::Amber`), ancho limitado y navegación lateral.
* El usuario solicita reconstruir la estructura con la **paleta oficial del póster** `docs/Convocatoria_.png` para landing y plataforma.

> **Decisión de diseño**: la paleta del póster de la Convocatoria 2027 (azul rey, azul marino, naranja, verde iguana, amarillo oro, celeste) sustituye a la paleta Teal `#0F766E` declarada en `disenador-ui-ux`, por instrucción expresa del usuario. Se mantienen alias heredados (`itnn-*`, `iguana-*`, `teal-*`) para no romper vistas existentes.

---

## 3. Objetivos Fundamentales
1. **Plantilla global de colores y estilo** en un único archivo de tokens (`resources/css/tokens.css`) consumido por el portal público y por el tema de Filament.
2. **Layout maestro de 3 secciones** (`resources/views/components/layouts/app.blade.php`): encabezado de doble nivel (logotipos + menú), cuerpo 100% ancho (`w-full max-w-none`) y pie anclado (`mt-auto`).
3. **Navegación SPA** con `wire:navigate` en todos los enlaces internos del portal; enlaces externos con `target="_blank" rel="noopener noreferrer"` y un interceptor global para contenido dinámico (MySQL).
4. **Paneles Filament** con `maxContentWidth(Width::Full)`, `spa()`, `topNavigation()`, franja de logotipos (`TOPBAR_BEFORE`) y pie institucional (`FOOTER`).
5. **Migración de CDN a Vite** (Tailwind v4 compilado) en el portal, autenticación y layout de plataforma.

---

## 4. Paleta Oficial (extraída del póster)

| Token | Hex base (500/600) | Uso |
|---|---|---|
| `rey` (Azul Rey) | `#1A4FD6` | Primario, cintas de sección, botones |
| `marino` (Azul Marino) | `#11244D` | Barra de menú, pie, fondos oscuros de plataforma |
| `naranja` | `#F7650F` | Acentos, numerales, categoría Económico-Administrativa, fase intermedia |
| `iguana` (Verde Iguana) | `#5BB12A` | Éxito, categoría Ciencias Naturales, Fase 2 |
| `oro` (Amarillo Oro) | `#FFC81F` | CTA principal (texto marino, contraste AAA), indicador activo |
| `cielo` (Celeste) | `#E3F0FF` | Fondos claros y superficies |

Tipografía: **Lilita One** (titulares tipo póster), **Nunito** (texto), **Kalam** (lema manuscrito).

---

## 5. Entregables e Implementación
1. **Design tokens**: `resources/css/tokens.css` (escalas 50–950, tokens semánticos, fuentes).
2. **Hoja global**: `resources/css/app.css` (componentes `ri-*`, alias heredados, compatibilidad v3→v4, animaciones con `prefers-reduced-motion`).
3. **JS global**: `resources/js/app.js` (interceptor de enlaces externos en `DOMContentLoaded`, `livewire:navigated` y mutaciones del DOM).
4. **Layout maestro**: `components/layouts/app.blade.php` + parciales `partials/encabezado-logos`, `partials/menu-principal`, `partials/pie-institucional`.
5. **Layout de plataforma**: `layouts/app.blade.php` (sala de examen, activación de cuenta, evaluación vocacional) sin menú de navegación para no distraer durante el examen.
6. **Páginas Livewire** (`App\Livewire\Paginas`): `Inicio`, `BasesConvocatoria`, `Categorias`, `Cronograma`, `Premiacion`, `AvisoPrivacidad`, `TerminosUso`, `Contacto`.
7. **Rutas**: `/` (`inicio`), `/convocatoria`, `/categorias`, `/cronograma`, `/premiacion`, `/aviso-de-privacidad`, `/terminos-de-uso`, `/contacto`.
8. **Filament**: tema `resources/css/filament/tema-reto-iguana.css` + `AdminPanelProvider` y `DirectorPanelProvider` actualizados.
9. **Pruebas**: `tests/Feature/PlantillaGlobalNavegacionSpaTest.php`.

---

## 6. Reglas Aplicables y DoD
* Sin cambios de esquema de BD (no aplica autoincrementales / ENUM / JSON).
* Nombres de vistas, componentes, clases CSS (`ri-*`) y rutas en español.
* No se exponen datos sensibles; enlaces externos con `noopener noreferrer`.
* Sin módulos InnovaTec.
* Enlaces que cambian de "shell" (portal ↔ login ↔ Filament) usan recarga completa para evitar mezcla de hojas de estilo.

---

## 7. Riesgos y Mitigaciones
* `@vite` requiere `npm run build` en cada despliegue (`public/build/manifest.json` generado y validado con éxito).
* Vistas heredadas con Tailwind CDN (dashboards JS, PDF) quedan fuera de esta fase y aisladas sin conflicto.
* Redes sociales del pie tomadas del póster (`@ITNNayaritOficial`): centralizadas en `config/portal.php` para fácil ajuste.

---

## 8. Resultados de Validación y Estado
* **Suite de Pruebas Automatizadas**: `tests/Feature/PlantillaGlobalNavegacionSpaTest.php` ejecutada exitosamente con **8 tests y 48 aserciones (100% OK)**.
* **Compilación de Assets**: Vite v7 + Tailwind v4 compiló `public/build/assets/app-BSzu7wMZ.css` (142 KB) y `public/build/assets/app-DJuEAThC.js` (52 KB).
* **Estado Final**: **Completado y Verificado**.

