# Plan de Acción PLA-030
## Versión: v1.0
## Agentes: orquestador, analista-funcional, arquitecto-datos, backend-laravel, frontend-livewire-filament, disenador-ui-ux, seguridad, qa-tester
## Fecha: 2026-10-19

---

### 1. Contexto
El usuario ha detectado que en el dashboard modular los resultados oficiales no se visualizaban (mostrándose tarjetas provisionales) y ha instruido unificar el acceso a través de un **único login institucional** (`/login`) que habilite dinámicamente las funciones, navegación y alcance de datos según el tipo de perfil del usuario. Los perfiles definidos formalmente son:
1. **Super Admin**: Acceso total y sin restricciones.
2. **Director Plantel ITNN**: Dirección general de la sede anfitriona (identidad, convocatorias, reportes globales, rankings).
3. **Director EMS**: Restricción estricta a su plantel (`clave_plantel`), con acceso a sus docentes, alumnos inscritos, resultados de exámenes, resultados de encuestas de IQ y perfiles vocacionales (afinidad a ingenierías ITNN), y docentes designados como evaluadores.
4. **Evaluador**: Revisión y calificación de reactivos de su eje temático con exclusión estricta de su propio plantel.
5. **Alumnos**: Ficha de registro, sala de examen, test de IQ/vocacional y consulta de sus propios resultados.
6. **Personal del ITNN**:
   - Depto. de Vinculación (seguimiento de planteles EMS y autoridades).
   - Depto. de Planeación (analítica, conversión de aspirantes, indicadores de subsistemas).
   - Depto. de Desarrollo Académico (reactivos críticos $\ge 75\%$ error, reporte pedagógico).
   - Subdirección Académica (supervisión académica, comités y dictámenes).

---

### 2. Objetivo
Implementar el sistema unificado de login, matriz de tipos de usuario (RBAC 5NF) y visualización integral de resultados con scoping estricto por institución, integrando tablas reales de exámenes, evaluaciones psicométricas de IQ y perfiles vocacionales RIASEC, padrón de docentes/evaluadores, filtros por plantel y vistas dinámicas en el dashboard SPA asíncrono.

---

### 3. Metas y Entregables
1. **Migración DDL 5NF y Catálogos (`2026_01_01_000027_roles_institucionales_y_vistas_resultados.php`)**:
   - Actualización del catálogo `roles` con los 9 perfiles institucionales canónicos.
   - Stored Procedure `sp_obtener_resultados_institucionales` con scoping por rol y `clave_plantel`.
   - Stored Procedure `sp_obtener_evaluaciones_iq_vocacional` con métricas psicométricas y percentiles.
   - Stored Procedure `sp_obtener_docentes_evaluadores_plantel`.
2. **Servicio y Lógica de Negocio (`ResultadosInstitucionalesService.php`)**:
   - Scoping automático según `User::getClavePlantelAsignadaAttribute()`.
   - Métricas de IQ (rango CI, percentiles, estado) y Perfil Vocacional RIASEC (afinidad a TIC, IGE, IDC).
   - Métricas departamentales ITNN (Vinculación, Planeación, Desarrollo Académico, Subdirección).
3. **Modelos y Extensiones de Usuario (`User.php`)**:
   - Accesores canónicos `tipo_usuario`, `rol_etiqueta`, `clave_plantel_asignada`, `esDirectorEms()`, `esDirectorItnn()`, etc.
   - Soporte para inicio de sesión unificado en `LoginWebController.php` con redirección centralizada al dashboard dinámico.
4. **Controlador y Endpoints Asíncronos (`ResultadosInstitucionalesController.php`)**:
   - Endpoints para consulta de resultados de examen, evaluaciones psicométricas/IQ, docentes evaluadores y catálogo de tipos de usuario.
5. **Vistas e Interfaz UI/UX en Dashboard (`modulo_dinamico.blade.php`)**:
   - Módulo `resultados` y `resultados-fase1` con tabla interactiva de puntajes oficiales, filtros por eje y búsqueda.
   - Módulo `psicometrico-vocacional` para Director EMS y Directivos con desglose de IQ y perfiles RIASEC.
   - Módulo `docentes-plantel` mostrando personal docente y marcando con badge quiénes son Evaluadores acreditados.
   - Módulo `estudiantes` mostrando aspirantes inscritos del plantel.
   - Apartado interactivo de **"Tipos de Perfil de Usuario y Permisos"** (`tipos-usuario`) con simulador de conmutación de rol para pruebas.
   - Actualización del sidebar colapsable en [`dashboard-sidebar.blade.php`](file:///c:/xampp/htdocs/ciencias-basicas/api/resources/views/partials/dashboard-sidebar.blade.php) para renderizar menús contextuales por perfil.
6. **Suite de Pruebas Automatizadas**:
   - `tests/Feature/TiposUsuarioYResultadosScopedTest.php` validando los 6 tipos de usuario, login unificado, scoping estricto y renderizado de resultados.
