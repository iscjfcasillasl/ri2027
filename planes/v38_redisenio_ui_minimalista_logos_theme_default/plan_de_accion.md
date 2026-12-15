# Plan de Acción - Versión 38: Rediseño UI Minimalista, Curvas Suaves, Doble Logotipo TecNM/ITNN y Arquitectura CSS Modular `theme-default.css`

**Identificador del Plan**: `PLA-038`  
**Versión**: `v1.0`  
**Fecha de Emisión**: 2026-10-20  
**Agente Responsable**: `orquestador` (con `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `qa-tester`)  
**Estado**: **Completado**  

---

## 1. Contexto

La plataforma Reto Iguana ITNN ha integrado múltiples módulos administrativos, exámenes cronometrados, autenticación unificada y pre-registros. Sin embargo, tras la revisión visual de las pantallas de Inicio (`/`), Acceso (`/login`) y Panel Administrativo (`/dashboard/admin`), se identificaron áreas de oportunidad estéticas y de arquitectura:
1. **Identidad Visual y Logotipos**: En el encabezado principal, el logotipo del ITNN presentaba problemas de carga en despliegues con rutas relativas (fallando a un recuadro de texto de fallback) y no se encontraba alineado simétricamente a la derecha del logotipo de TecNM con igual altura relativa.
2. **Jerarquía Visual y Contenedores**: Existía una sobrecarga de cajas y contenedores anidados (marcos sobre marcos, tarjetas dentro de tarjetas con bordes rígidos) que restaban ligereza visual a la experiencia del usuario.
3. **Bordes y Sombras**: Los radios de curvatura eran desiguales y las sombras presentaban una opacidad que recargaba la vista en lugar de proveer una elevación suave y natural.
4. **Arquitectura CSS y Plantillas**: Los estilos visuales se encontraban dispersos entre bloques inline, variables de Tailwind y estilos directos de Blade, requiriéndose una hoja de estilo global externa normalizada (`theme-default.css`) como plantilla activa por defecto, con soporte para conmutación dinámica de temas.
5. **Vistas Específicas**:
   - **Home (`Inicio`)**: Bloques de convocatoria, cronograma y modalidades requerían unificarse sobre un fondo limpio y amplio sin cajitas innecesarias.
   - **Login**: La tarjeta de autenticación requería un acabado sutil, con inputs de radio 12px-16px y un layout limpio que conviva armónicamente con la portada oficial.
   - **Dashboard**: El sidebar oscuro (`#11244d`) generaba un contraste demasiado abrupto con el panel claro, y las tarjetas métricas y widgets requerían curvas suaves, elevación natural y espaciado contemplativo.

---

## 2. Objetivo

Rediseñar la interfaz de usuario de la plataforma (Home, Login y Panel Administrativo) implementando un estilo minimalista, limpio, con curvas suaves (12px a 16px), sombras difusas naturales de baja opacidad (`box-shadow: 0 4px 20px rgba(0,0,0,0.04)`), espaciado fluido y una arquitectura CSS modular y dinámicamente intercambiable a través de `theme-default.css`.

---

## 3. Metas

* **Meta 1 (Logotipos TecNM e ITNN en Cabecera)**: Posicionar el logotipo oficial del ITNN (`docs/logo_itnn.png` / `public/img/logo_itnn.png`) inmediatamente a la derecha del logotipo del TecNM, garantizando idéntica altura relativa (`h-10 sm:h-11`), proporciones simétricas, separación uniforme y blindaje contra enlaces rotos vía `asset()`.
* **Meta 2 (Arquitectura CSS Global `theme-default.css`)**: Extraer y compilar la hoja de estilos externa `public/css/theme-default.css` y `resources/css/themes/theme-default.css` con variables CSS nativas (`:root`) para colores corporativos, tipografía, radios suaves, sombras naturales y espaciados.
* **Meta 3 (Sistema Dinámico de Plantillas)**: Configurar la inyección desacoplada de la plantilla activa desde base de datos / archivo independiente, permitiendo conmutar temas (`theme-default.css`, temas adicionales o personalizaciones) sin tocar el núcleo de las vistas.
* **Meta 4 (Home Limpio y Unificado)**: Simplificar el layout de `Inicio`, erradicando contenedores redundantes y cajitas fragmentadas para mostrar las fechas, periodos y modalidades en un lienzo fluido, espacioso y pulcro.
* **Meta 5 (Login Minimalista y Equilibrado)**: Rediseñar la tarjeta de login y el hero de convocatoria en `login_plataforma.blade.php`, con bordes sutiles, inputs ergonómicos de 12px y una relación visual armónica entre la portada y el formulario.
* **Meta 6 (Dashboard Suave y Consistente)**: Homologar cromáticamente el sidebar y el panel del dashboard, suprimiendo contrastes bruscos, redondeando tarjetas métricas y tablas con `16px`, aplicando sombras difusas `0 4px 20px rgba(0,0,0,0.04)` y espaciados contemplativos.

---

## 4. Alcance

* Encabezados globales de la plataforma:
  - `resources/views/partials/header-logos.blade.php`
  - `resources/views/components/layouts/app.blade.php`
  - `resources/views/auth/login_plataforma.blade.php`
  - `resources/views/layouts/dashboard.blade.php`
  - `resources/views/filament/partials/topbar-triada-logos.blade.php`
* Nueva arquitectura CSS:
  - `public/css/theme-default.css`
  - `resources/css/themes/theme-default.css`
  - `resources/views/partials/estilos-paleta-convocatoria.blade.php`
  - `app/Http/Controllers/PerfilInstitucionalController.php` (soporte de conmutación de plantillas)
* Rediseño de vistas:
  - `resources/views/livewire/paginas/inicio.blade.php`
  - `resources/views/auth/login_plataforma.blade.php`
  - `resources/views/layouts/dashboard.blade.php`
  - `resources/views/dashboard/admin.blade.php`
* Pruebas automatizadas en `tests/Feature/RedisenioUiMinimalistaYTemasTest.php`.

---

## 5. Fuera de Alcance

* Ninguna modificación a las reglas de exclusión por plantel, asignación de reactivos ni algoritmos de evaluación.
* No se modifican las estructuras relacionales de base de datos ni se agregan campos autoincrementales ni ENUMs.
* Se mantiene estrictamente fuera de alcance cualquier funcionalidad del módulo InnovaTec.

---

## 6. Reglas Aplicables

1. **Cero claves autoincrementales**: Toda persistencia conserva claves naturales.
2. **Cero ENUMs**: Catálogos normalizados.
3. **Cero contraseñas en texto plano**: Hasheo Bcrypt / Argon2.
4. **Dominio 100% en Español**: Nomenclatura técnica y de variables.
5. **Identidad CURP**: Se preserva la unicidad de las personas.
6. **Exclusión Estricta por Plantel**: Intacta en los motores de examen.
7. **Diseño Institucional ITNN**: Verde Iguana / Teal (`#0F766E`), Amarillo Sol (`#FACC15`), Azul Marino (`#11244D`), curvas suaves (12-16px) y sombras de baja opacidad.

---

## 7. Entregables

1. `public/css/theme-default.css` & `resources/css/themes/theme-default.css`: Hoja de estilos con variables `:root` de arquitectura modular.
2. `resources/views/partials/header-logos.blade.php`: Disposición simétrica de logos TecNM e ITNN a la misma altura relativa.
3. `resources/views/livewire/paginas/inicio.blade.php`: Home minimalista con bloques integrados sobre fondo limpio.
4. `resources/views/auth/login_plataforma.blade.php`: Formulario de autenticación limpio y suave, conviviendo con la portada de la convocatoria.
5. `resources/views/layouts/dashboard.blade.php` & `resources/views/dashboard/admin.blade.php`: Dashboard con transición suave de sidebar, tarjetas métricas y tablas fluidas.
6. `resources/views/partials/estilos-paleta-convocatoria.blade.php`: Inyección dinámica de plantillas y tema por defecto.
7. `tests/Feature/RedisenioUiMinimalistaYTemasTest.php`: Suite de pruebas automatizadas validando la presencia de tokens, logos simétricos y renderizado minimalista.

---

## 8. Implementación

1. Creación de la hoja de estilos externa `theme-default.css` con todas las variables nativas solicitadas.
2. Actualización del parcial `header-logos.blade.php` para renderizar el logo del ITNN inmediatamente a la derecha del logo TecNM con proporciones simétricas y URLs fidedignas `asset()`.
3. Ajuste de `components/layouts/app.blade.php` y `inicio.blade.php` reduciendo contenedores innecesarios y unificando los datos sobre un fondo limpio.
4. Refactorización de `login_plataforma.blade.php` suavizando la tarjeta de autenticación y los inputs.
5. Rediseño del sidebar y las tarjetas métricas en `layouts/dashboard.blade.php` y `dashboard/admin.blade.php`.
6. Integración de la conmutación dinámica de plantillas en `PerfilInstitucionalController` y `estilos-paleta-convocatoria.blade.php`.
7. Ejecución de suite de pruebas completas.

---

## 9. Pruebas

* Pruebas de renderizado y visualización de ambos logos (TecNM e ITNN) sin errores 404 ni caídas a fallback de texto.
* Pruebas de carga del archivo `theme-default.css` con código HTTP 200.
* Pruebas de persistencia y consumo de variables de diseño `:root`.
* Pruebas de integración de las vistas `inicio`, `login` y `dashboard/admin`.
* Ejecución de la suite completa de 164+ pruebas de regresión.

---

## 10. Riesgos y Mitigación

* **Riesgo**: Desalineación visual en pantallas móviles pequeñas.  
  *Mitigación*: Implementación de clases responsive de Tailwind (`h-8 sm:h-10 md:h-11`) y preservación de flexbox wrapping.
* **Riesgo**: Caché del navegador impidiendo ver los nuevos estilos CSS.  
  *Mitigación*: Inclusión de parámetros de versionado de asset o timestamps en la carga de la plantilla.
* **Riesgo**: Incompatibilidad con perfiles de color personalizados existentes.  
  *Mitigación*: `theme-default.css` actúa como capa base universal sobre la cual los perfiles dinámicos de la convocatoria pueden sobreescribir variables sin romper el layout.

---

## 11. Siguiente Paso

Crear el archivo `theme-default.css`, refactorizar los componentes de vista y ejecutar la suite de validación.
