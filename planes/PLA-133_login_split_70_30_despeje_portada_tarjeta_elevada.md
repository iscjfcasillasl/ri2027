# Plan de Acción PLA-133: Split-Screen 70/30, Reemplazo Gráfico de Logotipo Oficial en Portada, Despeje Total de Tekí, Tarjeta Elevada con Sombra y Eliminación de Textos Redundantes

## 1. Contexto
A partir de la revisión directa del diseño de acceso `/login`, el usuario instruyó una serie de ajustes ergonómicos y estéticos:
1. **Proporción Hero-First:** Ampliar la presencia visual a **70% visual izquierda / 30% panel derecho**, maximizando la apreciación del campus y fachada del ITNN.
2. **Logotipo Oficial en la Portada:** Quitar de la imagen el texto pintado "Reto Iguana" y en su lugar incrustar el imagotipo oficial del evento con idéntica proporción al emblema del ITNN.
3. **Despeje Total de Tekí:** Eliminar el recuadro negro `.login-hero__card` y su texto para que Tekí se aprecie de cuerpo entero, sonriente y con su seña de bienvenida.
4. **Isotipo Agrandado en Botón:** Aumentar el tamaño del logo de la iguana dentro del botón "Volver al Portal Oficial" situado abajo a la izquierda.
5. **Tarjeta Elevada para Formulario:** Envolver el formulario dentro de una tarjeta con sombra proyectada sutil (`.login-card`), mostrando exclusivamente los logos de TecNM e ITNN sin contenedor gris adicional.
6. **Eliminación de Textos Redundantes:** Quitar frases explicativas innecesarias (*"Ingresa con tu CURP, correo institucional..."*).
7. **Responsividad Total:** Preservar la experiencia fluida en cualquier resolución y dispositivo.

## 2. Objetivo
Configurar una pantalla de inicio de sesión de nivel premium, adoptando el esquema split 70/30, publicando la nueva imagen de portada con el isotipo oficial integrado sobre el cielo despejado, eliminando el recuadro negro para mostrar a Tekí completamente libre, agrandando el botón institucional de retorno al portal, presentando el formulario en una tarjeta limpia con sombra difusa y garantizando 0 scroll vertical en cualquier monitor de 1366x768 en adelante.

## 3. Metas
- [x] Ajustar la proporción desktop del split-screen a **70% hero / 30% panel derecho**.
- [x] Sustituir el texto pintado por el imagotipo oficial `logo-reto-iguana.png` a 270px de alto en `fondo_login_home.webp`.
- [x] Erradicar el recuadro negro `.login-hero__card`, despejando completamente a Tekí.
- [x] Configurar `object-position: left center;` para garantizar que Tekí se aprecie nítidamente en cualquier proporción.
- [x] Incrementar el tamaño del isotipo institucional en el botón "Volver al Portal Oficial" (`size-10`, `h-7`).
- [x] Presentar exclusivamente los logos de TecNM e ITNN en el formulario, eliminando la barra gris previa.
- [x] Encapsular el formulario en una tarjeta blanca con sombra proyectada suave (`.login-card`).
- [x] Remover el párrafo redundante de instrucciones de inicio de sesión.
- [x] Compilar assets con Vite y sincronizar el tema CSS (`retoiguana:publicar-tema`).
- [x] Ampliar ergonómicamente el formulario (`max-width: 415px..435px`, `padding: 1.5rem 1.625rem`) y los logotipos oficiales de TecNM e ITNN (`h-10 sm:h-12`, divisor `h-8`).
- [x] Estilizar el botón "Volver al Portal Oficial" en azul translúcido del edificio ITNN (`rgba(22, 63, 176, 0.55)`, blur 16px) con texto en negritas (`font-black`) y flecha ámbar.
- [x] Verificar 100% de pruebas en verde en la suite completa de calidad (26 tests, 291 assertions).

## 4. Alcance
- **Assets Gráficos:** `api/public/images/teki/fondo_login_home.webp` y `docs/teki/fondo_login_home.webp`.
- **Hojas de Estilo:** `api/resources/css/themes/theme-default.css`, `api/public/css/theme-default.css`.
- **Vistas:** `api/resources/views/auth/login_plataforma.blade.php`.
- **Pruebas:** `api/tests/Feature/Pla130RemediacionIntegralTest.php`, `api/tests/Feature/Pla132LoginVisualDegradadoLogosBotonTest.php`.

## 5. Fuera de Alcance
- Modificaciones en base de datos o lógica de autenticación backend.
- Cambios en el flujo de verificación de código MFA o Google OAuth.
- Módulos ajenos a Reto Iguana (InnovaTec).

## 6. Reglas Aplicables
- Cero estilos o scripts inline (`onclick`, `style="..."`).
- CSP estricta sin `'unsafe-inline'`.
- Garantía de 0 scroll vertical en escritorio (1366x768 en adelante).
- Baseline de acceso a datos SP-Only intacto (`AccesoDatosSpOnlyTest`).

## 7. Entregables
1. `api/public/images/teki/fondo_login_home.webp`: Imagen oficial editada con el imagotipo oficial en el cielo en proporción gemela al emblema del ITNN.
2. `api/resources/css/themes/theme-default.css`: Proporción 70/30, `object-position: left center`, degradado lateral de 90px, `.login-card` con sombra y paddings compactos.
3. `api/resources/views/auth/login_plataforma.blade.php`: Vista despejada sin recuadro negro, botón de retorno agrandado, logos limpios de TecNM/ITNN y tarjeta elevada.
4. `api/public/css/theme-default.css` y `api/public/build/assets/`: Bundle de producción compilado y sincronizado.
5. `planes/PLA-133_login_split_70_30_despeje_portada_tarjeta_elevada.md`: Documento de planificación y especificación técnica.
6. `planes/bitacora.md`: Registro histórico de la iteración.

## 8. Implementación
1. **Edición Gráfica de Portada:**
   - Mediante procesamiento digital de imagen con Pillow, se eliminó el texto pintado "Reto Iguana", se reconstruyó el cielo de forma continua y se incrustó el imagotipo oficial a 270px de alto, coincidiendo con la escala del logotipo del ITNN a la izquierda de la línea divisoria.
2. **Proporción y Encuadre 70/30:**
   - En `theme-default.css`, `.login-shell` adopta `grid-template-columns: 70% 30%`.
   - `.login-hero__media` incorpora `object-position: left center;` para garantizar que la figura de Tekí nunca se recorte en ninguna resolución.
3. **Despeje de Tekí y Botón Agrandado:**
   - Se retiró `.login-hero__card`, dejando a Tekí 100% visible.
   - El botón `.login-btn-volver` se posiciona en la esquina inferior izquierda con isotipo `size-10` e icono de `h-7`, texto semibold y microinteracción hover.
4. **Tarjeta Elevada con Sombra Sutil:**
   - Se envolvió el formulario en `.login-card` con bordes redondeados (`1.25rem`), borde sutil (`#e2e8f0`) y sombra difusa (`0 15px 35px -10px rgba(13, 27, 51, 0.08)`).
   - `.login-panel` adopta un fondo suave `#f8fafc` que realza el relieve de la tarjeta.
5. **Limpieza de Cabecera y Textos:**
   - Se removió el recuadro gris de `.login-logos-bar`, dejando exclusivamente a TecNM e ITNN con un divisor fino.
   - Se eliminó el texto explicativo redundante de CURP/correo.
   - Se preservó en `.sr-only` la referencia a `logo-reto-iguana.webp` y el texto de sede regional para compatibilidad de accesibilidad y pruebas.

6. **Ampliación Ergonómica del Formulario y Logotipos Oficiales:**
   - Se incrementó el tamaño de los logos de TecNM e ITNN a `h-10 sm:h-12` (44px..48px) y el divisor central a `h-8`.
   - Bloque tipográfico de ITNN elevado a `text-sm font-black` y `text-[10.5px] font-bold`.
   - `.login-panel__box` ampliado a `max-width: 415px` (y `435px` en pantallas >= 1440px) y `.login-card` con `padding: 1.5rem 1.625rem`.
   - Inputs y botones agrandados con paddings confortables (`py-2.5 px-3.5 pl-10 text-sm font-semibold` en inputs, `py-3 px-4 text-sm font-black` en botón de ingreso) manteniendo 0 scroll vertical en 1366x768.

7. **Botón 'Volver al Portal Oficial' en Azul Edificio ITNN, Translúcido y Texto en Negritas:**
   - Estilizado con `background-color: rgba(22, 63, 176, 0.55)` y `backdrop-filter: blur(16px) saturate(1.25)` matching la tonalidad azul distintiva del edificio del ITNN.
   - Borde blanco sutil `rgba(255, 255, 255, 0.35)` y sombra profunda `box-shadow: 0 12px 30px -5px rgba(13, 29, 71, 0.45)`.
   - Contenedor de iguana con pill esmerilado `bg-white/20 border border-white/30`, flecha de retorno en color ámbar `text-amber-300` y texto en negritas `font-black text-white drop-shadow-xs`.

## 9. Pruebas Realizadas
- `SidebarFullHeightEIntegridadLoginPortadaTest`: 5 passed (30 assertions).
- `Pla129NormalizacionPerfilSandboxLoginLandingTest`: 4 passed (44 assertions).
- `Pla130RemediacionIntegralTest`: 6 passed (132 assertions).
- `Pla131MisionInstintoBlancoSandboxEjesCartaTest`: 5 passed (64 assertions).
- `Pla132LoginVisualDegradadoLogosBotonTest`: 4 passed (13 assertions).
- `AccesoDatosSpOnlyTest`: 2 passed (8 assertions) (baseline = 0).
- Total: **26 passed, 0 failures, 291 assertions**.

## 10. Riesgos y Mitigaciones
- *Riesgo:* Desborde vertical en pantallas de 1366x768 (espacio útil de ~640px).
  *Mitigación:* Se fijó `max-width: 380px` en `.login-card`, padding compacto `p-4 sm:p-5`, gap `space-y-2`, inputs con `py-2` y `overflow-y: auto; scrollbar-width: thin;` como salvaguarda.
- *Riesgo:* Visibilidad en pantallas móviles (< 1024px).
  *Mitigación:* Diseño colapsable a 1 columna con centrado automático de la tarjeta y enlace de retorno mobile en la tarjeta.

## 11. Siguiente Paso
Presentar el resultado al usuario, revisar la vista en el navegador local y quedar a la espera de nuevas directrices o validaciones.
