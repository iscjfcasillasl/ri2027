# Plan de Acción - PLA-043
# Rediseño del Login Home: Split-Screen con Imagen de la Convocatoria, Sin Scroll y Formulario a la Derecha

---

## Metadatos del Plan de Acción
- **Identificador**: `PLA-043`
- **Versión**: `v1.0`
- **Fecha**: 2026-10-22
- **Agentes Responsables**: `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `qa-tester`
- **Estado**: Completado (2026-10-22)
- **Documentación asociada**: [`docs/sistema-diseno-visual.md`](../../docs/sistema-diseno-visual.md)
- **Referencia visual del usuario**: imagen de login institucional a pantalla completa (panel de acceso a la derecha).

---

## 1. Contexto

El login anterior (PLA-041) era una tarjeta centrada dentro del layout público con cabecera,
footer, ficha de la convocatoria, chips de perfiles y visor de póster. Generaba scroll, tenía
demasiado texto y no correspondía a la experiencia solicitada: **una pantalla de acceso limpia
a altura completa, con la imagen de la convocatoria como fondo y el formulario a la derecha**.

## 2. Objetivo

Rediseñar el **login home** como pantalla split-screen institucional sin scroll, con la imagen
de la convocatoria del evento como hero, el formulario de acceso en el panel derecho, los
logos oficiales (ITNN y Reto Iguana) y la identidad visual PLA-041.

## 3. Metas

1. Layout de acceso dedicado (`components/layouts/auth`) a `100dvh` sin scroll de página.
2. Hero izquierdo con la imagen de la convocatoria (fondo) + overlay institucional y logos.
3. Panel derecho con formulario de acceso minimalista (sin textos secundarios extensos).
4. Conservar toda la funcionalidad: credenciales, Google institucional, MFA, recordar sesión,
   recuperación de contraseña y pre-registro.
5. Responsive: hero visible en escritorio y oculto en móvil, con ambos logos en el panel.
6. Verificación objetiva de "sin scroll" en 1883×850, 1366×768 y 390×844.

## 4. Alcance

- `api/resources/views/components/layouts/auth.blade.php` (nuevo layout de acceso).
- `api/resources/views/auth/login_plataforma.blade.php` (rediseño completo).
- `api/resources/css/themes/theme-default.css` (clases `login-shell`, `login-hero`,
  `login-hero__media`, `login-hero__veil`, `login-panel`, `login-divider`, `login-link`).
- Actualización de pruebas de diseño: `RedisenioUiMinimalistaYTemasTest`,
  `SidebarFullHeightEIntegridadLoginPortadaTest`, `HomogeneizacionVisualConfiguracionTest`.
- Documentación, capturas y bitácora.

## 5. Fuera de alcance

- Cambios en `LoginWebController` (flujo de autenticación/MFA/Google intacto).
- Recuperación y restablecimiento de contraseña (conservan su tarjeta `ri-auth-card`).
- Cambios al modelo de datos o reglas de negocio.

## 6. Reglas aplicables

- Sistema de diseño PLA-041: colores por tokens (`var(--ri-*)`), tipografía Inter + Montserrat,
  sin hexadecimales de interfaz ni fuentes retiradas.
- Accesibilidad: contraste AA, `aria-label` en controles icónicos, autofocus y foco visible.
- Privacidad: sin datos sensibles en la vista; el formulario mantiene nombres/ids funcionales.

## 7. Entregables

1. Layout `components/layouts/auth.blade.php` (sin header/footer, `overflow-hidden`).
2. Login split-screen con hero de convocatoria y panel de acceso.
3. Clases de tema `login-*` en `theme-default.css` (+ bundle regenerado con
   `retoiguana:publicar-tema` y build de Vite).
4. Pruebas actualizadas y capturas en `docs/capturas/login-home-2027-{desktop,laptop,mobile}.png`.
5. Este plan + entrada `PLA-043` en la bitácora.

## 8. Implementación

1. **Layout**: `h-full overflow-hidden` en `body`, grid `login-shell` con
   `grid-cols-1 lg:grid-cols-[1fr_minmax(400px,40%)]`.
2. **Hero**: imagen de la convocatoria (`$portadaConvocatoriaUrl`, fallback banner) como
   `login-hero__media` con filtro `blur(2px) brightness(.82)` y velo navy institucional;
   tarjeta de marca ITNN, logo del evento en chip blanco, título «Reto Iguana 2027»,
   una sola línea descriptiva y pie con logo TecNM.
3. **Panel de acceso**: logo circular ITNN, kicker «Login Único Institucional»,
   «Iniciar Sesión» + subtítulo «Plataforma Oficial Reto Iguana {año}»; alertas de sesión;
   formulario (correo/CURP, contraseña con visor, mantener sesión, botón Ingresar),
   divisor «o continúa con» + Google institucional, enlaces a Pre-Registro y convocatoria,
   y nota institucional breve.
4. **MFA**: misma rama funcional con textos que las pruebas exigen («Validación de Código
   Institucional», `codigo_mfa`, «Confirmar y Acceder a la Plataforma», reenvío).
5. **Responsive**: hero oculto en `<lg`; logos ITNN + Reto Iguana visibles en el panel;
   contenido limitado a 380 px y `min-w-0` para evitar desbordes.
6. **Verificación visual**: capturas con Chrome headless y medición por CDP
   (`document.scrollWidth/Height`, panel y formulario) en tres resoluciones.

## 9. Pruebas

- Suite completa: **233 passed / 0 failed / 0 skipped** (2,197 aserciones).
- Pruebas de login actualizadas: split-screen, portada de convocatoria, logos, ids,
  Google, MFA, pre-registro y layout de acceso.
- Medición CDP (sin scroll de página en los tres tamaños):

| Resolución | viewport | document scroll | panel | formulario |
|---|---|---|---|---|
| 1883×850 | 1883×850 | 1883×850 (sin scroll) | 753 px | 380 px |
| 1366×768 | 1366×768 | 1366×768 (sin scroll) | 546 px | 380 px |
| 390×844 | 390×844 | 390×844 (sin scroll) | 390 px | 350 px |

- Capturas finales: `docs/capturas/login-home-2027-desktop.png`,
  `login-home-2027-laptop.png`, `login-home-2027-mobile.png`.

## 10. Riesgos

| Riesgo | Mitigación / estado |
|---|---|
| Poster de fondo con texto visible compitiendo con el contenido | Velo navy ~90 % + desenfoque suave; el poster queda como textura de marca. |
| Desbordes horizontales en móvil | `min-w-0`, `overflow-x-hidden` y contenido a 380 px; verificado por CDP. |
| Regresiones en flujos de acceso (MFA/Google) | Controlador intacto; pruebas de MFA/Google y suite completa en verde. |
| Pruebas heredadas con textos/clases del diseño anterior | Actualizadas a la nueva especificación sin eliminar cobertura. |
| Imagen de fondo pesada (2.2 MB) | Se mantiene la portada oficial; fallback al banner y `fetchpriority="high"`. |

## 11. Siguiente paso

1. Revisar el login en `http://localhost/retoiguana/api/public/login` en escritorio y móvil.
2. Opcional: generar una variante optimizada (WebP/AVIF) de la portada para reducir peso
   sin perder calidad y precargarla (`rel="preload"`).
3. Mantener las capturas como referencia visual del sistema en `docs/capturas/`.
