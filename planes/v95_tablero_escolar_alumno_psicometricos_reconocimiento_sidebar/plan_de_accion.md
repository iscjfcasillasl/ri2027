# Plan de Acción PLA-095: Tablero Escolar del Alumno, Desacoplamiento de Pruebas Psicométricas (Vocacional e IQ), Reconocimiento Oficial con QR y Ergonomía del Sidebar

- **ID del Plan**: `PLA-095`
- **Versión**: `v1.0`
- **Fecha**: 2026-11-04
- **Agentes Responsables**: `orquestador`, `frontend-livewire-filament`, `backend-laravel`, `arquitecto-datos`, `seguridad`, `disenador-ui-ux`, `qa-tester`.
- **Estado**: **Completado**

---

## 1. Diagnóstico de Causa Raíz

1. **Vulnerabilidad de Autorización y Exposición Administrativa a Alumnos**:
   - En `seccion_fases_convocatoria.blade.php`, los botones de activar/desactivar fases estaban expuestos sin validar el rol del usuario, permitiendo que un alumno pudiera potencialmente enviar peticiones de conmutación.
   - En `dashboard/admin.blade.php`, la vista cargaba incondicionalmente `seccion_dashboard.blade.php` ("Vista General ECB-ITNN" con KPIs de coordinadores y padrones), en lugar de un portal dedicado al sustentante.
   - En `partials/dashboard-sidebar.blade.php`, la sección "Tipos de Usuario y Roles" se presentaba a cualquier usuario autenticado que no fuera Super Admin o Director ITNN, exponiendo la matriz de roles y el botón de administración a los alumnos.
2. **Tablero Escolar Exclusivo del Alumno Inexistente**:
   - El alumno carecía de una ficha escolar protegida que proyectara de manera fehaciente su adscripción: nombre oficial completo del plantel EMS, logotipo institucional, siglas de subsistema, CCT y dirección completa normalizada (SEPOMEX).
3. **Mezcla Indebida de Evaluaciones Psicométricas**:
   - El Test Vocacional (modelo RIASEC de Holland, 24 reactivos Likert 1-4) y el Test de Coeficiente Intelectual (12 matrices lógicas y deducción formal) estaban agrupados en un solo enlace genérico ("Mi Test IQ y Vocacional"), imposibilitando el diagnóstico diferencial y la repetibilidad independiente.
4. **Ausencia de Expedición Inmediata del Reconocimiento Oficial**:
   - No existía un módulo interactivo para que el alumno sustentante descargara o imprimiera su diploma de participación foliado con firma digital y validación pública QR tras culminar sus evaluaciones.
5. **Deformación Geométrica del Botón de Colapso del Menú Lateral**:
   - El botón `#sidebarCenterToggle` sufría una deformación en forma de elipse aplastada debido a que `.sidebar-institucional` forzaba `overflow: hidden`, recortando el botón posicionado a `-right-3.5`, y carecía de `aspect-ratio: 1/1` y `flex-shrink: 0`.
6. **Depuración de Reactivos y Catálogo Incompleto en Base de Datos**:
   - Reactivos en bruto sin opciones de respuesta ("Reactivo elaborado en plantel externo 8") provocaban pantallas de examen desprovistas de tarjetas interactivas de respuesta.

---

## 2. Acciones Ejecutadas

### 2.1 Blindaje RBAC y Restricción de Módulos para Alumnos (`ALUM`)
- **`partials/dashboard-sidebar.blade.php`**:
  - Exclusión estricta de alumnos (`!$esAlumno`) en la inyección del módulo "Tipos de Usuario y Roles" y en la categoría "ADMINISTRACIÓN DEL SISTEMA".
  - Agrupación del menú de participación del alumno en 6 accesos especializados:
    1. `mi-test-vocacional` (`modulo: test-vocacional`)
    2. `mi-test-iq` (`modulo: test-iq`)
    3. `mi-sala-examen` (`modulo: aplicacion-fase1`)
    4. `mis-simulacros` (`modulo: simulacros`)
    5. `mis-resultados` (`modulo: resultados`)
    6. `mi-reconocimiento` (`modulo: reconocimiento`)
- **`PreferenciaUsuarioController.php`**:
  - Guardián en `cargarModulo()`: si un usuario con rol `ALUM` solicita módulos administrativos (`tipos-usuario`, `roles`, `usuarios`, `auditoria`, `configuracion`, etc.), se deniega la petición respondiendo HTTP 403 `Acceso restringido`.
- **`dashboard/modulos/seccion_fases_convocatoria.blade.php`**:
  - Verificación de privilegios administrativos (`SUPER_ADMIN`, `ADM`, `DIR_ITNN`, `SUB_ACAD`). Si el usuario es alumno, el encabezado conmuta a "Cronograma Oficial y Calendario de Fases" y se oculta completamente el botón "Activar/Desactivar Fase" y su script JavaScript, mostrando badges informativos de solo lectura.
- **`dashboard/admin.blade.php`**:
  - Renderizado condicional adaptativo: si el usuario autenticado tiene rol `ALUM`, incluye automáticamente `seccion_dashboard_alumno` con título "Mi Portal de Participación", eliminando de raíz la vista de coordinadores ECB-ITNN.

### 2.2 Tablero Escolar Exclusivo del Alumno (`seccion_dashboard_alumno.blade.php`)
- **Cabecera de Identidad**: Saludo institucional, insignia oficial del evento 2027, Folio Oficial (`RI27-...`), CURP de identidad central y Eje STEM asignado.
- **Ficha Escolar Acreditada (Solo Lectura)**:
  - Logotipo del plantel/subsistema, CCT oficial (`18DCM0002V`), Siglas (`DGETAyCM`), Nombre completo (`CENTRO DE ESTUDIOS TECNOLOGICOS DEL MAR NUM. 06`).
  - Dirección física normalizada: Localidad (`Cruz de Huanacaxtle`), Municipio y Estado (`Bahía de Banderas, Nayarit`) y Código Postal SEPOMEX (`C.P. 63734`).
  - Distintivo de salvaguarda: *"Datos validados por tu Dirección EMS · No modificables por el alumno"*.
- **Cuadrícula de las 4 Evaluaciones Clave**:
  1. *Test Vocacional RIASEC*: Diagnóstico neutral de 24 reactivos Likert (1-4) en 6 dimensiones Holland.
  2. *Test de Coeficiente Intelectual (IQ)*: Batería de 12 matrices progresivas y deducción formal.
  3. *Sala de Examen Oficial*: Examen cronometrado en vivo con resiliencia y exclusión por plantel.
  4. *Reconocimiento Oficial*: Constancia foliada descargable con firma digital y validación QR.

### 2.3 Servicios y Controladores Desacoplados (`PsicometricoEstudianteController.php`)
- Controlador desacoplado bajo estándar PHP 8.3 con `declare(strict_types=1);` y tipado estricto.
- Operaciones 100% Zero-Trust:
  - Lecturas exclusivas por vistas SQL: `vw_evaluaciones_aspirantes`, `vw_reactivos_psicometricos_catalogo`, `vw_opciones_psicometricas_catalogo`, `vw_respuestas_aspirantes_psi`, `vw_inscripciones_aspirantes`, `vw_documentos_expedidos_detalle`, `vw_planteles_medio_superior_detalle`.
  - Mutaciones exclusivas vía Stored Procedures: `sp_iniciar_evaluacion_aspirante`, `sp_guardar_respuesta_psicometrica`, `sp_finalizar_evaluacion_vocacional`, `sp_finalizar_evaluacion_iq`, `sp_expedir_documento_foliado`.
- Soporte para **repetibilidad dinámica**: endpoint `/estudiante/psicometrico/reiniciar` para recalcular habilidades e intereses en múltiples intentos sin degradar el historial.
- Neutralidad vocacional estricta: diagnósticos RIASEC calculados de forma 100% objetiva sin sesgos hacia carreras ofertadas por el ITNN.

### 2.4 Reconocimiento Oficial Foliado con QR (`seccion_reconocimiento_alumno.blade.php`)
- Cédula oficial de reconocimiento con membrete institucional (SEP, TecNM, ITNN).
- Folio único institucional (`FOL-RI27-...`), sello digital criptográfico SHA-256 de 64 caracteres generado al finalizar, y código QR dinámico apuntando a `/verificar-documento/{folio}`.
- Opciones de impresión directa (`window.print()`) y descarga en PDF.

### 2.5 Reparación Geométrica del Botón del Sidebar (`layouts/dashboard.blade.php`)
- Blindaje de `.sidebar-institucional` con `overflow: visible !important;` y reubicación del scroll interno en `.sidebar-nav-container` (`overflow-y: auto !important; overflow-x: hidden !important;`).
- Propiedades fijadas en `#sidebarCenterToggle`: `width: 32px !important; height: 32px !important; aspect-ratio: 1/1 !important; flex-shrink: 0 !important; border-radius: 9999px !important;` eliminando cualquier distorsión elíptica.

### 2.6 Depuración de Base de Datos y Calidad
- Normalización de reactivos científicos STEM con fórmulas MathJax LaTeX y 4 opciones completas en `opciones_respuesta` (`REA_AJENO_01` a `10`, `REA_LOCAL_01` a `05`, `REA_TEST_CRIT_01`, `REA_SEC_01`, `REA_SEC_02`).
- Expansión de catálogo psicométrico en `reactivos_psicometricos` y `opciones_psicometricas`: 12 reactivos de IQ (`IQ_001` a `IQ_012`) y 24 reactivos RIASEC (`VOC_*_01` a `04`).
- Creación de vistas SQL: `vw_evaluaciones_aspirantes`, `vw_respuestas_aspirantes_psi`, `vw_alumno_sede_registro`.

---

## 3. Pruebas Automatizadas y Verificación

- `AccesoDatosSpOnlyTest`: 2/2 tests aprobados (baseline en 0 deudas, cero accesos directos a tablas base en `app/`).
- `AlumnoTableroYPsicometricoTest`: 6/6 tests aprobados:
  1. `alumno_no_puede_acceder_a_modulos_administrativos` (403 verificado).
  2. `alumno_no_puede_conmutar_fases_de_convocatoria` (403 verificado).
  3. `alumno_puede_iniciar_y_consultar_bateria_vocacional` (24 reactivos verificados).
  4. `alumno_puede_guardar_respuesta_vocacional_y_finalizar` (perfil RIASEC generado).
  5. `alumno_puede_iniciar_y_finalizar_test_de_iq` (12 reactivos, CI y percentil calculados).
  6. `alumno_puede_obtener_reconocimiento_oficial_con_sello_sha256` (hash de 64 chars y QR verificado).
- `SalaExamenCronometradoTest`: 6/6 tests aprobados (57 aserciones).
- `EvaluacionPsicometricaTest`: 3/3 tests aprobados.
- `CoordinadoresPermisosYDisenoVisualTest`: 4/4 tests aprobados.
- `RegistroAspiranteAutocompletadoTest`: 9/9 tests aprobados.
- `SidebarFullHeightEIntegridadLoginPortadaTest`: 5/5 tests aprobados.
- `HomogeneizacionVisualConfiguracionTest`: 8/8 tests aprobados.
- `LoginWebPerfilesCanonicosYExportacionTest`: 9/9 tests aprobados.
- `RedisenioUiMinimalistaYTemasTest`: 6/6 tests aprobados.
- `FlujoMfaHistorialValidacionTest`: 6/6 tests aprobados.
- `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`: 3/3 tests aprobados.
- Compilación de hoja de diseño visual: `php artisan retoiguana:publicar-tema` (60,737 bytes).
