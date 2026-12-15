# Plan de Acción: PLA-140 — Remediación Integral (Menú Certamen, Google OAuth + Avatar, Recuperación Unificada Sin Datos de Cuenta, Exclusión Demo, Encabezados Minimalistas, Coordinadores/Estudiantes con Domicilio y Cámara sin Fondo, Banco de Reactivos sin A/B/C/D + KaTeX, Mayor Acierto y Estado Situacional con Gráficas)

## 1. Contexto
Tras auditoría operativa en navegador y revisión de 13 capturas del usuario, se identificaron 16 puntos de remediación estructural y de experiencia de usuario que abarcan el portal público, autenticación y recuperación de contraseña, aislamiento estricto del entorno Sandbox/Demo, formularios de Coordinadores y Estudiantes, Banco de Reactivos/Sala de Examen, y Analítica/Estado Situacional.

## 2. Diagnóstico de Causa Raíz
1. **Menú Certamen inutilizable**: En `theme-default.css` (L1641-1642), `.site-nav` declaraba `position: relative; z-index: 10;` fuera de `@layer`, sobrescribiendo `sticky top-0 z-40` del `<header>` y quedando debajo de las capas `z-20` del hero; al bajar el puntero sobre el dropdown se disparaba `@mouseleave` y cerraba el menú.
2. **Error en Google OAuth + Avatar Google**: `cuentas_acceso.avatar_url` estaba limitado a `VARCHAR(255)` y `sp_actualizar_mfa_google_cuenta` no actualizaba el avatar cuando existía un valor previo/placeholder; además `partials/user-avatar.blade.php` carecía de `referrerpolicy="no-referrer"`, y el `catch` en `iniciarFlujoMfaGoogle` no registraba trazas en `laravel.log`.
3. **Recuperar y Restablecer Contraseña**: Seguían usando `<x-layouts.auth>` y la portada antigua en lugar del diseño split 70/30 de `login_plataforma.blade.php`, y `restablecer_contrasena.blade.php` exponía en texto claro correo y CURP de la cuenta.
4. **Logo del Dashboard**: Contenía la clase `header-logo-chip` que dibujaba un recuadro con fondo detrás del isotipo.
5. **Filtración de datos Demo/Sandbox**: `sp_obtener_alumnos_inscritos_resultados`, `obtenerAlumnosCoordinador()`, `CoordinadorPlantelController` y selectores de planteles no excluían `DEMO%`/`SBX%`/`18DEMO%` para usuarios reales.
6. **Coordinadores**: Faltaba bloqueo cuando la CURP pertenece a un alumno (`vw_curp_es_alumno`) y campos de domicilio en la interfaz/controlador.
7. **Estudiantes**: Encabezado comprimido por `shrink-0` en fila con botones; modal de alta demasiado compacto y sin domicilio ni cámara web con remoción de fondo.
8. **Banco de Reactivos y Sala de Examen**: Se imprimían etiquetas `A, B, C, D` en la tabla y edición, las fórmulas LaTeX se mostraban crudas (`\(...\)`) sin pasar por KaTeX en la tabla ni en opciones de examen, y los filtros usaban nombres largos de ejes.
9. **Analítica y Estado Situacional**: `reactivos-criticos` y `reporte-pedagogico` cargaban la misma vista (`seccion_departamentos_itnn.blade.php`), faltaba tabla de reactivos con mayor tasa de acierto, y `seccion_estado_situacional_plantel.blade.php` tenía un encabezado degradado desbordado sin gráficas Chart.js alimentadas desde las vistas SQL.

## 3. Solución Implementada
- **Migración `2026_11_19_000138_remediacion_integral_auth_demo_domicilio_analitica_pla140.php`**:
  - Ampliación de `cuentas_acceso.avatar_url` a `VARCHAR(512)` y alta del estilo `'google'` en `cat_estilos_avatar`.
  - Actualización de `sp_actualizar_mfa_google_cuenta` (VARCHAR 512 + sincronización siempre activa de avatar Google).
  - Actualización de `sp_obtener_alumnos_inscritos_resultados` para excluir estrictamente `DEMO%`/`SBX%`/`18DEMO%` cuando el usuario autenticado es real.
  - Nuevas vistas SP-Only `vw_curp_es_alumno` y `vw_estado_situacional_ejes_plantel`, actualización de `vw_preferencias_usuario_detalle` y nuevo SP `sp_actualizar_domicilio_y_foto_participante`.
- **Navegación, Auth, Avatar y Recuperación**:
  - `.site-nav` elevado a `position: sticky; top: 0; z-index: 60;` y dropdown Certamen con `z-[80]`, `x-cloak` y temporizador de tolerancia de 240ms.
  - `recuperar_contrasena.blade.php` y `restablecer_contrasena.blade.php` homologados al split 70/30 de `login-home`, eliminando completamente cualquier dato personal/cuenta de la pantalla de restablecimiento.
  - `LoginWebController`, `User`, `PreferenciaUsuarioController`, `partials/user-avatar.blade.php` y `seccion_perfil.blade.php` habilitados para mostrar y elegir el Avatar Google (`referrerpolicy="no-referrer"`).
  - Logo del dashboard ampliado (`w-14 h-14 sm:w-16 sm:h-16`) y completamente sin fondo.
- **Coordinadores y Estudiantes**:
  - Encabezados minimalistas tipo "Agregar plantel" en todos los modales y vistas principales.
  - Coordinadores con verificación automática al completar 18 caracteres de CURP, bloqueo estricto de CURPs de alumnos (`es_alumno`), confirmación de traslado y sección completa de domicilio con autocompletado SEPOMEX.
  - Estudiantes con encabezado descomprimido, exclusión total de alumnos/planteles Demo, y formulario amplio (`max-w-5xl`) estilo Pre-Registro con domicilio SEPOMEX y nuevo módulo `api/public/js/core/camara-sin-fondo.js` (cámara web + remoción automática de fondo por BFS flood-fill a PNG transparente).
- **Banco de Reactivos y Sala de Examen**:
  - Cero etiquetas `A/B/C/D` en tabla, edición y examen.
  - Grid de respuestas con acciones Editar/Borrar y modal secundario `#modalCapturarRespuesta` (texto enriquecido, fórmulas LaTeX/KaTeX y subida de imagen con miniatura).
  - Renderizado KaTeX + HTML enriquecido en tabla del banco y en `sala-examen-dashboard.js` (planteamiento y opciones).
  - Nombres cortos en pestañas y filtros de ejes (`Biología`, `Ciencias Exactas`, `Economía y Admin.`, `Física`, `Matemáticas`, `Química`).
- **Analítica y Estado Situacional**:
  - Reactivos Críticos enriquecido con sección dedicada de **Reactivos con Mayor Tasa de Acierto (Fortalezas)**.
  - Nueva vista dedicada `seccion_reporte_pedagogico.blade.php` (cero duplicidad con `reactivos-criticos`) con gráficas Chart.js por eje y subsistema y recomendaciones curriculares por asignatura.
  - Estado Situacional rediseñado con encabezado minimalista, selector contenido y 3 gráficas interactivas Chart.js extraídas directamente de las vistas SQL (`vw_estado_situacional_ejes_plantel`, `vw_analitica_por_eje`, `vw_estado_situacional_macroareas_plantel`, `vw_metricas_reactivos_detalladas`).

## 4. Pruebas y Certificación
- Suite integral `Pla140RemediacionIntegralUxAuthDemoReactivosAnaliticaTest.php` + suites de regresión y gobernanza `AccesoDatosSpOnlyTest`.
