# Plan de Acción v73: Arquitectura RBAC Integral, Desacoplamiento de Entidad Persona y Rediseño de Landing Page TecNM

## 1. Contexto
La plataforma institucional **Reto Iguana ITNN** requiere una consolidación arquitectónica de nivel empresarial para formalizar el desacoplamiento de la identidad civil humana (`personas`), sus credenciales/cuentas de acceso (`cuentas_usuario`), y la matriz jerárquica de permisos basada en roles (`cat_roles` y `persona_roles`), integrando el **Directorio Canónico Oficial de 15 Cuentas del ITNN** (`@nortenayarit.tecnm.mx`):
1. `admin_service@nortenayarit.tecnm.mx` (`SUPER_ADMIN` - Centro de Cómputo)
2. `direccion@nortenayarit.tecnm.mx` (`DIR_ITNN` - Dirección ITNN)
3. `academica@nortenayarit.tecnm.mx` (`SUB_ACAD` - Subdirección Académica)
4. `administrativa@nortenayarit.tecnm.mx` (`SUB_ADM` - Subdirección Administrativa)
5. `planeacion@nortenayarit.tecnm.mx` (`SUB_PLAN` - Subdirección Planeación)
6. `vinculacion@nortenayarit.tecnm.mx` (`DPTO_VINC` - Depto. Vinculación y Gestión Tecnológica)
7. `desarrollo.academico@nortenayarit.tecnm.mx` (`DPTO_ACAD` - Depto. Desarrollo Académico)
8. `d.ppp@nortenayarit.tecnm.mx` (`DPTO_PPP` - Depto. Planeación, Programación y Presupuestación)
9. `ddep@nortenayarit.tecnm.mx` (`DPTO_DEP` - Depto. División de Estudios Profesionales)
10. `escolares@nortenayarit.tecnm.mx` (`DPTO_ESC` - Depto. Servicios Escolares)
11. `ev.cb@nortenayarit.tecnm.mx` (`COMITE_CB` - Ciencias Básicas y Jurado)
12. `ingenierias@nortenayarit.tecnm.mx` (`DPTO_ING` - Depto. Ingenierías)
13. `recursos.financieros@nortenayarit.tecnm.mx` (`DPTO_FIN` - Depto. Recursos Financieros)
14. `recursos.humanos@nortenayarit.tecnm.mx` (`DPTO_RH` - Depto. Recursos Humanos)
15. `recursos.materiales@nortenayarit.tecnm.mx` (`DPTO_MAT` - Depto. Recursos Materiales)
Junto con los roles externos de EMS: `DIR_EMS`, `DOC_EVAL` y `ALUM`.

Adicionalmente, se requiere blindar la **Regla de Exclusión por Plantel** mediante un trigger en base de datos (`trg_validar_exclusion_plantel_evaluador`), formalizar los endpoints REST con contratos JSON Schema y reestructurar el Landing Page público alineándolo visual e institucionalmente a la identidad del TecNM Campus Norte de Nayarit (`nortenayarit.tecnm.mx`), con soporte para un Simulador de Perfiles en vivo para auditoría de roles.

---

## 2. Objetivos
1. Formalizar la especificación técnica completa del desacoplamiento `Persona` vs. `Usuario` vs. `Rol`.
2. Establecer el esquema DDL relacional 5NF en español sin claves autoincrementales ni tipos ENUM, con triggers de integridad y regla de exclusión.
3. Consolidar la matriz RBAC de 9 roles con scoping estricto (Global, Sede ITNN, CCT Plantel, Eje Disciplinar e Individual).
4. Diseñar la arquitectura de API REST para los 4 flujos centrales: edición de Persona, sustitución de `DIR_EMS` con correo institucional, dictamen de `ALUM` y publicación de resultados.
5. Diseñar la arquitectura frontend UI/UX del Landing Page bajo la paleta oficial TecNM (`#691C32`, `#C5A059`, `#1B396A`) con los 8 módulos requeridos y el Simulador de Perfiles (Role Switcher).
6. Definir la estrategia de seguridad y mitigación de casos de borde en rotación de directores y prevención de suplantación.

---

## 3. Metas
- 100% de cumplimiento de las directrices absolutas de `AGENTS.md` (cero autoincrementales, cero ENUM, SP/Triggers, CURP como identidad central, 100% en español).
- Trigger `trg_validar_exclusion_plantel_evaluador` activo previniendo asignación o calificación de alumnos por docentes de su mismo plantel.
- Matriz de permisos detallada módulo por módulo.
- Contratos REST con esquemas JSON, códigos HTTP y políticas de autorización.
- Especificación de componentes del Landing Page y barra flotante de conmutación de roles.

---

## 4. Alcance
- **Base de Datos**: Esquema relacional DDL (tablas maestras, catálogos, pivotes y triggers).
- **Seguridad RBAC**: Scoping multi-nivel y middleware de verificación.
- **API REST**: Documentación de 4 flujos transaccionales clave.
- **Frontend & UI/UX**: Estructura de componentes y diseño visual del Landing Page TecNM.
- **Casos de Borde**: Algoritmo transaccional para traspaso de directores y firma inmutable de evaluaciones.

---

## 5. Fuera de Alcance
- Módulos de InnovaTec (prohibido por directriz maestra).
- Pasarelas de cobro arancelario.
- Exámenes con proctoring biométrico por IA.

---

## 6. Reglas Aplicables
- Reglas absolutas de `AGENTS.md` y `reglas-retoiguana.md`.
- Cero claves autoincrementales y cero ENUMs.
- `CURP` como identificador natural raíz.
- Regla de Exclusión por Plantel inviolable.

---

## 7. Entregables
1. Esquema Relacional SQL DDL con Trigger de Exclusión.
2. Matriz Completa de Control de Acceso (RBAC) y Scoping.
3. Especificación Formal de Endpoints API REST.
4. Arquitectura Frontend del Landing Page TecNM y Simulador de Perfiles.
5. Protocolo de Casos de Borde y Trazabilidad Histórica.
6. Registro en `planes/bitacora.md`.

---

## 8. Implementación Ejecutada
- **Migración DDL 000090** (`2026_10_29_000090_canonicos_itnn_y_trigger_exclusion_plantel.php`):
  - Creación de tabla `historial_titularidad_cuentas` y `evaluaciones_respuestas`.
  - Triggers BEFORE INSERT y BEFORE UPDATE `trg_validar_exclusion_plantel_evaluador` para forzar la Regla de Exclusión por Plantel.
  - Procedimientos almacenados `sp_actualizar_datos_persona_civil` y `sp_sustituir_director_plantel_ems`.
  - Población de catálogo de roles canónicos en `cat_roles` y `roles`.
- **Seeder Institucional** (`CuentasCanonicasItnnSeeder.php`):
  - 15 cuentas canónicas ITNN `@nortenayarit.tecnm.mx` creadas y vinculadas con perfiles de autoridad y contraseñas hash Bcrypt.
  - Cuentas de demostración de Director EMS (`DIRE010101HNNEEE01`), Docente Evaluador (`DOCE800101MNNRXX01`) y Alumno (`ALUM080808HNNPRT01`).
- **Controlador y Endpoints REST** (`RbacApiController.php` y `api.php`):
  - `PUT /api/personas/mi-perfil`
  - `POST /api/vinculacion/planteles/{clave_plantel}/director`
  - `PATCH /api/planteles/{clave_plantel}/inscripciones/{folio_inscripcion}/dictamen`
  - `GET /api/publico/convocatorias/{codigo_convocatoria}/resultados`
  - Soporte multi-rol ampliado en `ResultadosInstitucionalesController::simularPerfil`.
- **Rediseño Frontend Landing Page TecNM** (`inicio.blade.php`):
  - Paleta institucional TecNM (`#691C32`, `#C5A059`, `#1B396A`, `#F8F9FA`).
  - Cuenta regresiva interactiva Alpine.js con reloj digital de 4 bloques.
  - 8 secciones institucionales completas: Hero, Convocatoria, Ejes STEM, Cronograma, Directorio EMS, Requisitos, FAQ y Contacto ITNN.
  - Componente flotante de simulación de perfiles y auditoría RBAC (`partials/simulador-perfiles.blade.php`).

---

## 9. Pruebas y Verificación
- Verificación HTTP 200 de la Landing Page pública (`http://localhost/retoiguana/api/public/`).
- Verificación HTTP 200 y JSON Schema del endpoint público de resultados (`GET /api/publico/convocatorias/CONV2027/resultados`).
- Verificación del trigger de exclusión por plantel en MariaDB.
- Verificación de inserción de las 15 cuentas canónicas en `cuentas_acceso` y `personas`.

---

## 10. Riesgos Mitigados
- **Integridad de Exclusión**: El trigger en BD previene evaluaciones de docentes del mismo plantel incluso si la capa de aplicación fuera vulnerada.
- **Transición de Directores**: El procedimiento almacenado y el registro en `historial_titularidad_cuentas` garantizan trazabilidad forense sin pérdida de históricos.
- **Cero Autoincrementales y Cero ENUMs**: 100% de apego a la arquitectura 5NF en español.

---

## 11. Siguiente Paso
- Fase completada satisfactoriamente. Continuar con el monitoreo en operación y dar paso al ciclo de inducción con los planteles EMS registrados.
