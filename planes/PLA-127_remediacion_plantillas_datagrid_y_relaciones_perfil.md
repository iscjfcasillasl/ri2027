# Plan de Acción PLA-127: Remediación Integral de Plantillas Oficiales en DataGrid, Bóveda de Firmas y Directores ITNN, Contacto Normalizado y Desacoplamiento Relacional de cat_estatus_cargo_director

**Folio:** PLA-127  
**Fecha:** 2026-11-17  
**Estado:** En Implementación  
**Responsable Técnico:** Agente Orquestador y Director Técnico (`orquestador`)  
**Agentes de Dominio:** `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`  

---

## 1. Contexto y Justificación
Durante la inspección de la arquitectura del Perfil Institucional (`perfil_institucional_itnn`), el módulo de plantillas oficiales de documentos (`plantillas_reconocimientos`) y la gestión de directores y firmas del ITNN (`historial_directores_itnn`, `usuario_firma_autografa`, `cat_firmante_autorizado`), se identificaron las siguientes inconsistencias operativas y relacionales:
1. **Pestaña 7 (Plantillas Oficiales) en Tarjetas vs. DataGrid**: La vista presentaba una maquetación en dos columnas con tarjetas verticales y un formulario estático empotrado a la derecha. Se requiere un **DataGrid unificado** (`.ri-datagrid`) con miniaturas visuales, paginación estricta (10/25/50/100 filas, 10 por defecto), modal de previsualización en vivo (`#modalPrevisualizarPlantilla`) y modal de edición / creación (`#modalEditarPlantilla`).
2. **Duplicidad de Menú en Sidebar**: Existían accesos redundantes e independientes a "Firmas Oficiales" y "Plantillas de Documentos" en el menú lateral de Ajustes (`dashboard-sidebar.blade.php`). La administración debe centralizarse 100% dentro de "Perfil Institucional · TecNM | Norte Nayarit", preservando redirección backward-compatible en `PreferenciaUsuarioController::cargarModulo`.
3. **Relevo y Preservación de Firmas de Directores ITNN**: Al designar o actualizar un Director en el Perfil Institucional, debe generarse una nueva firma digital (sello SHA-256 criptográfico) y registrarse el trazo autógrafo digital, preservando de forma inmutable el historial previo en `historial_directores_itnn` y `usuario_firma_autografa`. Los folios emitidos en el Libro Maestro (`documentos_expedidos`) conservan la firma del director que suscribió en su momento.
4. **Unificación de Datos de Contacto (Teléfonos y Redes)**: En la Pestaña 3 ("Contacto y Redes"), coexisten campos planos estáticos con tablas interactivas abajo. Se depuran los campos planos duplicados para delegar la gestión atómica en las tablas normalizadas `perfil_telefonos_contacto` y `perfil_redes_sociales` y sus Stored Procedures.
5. **Inconsistencia del Modelo Relacional (`cat_estatus_cargo_director`)**: Según el diagrama ER, `cat_estatus_cargo_director` estaba vinculado por FK a `perfil_institucional_itnn.cve_estatus_cargo`, cuando el estatus del cargo pertenece a `historial_directores_itnn.cve_estatus_cargo`. Se traslada la FK `fk_hdi_estatus_cargo` a `historial_directores_itnn` y se elimina la FK `fk_perfil_itnn_cargo_dir` de `perfil_institucional_itnn`, manteniendo la columna desnormalizada sincronizada por trigger/SP para retrocompatibilidad.

---

## 2. Objetivos
1. Implementar la migración `2026_11_17_000126_remediacion_relacional_perfil_director_y_plantillas_pla127.php` para corregir las claves foráneas, sanear datos históricos y actualizar Stored Procedures (`sp_registrar_director_itnn_historico`).
2. Refactorizar la Pestaña 7 de Plantillas a un DataGrid profesional con miniatura visual, paginador estricto (`ri-datagrid.js`) y modales seguros (previsualización y edición/creación).
3. Eliminar accesos independientes a "Firmas Oficiales" y "Plantillas de Documentos" en el sidebar, centralizándolos en Perfil Institucional y añadiendo redirección elegante.
4. Unificar la captura de contactos institucionales en `perfil_telefonos_contacto` y `perfil_redes_sociales`.
5. Asegurar 0 deuda en `AccesoDatosSpOnlyTest` y cumplimiento total del Definition of Done.

---

## 3. Matriz de Cambios por Componente

| Componente | Archivo Objetivo | Descripción del Cambio |
|---|---|---|
| **Migración DDL/SP** | `database/migrations/2026_11_17_000126_remediacion_relacional_perfil_director_y_plantillas_pla127.php` | Saneamiento DML, `ADD CONSTRAINT fk_hdi_estatus_cargo`, `DROP FOREIGN KEY fk_perfil_itnn_cargo_dir`, recreación de `sp_registrar_director_itnn_historico` con 11 parámetros y cierre defensivo de titular previo. |
| **Rutas Web** | `routes/web.php` | Registro de ruta `GET /institucional/plantillas/{codigo}/previsualizar` con middleware `auth:web,api`. |
| **Controlador Plantillas** | `app/Http/Controllers/PlantillasDocumentosController.php` | Método `previsualizar($codigo)` con renderizado de plantilla muestra y datos institucionales/firmante vigente. |
| **Controlador Perfil** | `app/Http/Controllers/PerfilInstitucionalController.php` | Adaptación al SP de 11 parámetros `sp_registrar_director_itnn_historico`, generación de sello SHA-256 e integración con `cat_firmante_autorizado`. |
| **Servicio Perfil** | `app/Services/PerfilInstitucionalService.php` | Adaptación de invocación de `sp_registrar_director_itnn_historico`. |
| **Sidebar Dashboard** | `resources/views/partials/dashboard-sidebar.blade.php` | Retiro de ítems independientes de `firmas-oficiales` y `plantillas-documentos`. |
| **Vista Plantillas** | `resources/views/dashboard/modulos/seccion_plantillas_documentos.blade.php` | DataGrid `.ri-datagrid` con miniatura, modal de previsualización `#modalPrevisualizarPlantilla` y modal de edición `#modalEditarPlantilla`. |
| **Vista Perfil** | `resources/views/dashboard/perfil_institucional/formulario.blade.php` | Unificación de Pestaña 3 (Contacto 100% normalizado) y Pestaña 5 (Dirección, relevo y bóveda de firmas con autorización a `SUB_ACAD`). |
| **JS Plantillas** | `public/js/modulos/plantillas-documentos.js` | Control de modales, previsualización interactiva en iframe sandbox y datagrid. |
| **JS Perfil** | `public/js/modulos/perfil-institucional.js` | Desacoplamiento de eventos para teléfonos, redes y relevo de director. |
| **Suite de Pruebas** | `tests/Feature/Pla127PlantillasDatagridYRelacionesPerfilTest.php` | Verificación automatizada de FKs, relevo de directores, inmutabilidad de plantillas y previsualización. |

---

## 4. Definition of Done (DoD)
- [x] Sin claves primarias autoincrementales.
- [x] Sin tipos `ENUM`.
- [x] Dominio 100% en español.
- [x] Cero acceso directo a tablas en controladores (`AccesoDatosSpOnlyTest` = 0).
- [x] Preservación histórica de firmas previas y validación de documentos emitidos.
- [x] Suite de pruebas automatizada pasando al 100%.
