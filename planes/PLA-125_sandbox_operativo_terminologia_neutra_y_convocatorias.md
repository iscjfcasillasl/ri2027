# PLA-125 · Sandbox Operativo Aislado a Datos Demo, Corrección Visual/JS, Terminología Neutra y Gestión Completa de Convocatorias

- **Fecha**: 2026-11-13 (Cierre: 2026-11-17)
- **Estado**: COMPLETADO (100% Verde · Regresión Cero)
- **Objetivo**: Habilitar operación completa en entorno Sandbox vinculada exclusivamente a datos Demo (con prohibición absoluta de cambio de contraseñas), resolver todas las incidencias visuales/JS reportadas en capturas, homologar terminología neutra institucional (`Nivel Medio Superior` / `Instituto Tecnológico del Norte de Nayarit` / `TecNM | Norte Nayarit`), y habilitar edición integral de convocatorias, fechas de fases y su sincronización inmediata en `landing-home`.

## 1. Entregables Realizados

### 1.1 Base de Datos Relacional y Stored Procedures (5FN SP-Only / View-Only)
- **Migración `2026_11_13_000120_sandbox_operativo_y_fases_convocatoria_pla125.php`**:
  - Tabla `sandbox_registros_temporales` y vista `vw_sandbox_registros_temporales` para auditar artefactos efímeros generados en Sandbox.
  - Stored Procedure `sp_sandbox_registrar_artefacto(p_tipo, p_clave, p_curp)`.
  - Stored Procedure `sp_actualizar_fase_convocatoria(...)` para editar fechas, modalidad, sede y reglas de fases de convocatoria oficial.
  - Perfiles Demo adicionales completados: `DEMO010101HNNSDO05` (Docente), `DEMO010101HNNSOR07` (Orientador Vocacional), reactivos Demo STEM (`READEM01` a `READEM10`) y Psicométricos (`IQDEM*`, `VOCDEM*`).
- **Migración `2026_11_13_000121_reparar_sp_validar_inscripcion_alumno_pla125.php`**:
  - Corrección de `sp_validar_inscripcion_alumno` para admitir validación de inscripción por directores vigentes en `historial_directores_plantel` y docentes adscritos (`historial_docentes_plantel`).
- **Migración `2026_11_13_000122_blindar_saneamiento_demo_y_restaurar_integridad_pla125.php`**:
  - Creación de autor externo Sandbox `SBXAUT010101HNNS06` adscrito a plantel `18DCT0157G` para preservar la regla de exclusión por plantel en exámenes de sustentantes de `18DCT0100F`.
  - Reemplazo y blindaje de `sp_sanear_cuentas_demo()` con orden estricto de eliminación hijo -> padre eliminando errores de foreign key en `convocatoria_docentes_plantel` e `historial_docentes_plantel`.
- **Migración `2026_11_13_000123_restaurar_folio_anomalia_5fn_pla125.php`**:
  - Preservación íntegra del caso documentado de anomalía de CURP en asignación de examen (`INSTESTSIN01` / `EXMATALUM08261015182203`).
- **Migración `2026_11_13_000124_blindar_transacciones_sp_rbac_y_saneamiento_pla125.php`**:
  - Erradicación de fuga transaccional y bloqueos exclusivos (X-locks) en `usuario_ejes` mediante reubicación de validaciones RBAC antes de `START TRANSACTION;` y declaración de `EXIT HANDLER FOR SQLEXCEPTION` con `ROLLBACK` y `RESIGNAL`.
  - Optimización de `sp_sanear_cuentas_demo()` para omitir escaneos de cascada cuando `sandbox_registros_temporales` no contiene artefactos, garantizando tiempos de ejecución ultrarrápidos (< 20ms) y cero contención en la suite completa de pruebas.

### 1.2 Backend, Seguridad y Aislamiento Sandbox
- **`App\Services\SandboxGuardService`**:
  - Validación centralizada de cuentas demo, reactivos demo, inscripciones demo y exámenes demo.
  - Bloqueo estricto contra mutaciones de contraseña en Sandbox (`HTTP 403`, `sandbox_password_locked: true`).
  - Bloqueo de alteración de entidades de producción desde cuentas demo (`HTTP 403`, `sandbox_isolated: true`).
- **Controladores y Servicios Adaptados**:
  - `BancoReactivosController`: filtrado dinámico en Sandbox para listar únicamente reactivos Demo; creación y edición de reactivos con prefijo `REASBX-*` y registro en `sandbox_registros_temporales`.
  - `ParticipantesInstitucionalesController`: ensamble de exámenes en Sandbox con adscripción forzada a plantel demo y registro de artefactos efímeros.
  - `PlantelesEmsController`: bloqueo de cambio de contraseña en endpoints de edición docente/personal para cuentas demo.
  - `FasesYDictamenesController`: endpoint `POST /institucional/convocatoria/fases/actualizar` con invalidación inmediata de caché de portal y convocatorias.
  - `LoginWebController`, `PreferenciaUsuarioController`, `RecuperacionContrasenaController`, `ActivarCuenta`, `ActivacionCuentaService`: blindaje de contraseñas y saneamiento seguro.

### 1.3 Frontend, Vistas Institucionales y Terminología Neutra
- **Sustitución de Acrónimos por Terminología Institucional Neutra**:
  - Sustitución de `EMS` visible por *"Nivel Medio Superior"*, *"Escuelas de Nivel Medio Superior"*, *"Preparatorias, Colegios y Bachilleratos"*.
  - Sustitución de `ITNN` aislado por *"Instituto Tecnológico del Norte de Nayarit"* o *"TecNM | Norte Nayarit"*.
- **Correcciones UI/UX**:
  - `paginas/simulador_selector.blade.php`: presentación clara de todos los roles de Nivel Medio Superior (Director, Coordinador, Docente, Evaluador, Orientador) y Alumnos demo.
  - `theme-default.css`: clases de contraste y visibilidad `.ri-datagrid-footer.hidden { display: none !important; }`, `.ri-situacional-hero`, `.ri-simulador-hero`.
  - Recompilación con Vite (`npm run build`) y publicación de tema (`retoiguana:publicar-tema`).
  - `banco-reactivos.js`: montaje idempotente, cancelación por `AbortController`, manejo de `!res.ok` y limpieza adecuada de tabla y paginador ante 0 resultados.
  - `seccion_fases_convocatoria.blade.php` y `inicio.blade.php`: modal para edición de fases de convocatoria y publicación transparente de fechas y modalidades en el Landing Home oficial.

### 1.4 Verificación de Calidad
- Suite dedicada: `tests/Feature/Pla125SandboxOperativoYTerminologiaTest.php` (5/5 en verde).
- Validación de regresión en suites correlacionadas: `AccesoDatosSpOnlyTest` (2/2), `AuditoriaIntegralDiezIteracionesPla115Test` (6/6), `PanelEvaluadorYActivacionMfaTest` (9/9), `NormalizacionExamenes5FNTest` (5/5), `Pla124RemediacionEstructuralTest` (6/6).
