# Plan de Acción Técnico - Versión 1.0 (PLA-001)

* **Código de Plan**: `PLA-001`
* **Versión de Instrucciones**: `v1.0`
* **Fecha de Emisión**: 2026-10-14
* **Agentes Responsables**: `arquitecto-datos`, `backend-laravel`, `analista-funcional`
* **Estado**: **En Progreso**

---

## 1. Contexto

### 1.1 Diagnóstico del Sistema Actual en `/api`
El análisis del repositorio actual en `/api` revela un prototipo inicial de API en Laravel con autenticación JWT (`tymon/jwt-auth`), el cual presenta serias divergencias frente a las políticas técnicas institucionales de **Reto Iguana**:
1. **Claves Primarias Autoincrementales**: Casi la totalidad de las tablas usan `$table->id()` (`BIGINT AUTO_INCREMENT`), lo que viola la directriz de claves naturales y cortas.
2. **Entidades en Inglés**: Tablas y modelos del dominio se denominan en inglés (`users`, `roles`, `categories`, `questions`, `options`, `exams`, `student_answers`, etc.).
3. **Almacenamiento de Contraseñas en Texto Plano**: La migración `2026_05_19_232201_add_plain_password_to_users_table.php` incorporó `plain_password` en la tabla `users`, representando un riesgo severo de seguridad inaceptable.
4. **Relaciones en JSON**: La migración `2026_05_14_175537_add_questions_data_to_exams_table.php` persiste preguntas como array JSON dentro de `exams`, violando el principio de normalización relacional `maestro -> detalle -> catálogo`.
5. **Falta de Trazabilidad Histórica y Persona Central**: No existe la entidad `personas` por CURP; los usuarios manejan planteles de forma estática sin historial de traslados ni afiliación.
6. **Ausencia de Reglas de Exclusión**: El banco de reactivos no posee atributos de autoría institucional (`clave_plantel_autor`, `curp_autor`), haciendo imposible verificar la exclusión por plantel.

### 1.2 Análisis de Documentos de Referencia en `/docs`
* **`retoiguana.txt`**: Documento rector que establece el modelo operativo, las 10 figuras de agentes, las prohibiciones estrictas (sin autoincrementales, sin ENUM, sin contraseñas planas, sin InnovaTec) y el formato obligatorio de 11 secciones.
* **`diseño plataforma.docx`**: Define la arquitectura de datos centrada en `personas.curp`, separando persona de cuenta y de perfiles, con tablas de histórico (`historial_alumnos_plantel`, `historial_docentes_plantel`, `historial_directores_plantel`).
* **`diseño db.docx`**: Catálogos base, estados normalizados, DDL y estrategias de migración.
* **`Estrategia Dual _InnovaTec_ y _Reto Iguana.docx`**: Contexto estratégico del certamen, tracks temáticos asociados a ingenierías del ITNN (Lógica $\rightarrow$ TIC; Económico $\rightarrow$ IGE; Ciencias Naturales $\rightarrow$ IDC).
* **`Plan Operativo y Calendarización ITNN 2027.docx`**: Fases operativas, comités organizadores y calendario de aplicación.
* **`Rectivos de Ciencias Básicas a Nivel Medio Superior 2026 constestados.docx`**: Banco de reactivos oficiales de física y matemáticas para poblamiento inicial.
* **Carpeta `/docs/olds`**: Omitida e ignorada en conformidad con la instrucción del usuario.

---

## 2. Objetivo

Refactorizar y migrar la arquitectura técnica del sistema `/api` para alinearla al 100% con los estándares y directrices del **Reto Iguana ITNN**, reemplazando el esquema heredado por el modelo relacional normalizado con claves naturales, identidad por CURP, preservación histórica, exclusión estricta por plantel y stack moderno (Laravel + Filament + Livewire + Redis + Python).

---

## 3. Metas e Indicadores de Éxito

| Meta | Indicador |
|---|---|
| Cero claves autoincrementales | 0 tablas de negocio con `AUTO_INCREMENT` |
| Cero columnas ENUM | 100% de estados normalizados en tablas catálogo |
| Dominio 100% en español | 100% de tablas y modelos de Reto Iguana en español |
| Eliminación de JSON relacional | 0 campos JSON como fuente de verdad |
| Unicidad y Persona por CURP | 100% de identidades validadas por CURP de 18 caracteres |
| Exclusión estricta por plantel | 0 reactivos del plantel del alumno en exámenes |
| Cero contraseñas en texto plano | 100% de contraseñas con hash Bcrypt (cost $\ge 12$) |
| Módulo InnovaTec aislado | 0 tablas o pantallas de InnovaTec en esta fase |

---

## 4. Alcance del Plan

1. Definición del catálogo de agentes y reglas en el entorno de desarrollo (`.agents/`).
2. Diseño del DDL y migraciones para el nuevo modelo de datos centrado en `personas` con claves naturales.
3. Extracción, saneamiento y migración de los datos existentes hacia las nuevas estructuras en español.
4. Refactorización de modelos Eloquent con `$incrementing = false` y clave primaria de texto/natural.
5. Implementación del servicio de ensamble de examen con doble filtro: por subsistema y exclusión por plantel.
6. Eliminación de campos inseguros (`plain_password`) y establecimiento de autenticación robusta.
7. Preparación de endpoints y servicios para integración con Filament y Livewire.

---

## 5. Fuera de Alcance

* Módulos de InnovaTec (proyectos, rúbricas de evaluación de prototipos, ferias).
* Pasarelas de pago o cobro de cuotas (el evento es de captación institucional).
* Funcionalidades ajenas a las convocatorias oficiales del ITNN.

---

## 6. Reglas Técnicas Aplicables

* **Reglas Prohibitivas 3.1 de `retoiguana.txt`**: Cero autoincrementables, cero ENUM, cero JSON de preguntas, cero entidades en inglés, cero contraseñas en claro.
* **Reglas Obligatorias 3.2 de `retoiguana.txt`**: CURP como clave primaria de persona, relaciones históricas con vigencia, autoría completa en reactivos, segregación por subsistema.
* **Formato de Respuesta Obligatorio**: 11 secciones estructuradas en todo entregable.

---

## 7. Entregables

1. Catálogo completo de los 10 agentes en `.agents/skills/` y reglas maestras en `AGENTS.md` y `.agents/rules/`.
2. Bitácora centralizada en `planes/bitacora.md` y este plan de acción versionado en `planes/v1_adopcion_modelo_retoiguana/plan_de_accion.md`.
3. Script DDL y migraciones Laravel del nuevo modelo normalizado en español.
4. Script de migración de datos de la base actual (`users`, `questions`, `options`) al nuevo modelo (`personas`, `cuentas_acceso`, `alumnos`, `reactivos`, `opciones_respuesta`).
5. Servicios de dominio centrales en Laravel (`GenerarExamenAleatorioService`, `RegistrarPersonaService`).

---

## 8. Fases de Implementación (Instrucciones Paso a Paso)

### Fase 1: Gobernanza y Configuración de Agentes (Completada)
* [x] Creación de `AGENTS.md` en la raíz del proyecto.
* [x] Creación de regla activa `.agents/rules/reglas-retoiguana.md`.
* [x] Creación de las 10 skills técnicas en `.agents/skills/`:
  * `arquitecto-datos`
  * `backend-laravel`
  * `frontend-livewire-filament`
  * `python-analitica-ia`
  * `disenador-ui-ux`
  * `prompt-engineer`
  * `qa-tester`
  * `devops`
  * `seguridad`
  * `analista-funcional`
* [x] Inicialización de la bitácora en `planes/bitacora.md`.

### Fase 2: Arquitectura del Modelo de Datos (En Ejecución)
* [ ] Generar migración consolidada para el catálogo institucional:
  * `subsistemas` (clave: `codigo_subsistema` CHAR/VARCHAR).
  * `planteles` (clave: `clave_plantel` VARCHAR).
  * `generos` (clave: `codigo_genero` CHAR).
  * `roles` (clave: `codigo_rol` VARCHAR).
  * `estados_historial` (clave: `codigo_estado` VARCHAR).
  * `ejes_conocimiento` (clave: `clave_eje` VARCHAR).
  * `asignaturas` (clave: `clave_asignatura` VARCHAR).
  * `tipos_pregunta`, `estados_reactivo`, `estados_examen`.
* [ ] Generar migración para identidades y perfiles:
  * `personas` (`curp` CHAR 18 PK).
  * `cuentas_acceso` (`curp` FK/PK, `correo_acceso`, `contrasena_hash`).
  * `alumnos` (`curp` PK, `numero_control_ems`).
  * `docentes` (`curp` PK, `rfc`, `clave_docente_ems`).
  * `historial_alumnos_plantel` (clave compuesta: `curp`, `clave_plantel`, `fecha_inicio`).
  * `historial_docentes_plantel` (clave compuesta: `curp`, `clave_plantel`, `fecha_inicio`).
* [ ] Generar migración para el banco de reactivos y convocatorias:
  * `convocatorias`, `fases_convocatoria`.
  * `reactivos` (`clave_reactivo` PK, `curp_autor`, `clave_plantel_autor`, `codigo_subsistema_autor`).
  * `opciones_respuesta` (`clave_opcion` PK, `clave_reactivo` FK).
  * `examenes` (`folio_examen` PK, `curp_alumno`, `clave_plantel_aplicacion`).
  * `examenes_reactivos` (`folio_examen`, `clave_reactivo`).
  * `respuestas_alumnos` (`folio_examen`, `clave_reactivo`, `clave_opcion_seleccionada`).
  * `imagenes_justificacion` (`folio_examen`, `clave_reactivo`, `ruta_archivo_segura`).

### Fase 3: Refactorización Backend Laravel
* [ ] Actualizar modelos Eloquent en `/api/app/Models` con nombres en español y sin autoincrementables:
  * `Persona`, `CuentaAcceso`, `Alumno`, `Docente`, `Plantel`, `Subsistema`, `Reactivo`, `OpcionRespuesta`, `Examen`.
* [ ] Depurar y eliminar atributos inseguros (`plain_password`).
* [ ] Implementar `GenerarExamenAleatorioService` con estricta regla de exclusión por plantel:
  ```php
  // Criterio de exclusión:
  $reactivos = Reactivo::where('codigo_subsistema_autor', $subsistemaAlumno)
      ->where('clave_plantel_autor', '!=', $plantelAlumno)
      ->where('codigo_estado', 'APROBADO')
      ->inRandomOrder()
      ->limit($cantidadPorEje)
      ->get();
  ```

### Fase 4: Pruebas y Validación Automatizada
* [ ] Crear pruebas en Pest para:
  * Inserción y validación de CURP.
  * Verificación de exclusión de reactivos del mismo plantel.
  * Historial de traslados sin sobreescritura de datos.
  * Calificación automática y desempate por tiempos.

---

## 9. Pruebas y Criterios de Aceptación

1. **Prueba de Invariante de Datos**: Ninguna tabla del nuevo modelo debe contener `AUTO_INCREMENT` en su definición DDL.
2. **Prueba de Seguridad**: Ejecutar escaneo sobre el código para confirmar que no exista ninguna referencia a `plain_password` ni almacenamiento de contraseñas sin hash.
3. **Prueba de Exclusión**: Dado un alumno del plantel `CBTA108`, el servicio de examen debe arrojar cero reactivos cuyo autor pertenezca a `CBTA108`.

---

## 10. Riesgos y Mitigaciones

| Riesgo Identificado | Impacto | Estrategia de Mitigación |
|---|---|---|
| Pérdida de reactivos existentes en la migración | Alto | Realizar dump y exportación previa; mapear los 30 reactivos actuales a la nueva estructura con claves naturales. |
| Incompatibilidad temporal de endpoints del frontend | Medio | Mantener rutas de compatibilidad o migrar simultáneamente los dashboards a Livewire/Filament. |
| Reactivos insuficientes por subsistema tras la exclusión | Medio | Crear seeder con reactivos del documento oficial de ciencias básicas para garantizar volumen suficiente por subsistema. |

---

## 11. Siguiente Paso Inmediato

Generar el script SQL DDL de la nueva estructura de base de datos normalizada en español conforme a `docs/diseño plataforma.docx` y `docs/diseño db.docx`, eliminando por completo claves autoincrementales y ENUMs.
