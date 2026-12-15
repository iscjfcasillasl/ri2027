# Plan de Acción Técnico - Versión 1.0 (PLA-002)

* **Código de Plan**: `PLA-002`
* **Versión de Instrucciones**: `v1.0`
* **Fecha de Emisión**: 2026-10-14
* **Agente Responsable**: `orquestador` (Coordinando a `arquitecto-datos`, `backend-laravel`, `analista-funcional`, `seguridad`, `qa-tester`)
* **Estado**: **Planificado / En Ejecución**

---

## 1. Contexto

### 1.1 Síntesis de Documentos Rectores
1. **`docs/diseño db.pdf`**:
   * Contiene el esquema relacional en español para el certamen, procedimientos almacenados (`sp_generar_examen_aleatorio`, `sp_seleccionar_finalistas`), vistas (`vista_reactivos_criticos`, `vista_ranking_planteles`) y guías de migración y depuración de tablas legacy.
   * La estructura debe converger con las directrices de [retoiguana.txt](file:///c:/xampp/htdocs/ciencias-basicas/docs/retoiguana.txt) y `docs/diseño plataforma.docx`: **cero claves autoincrementales**, **cero tipos ENUM**, y la persona identificada centralmente por `personas.curp` (separando persona de credenciales de acceso y de perfiles de alumno/docente con histórico de afiliación).
2. **`docs/Estrategia Dual _InnovaTec_ y _Reto Iguana.pdf`**:
   * Define las políticas de la olimpiada académica **Reto Iguana**:
     * Modalidad individual basada en mérito académico.
     * **3 Tracks Oficiales hacia Ingenierías ITNN**:
       * *Ciencias Exactas* (Matemáticas, Física, Lógica) $\rightarrow$ Ing. en Tecnologías de la Información y Comunicaciones (TIC).
       * *Económico-Administrativas* (Contabilidad, Economía, Administración) $\rightarrow$ Ing. en Gestión Empresarial (IGE).
       * *Ciencias Naturales y Entorno* (Química, Biología, Ecología) $\rightarrow$ Ing. en Desarrollo Comunitario (IDC).
     * **Fases del Evento**:
       * *Fase 1*: Remota / Asíncrona (aplicada en laboratorios de cómputo de los planteles de origen).
       * *Fase 2*: Presencial (El Desafío Final en laboratorios del campus ITNN con finalistas VIP).
     * **Seguimiento Longitudinal y Beneficios**: Registro longitudinal por CURP para generar la "Boleta de Talento Histórica" y adjudicar "Pases Directos de Excelencia" con exoneración de pago de inscripción.
   * **Instrucción Explícita del Usuario**: Enfocarse de manera exclusiva en Reto Iguana (aislando por completo los componentes de InnovaTec).

---

## 2. Objetivo

Coordinar y ejecutar a través del **Agente Orquestador** la actualización integral de la base de datos y la adopción de las políticas de la Estrategia Dual Reto Iguana, implementando el modelo relacional normalizado con claves naturales, erradicando los campos inseguros del sistema legacy (`plain_password`, `questions_data`), y preparando los servicios de backend para la operación académica.

---

## 3. Metas e Indicadores de Éxito

| Meta | Indicador |
|---|---|
| Esquema relacional estricto | 0 tablas de negocio con `AUTO_INCREMENT` y 0 columnas `ENUM` |
| Modelo centrado en CURP | 100% de personas modeladas bajo `personas.curp` (CHAR 18) |
| Erradicación de inseguridad | 0 referencias a `plain_password` en base de datos y código |
| Eliminación de JSON relacional | 0 exámenes con almacenamiento de preguntas en JSON |
| Exclusión estricta por plantel | 0 reactivos del mismo plantel del alumno en exámenes |
| Segmentación por subsistema | 100% de reactivos filtrados por subsistema |
| Mapeo de Tracks a Ingenierías | 100% de ejes de conocimiento vinculados a su carrera destino ITNN |
| Registro y Bitácora | 100% de acciones registradas en `planes/bitacora.md` |

---

## 4. Alcance

1. **Gobernanza**: Creación del [Agente Orquestador](file:///c:/xampp/htdocs/ciencias-basicas/.agents/skills/orquestador/SKILL.md) como coordinador automático del flujo técnico.
2. **Base de Datos (`arquitecto-datos`)**:
   * DDL consolidado de catálogos institucionales, entidades de identidad (`personas`, `cuentas_acceso`, `alumnos`, `docentes`, `historial_alumnos_plantel`), convocatorias, reactivos, exámenes y métricas.
   * Vistas institucionales (`vista_reactivos_criticos`, `vista_ranking_planteles`).
   * Procedimiento de generación aleatoria con exclusión por plantel.
   * Script de migración de datos desde las tablas legacy de `/api`.
3. **Backend Laravel (`backend-laravel`)**:
   * Modelos Eloquent en español con claves naturales (`$incrementing = false`).
   * Servicio de generación de exámenes con exclusión de reactivos del plantel autor.
   * Limpieza de migraciones y eliminación de `plain_password`.
4. **Analítica y Reglas Académicas (`python-analitica-ia`, `analista-funcional`)**:
   * Integración de fórmulas de reactivos críticos ($\text{Índice de Error} \ge 75\%$).
   * Mapeo de ejes a tracks STEM e ingenierías ITNN.
5. **Calidad y Seguridad (`qa-tester`, `seguridad`)**:
   * Validación de unicidad de CURP, ausencia de contraseñas en texto plano y pruebas automatizadas en Pest.

---

## 5. Fuera de Alcance

* Módulo InnovaTec (proyectos de hardware/software, prototipos, stands, rúbricas de pitch).
* Módulos de cobro o pasarelas de pago.

---

## 6. Reglas Técnicas Aplicables

* **Reglas Maestras Reto Iguana**: Prohibición de autoincrementales, prohibición de ENUMs, prohibición de contraseñas planas, identidad obligatoria por CURP, preservación histórica de afiliación, exclusión estricta por plantel y segmentación por subsistema.
* **Estructura Normativa**: Respuestas obligatorias en 11 secciones.

---

## 7. Entregables

1. **Agente Orquestador**: Documento de habilidad en `.agents/skills/orquestador/SKILL.md` y actualización en `AGENTS.md`.
2. **Script DDL Consolidado**: Archivo SQL en `api/database/sql/01_modelo_retoiguana_ddl.sql` con la definición completa sin autoincrementales.
3. **Script de Migración de Datos Legacy**: Archivo SQL en `api/database/sql/02_migracion_datos_legacy.sql`.
4. **Modelos y Servicios en Laravel**: Modelos Eloquent en español y `GenerarExamenAleatorioService`.
5. **Registro en Bitácora**: Actualización de [planes/bitacora.md](file:///c:/xampp/htdocs/ciencias-basicas/planes/bitacora.md).

---

## 8. Fases de Implementación Orquestadas

### Fase 1: Creación del Agente Orquestador y Registro (Completada)
* [x] Diseñar y registrar la skill del `orquestador` en `.agents/skills/orquestador/SKILL.md`.
* [x] Actualizar `AGENTS.md` con la jerarquía y roles.
* [x] Registrar el plan `PLA-002 v1.0` en `planes/bitacora.md`.

### Fase 2: DDL Consolidado de Base de Datos (`arquitecto-datos`)
* [ ] Integrar `docs/diseño db.pdf` y `docs/diseño plataforma.docx` eliminando `AUTO_INCREMENT` y `ENUM` en favor de claves naturales:
  * **Catálogos**: `subsistemas`, `planteles`, `generos`, `roles`, `estados_historial`, `ejes_conocimiento`, `asignaturas`, `tipos_pregunta`, `estados_reactivo`, `estados_examen`.
  * **Identidades**: `personas` (`curp` CHAR 18 PK), `cuentas_acceso` (`curp` FK/PK, `correo_acceso`, `contrasena_hash`), `alumnos` (`curp` PK, `numero_control_ems`), `docentes` (`curp` PK, `rfc`).
  * **Históricos**: `historial_alumnos_plantel`, `historial_docentes_plantel`.
  * **Operación**: `convocatorias`, `fases_convocatoria`, `reactivos`, `opciones_respuesta`, `examenes`, `examenes_reactivos`, `respuestas_alumnos`, `metricas_reactivos`, `finalistas`.
* [ ] Agregar campos de alineación STEM: `ejes_conocimiento.carrera_itnn_destino` ('ING_TIC', 'ING_GE', 'ING_DC').
* [ ] Crear vistas y procedimientos almacenados (`sp_generar_examen_aleatorio`).

### Fase 3: Limpieza y Migración de Datos Legacy (`seguridad` + `arquitecto-datos`)
* [ ] Respaldar datos actuales de `/api` (categorías, reactivos existentes, opciones).
* [ ] Eliminar de manera irreversible la columna `plain_password` y depurar la migración correspondiente.
* [ ] Ejecutar script de traspaso mapeando `legacy_questions` $\rightarrow$ `reactivos` asignando claves naturales de reactivo (`REA-FIS-001`, etc.).

### Fase 4: Refactorización Backend en Laravel (`backend-laravel`)
* [ ] Implementar modelos Eloquent en `/api/app/Models` con claves no autoincrementales (`$incrementing = false`).
* [ ] Implementar `GenerarExamenAleatorioService` con la cláusula de exclusión:
  `clave_plantel_autor != clave_plantel_alumno`.
* [ ] Configurar políticas de autenticación bajo `personas.curp` y contraseñas hasheadas con Bcrypt.

### Fase 5: Pruebas y Validación (`qa-tester`)
* [ ] Validar que un alumno no reciba reactivos de su mismo plantel.
* [ ] Validar unicidad estricta por CURP.
* [ ] Validar persistencia histórica de participaciones.

---

## 9. Pruebas y Criterios de Aceptación

1. **Cero AUTO_INCREMENT**: Inspección del schema final; ninguna tabla de negocio debe tener `AUTO_INCREMENT`.
2. **Cero Plain Passwords**: Búsqueda global en el repositorio de la cadena `plain_password`; resultado debe ser cero ocurrencias en código activo.
3. **Exclusión Verificada**: Suite de pruebas en Pest que simule generación de examen para alumno del CBTA 108 confirmando 0 reactivos del CBTA 108.
4. **Mapeo de Tracks**: Todo reactivo asignado a un examen debe corresponder al subsistema y track del alumno.

---

## 10. Riesgos y Mitigaciones

| Riesgo Identificado | Impacto | Estrategia de Mitigación |
|---|---|---|
| Inconsistencia de CURP en usuarios heredados | Alto | Script de migración generará CURP temporal normalizado con prefijo `TEMP_` para revisión manual del administrador. |
| Reactivos insuficientes por subsistema | Medio | Utilizar el banco de reactivos contestados de Ciencias Básicas 2026 para garantizar suficiencia. |
| Incompatibilidad temporal de frontend | Medio | El backend mantendrá compatibilidad mediante endpoints JSON controlados mientras se integran los paneles Filament. |

---

## 11. Siguiente Paso Inmediato

El agente `arquitecto-datos`, coordinado por el `orquestador`, procederá a construir el archivo SQL DDL definitivo `01_modelo_retoiguana_ddl.sql` integrando todas las tablas normalizadas con claves naturales y sin claves autoincrementales.
