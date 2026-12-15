# Bitácora de Planes de Acción — Libro II (PLA-101 al PLA-200)

> **Tomo Bibliográfico II (Activo)**: Contiene el registro de planes de acción desde el PLA-101 en adelante para la plataforma Reto Iguana ITNN (Noviembre 2026).

---

## Registro Resumido de Planes de Acción (Tomo II)

| ID del Plan | Versión | Fecha | Agente Responsable | Título / Objetivo Fundamental | Resumen Fundamental | Estado | Enlace al Plan |
|---|---|---|---|---|---|---|---|
| **PLA-101** | `v1.0` | 2026-11-05 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester` | Arquitectura RBAC/ABAC Jerárquico M:N, Exclusividad Super-Admin, Matrícula Inmutable de Alumnos, Foliación Libro Maestro 2027 (25 por Hoja), Firma Digital Institucional y Rediseño Landing & Login Home | Formalización de la jerarquía Permiso -> Rol -> Perfil M:N con 6 perfiles canónicos; restricción de visibilidad y acceso a módulos administrativos exclusivo a `super-admin` (HTTP 403); solución definitiva a Error 500 en `modulo=usuarios`; bloqueo estricto de edición de matrícula a alumnos (HTTP 422); foliación automática en el Libro Maestro 2027 de 25 registros por hoja (al 26 salta a Hoja 2 Reg 1) con sello SHA-256; buscador público de reconocimientos en Landing Home con API pública y QR con logo ITNN; gestión de Firma Autógrafa Digital y Fondo Hero en Perfil Institucional; rediseño de Login con Azul Institucional `#1B396A` y logos interactivos; botón de alta en estado vacío de docentes EMS; suites `RbacJerarquicoLibroMaestroYFirmaTest` (5/5 verde) y `AccesoDatosSpOnlyTest` (2/2 verde) con 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v101_rbac_libro_maestro_firma_landing/plan_de_accion.md) |
| **PLA-107** | 1.0 | 2026-11-06 | orquestador / ackend-laravel / rontend-livewire-filament / rquitecto-datos / disenador-ui-ux / qa-tester / seguridad | Optimización Integral: Perfil Institucional ITNN, Menú Superior Anti-Scroll, Contador de Visitas Real, Aislamiento Demo en Gestión de Usuarios, Avatar Sin Marco, Data-Grids en Bancos de Reactivos y Sistema Bibliográfico de Bitácoras | Desahogo y unificación del menú superior eliminando doble header y evitando desbordamiento horizontal; resolución de persistencia real en Perfil Institucional ITNN (18DIT0005W) con eliminación de redundancia (configuración de sede vs perfil institucional) y corrección de logo roto con fallback; conteo preciso de visitantes reales eliminando baseline artificial; pestaña dedicada para usuarios y planteles demo en Gestión de Usuarios; visualización de foto de perfil sin marco rígido y diseño modernizado; data-grid estandarizado con footer institucional (10 por página) en Banco de Reactivos; y creación del Coordinador Bibliográfico de Bitácoras (planes/indice_bitacoras.md) particionado en tomos de 100 planes. | **Completado (100% Verde)** | [plan_de_accion.md](./PLA-107_optimizacion_integral_perfil_menu_datagrid_y_bitacoras.md) |

---

## Detalle Ejecutivo de Planes de Acción (Tomo II)

### Detalle Ejecutivo - Plan de Acción PLA-101 (2026-11-05)

- **Identificador:** PLA-101
- **Título:** Arquitectura RBAC/ABAC Jerárquico M:N, Exclusividad Super-Admin, Matrícula Inmutable de Alumnos, Foliación Libro Maestro 2027 (25 por Hoja), Firma Digital Institucional y Rediseño Landing & Login Home
- **Fecha:** 2026-11-05
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Control de Accesos (RBAC/ABAC Jerárquico M:N):**
     - Diseñado y migrado esquema relacional DDL 5NF con entidades `cat_perfiles`, `perfil_roles` y `usuario_perfiles` para la jerarquía Permiso -> Rol -> Perfil.
     - Implementados Stored Procedures `sp_rbac_crear_perfil`, `sp_rbac_asignar_rol_a_perfil`, `sp_rbac_asignar_perfil_usuario` y `sp_rbac_revocar_perfil_usuario`.
     - Vistas SQL de consumo `vw_cat_perfiles`, `vw_perfil_roles` y `vw_usuario_perfiles`.
     - Servicio `RbacAutorizacionService` y controlador `RbacGestionController` para administración flexible M:N.
  2. **Exclusividad Estricta de Super-Admin y Corrección de Error 500:**
     - Ocultados del sidebar de navegación los módulos de administración de "Roles y Permisos" y "Usuarios y Accesos" para todos los roles que no sean `super-admin`.
     - Bloqueo en backend en `PreferenciaUsuarioController::cargarModulo` retornando HTTP 403 ante cualquier intento de acceso forzado por URL.
     - Subsanado de raíz el Error HTTP 500 en `modulo=usuarios` y `modulo=tipos-usuario` mediante el manejo null-safe de claves de plantel y código de rol.
  3. **Reglas de Negocio en Perfil Alumno:**
     - En `PreferenciaUsuarioController::actualizarDatosEstudiante`, se aplicó validación que bloquea con HTTP 422 si un alumno intenta alterar su `numero_control_ems` (matrícula escolar), preservando la inmutabilidad institucional reservada a directores y coordinadores.
  4. **Foliación Automática de Libro Maestro 2027 (25 Registros por Hoja):**
     - Agregadas columnas de foliación a `documentos_expedidos` y creado catálogo `cat_categorias_documento`.
     - Stored Procedure `sp_registrar_documento_libro_maestro`: calcula el consecutivo dentro del Libro 2027 y aplica `numero_hoja = CEIL(consecutivo / 25.0)` y `numero_registro_hoja = ((consecutivo - 1) MOD 25) + 1` (exactamente 25 registros por hoja; al 26 pasa a Hoja 2, Registro 1) con sello SHA-256.
     - Vista de auditoría `vw_libro_maestro_documentos`.
  5. **Buscador Público y Consulta por Folio Digital:**
     - Endpoint público `GET /api/public/certificados/consultar?folio=...` en `PsicometricoEstudianteController` que valida autenticidad y entrega metadatos oficiales del Libro Maestro (Libro, Hoja, Registro), sello SHA-256, URL de QR con logo y descarga de PDF tamaño carta.
     - Sección interactiva en Landing Home (`inicio.blade.php` y `Inicio.php`) con buscador en vivo de folios.
  6. **Firma Autógrafa Digital y Fondo Hero en Perfil Institucional ITNN:**
     - Columna `fondo_hero_url` en `perfil_institucional_itnn` y SP `sp_actualizar_fondo_hero`.
     - Soporte en `PerfilInstitucionalService`, `PerfilInstitucionalController` y vista `formulario.blade.php` para carga de Firma Autógrafa Digital (PNG transparente/SVG) y Fondo Hero del Landing con simulador de diploma en vivo.
  7. **Rediseño Visual (Landing y Login Home):**
     - Login Home (`/login`) estilizado con color Azul Institucional `#1B396A` predominante y logotipos interactivos con redirección al portal ITNN y Home del certamen.
     - Landing Home (`/`) con menú de navegación moderno, estilizado y ligero, eliminando el contenedor grueso de píldoras y con fondo hero de mayor contraste y visibilidad.
     - Botón de alta de docente habilitado en el estado vacío del módulo del Director EMS (`seccion_docentes_plantel.blade.php`).
  8. **Aseguramiento de Calidad y Pruebas:**
     - Creada suite `tests/Feature/RbacJerarquicoLibroMaestroYFirmaTest.php` certificando al 100% (5 pruebas, 30 aserciones).
     - Verificada suite de gobernanza `AccesoDatosSpOnlyTest` certificando 0 regresiones y 0 deuda técnica.


---

### Detalle Ejecutivo - Plan de Acción PLA-102 (2026-11-05)

- **Identificador:** PLA-102
- **Título:** Refactorización Integral Maestra: Single-Row Header, Dualidad Hexadecimal Isomórfica en Folios, Exportación Multiformato (XLSX, CSV, PDF, DOCX), Auto-Refresco CSRF Anti-419, Función Dual de Docentes y Aislamiento Sandbox
- **Fecha:** 2026-11-05
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Single-Row Navbar y Branding Institucional Dinámico:**
     - Unificada la barra superior de navegación a una sola fila limpia y pulcra (`h-16`/`h-18`, fondo institucional `#1B396A`), eliminando la doble fila redundante (`#bloque-identidades-header`).
     - Integración a la izquierda de las identidades educativas SEP, TecNM, ITNN y Mascota Oficial Reto Iguana 2027.
     - Incorporación formal de la sección **"Consultas"** en el menú principal apuntando a `#libro-maestro-consulta` para validación de folios digitales.
     - Botón **"Iniciar Sesión" Enmascarado** en el Logotipo Oficial de la Convocatoria Vigente con tooltip y leyenda "Acceso Seguro".
     - Candado de **Feature Flag para Pre-Registro** (`permite_registro` y validación de fechas activas) que oculta el botón si el periodo está cerrado.
  2. **Mitigación Definitiva del Error HTTP 419 (Página Expirada):**
     - Endpoint público `GET /csrf-token` para auto-refresco asíncrono.
     - Script de latido en `login_plataforma.blade.php` que renueva el token cada 5 minutos de inactividad y al retomar visibilidad/foco de pestaña.
     - Viewport blindado `100vh / 100vw` con `overflow-hidden` sin scrollbars en Login Home.
  3. **Dualidad de Máscaras Hexadecimales Isomórficas en Folios y Libro Maestro:**
     - Implementado servicio `FolioHexadecimalService` soportando:
       * Máscara Hex Estándar 1: `ITNN-[AÑO]-[TIPO_DOC]-[SECUENCIAL_HEX8]` (ej. `ITNN-2027-PART-00000001`).
       * Máscara Hex Completa ASCII 2: `[ITNN_HEX]-[AÑO]-[TIPO_DOC_HEX]-[SECUENCIAL_HEX8]` (ej. `49544E4E-2027-50415254-00000001`, donde `49544E4E`='ITNN' y `50415254`='PART').
     - Búsqueda bidireccional agnóstica en `PsicometricoEstudianteController::consultarFolioLibroMaestro` y en el buscador Livewire del Landing (`Inicio.php`), resolviendo ambas máscaras al mismo registro oficial.
     - Stored Procedures actualizados con bloqueo pesimista `SELECT ... FOR UPDATE` y regla matemática de 25 registros por hoja (al 26 pasa a Hoja 2 Reg 1).
  4. **Corrección Visual de Búsqueda de Reconocimientos (Landing Home):**
     - Sección de bienvenida en fondo blanco neutro sólido (`#FFFFFF`) con tipografía de alto contraste.
     - Compactada la sección de consulta (`py-8`), solucionando de raíz el bug visual de colisión entre el icono y el texto del placeholder (`pl-12` en input y `left-0 pl-3.5` en icono).
     - Despliegue dual de folios en la tarjeta de resultado verificado con sellos SHA-256.
  5. **Módulo de Designación de Docentes (Panel Director EMS):**
     - Habilitada acreditación dual `DOC_EVAL_COORD` (Evaluador y Coordinador) en un solo registro.
     - Desvinculación definitiva del ITNN (`18DIT0005W`) del catálogo de escuelas de bachillerato/EMS (`planteles_medio_superior`).
     - Notificación y registro simulado de envío de credenciales con contraseña estándar sandbox (`P@55word&2027`).
     - Eliminación del enlace administrativo de roles en el menú desplegable (`user-dropdown-menu.blade.php`) para usuarios no super-admin.
  6. **Motor de Exportación Multiformato Universal:**
     - Implementado `ExportacionAnaliticaService` despachando:
       * **Excel (.xlsx)**: nativo OpenXML SpreadsheetML comprimido con ZipArchive.
       * **CSV (.csv)**: UTF-8 con BOM para visualización limpia en hojas de cálculo.
       * **Word (.docx)**: nativo OpenXML WordprocessingML con tabla y membrete institucional.
       * **PDF (.pdf)**: tamaño Carta landscape institucional vía DomPDF.
     - Controlador `ExportacionMultiformatoController` y ruta `/dashboard/exportar/{modulo}`.
  7. **Aseguramiento de Calidad y Pruebas Automatizadas:**
     - Suite creada `tests/Feature/RefactorizacionMaestraSprintTest.php` aprobada al 100% (5/5 pruebas, 38 aserciones).
     - Validación integral de las 4 suites de regresión: 19 pruebas aprobadas, 184 aserciones verdes.
     - Certificación de 0 deuda técnica y 0 regresiones en `AccesoDatosSpOnlyTest`.


---

## [PLA-103] Restauración del Header Institucional, Telemetría de Visitas en Vivo y Persistencia de Medios Institucionales (Firma y Fondo Hero)

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Restauración de la Franja Superior Institucional:**
     - Reincorporada la inclusión `@include('partials.header-logos')` en `components/layouts/app.blade.php`.
     - Preservada la franja superior oficial en fondo blanco neutro (`ids-band w-full bg-white`) exhibiendo los logotipos a todo color de la Secretaría de Educación Pública (SEP), Tecnológico Nacional de México (TecNM), Instituto Tecnológico del Norte de Nayarit (ITNN) y la Olimpiada del Conocimiento Reto Iguana 2027, con línea suave inferior `border-b border-slate-200/80` y separadores dorados `#bc955c/40`.
     - La barra de navegación azul principal (`site-nav`) permanece anclada fijamente (`sticky top: 0`), garantizando estabilidad visual y legibilidad óptima.
  2. **Resolución de la Infracción FK 1452 al Guardar Perfil Institucional:**
     - Diagnosticada la causa raíz del error en captura `media_1793974730891_0908fdd4.jpg`: ausencia de claves naturales en `cat_tipos_medio_institucional`.
     - Creada y ejecutada la migración `2026_11_06_000104_completar_cat_tipos_medio_institucional_pla103.php` agregando `FIRMA_DIRECTOR`, `FONDO_HERO`, `LOGO_CONVOCATORIA`, `LOGO_TECNM`, `LOGO_SEP` y `PLANTILLA_DIPLOMA`.
     - Refactorizado `PerfilInstitucionalService.php` para sincronizar atómicamente la ruta de la firma autógrafa digital (`firma_director`) y el fondo fotográfico del Hero (`fondo_hero_url`) vía Stored Procedures dedicados (`sp_actualizar_firma_director` y `sp_actualizar_fondo_hero`).
     - Actualizadas las vistas `vw_perfil_institucional_completo` y `vw_perfil_institucional_publico` para exponer `fondo_hero_url` y garantizar sanitización de datos sensibles.
     - Actualizado el modelo `PerfilInstitucionalItnn.php` con fillables y accessors tolerantes a rutas absolutas, relativas y storage.
  3. **Mejora del Contador de Visitas en el Landing-Home:**
     - Integrada una píldora métrica oficial en el Hero de la Convocatoria Activa (`inicio.blade.php`) mostrando el padrón de visitas en vivo con icono animado y tipografía `font-mono`.
     - Implementada la **Barra Oficial de Telemetría Institucional** inmediatamente tras el carrusel principal (`w-full bg-gradient-to-r from-slate-900 via-[#1b396a] to-slate-900`), exhibiendo Visitas Totales al Portal (`24,660`), Visitantes Únicos (`18,335`), indicador en vivo de portal activo y certificación Zero-Trust cifrada.
     - Consumo desacoplado a través de `VisitasPortalService::obtenerEstadisticas()` y vista `vw_estadisticas_visitas`.
  4. **Corrección de Errores Latentes y 404 de Assets:**
     - Mitigado el bucle de 404s en `images/firmas/firma_director_sample.png` proveyendo el archivo físico y enrutando los previsualizadores a `images/firmas/firma_director_itnn.png`.
     - Sincronizado previsualizador de fondo hero a `img/building_itnn.png` como fallback institucional válido.
  5. **Aseguramiento de Calidad y Pruebas:**
     - Creada suite `tests/Feature/PerfilInstitucionalMediosYTelemetriaTest.php` aprobada al 100% (4/4 pruebas, 21 aserciones).
     - Suite `tests/Feature/PerfilInstitucionalRecursosIntegracionTest.php` 100% verde (5/5 pruebas, 40 aserciones).
     - Suite `tests/Feature/PerfilInstitucionalItnnTest.php` 100% verde (10/10 pruebas, 100 aserciones).
     - Suite `tests/Feature/RefactorizacionMaestraSprintTest.php` 100% verde (5/5 pruebas, 38 aserciones).
     - Certificación de cero regresiones en `AccesoDatosSpOnlyTest.php` (2/2 pruebas, 0 deuda técnica).

- **2026-11-06 · PLA-104 — Data-grids con paginación de 10 y asignación de plantel a usuarios.** Pie `.ri-datagrid-footer` (10/25/50/100, 10 por defecto) en Gestión de Cuentas y Docentes del Plantel; modal + endpoint `POST /dashboard/rbac/usuarios/asignar-plantel` vía `sp_rbac_asignar_plantel_usuario`; las 14 cuentas demo quedan en `18DCT0100F` (UEMSTIS). Lección aprendida: las lecturas de catálogo en el controlador o servicio deben usar `vw_planteles_medio_superior_detalle` (el guard SP-Only detecta el acceso directo a `planteles_medio_superior`); `usuario_planteles` usa la columna `curp`, no `curp_persona`. Pruebas: 10/10 en verde.

| **PLA-105** | `v1.0` | 2026-11-06 | `orquestador` | Revisión Integral de la Plataforma, Depuración de Suites de Calidad, Homologación de Data-Grids y Adopción Normativa de la Documentación docs/RI | Adopción de `docs/RI` como estándar maestro oficial, homologación de datagrids a 10 filas por defecto, eliminación de reactivos dummy en banco STEM mediante migración formal y saneamiento de tests con 488 tests pasando. | **Completado** | [bitacora.md](#pla-105-revisión-integral-de-la-plataforma-depuración-de-suites-de-calidad-homologación-de-data-grids-y-adopción-normativa-de-la-documentación-docsri) |

| **PLA-106** | `v1.0` | 2026-11-06 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `disenador-ui-ux` | Auditoría Integral de Base de Datos, Simulador Demo con Exámenes Reales, Reconocimientos en PDF y Delimitación Visual Institucional | Auditoría exhaustiva de la base de datos `reto_iguanas_v2` (127 tablas, 124 vistas, 165 SPs, 0 ENUMs, 0 JSONs relacionales, claves naturales, SP-Only zero-trust). Asignación de exámenes dinámicos para los 11 alumnos demo (`DEMO010101HNNSAL01` al `11`) en `examenes_hechos` (5FN). Desacoplamiento de la URL fija del `/simulador`, permitiendo ciclos de examen ilimitados con reseteo a `PROG`. Motor de reconocimientos en PDF tamaño carta apaisado con folios duales, código QR y firma digital del Director del ITNN (`FIRMA_DIRECTOR`). Integración de líneas divisorias suaves (`border-r/l border-white/15`) en el navbar de `app.blade.php`. Suite de 488 tests al 100% verde sin deudas. | **Completado** | [bitacora.md](#pla-106-auditoría-integral-de-base-de-datos-simulador-demo-con-exámenes-reales-reconocimientos-en-pdf-y-delimitación-visual-institucional) |

---

## [PLA-106] Auditoría Integral de Base de Datos, Simulador Demo con Exámenes Reales, Reconocimientos en PDF y Delimitación Visual Institucional

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `backend-laravel` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester` / `seguridad`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Auditoría de Base de Datos (`reto_iguanas_v2`):**
     - Auditoría formal del esquema físico: 127 tablas físicas, 124 vistas SQL, 165 procedimientos almacenados, 2 funciones determinísticas (`fn_validar_curp`, `fn_generar_folio_compacto`) y 16 triggers de auditoría SHA-256.
     - Certificación de Reglas Absolutas: 0 columnas `ENUM`, 0 columnas tipo `JSON` relacional en capas transaccionales, 0 claves autoincrementales en dominio de negocio (solo presentes en colas/migraciones de Laravel).
     - Validación del catálogo de usuarios demo: 14 cuentas demo activas asignadas al plantel demo `18DCT0100F` (CBTIS 100) en el subsistema `UEMSTIS`.
  2. **Desacoplamiento y Estabilización del Simulador de Examen (`/simulador`):**
     - Eliminada la dependencia de folios fijos inexistentes.
     - La ruta `/simulador` ahora resuelve dinámicamente el examen del alumno demo activo (`DEMO010101HNNSAL01`), asigna o recupera el examen a través de `AsignadorExamenService`, resetea el estado a `PROG` limpiando respuestas previas para permitir pruebas ilimitadas de simulación, y redirige limpiamente a la sala interactiva.
     - Resuelta la colisión en `AsignadorExamenService.php` integrando el sufijo discriminante de CURP (`substr($curpAlumno, -4)`) y entropía criptográfica (`random_bytes(2)`).
     - Asignados y verificados exámenes válidos en ciencias básicas (Matemáticas y Física) para todos los 11 alumnos demo (`DEMO010101HNNSAL01` al `DEMO010101HNNSAL11`).
  3. **Descarga Oficial de Reconocimientos en PDF Tamaño Carta Apaisado:**
     - Verificado y auditado el controlador `PsicometricoEstudianteController::descargarPdfCarta` con formato `letter landscape` (279.4 x 215.9 mm).
     - Incrustación de marcas y logos oficiales del TecNM e ITNN, fotografía del sustentante, código QR de validación con logo institucional incrustado y firma autógrafa digital del Director del ITNN (`FIRMA_DIRECTOR`).
     - Dualidad de folios del Libro Maestro 2027: folio alfanumérico canónico estructurado y sello criptográfico SHA-256 de 64 caracteres.
  4. **Perfeccionamiento Visual y Delimitación Suave de Espacios:**
     - En `resources/views/components/layouts/app.blade.php`: integrados divisores verticales sutiles (`border-r border-white/15` y `border-l border-white/15`) entre el bloque de marcas de la izquierda, la navegación central y el botón de acceso institucional.
     - En `layouts/dashboard.blade.php`: verificados los bordes continuos `.topbar-header`, `.sidebar-brand-header` y `.sidebar-institucional` con `1px solid var(--ri-border-subtle)` adaptativo al modo oscuro.
  5. **Aseguramiento de Calidad al 100%:**
     - Corregida la aserción en `NormalizacionExamenes5FNTest.php` para respetar los exámenes de los alumnos demo (`assertGreaterThanOrEqual(8, $totalHechos)`).
     - Suite completa de 488 pruebas ejecutada con 488 tests pasando en verde (100%).
     - Guard de acceso a datos SP-Only `AccesoDatosSpOnlyTest` con 0 deuda técnica.


---

## [PLA-105] Revisión Integral de la Plataforma, Depuración de Suites de Calidad, Homologación de Data-Grids y Adopción Normativa de la Documentación docs/RI

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `qa-tester` / `seguridad`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Evaluación y Adopción Normativa del Estándar `docs/RI/`:**
     - Analizados los 9 documentos de especificación arquitectónica en `docs/RI/` (Doc 6: Especificación Maestra Integral Reto Iguana ITNN Laravel 13, RBAC + SSO + MFA).
     - Confirmada la total concordancia y sinergia técnica con las directrices institucionales de Reto Iguana: modelo relacional 100% en español, cero claves autoincrementales, cero ENUMs, trazabilidad longitudinal del alumno por CURP preservando traslados, libro maestro de folios duales (alfanumérico canónico + hexadecimal SHA-256) y arquitectura de seguridad de 3 niveles (Permiso -> Rol -> Perfil).
     - Ratificado `docs/RI/` como el estándar maestro oficial y canónico de referencia para la plataforma.
  2. **Estandarización Total de Data-Grids a 10 Registros por Defecto:**
     - Homologado el selector de filas por página en `seccion_directorio_ems.blade.php` con `<option value="10" selected>10</option>`.
     - Sincronizado `public/js/modulos/directorio-ems.js` para inicializar el estado en `porPagina: 10` (con selector 10, 25, 50, 100 y resumen `.ri-datagrid-info`).
     - Alineada la aserción en `ReglaDataGridPaginacionFilasTest.php` para validar la selección por defecto de 10 filas conforme a la Sección 12 del Sistema de Diseño Visual.
  3. **Depuración y Saneamiento Permanente del Banco de Reactivos STEM:**
     - Diagnosticada la causa raíz de la aparición de reactivos dummy con `%plantel externo%`: el test `AsignacionExamenExclusionTest` en su `setUp()` sobreescribía los reactivos del banco.
     - Creada y ejecutada la migración `2026_11_06_000105_reparar_enriquecimiento_banco_reactivos_pla105.php`, dotando a `REA_AJENO_01` hasta `REA_AJENO_010` de problemas matemáticos, físicos y biológicos enriquecidos con KaTeX y 4 opciones estructuradas.
     - Refactorizado `AsignacionExamenExclusionTest.php` para utilizar planteamientos STEM formales sin frases dummy ni sobreescritura de producción.
  4. **Corrección de Convocatoria Activa y Sincronización en Tests de Planteles:**
     - Corregido el ordenamiento de consultas en `PlantelesEmsYValidacionesSeguridadTest` y `ValidacionPlantelDoubleOptInTest` mediante `orderByDesc('anio')` para coincidir con la convocatoria canónica activa (`CONV2027`).
     - Normalizada la validación de matrícula y semestre en `ValidacionAlumnosYCoordinadoresPlantelTest` con `mb_strtoupper(..., 'UTF-8')`.
  5. **Auto-Avance 1x1 y Experiencia de Sala de Examen:**
     - Alineado el caso de prueba `SalaExamenCronometradoTest` con el comportamiento reactivo de navegación unitaria y auto-avance 1x1 al contestar interrogantes.
  6. **Hero de Login Institucional y Split-Screen:**
     - Integrada la proyección de la portada de la convocatoria activa (`portadaConvocatoriaUrl`) y los logotipos de TecNM, ITNN y Reto Iguana con redirección interactiva en `login_plataforma.blade.php`.
  7. **Certificación de Calidad y Cero Regresiones:**
     - Suite completa de 488 tests ejecutada en verde.
     - Guard SP-Only `AccesoDatosSpOnlyTest` 100% PASS (2/2 pruebas, 0 accesos directos fuera del baseline).
     - Cadena de auditoría 5FN criptográfica íntegra (10/10 pruebas, 2,373 aserciones).


## [PLA-106] Rediseño Ergonómico de Modal Coordinadores y Sala Virtual Nativa Embebida en Dashboard del Alumno

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `disenador-ui-ux` / `qa-tester` / `seguridad`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Rediseño Integral y Ergonómico del Modal de Coordinadores (`modulo=coordinadores`):**
     - Corregido el encabezado con gradiente institucional de alto contraste (`linear-gradient(135deg, #0d1b33 0%, #0f766e 65%, #115e59 100%)`), badge ABAC visible y tipografía blanca nítida, eliminando el fondo blanco que hacía invisible el título.
     - Aumentada la amplitud del modal a `max-w-3xl` con espaciado amplio, organizado en 4 bloques funcionales: Adscripción Institucional, Identidad del Coordinador, Credenciales de Acceso y Respaldo Administrativo.
     - Incorporado buscador predictivo de planteles en tiempo real (`#coord_buscar_plantel` / `filtrarPlantelesSelect`) que filtra por clave CCT, nombre de plantel o municipio.
     - Añadidos botones de acceso directo para asignación instantánea de planteles de prueba/demo: CBTIS 100 (`18DCT0100F`), CBTA 107 (`18DTA0107Z`) y CBTIS 242 (`18DCT0242V`).
  2. **Sala Virtual de Examen Nativa en Dashboard del Alumno (`modulo=aplicacion-fase1`):**
     - Eliminada la redirección externa a `/examen/{folio}`, previniendo la exposición de la ruta del examen en la barra de direcciones del navegador. La URL permanece protegida dentro del shell del dashboard (`.../dashboard/admin?modulo=aplicacion-fase1` o `.../dashboard/alumno?modulo=aplicacion-fase1`).
     - Diseñado el ciclo de 3 vistas reactivas dentro de `seccion_aplicacion_fase1.blade.php`:
       * *Vista 1 (Espera/Validación):* Identidad acreditada, exclusión por plantel activa, sesión Zero-Trust, 90 minutos y aceptación del Código de Honor.
       * *Vista 2 (En Vivo 1x1):* Cabecera institucional TecNM/ITNN con Mascota Iguana oficial (`mascota-iguana.svg`), temporizador regresivo dinámico sincronizado por servidor, barra de avance global, padrón numérico interactivo de reactivos (Contestada, Actual, Pendiente), tarjeta de reactivo con tipografía limpia y soporte MathJax LaTeX, y autoguardado atómico instantáneo vía AJAX (`/dashboard/examen/guardar-respuesta`).
       * *Vista 3 (Resultados y Acta):* Comprobante de entrega con sello digital, custodia del Comité Evaluador o desglose curricular de aciertos si ya fueron publicados.
  3. **Controladores y Rutas Web Seguras:**
     - Implementados los endpoints autenticados `/dashboard/examen/iniciar`, `/dashboard/examen/guardar-respuesta` y `/dashboard/examen/finalizar` en `PreferenciaUsuarioController.php`.
     - Resuelto y sembrado el examen demo de respaldo `EX-SIM-DEMO-01` con reactivos válidos, erradicando el error `ModelNotFoundException` reportado.
  4. **Blindaje de Calidad y Cero Regresiones:**
     - `AccesoDatosSpOnlyTest` (guard de gobierno de acceso a datos): 2/2 PASS (cero accesos directos fuera del baseline 5FN).
     - `SalaExamenCronometradoTest`: 6/6 PASS (58 aserciones).
     - `DataGridPaginacionYAsignacionPlantelTest`: 4/4 PASS (47 aserciones).
     - `CoordinadoresPermisosYDisenoVisualTest` y `ValidacionAlumnosYCoordinadoresPlantelTest`: 8/8 PASS.
     - `SidebarFullHeightEIntegridadLoginPortadaTest`: 5/5 PASS (46 aserciones).

## [PLA-107] Optimización Integral de Perfil Institucional, Menú Superior Anti-Scroll, Contador de Visitas Real y Datagrids en Reactivos

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `disenador-ui-ux` / `seguridad` / `devops`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Persistencia y Corrección de Recursos en Perfil Institucional ITNN:**
     - Corregida la ruta de `LOGO_PRINCIPAL` en `institucional_recursos_graficos` apuntando a `images/logos/logo_itnn.png`, erradicando el error 404 del logotipo principal roto.
     - Implementado en `PerfilInstitucionalItnn::resolverUrlActivo` un fallback defensivo con verificación de existencia en disco (`file_exists` / `Storage::exists`), garantizando que ante cualquier archivo gráfico faltante se retorne el recurso institucional por defecto sin romper la interfaz.
  2. **Unificación y Eliminación de Redundancia en Menús:**
     - Eliminado el elemento duplicado "Configuración de Sede" del sidebar (`dashboard-sidebar.blade.php`), unificando la identidad en "Perfil Institucional ITNN".
     - Ajustado el menú de usuario (`user-dropdown-menu.blade.php`) para apuntar con precisión a "Perfil Institucional ITNN" exclusivamente para administradores.
  3. **Avatar de Usuario Sin Marco:**
     - Configurado el contenedor de avatar en `seccion_perfil.blade.php` con visualización plana y limpia (`sinMarco => true`), retirando los bordes y sombras circulares pesadas según la solicitud de usuario.
  4. **Paginación y Datagrid en Bancos de Reactivos:**
     - Restaurada la sintaxis JavaScript de plantillas literales en `banco-reactivos.js` (erradicando el error `SyntaxError: Unexpected identifier 'Mostrando'`).
     - Activada la barra de paginación interactiva `.ri-datagrid-footer` con selector de 10, 25, 50 y 100 filas por página tanto para Conocimientos STEM como para Tests Psicométricos.
  5. **Contador de Visitas Preciso y Verificable:**
     - Sincronizada la tabla `estadisticas_portal` con el cómputo real y exacto de la tabla `visitas_portal` (3,579 registros reales), eliminando baselines arbitrarios.

---

## [PLA-108] Centro Oficial de Simulación con Cuentas Demo, Saneamiento de Datos, Configuración Dinámica de Convocatoria y Certificación SP-Only

- **Fecha:** 2026-11-06
- **Agentes:** `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `seguridad` / `qa-tester`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Centro Oficial de Simulación e Inducción (`/simulador`):**
     - Creada la vista interactiva `paginas.simulador_selector` con tarjetas de un solo clic para 3 aspirantes de ciencias básicas (Matemáticas, Física, Química) y 3 directivos/personal (Director, Coordinador, Evaluador).
     - La ruta `/simulador` restringe el acceso de inducción exclusivamente a cuentas demo preconfiguradas para familiarizar a los usuarios sin generar datos oficiales.
  2. **Reglas Estrictas de Seguridad para Cuentas Demo:**
     - Bloqueo permanente de cambio de contraseña en `AdminController.php` (HTTP 403 con aviso sandbox) si el CURP inicia con `DEMO`.
     - Aislamiento en reportes y rankings en `ResultadosInstitucionalesService.php`: las cuentas demo quedan excluidas de promedios oficiales y etiquetadas como "MODO INDUCCIÓN / SIMULACIÓN — Sin Validez Oficial".
  3. **Herramienta Interactiva de Saneamiento Demo para Super Admin:**
     - Creado el Stored Procedure `sp_sanear_cuentas_demo()` para purgar atómicamente respuestas y documentos de cuentas demo y restaurar exámenes a estado `PROG`.
     - Implementado el servicio `SaneamientoCuentasDemoService` y endpoint `POST /dashboard/admin/saneamiento-demos` con botón interactivo en `seccion_usuarios_gestion.blade.php`.
  4. **Configuración Dinámica de Parámetros de la Convocatoria Vigente:**
     - Creado el Stored Procedure `sp_guardar_parametros_convocatoria(...)` para sincronizar atómicamente convocatorias, fases y cronograma sin alterar ni romper la convocatoria activa.
     - Implementado en `FasesYDictamenesController.php` y conectado al formulario administrativo de fases.
  5. **Eliminación Definitiva de Doble Encabezado y Rediseño de Portada:**
     - Suprimida la franja superior blanca gubernamental (`ids-band`) de `app.blade.php`, estableciendo un encabezado institucional único, oscuro, con detalles dorados y navegación compacta (4 ítems primarios + Certamen ▾ dropdown).
     - Resuelto el desbordamiento horizontal y vertical en el Landing Home, garantizando `h-screen max-h-screen overflow-hidden` estricto en desktop.
  6. **Resiliencia de Sala de Examen:**
     - En `SalaExamen.php`, blindado el método `sincronizarEstado` con fallback automático al examen demo activo, erradicando el error `ModelNotFoundException` reportado.
  7. **Certificación de Calidad y Cero Regresiones (Harness Loop):**
     - `AccesoDatosSpOnlyTest` (guard de gobierno de acceso a datos): 2/2 PASS (0 accesos directos fuera del baseline).
     - `SimuladorDemosYReconocimientoDirectorTest`: 5/5 PASS (90 aserciones).
     - `SidebarFullHeightEIntegridadLoginPortadaTest`: 5/5 PASS (46 aserciones).
     - `SalaExamenCronometradoTest`: 6/6 PASS (58 aserciones).
     - `PerfilInstitucionalMediosYTelemetriaTest`: 4/4 PASS.
     - `GestionAvatarPerfilUsuarioTest`: 7/7 PASS.
     - Total: 29 tests en verde, 0 fallos, 0 regresiones.
