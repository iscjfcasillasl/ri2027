# Análisis de brechas — Planteles participantes por convocatoria, directores, docentes y coordinador

- **Tarea**: `task-8` (A1) · **Agente**: `analista-planteles` · **Fecha**: 2026-10-22
- **Alcance**: análisis **READ-ONLY** de `reto_iguanas` (MariaDB 10.4.32) y de la app Laravel 12.70 / Filament 5.10.2. No se ejecutaron migraciones, seeders ni escrituras.
- **Fuera de alcance**: ajuste de texto del sidebar (lo realiza el Lead); cualquier cambio de código.
- **Numeración de líneas**: rutas relativas a `C:\xampp\htdocs\retoiguana`.

## 1. Esquema real

### 1.1 Tablas núcleo (PK naturales y FKs verificadas con `information_schema`)

| Tabla | PK | FKs | Filas | Observación |
|---|---|---|---|---|
| `planteles_medio_superior` | `clave_plantel` (varchar 30) | `codigo_subsistema`→`cat_subsistemas.cve_subsistema`; `id_asentamiento`→`asentamientos` | 13,643 | Sin dirección/teléfono/logo; sólo `codigo_postal`, `id_asentamiento`, `localidad`, `activo`, `participa_evento`, `tipo_sostenimiento`, `deleted_at` |
| `planteles_configuracion` | `clave_plantel` (FK a plantel) | `curp_director_actual`→`personas.curp`; `curp_enlace_academico`→`personas.curp` | **2** | Aquí viven `calle_y_numero`, `telefono_principal` char(10), `telefono_secundario`, `telefono_contacto` varchar(20), `correo_contacto`, `sitio_web`, `ruta_logotipo`, `ruta_logo_institucional`, `ruta_fachada`, `ruta_portada_itnn` |
| `directores` | `curp` | `curp`→`personas.curp` | 3 | Sólo `telefono_oficina`, `correo_institucional` (sin UNIQUE) |
| `historial_directores_plantel` | (`curp`,`clave_plantel`,`fecha_inicio`) | `curp`→`directores.curp`; `clave_plantel`→plantel; `codigo_estado`→`cat_estados_historial` | 3 | Periodos de mandato (`fecha_inicio`, `fecha_fin` nullable, `oficio_designacion`). **Sin restricción de un solo ACT por plantel** |
| `docentes` | `curp` | `curp`→`personas`; `clave_plantel_adscripcion`→plantel | 5 | Sólo `cedula_profesional` y `especialidad` (texto libre). **No existe vínculo docente↔materia** |
| `historial_docentes_plantel` | (`curp`,`clave_plantel`,`fecha_inicio`) | igual patrón que directores | 4 | 4 filas del mismo docente/plantel (ACT, `fecha_fin` NULL) → duplicados vigentes |
| `cuentas_acceso` | `curp` | `curp`→`personas`; `codigo_rol`→`cat_roles` | 14 | `correo_acceso` **UNIQUE**, `google_id` UNIQUE, `contrasena_hash`, `activo`, `cuenta_confirmada`, `token_activacion`; columna virtual `email` |
| `cat_roles` | `codigo_rol` | — | 12 | Existen `DIR_EMS`, `COORD`, `DIR_PLANT`, `ALUM`, `DOC_EVAL`; **0 cuentas COORD y 0 DIR_EMS** (sólo ADM 2, ALUM 6, DIR_PLANT 2, DOC_EVAL 1, DPTO_* 4) |
| `convocatorias` | `codigo_convocatoria` (varchar 20) | — | 4 | `anio`, `periodo` varchar(50), `fecha_inicio_inscripcion`, `fecha_cierre_inscripcion`, `fecha_evento`, `activo`. `CONV-2026` y `CRI2026` tienen `nombre`/`periodo` NULL |
| `inscripciones` | `folio_inscripcion` (varchar 25) | `curp_alumno`→`alumnos`; `clave_plantel`→plantel; `codigo_convocatoria`→`convocatorias`; `codigo_estado`→`cat_estados_inscripcion` | 16 | UNIQUE (`codigo_convocatoria`,`curp_alumno`) |
| `inscripciones_ejes` | (`folio_inscripcion`,`codigo_eje`) | `codigo_eje`→`cat_ejes_conocimiento`; `curp_docente_asesor`→`docentes` | — | Un asesor por eje; **no hay asignación docente↔materias por convocatoria** |
| `alumnos` | `curp` | `curp`→`personas` | 16 | `numero_control_ems` varchar(50) NULL **nunca se escribe**; `semestre`, `promedio_general` |
| `historial_alumnos_plantel` | (`curp`,`clave_plantel`,`fecha_inicio`) | `curp`→`alumnos`; `clave_plantel`→plantel; `codigo_estado`→`cat_estados_historial` | — | `fecha_fin`, `motivo_traslado`; **sin `numero_control_ems`** |
| `cat_ejes_conocimiento` | `codigo_eje` | — | 6 | Duplicidad `MAT` vs `MATEMATICAS`; `asignaturas` usa ambas |
| `asignaturas` | `codigo_asignatura` | `codigo_eje`→`cat_ejes_conocimiento` | 11 | Catálogo de **materias** con `codigo_eje` y `ponderacion_defecto` (base para docente↔materia) |
| `cat_subsistemas` | `cve_subsistema` | — | 43 | Duplicados/alias: `CECYT`/`CECYTE`/`CECYTEN`, `COBACH`/`COBAEN`; `plantel.codigo_subsistema` apunta a `cve_subsistema` (join 13,643 OK) |
| `reactivos` | `clave_reactivo` | `codigo_asignatura`, `curp_autor`→`docentes`, `clave_plantel_autor`→plantel, `codigo_subsistema_autor`, `codigo_tipo_pregunta`, `codigo_estado` | 22 | Base de la regla de exclusión por plantel y segmentación por subsistema |
| `cat_estados_historial` | `codigo_estado` | — | 4 | `ACT`, `BAJA`, `EGRE`, `TRAS` — **`HIST` no existe** |

### 1.2 Vistas y rutinas relevantes
- `vw_alumnos_coordinador_plantel`: une `inscripciones`+`alumnos`+`personas`+`planteles_medio_superior`+`convocatorias` y expone `folio`, CURP, nombre, plantel, convocatoria, estado, semestre, promedio y `ejes_inscritos`. **No expone `numero_control_ems` ni `fecha_fin` del historial**.
- `vw_planteles_configuracion_detalle`, `vw_planteles_medio_superior_detalle`, `vista_ranking_planteles`, `vw_preregistros_detalle`, `vw_resultados_oficiales_evento`.
- 31 rutinas; críticas: `sp_validar_inscripcion_alumno` (**rota**, ver 2.4), `sp_guardar_configuracion_plantel` (upsert de `planteles_configuracion` + sync de plantel), `sp_actualizar_plantel_medio_superior`, `sp_registrar_participante_reto`, `fn_generar_folio_compacto`, `fn_validar_curp`.
- 7 triggers (`trg_planteles_medio_superior_au_auditoria`, normalización de CURP, etc.). **Ningún trigger ni índice protege la regla de director único.**

### 1.3 Hallazgos de integridad de datos (verificados con SELECTs)
1. `planteles_medio_superior.participa_evento = 1` en **13,643/13,643** filas (global, no por convocatoria). La migración `2026_01_01_000029_...php:56-61` lo dejó en 1 por defecto.
2. `18DIT0001A` tiene **dos directores ACT simultáneos** (`DIRE010101HNNEEE01` y `DIRP010101HNNTST01`, ambos `fecha_inicio=2026-01-01`, `fecha_fin=NULL`): la regla “un director activo por plantel” ya está violada en datos.
3. Sólo **2 de 13,643** planteles tienen `planteles_configuracion`; 1 con `curp_director_actual`; 1 con logo/calle/teléfono.
4. `historial_docentes_plantel`: 4 filas ACT para `DOCE800101MNNRXX01`/`18ETC0010X` (misma persona, 4 `fecha_inicio`), todas `fecha_fin=NULL`.
5. Catálogos con alias duplicados y ejes duplicados (`MAT`/`MATEMATICAS`) contaminan validaciones y reportes.

## 2. UI y lógica existente

### 2.1 Panel Admin (Filament)
- `api/app/Filament/Admin/Resources/PlantelConfiguracionResource.php`: modelo `PlantelMedioSuperior` (`:36`), lista planteles `activo=1` (`:52-57`), formulario con identidad/ubicación (`:93-115`) — **no incluye `calle_y_numero`, `telefono_contacto` ni correo de contacto del plantel**; sección director con `Select` sobre `personas` (`:133-142`); `FileUpload ruta_logotipo` a disco `public`/`planteles/logos` (`:153-164`); teléfonos `:194-200`. Relación `DirectoresPeriodosRelationManager` (`:334-339`); sólo rutas `index`/`edit` (`:341-347`).
- `.../RelationManagers/DirectoresPeriodosRelationManager.php`: formulario con `es_nuevo_director` (`:39-43`), alta de `personas` + `directores` (`:179-199`), cierre de ACT previos del mismo plantel (`:202-212`), creación del periodo (`:215-222`). **Bugs**: (a) escribe `codigo_estado='HIST'` (`:205`) que viola FK a `cat_estados_historial` (sólo ACT/BAJA/EGRE/TRAS) → error 1452; (b) cierra periodos **sin `fecha_fin`**; (c) **no crea `cuentas_acceso`** del director; (d) **no valida que el director no esté activo en otro plantel**; (e) estados hardcodeados (`:100-107`) en lugar del catálogo.
- `EvaluadorPlantelResource.php`: CRUD de `Docente` (`:27`), especialidad como texto libre (`:90-91`), sin materias/ejes. `CreateEvaluadorPlantel.php:24-87` crea `personas`+`docentes`+`historial_docentes_plantel`+`cuentas_acceso` (rol `DOC_EVAL`, hash aleatorio, enlace de activación): **es el único patrón existente de creación de usuario para un actor educativo**.
- `ConvocatoriaResource.php`: sin ninguna relación con planteles (grep sin coincidencias).

### 2.2 Panel Director (Filament)
- `api/app/Filament/Director/Resources/InscripcionDirectorResource.php`: scoping por `$user->clave_plantel_asignada` (`:37-50`); acciones `validar` (pone `CONF` + folio de evento, `:151-167`), `asignar_examen` (`:169-192`), `observar` (`:194-206`), validación masiva (`:209-215`). **No asigna número de control**, **no filtra por convocatoria**, formulario muerto con estados inexistentes (`'CANC'` en `:65-74` vs catálogo `IC`).
- Único recurso del panel; no hay CRUD de docentes ni de plantel.

### 2.3 Dashboard SPA (Blade + Livewire, fuera de Filament)
- `dashboard/modulos/seccion_directorio_ems.blade.php`: padrón de 13,643 con filtros, conmutador de participación global (`:766`, `:823-855`) y **modal de edición** que sí captura calle y número, teléfono, correo, sitio web, CURP/nombre del director, logo y participación (`:880-905`). Renderiza el logo como `baseUrlEms/${p.logo_plantel}` (`:698`, `:891`) aunque los archivos se guardan en `storage/app/public/planteles/...` o en `public/images/planteles/...` → **ruta de logo inconsistente**.
- `dashboard/modulos/seccion_docentes_plantel.blade.php`: listado **sólo lectura** de docentes/evaluadores; no hay alta ni materias.
- `dashboard/modulos/seccion_alumnos.blade.php`: tabla con botones “Validar/Observar” que llaman a `/institucional/alumnos/validar` (`:172-232`); sin campo de número de control.
- `dashboard/modulos/seccion_tipos_usuario.blade.php`: matriz RBAC informativa; incluye `simularRol` con `COORD`/`DIR_EMS` pero **no existen cuentas de esos roles**.
- `PreferenciaUsuarioController::cargarModulo` (`:163-215`) sirve los módulos `directorio-ems`, `docentes-plantel`, `coordinadores`, `estudiantes` con datos de `ResultadosInstitucionalesService` (sólo lectura).

### 2.4 Controladores, servicios y SP
- `PlantelesEmsController.php`: `index`/`datos`/`obtener` (lectura del padrón con join a `cat_subsistemas` por `codigo_subsistema`, `:52-137`); `conmutarParticipacion` (`:240-271`) alterna **el flag global**; `guardar` (`:273-409`) valida y persiste `calle_y_numero`, `telefono_contacto`, `correo_contacto`, `sitio_web`, logo (`public/images/planteles`), `curp_director_actual` y `nombre_director_manual`, e incluso **inserta una `personas` sintética** si la CURP no existe (`:341-374`) — pero **no crea `directores`, ni `cuentas_acceso`, ni periodo histórico, ni valida director activo en otro plantel**.
- `ResultadosInstitucionalesController::validarInscripcionAlumno` (`:237-249`): `CALL sp_validar_inscripcion_alumno(...)`.
- `sp_validar_inscripcion_alumno` (definición vigente y migración `2026_01_01_000037_...php:83-166`): consulta `historial_docentes_plantel.curp_docente` y `planteles_configuracion.curp_director`, **columnas inexistentes** (las reales son `curp` y `curp_director_actual`) → todo `CALL` de un rol no-ADM falla con 1054/500. No asigna número de control ni valida pertenencia del alumno más allá del plantel.
- `User.php`: `canAccessPanel` permite `COORD` en ambos paneles (`:135-145`); `getClavePlantelAsignadaAttribute` (`:148-190`) resuelve plantel por historial de directores, `planteles_configuracion`, `docentes`, `inscripciones` y fallback ITNN — heurística sin tabla de coordinadores y con `first()` no determinista.
- `RegistroAspirante.php`: valida plantel contra el flag global (`:180-195`), valida ejes contra `ejes_conocimiento` (`:198`) mientras persiste contra `cat_ejes_conocimiento`; crea persona+alumno+historial+inscripción+ejes+cuenta `ALUM` (`:678-810`); **no escribe `numero_control_ems`**.

### 2.5 Qué ya funciona / qué falta (resumen)
- **Funciona**: padrón EMS con búsqueda/filtros; conmutador de participación (global); edición de contacto/logo/CURP-director vía dashboard; registro de periodo directivo en Admin; alta de docente-evaluador con cuenta y activación; scoping por plantel del panel Director; regla de exclusión por plantel en asignación de examen.
- **Falta**: inscripción por convocatoria (pivote), captura de calle/teléfono/logo dentro del flujo de inscripción, creación de usuario del director, regla e histórico correcto de director único, alta de docentes por materia/categoría, perfil coordinador con validación de pertenencia y número de control, y catálogo de categorías por convocatoria.

## 3. Matriz de brechas

| # | Requerimiento | Estado hoy | Evidencia (archivo:línea / tabla:columna) | Brecha |
|---|---|---|---|---|
| a | Inscripción de planteles **por convocatoria** | **No existe**: sólo un flag global | `planteles_medio_superior.participa_evento`; `PlantelesEmsController.php:240-271`; migración `...000029:34-62`; no hay tabla/pivote con `codigo_convocatoria` | Crear `convocatoria_planteles_participantes` (PK compuesta) y sustituir el toggle global por estado por convocatoria |
| b | Completar calle/número, teléfono, logo al inscribir | **Parcial**: columnas existen, UI del flujo no | `planteles_configuracion.calle_y_numero`, `telefono_principal`, `ruta_logotipo`; form Filament sin calle (`PlantelConfiguracionResource.php:93-115`); modal dashboard sí (`seccion_directorio_ems.blade.php:880-905`); logo con 2 rutas y sin prefijo `storage/` (`:698`,`:891`) | Incluir estos campos en el alta por convocatoria; unificar disco/ruta de logo; backfill de 13,641 configuraciones faltantes |
| c | Correo/usuario del director y alta automática | **Parcial/roto** | `DirectoresPeriodosRelationManager.php:179-222` crea persona+director, **no cuenta**; `PlantelesEmsController.php:341-374` inserta persona sintética, no `directores`/cuenta; `cuentas_acceso.correo_acceso` UNIQUE; `cat_roles` tiene `DIR_EMS` pero 0 cuentas | Servicio transaccional: persona+director+cuenta `DIR_EMS`+token de activación, validando correo único |
| d | Un director activo en un solo plantel + periodos históricos | **Roto**: no hay restricción y ya hay violación en datos | `historial_directores_plantel` PK sin unicidad de vigencia; 2 ACT en `18DIT0001A`; `DirectoresPeriodosRelationManager.php:202-205` escribe `HIST` inválido y deja `fecha_fin` NULL; `planteles_configuracion.curp_director_actual` duplicado de estado | Índice único sobre columna generada + validación de servicio; catálogo de estado `CONC`; limpieza de datos |
| e | Docentes por materia/categoría, crear si no existe | **Falta** el vínculo | `docentes.especialidad` texto libre; `asignaturas.codigo_eje`; `EvaluadorPlantelResource.php:90-91`; `CreateEvaluadorPlantel.php:42-49`; sin tabla docente↔materia ni categorías por convocatoria | `convocatoria_docentes_plantel`, `docente_materias`, `convocatoria_ejes`; alta desde perfil de director |
| f | Perfil coordinador: pertenencia + número de control | **Parcial/roto** | Rol `COORD` sin cuentas ni tabla de asignación; `sp_validar_inscripcion_alumno` con columnas inexistentes (`curp_docente`, `curp_director`); `vw_alumnos_coordinador_plantel` sin `numero_control_ems`; `alumnos.numero_control_ems` nunca escrito; `InscripcionDirectorResource.php:151-167` valida sin pedir número | Tabla `plantel_coordinadores`; corregir/reemplazar SP; acción “asignar número de control” con auditoría |

## 4. Propuesta de modelo de datos (español, sin autoincrementales, sin ENUM, sin JSON relacional)

### 4.1 Tablas nuevas (DDL resumido)
```sql
-- Catálogo de estado de participación del plantel en una convocatoria
CREATE TABLE cat_estados_participacion_plantel (
  codigo_estado varchar(15) NOT NULL, nombre varchar(60) NOT NULL,
  descripcion varchar(255) NULL, activo tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (codigo_estado)                      -- PROP, CONF, RECH, BAJA
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Pivote central: el plantel se inscribe a UNA convocatoria (no flag global)
CREATE TABLE convocatoria_planteles_participantes (
  codigo_convocatoria varchar(20) NOT NULL,
  clave_plantel       varchar(30) NOT NULL,
  codigo_estado       varchar(15) NOT NULL,
  curp_director_responsable char(18) NULL,          -- snapshot del titular al inscribir
  fecha_registro      timestamp NOT NULL DEFAULT current_timestamp,
  fecha_validacion    datetime NULL,
  curp_valido_por     char(18) NULL,
  observaciones       varchar(500) NULL,
  PRIMARY KEY (codigo_convocatoria, clave_plantel),
  CONSTRAINT fk_cpp_conv     FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias(codigo_convocatoria),
  CONSTRAINT fk_cpp_plantel  FOREIGN KEY (clave_plantel) REFERENCES planteles_medio_superior(clave_plantel),
  CONSTRAINT fk_cpp_estado   FOREIGN KEY (codigo_estado) REFERENCES cat_estados_participacion_plantel(codigo_estado),
  CONSTRAINT fk_cpp_director FOREIGN KEY (curp_director_responsable) REFERENCES directores(curp),
  CONSTRAINT fk_cpp_usuario  FOREIGN KEY (curp_valido_por) REFERENCES cuentas_acceso(curp)
) ENGINE=InnoDB;

-- Categorías (ejes) convocadas por edición
CREATE TABLE convocatoria_ejes (
  codigo_convocatoria varchar(20) NOT NULL, codigo_eje varchar(20) NOT NULL,
  ponderacion decimal(5,2) NULL, minimo_reactivos smallint NULL, activo tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (codigo_convocatoria, codigo_eje),
  CONSTRAINT fk_ce_conv FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias(codigo_convocatoria),
  CONSTRAINT fk_ce_eje  FOREIGN KEY (codigo_eje) REFERENCES cat_ejes_conocimiento(codigo_eje)
) ENGINE=InnoDB;

-- Docentes adscritos a la convocatoria y sus materias (materia→eje vía asignaturas.codigo_eje)
CREATE TABLE convocatoria_docentes_plantel (
  codigo_convocatoria varchar(20) NOT NULL, curp_docente char(18) NOT NULL,
  clave_plantel varchar(30) NOT NULL, codigo_estado varchar(10) NOT NULL,
  fecha_registro date NOT NULL,
  PRIMARY KEY (codigo_convocatoria, curp_docente),
  CONSTRAINT fk_cdp_conv FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias(codigo_convocatoria),
  CONSTRAINT fk_cdp_doc  FOREIGN KEY (curp_docente) REFERENCES docentes(curp),
  CONSTRAINT fk_cdp_pl   FOREIGN KEY (clave_plantel) REFERENCES planteles_medio_superior(clave_plantel),
  CONSTRAINT fk_cdp_est  FOREIGN KEY (codigo_estado) REFERENCES cat_estados_historial(codigo_estado)
) ENGINE=InnoDB;

CREATE TABLE docente_materias (
  codigo_convocatoria varchar(20) NOT NULL, curp_docente char(18) NOT NULL,
  codigo_asignatura varchar(20) NOT NULL, fecha_registro date NOT NULL,
  PRIMARY KEY (codigo_convocatoria, curp_docente, codigo_asignatura),
  CONSTRAINT fk_dm_cdp FOREIGN KEY (codigo_convocatoria, curp_docente)
    REFERENCES convocatoria_docentes_plantel(codigo_convocatoria, curp_docente),
  CONSTRAINT fk_dm_asig FOREIGN KEY (codigo_asignatura) REFERENCES asignaturas(codigo_asignatura)
) ENGINE=InnoDB;

-- Coordinador(es) del plantel EMS con periodos
CREATE TABLE plantel_coordinadores (
  clave_plantel varchar(30) NOT NULL, curp_coordinador char(18) NOT NULL, fecha_inicio date NOT NULL,
  fecha_fin date NULL, codigo_estado varchar(10) NOT NULL, oficio_designacion varchar(100) NULL,
  vigente char(1) AS (IF(codigo_estado = 'ACT', 'S', NULL)) PERSISTENT,
  PRIMARY KEY (clave_plantel, curp_coordinador, fecha_inicio),
  UNIQUE KEY uk_pc_coord_vigente (curp_coordinador, vigente),   -- una persona, un plantel vigente
  CONSTRAINT fk_pc_pl   FOREIGN KEY (clave_plantel) REFERENCES planteles_medio_superior(clave_plantel),
  CONSTRAINT fk_pc_pers FOREIGN KEY (curp_coordinador) REFERENCES personas(curp),
  CONSTRAINT fk_pc_est  FOREIGN KEY (codigo_estado) REFERENCES cat_estados_historial(codigo_estado)
) ENGINE=InnoDB;
```

### 4.2 Ajustes a tablas existentes
```sql
-- 1) Regla "un solo director ACT por plantel" y "un director ACT en un solo plantel" (MariaDB 10.4 no tiene índices parciales)
ALTER TABLE historial_directores_plantel
  ADD COLUMN vigente char(1) AS (IF(codigo_estado = 'ACT', 'S', NULL)) PERSISTENT,
  ADD UNIQUE KEY uk_hdp_plantel_vigente (clave_plantel, vigente),
  ADD UNIQUE KEY uk_hdp_director_vigente (curp, vigente);
-- En MariaDB un UNIQUE admite múltiples NULL ⇒ histórico ilimitado, pero exactamente un 'S' por plantel y por director.
-- Alternativa/complemento: triggers BEFORE INSERT/UPDATE con SIGNAL SQLSTATE '45000' y mensaje de negocio;
-- la validación de servicio (transacción + SELECT ... FOR UPDATE) da el mensaje amigable y el índice es la garantía final.

-- 2) Catálogo: agregar estado de cierre de mandato (deja de usarse 'HIST')
INSERT INTO cat_estados_historial (codigo_estado, nombre) VALUES ('CONC', 'Mandato Concluido / Periodo Cerrado');

-- 3) Número de control emitido por el plantel, con historial y auditoría
ALTER TABLE historial_alumnos_plantel
  ADD COLUMN numero_control_ems varchar(50) NULL,
  ADD COLUMN curp_asigno_numero char(18) NULL,
  ADD COLUMN fecha_asignacion_numero datetime NULL,
  ADD UNIQUE KEY uk_hap_plantel_numero (clave_plantel, numero_control_ems),
  ADD CONSTRAINT fk_hap_asigno FOREIGN KEY (curp_asigno_numero) REFERENCES personas(curp);
-- alumnos.numero_control_ems se conserva como valor vigente (caché), escrito por el mismo servicio.

-- 4) Documento/observación de completitud de datos del plantel (opcional)
ALTER TABLE planteles_configuracion
  ADD COLUMN fecha_verificacion_datos datetime NULL,
  ADD COLUMN curp_verifico_datos char(18) NULL;   -- FK lógica a personas/cuentas_acceso
```

### 4.3 Reglas de integridad
1. **Inscripción**: (`codigo_convocatoria`,`clave_plantel`) única; el retiro es lógico (`codigo_estado='BAJA'`), nunca DELETE.
2. **Director**: transacción única que (i) cierra periodo previo (`fecha_fin = current_date`, `codigo_estado='CONC'`), (ii) inserta nuevo periodo ACT, (iii) actualiza `planteles_configuracion.curp_director_actual` como caché, (iv) crea cuenta `DIR_EMS` si no existe. Los índices de 4.2 son la garantía; el servicio captura la excepción de unicidad y la traduce a “La persona ya está activa en otro plantel (CCT …)”.
3. **Docentes**: `docentes.curp` única (ya); `docente_materias` exige que la materia pertenezca a un eje de `convocatoria_ejes` de esa convocatoria; `especialidad` pasa a derivarse de materias (campo legacy sólo lectura).
4. **Coordinador**: sólo puede validar/observar/asignar número a inscripciones cuyo `clave_plantel` coincida con su periodo vigente; `COORD` sin periodo vigente no accede.
5. **Identidad**: `personas.curp` es la identidad; no se duplica docente/director/coordinador (se agrega el perfil que falte).
6. **Catálogos**: estados por catálogo (nunca ENUM ni strings libres en UI); `HIST` se elimina del formulario.

### 4.4 Limpieza de datos previa (migración de saneamiento, sin borrar historial)
- `18DIT0001A`: conservar un director ACT y cerrar el otro (`CONC`, `fecha_fin`), notificando la decisión funcional.
- `historial_docentes_plantel`: cerrar duplicados vigentes (`fecha_fin` = día anterior al siguiente `fecha_inicio`).
- Backfill de `planteles_configuracion` bajo demanda (no crear 13,641 filas vacías: crear al inscribir).
- Normalizar `convocatorias` incompletas (`CONV-2026`, `CRI2026`) y alias de `cat_subsistemas`/`cat_ejes_conocimiento` en fase separada.

## 5. Flujo UI propuesto

### 5.1 Admin (Filament)
1. **ConvocatoriaResource → RelationManager `PlantelesParticipantesRelationManager`**: tabla CCT, plantel, subsistema, municipio, estado de participación, director vigente, semáforo de completitud (calle/teléfono/correo/logo); acciones `Inscribir` (buscador remoto de CCT sobre 13,643), `Validar`, `Dar de baja`, `Exportar`. `Create` abre wizard de 2 pasos: (1) plantel (CCT, subsistema, ubicación postal); (2) completar dirección/teléfono/correo/logo y director.
2. **PlantelConfiguracionResource**: agregar `calle_y_numero`, `telefono_contacto`, `correo_contacto` en la sección de contacto; sustituir el `Select` de `curp_director_actual` por la acción **“Designar / crear director”** (modal: buscar persona por CURP; si no existe, alta de persona+director+cuenta `DIR_EMS` con enlace de activación; fechas de periodo; cierre del anterior; validación de exclusividad). Sección de solo lectura “Participación en convocatorias” con badge por edición.
3. **Lista de planteles**: filtro por convocatoria y por estado de participación (deja de usarse `participa_evento`).

### 5.2 Panel Director
1. `MiPlantelResource` (edit, scoped): completar calle/número, teléfono, correo, logo del plantel; visible sólo si su periodo está vigente.
2. `DocentesPlantelResource` (list/create, scoped): alta de docente (CURP; si no existe, crea persona+docente+cuenta `DOC_EVAL` con activación, reutilizando el patrón de `CreateEvaluadorPlantel`), selección múltiple de **materias** filtradas por los ejes de la convocatoria activa; guarda `convocatoria_docentes_plantel` + `docente_materias`.
3. `InscripcionDirectorResource`: filtro por convocatoria; acción de designación del asesor por eje (`inscripciones_ejes.curp_docente_asesor`) restringida a sus docentes.

### 5.3 Coordinador (plantel EMS)
1. Nuevo `CoordinadorPanelProvider` (path `/coordinador`) o reutilización del panel `director` con rol `COORD` y navegación condicionada.
2. `ValidacionAspirantesResource` (list sobre `ReadOnlyViewModel` de `vw_alumnos_coordinador_plantel`, scoped por `plantel_coordinadores` vigente): filtros convocatoria/estado; acciones **Validar identidad** (`CONF`), **Observar** (`OB`), **Asignar número de control** (modal con `numero_control_ems`, escribe historial + `alumnos` + auditoría).
3. Sustituir `sp_validar_inscripcion_alumno` por `ValidarInscripcionCoordinadorService` (transacción; corrige columnas inexistentes) o corregir el SP (`historial_docentes_plantel.curp`, `planteles_configuracion.curp_director_actual`) y añadir la asignación de número.

### 5.4 Dashboard SPA y registro
- `seccion_directorio_ems`: selector de convocatoria; toggle por convocatoria (POST a `/convocatorias/{codigo}/planteles/{clave}/participacion`); métricas por edición; logo con URL correcta (`Storage::url`).
- `seccion_alumnos`: mostrar número de control y estatus de coordinador; botón de validación vía servicio.
- `RegistroAspirante`: validar contra el pivote de la convocatoria activa (no contra el flag global) y corregir la validación de ejes a `cat_ejes_conocimiento`.

## 6. Plan de pruebas y riesgos

### 6.1 Pruebas (suite actual PHPUnit 11.5; Pest no instalado — `AGENTS.md` §2)
1. `InscripcionPlantelConvocatoriaTest`: inscribir plantel crea fila en `convocatoria_planteles_participantes`; mismo plantel en 2 convocatorias coexiste; duplicado en la misma convocatoria falla (PK).
2. `DatosPlantelCompletosTest`: alta con calle/número/teléfono/logo persiste en `planteles_configuracion` y `Storage::url()` resuelve.
3. `CreacionUsuarioDirectorTest`: CURP inexistente crea `personas`+`directores`+`cuentas_acceso` (`DIR_EMS`, hash Bcrypt, `cuenta_confirmada=0`, token de activación); correo duplicado → error controlado (no excepción SQL).
4. `DirectorUnicoActivoTest`: designar director B en plantel 2 cuando A está ACT en plantel 1 → excepción de negocio; asignar B al mismo plantel 1 → cierra periodo A con `fecha_fin` y `CONC`; inserción directa de dos ACT viola el índice único.
5. `PeriodosDirectivosTest`: varios periodos históricos por plantel; el activo es exactamente uno; `curp_director_actual` sincronizado.
6. `DocentesMateriasTest`: alta de docente nuevo y existente (sin duplicar por CURP); materias sólo de ejes convocados; `reactivos.clave_plantel_autor` y autoría correcta.
7. `CoordinadorValidacionTest`: coordinador vigente valida alumno de su plantel (`CONF`), alumno de otro plantel recibe 403 ABAC; coordinador sin periodo vigente 403.
8. `NumeroControlTest`: asignación guarda `historial_alumnos_plantel.numero_control_ems`, refleja en `alumnos` y en la vista; número duplicado en el mismo plantel falla; auditoría en `bitacora_auditoria_sistema`.
9. `RegistroAspiranteConvocatoriaTest`: plantel no inscrito en la convocatoria activa es rechazado; ejes validados contra `cat_ejes_conocimiento`.
10. Regresión: `GestionPlantelesDirectoresReconocimientosTest`, `DirectorPanelFilamentTest`, `PlantelesEmsYValidacionesSeguridadTest`, `FlujoMfaHistorialValidacionTest` y suite completa en verde; migraciones idempotentes (`hasColumn`).

### 6.2 Riesgos
| Riesgo | Impacto | Mitigación |
|---|---|---|
| Datos sucios (2 ACT, 4 docentes ACT, catálogos duplicados) | La migración de índices falla | Migración de saneamiento y validación previa (`SELECT … HAVING COUNT(*)>1`) antes de crear índices |
| MariaDB 10.4 sin índices parciales | Regla no garantizable por DDL simple | Columna generada + UNIQUE (NULLs múltiples) + validación de servicio; probar en 10.4 antes de desplegar |
| Búsqueda de CCT sobre 13,643 filas | Lentitud en Filament | `searchable()` con `getSearchResultsUsing` (LIMIT 20) e índices `(nombre)`, `(codigo_postal)`, `(municipio)` |
| `planteles_configuracion` casi vacía | Datos incompletos al inscribir | Crear/actualizar configuración en el mismo servicio de inscripción |
| `getClavePlantelAsignada` heurístico | Scoping erróneo de director/coordinador | Reemplazar por `plantel_coordinadores` / periodo vigente y `lockForUpdate` |
| SP roto en producción | 500 al validar | Reemplazo por servicio y prueba de `CALL` con datos reales |
| Doble fuente de director (`historial` vs `curp_director_actual`) | Inconsistencia | `curp_director_actual` sólo caché escrita por el servicio; UI no editable |
| Rutas de logo inconsistentes (`storage/` vs `public/images/`) | Imágenes rotas | Unificar disco `public` + `Storage::url` y migrar rutas legacy |
| Concurrencia en designación de director | Dos ACT simultáneos | Transacción + UNIQUE + captura de excepción |
| Alcance: módulo InnovaTec | Desvío | No tocar `innovatec`, `proyectos`, `evaluacion-proyectos` |

### 6.3 Fases recomendadas
- **F1 (datos)**: catálogos (`cat_estados_participacion_plantel`, `CONC`), tablas nuevas, columna `vigente`, saneamiento, pruebas 1–6.
- **F2 (Admin)**: RelationManager del pivote + wizard de inscripción/completitud + acción de director con usuario.
- **F3 (Director)**: `MiPlantelResource` + `DocentesPlantelResource` + filtro por convocatoria.
- **F4 (Coordinador)**: panel/recurso, servicio de validación, número de control, corrección de vista y `RegistroAspirante`.
- **F5 (cierre)**: dashboard SPA por convocatoria, unificación de logo, suite completa y bitácora.

## 7. Siguiente paso
Aprobación del Lead sobre F1 (DDL y saneamiento) para que `arquitecto-datos`/`backend-laravel` materialicen las migraciones y `qa-tester` prepare las pruebas 1–10; el ajuste de texto del sidebar queda a cargo del Lead.
