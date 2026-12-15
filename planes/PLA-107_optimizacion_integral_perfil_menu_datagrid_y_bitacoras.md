# Plan de Acción PLA-107: Optimización Integral — Perfil Institucional ITNN, Menú Superior Anti-Scroll, Contador de Visitas Real, Aislamiento Demo en Gestión de Usuarios, Avatar Sin Marco, Data-Grids en Bancos de Reactivos y Sistema Bibliográfico de Bitácoras

- **ID del Plan:** PLA-107
- **Versión:** `v1.0`
- **Fecha:** 2026-11-06
- **Agentes Responsables:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester` / `seguridad`
- **Estado:** **En Ejecución**
- **Prioridad:** **Crítica / Alta**

---

## 1. Contexto y Diagnóstico

A partir de la inspección de la plataforma y los requerimientos instruidos con 3 capturas de pantalla de evidencia:
1. **Perfil Institucional y Configuración de Sede (Captura 1):**
   - El formulario del Perfil Institucional del Plantel ITNN mostraba el "Logo Principal ITNN" con imagen rota (`institucional/18DIT0002Z/logo-principal_jo6x8Exiw9Ww2beY.png` inexistente en disco).
   - Los cambios no se guardaban debido a la regla de validación rígida `email:rfc,dns` en entornos de desarrollo y claves dispares (`18DIT0002Z` vs `18DIT0005W`).
   - Existía redundancia en el sidebar administrativo entre "Perfil Institucional ITNN" y "Configuración de Sede" (ambos renderizaban la misma vista).
2. **Sobrecarga del Menú Superior y Carga Inicial Rota (Capturas 2 y 3):**
   - Se observaba un doble encabezado en las páginas públicas: franja gubernamental blanca superior y franja azul marino inferior con 11 botones horizontales ("Inicio", "Convocatoria", "Categorías", "Cronograma", "Planteles EMS", "Premios", "Consultas", "Resultados", "Notas", "Pre-Registro 2027", "Iniciar Sesión").
   - La acumulación de 11 botones causaba desbordamiento horizontal (`overflow-x`) en pantallas estándar cortando el botón de acceso.
   - En la portada (`/`), la acumulación vertical de headers rompía el contenedor del hero, provocando que se cortara a la mitad con un fondo blanco vacío inferior.
3. **Contador de Visitas Artificial:**
   - La clase `VisitasPortalService` utilizaba constantes infladas de baseline (`21745` y `15420`), impidiendo una contabilidad precisa y verídica de las visitas.
4. **Gestión de Usuarios sin Aislamiento de Demos:**
   - En `modulo=usuarios`, los 14 usuarios demo de simulación se mezclaban con las cuentas y planteles oficiales, generando confusión en las pruebas operativas.
5. **Fotografía de Perfil con Marco Rígido:**
   - En `modulo=perfil`, el avatar del usuario tenía un marco circular rígido (`box-shadow: 0 0 0 3px...`) que limitaba la visualización y un diseño que requería mayor amplitud institucional.
6. **Data-Grid en Bancos de Reactivos sin Paginación Canónica:**
   - En `modulo=banco-reactivos`, tanto la pestaña STEM como la de pruebas psicométricas carecían de footer de paginación conforme a la Sección 12 del Sistema de Diseño Visual (selector de 10 registros por defecto, información de rango y controles de página).
7. **Gestión Bibliográfica de Bitácoras (+100 Planes):**
   - La bitácora central sobrepasó los 100 planes de acción, requiriendo una arquitectura bibliográfica particionada en tomos centenarios con un coordinador bibliográfico maestro.

---

## 2. Objetivos y Metas

* **Perfil Institucional y Sede ITNN:** Unificar el módulo en el sidebar eliminando redundancias, corregir la imagen rota mediante fallback institucional seguro (`images/logos/logo_itnn.png`), flexibilizar validaciones y asegurar persistencia real en la base de datos `reto_iguanas_v2` con clave `18DIT0005W`.
* **Menú Superior Anti-Scroll:** Agrupar la navegación pública en 4 enlaces primarios, 1 menú desplegable ("Certamen ▾") y 2 botones de acción, garantizando ancho 100% sin scroll horizontal ni doble header.
* **Carga Inicial Homogénea:** Corregir el layout de `inicio.blade.php` para ocupar exactamente el viewport sin cortes de imagen ni espacios vacíos.
* **Telemetría Fidedigna:** Conteo estricto de visitas y visitantes únicos reales de la tabla `visitas_portal`.
* **Separación de Demos:** Pestaña dedicada "Usuarios y Planteles Demo" en `modulo=usuarios`.
* **Avatar Sin Marco:** Retirar el borde rígido en el perfil de usuario y modernizar la tarjeta de credenciales.
* **Data-Grids en Banco de Reactivos:** Implementar footer institucional con selector por defecto de 10 filas y controles de página.
* **Coordinador Bibliográfico:** Crear `planes/libros/libro_1_pla001_pla100.md`, `planes/libros/libro_2_pla101_actual.md` y `planes/indice_bitacoras.md`.
* **Documentación Técnica:** Actualizar `README.md`, `PR.md` y `PRD.md`.

---

## 3. Matriz de Cambios e Implementación

### 3.1 Base de Datos y Backend
* `api/app/Services/PerfilInstitucionalService.php`: Corregir accesores y rutas de logos con fallback si el archivo no existe en disco.
* `api/app/Http/Controllers/PerfilInstitucionalController.php`: Relajar validación `email:dns` a `email`, flexibilizar teléfonos y garantizar persistencia atómica.
* `api/app/Services/VisitasPortalService.php`: Eliminar baseline artificial para mostrar exclusivamente el conteo real registrado.

### 3.2 Vistas Frontend y Modularización
* `api/resources/views/partials/dashboard-sidebar.blade.php`: Unificar menú eliminando el duplicado `configuración de sede`.
* `api/resources/views/components/layouts/app.blade.php`: Reorganizar el menú superior con dropdown "Certamen ▾" y suprimir el doble encabezado.
* `api/resources/views/livewire/paginas/inicio.blade.php`: Ajustar proporciones del hero al viewport.
* `api/resources/views/dashboard/perfil_institucional/formulario.blade.php`: Aplicar `onerror` en el logo principal y unificar clave de plantel.
* `api/resources/views/dashboard/modulos/seccion_usuarios_gestion.blade.php`: Añadir pestaña "Usuarios y Planteles Demo (Simuladores)".
* `api/resources/views/dashboard/modulos/seccion_perfil.blade.php`: Eliminar marco rígido del avatar y rediseñar tarjeta de perfil.
* `api/resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php` y `public/js/modulos/banco-reactivos.js`: Implementar footer data-grid con paginación de 10 filas por defecto.

---

## 4. Criterios de Aceptación (DoD)

- [ ] Cero desbordamiento horizontal en el menú superior en resoluciones de 1024px a 4K.
- [ ] Carga inicial de portada sin cortes ni doble header.
- [ ] Perfil institucional guarda y persiste cambios en BD sin errores 422 y sin logo roto.
- [ ] Menú lateral del dashboard no duplica configuración de sede y perfil institucional.
- [ ] Contador de visitas refleja únicamente datos reales de telemetría.
- [ ] Padrón de usuarios tiene pestaña separada para cuentas y planteles demo.
- [ ] Fotografía de perfil se presenta sin marco y con diseño refinado.
- [ ] Banco de reactivos cuenta con footer institucional de data grid y paginación de 10 por página.
- [ ] Libros de bitácoras 1 y 2 creados e indexados en el Coordinador Bibliográfico.
- [ ] `README.md`, `PR.md` y `PRD.md` actualizados.
- [ ] Suite de pruebas 100% verde (cero regresiones).
