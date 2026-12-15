# Plan de Acción - PLA-044
# Ajustes del Login Home: Panel Más Angosto, Iconos en Inputs, Claridad del Póster y Logo del Evento Sin Fondo

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-044`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `qa-tester`
- **Estado**: Completado (2026-10-22)
- **Plan base**: `PLA-043` (login split-screen)
- **Documentación asociada**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)

---

## 1. Contexto

Sobre el login split-screen de PLA-043, el usuario solicitó cuatro ajustes concretos:
(1) **hacer más angosto** el área del formulario (panel derecho);
(2) **corregir la superposición de los iconos** en los inputs del formulario;
(3) **dar más claridad** al póster del evento y su imagen de fondo;
(4) mostrar **el logo del evento sin fondo y más grande**.

## 2. Objetivo

Refinar la composición del login home para que el formulario ocupe menos ancho, los inputs
se lean sin solapamientos, el póster se aprecie con claridad y el logo de Reto Iguana
destaque sin caja blanca, manteniendo cero scroll y la identidad PLA-041.

## 3. Metas

1. Panel de acceso del 40 % al **29–31 %** del ancho (340 px de contenido).
2. Iconos de input con espacio reservado propio (sin superponerse al texto/placeholder).
3. Póster visible/nítido en la parte superior del hero y texto legible sobre un scrim local.
4. Logo del evento transparente, sin chip blanco y a 112–128 px.
5. Sin scroll y sin desbordes en escritorio, portátil y móvil.
6. Pruebas y capturas actualizadas.

## 4. Alcance

- `api/resources/views/auth/login_plataforma.blade.php` (panel, hero, inputs, logo).
- `api/resources/css/themes/theme-default.css` (`login-hero__media`, `login-hero__veil`,
  `login-hero__scrim`, `login-hero__title`, `login-hero__subtitle`,
  `ri-input--icon-left`, `ri-input--icon-right`).
- `docs/sistema-diseno-visual.md`, capturas en `docs/capturas/` y bitácora.
- Verificación visual y de layout por Chrome DevTools Protocol (CDP).

## 5. Fuera de alcance

Flujo de autenticación (`LoginWebController`), MFA, OAuth, recuperación/restablecimiento,
modelo de datos y reglas de negocio.

## 6. Reglas aplicables

- Sistema de diseño PLA-041: tokens `--ri-*`, Inter + Montserrat, sin hex de interfaz.
- Accesibilidad: contraste del texto sobre imagen, foco visible, `aria-label`.
- Respuesta sin scroll (`100dvh`, `overflow-hidden`) y sin desbordes horizontales.

## 7. Entregables

1. Login con panel angosto y formulario a 340 px.
2. Clases de reserva de icono en inputs aplicadas y documentadas.
3. Hero con póster nítido arriba + scrim inferior (`login-hero__scrim`) y texto legible.
4. Logo del evento transparente y mayor (`h-28`/`h-32`, sin chip).
5. Capturas actualizadas: `login-home-2027-desktop.png` (1708×960),
   `desktop-wide.png` (1883×850), `laptop.png` (1366×768), `mobile.png` (390×844).
6. Este plan + entrada `PLA-044` en la bitácora.

## 8. Implementación

1. **Panel angosto**: grid `lg:grid-cols-[1fr_minmax(350px,31%)] xl:grid-cols-[1fr_minmax(380px,29%)]`;
   contenido interno `max-w-[340px]`.
2. **Iconos en inputs**: se detectó que `.ri-input` (CSS sin capa) vencía a las utilidades
   `pl-9`/`pr-10` de Tailwind, por lo que el icono se encimaba al placeholder. Se añadieron
   `.ri-input--icon-left` (padding-left 2.55rem) y `.ri-input--icon-right` (padding-right),
   aplicadas a los campos de identificador y contraseña.
3. **Claridad del póster**: `login-hero__media` con `blur(0.8px) brightness(.97)` y
   `object-position: center 12%`; velo general suave (30 %→18 %) para que la parte superior
   del póster se aprecie; `login-hero__scrim` (70 % inferior, navy 97 %→transparente) para
   garantizar la legibilidad del bloque inferior.
4. **Logo del evento**: se retiró el contenedor blanco (`login-hero__brand`) y el logo
   transparente (`logo-reto-iguana.png`, RGBA con 40.9 % de píxeles transparentes) se muestra
   directo sobre el scrim a `h-28` (móvil/escritorio) y `h-32` en `xl`, con `drop-shadow`.
5. **Composición**: bloque de identidad y pie anclados abajo (`mt-auto`) para dejar libre la
   parte superior del póster; título y subtítulo con `text-shadow` institucional.
6. **Ajuste fino**: botón de Google a 11 px para mantenerse en una sola línea en el panel angosto.

## 9. Pruebas

- **Suite completa: 233 passed / 0 failed / 0 skipped** (2,205 aserciones).
- Medición CDP (sin scroll en todos los tamaños; iconos ya no se superponen):

| Resolución | Documento | Panel | Inputs | Icono→texto |
|---|---|---|---|---|
| 1708×960 (usuario) | 1708×960 | 495 px (29 %) | 340 px | 1315 → 1331 px (16 px de separación) |
| 1883×850 | 1883×850 | 546 px (29 %) | 340 px | 1464 → 1481 px |
| 1366×768 | 1366×768 | 396 px (29 %) | 332 px | 1026 → 1043 px |
| 390×844 | 390×844 | 390 px | 340 px | 50 → 66 px |

- `padding-left` efectivo de los inputs: **40.8 px** en todas las resoluciones.
- Capturas finales en `docs/capturas/`.

## 10. Riesgos

| Riesgo | Mitigación / estado |
|---|---|
| Póster claro detrás de textos | Scrim inferior al 70 % + text-shadow; bloque de identidad anclado abajo. |
| Panel demasiado angosto y textos cortados | Contenido a 340 px, Google a 11 px y verificación CDP de desbordes. |
| Regresión en inputs de otros módulos | Las clases nuevas son aditivas; el resto de formularios no se modificó. |
| Capturas desactualizadas | Se regeneraron y se documentaron por resolución. |

## 11. Siguiente paso

Revisar `http://localhost/retoiguana/api/public/login` en el navegador del usuario
(1708×960) y móvil. Opcional: optimizar la portada a WebP/AVIF con `preload` y evaluar un
ligero desenfoque progresivo del póster si se desea aún más limpieza.
