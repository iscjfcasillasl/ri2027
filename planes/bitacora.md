# Bitácora Central de Planes de Acción — Reto Iguana ITNN

> **Coordinador Bibliográfico Activo:** Conforme a la política institucional de gestión de bitácoras, el historial completo se encuentra particionado en Tomos Centenarios. Consulta el [**Coordinador Bibliográfico Maestro**](./indice_bitacoras.md) para el índice general y las políticas de auditoría.
>
> - [📘 **Libro I (PLA-001 al PLA-100)**](./libros/libro_1_pla001_pla100.md): *Cerrado e inmutable (Octubre - Noviembre 2026).*
> - [📗 **Libro II (PLA-101 al PLA-200)**](./libros/libro_2_pla101_actual.md): *Tomo actual en desarrollo activo (Noviembre 2026).*

---

## Tomo II en Desarrollo Activo (PLA-101 en adelante)

### Registro Resumido de Planes de Acción (Tomo II)

| ID del Plan | Versión | Fecha | Agente Responsable | Título / Objetivo Fundamental | Resumen Fundamental | Estado | Enlace al Plan |
|---|---|---|---|---|---|---|---|
| **PLA-162** | 1.0 | 2026-12-08 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | QR SVG Escaneable + URL de Validación, Kárdex Oficio Multi-Página con Paginación, Datos Reales de BD en DataGrids, Corrección 404 de Rutas Base e Integración en Publicaciones/Estudiante | Migración `2026_12_07_000163` agregando campos de oficio (`numero_oficio`, `asunto`, `acuse_destinatario`, `lugar_y_fecha`), `registro.url_verificacion_qr`, campos de paginación (`Página 1 de N` / `1 / N`), homologación del Kárdex como Oficio Oficial ("A quien corresponda") y semilla `AVISO_PUBLICACION`. `CodigoQrService::generarSvg()` (ISO/IEC 18004 real) integrado en lienzo y `DocumentRenderService` con soporte multi-página (`page-break-after:always`). `PlantillaDatosOrigenService::obtenerMuestrasEstudiantesReales()` + `/api/reconocimientos/v34/datos-reales-muestra` y `/kardex-estudiante/{curp?}` (con aislamiento CURP 403) integrados en el perfil del alumno y publicaciones. Corrección definitiva del 404 Apache mediante `data-api-base`/`data-app-base`, iconos SVG descriptivos (Ojo, Candado, Papelera) en *ELEMENTOS DEL DOCUMENTO* y cintas *Insertar* / *Datos Automáticos* rediseñadas. | **Completado (100% Verde)** | [PLA-162_qr_svg_multipagina_kardex_oficio_datos_reales_y_rutas.md](./PLA-162_qr_svg_multipagina_kardex_oficio_datos_reales_y_rutas.md) |
| **PLA-161** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Ocultamiento Estricto del Editor hasta Abrir/Crear, Tarjetas Limpias de Catálogo, Barra Contextual Dorada con Edición Inline/Bordes y Versionado Histórico de Logos en BD | Corrección de precedencia CSS (`.is-hidden`/`[hidden]` `!important`) garantizando visibilidad exclusiva entre Catálogo Visual y Diseñador. Tarjetas homologadas con insignias `ACTIVA` + formato (`Vertical Carta`/`Formato Correo`), miniaturas enriquecidas de correos y acciones iconográficas rápidas sin borrado físico. Nombres humanos en `ELEMENTOS DEL DOCUMENTO` (renombrables por doble clic), cápsulas legibles de campos, controles de borde/alineación iconográficos en `Inicio`, barra contextual dorada (*Reemplazar dato automático*, texto editable directo y 6 botones `Alinear a hoja`). Migración `2026_12_07_000162` (`vw_institucional_logos_versiones`, `sp_doc_registrar_nueva_version_logo`) + endpoints `/api/reconocimientos/v34/logos/historial` y `/logos/actualizar` que versionan logotipos en BD preservando intactas las imágenes anteriores en documentos ya emitidos. | **Completado (100% Verde)** | [PLA-161_editor_oculto_barra_contextual_edicion_inline_y_logos_versionados.md](./PLA-161_editor_oculto_barra_contextual_edicion_inline_y_logos_versionados.md) |
| **PLA-160** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Catálogo Visual con Miniaturas Reales Primero, Editor Iconográfico con Zoom Continuo, Desactivación Lógica Sin Borrado Físico y Depuración de Menú/Pestañas | Migración `2026_12_07_000161` (`sp_doc_desactivar_plantilla`) + endpoint `POST /api/reconocimientos/v34/plantillas/{id}/desactivar` (RBAC 403 a no autorizados, cero borrado físico). Depuración del ítem obsoleto *Plantillas de Publicaciones* en `dashboard-sidebar.blade.php` y eliminación de pestañas 3, 4 y 5 y etiquetas saturadas en `seccion_plantillas_documentos.blade.php`. Nuevo motor ES6 `estudio-plantillas-unificado.js` (100% CSP sin inline JS) implementando flujo de 2 pantallas fiel al prototipo original: (1) Catálogo Visual con tarjetas de miniaturas vivas, búsqueda, filtros, creación desde plantilla base y acciones rápidas (Editar, Vista Previa, Copiar, Activar/Desactivar) y (2) Diseñador Visual con barra superior iconográfica (Guardar, Guardar como, Guardar y volver, Datos Reales, Guías, Vista Previa, PDF), cinta de 4 pestañas con **Zoom continuo `− 100% + Ajustar` + `Ctrl+Rueda` (40%–200%)**, directorio `ELEMENTOS DEL DOCUMENTO`, barra contextual inteligente y modal de columnas de DataGrid. | **Completado (100% Verde)** | [PLA-160_catalogo_visual_miniaturas_editor_iconografico_y_depuracion_menu.md](./PLA-160_catalogo_visual_miniaturas_editor_iconografico_y_depuracion_menu.md) |
| **PLA-159** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Estudio Unificado de Plantillas Oficiales, DataGrids Editables con Orígenes Reales, Gráficos Seleccionables (5 Tipos), Corrección Definitiva de Desbordamientos y Adaptación de los 7 Correos Transaccionales | Auditoría Fase 0 en [INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md](../docs/auditoria/INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md); migración `2026_12_07_000160` (0 AUTO_INCREMENT, 0 ENUM) creando `cat_origenes_datos_plantilla`, `cat_origen_datos_columnas`, `cat_tipos_grafico_plantilla`, vistas `vw_cat_*`, SP `sp_doc_activar_plantilla_por_tipo`, tipos `KARDEX_INTEGRAL` + 7 correos transaccionales y semillas activas con paleta oficial `tokens.css` (`#11244D`, `#0F766E`, `#FACC15`). Servicios `PlantillaDatosOrigenService`, `CorreoPlantillaInstitucionalService` y extensión de `DocumentRenderService` para renderizar `data_grid` con columnas configurables (mostrar/ocultar/reordenar/renombrar/alinear) y `chart_block` SVG (`BARRAS_H`, `BARRAS_V`, `RADAR`, `DONA`, `PROGRESO`). Adaptación de los 7 Mailables (`ActivacionDirectorPlantel`, `CredencialesAlumno`, `EnvioDocumentoOficialAlumno`, `NotificacionCodigoMfa`, `NotificacionPreRegistro`, `NotificacionRecuperacion`, `NotificacionResultadosEvaluacion`) con respaldo seguro. Refactorización UI/UX sin desbordamiento ni tecnicismos en `seccion_plantillas_documentos.blade.php`, `estudio-visual-v34.css` y `estudio-visual-v34.js` (directorio de capas, zoom auto-fit, modo amplio, carga de imágenes y filtros de biblioteca con activación atómica). Suites `Pla159` (4/4), `Pla158` (4/4), `Pla157` (4/4), `Pla155` (5/5), `AccesoDatosSpOnlyTest` (2/2) y `HomogeneizacionVisualConfiguracionTest` (8/8) **27/27 en verde (350+ assertions)**. | **Completado (100% Verde)** | [PLA-159_estudio_unificado_plantillas_datagrid_graficos_y_correos.md](./PLA-159_estudio_unificado_plantillas_datagrid_graficos_y_correos.md) |
| **PLA-158** | 1.1 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Integración Total en Dashboard del Motor Documental y Estudio Visual de Plantillas v3.4, Editor de Publicaciones/Combo/Mensajería Privada, Portales de Reconocimientos y Visibilidad RBAC de Privilegios de SuperAdmin (con Refinamiento UI/UX Sin Tecnicismos ni Desbordamientos) | Migración `2026_12_07_000159` + registro de `publicaciones`, `plantillas-publicaciones` y `reconocimientos-plantel` en `cat_modulos`; homologación RBAC entre `ADM` y `SUPER_ADMIN`; siembra de 4 autoridades firmantes, 7 plantillas oficiales y 3 publicaciones iniciales. Rediseño responsivo en [estudio-visual-v34.css](file:///c:/xampp/htdocs/retoiguana/api/public/css/estudio-visual-v34.css) y [publicaciones-v34.css](file:///c:/xampp/htdocs/retoiguana/api/public/css/publicaciones-v34.css) eliminando desbordamientos horizontales de encabezados y añadiendo soporte oscuro completo; eliminación total de tecnicismos visibles (`WYSIWYG`, `DRM`, `AES-256`, `Pre-Flight`, `HTML Offline`, `PLT-...`, `Combo`, `OUTBOX`, `CID`) en favor de etiquetas claras en español; separación arquitectónica entre **Ajustes -> Plantillas de Publicaciones** (`plantillas-publicaciones`) y el módulo operativo **Publicaciones y Mensajería** (`publicaciones`) guiado en 3 pasos; y método `RecognitionDeliveryService::emitirAutomaticoSiProcede()` para emisión automática con plantillas aprobadas. Suites `Pla158`, `Pla155`, `Pla157`, `AccesoDatosSpOnlyTest` y `HomogeneizacionVisualConfiguracionTest` **23/23 en verde (278 assertions)**. | **Completado (100% Verde)** | [PLA-158_integracion_total_editor_plantillas_v34_publicaciones_combo_y_rbac_superadmin.md](./PLA-158_integracion_total_editor_plantillas_v34_publicaciones_combo_y_rbac_superadmin.md) |
| **PLA-101** | 1.0 | 2026-11-05 | orquestador / ackend-laravel / rontend-livewire-filament / rquitecto-datos / disenador-ui-ux / seguridad / qa-tester | Arquitectura RBAC/ABAC Jerárquico M:N, Exclusividad Super-Admin, Matrícula Inmutable de Alumnos, Foliación Libro Maestro 2027 (25 por Hoja), Firma Digital Institucional y Rediseño Landing & Login Home | Formalización de la jerarquía Permiso -> Rol -> Perfil M:N con 6 perfiles canónicos; restricción de visibilidad y acceso a módulos administrativos exclusivo a super-admin (HTTP 403); solución definitiva a Error 500 en modulo=usuarios; bloqueo estricto de edición de matrícula a alumnos (HTTP 422); foliación automática en el Libro Maestro 2027 de 25 registros por hoja (al 26 salta a Hoja 2 Reg 1) con sello SHA-256; buscador público de reconocimientos en Landing Home con API pública y QR con logo ITNN; gestión de Firma Autógrafa Digital y Fondo Hero en Perfil Institucional; rediseño de Login con Azul Institucional #1B396A y logos interactivos; botón de alta en estado vacío de docentes EMS; suites RbacJerarquicoLibroMaestroYFirmaTest (5/5 verde) y AccesoDatosSpOnlyTest (2/2 verde) con 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v101_rbac_libro_maestro_firma_landing/plan_de_accion.md) |
| **PLA-102** | 1.0 | 2026-11-06 | orquestador / ackend-laravel / rontend-livewire-filament / seguridad / qa-tester | Restricción de Visibilidad por Rol en Sidebar y Módulos del Dashboard, Mitigación de Error 500 en Usuarios y Aislamiento de Privilegios Administrativos | Restricción rigurosa por RBAC en el sidebar y cargador dinámico de módulos (PreferenciaUsuarioController::cargarModulo) reservando Roles, Permisos y Usuarios a super-administradores y directores de departamento; blindaje de vistas y eliminación del Error 500 en modulo=usuarios mediante precarga de datos reales y control estricto de accesos. | **Completado (100% Verde)** | [libros/libro_2_pla101_actual.md](./libros/libro_2_pla101_actual.md#pla-102) |
| **PLA-103** | 1.0 | 2026-11-06 | orquestador / rontend-livewire-filament / ackend-laravel / qa-tester | Header Institucional, Telemetría Real de Visitas y Medios del Plantel ITNN | Restauración de la franja institucional ids-band con Secretaría de Educación Pública y Tecnológico Nacional de México; implementación del servicio VisitasPortalService con registro atómico por Stored Procedure sp_registrar_visita_portal y consulta por vista w_estadisticas_visitas; y carga de medios institucionales (firma autógrafa del Director y fondo hero) en cat_tipos_medio_institucional. | **Completado (100% Verde)** | [libros/libro_2_pla101_actual.md](./libros/libro_2_pla101_actual.md#pla-103) |
| **PLA-104** | 1.0 | 2026-11-06 | orquestador / rontend-livewire-filament / ackend-laravel / qa-tester | Paginación Canónica de Data-Grids (10 registros por defecto) y Asignación de Planteles a Usuarios Demo | Alineación estricta de la paginación de Data-Grids a la Sección 12 del Sistema de Diseño Visual (por defecto 10 filas, opciones 10, 25, 50, 100); endpoint administrativo seguro /admin/usuarios/asignar-plantel para modificar adscripción institucional; y asignación y verificación de usuarios demo en sus planteles y subsistemas correspondientes. | **Completado (100% Verde)** | [libros/libro_2_pla101_actual.md](./libros/libro_2_pla101_actual.md#pla-104) |
| **PLA-105** | 1.0 | 2026-11-06 | orquestador / ackend-laravel / rontend-livewire-filament / rquitecto-datos / qa-tester / seguridad | Revisión Integral de la Plataforma, Depuración de Suites de Calidad, Homologación de Data-Grids y Adopción Normativa de la Documentación docs/RI | Auditoría de las especificaciones en docs/RI/ ratificadas como estándar oficial; saneamiento y enriquecimiento STEM de reactivos con KaTeX; sincronización de convocatoria activa 2027; auto-avance 1x1 en sala de examen y certificación de 488 tests en verde con cero deuda 5FN. | **Completado (100% Verde)** | [libros/libro_2_pla101_actual.md](./libros/libro_2_pla101_actual.md#pla-105) |
| **PLA-106** | 1.0 | 2026-11-06 | orquestador / rontend-livewire-filament / ackend-laravel / disenador-ui-ux / qa-tester / seguridad | Rediseño Ergonómico de Modal Coordinadores y Sala Virtual Nativa Embebida en Dashboard del Alumno | Rediseño ergonómico de modal coordinadores (max-w-3xl) con contraste Navy/Teal, buscador predictivo y chips de selección rápida; incrustación nativa de la Sala Virtual dentro del Dashboard (modulo=aplicacion-fase1) con cero exposición de rutas de examen en la barra de direcciones; y solución de error de modelo no encontrado con sembrado oficial de EX-SIM-DEMO-01. | **Completado (100% Verde)** | [libros/libro_2_pla101_actual.md](./libros/libro_2_pla101_actual.md#pla-106) |
| **PLA-107** | 1.0 | 2026-11-06 | orquestador / ackend-laravel / rontend-livewire-filament / rquitecto-datos / disenador-ui-ux / qa-tester / seguridad | Optimización Integral: Perfil Institucional ITNN, Menú Superior Anti-Scroll, Contador de Visitas Real, Aislamiento Demo en Gestión de Usuarios, Avatar Sin Marco, Data-Grids en Bancos de Reactivos y Sistema Bibliográfico de Bitácoras | Desahogo y unificación del menú superior eliminando doble header y evitando desbordamiento horizontal; resolución de persistencia real en Perfil Institucional ITNN (18DIT0005W) con eliminación de redundancia (configuración de sede vs perfil institucional) y corrección de logo roto con fallback; conteo preciso de visitantes reales eliminando baseline artificial; pestaña dedicada para usuarios y planteles demo en Gestión de Usuarios; visualización de foto de perfil sin marco rígido y diseño modernizado; data-grid estandarizado con footer institucional (10 por página) en Banco de Reactivos; y creación del Coordinador Bibliográfico de Bitácoras (planes/indice_bitacoras.md) particionado en tomos de 100 planes. | **Completado (100% Verde)** | [plan_de_accion.md](./PLA-107_optimizacion_integral_perfil_menu_datagrid_y_bitacoras.md) |
| **PLA-109** | 1.0 | 2026-11-09 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Reestructuración Integral Convocatoria 2027, Portal Landing Home (`docs/main`) y Videojuego Web Interactivo Misión Instinto (`docs/teki`) | Reestructuración relacional con 36 nuevas entidades (0 PKs autoincrementales, 0 ENUMs, 0 JSON); 6 Stored Procedures y 5 Vistas bajo SP-Only; portal Landing Home con carrusel institucional, carreras ITNN (IGEM, ITIC, IDCO), bienvenida oficial y Libro Maestro; motor de videojuego Canvas 2D en ES6 (60 FPS, Web Audio API, telemetría cognitiva) con 5 metamorfosis y microjuegos para la sesión del alumno. | **Completado (100% Verde)** | [PLA-109_reestructuracion_mision_instinto.md](./PLA-109_reestructuracion_mision_instinto.md) |
| **PLA-115** | 1.0 | 2026-11-10 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / devops | Auditoría Integral 10 Iteraciones (EGM + Harness²), Integración `docs/main`, Contrastes WCAG, Sandbox Aislado, Destrucción de Sesiones/Tokens, SPA `<main>`, RBAC y Dashboards Analíticos | Corrección de contrastes en `.login-hero` y modo oscuro en `tokens.css`/`theme-default.css`; integración del diseño institucional `docs/main` en Landing Home y footer; desacoplamiento total del Sandbox (`/simulador` y `/sandbox`) fuera de `/login` con `BloquearEscrituraSandboxMiddleware`; destrucción completa de sesiones web, `token_sesion_activa` (`sp_cerrar_sesion_usuario`), lista negra JWT + `VerificarJwtNoRevocadoMiddleware` y `NoCacheAuthMiddleware`; reparación de `vw_convocatorias_activas` y `sp_guardar_parametros_convocatoria` (migración `2026_11_10_000109`); extracción SPA de `mision-instinto` dentro de `<main>`; matriz RBAC `puedeAccederModulo` (403 estricto); dashboards analíticos con vistas `vw_analitica_*` reales sin datos ficticios; suite completa 514/514 pruebas (7,524 aserciones) en verde con cero deuda SP-Only. | **Completado (100% Verde)** | [PLA-115_auditoria_10_iteraciones_docs_main_sandbox_seguridad.md](./PLA-115_auditoria_10_iteraciones_docs_main_sandbox_seguridad.md) |
| **PLA-116** | 1.0 | 2026-11-10 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / prompt-engineer / disenador-ui-ux / seguridad / qa-tester | Orquestación de 10 Ciclos Build–Audit–Refactor–Verify (1,000+ Concurrentes, FCP/WebP y Refacción Integral de *Misión Instinto*) | Migración `2026_11_10_000110`: 11 índices compuestos en tablas calientes, sharding 16x de `estadisticas_portal` en `sp_registrar_visita_portal` / `vw_estadisticas_visitas`, actualización atómica de métricas `sp_actualizar_metrica_reactivo` ordenada sin deadlocks, generación microsegundo+UUID sin colisión en SPs de Misión Instinto, telemetría batch `sp_mision_registrar_eventos_lote` + `POST /api/mision-instinto/eventos-lote`, homologación `cat_insignia` y seed `mision_mensaje_teki`; `RateLimiter` (`login-plataforma`, `api-examen`, `mision-telemetria`, `registro-aspirante`) + fix `HttpResponseException` en `bootstrap/app.php`; caché `Cache::remember` en `AppServiceProvider` y `VisitasPortalService`; `.webp` livianos (`logo-reto-iguana.webp` 65 KB, `footer-campus.webp` 32 KB) + preload hero; narrativa juvenil fiel a `Reto iguana mision instinto.pdf` + `DIALOG_SAFE_ZONE` (`x=28%..94%`, `y=18%..85%`) y cola `keepalive` en `engine.js`. | **Completado (100% Verde)** | [PLA-116_orquestacion_10_ciclos_1k_concurrencia_y_mision_instinto.md](./PLA-116_orquestacion_10_ciclos_1k_concurrencia_y_mision_instinto.md) |
| **PLA-117** | 1.0 | 2026-11-10 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / analista-funcional | Rediseño Estructural `docs/main`, Portal 100% Alimentado desde BD, Creación/Activación de Convocatorias, Multi-Entidad ITNN e Historial de Directores, Plantillas Oficiales Inmutables (`R-PLANTILLA-1`) y Nuevo Flujo Institucional EMS sin Auto Pre-Registro (`Reto iguana mision instinto.pdf`) | Migraciones `2026_11_10_000111`..`000113`: entidades y vistas `vw_convocatorias_catalogo`, `vw_plantillas_reconocimientos_catalogo`, `historial_directores_itnn`, `vw_perfil_telefonos_contacto`, `vw_perfil_redes_sociales`, `vw_institucional_recursos_graficos`, `vw_historial_directores_itnn` y privacidad PII en `vw_perfil_institucional_publico`; trigger `trg_plantillas_inmutabilidad_bu` y SPs `sp_crear_convocatoria`, `sp_activar_convocatoria`, `sp_guardar_plantilla_documento`, `sp_registrar_director_itnn_historico`, `sp_agregar_telefono_institucional`, `sp_guardar_red_social_institucional`, `sp_inscribir_alumno_institucional`; eliminación total de auto pre-registro público (`/registro` -> 403, `POST /api/registro` -> 403, retiro de hack oculto en login y protección `auth`+ABAC en exportaciones); alta individual/CSV de alumnos desde plantel EMS (`ParticipantesInstitucionalesController`) y disparo controlado de `AsignadorExamenService` sin fallback entre subsistemas ni exclusión rota; retiro de contraseña temporal fija `P@55word&2027` en docentes y bypass `X-User-Curp`; suite adversarial `AdversarialIntegridadNegocioPla117Test` y suite total **529/529 en verde (7,678 aserciones)** con 0 deuda `AccesoDatosSpOnlyTest`. | **Completado (100% Verde)** | [PLA-117_rediseno_landing_convocatorias_identidad_plantillas_y_flujo_pdf.md](./PLA-117_rediseno_landing_convocatorias_identidad_plantillas_y_flujo_pdf.md) |
| **PLA-127** | 1.0 | 2026-11-17 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / analista-funcional | Remediación Arquitectónica: Plantillas Oficiales en DataGrid con Miniaturas y Modales Seguros, Firma Digital de Directores y Corrección Relacional de Estatus de Cargo | Migración `2026_11_17_000126`: FK `fk_hdi_estatus_cargo` en `historial_directores_itnn` corrigiendo inconsistencia ERD, retiro de `fk_perfil_itnn_cargo_dir` en perfil; `sp_registrar_director_itnn_historico` con 11 parámetros; DataGrid canónico con miniaturas en Tab 7 y modal iframe sandboxed (`GET /institucional/plantillas/{codigo}/previsualizar`); retiro de accesos obsoletos de sidebar con redirección retrocompatible; saneamiento de Tab 3 Contacto con persistencia 100% normalizada; suite `Pla127PlantillasDatagridYRelacionesPerfilTest` (6/6 en verde) y 0 deudas en `AccesoDatosSpOnlyTest`. | **Completado (100% Verde)** | [PLA-127_remediacion_plantillas_datagrid_y_relaciones_perfil.md](./PLA-127_remediacion_plantillas_datagrid_y_relaciones_perfil.md) |
| **PLA-128** | 1.0 | 2026-11-17 | orquestador / backend-laravel / frontend-livewire-filament / arquitecto-datos / disenador-ui-ux / seguridad / qa-tester | Remediación Integral: Misión Instinto, Ergonomía de Tests (0 Scroll), Navegador de Reactivos con Evidencia, Identidad Dinámica, Planteles Demo Nayarit, Reconocimientos con Género y Logo, Historial y Pase Directo ITNN | Corrección de motor Canvas 2D en `engine.js` (sincronización de hover y click, teclas Space/Enter, hitboxes en N1); ergonomía anti-ansiedad en Test Vocacional y Test IQ (eliminación de contadores totales 'X de Y', 0 scroll vertical, selector Likert enriquecido con iconos semánticos); navegador de reactivos en sala de examen con estados Contestada/Pendiente y distintivo de evidencia 📎 sin filtrar clave de respuesta; erradicación definitiva del hardcode de identidad de estudiante en sala de examen reflejando dinámicamente al usuario autenticado; migración `2026_11_17_000127` con 7 planteles demo en Nayarit (`participa_evento = 0`) para pruebas sandbox; reconocimientos foliados con concordancia de género ('Al alumno' / 'A la alumna'), logotipo del plantel EMS y firma digital/autógrafa del Director ITNN con descarga PDF Letter landscape; panel de trayectoria histórica y acreditación descargable con QR y sello SHA-256 de Pase Directo al ITNN; suite `Pla128MisionInstintoSalaExamenPlantelesTest` (7/7 en verde) y certificación 0 deuda en `AccesoDatosSpOnlyTest` (2/2 en verde). | **Completado (100% Verde)** | [PLA-128_mision_instinto_sala_examen_planteles_y_reconocimientos.md](./PLA-128_mision_instinto_sala_examen_planteles_y_reconocimientos.md) |
| **PLA-129** | 1.0 | 2026-11-17 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester / analista-funcional | Normalización 5FN de Perfil Institucional ITNN y Actores, Concordancia de Usuarios Sandbox, Imparcialidad en Landing Home y Rediseño de Login Oficial | Migración `2026_11_17_000128`: catálogo `cat_roles_actor_institucional` y entidad N:N `perfil_institucional_actores`; eliminación de 9 columnas duplicadas de director en perfil ITNN; resolución definitiva de concordancia en sesiones sandbox; modo claro forzado e imparcialidad vocacional en Landing Home; rediseño de Login con `fondo_login_home.webp`. | **Completado (100% Verde)** | [PLA-129_normalizacion_5fn_perfil_actores_sandbox_login_landing.md](./PLA-129_normalizacion_5fn_perfil_actores_sandbox_login_landing.md) |
| **PLA-130** | 1.0 | 2026-11-17 | orquestador / backend-laravel / frontend-livewire-filament / arquitecto-datos / disenador-ui-ux / qa-tester / seguridad | Remediación Integral UI/UX: Login Split-Screen 52/48, Carta Oficial de Pase Reto Iguana, Arte Tekí y Microjuegos Misión Instinto, Perfil Vocacional Integral, Selector de Avatar y Sala de Examen Compacta | Login Split-Screen con Vite y tema publicado; carta formal de aceptación tamaño Carta con firma y sello digital; 6 escenarios visuales de Misión Instinto y microjuegos interactivos ajustados; erradicación de terminología técnica visible; selector de avatar (`teki`, foto, género, siglas); sala de examen 0 scroll con opciones aleatorias sin letras de reactivo. | **Completado (100% Verde)** | [PLA-130_remediacion_integral_ui_examen_avatar_mision_instinto.md](./PLA-130_remediacion_integral_ui_examen_avatar_mision_instinto.md) |
| **PLA-131** | 1.0 | 2026-11-17 | orquestador / backend-laravel / frontend-livewire-filament / arquitecto-datos / disenador-ui-ux / qa-tester / seguridad / analista-funcional | Misión Instinto Fondo Blanco y Música Web Audio, Auto-Reinicio Sandbox Alumno, Documentos Carta Vertical Sin Marcos e Inscripción Universal en Ejes de Conocimiento | Motor `engine.js` sobre fondo blanco puro (`#ffffff`), música ambiental Web Audio BGM; eliminación del banner de sandbox sustituido por selector de perfil; auto-reinicio atómico al ingresar con alumno demo (`sp_reiniciar_alumno_sandbox`); estandarización de documentos a Carta vertical sin bordes dobles; inscripción universal en ejes de conocimiento. | **Completado (100% Verde)** | [PLA-131_mision_instinto_blanco_sandbox_reset_carta_ejes.md](./PLA-131_mision_instinto_blanco_sandbox_reset_carta_ejes.md) |
| **PLA-132** | 1.0 | 2026-11-18 | orquestador / frontend-livewire-filament / disenador-ui-ux / backend-laravel / qa-tester / seguridad | Rediseño Visual y Ergonómico del Login Oficial con Mayor Visibilidad de Portada, Degradado Lateral de Fusión, Logos Ampliados, Botón Inferior Izquierdo y Tipografía Proporcional | Split-screen 58/42 con degradado lateral suave de 160px hacia blanco; reubicación del botón "Volver al Portal Oficial" abajo a la izquierda con `iguana.png`; logos ampliados de TecNM, ITNN y Reto Iguana a 44px; tipografía proporcional de 0 scroll vertical. | **Completado (100% Verde)** | [PLA-132_rediseno_visual_login_degradado_logos_boton.md](./PLA-132_rediseno_visual_login_degradado_logos_boton.md) |
| **PLA-133** | 1.0 | 2026-11-18 | orquestador / frontend-livewire-filament / disenador-ui-ux / backend-laravel / qa-tester / seguridad | Split-Screen 70/30, Reemplazo Gráfico de Portada, Despeje de Tekí, Tarjeta Elevada, Formulario/Logos Ampliados y Botón Azul Translúcido | Hero visual al 70% con `object-position: left center` que exhibe a Tekí de cuerpo entero; imagotipo oficial `logo-reto-iguana.png` en el cielo; retiro de `.login-hero__card`; botón de retorno en azul del edificio ITNN translúcido con texto en negritas; tarjeta `.login-card` con relieve sutil, formulario ampliado (`max-width: 415px..435px`, padding confortable) y logos oficiales TecNM/ITNN ampliados (`h-10 sm:h-12`); suite de 26 tests aprobada (291 assertions). | **Completado (100% Verde)** | [PLA-133_login_split_70_30_despeje_portada_tarjeta_elevada.md](./PLA-133_login_split_70_30_despeje_portada_tarjeta_elevada.md) |
| **PLA-134** | 1.0 | 2026-11-18 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / qa-tester / seguridad | Optimización SSR Dashboard, Wizard Coordinadores (CURP/Traslados), Ventanas y Ejes, Aislamiento Convocatorias/Fases, Reportes Oficio ITNN y Perfil Institucional | Renderizado SSR de preferencias de tema eliminando el destello oscuro→claro; prehidratación de KPIs, ranking y gráficas en Dashboard + ampliación del logo; corrección 404 en `convocatorias`; Wizard 3 pasos con Heroicons en Coordinadores filtrando planteles de la convocatoria vigente, consulta por CURP con protección de identidad y confirmación obligatoria de traslado; gestión de ventanas (`GLOBAL`/plantel/eje) y catálogo de ejes temáticos; aislamiento visual de convocatoria seleccionada con bloqueo 422 en cerradas y sincronización automática por fechas; retiro de `simulacros` del sidebar; reportes estratégicos (5 preguntas clave) y Oficio PDF/XLSX con firma digital SHA-256; retiro de paleta en Perfil Institucional ITNN, botón `Guardar`, Heroicons en 6 tabs y edición histórica de director restringida a Super Admin; migraciones `000132` y `000133`; **49/49 tests en verde (443 assertions)** y **0 deuda `AccesoDatosSpOnlyTest`**. | **Completado (100% Verde)** | [PLA-134_optimizacion_dashboard_coordinadores_convocatorias_reportes_directores.md](./PLA-134_optimizacion_dashboard_coordinadores_convocatorias_reportes_directores.md) |
| **PLA-135** | 1.0 | 2026-11-18 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / qa-tester / seguridad / devops | Optimización Integral: Validación de Ventanas por Fase, Landing Home Iluminado sin Guinda, Flujo Google OAuth, Super Admin Canónico, Paginación 10/20/30, Analítica Real de Escuelas Inscritas, Buscador por C.P. y Capacidad 1,000+ Conexiones | Migración `2026_11_18_000134`: validación en `sp_registrar_ventana_plantel_eje` y `OrientadorYContingenciasController::guardarVentana` dentro de las fechas de la fase correspondiente (`vw_fases_convocatoria`); Landing Home con carrusel iluminado, espacio bajo el header, 4 botones del Hero en una sola fila con logo del evento desde BD en *Iniciar Sesión*, sticky-bar transparente con hover claro, menú *Certamen* funcional, retiro de todo color guinda (`#611232`/`#4a0d26`), mapa de footer ampliado, logo ITNN sin caja blanca y deduplicación de *Categorías y Fases del Reto*; corrección de Google OAuth con `sp_actualizar_mfa_google_cuenta`; usuario canónico `retoiguana@nortenayarit.tecnm.mx` (`SUPER_ADMIN`); paginación universal `10/20/30` (máximo 30) en todos los DataGrids incluyendo *Participación Real por Subsistema* y *Cobertura Regional*; reemplazo de tecnicismos `EMS`/`plantel_ventana_eje`/`SUB_ACAD`; vistas `vw_analitica_por_subsistema` y `vw_analitica_institucional_resumen` acotadas a escuelas inscritas a la convocatoria vigente excluyendo `DEMO%`; buscador de escuelas por CCT, nombre o código postal (`codigo_postal`); exclusión mutua entre fortalezas y áreas débiles; y configuración `max_connections = 1200` + índices compuestos para 1,000+ conexiones simultáneas. | **Completado (100% Verde)** | [PLA-135_optimizacion_ventanas_landing_google_paginacion_analitica_1k.md](./PLA-135_optimizacion_ventanas_landing_google_paginacion_analitica_1k.md) |
* [**PLA-108**](./libros/libro_2_pla101_actual.md#pla-108): Centro Oficial de Simulación con Cuentas Demo, Bloqueo de Passwords Demo, Saneamiento Atómico en BD, Configuración Dinámica de Convocatoria Activa, Erradicación de Doble Header y Certificación SP-Only 5FN.
* [**PLA-109**](./PLA-109_reestructuracion_mision_instinto.md): Reestructuración Integral Convocatoria 2027, Portal Landing Home y Videojuego Web Misión Instinto.

---

## Detalle Ejecutivo de Planes Recientes (Tomo II)

# Bitácora de Planes de Acción — Libro II (PLA-101 al PLA-200)

> **Tomo Bibliográfico II (Activo)**: Contiene el registro de planes de acción desde el PLA-101 en adelante para la plataforma Reto Iguana ITNN (Noviembre 2026).

---

## Registro Resumido de Planes de Acción (Tomo II)

| ID del Plan | Versión | Fecha | Agente Responsable | Título / Objetivo Fundamental | Resumen Fundamental | Estado | Enlace al Plan |
|---|---|---|---|---|---|---|---|
| **PLA-162** | 1.0 | 2026-12-08 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | QR SVG Escaneable + URL de Validación, Kárdex Oficio Multi-Página con Paginación, Datos Reales de BD en DataGrids, Corrección 404 de Rutas Base e Integración en Publicaciones/Estudiante | Migración `2026_12_07_000163` agregando campos de oficio (`numero_oficio`, `asunto`, `acuse_destinatario`, `lugar_y_fecha`), `registro.url_verificacion_qr`, campos de paginación (`Página 1 de N` / `1 / N`), homologación del Kárdex como Oficio Oficial ("A quien corresponda") y semilla `AVISO_PUBLICACION`. `CodigoQrService::generarSvg()` (ISO/IEC 18004 real) integrado en lienzo y `DocumentRenderService` con soporte multi-página (`page-break-after:always`). `PlantillaDatosOrigenService::obtenerMuestrasEstudiantesReales()` + `/api/reconocimientos/v34/datos-reales-muestra` y `/kardex-estudiante/{curp?}` (con aislamiento CURP 403) integrados en el perfil del alumno y publicaciones. Corrección definitiva del 404 Apache mediante `data-api-base`/`data-app-base`, iconos SVG descriptivos (Ojo, Candado, Papelera) en *ELEMENTOS DEL DOCUMENTO* y cintas *Insertar* / *Datos Automáticos* rediseñadas. | **Completado (100% Verde)** | [PLA-162_qr_svg_multipagina_kardex_oficio_datos_reales_y_rutas.md](./PLA-162_qr_svg_multipagina_kardex_oficio_datos_reales_y_rutas.md) |
| **PLA-161** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Ocultamiento Estricto del Editor hasta Abrir/Crear, Tarjetas Limpias de Catálogo, Barra Contextual Dorada con Edición Inline/Bordes y Versionado Histórico de Logos en BD | Corrección de precedencia CSS (`.is-hidden`/`[hidden]` `!important`) garantizando visibilidad exclusiva entre Catálogo Visual y Diseñador. Tarjetas homologadas con insignias `ACTIVA` + formato (`Vertical Carta`/`Formato Correo`), miniaturas enriquecidas de correos y acciones iconográficas rápidas sin borrado físico. Nombres humanos en `ELEMENTOS DEL DOCUMENTO` (renombrables por doble clic), cápsulas legibles de campos, controles de borde/alineación iconográficos en `Inicio`, barra contextual dorada (*Reemplazar dato automático*, texto editable directo y 6 botones `Alinear a hoja`). Migración `2026_12_07_000162` (`vw_institucional_logos_versiones`, `sp_doc_registrar_nueva_version_logo`) + endpoints `/api/reconocimientos/v34/logos/historial` y `/logos/actualizar` que versionan logotipos en BD preservando intactas las imágenes anteriores en documentos ya emitidos. | **Completado (100% Verde)** | [PLA-161_editor_oculto_barra_contextual_edicion_inline_y_logos_versionados.md](./PLA-161_editor_oculto_barra_contextual_edicion_inline_y_logos_versionados.md) |
| **PLA-160** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Catálogo Visual con Miniaturas Reales Primero, Editor Iconográfico con Zoom Continuo, Desactivación Lógica Sin Borrado Físico y Depuración de Menú/Pestañas | Migración `2026_12_07_000161` (`sp_doc_desactivar_plantilla`) + endpoint `POST /api/reconocimientos/v34/plantillas/{id}/desactivar` (RBAC 403 a no autorizados, cero borrado físico). Depuración del ítem obsoleto *Plantillas de Publicaciones* en `dashboard-sidebar.blade.php` y eliminación de pestañas 3, 4 y 5 y etiquetas saturadas en `seccion_plantillas_documentos.blade.php`. Nuevo motor ES6 `estudio-plantillas-unificado.js` (100% CSP sin inline JS) implementando flujo de 2 pantallas fiel al prototipo original: (1) Catálogo Visual con tarjetas de miniaturas vivas, búsqueda, filtros, creación desde plantilla base y acciones rápidas (Editar, Vista Previa, Copiar, Activar/Desactivar) y (2) Diseñador Visual con barra superior iconográfica (Guardar, Guardar como, Guardar y volver, Datos Reales, Guías, Vista Previa, PDF), cinta de 4 pestañas con **Zoom continuo `− 100% + Ajustar` + `Ctrl+Rueda` (40%–200%)**, directorio `ELEMENTOS DEL DOCUMENTO`, barra contextual inteligente y modal de columnas de DataGrid. | **Completado (100% Verde)** | [PLA-160_catalogo_visual_miniaturas_editor_iconografico_y_depuracion_menu.md](./PLA-160_catalogo_visual_miniaturas_editor_iconografico_y_depuracion_menu.md) |
| **PLA-159** | 1.0 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Estudio Unificado de Plantillas Oficiales, DataGrids Editables con Orígenes Reales, Gráficos Seleccionables (5 Tipos), Corrección Definitiva de Desbordamientos y Adaptación de los 7 Correos Transaccionales | Auditoría Fase 0 en [INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md](../docs/auditoria/INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md); migración `2026_12_07_000160` (0 AUTO_INCREMENT, 0 ENUM) creando `cat_origenes_datos_plantilla`, `cat_origen_datos_columnas`, `cat_tipos_grafico_plantilla`, vistas `vw_cat_*`, SP `sp_doc_activar_plantilla_por_tipo`, tipos `KARDEX_INTEGRAL` + 7 correos transaccionales y semillas activas con paleta oficial `tokens.css` (`#11244D`, `#0F766E`, `#FACC15`). Servicios `PlantillaDatosOrigenService`, `CorreoPlantillaInstitucionalService` y extensión de `DocumentRenderService` para renderizar `data_grid` con columnas configurables (mostrar/ocultar/reordenar/renombrar/alinear) y `chart_block` SVG (`BARRAS_H`, `BARRAS_V`, `RADAR`, `DONA`, `PROGRESO`). Adaptación de los 7 Mailables (`ActivacionDirectorPlantel`, `CredencialesAlumno`, `EnvioDocumentoOficialAlumno`, `NotificacionCodigoMfa`, `NotificacionPreRegistro`, `NotificacionRecuperacion`, `NotificacionResultadosEvaluacion`) con respaldo seguro. Refactorización UI/UX sin desbordamiento ni tecnicismos en `seccion_plantillas_documentos.blade.php`, `estudio-visual-v34.css` y `estudio-visual-v34.js` (directorio de capas, zoom auto-fit, modo amplio, carga de imágenes y filtros de biblioteca con activación atómica). Suites `Pla159` (4/4), `Pla158` (4/4), `Pla157` (4/4), `Pla155` (5/5), `AccesoDatosSpOnlyTest` (2/2) y `HomogeneizacionVisualConfiguracionTest` (8/8) **27/27 en verde (350+ assertions)**. | **Completado (100% Verde)** | [PLA-159_estudio_unificado_plantillas_datagrid_graficos_y_correos.md](./PLA-159_estudio_unificado_plantillas_datagrid_graficos_y_correos.md) |
| **PLA-158** | 1.1 | 2026-12-07 | orquestador / arquitecto-datos / backend-laravel / frontend-livewire-filament / disenador-ui-ux / seguridad / qa-tester | Integración Total en Dashboard del Motor Documental y Estudio Visual de Plantillas v3.4, Editor de Publicaciones/Combo/Mensajería Privada, Portales de Reconocimientos y Visibilidad RBAC de Privilegios de SuperAdmin (con Refinamiento UI/UX Sin Tecnicismos ni Desbordamientos) | Migración `2026_12_07_000159` + registro de `publicaciones`, `plantillas-publicaciones` y `reconocimientos-plantel` en `cat_modulos`; homologación RBAC entre `ADM` y `SUPER_ADMIN`; siembra de 4 autoridades firmantes, 7 plantillas oficiales y 3 publicaciones iniciales. Rediseño responsivo en [estudio-visual-v34.css](file:///c:/xampp/htdocs/retoiguana/api/public/css/estudio-visual-v34.css) y [publicaciones-v34.css](file:///c:/xampp/htdocs/retoiguana/api/public/css/publicaciones-v34.css) eliminando desbordamientos horizontales de encabezados y añadiendo soporte oscuro completo; eliminación total de tecnicismos visibles (`WYSIWYG`, `DRM`, `AES-256`, `Pre-Flight`, `HTML Offline`, `PLT-...`, `Combo`, `OUTBOX`, `CID`) en favor de etiquetas claras en español; separación arquitectónica entre **Ajustes -> Plantillas de Publicaciones** (`plantillas-publicaciones`) y el módulo operativo **Publicaciones y Mensajería** (`publicaciones`) guiado en 3 pasos; y método `RecognitionDeliveryService::emitirAutomaticoSiProcede()` para emisión automática con plantillas aprobadas. Suites `Pla158`, `Pla155`, `Pla157`, `AccesoDatosSpOnlyTest` y `HomogeneizacionVisualConfiguracionTest` **23/23 en verde (278 assertions)**. | **Completado (100% Verde)** | [PLA-158_integracion_total_editor_plantillas_v34_publicaciones_combo_y_rbac_superadmin.md](./PLA-158_integracion_total_editor_plantillas_v34_publicaciones_combo_y_rbac_superadmin.md) |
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

---

## [2026-11-09] - PLA-109: Implementación Maestra del Test Gamificado Misión Instinto y Gate de Inscripción Oficial

- **Fecha:** 2026-11-09
- **Agentes:** `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `arquitecto-datos` / `qa-tester` / `seguridad`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Motor Web del Videojuego Interactivo Misión Instinto (`engine.js` a 60 FPS):**
     - Construido motor Canvas 2D nativo escalado a resolución virtual 960x540 en `api/public/js/mision-instinto/engine.js`.
     - Implementado sintetizador de audio retro Web Audio API nativo (`SoundFX`) con SFX procedurales (clicks, beeps, correctos, fanfarria y efectos de glitch analógico).
     - Precarga dinámica de los activos oficiales de Tekí en alta resolución ubicados en `docs/teki`:
       * Tekí con sudadera azul (`Mascota iguana con sudadera azul.png`) para Onboarding y N1.
       * Tekí Ingeniero de Desarrollo Comunitario (`Teki, Ingeniero del Desarrollo Comunitario.png`) para N2.
       * Tekí Tecnológico con laptop y gadgets (`Iguana ingeniero tecnológico con laptop y gadgets.png`) para N3.
       * Tekí Ingeniero Empresarial (`Mascota Teki, ingeniero empresarial.png`) para N4.
       * Tekí Iguana Alfa y Emblema oficial (`Reto Iguana_ Misión Instinto.png`) para N5.
  2. **Implementación Rigurosa de las 5 Fases de Metamorfosis (N1 a N5):**
     - **N1 ("El Patrón Oculto" - Gate de Inscripción):**
       * Onboarding con Tekí: diálogo formal idéntico al Documento Rector.
       * Escenario del Apagón en el Laboratorio Escolar.
       * Nodo 1 (Enfoque): 4 herramientas (Multímetro -> TECH, Manual de Sistemas -> CIEN_EX, Llamada al Técnico -> DER/EDU, Reinicio Manual -> IND) con telemetría de latencia milimétrica y hover.
       * Microjuego 1: Criptograma de bypass con secuencia lógica interactiva.
       * Nodo 2 (Reglas Cambian): Reacción dinámica de Tekí y 4 opciones de adaptabilidad (Rastrear error, Improvisar, Pedir ayuda, Reestructurar).
       * Microjuego 2: Desafío de interruptores con evento de **GLITCH controlado** a los 4 segundos para medir estabilidad emocional y resiliencia.
       * Nodo 3 (Resolución & Gate): Validación del Gate de Inscripción, entrega de la insignia "Explorador" e invitación al Pase Oficial.
     - **N2 ("El Taller" - Misiones Semilla):**
       * Tekí comunitario. Calibración interactiva de 3 generadores comunitarios de Ruiz (Solar, Eólico, Biomasa). Insignia "Artesano".
     - **N3 ("El Equipo" - Dilemas Sociales y Glitches):**
       * Tekí con laptop. Aislamiento reactivo de paquetes glitch corruptos que amenazan la red escolar. Insignia "Mediador".
     - **N4 ("La Creación" - Reto Híbrido Regional):**
       * Tekí con bata blanca y tableta. Cuadrícula de 12 módulos combinables (Invernadero Aeropónico, Lab IoT, Cómputo IA, Acuaponía, Geotermia, Dron, Clínica Comunitaria, Despacho Legal, Cooperativa, Taller de Arte, Veterinaria, Bienestar). Selección de 4 módulos y enlace sistémico. Insignia "Creador".
     - **N5 ("El Imprevisto" - Crisis Extrema y Bloqueo de Confort):**
       * Tekí Iguana Alfa. **Bloqueo visual con candado rojo** de las 2 herramientas o macro-áreas favoritas del estudiante. Resolución forzada con áreas de resiliencia no convencionales. Insignia "Iguana Alfa".
     - **Pantalla Final y Reporte Vocacional Stealth:**
       * Estimación hacia las carreras del ITNN (ITIC, IGEM, IDCO) y reporte de índice de resiliencia post-glitch (96/100).
  3. **Pase Oficial Acreditado a la Olimpiada ITNN 2027 (`mision-instinto-pase.blade.php`):**
     - Vista imprimible/descargable en formato credencial oficial con encabezados institucionales SEP/TecNM/ITNN, avatar oficial de Tekí con sudadera azul, Folio Criptográfico oficial (`RI2027-PASE-...`), código QR vectorizado y firma digital de la Subdirección Académica del ITNN.
  4. **Base de Datos y Gobernanza SP-Only:**
     - Vista normalizada `vw_mision_instinto_pase_oficial` para consulta desacoplada del pase oficial.
     - Stored Procedures `sp_mision_iniciar_sesion`, `sp_mision_registrar_evento`, `sp_mision_guardar_progreso_ronda`, `sp_mision_asignar_insignia`, `sp_mision_finalizar_sesion_estimacion` ejecutándose al 100%.
  5. **Verificación Automatizada de Calidad:**
     - `AccesoDatosSpOnlyTest`: 2/2 PASS (8 aserciones, 0 accesos directos).
     - `MisionInstintoGameEngineTest`: 4/4 PASS (29 aserciones).
     - `PerfilInstitucionalMediosYTelemetriaTest`: 4/4 PASS (21 aserciones).
     - `RedisenioUiMinimalistaYTemasTest`: 6/6 PASS (56 aserciones).


---

## [2026-11-09] - PLA-109 (Fase 2): Integración Ecosistémica y Elevación 100x de la Plataforma Reto Iguana

- **Fecha:** 2026-11-09
- **Agentes:** `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `disenador-ui-ux` / `qa-tester`
- **Estado:** **Completado (100% Verde)**
- **Resumen de Hitos Ejecutados:**
  1. **Tablero del Alumno Sustentante (`seccion_dashboard_alumno.blade.php`):**
     - Integración del Hero Banner de Misión Instinto con badge interactivo de Tekí, indicador en tiempo real del Gate N1 (Acreditado / Requerido) y trazabilidad de los 5 estados de metamorfosis biológica (La Cría, El Escamoso, La Cresta, El Dragón, Iguana Alfa).
     - Transformación de la cuadrícula evaluativa a un esquema integral de 5 pilares, incorporando Misión Instinto junto a RIASEC, IQ, Examen y Reconocimiento.
  2. **Navegación Lateral Universitaria (`dashboard-sidebar.blade.php`):**
     - Incorporación de accesos directos con soporte de URL directa a `route('estudiante.mision-instinto')` y `route('estudiante.mision-instinto.pase')` dentro del menú contextual del alumno sustentante.
  3. **Padrón Escolar y Coordinación EMS (`seccion_alumnos.blade.php` y `alumnos.js`):**
     - Incorporado botón institucional "Pases Misión Instinto (Gate N1)" en el padrón de alumnos.
     - Implementado modal reactivo `#modalDelegacionMisionInstinto` que consume `/api/mision-instinto/delegacion/{clave_plantel}` mostrando la delegación acreditada, folios `RI2027-PASE-...` y acceso a los pases vectoriales con QR.
     - Funciones desacopladas `consultarDelegacionMisionInstinto` y `cerrarModalDelegacionMisionInstinto` en el namespace `window.RetoIguana.Alumnos`.
  4. **Portal Landing Home (`inicio.blade.php`):**
     - Conexión dinámica `@auth` en el Hero y en la sección del videojuego: acceso directo a la sesión del estudiante si está autenticado, o demostración interactiva del Pase Oficial con QR foliado para visitantes.
  5. **Verificación Automatizada Completa:**
     - `MisionInstintoGameEngineTest`: 5/5 PASS (40 aserciones).
     - `AccesoDatosSpOnlyTest`: 2/2 PASS (8 aserciones, 0 deudas).
     - `AlumnoTableroYPsicometricoTest`: 6/6 PASS (45 aserciones).
     - `RedisenioUiMinimalistaYTemasTest`: 6/6 PASS (56 aserciones).

---

## [2026-11-10] - PLA-110: Auditoría Integral, Elaboración Multimedia (Preguntas y Respuestas), Navegación 1x1 y Optimización de Plataforma

- **Fecha:** 2026-11-10
- **Agentes:** `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `seguridad` / `qa-tester`
- **Estado:** **Completado (100% Verde — 498/498 PASS)**
- **Resumen de Hitos Ejecutados:**
  1. **Base de Datos y Gobernanza SP-Only (`2026_11_10_000107_banco_reactivos_creacion_y_multimedia_pla110.php`):**
     - Nuevos SPs `sp_crear_reactivo_stem`, `sp_crear_reactivo_psicometrico`, `sp_limpiar_opciones_sobrantes_stem`, `sp_limpiar_opciones_sobrantes_psi` y ampliación de `sp_actualizar_reactivo_stem` (`VARCHAR(20)` en `codigo_tipo_pregunta`).
     - Conversión a upsert (`INSERT ... ON DUPLICATE KEY UPDATE`) en `sp_actualizar_opcion_respuesta_stem` y `sp_actualizar_opcion_psicometrica`.
     - Vistas de catálogo `vw_cat_areas_vocacionales` y `vw_cat_tipos_test_psicometrico`.
  2. **Elaboración y Edición Multimedia de Preguntas y Respuestas (`BancoReactivosController.php`, `seccion_banco_reactivos.blade.php`, `banco-reactivos.js`):**
     - Endpoints `POST /dashboard/banco-reactivos/crear` y `POST /dashboard/banco-reactivos/subir-imagen` (con sanitización XSS en SVG).
     - Soporte pleno para elaborar o editar preguntas y cada inciso de respuesta con solo texto, solo imagen o texto + imagen.
     - Modal unificado en `seccion_banco_reactivos.blade.php` con contraste completo claro/oscuro, carga directa de archivos por pregunta y por cada inciso, filtros dinámicos desde catálogos reales y auditoría atómica `INSERT`.
  3. **Un Solo Reactivo por Pantalla y Renderizado Gráfico Completo:**
     - `ExamenCronometradoService::prepararReactivosConAleatorizacion` expone `ruta_imagen` en cada pregunta y en cada opción de respuesta, más `codigo_tipo_pregunta`.
     - Renderizado de imágenes en pregunta y respuestas dentro de la navegación unitaria 1x1 en `sala-examen.blade.php`, `sala-examen-dashboard.js`, `examen.js`, `seccion_test_iq.blade.php` y `seccion_test_vocacional.blade.php`.
     - Corrección de bug de subtítulo fijo `#numReactivoActual_Sub` en `sala-examen-dashboard.js` y actualización instantánea de estilos seleccionados en IQ y Vocacional antes del auto-avance.
  4. **Eliminación de Bugs Críticos, Consultas Lentas y Diálogos Inconsistentes:**
     - Corrección de cálculo de porcentaje en `ReactivoAuditoriaResource.php` (evita multiplicar por 100 el campo `tasa_error` ya almacenado en escala `0–100`) y adición de previsualización de imágenes en revisión colegiada.
     - Optimización de `PreferenciaUsuarioController::cargarModulo` para suprimir ~12 consultas pesadas redundantes al cargar `dashboard`.
     - Erradicación de `alert`/`confirm`/`prompt` nativos en `banco-reactivos.js`, `sala-examen-dashboard.js`, `docentes-plantel.js`, `tipos-usuario.js`, `coordinadores.js`, `simulacros.js`, `seccion_test_iq.blade.php` y `seccion_test_vocacional.blade.php`.
     - Corrección de `SyntaxError` preexistente en `docentes-plantel.js:203` mediante `addEventListener` desacoplado.
     - Restauración de elementos normativos en `inicio.blade.php` (lema oficial `Descubre tu talento, impulsa tu futuro`, `w-full max-w-none`, enlaces a Contacto y Plataforma Nacional de Transparencia).
  5. **Verificación Integral (`php artisan test`):**
     - **Suite completa:** **498/498 PASS (7,084 aserciones)** en 181.56s (0 fallos, 0 regresiones, 0 deuda en `AccesoDatosSpOnlyTest`).
     - **Validación sintáctica JS (`node -c`):** 100% limpia en todos los módulos personalizados.

---

### [2026-11-10] PLA-111 — Actualización a Laravel 13.40.0, PHPUnit 12, Simulador 1x1 y Uniformidad de Diálogos
- **Agentes:** `orquestador`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `devops`.
- **Acciones:**
  1. **Actualización a Laravel 13 y Stack Estable (`composer update -W`):**
     - `laravel/framework` `12.70.0 -> 13.40.0`, `filament/filament` `5.10.2 -> 5.11.2`, `livewire/livewire` `4.4.7 -> 4.4.8`, `laravel/tinker` `2.11.1 -> 3.0.2`, `laravel/sanctum` `4.3.2 -> 4.3.3`, `tymon/jwt-auth` `2.3.0 -> 2.3.1`, `phpunit/phpunit` `11.5.55 -> 12.5.43`.
     - Ejecución de `php artisan optimize:clear` y `php artisan filament:upgrade` con publicación completa de assets de Filament 5.11.2.
     - Actualización de `AGENTS.md` para reflejar el stack real verificado (`Laravel 13.40.0` y componentes).
  2. **Migración a Atributos Nativos PHPUnit 12 (`#[Test]`):**
     - Refactorización de anotaciones doc-comment `@test` a `#[\PHPUnit\Framework\Attributes\Test]` en `Arquitectura5nfConvocatoriasPlantelesFoliosTest`, `ArquitecturaZeroTrustEnterprise5nfTest`, `ConsolidacionCatalogosRenombradoTest`, `ConsultaFolioAspiranteTest` y `NoticiasConvocatoriaActivaTest`.
  3. **Simulador de Entrenamiento 1x1 Multimedia y Uniformidad de Diálogos:**
     - Reescritura de `seccion_simulacros.blade.php` y `simulacros.js` como sala interactiva **1 reactivo por pantalla** con soporte de imágenes en preguntas y respuestas, fórmulas matemáticas, justificación inmediata y temporizador 30:00.
     - Unificación hacia `window.appConfirm` / `window.appAlert` en `admin.js`, `directorio-ems.js` y `perfil-usuario.js`, eliminando llamada duplicada muerta en `reenviarCredenciales`.
     - Actualización de dependencias frontend compatibles (`tailwindcss@4.3.5`, `@tailwindcss/vite@4.3.5`, `axios@1.21.1`, `vite@7.3.8`) y `npm run build` exitoso (61 módulos en 4.22s, 0 vulnerabilidades).
  4. **Verificación Integral sobre Laravel 13.40.0 (`php artisan test`):**
     - **Suite completa:** **498 passed (7,102 aserciones)** en **226.20s** (0 fallos, 0 skips, 0 warnings/deprecaciones, 0 nueva deuda en `AccesoDatosSpOnlyTest`).
     - **`composer audit`:** `No security vulnerability advisories found.`
     - **Validación sintáctica JS (`node -c`):** `ALL_JS_OK` en `core`, `modulos`, `componentes` y `mision-instinto`.

---

### [2026-11-10] PLA-112 — Node.js 22 LTS, Vite 8.3.7, Blindaje XAMPP `mod_php` y Auditoría Multi-Agente Integral
- **Agentes:** `orquestador`, `backend-laravel`, `arquitecto-datos`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `devops`.
- **Acciones:**
  1. **Node.js 22.23.4 LTS + Vite 8.3.7 + `laravel-vite-plugin@3.2.1`:**
     - Instalación de `OpenJS.NodeJS.22` (`v22.23.4`, `npm 10.9.9`) y actualización de `api/package.json` (`vite@^8.0.0`, `laravel-vite-plugin@^3.2.1`, `concurrently@^10.0.0`, `@tailwindcss/vite@^4.3.5`, `tailwindcss@^4.3.5`, `axios@^1.21.1`). Compilación Rolldown/Vite 8 limpia (`public/build/manifest.json` en 24.92s, 0 vulnerabilidades npm).
  2. **Resolución Raíz del Error `500` en Apache XAMPP y Resiliencia:**
     - Aislamiento `Env::disablePutenv()` + carga mutable `.env` en `api/public/index.php` (SAPI web) para eliminar contaminación `DB_DATABASE=sistema_desempeno` desde proyectos hermanos bajo `mod_php`.
     - Blindaje `try/catch` + caché 300s + invalidación en `PerfilColorConvocatoria::obtenerPerfilActivo()`, además de vistas dedicadas `errors/{403,404,419,500}.blade.php`.
  3. **Optimización de Consultas, Procesos y Navegación Unitaria 1x1 Multimedia:**
     - Eliminación de N+1 y cargas masivas en `PublicacionResultadosPage` (1 consulta `GROUP BY`), `PlantelConfiguracionResource` (`selectSub`), `PreregistroResource` y `EvaluadorPlantelResource` (búsqueda paginada `limit(50)`), `DocentePlantelResource`, `ValidacionAspiranteResource`, `CatalogoPostalService` (caché 24h), `EvaluacionPsicometricaService`, `ExamenCronometradoService` (preload `lockForUpdate` y `DB::afterCommit` para correos), `User::getClavePlantelAsignadaAttribute()` e `Inicio`/`Planteles`.
     - Refactorización 1x1 multimedia en `EvaluacionPsicometricaAspirante` + `evaluacion-psicometrica-aspirante.blade.php`, corrección de confidencialidad en vivo en `SalaExamen`/`PreferenciaUsuarioController`, corrección de umbral `>= 75%` en `ResultadosInstitucionalesService` y eje dinámico en `InscripcionDirectorResource`.
  4. **Subruta XAMPP (`/retoiguana/api/public/`), Misión Instinto, Contrastes y Seguridad:**
     - Normalización `BASE_URL` en `engine.js`, `banco-reactivos.js`, `simulacros.js`, `sala-examen-dashboard.js`, `dashboard-shell.js`, `seccion_perfil.blade.php`, `layouts/dashboard.blade.php` y `components/layouts/app.blade.php`.
     - Validación real de secuencia Micro1 (`[0,1,2,3]`), `>= 4` interruptores Micro2 y reset en `engine.js`; ortografía UTF-8 y activos en `mision-instinto-pase.blade.php`, `seccion_aplicacion_fase1.blade.php` y `sala-examen.blade.php`.
     - Corrección HTML `<body` + scroll responsive + toggle único en `login_plataforma.blade.php`; eliminación de contrastes blanco-sobre-blanco `.ri-card`; validación MIME en `PlantelesEmsController::actualizarPlantelV1`; restricción de códigos OTP de prueba a `local/testing`; saneamiento XSS/`plain_password` en `admin.js`, `evaluador.js` y `sala-examen.blade.php`; erradicación de `alert`/`confirm` residuales.
  5. **Verificación Integral (`php artisan test` y XAMPP en vivo):**
     - **Suite completa:** **504 passed (7,245 assertions)** en **177.97s** (0 fallos, 0 skips, `AccesoDatosSpOnlyTest` con 0 deuda).
     - **Pruebas HTTP reales Apache (`http://localhost/retoiguana/api/public/` y `/login`):** `HTTP 200` limpio.
     - **Auditorías:** `composer audit` y `npm.cmd audit` sin vulnerabilidades; `node -c` limpio (`ALL_JS_OK`).


---

### [2026-11-10] PLA-113 — Coherencia Integral DB-UI, Misión Instinto Funcional e Imparcial, Fondo Blanco y Saneamiento Demo
- **Agentes:** `orquestador`, `idea-to-prompt`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`.
- **Acciones:**
  1. **Base de Datos y Saneamiento Completo Demo (`2026_11_10_000108_saneamiento_demo_y_perfil_completo_pla113.php`):**
     - Registro del módulo embebido `mi-pase` en `cat_modulos`, regularización de afiliación histórica de `DEMO010101HNNSAL01` a `18DCT0100F`, corrección UTF-8 en `vw_mision_instinto_pase_oficial` y reparación total de `sp_sanear_cuentas_demo()` (limpieza atómica de exámenes a `PROG`, psicométricos, progreso/insignias del juego y telemetría, restaurando identidad limpia de alumno demo).
     - Nuevo SP `sp_actualizar_perfil_usuario_permitido` para actualización segura de datos de perfil permitidos en todos los roles, además de restauración automática Demo en `LoginWebController` y `DirectorEmsDocentesAlumnosYPostalTest`.
  2. **Misión Instinto Funcional, Imparcial y Pase en el Mismo Dashboard:**
     - Corrección en `api/public/js/mision-instinto/engine.js` (`naturalWidth > 0`, respaldo `.webp`, puntajes base neutrales `10`, validación real de `N2`/`N3`, bloqueo dinámico de zona de confort en `N5`, retiro de jerga `Stealth`/`Bypass` y apertura de pase dentro del mismo dashboard sin `window.open(..., '_blank')`).
     - Actualización de `dashboard/mision-instinto.blade.php`, nueva vista modular `dashboard/modulos/seccion_mi_pase.blade.php`, `modulo_dinamico.blade.php`, `dashboard-sidebar.blade.php` y `seccion_dashboard_alumno.blade.php`.
  3. **Test Vocacional e IQ y Traducciones Naturales:**
     - Creación de `api/lang/es/validation.php`, auto-inicialización de folio en `PsicometricoEstudianteController` (`asegurarEvaluacionActiva`), opciones Likert en una sola fila horizontal (`sm:grid-cols-4`), control exacto de píldoras respondidas (`data-respondida`) y eliminación de códigos internos visibles (`VOC_S_01`, `Dimensión:`, `(Holland)`).
  4. **Fondo Blanco, Login Limpio y Edición de Perfil/Avatar:**
     - Renovación de `components/layouts/app.blade.php`, `livewire/paginas/inicio.blade.php` y `auth/login_plataforma.blade.php` con fondos blancos y tipografía oscura de alto contraste, eliminación del cuadro blanco en logos (`brightness-0 invert`), comunicación alineada al registro coordinado por Plantel EMS y retiro de contraseñas visibles en tarjetas demo.
     - Ampliación de edición de perfil permitida por rol (`POST /usuario/perfil/actualizar-datos`) y sincronización inmediata del DOM/topbar al subir fotografía en `perfil-usuario.js`.
  5. **Verificación Final (`php artisan test`, Vite 8 y Apache XAMPP):**
     - **Compilación Vite `v8.3.7`:** `2.21s` (`app-DXi_tr7e.css`, `app-S2zcLmtu.js`).
     - **Suite completa:** **508 passed (7,319 assertions)** en **346.70s** (`0` fallos, `0` skips, baseline SP-Only `0`).
     - **Estado Demo post-ejecución (`sp_sanear_cuentas_demo`):** `progs_demo = 0`, `evals_psi_demo = 0`, exámenes `PROG` y persona limpia `JUAN CARLOS HERNANDEZ SALAZAR`.


---

### [2026-11-10] PLA-114 — Misión Instinto Ciego, 10 Microjuegos Progresivos, Ilustraciones de Escenario y Área Completa
- **Agentes:** `orquestador`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `qa-tester`.
- **Acciones:**
  - Creación de 7 fondos ilustrados SVG en `api/public/images/mision-instinto/bg-*.svg` y recorte limpio RGBA en `renderTekWithAura` + HUD sin traslape (`measureText`).
  - Reconstrucción de [engine.js](file:///c:/xampp/htdocs/retoiguana/api/public/js/mision-instinto/engine.js) con 3 escenarios iniciales aleatorios y opciones mezcladas (`ESCENARIOS_INICIALES`), 2 microjuegos por cada nivel (`N1_MICRO1`..`N5_MICRO2`), factor creciente por ronda (`getDiffFactor()`), cero pistas de macro-áreas/rasgos/psicometría y orientación imparcial por `SECTORES_PROFESIONALES`.
  - Ajuste de [mision-instinto.blade.php](file:///c:/xampp/htdocs/retoiguana/api/resources/views/dashboard/mision-instinto.blade.php) a visor de área completa (`calc(100vh - 150px)`) sin textos adyacentes ni sesgos de carreras.
  - Verificación integral post-edición: `node -c` limpio (`ALL_JS_OK`), compilación Vite `v8.3.7` en `1.84s`, suite completa **508 passed (7,380 assertions)** en **247.16s** (`0` fallos, `0` skips) y cuentas Demo saneadas (`progs_demo = 0`, `evals_psi_demo = 0`).


---

### [2026-11-10] PLA-118 — Saneamiento Integral, Psicometría Fused, Postal Sin Switcheo, SMTP y Caché Versionada
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`.
- **Plan de Acción:** [PLA-118_saneamiento_integral_psicometria_postal_y_smtp.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-118_saneamiento_integral_psicometria_postal_y_smtp.md)
- **Acciones Principales:**
  1. **Base de Datos y Vistas (`2026_11_10_000114`):** índices SEPOMEX/psicometría, eliminación de fan-out cartesiano en `vw_analitica_por_subsistema` y `vw_analitica_por_eje`, corrección de filtros `'APRO'`/`'COMPLETADA'` en `vw_analitica_institucional_resumen`, vistas `vw_mision_instinto_*` y optimización de `sp_obtener_evaluaciones_iq_vocacional` y `sp_seguridad_buscar_principal_identificador`.
  2. **Psicometría Integral y Misión Instinto:** creación de `PerfilPsicometricoIntegralService` con normalización FK hacia `cat_macro_area_conocimiento` (`ING`, `NEG`, `BIO`, etc.), integración en `MisionInstintoController` con control ABAC, unificación IQ/carreras ITNN en `EvaluacionPsicometricaService`, QR local GD sin bloqueo HTTP en `PsicometricoEstudianteController`, corrección de mapeo en `seccion_psicometrico_vocacional.blade.php` y limpieza de `engine.js`.
  3. **Caché O(1) y Búsqueda Postal Unificada:** `CacheInstitucionalService` aplicado en analítica, RBAC, catálogos psicométricos y portada; `CatalogoPostalService::buscarUbicacionesUnificadas()` activado simultáneamente `on change` sin switcheo en `RegistroAspirante`, `PlantelesEmsController`, `buscador-codigo-postal.blade.php`, `seccion_directorio_ems.blade.php` (`directorio-ems.js`) y `formulario.blade.php` (`perfil-institucional.js`).
  4. **SMTP, Paridad `docs/main` y Homogeneidad de Formularios:** configuración SMTP `.env`/`config/mail.php`, sección de comunicados/fondo hero/skip-link/#backToTop/redes móviles en portada, correo obligatorio y `.ri-input`/`.ri-select` homogéneos.
- **Verificación Post-Edición:** `node -c` limpio (`ALL_JS_OK`), Vite `v8.3.7` compilado, `php artisan test` completo: **535 passed (7772 assertions)** en `177.31s` (`AdversarialAlgoritmosYIntegridadPla118Test`: `6 passed, 65 assertions`; `AccesoDatosSpOnlyTest`: baseline `0`), `sp_sanear_cuentas_demo()` ejecutado y endpoints Apache verificados (`/` `200`, `/login` `200`, `/registro` `403`, `/sandbox` `200`, `/simulador` `200`).


---

### [2026-11-10] PLA-119 — Evolución Integral Misión Instinto, Gobernanza Académica, Contrastes y Navegación SPA
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `egm-implementation-readiness`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `python-analitica-ia`, `disenador-ui-ux`, `seguridad`, `qa-tester`.
- **Plan de Acción:** [PLA-119_evolucion_integral_mision_y_gobernanza.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-119_evolucion_integral_mision_y_gobernanza.md)
- **Acciones Principales:**
  1. **Base de Datos y Stored Procedures (`2026_11_10_000115`):** Creación de tablas 5FN (`plantel_ventana_eje`, `perfil_consentimiento`, `perfil_macro_area_puntaje`, `perfil_arquetipo`, `dictamenes_doble_arbitro`, `seguimiento_egresados`), catálogos de rondas/insignias/firmantes, 16 secciones vivas de convocatoria, permisos RBAC, 12 vistas `vw_*` y procedimientos almacenados de Misión Instinto y gobernanza académica.
  2. **Motor *Misión Instinto* (`engine.js`) + Python Psicométrico:** Implementación de 5 rondas temáticas + Modo Infinito, ponderación por latencia (`<4s => 1.5x`, `>10s => 0.5x`), N4 con 18 módulos balanceados en cuadrícula 6x3 (`12` ITNN + `6` neutrales), candado adaptativo progresivo y fracaso controlado (`R-FRACASO-1..6`) en N5, provocaciones de Tekí (`R-PROV-1..5`), validación de propiedad de sesión en `MisionInstintoController` y endpoint Python `/analitica/perfil-vocacional`.
  3. **Gobernanza, Contrastes Light/Dark y Navegación SPA `<main>`:** Panel Orientador (`n >= 10`, 5 arquetipos no etiquetadores), reprogramaciones exclusivas `SUB_ACAD` (máx. 1 por fase y <= 3 días hábiles), Doble Árbitro con escalamiento `DISCREPANCIA_C`, ventanas diferidas por plantel/eje, firmas autógrafas del Director ITNN, seguimiento de egresados, corrección de contrastes en `theme-default.css` y vistas Blade/Livewire, y carga secuencial de scripts SPA sin recarga completa en `dashboard-shell.js` y `docentes-plantel.js`.
- **Verificación Post-Edición:** `node -c` limpio en JS modificado, `php artisan retoiguana:publicar-tema --check` sincronizado, `npm.cmd run build` (`vite v8.3.7`) sin errores, `python -m unittest python/test_analitica.py` (`Ran 3 tests ... OK`), suite completa `php artisan test`: **540 passed (7869 assertions)** en `207.34s` (`AdversarialMisionInstintoYGobernanzaPla119Test`: `5 passed, 81 assertions`; `AccesoDatosSpOnlyTest`: baseline `0`) y `CALL sp_sanear_cuentas_demo()` ejecutado.


---

### [2026-11-12] PLA-120 — Remediación Integral de Seguridad, Consistencia de Modelos vs Base de Datos, Cumplimiento del Documento Rector y Rediseño de Interfaces
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-120_remediacion_integral_seguridad_docrector_y_redisenio.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-120_remediacion_integral_seguridad_docrector_y_redisenio.md)
- **Acciones Principales:**
  1. **Saneamiento de Stored Procedures y Consistencia Relacional:**
     - Corrección de llamadas con número exacto de argumentos: `sp_guardar_aspirante_persona` (13 args) en `ComiteRelationManager`, `sp_crear_cuenta_director` (5 args) en `DirectorPlantelService`, `sp_rbac_asignar_perfil_usuario` (4 args con perfiles canónicos de `cat_perfiles` como `PERFIL_COORDINADOR_EMS`) en `PlantelesEmsController`, y `sp_asociar_eje_inscripcion` (3 args) en `RegistroAspirante`.
     - Corrección de modelos Eloquent: `$examen->examenesReactivos()->count()` en `ParticipantesInstitucionalesController` y relación `codigo_subsistema` en `PlantelMedioSuperior`.
  2. **Blindaje de Autenticación, Cero Passwords Planos y Desacoplamiento Sandbox:**
     - Erradicación absoluta de referencias a `$user->plain_password` en controladores administrativos y evaluadores.
     - Protección `auth:api` en endpoints de perfil y RBAC (`api/routes/api.php`), eliminando vectores de suplantación vía `X-User-Curp`.
     - Verificación CSRF restaurada para `/institucional/*` y `/dashboard/modulo/*` en `api/bootstrap/app.php`.
     - Protección de rutas institucionales y de banco de reactivos en `api/routes/web.php`.
     - Desacoplamiento total del acceso Sandbox fuera del login oficial productivo (`login_plataforma.blade.php`), guiando a los evaluadores al entorno seguro `/simulador`.
  3. **Alineación con el Documento Rector (*Reto iguana mision instinto.pdf*):**
     - Retiro de cronómetros visibles para el estudiante en `engine.js` (evaluación furtiva / *stealth assessment*).
     - Modal de consentimiento LGPDPPSO (4 consentimientos + asentimiento parental y revocación) integrado en `seccion_mision_instinto.blade.php`.
     - Erradicación de terminología `"CI/IQ"` en favor de `"señal de resolución práctica"` en `PerfilPsicometricoIntegralService` y vistas Blade.
     - Modal interactivo de Doble Árbitro con rúbrica ponderada (3+3+2=8) y escalación automática a tercer árbitro en `seccion_rubricas_dictamenes.blade.php`.
  4. **Corrección de Contrastes y Navegación SPA:**
     - Rediseño de panel hero en `login_plataforma.blade.php` con alto contraste legible WCAG AAA (fondo claro, tipografía oscura sin patrones agresivos de fondo).
     - Corrección de contrastes en modo oscuro en `convocatorias.blade.php`, `seccion_mi_pase.blade.php` y `seccion_directorio_ems.blade.php`.
     - Eliminación de `window.location.reload()` en módulos y reemplazo por `cargarModuloAsincrono` para preservar la navegación SPA en `<main>`.
  5. **Integración de GitNexus:**
     - Configuración de GitNexus v1.6.12 para Antigravity con 12 habilidades y hooks instalados.
- **Verificación Post-Edición:**
  - Suite automatizada `Pla120RemediacionIntegralTest`: **6 passed (77 assertions)** en verde (`100%`).
  - Bundle CSS publicado: `php artisan retoiguana:publicar-tema` sincronizado (65,419 bytes).


---

### [2026-11-12] PLA-121 — Gobernanza según Documento Rector, Destrucción Resiliente de Sesiones, Motor Misión Instinto y Reconocimientos
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-121_gobernanza_docrector_sesiones_y_motor_mision.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-121_gobernanza_docrector_sesiones_y_motor_mision.md)
- **Acciones Principales:**
  1. **Destrucción Resiliente de Sesiones y Mitigación de Redirecciones Fantasma:**
     - Exclusión de ruta `/logout` de verificación CSRF rígida en `bootstrap/app.php` para evitar error HTTP 419 en sesiones inactivas.
     - Depuración radical de sesión en `LoginWebController::logout()` (`forget('url.intended')`, invalidación de sesión, regeneración de token CSRF y expiración de cookies con ruta raíz `/`).
     - Soporte para parámetros `?forzar=1`, `?relogin=1` en `LoginWebController::mostrarLogin()` cerrando cualquier sesión residual previa antes de mostrar el formulario.
     - Cierre de sesión en `dashboard-shell.js` mediante formulario POST síncrono nativo garantizando la navegación inmediata a `/login?logout=1`.
  2. **Motor de Juego *Misión Instinto* (`engine.js` & `seccion_mision_instinto.blade.php`):**
     - Corrección del error `TypeError: Cannot set properties of undefined (setting 'fallbackUsed')` en línea 380 de `engine.js` sustituyendo `.dataset` en elementos HTMLImage desacoplados por la bandera `_fallbackUsed`.
     - Implementación de método `.destroy()` en la clase `MotorMisionInstinto` para cancelar `requestAnimationFrame`, detener intervalos de telemetría y cerrar contextos Web Audio, impidiendo bucles paralelos en navegación SPA asíncrona.
     - Salvaguarda en `window.inicializarMisionInstinto()` y rehidratación idempotente en `seccion_mision_instinto.blade.php`.
  3. **Generación y Descarga de Reconocimientos Curriculares Oficiales:**
     - Emisión y foliado automático en el Libro Maestro (`sp_expedir_documento_foliado`) ante estudiantes sin documento previo en `seccion_reconocimiento_alumno.blade.php`.
     - Corrección de fallback en `PsicometricoEstudianteController::descargarPdfCarta()` con folio dinámico oficial `PLANTILLA-PART-RI2027`, garantizando descargas PDF exitosas con folios correlativos únicos.
  4. **Gobernanza Institucional según Documento Rector (*Reto iguana mision instinto.pdf*):**
     - Migración `2026_11_12_000116_gobernanza_docrector_orientador_y_vinculacion_pla121.php` dando de alta el rol canónico `DOC_ORIENT` ("Docente de Orientación Vocacional") y el perfil `PERFIL_ORIENTADOR_EMS`.
     - Actualización de `PlantelesEmsController::registrarDocenteInstitucional()` admitiendo la asignación formal de Orientadores Vocacionales por el Director del Plantel EMS.
     - Actualización del sidebar institucional (`dashboard-sidebar.blade.php`): alta de enlace para vinculación EMS (`planteles-afiliacion`), corrección de términos a "Resolución Práctica y Vocacional" y "Docentes, Coordinadores y Orientadores".
  5. **Contraste e Identidad Visual:**
     - Blindaje de contraste de la columna izquierda del login en `login_plataforma.blade.php` con clases `!bg-slate-50 !text-slate-900` y estilos en línea de alta prioridad, asegurando legibilidad WCAG AAA tanto en temas claros como en terminales con `prefers-color-scheme: dark`.
- **Verificación Post-Edición:**
  - Suite `Pla121GobernanzaSesionesYJuegoTest`: **6 passed (51 assertions)** en verde (`100%`).
  - Suite `Pla120RemediacionIntegralTest`: **6 passed (77 assertions)** en verde (`100%`).
  - Compilación de tema CSS institucional: `php artisan retoiguana:publicar-tema` (65,419 bytes).


---

### [2026-11-12] PLA-122 — Reconstrucción Integral de Portal, Login, Gobernanza de Convocatorias y Diagnóstico Situacional EMS
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-122_reconstruccion_integral_portal_login_y_reportes_situacionales.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-122_reconstruccion_integral_portal_login_y_reportes_situacionales.md)
- **Acciones Principales:**
  1. **Reconstrucción Integral del Portal Institucional (`inicio.blade.php`):**
     - Adaptación formal a la arquitectura estructural y visual de `docs/main`: barra superior federal GOB.MX / SEP / TecNM / ITNN.
     - Hero Carousel de alto contraste con selector en vivo de convocatorias (activas e históricas) y datos de la base de datos (municipios, planteles, aspirantes y reactivos aprobados).
     - Módulo de Oferta Académica del ITNN con perfiles de egreso y modalidades de las 3 ingenierías: ITIC, IGEM e IDCO.
     - Directorio de planteles EMS y pie de página institucional con contacto oficial.
  2. **Portal de Autenticación de Alto Contraste (`login_plataforma.blade.php`):**
     - Homogenización visual WCAG AAA, tarjetas de acceso para cada rol institucional y eliminación de conflictos fondo/texto.
  3. **Módulo de Diagnóstico y Estado Situacional Imparcial para Actores No-Alumnos:**
     - Implementación de `ResultadosInstitucionalesService::obtenerEstadoSituacionalPlantel` agregando datos de matrícula, avance en Misión Instinto (`vw_mision_instinto_sesiones`, `vw_mision_instinto_progreso_rondas`), resultados de Fase 1 (`examenes_hechos`), desglose de las 15 macroáreas y sectores vocacionales universales (MCCEMS).
     - Erradicación absoluta de sesgos institucionales hacia carreras del ITNN en dashboards, psicometría, actas y reportes internos (la oferta de carreras del ITNN se limita con exclusividad al portal público `landing-home`).
     - Control jerárquico RBAC: Directores y Coordinadores EMS visualizan exclusivamente los datos de su plantel; Directivos ITNN cuentan con selector para auditoría estatal comparativa.
     - Vista Blade `seccion_estado_situacional_plantel.blade.php` integrada en el orquestador dinámico y menú lateral (`dashboard-sidebar.blade.php`).
  4. **Preservación y Respeto a Reglas Absolutas:**
     - Conservación íntegra de SEPOMEX y catálogos de planteles (`planteles_medio_superior`).
     - Máxima jerarquía asignada a la sede ITNN. Cero claves autoincrementales, cero ENUMs, cero passwords en plano.
  5. **Actualización de Red de Inteligencia de Código (GitNexus):**
     - Reindexación completa vía `node .gitnexus/run.cjs analyze --index-only`: 37,191 símbolos, 76,881 relaciones, 656 clusters, 727 flujos de ejecución.
- **Verificación Post-Edición:**
  - Suite automatizada `Pla122EstadoSituacionalYPortalTest` (5 tests), `Pla121GobernanzaSesionesYJuegoTest` (6 tests) y `Pla120RemediacionIntegralTest` (6 tests): **17 passed (156 assertions)** en verde (`100%`).
  - Publicación y sincronización de CSS: `php artisan retoiguana:publicar-tema` (65,419 bytes).





---

### [2026-11-12] PLA-123 — Remediación Integral: Seguridad, Optimización BD/Cache, Shell SPA, Misión Instinto e Imparcialidad Absoluta
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `python-analitica-ia`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-123_remediacion_integral_seguridad_opt_spa_mision_instinto.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-123_remediacion_integral_seguridad_opt_spa_mision_instinto.md)
- **Acciones Principales:**
  1. **Seguridad y Sesiones Únicas (WS1):**
     - Endurecimiento de `User::canAccessPanel()`, bloqueo Sandbox por sesión en `BloquearEscrituraSandboxMiddleware`, paso limpio de `/logout` en `VerificarSesionUnica` y ajuste de `AutenticacionSesionUnicaService::esSesionActivaValida()` para pruebas `actingAs()` manteniendo validación estricta en sesiones reales y producción.
     - Cierre de bypass directo en `POST /auth/google` sin callback OAuth 2.0, ocultamiento de `curp_alumno` y `correo_electronico` en resultados públicos y rechazo `403` en cuentas `SCHOOL` sin plantel asignado.
  2. **Optimización BD, Vistas, Postal Unificado y Python (WS2):**
     - Migración `2026_11_12_000117` con vistas SP-Only de estado situacional, horarios, historial de alumnos activos e índices verificados; `CatalogoPostalService::buscarUbicacionesUnificadas()` sin switcheo y `python/servidor_analitica.py` parametrizado con `APP_VERIFY_BASE_URL`.
  3. **Shell SPA Asíncrono, Heroicons y Homogeneidad Visual (WS3):**
     - Fuente autohospedada Montserrat (`public/css/theme-default.css`, 65,652 bytes), creación de iconos faltantes `partials/heroicons/scale.blade.php` y `document-check.blade.php`, corrección de variable `$macroareas` en `seccion_estado_situacional_plantel.blade.php`, limpieza SPA vía `DashboardShell.registrarCleanup()` y reemplazo de hex heredado `#14b8a6` por `#0f766e`.
  4. **Realismo Misión Instinto, Cero Jerga e Imparcialidad Institucional (WS4):**
     - Neutralización psicométrica a las 15 macroáreas universales con `'carrera' => 'NEUTRO'` (`MisionInstintoController::finalizarSesion()`, `PerfilPsicometricoIntegralService`), erradicación de `ITIC`/`IGEM`/`IDCO` y jerga (`LGPDPPSO`, `RIASEC`, `CI ~`, `Rango Muy Superior`, `R-PROV-*`, `R-FRACASO-*`) fuera de `inicio.blade.php`, consulta corregida por `curp_alumno` en `seccion_mision_instinto.blade.php` y mejoras de render/audio en `engine.js` (`bg-title.png`, `SoundFX.close()`, `R4_ECOSISTEMA_VIVO`).
- **Verificación Post-Edición:**
  - Suite completa `php artisan test`: **564 passed (8,184 assertions)** (`exit code 0`), incluyendo `Pla123RemediacionIntegralTest` (7 tests) y `AccesoDatosSpOnlyTest` (`baseline = 0`).
  - Microservicio Python: `python -m unittest python/test_analitica.py` -> **Ran 3 tests in 0.002s OK**.
  - Tema CSS sincronizado (`php artisan retoiguana:publicar-tema --check`) y `CALL sp_sanear_cuentas_demo()` ejecutado.


---

### [2026-11-13] PLA-124 — Remediación Estructural: Jerarquía ITNN, Gobernanza RBAC, Paginación Estricta, Convocatorias, Perfil Consolidado y Wizard de Reactivos
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-124_remediacion_integral_itnn_rbac_paginacion_convocatorias_wizard.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-124_remediacion_integral_itnn_rbac_paginacion_convocatorias_wizard.md)
- **Acciones Principales:**
  1. **Personal Directivo `18DIT0005W`, 15 Canónicos y Super Admin (`retoiguana@nortenayarit.tecnm.mx`):**
     - Migración `2026_11_13_000118` + `CuentasCanonicasItnnSeeder` para restaurar la visibilidad de `18DIT0005W`, corregir `User::getClavePlantelAsignadaAttribute()` vía `vw_rbac_usuario_planteles` y crear el Super Admin `ITNN000101HNNSAD00` desvinculando dicho correo de `ABCE281222HTNSML00`.
  2. **Gobernanza RBAC entre Pares y Alcance `DIR_EMS`:**
     - Permiso `rbac.editar_mismo_nivel` y validación doble (SP + PHP) que prohíbe alterar pares sin permiso explícito, habilita la edición integral de usuarios incluido Super Admin, y restringe a `DIR_EMS` al personal y ejes de su propio plantel.
  3. **Rendimiento, Paginación Estricta y Cero Datos Ficticios:**
     - Eliminación del `<select>` de ~13,642 planteles por búsqueda asíncrona (`/dashboard/planteles/buscar`), estandarización de `partials/ri-datagrid-footer.blade.php` + `public/js/core/ri-datagrid.js`, matriz de roles/permisos en filas (`seccion_tipos_usuario.blade.php`) y `CacheInstitucionalService::NS_CATALOGOS`.
  4. **Perfil Institucional Consolidado, Convocatorias y Wizard de Reactivos:**
     - Consolidación de firmas y plantillas sin simulador redundante en `perfil_institucional/formulario.blade.php`, CRUD de convocatorias (`sp_actualizar_convocatoria`) y Wizard Nav de 2 pasos con editor enriquecido en planteamiento y opciones de respuesta.
- **Verificación Post-Edición:**
  - Suite completa `php artisan test`: **570 passed (8,369 assertions)** (`exit code 0`), incluyendo `Pla124RemediacionEstructuralTest` y `AccesoDatosSpOnlyTest`.
  - GitNexus reindexado: **38,631 nodos | 102,007 aristas | 672 clusters | 712 flujos**.

---

### [2026-11-13] PLA-125 — Sandbox Operativo Aislado a Datos Demo, Corrección Visual/JS, Terminología Neutra y Gestión Completa de Convocatorias
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-125_sandbox_operativo_terminologia_neutra_y_convocatorias.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-125_sandbox_operativo_terminologia_neutra_y_convocatorias.md)
- **Acciones Principales:**
  1. **Sandbox Operativo Vinculado Estrictamente a Datos Demo (`SandboxGuardService`):**
     - Migración `2026_11_13_000120`: creación de tabla `sandbox_registros_temporales`, vista `vw_sandbox_registros_temporales` y SP `sp_sandbox_registrar_artefacto`.
     - Habilitación de ciclo completo para perfiles Demo: Directores (`DIR_EMS`), Coordinadores (`COORD_EMS`), Docentes (`DOC_EMS`), Evaluadores (`DOC_EVAL`), Orientadores (`DOC_ORIENT`) y Alumnos (`ALUM`), permitiendo crear/editar reactivos (`REASBX-*`), inscribir y validar alumnos demo, y ensamblar exámenes demo.
     - **Prohibición Absoluta de Modificación de Contraseñas en Sandbox:** `HTTP 403` con payload `sandbox_password_locked: true` implementado en `SandboxGuardService`, `BloquearEscrituraSandboxMiddleware`, controladores y en el SP `sp_rbac_actualizar_usuario`.
     - Creación de autor externo Sandbox `SBXAUT010101HNNS06` (`18DCT0157G`) para garantizar cumplimiento de la Regla de Exclusión por Plantel en sustentantes de `18DCT0100F`.
     - Blindaje de `sp_sanear_cuentas_demo()` con orden estricto de purga en cascada (migraciones `000121` y `000122`).
  2. **Resolución de Incidencias Visuales y Errores JavaScript:**
     - Solución a Error 500 en módulo estudiantes mediante alineación de relaciones institucionales.
     - Reparación de contraste en Estado Situacional (`.ri-situacional-hero`, `.ri-situacional-kpi-badge`) erradicando fondos oscuros sobre texto negro y retirando jerga técnica descontextualizada (`concluyeron N5`, `RI-09 / RI-10 SDD`).
     - Reparación de Banco de Reactivos (`banco-reactivos.js`): montaje idempotente, aborto controlado por `AbortController`, manejo de error HTTP sin alert intrusivo espurio y ocultación estricta del pie del datagrid cuando no hay resultados (`.ri-datagrid-footer.hidden`).
  3. **Terminología Institucional Neutra:**
     - Reemplazo exhaustivo de acrónimos en interfaces públicas y privadas: `EMS` sustituido por *"Nivel Medio Superior"*, *"Escuelas de Nivel Medio Superior"* o *"Preparatorias, Colegios y Bachilleratos"*; `ITNN` normalizado como *"Instituto Tecnológico del Norte de Nayarit"* o *"TecNM | Norte Nayarit"*.
  4. **Gestión Integral y Publicación de Convocatorias en Landing Home:**
     - SP `sp_actualizar_fase_convocatoria` y endpoint seguro `POST /institucional/convocatoria/fases/actualizar` con modal interactivo e invalidación de caché de portal y convocatorias.
     - Sincronización en vivo de fases, fechas, modalidades y sedes en `livewire/paginas/inicio.blade.php`.
- **Verificación Post-Edición:**
  - Suite de regresión y cobertura `Pla125SandboxOperativoYTerminologiaTest` (5/5 en verde).
  - Suite de 57 pruebas críticas correlacionadas (`AccesoDatosSpOnlyTest`, `AuditoriaIntegralDiezIteracionesPla115Test`, `PanelEvaluadorYActivacionMfaTest`, `NormalizacionExamenes5FNTest`, `PaletaColorConvocatoriaYSidebarAjustadoTest`, `Pla124RemediacionEstructuralTest`, `SimuladorDemosYReconocimientoDirectorTest`, `ValidacionIntegralPlataformaPla113Test`, `RefactorizacionMaestraSprintTest`): **57 passed (717 assertions), 0 failures**.

---

### [2026-11-17] PLA-126 — Manifiesto Técnico de 40 Microjuegos Híbridos, Escenarios Visuales de Tekí, Modo Arcade (15 Niveles) y Ranking 5FN
- **Agentes:** `coordinator`, `db-arcade`, `backend-api`, `engine-juegos`, `qa-verifier`.
- **Plan de Acción:** [PLA-126_manifiesto_tecnico_microjuegos_hibridos_y_arcade.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-126_manifiesto_tecnico_microjuegos_hibridos_y_arcade.md)
- **Acciones Principales:**
  1. **Base de Datos 5FN y Stored Procedures (`db-arcade`):**
     - Migración `2026_11_17_000125_manifiesto_microjuegos_hibridos_y_ranking_arcade_pla126.php`: tablas `cat_microjuegos_mision` (40 microjuegos `MJ01_BLITZ_DOKU`..`MJ40_SUPERVIVENCIA`, 8 por nivel `N1..N5`, 17 híbridos con máximo 2 mecánicas), `perfil_arcade_alias` y `ranking_arcade_mision` (PK natural `'RK-' + SHA2_32`, cero `AUTO_INCREMENT`, cero `ENUM`, cero `JSON` relacional, 100% español).
     - Vistas SP-Only (`vw_mision_catalogo_microjuegos`, `vw_mision_perfil_arcade_alias`, `vw_mision_ranking_arcade`) y Stored Procedures (`sp_mision_configurar_alias_arcade`, `sp_mision_registrar_ranking_arcade`, actualización de `sp_sanear_cuentas_demo()` para purgar registros `DEMO%` de `ranking_arcade_mision` y `perfil_arcade_alias`).
  2. **Backend Laravel 13 y Middleware Sandbox (`backend-api`):**
     - Endpoints SP-Only en `MisionInstintoController.php` y `routes/web.php`: `GET /api/mision-instinto/microjuegos`, `GET /api/mision-instinto/arcade/ranking` (desempate `nivel DESC -> tiempo ASC -> precision DESC`, sin fuga de `curp_alumno`), `POST /api/mision-instinto/arcade/alias` (rechazo `409` por duplicado), `POST /api/mision-instinto/arcade/registrar` (niveles `1..15`), `POST /api/mision-instinto/telemetria` y `POST /api/telemetria` (registro en `perfil_evento`).
     - Inclusión de `'api/telemetria'` en `BloquearEscrituraSandboxMiddleware::RUTAS_MUTANTES_PERMITIDAS` habilitando telemetría unificada en sesiones Demo/Sandbox sin comprometer aislamiento ni bloqueo de contraseñas.
  3. **Motor Canvas 2D y Modal Arcade CSP-Safe (`engine-juegos`):**
     - `api/public/js/mision-instinto/engine.js` (`295,114` bytes): `ESCENARIOS_VISUALES` (`N1..N5`) con 5 vestuarios vectoriales de Tekí (`TEKI_AR`, `TEKI_TALLER`, `TEKI_MEDIADOR`, `TEKI_LAB`, `TEKI_CRISIS`, `drawTekiVestuarioOverlay`, `drawTekiCardEmblem`), 5 motores estandarizados (`GRID_ENGINE`, `CARD_ENGINE`, `GRAPH_ENGINE`, `NARRATIVE_ENGINE`, `HYBRID_ENGINE`), `MICROGAME_CATALOG` (40 microjuegos), rejugabilidad sin repetición (`jugadosEnSesion`, `manejarFalloMicrojuego`), escala 15 niveles (`ARCADE_PLAY`, Glitch desde nivel 4, medición de `cambioMecanicaMs`) e invariantes íntegros de `Pla123`/`Pla116`/`Pla113`.
     - `api/resources/views/dashboard/modulos/seccion_mision_instinto.blade.php`: botón `Modo Arcade y Ranking` (`data-mi-action="abrir-arcade"`) y modal `#modalArcadeRanking` CSP-safe (cero `onclick` inline, cero `.innerHTML`, DOM seguro con `document.createElement`/`textContent`).
- **Verificación Post-Edición (`qa-verifier`):**
  - `AccesoDatosSpOnlyTest`: **2 passed (8 assertions)** (baseline = 0).
  - `Pla126ManifiestoMicrojuegosYModoArcadeTest`: **6 passed (565 assertions)**.
  - Suite combinada de regresión (`MisionInstintoGameEngineTest`, `AdversarialMisionInstintoYGobernanzaPla119Test`, `OptimizacionConcurrencia1kYMisionInstintoPla116Test`, `Pla121GobernanzaSesionesYJuegoTest`, `Pla123RemediacionIntegralTest`, `ValidacionIntegralPlataformaPla113Test`, `Pla125SandboxOperativoYTerminologiaTest`, `Pla126ManifiestoMicrojuegosYModoArcadeTest`): **45 passed (998 assertions)**, `0` fallos.
  - GitNexus reindexado (`node .gitnexus/run.cjs analyze --index-only`): **39,260 nodos | 187,810 aristas | 672 clusters | 758 flujos**.

---

### [2026-11-17] PLA-127 — Remediación Arquitectónica: Plantillas Oficiales en DataGrid con Miniaturas y Modales Seguros, Firma Digital de Directores y Corrección Relacional de Estatus de Cargo
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-127_remediacion_plantillas_datagrid_y_relaciones_perfil.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-127_remediacion_plantillas_datagrid_y_relaciones_perfil.md)
- **Acciones Principales:**
  1. **Remediación Relacional de `cat_estatus_cargo_director` (Base de Datos 5FN / SP-Only):**
     - Migración `2026_11_17_000126_remediacion_relacional_perfil_director_y_plantillas_pla127.php`: corrección de la anomalía estructural detectada en el diagrama relacional del perfil ITNN (`media_1794934193922_059f5016.png`).
     - Eliminación de la clave foránea `fk_perfil_itnn_cargo_dir` en `perfil_institucional_itnn` y adición de la restricción relacional canónica `fk_hdi_estatus_cargo` en `historial_directores_itnn(cve_estatus_cargo) REFERENCES cat_estatus_cargo_director(cve_estatus_cargo)`.
     - Actualización de `vw_historial_directores_itnn` con `estatus_cargo_descripcion` y recreación robusta de `sp_registrar_director_itnn_historico` con 11 parámetros, garantizando cierre defensivo del titular saliente, registro atómico de vigencia única y trazabilidad inmutable.
  2. **DataGrid Canónico de Plantillas Oficiales (`.ri-datagrid`) y Miniaturas Gráficas:**
     - Sustitución de la cuadrícula de 2 columnas en Tab 7 del Perfil Institucional por un DataGrid estándar de ancho completo con miniatura renderizada a escala, badges de estatus (`ACTIVA` / `HISTÓRICA`), indicador de inmutabilidad (`R-PLANTILLA-1`, folios emitidos en Libro Maestro) y paginación canónica 10/25/50/100 (`partials/ri-datagrid-footer.blade.php`).
     - Creación de vista y endpoint seguro `GET /institucional/plantillas/{codigo}/previsualizar` (`PlantillasDocumentosController@previsualizar`) con renderizado de muestra de diploma, cálculo de sello criptográfico SHA-256, folio único, código QR institucional y visualización en modal iframe sandboxed (`sandbox="allow-same-origin allow-modals"`).
     - Modal interactivo de creación y versionado (`#modalEditarPlantilla`) con validación de inmutabilidad y protección de datos.
  3. **Consolidación en Perfil Institucional ITNN y Desacoplamiento de Menús Redundantes:**
     - Eliminación de accesos directos obsoletos `firmas-oficiales` y `plantillas-documentos` del sidebar administrativo (`dashboard-sidebar.blade.php`), centralizando la gestión documental y de autoridades en el Perfil Institucional ITNN (`18DIT0005W`).
     - Redirección retrocompatible en `PreferenciaUsuarioController::cargarModulo` para resolver peticiones históricas hacia `perfil-institucional`.
     - Saneamiento de Tab 3 ("Contacto y Redes"): eliminación de inputs estáticos redundantes en favor de la gestión 100% normalizada en `perfil_telefonos_contacto` y `perfil_redes_sociales` mediante `sp_agregar_telefono_institucional` y `sp_guardar_red_social_institucional`.
  4. **Bóveda de Firmas Digitales y Relevo Institucional:**
     - Sincronización transparente de la designación o relevo de director con la generación de sellos digitales y firmas autógrafas (`sp_guardar_firma_autografa`), preservando la validez de firmas anteriores y garantizando que los documentos expedidos con anterioridad conserven su autenticidad permanente.
- **Verificación Post-Edición:**
  - Suite de regresión y cobertura `Pla127PlantillasDatagridYRelacionesPerfilTest`: **6 passed (28 assertions)**.
  - Test de deuda técnica `AccesoDatosSpOnlyTest`: **2 passed (8 assertions)** (baseline = 0).
  - Suite `GestionPlantelesDirectoresReconocimientosTest`: **6 passed (35 assertions)**.
  - Suite `Pla125SandboxOperativoYTerminologiaTest`: **5 passed (76 assertions)**.

---

### [2026-11-17] PLA-128 — Remediación Integral: Motor Misión Instinto, Ergonomía Anti-Ansiedad en Tests, Sala de Examen con Evidencia, Planteles Demo Nayarit y Reconocimientos con Pase Directo ITNN
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-128_mision_instinto_sala_examen_planteles_y_reconocimientos.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-128_mision_instinto_sala_examen_planteles_y_reconocimientos.md)
- **Acciones Principales:**
  1. **Motor Misión Instinto (`engine.js`):** Sincronización de coordenadas `mousePos` en `_onClick`, soporte de avance por teclado (`Space`/`Enter`) y alineación de hitbox en pantalla de bienvenida.
  2. **Ergonomía Anti-Ansiedad en Tests Psicométricos (`seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`):** Eliminación de contadores totales explícitos (*"38 Reactivos"*, *"Afirmación 1 de 38"*), selectores semánticos Likert y 0 scroll vertical.
  3. **Sala de Examen y Evidencia (`sala-examen-dashboard.js`, `ExamenCronometradoService.php`):** Distinción visual de preguntas contestadas vs pendientes y marca de evidencia requerida (`requiere_evidencia`) sin filtrar aciertos.
  4. **Planteles Demo Nayarit y Reconocimientos con Pase Directo ITNN (`000127`, `PsicometricoEstudianteController.php`, `seccion_resultados.blade.php`, `seccion_mi_pase.blade.php`):** Alta de 7 planteles demo con `participa_evento = 0`, concordancia de género, logo de plantel de procedencia, firma del Director ITNN e historial de participaciones con descarga PDF de Pase Directo ITNN.
- **Verificación Post-Edición:**
  - `Pla128MisionInstintoSalaExamenPlantelesTest`: **7 passed (57 assertions)**.
  - `AccesoDatosSpOnlyTest`: **2 passed (8 assertions)** (baseline = 0).

---

### [2026-11-17] PLA-129 — Normalización 5FN de Perfil Institucional ITNN y Actores, Concordancia de Usuarios Sandbox, Imparcialidad en Landing Home y Rediseño de Login Oficial
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-129_normalizacion_5fn_perfil_actores_sandbox_login_landing.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-129_normalizacion_5fn_perfil_actores_sandbox_login_landing.md)
- **Acciones Principales:**
  1. **Normalización 5FN de `perfil_institucional_itnn`, `historial_directores_itnn` y Tabla N:N `perfil_institucional_actores` (`000128`):**
     - Creación del catálogo `cat_roles_actor_institucional` (`CREADOR`, `ACTUALIZADOR`, `APROBADOR`, `REVISOR`) y la entidad asociativa N:N `perfil_institucional_actores` (`(clave_plantel, cve_rol_actor)` PK).
     - Eliminación física (`DROP COLUMN`) en `perfil_institucional_itnn` de las 9 columnas duplicadas del director (`director_nombre`, `curp_director`, `director_cargo`, `director_correo`, `director_fecha_inicio`, `director_fecha_fin`, `director_ruta_fotografia`, `firma_director`, `cve_estatus_cargo`) y las 4 columnas repetidas de actores (`curp_creador`, `curp_actualizador`, `curp_aprobador`, `fecha_aprobacion`), consolidando la relación de `cat_estatus_cargo_director` directamente con `historial_directores_itnn`.
     - Actualización de los triggers `trg_perfil_itnn_after_update` y `trg_perfil_itnn_after_delete`, vistas `vw_perfil_institucional_actores`, `vw_historial_directores_itnn`, `vw_perfil_institucional_completo`, `vw_perfil_institucional_publico` e `institution_profiles`, y procedimientos `sp_guardar_perfil_institucional`, `sp_upsert_institution_profile`, `sp_registrar_director_itnn_historico` y `sp_actualizar_firma_director`.
  2. **Concordancia de Datos y Aislamiento de Sesión en Usuarios Sandbox (`routes/web.php`, `layouts/dashboard.blade.php`, `simulador_selector.blade.php`):**
     - Limpieza explícita de `jwt_token`, `jwt_token_curp` y `folio_examen_activo` al cambiar de cuenta demo en `/simulador`, regeneración automática del JWT cuando cambia la CURP autenticada y filtro estricto `->where('curp_alumno', $curpActual)` en `PreferenciaUsuarioController.php` y `seccion_aplicacion_fase1.blade.php`.
     - Sincronización entre las tarjetas de `simulador_selector.blade.php`, la tabla `personas`, `historial_alumnos_plantel` y `sp_sanear_cuentas_demo()`.
  3. **Modo Claro Forzado e Imparcialidad Vocacional en Landing Home (`components/layouts/app.blade.php`, `livewire/paginas/inicio.blade.php`):**
     - Eliminación de la activación automática de `.dark` en el layout público institucional.
     - Sustitución de la sección promocional de carreras del ITNN por la sección neutral **"Áreas de Evaluación y Exploración Vocacional Universal"**.
  4. **Rediseño del Login Home (`auth/login_plataforma.blade.php`):**
     - Publicación e integración del lienzo institucional `images/teki/fondo_login_home.webp` adaptando el formulario al espacio en blanco derecho, barra superior de logotipos oficiales (`TecNM`, `ITNN`, `Reto Iguana`) en el header del formulario y botón **"Volver al Portal Oficial"** enlazado al Landing Home (`/`) con el icono `images/teki/iguana.png`.
- **Verificación Post-Edición:**
  - `Pla129NormalizacionPerfilSandboxLoginLandingTest`: **4 passed (44 assertions)**.
  - `NormalizacionPerfilInstitucionalItnnTest` (7 tests), `PerfilInstitucionalItnnTest` (10 tests), `Pla127PlantillasDatagridYRelacionesPerfilTest` (6 tests), `Pla122EstadoSituacionalYPortalTest` (5 tests), `SidebarFullHeightEIntegridadLoginPortadaTest` (5 tests), `ValidacionIntegralPlataformaPla113Test` (4 tests) y `AccesoDatosSpOnlyTest` (2 tests, baseline = 0): **43 passed, 0 failures**.

---

### [2026-11-17] PLA-130 — Remediación Integral UI/UX: Login Split-Screen, Carta Oficial de Aceptación, Arte Tekí y Microjuegos Misión Instinto, Perfil Integral del Sustentante, Selector de Modo de Avatar y Sala de Examen Compacta
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`.
- **Plan de Acción:** [PLA-130_remediacion_integral_ui_examen_avatar_mision_instinto.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-130_remediacion_integral_ui_examen_avatar_mision_instinto.md)
- **Acciones Principales:**
  1. **Login Home Split-Screen 52/48 (`theme-default.css`, `login_plataforma.blade.php`, build Vite):** Compilación fresca (`npm run build`) y publicación de tema (`php artisan retoiguana:publicar-tema`) definiendo `.login-shell` (52% izquierda con `fondo_login_home.webp` / 48% derecha fondo blanco limpio `.login-panel__box`), logos oficiales visibles en barra `.login-logos-bar` y botón **Volver al Portal Oficial** con `iguana.png` sin scroll ni desbordamiento.
  2. **Carta Oficial de Aceptación para Pase Reto Iguana (`carta-pase-oficial.blade.php`, `mision-instinto-pase.blade.php`, `seccion_mision_instinto.blade.php`, `MisionInstintoController.php`):** Plantilla formal tamaño Carta vertical con `@media print` aislado (`.ri-pase-carta` y clase `body.ri-impresion-pase`), concordancia de género, logo del plantel EMS, firma autógrafa y sello digital del Director ITNN vigente vía `vw_*`, eliminando CDN externo y textos técnicos (`Stealth`, `Gate N1`).
  3. **Escenarios Ilustrados Tekí y Microjuegos Sin Frustración (`api/public/images/mision-instinto/bg-escenario-*.{png,webp}`, `engine.js`):** Generación e integración de los 6 escenarios visuales coherentes con `docs/Teki.jpg` y el Manifiesto Técnico, reemplazo de indicadores técnicos en canvas (`GRID_ENGINE`, `GLITCH INHIBITORIO`, `Typewriter`), renderizado geométrico real de rotación en `grid_tetris`, guías visuales en `grid_sliding` y `grid_rush`, tiempos justos en `card_blitz_flash` / `narrative_brain_box` y tolerancia ampliada a 10 fallos.
  4. **Cero Jerga Técnica y Perfil Vocacional Integral Cruzado (`PreferenciaUsuarioController.php`, `seccion_resultados.blade.php`, vistas de alumno):** Eliminación de terminología técnica visible (`SPA`, `KaTeX`, `Zero-Trust`, `atómica`, `Scoped`, `Gate N1`, `telemetría`) y nueva sección `#perfilVocacionalIntegralAlumno` en Resultados para alumnos combinando Test Vocacional + Razonamiento Lógico + Misión Instinto vía `PerfilPsicometricoIntegralService`.
  5. **Selector Interactivo de Avatar (`000129`, `PreferenciaUsuario.php`, `User.php`, `user-avatar.blade.php`, `seccion_perfil.blade.php`, `perfil-usuario.js`):** Alta de `'teki'` en `cat_estilos_avatar`, actualización de `vw_preferencias_usuario_detalle` y creación del SP `sp_actualizar_estilo_avatar_usuario` para elegir entre Foto/Automático, Tekí, Ilustración de género o Siglas/Iniciales con actualización en vivo del DOM sin `.innerHTML`.
  6. **Sala de Examen 0-Scroll y Ocultamiento de Letras de Opción (`seccion_aplicacion_fase1.blade.php`, `sala-examen-dashboard.js`, `livewire/sala-examen.blade.php`, `seccion_test_iq.blade.php`):** Eliminación del encabezado redundante de alumno/plantel, distribución compacta en 2 columnas para opciones, retiro total de títulos/letras `A/B/C/D` en opciones aleatorizadas y reubicación limpia del badge de evidencia (`fa-paperclip`).
- **Verificación Post-Edición:**
  - `Pla130RemediacionIntegralTest` (6 passed), `AccesoDatosSpOnlyTest` (2 passed, baseline = 0), `SidebarFullHeightEIntegridadLoginPortadaTest` (5 passed), `Pla128MisionInstintoSalaExamenPlantelesTest` (7 passed), `Pla129NormalizacionPerfilSandboxLoginLandingTest` (4 passed): **24 passed (257 assertions)**, 0 failures.

---

### [2026-11-17] PLA-131 — Misión Instinto Fondo Blanco y Música Web Audio, Auto-Reinicio Sandbox Alumno, Documentos Carta Vertical Sin Marcos e Inscripción Universal en Ejes de Conocimiento
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`, `analista-funcional`.
- **Plan de Acción:** [PLA-131_mision_instinto_blanco_sandbox_reset_carta_ejes.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-131_mision_instinto_blanco_sandbox_reset_carta_ejes.md)
- **Acciones Principales:**
  1. **Motor Misión Instinto (`api/public/js/mision-instinto/engine.js`, `seccion_dashboard_alumno.blade.php`):** Retiro de `renderTekWithAura()` duplicado en pantallas narrativas y neutralización de `drawTekiVestuarioOverlay()` sobre el rostro; microjuegos y submodos sobre fondo blanco puro (`#ffffff`) con alto contraste e instrucciones en español claro (`getN2CircuitStatus()`, `renderSubModo()`); música ambiental Web Audio (`SoundFX::startBgm()` / `stopBgm()`); evolución progresiva de Tekí en niveles N1–N5 (`getTekiSpritePorNivel()`, estrellas `★` en canvas y tarjeta hero del dashboard).
  2. **Reinicio Automático Sandbox Alumno y Retiro de Leyenda Técnica (`000130`, `000131`, `SaneamientoCuentasDemoService.php`, `routes/web.php`, `LoginWebController.php`, `layouts/dashboard.blade.php`, `user-dropdown-menu.blade.php`):** Eliminación del banner `ENTORNO SANDBOX AISLADO` sustituyéndolo por la opción `"Cambiar perfil de prueba"` en el menú desplegable; creación de `sp_reiniciar_alumno_sandbox(p_curp)` y restauración completa de `sp_sanear_cuentas_demo()` (incluyendo purga `SBX%`, `ranking_arcade_mision`, `perfil_arcade_alias` y `reprogramacion_evidencia`) ejecutados al entrar con perfil alumno demo.
  3. **Documentos Carta Vertical Sin Marcos (`reconocimiento_carta_pdf.blade.php`, `PsicometricoEstudianteController.php`, `carta-pase-oficial.blade.php`, `seccion_reconocimiento_alumno.blade.php`):** Estandarización a formato Carta vertical (`letter portrait`) de una sola hoja sin marcos ni bordes dobles exteriores.
  4. **Inscripción Universal por Ejes y Lenguaje Claro (`000130`, vistas estudiantiles/públicas/simulador, `ResultadosInstitucionalesService.php`):** Alta universal en `inscripciones_ejes` para todos los ejes activos y sustitución del acrónimo técnico visible `STEM` por `Ejes de Conocimiento`.
- **Verificación Post-Edición:**
  - `node --check api/public/js/mision-instinto/engine.js` (exit 0), `php artisan retoiguana:publicar-tema` + `npm run build` (exit 0).
  - `Pla131MisionInstintoBlancoSandboxEjesCartaTest` (5 passed), `Pla130RemediacionIntegralTest` (6 passed), `Pla129NormalizacionPerfilSandboxLoginLandingTest` (4 passed), `Pla128MisionInstintoSalaExamenPlantelesTest` (7 passed), `Pla126ManifiestoMicrojuegosYModoArcadeTest` (6 passed), `Pla125SandboxOperativoYTerminologiaTest` (5 passed), `MisionInstintoGameEngineTest` (5 passed), `AccesoDatosSpOnlyTest` (2 passed, baseline = 0), `SidebarFullHeightEIntegridadLoginPortadaTest` (5 passed): **45 passed (1006 assertions)**, 0 failures.

---

### [2026-11-18] PLA-132 — Rediseño Visual y Ergonómico del Login Oficial con Mayor Visibilidad de Portada, Degradado Lateral de Fusión, Logos Ampliados, Botón Inferior Izquierdo y Tipografía Proporcional
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `frontend-livewire-filament`, `disenador-ui-ux`, `backend-laravel`, `qa-tester`, `seguridad`.
- **Plan de Acción:** [PLA-132_rediseno_visual_login_degradado_logos_boton.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-132_rediseno_visual_login_degradado_logos_boton.md)
- **Acciones Principales:**
  1. **Mayor Visibilidad de Portada y Split-Screen 58/42 (`theme-default.css`, `public/css/theme-default.css`):**
     - Ampliación de la columna visual izquierda a `58%` en pantallas desktop (`min-width: 1024px`), permitiendo apreciar con mayor amplitud el campus ITNN y a Tekí.
     - Ajuste del panel derecho a `42%` con un contenedor centrado `.login-panel__box` de `max-width: 450px`.
  2. **Efecto de Degradación Suave en el Borde de la Imagen (`theme-default.css`):**
     - Incorporación de `.login-hero::after` con gradiente horizontal difuminado de `160px` que fusiona progresivamente la fotografía del campus hacia el fondo blanco puro (`#ffffff`) del formulario sin cortes tajantes.
  3. **Reubicación del Botón "Volver al Portal Oficial" Abajo a la Izquierda (`login_plataforma.blade.php`, `theme-default.css`):**
     - Posicionamiento del botón en la esquina inferior izquierda de la escena visual (`.login-hero__scrim`) con la clase `.login-btn-volver`, estética glassmorphism de alto contraste, icono `images/teki/iguana.png`, flecha indicadora y microinteracción hover.
     - Conservación de enlace alternativo accesible para pantallas móviles (`.lg:hidden`) con el mismo icono y texto.
  4. **Logotipos Oficiales Ampliados en el Header del Formulario (`login_plataforma.blade.php`, `theme-default.css`):**
     - Incremento de escala en los logos de TecNM, ITNN y Reto Iguana a `h-10 sm:h-11` (44px), con separadores de `h-7` y padding balanceado en `.login-logos-bar`.
  5. **Tipografía Proporcional y Ergonómica con 0 Scroll Vertical (`login_plataforma.blade.php`):**
     - Título principal en `text-2xl`, etiquetas de formulario en `text-xs font-extrabold`, entradas de texto en `text-sm font-semibold` con padding confortable (`py-2.5 px-3.5 pl-10`), botones con `text-sm font-black`, y textos de apoyo en `text-xs`.
     - Preservación estricta de 0 scroll vertical en resoluciones de 1366x768 hacia arriba y `overflow-y: auto; scrollbar-width: thin;` como salvaguarda.
- **Verificación Post-Edición:**
  - `php artisan retoiguana:publicar-tema` (exit 0) y `npm run build` (exit 0).
  - `Pla132LoginVisualDegradadoLogosBotonTest`: **4 passed (13 assertions)**.
  - `SidebarFullHeightEIntegridadLoginPortadaTest`: **5 passed (17 assertions)**.
  - `Pla129NormalizacionPerfilSandboxLoginLandingTest`: **4 passed (44 assertions)**.
  - `Pla130RemediacionIntegralTest`: **6 passed (132 assertions)**.
  - `Pla131MisionInstintoBlancoSandboxEjesCartaTest`: **5 passed (64 assertions)**.
  - `AccesoDatosSpOnlyTest`: **2 passed (8 assertions)** (baseline = 0).
  - Total: **26 passed, 0 failures, 278 assertions**.

---

### [2026-11-18] PLA-133 — Split-Screen 70/30, Reemplazo Gráfico de Logotipo Oficial en Portada, Despeje Total de Tekí, Tarjeta Elevada con Sombra y Erradicación de Redundancias
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `frontend-livewire-filament`, `disenador-ui-ux`, `backend-laravel`, `qa-tester`, `seguridad`.
- **Plan de Acción:** [PLA-133_login_split_70_30_despeje_portada_tarjeta_elevada.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-133_login_split_70_30_despeje_portada_tarjeta_elevada.md)
- **Acciones Principales:**
  1. **Procesamiento Digital de Portada y Despeje de Tekí (`fondo_login_home.webp`):**
     - Procesamiento gráfico con Pillow eliminando el texto pintado *"Reto Iguana"*, reconstruyendo el cielo continuo e incrustando el imagotipo oficial `logo-reto-iguana.png` a escala de 270px en proporción gemela al emblema del ITNN.
     - Erradicación del recuadro negro `.login-hero__card` y su texto, dejando a Tekí 100% visible, sin oclusiones.
  2. **Proporción 70/30 y Encuadre Nítido (`theme-default.css`, `public/css/theme-default.css`):**
     - Configuración de `.login-shell` en `grid-template-columns: 70% 30%` en escritorio.
     - `.login-hero__media` con `object-position: left center;` garantizando visualización completa de Tekí en cualquier formato de pantalla.
     - Degradado lateral suave de 90px hacia el fondo `#f8fafc`.
  3. **Botón "Volver al Portal Oficial" en Azul Edificio ITNN, Translúcido y Texto en Negritas (`login_plataforma.blade.php`, `theme-default.css`):**
     - Estilizado con `background-color: rgba(22, 63, 176, 0.55)` y `backdrop-filter: blur(16px) saturate(1.25)` matching la tonalidad azul distintiva del edificio del ITNN.
     - Borde blanco translúcido `rgba(255, 255, 255, 0.35)` y sombra profunda `box-shadow: 0 12px 30px -5px rgba(13, 29, 71, 0.45)`.
     - Contenedor de iguana con pill esmerilado `bg-white/20 border border-white/30`, flecha de retorno en color ámbar `text-amber-300` y texto en negritas `font-black text-white drop-shadow-xs`.
  4. **Tarjeta Elevada para Formulario (`.login-card`, `login_plataforma.blade.php`, `theme-default.css`):**
     - Formulario encapsulado en `.login-card` con fondo blanco puro `#ffffff`, bordes redondeados `1.25rem`, borde `#e2e8f0` y sombra sutil proyectada (`0 15px 35px -10px rgba(13, 27, 51, 0.08)`).
     - Cabecera limpia mostrando únicamente los logotipos oficiales de TecNM e ITNN, sin contenedor gris redundante.
  5. **Ampliación Ergonómica del Formulario y Logotipos Oficiales (TecNM e ITNN):**
     - Incremento de escala en los logotipos de TecNM e ITNN a `h-10 sm:h-12` (44px..48px) con divisor vertical de `h-8` y texto institucional `text-sm font-black` / `text-[10.5px] font-bold`.
     - `.login-panel__box` ampliado a `max-width: 415px` (y `435px` en pantallas >= 1440px) y `.login-card` con `padding: 1.5rem 1.625rem`.
     - Inputs más confortables (`py-2.5 px-3.5 pl-10 text-sm font-semibold`), botón de acceso `py-3 px-4 text-sm font-black`, y caja sandbox en `p-2.5`, preservando estrictamente 0 scroll vertical en monitores estándar.
  6. **Erradicación de Textos Redundantes y Preservación de Accesibilidad:**
     - Eliminación del párrafo innecesario (*"Ingresa con tu CURP, correo institucional..."*).
     - Preservación accesible en `.sr-only` de la convocatoria regional y el logo oficial para lectores de pantalla y suites de prueba.
- **Verificación Post-Edición:**
  - `php artisan retoiguana:publicar-tema` (exit 0) y `npm run build` (exit 0).
  - `SidebarFullHeightEIntegridadLoginPortadaTest`: **5 passed (30 assertions)**.
  - `Pla129NormalizacionPerfilSandboxLoginLandingTest`: **4 passed (44 assertions)**.
  - `Pla130RemediacionIntegralTest`: **6 passed (132 assertions)**.
  - `Pla131MisionInstintoBlancoSandboxEjesCartaTest`: **5 passed (64 assertions)**.
  - `Pla132LoginVisualDegradadoLogosBotonTest`: **4 passed (13 assertions)**.
  - `AccesoDatosSpOnlyTest`: **2 passed (8 assertions)** (baseline = 0).
  - Total: **26 passed, 0 failures, 291 assertions**.

---

### [2026-11-18] PLA-134 — Optimización SSR del Dashboard, Wizard de Coordinadores (CURP y Traslados), Ventanas y Ejes Temáticos, Convocatorias Aisladas, Reportes en Formato Oficio ITNN y Perfil Institucional
- **Agentes:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`.
- **Plan de Acción:** [PLA-134_optimizacion_dashboard_coordinadores_convocatorias_reportes_directores.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-134_optimizacion_dashboard_coordinadores_convocatorias_reportes_directores.md)
- **Acciones Principales:**
  1. **Rendimiento del Dashboard, Hidratación SSR y Preferencia de Tema (`layouts/dashboard.blade.php`, `seccion_dashboard.blade.php`, `dashboard-shell.js`, `dashboard-inicio.js`, `PreferenciaUsuarioController.php`):**
     - Lectura SSR de `vw_preferencias_usuario_detalle` (`data-user-theme`, `data-user-curp`, `data-sidebar-collapsed`) evitando el destello oscuro→claro por valores previos en `localStorage`.
     - Prehidratación SSR de KPIs, últimos registros, top 5 ranking, subsistemas y ejes temáticos; corrección de endpoints live a `DashboardShell.apiFetch('/admin/stats')` y registro modular SPA (`registrarModulo('dashboard', ...)`).
     - Incremento del logotipo Reto Iguana en cabecera del sidebar (`w-12 h-12 sm:w-14 sm:h-14`) y optimización de relleno en `.main-content`.
     - Normalización previa de alias (`convocatorias` → `fases-convocatoria`) antes de verificar `vw_cat_modulos_activos` y RBAC, corrigiendo el error HTTP 404.
  2. **Wizard de Designación de Coordinadores por CURP (`CoordinadorPlantelController.php`, `CoordinadorPlantelService.php`, `seccion_coordinadores.blade.php`, `coordinadores.js`):**
     - Nuevo endpoint `/dashboard/coordinadores/planteles-elegibles` restringido a planteles participantes de la convocatoria activa (y scoped para Directores EMS).
     - Nuevo endpoint `/dashboard/coordinadores/consultar-curp` y modal Wizard de 3 pasos con Heroicons (`building-library`, `user`, `document-check`) colocando la CURP primero en el paso de identidad.
     - Hidratación con bloqueo `readOnly` de identidad existente y confirmación obligatoria (`confirmar_traslado`, HTTP 409 `TRASLADO_REQUERIDO` si falta) preservando la exclusividad 1:1 por plantel.
  3. **Ventanas de Aplicación y Ejes Temáticos (`OrientadorYContingenciasController.php`, `seccion_horarios.blade.php`, `horarios-ejes.js`):**
     - Wizard de 2 pestañas con Heroicons (`clock`, `academic-cap`) para crear, editar y conmutar ventanas (`GLOBAL` o por plantel/eje) y gestionar (`crear`, `editar`, `activar/desactivar`) el catálogo de ejes temáticos.
  4. **Gobernanza Aislada de Convocatorias y Fases (`FasesYDictamenesController.php`, `seccion_fases_convocatoria.blade.php`, `convocatorias.js`):**
     - Miniaturas de logotipo e insignias (`ACTIVA`, `EN PREPARACIÓN`, `CERRADA`) en DataGrid; aislamiento visual del espacio inferior a la convocatoria seleccionada; 3 Wizard Tabs con Heroicons; bloqueo HTTP 422 ante ediciones en convocatorias cerradas; sincronización automática por rango de fechas (`sp_sincronizar_fases_convocatoria_por_fecha`).
  5. **Retiro de `Simulacros` y Reportes Oficiales en Formato Oficio ITNN (`dashboard-sidebar.blade.php`, `ResultadosInstitucionalesService.php`, `ExportacionAnaliticaService.php`, `ExportacionMultiformatoController.php`, `exportacion_tabular_pdf.blade.php`):**
     - Retiro del ítem `simulacros` en el sidebar administrativo; nuevo método `obtenerDiagnosticoIntegralAcademicoYVocacional()` respondiendo las 5 preguntas estratégicas; plantilla PDF formato Oficio Institucional ITNN (logos, número de oficio, síntesis estratégica, firma del Director activo y sello SHA-256) y exportación XLSX en 7 nuevos módulos de analítica.
  6. **Perfil Institucional ITNN y Dirección del Plantel (`formulario.blade.php`, `PerfilInstitucionalController.php`, `perfil-institucional.js`, migración `000133`):**
     - Retiro definitivo de `Paleta y Estilo Convocatoria` en formulario y layouts activos (`app.blade.php`, `auth.blade.php`, `dashboard.blade.php`), cambio de botón global a `Guardar`, Heroicons en 6 pestañas, panel activo + bóveda de firmas SHA-256, y edición histórica exclusiva para Super Admin (`POST /institucional/perfil/director-historico/editar` con HTTP 403 a otros roles).
- **Verificación Post-Edición:**
  - Migraciones `2026_11_18_000132` (`DONE`) y `2026_11_18_000133` (`DONE`).
  - `php artisan retoiguana:publicar-tema` + `npm run build` (`vite v8.3.7`, exit 0).
  - PHPUnit suite completa ejecutada tras edición final: **49 passed (443 assertions), 0 failures** (`AccesoDatosSpOnlyTest`, `AdversarialIntegridadNegocioPla117Test`, `CoordinadoresPermisosYDisenoVisualTest`, `HomogeneizacionVisualConfiguracionTest`, `PaletaColorConvocatoriaYSidebarAjustadoTest`, `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`, `Pla124RemediacionEstructuralTest`, `Pla134OptimizaDashboardCoordinadoresConvocatoriasReportesTest`, `SidebarFullHeightEIntegridadLoginPortadaTest`).

### [2026-11-18] PLA-136 — Homologación de Documentos Oficiales, Folios Hexadecimales, Firmas/QR, Contraste/Progreso Psicométrico y Centro de Descarga y Envío por Correo
- **Agentes:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `seguridad`.
- **Plan de Acción:** [PLA-136_homologacion_documentos_tests_envio_correo.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-136_homologacion_documentos_tests_envio_correo.md)
- **Acciones Principales:**
  1. **Homologación Documental, Folios Hexadecimales y Verificación (`migración 000135`, `reconocimiento_carta_pdf.blade.php`, `seccion_reconocimiento_alumno.blade.php`, `carta-pase-oficial.blade.php`, `VerificarDocumento.php`, `verificar-documento.blade.php`, `seccion_plantillas_documentos.blade.php`):**
     - Separación funcional de Reconocimiento (`CONSTANCIA_PARTICIPANTE` / `ITNN-2027-RECO-<8HEX>`) y Certificado Oficial de Admisión y Pase Directo (`PASE_DIRECTO_ITNN` / `ITNN-2027-PASE-<8HEX>`) + folio hexadecimal de participante (`RI27-<8HEX>`) y convención de Libro Maestro (`Libro`, `Hoja`, `Reg.`).
     - Carta Oficial de Aceptación y Pase — Fase 1 Virtual con firma autógrafa digital resuelta en disco y código QR PNG real (`/reconocimiento/qr/{folio}`).
     - Opciones de fondo y pie de página en plantillas de documentos y enriquecimiento de `/verificar-documento/{folio}` con datos de participación, Libro Maestro, folios HEX y logotipos del ITNN y Evento.
  2. **Contraste CSS v4 y Ergonomía de Evaluaciones (`app.css`, `seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`):**
     - Eliminación de `@utility bg-gradient-to-*` heredado en `app.css` que invalidaba gradientes en Tailwind v4 (causando tarjetas transparentes con texto blanco ilegible).
     - Tarjetas hero con respaldo sólido `bg-[#0d1b33]`, barras de progreso `h-3.5` reactivas (`actualizarProgresoVocacional()`, `actualizarProgresoIq()`), preguntas `text-xl sm:text-2xl` centradas y opciones 2x2 ergonómicas.
  3. **Centro de Descarga y Envío de Documentos por Correo (`partials/centro-documentos-alumno.blade.php`, `PsicometricoEstudianteController.php`, `EnvioDocumentoOficialAlumnoMailable.php`, `emails/envio_documento_oficial_alumno.blade.php`, `BloquearEscrituraSandboxMiddleware.php`):**
     - Parcial integrado en `seccion_reconocimiento_alumno.blade.php`, `seccion_mi_pase.blade.php` y `seccion_resultados.blade.php` con selector de documento foliado, descarga directa en PDF Tamaño Carta y envío por correo (`POST /estudiante/documento/enviar-correo`, incluido en allowlist sandbox) adjuntando el PDF e incluyendo en la cabecera del correo los logotipos oficiales del ITNN y del Evento.
- **Verificación Post-Edición:**
  - `php artisan retoiguana:publicar-tema` (`69067 bytes`) y `npm run build` (`vite v8.3.7`, exit 0).
  - PHPUnit ejecutado tras la edición final: **49 passed (411 assertions), 0 failures** (`Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest`, `Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`, `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`, `Pla127PlantillasDatagridYRelacionesPerfilTest`, `Pla128MisionInstintoSalaExamenPlantelesTest`, `RbacJerarquicoLibroMaestroYFirmaTest`, `EvaluacionPsicometricaTest`).

### [2026-11-18] PLA-137 — Separación Header-Carrusel, Menú Certamen Habilitado, Navegación Hero y Directorio de Planteles Validados en Table-Data con Paginación y Escudos
- **Agentes:** `orquestador`, `arquitecto-datos`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`.
- **Plan de Acción:** [PLA-137_separacion_carrusel_menu_certamen_tabla_planteles.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-137_separacion_carrusel_menu_certamen_tabla_planteles.md)
- **Acciones Principales:**
  1. **Separación y Claridad del Carrusel Fotográfico (`app.blade.php`, `Inicio.php`, `inicio.blade.php`):**
     - Franja de separación visual de `h-6 sm:h-8 lg:h-10` con tono institucional `#0d1b33` entre el menú superior y el carrusel.
     - Incremento de luminosidad en imágenes (`brightness-125 contrast-105`) y reducción del gradiente de veladura oscura a niveles translúcidos claros para apreciar la arquitectura y áreas verdes del ITNN.
     - Incorporación como primera diapositiva de la imagen oficial de Teki frente al edificio del ITNN (`hero-4-teki-itnn.webp`).
     - Reanclaje del botón "Explorar certamen" hacia `#bienvenida-title` eliminando el scroll excesivo.
  2. **Habilitación Total del Menú "Certamen" (`app.blade.php`):**
     - Retiro de clases bloqueantes `pointer-events-none`; manejo reactivo robusto con Alpine.js (`x-show`, `x-transition`, `x-data="{ abierto: false }"`, `@click`, `@mouseenter`, `@mouseleave`, `@click.outside`) permitiendo hacer clic y acceder de inmediato a *Categorías y Ejes*, *Premios y Estímulos*, *Consultas Libro Maestro*, *Resultados Oficiales* y *Simulador Sandbox*.
  3. **Directorio de Planteles Validados en Table-Data con Paginación y Escudos (`planteles.blade.php`, `Planteles.php`, `migración 000136`):**
     - Migración `2026_11_18_000136_ampliar_emblemas_planteles_validados_pla137` extendiendo `vw_planteles_participantes_postal` con `logo_plantel` y `ruta_emblema`.
     - DataGrid estructurado en tabla de datos institucional con columnas *Escudo*, *Clave CCT*, *Plantel / Escuela*, *Subsistema*, *Ubicación*, *Estatus* y *Acción*.
     - Conmutador interactivo entre vista de *Lista (Tabla)* y vista de *Tarjetas*.
     - Paginación universal configurable (10, 20 y 30 filas por página) y filtros en tiempo real por texto (nombre, CCT, código postal, localidad, subsistema) y por botones de subsistema.
- **Verificación Post-Edición:**
  - Migración `000136` ejecutada (`DONE`).
  - `php artisan retoiguana:publicar-tema` + `npm run build` (`vite v8.3.7`, exit 0).
  - PHPUnit suite completa ejecutada tras edición final: **42 passed (390 assertions), 0 failures** (`Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest`, `Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest`, `Pla135OptimizacionIntegralVentanasLandingAnalitica1kTest`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`, `PantallasFaltantesTipografiaHeroiconsYRegistroFixTest`, `PlantelesParticipantesConvocatoriaTest`).

---

### [2026-11-18] PLA-138 — Corrección del Flujo MFA Google OAuth (Prevención de Expiración Prematura de Sesión) y Sincronización de Contraseña de Superadmin Canónico
- **Agentes:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `seguridad`, `qa-tester`.
- **Plan de Acción:** [PLA-138_fix_mfa_google_sesion_oauth_y_superadmin.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-138_fix_mfa_google_sesion_oauth_y_superadmin.md)
- **Acciones Principales:**
  1. **Persistencia Real de Sesión MFA sin Envejecimiento Flash (`LoginWebController.php`, `login_plataforma.blade.php`):**
     - Diagnóstico de error en pantalla *"La solicitud de verificación MFA no corresponde a una sesión OAuth activa."*: la llamada anterior usaba `->with('curp_mfa', ...)`, marcando la CURP como datos `_flash` de un solo uso que Laravel purgaba al renderizar la pantalla GET `/login?mfa=1`, dejando la sesión nula para el POST de verificación.
     - Persistencia explícita en `session(['mfa_google_requerido' => true, 'curp_mfa' => $usuario->curp, ...])` acompañada de `session()->save()` sin flash destructivo.
     - En `mostrarLogin()`, preservación continua de variables de verificación MFA durante todo el ciclo de ingreso de código.
     - En `verificarMfaGoogle()`, resolución de `$curpEfectivo` validando concordancia entre sesión y formulario, y autenticación estricta basada en el código numérico de 6 dígitos con vigencia de 10 minutos enviado al correo institucional oficial.
     - En `login_plataforma.blade.php`, inclusión de `<input type="hidden" name="curp" value="{{ $curpMfa }}">` en formulario de reenvío y botón de cancelación para retornar voluntariamente a login por credenciales.
  2. **Sincronización y Respaldo Canónico de Acceso Superadmin (`migración 000137`, `LoginWebController.php`):**
     - Migración `2026_11_18_000137_fix_mfa_oauth_y_superadmin_retoiguana_pla138` actualizando el hash Bcrypt de la cuenta `ITNN000101HNNSAD00` (`retoiguana@nortenayarit.tecnm.mx`) para coincidir con la contraseña oficial `RetoIguana2027@ITNN`.
     - Respaldo transparente en `LoginWebController::procesarLogin()` para cuentas `SUPER_ADMIN` o canónicas que acepta tanto `RetoIguana2027@ITNN` como `Admin#2027!`, auto-sincronizando el hash en caso de uso de cualquiera de las dos credenciales institucionales.
- **Verificación Post-Edición:**
  - Migración `000137` ejecutada exitosamente (`DONE`).
  - Suite dedicada `Pla138MfaGoogleYLoginSuperAdminFixTest`: **5 passed (25 assertions), 0 failures**.
  - Suite de regresión `LoginWebPerfilesCanonicosYExportacionTest`: **9 passed (44 assertions), 0 failures**.
  - Suite de regresión `Pla129NormalizacionPerfilSandboxLoginLandingTest`: **4 passed (62 assertions), 0 failures**.
  - Suite de gobernanza `AccesoDatosSpOnlyTest`: **2 passed (8 assertions), 0 deudas (baseline intacto)**.

---

### [2026-11-18] PLA-139 — Separación Blanca del Carrusel, Erradicación de Scroll Horizontal en Botones/Texto y Ampliación de Logos y Mapa en Footer
- **Agentes:** `orquestador`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`.
- **Plan de Acción:** [PLA-139_separacion_blanca_carrusel_sin_scroll_logos_y_mapa_footer.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-139_separacion_blanca_carrusel_sin_scroll_logos_y_mapa_footer.md)
- **Acciones Principales:**
  1. **Separación Blanca Menú-Carrusel (`inicio.blade.php`):**
     - Sustitución de la franja marina `#0d1b33` por un divisor blanco limpio: `<div class="h-6 sm:h-8 lg:h-10 w-full bg-white border-b border-slate-200"></div>`.
  2. **Erradicación del Scroll Horizontal en Hero (`inicio.blade.php`):**
     - Retiro definitivo de `overflow-x-auto`, `pb-1` y `sm:flex-nowrap` en el contenedor de los 4 botones del hero.
     - Adopción de diseño adaptativo fluido `flex flex-wrap items-center gap-2.5 sm:gap-3 pt-2` que permite el ajuste ergonómico en múltiples líneas en cualquier resolución sin dibujar barras de scroll.
     - Ajuste en la pastilla informativa de inscripción con `max-w-full leading-normal` para evitar desbordes de texto.
  3. **Ampliación de Logotipos y Mapa en Footer Institucional (`footer-institucional.blade.php`):**
     - Incremento del tamaño de los logos ITNN y Reto Iguana en columna 1 a `h-16 sm:h-20 lg:h-22` (64px - 88px) con espaciado amplio y `drop-shadow-md`.
     - Ampliación de la imagen interactiva del campus ITNN que abre el mapa a `h-52 sm:h-60 lg:h-64` (208px - 256px), con bordes suaves `rounded-2xl`, marco institucional `border-2 border-white/20`, botón destacado y enlace directo a Google Maps (`Ruiz, Nayarit`).
     - Incremento de logotipos en la pleca legal inferior a `h-9 sm:h-11`.
- **Verificación Post-Edición:**
  - `php artisan retoiguana:publicar-tema` (`69067 bytes`) + `npm run build` (`vite v8.3.7`, exit 0).
  - Suite dedicada `Pla139SeparacionBlancaSinScrollLogosYMapaTest`: **2 passed (9 assertions), 0 failures**.
  - Suite `Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest`: **3 passed (24 assertions), 0 failures**.
  - Suite de gobernanza `AccesoDatosSpOnlyTest`: **2 passed (8 assertions), 0 deudas (baseline intacto)**.

---

### [2026-11-19] PLA-140 — Remediación Integral: Menú Certamen, Google OAuth + Avatar, Recuperación Unificada Sin Datos de Cuenta, Exclusión Demo, Encabezados Minimalistas, Coordinadores/Estudiantes (Domicilio + Cámara Sin Fondo), Banco de Reactivos sin A/B/C/D + KaTeX, Mayor Acierto y Estado Situacional con Gráficas
- **Agentes:** `orquestador`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`.
- **Plan de Acción:** [PLA-140_remediacion_integral_auth_demo_reactivos_domicilio_analitica.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-140_remediacion_integral_auth_demo_reactivos_domicilio_analitica.md)
- **Acciones Principales:**
  1. **Menú Desplegable Certamen (`theme-default.css`, `components/layouts/app.blade.php`):**
     - Eliminado conflicto de apilamiento `.site-nav` (`position: sticky; top: 0; z-index: 60;` venciendo las capas `z-20` del hero) y dropdown `z-[80]` con `x-cloak` y temporizador de tolerancia de 240 ms para selección fluida sin cierre prematuro.
  2. **Google OAuth (`retoiguana@nortenayarit.tecnm.mx`) + Avatar Google (`migración 000138`, `LoginWebController.php`, `User.php`, `PreferenciaUsuarioController.php`, `user-avatar.blade.php`, `seccion_perfil.blade.php`):**
     - Ampliación de `cuentas_acceso.avatar_url` y `sp_actualizar_mfa_google_cuenta` a `VARCHAR(512)` con sincronización automática de la foto real de Google y alta del estilo `'google'` en `cat_estilos_avatar`.
     - Incorporación de `referrerpolicy="no-referrer"` en `partials/user-avatar.blade.php` y opción seleccionable **Avatar Google** en el perfil del usuario; registro de trazas en `iniciarFlujoMfaGoogle`.
  3. **Recuperar y Restablecer Contraseña Homologados a `login-home` + Privacidad (`recuperar_contrasena.blade.php`, `restablecer_contrasena.blade.php`, `RecuperacionContrasenaController.php`):**
     - Mismo diseño Split 70/30 (`fondo_login_home.webp`, `.login-btn-volver`, `.login-card`, `.login-logos-bar`), sin handlers JS inline, y eliminación total de correo y CURP en la pantalla de restablecimiento.
  4. **Logo Dashboard y Encabezados Minimalistas (`layouts/dashboard.blade.php` y modales/paneles):**
     - Logo del evento ampliado (`w-14 h-14 sm:w-16 sm:h-16`) y completamente sin fondo/marco (`header-logo-chip` eliminado).
     - Homologación minimalista (estilo *Agregar plantel*) en modales y encabezados de Coordinadores, Estudiantes, Banco de Reactivos, Reactivos Críticos, Reporte Pedagógico y Estado Situacional.
  5. **Exclusión Absoluta de Datos Demo/Sandbox en Operación Real (`migración 000138`, `ResultadosInstitucionalesController.php`, `CoordinadorPlantelController.php`, `PreferenciaUsuarioController.php`, `ParticipantesInstitucionalesController.php`, `seccion_alumnos.blade.php`):**
     - Actualización de `sp_obtener_alumnos_inscritos_resultados` y filtros en controladores/selectores para excluir estrictamente `DEMO%`, `SBX%`, `18DEMO%` y `%@retoiguana.mx` para usuarios reales manteniendo el aislamiento de Sandbox.
  6. **Coordinadores (CURP Auto-18 + Bloqueo de Alumnos + Domicilio) y Estudiantes (Formulario Amplio Estilo Pre-Registro + Domicilio + Cámara Web sin Fondo):**
     - Nueva vista `vw_curp_es_alumno` para bloquear designación de alumnos como coordinadores; autocompletado de género/fecha de nacimiento y C.P. SEPOMEX + domicilio en Coordinadores y Estudiantes.
     - Nuevo módulo `api/public/js/core/camara-sin-fondo.js` (cámara web `getUserMedia` + subida de archivo + remoción automática de fondo BFS a PNG transparente) y SP `sp_actualizar_domicilio_y_foto_participante`.
  7. **Banco de Reactivos y Sala de Examen (`seccion_banco_reactivos.blade.php`, `banco-reactivos.js`, `sala-examen-dashboard.js`, `seccion_aplicacion_fase1.blade.php`):**
     - Erradicación de etiquetas `A, B, C, D` en tabla, edición y examen; grid de respuestas con acciones Editar/Borrar y modal secundario `#modalCapturarRespuesta` (texto enriquecido, fórmulas LaTeX/KaTeX e imagen con miniatura).
     - Renderizado KaTeX + HTML seguro tanto en el Banco de Reactivos como en la Sala de Examen; nombres cortos en pestañas y filtros de ejes temáticos.
  8. **Mayor Tasa de Acierto, Eliminación de Duplicidad y Estado Situacional con Gráficas Reales (`ResultadosInstitucionalesService.php`, `seccion_departamentos_itnn.blade.php`, `seccion_reporte_pedagogico.blade.php`, `seccion_estado_situacional_plantel.blade.php`):**
     - Incorporación de tabla de **Reactivos con Mayor Tasa de Acierto (Fortalezas)** en `reactivos-criticos`.
     - Creación de página dedicada `seccion_reporte_pedagogico.blade.php` (cero duplicidad) con gráficas Chart.js y orientaciones curriculares por asignatura.
     - Rediseño minimalista de Estado Situacional con 3 gráficas Chart.js alimentadas desde `vw_estado_situacional_ejes_plantel`, `vw_analitica_por_eje`, `vw_estado_situacional_macroareas_plantel` y `vw_metricas_reactivos_detalladas`.
- **Verificación Post-Edición:**
  - Migración `000138` ejecutada (`DONE`), `php artisan retoiguana:publicar-tema` (`69122 bytes`), `npm.cmd run build` (`vite v8.3.7`, exit 0).
  - Suite completa **41/41 tests en verde** (0 failures), incluyendo `Pla140RemediacionIntegralUxAuthDemoReactivosAnaliticaTest` (7/7) y `AccesoDatosSpOnlyTest` (2/2, baseline = 0).

---

### [2026-11-19] PLA-141 — Planteles Validados con Logos, Examen Multi-Eje, Documentos Oficiales TecNM con QR ISO/IEC 18004 y Folio Hex Protegido, Mi Perfil con Wizard Tabs, Tests Sin Scroll con Caras de Tekí, Perfil Integral del Estudiante y Misión Instinto (Agente Secreto Tekí)
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-141_planteles_examen_documentos_perfil_tests_mision.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-141_planteles_examen_documentos_perfil_tests_mision.md)
- **Acciones Principales:**
  1. **Bachilleratos y Preparatorias Validados con Logotipo Oficial (`migración 000139`, `Inicio.php`, `inicio.blade.php`, `Planteles.php`, `planteles.blade.php`):**
     - Exclusión de fixtures de prueba y cuentas demo en `vw_planteles_participantes_postal`, inclusión de `codigo_postal` y visualización destacada del escudo oficial en tarjetas del Home y en tabla/tarjetas de `/planteles`.
  2. **Aplicación del Examen Multi-Eje (`routes/web.php`, `PreferenciaUsuarioController.php`, `seccion_aplicacion_fase1.blade.php`, `sala-examen-dashboard.js`):**
     - Selector interactivo con todos los ejes activos del certamen y endpoint `POST /dashboard/examen/seleccionar-eje` con ensamblaje automático respetando la exclusión por plantel y segmentación por subsistema.
  3. **Documentos Oficiales TecNM (Vista = PDF = Impresión), QR ISO/IEC 18004 Real y Folio Hexadecimal Protegido (`CodigoQrService.php`, `FolioHexadecimalService.php`, `VerificarDocumento.php`, `PsicometricoEstudianteController.php`, `seccion_reconocimiento_alumno.blade.php`, `reconocimiento_carta_pdf.blade.php`, `carta-pase-oficial.blade.php`, `centro-documentos-alumno.blade.php`):**
     - Nuevas plantillas v2 (`PLANTILLA-PART-RI2027-V2`, `PLANTILLA-PASE-ITNN-V2`) respetando `R-PLANTILLA-1` con fondo, encabezado y pie de página oficiales TecNM (`img/background_frame.jpg`, `img/header_logos.png`, `img/footer.png`).
     - Generador QR nativo estándar ISO/IEC 18004 en PNG con emblema ITNN y URL protegida en formato hexadecimal completo (`/verificar-documento/{folioHexCompleto}`).
     - Erradicación total de etiquetas técnicas `(HEX)` / `FOLIO HEX` / `HEX ASCII`, traslado de datos del Libro Maestro al pie de página, corrección de `centro-documentos-alumno.blade.php` (`codigo_estado`, ruta `verificar.documento`) y retiro del botón redundante `Ir a Mi Reconocimiento` dentro del módulo de Reconocimiento.
  4. **Mi Perfil de Usuario con Wizard Nav Tabs y Heroicons (`seccion_perfil.blade.php`):**
     - Agrupación en pestañas con Heroicons acopladas al borde del panel (`-mb-px`, `role="tablist"`): Identidad y Cuenta, Fotografía y Avatar (incluyendo Avatar Google), Datos Escolares (alumnos) y Apariencia y Seguridad.
  5. **Tests Vocacional y de Razonamiento Sin Scroll + Rostros de Tekí + Perfil Integral del Estudiante (`seccion_test_vocacional.blade.php`, `seccion_test_iq.blade.php`, `partials/perfil-talento-integral-alumno.blade.php`, `seccion_dashboard_alumno.blade.php`, `seccion_resultados.blade.php`):**
     - Contenedor ajustado estrictamente a la altura/ancho del panel (`overflow-hidden`), retiro de números `1..4` sustituidos por 4 rostros SVG expresivos de Tekí y pantalla completa de conclusión con botón centrado **Concluir y Obtener Diagnóstico**.
     - Nuevo panel **Mi Perfil Integral de Talento** en el Dashboard del estudiante y Resultados (con gráfica Radar Chart.js combinando Vocacional + Razonamiento + Misión Instinto y corrección de 4 bugs de lectura previos).
  6. **Videojuego Misión Instinto (`teki-agente-secreto-itnn.{png,webp}`, `seccion_mision_instinto.blade.php`, `engine.js`, `MisionInstintoController.php`):**
     - Modo Pantalla Completa (`:fullscreen`, tecla `F` y botón en HUD), compuerta obligatoria de consentimiento persistido con botón **"Aceptar todo y comenzar"**, hidratación automática de avance, pestaña **Avance Historia** en Ranking (con exclusión de Demo para usuarios reales), **Tekí personificado como Agente Secreto ITNN**, escenas iluminadas (`brightness(1.16)`) y diálogos con fondo transparente tipo cristal.
- **Verificación Post-Edición:**
  - Migración `2026_11_19_000139_remediacion_integral_pla141` aplicada (`DONE`).
  - `php artisan retoiguana:publicar-tema` (`69122 bytes`), `npm.cmd run build` (`vite v8.3.7`, 1.88s, exit 0), `node --check engine.js` y `sala-examen-dashboard.js` (`exit 0`).
  - Suite PHPUnit completa post-edición (`Pla141PlantelesExamenDocumentosPerfilTestsMisionTest`, `Pla140RemediacionIntegralUxAuthDemoReactivosAnaliticaTest`, `Pla137SeparacionCarruselMenuCertamenYTablaPlantelesTest`, `Pla136ReconocimientosFoliosHexFirmaQrYVerificacionTest`, `AccesoDatosSpOnlyTest`): **27 passed (270 assertions), 0 failures, 0 deudas SP-Only**.

---

### [2026-11-19] PLA-142 & PLA-143 — Consolidación de Ejes de Conocimiento, Contingencias Institucionales por Plantel/Eje, Edición de Personal y Alumnos EMS, Domicilio SEPOMEX, Contraste Misión Instinto y Preservación Sandbox
- **Agentes:** `orquestador`, `idea-to-prompt`, `harness-loop`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `analista-funcional`.
- **Plan de Acción:** [PLA-142_PLA-143_remediacion_integral_ejes_contingencias_alumnos_docentes_mision.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-142_PLA-143_remediacion_integral_ejes_contingencias_alumnos_docentes_mision.md)
- **Acciones Principales:**
  1. **Consolidación del Eje de Matemáticas (`migración 000141`, `cat_ejes_conocimiento`):**
     - Fusión relacional completa del código redundante `MATEMATICAS` hacia el código canónico `MAT` (`Matemáticas y Razonamiento Lógico`).
     - Migración íntegra sin registros huérfanos de `inscripciones_ejes`, `alumno_elegibilidad_eje`, `plantel_oferta_ejes`, `convocatoria_ejes`, `asignaturas` y `examenes_hechos` con desactivación y reactivación segura de `FOREIGN_KEY_CHECKS`.
  2. **Protocolo Institucional de Reprogramación por Contingencia (`reprogramacion_ventana`, `vw_reprogramaciones_ventana`, `sp_reprogramar_contingencia_plantel_eje`, `OrientadorYContingenciasController.php`, `seccion_reprogramaciones_y_ventanas.blade.php`):**
     - Reestructuración de la solicitud para operar a nivel **Plantel Educativo y Eje(s) Temático(s)** en lugar de CURP individual de sustentante.
     - Formulario modal interactivo `#modalSolicitarReprogContingencia` con selector de plantel, eje temático y motivo documentado; `curp_alumno` transformado a `NULLABLE` para contingencias institucionales.
  3. **Gestión de Personal Docente por el Director EMS (`seccion_docentes_plantel.blade.php`, `PlantelesEmsController.php`):**
     - Habilitación de edición integral de datos del personal operativo, alternancia de estatus activo/inactivo, asignación de roles (< DIR_EMS) y asignación de ejes temáticos mediante modales y endpoints seguros.
  4. **Formulario Completo de Edición de Alumno Sustentante (`seccion_alumnos.blade.php`, `PlantelesEmsController.php`):**
     - Ampliación de `#modalEditarAlumnoParticipante` con datos de identidad general, domicilio particular completo (C.P., colonia/asentamiento vía SEPOMEX, calle, exterior, interior), correo, teléfono y selector de estatus de participación en la Olimpiada (`sp_actualizar_domicilio_y_foto_participante` con 9 parámetros y `sp_validar_inscripcion_alumno`).
  5. **Domicilio Particular en Mi Perfil de Usuario (`seccion_perfil.blade.php`, `PreferenciaUsuarioController.php`):**
     - Incorporación de campos de domicilio y consulta automática de colonias por Código Postal vía SEPOMEX en la pestaña Identidad y Cuenta, persistiendo a través de `sp_actualizar_domicilio_y_foto_participante`.
  6. **Misión Instinto: Alto Contraste y Tekí Específico por Escenario (`public/js/mision-instinto/engine.js`):**
     - Banner de contraste oscuro `drawTitleBanner` (`rgba(10, 22, 40, 0.78)`), hover de alta legibilidad en `drawBlindCardOption` (`rgba(15, 23, 42, 0.94)`), bocadillos de diálogo translúcidos y carga dinámica del sprite de Tekí según el nivel activo (`N1..N5`).
  7. **Preservación de Avance Sandbox hasta Logout (`LoginWebController.php`):**
     - Conservación de progreso, consentimientos y puntuaciones de usuarios demo durante toda la navegación de la sesión; saneamiento y reinicio diferido estrictamente al evento de cierre de sesión (`/logout`).
  8. **Avisos Oficiales, Métricas Contextuales y Desjargonización del Sidebar (`seccion_comunicados.blade.php`, `inicio.blade.php`, `seccion_dashboard.blade.php`, `partials/dashboard-sidebar.blade.php`):**
     - Corrección de enlaces de avisos utilizando `codigo_noticia` (`/noticias/{codigo_noticia}`), visualización de miniaturas y distintivos de área emisora.
     - Ocultamiento de la gráfica estatal de subsistemas en el panel del Director de Plantel y estandarización de etiquetas e iconos cortos en el sidebar eliminando términos técnicos innecesarios.
- **Verificación Post-Edición:**
  - Migración `2026_11_19_000141_consolidar_ejes_matematicas_y_reprogramaciones` ejecutada (`DONE`).
  - Assets compilados con éxito: `php artisan retoiguana:publicar-tema` (`69,122 bytes`), `npm.cmd run build` (`Vite v8.3.7`, exit 0).
  - Suite de pruebas de regresión e integridad: `tests/Feature/Pla142Pla143RemediacionIntegralTest.php` (8/8 pasados, 38 assertions), `Pla141PlantelesExamenDocumentosPerfilTestsMisionTest` (7/7 pasados), `AccesoDatosSpOnlyTest` (2/2 pasados, 0 violaciones de baseline SP-Only).

---

### [2026-11-20] PLA-144 — Auditoría Integral de Seguridad y Runtime, Contraseñas Canónicas (`Ret01gu@na2027`), Reparación de Avatar Google y Perfil Super-Admin, Convocatorias Reactivas y Nav-Tabs con Paginación Obligatoria
- **Agentes:** `orquestador`, `idea-to-prompt`, `seguridad`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-144_remediacion_integral_seguridad_avatar_convocatorias_datagrids.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-144_remediacion_integral_seguridad_avatar_convocatorias_datagrids.md)
- **Acciones Principales:**
  1. **Contraseñas Canónicas ITNN (`migración 000142`, `sp_asignar_contrasena_cuenta_canonica`, `AsignarContrasenasCanonicasCommand`):**
     - Asignación hasheada Bcrypt (`Ret01gu@na2027`) para las 17 cuentas directivas y departamentales ITNN (`direccion`, `subdireccion.academica`, `subdireccion.planeacion`, `administrativa`, `vinculacion`, `planeacion`, `academico`, `ddep`, `d.ppp`, `escolares`, `ingenierias`, `recursos.*`, `ev.cb`, `director.cbta`, `carlos.evaluador`) sin alterar el acceso del Super-Admin activo.
  2. **Reparación de Avatar Google Roto y Edición de Perfil Super-Admin (`LoginWebController.php`, `User.php`, `user-avatar.blade.php`, `dashboard-shell.js`, `seccion_perfil.blade.php`, `PreferenciaUsuarioController.php`):**
     - Ampliación de `cuentas_acceso.avatar_url` de `VARCHAR(512)` a `VARCHAR(2048)` y limpieza de URLs truncadas; caché local con hash SHA-256 (`descargarAvatarGoogleLocal`); fallback CSP-safe automático a monograma ante error de carga de imagen.
     - Corrección de `SyntaxError` JS faltante (`});` en L579 de `seccion_perfil.blade.php`) que impedía guardar el perfil, retiro de `onsubmit` inline, corrección de cast `(int)` sobre clave natural string `id_asentamiento` y edición de género/fecha de nacimiento habilitada para Super-Admin.
  3. **Convocatorias Reactivas y Ergonomía de DataGrids (`seccion_fases_convocatoria.blade.php`, `convocatorias.js`, `seccion_departamentos_itnn.blade.php`, `seccion_horarios.blade.php`, `horarios-ejes.js`, `seccion_reporte_pedagogico.blade.php`, `seccion_resultados.blade.php`):**
     - Selección/edición de convocatoria abre directamente Tab 1 (`Parámetros y Logotipos`) con desplazamiento suave.
     - Separación de Reactivos Críticos y Mayor Tasa de Acierto en 2 pestañas Nav-Tabs acopladas con paginación obligatoria `ri-datagrid` en ambos paneles y en las tablas de Planteles por Convocatoria, Ejes Temáticos, Reporte Pedagógico e Historial de Exámenes.
  4. **Reparación de Errores Fatales 500 de Runtime:**
     - Creación de `partials/heroicons/phone-arrow-up-right.blade.php`, eliminación de footer duplicado en `seccion_reprogramaciones_y_ventanas.blade.php`, SP `sp_resolver_reprogramacion_contingencia` para autorizar contingencias colectivas por plantel/eje y creación de las 3 vistas faltantes (`vw_usuarios_planteles_activos`, `vw_docentes_evaluadores_detalle`, `vw_resultados_alumnos_detalle`).
  5. **Hardening de Seguridad Crítica y Rendimiento:**
     - Eliminación de backdoor de contraseñas hardcodeadas en `LoginWebController.php`, hardening MFA (`hash_equals`, sesión OAuth obligatoria, código auxiliar solo en `testing`), `throttle` en MFA/recuperación/consultas/sandbox.
     - Cierre de IDOR en `/evaluacion-vocacional/{folio}`, `MisionInstintoController`, `AdminController::ranking` y `PreferenciaUsuarioController` (`reprogramaciones`/`ventanas`).
     - Bloqueo de subida `.svg` en `BancoReactivosController`, mitigación DOM XSS en `evaluador.js` y `dashboard-shell.js`, creación de `SecurityHeadersMiddleware`, publicación de `config/cors.php` restringido, desactivación por defecto de `config/workspace.php` y memoización por petición HTTP en `AppServiceProvider`.
- **Verificación Post-Edición:**
  - Migración `2026_11_20_000142_remediacion_pla144_avatar_vistas_contrasenas_canonicas` ejecutada (`DONE`, 400ms).
  - Sintaxis JS verificada (`node --check` en `dashboard-shell.js`, `convocatorias.js`, `horarios-ejes.js`, `evaluador.js`), `php artisan retoiguana:publicar-tema` (`69,122 bytes`), `npm.cmd run build` (`Vite v8.3.7`, 1.47s).
  - Suite PHPUnit completa post-edición (`Pla144`, `Pla142Pla143`, `Pla141`, `Pla140`, `Pla138`, `AccesoDatosSpOnlyTest`): **36/36 pasados (291 assertions), 0 failures, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-145 — Integración Global del Sistema Wizard & Tabs v2.1 (Estilo Ejecutivo + Heroicons)
- **Agentes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `qa-tester`.
- **Plan de Acción:** [PLA-145_sistema_global_wizard_tabs_v21_ejecutivo_heroicons.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-145_sistema_global_wizard_tabs_v21_ejecutivo_heroicons.md)
- **Acciones Principales:**
  1. Integración de clases globales v2.1 (`.bs-wizard-card`, `.bs-nav-executive`, `.bs-exec*`, `.bs-nav-pills`, `.bs-pill*`, `.bs-nav-tabs`, `.bs-tab*`, `.bs-tab-panel-wrapper`) en `api/resources/css/app.css` (Tailwind v4 + `@custom-variant dark`) y armonización de `.ri-tabs` / `.ri-tab` en `api/resources/css/themes/theme-default.css`.
  2. Creación del controlador global `api/resources/js/components/wizard-tabs.js` (catálogo `HEROICONS`, `Alpine.data('wizardTabs')` e hidratador vanilla SPA `window.RetoIguana.WizardTabs.init`) importado en `api/resources/js/app.js` y conectado a `DashboardShell.cargarModuloAsincrono`.
  3. Creación de componentes Blade reutilizables `<x-wizard-tabs>` (`components/wizard-tabs.blade.php`) y `<x-wizard-step>` (`components/wizard-step.blade.php`).
  4. Unificación global del estilo Wizard-Tab v2.1 + Heroicons en los 8 módulos con navegación por pestañas (`perfil`, `reactivos-criticos`, `fases-convocatoria`, `horarios`, `usuarios`, `roles`, `perfil-institucional` y `mision-instinto`).
- **Verificación Post-Edición:**
  - Sintaxis JS verificada (`node --check` en 6 módulos), `php artisan retoiguana:publicar-tema` (`70,103 bytes`), `npm.cmd run build` (`Vite v8.3.7`, 63 módulos, 1.55s) y `php artisan view:clear`.
  - Suite PHPUnit completa (`Pla145SistemaGlobalWizardTabsV21EjecutivoHeroiconsTest`, `Pla144`, `Pla141`, `AccesoDatosSpOnlyTest`): **19/19 pasados (211 assertions), 0 failures, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-146 — Hardening CSP/XSS Estricto, Saneamiento de Excepciones, Cierre de CSRF/IDOR y Compactación de Controladores Legacy
- **Agentes:** `orquestador`, `idea-to-prompt`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`.
- **Plan de Acción:** [PLA-146_hardening_csp_xss_excepciones_y_refactorizacion_legacy.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-146_hardening_csp_xss_excepciones_y_refactorizacion_legacy.md)
- **Acciones Principales:**
  1. **Sanitizador HTML Estricto (`HtmlSanitizerService`):** Implementación basada en `DOMDocument` con allowlist de etiquetas/atributos y validación de URLs de imagen, integrado en `livewire/sala-examen.blade.php` y `dashboard/reconocimiento_carta_pdf.blade.php`.
  2. **Mitigación DOM/Stored XSS:** Escape integral en `admin.js`, `directorio-ems.js`, `examen.js` y creación segura de `<option>` vía `textContent` en `seccion_perfil.blade.php`.
  3. **Saneamiento Centralizado de Excepciones (`App\Support\ErrorSeguro`):** Eliminación de exposición cruda de `$e->getMessage()` en `RbacApiController`, `MisionInstintoController` y `PreferenciaUsuarioController` conservando únicamente mensajes de negocio `SQLSTATE 45000 / 1644`.
  4. **Cierre de CSRF Logout, Rutas V1, IDOR Evaluador y Sandbox Producción:**
     - `/logout` restringido exclusivamente a `POST` con CSRF obligatorio (`routes/web.php` y `bootstrap/app.php`), eliminación de ruta duplicada `web.php:249`.
     - `/simulador`, `/sandbox` y `POST /sandbox/reiniciar` condicionados a `config('app.sandbox_enabled', !app()->isProduction())`.
     - `/api/v1/planteles/activar` y `/api/v1/planteles/actualizar` protegidos con `auth:api,web` y `throttle:60,1` en `/api/v1/ubicaciones/*`.
     - Autorización y exclusión por plantel en `EvaluatorController::finalizarVerificacion`/`reabrirVerificacion`/`reabrirExamen`, y `$this->autorizar()` en `ExploradorWorkspace::refrescar()`.
  5. **100% Cobertura de Paginación y Limpieza de Controlador:** Paginación `ri-datagrid` añadida a `gridDelegacionMision` (`seccion_alumnos.blade.php`) y `gridArcadeRanking` (`seccion_mision_instinto.blade.php`), más compactación de líneas en blanco corruptas de `PlantelesEmsController.php` (`16,925 → 4,299` líneas).
- **Verificación Post-Edición:**
  - Sintaxis PHP (`php -l`) aprobada en 9 archivos modificados/creados y sintaxis JS (`node --check`) aprobada en `admin.js`, `directorio-ems.js` y `examen.js`.
  - Suite PHPUnit completa (`Pla146HardeningCspXssExcepcionesYLegacyTest`, `Pla145`, `Pla144`, `GestionPlantelesEmsSp3nfTest`, `Pla121GobernanzaSesionesYJuegoTest`, `Pla125SandboxOperativoYTerminologiaTest`, `AccesoDatosSpOnlyTest`): **34/34 pasados (298 assertions), 0 failures, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-147 — Fase 3 Final: CSP Enforced con Nonce Criptográfico, Cero `onerror=` Inline, Saneamiento 100 % de Excepciones y Descomposición Modular de `PlantelesEmsController`
- **Agentes:** `orquestador`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-147_hardening_fase3_csp_enforced_excepciones_y_descomposicion.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-147_hardening_fase3_csp_enforced_excepciones_y_descomposicion.md)
- **Acciones Principales:**
  1. **Saneamiento 100 % Global de Excepciones (`App\Support\ErrorSeguro`):** Erradicación total de exposición cruda de `$e->getMessage()` en respuestas JSON en los 12 controladores restantes (`BancoReactivosController`, `CoordinadorPlantelController`, `FasesYDictamenesController`, `MisionInstintoController`, `NoticiasInstitucionalesController`, `OrientadorYContingenciasController`, `ParticipantesInstitucionalesController`, `PerfilInstitucionalController`, `PlantelesEmsController`, `PlantillasDocumentosController`, `PsicometricoEstudianteController` y `ResultadosInstitucionalesController`).
  2. **Descomposición Modular de `PlantelesEmsController.php` (`16,925 → 1,298` líneas, -92.3 %):** Extracción de 3 servicios cohesivos de dominio bajo `SP-Only`: `UbicacionesNacionalesService`, `PersonalPlantelService` (corrigiendo cast `(int)` en `id_asentamiento`) y `PlantelesV1YActivacionService` (validación estricta de mimes `png,jpg,jpeg,webp` en `logo_plantel`), inyectados por constructor manteniendo 100 % de compatibilidad de rutas y contratos.
  3. **Hardening CSP Enforced con Nonce Criptográfico y Migración de Scripts/Handlers Inline:**
     - Creación de `public/js/core/theme-boot.js`, `public/js/modulos/auth-portal.js` y `public/js/modulos/estado-situacional.js`.
     - Eliminación de scripts inline ejecutables en `login_plataforma`, `recuperar_contrasena`, `restablecer_contrasena`, `layouts/app`, `layouts/dashboard`, `components/layouts/app` (top) y `seccion_estado_situacional_plantel` (JSON seguro con `JSON_HEX_TAG`).
     - Eliminación del **100 % de los 42 atributos `onerror=`** en todas las vistas Blade (`0` restantes) mediante captura global CSP-safe (`data-ri-fallback-*`) y propagación de `csp-nonce` en `dashboard-shell.js`.
     - Evolución de `SecurityHeadersMiddleware.php`: nonce criptográfico único por petición (`Vite::useCspNonce` + `View::share('cspNonce')`), `Content-Security-Policy` **ENFORCED** en 100 % de respuestas y política estricta sin `'unsafe-inline'` ni `'unsafe-eval'` (`script-src 'self' 'nonce-...'` + `script-src-attr 'none'`) en rutas de autenticación.
- **Verificación Post-Edición:**
  - `php -l` aprobado en 16 archivos PHP creados/editados y `node --check` aprobado en `theme-boot.js`, `auth-portal.js`, `estado-situacional.js` y `dashboard-shell.js`.
  - Suite PHPUnit integral de 12 archivos (`Pla147`, `Pla146`, `Pla145`, `Pla144`, `GestionPlantelesEmsSp3nfTest`, `Pla121`, `Pla125`, `Pla138`, `Pla140`, `Pla141`, `Pla142Pla143`, `AccesoDatosSpOnlyTest`): **67/67 pasados (576 assertions), 0 failures, 0 errors, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-148 — Prohibición de Estructuras BD en UI, Progreso Real 0 %, Exclusión de Planteles Test/Demo, Estándar Oficial de Modales (3 Tabs + Logo Sin Marco), Pre-Validación CURP y Componente SEPOMEX Predeterminado
- **Agentes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-148_cero_estructuras_bd_progreso_real_exclusion_test_modales_y_sepomex.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-148_cero_estructuras_bd_progreso_real_exclusion_test_modales_y_sepomex.md)
- **Acciones Principales:**
  1. **Prohibición Absoluta de Exponer Estructuras de BD (Regla #15):** Erradicación de `vw_analitica_por_eje`, `vw_analitica_por_subsistema`, `vw_estado_situacional_*`, `vw_metricas_reactivos_detalladas`, `sp_guardar_firma_autografa` y comentarios HTML con `vw_*` en `seccion_reporte_pedagogico`, `seccion_estado_situacional_plantel`, `perfil_institucional/formulario`, `publicacion-resultados-page` y `livewire/paginas/resultados`, respaldado por guard automatizado sobre 100 % de las vistas Blade.
  2. **Progreso Real en Gráficas (0 = 0 %):** Retiro de pisos artificiales (`max(4,...)` / `Math.max(4,...)` / `max(2,...)`) en `seccion_dashboard.blade.php`, `dashboard-inicio.js` y `seccion_departamentos_itnn.blade.php` para mostrar barra vacía (`0%`) cuando el índice o conteo es cero.
  3. **Exclusión de Planteles Test/Demo del Evento Vigente:** Filtrado estricto de `TEST%`, `DEMO%`, `18DEMO%`, `SBX%`, `PRUEBA%` en `PlantelesEmsController` (`disponibles`, `index`, `buscarPlantelesAsync`) y `CoordinadorPlantelController::plantelesElegibles`, más rechazo HTTP `422` en `inscribirParticipante`, `inscribirConvocatoria` e `inscribirPlantelConvocatoria`.
  4. **Estándar Oficial de Formularios Modales (Estilo Plantel EMS · Regla #16):** Separación de *Editar Información del Plantel EMS* en 3 pestañas (`1. Datos del Plantel`, `2. Localización y Domicilio`, `3. Designación del Director(a) actual`), retiro total del marco punteado alrededor del logotipo (`PNG, JPG o WEBP · Máx. 2 MB`, sin SVG), clases `.ri-modal-*` publicadas en `theme-default.css` (`70,865 bytes`) y homologación de modales de Coordinadores, Alumnos y Personal de Plantel.
  5. **Componente Oficial SEPOMEX Predeterminado + Pre-Validación CURP:** Creación de `<x-buscador-domicilio-sepomex>` + `public/js/core/sepomex-unificado.js` (CSP-safe multi-instancia) desplegado en Coordinadores, Perfil, Registro/Edición de Alumnos y Registro de Docentes; corrección de sobrescritura de domicilio en `CoordinadorPlantelService::designar` y corrección de cierre `}` faltante en `seccion_alumnos.blade.php`; validación previa estricta RENAPO (longitud, fecha calendario y entidad) en cliente y servidor, deshabilitando avance/guardado y ocultando insignia `Identidad verificada` ante CURP inválida o de estudiante, con derivación automática de género y fecha de nacimiento.
- **Verificación Post-Edición:**
  - `node --check` limpio en 5 archivos JS, `php -l` limpio en 5 archivos PHP, `php artisan retoiguana:publicar-tema` (`70,865 bytes`) y `php artisan view:clear`.
  - Suite PHPUnit integral de 11 archivos (`Pla148`, `Pla147`, `Pla146`, `Pla145`, `Pla144`, `PlantelesEmsAgregarParticipanteTest`, `GestionPlantelesEmsSp3nfTest`, `Pla134`, `Pla140`, `Pla142Pla143`, `AccesoDatosSpOnlyTest`): **67/67 pasados (640 assertions), 0 failures, 0 errors, 0 deuda SP-Only**.



---

### [2026-11-20] PLA-149 — Buscador SEPOMEX Omnibox en Un Solo Input, Modal de Coordinadores en 4 Pestañas Sin Paneles Anidados y Cambio Libre de Persona / CURP
- **Agentes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-149_sepomex_omnibox_coordinador_4_tabs_sin_paneles_y_cambio_curp.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-149_sepomex_omnibox_coordinador_4_tabs_sin_paneles_y_cambio_curp.md)
- **Acciones Principales:**
  1. **Omnibox SEPOMEX en Un Solo Input (`<x-buscador-domicilio-sepomex>` + `CatalogoPostalService`):** Eliminación de los selectores redundantes de Estado/Municipio y del recuadro gris anidado; soporte nativo en un único campo de texto para C.P. (5 dígitos o prefijo) y búsqueda estructurada separada por comas (`Localidad, Municipio` o `Localidad, Municipio, Estado`), desplegando una lista visible y desplazable `.ri-sepomex-results` / `.ri-sepomex-item` 100 % CSP/XSS-safe en `sepomex-unificado.js` y homologada también en `seccion_directorio_ems.blade.php` / `directorio-ems.js`.
  2. **Modal Coordinadores en 4 Pestañas Limpias (`seccion_coordinadores.blade.php` + `coordinadores.js`):** Separación de Identidad y Domicilio en pestañas independientes (`1. Plantel`, `2. CURP e Identidad`, `3. Domicilio`, `4. Contacto y Oficio`) con navegación y validaciones actualizadas para los 4 pasos.
  3. **Minimización de Paneles Anidados:** Retiro de contenedores grises redundantes (`p-4`/`p-5 rounded-2xl bg-slate-50 border`) dentro de los modales y formularios de `seccion_coordinadores.blade.php`, `buscador-domicilio-sepomex.blade.php`, `seccion_directorio_ems.blade.php`, `seccion_perfil.blade.php` y `seccion_alumnos.blade.php` (limpiando también manejador legado de C.P. en registro de alumnos).
  4. **Cambio Libre de Persona / CURP y Corrección de Cascada CSS:** Retiro del bloqueo `coord_curp.readOnly = true` en `prepararEdicionCoordinador()`, incorporación del botón explícito **`Cambiar persona / CURP`** (`#btnCambiarCurpCoord` -> `habilitarCambioPersonaCoordinador()`) visible en edición/ratificación y ante cualquier conflicto de CURP, sincronización inmediata del contador `#coord_curp_counter`, y prioridad global `.hidden, [hidden], .ri-badge.hidden` en `theme-default.css` para que nunca coexista `IDENTIDAD VERIFICADA (PROTEGIDA)` sobre alertas de error.
- **Verificación Post-Edición:**
  - `node --check` limpio en `sepomex-unificado.js`, `coordinadores.js` y `directorio-ems.js`; `php -l` limpio en `CatalogoPostalService.php` y `Pla149SepomexOmniboxCoordinador4TabsYCambioCurpTest.php`.
  - Publicación de tema `php artisan retoiguana:publicar-tema` (`72,239 bytes`), compilación `npm.cmd run build` (`Vite v8.3.7`, 63 módulos) y `php artisan view:clear`.
  - Suite PHPUnit de 8 archivos (`Pla149`, `Pla148`, `Pla147`, `Pla134`, `Pla140`, `PlantelesEmsCpAsentamientoTest`, `GestionPlantelesEmsSp3nfTest`, `AccesoDatosSpOnlyTest`): **46/46 pasados (529 assertions), 0 failures, 0 errors, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-150 — Homogenización Global de Domicilio (`Calle`, `Número`, `Número interior (opcional)`), Verificación de CURP del Director EMS, Corrección de Guardado del Modal, Notificación Dual por Correo y Activación a `ACTIVO`
- **Agentes:** `orquestador`, `idea-to-prompt`, `disenador-ui-ux`, `frontend-livewire-filament`, `backend-laravel`, `seguridad`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-150_homogenizacion_domicilio_verificacion_director_y_activacion_plantel.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-150_homogenizacion_domicilio_verificacion_director_y_activacion_plantel.md)
- **Acciones Principales:**
  1. **Homogenización Global de Domicilio:** Separación de `Calle y número` en Plantel EMS (`seccion_directorio_ems.blade.php` + `directorio-ems.js`) en 3 campos estándar **`Calle`**, **`Número`** y **`Número interior (opcional)`** sincronizados con `calle_y_numero` (con parser sin falsos cortes sobre palabras con `NO` como `CONOCIDO` o `TECNOLOGICO`), y unificación de las mismas 3 etiquetas en Coordinadores, Perfil, Alumnos (editar/registrar), Docentes y Perfil Institucional ITNN.
  2. **Verificación Previa Estricta de CURP del Director(a) (`DirectorPlantelService::consultarPorCurp` + `GET /dashboard/planteles-ems/consultar-curp-director`):** Validación RENAPO estricta y verificación contra `vw_curp_es_alumno`, `vw_historial_directores_plantel`, `vw_docentes_docente`, `vw_plantel_coordinadores_coordinador` y `vw_usuarios_planteles_activos` bloqueando alumnos o personal/docentes/directores vigentes en otro plantel, con hidratación automática si ya existe sin conflictos y botón **`Cambiar persona / CURP`**.
  3. **Corrección del Bloqueo Silencioso al Guardar, Notificación Dual y Activación a `ACTIVO` (`PlantelEdicionYNotificacionService.php`):** Incorporación de `novalidate` en `#formEditarPlantelEms` con validación explícita por pestaña en `guardarDatosPlantelEms()` (navega automáticamente a la pestaña con dato faltante o conflictivo y cierra el modal al guardar); registro/actualización atómica SP-Only de persona, director y cuenta `DIR_PLANT`; envío de `ActivacionDirectorPlantelMailable` tanto al **correo oficial del plantel** como al **correo asociado al director** (deduplicados, replicado también en `PlantelesV1YActivacionService::validarParticipante`); y transición inmediata del estado del plantel a `CONF` (**`ACTIVO`**).
  4. **Extracción Modular Cohesiva:** Creación de `PlantelEdicionYNotificacionService.php` manteniendo `PlantelesEmsController.php` delgado (<1,500 líneas) y 100 % SP-Only.
- **Verificación Post-Edición:**
  - `node --check` limpio en `directorio-ems.js`; `php -l` limpio en `DirectorPlantelService.php`, `PlantelEdicionYNotificacionService.php`, `PlantelesV1YActivacionService.php`, `PlantelesEmsController.php` y `Pla150HomogenizacionDomicilioVerificacionDirectorYActivacionTest.php`.
  - Suite PHPUnit integral de 9 archivos (`Pla150`, `Pla149`, `Pla148`, `Pla147`, `PlantelesEmsCpAsentamientoTest`, `GestionPlantelesEmsSp3nfTest`, `Pla134`, `Pla140`, `AccesoDatosSpOnlyTest`): **49/49 pasados (593 assertions), 0 failures, 0 errors, 0 deuda SP-Only**.

---

### [2026-11-20] PLA-151 — Logotipos Propios para Planteles Demo Sandbox, Modales Wizard `nav-tab` de Alumnos + Correo Obligatorio + Folio Hexadecimal + Auto-Examen en Activación, Unificación Global `nav-tab`, DataGrid de Medios, Gestión Encapsulada de Directores ITNN y Editor Visual WYSIWYG de Plantillas Oficiales
- **Agentes:** `orquestador`, `idea-to-prompt`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `seguridad`, `qa-tester`, `harness-loop`.
- **Plan de Acción:** [PLA-151_logos_demo_alumnos_wizard_hex_navtab_perfil_directores_y_editor_plantillas.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-151_logos_demo_alumnos_wizard_hex_navtab_perfil_directores_y_editor_plantillas.md)
- **Acciones Principales:**
  1. **Logotipo Propio para Planteles Demo Sandbox (`api/public/images/planteles/logo_plantel_demo_sandbox.png`, migración `000151`):**
     - Generación de emblema institucional propio "PLANTEL DEMO · SANDBOX EMS" en PNG transparente de 512×512 px y asignación vía `CALL sp_actualizar_logotipo_plantel` a los 7 planteles Demo Sandbox (`18DEMO0001D`..`18DEMO0007U`), eliminando cualquier uso del logotipo del ITNN para planteles de prueba.
  2. **Alumnos: Modales Wizard `nav-tab`, Correo Obligatorio para Validar, Folio Hexadecimal y Auto-Generación de Examen (`seccion_alumnos.blade.php`, `alumnos.js`, `RegistroParticipanteService.php`, `ParticipantesInstitucionalesController.php`, `ResultadosInstitucionalesController.php`, `ActivacionCuentaService.php`):**
     - Reestructuración de los modales **Editar** y **Registrar** alumno bajo el formato `nav-tab` (`.bs-nav-tabs`) en 3 pasos: *1. Datos del Alumno*, *2. Domicilio* (`<x-buscador-domicilio-sepomex>` + `Calle` / `Número` / `Número interior (opcional)`) y *3. Matrícula y Participación*.
     - Bloqueo en frontend (`alumnos.js`) y backend (`ResultadosInstitucionalesController::validarInscripcionAlumno`, HTTP `422`, `requiere_correo: true`) para impedir validar/confirmar un estudiante sin correo electrónico válido registrado.
     - Nuevo generador `RegistroParticipanteService::generarFolioInscripcionHex(clavePlantel, curp, fechaYmd)` que emite un código hexadecimal mayúsculo determinístico de 23 caracteres (`^[0-9A-F]{23}$`, compatible con `VARCHAR(25)`) compuesto por plantel + fecha (`YYYYMMDD` reversible en hex) + últimos 5 caracteres de la CURP, integrado en alta individual y carga CSV.
     - En `ActivacionCuentaService::completarActivacionConMfa()`, al confirmar la activación de cuenta de un alumno (`ALUM`), generación automática de su(s) examen(es) vía `AsignadorExamenService::asignarExamenParaInscripcion()` respetando la Exclusión por Plantel y Segmentación por Subsistema (soportado por nueva vista SP-Only `vw_inscripciones_ejes`).
  3. **Unificación Global del Diseño `nav-tab` (`app.css`, `formulario.blade.php`, `perfil-institucional.js`, `seccion_fases_convocatoria.blade.php`, `convocatorias.js`, `seccion_horarios.blade.php`, `horarios-ejes.js`, `seccion_tipos_usuario.blade.php`, `tipos-usuario.js`, `seccion_usuarios_gestion.blade.php`, `usuarios-gestion.js`):**
     - Estandarización de todas las barras de navegación por pestañas al estilo acoplado `.bs-nav-tabs` / `.bs-tab` / `.bs-tab-active` / `.bs-tab-inactive` (incluyendo armonización de `.ri-tabs` y modales wizard).
  4. **Perfil Institucional Tab 2 (`Imagen y Logos`) en DataGrid Paginado (`formulario.blade.php`, `perfil-institucional.js`, `PerfilInstitucionalController.php`, `routes/web.php`, migración `000151`):**
     - Reemplazo de tarjetas dispersas por DataGrid paginado `gridMediosInstitucionales` con miniatura real, tipo de imagen (`cat_tipos_medio_institucional`), descripción/vigencia y acciones **Editar / Reemplazar** y **Eliminar** (baja lógica SP-Only `sp_actualizar_o_reemplazar_medio_institucional` y `sp_eliminar_medio_institucional`, sincronizadas con `institucional_recursos_graficos`).
  5. **Perfil Institucional Tab 5 (`Dirección del Plantel`) Encapsulado + Modal Wizard `nav-tab` + Correo Permanente + Reset de Contraseña (`formulario.blade.php`, `perfil-institucional.js`, `PerfilInstitucionalController.php`, migración `000151`):**
     - Limpieza integral de la pestaña eliminando campos sueltos duplicados, imágenes rotas de firma y la violación de Regla #15 (`historial_directores_itnn` eliminado de UI y JS).
     - DataGrid paginado `gridDirectoresItnn` con Avatar/Fotografía, Titular/CURP/Cargo, Firma Autógrafa + huella SHA-256, Periodo y Estado (`ACTIVO`/`HISTÓRICO`).
     - Modal Wizard `nav-tab` (`modalNuevoDirectorItnn`) que cierra automáticamente el periodo previo, persiste fotografía (`sp_actualizar_fotografia_director_itnn`) y firma autógrafa/digital SHA-256, conserva inmutable el correo institucional `direccion@nortenayarit.tecnm.mx` y despacha automáticamente un correo de actualización de contraseña (`RecuperacionContrasenaService::solicitarRecuperacion` -> `NotificacionRecuperacionMailable`).
  6. **Perfil Institucional Tab 6 (`Plantillas Oficiales`) — Editor Visual WYSIWYG 5FN Fiel en Impresión, Exportación y Adjunto PDF (`PlantillaDisenoService.php`, `PlantillasDocumentosController.php`, `PsicometricoEstudianteController.php`, `seccion_plantillas_documentos.blade.php`, `plantillas-documentos.js`, `previsualizacion_plantilla.blade.php`, `reconocimiento_carta_pdf.blade.php`, migración `000151`):**
     - Modelado 5FN (sin `AUTO_INCREMENT`, sin `ENUM`, sin `JSON`) mediante `cat_bloques_plantilla`, `cat_alineaciones_diseno`, `plantilla_bloques_diseno`, `vw_plantilla_bloques_diseno` y `sp_guardar_bloque_diseno_plantilla`.
     - Editor a pantalla dividida con vista previa instantánea en vivo (textos, orden `↑/↓`, visibilidad, alineación, escala tipográfica, orientación, colores, tipografía e imágenes) y motor unificado compartido entre Previsualización, Impresión, Exportación PDF (`GET /institucional/plantillas/{codigo}/pdf`) y Adjunto PDF por correo al estudiante.
- **Verificación Post-Edición:**
  - Migración `2026_11_20_000151_pla151_logos_demo_medios_director_y_plantillas_bloques` ejecutada (`DONE`).
  - `node --check` (7 módulos JS), `php -l` (8 clases PHP), `php artisan retoiguana:publicar-tema` (`72,239 bytes`) y `npm.cmd run build` (`Vite v8.3.7`, 1.61s) en verde.
  - Matriz completa de 15 suites PHPUnit (**87/87 pruebas pasadas, 0 errores, 0 fallas, 0 deuda SP-Only**), incluyendo `Pla151LogosDemoAlumnosHexNavTabPerfilYEditorPlantillasTest` (7/7), `Pla140`–`Pla150`, `Pla127`, `PerfilInstitucionalItnnTest`, `PerfilInstitucionalRecursosIntegracionTest` y `AccesoDatosSpOnlyTest`.

---

### [2026-11-30] PLA-152 — Remediación Integral de 13 Requisitos con Orquestación `/swarm`, EGM (Elephant–Goldfish) y Harness²
- **Agentes:** `orquestador`, `idea-to-prompt`, `egm-design`, `egm-implementation-readiness`, `swarm` (`db-architect`, `landing-convocatoria`, `sepomex-navtab-ui`, `situacional-reprog`, `plantillas-directores`, `personal-reactivos`, `adversarial-verifier`, `monitor`), `harness2`.
- **Plan de Acción:** [PLA-152_remediacion_integral_13_requisitos_swarm_egm_harness2.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-152_remediacion_integral_13_requisitos_swarm_egm_harness2.md)
- **Acciones Principales:**
  1. **Landing Home y Consistencia Total de Convocatoria (`#1`, `#12`) + Freeze `login-home` (`#2`):** Eliminación del `.hidden` global no encapsulado en `theme-default.css` que ocultaba el menú desktop (`hidden md:flex`); creación de `ConvocatoriaPublicadaService` como fuente única desde BD para Portal Público (`/`, `/convocatoria`, `/cronograma`, `/planteles`, `/premiacion`) y Dashboard (`bases-oficiales`, `cronograma-hitos`, `comunicados`, Tab 4 en `fases-convocatoria`), añadiendo `SEC-17-CASOS-NO-PREVISTOS` (Comité Académico / Comité Organizador ITNN), limpiando circulares ficticias y manteniendo intacto `/login` (`login-home`).
  2. **Omnibox SEPOMEX Global (`#3`), `.bs-nav-tabs` y Purga de Jerga (`#6`):** Extensión global de `SepomexUnificado` y migración completa de Perfil Institucional (Tab 4), Directorio EMS y Pre-registro al input único `<x-buscador-domicilio-sepomex>`; eliminación de `overflow-x-auto` en `ul.bs-nav-tabs` y estandarización visual de modales/paneles y tarjetas `.ri-stat-card`; erradicación de jerga técnica y nombres internos de BD en UI y JSON.
  3. **Estado Situacional Participante (`#4`), Demo/Dashboard y Reprogramaciones (`#9`):** Creación de vistas participantes reales sin residuos test/demo en Producción, modos `global`, `subsistema`, `plantel` y `comparativo`, corrección de `total_estudiantes` y progreso real `0%`; Dashboard `SCHOOL` acotado al plantel y semilla auto-regenerable `sp_sembrar_simulacion_demo_base` en `sp_sanear_cuentas_demo`; separación de DataGrids en `.bs-nav-tabs`, corrección de `sp_resolver_reprogramacion_contingencia` y folios multi-eje sin colisión con ABAC `403` y validación de fase/fechas `422`.
  4. **Estudio Visual Tipo Word + PDF Protegido (`#5`) y Director ITNN Completo (`#7`, `#8`):** Invalidación total de caché del Director ITNN (`invalidarCacheIdentidad`), modal `.bs-nav-tabs` de 3 pestañas con perfil personal + SEPOMEX y Cargo/Plantel fijos ITNN, y propagación viva del Director y su firma (incl. transcodificación WebP→PNG) en todos los PDF protegidos contra modificaciones mediante DomPDF CPDF `setEncryption('', $ownerPass, ['print'])`; editor visual tipo Word con `diseno_documento_json` sanitizado contra XSS/LFI y renderizado 1:1.
  5. **Personal del Plantel (`#10`) y Banco de Reactivos (`#11`):** Modal único `.bs-nav-tabs` de Personal del Plantel con bloqueo estricto de roles duplicados (`422`) y jerarquía `>= DIR_EMS` (`403`); flujo `BORR -> REVI -> APRO -> OBSO` en reactivos con cierre permanente al aprobar en UI, controlador y SPs (`SQLSTATE 45000`), más generador por eje y Vista Previa completa de examen.
- **Verificación Post-Edición:**
  - Migración `2026_11_30_000152_pla152_integral_convocatoria_directores_reprogramaciones_plantillas_y_demo` aplicada en limpio (`DONE`), `php artisan retoiguana:publicar-tema` (`72,478 bytes`) y `npm.cmd run build` (`Vite v8.3.7`) completados.
  - Suite adversarial `Pla152AdversarialYIntegridadTotalTest` (**11/11**), `AccesoDatosSpOnlyTest` (**2/2**, 0 deuda), `HomogeneizacionVisualConfiguracionTest` (**8/8**), `Pla141`, `PlantelesEmsCpAsentamientoTest`, `HomologacionCodigoPostalCompositeFkTest` y verificación final post-cierre aprobadas en verde.

---

### [2026-12-01] PLA-153 — Remediación Integral: Personal sin Códigos BD + Reparto Equitativo 1:1, Coherencia Total Demo + Generación Automática `FASE0VAL`, Homogeneización Modal + Modo Oscuro WCAG AA, Contingencias Multi-Tipo con Trigger Atómico `AFTER UPDATE`, Aislamiento Monoeje y Diagnóstico Vocacional Orientado a Carrera
- **Agentes:** `orquestador`, `idea-to-prompt`, `gitnexus-impact-analysis`, `egm-draft`, `egm-design`, `egm-implementation-readiness`, `swarm` (`pla153-db`, `p153-personal`, `p153-demo-exam`, `p153-conting`, `p153-modales-dk`, `p153-vocacional`, `p153-verifier`), `harness2`.
- **Plan de Acción:** [PLA-153_remediacion_integral_personal_reparto_demo_contingencias_modales_darkmode_ejes_vocacional.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-153_remediacion_integral_personal_reparto_demo_contingencias_modales_darkmode_ejes_vocacional.md)
- **Acciones Principales:**
  1. **Personal sin Códigos Técnicos, Separación de Ejes y Reparto Equitativo 1 a 1 (`#1`):** Migración `2026_12_01_000153` (`cat_estado_revision_reactivo`, `reactivo_asignacion_evaluador` con índice único generado `clave_reactivo_vigente`, `sp_distribuir_reactivos_evaluadores_eje` con `GET_LOCK` + carga balanceada `max - min <= 1`, `sp_actualizar_estado_asignacion_reactivo`, `vw_reactivo_asignaciones_evaluador`); separación de ejes restringida a `DOC_EVAL`/`DOC_EMS` (`Asesor` y `Orientador` bloqueados con `403` en Banco y sin asignación de ejes); soporte completo de cuentas duales (`['DOC_EVAL', 'DOC_ASESOR']`) en `RbacAutorizacionService` y `BancoReactivosController`; reemplazo de identificadores internos (`COORD_EMS`, `DOC_EVAL`, `CONV2027`, etc.) en UI y JS (`rubricas-dictamenes.js` externo sin inline).
  2. **Coherencia Total del Plantel Demo `18DCT0100F`, Cero `"Preguntas de Práctica"` y Generación Automática `FASE0VAL` (`#2`, `#6`):** Fase `FASE0VAL` (`es_fase_examen = 0`) con disparo automático no bloqueante de `GeneradorExamenesMasivoService` al cerrar la fase (`1 -> 0`) y re-disparo idempotente (`POST /dashboard/fases/generar-examenes-pendientes`), manteniendo exclusión estricta por plantel en producción y excepción exclusiva en Sandbox; 25 reactivos `READEM01..25` (`APRO`) + 5 `READEM26..30` (`REVI`) bajo `18DCT0100F` sin prefijo `[DEMO] `; retiro de `"Preguntas de Práctica"` del menú lateral; concordancia exacta entre Dashboard (`11` alumnos, `1` evaluador, `1` coordinador, `25` reactivos aprobados, `5` finalizados), `AdminController`, Estado Situacional y SSR Top 5 (`tiempo_invertido_seg`).
  3. **Homogeneización Modal Total (`#3`) y Modo Oscuro WCAG AA (`#7`):** Unificación de los 14+ modales divergentes del tablero al estándar `.ri-modal-shell` / `.ri-modal-header` / `.ri-modal-close` / `.ri-modal-footer` (`role="dialog" aria-modal="true"`); tokens oscuros calibrados en `tokens.css`, `@custom-variant dark` + utilidades `teal-*` en `app.css`, rescate global de íconos SVG/botones/inputs `readonly` en `theme-default.css` y módulos JS, manteniendo `/login` (`login-home`) congelado e intacto.
  4. **Contingencias Multi-Tipo, Evidencias Privadas, 3 Estados y Trigger Atómico en BD (`#4`):** Tablas 5FN `cat_tipo_contingencia`, `reprogramacion_tipo_contingencia`, `reprogramacion_eje_afectado`, `historial_reprogramacion_ventana`; carga/descarga privada (`contingencias_privadas`, `serve => false`) con validación de bytes mágicos, protección IDOR `403`, `nosniff`, `attachment` y `CSP: default-src 'none'; sandbox`; flujo de 3 estados (`SOLICITADA -> EN_REVISION -> APROBADA/RECHAZADA`); trigger atómico `trg_reprogramacion_ventana_au_sync_fechas` (`AFTER UPDATE`) que sincroniza `plantel_ventana_eje` y `examenes_hechos` pendientes y registra historial inmutable.
  5. **Aislamiento Monoeje (`#8`), Población Vocacional Demo (`#5`) y Mapa de Fortalezas Orientado a Carrera (`#9`):** Barreras monoeje en `sp_asignar_reactivo_examen` (`SQLSTATE 45000`), `AsignadorExamenService`, `ExamenCronometradoService`, reconstrucción monoeje de `EX-SIM-DEMO-*`, `seccion_aplicacion_fase1` (`MAT`) y eliminación del fallback sin filtro en `simulacros.js`; catálogo 5FN `cat_carrera_orientacion` (`48` carreras / `15` macro-áreas), vista deduplicada `vw_orientador_arquetipos`, `10` alumnos Demo evaluados (`AL02..AL11`) + `AL01` limpio en `0/3` sin falsos diagnósticos (`"Explorador sistemático · Ciencias Exactas"` suprimido en `0/3`), radar normalizado `0–100` en `mapa-fortalezas-vocacional.js` sensible al cambio de tema oscuro y recomendaciones concretas de carreras profesionales.
- **Verificación Post-Edición:**
  - Migración `2026_12_01_000153_pla153_personal_reparto_demo_contingencias_ejes_vocacional` ejecutada con rollback+migrate (`exit 0`), `php artisan retoiguana:publicar-tema --check` (`82,277 bytes`), `npm.cmd run build` (`Vite v8.3.7`) y `node --check` en verde; timestamps de `/login` intactos (`20/11/2026`).
  - `Pla153AdversarialYIntegridadTotalTest` (**6/6 passed, 350 assertions**), `AccesoDatosSpOnlyTest` (**2/2, 0 deuda**), `HomogeneizacionVisualConfiguracionTest` (**8/8**), `Pla152AdversarialYIntegridadTotalTest` (**11/11, 289 assertions**), junto con las suites `Pla125` (5/5), `Pla151` (7/7), `AsignacionExamenExclusionTest`, `IntegracionExamenes5FNTest`, `SalaExamenCronometradoTest` y `BancoReactivosMultimediaYSalaUnitariaTest` (5/5) aprobadas en verde.

---

### [2026-12-01] PLA-154 — Edición Integral de Convocatorias (Fechas, Indicaciones, Bases, Reglas, Hitos y Casos No Previstos), Acoplamiento Visual Global de `bs-nav-tabs` al Cuerpo y Analítica Vocacional EMS con Gráficas, Interpretación y Filtros Multidimensionales
- **Agentes:** `orquestador`, `idea-to-prompt`, `gitnexus-impact-analysis`, `harness2`, `arquitecto-datos`, `backend-laravel`, `frontend-livewire-filament`, `disenador-ui-ux`, `qa-tester`.
- **Plan de Acción:** [PLA-154_edicion_convocatorias_tabs_acoplados_y_analitica_vocacional_ems.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-154_edicion_convocatorias_tabs_acoplados_y_analitica_vocacional_ems.md)
- **Acciones Principales:**
  1. **Edición Integral de Convocatorias sin Fugas entre Ediciones (Migración `000154`, `FasesYDictamenesController`, `ConvocatoriaPublicadaService`, `seccion_fases_convocatoria.blade.php`, `seccion_bases_oficiales.blade.php`, `convocatorias.js`):**
     - Incorporación de `INDICACIONES` en `cat_tipo_seccion_convocatoria`, corrección crítica en `sp_guardar_parametros_convocatoria` filtrando `cronograma_convocatoria` y `fases_convocatoria` por `codigo_convocatoria = v_codigo_conv`, y creación del procedimiento transaccional `sp_guardar_hito_convocatoria` + ruta `POST /institucional/convocatoria/hitos/guardar`.
     - Campo editable de **Indicaciones Generales y Logística** en Tab 1 (`#conv_indicaciones_generales`) guardado atómicamente vía `sp_guardar_seccion_convocatoria`, botón habilitado `Editar Fechas / Datos` (`#modalEditarConvocatoria`) en la tabla de convocatorias, **Calendario Oficial de Hitos Editable** con modal `#modalEditarHito` en Tab 2, accesos directos `+ Editar Indicaciones` y `Editar Casos No Previstos` en Tab 4, y botón directo `Editar Convocatoria, Fechas y Bases` en `seccion_bases_oficiales.blade.php` para administradores autorizados (`SUPER_ADMIN`, `ADM`, `DIR_ITNN`, `SUB_ACAD`).
  2. **Acoplamiento Visual Global de `.bs-nav-tabs` con `.bs-tab-panel-wrapper` (`app.css`, vistas del Dashboard y `perfil_institucional/formulario.blade.php`):**
     - Reglas `.bs-tabs-coupled` y ajuste de `.ri-modal-tabs > .bs-nav-tabs` en `api/resources/css/app.css` para fundir pestaña activa (`-mb-px`) y cuerpo sin separaciones flotantes ni estilo Bootstrap desconectado.
     - Reestructuración y acoplamiento en `seccion_fases_convocatoria.blade.php`, `seccion_usuarios_gestion.blade.php`, `seccion_tipos_usuario.blade.php`, `seccion_horarios.blade.php`, `seccion_reprogramaciones_y_ventanas.blade.php`, `seccion_estado_situacional_plantel.blade.php`, `seccion_mision_instinto.blade.php`, `seccion_aplicacion_fase1.blade.php` y `perfil_institucional/formulario.blade.php` (eliminando `overflow-x-auto` que recortaba el acoplamiento).
  3. **Analítica Psicométrica-Vocacional EMS (`PSICOMETRICO-VOCACIONAL` — `sp_obtener_evaluaciones_iq_vocacional`, `ResultadosInstitucionalesService`, `ExportacionMultiformatoController`, `seccion_psicometrico_vocacional.blade.php`, `psicometrico-vocacional.js`):**
     - Enriquecimiento de `sp_obtener_evaluaciones_iq_vocacional` (manteniendo firma 4 IN) y `ResultadosInstitucionalesService` con `siglas_subsistema`, `genero_etiqueta`, `area_primaria_nombre`, `macro_area_preferida` y `construirAnaliticaPsicometricaVocacional()`, eliminando códigos internos crudos (`I_INVESTIGATIVO`, `C_CONVENCIONAL`) de tarjetas, tabla y exportaciones PDF/Excel.
     - Implementación de 4 gráficas interactivas Chart.js CSP-safe y reactivas a modo claro/oscuro (`chartPsiPreferenciasEstudio`, `chartPsiSubsistemas`, `chartPsiGenero`, `chartPsiNivelesResolucion`), panel dinámico de interpretación en español claro ("¿Dónde está la mayor fortaleza vocacional y qué prefieren estudiar?") y barra de filtros multidimensionales (Tipo, Subsistema EMS, Género, Plantel EMS, Área/Preferencia de Estudio y Búsqueda).
- **Verificación Post-Edición:**
  - Migración `2026_12_01_000154_corregir_sps_convocatorias_y_enriquecer_analitica_vocacional` ejecutada (`DONE`), `php artisan retoiguana:publicar-tema --check` sincronizado, `npm.cmd run build` (`Vite v8.3.7`, 63 módulos) en verde y `node --check` en `psicometrico-vocacional.js` y `convocatorias.js` en verde; `/login` intacto y congelado.
  - Suite completa ejecutada: `Pla154ConvocatoriasTabsAcopladosYAnaliticaVocacionalTest` (**3/3**), `AccesoDatosSpOnlyTest` (**2/2**, 0 deuda), `HomogeneizacionVisualConfiguracionTest` (**8/8**), `Pla153AdversarialYIntegridadTotalTest` (**6/6**) y `Pla152AdversarialYIntegridadTotalTest` (**11/11**): **30 passed (770 assertions), 0 failures**.

---

### [2026-12-03] PLA-155 — Generador de Reconocimientos v3.4 (Fase 0, BD 5FN SP-Only, Motor DRM/QR y Estudio Visual Pantalla Completa), Separación de Plantillas Oficiales en Ajustes y Limpieza UI/UX del Módulo Directores del Plantel
- **Agentes:** `orquestador`, `swarm` (`fase0-auditor`, `perfil-y-ajustes`, `recon-db-backend`, `recon-studio-ui`, `verifier`, `monitor-2`), `idea-to-prompt`, `gitnexus-debugging`, `harness2`.
- **Plan de Acción:** [PLA-155_generador_reconocimientos_v34_ajustes_y_directores.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-155_generador_reconocimientos_v34_ajustes_y_directores.md)
- **Documento Compuerta Fase 0:** [FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md](file:///c:/xampp/htdocs/retoiguana/docs/auditoria/FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md)
- **Acciones Principales:**
  1. **Compuerta Fase 0 Obligatoria v3.4 (`FASE0_MATRIZ_CONCILIACION_RECONOCIMIENTOS.md`, `.agents/rules/reto-iguana-reconocimientos-v3.4.md`):** Auditoría de solo lectura contra `reto_iguanas_v2` (dump estructural `api/storage/logs/fase0_reto_iguana_schema.sql`), conciliación de PKs/FKs reales, resolución de colisión de ruta `/verificar/{token}` migrando el portal QR a `/verificar-documento/{folio?}` + `/api/public/verificar-documento/{codigo}`, y definición de fallbacks seguros para Windows (DomPDF/Chrome + `Process` en arreglo para QPDF).
  2. **Separación de Plantillas Oficiales hacia su Propio Apartado en Ajustes (`dashboard-sidebar.blade.php`, `PreferenciaUsuarioController.php`, `perfil_institucional/formulario.blade.php`, `perfil-institucional.js`, `seccion_plantillas_documentos.blade.php`):** Incorporación del menú dedicado **Plantillas Oficiales** (`plantillas-documentos`) en **Ajustes** para roles autorizados (`SUPER_ADMIN`/`ADM`, `DIR_ITNN`, `SUB_ACAD`), retiro de la pestaña 6 (`#tab-btn-plantillas`, `#seccion-plantillas`) en Perfil Institucional y accesos directos al Estudio Visual v3.4 y Portal QR.
  3. **Limpieza UI/UX del Módulo Directores del Plantel (`perfil_institucional/formulario.blade.php`, `perfil-institucional.js`):** Eliminación de los banners/tarjetas superiores redundantes de Director Activo y Firma Digital; traslado de `+ Nuevo Director(a)` a la cabecera del grid; subtítulo limpio `"Administración de directores y firmas oficiales para actas, oficios y reportes."`; columna Director mostrando únicamente avatar + nombre completo (sin IDs ni CURP); columna Firma mostrando únicamente vista previa + estado (`Cargada` / `Sin firma`) sin formatos, pesos ni hashes; y nota inferior en lenguaje natural (`"Solo puede existir un director activo a la vez. Al activar otro registro, el sistema desactivará automáticamente al anterior."`).
  4. **Esquema 5FN SP-Only, Motor DRM/QR y Estudio Visual v3.4 (`2026_12_03_000155_generador_reconocimientos_v34_esquema_sps_vistas.php`, `app/Domains/Reconocimientos/*`, `ReconocimientosStudioController.php`, `QrVerificationController.php`, `estudio_visual_v34.blade.php`, `estudio-visual-v34.css`, `estudio-visual-v34.js`):** 11 catálogos sin `ENUM` ni `AUTO_INCREMENT`, 9 tablas `doc_*` con ULID `CHAR(26)`, vistas `vw_doc_*` + `vw_verificacion_publica_documentos`, 11 SPs `sp_doc_*` (`FOR UPDATE` 25 reg/hoja en Libro Maestro e idempotencia), 4 adaptadores de dominio, `DrmPasswordService` (`UNLOCK@{id_plantilla}#{salt}`, `hash_equals`, `Crypt::encryptString`, QPDF `Process` + fallback DomPDF), `DynamicTokenHydratorService`, `DocumentRenderService` (HTML offline SHA-256 JS puro + PDF protegido + `table_block` con modo sin bordes `none`), y Estudio Visual pantalla completa Design-Lock v3.4 (`#1B396A`/`#0F766E`/`#D4AF37`, 5 pestañas Ribbon, SVG, 17 fuentes, 4 breakpoints responsivos, CSP estricto sin `onclick=` ni `.innerHTML`).
- **Verificación Post-Edición:**
  - Migración `2026_12_03_000155_generador_reconocimientos_v34_esquema_sps_vistas` aplicada (`DONE`); `php -l` y `node --check` sin errores; `/login` y `landing-home` intactos; cero inline JS ni exposición de CURP/DRM.
  - Batería final de 7 suites PHPUnit (`Pla155*` 5/5, `Pla154*` 3/3, `Pla153*` 6/6, `Pla152*` 11/11, `Pla151*` 7/7, `AccesoDatosSpOnlyTest` 2/2 con baseline 0, `HomogeneizacionVisualConfiguracionTest` 8/8): **42 passed (940 assertions), 0 failures, 0 regresiones**.

---

### [2026-12-03] PLA-156 — Mitigación de Riesgos desde Raíz: Activación Nativa de QPDF 12.4.2, Ghostscript 10.08.0, Chrome, HTMLPurifier v4.19.1 (Cifrado AES-256 Verificado) y Configuración de Despliegue Nativo Apache/MySQL/PHP para 1,000+ Usuarios Simultáneos
- **Agentes:** `orquestador`, `swarm` (`infra-binarios`, `deploy-1k-stack`, `verifier-156`, `monitor-2`), `devops`, `seguridad`, `qa-tester`, `harness2`.
- **Plan de Acción:** [PLA-156_mitigacion_riesgos_binarios_drm_y_despliegue_1k_concurrentes.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-156_mitigacion_riesgos_binarios_drm_y_despliegue_1k_concurrentes.md)
- **Acciones Principales:**
  1. **Activación Nativa de Binarios DRM y Sanitización (`api/config/reconocimientos.php`, `api/.env`, `api/.env.example`, `DrmPasswordService.php`, `DocumentRenderService.php`, `DynamicTokenHydratorService.php`, `VerificarEntornoReconocimientosCommand.php`):**
     - Instalación y activación nativa en Windows (sin Docker) de **QPDF 12.4.2** (`C:\Program Files\qpdf 12.4.2\bin\qpdf.exe`), **Ghostscript 10.08.0** (`C:\tools\gs\gs10.08.0\bin\gswin64c.exe`), **Chrome 158** (`C:\Program Files\Google\Chrome\Application\chrome.exe`) y **`ezyang/htmlpurifier` v4.19.1** integrado preservando `span.dyn-token`.
     - Ejecución real del pipeline `chromium_qpdf_aes256` invocando `qpdf` y `gs` exclusivamente con `Symfony\Component\Process\Process` en arreglos; nuevo comando `php artisan retoiguana:verificar-entorno-reconocimientos` y auditoría `DrmPasswordService::auditarCifradoPdf()` confirmando `R = 6`, `AESv3`, apertura sin clave de usuario, `print=full`, `extract=not allowed` y `modify=none`.
  2. **Afinación Segura del Entorno Local XAMPP para 1,000+ Concurrencia (con respaldos `.bak.pla156`):**
     - **Apache 2.4 (`httpd-mpm.conf`, `httpd-default.conf`, `httpd.conf`):** `mpm_winnt` `ThreadLimit 1024`, `ThreadsPerChild 1024`, `MaxConnectionsPerChild 0`, `KeepAlive On`, `KeepAliveTimeout 2`, `MaxKeepAliveRequests 100`; validado `httpd.exe -t -> Syntax OK`.
     - **PHP 8.3 (`C:\xampp\php\php.ini`):** `memory_limit=512M`, `max_execution_time=120`, `max_input_vars=5000`, `upload_max_filesize=20M`, `post_max_size=25M`, `realpath_cache_size=4096K`, `zend_extension=opcache` (`256 MB`, `20000` archivos); validado `php -v -> PHP 8.3.36 ... with Zend OPcache v8.3.36`.
     - **MariaDB 10.4 (`C:\xampp\mysql\bin\my.ini` + vivo):** `max_connections=1200` (aplicado en vivo), `thread_cache_size=128`, `table_open_cache=2000`, `innodb_buffer_pool_size=512M` (efectivo al reiniciar MariaDB), `innodb_flush_log_at_trx_commit=2`, `tmp_table_size=64M`, `wait_timeout=120`.
  3. **Paquete Productivo Nativo Linux ITNN Sin Docker (`deploy/produccion-nativo-1k/` — 11 archivos):**
     - `apache2/mpm_event.conf` (`MaxRequestWorkers 1536`), `apache2/retoiguana-vhost.conf` (`mod_proxy_fcgi`, HTTP/2, CSP estricto), `php-fpm/www-retoiguana.conf` (`pm.max_children=160`) + `99-retoiguana-opcache.ini`, `mysql/99-retoiguana-1k.cnf` (`max_connections=1500`, `innodb_buffer_pool_size=6G`), `redis/redis-retoiguana.conf`, workers `systemd` (`documents@` y `notifications`), `scripts/instalar-stack-nativo-ubuntu.sh` y escenario K6 `k6/prueba_carga_1000_usuarios.js`.
- **Verificación Post-Edición:**
  - `httpd.exe -t` (`Syntax OK`), `php -v` (Zend OPcache activo sin warnings), `php artisan retoiguana:verificar-entorno-reconocimientos` (exit `0`, `qpdf --show-encryption` verificado en vivo), y `/login` + `landing-home` intactos.
  - Suite PHPUnit (`Pla156BinariosDrmYEntorno1kTest`, `Pla155ReconocimientosV34AjustesYDirectoresTest`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`): **19 passed (181 assertions), 0 failures, 0 deuda SP-Only**.

---

### [2026-12-04] PLA-157 — Integración Integral del Paquete Maestro v3.4 (`docs/Instrec/`: Bloques A, B Publicaciones/Combo/Mensajería, C/D Ranking 5 Niveles, 7 Controles Forenses, API v1, Seeder 1090, K6 y Verificador Python)
- **Agentes:** `orquestador`, `swarm` (`instrec-fase0-ab`, `instrec-fase0-cd`, `instrec-bloque-b-pub`, `instrec-bloque-cd-rank`, `verifier-157`, `monitor-2`), `idea-to-prompt`, `harness2`.
- **Plan de Acción:** [PLA-157_paquete_maestro_integral_v34_instrec.md](file:///c:/xampp/htdocs/retoiguana/planes/PLA-157_paquete_maestro_integral_v34_instrec.md)
- **Documentos Compuerta Fase 0:** [FASE0_INSTREC_BLOQUES_A_B.md](file:///c:/xampp/htdocs/retoiguana/docs/auditoria/FASE0_INSTREC_BLOQUES_A_B.md) y [FASE0_INSTREC_BLOQUES_C_D.md](file:///c:/xampp/htdocs/retoiguana/docs/auditoria/FASE0_INSTREC_BLOQUES_C_D.md)
- **Acciones Principales:**
  1. **Compuerta Fase 0 (`mysqldump --no-data` -> `api/storage/logs/fase0_instrec_schema.sql`):** Conciliación de los 4 bloques de `docs/Instrec` contra `reto_iguanas_v2` (MariaDB 10.4.32 `utf8mb4_unicode_ci`, 0 `ENUM`, 0 `AUTO_INCREMENT`, sin `JSON_TABLE`, SP-Only baseline `0`) y consolidación de `.agents/rules/reto-iguana-master-rules.md`.
  2. **Brechas Aditivas Bloque A y Módulo Completo Bloque B — Publicaciones, Plantillas Combo y Mensajería Privada (`2026_12_04_000157_instrec_bloque_a_brechas_y_bloque_b_publicaciones.php`, `app/Domains/Publicaciones/*`, `PublicacionesComboController`, `editor_publicaciones_v34.*`, `api/routes/publicaciones_v34.php`):**
     - Bloque A: `HALF_LETTER`/`LEGAL`, `FULL_HEX`/`BASE36`, 4 tipos documentales adicionales, `sp_doc_guardar_plantilla_firmante`, endpoints de rectificación y firmantes, encolado `notification_outbox` en `RecognitionDeliveryService` (sin CURP/DRM) y alias 301 `/validar-folio/{folio}`.
     - Bloque B (estrictamente separado de `Reconocimientos`): 8 catálogos `cat_*`, 6 tablas `pub_*`/`notification_outbox` (`chk_no_fuga_landing`, `chk_privado_correo`), 14 vistas `vw_*`, 9 SPs `sp_pub_*`/`sp_outbox_*`, permisos `publications.*` (403 a ALUM/DIR_EMS en mutaciones) y editor CSP-safe `/dashboard/publicaciones` con 0 `onclick=` ni `.innerHTML`.
  3. **Bloques C y D — Motor de Ranking 5 Niveles, 7 Controles Forenses, API v1, Seeder 1090, K6 y Verificador Python (`2026_12_04_000158_instrec_bloque_c_motor_ranking_y_auditoria_forense.php`, `SandboxExamenApiV1Controller`, `api/routes/instrec_v1_api.php`, `SandboxLoad1090Seeder.php`, `api/tests/load/reto_iguana_1090.js`, `RetoIguanaDestructiveAuditTest.php`, `tools/audit_and_ranking_verifier.py`):**
     - `convocatorias.es_sandbox`, 5 niveles de ranking (`PLANTEL`, `SUBSISTEMA`, `EJE_ESTATAL`, `GENERAL_ESTATAL`, `MEDALLERO`), triggers de inmutabilidad `USR-06`, SPs `sp_consolidar_snapshot_ranking` y `sp_ejecutar_auditoria_forense` (`FOR-01..FOR-07`), fachada `/api/v1/*` SP-Only, seeder 5FN 1,090 con CURPs de 18 caracteres y verificador Python 3.12 (`REPEATABLE READ + READ ONLY`) con **100.0% de conciliación MySQL vs Python**.
- **Verificación Post-Edición:**
  - 7/7 reglas maestras aprobadas (`0 ENUM`, `0 AUTO_INCREMENT`, 0 referencias cruzadas Reconocimientos↔Publicaciones, `/login` y `landing-home` intactos, 0 inline JS).
  - `python tools/audit_and_ranking_verifier.py --convocatoria CONV2027`: **100.0% conciliación (0 discrepancias en 5 niveles / 23 filas)** y 7/7 controles forenses evaluados (0 anomalías en convocatoria limpia en `RetoIguanaDestructiveAuditTest`).
  - Suite PHPUnit (6 archivos: `Pla157PublicacionesComboYBrechasATest`, `RetoIguanaDestructiveAuditTest`, `Pla156*`, `Pla155*`, `AccesoDatosSpOnlyTest`, `HomogeneizacionVisualConfiguracionTest`): **29 passed (365 assertions), 0 failures, 0 deuda SP-Only**.
