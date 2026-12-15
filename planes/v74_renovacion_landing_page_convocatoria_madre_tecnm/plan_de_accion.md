# Plan de Acción v74 - Retiro del Simulador y Renovación de la Página Landing / Convocatoria del Evento con Identidad Madre TecNM (www.nortenayarit.tecnm.mx)

---

## 1. Contexto

A solicitud expresa del usuario institucional, se requiere:
1. **Retirar de forma definitiva el simulador flotante de perfiles (Role Switcher)**, ya que no aporta utilidad operativa al flujo real del sistema y ocupaba espacio visual en la interfaz.
2. **Abordar el desarrollo de la plataforma de manera estrictamente modular**, priorizando y culminando en primer lugar el módulo de la **Página Landing / Convocatoria Oficial del Evento**.
3. **Adoptar plenamente el diseño, paleta, componentes e imagen institucional del portal madre del Instituto Tecnológico del Norte de Nayarit (`www.nortenayarit.tecnm.mx`)**, adaptándolos específicamente a la naturaleza de una **Olimpiada del Conocimiento en Ciencias Básicas e Ingenierías STEM**.

---

## 2. Objetivo

Rediseñar integralmente la portada pública institucional (`inicio.blade.php`), el layout maestro (`app.blade.php`), la barra superior institucional (`header-logos.blade.php`), el pie de página institucional (`footer-institucional.blade.php`) y los tokens/clases CSS, replicando con exactitud quirúrgica la estética, estructura y jerarquía visual de `www.nortenayarit.tecnm.mx`:
* Franja federal `gob-bar` (Gobierno de México) en tono guinda institucional (`#611232`).
* Franja de identidades `ids-band` con fondo blanco y separadores dorados (`.goldenborder`).
* Barra de navegación principal `site-nav` en azul marino profundo (`#1b396a`) con la mascota iguana oficial, enlaces y botón dorado con Teki.
* Hero principal con fotografía del campus ITNN Ruiz (`building_itnn.png`), velo degradado institucional (scrim), contador de cuenta regresiva en vivo y CTAs de pre-registro.
* Sección de bienvenida institucional con mensaje de la dirección y panel lateral de compromisos de excelencia académica (`.welcome-panel`).
* Sección de las 6 disciplinas del conocimiento STEM en formato `.career-card` con hover traslacional y enlaces a temarios.
* Roadmap cronológico de 5 etapas de la convocatoria.
* Banner de llamado a la acción institucional (`.cta-convocatoria`).
* Directorio de subsistemas EMS convocados (`#planteles`).
* Tablero público de resultados oficiales.
* Acordeón interactivo de Preguntas Frecuentes (FAQ) con Alpine.js.
* Pie de página madre en 3 niveles: separador SEP (`.footer-strip`), bloque de contacto y conmutador (`.footer-contact`), franja gob.mx (`.footer-bottom`) y pleca tricolor (`.footer-pleca`).

---

## 3. Metas

1. Erradicar al 100% el componente del simulador de perfiles de la vista y del layout global.
2. Reflejar la identidad corporativa y visual del portal madre TecNM ITNN (`www.nortenayarit.tecnm.mx`) en la página principal.
3. Asegurar que todo el contenido comunique inequívocamente que se trata de un **Evento del Conocimiento / Olimpiada de Ciencias Básicas STEM** (Matemáticas, Física, Química, Biología, Pensamiento Computacional y Gestión).
4. Resolver rutas y dependencias para garantizar código HTTP 200 sin errores 500 ni dependencias rotas.
5. Preservar la navegación SPA reactiva con Livewire `wire:navigate`.

---

## 4. Alcance

* `api/resources/views/partials/simulador-perfiles.blade.php`: Retiro total de código y desactivación.
* `api/resources/views/components/layouts/app.blade.php`: Retiro del `@include('partials.simulador-perfiles')`, integración de `site-nav` madre con mascota iguana ITNN y botón Teki, y corrección de enlaces de navegación.
* `api/resources/views/partials/header-logos.blade.php`: Implementación de `gob-bar` y `ids-band` con `goldenborder`.
* `api/resources/views/partials/footer-institucional.blade.php`: Implementación de `footer-strip`, `footer-contact`, `footer-bottom` y `footer-pleca`.
* `api/resources/css/themes/theme-default.css` y `api/public/css/theme-default.css`: Incorporación de clases del portal madre (`.gob-bar`, `.ids-band`, `.site-nav`, `.career-card`, `.welcome-panel`, `.cta-convocatoria`, `.footer-strip`, `.footer-contact`, `.footer-bottom`, `.footer-pleca`, `.btn-gold`, etc.).
* `api/resources/views/livewire/paginas/inicio.blade.php`: Reconstrucción completa de las 8 secciones de la landing page del evento.

---

## 5. Fuera de Alcance

* Alteraciones al motor de base de datos o DDL en esta fase modular.
* Módulos de InnovaTec (prohibición estricta según AGENTS.md).
* Reescritura del panel administrativo interno (se abordará en fases posteriores).

---

## 6. Reglas Aplicables

1. Cero claves autoincrementales y cero ENUMs en el modelo.
2. Dominio 100% en español.
3. Estricta fidelidad a los colores y tipografía oficial del TecNM / ITNN:
   * Azul Marino ITNN: `#1b396a`
   * Guinda Institucional: `#611232`
   * Oro / Dorado TecNM: `#bc955c` (hover: `#ffcd65`)
   * Azul Oscuro Noche: `#0d1b33`
   * Tipografías: `Montserrat` (titulares y acentos) e `Inter` (cuerpo de lectura).
4. Exclusión de cualquier elemento de prueba/simulador no deseado.
5. Preservación del estándar de Definition of Done (DoD).

---

## 7. Entregables

1. **Parcial de Simulador Retirado**: `api/resources/views/partials/simulador-perfiles.blade.php` neutralizado.
2. **Layout Maestro Renovado**: `api/resources/views/components/layouts/app.blade.php` con navegación oficial del portal madre.
3. **Header Oficial Madre**: `api/resources/views/partials/header-logos.blade.php` con franjas dobles `gob-bar` y `ids-band`.
4. **Footer Oficial Madre**: `api/resources/views/partials/footer-institucional.blade.php` con estructura de 3 capas institucionales.
5. **Hoja de Estilos Institucional**: Clases de componentes del portal madre integradas en `theme-default.css`.
6. **Landing Page de Convocatoria / Olimpiada Renovada**: `api/resources/views/livewire/paginas/inicio.blade.php` con las 8 secciones de alta fidelidad.

---

## 8. Implementación

### 8.1 Retiro del Simulador de Perfiles
Se eliminó la inclusión de `@include('partials.simulador-perfiles')` dentro del layout `app.blade.php` y se vació el archivo `simulador-perfiles.blade.php` dejando constancia de su retiro institucional.

### 8.2 Incorporación de Componentes del Portal Madre
Se importaron e integraron los estilos CSS canónicos extraídos directamente de `https://www.nortenayarit.tecnm.mx/`:
* `.gob-bar`: Franja guinda (`#611232`) con enlaces gubernamentales y logo oficial del Gobierno de México.
* `.ids-band`: Franja blanca con logos de SEP, TecNM, ITNN y Reto Iguana separados por bordes dorados `.goldenborder` (`#bc955c`).
* `.site-nav`: Barra de navegación fija en azul marino (`#1b396a`) con el logotipo de la iguana oficial del ITNN, menú SPA y botón dorado `.btn-gold` con el personaje institucional Teki.
* `.career-card`: Tarjeta con acento cromático, elevación suave y transición traslacional al hacer hover.
* `.welcome-panel`: Panel de fondo en degradado azul marino y orlas doradas destacando las garantías académicas del evento.
* `.cta-convocatoria`: Bloque flex con borde dorado de 5px a la izquierda y botones de acción.
* `.site-footer`: Pie de página en 3 niveles con datos de contacto del Campus Ruiz (Conmutador: 319 233 2897).

### 8.3 Rediseño de `inicio.blade.php`
Se redactó una estructura moderna, limpia y atractiva centrada en el **Reto Iguana 2027 como Olimpiada del Conocimiento**:
1. Hero principal con fotografía del edificio campus ITNN (`building_itnn.png`), velo y reloj de cuenta regresiva en vivo con Alpine.js.
2. Mensaje de bienvenida de la dirección y panel de compromisos de excelencia académica.
3. Ejes disciplinares STEM: Lógica y Matemáticas, Física Clásica y Aplicada, Química y Medio Ambiente, Biología y Agrociencias, Pensamiento Computacional y TIC, y Gestión e Innovación STEM.
4. Cronograma de 5 etapas: Pre-registro, Validación Escolar, Simulacro Técnico, Fase Eliminatoria Virtual y Gran Final Presencial en Campus Ruiz.
5. Llamado a la acción para estudiantes de 4to y 6to semestre.
6. Subsistemas participantes (CBTA, CECyTE, COBAEN, CBTIS, CONALEP, Preparatorias).
7. Tablero público de resultados oficiales.
8. Acordeón interactivo de Preguntas Frecuentes.

---

## 9. Pruebas

* **Prueba de Carga HTTP**: Verificación exitosa mediante consulta HTTP al servidor Apache local (`http://localhost/retoiguana/api/public/`), obteniendo código **HTTP 200 OK** y renderizado íntegro del título `Reto Iguana 2027 — Olimpiada Regional del Conocimiento | ITNN`.
* **Prueba de Integridad de Rutas**: Confirmación de resolución de rutas públicas (`inicio`, `convocatoria`, `categorias`, `cronograma`, `premiacion`, `resultados`, `registro.aspirante`, `login`) y sustitución del selector de escuelas hacia `#planteles`.
* **Prueba de Ausencia del Simulador**: Verificación de ausencia de modales o botones flotantes de simulación en el DOM renderizado.

---

## 10. Riesgos

| Riesgo | Impacto | Mitigación Implementada |
|---|---|---|
| Inconsistencias de rutas nombradas en menús | Alto (Error 500) | Se mapearon exclusivamente las rutas registradas en `routes/web.php` y se vincularon secciones mediante anclas directas (`#planteles`). |
| Desalineación de fuentes o tokens CSS | Medio | Se unificaron los tokens globales en `theme-default.css` y se aplicaron fuentes canónicas `Montserrat` e `Inter`. |

---

## 11. Siguiente Paso

Continuar con la metodología modular definida por el usuario: avanzar hacia el siguiente módulo del flujo institucional (página detallada de Convocatoria / Temarios Oficiales de Categorías STEM o flujo de Pre-Registro de Aspirantes), manteniendo la estética del portal madre ITNN.
