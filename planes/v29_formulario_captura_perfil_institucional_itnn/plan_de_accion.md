# Plan de Acción PLA-029
## Versión: v1.0
## Agentes: orquestador, arquitecto-datos, backend-laravel, frontend-livewire-filament, disenador-ui-ux, seguridad, qa-tester, analista-funcional
## Fecha: 2026-10-19

---

### 1. Contexto
La plataforma Reto Iguana ITNN requiere centralizar y profesionalizar la identidad institucional del Instituto Tecnológico del Norte de Nayarit (ITNN). Actualmente, los datos institucionales (nombre, lema, logotipos oficiales, redes sociales, datos de contacto y autoridades) se encuentran dispersos en tablas de configuración y vistas aisladas. Para alimentar dinámicamente pantallas de login, encabezados, reportes PDF, constancias foliadas con QR, diplomas y perfiles públicos sin modificar código duro, se necesita un formulario de captura asíncrono, robusto, seguro y normalizado en 5NF.

---

### 2. Objetivo
Diseñar e implementar el módulo integral de captura, actualización, auditoría y consulta del Perfil Institucional del Plantel ITNN (Sede Anfitriona de Reto Iguana / Olimpiada del Conocimiento ITNN), respetando la arquitectura 5NF sin claves autoincrementales ni ENUMs, garantizando validaciones estrictas en frontend y backend, carga segura de medios digitales (logos, escudo, banner, favicon, foto oficial), control de acceso por roles (RBAC), registro inmutable de auditoría, vista previa institucional en vivo (Login, Header, Constancia) y navegación SPA asíncrona dentro del área principal `#mainContent`.

---

### 3. Metas y Entregables
1. **Modelo de Base de Datos 5NF y Zero ENUMs (`2026_01_01_000026_crear_perfil_institucional_itnn_y_auditoria.php`)**:
   - `cat_estatus_perfil`: Catálogo de estatus (`ACTIVO`, `INACTIVO`, `BORRADOR`, `SUSPENDIDO`).
   - `cat_tipos_medio_institucional`: Catálogo de medios (`LOGO_PRINCIPAL`, `ISOTIPO`, `LOGO_SECUNDARIO`, `BANNER`, `FAVICON`, `FOTO_DIRECTOR`).
   - `perfil_institucional_itnn`: Tabla principal con clave natural `clave_plantel` CHAR(10) (`'18DIT0002Z'`) conteniendo campos A-F (Identidad, Imagen, Contacto, Dirección, Dirección Actual, Redes).
   - `medios_institucionales`: Metadatos de archivos con PK UUID `id_medio` CHAR(36).
   - `auditoria_perfil_institucional`: Trazabilidad inmutable con PK UUID `id_auditoria` CHAR(36), IP, User Agent y deltas de campos.
   - Vistas SQL: `institution_profiles`, `institution_media`, `institution_profile_audits`, `vw_perfil_institucional_completo` y `vw_perfil_institucional_publico`.
   - Procedimientos Almacenados: `sp_obtener_perfil_institucional` (`sp_get_institution_profile`), `sp_guardar_perfil_institucional` (`sp_upsert_institution_profile`), `sp_guardar_medio_institucional` (`sp_save_institution_media`), `sp_registrar_auditoria_perfil` (`sp_log_institution_audit`) y `sp_obtener_perfil_institucional_publico` (`sp_get_public_institution_profile`).
2. **Modelos Eloquent y Capa de Servicio Centralizada**:
   - Modelos: `PerfilInstitucionalItnn`, `MedioInstitucional`, `AuditoriaPerfilInstitucional`, `CatEstatusPerfil`, `CatTipoMedioInstitucional`.
   - Servicio: `PerfilInstitucionalService` con almacenamiento en caché Redis/File, sanitización de datos sensibles para vistas públicas y sincronización con `planteles_configuracion`.
3. **Controlador y Endpoints Asíncronos Seguros**:
   - `PerfilInstitucionalController`:
     - `formulario()`: Retorna vista Blade para inyección asíncrona.
     - `obtener()`: Retorna JSON con datos institucionales y permisos del usuario.
     - `guardar()`: Validación estricta en servidor, subida segura de archivos a `storage/app/public/institucional/`, ejecución de transacciones y SPs, y registro de auditoría.
     - `vistaPrevia()`: Renderizado dinámico de maquetas de Login, Header y Diploma.
     - `publico()`: Endpoint abierto con campos sanitizados de solo lectura.
4. **Interfaz de Usuario UI/UX Asíncrona (`dashboard/perfil_institucional/formulario.blade.php`)**:
   - Diseño institucional ITNN con paleta oficial Teal `#0F766E` y Amarillo Iguana `#FACC15`, soporte total Dark/Light Mode.
   - Navegación por pestañas/pasos (Identidad, Imagen y Logos, Contacto y Redes, Dirección, Dirección Actual, Vista Previa).
   - Componentes Drag & Drop para subida de logos con vista previa instantánea y validación visual de dimensiones/peso.
   - Simulador de Vista Previa en Vivo interactiva:
     - Previsualización en Login Oficial.
     - Previsualización en Encabezado / Topbar Institucional.
     - Previsualización en Diploma / Constancia Oficial de Reto Iguana.
   - Validación en tiempo real (regex URLs, emails, CP 5 dígitos, teléfonos 10 dígitos) y retroalimentación accesible (ARIA, WCAG AA).
   - Envío asíncrono con barra de progreso, spinner y toasts sin recargar layout ni sidebar.
5. **Integración con Navegación y Sidebar**:
   - Actualización de `modulo_dinamico.blade.php` y `dashboard-sidebar.blade.php` para vincular los módulos `perfil-institucional` y `configuracion`.
6. **Suite de Pruebas Automatizadas (Pest)**:
   - Archivo: `tests/Feature/PerfilInstitucionalItnnTest.php` validando DDL sin autoincrementales, cero ENUMs, ejecución de SPs, validaciones de frontend/backend, control de acceso RBAC, auditoría de cambios y vista pública sanitizada.
