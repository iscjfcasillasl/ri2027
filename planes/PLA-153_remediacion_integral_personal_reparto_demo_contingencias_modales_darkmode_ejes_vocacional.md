# PLA-153: Remediación Integral de Personal y Distribución de Reactivos, Coherencia del Plantel Demo, Modales Homogéneos, Contingencias Automatizadas, Modo Oscuro, Aislamiento de Ejes en Exámenes y Diagnóstico Vocacional

*   **Author:** jfcaslom
*   **Status:** Completed (100% Verde)
*   **Date:** 2026-12-01

--------------------------------------------------------------------------------

## Overview

Este documento define el alcance, los problemas verificados en código y base de datos, los objetivos medibles, las restricciones fuera de alcance, las preguntas abiertas de arquitectura y los recorridos críticos de usuario (CUJs) para el paquete de remediación **PLA-153** de la Plataforma Reto Iguana ITNN.

El paquete atiende nueve defectos interrelacionados detectados en operación y revisión visual del panel administrativo, del plantel de pruebas Sandbox (`18DCT0100F`) y del portal del estudiante:

1. Exposición de identificadores internos de base de datos en la interfaz de personal escolar, ausencia de separación de ejes temáticos según facultades del rol y falta de un algoritmo de reparto equitativo de reactivos entre evaluadores.
2. Incongruencia numérica total en el panel del Director de plantel Demo (`18DCT0100F`), permanencia de la etiqueta `"Preguntas de Práctica"` y prefijos `[DEMO]` en reactivos, y falta de generación automática masiva de exámenes al concluir la fase de elaboración y validación de reactivos.
3. Falta de homogeneidad visual en los formularios modales del tablero (14+ modales con encabezados oscuros/degradados, tarjetas planas o botones inconsistentes frente al estándar oficial).
4. Flujo incompleto de reportes de contingencia: faltan selección múltiple de tipos de contingencia, carga de evidencias (imágenes/oficios PDF), máquina de tres estados hasta la aprobación y actualización automática de fechas en base de datos con bitácora histórica al aprobarse.
5. Ausencia de diagnósticos vocacionales realistas para usuarios Demo (cero registros Demo en `perfil_arquetipo`, `perfil_consentimiento` y `alumno_progreso_ronda`, además de duplicación de filas en `vw_orientador_arquetipos`).
6. Falta de realismo y coherencia relacional en los datos del plantel Demo `18DCT0100F` como entorno de capacitación fidedigno y aislado de producción.
7. Pérdida de contraste y desaparición de íconos de acción en modo oscuro en encabezados, tablas, modales y botones.
8. Mezcla de reactivos de distintos ejes temáticos dentro de un mismo examen tanto en exámenes Demo existentes (`EX-SIM-DEMO-02..11`) como en la capa de asignación, procedimientos almacenados y simulacros.
9. Mapa visual de fortalezas del estudiante que fabrica un arquetipo (`Explorador sistemático`) y una macro-área (`Ciencias Exactas`) cuando el alumno tiene `0/3` pruebas concluidas, grafica métricas sin normalizar y entrega recomendaciones genéricas sin orientación concreta hacia carreras profesionales.

---

## Síntesis Previa (`/idea-to-prompt` — 6 Pilares)

*   **Pilar 1 — Roles técnicos implicados (para fase de ejecución tras aprobación del diseño):** `arquitecto-datos` (esquema 5FN sin `AUTO_INCREMENT`/`ENUM`, SPs, vistas y trigger/evento de BD), `backend-laravel` (servicios de dominio SP-Only, distribución equitativa, generación automática por fase, contingencias con evidencias y motor vocacional), `frontend-livewire-filament` y `disenador-ui-ux` (modales estándar, modo oscuro WCAG AA, limpieza de códigos técnicos, mapa visual de fortalezas en JS ES6 externo sin inline), `seguridad` (RBAC por eje y aislamiento Sandbox), y `qa-tester` (`Harness²` con suite adversarial y verificación `AccesoDatosSpOnlyTest` en cero deuda).
*   **Pilar 2 — Superficies afectadas:** Base de datos MariaDB `reto_iguanas_v2` (migración `000153`), servicios y controladores de `api/app/` (`AsignadorExamenService`, `ExamenCronometradoService`, `ResultadosInstitucionalesService`, `PerfilPsicometricoIntegralService`, `PersonalPlantelService`, `BancoReactivosController`, `OrientadorYContingenciasController`, `FasesYDictamenesController`, `PreferenciaUsuarioController`, `RbacAutorizacionService`), hojas de estilo (`api/resources/css/tokens.css`, `app.css`, `themes/theme-default.css`), vistas Blade de `api/resources/views/dashboard/` y módulos JS ES6 de `api/public/js/modulos/`.
*   **Pilar 3 — Flujo de valor:** Separar roles y ejes -> repartir reactivos de forma equitativa por eje -> cerrar fase de elaboración/validación -> disparar generación automática de exámenes estrictamente monoeje -> atender contingencias con actualización automática de ventanas en BD -> presentar datos coherentes en modo claro y oscuro tanto en el tablero directivo como en el mapa vocacional profesional del alumno.
*   **Pilar 4 — Reglas absolutas invariantes:** Cero `AUTO_INCREMENT`, cero `ENUM`, cero JSON relacional (salvo `diseno_documento_json` de PLA-152), dominio 100% en español, patrón estricto SP-Only / View-Only (`vw_*` / `CALL sp_*`), congelamiento total de `login-home` (`/login`), CSP estricta sin JS/CSS inline ni `.innerHTML` inseguro, prohibición absoluta de exponer nombres o códigos de BD en la UI (Regla #15), exclusión por plantel obligatoria en producción y exceptuada exclusivamente en Sandbox/Demo.
*   **Pilar 5 — Criterios de verificación:** Pruebas PHPUnit adversariales de punta a punta por cada uno de los 9 requisitos, `AccesoDatosSpOnlyTest` con 0 deuda, `HomogeneizacionVisualConfiguracionTest` en verde, compilación limpia con `php artisan retoiguana:publicar-tema` y `npm.cmd run build`, y cero regresiones sobre `Pla125`, `Pla147`, `Pla151` y `Pla152`.
*   **Pilar 6 — Entregables de diseño y ejecución:** Borrador de diseño aprobado sección por sección (`design_draft.md` -> `planes/PLA-153_*.md`), revisión independiente Goldfish (`egm-design` / `egm-implementation-readiness`), ejecución paralela por carriles disjuntos (`/swarm`) y cierre en `planes/bitacora.md`.

---

## Análisis de Impacto Previo (`/gitnexus-impact-analysis`)

*   **Repositorio indexado:** `ri2027` (`C:\xampp\htdocs\retoiguana`, índice actualizado `2026-12-01`: 2,340 archivos, 41,784 símbolos, 346,994 aristas, 734 flujos).

| Símbolo / Clase | Riesgo GitNexus | Impacto Directo / Total | Procesos Afectados | Llamadores Confirmados (Grafo + Búsqueda Textual) |
| :--- | :---: | :---: | :---: | :--- |
| `AsignadorExamenService` | **CRITICAL** | 3 directos / 80 total | 172 | `InscripcionDirectorResource`, `ParticipantesInstitucionalesController`, `PreferenciaUsuarioController`, `ActivacionCuentaService` |
| `ExamenCronometradoService` | **CRITICAL** | 2 directos / 77 total | 171 | `IniciarOSincronizarExamenUseCase`, `GuardarRespuestaExamenUseCase`, `FinalizarExamenUseCase`, `PreferenciaUsuarioController`, `SalaExamen`, `seccion_aplicacion_fase1.blade.php` |
| `ResultadosInstitucionalesService` | **CRITICAL** | 1 directo / 78 total | 172 | `AdminController`, `ExportacionMultiformatoController`, `PreferenciaUsuarioController`, `ResultadosInstitucionalesController` |
| `FasesYDictamenesController` | **CRITICAL** | 1 directo / 296–442 total | — | Rutas administrativas en `api/routes/web.php:535-562` |
| `PreferenciaUsuarioController` | **CRITICAL** | 1 directo / 273 total | — | Despachador central de vistas SPA del tablero (`api/routes/web.php`) |
| `BancoReactivosController` | **MEDIUM** | 1 directo / 77 total | — | Rutas del banco de reactivos en `api/routes/web.php:271-276` |
| `OrientadorYContingenciasController` | **UNKNOWN** *(resuelto por texto)* | 0 en grafo / DI rutas | — | `api/routes/web.php:545-557` (13 rutas activas de orientador y reprogramaciones) |
| `PerfilPsicometricoIntegralService` | **UNKNOWN** *(resuelto por texto)* | 0 en grafo / DI Laravel | — | `MisionInstintoController`, `OrientadorYContingenciasController`, `PreferenciaUsuarioController` |
| `PersonalPlantelService` | **UNKNOWN** *(resuelto por texto)* | 0 en grafo / DI Laravel | — | `PlantelesEmsController` (`L13, L33, L1102, L1107, L1220-1235`) |
| `RbacAutorizacionService` | **UNKNOWN** *(resuelto por texto)* | 0 en grafo / DI Laravel | — | Servicio transversal inyectado en controladores y middleware RBAC |

> **Advertencia de riesgo:** Cinco clases objetivo reportan riesgo **CRITICAL** en el grafo de dependencias; cualquier cambio de firma o contrato JSON rompería flujos de activación de alumnos, sala de examen Livewire, exportación de resultados y tablero SPA. Todo cambio deberá preservar compatibilidad de contratos existentes o actualizar de forma atómica cada llamador verificado.

---

## The Problem

La auditoría forense sobre el código fuente y la base de datos en vivo `reto_iguanas_v2` confirmó la causa raíz exacta de cada uno de los nueve problemas reportados:

1. **Personal escolar, exposición de códigos de BD y ausencia de reparto equitativo (Req #1):**
   * `seccion_docentes_plantel.blade.php` (L245, L250–254, L503, L524, L539), `dashboard-inicio.js` (L71), `banco-reactivos.js` (L232, L407), `seccion_rubricas_dictamenes.blade.php` y `PersonalPlantelService.php` (L871) imprimen códigos crudos de tablas y catálogos (`COORD_EMS`, `DOC_EVAL`, `DOC_EMS`, `DOC_ORIENT`, `DOC_ASESOR`, `BIO`, `ADM`, `FIS`, `MAT`, `QUI`, `CONV2027`).
   * `docentes-plantel.js` permite asignar ejes temáticos a roles que no tienen facultades de análisis ni dictamen sobre ejes (`Asesor(a) STEM`, `Orientador(a) Vocacional`, `Coordinador(a) EMS`), mientras que `BancoReactivosController` nunca filtra ni valida `$rbac->obtenerEjesAutorizados($user)` en `index()`, `crear()` ni `transicionarEstado()`. Además, `RbacAutorizacionService::validarEvaluacionSustentantePorEvaluador()` omite la restricción de ejes cuando la lista asignada está vacía, y `usuario_ejes` carece de asignaciones para el evaluador y docentes Demo.
   * No existe tabla, procedimiento ni algoritmo que reparta reactivos pendientes entre evaluadores de un mismo eje para equilibrar su carga de revisión.

2. **Incongruencia del tablero Demo, etiqueta "Preguntas de Práctica" y falta de generación automática de exámenes (Req #2 y Req #6):**
   * En el plantel Demo `18DCT0100F`, cada módulo cuenta poblaciones distintas: el resumen del Dashboard cuenta `12` alumnos (incluyendo un registro `TEST060515HNLRNS88` de `CONV-2026`), la vista de Alumnos cuenta `13` (agregando un duplicado `INS-DEMO-2026-01`), Personal muestra `7` docentes (filtrándose un docente no-demo `DOCD850101HNNXXX01`) mientras Estado Situacional muestra `3` y lee propiedades inexistentes (`es_evaluador`, `es_coordinador`), los 10 reactivos `READEM01..10` tienen `clave_plantel_autor = '18DCT0157G'` en lugar de `'18DCT0100F'` (provocando `0` reactivos en el Dashboard frente a `10` en el Banco), existen `16` exámenes (`11` `PROG` + `5` `EVAL` sin `examenes_reactivos`), y el bloque Top 5 en `seccion_dashboard.blade.php:63-64` consulta la columna inexistente `tiempo_invertido_seg` en `vw_resultados_oficiales_evento`, fallando en silencio.
   * `dashboard-sidebar.blade.php:49-51` etiqueta el acceso al banco en Sandbox como `"Preguntas de Práctica"` y los reactivos `READEM01..10`, `IQDEM*` y `VOCDEM*` llevan el prefijo literal `[DEMO] ` en su planteamiento.
   * `fases_convocatoria` no modela una fase formal de elaboración y validación de reactivos, y `FasesYDictamenesController` no ejecuta ningún disparador de generación masiva de exámenes cuando esa fase concluye.

3. **Modales heterogéneos (Req #3):**
   * Frente al estándar oficial de `seccion_docentes_plantel.blade.php` (`.ri-modal-shell`, encabezado blanco `.ri-modal-header` con título en negrita, subtítulo atenuado y botón cuadrado `×`, pestañas `.ri-modal-tabs` / `.bs-nav-tabs` y pie `border-t`), existen al menos 14 modales divergentes con encabezados oscuros o degradados (`#modalSolicitarReprogContingencia`, `#modalNuevaConvocatoria`, `#modalEditarConvocatoria`, `#modalDelegacionMisionInstinto`, `#modalLogosSubsistemas`), tarjetas planas `.ri-card p-6` (`seccion_usuarios_gestion`, `seccion_tipos_usuario`, `seccion_rubricas_dictamenes`, `#modalEditarFase`) o estilos/eventos inline (`dashboard/evaluador.blade.php`).

4. **Reportes de contingencia incompletos y sin automatización de fechas en BD (Req #4):**
   * `reprogramacion_ventana` no almacena tipos de contingencia múltiples, `fecha_incidencia`, `fecha_propuesta_inicio/fin` ni `curp_solicitante` (`OrientadorYContingenciasController:478-479` valida las fechas y luego las descarta).
   * La tabla `reprogramacion_evidencia` existe en la BD pero no tiene SP, vista, controlador ni interfaz de carga/descarga de imágenes u oficios PDF.
   * `resolverReprogramacion()` rechaza la transición al estado intermedio `EN_REVISION`, la interfaz solo ofrece un botón rígido `Autorizar (+48h)`, y aprobar una contingencia no dispara actualización automática de `plantel_ventana_eje` ni de `examenes_hechos` pendientes mediante un evento/disparador de base de datos con registro histórico inmutable.

5. **Vacío vocacional en Demo y diagnóstico impreciso del mapa de fortalezas (Req #5 y Req #9):**
   * `perfil_arquetipo`, `perfil_consentimiento` y `alumno_progreso_ronda` tienen `0` registros Demo; `vw_orientador_arquetipos` no deduplica por CURP (repitiendo 20 veces al mismo alumno); cuatro alumnos Demo (`AL01, AL09, AL10, AL11`) carecen de evaluaciones psicométricas; y `PreferenciaUsuarioController:768` no acota al rol `DOC_ORIENT` a su plantel asignado.
   * En `PerfilPsicometricoIntegralService.php` (L224–233, L307–360), cuando un alumno tiene `0/3` pruebas terminadas, el servicio recurre a `'CIENCIA'` y `$latenciaMs = 5500` por defecto, mostrando un diagnóstico falso (`"Explorador sistemático · Ciencias Exactas y Físico-Matemáticas"`) y fortalezas fijas. Además, descarta todas las macro-áreas excepto la primera, fija `'carrera_recomendada' => 'NEUTRO'`, grafica conteos crudos de `resiliencia_eventos` (0–5) sobre una escala 0–100, y usa `<script>`/`onclick` inline en `perfil-talento-integral-alumno.blade.php` que rompe CSP y no reacciona al cambio de tema oscuro.

6. **Contraste roto e íconos perdidos en modo oscuro (Req #7):**
   * `tokens.css` (L238–281) conserva valores oscuros para `--ri-primary` (`#11244d`), `--ri-accent` (`#0f766e`), `--ri-danger` (`#9d2449`) e `--ri-info` (`#1f5cad`) dentro de `html.dark` y no cubre `[data-theme="dark"]`; `app.css` remapea `teal-600/700` a azul marino oscuro (~1.9:1 sobre pizarra oscura); `theme-default.css` deja botones secundarios, pestañas `.ri-tabs`, tarjetas `.ri-card-juvenil` e íconos fuera de `.ri-card` (tablas, directorios y modales) con contraste insuficiente o invisibles.

7. **Mezcla de ejes temáticos dentro de exámenes (Req #8):**
   * Se confirmaron cuatro causas simultáneas: (a) corrupción de datos en `EX-SIM-DEMO-02..11`, donde la migración `000127` asignó 5 reactivos de `MAT` (`REA_AJENO_01..04,010`) a exámenes de `FIS`, `QUI`, `BIO` y `ADM`; (b) `sp_asignar_reactivo_examen` no valida que el reactivo pertenezca al eje del examen, esté en estado `APRO`, cumpla subsistema ni cumpla exclusión por plantel; (c) `simulacros.js:33-48` elimina el filtro de eje cuando la consulta devuelve 0 resultados y mezcla los 5 ejes; y (d) `ExamenCronometradoService` sirve reactivos sin verificar coherencia de eje mientras `seccion_aplicacion_fase1.blade.php:54` usa `'MATEMATICAS'` en lugar de `'MAT'` como valor de respaldo.

---

## Goals

*   **G1 (Personal libre de códigos internos y separación de ejes por rol):** Eliminar el 100% de identificadores técnicos de base de datos (`COORD_EMS`, `DOC_EVAL`, `BIO`, `MAT`, `CONV2027`, etc.) en la UI de personal, tablero, banco y rúbricas; separar los ejes temáticos de forma que únicamente roles con facultad académica/evaluadora puedan gestionar o dictaminar ejes, aplicando ese filtro tanto en interfaz como en `BancoReactivosController` y `RbacAutorizacionService`.
*   **G2 (Distribución equitativa de reactivos entre evaluadores):** Implementar un esquema normalizado 5FN y un algoritmo determinista por eje temático que reparta reactivos pendientes entre los evaluadores activos del eje con diferencia máxima de `<= 1` reactivo por evaluador (`|carga(E_i) - carga(E_j)| <= 1`), respetando exclusión de autoría por plantel en producción (y exceptuándola en Sandbox).
*   **G3 (Coherencia total del plantel Demo y datos oficiales sin "Preguntas de Práctica"):** Garantizar que el Dashboard del Director Demo (`18DCT0100F`), Alumnos, Personal, Banco de Reactivos, Diagnóstico Situacional y Resultados reporten cifras 100% concordantes entre sí y estrictamente aisladas de producción; eliminar el rótulo `"Preguntas de Práctica"` y prefijos `[DEMO]` de reactivos para que el plantel Sandbox opere con reactivos y datos realistas que sobrevivan al saneamiento periódico.
*   **G4 (Generación automática de exámenes al cerrar validación de reactivos):** Incorporar una fase formal de elaboración y validación de reactivos en la convocatoria de modo que, al concluir dicha fase, se disparen automáticamente los exámenes correspondientes por subsistema y eje inscrito, cumpliendo estrictamente exclusión por plantel en producción y desactivándola únicamente en Sandbox/Demo.
*   **G5 (Homogeneidad modal total):** Unificar todos los modales del tablero (14+ vistas identificadas) al patrón oficial `.ri-modal-shell` / `.ri-modal-header` / `.ri-modal-tabs` / pie estándar, con atributos ARIA y compatibilidad completa con modo oscuro, sin estilos ni eventos inline.
*   **G6 (Flujo completo de contingencias con disparo automático en BD):** Permitir folio automático por plantel, selección múltiple de tipos de contingencia (catálogo normalizado + tabla puente M:N), selección de ejes afectados, fase, fecha propuesta, desglose, carga y descarga segura de evidencias (imágenes/PDF), ciclo de tres estados hasta aprobación (`SOLICITADA` -> `EN_REVISION` -> `APROBADA` / `RECHAZADA`) y actualización automática de fechas de examen y ventanas del plantel solicitante mediante disparador/evento en MariaDB con registro histórico inmutable.
*   **G7 (Aislamiento absoluto por eje temático en exámenes):** Garantizar en base de datos (`sp_asignar_reactivo_examen`), servicios (`AsignadorExamenService`, `ExamenCronometradoService`), datos Demo (`EX-SIM-DEMO-*`) y frontend (`simulacros.js`, `seccion_aplicacion_fase1`) que ningún examen ni simulacro mezcle reactivos de un eje distinto al eje evaluado.
*   **G8 (Contraste WCAG AA y visibilidad de íconos en modo oscuro):** Corregir los tokens de color en `html.dark` y `[data-theme="dark"]`, eliminar colisiones no encapsuladas en `theme-default.css` y `app.css`, y restaurar la visibilidad completa de todos los íconos de acción, badges, campos de solo lectura y controles modales en modo oscuro.
*   **G9 (Diagnóstico vocacional realista en Demo y mapa de fortalezas orientado a carrera):** Poblar datos vocacionales realistas para al menos 10 sustentantes Demo (desbloqueando métricas grupales con privacidad `n >= 10` sin contaminar producción), suprimir diagnósticos fabricados cuando el avance sea `0/3`, normalizar todos los ejes del radar a escala `0–100`, migrar la gráfica a JS ES6 externo sensible al modo oscuro y entregar un diagnóstico vocacional preciso que conecte fortalezas, perfil RIASEC, razonamiento lógico y Misión Instinto con áreas y carreras profesionales recomendadas concretas.

---

## Non-Goals

*   **NG1 — Congelamiento absoluto de `login-home` (`/login`):** No se modificará ningún aspecto visual, funcional, ruta, hoja de estilo `.login-*` ni script del portal de inicio de sesión aprobado.
*   **NG2 — Exclusión de InnovaTec:** No se implementarán módulos de feria de proyectos, carga de prototipos ni rúbricas de InnovaTec.
*   **NG3 — Sin cambios de arquitectura de datos prohibidos:** No se introducirán llaves primarias autoincrementales (`AUTO_INCREMENT`), columnas `ENUM`, acceso directo Eloquent/QueryBuilder fuera del patrón `vw_*` / `CALL sp_*`, ni almacenamiento JSON como relación estructural principal.
*   **NG4 — Sin reescritura del editor de plantillas PDF ni del componente SEPOMEX:** Ambos fueron consolidados en PLA-151/PLA-152; solo se ajustará su envoltorio modal o contraste en modo oscuro si presentan inconsistencia visual.
*   **NG5 — Sin envíos SMTP masivos reales para cuentas Demo:** Las notificaciones y eventos automáticos en Sandbox deberán quedar registrados y auditados sin despachar correos reales a direcciones ficticias.

---

## Open Questions

Las decisiones arquitectónicas principales (mecanismo de disparo en BD para contingencias, esquema de reparto 1 a 1 por evaluador y cierre no bloqueante de la fase de validación) quedaron resueltas por el autor y fijadas en el **Plan Técnico**. Únicamente queda registrada la siguiente premisa operativa:

*   **Premisa confirmada (Sandbox vs. Producción — Req #2 y Req #6):** La exclusión por plantel se mantiene estricta e inalterable para todo plantel real en producción (cubierta por pruebas automatizadas) y se exceptúa exclusivamente para cuentas Sandbox/Demo (`DEMO*` / `SBX*`), permitiendo que el plantel Demo `18DCT0100F` sea autocontenido con reactivos propios y cifras congruentes en todos los módulos.

---

## Critical User Journeys (CUJs)

### CUJ 1: Gestión de Personal Escolar y Reparto Equitativo de Reactivos por Eje (Req #1)
*   **Given**: Un Director de plantel (real o Demo) y un Administrador ITNN operan sobre una convocatoria activa con docentes, asesores, orientadores y evaluadores registrados en el plantel, y reactivos pendientes de revisión distribuidos en los 5 ejes temáticos.
*   **When**: El Director abre el modal de edición de personal, observa etiquetas en lenguaje institucional limpio (sin códigos como `DOC_EVAL` ni `MAT`), intenta asignar ejes a un Orientador o Asesor (el sistema los bloquea/oculta y separa la asignación de ejes exclusivamente para roles facultados), y el Administrador/Coordinador ejecuta la distribución automática de reactivos a evaluar por eje.
*   **Then**: Ningún código interno de BD aparece en la interfaz; `Asesor(a)` y `Orientador(a)` no pueden ver ni dictaminar reactivos en el banco; cada evaluador recibe únicamente reactivos de sus ejes asignados en cantidad equitativa (`diferencia <= 1` por eje, respetando exclusión por plantel en producción).

### CUJ 2: Tablero Coherente del Director Demo y Banco sin "Preguntas de Práctica" (Req #2 y Req #6)
*   **Given**: El Director Demo (`DEMO010101HNNSDR02`, plantel `18DCT0100F`) inicia sesión en el entorno Sandbox.
*   **When**: Navega por el Dashboard de inicio, Alumnos, Personal, Banco de Reactivos, Diagnóstico Situacional y Resultados.
*   **Then**: El menú lateral no muestra `"Preguntas de Práctica"` y los reactivos no llevan el prefijo `[DEMO]`; el conteo de alumnos confirmados, docentes, evaluadores, coordinadores, reactivos del plantel, exámenes en curso/finalizados y ranking Top 5 coincide exactamente en todos los módulos y permanece aislado de los registros reales de producción.

### CUJ 3: Generación Automática de Exámenes Monoeje al Cerrar Validación de Reactivos (Req #2 y Req #8)
*   **Given**: La convocatoria cuenta con la fase de elaboración y validación de reactivos activa y alumnos con inscripción confirmada en ejes temáticos específicos (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`).
*   **When**: Se concluye oficialmente la fase de elaboración y validación de reactivos (y posteriormente un alumno ingresa a su examen o simulacro de un eje específico).
*   **Then**: El sistema genera automáticamente los exámenes para los alumnos elegibles respetando su subsistema y la exclusión por plantel en producción (exceptuada únicamente en Sandbox/Demo); al abrir cualquier examen o simulacro de un eje `X`, el 100% de los reactivos mostrados pertenece estrictamente al eje `X`, sin mezclar preguntas de otros ejes.

### CUJ 4: Solicitud, Evidencia y Aprobación de Contingencia con Actualización Automática en BD (Req #4)
*   **Given**: Un Director o Coordinador de plantel participante detecta una contingencia que afecta uno o varios ejes en una fase activa.
*   **When**: Abre el modal estándar de Solicitud de Contingencia, recibe folio automático vinculado a su plantel, selecciona uno o más tipos de contingencia, eje(s) afectado(s), fase, fecha propuesta, desglose detallado y adjunta oficio PDF o imagen; posteriormente el Administrador revisa la solicitud pasando por los tres estados (`Solicitada` -> `En revisión` -> `Aprobada`).
*   **Then**: La evidencia queda almacenada y consultable de forma segura; al cambiar a `Aprobada`, el disparador de base de datos actualiza automáticamente las fechas de aplicación (`plantel_ventana_eje` y exámenes pendientes del plantel solicitante) y guarda una entrada inmutable en la bitácora histórica de contingencias.

### CUJ 5: Operación Homogénea de Modales y Modo Oscuro Legible (Req #3 y Req #7)
*   **Given**: Cualquier perfil operativo activa el modo oscuro y recorre los módulos de Personal, Alumnos, Directorio EMS, Contingencias, Fases de Convocatoria, Usuarios, Plantillas y Banco de Reactivos.
*   **When**: Abre los formularios modales e interactúa con los íconos de acción de tablas, pestañas y botones de cierre.
*   **Then**: Todos los modales comparten exactamente la misma arquitectura visual estándar y todos los íconos, textos, badges y campos de formulario mantienen contraste legible WCAG AA sin elementos ocultos ni estilos/scripts inline, dejando `/login` completamente intacto.

### CUJ 6: Diagnóstico Vocacional y Mapa Visual de Fortalezas Orientado a Carrera (Req #5 y Req #9)
*   **Given**: Existen al menos 10 alumnos Demo con diagnósticos vocacionales realistas poblados y un alumno nuevo con `0/3` pruebas terminadas.
*   **When**: El alumno nuevo abre su Mapa Visual de Fortalezas; luego un alumno con evaluaciones completadas abre su mapa y el Orientador/Director Demo consulta el panel de orientación vocacional.
*   **Then**: El alumno con `0/3` pruebas ve un estado honesto pendiente sin arquetipo ni macro-área fabricados; el alumno evaluado visualiza sus fortalezas normalizadas (`0–100`), sus principales áreas de afinidad, perfil RIASEC y recomendaciones concretas de carreras profesionales y rutas formativas con gráfica legible en modo claro y oscuro; el Orientador/Director Demo visualiza métricas grupales realistas y deduplicadas de su plantel.

## Technical Plan (Architecture)

La arquitectura se organiza en siete bloques técnicos desacoplados que preservan el contrato **SP-Only / View-Only** (`vw_*` para lectura, `CALL sp_*` para escritura), la normalización **5FN sin `AUTO_INCREMENT` ni `ENUM`** y el aislamiento estricto entre producción y el plantel Sandbox `18DCT0100F`.

```mermaid
flowchart TD
    A["Personal EMS y Roles (Req #1)"] -->|"Solo roles con facultad academica/evaluadora"| B["Reparto Equitativo 1-a-1 por Eje"]
    B -->|"sp_distribuir_reactivos_evaluadores_eje"| C["Banco de Reactivos APRO"]
    C -->|"Cierre no bloqueante FASE0VAL (Req #2)"| D["GeneradorExamenesMasivoService"]
    D -->|"Monoeje estricto + Exclusion Plantel en Prod (Req #8)"| E["Examenes y Ventanas"]
    F["Contingencias Multi-Tipo + Evidencia (Req #4)"] -->|"3 Estados: SOLICITADA -> EN_REVISION -> APROBADA"| G["Trigger AFTER UPDATE (BD)"]
    G -->|"Sync atomica"| E
    G -->|"Registro inmutable"| H["historial_reprogramacion_ventana"]
    I["Datos Sandbox 18DCT0100F (Req #2, #5, #6)"] -->|"Vistas unificadas y deduplicadas"| J["Dashboard Director + Orientador"]
    I --> K["Motor Vocacional y Mapa Fortalezas (Req #9)"]
    L["Tokens Oscuros + Estandar Modal (Req #3, #7)"] --> J
    L --> K
```

---

### Bloque 1 — Limpieza Terminológica, Separación de Ejes por Rol y Reparto Equitativo 1 a 1 (Req #1)

1. **Eliminación de identificadores de BD en UI (Regla #15):**
   * En `seccion_docentes_plantel.blade.php`, `docentes-plantel.js`, `seccion_dashboard.blade.php`, `dashboard-inicio.js`, `banco-reactivos.js`, `seccion_rubricas_dictamenes.blade.php` y `PersonalPlantelService.php`, toda insignia, subtítulo o etiqueta reemplazará códigos internos (`COORD_EMS`, `DOC_EVAL`, `DOC_EMS`, `DOC_ORIENT`, `DOC_ASESOR`, `BIO`, `ADM`, `FIS`, `MAT`, `QUI`, `CONV2027`) por nombres institucionales legibles provenientes de los catálogos (`nombre_rol`, `nombre_eje`, `nombre_convocatoria`).
2. **Separación estricta de ejes por facultad del rol:**
   * Se define una matriz canónica de facultades en `RbacAutorizacionService`:
     * **Roles con asignación de ejes para elaboración/evaluación de reactivos:** `DOC_EVAL` (Docente Evaluador — dictamen sobre ejes asignados) y `DOC_EMS` (Docente de Plantel — redacción de reactivos en sus ejes).
     * **Roles sin facultad de análisis/evaluación de ejes:** `DOC_ASESOR` (Asesor STEM — acompañamiento académico) y `DOC_ORIENT` (Orientador Vocacional — seguimiento psicométrico), además de `COORD_EMS` (coordinación operativa del plantel).
   * **Frontend (`seccion_docentes_plantel.blade.php` + `docentes-plantel.js`):** La sección de asignación de ejes se separa visualmente de los roles y se habilita únicamente cuando el usuario tiene seleccionado al menos un rol con facultad de ejes (`DOC_EVAL` o `DOC_EMS`). Si el perfil solo cuenta con `DOC_ASESOR`, `DOC_ORIENT` o `COORD_EMS`, los controles de ejes permanecen deshabilitados con explicación en lenguaje claro y se limpian antes del envío.
   * **Backend (`PersonalPlantelService`, `BancoReactivosController`, `RbacAutorizacionService`):**
     * Al guardar personal, se descarta cualquier eje enviado para perfiles sin `DOC_EVAL`/`DOC_EMS`.
     * `BancoReactivosController::index()`, `crear()`, `actualizar()` y `transicionarEstado()` filtrarán y validarán obligatoriamente contra `$rbac->obtenerEjesAutorizados($user)` y bloquearán (`403`) a `DOC_ASESOR` y `DOC_ORIENT`.
     * `RbacAutorizacionService::validarEvaluacionSustentantePorEvaluador()` dejará de omitir la restricción cuando `$ejesAsignados === []` (un evaluador sin ejes asignados no puede dictaminar ningún eje).
3. **Modelo 5FN y Algoritmo Determinista de Reparto Equitativo 1 a 1 (Decisión 2 = Opción A):**
   * **Nuevas tablas 5FN (cero `AUTO_INCREMENT`, cero `ENUM`):**
     * `cat_estado_revision_reactivo`: PK natural `codigo_estado_revision VARCHAR(20)` (`ASIGNADO`, `EN_REVISION`, `APROBADO`, `RECHAZADO`, `REASIGNADO`), `nombre VARCHAR(60)`, `orden TINYINT`.
     * `reactivo_asignacion_evaluador`: PK natural `codigo_asignacion VARCHAR(50)` (`ASG-{EJE}-{SEQHEX}`), FK `clave_reactivo VARCHAR(25) -> reactivos`, FK `codigo_eje VARCHAR(20) -> ejes_conocimiento`, FK `curp_evaluador CHAR(18) -> personas`, FK `codigo_estado_revision VARCHAR(20) -> cat_estado_revision_reactivo`, `vigente TINYINT(1) DEFAULT 1`, `asignado_por_curp CHAR(18)`, `fecha_asignacion DATETIME`, `fecha_resolucion DATETIME NULL`, `observaciones TEXT NULL`. Preserva historial completo de reasignaciones (`vigente = 0`) sin borrado físico.
   * **Vista y Procedimiento Almacenado:**
     * `vw_reactivo_asignaciones_evaluador`: expone asignaciones vigentes con nombre legible de eje, asignatura, autor, evaluador y estado.
     * `sp_distribuir_reactivos_evaluadores_eje(p_codigo_eje, p_solo_sandbox, p_curp_ejecutor)`:
       ```text
       1. Obtener evaluadores elegibles del eje E:
          cuentas_acceso activas con rol DOC_EVAL + usuario_ejes(codigo_eje = E, activo = 1)
          + filtro estricto de ambito (solo DEMO/SBX si p_solo_sandbox = 1; solo reales si 0).
       2. Obtener reactivos pendientes del eje E (codigo_estado IN ('BORR','REV')) sin asignacion vigente
          en el mismo ambito (Sandbox vs Produccion), ordenados deterministamente por fecha_creacion, clave_reactivo.
       3. Inicializar mapa carga[curp_evaluador] = conteo actual de asignaciones vigentes en eje E.
       4. Para cada reactivo R:
          - Candidatos = evaluadores elegibles tales que:
              si p_solo_sandbox = 0 -> clave_plantel_evaluador != R.clave_plantel_autor
              y curp_evaluador != R.curp_autor.
          - Seleccionar el candidato con menor carga[curp_evaluador] (desempate determinista por curp_evaluador ASC).
          - Insertar en reactivo_asignacion_evaluador (vigente = 1, estado = 'ASIGNADO') e incrementar carga[e]++.
       5. Retornar resumen por evaluador (asignados_previos, asignados_nuevos, carga_total) y no_asignables (si no hubo candidato externo).
       ```
   * **Garantía matemática:** Si todos los evaluadores son elegibles para los reactivos del eje `E`, tras ejecutar el algoritmo `max(carga) - min(carga) <= 1`.
   * **Servicio y UI:** `DistribuidorReactivosEvaluadoresService` invoca `CALL sp_distribuir_reactivos_evaluadores_eje(...)` y expone un panel de distribución equitativa por eje en el Banco de Reactivos (visible para administradores/coordinadores autorizados) más el filtro `"Mis reactivos asignados"` para `DOC_EVAL`.

---

### Bloque 2 — Coherencia Total del Plantel Demo, Eliminación de "Preguntas de Práctica" y Generación Automática de Exámenes (Req #2 y Req #6)

1. **Fuente única de verdad y aislamiento Sandbox para el Plantel Demo `18DCT0100F`:**
   * **Aislamiento de población Demo:** Toda vista y consulta del tablero (`obtenerResumenDashboardScoped`, `construirEstadoSituacional`, `sp_obtener_alumnos_inscritos_resultados`, `sp_obtener_docentes_evaluadores_plantel`, `vw_resultados_oficiales_evento`) aplicará el mismo predicado de ámbito:
     * En sesión Sandbox (`esSandboxActivo = true`): incluir **únicamente** registros cuyo identificador/CURP pertenezca a `DEMO%`/`SBX%` y la convocatoria activa `CONV2027` (excluyendo `TEST060515HNLRNS88`, `RI26-RU43`, `INS-DEMO-2026-01` de `CONV-2026` y `DOCD850101HNNXXX01`).
     * En sesión Producción (`esSandboxActivo = false`): excluir explícitamente cualquier registro `DEMO%`/`SBX%` y el plantel Sandbox `18DCT0100F` de métricas reales.
   * **Reparación de `construirEstadoSituacional` y SSR Top 5:**
     * Corregir `ResultadosInstitucionalesService::construirEstadoSituacional()` para leer roles reales de `vw_usuarios_planteles_activos` (agregando conteos reales de docentes, evaluadores, coordinadores, orientadores y asesores) en lugar de propiedades inexistentes `$d->es_evaluador`/`$d->es_coordinador`.
     * Corregir `seccion_dashboard.blade.php:63-64` para usar la columna real existente en `vw_resultados_oficiales_evento` (o añadir `tiempo_invertido_seg` calculado como `TIMESTAMPDIFF(SECOND, fecha_inicio, fecha_finalizacion)` directamente en la vista `vw_resultados_oficiales_evento`) eliminando el fallo silencioso del Top 5.
   * **Dataset coherente de capacitación para `18DCT0100F` (sobrevive a `sp_sanear_cuentas_demo`):**
     * **11 alumnos Demo confirmados** en `CONV2027` (`DEMO010101HNNSAL01..11`), distribuidos equitativamente en los 5 ejes (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`).
     * **6 perfiles de personal Demo** en `18DCT0100F` con roles y `usuario_ejes` consistentes: 1 Director (`DR02`), 1 Coordinador (`CO03`, sin ejes), 1 Evaluador (`EV04`, con los 5 ejes o ejes asignados para evaluar), 2 Docentes de Plantel (`DO05` en `MAT,FIS,QUI` y `DO06` en `BIO,ADM`), 1 Orientador (`OR07`, sin ejes).
     * **25 reactivos oficiales de demostración (`READEM01..25`)** — 5 por cada eje (`MAT`, `FIS`, `QUI`, `BIO`, `ADM`) — todos con `clave_plantel_autor = '18DCT0100F'`, `codigo_subsistema_autor = 'DGETI'`, autoría `DO05`/`DO06`, estado `APRO` (más 5 reactivos adicionales en `REV` para probar el reparto equitativo al evaluador), **sin prefijo `[DEMO]`** en el planteamiento, manteniendo `READEM01` en `MATEMATICAS` por compatibilidad con `Pla125`.
     * **Exámenes Demo congruentes:** Todos los exámenes `EX-SIM-DEMO-*` tendrán `examenes_reactivos` estrictamente del mismo eje del examen (5 reactivos reales de `READEM*` de ese eje) y los finalizados (`EVAL`) contarán con filas reales en `respuestas_alumnos` y calificación exacta coincidente con `vw_resultados_oficiales_evento`.
   * **Eliminación de `"Preguntas de Práctica"`:** En `dashboard-sidebar.blade.php` y encabezados del banco, el menú del Sandbox usará el mismo rótulo oficial `"Banco de Reactivos"` (nunca `"Preguntas de Práctica"`), y se retirará `[DEMO] ` de `reactivos` y `reactivos_psicometricos` (`IQDEM*`, `VOCDEM*`).

2. **Fase formal de Elaboración/Validación y Generación Automática No Bloqueante (Decisión 3 = Opción B):**
   * Se registra la fase `FASE0VAL` (`numero_fase = 0`, nombre `"Fase 0: Elaboración y Validación de Reactivos"`) en `fases_convocatoria` para `CONV2027` (y como plantilla para nuevas convocatorias).
   * Se crea `GeneradorExamenesMasivoService`:
     * Se dispara automáticamente cuando `FasesYDictamenesController::conmutarFase()` o `actualizarFase()` transiciona `FASE0VAL` de `activa = 1` a `activa = 0` (concluida), y también expone un endpoint idempotente de re-ejecución (`POST /dashboard/fases/generar-examenes-pendientes`) para cubrir déficits posteriores.
     * Recorre todas las tuplas `(folio_inscripcion, codigo_eje)` con inscripción confirmada (`CONF`) en la convocatoria que aún no tienen examen en `examenes_hechos`.
     * Delega cada generación en `AsignadorExamenService::asignarExamenParaInscripcion()` pasando el contexto de ámbito:
       * **Producción:** exige `clave_plantel_autor != clave_plantel_alumno` (exclusión por plantel), `codigo_subsistema_autor IN (subsistema_alumno, 'TRANS')`, `codigo_estado = 'APRO'`, `asignatura.codigo_eje = codigo_eje`, excluye `READEM%`/`REASBX%`.
       * **Sandbox/Demo (`esAlumnoSandbox = true`):** mantiene `asignatura.codigo_eje = codigo_eje`, `codigo_estado = 'APRO'`, subsistema compatible y restricción exclusiva al banco Sandbox (`READEM%`/`REASBX%`), **exceptuando la exclusión por plantel** tal como se solicitó.
     * **Manejo no bloqueante de déficits:** Si un `(subsistema, plantel, eje)` no cuenta con reactivos suficientes, captura la `DomainException`, registra el déficit en el arreglo estructurado `pendientes_por_deficit` (persistido en caché/bitácora de auditoría para alerta visible en el tablero de fases) y continúa generando todos los demás exámenes sin abortar la transacción global.

---

### Bloque 3 — Aislamiento Absoluto por Eje Temático en Exámenes y Simulacros (Req #8)

Se instalan cuatro barreras en profundidad (BD -> Asignación -> Sala Cronometrada -> Frontend):

1. **Barrera 1 — Base de datos (`sp_asignar_reactivo_examen`):** El SP valida antes de insertar en `examenes_reactivos` que:
   * El reactivo existe en `reactivos` con `codigo_estado = 'APRO'`.
   * La asignatura del reactivo (`asignaturas.codigo_eje`) coincide exactamente con `examenes_hechos.codigo_eje` (lanza `SIGNAL SQLSTATE '45000'` si difieren).
   * Para alumnos no-Sandbox: `reactivos.clave_plantel_autor <> examenes_hechos.clave_plantel` y `reactivos.codigo_subsistema_autor IN (subsistema_plantel, 'TRANS')`.
2. **Barrera 2 — Servicio de Asignación (`AsignadorExamenService`):** Verifica que `inscripciones_ejes` contenga el eje solicitado, normaliza alias legados (`MATEMATICAS` -> `MAT` mediante catálogo), filtra estrictamente asignaturas cuyo `codigo_eje` coincida y aísla reactivos Sandbox (`READEM%`/`REASBX%`) de producción en ambos sentidos.
3. **Barrera 3 — Sala Cronometrada (`ExamenCronometradoService::prepararReactivosConAleatorizacion`):** Al cargar los reactivos de un examen existente, comprueba `asignatura.codigo_eje === examen.codigo_eje`. Si detecta cualquier discrepancia heredada, rechaza servir reactivos de otro eje y registra alerta crítica en log de integridad.
4. **Barrera 4 — Simulacros y Vista de Aplicación (`simulacros.js`, `seccion_aplicacion_fase1.blade.php`):**
   * Eliminar en `simulacros.js:33-48` el reintento silencioso sin `filtro`; si un eje no tiene reactivos disponibles, mostrar estado vacío claro indicando el eje seleccionado en lugar de mezclar los 5 ejes.
   * Corregir en `seccion_aplicacion_fase1.blade.php:54` el valor de respaldo `'MATEMATICAS'` por `'MAT'`.

---

### Bloque 4 — Flujo Completo de Contingencias con Evidencias, 3 Estados y Trigger Atómico en BD (Req #4)

1. **Esquema 5FN sin `ENUM` ni `AUTO_INCREMENT`:**
   * `cat_tipo_contingencia`: PK natural `codigo_tipo_contingencia VARCHAR(24)` (`FALLA_ELECTRICA`, `FALLA_INTERNET`, `CLIMA_EXTREMO`, `EMERGENCIA_SANITARIA`, `INFRAESTRUCTURA`, `EVENTO_INSTITUCIONAL`, `OTRA_CONTINGENCIA`), `nombre VARCHAR(100)`, `descripcion VARCHAR(255)`, `activo TINYINT(1)`.
   * `reprogramacion_tipo_contingencia` (puente M:N): PK compuesta `(codigo_reprogramacion VARCHAR(50), codigo_tipo_contingencia VARCHAR(24))` con FKs a `reprogramacion_ventana` y `cat_tipo_contingencia`.
   * `reprogramacion_eje_afectado` (puente M:N para selección de 1, varios o todos los ejes): PK compuesta `(codigo_reprogramacion VARCHAR(50), codigo_eje VARCHAR(20))`.
   * Extensión de `reprogramacion_ventana`: añadir `codigo_convocatoria VARCHAR(20) NULL`, `curp_solicitante CHAR(18) NULL`, `fecha_incidencia DATETIME NULL`, `fecha_propuesta_inicio DATETIME NULL`, `fecha_propuesta_fin DATETIME NULL`, `desglose_afectacion TEXT NULL`.
   * Extensión de `reprogramacion_evidencia`: añadir `nombre_original VARCHAR(180) NULL`, `mime_type VARCHAR(80) NULL`, `tamano_bytes INT UNSIGNED NULL`, `curp_subio CHAR(18) NULL`.
   * `historial_reprogramacion_ventana` (bitácora inmutable): PK natural `codigo_historial VARCHAR(64)`, FK `codigo_reprogramacion VARCHAR(50)`, `estado_anterior VARCHAR(20) NULL`, `estado_nuevo VARCHAR(20) NOT NULL`, `fecha_ventana_anterior DATETIME NULL`, `fecha_ventana_nueva DATETIME NULL`, `examenes_actualizados INT UNSIGNED DEFAULT 0`, `curp_actor CHAR(18) NULL`, `observaciones TEXT NULL`, `fecha_evento DATETIME NOT NULL`.
2. **Máquina de 3 Estados hasta Aprobación:**
   * Estados visibles en el flujo operativo: **`Solicitada` (`SOLICITADA`) -> `En revisión` (`EN_REVISION`) -> `Aprobada` (`APROBADA`)** (con salida terminal alternativa **`Rechazada` (`RECHAZADA`)** desde `SOLICITADA` o `EN_REVISION`).
   * `sp_resolver_reprogramacion_contingencia` permite transicionar `SOLICITADA -> EN_REVISION`, `EN_REVISION -> APROBADA/RECHAZADA` y `SOLICITADA -> APROBADA/RECHAZADA` (con motivo obligatorio al rechazar y fecha/ventana validada al aprobar).
3. **Trigger `AFTER UPDATE` Atómico en MariaDB (Decisión 1 = Opción A):**
   * `trg_reprogramacion_ventana_au_sync_fechas` sobre `reprogramacion_ventana`:
     ```text
     SI OLD.codigo_estado <> NEW.codigo_estado ENTONCES:
       1. Si NEW.codigo_estado = 'APROBADA':
          - Determinar fecha_inicio = COALESCE(NEW.fecha_nueva_asignada, NEW.fecha_propuesta_inicio)
          - Determinar fecha_fin    = COALESCE(NEW.fecha_propuesta_fin, DATE_ADD(fecha_inicio, INTERVAL 48 HOUR))
          - Para cada eje afectado (desde reprogramacion_eje_afectado o NEW.codigo_eje o todos los ejes si 'TODOS'):
              * Hacer UPSERT en plantel_ventana_eje (codigo_convocatoria, clave_plantel, codigo_eje)
                actualizando fecha_apertura = fecha_inicio, fecha_cierre = fecha_fin, curp_autorizo = NEW.curp_aprobador, activo = 1.
              * Actualizar examenes_hechos del plantel solicitante y eje afectado con codigo_estado = 'PROG':
                SET fecha_programada = fecha_inicio.
          - Contar total de examenes_hechos actualizados.
       2. Insertar fila inmutable en historial_reprogramacion_ventana con estado_anterior, estado_nuevo,
          fechas aplicadas, examenes_actualizados, curp_actor = COALESCE(NEW.curp_aprobador, NEW.curp_solicitante),
          observaciones = NEW.observaciones_aprobador y fecha_evento = NOW().
     ```
4. **Carga y Consulta Segura de Evidencias (Imágenes / Oficios PDF):**
   * `OrientadorYContingenciasController::solicitarReprogramacion()` acepta `multipart/form-data` con arreglo `evidencias[]` (validación estricta de MIME real `image/jpeg`, `image/png`, `image/webp`, `application/pdf`, máx. 5 MB por archivo, hasta 5 archivos), guarda los binarios en disco privado `storage/app/private/contingencias/{codigo_reprogramacion}/` con nombre aleatorio no predecible y registra cada archivo vía `CALL sp_registrar_evidencia_reprogramacion(...)`.
   * Ruta autenticada `GET /dashboard/contingencias/evidencia/{codigoEvidencia}` con verificación RBAC (solo administradores o personal directivo/coordinador del mismo plantel propietario) entrega el archivo con `X-Content-Type-Options: nosniff`.
   * El modal de contingencias adopta el diseño estándar (Bloque 5) con 3 pestañas Wizard-Tab: `1. Plantel, Tipos y Ejes` -> `2. Fase, Fechas y Desglose` -> `3. Evidencias (Oficio / Imágenes)`, y la tabla de seguimiento permite ver el historial de cambios de estado y descargar evidencias.

---

### Bloque 5 — Homogeneización Modal Total y Modo Oscuro WCAG AA (Req #3 y Req #7)

1. **Contrato Visual Único de Modales (Req #3):**
   * Todos los modales del sistema (los 14+ detectados en `seccion_reprogramaciones_y_ventanas`, `seccion_fases_convocatoria`, `seccion_usuarios_gestion`, `seccion_tipos_usuario`, `seccion_plantillas_documentos`, `seccion_alumnos`, `seccion_directorio_ems`, `seccion_rubricas_dictamenes`, `seccion_mision_instinto`, `seccion_firmas_oficiales`, `seccion_aplicacion_fase1`, `dashboard/evaluador`, `perfil_institucional` y `seccion_departamentos_itnn`) se migran al envoltorio estándar `.ri-modal-shell`:
     * Contenedor con `role="dialog" aria-modal="true" aria-labelledby="..."`.
     * Encabezado limpio `.ri-modal-header` (fondo `var(--ri-card-bg)`, borde inferior `var(--ri-border)`, título en negrita mayúscula, subtítulo `var(--ri-text-muted)` y botón cuadrado `.ri-modal-close` con `×` legible en claro y oscuro).
     * Pestañas `.ri-modal-tabs` + `.bs-nav-tabs` cuando el formulario tiene 2 o más bloques.
     * Pie `.ri-modal-footer` (`border-t`, botón secundario `Cancelar` a la izquierda y acción primaria a la derecha).
     * Cero estilos inline (`style="..."`), cero `onclick=` y cero colores hexadecimales prohibidos por `HomogeneizacionVisualConfiguracionTest`.
2. **Arquitectura de Tokens para Modo Oscuro e Íconos Visibles (Req #7):**
   * En `api/resources/css/tokens.css`:
     * Duplicar el selector oscuro como `html.dark, [data-theme="dark"]` para cubrir ambos atributos.
     * Ajustar tokens semánticos en modo oscuro para alcanzar contraste `>= 4.5:1` (texto) y `>= 3:1` (íconos/controles) sobre `--ri-card-bg` (`#111c33`) y `--ri-bg` (`#0b1220`):
       * `--ri-primary-ink` / `--ri-link`: `#7dd3fc` / `#93c5fd` (en lugar de `#11244d` sobre fondo oscuro).
       * `--ri-accent-ink`: `#5eead4` (en lugar de `#0f766e`).
       * `--ri-danger-ink`: `#fda4af` (en lugar de `#9d2449`).
       * `--ri-info-ink`: `#93c5fd` (en lugar de `#1f5cad`).
       * `--ri-icon-muted`: `#cbd5e1` y `--ri-icon-strong`: `#f8fafc`.
   * En `api/resources/css/app.css` y `api/resources/css/themes/theme-default.css`:
     * Encapsular reglas utilitarias para que no pisen clases `dark:*` de Tailwind 4.
     * Corregir `.ri-btn-secondary` (añadir borde visible `var(--ri-border-strong)` y texto claro en modo oscuro), `.ri-btn-ghost` y `.ri-btn-outline` (usar `--ri-accent-ink`), `.ri-card-juvenil` (usar `var(--ri-card-bg)` en lugar de `#ffffff` fijo), inputs `readonly`/deshabilitados y botones de acción iconográficos en tablas y modales (aplicando rescate global en `html.dark` también fuera de `.ri-card`, como `seccion_directorio_ems` y menús desplegables).
   * **Congelamiento garantizado:** Ninguna regla bajo `.login-*` ni los archivos de `/login` serán tocados.

---

### Bloque 6 — Datos Vocacionales Demo y Motor de Mapa Visual de Fortalezas Orientado a Carrera (Req #5 y Req #9)

1. **Catálogo 5FN de Carreras y Rutas Profesionales (`cat_carrera_orientacion`):**
   * Nueva tabla `cat_nivel_formativo_carrera` (PK `codigo_nivel_formativo VARCHAR(12)`: `ING`, `LIC`, `TSU`) y `cat_carrera_orientacion` (PK natural `codigo_carrera VARCHAR(24)`, FK `clave_macro_area VARCHAR(20) -> cat_macro_area_conocimiento`, FK `codigo_nivel_formativo`, `nombre_carrera VARCHAR(120)`, `campo_ocupacional VARCHAR(255)`, `afinidad_riasec VARCHAR(20)`, `ofertada_itnn TINYINT(1) DEFAULT 0`, `activa TINYINT(1) DEFAULT 1`) expuesta vía `vw_catalogo_carreras_orientacion`.
   * Cubre las 15 macro-áreas universales (mínimo 3 carreras/TSU representativas por macro-área, señalando de forma informativa y no sesgada las ingenierías/licenciaturas ofertadas en el ITNN cuando correspondan a la afinidad real del alumno).
2. **Población Vocacional Realista del Plantel Demo `18DCT0100F` (Req #5):**
   * Se poblarán registros coherentes para los **11 alumnos Demo** (`DEMO010101HNNSAL01..11`) — superando el umbral de privacidad `n >= 10` para habilitar analítica grupal en Orientación Vocacional sin tocar producción:
     * **10 alumnos evaluados (`AL01..AL10`)** con perfiles diversos (distintas macro-áreas dominantes: `ING`, `CIENCIA`, `MED`, `BIO`, `NEG`, `ARTE`, `TIERRA`, `PSI`, `COM`, `IND`, distintos arquetipos conductuales y distintos percentiles de razonamiento lógico) en `perfil_consentimiento` (otorgado), `alumno_progreso_ronda`, `perfil_sesion`, `perfil_arquetipo`, `perfil_estimacion`, `perfil_macro_area_puntaje` y `evaluaciones_aspirantes` (`IQ` + `VOC`).
     * **1 alumno Demo pendiente (`AL11`)** con `0/3` pruebas completadas, que sirve como caso de verificación en vivo de estado inicial honesto (sin diagnóstico fabricado).
   * Corrección de `vw_orientador_arquetipos`: deduplicar seleccionando únicamente el registro más reciente por `curp_alumno` (`MAX(fecha_calculo)`), eliminando las 20 filas duplicadas por alumno.
   * Corrección de `PreferenciaUsuarioController:768`: aplicar acotamiento por `clave_plantel_asignada` al rol `DOC_ORIENT` igual que a `DIR_EMS`/`COORD_EMS`.
3. **Rediseño del Motor de Diagnóstico y Mapa Visual de Fortalezas (Req #9):**
   * **`PerfilPsicometricoIntegralService::calcularPerfilIntegral()`:**
     * **Estado `0/3` (sin evidencia):** Cuando no hay rondas de Misión Instinto, ni test vocacional, ni razonamiento lógico, devolver `estado_diagnostico = 'PENDIENTE'`, `macro_area = null`, `nombre_macro_area = null`, `arquetipo_principal = null`, `fortalezas = []`, `carreras_recomendadas = []` y un mensaje claro invitando a completar las pruebas (eliminando por completo el falso `"Explorador sistemático · Ciencias Exactas"`).
     * **Integración real de tablas:** Consumir `perfil_macro_area_puntaje`, `perfil_estimacion`, `alumno_progreso_ronda`, `evaluaciones_aspirantes` (`IQ` y `VOC`) y `vw_catalogo_carreras_orientacion`.
     * **Normalización del radar (`0–100`):** Todas las dimensiones del radar se calculan en escala `0–100` con fuente trazable:
       1. *Razonamiento lógico* (`percentil_ci` o `0` si pendiente),
       2. *Claridad vocacional* (puntaje real normalizado del test vocacional, sin piso artificial de `65`),
       3. *Desempeño en escenarios* (promedio ponderado de rondas de Misión Instinto),
       4. *Resiliencia y adaptación* (`min(100, (eventos_resiliencia / max(1, total_escenarios)) * 100)`),
       5. *Consistencia de perfil* (coherencia entre RIASEC, macro-áreas de juego y razonamiento).
     * **Diagnóstico profesional enriquecido:** Devuelve `top_macro_areas` (Top 3 con porcentaje de afinidad y explicación en español claro), `perfil_riasec_detalle` (letras principales + descripción), `fortalezas_clave` (derivadas del cruce real de pilares), `areas_oportunidad`, `carreras_recomendadas` (Top 4–6 carreras profesionales/TSU con nombre, nivel formativo, afinidad %, por qué encaja con sus fortalezas, campo ocupacional e indicador si existe oferta en ITNN) y `ruta_siguiente_paso` concreta para elegir carrera.
   * **Frontend CSP-estricto y sensible a modo oscuro:**
     * Extraer todo `<script>` y `onclick=` de `perfil-talento-integral-alumno.blade.php` hacia un módulo externo `api/public/js/modulos/mapa-fortalezas-vocacional.js` (cargado con `type="module"`), alimentado mediante atributo `data-perfil-json` escapado en HTML y observado mediante `MutationObserver` sobre `document.documentElement` (`class` / `data-theme`) para redibujar el radar y las barras con colores legibles al alternar modo claro/oscuro.

---

### Bloque 7 — Organización de Ejecución Paralela (`/swarm`) tras Aprobación

Una vez aprobado el diseño completo y cerrada la auditoría Goldfish, la implementación se ejecutará en cuatro olas con carriles de archivos estrictamente disjuntos:

*   **Ola 1 (`db-architect`):** Migración única `000153` con catálogos 5FN, tablas puente, historial de contingencias, trigger `AFTER UPDATE`, SPs nuevos/endurecidos, vistas deduplicadas, fase `FASE0VAL`, datos Demo coherentes (`READEM01..25`, 11 alumnos, 6 personal, 10 perfiles vocacionales + 1 pendiente) y actualización de `sp_sanear_cuentas_demo`.
*   **Ola 2 (5 agentes paralelos en archivos disjuntos):**
    *   `personal-evaluadores`: Req #1 (`PersonalPlantelService`, `DistribuidorReactivosEvaluadoresService`, `BancoReactivosController`, `RbacAutorizacionService`, `seccion_docentes_plantel`, `docentes-plantel.js`, `banco-reactivos.js`, `seccion_rubricas_dictamenes`).
    *   `demo-examenes-auto`: Reqs #2, #6 y #8 (`GeneradorExamenesMasivoService`, `AsignadorExamenService`, `ExamenCronometradoService`, `ResultadosInstitucionalesService`, `FasesYDictamenesController`, `dashboard-sidebar`, `seccion_dashboard`, `dashboard-inicio.js`, `simulacros.js`, `seccion_aplicacion_fase1`).
    *   `contingencias-flujo`: Req #4 (`OrientadorYContingenciasController`, `seccion_reprogramaciones_y_ventanas`, `reprogramaciones.js`).
    *   `modales-darkmode`: Reqs #3 y #7 (`tokens.css`, `app.css`, `theme-default.css`, unificación de los 14+ modales e íconos en modo oscuro).
    *   `vocacional-fortalezas`: Reqs #5 y #9 (`PerfilPsicometricoIntegralService`, `perfil-talento-integral-alumno.blade.php`, `mapa-fortalezas-vocacional.js`, `seccion_orientador.blade.php`).
*   **Ola 3 (Integración y compilación):** Cableado de `api/routes/web.php`, `PreferenciaUsuarioController.php`, publicación de tema (`php artisan retoiguana:publicar-tema`) y build Vite (`npm.cmd run build`).
*   **Ola 4 (`adversarial-verifier` + `Harness²`):** Suite adversarial `Pla153AdversarialYIntegridadTotalTest.php`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`, regresiones `Pla125`/`Pla147`/`Pla151`/`Pla152` y cierre de `planes/bitacora.md`.

--------------------------------------------------------------------------------

## Alternatives Considered

### Alternative A: MariaDB `EVENT` programado o modelo híbrido para actualización de fechas de contingencia (Req #4)
*   **Pros:** Desacopla el costo de actualizar ventanas y exámenes de la petición HTTP de aprobación del administrador; en el enfoque híbrido, también expiraría ventanas vencidas sin consulta previa.
*   **Cons:** Depende de `event_scheduler = ON` (verificado actualmente en `OFF` en la instancia local MariaDB de XAMPP) y de privilegios `EVENT` en despliegue; introduce una ventana de desfase entre la aprobación y la actualización efectiva de fechas visibles para el alumno; el enfoque híbrido duplica objetos de base de datos a mantener.
*   **Reason for Rejection:** Rejected by author: se optó por un trigger `AFTER UPDATE` atómico (`trg_reprogramacion_ventana_au_sync_fechas`) que garantiza consistencia inmediata dentro de la misma transacción de aprobación sin depender de `event_scheduler`.

### Alternative B: Revisión por doble par en la distribución de reactivos a evaluadores (Req #1)
*   **Pros:** Reduce la probabilidad de aprobar reactivos con errores de redacción o clave incorrecta mediante doble validación independiente.
*   **Cons:** Duplica la carga operativa total de dictamen por eje, requiere un tercer árbitro o flujo adicional de desempate en caso de discrepancia, y bloquea el reparto automático en cualquier eje que cuente con menos de dos evaluadores activos externos al plantel autor (caso presente hoy en el entorno Sandbox y en ejes con baja plantilla de revisores).
*   **Reason for Rejection:** Rejected by author: se fijó asignación 1 a 1 balanceada por eje (`diferencia <= 1`) sobre tabla histórica `reactivo_asignacion_evaluador` para garantizar cobertura inmediata y carga homogénea sin bloqueos por falta de pares.

### Alternative C: Cierre estricto con bloqueo total de `FASE0VAL` ante cualquier déficit de reactivos (Req #2)
*   **Pros:** Garantiza que el 100% de los alumnos inscritos obtenga su examen en una sola corrida sin estados intermedios.
*   **Cons:** Un solo eje o subsistema rezagado detiene la generación automática de exámenes de todos los subsistemas y ejes que ya cumplieron su banco aprobado, elevando el riesgo operativo cerca de la fecha de aplicación.
*   **Reason for Rejection:** Rejected by author: se seleccionó cierre no bloqueante con generación parcial inmediata, reporte estructurado de déficits persistente en el tablero de fases y re-disparo idempotente al completarse los reactivos faltantes.

### Alternative D: Almacenar tipos múltiples de contingencia como columna JSON o texto separado por comas (Req #4)
*   **Pros:** Requiere menos tablas y consultas más cortas al insertar una solicitud.
*   **Cons:** Viola de forma directa la Regla Absoluta #3 (cero JSON como relación estructural principal), impide integridad referencial mediante llaves foráneas y complica métricas por tipo de contingencia en vistas SQL.
*   **Reason for Rejection:** Descartado por regla arquitectónica del proyecto (5FN obligatoria con `cat_tipo_contingencia` y tabla puente M:N `reprogramacion_tipo_contingencia`).

### Alternative E: Mantener los reactivos Demo en un plantel externo (`18DCT0157G`) aplicando exclusión por plantel en Sandbox (Req #2 y Req #6)
*   **Pros:** Permitiría observar el filtro de exclusión por plantel dentro del entorno Sandbox.
*   **Cons:** Provoca que el Director del plantel Demo `18DCT0100F` observe `0 reactivos` en su propio tablero e impide que sus docentes Demo gestionen y revisen el banco del plantel en capacitaciones reales.
*   **Reason for Rejection:** Rejected by author: el usuario especificó explícitamente que la exclusión por plantel no aplica en Sandbox/Demo para que `18DCT0100F` opere de forma autocontenida y congruente, preservando la exclusión estricta en producción.

### Alternative F: Conservar el mapa de fortalezas con `<script>` inline y mapeo estático de carreras en PHP (Req #9)
*   **Pros:** Menor número de archivos nuevos al editar únicamente la vista Blade existente.
*   **Cons:** Incumple la Regla Absoluta #13 (CSP sin `'unsafe-inline'`), no reacciona dinámicamente al alternar modo claro/oscuro y obliga a modificar código PHP cada vez que cambie la oferta de carreras o campos ocupacionales.
*   **Reason for Rejection:** Descartado por cumplimiento de CSP estricta y normalización 5FN (`cat_carrera_orientacion` + módulo externo `mapa-fortalezas-vocacional.js`).

--------------------------------------------------------------------------------

## Non-Functional Requirements

*   **Seguridad y Privacidad:**
    *   Los archivos de evidencia de contingencias se almacenan fuera de `public/` (`storage/app/private/contingencias/`) con validación de MIME real, límite de tamaño (5 MB) y descarga exclusiva mediante controlador autenticado con validación RBAC por plantel propietario.
    *   Cumplimiento estricto de CSP sin `'unsafe-inline'`, prevención XSS (`textContent` / DOM nativo, prohibición de `.innerHTML` con datos de usuario) y privacidad grupal `n >= 10` en reportes agregados de orientación vocacional.
    *   Aislamiento absoluto del Sandbox: ninguna escritura Demo puede alterar registros reales ni contraseñas, y las métricas reales jamás incluyen registros `DEMO%`/`SBX%`.
*   **Rendimiento y Consistencia Transaccional:**
    *   El trigger `trg_reprogramacion_ventana_au_sync_fechas` utiliza índices sobre `(clave_plantel, codigo_eje, codigo_estado)` en `examenes_hechos` y `(codigo_convocatoria, clave_plantel, codigo_eje)` en `plantel_ventana_eje` para ejecutar la actualización atómica en milisegundos.
    *   La generación masiva de exámenes en `GeneradorExamenesMasivoService` es idempotente y aísla fallos por tupla `(folio_inscripcion, codigo_eje)` para no revertir exámenes válidos ante un déficit aislado.
*   **Compatibilidad y Rollback:**
    *   La migración `000153` será reversible (`down()`) e idempotente (`CREATE TABLE IF NOT EXISTS`, verificación de columnas en `INFORMATION_SCHEMA`).
    *   `/login` (`login-home`) permanece congelado sin modificaciones.

### Additional Resources

*   `AGENTS.md` — Modelo operativo, stack real verificado (PHP 8.3, Laravel 13.40, MariaDB 10.4) y reglas técnicas absolutas.
*   `.agents/rules/reglas-retoiguana.md` — Reglas #1 a #16 (SP-Only, cero `AUTO_INCREMENT`/`ENUM`, CSP estricta, prohibición de exposición de estructuras de BD, estándar modal oficial).
*   `docs/sistema-diseno-visual.md` — Norma de tokens visuales y publicación de temas.
*   `planes/PLA-152_remediacion_integral_13_requisitos_swarm_egm_harness2.md` — Línea base inmediatamente previa (estado de `login-home`, plantillas PDF, directores y SEPOMEX).

### Future Improvements

*   **The idea:** Habilitar en una fase posterior el re-balanceo automático de reactivos asignados cuando un evaluador cause baja a mitad del período, conservando trazabilidad en `reactivo_asignacion_evaluador` (`estado = 'REASIGNADO'`).
*   **The idea:** Integrar una comparativa longitudinal entre cohorte de orientación vocacional y desempeño real en la Fase 2 presencial para calibrar pesos del catálogo `cat_carrera_orientacion`.

--------------------------------------------------------------------------------

## Detailed Implementation Plan

Todas las modificaciones se agrupan en esta lista única, organizada por orden de dependencia (Ola 1 BD -> Ola 2 Servicios/Controladores/UI en carriles disjuntos -> Ola 3 Integración/Build -> Ola 4 Pruebas/Documentación). Ningún archivo del portal `/login` (`auth/login_plataforma.blade.php`, `LoginWebController.php`, `auth-portal.js`, `theme-boot.js` ni bloques `.login-*`) será modificado.

### Target Files to Create/Modify

#### 1. `api/database/migrations/2026_12_01_000153_pla153_personal_reparto_demo_contingencias_ejes_vocacional.php` (Create)
*   **Type / Scope**: Migración MariaDB 5FN idempotente y reversible (`up()` / `down()`).
*   **Proposed Changes**:
    *   **Req #1 (Reparto equitativo 1 a 1):** Crear tablas `cat_estado_revision_reactivo` (`ASIGNADO`, `EN_REVISION`, `APROBADO`, `RECHAZADO`, `REASIGNADO`) y `reactivo_asignacion_evaluador` (PK natural `codigo_asignacion`, `vigente TINYINT(1)` para historial sin borrado físico), vista `vw_reactivo_asignaciones_evaluador` y procedimiento `sp_distribuir_reactivos_evaluadores_eje(p_codigo_eje, p_solo_sandbox, p_curp_ejecutor)` + `sp_actualizar_estado_asignacion_reactivo`. Poblar `usuario_ejes` coherentes para `DEMO010101HNNSEV04` (5 ejes), `DEMO010101HNNSDO05` (`MAT,FIS,QUI`) y `DEMO010101HNNSDO06` (`BIO,ADM`), retirando ejes de `DEMO010101HNNSCO03` y `DEMO010101HNNSOR07`.
    *   **Req #2 y #6 (Coherencia Demo y Fase 0):** Insertar fase `FASE0VAL` (`numero_fase = 0`, *"Fase 0: Elaboración y Validación de Reactivos"*) en `fases_convocatoria` para `CONV2027`; añadir columna calculada `tiempo_invertido_seg` a `vw_resultados_oficiales_evento`; aislar `sp_obtener_alumnos_inscritos_resultados` y `sp_obtener_docentes_evaluadores_plantel` para separar registros `DEMO%`/`SBX%` de registros reales/obsoletos (`TEST060515HNLRNS88`, `INS-DEMO-2026-01`, `DOCD850101HNNXXX01`); reasignar/poblar 25 reactivos `APRO` (`READEM01..25`, 5 por eje, manteniendo `READEM01` en `MATEMATICAS`) + 5 en `REV` (`READEM26..30`) bajo `clave_plantel_autor = '18DCT0100F'`, `DGETI`, **sin prefijo `[DEMO] `** (también limpiando `[DEMO] ` en `IQDEM*`/`VOCDEM*`); reconstruir `EX-SIM-DEMO-*` para que cada examen contenga exactamente 5 reactivos del mismo eje y que los finalizados tengan `respuestas_alumnos` congruentes; actualizar `sp_sanear_cuentas_demo` y `sp_reiniciar_alumno_sandbox` para preservar esta integridad.
    *   **Req #8 (Barrera BD monoeje):** Endurecer `sp_asignar_reactivo_examen` para verificar `reactivos.codigo_estado = 'APRO'`, `asignaturas.codigo_eje = examenes_hechos.codigo_eje`, subsistema compatible y (cuando el alumno no sea `DEMO%`/`SBX%`) `clave_plantel_autor <> clave_plantel`, emitiendo `SIGNAL SQLSTATE '45000'` ante cualquier violación.
    *   **Req #4 (Contingencias 5FN + Trigger atómico):** Crear `cat_tipo_contingencia`, `reprogramacion_tipo_contingencia`, `reprogramacion_eje_afectado` y `historial_reprogramacion_ventana` (PK natural `codigo_historial`); agregar `codigo_convocatoria`, `curp_solicitante`, `fecha_incidencia`, `fecha_propuesta_inicio`, `fecha_propuesta_fin`, `desglose_afectacion` a `reprogramacion_ventana` y metadatos (`nombre_original`, `mime_type`, `tamano_bytes`, `curp_subio`) a `reprogramacion_evidencia`; crear/actualizar vistas `vw_cat_tipos_contingencia`, `vw_reprogramaciones_ventanas`, `vw_reprogramacion_evidencias`, `vw_historial_reprogramaciones`; crear/actualizar SPs `sp_registrar_reprogramacion_contingencia`, `sp_registrar_tipo_reprogramacion`, `sp_registrar_eje_reprogramacion`, `sp_registrar_evidencia_reprogramacion`, `sp_resolver_reprogramacion_contingencia` (soportando 3 estados `SOLICITADA -> EN_REVISION -> APROBADA/RECHAZADA`); crear trigger atómico `trg_reprogramacion_ventana_au_sync_fechas` (`AFTER UPDATE ON reprogramacion_ventana`) con índices en `examenes_hechos(clave_plantel, codigo_eje, codigo_estado)`.
    *   **Req #5 y #9 (Vocacional Demo + Catálogo de Carreras):** Crear `cat_nivel_formativo_carrera` (`ING`, `LIC`, `TSU`) y `cat_carrera_orientacion` con carreras reales para las 15 macro-áreas + vista `vw_catalogo_carreras_orientacion`; deduplicar `vw_orientador_arquetipos` por `curp_alumno` (última `fecha_calculo`); poblar datos vocacionales realistas para 10 alumnos Demo (`AL01..AL10`) en `perfil_consentimiento`, `alumno_progreso_ronda`, `perfil_sesion`, `perfil_arquetipo`, `perfil_estimacion`, `perfil_macro_area_puntaje` y `evaluaciones_aspirantes` (`IQ` + `VOC`), dejando `AL11` en `0/3` como caso pendiente de verificación.

#### 2. `api/app/Services/Rbac/RbacAutorizacionService.php` (Modify)
*   **Type / Scope**: Servicio de autorización RBAC.
*   **Proposed Changes**: Declarar la matriz canónica de roles con facultad sobre ejes (`ROLES_CON_EJES_ACADEMICOS = ['DOC_EVAL', 'DOC_EMS']`) y roles excluidos de ejes (`DOC_ASESOR`, `DOC_ORIENT`, `COORD_EMS`); corregir `validarEvaluacionSustentantePorEvaluador()` para denegar cuando `$ejesAsignados === []`; añadir helper `puedeGestionarEjesTematicos(array $codigosRol): bool` y `puedeAnalizarBancoReactivos(User $user): bool`.

#### 3. `api/app/Services/Planteles/PersonalPlantelService.php` (Modify)
*   **Type / Scope**: Servicio de dominio de personal escolar.
*   **Proposed Changes**: Reemplazar cadenas con códigos técnicos en mensajes y payloads (L871) por nombres legibles de catálogo; al guardar o actualizar personal, exigir que solo roles en `ROLES_CON_EJES_ACADEMICOS` persistan filas en `usuario_ejes` (limpiando automáticamente asignaciones de ejes si el usuario solo conserva roles de Asesor, Orientador o Coordinador); devolver catálogos con `nombre_legible` y bandera `permite_ejes` para la UI.

#### 4. `api/app/Services/DistribuidorReactivosEvaluadoresService.php` (Create)
*   **Type / Scope**: Servicio de dominio SP-Only (Req #1).
*   **Proposed Changes**: Encapsular la ejecución de `CALL sp_distribuir_reactivos_evaluadores_eje(?, ?, ?)` para un eje específico o todos los ejes activos, consultar `vw_reactivo_asignaciones_evaluador` para entregar resumen de carga balanceada por evaluador y registrar auditoría atómica vía `AuditoriaAtomicaService`.

#### 5. `api/app/Http/Controllers/BancoReactivosController.php` (Modify)
*   **Type / Scope**: Controlador del Banco de Reactivos (Req #1).
*   **Proposed Changes**: En `index()`, `crear()`, `actualizar()` y `transicionarEstado()`, bloquear con HTTP `403` a `DOC_ASESOR` y `DOC_ORIENT` y filtrar/validar estrictamente contra `$rbac->obtenerEjesAutorizados($user)` para `DOC_EVAL` y `DOC_EMS`; en `DOC_EVAL`, exponer pestaña/filtro `"Mis reactivos asignados"` consultando `vw_reactivo_asignaciones_evaluador`; añadir endpoints `distribuirEquitativamente(Request $request)` y `resumenDistribucion(Request $request)` respaldados por `DistribuidorReactivosEvaluadoresService`; eliminar exposición de códigos internos en respuestas de texto.

#### 6. `api/app/Services/AsignadorExamenService.php` (Modify)
*   **Type / Scope**: Servicio de asignación de exámenes (Riesgo GitNexus `CRITICAL` — Reqs #2, #6, #8).
*   **Proposed Changes**: Preservar la firma pública de `asignarExamenParaInscripcion()` (añadiendo parámetros opcionales solo al final si se requieren para no romper los 4 llamadores verificados); normalizar alias de eje (`MATEMATICAS` -> `MAT`); validar inscripción en el eje (`inscripciones_ejes`); aplicar estrictamente exclusión por plantel en producción (`clave_plantel_autor != clave_plantel_alumno`, excluyendo `READEM%`/`REASBX%`) y en Sandbox (`$esAlumnoSandbox === true`) usar exclusivamente reactivos Sandbox (`READEM%`/`REASBX%`) del eje solicitado **sin exclusión por plantel**; añadir aserción en defensa de profundidad comprobando que cada reactivo seleccionado pertenezca al eje solicitado antes de invocar `CALL sp_asignar_reactivo_examen(...)`.

#### 7. `api/app/Services/GeneradorExamenesMasivoService.php` (Create)
*   **Type / Scope**: Servicio de generación automática por lote tras cierre de `FASE0VAL` (Req #2 — Decisión 3 = Opción B).
*   **Proposed Changes**: Exponer `generarPendientesPorConvocatoria(string $codigoConvocatoria, bool $soloSandbox, string $curpEjecutor): array` que consulta inscripciones `CONF` y ejes inscritos sin examen en `examenes_hechos`, invoca `AsignadorExamenService::asignarExamenParaInscripcion()` de forma idempotente por cada tupla, captura `DomainException` por déficit sin detener el lote, persiste resumen de déficits y auditoría, y retorna `{generados, omitidos_existentes, pendientes_por_deficit[]}`.

#### 8. `api/app/Services/ExamenCronometradoService.php` (Modify)
*   **Type / Scope**: Servicio de sala de examen cronometrado (Riesgo GitNexus `CRITICAL` — Req #8).
*   **Proposed Changes**: En `prepararReactivosConAleatorizacion()`, validar que todos los reactivos asociados al folio de examen pertenezcan estrictamente al `codigo_eje` del examen (cruzando contra `vw_cat_asignaturas`); descartar cualquier reactivo anómalo de eje cruzado y emitir registro crítico de auditoría sin romper el contrato JSON consumido por `SalaExamen` y casos de uso.

#### 9. `api/app/Services/ResultadosInstitucionalesService.php` (Modify)
*   **Type / Scope**: Servicio de métricas y estado situacional (Riesgo GitNexus `CRITICAL` — Reqs #2, #6).
*   **Proposed Changes**: Unificar el predicado de aislamiento Sandbox vs. Producción en `obtenerResumenDashboardScoped()` y `construirEstadoSituacional()`; corregir `construirEstadoSituacional()` para leer roles reales desde `vw_usuarios_planteles_activos` (docentes, evaluadores, coordinadores, orientadores, asesores) en lugar de propiedades inexistentes `$d->es_evaluador`/`$d->es_coordinador`, garantizando concordancia 100% exacta con el Dashboard del Director Demo `18DCT0100F`.

#### 10. `api/app/Http/Controllers/FasesYDictamenesController.php` (Modify)
*   **Type / Scope**: Controlador de fases de convocatoria (Riesgo GitNexus `CRITICAL` — Req #2).
*   **Proposed Changes**: En `conmutarFase()` y `actualizarFase()`, detectar la transición de cierre (`activa: 1 -> 0`) de la fase `FASE0VAL`, disparar automáticamente `GeneradorExamenesMasivoService::generarPendientesPorConvocatoria()` y retornar el resumen `{examenes_generados, pendientes_por_deficit}` en el JSON preservando compatibilidad con clientes actuales; añadir método `generarExamenesPendientes(Request $request)` para re-ejecución manual idempotente cuando se completen bancos faltantes.

#### 11. `api/app/Http/Controllers/OrientadorYContingenciasController.php` (Modify)
*   **Type / Scope**: Controlador de contingencias y orientador vocacional (Reqs #4, #5).
*   **Proposed Changes**:
    *   En `solicitarReprogramacion()`: aceptar `multipart/form-data`, validar arreglo obligatorio `tipos_contingencia[]` contra `vw_cat_tipos_contingencia`, ejes seleccionados (`ejes[]`), `codigo_fase`, `fecha_incidencia`, `fecha_propuesta_inicio`, `fecha_propuesta_fin`, `desglose_afectacion` y hasta 5 archivos `evidencias[]` (MIME `jpeg/png/webp/pdf`, máx. 5 MB); guardar evidencias en `storage/app/private/contingencias/{folio}/`; invocar `sp_registrar_reprogramacion_contingencia`, `sp_registrar_tipo_reprogramacion`, `sp_registrar_eje_reprogramacion` y `sp_registrar_evidencia_reprogramacion` dentro de transacción atómica antes de cualquier transición de estado.
    *   En `resolverReprogramacion()`: habilitar el ciclo completo de 3 estados (`SOLICITADA -> EN_REVISION -> APROBADA` y `RECHAZADA`), pasando observaciones y fecha autorizada a `CALL sp_resolver_reprogramacion_contingencia(...)` (lo cual dispara `trg_reprogramacion_ventana_au_sync_fechas` en MariaDB) y devolviendo el historial recién registrado.
    *   Añadir `descargarEvidencia(Request $request, string $codigoEvidencia)` con control de acceso RBAC por plantel propietario/administrador y cabecera `X-Content-Type-Options: nosniff`, y `obtenerHistorialReprogramacion(Request $request, string $codigo)`.
    *   En `orientadorResumen()`: aplicar aislamiento Sandbox/Producción y acotamiento de plantel para `DOC_ORIENT`.

#### 12. `api/app/Services/PerfilPsicometricoIntegralService.php` (Modify)
*   **Type / Scope**: Motor de diagnóstico vocacional y fortalezas (Req #9).
*   **Proposed Changes**:
    *   Añadir guarda explícita de estado inicial (`pilares_completados === 0`): retornar `estado_diagnostico = 'PENDIENTE'`, `macro_area = null`, `arquetipos = ['principal' => null, 'top3' => [], 'fortalezas' => [], 'confianza' => 'SIN_EVIDENCIA']`, `carreras_recomendadas = []` y radar en `0`.
    *   Integrar lecturas reales de `perfil_macro_area_puntaje`, `perfil_estimacion` y `vw_catalogo_carreras_orientacion`; normalizar las 5 dimensiones del radar a escala `0–100` (corrigiendo `resiliencia_eventos` y eliminando el piso fijo `65`); generar `top_macro_areas` (Top 3 con afinidad y descripción), `perfil_riasec_detalle`, `fortalezas_clave`, `areas_oportunidad`, `carreras_recomendadas` (Top 4–6 carreras/TSU con afinidad %, campo ocupacional, justificación personalizada e indicador ITNN informativo) y `ruta_siguiente_paso`.

#### 13. `api/app/Http/Controllers/PreferenciaUsuarioController.php` y `api/routes/web.php` (Modify)
*   **Type / Scope**: Despachador SPA y enrutamiento web (Riesgo GitNexus `CRITICAL` — Reqs #1, #2, #4, #5, #8).
*   **Proposed Changes**:
    *   En `PreferenciaUsuarioController.php`: aplicar filtro de plantel a `DOC_ORIENT` en orientación vocacional (L768), asegurar aislamiento Sandbox en métricas pasadas al módulo `inicio`, cargar `vw_cat_tipos_contingencia` y `vw_reprogramacion_evidencias` / `vw_historial_reprogramaciones` para el módulo de contingencias, y normalizar eje de respaldo a `'MAT'`.
    *   En `api/routes/web.php`: registrar rutas protegidas por auth+RBAC para `POST /dashboard/banco-reactivos/distribuir-equitativamente`, `GET /dashboard/banco-reactivos/resumen-distribucion`, `POST /dashboard/fases/generar-examenes-pendientes`, `GET /dashboard/contingencias/evidencia/{codigoEvidencia}` y `GET /dashboard/contingencias/{codigo}/historial`.

#### 14. `api/resources/css/tokens.css`, `api/resources/css/app.css` y `api/resources/css/themes/theme-default.css` (Modify)
*   **Type / Scope**: Sistema de diseño visual y modo oscuro WCAG AA (Reqs #3, #7).
*   **Proposed Changes**:
    *   `tokens.css`: agregar `[data-theme="dark"]` junto a `html.dark` y definir tokens de alto contraste (`--ri-primary-ink`, `--ri-accent-ink`, `--ri-danger-ink`, `--ri-info-ink`, `--ri-icon-muted`, `--ri-icon-strong`, `--ri-modal-close-bg`, `--ri-modal-close-fg`).
    *   `app.css`: corregir el remapeo oscuro de `teal-600/700` y respetar utilidades `dark:*` sin pisarlas.
    *   `theme-default.css`: estandarizar clases `.ri-modal-shell`, `.ri-modal-header`, `.ri-modal-close`, `.ri-modal-tabs`, `.ri-modal-footer`; corregir `.ri-btn-secondary`, `.ri-btn-ghost`, `.ri-btn-outline`, `.ri-tabs`, `.ri-card-juvenil`, campos `readonly` y visibilidad de íconos SVG/acción en `html.dark` también fuera de `.ri-card`. No tocar ninguna regla `.login-*`.
    *   Regenerar `api/public/css/theme-default.css` con `php artisan retoiguana:publicar-tema` y compilar con `npm.cmd run build`.

#### 15. Vistas Blade de Personal, Banco, Sidebar, Dashboard, Rúbricas y Sala de Examen (Modify)
*   **Files**:
    *   `api/resources/views/dashboard/modulos/seccion_docentes_plantel.blade.php` (Req #1: limpiar códigos internos, separar UI de ejes solo para roles facultados).
    *   `api/resources/views/dashboard/modulos/seccion_banco_reactivos.blade.php` (Req #1 y #2: panel de reparto equitativo por eje, filtro `"Mis reactivos asignados"` para `DOC_EVAL`, eliminar texto `"Preguntas de Práctica"`).
    *   `api/resources/views/partials/dashboard-sidebar.blade.php` (Req #2: cambiar `"Preguntas de Práctica"` a `"Banco de Reactivos"`).
    *   `api/resources/views/dashboard/modulos/seccion_dashboard.blade.php` (Req #1, #2, #6: usar `tiempo_invertido_seg` válido, limpiar códigos de rol, asegurar congruencia total Demo).
    *   `api/resources/views/dashboard/modulos/seccion_rubricas_dictamenes.blade.php` (Req #1, #3: limpiar códigos técnicos y homologar sus 2 modales sin `style=`).
    *   `api/resources/views/dashboard/modulos/seccion_aplicacion_fase1.blade.php` (Req #3, #8: corregir respaldo `'MATEMATICAS'` -> `'MAT'` y homologar `#modalConfirmarFinalizacionExamen`).
    *   `api/resources/views/partials/user-dropdown-menu.blade.php` (Req #7: corregir contraste de íconos en modo oscuro).

#### 16. Vistas Blade de Contingencias, Vocacional y Homogeneización de los 14+ Modales (Modify)
*   **Files**:
    *   `api/resources/views/dashboard/modulos/seccion_reprogramaciones_y_ventanas.blade.php` (Reqs #3, #4, #7: migrar `#modalSolicitarReprogContingencia` a `.ri-modal-shell` de 3 pestañas con multi-tipo, multi-eje, fechas, desglose y carga de archivos; añadir acciones de 3 estados `Iniciar revisión` / `Aprobar` / `Rechazar`, visor de evidencias e historial; corregir íconos en modo oscuro).
    *   `api/resources/views/partials/perfil-talento-integral-alumno.blade.php` (Req #7, #9: eliminar `<script>` y `onclick=` inline; estado honesto para `0/3`; tarjetas de Top 3 macro-áreas, perfil RIASEC, fortalezas clave, áreas de oportunidad y recomendaciones de carreras profesionales; atributo `data-perfil-json` para módulo JS externo).
    *   `api/resources/views/dashboard/modulos/seccion_orientador.blade.php` (Reqs #5, #7: renderizar métricas grupales reales de alumnos Demo deduplicados y mejorar contraste oscuro).
    *   `api/resources/views/dashboard/modulos/seccion_fases_convocatoria.blade.php` (Reqs #2, #3: homologar 3 modales a `.ri-modal-shell`, mostrar estado/botón de re-disparo idempotente de generación de exámenes y alerta de déficits al cerrar `FASE0VAL`).
    *   `api/resources/views/dashboard/modulos/seccion_usuarios_gestion.blade.php` (Reqs #3, #7: homologar 5 modales).
    *   `api/resources/views/dashboard/modulos/seccion_tipos_usuario.blade.php` (Req #3: homologar 2 modales).
    *   `api/resources/views/dashboard/modulos/seccion_plantillas_documentos.blade.php` (Req #3: homologar 2 modales).
    *   `api/resources/views/dashboard/modulos/seccion_alumnos.blade.php` (Reqs #3, #7: homologar `#modalDelegacionMisionInstinto` y pulir los otros 2 modales e íconos oscuros).
    *   `api/resources/views/dashboard/modulos/seccion_directorio_ems.blade.php` (Reqs #3, #7: homologar `#modalLogosSubsistemas` y contraste oscuro de controles/íconos).
    *   `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php` (Req #3: homologar 3 modales).
    *   `api/resources/views/dashboard/modulos/seccion_firmas_oficiales.blade.php` (Req #3: homologar `#modalSubirFirma`).
    *   `api/resources/views/dashboard/evaluador.blade.php` (Req #3: homologar `#modalVerImagen` eliminando estilos/eventos inline).
    *   `api/resources/views/dashboard/perfil_institucional/formulario.blade.php` y `api/resources/views/dashboard/modulos/seccion_departamentos_itnn.blade.php` (Reqs #3, #7: pulir cierre modal e íconos en modo oscuro).

#### 17. Módulos JavaScript ES6 de Frontend (Create / Modify)
*   **Files**:
    *   `api/public/js/modulos/mapa-fortalezas-vocacional.js` (**Create** — Req #9: renderizado de radar normalizado `0–100` y barras de macro-áreas sin JS inline, usando DOM nativo/`textContent` y `MutationObserver` para modo claro/oscuro).
    *   `api/public/js/modulos/docentes-plantel.js` (Modify — Req #1: eliminar códigos de rol/eje, habilitar/deshabilitar sección de ejes dinámicamente según roles facultados).
    *   `api/public/js/modulos/banco-reactivos.js` (Modify — Reqs #1, #7: eliminar códigos técnicos, conectar botón de reparto equitativo por eje, filtro `"Mis reactivos asignados"` y contraste de íconos en modo oscuro).
    *   `api/public/js/modulos/dashboard-inicio.js` (Modify — Req #1: mapear `u.role` a etiqueta institucional legible).
    *   `api/public/js/modulos/simulacros.js` (Modify — Req #8: eliminar fallback sin filtro que mezclaba los 5 ejes).
    *   `api/public/js/modulos/reprogramaciones.js` (Modify — Req #4: envío `FormData` con `tipos_contingencia[]`, `ejes[]`, fechas, desglose y `evidencias[]`, wizard de 3 pestañas, botones de ciclo de 3 estados y visualización de historial/evidencias).
    *   `api/public/js/modulos/convocatorias.js` (Modify — Req #2: mostrar resumen de exámenes generados y déficits al cerrar `FASE0VAL` y conectar re-disparo idempotente).
    *   `api/public/js/modulos/usuarios-gestion.js`, `api/public/js/modulos/directorio-ems.js`, `api/public/js/modulos/coordinadores.js`, `api/public/js/modulos/perfil-institucional.js` (Modify — Req #7: restaurar clases de íconos visibles en modo oscuro sin `.innerHTML` inseguro).

#### 18. `api/tests/Feature/Pla153AdversarialYIntegridadTotalTest.php` (Create) y Documentación `planes/bitacora.md` (Modify)
*   **Type / Scope**: Suite de pruebas adversariales PHPUnit + cierre documental.
*   **Proposed Changes**:
    *   Crear pruebas de punta a punta cubriendo los 9 requisitos: (1) ausencia de códigos BD en HTML de personal, bloqueo `403` de `DOC_ASESOR`/`DOC_ORIENT` en banco y reparto equitativo 1 a 1 con `max - min <= 1` + exclusión por plantel en producción; (2) congruencia numérica exacta del Director Demo `18DCT0100F`, ausencia de `"Preguntas de Práctica"` y `[DEMO] `, cierre no bloqueante de `FASE0VAL` generando exámenes automáticamente con exclusión en producción y excepción en Sandbox; (3) verificación estructural de `.ri-modal-shell`/`.ri-modal-header` y cero `style=`/`onclick=` en los modales intervenidos; (4) flujo de contingencia con múltiples tipos, carga/descarga segura de evidencia PDF/imagen, transición `SOLICITADA -> EN_REVISION -> APROBADA`, disparo automático del trigger `AFTER UPDATE` actualizando `plantel_ventana_eje` + `examenes_hechos` y registro en `historial_reprogramacion_ventana`; (5) población vocacional `>= 10` alumnos Demo sin duplicados en `vw_orientador_arquetipos` ni contaminación a producción; (6) rechazo de mezcla de ejes en `sp_asignar_reactivo_examen`, `AsignadorExamenService`, `ExamenCronometradoService` y ausencia de fallback sin filtro en `simulacros.js`; (7) tokens oscuros en `tokens.css`/`theme-default.css` y congelamiento de `login-home`; (8) diagnóstico `0/3` sin arquetipo fabricado + radar normalizado `0–100` + recomendaciones concretas de carreras para alumnos evaluados.
    *   Registrar el cierre de PLA-153 con resultados exactos de pruebas en `planes/bitacora.md`.

---

### Verification Plan

*   **Migración y Base de Datos:**
    *   `cd api` -> `php artisan migrate` y verificación SQL en `reto_iguanas_v2` del trigger `trg_reprogramacion_ventana_au_sync_fechas`, procedimientos, vistas y conteos congruentes del plantel `18DCT0100F`.
*   **Compilación y Publicación de Tema/Assets:**
    *   `php artisan retoiguana:publicar-tema` y `php artisan retoiguana:publicar-tema --check`
    *   `npm.cmd run build`
    *   `php artisan optimize:clear`
*   **Validación Sintáctica JS y CSP:**
    *   `node --check` sobre todos los archivos JS creados/modificados en `api/public/js/modulos/`.
    *   Verificación de cero `<script>` / `onclick=` / `style=` inline en las vistas intervenidas del mapa vocacional, contingencias y bloques modales refactorizados.
*   **Pruebas Automatizadas PHPUnit (Cero Regresiones y Cero Deuda SP-Only):**
    *   `php artisan test tests/Feature/Pla153AdversarialYIntegridadTotalTest.php`
    *   `php artisan test tests/Feature/AccesoDatosSpOnlyTest.php` (exigencia: **0 archivos con deuda**)
    *   `php artisan test tests/Feature/HomogeneizacionVisualConfiguracionTest.php`
    *   `php artisan test tests/Feature/Pla125SandboxOperativoYTerminologiaTest.php tests/Feature/Pla151LogosDemoAlumnosHexNavTabPerfilYEditorPlantillasTest.php tests/Feature/Pla152AdversarialYIntegridadTotalTest.php tests/Feature/AsignacionExamenExclusionTest.php tests/Feature/IntegracionExamenes5FNTest.php tests/Feature/SalaExamenCronometradoTest.php`
*   **Integridad del Grafo y Congelamiento `/login`:**
    *   `node .gitnexus/run.cjs detect-changes --scope all --repo ri2027`
    *   `git diff -- api/resources/views/auth/login_plataforma.blade.php api/app/Http/Controllers/LoginWebController.php api/public/js/modulos/auth-portal.js api/public/js/core/theme-boot.js` (exigencia: **salida vacía**).

--------------------------------------------------------------------------------

## Resoluciones de Auditoría Goldfish (P0/P1 Aplicadas antes de Ejecución)

1. **Estado real `'REVI'` (P0-1):** Se corrige `'REV'` -> `'REVI'` en `READEM26..30`, en `sp_distribuir_reactivos_evaluadores_eje` (por defecto solo `'REVI'`) y en `sp_sanear_cuentas_demo` (`READEM01..25` -> `'APRO'`, `READEM26..30` -> `'REVI'`).
2. **Evaluador Demo, anti-autoautoría y concurrencia 1:1 (P0-2 / P1-2):** `curp_evaluador <> R.curp_autor` se exige siempre; la exclusión por plantel se relaja únicamente cuando ambos son Sandbox tanto en SP como en `BancoReactivosController::index()` y `transicionarEstado()`. `reactivo_asignacion_evaluador` incluye columna generada única `clave_reactivo_vigente VARCHAR(25) AS (IF(vigente = 1, clave_reactivo, NULL)) STORED UNIQUE`; `sp_distribuir_reactivos_evaluadores_eje` serializa con `GET_LOCK`, resuelve evaluadores de `cuentas_acceso` UNION `usuario_roles` y planteles de `usuario_planteles` UNION `docentes.clave_plantel_adscripcion`; `transicionarEstado()` actualiza `reactivo_asignacion_evaluador` vía `sp_actualizar_estado_asignacion_reactivo`. Se preserva acceso de `DPTO_ACAD`/`DIR_EMS`/`COORD_EMS` al banco (`Pla152:1008-1069`) y solo se limpian `usuario_ejes` cuando el usuario queda sin ningún rol en `['DOC_EVAL', 'DOC_EMS']` (`Pla152:951-994`).
3. **Contingencias, Trigger `AFTER UPDATE` y compatibilidad `Pla152` (P0-3 / P0-7 / P0-8):**
   * Mantener nombre canónico singular **`vw_reprogramaciones_ventana`**; `INSERT IGNORE 'EN_REVISION'` en `cat_estado_reprogramacion`; `UNIQUE KEY uq_pve_conv_plantel_eje (codigo_convocatoria, clave_plantel, codigo_eje)` en `plantel_ventana_eje`.
   * Separar en el trigger la rama individual (`folio_examen`/`curp_alumno` no nulo -> solo su examen, nunca `plantel_ventana_eje`) de la colectiva (`clave_plantel` -> UPSERT `plantel_ventana_eje` + `UPDATE examenes_hechos` filtrado por `codigo_convocatoria` y CURP Sandbox/Prod, acumulando `ROW_COUNT()` por iteración, bloqueando re-disparo desde `APROBADA`/`RECHAZADA`, tratando `NULL`/`''`/`'TODOS'` por igual).
   * Conservar 1 folio por eje en `ejes[]` para compatibilidad con `Pla152:817-863` (default `OTRA_CONTINGENCIA` cuando `tipos_contingencia` se omite en JSON legado); purgar `reprogramacion_tipo_contingencia`, `reprogramacion_eje_afectado`, `historial_reprogramacion_ventana` y filas `18DCT0100F` en `sp_sanear_cuentas_demo`.
   * Disco privado `contingencias_privadas` (`serve => false`), guardia RBAC + Sandbox + plantel propietario compartido entre `descargarEvidencia`, `obtenerHistorialReprogramacion`, `listarReprogramaciones` y `resolverReprogramacion` (reconociendo `18DCT0100F`), validación magic-bytes (`finfo`/`getimagesize`/`%PDF-`) + UUID + `realpath()` + `attachment` + `nosniff` + `CSP: default-src 'none'; sandbox` + limpieza de archivos en `catch` y `SaneamientoCuentasDemoService`.
4. **Exámenes monoeje y `FASE0VAL` sin regresiones (P0-4 / P0-5 / P1-1):**
   * Preservar firma 4-arg de `sp_asignar_reactivo_examen`, normalización `'MATEMATICAS' -> 'MAT'` solo como fallback si no existe `'MATEMATICAS'`, parámetro opcional `$validarInscripcionEje = false` en `AsignadorExamenService` (`true` en `GeneradorExamenesMasivoService`), detección Sandbox estricta (`DEMO%`/`SBX%`/`sandbox_registros_temporales`, nunca `TEST%`) exigiendo reactivo Sandbox al relajar exclusión en L59 y L122.
   * Mantener `FASE0VAL` en `ConvocatoriaPublicadaService` ampliando grids a 4 columnas (`inicio.blade.php`, `seccion_fases_convocatoria.blade.php`) para preservar `Pla125:273` y `Pla152:239-241`; añadir `es_fase_examen TINYINT(1) DEFAULT 1` (`0` para `FASE0VAL`) para excluirla de selectores de contingencias/ventanas; retirar `CALL sp_sincronizar_fases_convocatoria_por_fecha` del `GET` de `seccion_fases_convocatoria.blade.php`; añadir guardia Sandbox + lectura de `activa` previo + `GET_LOCK` en `conmutarFase()` y generación masiva; habilitar rutas Sandbox-scoped en `BloquearEscrituraSandboxMiddleware`; sembrar `FASE0VAL` en `sp_crear_convocatoria`.
5. **Vocacional Demo, privacidad `n >= 10` y motor de fortalezas (P0-6 / P1-3):**
   * Conservar `DEMO010101HNNSAL01` limpio (`0/3`) y las 14 baterías de `AL02..AL08` (`Pla152:778` intacto); poblar Misión Instinto + `perfil_consentimiento` + `perfil_arquetipo` + `perfil_estimacion` + `perfil_macro_area_puntaje` en **`AL02..AL11` (`n = 10 >= 10`)**; deduplicar `vw_orientador_arquetipos` con `ROW_NUMBER()`; propagar `bool $esSandbox` a Orientador, `AdminController::stats()/ranking()`, `seccion_dashboard.blade.php` y `ResultadosInstitucionalesService`; suprimir tabla individual cuando `n < 10`.
   * Mantener llaves `arquetipo_principal/secundario/terciario`, resolver última sesión cuando `$codigoSesion === null` para telemetría de resiliencia, proteger `MisionInstintoController::finalizarSesion` ante `0` rondas y unificar códigos `IQ`/`VOC`/`COMPLETADA|FIN`.
6. **SP-Only (`AccesoDatosSpOnlyTest` = 0) y Modo Oscuro / CSP (P0-8 / P1-4):**
   * Crear vistas `vw_perfil_macro_area_puntaje`, `vw_perfil_estimacion`, `vw_inscripciones_ejes`, `vw_inscripciones_aspirantes`, `vw_examenes_asignados`, `vw_reactivo_asignaciones_evaluador`, `vw_cat_tipos_contingencia`, `vw_reprogramacion_evidencias`, `vw_historial_reprogramaciones`, `vw_catalogo_carreras_orientacion`.
   * Extender `@custom-variant dark` en `app.css` a `[data-theme="dark"]`, calibrar contrastes contra `#1e293b`, nunca emitir `.hidden !important` ni tocar `:root` claro ni `.login-*`, y eliminar `<th>Contraseña</th>` en `dashboard/evaluador.blade.php:65`.
7. **Matriz Disjunta de Propiedad de Archivos en Ola 2 (`/swarm` — P0-9):**
   * **`personal-evaluadores`:** `RbacAutorizacionService.php`, `PersonalPlantelService.php`, `DistribuidorReactivosEvaluadoresService.php`, `BancoReactivosController.php`, `RbacGestionController.php`, `seccion_docentes_plantel.blade.php`, `seccion_banco_reactivos.blade.php`, `seccion_rubricas_dictamenes.blade.php`, `docentes-plantel.js`, `banco-reactivos.js`, `rubricas-dictamenes.js`.
   * **`demo-examenes-auto`:** `AsignadorExamenService.php`, `GeneradorExamenesMasivoService.php`, `ExamenCronometradoService.php`, `ResultadosInstitucionalesService.php`, `FasesYDictamenesController.php`, `AdminController.php`, `BloquearEscrituraSandboxMiddleware.php`, `dashboard-sidebar.blade.php`, `seccion_dashboard.blade.php`, `seccion_fases_convocatoria.blade.php`, `seccion_aplicacion_fase1.blade.php`, `inicio.blade.php`, `dashboard-inicio.js`, `simulacros.js`, `convocatorias.js`, `sala-examen-dashboard.js`.
   * **`contingencias-flujo`:** `config/filesystems.php`, `OrientadorYContingenciasController.php`, `SaneamientoCuentasDemoService.php`, `seccion_reprogramaciones_y_ventanas.blade.php`, `reprogramaciones.js`.
   * **`modales-darkmode`:** `tokens.css`, `app.css`, `theme-default.css`, `user-dropdown-menu.blade.php`, `seccion_usuarios_gestion.blade.php`, `seccion_tipos_usuario.blade.php`, `seccion_plantillas_documentos.blade.php`, `seccion_alumnos.blade.php`, `seccion_directorio_ems.blade.php`, `seccion_mision_instinto.blade.php`, `seccion_firmas_oficiales.blade.php`, `dashboard/evaluador.blade.php`, `perfil_institucional/formulario.blade.php`, `seccion_departamentos_itnn.blade.php`, `usuarios-gestion.js`, `directorio-ems.js`, `coordinadores.js`, `perfil-institucional.js`, `evaluador.js`.
   * **`vocacional-fortalezas`:** `PerfilPsicometricoIntegralService.php`, `MisionInstintoController.php`, `perfil-talento-integral-alumno.blade.php`, `seccion_orientador.blade.php`, `mapa-fortalezas-vocacional.js`, `orientador-vocacional.js`.
   * **Ola 3 (Integrador):** `api/routes/web.php`, `PreferenciaUsuarioController.php`, `layouts/dashboard.blade.php`, `retoiguana:publicar-tema`, `npm.cmd run build`, `optimize:clear`.

--------------------------------------------------------------------------------

*Drafted with EGM*
