{{--
    Módulo Unificado: Estudio de Plantillas Oficiales — Reto Iguana ITNN (PLA-160)
    Flujo nativo en 2 pantallas:
      Pantalla 1 (Predeterminada): Catálogo Visual con miniaturas en vivo, filtros y acciones rápidas (Editar, Vista Previa, Copiar, Activar/Desactivar sin borrado físico).
      Pantalla 2 (Al editar o crear): Diseñador Visual a espacio completo con barra iconográfica, cinta de 4 pestañas, zoom continuo (40%-200% + Ajustar), barra contextual inteligente y directorio de elementos.
--}}
@php
    $usuarioPlantillas = $user ?? (auth('web')->user() ?? auth('api')->user());
    $studioCtrl = app(\App\Http\Controllers\ReconocimientosStudioController::class);
    $bootstrapStudio = $studioCtrl->construirBootstrapIntegrado($usuarioPlantillas instanceof \App\Models\User ? $usuarioPlantillas : null);
@endphp

<div id="moduloMotorPlantillasV34" class="stu-root" data-api-base="{{ url('/api/reconocimientos/v34') }}" data-app-base="{{ url('/') }}">
    {{-- =====================================================================
         PANTALLA 1 (PREDETERMINADA): CATÁLOGO VISUAL DE PLANTILLAS
         ===================================================================== --}}
    <section id="screenCatalogoPlantillas" class="stu-catalog-screen" aria-label="Catálogo de Plantillas Oficiales">
        {{-- Encabezado limpio sin contadores saturados --}}
        <div class="stu-catalog-header">
            <div class="stu-catalog-title-wrap">
                <h2 class="stu-catalog-title">Estudio de Plantillas Oficiales</h2>
                <p class="stu-catalog-sub">Administra las plantillas de kárdex, reconocimientos, constancias, verificador oficial QR, avisos y correos institucionales dentro de la plataforma.</p>
            </div>
            <div class="stu-catalog-actions">
                <div class="stu-search-box">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                    </svg>
                    <input type="search" id="libSearchInput" class="stu-search-input" placeholder="Buscar plantilla..." aria-label="Buscar plantilla">
                </div>
                @if($bootstrapStudio['permisos_plantillas']['create_edit'] ?? false)
                    <button type="button" class="stu-btn-gold" data-studio-action="open-new-modal" title="Crear una nueva plantilla desde cero o desde una plantilla base">
                        <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true">
                            <path d="M12 5v14M5 12h14"/>
                        </svg>
                        <span>Nueva Plantilla</span>
                    </button>
                @endif
                <a href="{{ route('verificar.documento') }}" class="stu-btn-ghost-dark" title="Consultar Portal Público de Verificación Oficial QR">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M9 12l2 2 4-4"/><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
                    </svg>
                    <span>Portal Verificación QR</span>
                </a>
            </div>
        </div>

        {{-- Barra de Categorías y Filtro de Estado --}}
        <div class="stu-filter-bar">
            <div class="stu-cat-tabs" id="libCategoryTabs" role="tablist" aria-label="Categorías de plantillas">
                <button type="button" role="tab" aria-selected="true" class="stu-cat-pill is-active" data-lib-cat="TODAS">Todas</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="KARDEX">Kárdex y Resultados</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="RECONOCIMIENTOS">Reconocimientos y Diplomas</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="CONSTANCIAS">Constancias y Oficios</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="VERIFICADOR">Verificador Oficial QR</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="PUBLICACIONES">Publicaciones y Avisos</button>
                <button type="button" role="tab" aria-selected="false" class="stu-cat-pill" data-lib-cat="CORREOS">Correos Institucionales</button>
            </div>
            <div class="stu-state-pills" id="libStateFilter" role="group" aria-label="Filtrar por estado">
                <button type="button" class="stu-state-btn is-active" data-lib-state="ALL">Todas</button>
                <button type="button" class="stu-state-btn" data-lib-state="ACTIVA">Activas</button>
                <button type="button" class="stu-state-btn" data-lib-state="INACTIVA">Inactivas</button>
            </div>
        </div>

        {{-- Cuadrícula Visual de Tarjetas con Miniaturas Reales --}}
        <div id="catalogoPlantillasGrid" class="stu-cards-grid" aria-live="polite"></div>
    </section>

    {{-- =====================================================================
         PANTALLA 2 (OCULTA HASTA EDITAR O CREAR): ESTUDIO VISUAL ICONOGRÁFICO
         ===================================================================== --}}
    <section id="studioV34App" class="stu-editor-screen is-hidden" hidden data-studio-version="3.5.0" data-studio-mode="embedded" aria-label="Diseñador Visual de Plantillas">
        {{-- 1. BARRA SUPERIOR COMPACTA ICONOGRÁFICA --}}
        <header class="ed-topbar">
            <div class="ed-topbar-left">
                <button type="button" class="ed-icon-btn" data-studio-action="back-to-catalog" title="Volver al Catálogo de Plantillas">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                        <path d="M19 12H5M12 19l-7-7 7-7"/>
                    </svg>
                </button>
                <button type="button" class="ed-icon-btn" data-studio-action="toggle-layers" title="Mostrar u ocultar panel Elementos del Documento">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M9 3v18"/>
                    </svg>
                </button>
                <span class="ed-sep"></span>
                <input type="text" id="inputTituloPlantilla" class="ed-title-input" maxlength="180" placeholder="Nombre de la plantilla..." title="Clic para cambiar el nombre de la plantilla" aria-label="Nombre de la plantilla">
                <span id="badgeTipoPlantillaEditor" class="ed-type-pill">Plantilla</span>
            </div>

            <div class="ed-topbar-right">
                <button type="button" class="ed-icon-btn" data-studio-action="undo" title="Deshacer (Ctrl+Z)">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M3 7v6h6"/><path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"/>
                    </svg>
                </button>
                <button type="button" class="ed-icon-btn" data-studio-action="redo" title="Rehacer (Ctrl+Y)">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M21 7v6h-6"/><path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"/>
                    </svg>
                </button>
                @if($bootstrapStudio['permisos_plantillas']['create_edit'] ?? false)
                    <span class="ed-sep"></span>
                    <button type="button" class="ed-icon-btn" data-studio-action="save" title="Guardar cambios (Ctrl+S)">
                        <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"/><polyline points="17 21 17 13 7 13 7 21"/><polyline points="7 3 7 8 15 8"/>
                        </svg>
                    </button>
                    <button type="button" class="ed-icon-btn" data-studio-action="save-as-copy" title="Guardar como copia nueva (basada en esta plantilla)">
                        <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                            <rect x="9" y="9" width="13" height="13" rx="2"/><path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"/>
                        </svg>
                    </button>
                    <button type="button" class="ed-cta-gold" data-studio-action="save-and-back" title="Guardar cambios y volver al catálogo">
                        <svg class="stu-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.6" aria-hidden="true">
                            <polyline points="20 6 9 17 4 12"/>
                        </svg>
                        <span>Guardar y volver</span>
                    </button>
                @endif
                <span class="ed-sep"></span>
                <select id="selectModoDatosVista" class="ed-data-select" title="Alternar entre Modo Plantilla y Datos reales de prueba">
                    <option value="template">Modo Plantilla (campos)</option>
                    <option value="real_1">Datos reales: Sofía Ramírez (CBTis 100)</option>
                    <option value="real_2">Datos reales: Diego Morales (COBAEN 04)</option>
                    <option value="extremo">Prueba texto muy largo</option>
                </select>
                <button type="button" class="ed-icon-btn is-active" id="btnToggleGuiasTop" data-studio-action="toggle-guides" title="Mostrar u ocultar cuadrícula y márgenes">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"/><path d="M3 9h18M3 15h18M9 3v18M15 3v18"/>
                    </svg>
                </button>
                <button type="button" class="ed-icon-btn" data-studio-action="preview-sandbox" title="Vista previa limpia">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>
                <button type="button" class="ed-icon-btn" data-studio-action="export-pdf" title="Descargar documento PDF protegido">
                    <svg class="stu-ico" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <polyline points="6 9 6 2 18 2 18 9"/><path d="M6 18H4a2 2 0 0 1-2-2v-5a2 2 0 0 1 2-2h16a2 2 0 0 1 2 2v5a2 2 0 0 1-2 2h-2"/><rect x="6" y="14" width="12" height="8"/>
                    </svg>
                </button>
            </div>
        </header>

        {{-- 2. CINTA SUPERIOR DE 4 PESTAÑAS + ZOOM SIEMPRE VISIBLE --}}
        <nav class="ed-ribbon" aria-label="Herramientas de diseño">
            <div class="ed-ribbon-tabbar">
                <div class="ed-ribbon-tabs" role="tablist">
                    <button type="button" role="tab" aria-selected="true" class="ed-tab-btn is-active" data-ribbon-tab="inicio">Inicio</button>
                    <button type="button" role="tab" aria-selected="false" class="ed-tab-btn" data-ribbon-tab="insertar">Insertar</button>
                    <button type="button" role="tab" aria-selected="false" class="ed-tab-btn" data-ribbon-tab="datos">Datos Automáticos</button>
                    <button type="button" role="tab" aria-selected="false" class="ed-tab-btn" data-ribbon-tab="diseno">Diseño y Segmentación</button>
                </div>
                {{-- Navegador Multi-Página + Controles de Zoom siempre a la vista --}}
                <div class="ed-tabbar-tools">
                    <div class="ed-page-nav" role="group" aria-label="Páginas del documento">
                        <button type="button" class="ed-zoom-btn" data-studio-action="page-prev" title="Página anterior">‹</button>
                        <span id="labelPageNav" class="ed-page-label" title="Página actual / Total de páginas">Pág. 1 / 1</span>
                        <button type="button" class="ed-zoom-btn" data-studio-action="page-next" title="Página siguiente">›</button>
                        <button type="button" class="ed-zoom-fit" data-studio-action="page-add" title="Agregar una nueva página al documento (ideal para Kárdex multi-página)">+ Pág.</button>
                        <button type="button" class="ed-zoom-fit ed-page-del is-hidden" id="btnRemovePage" data-studio-action="page-remove" title="Quitar la página actual">Quitar</button>
                    </div>
                    <span class="ed-vdiv"></span>
                    <div class="ed-zoom-bar" role="group" aria-label="Controles de zoom">
                        <button type="button" class="ed-zoom-btn" data-studio-action="zoom-out" title="Alejar (−)">−</button>
                        <span id="labelZoomPct" class="ed-zoom-label" title="Nivel de zoom actual">100%</span>
                        <button type="button" class="ed-zoom-btn" data-studio-action="zoom-in" title="Acercar (+)">+</button>
                        <button type="button" class="ed-zoom-fit" data-studio-action="zoom-fit" title="Ajustar hoja al espacio visible">Ajustar</button>
                    </div>
                </div>
            </div>

            <div class="ed-ribbon-body">
                {{-- Pestaña 1: Inicio --}}
                <div class="ed-ribbon-panel is-active" data-ribbon-panel="inicio">
                    <select id="ctlFontFamily" class="ed-ctl-select" title="Tipografía">
                        <option value="Montserrat, sans-serif">Montserrat</option>
                        <option value="Inter, sans-serif">Inter</option>
                        <option value="Roboto, sans-serif">Roboto</option>
                        <option value="Lato, sans-serif">Lato</option>
                        <option value="'Open Sans', sans-serif">Open Sans</option>
                        <option value="Poppins, sans-serif">Poppins</option>
                        <option value="Oswald, sans-serif">Oswald</option>
                        <option value="Raleway, sans-serif">Raleway</option>
                        <option value="Cinzel, serif">Cinzel</option>
                        <option value="'Playfair Display', serif">Playfair Display</option>
                        <option value="Merriweather, serif">Merriweather</option>
                        <option value="'Libre Baskerville', serif">Libre Baskerville</option>
                        <option value="Lora, serif">Lora</option>
                        <option value="Georgia, serif">Georgia</option>
                        <option value="'Great Vibes', cursive">Great Vibes</option>
                        <option value="'Dancing Script', cursive">Dancing Script</option>
                        <option value="'JetBrains Mono', monospace">JetBrains Mono</option>
                    </select>
                    <input type="number" id="ctlFontSize" class="ed-ctl-num" min="7" max="72" step="0.5" value="12" title="Tamaño de letra (pt)">
                    <span class="ed-vdiv"></span>
                    <button type="button" class="ed-ctl-btn font-bold" id="ctlBtnBold" data-studio-action="toggle-bold" title="Negrita">N</button>
                    <button type="button" class="ed-ctl-btn italic" id="ctlBtnItalic" data-studio-action="toggle-italic" title="Cursiva">K</button>
                    <button type="button" class="ed-ctl-btn underline" id="ctlBtnUnderline" data-studio-action="toggle-underline" title="Subrayado">S</button>
                    <span class="ed-vdiv"></span>
                    <label class="ed-color-lbl" title="Color de texto">
                        <span>Texto</span>
                        <input type="color" id="ctlTextColor" class="ed-ctl-color" value="#11244D">
                    </label>
                    <label class="ed-color-lbl" title="Color de fondo del bloque">
                        <span>Fondo</span>
                        <input type="color" id="ctlBgColor" class="ed-ctl-color" value="#FFFFFF">
                    </label>
                    <button type="button" class="ed-ctl-btn" data-studio-action="clear-bg" title="Quitar color de fondo">Sin fondo</button>
                    <select id="ctlBorderStyle" class="ed-ctl-select" title="Estilo de borde del bloque">
                        <option value="none">Sin borde</option>
                        <option value="thin">Borde fino</option>
                        <option value="thick">Borde grueso</option>
                        <option value="dashed">Punteado</option>
                    </select>
                    <input type="color" id="ctlBorderColor" class="ed-ctl-color" value="#11244D" title="Color de borde">
                    <span class="ed-vdiv"></span>
                    <button type="button" class="ed-ctl-btn ed-ctl-icon" data-studio-action="align-left" title="Alinear texto a la izquierda">
                        <svg class="stu-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
                    </button>
                    <button type="button" class="ed-ctl-btn ed-ctl-icon" data-studio-action="align-center" title="Centrar texto">
                        <svg class="stu-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
                    </button>
                    <button type="button" class="ed-ctl-btn ed-ctl-icon" data-studio-action="align-right" title="Alinear texto a la derecha">
                        <svg class="stu-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <button type="button" class="ed-ctl-btn ed-ctl-icon" data-studio-action="align-justify" title="Justificar texto">
                        <svg class="stu-ico-sm" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                    </button>
                    <span class="ed-vdiv"></span>
                    <label class="ed-opacity-lbl" title="Opacidad del elemento">
                        <span>Opacidad</span>
                        <input type="range" id="ctlOpacity" min="10" max="100" step="5" value="100">
                    </label>
                    <span class="ed-vdiv"></span>
                    <button type="button" class="ed-ctl-btn" data-studio-action="layer-up" title="Traer al frente">↑ Al frente</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="layer-down" title="Enviar atrás">↓ Atrás</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="duplicate" title="Duplicar elemento (Ctrl+D)">Duplicar</button>
                    <button type="button" class="ed-ctl-btn ed-ctl-danger" data-studio-action="delete" title="Quitar elemento de la hoja">Eliminar</button>
                </div>

                {{-- Pestaña 2: Insertar (agrupada en cápsulas claras como el prototipo original) --}}
                <div class="ed-ribbon-panel" data-ribbon-panel="insertar">
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-text" title="Insertar cuadro de texto editable">Cuadro de texto</button>
                    <div class="ed-insert-group">
                        <span class="ed-insert-grp-lbl">Oficio:</span>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-oficio-num" title="Insertar Número de Oficio / Folio">+ Núm. Oficio</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-oficio-asunto" title="Insertar Asunto del Oficio">+ Asunto</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-oficio-acuse" title="Insertar Acuse A Quien Corresponda">+ Acuse</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-pagination" title="Insertar contador de páginas (Página 1 de N o 1 / N)">+ Paginación</button>
                    </div>
                    <div class="ed-insert-group">
                        <span class="ed-insert-grp-lbl">Libro Digital:</span>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-libro" title="Insertar campo Libro">+ Libro</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-hoja" title="Insertar campo Hoja">+ Hoja</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-registro" title="Insertar número de registro">+ Registro</button>
                        <button type="button" class="ed-ctl-btn" data-studio-action="add-folio" title="Insertar folio oficial">+ Folio</button>
                    </div>
                    <button type="button" class="ed-ctl-btn ed-ctl-primary" data-studio-action="add-datagrid" title="Insertar tabla conectada a datos reales con columnas configurables">+ Tabla de Datos</button>
                    <button type="button" class="ed-ctl-btn ed-ctl-accent" data-studio-action="add-chart" title="Insertar gráfico seleccionable (Barras, Radar, Dona, Progreso)">+ Gráfico</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-table" title="Insertar tabla libre con celdas editables">Tabla libre</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-image" title="Subir e insertar imagen (PNG, JPG, WebP, SVG)">Subir Imagen</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-logo" title="Insertar o actualizar logotipo institucional versionado">Logo Institucional</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-signature" title="Insertar bloque de firma oficial">Bloque de Firma</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-qr" title="Insertar Código QR escaneable con dirección de validación">Código QR</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-qr-url" title="Insertar dirección web de validación del Código QR">+ URL Validación QR</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-line" title="Insertar línea divisoria institucional">Línea</button>
                    <button type="button" class="ed-ctl-btn" data-studio-action="add-button" title="Insertar botón de enlace (para correos y publicaciones)">Botón</button>
                    <input type="file" id="inputUploadImagenStudio" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="is-hidden">
                    <input type="file" id="inputUploadLogoVersionado" accept="image/png,image/jpeg,image/webp,image/gif,image/svg+xml" class="is-hidden">
                </div>

                {{-- Pestaña 3: Datos Automáticos (diseño limpio y legible) --}}
                <div class="ed-ribbon-panel ed-dyn-panel" data-ribbon-panel="datos">
                    <div class="ed-dyn-head-row">
                        <div class="ed-dyn-cats" id="dynCategoriesBar">
                            <button type="button" class="ed-dyn-cat is-active" data-dyn-cat="PARTICIPANTE">1. Participante</button>
                            <button type="button" class="ed-dyn-cat" data-dyn-cat="PLANTEL">2. Plantel EMS</button>
                            <button type="button" class="ed-dyn-cat" data-dyn-cat="CERTAMEN">3. Certamen y Oficio</button>
                            <button type="button" class="ed-dyn-cat" data-dyn-cat="LIBRO_MAESTRO">4. Registro, QR y Páginas</button>
                            <button type="button" class="ed-dyn-cat" data-dyn-cat="INSTITUCION">5. Institución</button>
                            <button type="button" class="ed-dyn-cat" data-dyn-cat="CORREO">6. Correos y Accesos</button>
                        </div>
                        <span class="ed-dyn-hint">Haz clic en un campo para insertarlo en el bloque activo o en la hoja</span>
                    </div>
                    <div class="ed-dyn-chips" id="dynFieldsList" aria-label="Campos automáticos disponibles"></div>
                </div>

                {{-- Pestaña 4: Diseño y Segmentación --}}
                <div class="ed-ribbon-panel" data-ribbon-panel="diseno">
                    <label class="ed-inline-field">
                        <span>Tipo:</span>
                        <select id="selectTipoDocumento" class="ed-ctl-select"></select>
                    </label>
                    <label class="ed-inline-field">
                        <span>Papel:</span>
                        <select id="selectPapelCodigo" class="ed-ctl-select">
                            <option value="CARTA">Carta</option>
                            <option value="OFICIO">Oficio</option>
                            <option value="A4">A4</option>
                            <option value="TABLOIDE">Tabloide</option>
                            <option value="HALF_LETTER">Media Carta</option>
                        </select>
                    </label>
                    <label class="ed-inline-field">
                        <span>Orientación:</span>
                        <select id="selectOrientacion" class="ed-ctl-select">
                            <option value="V">Vertical</option>
                            <option value="H">Horizontal</option>
                        </select>
                    </label>
                    <label class="ed-color-lbl">
                        <span>Hoja</span>
                        <input type="color" id="inputColorFondo" class="ed-ctl-color" value="#FFFFFF">
                    </label>
                    <label class="ed-inline-check">
                        <input type="checkbox" id="checkBordeDecorativo" checked>
                        <span>Marco Oficial</span>
                    </label>
                    <label class="ed-inline-field">
                        <span>Folio:</span>
                        <select id="selectMascaraFolio" class="ed-ctl-select">
                            <option value="STANDARD_HEX">Estándar Oficial</option>
                            <option value="FULL_HEX">Extendido</option>
                            <option value="BASE36">Compacto</option>
                        </select>
                    </label>
                    <label class="ed-inline-field" title="Altura en mm de la banda superior de encabezado (0 = desactivado)">
                        <span>Encab. mm:</span>
                        <input type="number" id="inputHeaderHeightMm" class="ed-ctl-input w-16" min="0" max="80" step="1" value="0">
                    </label>
                    <label class="ed-color-lbl" title="Color de fondo de encabezado">
                        <span>Encab.</span>
                        <input type="color" id="inputHeaderBg" class="ed-ctl-color" value="#11244D">
                    </label>
                    <label class="ed-inline-field" title="Altura en mm de la banda inferior de pie de página (0 = desactivado)">
                        <span>Pie mm:</span>
                        <input type="number" id="inputFooterHeightMm" class="ed-ctl-input w-16" min="0" max="60" step="1" value="0">
                    </label>
                    <label class="ed-color-lbl" title="Color de fondo de pie de página">
                        <span>Pie</span>
                        <input type="color" id="inputFooterBg" class="ed-ctl-color" value="#11244D">
                    </label>
                    <div class="ed-inline-field" title="Fondo gráfico oficial de la hoja">
                        <span>Fondo Hoja:</span>
                        <select id="selectFondoRapidoPlantilla" class="ed-ctl-select">
                            <option value="">Sin fondo</option>
                            <option value="/storage/plantillas_media/oficiales/fondo_marco_tecnm.jpg">Marco Oficial TecNM / ITNN</option>
                            <option value="__CUSTOM__">Personalizado</option>
                        </select>
                        <button type="button" id="btnSubirFondoPlantilla" class="ed-ctl-btn" data-studio-action="upload-background" title="Subir imagen de fondo (PNG, JPG o WEBP)">
                            <x-ui.heroicon name="photo" class="w-3.5 h-3.5" />
                            <span>Subir</span>
                        </button>
                        <select id="selectBackgroundFit" class="ed-ctl-select" title="Ajuste de imagen de fondo">
                            <option value="fill">Estirar</option>
                            <option value="cover">Cubrir</option>
                            <option value="contain">Contener</option>
                        </select>
                        <input type="range" id="inputBackgroundOpacity" class="w-16" min="10" max="100" step="2" value="94" title="Opacidad del fondo">
                        <span id="labelBackgroundOpacity" class="text-[11px] font-bold text-slate-600">94%</span>
                        <button type="button" id="btnQuitarFondoPlantilla" class="ed-ctl-btn" data-studio-action="clear-background" title="Quitar imagen de fondo">
                            <x-ui.heroicon name="trash" class="w-3.5 h-3.5" />
                        </button>
                        <input type="text" id="inputBackgroundImageUrl" class="ed-ctl-input w-32" placeholder="/storage/plantillas_media/..." title="Ruta o URL de imagen de fondo">
                    </div>
                    <label class="ed-inline-field" title="Texto de marca de agua diagonal (opcional)">
                        <span>Marca agua:</span>
                        <input type="text" id="inputWatermarkText" class="ed-ctl-input w-28" placeholder="Opcional">
                    </label>
                </div>
            </div>

            {{-- 3. BARRA CONTEXTUAL INTELIGENTE (aparece según el bloque seleccionado) --}}
            <div id="studioContextualBar" class="ed-contextual-bar is-hidden" aria-label="Opciones del elemento seleccionado"></div>
        </nav>

        {{-- 4. ÁREA DE TRABAJO: DIRECTORIO IZQUIERDO + LIENZO AMPLIO CENTRADO --}}
        <div class="ed-workspace">
            <aside class="ed-layers-sidebar" id="studioLayersPanel" aria-label="Elementos del documento">
                <div class="ed-layers-head">
                    <span class="ed-layers-title">ELEMENTOS DEL DOCUMENTO</span>
                    <span id="layersCountBadge" class="ed-layers-count">0</span>
                </div>
                <div class="ed-layers-search">
                    <input type="search" id="inputBuscarCapaStudio" class="ed-layers-input" placeholder="Filtrar elementos...">
                </div>
                <div class="ed-layers-tabs" id="layersModeTabs">
                    <button type="button" class="ed-layers-tab is-active" data-layers-mode="sections">Por Secciones</button>
                    <button type="button" class="ed-layers-tab" data-layers-mode="layers">Orden de Capas</button>
                </div>
                <div class="ed-layers-list" id="studioLayersList"></div>
            </aside>

            <main class="ed-canvas-stage" id="studioStage" aria-label="Lienzo de edición">
                <div class="ed-canvas-scaler" id="studioCanvasScaler">
                    <div class="ed-paper-sheet show-guides" id="studioSheet">
                        <div class="ed-frame-outer" id="sheetBorderOuter"></div>
                        <div class="ed-frame-inner" id="sheetBorderInner"></div>
                        <div class="ed-safe-margin" id="sheetSafeGuide"></div>
                        <div class="ed-snap-v" id="snapGuideV"></div>
                        <div class="ed-snap-h" id="snapGuideH"></div>
                        <div id="studioCanvasElements"></div>
                    </div>
                </div>
            </main>
        </div>
    </section>

    {{-- =====================================================================
         MODALES HOMOLOGADOS (.ri-modal-shell / .ri-modal-header / .ri-modal-close)
         ===================================================================== --}}

    {{-- Modal 1: Crear Nueva Plantilla (desde cero o basada en plantilla existente) --}}
    <div id="modalNuevaPlantillaBase" class="studio-modal-backdrop is-hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modalNuevaTitle">
        <div class="ri-modal-shell w-full max-w-lg overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="modalNuevaTitle" class="ri-modal-title">Nueva Plantilla Oficial</h3>
                    <p class="ri-modal-subtitle">Comienza desde cero o toma como base una plantilla existente del catálogo</p>
                </div>
                <button type="button" class="ri-modal-close" data-studio-action="close-modal" data-modal-id="modalNuevaPlantillaBase" aria-label="Cerrar">×</button>
            </div>
            <div class="p-5 space-y-3 text-xs">
                <div>
                    <label for="nuevaTplNombre" class="ri-label font-bold block mb-1">Nombre de la Plantilla *</label>
                    <input type="text" id="nuevaTplNombre" class="ri-input w-full" maxlength="160" placeholder="Ej. Kárdex Integral de Resultados 2027">
                </div>
                <div>
                    <label for="nuevaTplTipo" class="ri-label font-bold block mb-1">Tipo de Documento o Correo *</label>
                    <select id="nuevaTplTipo" class="ri-select w-full"></select>
                </div>
                <div>
                    <label for="nuevaTplBase" class="ri-label font-bold block mb-1">Partir de una Plantilla Base (opcional)</label>
                    <select id="nuevaTplBase" class="ri-select w-full">
                        <option value="">Hoja en blanco (desde cero)</option>
                    </select>
                </div>
                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label for="nuevaTplPapel" class="ri-label font-bold block mb-1">Tamaño de Papel</label>
                        <select id="nuevaTplPapel" class="ri-select w-full">
                            <option value="CARTA">Carta</option>
                            <option value="A4">A4</option>
                            <option value="OFICIO">Oficio</option>
                            <option value="TABLOIDE">Tabloide</option>
                        </select>
                    </div>
                    <div>
                        <label for="nuevaTplOrient" class="ri-label font-bold block mb-1">Orientación</label>
                        <select id="nuevaTplOrient" class="ri-select w-full">
                            <option value="V">Vertical</option>
                            <option value="H">Horizontal</option>
                        </select>
                    </div>
                </div>
            </div>
            <div class="ri-modal-footer">
                <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="close-modal" data-modal-id="modalNuevaPlantillaBase">Cancelar</button>
                <button type="button" class="ri-btn ri-btn-primary text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="confirm-create-template">Crear y Abrir Diseñador</button>
            </div>
        </div>
    </div>

    {{-- Modal 2: Configurar Columnas de Data Grid (Mostrar, Ocultar, Agregar, Reordenar, Renombrar, Alinear) --}}
    <div id="modalConfigurarColumnasGrid" class="studio-modal-backdrop is-hidden fixed inset-0 z-50 bg-slate-900/70 backdrop-blur-xs flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-labelledby="modalColsGridTitle">
        <div class="ri-modal-shell w-full max-w-2xl max-h-[88vh] overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="modalColsGridTitle" class="ri-modal-title">Configurar Columnas de la Tabla de Datos</h3>
                    <p class="ri-modal-subtitle">Muestra, oculta, agrega, reordena, renombra o cambia la alineación de cada columna</p>
                </div>
                <button type="button" class="ri-modal-close" data-studio-action="close-modal" data-modal-id="modalConfigurarColumnasGrid" aria-label="Cerrar">×</button>
            </div>
            <div class="p-5 space-y-3 flex-1 overflow-y-auto text-xs">
                <div class="flex items-center justify-between gap-2">
                    <span class="font-bold text-slate-700 dark:text-slate-200">Columnas de la tabla seleccionada</span>
                    <button type="button" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 font-bold cursor-pointer" data-studio-action="dg-add-column">+ Agregar columna disponible</button>
                </div>
                <div id="dgColumnsModalList" class="space-y-2"></div>
            </div>
            <div class="ri-modal-footer">
                <button type="button" class="ri-btn ri-btn-primary text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="close-modal" data-modal-id="modalConfigurarColumnasGrid">Aplicar y Cerrar</button>
            </div>
        </div>
    </div>

    {{-- Modal 3: Vista Previa Limpia Oficial (Pantalla Completa · SPEC-017) --}}
    <div id="modalSandboxPreview" class="studio-modal-backdrop is-hidden fixed inset-0 z-50 bg-slate-900/75 backdrop-blur-xs flex items-center justify-center p-2 sm:p-3" role="dialog" aria-modal="true" aria-labelledby="modalSandboxTitle">
        <div class="ri-modal-shell ed-preview-modal-shell overflow-hidden flex flex-col">
            <div class="ri-modal-header">
                <div>
                    <h3 id="modalSandboxTitle" class="ri-modal-title">Vista Previa del Documento</h3>
                    <p class="ri-modal-subtitle">Previsualización fiel al formato final de impresión y envío oficial</p>
                </div>
                <button type="button" class="ri-modal-close" data-studio-action="close-modal" data-modal-id="modalSandboxPreview" aria-label="Cerrar">×</button>
            </div>
            <div class="p-3 flex-1 overflow-hidden bg-slate-100 dark:bg-slate-900 flex justify-center">
                <iframe id="iframeSandboxV34" class="ed-preview-iframe" sandbox="allow-same-origin" title="Vista Previa Oficial"></iframe>
            </div>
            <div class="ri-modal-footer">
                <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="export-html">Descargar Versión Web</button>
                <button type="button" class="ri-btn ri-btn-primary text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="export-pdf">Descargar PDF Protegido</button>
                <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-studio-action="close-modal" data-modal-id="modalSandboxPreview">Cerrar</button>
            </div>
        </div>
    </div>

    <div id="studioToast" class="studio-toast is-hidden" role="status" aria-live="polite"></div>

    <script type="application/json" id="studioV34BootstrapData">@json($bootstrapStudio)</script>
</div>
