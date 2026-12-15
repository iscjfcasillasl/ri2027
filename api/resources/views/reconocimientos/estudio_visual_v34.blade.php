<!DOCTYPE html>
<html lang="es" class="studio-fullscreen-html">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Estudio Visual de Reconocimientos v3.4 · Reto Iguana ITNN</title>
    <link rel="stylesheet" href="{{ asset('css/estudio-visual-v34.css') }}">
</head>
<body class="studio-fullscreen-body">
    <div id="studioV34App" class="studio-shell" data-studio-version="3.4.0">
        {{-- ================================================================
             BARRA SUPERIOR INSTITUCIONAL (Design-Lock v3.4)
             ================================================================ --}}
        <header class="studio-header">
            <div class="studio-header-left">
                <a href="{{ $volverDashboardUrl }}" class="studio-back-btn" title="Volver a Ajustes -> Plantillas Oficiales">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 12H5"></path>
                        <path d="M12 19l-7-7 7-7"></path>
                    </svg>
                    <span>Ajustes · Plantillas</span>
                </a>
                <div class="studio-brand">
                    <span class="studio-brand-title">Estudio Visual v3.4</span>
                    <span class="studio-brand-sub">Reto Iguana · ITNN / TecNM</span>
                </div>
            </div>

            <div class="studio-header-center">
                <select id="selectPlantillaActiva" class="studio-select" title="Cambiar plantilla activa">
                    <option value="">+ Nueva Plantilla v3.4</option>
                </select>
                <input type="text"
                       id="inputTituloPlantilla"
                       class="studio-title-input"
                       maxlength="180"
                       placeholder="Título oficial de la plantilla..."
                       aria-label="Título de la plantilla">
                <span id="badgeIdPlantilla" class="studio-badge studio-badge-id studio-header-desktop-only">NUEVA</span>
                <span id="badgeCongelada" class="studio-badge studio-badge-frozen is-hidden">CONGELADA (SOLO LECTURA)</span>
            </div>

            <div class="studio-header-right">
                <button type="button" class="studio-btn studio-btn-ghost studio-header-desktop-only" data-studio-action="undo" title="Deshacer (Ctrl+Z)">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M3 7v6h6"></path>
                        <path d="M21 17a9 9 0 0 0-9-9 9 9 0 0 0-6 2.3L3 13"></path>
                    </svg>
                </button>
                <button type="button" class="studio-btn studio-btn-ghost studio-header-desktop-only" data-studio-action="redo" title="Rehacer (Ctrl+Y)">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M21 7v6h-6"></path>
                        <path d="M3 17a9 9 0 0 1 9-9 9 9 0 0 1 6 2.3l3 2.7"></path>
                    </svg>
                </button>
                <button type="button" class="studio-btn studio-btn-teal studio-header-desktop-only" data-studio-action="preview-sandbox" title="Vista Previa Sandbox">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7-10-7-10-7Z"></path>
                        <circle cx="12" cy="12" r="3"></circle>
                    </svg>
                    <span>Vista Previa</span>
                </button>
                <button type="button" id="btnGuardarPlantilla" class="studio-btn studio-btn-gold" data-studio-action="save" title="Guardar plantilla (Ctrl+S)">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M19 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11l5 5v11a2 2 0 0 1-2 2z"></path>
                        <polyline points="17 21 17 13 7 13 7 21"></polyline>
                        <polyline points="7 3 7 8 15 8"></polyline>
                    </svg>
                    <span>Guardar</span>
                </button>
                <button type="button" class="studio-btn studio-btn-ghost" data-studio-action="toggle-inspector" title="Mostrar u ocultar Inspector">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                        <line x1="15" y1="3" x2="15" y2="21"></line>
                    </svg>
                </button>
            </div>
        </header>

        {{-- ================================================================
             RIBBON DE 5 PESTAÑAS (Design-Lock v3.4 + Iconos SVG 16x16/18x18)
             ================================================================ --}}
        <nav class="studio-ribbon" aria-label="Herramientas del Estudio Visual v3.4">
            <div class="studio-ribbon-tabs" role="tablist">
                <button type="button" role="tab" aria-selected="true" class="studio-tab-btn is-active" data-ribbon-tab="inicio">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M4 7V4h16v3"></path>
                        <path d="M9 20h6"></path>
                        <path d="M12 4v16"></path>
                    </svg>
                    <span>1. Inicio</span>
                </button>
                <button type="button" role="tab" aria-selected="false" class="studio-tab-btn" data-ribbon-tab="insertar">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                        <path d="M12 8v8"></path>
                        <path d="M8 12h8"></path>
                    </svg>
                    <span>2. Insertar</span>
                </button>
                <button type="button" role="tab" aria-selected="false" class="studio-tab-btn" data-ribbon-tab="campos">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <ellipse cx="12" cy="5" rx="9" ry="3"></ellipse>
                        <path d="M3 5v14a9 3 0 0 0 18 0V5"></path>
                        <path d="M3 12a9 3 0 0 0 18 0"></path>
                    </svg>
                    <span>3. Campos Dinámicos</span>
                </button>
                <button type="button" role="tab" aria-selected="false" class="studio-tab-btn" data-ribbon-tab="seguridad">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                        <path d="M9 12l2 2 4-4"></path>
                    </svg>
                    <span>4. Diseño y Seguridad</span>
                </button>
                <button type="button" role="tab" aria-selected="false" class="studio-tab-btn" data-ribbon-tab="preflight">
                    <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M9 11l3 3L22 4"></path>
                        <path d="M21 12v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h11"></path>
                    </svg>
                    <span>5. Vista y Pre-Flight</span>
                </button>
            </div>

            <div class="studio-ribbon-panels">
                {{-- PANEL 1: INICIO --}}
                <div class="studio-ribbon-panel is-active" data-ribbon-panel="inicio">
                    <div class="ribbon-group">
                        <span class="ribbon-label">Acciones</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="duplicate" title="Duplicar elemento seleccionado (Ctrl+D)">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="9" y="9" width="13" height="13" rx="2"></rect>
                                <path d="M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1"></path>
                            </svg>
                            <span>Duplicar</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="toggle-lock" title="Bloquear o desbloquear elemento">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span>Candado</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-danger" data-studio-action="delete" title="Eliminar elemento seleccionado (Delete)">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <polyline points="3 6 5 6 21 6"></polyline>
                                <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"></path>
                                <path d="M10 11v6"></path>
                                <path d="M14 11v6"></path>
                            </svg>
                            <span>Eliminar</span>
                        </button>
                    </div>

                    <div class="ribbon-group">
                        <span class="ribbon-label">Estilo Global (17 Fuentes)</span>
                        <select id="globalFontFamily" class="studio-select" title="Tipografía global del documento">
                            <optgroup label="Institucional Sans (8)">
                                <option value="Montserrat, sans-serif">Montserrat</option>
                                <option value="Inter, sans-serif">Inter</option>
                                <option value="Roboto, sans-serif">Roboto</option>
                                <option value="Lato, sans-serif">Lato</option>
                                <option value="'Open Sans', sans-serif">Open Sans</option>
                                <option value="Poppins, sans-serif">Poppins</option>
                                <option value="Oswald, sans-serif">Oswald</option>
                                <option value="Raleway, sans-serif">Raleway</option>
                            </optgroup>
                            <optgroup label="Clásica / Diplomas Serif (6)">
                                <option value="Cinzel, serif">Cinzel</option>
                                <option value="'Playfair Display', serif">Playfair Display</option>
                                <option value="Merriweather, serif">Merriweather</option>
                                <option value="'Libre Baskerville', serif">Libre Baskerville</option>
                                <option value="Lora, serif">Lora</option>
                                <option value="Georgia, serif">Georgia</option>
                            </optgroup>
                            <optgroup label="Caligráfica / Firma (2)">
                                <option value="'Great Vibes', cursive">Great Vibes</option>
                                <option value="'Dancing Script', cursive">Dancing Script</option>
                            </optgroup>
                            <optgroup label="Monoespaciada (1)">
                                <option value="'JetBrains Mono', monospace">JetBrains Mono</option>
                            </optgroup>
                        </select>
                        <input type="number" id="globalFontSizePt" class="studio-input studio-input-xs" min="7" max="36" step="0.5" value="11" title="Tamaño base global (pt)">
                        <input type="color" id="globalTextColor" class="studio-color" value="#12274A" title="Color global de texto">
                    </div>

                    <div class="ribbon-group">
                        <span class="ribbon-label">Capas</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="layer-up" title="Traer al frente">Subir</button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="layer-down" title="Enviar atrás">Bajar</button>
                    </div>
                </div>

                {{-- PANEL 2: INSERTAR --}}
                <div class="studio-ribbon-panel" data-ribbon-panel="insertar">
                    <div class="ribbon-group">
                        <span class="ribbon-label">Bloques</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-text" title="Insertar cuadro de texto enriquecido">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M4 7V4h16v3"></path>
                                <path d="M12 4v16"></path>
                                <path d="M9 20h6"></path>
                            </svg>
                            <span>Texto</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-table" title="Insertar Tabla / Grid configurable (1-12x1-8)">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="18" height="18" rx="2"></rect>
                                <line x1="3" y1="9" x2="21" y2="9"></line>
                                <line x1="3" y1="15" x2="21" y2="15"></line>
                                <line x1="9" y1="3" x2="9" y2="21"></line>
                                <line x1="15" y1="3" x2="15" y2="21"></line>
                            </svg>
                            <span>Tabla / Grid</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-table-clean" title="Insertar Tabla sin bordes (border_mode: none)">
                            <span>Grid Sin Bordes</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-qr" title="Insertar Código QR Oficial Nivel H (>= 22mm)">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="3" width="7" height="7"></rect>
                                <rect x="14" y="3" width="7" height="7"></rect>
                                <rect x="3" y="14" width="7" height="7"></rect>
                                <path d="M14 14h3v3h-3z"></path>
                                <path d="M18 18h3v3h-3z"></path>
                            </svg>
                            <span>Código QR</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-signature" title="Insertar bloque de firma del Director ITNN vigente">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"></path>
                            </svg>
                            <span>Firma Oficial</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="add-shape" title="Insertar pleca o separador dorado institucional">
                            <span>Pleca Dorada</span>
                        </button>
                    </div>
                </div>

                {{-- PANEL 3: CAMPOS DINÁMICOS (5 CATEGORÍAS INDIVIDUALES) --}}
                <div class="studio-ribbon-panel" data-ribbon-panel="campos">
                    <div class="dyn-cat-pills" id="dynCategoriesBar">
                        <span class="ribbon-label">Categoría:</span>
                        <button type="button" class="dyn-cat-btn is-active" data-dyn-cat="PARTICIPANTE">1. Participante</button>
                        <button type="button" class="dyn-cat-btn" data-dyn-cat="PLANTEL_EMS">2. Plantel EMS</button>
                        <button type="button" class="dyn-cat-btn" data-dyn-cat="CERTAMEN_PREMIO">3. Certamen y Premio</button>
                        <button type="button" class="dyn-cat-btn" data-dyn-cat="LIBRO_MAESTRO">4. Libro Maestro</button>
                        <button type="button" class="dyn-cat-btn" data-dyn-cat="INSTITUCION">5. Institución</button>
                    </div>
                    <div class="dyn-fields-list" id="dynFieldsList" aria-label="Campos dinámicos individuales"></div>
                </div>

                {{-- PANEL 4: DISEÑO Y SEGURIDAD DRM --}}
                <div class="studio-ribbon-panel" data-ribbon-panel="seguridad">
                    <div class="ribbon-group">
                        <span class="ribbon-label">Hoja</span>
                        <select id="selectTipoDocumento" class="studio-select" title="Tipo de documento oficial"></select>
                        <select id="selectPapelCodigo" class="studio-select" title="Tamaño de papel">
                            <option value="CARTA">Carta</option>
                            <option value="OFICIO">Oficio</option>
                            <option value="A4">A4</option>
                            <option value="TABLOIDE">Tabloide</option>
                        </select>
                        <select id="selectOrientacion" class="studio-select" title="Orientación">
                            <option value="H">Horizontal</option>
                            <option value="V">Vertical</option>
                        </select>
                        <input type="color" id="inputColorFondo" class="studio-color" value="#FFFFFF" title="Color de fondo de la hoja">
                        <label class="studio-btn studio-btn-sm">
                            <input type="checkbox" id="checkBordeDecorativo" checked>
                            <span>Marco Oficial</span>
                        </label>
                    </div>

                    <div class="ribbon-group">
                        <span class="ribbon-label">Versionado & DRM</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="clone" title="Clonar plantilla con nuevo id_plantilla y nueva clave DRM">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="8" y="8" width="12" height="12" rx="2"></rect>
                                <path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"></path>
                            </svg>
                            <span>Clonar</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-navy" data-studio-action="publish-freeze" title="Publicar versión inmutable congelada (HTTP 423 ante ediciones)">
                            <svg class="studio-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <rect x="3" y="11" width="18" height="11" rx="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                            <span>Publicar Congelada</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-teal" data-studio-action="open-assign" title="Asignar versión congelada a Convocatoria y Eje">
                            <span>Asignar a Convocatoria</span>
                        </button>
                    </div>
                </div>

                {{-- PANEL 5: VISTA, PRE-FLIGHT Y EXPORTACIÓN DRM --}}
                <div class="studio-ribbon-panel" data-ribbon-panel="preflight">
                    <div class="ribbon-group">
                        <span class="ribbon-label">Zoom</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="zoom-out" title="Alejar">-</button>
                        <span id="labelZoomPct" class="studio-badge">85%</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="zoom-in" title="Acercar">+</button>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="zoom-fit" title="Ajustar al ancho de pantalla">Auto-Fit</button>
                        <label class="studio-btn studio-btn-sm">
                            <input type="checkbox" id="checkGuiasMargen" checked>
                            <span>Márgenes 12mm</span>
                        </label>
                    </div>

                    <div class="ribbon-group">
                        <span class="ribbon-label">Pre-Flight</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="run-preflight" title="Auditar márgenes 12mm, QR >= 22mm y solapamientos">
                            <span>Auditar Pre-Flight</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-teal" data-studio-action="optimize-all" title="Optimizar todo en un solo paso reversible (Ctrl+Z)">
                            <span>Optimizar Todo</span>
                        </button>
                    </div>

                    <div class="ribbon-group">
                        <span class="ribbon-label">Exportación Protegida</span>
                        <button type="button" class="studio-btn studio-btn-sm" data-studio-action="preview-sandbox" title="Vista Previa Sandbox en servidor">
                            <span>Sandbox</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-navy" data-studio-action="export-pdf" title="Descargar PDF Protegido DRM (Imprimir permitido, copia bloqueada)">
                            <span>Exportar PDF DRM</span>
                        </button>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-gold" data-studio-action="export-html" title="Descargar HTML Protegido Offline (SHA-256 puro JS)">
                            <span>Exportar HTML Offline</span>
                        </button>
                        <a href="{{ $portalQrUrl }}" target="_blank" rel="noopener" class="studio-btn studio-btn-sm" title="Abrir Portal Público de Verificación QR">
                            <span>Portal QR</span>
                        </a>
                    </div>
                </div>
            </div>
        </nav>

        {{-- ================================================================
             ÁREA DE TRABAJO: MESA MILIMÉTRICA + INSPECTOR CONTEXTUAL
             ================================================================ --}}
        <main class="studio-workspace">
            <section class="studio-stage-wrap" aria-label="Lienzo milimétrico del documento">
                <div class="studio-ruler-top">
                    <span id="rulerDimensions">279.4 mm × 215.9 mm · Carta Horizontal</span>
                    <span id="rulerSafeMargins">Zona segura: 12.0 mm · Resolución objetivo: 300 DPI</span>
                </div>
                <div class="studio-stage" id="studioStage">
                    <div class="studio-canvas-scaler" id="studioCanvasScaler">
                        <div class="studio-sheet" id="studioSheet" role="region" aria-label="Hoja de diseño">
                            <div class="studio-sheet-border-outer" id="sheetBorderOuter"></div>
                            <div class="studio-sheet-border-inner" id="sheetBorderInner"></div>
                            <div class="studio-safe-margin-guide" id="sheetSafeGuide"></div>
                            <div id="studioCanvasElements"></div>
                        </div>
                    </div>
                </div>
            </section>

            {{-- INSPECTOR DERECHO / DRAWER RESPONSIVO --}}
            <aside class="studio-inspector" id="studioInspector" aria-label="Inspector de propiedades">
                <div class="studio-inspector-header">
                    <h2>Inspector Contextual</h2>
                    <button type="button" class="studio-btn studio-btn-sm" data-studio-action="close-inspector" title="Cerrar inspector">×</button>
                </div>

                <div class="studio-inspector-body">
                    {{-- Propiedades de Geometría --}}
                    <div class="inspector-card" id="cardGeometry">
                        <h3>Geometría (mm)</h3>
                        <div class="inspector-grid-2">
                            <div class="inspector-field">
                                <label for="propX">X (mm)</label>
                                <input type="number" id="propX" class="studio-input" step="0.5">
                            </div>
                            <div class="inspector-field">
                                <label for="propY">Y (mm)</label>
                                <input type="number" id="propY" class="studio-input" step="0.5">
                            </div>
                            <div class="inspector-field">
                                <label for="propW">Ancho (mm)</label>
                                <input type="number" id="propW" class="studio-input" step="0.5" min="5">
                            </div>
                            <div class="inspector-field">
                                <label for="propH">Alto (mm)</label>
                                <input type="number" id="propH" class="studio-input" step="0.5" min="5">
                            </div>
                        </div>
                        <div class="inspector-field">
                            <label for="propAlign">Alineación</label>
                            <select id="propAlign" class="studio-select">
                                <option value="left">Izquierda</option>
                                <option value="center">Centrado</option>
                                <option value="right">Derecha</option>
                                <option value="justify">Justificado</option>
                            </select>
                        </div>
                    </div>

                    {{-- Propiedades de Contenido de Texto y Tokens --}}
                    <div class="inspector-card" id="cardTextContent">
                        <h3>Contenido del Bloque</h3>
                        <textarea id="propTextRaw" class="inspector-textarea" placeholder="Escribe texto o inserta campos dinámicos desde la pestaña 3..."></textarea>
                        <label>
                            <input type="checkbox" id="propShrinkToFit">
                            <span>Ajuste automático de texto (shrink_to_fit)</span>
                        </label>
                    </div>

                    {{-- Formato Individual por Token Dinámico (span.dyn-token) --}}
                    <div class="inspector-card" id="cardTokenFormat">
                        <h3>Formato Individual del Campo Dinámico</h3>
                        <div id="tokenFormatTarget" class="ribbon-label">Selecciona un token en el lienzo o elige uno abajo</div>
                        <select id="selectTokenInBlock" class="studio-select"></select>
                        <div class="inspector-grid-2">
                            <div class="inspector-field">
                                <label for="tokenFontFamily">Tipografía</label>
                                <select id="tokenFontFamily" class="studio-select">
                                    <option value="">(Heredar Global)</option>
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
                            </div>
                            <div class="inspector-field">
                                <label for="tokenFontSize">Tamaño (pt)</label>
                                <input type="number" id="tokenFontSize" class="studio-input" min="6" max="48" step="0.5" placeholder="Global">
                            </div>
                            <div class="inspector-field">
                                <label for="tokenColor">Color texto</label>
                                <input type="color" id="tokenColor" class="studio-color" value="#12274A">
                            </div>
                            <div class="inspector-field">
                                <label for="tokenBgColor">Fondo (opcional)</label>
                                <input type="color" id="tokenBgColor" class="studio-color" value="#FFFFFF">
                            </div>
                        </div>
                        <div class="inspector-grid-2">
                            <label><input type="checkbox" id="tokenBold"> Negrita</label>
                            <label><input type="checkbox" id="tokenItalic"> Cursiva</label>
                            <label><input type="checkbox" id="tokenUnderline"> Subrayado</label>
                            <label><input type="checkbox" id="tokenUppercase"> MAYÚSCULAS</label>
                        </div>
                        <button type="button" class="studio-btn studio-btn-sm studio-btn-teal" data-studio-action="apply-token-style">
                            Aplicar formato al token
                        </button>
                    </div>

                    {{-- Propiedades de Tabla / Grid (`table_block`) --}}
                    <div class="inspector-card is-hidden" id="cardTableProps">
                        <h3>Tabla / Grid Configurable</h3>
                        <div class="inspector-grid-2">
                            <div class="inspector-field">
                                <label for="tblRows">Filas (1–12)</label>
                                <input type="number" id="tblRows" class="studio-input" min="1" max="12" value="2">
                            </div>
                            <div class="inspector-field">
                                <label for="tblCols">Columnas (1–8)</label>
                                <input type="number" id="tblCols" class="studio-input" min="1" max="8" value="3">
                            </div>
                            <div class="inspector-field">
                                <label for="tblBorderMode">Modo de borde</label>
                                <select id="tblBorderMode" class="studio-select">
                                    <option value="none">Sin bordes (none)</option>
                                    <option value="all">Todos (all)</option>
                                    <option value="outer">Solo exterior (outer)</option>
                                    <option value="inner">Solo interior (inner)</option>
                                    <option value="horizontal">Solo horizontales</option>
                                </select>
                            </div>
                            <div class="inspector-field">
                                <label for="tblBorderStyle">Tipo de línea</label>
                                <select id="tblBorderStyle" class="studio-select">
                                    <option value="solid">Sólida (solid)</option>
                                    <option value="dashed">Guiones (dashed)</option>
                                    <option value="dotted">Punteada (dotted)</option>
                                    <option value="double">Doble (double)</option>
                                    <option value="none">Ninguna (none)</option>
                                </select>
                            </div>
                            <div class="inspector-field">
                                <label for="tblBorderWidth">Grosor (0.0–3.0 mm)</label>
                                <input type="number" id="tblBorderWidth" class="studio-input" min="0" max="3" step="0.1" value="0.35">
                            </div>
                            <div class="inspector-field">
                                <label for="tblCellPadding">Padding celda (mm)</label>
                                <input type="number" id="tblCellPadding" class="studio-input" min="0" max="10" step="0.5" value="2">
                            </div>
                            <div class="inspector-field">
                                <label for="tblColorOuter">Color exterior</label>
                                <input type="color" id="tblColorOuter" class="studio-color" value="#12274A">
                            </div>
                            <div class="inspector-field">
                                <label for="tblColorInner">Color interior</label>
                                <input type="color" id="tblColorInner" class="studio-color" value="#94A3B8">
                            </div>
                        </div>

                        <div class="inspector-field">
                            <label for="tblCellType">Celda activa — Tipo polimórfico</label>
                            <select id="tblCellType" class="studio-select">
                                <option value="rich_text">Texto enriquecido / Campos (rich_text)</option>
                                <option value="logo">Logotipo institucional BD (logo)</option>
                                <option value="qr">Código QR Nivel H (qr)</option>
                            </select>
                        </div>
                        <div class="inspector-field">
                            <label for="tblCellContent">Contenido de celda activa</label>
                            <textarea id="tblCellContent" class="inspector-textarea" placeholder="Texto o @{{campo}} para celda rich_text, o etiqueta de logo..."></textarea>
                        </div>
                    </div>

                    {{-- Resultados Pre-Flight --}}
                    <div class="inspector-card" id="cardPreflight">
                        <h3>Auditoría Pre-Flight</h3>
                        <ul class="preflight-list" id="preflightList">
                            <li class="preflight-item is-ok">Listo para auditar márgenes 12mm, QR >= 22mm y solapamientos.</li>
                        </ul>
                    </div>
                </div>
            </aside>
        </main>

        {{-- BARRA INFERIOR MÓVIL (< 768px) --}}
        <div class="studio-mobile-bar" role="toolbar" aria-label="Acciones rápidas móviles">
            <button type="button" class="studio-btn studio-btn-ghost studio-btn-sm" data-studio-action="add-text">+ Texto</button>
            <button type="button" class="studio-btn studio-btn-ghost studio-btn-sm" data-studio-action="add-table">+ Tabla</button>
            <button type="button" class="studio-btn studio-btn-teal studio-btn-sm" data-studio-action="toggle-inspector">Inspector</button>
            <button type="button" class="studio-btn studio-btn-gold studio-btn-sm" data-studio-action="save">Guardar</button>
        </div>

        {{-- BARRA DE ESTADO Y TELEMETRÍA EN VIVO (>= 1440px) --}}
        <footer class="studio-statusbar">
            <span id="statusMessage">Estudio Visual v3.4 listo · Seguridad DRM activa</span>
            <div class="studio-telemetry-pc" id="telemetryPc">
                <span id="telElementId">ID: —</span>
                <span id="telElementRect">Rect: —</span>
                <span id="telCursorMm">Cursor: 0.0, 0.0 mm</span>
            </div>
        </footer>
    </div>

    {{-- MODAL VISTA PREVIA SANDBOX --}}
    <div id="modalSandboxPreview" class="studio-modal-backdrop is-hidden" role="dialog" aria-modal="true" aria-labelledby="modalSandboxTitle">
        <div class="studio-modal">
            <div class="studio-modal-header">
                <h3 id="modalSandboxTitle">Vista Previa Sandbox Oficial (Motor Servidor v3.4)</h3>
                <button type="button" class="studio-btn studio-btn-ghost studio-btn-sm" data-studio-action="close-modal" data-modal-id="modalSandboxPreview">Cerrar ×</button>
            </div>
            <div class="studio-modal-body">
                <iframe id="iframeSandboxV34" class="studio-preview-iframe" sandbox="allow-same-origin" title="Vista Previa Sandbox"></iframe>
            </div>
            <div class="studio-modal-footer">
                <button type="button" class="studio-btn studio-btn-navy" data-studio-action="export-pdf">Exportar PDF Protegido</button>
                <button type="button" class="studio-btn studio-btn-gold" data-studio-action="export-html">Exportar HTML Offline</button>
                <button type="button" class="studio-btn" data-studio-action="close-modal" data-modal-id="modalSandboxPreview">Cerrar</button>
            </div>
        </div>
    </div>

    {{-- MODAL ASIGNAR A CONVOCATORIA --}}
    <div id="modalAsignarConvocatoria" class="studio-modal-backdrop is-hidden" role="dialog" aria-modal="true" aria-labelledby="modalAsignarTitle">
        <div class="studio-modal studio-modal-sm">
            <div class="studio-modal-header">
                <h3 id="modalAsignarTitle">Asignar Versión Congelada a Convocatoria</h3>
                <button type="button" class="studio-btn studio-btn-ghost studio-btn-sm" data-studio-action="close-modal" data-modal-id="modalAsignarConvocatoria">Cerrar ×</button>
            </div>
            <div class="studio-modal-body">
                <div class="inspector-field">
                    <label for="assignConvocatoria">Convocatoria Oficial</label>
                    <select id="assignConvocatoria" class="studio-select"></select>
                </div>
                <div class="inspector-field">
                    <label for="assignTipoDoc">Tipo de Documento</label>
                    <select id="assignTipoDoc" class="studio-select"></select>
                </div>
                <div class="inspector-field">
                    <label for="assignEje">Eje Temático (opcional, vacío = todos)</label>
                    <select id="assignEje" class="studio-select">
                        <option value="">Todos los ejes</option>
                    </select>
                </div>
                <div class="inspector-field">
                    <label for="assignVersionId">Versión Congelada</label>
                    <select id="assignVersionId" class="studio-select"></select>
                </div>
            </div>
            <div class="studio-modal-footer">
                <button type="button" class="studio-btn" data-studio-action="close-modal" data-modal-id="modalAsignarConvocatoria">Cancelar</button>
                <button type="button" class="studio-btn studio-btn-teal" data-studio-action="confirm-assign">Asignar Oficialmente</button>
            </div>
        </div>
    </div>

    <div id="studioToast" class="studio-toast is-hidden" role="status" aria-live="polite"></div>

    <script type="application/json" id="studioV34BootstrapData">@json($bootstrap)</script>
    <script type="module" src="{{ asset('js/modulos/estudio-visual-v34.js') }}"></script>
</body>
</html>
