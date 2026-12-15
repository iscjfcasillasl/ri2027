# Bitácora de Planes de Acción — Libro I (PLA-001 al PLA-100)

> **Tomo Bibliográfico I**: Contiene el registro histórico inmutable de los primeros 100 planes de acción ejecutados en la plataforma Reto Iguana ITNN (Periodo Octubre - Noviembre 2026).

---

## Registro Resumido de Planes de Acción (Tomo I)


|---|---|---|---|---|---|---|---|

| **PLA-001** | `v1.0` | 2026-10-14 | `arquitecto-datos` / `backend-laravel` | Transición y Adopción del Modelo Reto Iguana ITNN | Diagnóstico del sistema `/api` actual, establecimiento de reglas absolutas (cero autoincrementales, cero ENUM, cero plain passwords, identidad CURP, exclusión por plantel), creación del catálogo de 10 agentes y hoja de ruta de refactorización hacia Laravel + Filament + Livewire + Python. | **Completado** | [plan_de_accion.md](./v1_adopcion_modelo_retoiguana/plan_de_accion.md) |

| **PLA-002** | `v1.0` | 2026-10-14 | `orquestador` | Integración de Reglas de Base de Datos y Políticas de la Estrategia Dual Reto Iguana | Implementación del Agente Orquestador, consolidación del modelo relacional en español y claves naturales integrando `diseño db.pdf` con `diseño plataforma.docx`, políticas de tracks hacia ingenierías ITNN (TIC, IGE, IDC) y seguimiento longitudinal por CURP. | **Completado** | [plan_de_accion.md](./v2_actualizacion_db_politicas_retoiguana/plan_de_accion.md) |

| **PLA-003** | `v1.0` | 2026-10-14 | `orquestador` | Evolución Histórica, Nomenclaturas Descriptivas Cortas e Integración Postal | Documentación de las 4 eras evolutivas de la plataforma, estandarización de claves naturales en códigos descriptivos cortos (`ADM`, `CBTA`, `MAT`, `OPC_UNI`, etc.), importación e integración de `cod_post` local a `ciencias_basicas` y creación de `vista_consulta_codigo_postal` con cobertura de Nayarit. | **Completado** | [plan_de_accion.md](./v3_evolucion_db_nomenclaturas_cod_post/plan_de_accion.md) |

| **PLA-004** | `v2.0` | 2026-10-14 | `orquestador` | Migración retoIguana, Entidad planteles_medio_superior y Población Nacional EMS | Estandarización de tipos VARCHAR(5) (CPs, municipios, ciudades) y VARCHAR(2) (estados, tipos asenta), renombrado de entidad a `planteles_medio_superior`, re-ejecución y población completa de las 13,636 escuelas EMS del PDF nacional con códigos postales SEPOMEX vinculados y suite de pruebas pasando. | **Completado** | [plan_de_accion.md](./v4_migracion_retoiguana_catalogo_planteles/plan_de_accion.md) |

| **PLA-005** | `v1.0` | 2026-10-14 | `orquestador` | Población Integral del Catálogo Postal Nacional con Claves [00001 - ZZZZZ] | Extracción oficial de SEPOMEX (`CPdescarga.txt` / `CPdescarga.xls`), asignación consecutiva ascendente en base 36 para `id_asentamiento` (`00001` a `03EYR`), reutilización de claves existentes de estados, municipios y tipos, comando Artisan `retoiguana:poblar-codigos-postales`, ingesta de 159,363 asentamientos en `retoIguana` y `cod_post` con vistas homogéneas. | **Completado** | [plan_de_accion.md](./v5_poblacion_catalogo_postal_nacional/plan_de_accion.md) |

| **PLA-006** | `v1.0` | 2026-10-14 | `orquestador` | Vinculación Postal de Persona y Planteles con Autocompletado Livewire | Vinculación FK de `personas` y `planteles_medio_superior` hacia `asentamientos(id_asentamiento)`, desarrollo de `CatalogoPostalService`, componente reactivo Livewire `RegistroAspirante` con autocompletado en tiempo real por CP y filtro predictivo de escuelas, y pruebas Pest pasando. | **Completado** | [plan_de_accion.md](./v6_vinculacion_postal_livewire_aspirantes/plan_de_accion.md) |

| **PLA-007** | `v1.0` | 2026-10-15 | `orquestador` | Paneles Filament Directores EMS, Evaluaciones Psicométricas Neutrales y Examen con Exclusión | Panel Filament para Directores EMS con validación de inscripciones por escuela, test psicométrico de CI lógico opcional e inventario vocacional RIASEC neutral sin sesgo hacia carreras ITNN, y motor de asignación de exámenes con exclusión estricta por plantel autor. | **Completado** | [plan_de_accion.md](./v7_filament_directores_psicometrico_exclusion/plan_de_accion.md) |

| **PLA-008** | `v1.0` | 2026-10-15 | `orquestador` | Sala Virtual de Examen Cronometrado en Vivo con Recuperación de Avance y Aleatorización | Sala virtual en Livewire para examen de ciencias básicas en tiempo real, temporizador sincronizado con servidor/Redis inviolable, persistencia y recuperación de avance ante caídas o pausas, doble aleatorización (preguntas y opciones) con mapeo fidedigno de aciertos, auto-envío por expiración y evaluación psicométrica. | **Completado** | [plan_de_accion.md](./v8_sala_virtual_examen_cronometrado/plan_de_accion.md) |

| **PLA-009** | `v1.0` | 2026-10-15 | `orquestador` | Analítica Psicométrica en Python, MFA, Sesión Única Concurrente y Confidencialidad Evaluadora | Microservicio Python 3.11+ para analítica psicométrica (discriminación D, correlación biserial r_pbi, sesgo DIF), actas de finalistas y constancias con QR, provisión de Super Admin con MFA, control estricto de sesión única activa y confidencialidad de resultados hasta dictamen del Comité. | **Completado** | [plan_de_accion.md](./v9_analitica_python_mfa_sesion_unica/plan_de_accion.md) |

| **PLA-010** | `v1.0` | 2026-10-15 | `orquestador` | Panel Comité Evaluador en Filament, Registro de Evaluadores, Activación con Contraseña Fuerte y MFA | Panel Filament /admin para auditoría de reactivos críticos y publicación oficial de resultados por eje, registro de evaluadores por plantel, folio participante unívoco por evento, enlace de confirmación por correo y activación con contraseña 8-14 caracteres y MFA. | **Completado** | [plan_de_accion.md](./v10_panel_evaluador_activacion_mfa/plan_de_accion.md) |

| **PLA-011** | `v1.0` | 2026-10-15 | `orquestador` | Intercepción Global de Errores Técnicos y Folios Sin Guiones Ni Espacios | Intercepción transversal de excepciones en bootstrap y controladores con cero fugas de SQLSTATE/detalles técnicos, columna virtual email en cuentas_acceso, y estandarización obligatoria de folios continuos compactos sin guiones y sin espacios. | **Completado** | [plan_de_accion.md](./v11_intercepcion_errores_folios_sin_guiones/plan_de_accion.md) |

| **PLA-012** | `v1.0` | 2026-10-15 | `orquestador` | Landing Convocatoria Oficial 2027, Modelo ER, Recuperación de Contraseña y Calibración K6 | Modelo ER de la Convocatoria 2027 normalizado en español (tracks, fases, cronograma, estímulos), renovación de landing home con logo ITNN ampliado, pre-registro, recuperación de contraseña fuerte con tokens y calibración del simulador K6 para 1000 sustentantes. | **Completado** | [plan_de_accion.md](./v12_landing_convocatoria2027_recuperacion_k6/plan_de_accion.md) |

| **PLA-013** | `v1.0` | 2026-10-15 | `orquestador` | Logotipo Oficial Reto Iguana, Banner Horizontal 2027, Seguimiento de Pre-Registros en Filament y Calibración K6 | Integración de `Reto Iguana_ Descubre tu talento.png`, composición del banner horizontal con paleta oficial (lima, oro, navy, cian), panel de seguimiento de pre-registros en tiempo real en Filament /admin con widgets en vivo, notificaciones institucionales por email con mitigación de expiración de 2 horas y calibración de K6 para 1000 sustentantes. | **Completado** | [plan_de_accion.md](./v13_banner_logo_oficial_seguimiento_preregistros/plan_de_accion.md) |

| **PLA-014** | `v1.0` | 2026-10-15 | `orquestador` | Redirección de Sesión Web, Perfiles Canónicos con Google MFA, Landing Clara Convocatoria 2027, Edición Filament, Colas y Exportación | Redirección de sesión web `Auth::guard('web')` en `/login`, rediseño de landing home en paleta clara con datos dinámicos de convocatoria sin login embebido, migración de roles ITNN (`DPTO_PLAN`, `DPTO_VINC`, `DPTO_ACAD`) y credenciales Google en `cuentas_acceso`, sembrado de 7 perfiles canónicos con MFA, `ConvocatoriaResource` en Filament Admin, exportación oficial a Excel (CSV con UTF-8 BOM) y PDF con membrete institucional, y procesamiento asíncrono de correo con colas `ShouldQueue`. | **Completado** | [plan_de_accion.md](./v14_redireccion_sesion_canonicos_landing_clara_colas_exportacion/plan_de_accion.md) |

| **PLA-015** | `v1.0` | 2026-10-15 | `orquestador` | MFA por Correo Electrónico Institucional, Retiro de Lista Canónica en Login, Pre-Registro con Búsqueda de Localidad/CP, Cascada de Escuelas y Multi-Ejes | Envío y validación de código MFA de 6 dígitos por correo electrónico institucional para accesos Google, login directo por contraseña sin MFA y redirección inmediata por rol, retiro de lista de canónicos en `/login`, pre-registro `/registro` en paleta clara con botón de retorno al landing, búsqueda tipo lista por localidad o CP con persistencia de calle y número exterior, selección de escuela en cascada Estado -> Municipio -> Plantel, eliminación de registro de promedio y selección múltiple de ejes temáticos. | **Completado** | [plan_de_accion.md](./v15_mfa_correo_google_registro_domicilio_escuelas_ejes/plan_de_accion.md) |

| **PLA-016** | `v1.0` | 2026-10-15 | `orquestador` | Catálogos Normalizados en BD, Datepicker, Google OAuth Oficial y Actualización Masiva de Planteles EMS desde PDF | Eliminación de listas quemadas en formularios (validación `exists:generos,codigo_genero` y `exists:ejes_conocimiento,codigo_eje`), datepicker interactivo Flatpickr en español, integración oficial de credenciales Google OAuth 2.0 con restricción de dominio `nortenayarit.tecnm.mx` y MFA por correo, rutas de imágenes dinámicas desde la tabla `convocatorias`, migración 19 (`planteles_medio_superior.nombre` VARCHAR(350), `localidad` VARCHAR(255)) y ETL de 13,636 escuelas cruzadas con el asentamiento y CP más cercano de SEPOMEX. | **Completado** | [plan_de_accion.md](./v16_catalogos_db_google_oauth_actualizacion_planteles_pdf/plan_de_accion.md) |

| **PLA-017** | `v1.0` | 2026-10-16 | `orquestador` | Plantilla Global y Vistas del Portal con Paleta Oficial de Convocatoria, Navegación SPA y Ancho Completo | Adopción de la paleta oficial de `docs/Convocatoria_.png` (azul rey, azul marino, naranja acento, verde iguana, amarillo oro, celeste), tokens CSS globales y componentes `ri-*`, plantilla maestra Blade de 3 secciones (header doble nivel, cuerpo `flex-1` `w-full max-w-none`, footer `mt-auto`), navegación reactiva SPA con `wire:navigate`, interceptor JS de enlaces externos con `target="_blank"` y `rel="noopener noreferrer"`, vistas públicas Livewire de 8 secciones institucionales, y configuración equivalente para paneles Filament (`maxContentWidth('full')`, `spa()`, `topNavigation()`, `PanelsRenderHook`). | **Completado** | [plan_de_accion.md](./v17_plantilla_global_paleta_convocatoria_spa/plan_de_accion.md) |

| **PLA-018** | `v1.0` | 2026-10-16 | `orquestador` | Pre-Registro Wizard Livewire, Identidad Institucional en Caché, DDL MySQL con Triggers y Carga Ágil | Persistencia de identidad oficial en `identidad_institucional`, inyección con `Cache::rememberForever()`, footer optimizado con `loading="lazy"` y dimensiones fijas contra CLS, Wizard compacto en 3 pasos con `wire:model.blur` y máscaras `x-mask`, validación estricta (CURP 18, Teléfono 10 dígitos, Correo RFC), índice único compuesto `idx_convocatoria_curp`, tabla inmutable `bitacora_cambios_catalogos` con trigger de auditoría de claves primarias, y triggers de normalización en MySQL. | **Completado** | [plan_de_accion.md](./v18_preregistro_wizard_identidad_ddl_cache_agil/plan_de_accion.md) |

| **PLA-019** | `v1.0` | 2026-10-16 | `frontend-livewire-filament` / `analista-funcional` | Desacoplamiento de Alineación de Carreras en Vistas Públicas de Tracks | Retiro de la alineación y exposición de carreras del ITNN (ITIC, IGE, IDC) en las vistas públicas del portal (`inicio`, `categorias`, `premiacion`, `login`) para mantener la correlación como control interno institucional sin sesgar a los aspirantes, preservando la columna relacional en BD e incorporando test de regresión automatizado. | **Completado** | [plan_de_accion.md](./v19_desacoplamiento_alineacion_carreras_vistas_publicas/plan_de_accion.md) |

| **PLA-020** | `v1.0` | 2026-10-16 | `frontend-livewire-filament` / `backend-laravel` | Captura de Input Text en Mayúsculas (UPPERCASE) y Mitigación de Overlay Oscuro de Livewire | Diagnóstico de causa-raíz de recuadro oscuro (error 500 por intento de driver SQLite en caché durante actualización Livewire), blindaje de conexión a MySQL, migración a `CACHE_STORE=file`, respuesta JSON en excepciones `X-Livewire` (cero modales oscuros), captura forzada en mayúsculas en tiempo real en todos los input text (CSS, Alpine `@input`, listener global nativo) y hooks reactivos backend con `mb_strtoupper(..., 'UTF-8')`. | **Completado** | [plan_de_accion.md](./v20_captura_uppercase_y_mitigacion_overlay_livewire/plan_de_accion.md) |

| **PLA-021** | `v1.0` | 2026-10-16 | `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` | Refactorización 5NF, Claves Naturales, Imágenes CID, Folios Compactos y Filament RelationManagers | Migración del logotipo oficial a `public/images/logos/logo_itnn.png`, incrustación CID nativa `$message->embed()` con fallback en correos, algoritmo de folios compactos Base32 de 9 caracteres (`RI27-XXXX`), refactorización 5NF de `planteles_medio_superior` con `cat_subsistemas` y vista `vw_planteles_medio_superior_detalle`, descomposición relacional 5NF de convocatorias (objetivos, reglas pivote y cronograma con check de fechas y `deleted_at`), y 3 RelationManagers en Filament Admin. | **Completado** | [plan_de_accion.md](./v21_arquitectura_5nf_convocatorias_planteles_folios/plan_de_accion.md) |

| **PLA-022** | `v1.0` | 2026-10-16 | `arquitecto-datos` / `backend-laravel` / `seguridad` | Arquitectura de Base de Datos Enterprise, Zero-Trust ORM y Normalización 5NF | Desacoplamiento total del ORM (Zero-Trust Data Layer), lecturas exclusivas por vistas SQL (`vw_*`) consumidas por `ReadOnlyViewModel` (bloqueo en tiempo de ejecución de `create`, `save`, `update`, `delete`), escrituras atómicas exclusivas vía Stored Procedures (`sp_*`) y funciones (`fn_*`), tabla inmutable de auditoría con UUID y SHA-256, supresión absoluta de borrado desde web (`canDelete = false`), y permisos PoLP de MySQL para `usr_web_portal`. | **Completado** | [plan_de_accion.md](./v22_arquitectura_enterprise_zerotrust_5nf/plan_de_accion.md) |

| **PLA-023** | `v1.0` | 2026-10-16 | `arquitecto-datos` / `backend-laravel` / `qa-tester` | Consolidación de Entidades Duplicadas, Renombrado Normativo de Catálogos (cat_*) y Actualización SQL | Consolidación de entidades duplicadas conservando la versión con mayor información (`cat_subsistemas` con 45 registros, `convocatoria_cronograma` con triggers bidireccionales, `bitacora_auditoria_sistema`), renombramiento a `cat_*` con 22 vistas de compatibilidad retroactivas, depuración del eje `MT1` a `MAT`, actualización de vistas de negocio, funciones, procedimientos almacenados y disparadores, con suite de pruebas al 100%. | **Completado** | [plan_de_accion.md](./v23_consolidacion_catalogos_y_renombrado/plan_de_accion.md) |

| **PLA-024** | `v1.0` | 2026-10-16 | `frontend-livewire-filament` / `disenador-ui-ux` | Arquitectura Visual Paneles Filament, Tríada de Logos, Sidebar Colapsable Central y Navegación SPA | Implementación de paleta oficial (`#1b396a`, `#9d2449`, `#059669`, `#d97706`), Topbar de ancho completo con tríada de logos protegida contra CLS, Sidebar colapsable en escritorio con botón flotante posicionado al centro vertical (50% Y), UserMenu con distintivo de rol, navegación SPA (`wire:navigate`), estilos CSS y suite de pruebas al 100%. | **Completado** | [plan_de_accion.md](./v24_panel_filament_triada_logos_sidebar_spa/plan_de_accion.md) |

| **PLA-025** | `v1.0` | 2026-10-16 | `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` | Publicación de Resultados Oficiales con SP/Vistas, Retiro de Footer en Admin, Logos en Header y CRUD Plantel | Implementación de vista `vw_resultados_oficiales_evento` y Stored Procedures (`sp_publicar_resultados_eje`, `sp_ocultar_resultados_eje`), estado vacío institucional cuando no existen resultados publicados, supresión total de pie de página en paneles administrativos, migración de logotipos oficiales (ITNN y Reto Iguana en proporción 1:1) al Header de la barra superior, creación de tabla 5NF `planteles_configuracion`, vista detallada y CRUD de configuración del plantel para activos visuales (logotipo, fachada) y perfiles de usuarios. | **Completado** | [plan_de_accion.md](./v25_publicacion_resultados_header_logos_crud_plantel/plan_de_accion.md) |

| **PLA-026** | `v1.0` | 2026-10-16 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` | Gestión Integral de Planteles EMS (Directores y Periodos Históricos), Periodos de Convocatoria, Identidad Institucional ITNN y Plantillas de Reconocimientos Foliados con Firma Digital y QR | Cobertura total de los 13,642 planteles EMS con carga de logotipo y fachada, gestión histórica de directores por periodos con alta ágil de autoridades no registradas, administración de periodos y fases de convocatorias, recurso administrativo para identidad del ITNN, y sistema integral de plantillas de diplomas/reconocimientos con diseño (encabezado, fondo, pie), expedición foliada con hash SHA-256 de firma digital y validación pública vía código QR. | **Completado** | [plan_de_accion.md](./v26_planteles_ems_directores_periodos_itnn_reconocimientos_qr/plan_de_accion.md) |

| **PLA-027** | `v1.0` | 2026-10-16 | `orquestador` / `disenador-ui-ux` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` | Eliminación de Caja Vacía Sidebar, Topbar Estricto de 2 Logos, Configuración Institucional Diferenciada (ITNN vs. NMS) y Comité de Convocatoria en 5NF con Stored Procedures | Ocultamiento de `.fi-sidebar-header`, homologación cromática del lienzo a `#f4f6f9` y barras a `#ffffff` con línea `#1b396a`, encabezado con únicamente dos logotipos equilibrados (conmutación ITNN/Plantel NMS), resolución de logos en tabla de identidad, migración DDL 5NF sin ENUMs (`cat_tipos_comite`, `cat_cargos_comite`, `det_convocatoria_comite`, extensión sede ITNN en `planteles_configuracion`), Stored Procedures (`sp_guardar_configuracion_plantel`, `sp_registrar_integrante_comite`, `sp_actualizar_integrante_comite`, `sp_eliminar_integrante_comite`), vistas y `ComiteRelationManager` en Filament con modal asíncrono. | **Completado** | [plan_de_accion.md](./v27_diseno_sidebar_logos_topbar_comite_convocatoria/plan_de_accion.md) |

| **PLA-028** | `v1.0` | 2026-10-19 | `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `arquitecto-datos` / `backend-laravel` | Menú Sidebar Asíncrono Colapsable, Heroicons, Acordeones, Modo Claro/Oscuro y Avatar con Género e Iniciales | Implementación integral de menú sidebar con botón flotante central (50% Y), iconografía oficial Heroicons, tooltips accesibles en modo colapsado, submenús tipo acordeón auto-desplegables por sección activa, sistema de tema claro/oscuro persistente sin flash, avatar dinámico vectorial diferenciado por género ('M'/'F') con fallback a iniciales (`getUserInitials`), menú desplegable accesible, navegación asíncrona tipo SPA en `#mainContent`, arquitectura de datos 5NF sin ENUMs (`preferencias_usuario`, `cat_modos_tema`, `cat_estilos_avatar`, `auditoria_perfil_usuario`) y procedimientos almacenados. | **Completado** | [plan_de_accion.md](./v28_sidebar_asincrono_colapsable_modo_oscuro_avatar/plan_de_accion.md) |

| **PLA-029** | `v1.0` | 2026-10-19 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `seguridad` | Formulario de Captura Asíncrono del Perfil Institucional del Plantel ITNN, 5NF, SPs, Carga Segura y Vista Previa en Vivo | Creación del módulo central de identidad institucional del ITNN: esquema 5NF sin autoincrementales ni ENUMs (`perfil_institucional_itnn` con PK natural `clave_plantel = '18DIT0002Z'`, `medios_institucionales`, `auditoria_perfil_institucional`, catálogos), vistas SQL (`institution_profiles`, `vw_perfil_institucional_publico`), Stored Procedures (`sp_guardar_perfil_institucional`, etc.), servicio desacoplado con caché, formulario SPA asíncrono en `#mainContent` con validaciones cliente/servidor, drag & drop de logotipos, simulador interactivo de vista previa (Login, Header y Diploma/Constancia), control de acceso RBAC y suite de pruebas Pest. | **Completado** | [plan_de_accion.md](./v29_formulario_captura_perfil_institucional_itnn/plan_de_accion.md) |

| **PLA-030** | `v1.0` | 2026-10-19 | `orquestador` / `analista-funcional` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` | Login Único Institucional, Control de Acceso por Roles (RBAC 5NF) y Visualización de Resultados Scoped por Plantel | Unificación del flujo de autenticación en un solo login (`/login`) con redirección adaptativa al dashboard SPA, consolidación de la matriz de 9 perfiles institucionales (Super Admin, Director ITNN, Director EMS con scoping estricto a su plantel, Evaluador con regla de exclusión, Alumno y departamentos ITNN: Vinculación, Planeación, Desarrollo Académico y Subdirección), visualización real de resultados de examen, encuestas de IQ y perfiles vocacionales RIASEC, padrón de docentes/evaluadores, apartado interactivo de Tipos de Usuario y suite de pruebas Pest. | **Completado** | [plan_de_accion.md](./v30_tipos_usuario_login_unificado_resultados_scoped/plan_de_accion.md) |

| **PLA-031** | `v1.0` | 2026-10-19 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Sidebar a Altura Completa (Full-Height), Integridad Visual en la Plataforma y Reforma del Login Home con Portada de Convocatoria | Configuración del menú lateral sidebar abarcando el 100% de la altura de la página (full-height / `100vh`) de forma continua e ininterrumpida sin cortes ni desalineaciones con el topbar, homologación de la integridad visual del sidebar en toda la plataforma (Dashboard, Evaluador, Examen y Filament con paleta `#11244d`, acentos `#0f766e` y `#f59e0b`), y rediseño de alta fidelidad del login home (`/login`) con la imagen oficial de portada de la convocatoria (`convocatoria_2027.png`), visor de alta resolución, ficha técnica y autenticación unificada. | **Completado** | [plan_de_accion.md](./v31_sidebar_fullheight_integridad_login_portada_convocatoria/plan_de_accion.md) |

| **PLA-032** | `v1.0` | 2026-10-19 | `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `backend-laravel` / `qa-tester` | Pantallas Faltantes del Sidebar, Tipografía Oficial TecNM (Montserrat/Inter), Heroicons Descriptivos y Ajuste Ergonómico Pre-Registro | Corrección de bloqueo por error 500/overlay en formulario de pre-registro (`SESSION_DRIVER=file`, blindaje DB fallback `retoIguana` e intercepción Livewire), ajuste de formulario a `#content` sin fondos redundantes respetando campos y validaciones, creación de 19 Heroicons descriptivos para menús y submenús en sustitución de viñetas genéricas, aumento de tamaño de letra y aplicación de tipografía oficial TecNM (Montserrat y Inter), desarrollo e integración de 14 pantallas operativas dinámicas del sidebar y pruebas automatizadas al 100%. | **Completado** | [plan_de_accion.md](./v32_pantallas_faltantes_tipografia_tecnm_heroicons_registro_fix/plan_de_accion.md) |

| **PLA-033** | `v1.0` | 2026-10-19 | `orquestador` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `backend-laravel` | Encabezado Institucional en Header, Sidebar Debajo del Topbar, Botón Centrado en Línea Externa, Eliminación de Footer de Usuario y Paleta Dinámica de Convocatoria en Perfil ITNN | Reubicación del bloque de marca institucional `sidebar-brand-header` al Header global, configuración del Sidebar naciendo estrictamente debajo del Topbar (`top: 4rem`), botón de colapso/expansión centrado verticalmente (50% Y) y colocado a la mitad de la línea externa divisoria (`-right-3.5`), eliminación del footer de usuario (avatar y logout) en sidebar manteniéndolo en el Header, persistencia robusta de tema activo (claro/oscuro) sin flash, tabla DDL 5NF `perfiles_color_convocatoria` sin autoincrementales ni ENUMs, inyección global de variables CSS de paleta institucional y editor dinámico interactivo con previsualización en el Perfil Institucional ITNN. | **Completado** | [plan_de_accion.md](./v33_header_brand_sidebar_debajo_paleta_colores_convocatoria/plan_de_accion.md) |

| **PLA-034** | `v1.0` | 2026-10-19 | `orquestador` / `seguridad` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` | Validación Estricta de Entradas, Seguridad en Recuperación de Contraseñas, Directorio Dinámico y Gestión de Planteles EMS (Filtros, Conmutación de Participación, Directores, Logos de Subsistemas) y Reordenamiento del Pre-Registro | Erradicación total de exposición de enlaces de restablecimiento en pantalla o sesión (`enlace_temporal`), validaciones estrictas de tipos de datos (CURP RENAPO 18 chars, teléfono numérico 10 dígitos, CP numérico 5 dígitos, email RFC y nombres alfabéticos), módulo dinámico de 13,642 planteles EMS con filtros por Estado, Municipio, Subsistema y Régimen (Público/Privado), conmutador AJAX de participación en Reto Iguana (`participa_evento`), formulario modal para complementar información y designación de directores con salvaguarda referencial en `personas`, modal de logotipos para subsistemas (`cat_subsistemas.ruta_logotipo`), componentes reutilizables (`<x-tab-menu-panel>`, `<x-buscador-codigo-postal>`, `<x-buscador-plantel-procedencia>`), reordenamiento del pre-registro en 3 pasos secuenciales (Paso 1: Identidad, Paso 2: Domicilio, Paso 3: Procedencia participante y categorías) y suite de pruebas al 100%. | **Completado** | [plan_de_accion.md](./v34_validacion_datos_seguridad_pwd_planteles_ems_wizard/plan_de_accion.md) |

| **PLA-035** | `v1.0` | 2026-10-19 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Aplicación de Diseño Sidebar Central, Modo Claro/Oscuro en Tailwind v4, Contrastes WCAG AA, Búsqueda Postal por Estado/Municipio y Tipografía Moderna | Configuración de `@custom-variant dark` en Tailwind CSS v4 para soporte dinámico de modo claro/oscuro en todas las utilidades, botón de colapso/expansión centrado en línea externa (`top: 50%`, `right: -15px`, `z-index: 100`, `overflow: visible`), breakpoint responsive a 768px, corrección de contraste en encabezados de módulos (`bg-gradient-to-r` universal navy-teal) y usuario en topbar, sustitución de tipografías por Inter y Montserrat, y modalidad dual en `<x-buscador-codigo-postal>` (búsqueda predictiva y cascada Estado -> Municipio -> Asentamiento). | **Completado** | [plan_de_accion.md](./v35_diseno_sidebar_contraste_temas_busqueda_postal_municipio_tipografia/plan_de_accion.md) |

| **PLA-036** | `v1.0` | 2026-10-19 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `seguridad` | Estilo Visual Elegante de Alto Contraste, Búsqueda Postal en Mayúsculas con Lista Alfabética, Validación de Correo Único y Separadores con Acordeón Autocolapsable en Sidebar | Erradicación de texto desvanecido y mejora de contraste en encabezados de módulos con gradientes inline `#11244d` a `#0f766e`, ordenamiento alfabético ascendente y transformación universal a mayúsculas en el buscador de códigos postales y asentamientos, validación estricta de unicidad de correo electrónico en registro y cuentas de acceso previniendo duplicidades, separadores visuales de categoría (`sidebar-category-header`) y árbol jerárquico para subelementos en el sidebar, y comportamiento acordeón autocolapsable inteligente activado al detectar overflow vertical (`scrollHeight > clientHeight`). | **Completado** | [plan_de_accion.md](./v36_estilo_visual_buscador_postal_correo_sidebar_acordeon/plan_de_accion.md) |

| **PLA-037** | `v1.0` | 2026-10-19 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `seguridad` | Resolución de Validación MFA Google, Reutilización de Historial por CURP, ABAC de Coordinador, Soporte Multimedia IQ, Edición en Caliente de Tests y Notificaciones Institucionales | Persistencia de pantalla MFA tras acceso federado Google con parámetro `?mfa=1` y reenvío, sustitución universal de `window.alert` por modal institucional, detección de historial y unicidad por CURP, filtro de planteles participantes (`participa_evento = 1`), vista `vw_alumnos_coordinador_plantel` y SP `sp_validar_inscripcion_alumno` para validación ABAC por coordinador, correos en colas (`ShouldQueue`) con doble logotipo y QR oficial, rutas relativas para imágenes de test IQ y panel de edición en caliente de preguntas en `BancoReactivosController`. | **Completado** | [plan_de_accion.md](./v37_mfa_historial_abac_multimedia_tests/plan_de_accion.md) |

| **PLA-038** | `v1.0` | 2026-10-20 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Rediseño UI Minimalista, Curvas Suaves, Doble Logotipo TecNM/ITNN y Arquitectura CSS Modular theme-default.css | Posicionamiento del logo oficial del ITNN inmediatamente a la derecha del logo TecNM con altura y proporciones simétricas, reducción de paneles y marcos anidados en Home, Login y Dashboard, curvas suaves (12-16px), sombras difusas naturales de baja opacidad (`0 4px 20px rgba(0,0,0,0.04)`), arquitectura CSS modular con hoja global `theme-default.css` como plantilla activa y soporte para inyección dinámica de plantillas. | **Completado** | [plan_de_accion.md](./v38_redisenio_ui_minimalista_logos_theme_default/plan_de_accion.md) |

| **PLA-039** | `v1.0` | 2026-10-20 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Contraste de Texto y Fondos, Escalado de Tipografía y Heroicons en Sidebar, Rediseño de Dropdown Profile Menu y Carrusel de Contenido en Home | Corrección definitiva del fondo del sidebar y sección de premios mediante estilos directos `!important` para erradicar fondos blancos no deseados y texto blanco sobre blanco, ampliación de fuentes (14px) y Heroicons (24px) en sidebar para máxima legibilidad, aplicación de diseño minimalista al header-menu, reconstrucción del dropdown profile menu con radio de 20px y elevación natural, e implementación de carrusel interactivo en los bloques de contenido inicial del Home con Alpine.js. | **Completado** | [plan_de_accion.md](./v39_redisenio_ui_contraste_sidebar_dropdown_carrusel_home/plan_de_accion.md) |

| **PLA-040** | `v1.0` | 2026-10-20 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Homogeneización de Formularios de Autenticación, Esquema Claro/Oscuro en Dashboard y Plantilla CSS Única Heredable | Unificación de Login, Recuperación y Restablecimiento en el contenedor `#body-home-content` con tarjeta institucional idéntica (gradiente ITNN, logo circular, border-radius y tipografía coherente), consolidación de `theme-default.css` como plantilla CSS global heredable, esquema para Modo Claro (Header, Sidebar y Contenido en #FFFFFF con acentos verdes/azules) y Modo Oscuro (Navegación azul marino TecNM y Main Content off-white suave), detección por prefers-color-scheme y persistencia de preferencias en backend. | **Completado** (absorbido y cerrado por PLA-041) | [plan_de_accion.md](./v40_homogeneizacion_auth_y_temas_dashboard/plan_de_accion.md) |

| **PLA-041** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `devops` / `arquitecto-datos` / `qa-tester` | Homogeneización Visual Integral, Configuración Correcta y Nueva Versión de Base de Datos `reto_iguanas` | Análisis integral de `docs/` y `planes/`; fuente única de verdad visual (`tokens.css` + `theme-default.css` + generador `retoiguana:publicar-tema` y bundle `public/css/theme-default.css` verificable); paleta del póster oficial con acentos institucionales; shells homologados de portal, autenticación (tarjeta única), dashboard, sala de examen y paneles Filament; retiro de CSS cromático inline y tipografías divergentes; respaldo íntegro de `retoiguana` (datos + vistas + rutinas + triggers) y creación/verificación de la BD `reto_iguanas`; corrección de `APP_URL`, `DB_DATABASE`, `phpunit.xml` y provider Filament duplicado; test de guardia de diseño/configuración y suite completa en verde. | **Completado** | [plan_de_accion.md](./v41_homogeneizacion_visual_configuracion_reto_iguanas/plan_de_accion.md) |

| **PLA-042** | `v1.0` | 2026-10-22 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Explorador del Workspace y Análisis de Cambios de Archivos (estilo VS Code) | Componente Livewire `ExploradorWorkspace` en `/workspace` (sólo `SUPER_ADMIN`/`ADM`, sólo lectura) con árbol del proyecto expandible, búsqueda por ruta, panel de archivos recientes por mtime y visor de código con numeración; motor de instantáneas `retoiguana:workspace:instantanea` (manifest + SHA-256 + blobs de texto, `.env` enmascarado, exclusiones de vendor/build/storage/respaldos) y detección `A/M/D` con diff unificado LCS (`@@`, `+`, `−`); corrección del handler global para respetar 403/404 (antes degradados a 500) y redirección de invitados a `/login`; líneas base creadas (845 archivos) y pruebas `ExploradorWorkspaceTest` + `DiffServiceTest` con la suite completa en verde. | **Completado** | [plan_de_accion.md](./v42_explorador_workspace_analisis_cambios/plan_de_accion.md) |

| **PLA-043** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `qa-tester` | Rediseño del Login Home: Split-Screen con Imagen de la Convocatoria, Sin Scroll y Formulario a la Derecha | Pantalla de acceso a plataforma a altura completa (`100dvh`, `overflow-hidden`) con layout dedicado `components/layouts/auth`: hero izquierdo con la imagen de la convocatoria del evento, velo navy institucional y logos ITNN/Reto Iguana; panel derecho blanco con logo circular ITNN, «Iniciar Sesión», formulario minimalista (correo/CURP, contraseña, recordar, Ingresar), Google institucional, MFA y enlaces a Pre-Registro/convocatoria; clases de tema `login-*` con tokens, responsive (hero oculto en móvil), textos reducidos y verificación CDP de cero scroll en 1883×850, 1366×768 y 390×844; capturas en `docs/capturas/` y pruebas de diseño actualizadas sin perder cobertura (suite 233/233). | **Completado** | [plan_de_accion.md](./v43_login_split_convocatoria/plan_de_accion.md) |

| **PLA-044** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `qa-tester` | Ajustes del Login Home: Panel Más Angosto, Iconos en Inputs, Claridad del Póster y Logo del Evento Sin Fondo | Panel de acceso reducido de 40 % a 29–31 % (contenido 340 px); corrección de la superposición de iconos en inputs mediante clases `ri-input--icon-left/right` (el CSS sin capa vencía a `pl-9`/`pr-10`); póster del evento más nítido arriba (`blur 0.8px`, velo suave) con `login-hero__scrim` inferior para legibilidad del bloque de identidad; logo de Reto Iguana sin chip blanco, transparente y a 112–128 px; composición anclada abajo, botón Google a una línea y capturas/mediciones CDP en 1708×960, 1883×850, 1366×768 y 390×844 sin scroll (suite 233/233). | **Completado** | [plan_de_accion.md](./v44_ajustes_login_panel_iconos_poster_logo/plan_de_accion.md) |

| **PLA-045** | `v1.0` | 2026-10-22 | `orquestador` / `seguridad` / `backend-laravel` / `disenador-ui-ux` / `qa-tester` | Corrección del Acceso del Administrador y Refinamiento Visual del Login Home | Restablecimiento verificable de la contraseña de `admin_service@nortenayarit.tecnm.mx` (`Admin#2027!`) y del director canónico; eliminación de los **bypass de contraseña codificados** en `LoginWebController` y `AuthController` (autenticación sólo por hash Bcrypt), corrección del orden usuario/contraseña en la API, unificación de la contraseña por defecto de `retoiguana:crear-super-admin` y aislamiento del test de directores para no contaminar cuentas canónicas; refinamiento del login con tarjeta glass sobre el póster, chips de estado, logo ITNN con distintivo de seguridad, etiquetas legibles con campo requerido, botón con profundidad, enlaces con iconos y nota de conexión segura; documento `docs/credenciales.docx` actualizado, verificación HTTP de login (`302 /dashboard/admin`) y suite 233/233 en dos corridas. | **Completado** | [plan_de_accion.md](./v45_acceso_admin_y_refinamiento_login/plan_de_accion.md) |

| **PLA-046** | `v1.0` | 2026-10-22 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` | Planteles Participantes por Convocatoria, Periodos de Director, Docentes por Materia y Coordinador de Plantel | Ajuste de legibilidad del sidebar (ancho expandido 296 px, etiquetas completas, tooltips y tipografía revisada); migración F1 con catálogos y tablas normalizadas (`cat_estados_participacion_plantel`, `convocatoria_planteles_participantes`, `convocatoria_ejes`, `convocatoria_docentes_plantel`, `docente_materias`, `plantel_coordinadores`), columnas `vigente` generadas con índices únicos de exclusividad, estado `CONC`, número de control en historial de alumnos, vista del coordinador ampliada y saneamiento de directores/docentes duplicados sin borrar historial; servicios transaccionales de inscripción por convocatoria, designación de director con creación de usuario `DIR_PLANT`, alta de docentes por materia/eje convocado y validación de alumnos por coordinador con asignación de número de control; UI Admin (RelationManager de planteles participantes y acción designar director) y panel Director (docentes del plantel y validación de aspirantes); registro validado contra el pivote por convocatoria; 38 pruebas nuevas y suite completa 271/271 en verde. | **Completado** (núcleo F1–F5; seguimiento F6 dashboard por convocatoria) | [plan_de_accion.md](./v46_planteles_participantes_convocatoria/plan_de_accion.md) |

| **PLA-047** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Simplificación Visual del Dashboard: Sin Líneas en Header/Sidebar, Menos Texto, KPIs Claros y Planteles de Todo el País | Eliminación de líneas del header/sidebar (borde inferior, borde lateral, separadores de categoría) y del subtítulo del topbar; etiquetas de menú cortas sin números (`Planteles EMS`, `Coordinadores`, `Resultados`, `Reportes`, `Participación`, `Conversión`, `Subsistemas`, `Cronograma`, `Comunicados`, `Directorio EMS`) y encabezados de página más compactos; pantalla Planteles EMS sin hero/descripciones/número en el título, con 3 KPIs reales (13,645 planteles registrados, 13,645 activos, 32 estados), filtro por defecto «Todos los estados», cobertura nacional (Jalisco 489 planteles/120 municipios, Aguascalientes visible) y tabla simplificada; corrección del cargador AJAX de módulos que no ejecutaba sus `<script>` (KPIs en «-»/tabla en «Cargando»), restaurando KPIs, filtros y tabla; capturas en `docs/capturas/planteles-ems-2027.png` y suite completa 271/271 (2,621 aserciones). | **Completado** | [plan_de_accion.md](./v47_simplificacion_visual_dashboard/plan_de_accion.md) |

| **PLA-048** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Submenú en Sidebar Colapsado y KPIs de Planteles por Convocatoria/Fase | Se reemplazó el panel flotante dependiente de hover por un submenú inline debajo del icono padre en modo colapsado (sólo iconos, tooltip nativo, `submenu-open` para ocultar el tooltip del padre); se añadió badge de fase activa (`Fase 1 · Eliminatoria Local`) y nuevos KPIs de Planteles EMS: **Planteles inscritos** (pivote PROP/CONF de la convocatoria activa), **Participantes activos** (CONF) y **Subsistemas participantes** (distintos), con transición a la bandera histórica del padrón (`fuente=padron`) mientras no existan inscripciones; endpoint `datos` devuelve `convocatoria`, `fase`, nuevas métricas y `fuente`; pruebas y capturas `docs/capturas/planteles-ems-2027.png` y `docs/capturas/sidebar-colapsado-2027.png`; suite completa 271/271. | **Completado** | [plan_de_accion.md](./v48_sidebar_colapsado_kpi_fase/plan_de_accion.md) |

| **PLA-049** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Wizard Ancho de Inscripción de Plantel, Ubicación Postal, Director por CURP y Correo de Activación | Modal de inscripción `7xl` con wizard de 5 pasos (Plantel → Ubicación → Contacto y logotipo → Director → Confirmar), precarga de CP/asentamiento del padrón y actualización por el catálogo postal (`CatalogoPostalService`), servicio transaccional `actualizarUbicacionPlantel()`; director obligatorio por búsqueda de personas (CURP/nombre/correo) o alta de persona nueva con correo obligatorio; envío de `ActivacionDirectorPlantelMailable` con enlace de activación para cuentas nuevas o confirmación para cuentas existentes; se desactivó el modo diferido del RelationManager (el placeholder «Cargando…» impedía ver la tabla y usar «Inscribir plantel»), se elevó el modal por encima del sidebar para que el ancho `7xl` no se recorte, y «Editar datos» ahora es un modal `6xl` que actualiza ubicación por catálogo postal + contactos; radios institucionales reducidos (2–10 px) y overrides de Filament sin curvas pronunciadas; prueba visual en `docs/capturas/planteles-wizard-2027.png`; suite completa 277/277 (2,761 aserciones). | **Completado** | [plan_de_accion.md](./v49_wizard_inscripcion_plantel/plan_de_accion.md) |

| **PLA-050** | `v1.0` | 2026-10-22 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` | Normalización de Direcciones por Asentamiento y Convocatoria Única Activa | Se eliminaron `entidad`/`municipio`/`localidad` de `planteles_medio_superior` (ubicación por `id_asentamiento`+`codigo_postal`, hidratada con `vw_planteles_medio_superior_detalle` y catálogos geográficos); `planteles_configuracion.id_asentamiento` (antes `cve_asentamiento`) y `perfil_institucional_itnn.id_asentamiento`; consolidación de `CRI2027`/`CRI2026` en `CONV2027` (inscripciones conservadas), `CONV-2026` histórico inactivo y una sola convocatoria activa mediante hook de modelo, evento diario y comando `convocatorias:desactivar-vencidas` (MariaDB no permite trigger que actualice la misma tabla, error 1442); dashboard Planteles con KPIs reales del pivote (0 sin inscripciones), ubicación/director normalizados y acción **Inscribir** por plantel; vista del coordinador recreada y 42 vistas validadas; respaldo previo `respaldos/retoiguanas_pre_plaz050_20261022_203713.sql`; suite completa 283/283 (2,842 aserciones). | **Completado** | [plan_de_accion.md](./v50_normalizacion_direcciones_convocatoria_unica/plan_de_accion.md) |

| **PLA-051** | `v1.0` | 2026-10-22 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Recuperación y Restablecimiento de Contraseña con Diseño Login Split-Screen e Identificador Inteligente | Ambas pantallas comparten el split-screen del login home (`login-shell`/`login-hero`/`login-panel`, póster de la convocatoria, panel sin scroll); el identificador detecta CURP o correo y ajusta tipografía (mayúsculas para CURP / sin transformación para correo), longitud (18/150), teclado, icono y ayuda; el controlador normaliza y valida CURP/correo (CURP inválida responde 422/errores, inexistente 400 sin filtrar detalles) y el servicio normaliza para llamadas directas; icono con `ri-input--icon-left` y `pointer-events-none` sin superposición; capturas `docs/capturas/recuperacion-contrasena-2027.png` y `docs/capturas/restablecer-contrasena-2027.png`; suite completa 283/283 (2,862 aserciones). | **Completado** | [plan_de_accion.md](./v51_recuperacion_contrasena_split/plan_de_accion.md) |

| **PLA-052** | `v1.0` | 2026-10-22 | `orquestador` / `backend-laravel` / `seguridad` / `qa-tester` | Recuperación del Super Admin y Prevención de Reutilización de Contraseñas | Se corrigió la búsqueda de cuentas por correo/CURP (normalización a minúsculas/mayúsculas y consulta `LOWER`/`UPPER`, sin espacios), se fijó la contraseña del Super Admin `admin_service@nortenayarit.tecnm.mx` (rol ADM con privilegios de Super Admin) y se creó `historial_contrasenas` para guardar hashes Bcrypt y rechazar la contraseña actual o cualquiera de las últimas 10 utilizadas; el restablecimiento conserva el token si la clave es rechazada y la UI muestra la política de no reutilización; pruebas `HistorialContrasenasTest` (2) y suite completa 285/285 (2,895 aserciones). | **Completado** | [plan_de_accion.md](./v52_recuperacion_admin_historial_contrasenas/plan_de_accion.md) |

| **PLA-053** | `v1.0` | 2026-10-23 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Planteles EMS Sólo Inscritos, Alta desde el Padrón y Diseño Compacto Global | Planteles EMS ahora lista y cuenta sólo el pivote PROP/CONF de la convocatoria activa; se agregó el modal plano **Agregar plantel** con búsqueda por CP/subsistema/estado→municipio→localidad (`/disponibles`) e inscripción (`/inscribir-participante`) con opción de mantener/actualizar/agregar director y correo de activación (inscripción preservada si el correo falla); se compactaron 20 módulos del dashboard y el shell admin (27 héroes eliminados, KPIs 4→3, −30.8 % de contenido) y se ajustaron tarjetas/encabezados base; capturas `docs/capturas/planteles-inscritos-2027.png` y `docs/capturas/planteles-agregar-2027.png`; suite completa 290/290 (3,019 aserciones). | **Completado** | [plan_de_accion.md](./v53_planteles_inscritos_diseno_compacto/plan_de_accion.md) |

| **PLA-054** | `v1.0` | 2026-10-23 | `orquestador` / `seguridad` / `backend-laravel` / `qa-tester` | Protección de Rutas del Dashboard y Autorización del Super Admin | Se detectó que `/dashboard/admin`, `/dashboard/modulo/{modulo}`, preferencias y todos los endpoints de Planteles EMS carecían de middleware `auth`; una sesión sin usuario autenticado mostraba el fallback «Usuario / Perfil Institucional» y el POST de inscripción respondía 403. Se añadió `Illuminate\Auth\Middleware\Authenticate` a esas rutas, se actualizaron las pruebas que accedían como invitados y se verificó la cuenta Super Admin (`admin_service@nortenayarit.tecnm.mx`, rol ADM, activa, contraseña vigente); suite completa 290/290 (3,056 aserciones). | **Completado** | [plan_de_accion.md](./v54_proteccion_rutas_dashboard/plan_de_accion.md) |

| **PLA-055** | `v1.0` | 2026-10-23 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Filtros en Cascada, Alta por Fila, Quitar y Validar Planteles Participantes | La tabla participantes muestra localidad, municipio y estado; el modal Agregar Plantel usa una sola fila de filtros (Estado→Municipio→Localidad y Subsistema), grid vacío sin estado, cascada habilitada y ancho sin scroll horizontal; alta por fila con desaparición de disponibles y footer Terminar; nuevos endpoints quitar-participante (BAJA si hay alumnos, eliminado si no) y validar-participante (CONF); reingreso de BAJA a PROP; pruebas 17/318 y suite completa 295/295 (3,207 aserciones). | **Completado** | [plan_de_accion.md](./v55_filtros_cascada_quitar_validar_planteles/plan_de_accion.md) |

| **PLA-056** | `v1.0` | 2026-10-23 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Rediseño de Edición de Plantel y Componente Reutilizable de CP/Asentamiento | Se agregaron `calle_y_numero`, `telefono_contacto` y `correo_contacto` a `planteles_medio_superior` (migración 000056) con backfill desde configuración; se creó el alias Blade `componente-cp-asentamiento` usado por la cédula y el grupo JS equivalente `componente_cp_asentamiento` en el modal; nuevo endpoint `/dashboard/codigo-postal/consultar`; modal Editar Plantel ampliado a `min(1200px,96vw)`/92vh, con fila CCT readonly/nombre uppercase/subsistema/régimen, CP/asentamiento, calle/teléfono/correo/sitio, director y logo, sin scroll vertical; guardado persiste base y configuración validando CP↔asentamiento; captura `docs/capturas/planteles-editar-2027.png`; suite completa 301/301 (3,284 aserciones). | **Completado** | [plan_de_accion.md](./v56_editar_plantel_componente_cp/plan_de_accion.md) |

| **PLA-057** | `v1.0` | 2026-10-23 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Componente `componente_cp_asentamiento` Completo e Hidratación de Ubicación | El endpoint `/dashboard/codigo-postal/consultar` consulta `vista_consulta_codigo_postal` por CP, estado, municipio, localidad o término; devuelve id_asentamiento/código postal y descripción concatenada (asentamiento, tipo, localidad/ciudad, municipio, estado, CP); `obtener` hidrata la ubicación y el modal activa la búsqueda al focus/click/Enter o **Cambiar**, muestra dropdown y al seleccionar guarda id/CP y actualiza el resumen completo; validaciones de coherencia CP↔asentamiento; pruebas Planteles 25/472 y suite completa 303/303 (3,375 aserciones). | **Completado** | [plan_de_accion.md](./v57_componente_cp_completo/plan_de_accion.md) |

| **PLA-058** | `v1.0` | 2026-10-23 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Reparación de `componente_cp_asentamiento` y Filtro de Escuelas Inscritas en Preregistro | Se rediseñó el componente del modal Editar Plantel con tabs C.P./Colonia y Estado y Municipio, resumen hidratado con botón Cambiar, input grande, lista alfabética con badge CP, búsqueda al focus/click/Enter y selección que hidrata id/CP; se restringió la búsqueda de escuela del preregistro a planteles inscritos PROP/CONF en la convocatoria activa; captura `docs/capturas/planteles-componente-cp-2027.png`; Planteles 25/490 y suite completa 303/303 (3,407 aserciones). | **Completado** | [plan_de_accion.md](./v58_reparar_componente_cp/plan_de_accion.md) |

| **PLA-059** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `devops` / `qa-tester` | Normalización 5FN, Atomicidad y Acceso Exclusivo por Vistas y Procedimientos Almacenados | Ejecución íntegra y exhaustiva de todas las fases (Fase 1 a Fase 5c): eliminación de violaciones 1FN/4FN/5FN, tabla inmutable de auditoría con SHA-256 encadenado y triggers, erradicación del 100% de accesos directos (baseline reducido de 224 a 0 en 0 archivos), provisión de usuario de aplicación con menores privilegios `reto_app` (Zero-Trust PoLP), esquema oficial `5FN-5.11` y suite completa de pruebas en verde. | **Completado** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F2A** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `devops` / `qa-tester` | 5FN Fase 2a: recursos gráficos institucionales 4FN | Se creó `cat_tipos_recurso` (5 tipos) e `institucional_recursos_graficos` con PK compuesta `(clave_plantel,codigo_tipo_recurso,version)`, ruta, hash SHA-256, activo/fecha/actor, FKs e índice; backfill de 5 recursos del perfil 18DIT0002Z; vistas `vw_institucional_recursos`/`vw_perfil_institucional_recursos` (46/46 válidas); SP `sp_guardar_recurso_institucional`, `sp_activar_version_recurso`, `sp_obtener_recursos_institucionales`; versión `5FN-2.0` actual conservando `5FN-1.0`; suite completa 314/314 (3,645 aserciones). Integración del servicio (2b) pendiente. | **Completado (2a)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F2B** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 2b: perfil institucional por recursos 4FN | `vw_perfil_institucional_completo` (56 columnas) y `vw_perfil_institucional_publico` (30) recreadas con las 5 rutas desde el recurso activo y fallback temporal; nuevo `sp_sincronizar_recursos_perfil` (versión MAX+1 solo si cambió, desactiva anterior); `PerfilInstitucionalService` lee con `sp_obtener_perfil_institucional` y escribe con SP base + sincronización, sin tablas directas; pruebas de integración 5/5; suite completa 319/319 (3,689 aserciones). Fase 2c (drop de columnas legacy, hashes) pendiente. | **Completado (2b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F2C** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `devops` / `qa-tester` | 5FN Fase 2c: cierre 4FN del perfil | Drop de las 5 columnas legacy de rutas en `perfil_institucional_itnn`; vistas de perfil (56 y 30 columnas) y `institution_profiles` (45) recreadas leyendo rutas solo de recursos; `sp_guardar_perfil_institucional` con 49 parámetros ignora rutas; Login/Recuperación usan servicio/SP; modelo sin rutas en fillable; versión `5FN-2.1` actual conservando 2.0/1.0; 0 columnas legacy, 46/46 vistas válidas; suite completa 319/319 (3,702 aserciones); respaldo `retoiguanas_pre_5fn_2c_20261026_181339.sql` SHA-256 D92B63C5…FD01F. | **Completado (Fase 2)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F3A** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `devops` / `qa-tester` | 5FN Fase 3a: esquema y backfill de asignación de examen | Se crearon `plantel_oferta_ejes` (19), `alumno_elegibilidad_eje` (22), `alumno_sede_registro` (16) y `examenes_hechos` (8) con PK/FK compuestas; 8/8 exámenes con hecho y 0 hechos sin padres; vista `vw_examenes_asignados` con 15 columnas legacy; SP `sp_registrar_examen_hecho`; versión `5FN-3.0`; anomalía de CURP en `EXMATALUM08261015182203` documentada y preservada; se corrigió limpieza de test de registro; suite completa 324/324 (3,868 aserciones); respaldo `retoiguanas_pre_5fn_3a_20261026_181921.sql` SHA-256 08441552…CCEF. Integración 3b pendiente. | **Completado (3a)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F3B** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 3b: integración de Examen a vista/SP | `Examen` lee `vw_examenes_asignados`; `AsignadorExamenService` asegura padres, registra hechos y reactivos por SP; `ExamenCronometradoService` inicia/finaliza/verifica por SP; se añadieron campos de verificación a hechos, ponderación a reactivos y FK a hechos; publicación colegiada con espejo transitorio; versión `5FN-3.1`; suite completa 326/326 (3,913 aserciones). Drop de tabla legacy/espejo pendiente (3c). | **Completado (3b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F3C** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `devops` / `qa-tester` | 5FN Fase 3c: drop de tabla legacy de exámenes | Se recrearon `vw_resultados_oficiales_evento` y `vista_ranking_planteles` sobre `vw_examenes_asignados`; SP de publicación/ocultamiento sin espejo; FK de `respuestas_alumnos` migrada a `examenes_hechos`; `sp_generar_examen_aleatorio` eliminado; guardas verificadas y **DROP TABLE examenes**; versión `5FN-3.2`; 47/47 vistas válidas; suite completa 326/326 (3,914 aserciones); respaldo `retoiguanas_pre_5fn_3c_20261026_183426.sql` SHA-256 F1251E91…5FCA9. | **Completado (Fase 3)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F4A** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `devops` / `qa-tester` | 5FN Fase 4a: auditoría atómica inmutable | Se crearon `cat_tipos_operacion_auditoria` (4 operaciones), `auditoria_eventos_atomicos` (PK UUID, hash encadenado/hash origen, metadatos, FK actor) y `auditoria_evento_campos` (PK compuesta, detalle); backfill de 793 eventos (347 bitácora + 257 perfil institucional + 189 perfil usuario) y 446 detalles; cadena SHA-256 validada; SP registrar/detalle/verificar; vistas; triggers de inmutabilidad con escape de mantenimiento; versión `5FN-4.0`; 49/49 vistas válidas; suite completa 331/331 (5,616 aserciones); respaldo `retoiguanas_pre_5fn_4a_20261026_183940.sql` SHA-256 97FC9876…D60B. Integración 4b pendiente. | **Completado (4a)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F4B** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 4b: integración de servicios a auditoría atómica | Nuevo `AuditoriaAtomicaService` con `GET_LOCK` y SP; integrado en perfil (evento por guardado con diff), preferencias (sustituye modelo legacy), banco de reactivos y coordinador (legacy + atómico); corregidos columnas inválidas del legacy y `nivel_dificultad`; versión `5FN-4.1`; 808 eventos/476 detalles con cadena válida; filtro 57/2131; suite completa 336/336 (5,682 aserciones). Fase 5 pendiente. | **Completado (Fase 4)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5A** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `qa-tester` | 5FN Fase 5a: gobierno y guard de acceso a datos | Inventario de 224 accesos directos en 37 archivos (excluyendo CALL a SP); comando `retoiguana:auditar-acceso-datos` (json/baseline); escáner `AccesoDatosSpOnly`; baseline aprobado y test guard que falla ante accesos nuevos o incrementos; política documentada; no se restringió aún el usuario de BD porque rompería los 224 accesos del legado; suite completa 338/338 (5,709 aserciones). Migración global 5b pendiente. | **En Ejecución (5a)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `qa-tester` | 5FN Fase 5b (parcial): vista postal y baseline reducido | Se creó `vw_planteles_participantes_postal` y `CatalogoPostalService` migró búsqueda/detalle de escuelas a la vista; el guard ahora excluye vistas literales y `CALL`; baseline reducido de 224 a 199 accesos en 35 archivos; versión `5FN-5.0`; suite completa 338/338 (5,730 aserciones). Resto de módulos y usuario restringido pendientes. | **En Ejecución (5b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B2** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 5b: resultados por vista/SP y baseline 189 | Se creó `vw_alumnos_inscritos_resultados` y SPs `sp_obtener_alumnos_inscritos_resultados`/`sp_obtener_metricas_departamento_itnn`; `ResultadosInstitucionalesService` pasó de 10 accesos directos a 0; baseline 199→189 (34 archivos); corregido `metricas_reactivos.indice_dificultad` inexistente usando `es_critico`; versión `5FN-5.1`; suite completa 341/341 (5,818 aserciones). | **En Ejecución (5b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B3** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 5b.3: recuperación de contraseña por SP | Se migró `RecuperacionContrasenaService` a 7 SPs (buscar usuario, preparar/validar/usar token, actualizar contraseña, listar/registrar historial); sin accesos directos a `cuentas_acceso`/tokens/historial; baseline 189→186 (33 archivos); versión `5FN-5.2`; suite completa 343/343 (5,876 aserciones). | **En Ejecución (5b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B4** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 5b.4: docentes de plantel por vistas/SP | `DocentePlantelService` migrado a 10 vistas y 8 SPs (validación, persona, docente, cuenta, historial, pivote y materias); 20 accesos directos eliminados; baseline 186→166 (32 archivos); versión `5FN-5.3`; suite completa 343/343 (5,897 aserciones). | **En Ejecución (5b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B5** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `devops` / `qa-tester` | 5FN Fase 5b.5: coordinador de plantel por vistas/SP | CoordinadorPlantelService migrado a 4 vistas y 7 SPs (inscripción, confirmación, periodos, cuenta de acceso, historial y número de control); 21 accesos directos eliminados; baseline 166 → 145 (31 archivos); versión 5FN-5.4; pruebas DocentesCoordinadorPlantelTest e IntegracionAuditoriaAtomica5FNTest en verde; suite 343/343. | **En Ejecución (5b)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B6** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `qa-tester` | 5FN Fase 5b.6: directores de plantel e inscripción por vistas/SP | DirectorPlantelService e InscripcionPlantelConvocatoriaService migrados a 4 vistas y 12 SPs; 27 accesos directos eliminados; baseline 145 → 118 (27 archivos); versión 5FN-5.5; pruebas PlantelesParticipantesConvocatoriaTest (11/11), PlantelesEmsAgregarParticipanteTest (10/10) y AccesoDatosSpOnlyTest en verde. | **Completado (5b.6)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B7** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `qa-tester` | 5FN Fase 5b.7: Planteles EMS Controller por vistas/SP | PlantelesEmsController.php migrado a 5 vistas y 5 SPs (métricas, baja segura, conmutación, actualización general y logotipos); 20 accesos directos eliminados; baseline 118 → 98 (26 archivos); versión 5FN-5.6; suite de planteles (44/44) y AccesoDatosSpOnlyTest en verde. | **Completado (5b.7)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B8** | `v1.0` | 2026-10-26 | `orquestador` / `frontend-livewire-filament` / `arquitecto-datos` / `qa-tester` | 5FN Fase 5b.8: RegistroAspirante Livewire por vistas/SP | RegistroAspirante.php migrado a 6 vistas y 5 SPs atómicos; 24 accesos directos eliminados; baseline 98 → 74 (25 archivos); versión 5FN-5.7; pruebas RegistroAspiranteAutocompletadoTest (9/9), MfaCorreoGoogle (7/7) y AccesoDatosSpOnlyTest en verde. | **Completado (5b.8)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B9** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `qa-tester` | 5FN Fase 5b.9: BancoReactivosController por vistas/SP | BancoReactivosController.php migrado a 4 vistas y 7 SPs (actualización y conmutación de estado en caliente); 17 accesos directos eliminados; baseline 74 → 57 (24 archivos); versión 5FN-5.8; pruebas FlujoMfa (6/6), IntegracionAuditoriaAtomica5FN (5/5) y AccesoDatosSpOnlyTest en verde. | **Completado (5b.9)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B10** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `qa-tester` | 5FN Fase 5b.10: Controladores y Servicios Menores por vistas/SP | Desacoplamiento de Resultados.php, PreferenciaUsuarioController, AsignadorExamenService, User, AuditoriaAtomicaService, EvaluacionPsicometricaService, ExamenCronometradoService y AdminController; 19 accesos eliminados; baseline 57 → 38 (19 archivos); versión 5FN-5.9; pruebas AuditoriaAtomica (10/10), SalaExamen (6/6), EvaluacionPsicometrica (3/3) y AccesoDatosSpOnlyTest en verde. | **Completado (5b.10)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5B11** | `v1.0` | 2026-10-26 | `orquestador` / `backend-laravel` / `arquitecto-datos` / `frontend-livewire-filament` / `qa-tester` | 5FN Fase 5b.11: Recursos Filament y Desacoplamiento Total a Baseline 0 | Migracion 2026_10_26_000082_5fn_fase5b_cierre_controladores.php con 4 vistas y 13 SPs; desacoplamiento de 19 archivos de controladores, comandos, acciones y recursos Filament (DirectoresPeriodos, PlantelesParticipantes, EvaluadorPlantel, Comite, etc.); erradicacion del 100% de accesos directos; baseline 38 -> 0 accesos directos en 0 archivos; version 5FN-5.10; pruebas AccesoDatosSpOnlyTest (2/2) pasando con baseline 0. | **Completado (5b.11)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-059-F5C** | `v1.0` | 2026-10-26 | `orquestador` / `arquitecto-datos` / `seguridad` / `devops` / `qa-tester` | 5FN Fase 5c: Cierre Zero-Trust PoLP y Usuario de Aplicacion Restringido | Migracion 2026_10_26_000083_5fn_fase5c_permisos_zero_trust.php; aprovisionamiento del usuario reto_app con permisos exclusivos EXECUTE en procedimientos y SELECT en vistas (vw_*), revocando todo INSERT, UPDATE, DELETE, DROP sobre tablas maestras; version 5FN-5.11 activa; nueva prueba ZeroTrustPoLPSecurityTest (3/3) en verde; cierre definitivo del Plan PLA-059. | **Completado (Fase 5c)** | [plan_de_accion.md](./v59_normalizacion_5fn_atomicidad/plan_de_accion.md) |

| **PLA-060** | `v1.0` | 2026-10-26 | `orquestador` / `frontend-livewire-filament` / `arquitecto-datos` / `backend-laravel` / `qa-tester` | TabNav Wizard en Modal de Edición de Planteles EMS, Nombre Corto y Ubicación Georreferenciada Resuelta | Migración 84 incorporando `nombre_corto` a `planteles_medio_superior` y `planteles_configuracion`, actualización de `sp_actualizar_datos_plantel_general` y vistas `vw_planteles_detalle_completo` y `vw_planteles_participantes_convocatoria` exponiendo `nombre_asentamiento` y `tipo_asentamiento`; corrección de la celda de Ubicación en la tabla de planteles EMS para priorizar la localidad/asentamiento resuelta sobre municipios duplicados; rediseño del modal `#modalEditarPlantelEms` en TabNav Wizard de 2 pasos con mínima cantidad de paneles, logotipo a la izquierda, filas estructuradas y navegación tipo wizard; suite de planteles 26/26 pasando al 100% y baseline SP-Only preservado en 0 deudas. | **Completado** | [plan_de_accion.md](./v60_tabnav_wizard_modal_edicion_planteles/plan_de_accion.md) |

| **PLA-061** | `v1.0` | 2026-10-26 | `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `qa-tester` | Optimización de Ancho de Modal Editar Plantel y Grid Responsivo (Logo 4 Espacios, Domicilio en Filas Separadas) | Ajuste del ancho del modal `#modalEditarPlantelEms` de `1200px` a `1440px` (`width:min(1440px,98vw)`) para eliminar scroll horizontal y dotar de máxima amplitud ergonómica; reorganización de la fila superior en grid CSS de 12 columnas: columna de logotipo oficial acotada a un máximo de 4 columnas (`md:col-span-4`) y datos del plantel a 8 columnas (`md:col-span-8`); reestructuración de la sección de domicilio: fila 2 exclusiva para Calle y número (`sm:col-span-6`), Teléfono (`sm:col-span-3`) y Correo electrónico (`sm:col-span-3`), y fila 3 exclusiva para Sitio web institucional (`sm:col-span-12`); actualización de aserción en `PlantelesEmsCpAsentamientoTest`; suite 26/26 pasando y baseline SP-Only en 0 deudas. | **Completado** | [plan_de_accion.md](./v61_ancho_modal_editar_plantel_grid_responsivo/plan_de_accion.md) |

| **PLA-062** | `v3.0` | 2026-10-28 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `seguridad` / `qa-tester` | Migración Hexagonal Integral, Auditoría 5NF, Sanitización de BD y Certificación Suite Global | Incorporación de Harness 2 (Double-Loop Evaluation); respaldo SHA-256 de `reto_iguanas` y clonación a `reto_iguanas_v2`; saneamiento 5NF (erradicación de UUIDs en `historial_contrasenas`, vinculación de FKs, restauración de 91 vistas SQL, reconstrucción 5NF de `vw_convocatoria_planteles_participantes`, corrección de `sp_expedir_documento_foliado` y `sp_registrar_participante_reto`, ingesta del 100% de los 159,363 códigos postales nacionales); cimientos hexagonales desacoplados de ORM; migración de módulos core (Planteles, Pre-Registro, Exámenes); corrección de imports en `PerfilInstitucionalController` y formato de KPIs/modal en `seccion_directorio_ems.blade.php`; certificación del 100% de la suite global (368 pruebas, 6,137 aserciones, 0 errores, 0 fallos) y guardián `AccesoDatosSpOnlyTest` con baseline estricto en cero (0) deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v62_migracion_hexagonal_fase0_fase1/plan_de_accion.md) |

| **PLA-063** | `v1.0` | 2026-10-28 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `qa-tester` | Cascada Geográfica en Modal Agregar Plantel, Unificación de Botonera y Homogeneización Visual | Erradicación de botones duplicados en la barra de herramientas y filtros de `seccion_directorio_ems.blade.php`, consolidando una sola barra compacta en cabecera flex; inclusión de `theme-default.css` y paleta oficial en `components/layouts/auth.blade.php`; implementación de la cascada dinámica Estado → Municipio → Localidad → Subsistemas en `PlantelesEmsController::disponibles()` sin autorreferencia destructiva; nuevo test de regresión `test_endpoint_disponibles_filtra_subsistemas_en_cascada_por_estado_municipio_y_localidad`; suites de planteles y homogeneización pasando al 100% (25 tests, 357 aserciones). | **Completado** | [plan_de_accion.md](./v63_cascada_geografica_subsistemas_directorio_ems/plan_de_accion.md) |

| **PLA-064** | `v1.0` | 2026-10-28 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` | Filtros de Directorio EMS Exclusivos de Preinscritos con Localidad y Pre-Registro Restringido a Confirmados (CONF) | Migración 85 (`2026_10_28_000085_preregistro_solo_planteles_confirmados.php`) redefiniendo `vw_planteles_participantes_postal` con `cpp.codigo_estado = 'CONF'`; acotamiento estricto de catálogos en `PlantelesEmsController::datos()` a planteles preinscritos/inscritos (`PROP`/`CONF`) en la convocatoria activa y nuevo filtro por `localidad` en `index()` con combinaciones libres; actualización de `CatalogoPostalService` para alimentar selectores solo con escuelas confirmadas; blindaje en `RegistroAspirante::rulesPaso3()` rechazando planteles en validación (`PROP`) o no participantes; nuevos tests 9 y 10 en `PlantelesEmsYValidacionesSeguridadTest`; suite global de 45 pruebas y 411 aserciones al 100% OK. | **Completado (100% Verde)** | [plan_de_accion.md](./v64_filtros_preinscritos_y_preregistro_solo_confirmados/plan_de_accion.md) |

| **PLA-065** | `v1.0` | 2026-10-28 | `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `devops` / `qa-tester` | Desacoplamiento y Modularización de Scripts JS y CSS por Módulos (Directorio EMS), Reutilización de Funciones con JSDoc y Zero-Downtime Cache-Busting | Desacoplamiento de más de 1,700 líneas de scripts JS e inline CSS de `seccion_directorio_ems.blade.php` hacia `public/js/modulos/directorio-ems.js` (2,101 líneas con JSDoc) y `public/css/modulos/directorio-ems.css`; patrón de fachada con namespace `window.RetoIguana.DirectorioEms`, compatibilidad retroactiva con aliases en `window`, versionado dinámico de assets por `filemtime` (cache-busting) y reducción de 70.4% en el tamaño de la plantilla Blade. | **Completado (100% Verde)** | [plan_de_accion.md](./v65_modularizacion_js_css_directorio_ems/plan_de_accion.md) |

| **PLA-066** | `v1.0` | 2026-10-28 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` / `harness-loop` | Reparación de Validación de Alumnos, Edición de Aspirantes Sustentantes, Gestión de Coordinadores de Plantel y Activación Automática al Validar Plantel | Corrección del Stored Procedure `sp_validar_inscripcion_alumno` (migración 86) y creación de `sp_actualizar_datos_sustentante` y `sp_concluir_periodo_coordinador` (migración 87) alineados con `bitacora_auditoria_sistema` 5NF erradicando el error 1054 (`curp_usuario`) y el "Error de Red"; modal interactivo y endpoint `POST /institucional/alumnos/{folio}/actualizar` para edición de participantes; interfaz de gestión de coordinadores en `seccion_coordinadores.blade.php`; aprovisionamiento canónico de cuenta `DIR_PLANT` con `sp_crear_cuenta_director` y despacho en cola de `ActivacionDirectorPlantelMailable`; resolución con `harness-loop` para cero deuda técnica (`AccesoDatosSpOnlyTest` 100% OK); suite `ValidacionAlumnosYCoordinadoresPlantelTest` pasando con 4 tests y 33 aserciones al 100% OK. | **Completado (100% Verde)** | [plan_de_accion.md](./v66_reparacion_validacion_alumnos_edicion_coordinadores_activacion_plantel/plan_de_accion.md) |

| **PLA-067** | `v1.0` | 2026-10-28 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` | Cascada Geográfica Estricta y Catálogo Dinámico de Régimen/Sostenimiento EMS en Directorio Institucional | Cascada delimitadora estricta en `PlantelesEmsController::datos()` y `seccion_directorio_ems.blade.php`: bloqueo de Municipios y Localidades con placeholders informativos hasta que un Estado sea seleccionado, manteniendo Subsistemas globalmente accesibles; creación de tabla `cat_tipos_sostenimiento` y vista normalizada `vw_cat_tipos_sostenimiento` (Federal, Estatal, Autónomo, Privada Capital, Asociación Civil, etc.) consumidos dinámicamente por filtros y modales; suites `CascadaGeograficaYSostenimientoDinamicoTest` y `PlantelesEmsYValidacionesSeguridadTest` pasando con 14 tests y 170 aserciones al 100% OK. | **Completado (100% Verde)** | [plan_de_accion.md](./v67_cascada_geografica_estricta_y_catalogo_dinamico_regimen/plan_de_accion.md) |

| **PLA-068** | `v1.0` | 2026-10-28 | `orquestador` / `disenador-ui-ux` / `backend-laravel` / `frontend-livewire-filament` / `seguridad` / `qa-tester` | Corrección de Diseño Visual en Modales, Carga Reactiva de Coordinadores y Restricción Estricta por Plantel de Adscripción | Rediseño institucional de modales (`modalEditarAlumnoParticipante`, `modalDesignarCoordinador` y `modalEdicionReactivo`) aplicando tokens canónicos `ri-btn ri-btn-primary`, `ri-input`, `ri-card`; eliminación del spinner infinito en `seccion_coordinadores.blade.php` ejecutando la carga inmediata sin depender de `DOMContentLoaded`; accesor unificado `clave_plantel_asignada` en `User.php`; restricción estricta ABAC de modo que los coordinadores solo puedan ser agregados y designados a su plantel de adscripción vía Director del Plantel o Super Administrador (bloqueo en frontend y validación HTTP 403 en controller); suite `CoordinadoresPermisosYDisenoVisualTest` y suite global con 14 pruebas y 93 aserciones al 100% OK. | **Completado (100% Verde)** | [plan_de_accion.md](./v68_correccion_diseno_visual_modales_y_permisos_coordinadores/plan_de_accion.md) |

| **PLA-069** | `v1.0` | 2026-10-28 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Regla de Diseño Institucional para Data-Grids: Paginación Obligatoria y Selector de Filas por Página | Documentación formal de la regla en `docs/sistema-diseno-visual.md` (Sección 12); definición de clases canónicas `.ri-datagrid-footer`, `.ri-datagrid-per-page`, `.ri-datagrid-info`, `.ri-pagination-btn`, `.ri-pagination-current` en `theme-default.css`; implementación de selector interactivo de filas por página (`10`, `25`, `50`, `100`) y paginación ergonómica en `seccion_coordinadores.blade.php`, `seccion_directorio_ems.blade.php` y `seccion_alumnos.blade.php`; suite de pruebas `ReglaDataGridPaginacionFilasTest` pasando con 4 pruebas y 42 aserciones al 100% OK; suite global de 18 pruebas y 135 aserciones en verde con baseline SP-Only en cero deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v69_regla_diseno_paginacion_datagrids_filas_por_pagina/plan_de_accion.md) |

| **PLA-070** | `v1.0` | 2026-10-29 | `orquestador` / `frontend-livewire-filament` / `disenador-ui-ux` / `devops` / `qa-tester` | Modularización y Desacoplamiento Integral de Scripts JS y CSS en Toda la Plataforma con JSDoc y Cache-Busting | Desacoplamiento y extracción de scripts JS y CSS de toda la plataforma: Coordinadores, Banco de Reactivos, Alumnos, Tipos de Usuario, Perfil Institucional, Shell Dashboard, Buscador Postal, Examen en Vivo, Evaluador, Admin General, Resultados, Simulacros, Psicométrico y Reconocimientos; patrón Namespace `window.RetoIguana.<Modulo>`, especificación exhaustiva en JSDoc, retrocompatibilidad absoluta con aliases en `window`, cache-busting dinámico por `filemtime` y aseguramiento integral sin errores de consola. | **Completado (100% Verde)** | [plan_de_accion.md](./v70_modularizacion_integral_js_css_plataforma/plan_de_accion.md) |

| **PLA-071** | `v1.0` | 2026-10-29 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester` | Gestión de Avatares e Imagen de Perfil de Usuario con Jerarquía de Precedencia y Carga Asíncrona | Sistema integral de avatares con jerarquía de 4 niveles: 1) Foto personal subida (predeterminada si existe), 2) Avatar de Google Workspace, 3) Ilustración vectorial según género ('M'/'F'), 4) Monograma de iniciales institucional; migración DDL con columna `foto_personal_url`, actualización de `vw_preferencias_usuario_detalle` y SPs atómicos `sp_actualizar_avatar_personal`/`sp_eliminar_avatar_personal` preservando baseline SP-Only en 0 deudas; módulo Blade `seccion_perfil.blade.php`, script modular `perfil-usuario.js` con drag & drop y sincronización reactiva en caliente en toda la interfaz sin recarga. | **Completado (100% Verde)** | [plan_de_accion.md](./v71_gestion_avatares_perfil_usuario_precedencia/plan_de_accion.md) |

| **PLA-072** | `v1.0` | 2026-10-29 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `arquitecto-datos` / `disenador-ui-ux` / `qa-tester` | Estabilización del Dashboard Shell, Menú Contextual/Sidebar y Pre-Registro de Aspirantes con Modal EMS en Cascada | Erradicación del ciclo infinito de auto-recarga mediante guardián anti-loop de 12s ante 401 en `dashboard-shell.js`, inyección reactiva de JWT desde sesión web en `dashboard.blade.php`, y elevación de z-index a 100 en `#userDropdownMenu` restaurando plena operabilidad en sidebar y menú contextual; desacoplamiento de pantalla de inicio con `dashboard-inicio.js`; pre-registro en `RegistroAspirante.php` sin selección predeterminada de escuelas en `mount()` ni `updatedCurp()`; integración de modal con 4 filtros en cascada (Estado, Municipio, Localidad, Subsistema) sobre `vw_planteles_participantes_postal` restringido a planteles confirmados (`CONF`) en convocatoria activa; notificación oficial por correo con tarjeta de activación de cuenta (`$enlaceActivacion`) y asignación de correo como usuario con perfil Alumno Sustentante (`ALUM`). | **Completado (100% Verde)** | [plan_de_accion.md](./v72_estabilizacion_dashboard_y_preregistro_aspirantes_modal_ems/plan_de_accion.md) |

| **PLA-073** | `v1.0` | 2026-10-29 | `orquestador` / `arquitecto-datos` / `seguridad` / `frontend-livewire-filament` / `disenador-ui-ux` | Arquitectura RBAC Integral, Desacoplamiento de Entidad Persona y Rediseño de Landing Page TecNM | Especificación técnica formal y modelo DDL 5NF de desacoplamiento Persona vs. Cuentas vs. Roles; matriz de seguridad RBAC de 9 roles con scoping institucional; trigger `trg_validar_exclusion_plantel_evaluador` para blindaje en base de datos de la regla de exclusión por plantel; contratos REST API para perfil personal, sustitución de director EMS preservando correo institucional, dictamen de alumnos y consulta de resultados; arquitectura frontend y diseño UI/UX del Landing Page TecNM (`#691C32`, `#C5A059`, `#1B396A`) con los 8 módulos oficiales y Simulador de Perfiles en vivo (Role Switcher). | **Completado (100% Verde)** | [plan_de_accion.md](./v73_arquitectura_rbac_entidad_persona_y_redisenio_landing_tecnm/plan_de_accion.md) |

| **PLA-074** | `v1.0` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Retiro del Simulador y Renovación de Landing Page / Convocatoria con Identidad Madre TecNM (`www.nortenayarit.tecnm.mx`) | Retiro y neutralización definitiva del simulador flotante de perfiles; adopción modular de la imagen institucional del portal madre ITNN: franja federal `gob-bar` (`#611232`), franja de identidades `ids-band` con `.goldenborder`, navegación fija `site-nav` (`#1b396a`) con mascota iguana oficial y botón Teki `.btn-gold`; Hero principal con fotografía del campus ITNN (`building_itnn.png`), degradado scrim y contador de cuenta regresiva en vivo; mensaje de bienvenida con panel de compromisos de excelencia (`.welcome-panel`); 6 tarjetas de disciplinas STEM (`.career-card`); cronograma de 5 fases operativas; banner institucional (`.cta-convocatoria`); padrón de subsistemas EMS (`#planteles`); FAQ interactivo con Alpine.js; pie de página en 3 niveles (`.footer-strip`, `.footer-contact`, `.footer-bottom`, `.footer-pleca`); verificación HTTP 200 en Apache. | **Completado (100% Verde)** | [plan_de_accion.md](./v74_renovacion_landing_page_convocatoria_madre_tecnm/plan_de_accion.md) |

| **PLA-075** | `v1.0` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Omisión de Identidad Gobierno Federal, Header Colapsable, Botón Inicio en Scroll y Desahogo Visual de Alto Contraste | Omisión total de la barra federal `gob-bar`, pleca tricolor y enlaces `gob.mx` en header y footer, acotando la identidad exclusivamente a las entidades educativas (SEP, TecNM, ITNN, Reto Iguana); cabecera colapsable fluida con Alpine.js (`scrolleado = window.pageYOffset > 50`) reduciendo altura y manteniendo `site-nav` sticky; botón flotante dinámico "Inicio" con flecha superior activado al detectar scroll (`> 250px`); rediseño espacioso del cuerpo principal (`space-y-20 sm:space-y-28`, `p-8 sm:p-14`, `gap-8`) erradicando amontonamientos y eliminando textos claros sobre fondos claros en favor de tipografía oscura de máximo contraste (`text-slate-900`, `text-slate-800`, `text-slate-700`) sobre tarjetas blancas y acentos dorados nítidos; verificación HTTP 200 en Apache. | **Completado (100% Verde)** | [plan_de_accion.md](./v75_optimizacion_header_colapsable_boton_inicio_y_desahogo_landing/plan_de_accion.md) |

| **PLA-076** | `v1.0` | 2026-10-29 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `disenador-ui-ux` / `frontend-livewire-filament` / `qa-tester` | Mecanismo Atómico de Conteo de Visitas al Portal y Reparación Integral del Header Unificado Responsivo en el Top | Implementación de mecanismo atómico de métricas y visitas (migración 91 con tablas `estadisticas_portal` y `visitas_portal` con folios naturales y sin ENUMs ni autoincrementales, SP `sp_registrar_visita_portal`, vista `vw_estadisticas_visitas`, protección de datos con hash SHA-256 de IP salteado y servicio `VisitasPortalService` enlazado al pie institucional); reparación integral del header unificando la franja de logos institucionales (SEP, TecNM, ITNN, Reto Iguana) y el menú (`site-nav`) en el top de la página (`sticky top-0 z-50 bg-white shadow-md`), suprimiendo el colapso abrupto que desfasaba el contenido hacia abajo del menú y garantizando perfecta responsividad en móvil, tablet y desktop sin desbordamientos; verificación HTTP 200 en Apache. | **Completado (100% Verde)** | [plan_de_accion.md](./v76_mecanismo_visitas_y_reparacion_header_responsivo/plan_de_accion.md) |

| **PLA-077** | `v1.1` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Botón Flotante con Mascota Iguana y Colapso Suave del Bloque Superior de Identidades al Deslizarse | Integración de la mascota oficial iguana del ITNN (`logo-iguana.webp`) en el botón flotante de retorno ("Inicio") con micro-animación interactiva de elevación, estilo en píldora azul marino y dorado y desplazamiento suave; colapso fluido del bloque superior de identidades educativas del header al deslizarse (`scrolleado = window.pageYOffset > 40`) mediante clases maestras canónicas en `theme-default.css` (`.header-institucional-sticky`, `.header-logos-colapsable` y `.is-collapsed`) con aceleración GPU (`max-height: 0`, `opacity: 0`, `transform: translateY(-8px)`), quedando anclado de forma continua y limpia únicamente el menú de navegación (`site-nav`) en el top absoluto de la pantalla; fijación `sticky top: 0` en flujo documental normal que elimina cualquier necesidad de espaciadores arbitrarios y previene saltos o desfases de contenido (`CLS = 0`); menú móvil optimizado con `x-transition`; verificación HTTP 200 en Apache. | **Completado (100% Verde)** | [plan_de_accion.md](./v77_boton_flotante_iguana_y_colapso_identidades_scroll/plan_de_accion.md) |

| **PLA-078** | `v1.4` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Carrusel Estricto a 500px Inmutable, Separación del Header Menu, Carga de Planteles en Main-Content y Validación EMS | Erradicación del efecto "sube y baja" mediante desacoplamiento estático de identidades y navbar sticky `top-0`; separación del carrusel respecto al menú de cabecera con margen de respiro `pt-3 sm:pt-4`; fijación estricta e inmutable de la altura del carrusel en 500px (`h-[500px] min-h-[500px] max-h-[500px]` con inline styles prioritarios y tarjetas adaptadas) tanto en imágenes como en textos; módulo dedicado de Planteles EMS cargando su contenido directamente en `main-content` vía ruta `/planteles` integrada al menú con `wire:navigate`, buscador reactivo, filtros por subsistema y pre-registro con CCT; cronómetro de cuenta regresiva de alto impacto; validación de planteles EMS evaluando directores y correos para despacho de activación `DIR_PLANT`; botón flotante azul institucional `#1b396a`; verificación HTTP 200 en Apache. | **Completado (100% Verde)** | [plan_de_accion.md](./v78_home_carrusel_colapso_header_fechas_convocatoria/plan_de_accion.md) |

| **PLA-079** | `v1.0` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `arquitecto-datos` / `qa-tester` | Resolución de Contraste Visual, Prevención de FOUC/CSS Roto, Erradicación de Datos Quemados y Reparación de Enlaces | Adición de `x-cloak` estricto en todos los slides de `inicio.blade.php`, blindaje inline de fondo `#0a1424` y degradado dorado con texto oscuro para máxima legibilidad WCAG AA en controles del carrusel; erradicación de datos quemados en `inicio`, `categorias`, `cronograma`, `premiacion` y `contacto` alimentados por relaciones de convocatoria activa (`fases`, `cronograma`, `estimulos`, `vw_cat_ejes_conocimiento`); resolución de accesos directos en escáner `AccesoDatosSpOnlyTest` restaurando baseline a 0 deudas; reparación de enlace a `Convocatoria Oficial_ Reto Iguana 2027.docx` y assets en `api/public/docs/`; compilación de assets Vite y suite en verde. | **Completado (100% Verde)** | [plan_de_accion.md](./v79_resolucion_contraste_fouc_enlaces_y_datos_dinamicos/plan_de_accion.md) |

| **PLA-080** | `v1.0` | 2026-10-29 | `orquestador` / `disenador-ui-ux` / `frontend-livewire-filament` / `backend-laravel` / `qa-tester` | Incrustación de Banner Horizontal en Carrusel y Despliegue de Póster Oficial Vertical | Incorporación del banner oficial panorámico (1024x409 px) en el Slide 1 del carrusel de `inicio.blade.php` con encuadre a 500px y modal de pantalla completa al clic; integración del póster oficial vertical (682x1024 px) en la tarjeta de portada de Slide 0 y en la barra lateral de la página oficial de convocatoria (`convocatorias.blade.php`) con opciones de descarga directa (.jpg y .png); compilación de bundle Vite y verificación de baseline SP-Only con 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v80_incrustacion_banner_horizontal_y_poster_oficial_carrousel/plan_de_accion.md) |

| **PLA-081** | `v1.0` | 2026-10-29 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `qa-tester` | Validación de Planteles EMS con Double Opt-In, Prevalidación de Requisitos y Máquina de Estados | Corrección del bug de carga infinita ("Procesando...") en frontend mediante prevalidación estricta de Director y Correo institucional y cierre obligatorio con `finally`; migración 91 creando estados `PEND_ACTIVACION` y `EXPIRADO` y Stored Procedures atómicos `sp_iniciar_activacion_plantel` y `sp_confirmar_activacion_plantel`; emisión de token seguro con 48h de vigencia y plantilla de correo `ActivacionDirectorPlantelMailable`; máquina de 4 estados (`INCOMPLETO`, `PENDIENTE_ACTIVACION`, `ACTIVO`, `EXPIRADO`) con badges semánticos y botones dinámicos en el data-grid; endpoints web `/activar-plantel/{token}` y API `/api/planteles/confirmar-activacion`; suite `ValidacionPlantelDoubleOptInTest` (7/7) pasando al 100% y baseline SP-Only preservado en 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v81_validacion_planteles_double_optin_y_maquina_estados/plan_de_accion.md) |

| **PLA-082** | `v1.0` | 2026-10-29 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `seguridad` / `qa-tester` | Normalización 3NF/BCNF de perfil_institucional_itnn, CCT Oficial 18DIT0005W y Arquitectura Cero JSON | Homologación de CCT oficial del ITNN a `18DIT0005W` con actualización en cascada; eliminación de 13 columnas redundantes físicas geográficas y multivaluadas de `perfil_institucional_itnn`; resolución geográfica dinámica vía `vista_consulta_codigo_postal`; desacoplamiento relacional 1:N sin JSON en catálogos y tablas detalle (`cat_redes_sociales`/`perfil_redes_sociales`, `cat_tipos_telefono`/`perfil_telefonos_contacto`); triggers de auditoría con SHA-256 en texto plano hacia `bitacora_auditoria_sistema`; SPs Zero-Trust y certificación 100% verde con 0 deudas en `AccesoDatosSpOnlyTest`. | **Completado (100% Verde)** | [plan_de_accion.md](./v82_normalizacion_3nf_perfil_itnn_y_cct_oficial/plan_de_accion.md) |

| **PLA-083** | `v1.2` | 2026-10-30 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` / `disenador-ui-ux` / `seguridad` | Refactorización Integral de Gestión de Planteles EMS, Flujo Reactivo de Activación, Catálogo Geográfico Nacional SEPOMEX y Persistencia 3NF con Stored Procedures (Cero JSON) | Corrección del flujo de activación con interrupción inmediata en cliente ante planteles incompletos (Toast preventivo sin peticiones de red ni bloqueo); desbloqueo en `finally`; migración 93, 94 y 95 (SPs `sp_activar_plantel_ems`, `sp_actualizar_plantel_ems` y `sp_actualizar_logotipo_plantel`); buscador geográfico nacional (159,363 asentamientos) con debounce 300 ms; preservación íntegra de inputs de contacto; cierre de modal y refresco del padrón; endpoints V1 de escritura autenticados (403 sin permiso); `guardar()` propaga errores del SP; corrección de `toastEms` en Blade; 5 pruebas PLA-083 (46 aserciones) + 32 pruebas en suites de planteles en verde; baseline `AccesoDatosSpOnlyTest` en 0. Verificación visual en navegador completada en vivo (grabación y capturas auditadas). | **Completado (100% Verde)** | [plan_de_accion.md](./v83_refactorizacion_gestion_planteles_ems_3nf_sp/plan_de_accion.md) |

| **PLA-084** | `v1.0` | 2026-11-03 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `seguridad` / `qa-tester` / `harness-loop` | Sincronización Integral Hexagonal 5NF, Bootstrapping EGM (`/egm-bootstrap`) y Certificación 100% Verde con `/harness-loop` | Restauración y sincronización de bases de datos locales (`reto_iguanas` y `reto_iguanas_v2`), aprovisionamiento de conexiones locales (`root` y `reto_app` Zero-Trust PoLP), migración 96 (`2026_11_03_000096_sincronizacion_integral_hexagonal_5nf_y_vistas.php`) sincronizando vistas y SPs hexagonales (`vw_usuarios_seguridad_principal`, `sp_seguridad_*`, `sp_registrar_participante_reto`, `sp_expedir_documento_foliado`, `sp_confirmar_activacion_plantel`, `sp_guardar_perfil_institucional`, FKs con `ON UPDATE CASCADE` e índice no único en `asentamientos`); bootstrapping de 126 contratos `README.md` bajo el estándar Elephant-Goldfish Model (`/egm-bootstrap`); homogeneización de tokens CSS `--ri-*` y resolución automática mediante `harness-loop` de las 89 regresiones iniciales hasta certificar la suite global al 100% en verde (`419 passed, 0 failed`) y baseline `AccesoDatosSpOnlyTest` en `0` deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v84_egm_bootstrap_harness_loop_sincronizacion_integral/plan_de_accion.md) |

| **PLA-085** | `v1.0` | 2026-11-03 | `orquestador` / `arquitecto-datos` / `seguridad` / `backend-laravel` / `frontend-livewire-filament` / `qa-tester` | Sistema RBAC Institucional de 3 Niveles, Aislamiento Anti-IDOR y Protección de Canónicos ITNN | Migración 97 con arquitectura 5NF de roles, permisos y ámbitos de acceso; blindaje inmutable de cuentas canónicas ITNN; control de acceso RBAC transversal en backend/frontend; aislamiento IDOR por plantel; exclusión estricta de docentes evaluadores; suite `SistemaRbacInstitucionalTest` (9/9) al 100%. | **Completado (100% Verde)** | [plan_de_accion.md](./v85_sistema_rbac_institucional_y_usuarios_canonicos/plan_de_accion.md) |

| **PLA-086** | `v1.0` | 2026-11-03 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `qa-tester` | Depuración Total de Plataforma, Resiliencia ante Excepciones y Padrón Analítico de Reactivos Críticos | Blindaje de modales avatar/perfil ante respuestas JSON con headers `Accept`; corrección de ruta en guardado de perfil institucional ITNN; rescate del módulo Configuración; implementación de datagrid analítico de reactivos críticos en departamentos ITNN con 0 accesos directos a tablas. | **Completado (100% Verde)** | [plan_de_accion.md](./v86_depuracion_plataforma_resiliencia_rendimiento/plan_de_accion.md) |

| **PLA-087** | `v1.0` | 2026-11-03 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `seguridad` / `qa-tester` | Actualización Integral del Sistema Institucional (Consolidación RBAC, Padrón de Usuarios, Carga Masiva) | Unificación de pantallas RBAC en interfaz de 4 pestañas; administración centralizada de usuarios y cuentas; carga masiva de personal EMS para directores; protección de directores ITNN y auditoría atómica; suite en verde con 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v87_actualizacion_integral_sistema_institucional/plan_de_accion.md) |

| **PLA-088** | `v1.0` | 2026-11-03 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `seguridad` / `qa-tester` | Administración Centralizada de Usuarios RBAC, Carga Masiva Personal EMS y Boletines Oficiales | Padrón unificado de usuarios en `vw_usuarios_seguridad_principal`, hashing criptográfico obligatorio, eliminación lógica con salvaguarda canónica, tabla 5NF `noticias_comunicados` y vista `vw_noticias_comunicados_vigentes` en Landing Home con modal y badges departamentales. | **Completado (100% Verde)** | [plan_de_accion.md](./v88_administracion_usuarios_rbac_noticias_landing/plan_de_accion.md) |

| **PLA-089** | `v1.0` | 2026-11-03 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `seguridad` / `qa-tester` | Participación Estudiantil en Noticias, Difusión Masiva, Fases Dinámicas y Rúbricas Oficiales | Foro de comentarios reservado para estudiantes confirmados (`CONF`/`VALIDADO`), difusión masiva por lotes de 50 correos, conmutador en vivo de fases del certamen y rúbricas de dictamen en ciencias básicas con validación en servidor de la regla de exclusión por plantel. | **Completado (100% Verde)** | [plan_de_accion.md](./v89_participacion_noticias_fases_rubricas_dictamenes/plan_de_accion.md) |

| **PLA-094** | `v1.0` | 2026-11-04 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester` | Corrección Crítica Login 100vh, Sala Examen MathJax, Tablero Escolar Alumno, Tests Vocacional e IQ Separados, Reconocimiento SHA-256 con QR y Expansión de Reactivos | Viewport Lock (`100vh`) anti-colapso en login; MathJax v3 en sala de examen cronometrado con persistencia; blindaje RBAC para perfil Alumno (`ALUM`) eliminando administración del sistema, roles y conmutación de fases; nuevo tablero escolar del alumno con ficha no editable de plantel (CETMAR 06, CCT, dirección SEPOMEX y logo); separación de módulos `test-vocacional` (RIASEC de 24 reactivos Likert neutral) y `test-iq` (12 reactivos de matrices lógicas y deducción) con repetibilidad dinámica; módulo `reconocimiento` con folio institucional, sello SHA-256 y código QR; depuración de reactivos STEM con 4 opciones completas; resolución de deformación elíptica en botón flotante `#sidebarCenterToggle`; suites `AccesoDatosSpOnlyTest` (2/2), `SalaExamenCronometradoTest` (6/6) y `AlumnoTableroYPsicometricoTest` (6/6) al 100% en verde. | **Completado (100% Verde)** | [plan_de_accion.md](./v94_correccion_critica_login_sala_reactivos_hero_auditoria/plan_de_accion.md) |

| **PLA-095** | `v1.0` | 2026-11-04 | `orquestador` / `frontend-livewire-filament` / `backend-laravel` / `arquitecto-datos` / `seguridad` / `disenador-ui-ux` / `qa-tester` | Tablero Escolar del Alumno, Desacoplamiento de Pruebas Psicométricas (Vocacional e IQ), Reconocimiento Oficial con QR y Ergonomía del Sidebar | Blindaje de autorización RBAC en perfil Alumno (`ALUM`): bloqueo 403 a módulos administrativos, supresión de conmutación de fases y renderizado adaptativo del portal del sustentante en `/dashboard/admin`; tablero escolar exclusivo con ficha acreditada no editable (plantel CETMAR 06, CCT, subsistema y domicilio SEPOMEX); separación de evaluaciones `test-vocacional` (Holland RIASEC 24 reactivos Likert 1-4 neutral) y `test-iq` (12 reactivos deductivos y matrices lógicas) con repetibilidad dinámica; módulo `reconocimiento` oficial foliado con sello SHA-256 de 64 chars y validación QR; solución definitiva a deformación en botón `#sidebarCenterToggle` (`aspect-ratio: 1/1`, 32px circular); depuración de reactivos STEM y psicométricos; suite completa 100% en verde (`AccesoDatosSpOnlyTest`, `AlumnoTableroYPsicometricoTest`, `SalaExamenCronometradoTest`). | **Completado (100% Verde)** | [plan_de_accion.md](./v95_tablero_escolar_alumno_psicometricos_reconocimiento_sidebar/plan_de_accion.md) |

| **PLA-096** | `v1.0` | 2026-11-04 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `seguridad` / `qa-tester` | Refactorización Integral: Sandbox Demo Aislado, Saneamiento de Planteles EMS vs ITNN, CMS RichText WYSIWYG, Algoritmo de Dispersión y Dashboards Rol | Sandbox demo aislado con credenciales canónicas, saneamiento de planteles EMS vs ITNN (`planteles_configuracion` exclusivo EMS), CMS WYSIWYG para reactivos con fórmulas LaTeX rehidratadas en vivo con MathJax v3, ampliación de bancos de preguntas (IQ y Vocacional) y suite `RefactorizacionIntegralSandboxCmsTest` (7/7 verde). | **Completado (100% Verde)** | [plan_de_accion.md](./v96_refactorizacion_integral_sandbox_cms_planteles/plan_de_accion.md) |

| **PLA-097** | `v1.0` | 2026-11-04 | `orquestador` / `arquitecto-datos` / `backend-laravel` / `frontend-livewire-filament` / `seguridad` / `qa-tester` | Resolución de Error 419 CSRF, Optimización Post-Login, Unificación RBAC con Roles Personalizados, Gestión de Accesos y Alineación UI | Intercepción global de 419 CSRF amigable, mitigación de cuello de botella post-login (desacoplamiento JWT en sesión), unificación del catálogo en `cat_roles` con inmutabilidad de roles de sistema y soporte para roles personalizados (`sp_rbac_crear_rol_personalizado`, `sp_rbac_guardar_permisos_rol`), módulo "Usuarios y Accesos" y suite `RbacRolesPersonalizadosYLoginFixTest` (7/7 verde). | **Completado (100% Verde)** | [plan_de_accion.md](./v97_rbac_roles_personalizados_login_419/plan_de_accion.md) |

| **PLA-098** | `v1.0` | 2026-11-05 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `disenador-ui-ux` / `arquitecto-datos` / `qa-tester` | Limpieza de Interfaz Alumno, Fix Sala de Examen, Evaluación Unitaria 1x1 con Telemetría, Reconocimiento Carta con QR Institucional y Sincronización de Comunicados | Retiro de "Simulacros de Examen" en menú alumno; consolidación exclusiva de "Sala de Examen (Fase 1)"; corrección de error 500/1054 (`fecha_programada`); tarjeta de procedencia escolar flexible anti-colapso; evaluación unitaria 1x1 interactiva con auto-avance y telemetría de tiempos y asertividad en Examen, Test Vocacional (RIASEC) y Test de IQ; generador QR con logotipo oficial ITNN integrado; descarga e impresión de diploma oficial en estándar Tamaño Carta (Letter Landscape); sincronización dinámica de comunicados y cronograma oficial; suite `ExamenUnitariaYReconocimientoCartaTest` (6/6 verde). | **Completado (100% Verde)** | [plan_de_accion.md](./v98_examen_unitaria_reconocimiento_carta_sincronizacion/plan_de_accion.md) |

| **PLA-099** | `v1.0` | 2026-11-05 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester` | Desacoplamiento de Simulador, Población 10 Alumnos Demo y Personal Completo, Reconocimiento Carta con Firma de Director y Foto, Ficha Escolar con Semestre Validado y Líneas Suaves | Descarte de examen rígido en `/simulador`; resolución dinámica para alumnos demo; población de 10 alumnos demo adicionales (`DEMO010101HNNSAL02` a `AL11`) más Director, Coordinador y Evaluador demo en plantel `18DCT0100F` con contraseña `P@55word&2027`; columna `firma_director` en `perfil_institucional_itnn` y firma digital en diploma Carta; foto oficial del alumno incrustada en reconocimiento; `ConvocatoriaPlantillaLogoService`; ficha de escolaridad en perfil con `numero_control_ems` y validación de semestre; líneas suaves delimitadoras en header y sidebar; suite `SimuladorDemosYReconocimientoDirectorTest` (5/5 verde) y `AccesoDatosSpOnlyTest` (2/2 verde). | **Completado (100% Verde)** | [plan_de_accion.md](./v99_simulador_demos_firma_director_y_datos_alumno/plan_de_accion.md) |

| **PLA-100** | `v1.0` | 2026-11-05 | `orquestador` / `backend-laravel` / `frontend-livewire-filament` / `arquitecto-datos` / `disenador-ui-ux` / `seguridad` / `qa-tester` | Módulo Director EMS (Registro de Docentes Evaluadores/Coordinadores en Modal, Edición de Alumnos con Matrícula y Buscador de Domicilio Unificado) | Localización domiciliaria unificada multi-término en una sola línea (C.P., Colonia, Municipio, Estado) en `CatalogoPostalService`, `PlantelesEmsController::buscarUbicacionesV1` y componente Blade; pre-registro oficial exigiendo y persistiendo `numero_control_ems` en `alumnos`; módulo Director EMS con modal de edición de alumnos (matrícula y semestre 1-6) vía `sp_actualizar_datos_escolares_alumno` y `sp_actualizar_datos_persona_civil`; modal interactivo multipaso en `seccion_docentes_plantel` para dar de alta docentes como Evaluadores Acreditados (`DOC_EVAL`) o Coordinadores (`COORD`) con identidad, domicilio omnibox y vinculación por Stored Procedures; suite `DirectorEmsDocentesAlumnosYPostalTest` (4/4 verde) y baseline `AccesoDatosSpOnlyTest` (2/2 verde) con 0 deudas. | **Completado (100% Verde)** | [plan_de_accion.md](./v100_director_ems_docentes_alumnos_buscador_postal/plan_de_accion.md) |

---

## Detalle Ejecutivo de Planes de Acción (Tomo I)




---



## Convenciones de Versionado y Registro



1. **Identificador del Plan**: Formato `PLA-XXX` secuencial de tres dígitos.

2. **Versión de Instrucciones**: `vX.Y` (ej. `v1.0` inicial, `v1.1` ajustes menores, `v2.0` nueva fase).

3. **Agente Responsable**: Identificador del agente técnico oficial que lidera la formulación y ejecución.

4. **Resumen Fundamental**: Máximo 4-5 líneas destacando únicamente decisiones arquitectónicas y entregables críticos.

5. **Estructura Obligatoria del Plan de Acción**: Todo plan individual versionado bajo `planes/vXX_.../plan_de_accion.md` debe estructurarse obligatoriamente bajo los 11 puntos normativos de `AGENTS.md` (Contexto, Objetivo, Metas, Alcance, Fuera de alcance, Reglas aplicables, Entregables, Implementación, Pruebas, Riesgos y Siguiente paso).



---



## [2026-11-03] PLA-085 — Sistema RBAC Institucional de 3 Niveles, Aislamiento Anti-IDOR y Protección de Usuarios Canónicos ITNN



- **Plan de acción**: [`planes/v85_sistema_rbac_institucional_y_usuarios_canonicos/plan_de_accion.md`](v85_sistema_rbac_institucional_y_usuarios_canonicos/plan_de_accion.md)

- **Agentes ejecutados**: `orquestador`, `arquitecto-datos`, `seguridad`, `backend-laravel`, `frontend-livewire-filament`, `qa-tester`.

- **Resumen de implementación**:

  1. **Migración Incremental 5NF (`2026_11_03_000097_sistema_rbac_institucional_5nf_y_usuarios_canonicos.php`)**:

     - Creación de tablas normalizadas sin `AUTO_INCREMENT`, sin `ENUM` y 100% en español: `cat_ambitos_acceso`, `cat_permisos`, `rol_permisos`, `usuario_roles`, `usuario_planteles`, `usuario_ejes`, `bitacora_auditoria_rbac` y extensión segura de `cat_roles` y `cuentas_acceso` (`es_canonico`, `rol_activo`).

     - Creación de vistas `vw_rbac_*` (`vw_rbac_ambitos_acceso`, `vw_rbac_roles`, `vw_rbac_permisos`, `vw_rbac_rol_permisos`, `vw_rbac_usuario_roles`, `vw_rbac_usuario_permisos_efectivos`, `vw_rbac_usuario_planteles`, `vw_rbac_usuario_ejes`, `vw_rbac_usuarios_canonicos_itnn`, `vw_rbac_bitacora_auditoria`) y procedimientos almacenados `sp_rbac_*` (`sp_rbac_asignar_rol_usuario`, `sp_rbac_revocar_rol_usuario`, `sp_rbac_cambiar_perfil_activo`, `sp_rbac_asignar_plantel_usuario`, `sp_rbac_asignar_eje_usuario`, `sp_rbac_registrar_auditoria`, `sp_seguridad_obtener_permisos_usuario`) + trigger `trg_cuentas_acceso_proteger_canonicos_del`.

  2. **Servicio Central RBAC (`App\Services\Rbac\RbacAutorizacionService`) y Middlewares (`RbacPermissionMiddleware`, `RoleMiddleware`)**:

     - Autorización en 3 niveles (Roles, Permisos granulares y Ámbitos `GLOBAL`, `INSTITUTION`, `SCHOOL`, `AXIS`, `OWN`, `AGGREGATE`).

     - Regla obligatoria de **Exclusión Estricta por Plantel** para `DOC_EVAL` validada en servidor (`validarEvaluacionSustentantePorEvaluador`).

     - **Modo Simulación Aislado (Solo Lectura)** sin suplantación de identidad real (`session('rbac_modo_simulacion_readonly')`), con banner visible en el dashboard y bloqueo de escrituras.

     - Protección absoluta de los 9 perfiles y cuentas canónicas institucionales del ITNN.

  3. **Pruebas Automatizadas**:

     - Suite `SistemaRbacInstitucionalTest` (`9/9` pruebas en verde), `TiposUsuarioYResultadosScopedTest` (`11/11` en verde) y guard `AccesoDatosSpOnlyTest` (`0` accesos directos en `app/`).





---



## [2026-11-03] PLA-086 — Depuración Integral de la Plataforma, Resiliencia Frontend, Desacoplamiento de Fallbacks de Logos y Optimización de Rendimiento



- **Agentes ejecutados**: `orquestador`, `frontend-livewire-filament`, `backend-laravel`, `disenador-ui-ux`, `seguridad`, `qa-tester`.

- **Resumen de implementación**:

  1. **Resolución de Causa Raíz Frontend (`Unexpected token '<', "<!DOCTYPE "... is not valid JSON`)**:

     - Diagnóstico de resolución de URLs relativas en subdirectorios Apache XAMPP (`/retoiguana/api/public/`): llamadas crudas con barra inicial `/usuario/avatar/subir`, `/usuario/avatar/eliminar`, `/institucional/alumnos/validar`, `/dashboard/coordinadores/designar`, `/dashboard/banco-reactivos/...` resolvían a la raíz del host arrojando el HTML 404 de Apache.

     - Prefijado universal con `window.BASE_URL` y `window.API_URL` en todos los módulos (`perfil-usuario.js`, `alumnos.js`, `coordinadores.js`, `perfil-institucional.js`, `tipos-usuario.js`, `banco-reactivos.js`, `directorio-ems.js`).

     - Adición de inyección obligatoria de `window.BASE_URL` en `<head>` de `components/layouts/app.blade.php` y `layouts/app.blade.php`.

     - Blindaje del procesamiento asíncrono para verificar `Content-Type: application/json` antes de parsear JSON, arrojando mensajes legibles y contextuales en lugar de errores crudos de sintaxis en el diálogo institucional.

  2. **Independencia y Alojamiento Local de Activos Visuales (Logos WebP y Fallbacks)**:

     - Descarga e integración de activos optimizados en `public/images/logos/`: `logo-sep.webp`, `logo-tecnm.webp`, `logo-itnn.webp`, `logo-iguana.webp`, `teki-blanco.webp`, `footer-campus.webp`.

     - Eliminación de dependencias de red externa (`https://www.nortenayarit.tecnm.mx/images/optimized/...`) en `header-logos.blade.php`, `footer-institucional.blade.php`, `login_plataforma.blade.php`, `app.blade.php` e `inicio.blade.php`, reduciendo el TTFB y eliminando retardos de carga, parpadeos o fallos en redes aisladas.

  3. **Depuración de Consultas y Modelos Obsoletos (Exams / Polling 500)**:

     - Reemplazo de `Exam::with(...)` en `AdminController::ranking()` por consulta ultra-rápida a la vista 5NF `vw_resultados_oficiales_evento`, eliminando el error `Table 'exams' doesn't exist` que saturaba `laravel.log` cada 30 segundos desde `dashboard-inicio.js`.

     - Modernización de `listarCategorias()`, `listarExamenes()` y `listarPreguntas()` para consultar vistas normalizadas (`vw_cat_ejes_conocimiento_activos`, `vw_examenes_asignados`, `vw_reactivos_stem_catalogo`).

  4. **Optimización de Rendimiento y Memoización en Memoria**:

     - Memoización estática en `VisitasPortalService::obtenerTotalVisitas()`, erradicando consultas SQL repetitivas en cada render de vistas parciales invocadas por `AppServiceProvider::boot()`.

  5. **Corrección de Integridad y Suite de Pruebas**:

     - Corrección en `StoredProcedureSecurityRepository.php` para hidratar permisos desde `permisos_csv` retornado por `sp_seguridad_obtener_permisos_usuario`.

     - Cierre de periodos vigentes en `GestionPlantelesDirectoresReconocimientosTest` respetando la restricción de unicidad `uk_hdp_plantel_vigente`.

     - Suite completa de pruebas ejecutada: **428 pruebas pasando al 100% (6,678 aserciones, 0 fallos)** y **0 accesos directos a tablas en `app/`** (`AccesoDatosSpOnlyTest`).



---



## [2026-11-03] PLA-087 — Actualización Integral del Sistema Institucional (RBAC, Corrección de Rutas de Perfiles, Blindaje JSON y Analítica de Reactivos Críticos)



- **Agentes ejecutados**: `orquestador`, `backend-laravel`, `frontend-livewire-filament`, `arquitecto-datos`, `seguridad`, `qa-tester`.

- **Resumen de implementación**:

  1. **Corrección de Rutas del Perfil Institucional ITNN (Captura 2)**:

     - Detección de desfase en `routes/web.php` donde el backend esperaba `/institucional/perfil/guardar` pero el cliente SPA (`perfil-institucional.js`) solicitaba `/institucional/perfil-institucional/guardar` y `/institucional/perfil-institucional/paleta/guardar`.

     - Registro dual y retrocompatible de rutas en `api/routes/web.php`, resolviendo el error 404 de guardado.

  2. **Blindaje contra Errores de Sintaxis JSON / Respuestas HTML (Captura 1)**:

     - Erradicación del error `Unexpected token '<', "<!DOCTYPE "... is not valid JSON` mediante validación estricta de encabezados `Content-Type: application/json` antes de parsear con `response.json()` en `perfil-institucional.js`, `perfil-usuario.js` y `dashboard-shell.js`.

  3. **Corrección de Precedencia Blade en Módulo Coordinadores (Captura 3)**:

     - Corrección en `seccion_coordinadores.blade.php`, donde la variable `$esDirectorEms` era leída en el nodo raíz de la línea 1 antes de su declaración en el bloque `@php` de la línea 2, resolviendo el error 500 al cargar el módulo desde el dashboard.

  4. **Padrón Analítico y Datagrid de Reactivos Críticos (Captura 4 - Fase 4)**:

     - Desarrollo del método `obtenerReactivosCriticosDetalle()` en `ResultadosInstitucionalesService` integrando `vista_reactivos_criticos` con `vw_reactivos_stem_catalogo` en cumplimiento estricto de la regla de solo lectura en vistas (0 accesos directos a tablas).

     - Implementación de datagrid completa en `seccion_departamentos_itnn.blade.php`: selectores dinámicos de umbral de error (25%, 50%, 75%, todos), filtro por eje de conocimiento, buscador reactivo, modal de ficha pedagógica con justificación técnica, y exportación analítica en formato CSV e impresión.

  5. **Verificación y Calidad**:

     - `php artisan retoiguana:auditar-acceso-datos`: **0 accesos directos** a tablas en código de la aplicación.

     - Verificación de renderizado asíncrono para todos los módulos afectados (`configuracion`, `coordinadores`, `perfil-institucional`, `perfil`, `reactivos-criticos`) con respuesta 200 OK.



---



## [2026-11-03] PLA-088 — Administración Centralizada de Usuarios RBAC, Carga Masiva Personal EMS y Módulo de Noticias/Comunicados en Landing Home



- **Agentes ejecutados**: `orquestador`, `backend-laravel`, `frontend-livewire-filament`, `arquitecto-datos`, `seguridad`, `qa-tester`.

- **Resumen de implementación**:

  1. **Administración Centralizada de Cuentas y Accesos (Fase 2)**:

     - Modernización de `AdminController::listarUsuarios()` para consultar la vista normalizada `vw_usuarios_seguridad_principal`, erradicando llamadas a relaciones no definidas (`categories`, `exams`) que provocaban error 500.

     - Eliminación definitiva del almacenamiento de contraseñas en texto plano (`plain_password`) en `AdminController::reenviarCredenciales()`, cumpliendo con la Regla Técnica Absoluta 5 (hashing criptográfico obligatorio Bcrypt/Argon2).

     - Sustitución de borrado físico por desactivación lógica (`activo = 0`) en `AdminController::eliminarUsuario()`, preservando la trazabilidad histórica y bloqueando cualquier intento de eliminación o degradación de cuentas canónicas institucionales del ITNN.

  2. **Interfaz de Gestión y Pestañas de Control de Usuarios (Fase 3)**:

     - Rediseño integral de `seccion_usuarios_gestion.blade.php` con 3 pestañas dinámicas:

       - *Padrón General*: Datagrid con búsqueda en vivo (CURP, nombre, correo), filtros por rol y estado activo/inactivo, acciones de restablecimiento seguro y desactivación lógica.

       - *Cuentas Canónicas ITNN*: Directorio protegido con sellos de inmutabilidad y reglas anti-degradación.

       - *Carga Masiva Personal EMS*: Módulo para Directores EMS con validador de estructura CSV, previsualización en caliente y plantilla oficial descargable (`DOC_EMS`, `COORD_EMS`, `DOC_EVAL`).

  3. **Módulo de Noticias y Comunicados Reto Iguana ITNN (Fases 6 y 7)**:

     - Creación de tabla normalizada 5NF `noticias_comunicados` con clave natural (`codigo_noticia`), ciclo de vida (`BORRADOR`, `PROGRAMADA`, `PUBLICADA`, `ARCHIVADA`) y facultades de autoría por departamento ITNN.

     - Creación de la vista pública `vw_noticias_comunicados_vigentes` y siembra de boletines iniciales para Dirección ITNN, Vinculación, Planeación y Desarrollo Académico.

     - Integración en el Landing Home (`inicio.blade.php` e `Inicio.php` Livewire) con carrusel dinámico, filtros por departamento emisor, badges oficiales y modal interactivo de lectura completa.

  4. **Verificación y Calidad**:

     - `php artisan retoiguana:auditar-acceso-datos`: **0 accesos directos** a tablas en `app/`.

     - Suites `SistemaRbacInstitucionalTest` (`9/9` tests en verde) y `AccesoDatosSpOnlyTest` (`2/2` tests en verde).

     - Renderizado de componentes `Inicio` Livewire (108 KB) y `usuarios` SPA (137 KB) al 100% sin excepciones.



---



## [2026-11-03] PLA-089 — Participación Estudiantil en Noticias (Red Social), Difusión Masiva de Boletines, Fases Dinámicas de Convocatoria y Rúbricas Oficiales de Dictamen (Fase 5)



- **Agentes ejecutados**: `orquestador`, `backend-laravel`, `frontend-livewire-filament`, `arquitecto-datos`, `seguridad`, `qa-tester`.

- **Resumen de implementación**:

  1. **Foro de Participación en Noticias (Estilo Red Social, Exclusivo Estudiantes Confirmados)**:

     - Creación de tabla normalizada `noticias_comentarios`, vista `vw_noticias_comentarios_vigentes` y Stored Procedure `sp_insertar_comentario_estudiante`.

     - Regla estricta de negocio: solo los sustentantes con registro confirmado (`CONF`/`VALIDADO` en `vw_inscripciones_aspirantes`) pueden publicar en el foro de la nota. Si un usuario no confirmado o no autenticado intenta comentar, la petición es denegada en el servidor (HTTP 403).

     - Integración reactiva en el modal de noticias del Landing Home con conteo de comentarios, iniciales/avatar y fecha oficial.

  2. **Difusión Masiva de Boletines Oficiales a la Comunidad Registrada**:

     - Endpoint `POST /institucional/noticias/{codigo}/difundir-masivo` en `NoticiasInstitucionalesController`.

     - Algoritmo de procesamiento por lotes (chunking de 50) para emisión masiva a correos verificados de estudiantes, docentes y directores, con registro de auditoría atómica (`AuditoriaAtomicaService`).

  3. **Administración Dinámica de Fases de la Convocatoria (Fase 5.1)**:

     - Modernización de `vw_fases_convocatoria` (incluyendo sede, modalidad, descripción y fechas).

     - Stored Procedure `sp_conmutar_fase_convocatoria` y endpoint `/institucional/convocatoria/fases/conmutar`.

     - Nueva vista modular `seccion_fases_convocatoria.blade.php` para alternar la fase activa del certamen en tiempo real desde el dashboard.

  4. **Rúbricas Oficiales de Evaluación y Dictámenes Colegiados (Fase 5.2)**:

     - Modelado 5NF de tablas `dictamenes_rubricas`, `dictamenes_criterios` y `dictamenes_evaluaciones`.

     - Siembra de la rúbrica oficial de desempate en Ciencias Básicas (`RUB-CB-2027-DESEMPATE`, 30% rigor metodológico, 30% cálculo y exactitud, 25% reactivos críticos, 15% velocidad).

     - Stored Procedure `sp_registrar_evaluacion_dictamen` que valida en el servidor la **Regla de Exclusión por Plantel**: rechaza con excepción SQL cualquier dictamen si el docente evaluador comparte plantel con el sustentante.

     - Interfaz `seccion_rubricas_dictamenes.blade.php` con formulario de dictaminación, histórico de actas y validación en servidor.

  5. **Verificación y Calidad**:

     - `php artisan retoiguana:auditar-acceso-datos`: **0 accesos directos** a tablas en `app/`.

     - Suites de pruebas `SistemaRbacInstitucionalTest` (`9/9` tests en verde) y `AccesoDatosSpOnlyTest` (`2/2` tests en verde).

     - Renderizado de módulos `cronograma` y `evaluacion-proyectos` al 100% sin excepciones (HTTP 200).









---



## [2026-11-03] PLA-090 — Rediseño Visual Institucional del Landing Home, Página Editorial de Comunicados, Reacciones Atómicas y Login Desacoplado



- **Plan de acción**: [planes/v90_rediseno_visual_landing_editorial_login/plan_de_accion.md](v90_rediseno_visual_landing_editorial_login/plan_de_accion.md)

- **Agentes ejecutados**: orquestador, frontend-livewire-filament, backend-laravel, arquitecto-datos, disenador-ui-ux, qa-tester.

- **Resumen de implementación**:

  1. **Rediseño Visual Institucional del Landing Home**:

     - Migración total de fondos oscuros (#07111e, #0a1424) a un lienzo institucional claro (#f8fafc / #ffffff) con tipografías oscuras de alto contraste (text-slate-900, text-slate-700).

     - Carrusel institucional de 500px inmutable con glassmorphism, scrim claro sobre la fotografía del campus ITNN, desenfoque suave y controles accesibles.

     - Rediseño de las secciones Noticias y Comunicados y Planteles EMS sobre fondos blancos nítidos con bordes suaves y distintivos de estado normalizados.

  2. **Página Completa Editorial de Comunicados (/noticias/{codigo} y /comunicados/{codigo})**:

     - Creación del componente Livewire NoticiaEditorial con diseño editorial amplio, portada de alta definición con zoom, breadcrumbs, barra de metadatos y botones sociales (WhatsApp, Facebook, X, Copiar enlace).

     - Foro reglamentario "Comentarios y opiniones de la comunidad Reto Iguana" con validación estricta en servidor de estudiantes confirmados (CONF/VALIDADO).

  3. **Sistema de Reacciones Atómicas ("Me gusta")**:

     - Persistencia en tabla 5NF noticias_reacciones y Stored Procedure atómico sp_conmutar_reaccion_noticia.

     - Proyección directa del recordset (estado_reaccion, total_reacciones) manteniendo en 0 absoluto la deuda de acceso a datos.

  4. **Login Único Desacoplado en Pestaña Independiente**:

     - Enlace en header institucional con target="_blank" rel="noopener noreferrer", compartiendo la sesión web unificada en el mismo dominio sin fragmentar la arquitectura de autenticación.

  5. **Verificación y Calidad**:

     - php artisan test --filter=AccesoDatosSpOnlyTest: 0 accesos directos a tablas maestras (2/2 tests en verde).

     - php artisan test --filter=SistemaRbacInstitucionalTest: 9/9 tests en verde.

     - Blindaje contra respuestas no JSON en modales de perfil y avatar.



---



## [2026-11-03] PLA-091 — Vinculación Estricta a Convocatoria Activa, Corrección del Carrusel y Proporción Visual de Imagen en Título Editorial



- **Plan de acción**: [planes/v91_vinculacion_convocatoria_noticias_y_ajuste_visual_titulo/plan_de_accion.md](v91_vinculacion_convocatoria_noticias_y_ajuste_visual_titulo/plan_de_accion.md)

- **Agentes ejecutados**: orquestador, backend-laravel, frontend-livewire-filament, arquitecto-datos, disenador-ui-ux, qa-tester.

- **Resumen de implementación**:

  1. **Vinculación a Convocatoria Activa en Noticias y Comentarios**:

     - Migración 98 incorporando codigo_convocatoria (FK a convocatorias) en 

oticias_comunicados y 

oticias_comentarios.

     - Vistas w_noticias_comunicados_vigentes y w_noticias_comentarios_vigentes acotadas por subconsulta a la convocatoria activa.

     - Refuerzo en sp_insertar_comentario_estudiante validando que la nota y el alumno correspondan a la convocatoria activa.

  2. **Corrección de Tarjeta Vacía en el Carrusel**:

     - Eliminación de etiquetas </div> desbalanceadas en Slide 1 y cierre de sección en inicio.blade.php.

     - Retiro de comentarios // dentro del atributo HTML x-data para evitar excepciones de sintaxis en Alpine.js.

     - Retiro de x-cloak de Slide 0 para garantizar renderizado instantáneo.

  3. **Ajuste de Imagen de Publicación en Título**:

     - Reubicación de la imagen de portada al lado izquierdo del título con dimensiones proporcionales (size-20 a size-28, object-contain) en 

oticia-editorial.blade.php y en el modal de lectura de inicio.blade.php.

     - Supresión del bloque masivo de 460px inferior.

  4. **Verificación y Calidad**:

     - Nueva suite NoticiasConvocatoriaActivaTest: 4/4 pruebas aprobadas.

     - AccesoDatosSpOnlyTest: 2/2 pruebas en verde con 0 deudas.





---



## [2026-11-04] PLA-094 — Carrusel Minimalista Sin Controles Visibles, Login Independiente 100vh/100vw, Acceso Directo a Simulador, Navegación con Notas y Blindaje de Seguridad / Scroll



- **Plan de acción**: [planes/v94_carrusel_minimalista_login_independiente_simulador_csp/plan_de_accion.md](v94_carrusel_minimalista_login_independiente_simulador_csp/plan_de_accion.md)

- **Agentes ejecutados**: orquestador, frontend-livewire-filament, backend-laravel, disenador-ui-ux, seguridad, qa-tester.

- **Resumen de implementación**:

  1. **Carrusel Minimalista y Eliminación de Controles Visibles (`inicio.blade.php`)**:

     - Retiro total de la barra inferior de controles (flechas `< >`, conteo `1 / 6`, pastillas y puntos compactos).

     - Transiciones suaves entre slides (`fade`/`slide` con curvas `ease-in-out` de 700ms), avance automático continuo cada 6 segundos y pausa automática sutil al posar el cursor (`hover`).

     - Eliminación de pantallas o estados vacíos en la portada inicial.

  2. **Página de Login Independiente a Pantalla Completa (`login_plataforma.blade.php`)**:

     - Vista aislada de alto impacto visual ocupando exactamente `100vh` y `100vw` con `overflow: hidden` (cero scroll horizontal y vertical).

     - Fondo con fotografía del campus ITNN (`img/building_itnn.png`) y degradado/overlay institucional tricromático (`#0d1b33`, `#0f766e`, `#14294d`).

     - Formulario centrado con soporte íntegro para credenciales tradicionales, Google Institucional (@nortenayarit.tecnm.mx) y doble factor de autenticación (MFA).

  3. **Menú de Navegación Principal (`components/layouts/app.blade.php`)**:

     - Incorporación del enlace "Notas" con icono `fa-newspaper` apuntando a `#noticias-comunicados` tanto en la barra de escritorio como en el menú desplegable móvil.

  4. **Acceso Directo al Simulador de Examen (`routes/web.php` e `inicio.blade.php`)**:

     - Registro de la ruta pública `GET /simulador` (`simulador.acceso`), que autentica de manera transparente una sesión de alumno demo y redirige directamente a la sala de examen en tiempo real (`/examen/{folio}`).

     - Vinculación directa desde los botones del portal del aspirante en la portada.

  5. **Habilitación de Scrollbar en el Dashboard (`layouts/dashboard.blade.php`)**:

     - Corrección estructural en `body` y `.main-wrap` agregando `overflow-y: auto`, permitiendo que el padrón de reactivos críticos, el formulario de perfil institucional y demás módulos extensos se desplieguen y recorran fluidamente.

  6. **Ciberseguridad y Cabeceras HTTP (`.htaccess`, `bootstrap/app.php`)**:

     - Configuración de cabeceras de seguridad: `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `X-XSS-Protection`, `Referrer-Policy`, y directivas de caché para recursos estáticos.

     - Exención de CSRF para endpoints internos del dashboard que utilizan tokens Bearer / JWT y CURP (`bootstrap/app.php`).

     - Actualización de `AGENTS.md` y `.agents/rules/reglas-retoiguana.md` para estandarizar la arquitectura hacia Laravel 13 y desacoplamiento frontend.

  7. **Calidad y Suite de Pruebas**:

     - `AccesoDatosSpOnlyTest`: 2/2 tests aprobados (cero consultas directas).

     - `NoticiasConvocatoriaActivaTest`: 4/4 tests aprobados.

     - Generación de tema CSS institucional: `php artisan retoiguana:publicar-tema` (60,737 bytes).



- **Plan de acción**: [planes/v93_depuracion_integral_plataforma_rutas_perfil_modulos/plan_de_accion.md](v93_depuracion_integral_plataforma_rutas_perfil_modulos/plan_de_accion.md)

- **Agentes ejecutados**: orquestador, backend-laravel, frontend-livewire-filament, arquitecto-datos, disenador-ui-ux, seguridad, qa-tester.

- **Resumen de implementación**:

  1. **Subida de Fotografía y Avatar de Perfil (`perfil-usuario.js`)**:

     - Implementación de `getBaseUrl()` infalible con soporte automático para subcarpetas `/retoiguana/api/public/` o dominios raíz.

     - Inyección obligatoria de encabezados de autenticación (`X-CSRF-TOKEN`, `Authorization: Bearer <jwt>`, `X-User-Curp`) permitiendo interoperabilidad transparente entre sesión web y JWT.

     - Blindaje contra respuestas no JSON (419 CSRF o 401 redirección a Login), eliminando de raíz el error `Unexpected token '<', "<!DOCTYPE "... is not valid JSON`.

  2. **Persistencia del Perfil Institucional del ITNN (`formulario.blade.php`, `perfil-institucional.js`, `routes/web.php`)**:

     - Configuración de tokens base (`window.BASE_URL`, `window.API_URL`) en `formulario.blade.php`.

     - Inclusión y aliasing de las rutas `POST /institucional/perfil-institucional/guardar`, `POST /institucional/perfil/guardar` y de gestión de paletas en `web.php` y `api.php`.

     - Resolución de URL base dinámica en `perfil-institucional.js`, eliminando el fallo 404 `The route institucional/perfil-institucional/guardar could not be found`.

  3. **Estabilidad en Carga Asíncrona de Módulos (`PreferenciaUsuarioController.php` y `dashboard-shell.js`)**:

     - Manejo de excepciones con bloque `try...catch` en `cargarModulo()` para prevenir respuestas 500 no capturadas ante fallos en vistas dinámicas.

     - Envío persistente de tokens JWT y CURP en las peticiones asíncronas de módulos (`cargarModuloAsincrono`), asegurando que módulos de administración como `configuracion` y `reactivos-criticos` se sirvan con autorización verificada.

  4. **Padrón de Reactivos Críticos y Visualización de Auditoría (`seccion_departamentos_itnn.blade.php`)**:

     - Verificación del renderizado íntegro de la tabla psicométrica con 3 reactivos críticos detectados, índice de dificultad, tasa de falla ($\ge 75\%$) y discriminación biserial ($0.42$).

  5. **Diseño de Tarjetas de Publicaciones y Comunicados (`inicio.blade.php`)**:

     - Reestructuración de la cuadrícula de comunicados en el Landing Home: la imagen de la publicación ahora se ubica a la izquierda del título de manera proporcional (`size-14` a `size-16`, `object-contain`), eliminando tarjetas vacías y la caja superior de altura fija.

  6. **Verificación y Calidad**:

     - `AccesoDatosSpOnlyTest`: 2/2 tests aprobados (0 accesos directos a tablas maestras).

     - `NoticiasConvocatoriaActivaTest`: 4/4 tests aprobados.

     - `ConsultaFolioAspiranteTest`: 3/3 tests aprobados.

     - Publicación exitosa de tokens y estilos de diseño visual (`php artisan retoiguana:publicar-tema`).





---



## [2026-11-04] PLA-095 — Tablero Escolar del Alumno, Desacoplamiento de Pruebas Psicométricas (Vocacional e IQ), Reconocimiento Oficial con QR y Ergonomía del Sidebar



- **Plan de acción**: [planes/v95_tablero_escolar_alumno_psicometricos_reconocimiento_sidebar/plan_de_accion.md](v95_tablero_escolar_alumno_psicometricos_reconocimiento_sidebar/plan_de_accion.md)

- **Agentes ejecutados**: orquestador, frontend-livewire-filament, backend-laravel, arquitecto-datos, seguridad, disenador-ui-ux, qa-tester.

- **Resumen de implementación**:

  1. **Blindaje de Autorización y Perfil del Alumno (`ALUM`)**:

     - Bloqueo en servidor (HTTP 403) a módulos administrativos (`tipos-usuario`, `roles`, `usuarios`, `auditoria`, `configuracion`) en `PreferenciaUsuarioController.php`.

     - Ocultamiento de la sección "ADMINISTRACIÓN DEL SISTEMA" en el menú lateral para alumnos sustentantes en `dashboard-sidebar.blade.php`.

     - Protección de fases en `seccion_fases_convocatoria.blade.php`: para alumnos se transforma en vista puramente informativa de solo lectura ("Cronograma Oficial y Calendario de Fases") sin botones ni scripts de conmutación.

     - En `dashboard/admin.blade.php`, renderizado adaptativo: si el usuario es alumno, carga directamente `seccion_dashboard_alumno.blade.php` ("Mi Portal de Participación"), eliminando la exposición de la vista ECB-ITNN de coordinadores.

  2. **Tablero Escolar Exclusivo del Alumno (`seccion_dashboard_alumno.blade.php`)**:

     - Saludo institucional, CURP de identidad central, folio oficial (`RI27-...`) y eje asignado.

     - Ficha escolar oficial no modificable por el alumno: Logotipo institucional, siglas del subsistema (`DGETAyCM`), CCT oficial (`18DCM0002V`), nombre oficial completo (`CENTRO DE ESTUDIOS TECNOLOGICOS DEL MAR NUM. 06`), localidad, municipio, estado y código postal SEPOMEX (`C.P. 63734`).

     - Cuadrícula de 4 accesos rápidos: Test Vocacional RIASEC, Test de IQ Lógico, Sala de Examen Oficial y Reconocimiento Oficial.

  3. **Desacoplamiento de Evaluaciones Psicométricas y Repetibilidad Dinámica**:

     - Separación formal de `test-vocacional` (24 reactivos Likert 1-4, neutral 100% en 6 dimensiones Holland) y `test-iq` (12 matrices lógicas y deducción formal con cálculo de CI y percentil).

     - Endpoints desacoplados en `PsicometricoEstudianteController` (`/estudiante/psicometrico/*`) con soporte de reinicio iterativo sin afectar la trazabilidad histórica.

     - Zero-Trust Data Layer: 0 accesos directos a tablas base, lecturas por vistas `vw_*` y mutaciones por `sp_*`.

  4. **Reconocimiento Oficial Foliado con QR (`seccion_reconocimiento_alumno.blade.php`)**:

     - Emisión de constancia con membrete SEP/TecNM/ITNN, folio `FOL-RI27-...`, firma digital con hash SHA-256 de 64 caracteres y código QR dinámico apuntando a `/verificar-documento/{folio}`.

  5. **Ergonomía de Interfaz y Acabado Visual Premium**:

     - Corrección del botón `#sidebarCenterToggle`: fijación de dimensiones `32px × 32px`, `aspect-ratio: 1/1 !important`, `flex-shrink: 0 !important` y `border-radius: 9999px !important;` en `layouts/dashboard.blade.php`, eliminando de raíz la deformación elíptica.

     - Normalización y depuración de reactivos científicos STEM con fórmulas MathJax y 4 opciones pedagógicas completas.

  6. **Calidad y Verificación**:

     - `AccesoDatosSpOnlyTest`: 2/2 tests en verde (0 deudas).

     - `AlumnoTableroYPsicometricoTest`: 6/6 tests en verde.

     - `SalaExamenCronometradoTest`: 6/6 tests en verde.

     - Suites de regresión pasando al 100% en verde.

     - Compilación de tema CSS institucional: `php artisan retoiguana:publicar-tema` (60,737 bytes).



## [2026-11-04] - PLA-096: Refactorizacion Integral: Sandbox Demo Aislado, Saneamiento de Planteles EMS vs ITNN, CMS RichText WYSIWYG, Algoritmo de Dispersion y Dashboards Rol

- **Agentes participantes**: orquestador, arquitecto-datos, backend-laravel, frontend-livewire-filament, seguridad, qa-tester.

- **Acciones Realizadas**:

  1. **Perfiles de Prueba y Sandbox Aislado**:

     - Creado UsuariosDemoSandboxSeeder.php sembrando Alumno (DEMO010101HNNSAL01), Director EMS (DEMO010101HNNSDR02) y Coordinador EMS (DEMO010101HNNSCO03) con contrasena estandar P@55word&2027 (Bcrypt).

     - Blindado RecuperacionContrasenaController.php: intercepta y bloquea solicitudes de cambio o restablecimiento para usuarios demo mediante esUsuarioDemo().

  2. **Saneamiento DDL/DML de Planteles y Reactivos**:

     - Eliminada sede ITNN (18DIT0005W) de planteles_configuracion, consolidando a planteles_medio_superior como catalogo maestro de EMS y perfil_institucional_itnn para la sede universitaria.

     - Migraciones 000099 y 000101: saneamiento total de reactivos con textos dummy (REA_AJENO_01, 03, 04, 09, 010), dotandolos de problemas reales de Fisica, Calculo, Biologia, Algebra y Quimica con formulas LaTeX/KaTeX y 4 opciones cada uno. Cero reactivos incompletos en la base de datos.

  3. **Ampliacion de Baterias Psicometricas (IQ y Vocacional RIASEC)**:

     - Catalogo de IQ Logico ampliado de 12 a 18 reactivos cognitivos (series alfanumericas, silogismos, analogias espaciales, progresiones).

     - Catalogo Vocacional RIASEC ampliado de 24 a 36 reactivos estandarizados (6 por cada dimension Holland) en escala Likert balanceada de 4 niveles.

  4. **CMS Editor WYSIWYG de Reactivos y Rehidratacion**:

     - Modal de edicion en seccion_banco_reactivos.blade.php con toolbar enriquecido (negrita, cursiva, listas, tablas, formulas LaTeX en linea/bloque e imagenes descriptivas).

     - Controles para seleccion de codigo_tipo_pregunta, ponderacion de puntos y toggle de justificacion por imagen.

     - Vista vw_cat_tipos_pregunta creada para cumplir 100% con Zero-Trust Data Layer.

     - Rehidratacion en livewire/sala-examen.blade.php mediante saneamiento selectivo de etiquetas HTML permitidas y ejecucion sincrona de MathJax v3.

  5. **UI/UX Login, Sidebar del Alumno y Enlace de Sala Virtual**:

     - Login en 100vh / 100vw; overflow: hidden; con proporciones fijas anti-colapso (max-w-4xl), branding dual TecNM/ITNN + Reto Iguana 2027 y fachada del campus visible bajo overlay institucional navy-teal.

     - Erradicacion definitiva en dashboard-sidebar.blade.php de modulos de ADMINISTRACION DEL SISTEMA para alumnos sustentantes.

     - Correccion del boton de colapso #sidebarCenterToggle: reposicionado a top-4 -right-3.5, perfectamente esferico (aspect-ratio: 1/1), libre de deformaciones o solapamiento con enlaces.

     - Actualizado boton en seccion_aplicacion_fase1.blade.php hacia el folio de examen real asignado al estudiante en lugar de DEMO-SALA-01.

  6. **Alineacion y Pruebas Automatizadas**:

     - Creada suite RefactorizacionIntegralSandboxCmsTest.php con 7 pruebas al 100% verde.

     - Suites AccesoDatosSpOnlyTest, AlumnoTableroYPsicometricoTest y SalaExamenCronometradoTest ejecutadas exitosamente (100% verde, cero regresiones).

     - Bundle institucional compilado con php artisan retoiguana:publicar-tema (60,737 bytes).





## [2026-11-04] - PLA-097: Resolucion de Error 419 CSRF, Optimizacion Post-Login, Unificacion RBAC con Roles Personalizados, Gestion de Accesos y Alineacion UI

- **Agentes participantes**: orquestador, arquitecto-datos, backend-laravel, frontend-livewire-filament, seguridad, qa-tester.

- **Acciones Realizadas**:

  1. **Corrección de Autenticación CSRF (HTTP 419) y Optimización Post-Login**:

     - Diagnóstico de causa raíz del error 419 en `bootstrap/app.php`: en Laravel 11/12 `prepareException` transforma internamente `TokenMismatchException` a `HttpException(419)` previo al renderizado. Se implementó la intercepción universal `$esErrorCsrf = $e instanceof TokenMismatchException || ($e instanceof HttpExceptionInterface && $e->getStatusCode() === 419)`.

     - Si la petición es estándar HTML, redirige amigablemente a `route('login')` con mensaje descriptivo (`with('warning', ...)`) eliminando cualquier pantalla cruda de error 419. Si es JSON/API/Livewire, responde con JSON 419 estructurado.

     - En `auth/login_plataforma.blade.php`: inclusión de directiva BFCache (`window.addEventListener('pageshow', ...)`) para recargar automáticamente si la página se recupera de memoria del navegador con token expirado.

     - Diagnóstico del cuello de botella post-login: erradicada la regeneración síncrona obligatoria de tokens JWT en cada ciclo Blade dentro de `layouts/dashboard.blade.php`, delegándola a caché de sesión (`session('jwt_token')`).

     - Soporte multiguard `auth:web,api` en las rutas de carga asíncrona de módulos (`/dashboard/modulo/{modulo}`), previniendo falsos 401 por desfase de tokens JWT en sesión web activa.

  2. **Rediseño del Esquema de Roles y Permisos (RBAC)**:

     - Unificación de catálogo en `cat_roles`: los 9 roles fundacionales quedan marcados como inmutables (`es_sistema = 1`), mientras que los roles nuevos creados desde el panel operan con `es_sistema = 0`.

     - Migración `2026_11_04_000102_unificacion_rbac_roles_personalizados_pla097.php` ejecutada exitosamente:

       - `sp_rbac_crear_rol_personalizado`: Crea roles con `es_sistema = 0`, jerarquía, ámbito y validación de actor.

       - `sp_rbac_guardar_permisos_rol`: Asigna y sincroniza permisos granulares por módulo en `rol_permisos` mediante CSV de claves.

       - `sp_rbac_eliminar_rol_personalizado`: Desactiva roles personalizados salvaguardando los roles canónicos del sistema.

       - Vistas `vw_rbac_roles_gestion` y `vw_usuarios_roles_asignacion` para consulta desacoplada según el estándar Zero-Trust Data Layer (SP/VW).

  3. **Módulo de Roles Personalizados y Módulo "Usuarios y Accesos"**:

     - `RbacAutorizacionService.php` y `RbacGestionController.php` con endpoints protegidos para creación, consulta, edición granular y eliminación de roles.

     - Vistas administrativas:

       - `seccion_tipos_usuario.blade.php`: Interfaz con 4 pestañas interactivas ("Catálogo de Roles", "Nuevo Rol Personalizado", "Matriz de Permisos Granulares" y "Simulador de Perfiles").

       - `seccion_usuarios_gestion.blade.php`: Vista exclusiva "Usuarios y Accesos" con modal `modalGestionRolesUsuario` para asignar roles estándar y personalizados por usuario.

  4. **Ajustes de Interfaz y Controles de Seguridad Visual**:

     - Todos los campos de contraseña enmascaran por defecto (`type="password"`).

     - Incorporado control interactivo con icono de ojo para alternar visibilidad de contraseña (soporte Alpine.js y fallback JavaScript nativo para resiliencia).

     - Botón de colapso `#sidebarCenterToggle` posicionado exactamente en el centro vertical del límite del menú lateral (`top: 50% !important; transform: translateY(-50%) !important; right: -14px !important; aspect-ratio: 1/1 !important`).

  5. **Verificación Automatizada y Suites de Calidad**:

     - Creada suite `RbacRolesPersonalizadosYLoginFixTest.php` con 7/7 pruebas aprobadas al 100%.

     - Suite `AccesoDatosSpOnlyTest.php` aprobada al 100% (2/2 pruebas en verde, cero deuda relacional).

     - Compilación y publicación del tema institucional con `php artisan retoiguana:publicar-tema`.





## [2026-11-05] - PLA-098: Limpieza de Interfaz Alumno, Fix Sala de Examen, Evaluación Unitaria 1x1 con Telemetría, Reconocimiento Carta con QR Institucional y Sincronización de Comunicados

- **Agentes participantes**: orquestador, backend-laravel, frontend-livewire-filament, arquitecto-datos, disenador-ui-ux, qa-tester.

- **Acciones Realizadas**:

  1. **Limpieza de Interfaz y Consolidación del Perfil del Alumno**:

     - Retirada la opción de "Simulacros de Examen" en el menú de navegación lateral (`Mi Participación`) en `partials/dashboard-sidebar.blade.php`.

     - Consolidada exclusivamente la "Sala de Examen (Fase 1)" como entorno oficial activo para alumnos sustentantes.

     - Refactorizada la tarjeta de "Plantel Educativo de Procedencia" en `seccion_dashboard_alumno.blade.php` sustituyendo `grid-cols-12` por un layout flexible (`w-full md:w-44` y `flex-1 min-w-0`), eliminando el colapso vertical de las palabras de la institución ("CENTRO / DE / ESTUDIOS...").

  2. **Corrección de Bug Crítico de Carga (Error 500) y Optimización de Performance**:

     - Diagnóstico de la causa raíz en `laravel.log`: `Column not found: 1054 Unknown column 'fecha_creacion' in 'order clause'` al consultar la vista `vw_examenes_asignados`.

     - Corrección en `seccion_aplicacion_fase1.blade.php` ordenando por `fecha_programada` desc con bloque de control de errores y fallback resiliente al examen de prueba.

     - En `PreferenciaUsuarioController.php`, se condicionaron las consultas masivas de catálogos y métricas operativas departamentales para ejecutarse exclusivamente cuando el módulo solicitado sea administrativo (`tipos-usuario`, `roles`, `dashboard`), eliminando cuellos de botella y optimizando el tiempo de carga del Test Vocacional e IQ.

  3. **UX del Motor de Evaluaciones y Telemetría de Respuesta (Navegación Unitaria 1x1)**:

     - **Sala de Examen (`SalaExamen.php` & `sala-examen.blade.php`)**: Implementado avance automático secuencial al reactivo siguiente al seleccionar una respuesta con indicador visual "Auto-Avance 1x1", telemetría de segundos por reactivo y cálculo dinámico en tiempo real del porcentaje de asertividad acumulada.

     - **Test Vocacional (`seccion_test_vocacional.blade.php`)**: Reestructurado de 36 tarjetas simultáneas a un carrusel unitario interactivo (1 afirmación Likert a la vez) con selector de navegación rápida por píldoras (1-36), cronómetro de respuesta y auto-avance a la siguiente afirmación tras 240 ms.

     - **Test de IQ (`seccion_test_iq.blade.php`)**: Reestructurado a navegación unitaria 1x1 con botones de opción interactivos, tira de píldoras numeradas, telemetría de tiempo y transición fluida.

     - **Controlador Psicométrico (`PsicometricoEstudianteController.php`)**: Actualizado `guardarRespuesta` para persistir `tiempo_segundos` y retornar telemetría de precisión.

  4. **Generación de Reconocimiento Oficial en Formato Carta con Código QR Institucional**:

     - Implementado endpoint `generarQrConLogo` en `PsicometricoEstudianteController.php` utilizando la biblioteca GD: genera un código QR de alta resolución con redundancia de error H (30%) e incrusta en su centro geométrico el badge circular blanco con borde dorado y el escudo oficial del ITNN (`images/logos/logo_itnn.png`).

     - Creada plantilla imprimible oficial `reconocimiento_carta_pdf.blade.php` configurada en formato estándar **Tamaño Carta apaisado** (`letter landscape`, 11x8.5 pulgadas / 279.4x215.9 mm) con sello digital SHA-256 e incrustación de firmas y QR en base64.

     - Implementado endpoint de descarga directa en PDF `/reconocimiento/pdf/{folio}` vía DomPDF con orientación apaisada y márgenes institucionales.

     - Vistas de reconocimiento en navegador adaptadas con regla `@media print { @page { size: letter landscape; margin: 0; } }` para impresión idéntica a la descarga.

  5. **Consistencia Institucional y Sincronización de Contenidos**:

     - `seccion_comunicados.blade.php` conectado dinámicamente con `vw_noticias_comunicados_vigentes` y enlaces institucionales hacia el portal oficial `https://nortenayarit.tecnm.mx`.

     - `seccion_cronograma_hitos.blade.php` sincronizado dinámicamente con las fases de la convocatoria registradas en la base de datos (`vw_fases_convocatoria`).

  6. **Validación Automatizada y Certificación**:

     - Creada y ejecutada la suite de pruebas Feature `ExamenUnitariaYReconocimientoCartaTest.php` con 6 pruebas pasando al 100% en verde (menú sin simulacros, carga de sala de examen, navegación 1x1 psicométrica, generación de QR con logo, descarga de PDF Carta y sincronización de comunicados).

     - Verificada la suite de regresión `AccesoDatosSpOnlyTest.php` con 2/2 pruebas en verde (cero deuda técnica y cumplimiento estricto del Zero-Trust Data Layer).





## [2026-11-05] - PLA-099: Desacoplamiento del Simulador, Población de 10 Alumnos Demo y Personal Completo, Reconocimiento Carta con Firma de Director y Foto, Ficha Escolar con Semestre Validado y Líneas Suaves en Interfaz

- **Agentes participantes**: orquestador, backend-laravel, frontend-livewire-filament, arquitecto-datos, disenador-ui-ux, seguridad, qa-tester.

- **Acciones Realizadas**:

  1. **Desacoplamiento del Simulador Oficial**:

     - Retirado el folio rígido `EX-MATE-ALUM01-261015170022` del flujo de `/simulador` en `routes/web.php` y de `seccion_aplicacion_fase1.blade.php`.

     - Ahora `/simulador` identifica o autentica transparentemente al Alumno Demo activo (`DEMO010101HNNSAL01`), resuelve su examen asignado o examen de simulación independiente (`EX-SIM-DEMO-01` a `11`) y garantiza 90 minutos de sesión activa sin bloqueos.

  2. **Población de 10 Alumnos Demo Adicionales y Personal Completo del Plantel**:

     - Ejecutada migración y actualizado `UsuariosDemoSandboxSeeder.php` sembrando:

       - Director EMS Demo: `DEMO010101HNNSDR02` (`demo.director@retoiguana.mx`)

       - Coordinador EMS Demo: `DEMO010101HNNSCO03` (`demo.coordinador@retoiguana.mx`)

       - Docente Evaluador Demo: `DEMO010101HNNSEV04` (`demo.evaluador@retoiguana.mx`)

       - 10 Alumnos Demo adicionales: `DEMO010101HNNSAL02` hasta `DEMO010101HNNSAL11` (`demo.alumno02@retoiguana.mx` a `demo.alumno11@retoiguana.mx`), todos con contraseña estándar `P@55word&2027`.

       - Cada alumno cuenta con registro en `personas`, `cuentas_acceso`, `alumnos` (número de control y semestre), inscripción confirmada al plantel CBTIS 100 (`18DCT0100F`) y examen simulado pre-asignado.

  3. **Reconocimiento Tamaño Carta con Firma Digital de Director y Fotografía del Sustentante**:

     - Creada columna `firma_director` en `perfil_institucional_itnn`, Stored Procedure `sp_actualizar_firma_director` y actualizadas las vistas `vw_perfil_institucional_completo` y `vw_perfil_institucional_publico`.

     - Guardada la firma digital en `public/images/firmas/firma_director_itnn.png`.

     - En `reconocimiento_carta_pdf.blade.php` y `seccion_reconocimiento_alumno.blade.php`, se incorporó la firma digital de dirección sobre la línea de firma oficial y la fotografía/avatar oficial del alumno con marco ornamental dorado.

  4. **Servicio de Plantillas de Logotipos por Convocatoria**:

     - Creado `ConvocatoriaPlantillaLogoService.php` para resolver dinámicamente el logotipo del evento (`$convocatoria->ruta_logotipo`) manteniendo inmutables los logos institucionales TecNM e ITNN como organizador.

  5. **Ficha Escolar y Edición de Datos del Alumno**:

     - Diseñada en `seccion_perfil.blade.php` la tarjeta de acreditación escolar bajo la estética de pre-registro (`ri-card`), con inputs para Número de Control EMS (`numero_control_ems`), semestre escolar validado (1 al 6) y teléfono de contacto.

     - Creado Stored Procedure `sp_actualizar_datos_escolares_alumno` y endpoint `POST /usuario/estudiante/actualizar-datos` con validación estricta.

     - Agregado acceso directo en el sidebar del alumno: `Mis Datos de Estudiante`.

  6. **Líneas Suaves Delimitadoras en Header, Sidebar y Menú de Landing**:

     - Incorporados bordes delimitadores sutiles `1px solid var(--ri-border-subtle)` en `.topbar-header`, `.sidebar-brand-header` y `.sidebar-institucional`, con soporte para modo oscuro.

     - Rediseñado el menú de navegación del landing en píldoras con efecto backdrop-blur, carga fluida hacia `#mainContent` con `wire:navigate` y logotipos oficiales de convocatoria en `header-logos.blade.php`.

  7. **Certificación de Pruebas Automatizadas**:

     - Suite `SimuladorDemosYReconocimientoDirectorTest.php` ejecutada con 5/5 pruebas aprobadas (87 aserciones).

     - Suite `ExamenUnitariaYReconocimientoCartaTest.php` ejecutada con 6/6 pruebas aprobadas (29 aserciones).

     - Suite de regresión `AccesoDatosSpOnlyTest.php` ejecutada con 2/2 pruebas aprobadas (0 accesos directos a tablas maestras).



---



### Detalle Ejecutivo - Plan de Acción PLA-100 (2026-11-05)

* **Objetivo:** Empoderar operativamente al Director de Educación Media Superior (EMS) para registrar a sus docentes evaluadores y coordinadores de plantel, editar los datos escolares de sus alumnos con matrícula y semestre validado, incorporar el número de control escolar en el pre-registro oficial y modernizar el componente de localización de domicilio para búsquedas unificadas en una sola línea.

* **Componentes Implementados:**

  1. **Buscador de Domicilio Unificado Multi-Término:**

     - Modificado `CatalogoPostalService::buscarAsentamientosPorTermino` y `PlantelesEmsController::buscarUbicacionesV1` para permitir búsquedas predictivas ingresando cualquier combinación de Código Postal, Colonia, Municipio y Estado en la misma línea.

     - Actualizado el componente Blade `<x-buscador-codigo-postal>` y su biblioteca cliente `buscador-postal.js` con placeholders y etiquetas descriptivas.

  2. **Pre-Registro Oficial (`RegistroAspirante`):**

     - Incorporada la propiedad `$numero_control_ems` con validación obligatoria (`min:3`, `max:50`).

     - Persistencia directa en la entidad `alumnos` mediante el Stored Procedure `sp_actualizar_numero_control_alumno`.

     - Despliegue en Paso 3 y tarjeta resumen de confirmación exitosa.

  3. **Edición de Alumnos por Director EMS:**

     - Actualizada la vista SQL `vw_alumnos_inscritos_resultados` para proyectar `numero_control_ems` y `semestre`.

     - Implementado endpoint `POST /institucional/alumnos/{folio}/actualizar` en `PlantelesEmsController` con validación RBAC por plantel y mutaciones atómicas vía `sp_actualizar_datos_persona_civil` y `sp_actualizar_datos_escolares_alumno`.

     - Modal de edición en `seccion_alumnos.blade.php` con campos de matrícula y semestre escolar (1° a 6°).

  4. **Registro de Docentes (Evaluadores y Coordinadores) por Director EMS:**

     - Botón "+ Registrar Docente / Evaluador" en `seccion_docentes_plantel.blade.php`.

     - Modal multipaso basado en la estética institucional del pre-registro:

       - Paso 1: Identidad Oficial (CURP con autocompletado de género y fecha de nacimiento, Nombre y Apellidos).

       - Paso 2: Domicilio Georreferenciado y Contacto (Buscador omnibox en una sola línea, calle, números, teléfono 10 dígitos y correo institucional).

       - Paso 3: Asignación Académica y Función (`DOC_EVAL` - Evaluador Acreditado o `COORD` - Coordinador de Plantel, especialidad, cédula profesional y plantel de adscripción).

     - Controlador desacoplado `docentes-plantel.js` y endpoint seguro `POST /dashboard/planteles-ems/docentes/registrar`.

  5. **Certificación y Cobertura de Pruebas:**

     - Suite `DirectorEmsDocentesAlumnosYPostalTest` aprobada al 100% (4 pruebas, 29 aserciones).

     - Suite de regresión `AccesoDatosSpOnlyTest` aprobada al 100% (2 pruebas, 8 aserciones, 0 deuda).

     - Suites `SimuladorDemosYReconocimientoDirectorTest` y `ExamenUnitariaYReconocimientoCartaTest` aprobadas al 100% (11 pruebas, 116 aserciones).


---

