# Plan de Acción v75 - Omisión de Identidad de Gobierno Federal, Header Colapsable, Botón Flotante de Inicio por Detección de Scroll y Desahogo Visual de Alto Contraste en Landing Home

---

## 1. Contexto

Tras la adopción inicial del diseño del portal madre ITNN (`www.nortenayarit.tecnm.mx`), el usuario identificó ajustes ergonómicos y estéticos prioritarios para el portal público:
1. **Omitir los encabezados y pie de página de "Gobierno de México"**: Retirar la barra guinda `gob-bar` y las secciones `gob.mx` del footer (pleca tricolor, enlaces gubernamentales federales e INAI), dejando exclusivamente la identidad institucional educativa de la SEP, TecNM, ITNN y el certamen Reto Iguana.
2. **Header colapsable en scroll**: Permitir que, al desplazarse hacia abajo en la página, la franja superior de logos educativos se contraiga suavemente para no restar espacio vertical a la navegación, manteniendo visible de manera fija la barra de menús (`site-nav`).
3. **Botón de inicio dinámico por detección de scroll**: Mostrar de forma reactiva un botón flotante ("Inicio" con flecha superior) solo cuando el usuario haga scroll hacia abajo (superando los 250px), permitiendo regresar suavemente a la parte superior.
4. **Legibilidad y desahogo de información**: Corregir el amontonamiento de información en el cuerpo (`body-home-content`) de la página de inicio, erradicando colores claros sobre fondos claros que dificultaban la lectura, dotando a cada sección de un espaciado amplio, generoso y de alto contraste tipográfico (letras oscuras nítidas sobre superficies blancas/claras y blanco puro sobre superficies oscuras).

---

## 2. Objetivo

Refactorizar [header-logos.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/header-logos.blade.php), [footer-institucional.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/footer-institucional.blade.php), [app.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php) y [inicio.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php) para:
* Erradicar toda mención y franja gráfica del Gobierno Federal en header y footer.
* Incorporar comportamiento colapsable reactivo al header mediante Alpine.js.
* Añadir el botón flotante "Inicio" al detectar el scroll bar con animación y scroll suave.
* Aplicar un diseño desahogado con espaciado vertical (`space-y-20 sm:space-y-28`), acolchado interno amplio (`p-8 sm:p-14`), grids respirables (`gap-8 sm:gap-10`) y tipografía oscura de máximo contraste (`text-slate-900`, `text-slate-800`, `text-slate-700`).

---

## 3. Metas

1. 100% libre de elementos de gob.mx en encabezado y pie de página.
2. Colapso suave de la barra de identidades `ids-band` al hacer scroll (`window.pageYOffset > 50`), manteniendo `site-nav` como barra compacta.
3. Botón flotante `Inicio` activado reactivamente al detectar scroll (`window.pageYOffset > 250`).
4. Erradicación total de textos dorados/amarillos claros o grises desvanecidos sobre fondos blancos o claros.
5. Desahogo integral del contenido en el contenedor principal de la landing home.

---

## 4. Alcance

* `api/resources/views/partials/header-logos.blade.php`: Retiro de `.gob-bar`, preservando únicamente la franja `ids-band` (SEP, TecNM, ITNN y Reto Iguana).
* `api/resources/views/partials/footer-institucional.blade.php`: Retiro de `.footer-bottom` y `.footer-pleca`, unificando datos del ITNN, conmutador, enlaces y copyright institucional.
* `api/resources/views/components/layouts/app.blade.php`: Inyección de estado global reactivo Alpine.js (`scrolleado`, `mostrarBotonInicio`), animación de colapso de la cabecera y botón flotante de retorno a inicio.
* `api/resources/views/livewire/paginas/inicio.blade.php`: Reestructuración con espaciado amplio, tarjetas espaciosas de 8 columnas / grids 3x2 y tipografía oscura de alto contraste.

---

## 5. Fuera de Alcance

* Modificaciones de DDL relacional o procedimientos almacenados.
* Reconfiguración de autenticación o roles de base de datos.
* Alteración de las rutas de negocio del portal público.

---

## 6. Reglas Aplicables

1. **Contraste WCAG 2.1 AA / AAA**: Sobre fondos claros (`#ffffff`, `#f8fafc`), los titulares deben ser `#0f172a` (slate-900) y los párrafos `#1e293b` / `#334155`. Prohibido el texto amarillo o dorado pálido sobre superficies blancas.
2. **Desahogo Ergonómico**: Las secciones deben contar con separaciones amplias (`space-y-20` a `space-y-28`), sin cajas amontonadas.
3. **Rendimiento Reactivo**: Control de scroll mediante listeners pasivos en Alpine.js sin reflows destructivos ni bloqueos de hilo principal.
4. **Dominio 100% en Español** y preservación de directrices de `AGENTS.md`.

---

## 7. Entregables

1. [header-logos.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/header-logos.blade.php) sin referencias a gob.mx.
2. [footer-institucional.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/partials/footer-institucional.blade.php) sin plecas gubernamentales ni sección gob.mx.
3. [app.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/components/layouts/app.blade.php) con header colapsable y botón flotante "Inicio" reactivo.
4. [inicio.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/inicio.blade.php) con diseño desahogado, respirable y de alto contraste.
5. Registro en bitácora bajo identificador **PLA-075**.

---

## 8. Implementación

### 8.1 Omisión de la Identidad de Gobierno Federal
* En `header-logos.blade.php`: Se eliminó el contenedor `.gob-bar` completo (logo federal y enlaces a Trámites/Gobierno). Se conservó únicamente la franja `ids-band` con las entidades educativas: SEP, TecNM, ITNN y el logotipo oficial de Reto Iguana 2027 con divisores `.goldenborder`.
* En `footer-institucional.blade.php`: Se suprimió la franja `.footer-bottom` y la pleca tricolor `.footer-pleca`. La leyenda de derechos reservados (`&copy; {{ date('Y') }} Instituto Tecnológico del Norte de Nayarit • Tecnológico Nacional de México`) se integró de forma limpia en el bloque central de contacto.

### 8.2 Header Colapsable y Botón Flotante de Inicio
* En `app.blade.php`: Se incorporó en `body` el estado reactivo:
  `x-data="{ menuMovilAbierto: false, scrolleado: false, mostrarBotonInicio: false }" @scroll.window="scrolleado = (window.pageYOffset > 50); mostrarBotonInicio = (window.pageYOffset > 250)"`.
* La franja `ids-band` colapsa con transición fluida (`transition-all duration-300 max-h-0 opacity-0 -translate-y-2`) al detectar desplazamiento, dejando la barra de navegación `site-nav` como cabecera sticky compacta.
* El botón flotante `Inicio` aparece automáticamente en la esquina inferior derecha con icono de flecha, texto nítido y evento `@click="window.scrollTo({ top: 0, behavior: 'smooth' })"`.

### 8.3 Corrección de Legibilidad y Desahogo Visual
* Se reemplazó el espaciado comprimido por márgenes inter-sección generosos (`space-y-20 sm:space-y-28 pb-12`).
* En las tarjetas de fondo blanco (`.career-card`, roadmap, planteles, FAQ):
  - Titulares en `text-slate-900` (`#0f172a`, font-black).
  - Párrafos en `text-slate-800` y `text-slate-700` (`font-normal`, `leading-relaxed`).
  - Badges con fondo sólido gris y texto azul marino institucional `bg-slate-100 text-[#1b396a] border border-slate-300`.
  - Padding interior aumentado a `p-8` y `p-12`.
* En las secciones oscuras (Hero, `.welcome-panel`, `.cta-convocatoria`):
  - Textos en blanco puro (`#ffffff`) con acentos en oro brillante (`#ffcd65`).

---

## 9. Pruebas

* **Prueba HTTP de Verificación**: Solicitud a `http://localhost/retoiguana/api/public/` respondiendo **HTTP 200 OK**.
* **Prueba de Ausencia de Gob.mx**: Confirmada la supresión total de textos y enlaces de Trámites, Gobierno, Participa y pleca tricolor tanto en el header como en el footer.
* **Prueba de Contraste y Espacio**: Validación de renderizado con márgenes amplios, sin amontonamiento ni fuentes claras sobre fondos claros.

---

## 10. Riesgos

| Riesgo | Severidad | Mitigación |
|---|---|---|
| Salto visual (layout shift) durante el colapso del header | Baja | Se implementó transición CSS con aceleración `ease-out`, `duration-300` y clase `overflow-hidden`. |
| Superposición del botón flotante sobre el footer | Baja | Se fijó con `z-50` y distancia `bottom-6 right-6`, manteniendo visibilidad limpia. |

---

## 11. Siguiente Paso

Continuar de forma modular con la siguiente pantalla del flujo del certamen: la página detallada de **Bases y Convocatoria Oficial** ([convocatorias.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/convocatorias.blade.php)) o los **Temarios y Reactivos Muestra por Eje** ([categorias.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/livewire/paginas/categorias.blade.php)).
