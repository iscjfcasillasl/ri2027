# Plan de Acción PLA-108: Simulador Exclusivo con Cuentas Demo, Saneamiento de Registros, Configuración Dinámica de Convocatoria y Erradicación Definitiva de Bugs Visuales en Portada

- **Versión:** `v1.0`
- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester` / `seguridad`
- **Estado:** **En Progreso**

---

## 1. Contexto y Diagnóstico Causa-Raíz

El usuario reporta cuatro requerimientos críticos acompañados de la captura `media_1793999927026_9ed74c46.jpg`:

1. **Persistencia de bugs en portada (`/` y `/home`):**
   - **Doble Encabezado:** Se observa la franja blanca gubernamental (`header-logos`) encimada sobre la barra azul marino institucional (`site-nav`).
   - **Menú Saturado y Desbordamiento Horizontal:** La barra contiene 11 elementos consecutivos, provocando que el botón "Iniciar Sesión" se corte como `ACCES...` con barra de desplazamiento horizontal.
   - **Texto Roto `Campus ITNN`:** La propiedad `fondo_hero_url` en base de datos apunta a un archivo inexistente en storage, renderizando el texto alternativo `alt="Campus ITNN"` como texto roto sobre el hero.
   - **Espacio en Blanco Masivo Inferior:** La directiva `request()->routeIs('inicio')` evalúa a falso bajo el enrutamiento de Apache en subdirectorio (`/retoiguana/api/public/`), provocando que `components/layouts/app.blade.php` renderice la rama `@else` con márgenes, padding blanco y colapso de altura de la columna derecha (56%).
2. **Simulador Exclusivo con Cuentas Demo:**
   - La entrada al simulador (`/simulador` o "Acceder a Sala") debe ofrecer un selector exclusivo de cuentas demo oficiales (Aspirantes Matemáticas, Física, Química, Coordinador, Evaluador y Director) para familiarización con la plataforma.
3. **Restricción de Contraseñas y Validez Oficial en Cuentas Demo:**
   - Las cuentas demo **no pueden cambiar su contraseña** bajo ningún medio (recuperación, perfil ni panel).
   - Sus registros persisten en base de datos para trazabilidad de pruebas pero **sin valor oficial** (excluidas de promedios, rankings oficiales y convocatorias).
   - El Super Administrador debe contar con una herramienta interactiva para **purgar/sanear los registros procedentes de cuentas demo** (respuestas de examen, exámenes temporales, evaluaciones) restaurando el estado a `PROG` para nuevas pruebas.
4. **Actualización de Parámetros de la Convocatoria Vigente:**
   - Permitir actualizar parámetros clave de la convocatoria activa (fechas de registro/cierre, bases, objetivos, imágenes, logotipos y banner) sin perder la convocatoria vigente y reflejándose en las fases y cronograma.

---

## 2. Metas Específicas

* [ ] **Fase 1:** Resolver definitivamente la portada `/` en `components/layouts/app.blade.php` e `inicio.blade.php`: cero doble header, menú con dropdown "Certamen ▾", erradicación del texto `Campus ITNN` y fijación a 100vh sin scroll vertical ni horizontal.
* [ ] **Fase 2:** Crear la interfaz interactiva del **Simulador con Cuentas Demo Oficiales** (`/simulador`) con selección rápida de rol y acceso directo a la sala embebida.
* [ ] **Fase 3:** Implementar el candado de seguridad que prohíbe el cambio de contraseña para cuentas demo (`DEMO%`).
* [ ] **Fase 4:** Crear el servicio y endpoint de **Saneamiento de Registros Demo** (`POST /dashboard/admin/saneamiento-demos`) con botón en el panel de usuarios y auditoría.
* [ ] **Fase 5:** Implementar el módulo y endpoints para la **Configuración y Actualización de Parámetros de la Convocatoria Vigente** (`fechas`, `bases`, `imagenes`).
* [ ] **Fase 6:** Asegurar que las consultas de resultados y rankings oficiales ignoren registros demo (`where curp_alumno not like 'DEMO%'`).
* [ ] **Fase 7:** Ejecutar suites de pruebas automatizadas y certificar 100% verde con cero deudas en el guard SP-Only.

---

## 3. Plan de Ejecución Detallado

1. **Frontend / Layout (`app.blade.php`, `inicio.blade.php`, `Inicio.php`):**
   - Inyectar explícitamente `'isHome' => true` desde `Inicio::render()` a `components.layouts.app`.
   - Modificar `app.blade.php` para que `$esInicio = ($isHome ?? false) || request()->routeIs('inicio', 'home') || request()->is('/') || request()->path() === '/' || request()->path() === '';`.
   - En `app.blade.php`, condensar el menú de escritorio en:
     * Primarios: Inicio, Convocatoria, Cronograma, Planteles EMS.
     * Dropdown Alpine.js "Certamen ▾": Categorías, Premios, Consultar Folio, Resultados, Avisos.
     * Acciones: Pre-Registro + Iniciar Sesión.
   - En `inicio.blade.php`, verificar la existencia física de `$fondoHeroUrl` antes de renderizar la etiqueta `<img>` y agregar `alt="" onerror="this.style.display='none';"`.
2. **Simulador de Cuentas Demo (`/simulador`):**
   - Crear la vista de selección oficial con tarjetas estilizadas de las cuentas demo disponibles.
   - Enlace directo con login transparente y redirección a `/dashboard/admin?modulo=aplicacion-fase1`.
3. **Bloqueo de Cambio de Password Demo:**
   - En `AdminController.php`, `RecuperacionContrasenaController.php` y validaciones de perfil: bloquear cambio de contraseña para cualquier usuario cuyo CURP inicie con `DEMO` o correo contenga `demo.`.
4. **Saneamiento de Registros Demo:**
   - Crear `SaneamientoCuentasDemoService.php` con transacción atómica que elimine respuestas de examen, resetee exámenes demo a `PROG`, limpie caché y evaluaciones psicométricas de prueba.
   - Endpoint `POST /dashboard/admin/saneamiento-demos` con confirmación modal en `seccion_usuarios_gestion.blade.php`.
5. **Configuración de Convocatoria:**
   - Endpoint `POST /institucional/convocatoria/parametros/guardar` en `FasesYDictamenesController.php`.
   - Formulario de edición en `seccion_fases_convocatoria.blade.php`.
6. **Resultados Oficiales:**
   - Filtrar `curp_alumno NOT LIKE 'DEMO%'` en `ResultadosInstitucionalesService.php`.
