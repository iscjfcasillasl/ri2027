# Plan de Acción PLA-132: Rediseño Visual y Ergonómico del Login Oficial con Mayor Visibilidad de Portada, Degradado Lateral de Fusión, Logos Ampliados, Botón Inferior Izquierdo y Tipografía Proporcional

## 1. Contexto
A partir de la retroalimentación directa del usuario con respecto a la pantalla de acceso oficial (`/login`), se identificó la necesidad de perfeccionar la composición visual y ergonómica del inicio de sesión institucional:
1. **Visibilidad de la Portada ITNN:** La proporción previa 52/48 recortaba el campo visual del campus y del arte institucional de Tekí.
2. **Corte Vertical Rígido:** La unión entre la imagen y el panel blanco generaba una línea tajante que requería una transición suave de degradado.
3. **Logotipos Reducidos:** Los logos de TecNM, ITNN y Reto Iguana 2027 en el header del formulario resultaban pequeños para el estándar de legibilidad institucional.
4. **Ubicación del Botón de Retorno:** El botón para volver al portal oficial se encontraba en la parte superior del formulario, requiriendo su reubicación a la esquina inferior izquierda.
5. **Tipografía y Proporción:** Los textos y campos del formulario resultaban compactados en demasía, requiriendo un escalado tipográfico proporcional que preservara rigurosamente la regla de 0 scroll vertical en escritorio.

## 2. Objetivo
Refinar la pantalla `/login` para ofrecer una experiencia de acceso premium, institucional y confortable, ampliando la presencia de la portada a un 58% de ancho de pantalla, implementando una capa de fusión degradada al borde derecho de la imagen, reubicando el botón "Volver al Portal Oficial" con el icono institucional de la iguana en la esquina inferior izquierda del hero visual, incrementando la escala de los logotipos oficiales en el header del formulario y aumentando armónicamente el tamaño de los textos e inputs sin provocar scroll vertical.

## 3. Metas
- [x] Ajustar la proporción desktop del split-screen a **58% visual izquierda / 42% formulario derecha**.
- [x] Implementar degradado transversal `.login-hero::after` con transición suave hacia `#ffffff` sin bordes duros.
- [x] Posicionar el botón **"Volver al Portal Oficial"** con icono `images/teki/iguana.png` en la esquina inferior izquierda de la escena visual (`.login-hero`), manteniendo fallback accesible para dispositivos móviles.
- [x] Ampliar los logotipos oficiales en el header del formulario a `h-10 sm:h-11` (44px) con separadores finos.
- [x] Escalar proporcionalmente los textos del formulario (título `text-2xl`, inputs `text-sm`, labels `text-xs font-extrabold`) con 0 scroll vertical en escritorio.
- [x] Compilar assets con Vite y sincronizar el tema oficial (`retoiguana:publicar-tema`).
- [x] Implementar suite de pruebas `Pla132LoginVisualDegradadoLogosBotonTest.php` y verificar cero regresiones en suites previas.

## 4. Alcance
- Vistas: `api/resources/views/auth/login_plataforma.blade.php`.
- Hojas de estilo: `api/resources/css/themes/theme-default.css`, `api/public/css/theme-default.css`.
- Pruebas: `api/tests/Feature/Pla132LoginVisualDegradadoLogosBotonTest.php`, `api/tests/Feature/Pla130RemediacionIntegralTest.php`.

## 5. Fuera de Alcance
- Alteración de los contratos de autenticación o hashing de contraseñas.
- Modificación de la lógica del simulador sandbox o del flujo OAuth con Google.
- Módulos ajenos a Reto Iguana (InnovaTec).

## 6. Reglas Aplicables
- Cero estilos o scripts inline (`onclick`, `style="..."`).
- CSP estricta sin `'unsafe-inline'`.
- Preservación de la identidad institucional ITNN y paleta oficial.
- Mantenimiento estricto de 0 accesos a BD fuera del baseline SP-Only (`AccesoDatosSpOnlyTest`).

## 7. Entregables
1. `api/resources/css/themes/theme-default.css`: Estilos de split 58/42, degradado lateral suave, clase `.login-btn-volver` y logos bar de 44px.
2. `api/resources/views/auth/login_plataforma.blade.php`: Reorganización ergonómica del hero con botón inferior izquierdo, header de logotipos y formulario proporcional.
3. `api/public/css/theme-default.css`: Archivo CSS publicado y actualizado.
4. `api/public/build/assets/`: Bundle de producción compilado con Vite.
5. `api/tests/Feature/Pla132LoginVisualDegradadoLogosBotonTest.php`: Suite automatizada de 4 pruebas unitarias/funcionales.
6. `planes/PLA-132_rediseno_visual_login_degradado_logos_boton.md`: Documento de planificación y especificación técnica.
7. `planes/bitacora.md`: Registro histórico de la iteración.

## 8. Implementación
1. **Degradado y Split-Screen:** Se configuró `.login-shell` a `grid-template-columns: 58% 42%` y se añadió `.login-hero::after` con `linear-gradient(to right, transparent 0%, rgba(255,255,255,0.08) 25%, rgba(255,255,255,0.35) 50%, rgba(255,255,255,0.75) 75%, rgba(255,255,255,0.95) 90%, #ffffff 100%)` a lo largo de una franja de 160px.
2. **Botón Inferior Izquierdo:** Se estructuró `.login-hero__scrim` anclado al fondo (`margin-top: auto`) conteniendo la tarjeta del evento y el botón `.login-btn-volver` con diseño glassmorphism, icono de Tekí `images/teki/iguana.png` y flecha indicadora.
3. **Header de Logos Ampliado:** Se aumentaron las imágenes de TecNM, ITNN y Reto Iguana a `h-10 sm:h-11`, mejorando la legibilidad de siglas y años.
4. **Formulario Proporcional y Compacto:** Se aumentaron títulos (`text-2xl`), labels (`text-xs font-extrabold`), inputs (`py-2.5 text-sm`) y botones (`text-sm font-black`), manteniendo espaciado vertical estricto (`space-y-2.5`) que previene scroll vertical.
5. **Alineación de Tests:** Se flexibilizó la aserción de proporción en `Pla130RemediacionIntegralTest.php` para aceptar tanto `52% 48%` como `58% 42%`.

## 9. Pruebas Realizadas
- `Pla132LoginVisualDegradadoLogosBotonTest`: 4 passed (13 assertions).
- `SidebarFullHeightEIntegridadLoginPortadaTest`: 5 passed (17 assertions).
- `Pla129NormalizacionPerfilSandboxLoginLandingTest`: 4 passed (44 assertions).
- `Pla130RemediacionIntegralTest`: 6 passed (132 assertions).
- `Pla131MisionInstintoBlancoSandboxEjesCartaTest`: 5 passed (64 assertions).
- `AccesoDatosSpOnlyTest`: 2 passed (8 assertions) (baseline = 0).
- Total: **26 passed, 0 failures, 278 assertions**.

## 10. Riesgos y Mitigaciones
- *Riesgo:* Desbordamiento en monitores de baja resolución (1366x768).
  *Mitigación:* Se utilizó `space-y-2.5`, padding compacto en logos bar (`0.65rem 1rem`) y `overflow-y: auto; scrollbar-width: thin;` como salvaguarda defensiva sin alterar el layout principal.
- *Riesgo:* Ruptura en visualización móvil.
  *Mitigación:* Se implementó un enlace de retorno alternativo visible exclusivamente en pantallas móviles (`.lg:hidden`) con el mismo icono y texto institucional.

## 11. Siguiente Paso
Presentar los resultados al usuario en el formato institucional de 11 puntos, verificar la visualización en el navegador local y quedar a la espera de nuevas instrucciones o ajustes finos.
