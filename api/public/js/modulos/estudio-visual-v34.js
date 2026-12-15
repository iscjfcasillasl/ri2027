/**
 * Estudio Visual de Plantillas Documentales v3.4 — Reto Iguana ITNN
 * Motor modular ES6 100% CSP-safe (delegación de eventos, cero inline JS, cero innerHTML con datos de usuario).
 */

'use strict';

const MM_TO_PX = 3.7795275591;

const PAPER_MM = {
    CARTA: [215.9, 279.4],
    OFICIO: [215.9, 340.0],
    A4: [210.0, 297.0],
    TABLOIDE: [279.4, 431.8],
    HALF_LETTER: [139.7, 215.9],
    LEGAL: [215.9, 355.6],
};

const SAMPLE_TOKEN_VALUES = {
    '{{destinatario.nombre_completo}}': 'MARÍA FERNANDA LÓPEZ CASTELLANOS',
    '{{destinatario.curp}}': 'LOCM090415MNTLS01',
    '{{destinatario.rol}}': 'Estudiante Sustentante',
    '{{destinatario.correo}}': 'fernanda.lopez@ems.edu.mx',
    '{{destinatario.grado_academico}}': 'Bachillerato Tecnológico',
    '{{plantel.nombre_oficial}}': 'CBTA No. 107 San Pedro Lagunillas',
    '{{plantel.cct}}': '18DTA0107K',
    '{{plantel.subsistema}}': 'DGETAyCM',
    '{{plantel.municipio}}': 'San Pedro Lagunillas',
    '{{plantel.entidad_federativa}}': 'Nayarit',
    '{{convocatoria.nombre}}': 'Olimpiada del Conocimiento Reto Iguana 2027',
    '{{convocatoria.anio}}': '2027',
    '{{eje.nombre}}': 'Matemáticas y Razonamiento Lógico',
    '{{eje.categoria}}': 'Ciencias Exactas',
    '{{premio.lugar_texto}}': '1.º Lugar Estatal',
    '{{premio.descripcion}}': 'Medalla de Oro y Pase Directo al ITNN',
    '{{registro.libro}}': '01',
    '{{registro.hoja}}': '001',
    '{{registro.numero_registro}}': '01',
    '{{registro.folio_principal}}': 'ITNN-2027-PART-L01H001R01',
    '{{registro.folio_hex_completo}}': 'A9F2C1B7D48811EF',
    '{{registro.codigo_corto_qr}}': 'QR27A9F2',
    '{{registro.sha256_corto}}': '4E07408562BE',
    '{{registro.fecha_emision}}': '07/12/2026',
    '{{institucion.nombre_oficial}}': 'Instituto Tecnológico del Norte de Nayarit',
    '{{institucion.leyenda_anual}}': 'Edición Oficial Reto Iguana ITNN',
    '{{institucion.lugar_expedicion}}': 'Ruiz, Nayarit',
    '{{documento.numero_oficio}}': 'ITNN-DIR-042/2027',
    '{{documento.asunto}}': 'Reconocimiento Oficial de Mérito Académico',
};

let globalEventsBound = false;

const DEFAULT_FALLBACK_FIELDS = [
    // 1. Participante
    { categoria_codigo: 'PARTICIPANTE', placeholder_token: '{{destinatario.nombre_completo}}', etiqueta: 'Nombre Completo' },
    { categoria_codigo: 'PARTICIPANTE', placeholder_token: '{{destinatario.curp}}', etiqueta: 'CURP' },
    { categoria_codigo: 'PARTICIPANTE', placeholder_token: '{{destinatario.rol}}', etiqueta: 'Rol / Perfil' },
    { categoria_codigo: 'PARTICIPANTE', placeholder_token: '{{destinatario.correo}}', etiqueta: 'Correo Electrónico' },
    { categoria_codigo: 'PARTICIPANTE', placeholder_token: '{{destinatario.grado_academico}}', etiqueta: 'Grado Académico' },
    // 2. Plantel EMS
    { categoria_codigo: 'PLANTEL_EMS', placeholder_token: '{{plantel.nombre_oficial}}', etiqueta: 'Nombre del Plantel' },
    { categoria_codigo: 'PLANTEL_EMS', placeholder_token: '{{plantel.cct}}', etiqueta: 'Clave CCT' },
    { categoria_codigo: 'PLANTEL_EMS', placeholder_token: '{{plantel.subsistema}}', etiqueta: 'Subsistema EMS' },
    { categoria_codigo: 'PLANTEL_EMS', placeholder_token: '{{plantel.municipio}}', etiqueta: 'Municipio' },
    { categoria_codigo: 'PLANTEL_EMS', placeholder_token: '{{plantel.entidad_federativa}}', etiqueta: 'Entidad Federativa' },
    // 3. Certamen y Premio
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{convocatoria.nombre}}', etiqueta: 'Convocatoria' },
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{convocatoria.anio}}', etiqueta: 'Año Certamen' },
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{eje.nombre}}', etiqueta: 'Eje de Conocimiento' },
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{eje.categoria}}', etiqueta: 'Categoría Eje' },
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{premio.lugar_texto}}', etiqueta: 'Lugar Obtenido' },
    { categoria_codigo: 'CERTAMEN_PREMIO', placeholder_token: '{{premio.descripcion}}', etiqueta: 'Descripción del Premio' },
    // 4. Libro Maestro
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.libro}}', etiqueta: 'Libro Maestro' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.hoja}}', etiqueta: 'Número de Hoja' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.numero_registro}}', etiqueta: 'Número de Registro' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.folio_principal}}', etiqueta: 'Folio Principal' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.folio_hex_completo}}', etiqueta: 'Folio Hex Completo' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.codigo_corto_qr}}', etiqueta: 'Código Corto QR' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.sha256_corto}}', etiqueta: 'Sello SHA-256 Corto' },
    { categoria_codigo: 'LIBRO_MAESTRO', placeholder_token: '{{registro.fecha_emision}}', etiqueta: 'Fecha de Emisión' },
    // 5. Institución
    { categoria_codigo: 'INSTITUCION', placeholder_token: '{{institucion.nombre_oficial}}', etiqueta: 'Institución Oficial' },
    { categoria_codigo: 'INSTITUCION', placeholder_token: '{{institucion.leyenda_anual}}', etiqueta: 'Leyenda Anual' },
    { categoria_codigo: 'INSTITUCION', placeholder_token: '{{institucion.lugar_expedicion}}', etiqueta: 'Lugar de Expedición' },
    { categoria_codigo: 'INSTITUCION', placeholder_token: '{{documento.numero_oficio}}', etiqueta: 'Número de Oficio' },
    { categoria_codigo: 'INSTITUCION', placeholder_token: '{{documento.asunto}}', etiqueta: 'Asunto' },
];

const state = {
    bootstrap: null,
    plantillas: [],
    current: null,
    versiones: [],
    elements: [],
    globalStyle: {
        font_family: 'Montserrat, sans-serif',
        font_size_pt: 11,
        color: '#1B396A',
    },
    selectedId: null,
    activeCell: { row: 0, col: 0 },
    selectedTokenKey: null,
    activeDynCategory: 'PARTICIPANTE',
    previewSampleMode: false,
    zoom: 0.78,
    undoStack: [],
    redoStack: [],
    drag: null,
};

function qs(id) {
    return document.getElementById(id);
}

function getCsrfToken() {
    const meta = document.querySelector('meta[name="csrf-token"]');
    return meta ? meta.getAttribute('content') || '' : '';
}

function deepClone(obj) {
    return JSON.parse(JSON.stringify(obj));
}

function uid(prefix) {
    return `${prefix}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`;
}

function escapeHtml(text) {
    return String(text ?? '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

function showToast(msg) {
    const el = qs('studioToast');
    const status = qs('statusMessage');
    if (status) {
        status.textContent = msg;
    }
    if (!el) return;
    el.textContent = msg;
    el.classList.remove('is-hidden');
    clearTimeout(showToast._timer);
    showToast._timer = setTimeout(() => {
        el.classList.add('is-hidden');
    }, 3500);
}

function pushUndoSnapshot() {
    state.undoStack.push(deepClone({
        elements: state.elements,
        globalStyle: state.globalStyle,
    }));
    if (state.undoStack.length > 50) {
        state.undoStack.shift();
    }
    state.redoStack = [];
}

function undo() {
    if (state.undoStack.length === 0) {
        showToast('No hay más acciones para deshacer.');
        return;
    }
    state.redoStack.push(deepClone({ elements: state.elements, globalStyle: state.globalStyle }));
    const prev = state.undoStack.pop();
    state.elements = prev.elements;
    state.globalStyle = prev.globalStyle;
    renderCanvas();
    syncInspector();
    showToast('Acción deshecha (Ctrl+Z).');
}

function redo() {
    if (state.redoStack.length === 0) {
        showToast('No hay más acciones para rehacer.');
        return;
    }
    state.undoStack.push(deepClone({ elements: state.elements, globalStyle: state.globalStyle }));
    const next = state.redoStack.pop();
    state.elements = next.elements;
    state.globalStyle = next.globalStyle;
    renderCanvas();
    syncInspector();
    showToast('Acción rehecha (Ctrl+Y).');
}

function getSheetDimensionsMm() {
    const papel = (qs('selectPapelCodigo')?.value || 'CARTA').toUpperCase();
    const orient = (qs('selectOrientacion')?.value || 'H').toUpperCase();
    const base = PAPER_MM[papel] || PAPER_MM.CARTA;
    return orient === 'H'
        ? { w: base[1], h: base[0], label: `${base[1]} mm × ${base[0]} mm · ${papel} Horizontal` }
        : { w: base[0], h: base[1], label: `${base[0]} mm × ${base[1]} mm · ${papel} Vertical` };
}

function buildDefaultElements() {
    const director = state.bootstrap?.director_vigente || {};
    return [
        {
            id: uid('txt'),
            type: 'text_block',
            x_mm: 20,
            y_mm: 18,
            w_mm: 239,
            h_mm: 14,
            z_index: 5,
            align: 'center',
            text: '{{institucion.nombre_oficial}}',
            token_styles: {
                '{{institucion.nombre_completo}}': {},
                '{{institucion.nombre_oficial}}': { font_size_pt: 13, bold: true, color: '#0F766E', uppercase: true },
            },
            shrink_to_fit: true,
            locked: false,
        },
        {
            id: uid('txt'),
            type: 'text_block',
            x_mm: 20,
            y_mm: 38,
            w_mm: 239,
            h_mm: 18,
            z_index: 6,
            align: 'center',
            text: 'RECONOCIMIENTO OFICIAL · {{convocatoria.nombre}}',
            token_styles: {
                '{{convocatoria.nombre}}': { font_family: 'Cinzel, serif', font_size_pt: 16, bold: true, color: '#1B396A' },
            },
            shrink_to_fit: true,
            locked: false,
        },
        {
            id: uid('txt'),
            type: 'text_block',
            x_mm: 24,
            y_mm: 66,
            w_mm: 231,
            h_mm: 22,
            z_index: 7,
            align: 'center',
            text: 'Otorgado a {{destinatario.nombre_completo}} del plantel {{plantel.nombre_oficial}} por su destacada participación en {{eje.nombre}}.',
            token_styles: {
                '{{destinatario.nombre_completo}}': { font_family: "'Playfair Display', serif", font_size_pt: 18, bold: true, color: '#1B396A' },
                '{{plantel.nombre_oficial}}': { bold: true, color: '#0F766E' },
            },
            shrink_to_fit: true,
            locked: false,
        },
        {
            id: uid('tbl'),
            type: 'table_block',
            x_mm: 24,
            y_mm: 102,
            w_mm: 231,
            h_mm: 26,
            z_index: 8,
            border_mode: 'none',
            border_style: 'solid',
            border_width_mm: 0.35,
            border_color_outer: '#1B396A',
            border_color_inner: '#94A3B8',
            cell_padding_mm: 2,
            rows: [
                {
                    cells: [
                        { type: 'rich_text', text: 'Folio: {{registro.folio_principal}}', token_styles: {} },
                        { type: 'rich_text', text: 'Libro {{registro.libro}} · Hoja {{registro.hoja}}', token_styles: {} },
                        { type: 'rich_text', text: 'Expedición: {{registro.fecha_emision}}', token_styles: {} },
                    ],
                },
            ],
            locked: false,
        },
        {
            id: uid('sig'),
            type: 'signature_block',
            x_mm: 86,
            y_mm: 146,
            w_mm: 105,
            h_mm: 30,
            z_index: 9,
            nombre: director.nombre_completo || 'Dirección General ITNN',
            cargo: director.cargo || 'Director del Instituto Tecnológico del Norte de Nayarit',
            locked: false,
        },
        {
            id: uid('qr'),
            type: 'qr_block',
            x_mm: 226,
            y_mm: 148,
            w_mm: 28,
            h_mm: 28,
            z_index: 10,
            locked: false,
        },
    ];
}

function buildTokenInlineCss(st) {
    if (!st || typeof st !== 'object') return '';
    const parts = [];
    if (st.font_family) parts.push(`font-family:${st.font_family}`);
    if (st.font_size_pt) parts.push(`font-size:${Number(st.font_size_pt)}pt`);
    if (st.color) parts.push(`color:${st.color}`);
    if (st.bg_color && st.bg_color.toUpperCase() !== '#FFFFFF') parts.push(`background-color:${st.bg_color}`);
    if (st.bold) parts.push('font-weight:700');
    if (st.italic) parts.push('font-style:italic');
    if (st.underline) parts.push('text-decoration:underline');
    if (st.uppercase) parts.push('text-transform:uppercase');
    return parts.join(';');
}

function serializeTextWithTokensToHtml(rawText, tokenStyles) {
    const safe = escapeHtml(rawText || '');
    return safe.replace(/\{\{\s*([a-zA-Z0-9_]+\.[a-zA-Z0-9_]+)\s*\}\}/g, (match) => {
        const st = tokenStyles && tokenStyles[match] ? tokenStyles[match] : null;
        const css = buildTokenInlineCss(st);
        const styleAttr = css ? ` style="${escapeHtml(css)}"` : '';
        return `<span class="dyn-token" data-token="${escapeHtml(match)}"${styleAttr}>${match}</span>`;
    });
}

/**
 * Renderiza texto con tokens `span.dyn-token` usando exclusivamente nodos DOM seguros (cero innerHTML).
 */
function appendTokenizedTextDom(container, rawText, tokenStyles) {
    const text = String(rawText || '');
    const regex = /\{\{\s*[a-zA-Z0-9_]+\.[a-zA-Z0-9_]+\s*\}\}/g;
    let lastIndex = 0;
    let match;

    while ((match = regex.exec(text)) !== null) {
        if (match.index > lastIndex) {
            container.appendChild(document.createTextNode(text.slice(lastIndex, match.index)));
        }
        const tokenStr = match[0];
        const cleanKey = tokenStr.replace(/\s+/g, '');
        const span = document.createElement('span');
        span.className = 'dyn-token';
        span.dataset.token = tokenStr;
        span.textContent = state.previewSampleMode
            ? (SAMPLE_TOKEN_VALUES[cleanKey] || SAMPLE_TOKEN_VALUES[tokenStr] || tokenStr)
            : tokenStr;

        const st = tokenStyles && tokenStyles[tokenStr];
        if (st) {
            if (st.font_family) span.style.fontFamily = st.font_family;
            if (st.font_size_pt) span.style.fontSize = `${Number(st.font_size_pt)}pt`;
            if (st.color) span.style.color = st.color;
            if (st.bg_color && st.bg_color.toUpperCase() !== '#FFFFFF') span.style.backgroundColor = st.bg_color;
            if (st.bold) span.style.fontWeight = '700';
            if (st.italic) span.style.fontStyle = 'italic';
            if (st.underline) span.style.textDecoration = 'underline';
            if (st.uppercase) span.style.textTransform = 'uppercase';
        }
        if (state.selectedTokenKey === tokenStr) {
            span.classList.add('is-selected-token');
        }
        container.appendChild(span);
        lastIndex = regex.lastIndex;
    }

    if (lastIndex < text.length) {
        container.appendChild(document.createTextNode(text.slice(lastIndex)));
    }
}

function getSelectedElement() {
    return state.elements.find((e) => e.id === state.selectedId) || null;
}

function renderCanvas() {
    const sheet = qs('studioSheet');
    const container = qs('studioCanvasElements');
    const scaler = qs('studioCanvasScaler');
    if (!sheet || !container || !scaler) return;

    const dim = getSheetDimensionsMm();
    sheet.style.width = `${dim.w}mm`;
    sheet.style.height = `${dim.h}mm`;
    sheet.style.backgroundColor = qs('inputColorFondo')?.value || '#FFFFFF';
    sheet.style.fontFamily = state.globalStyle.font_family || 'Montserrat, sans-serif';
    sheet.style.fontSize = `${state.globalStyle.font_size_pt || 11}pt`;
    sheet.style.color = state.globalStyle.color || '#1B396A';

    scaler.style.transform = `scale(${state.zoom})`;

    const rulerDim = qs('rulerDimensions');
    if (rulerDim) rulerDim.textContent = dim.label;

    const showBorder = Boolean(qs('checkBordeDecorativo')?.checked);
    qs('sheetBorderOuter')?.classList.toggle('is-hidden', !showBorder);
    qs('sheetBorderInner')?.classList.toggle('is-hidden', !showBorder);

    const showGuides = Boolean(qs('checkGuiasMargen')?.checked);
    qs('sheetSafeGuide')?.classList.toggle('is-hidden', !showGuides);

    const zoomLbl = qs('labelZoomPct');
    if (zoomLbl) zoomLbl.textContent = `${Math.round(state.zoom * 100)}%`;

    container.replaceChildren();

    state.elements.forEach((el) => {
        if (el.hidden) return;
        // Normalizar coordenadas heredadas o simplificadas (x/y/w/h -> x_mm/y_mm/w_mm/h_mm)
        if (el.x_mm === undefined && el.x !== undefined) el.x_mm = Number(el.x);
        if (el.y_mm === undefined && el.y !== undefined) el.y_mm = Number(el.y);
        if (el.w_mm === undefined && el.w !== undefined) el.w_mm = Number(el.w);
        if (el.h_mm === undefined && el.h !== undefined) el.h_mm = Number(el.h);
        el.x_mm = Number(el.x_mm || 15);
        el.y_mm = Number(el.y_mm || 15);
        el.w_mm = Number(el.w_mm || 80);
        el.h_mm = Number(el.h_mm || 16);

        const node = document.createElement('div');
        node.className = 'studio-el';
        if (el.id === state.selectedId) node.classList.add('is-selected');
        if (el.locked) node.classList.add('is-locked');
        node.dataset.elId = el.id;
        node.style.left = `${el.x_mm}mm`;
        node.style.top = `${el.y_mm}mm`;
        node.style.width = `${el.w_mm}mm`;
        node.style.minHeight = `${el.h_mm}mm`;
        node.style.zIndex = String(el.z_index || el.zIndex || 10);
        if (el.opacity !== undefined) node.style.opacity = String(el.opacity);

        if (el.type === 'data_grid') {
            renderDataGridElementDom(node, el);
        } else if (el.type === 'chart_block' || el.type === 'riasec') {
            renderChartElementDom(node, el);
        } else if (el.type === 'table_block' || el.type === 'table') {
            renderTableElementDom(node, el);
        } else if (el.type === 'field') {
            const st = el.style || {};
            node.style.textAlign = st.align || el.align || 'left';
            node.style.color = st.color || '#11244D';
            node.style.fontSize = `${st.fontSize || 10.5}pt`;
            node.style.fontWeight = st.bold ? '700' : '400';
            if (el.showLabel && el.labelText) {
                const lbl = document.createElement('span');
                lbl.textContent = `${el.labelText} `;
                lbl.style.fontWeight = el.labelBold ? '700' : '400';
                lbl.style.color = el.labelColor || '#0F766E';
                if (el.layout === 'stacked') lbl.style.display = 'block';
                node.appendChild(lbl);
            }
            const tok = `{{${String(el.token || 'destinatario.nombre_completo').replace(/[{}]/g, '')}}}`;
            appendTokenizedTextDom(node, tok, el.token_styles || {});
        } else if (el.type === 'line') {
            node.style.height = `${el.h_mm}mm`;
            node.style.display = 'flex';
            node.style.alignItems = 'center';
            const bar = document.createElement('div');
            bar.style.width = '100%';
            bar.style.height = '0.7mm';
            bar.style.background = el.color || '#0F766E';
            bar.style.borderRadius = '1mm';
            node.appendChild(bar);
        } else if (el.type === 'button') {
            node.style.height = `${el.h_mm}mm`;
            node.style.display = 'flex';
            node.style.alignItems = 'center';
            node.style.justifyContent = 'center';
            node.style.background = el.bgColor || '#0F766E';
            node.style.color = el.textColor || '#FFFFFF';
            node.style.borderRadius = '2mm';
            node.style.fontWeight = '700';
            node.style.fontSize = '9.5pt';
            node.textContent = el.text || 'Abrir Enlace';
        } else if (el.type === 'image' || el.type === 'logo') {
            node.style.height = `${el.h_mm}mm`;
            node.style.overflow = 'hidden';
            if (el.src) {
                const img = document.createElement('img');
                img.src = el.src;
                img.alt = el.name || 'Imagen';
                img.style.width = '100%';
                img.style.height = '100%';
                img.style.objectFit = el.fit || 'contain';
                node.appendChild(img);
            } else {
                node.style.border = '0.4mm dashed #94A3B8';
                node.style.display = 'flex';
                node.style.alignItems = 'center';
                node.style.justifyContent = 'center';
                node.style.fontSize = '8pt';
                node.style.color = '#64748B';
                node.textContent = el.type === 'logo' ? 'LOGO INSTITUCIONAL ITNN' : 'Imagen (usa Propiedades para subir)';
            }
        } else if (el.type === 'qr_block' || el.type === 'qr') {
            node.style.border = '0.35mm solid #11244D';
            node.style.display = 'flex';
            node.style.flexDirection = 'column';
            node.style.alignItems = 'center';
            node.style.justifyContent = 'center';
            node.style.textAlign = 'center';
            node.style.fontSize = '7.5pt';
            node.style.fontWeight = '700';
            node.style.background = '#FFFFFF';
            const l1 = document.createElement('div');
            l1.textContent = 'CÓDIGO QR OFICIAL';
            const l2 = document.createElement('div');
            l2.textContent = '{{registro.codigo_corto_qr}}';
            node.append(l1, l2);
        } else if (el.type === 'signature_block' || el.type === 'signature') {
            node.style.textAlign = 'center';
            node.style.paddingTop = '10mm';
            const line = document.createElement('div');
            line.style.borderTop = '0.35mm solid #11244D';
            line.style.paddingTop = '1.5mm';
            line.style.fontWeight = '700';
            line.style.fontSize = '9pt';
            line.textContent = el.signerName || el.nombre || 'Dirección ITNN';
            const cargo = document.createElement('div');
            cargo.style.fontSize = '8pt';
            cargo.style.color = '#475569';
            cargo.textContent = el.signerRole || el.cargo || 'Director(a)';
            node.append(line, cargo);
        } else if (el.type === 'shape_block' || el.type === 'shape') {
            node.style.height = `${el.h_mm}mm`;
            node.style.backgroundColor = el.fill || '#FACC15';
        } else {
            const st = el.style || {};
            node.style.textAlign = st.align || el.align || 'left';
            if (st.color) node.style.color = st.color;
            if (st.fontSize) node.style.fontSize = `${st.fontSize}pt`;
            if (st.bold) node.style.fontWeight = '700';
            if (st.fontFamily) node.style.fontFamily = st.fontFamily;
            appendTokenizedTextDom(node, el.text || '', el.token_styles || {});
        }

        if (!el.locked) {
            const handle = document.createElement('div');
            handle.className = 'studio-el-handle';
            handle.dataset.resizeHandle = '1';
            node.appendChild(handle);
        }

        container.appendChild(node);
    });

    updateTelemetry();
    renderLayersPanel();
}

function getOrigenesCatalogo() {
    return state.bootstrap?.catalogos?.origenes_datos || { origenes: [], tipos_grafico: [], muestras: {} };
}

function renderDataGridElementDom(container, el) {
    const cat = getOrigenesCatalogo();
    const srcCode = String(el.source_code || 'RESULTADOS_EJE').toUpperCase();
    const rows = (cat.muestras && cat.muestras[srcCode]) || [];
    const cols = (Array.isArray(el.columns) ? el.columns : []).filter((c) => c && c.visible !== false);

    const wrap = document.createElement('div');
    wrap.className = 'studio-datagrid-wrap';

    if (el.title) {
        const ttl = document.createElement('div');
        ttl.className = 'studio-datagrid-title';
        ttl.textContent = el.title;
        wrap.appendChild(ttl);
    }

    const table = document.createElement('table');
    table.className = 'studio-datagrid-table';
    const thead = document.createElement('thead');
    const trH = document.createElement('tr');
    const hdrBg = el.headerBg || '#11244D';
    const hdrFg = el.headerColor || '#FFFFFF';

    cols.forEach((col) => {
        const th = document.createElement('th');
        th.textContent = col.label || col.key;
        th.style.background = hdrBg;
        th.style.color = hdrFg;
        th.style.textAlign = col.align || 'left';
        trH.appendChild(th);
    });
    thead.appendChild(trH);
    table.appendChild(thead);

    const tbody = document.createElement('tbody');
    const borderStyle = el.borderStyle || 'horizontal';
    rows.slice(0, 6).forEach((row, rIdx) => {
        const tr = document.createElement('tr');
        if (el.zebra && rIdx % 2 === 1) tr.style.background = '#F8FAFC';
        cols.forEach((col) => {
            const td = document.createElement('td');
            td.textContent = String(row[col.key] ?? '—');
            td.style.textAlign = col.align || 'left';
            if (borderStyle === 'full') td.style.border = '0.25mm solid #CBD5E1';
            else if (borderStyle === 'horizontal') td.style.borderBottom = '0.25mm solid #E2E8F0';
            else td.style.border = 'none';
            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    wrap.appendChild(table);
    container.appendChild(wrap);
}

function renderChartElementDom(container, el) {
    const cat = getOrigenesCatalogo();
    const srcCode = String(el.source_code || 'PERFIL_RIASEC').toUpperCase();
    const chartType = String(el.chart_type || 'BARRAS_H').toUpperCase();
    const rows = (cat.muestras && cat.muestras[srcCode]) || [];
    const primary = el.primaryColor || '#0F766E';
    const accent = el.accentColor || '#11244D';
    const palette = [primary, accent, '#F5AE06', '#458D1E', '#1B396A', '#9D2449'];

    const series = rows.slice(0, 6).map((r) => {
        const label = String(r.area || r.eje || r.dimension || r.plantel || r.carrera || 'Dato');
        const raw = String(r.afinidad ?? r.puntaje ?? r.promedio ?? r.porcentaje ?? 75);
        const val = Math.max(0, Math.min(100, Number(raw.replace(/[^0-9.]/g, '')) || 0));
        return { label, value: val };
    });

    const box = document.createElement('div');
    box.className = 'studio-chart-box';
    if (el.title) {
        const ttl = document.createElement('div');
        ttl.className = 'studio-chart-title';
        ttl.textContent = el.title;
        box.appendChild(ttl);
    }

    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 460 185');
    svg.setAttribute('width', '100%');
    svg.style.flex = '1 1 auto';

    const addSvg = (tag, attrs, text = null) => {
        const n = document.createElementNS(ns, tag);
        Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, String(v)));
        if (text !== null) n.textContent = String(text);
        svg.appendChild(n);
        return n;
    };

    if (chartType === 'BARRAS_V') {
        const n = Math.max(1, series.length);
        const slot = 420 / n;
        const bw = Math.min(36, slot * 0.58);
        series.forEach((s, i) => {
            const bh = (s.value / 100) * 115;
            const bx = 20 + i * slot + (slot - bw) / 2;
            const by = 142 - bh;
            addSvg('rect', { x: bx, y: by, width: bw, height: bh, rx: 4, fill: palette[i % palette.length] });
            addSvg('text', { x: bx + bw / 2, y: by - 4, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#11244D' }, Math.round(s.value));
            addSvg('text', { x: bx + bw / 2, y: 162, 'text-anchor': 'middle', 'font-size': 8.5, fill: '#475569' }, s.label.slice(0, 13));
        });
    } else if (chartType === 'RADAR') {
        const cx = 160;
        const cy = 94;
        const rad = 64;
        const n = Math.max(3, series.length);
        [0.33, 0.66, 1].forEach((f) => {
            const pts = [];
            for (let i = 0; i < n; i++) {
                const a = -Math.PI / 2 + (2 * Math.PI * i) / n;
                pts.push(`${(cx + rad * f * Math.cos(a)).toFixed(1)},${(cy + rad * f * Math.sin(a)).toFixed(1)}`);
            }
            addSvg('polygon', { points: pts.join(' '), fill: 'none', stroke: '#CBD5E1', 'stroke-width': 1 });
        });
        const poly = [];
        series.forEach((s, i) => {
            const a = -Math.PI / 2 + (2 * Math.PI * i) / n;
            const r = rad * (s.value / 100);
            poly.push(`${(cx + r * Math.cos(a)).toFixed(1)},${(cy + r * Math.sin(a)).toFixed(1)}`);
            addSvg('text', { x: (cx + (rad + 14) * Math.cos(a)).toFixed(1), y: (cy + (rad + 14) * Math.sin(a)).toFixed(1), 'text-anchor': 'middle', 'font-size': 8.5, 'font-weight': 600, fill: '#11244D' }, s.label.slice(0, 12));
        });
        addSvg('polygon', { points: poly.join(' '), fill: primary, 'fill-opacity': 0.28, stroke: primary, 'stroke-width': 2 });
    } else if (chartType === 'DONA') {
        const cx = 100;
        const cy = 92;
        const r = 52;
        const circ = 2 * Math.PI * r;
        const tot = Math.max(1, series.reduce((a, b) => a + b.value, 0));
        let off = 0;
        series.forEach((s, i) => {
            const dash = (s.value / tot) * circ;
            const col = palette[i % palette.length];
            addSvg('circle', {
                cx, cy, r, fill: 'none', stroke: col, 'stroke-width': 22,
                'stroke-dasharray': `${dash.toFixed(1)} ${circ.toFixed(1)}`,
                'stroke-dashoffset': (-off).toFixed(1),
                transform: `rotate(-90 ${cx} ${cy})`,
            });
            off += dash;
            const ly = 28 + i * 24;
            addSvg('rect', { x: 200, y: ly - 9, width: 10, height: 10, rx: 2, fill: col });
            addSvg('text', { x: 216, y: ly, 'font-size': 9.5, fill: '#1E293B' }, `${s.label.slice(0, 24)} (${Math.round(s.value)})`);
        });
    } else if (chartType === 'PROGRESO') {
        series.forEach((s, i) => {
            const y = 16 + i * 27;
            const bw = (s.value / 100) * 250;
            addSvg('text', { x: 8, y: y + 10, 'font-size': 9.5, 'font-weight': 600, fill: '#1E293B' }, s.label.slice(0, 22));
            addSvg('rect', { x: 155, y, width: 250, height: 11, rx: 5.5, fill: '#E2E8F0' });
            addSvg('rect', { x: 155, y, width: bw.toFixed(1), height: 11, rx: 5.5, fill: palette[i % palette.length] });
            addSvg('text', { x: 414, y: y + 10, 'font-size': 9.5, 'font-weight': 700, fill: '#11244D' }, `${Math.round(s.value)}%`);
        });
    } else {
        series.forEach((s, i) => {
            const y = 16 + i * 27;
            const bw = (s.value / 100) * 245;
            addSvg('text', { x: 8, y: y + 11, 'font-size': 9.5, fill: '#1E293B' }, s.label.slice(0, 22));
            addSvg('rect', { x: 158, y, width: 245, height: 14, rx: 4, fill: '#F1F5F9' });
            addSvg('rect', { x: 158, y, width: bw.toFixed(1), height: 14, rx: 4, fill: palette[i % palette.length] });
            addSvg('text', { x: 412, y: y + 11, 'font-size': 9.5, 'font-weight': 700, fill: '#11244D' }, Math.round(s.value));
        });
    }

    box.appendChild(svg);
    container.appendChild(box);
}

function renderLayersPanel() {
    const list = qs('studioLayersList');
    if (!list) return;
    const term = String(qs('inputBuscarCapaStudio')?.value || '').trim().toLowerCase();
    list.replaceChildren();

    [...state.elements].reverse().forEach((el) => {
        const label = el.name || el.title || (el.type === 'data_grid' ? 'Tabla de Datos' : (el.type === 'chart_block' ? 'Gráfico' : (el.type === 'image' ? 'Imagen' : (el.type === 'field' ? 'Campo Dinámico' : 'Bloque'))));
        if (term && !label.toLowerCase().includes(term)) return;

        const row = document.createElement('div');
        row.className = 'studio-layer-item';
        if (el.id === state.selectedId) row.classList.add('is-selected');
        if (el.hidden) row.classList.add('is-hidden-el');
        row.addEventListener('click', () => {
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
        });

        const span = document.createElement('span');
        span.className = 'truncate flex-1';
        span.textContent = label;

        const acts = document.createElement('div');
        acts.className = 'studio-layer-actions';

        const btnEye = document.createElement('button');
        btnEye.type = 'button';
        btnEye.className = 'studio-layer-btn';
        btnEye.title = el.hidden ? 'Mostrar elemento' : 'Ocultar elemento';
        btnEye.textContent = el.hidden ? 'Ver' : 'Ocultar';
        btnEye.addEventListener('click', (ev) => {
            ev.stopPropagation();
            pushUndoSnapshot();
            el.hidden = !el.hidden;
            renderCanvas();
        });

        acts.appendChild(btnEye);
        row.append(span, acts);
        list.appendChild(row);
    });
}

function renderTableElementDom(container, el) {
    const table = document.createElement('table');
    table.className = 'studio-el-table';
    const mode = el.border_mode || 'all';
    const style = el.border_style || 'solid';
    const width = Number(el.border_width_mm ?? 0.35);
    const outer = el.border_color_outer || '#1B396A';
    const inner = el.border_color_inner || '#94A3B8';
    const pad = Number(el.cell_padding_mm ?? 2);

    const noBorder = mode === 'none' || style === 'none' || width <= 0;
    if (noBorder) {
        table.classList.add('mode-none');
        table.style.border = 'none';
    } else if (mode === 'inner' || mode === 'horizontal') {
        table.style.border = 'none';
    } else {
        table.style.border = `${width}mm ${style} ${outer}`;
    }

    const tbody = document.createElement('tbody');
    (el.rows || []).forEach((row, rIdx) => {
        const tr = document.createElement('tr');
        (row.cells || []).forEach((cell, cIdx) => {
            const td = document.createElement('td');
            td.dataset.cellRow = String(rIdx);
            td.dataset.cellCol = String(cIdx);
            td.style.padding = `${pad}mm`;
            if (noBorder || mode === 'outer') {
                td.style.border = 'none';
            } else if (mode === 'horizontal') {
                td.style.borderTop = `${width}mm ${style} ${inner}`;
                td.style.borderBottom = `${width}mm ${style} ${inner}`;
                td.style.borderLeft = 'none';
                td.style.borderRight = 'none';
            } else {
                td.style.border = `${width}mm ${style} ${inner}`;
            }

            if (el.id === state.selectedId && state.activeCell.row === rIdx && state.activeCell.col === cIdx) {
                td.classList.add('is-active-cell');
            }

            if (cell.type === 'qr') {
                td.textContent = 'QR {{registro.codigo_corto_qr}}';
                td.style.textAlign = 'center';
                td.style.fontSize = '7.5pt';
            } else if (cell.type === 'logo') {
                td.textContent = cell.label || 'LOGO INSTITUCIONAL';
                td.style.textAlign = 'center';
                td.style.fontWeight = '700';
                td.style.fontSize = '8pt';
            } else {
                appendTokenizedTextDom(td, cell.text || '', cell.token_styles || {});
            }

            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });

    table.appendChild(tbody);
    container.appendChild(table);
}

function updateTelemetry(cursorX = null, cursorY = null) {
    const el = getSelectedElement();
    const idEl = qs('telElementId');
    const rectEl = qs('telElementRect');
    const curEl = qs('telCursorMm');

    if (idEl) idEl.textContent = el ? `Elemento: ${el.type === 'table_block' ? 'Tabla' : (el.type === 'qr_block' ? 'Código QR' : (el.type === 'signature_block' ? 'Firma' : 'Texto'))}` : 'Elemento: Ninguno';
    if (rectEl) rectEl.textContent = el ? `Rect: ${el.x_mm.toFixed(1)}, ${el.y_mm.toFixed(1)} · ${el.w_mm.toFixed(1)}×${el.h_mm.toFixed(1)} mm` : 'Rect: —';
    if (curEl && cursorX !== null && cursorY !== null) {
        curEl.textContent = `Cursor: ${cursorX.toFixed(1)}, ${cursorY.toFixed(1)} mm`;
    }
}

function syncInspector() {
    const el = getSelectedElement();
    const cardText = qs('cardTextContent');
    const cardToken = qs('cardTokenFormat');
    const cardTable = qs('cardTableProps');
    const cardDataGrid = qs('cardDataGridProps');
    const cardChart = qs('cardChartProps');
    const cardImage = qs('cardImageProps');

    if (!el) {
        if (qs('propX')) qs('propX').value = '';
        if (qs('propY')) qs('propY').value = '';
        if (qs('propW')) qs('propW').value = '';
        if (qs('propH')) qs('propH').value = '';
        cardTable?.classList.add('is-hidden');
        cardDataGrid?.classList.add('is-hidden');
        cardChart?.classList.add('is-hidden');
        cardImage?.classList.add('is-hidden');
        return;
    }

    if (qs('propX')) qs('propX').value = String(Number(el.x_mm ?? el.x ?? 0).toFixed(1));
    if (qs('propY')) qs('propY').value = String(Number(el.y_mm ?? el.y ?? 0).toFixed(1));
    if (qs('propW')) qs('propW').value = String(Number(el.w_mm ?? el.w ?? 10).toFixed(1));
    if (qs('propH')) qs('propH').value = String(Number(el.h_mm ?? el.h ?? 10).toFixed(1));
    if (qs('propAlign')) qs('propAlign').value = el.align || el.style?.align || 'left';

    const isTable = el.type === 'table_block' || el.type === 'table';
    const isDataGrid = el.type === 'data_grid';
    const isChart = el.type === 'chart_block' || el.type === 'riasec';
    const isImage = el.type === 'image' || el.type === 'logo';
    const isText = el.type === 'text_block' || el.type === 'text' || el.type === 'button';

    cardText?.classList.toggle('is-hidden', !isText);
    cardTable?.classList.toggle('is-hidden', !isTable);
    cardDataGrid?.classList.toggle('is-hidden', !isDataGrid);
    cardChart?.classList.toggle('is-hidden', !isChart);
    cardImage?.classList.toggle('is-hidden', !isImage);
    cardToken?.classList.toggle('is-hidden', !(isText || isTable));

    if (isDataGrid) {
        syncDataGridInspector(el);
    } else if (isChart) {
        syncChartInspector(el);
    } else if (isImage) {
        if (qs('imgFitSelect')) qs('imgFitSelect').value = el.fit || 'contain';
        if (qs('imgOpacityRange')) qs('imgOpacityRange').value = String(Math.round((el.opacity ?? 1) * 100));
    } else if (isText) {
        if (qs('propTextRaw')) qs('propTextRaw').value = el.text || '';
        if (qs('propShrinkToFit')) qs('propShrinkToFit').checked = Boolean(el.shrink_to_fit);
        populateTokenSelector(el.text || '', el.token_styles || {});
    } else if (isTable) {
        const rows = el.rows || [];
        const cols = rows[0]?.cells?.length || 1;
        if (qs('tblRows')) qs('tblRows').value = String(rows.length);
        if (qs('tblCols')) qs('tblCols').value = String(cols);
        if (qs('tblBorderMode')) qs('tblBorderMode').value = el.border_mode || 'all';
        if (qs('tblBorderStyle')) qs('tblBorderStyle').value = el.border_style || 'solid';
        if (qs('tblBorderWidth')) qs('tblBorderWidth').value = String(el.border_width_mm ?? 0.35);
        if (qs('tblCellPadding')) qs('tblCellPadding').value = String(el.cell_padding_mm ?? 2);
        if (qs('tblColorOuter')) qs('tblColorOuter').value = el.border_color_outer || '#1B396A';
        if (qs('tblColorInner')) qs('tblColorInner').value = el.border_color_inner || '#94A3B8';

        const r = Math.min(state.activeCell.row, Math.max(0, rows.length - 1));
        const c = Math.min(state.activeCell.col, Math.max(0, cols - 1));
        state.activeCell = { row: r, col: c };
        const cell = rows[r]?.cells?.[c] || { type: 'rich_text', text: '' };
        if (qs('tblCellType')) qs('tblCellType').value = cell.type || 'rich_text';
        if (qs('tblCellContent')) qs('tblCellContent').value = cell.type === 'logo' ? (cell.label || '') : (cell.text || '');
        populateTokenSelector(cell.text || '', cell.token_styles || {});
    }
}

function populateTokenSelector(rawText, tokenStyles) {
    const sel = qs('selectTokenInBlock');
    if (!sel) return;
    const matches = Array.from(new Set(String(rawText || '').match(/\{\{\s*[a-zA-Z0-9_]+\.[a-zA-Z0-9_]+\s*\}\}/g) || []));
    sel.replaceChildren();

    if (matches.length === 0) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = '(Sin campos dinámicos en este bloque)';
        sel.appendChild(opt);
        return;
    }

    matches.forEach((tok) => {
        const opt = document.createElement('option');
        opt.value = tok;
        opt.textContent = tok;
        sel.appendChild(opt);
    });

    if (state.selectedTokenKey && matches.includes(state.selectedTokenKey)) {
        sel.value = state.selectedTokenKey;
    } else {
        state.selectedTokenKey = matches[0];
        sel.value = matches[0];
    }

    const st = (tokenStyles && tokenStyles[sel.value]) || {};
    if (qs('tokenFontFamily')) qs('tokenFontFamily').value = st.font_family || '';
    if (qs('tokenFontSize')) qs('tokenFontSize').value = st.font_size_pt ? String(st.font_size_pt) : '';
    if (qs('tokenColor')) qs('tokenColor').value = st.color || '#1B396A';
    if (qs('tokenBgColor')) qs('tokenBgColor').value = st.bg_color || '#FFFFFF';
    if (qs('tokenBold')) qs('tokenBold').checked = Boolean(st.bold);
    if (qs('tokenItalic')) qs('tokenItalic').checked = Boolean(st.italic);
    if (qs('tokenUnderline')) qs('tokenUnderline').checked = Boolean(st.underline);
    if (qs('tokenUppercase')) qs('tokenUppercase').checked = Boolean(st.uppercase);
}

function renderDynamicFieldsStrip() {
    const list = qs('dynFieldsList');
    if (!list) return;
    list.replaceChildren();

    const catalog = state.bootstrap?.catalogos?.campos_dinamicos?.length
        ? state.bootstrap.catalogos.campos_dinamicos
        : DEFAULT_FALLBACK_FIELDS;

    const filtered = catalog.filter((f) => {
        const cat = String(f.categoria_codigo || f.codigo_categoria || '').toUpperCase();
        return cat === state.activeDynCategory;
    });

    const source = filtered.length > 0 ? filtered : DEFAULT_FALLBACK_FIELDS.filter((f) => f.categoria_codigo === state.activeDynCategory);

    source.forEach((field) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'dyn-chip';
        btn.dataset.insertToken = field.placeholder_token;
        btn.title = `Insertar campo individual ${field.placeholder_token}`;
        btn.textContent = `${field.etiqueta || field.nombre || field.placeholder_token}`;
        list.appendChild(btn);
    });
}

function insertDynamicToken(tokenStr) {
    let el = getSelectedElement();
    pushUndoSnapshot();
    if (!el || (el.type !== 'text_block' && el.type !== 'table_block')) {
        el = {
            id: uid('txt'),
            type: 'text_block',
            x_mm: 24,
            y_mm: 88,
            w_mm: 160,
            h_mm: 14,
            z_index: state.elements.length + 5,
            align: 'left',
            text: tokenStr,
            token_styles: {},
            shrink_to_fit: true,
            locked: false,
        };
        state.elements.push(el);
        state.selectedId = el.id;
    } else if (el.type === 'text_block') {
        el.text = `${el.text ? `${el.text} ` : ''}${tokenStr}`;
    } else if (el.type === 'table_block') {
        const cell = el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col];
        if (cell) {
            cell.type = 'rich_text';
            cell.text = `${cell.text ? `${cell.text} ` : ''}${tokenStr}`;
        }
    }
    state.selectedTokenKey = tokenStr;
    renderCanvas();
    syncInspector();
    showToast(`Campo dinámico ${tokenStr} insertado.`);
}

function buildSerializableSchema() {
    const elements = state.elements.map((el) => {
        const copy = deepClone(el);
        if (copy.type === 'text_block') {
            copy.html = serializeTextWithTokensToHtml(copy.text || '', copy.token_styles || {});
        } else if (copy.type === 'table_block') {
            copy.rows = (copy.rows || []).map((row) => ({
                cells: (row.cells || []).map((cell) => {
                    const c = deepClone(cell);
                    if ((c.type || 'rich_text') === 'rich_text') {
                        c.html = serializeTextWithTokensToHtml(c.text || '', c.token_styles || {});
                    }
                    return c;
                }),
            }));
        }
        return copy;
    });

    return {
        version: '3.4.0',
        elements,
    };
}

function loadTemplateIntoStudio(pl) {
    state.current = pl ? deepClone(pl) : null;
    state.undoStack = [];
    state.redoStack = [];
    state.selectedId = null;
    state.selectedTokenKey = null;

    if (!pl) {
        if (qs('inputTituloPlantilla')) qs('inputTituloPlantilla').value = 'Reconocimiento Oficial Reto Iguana';
        if (qs('badgeIdPlantilla')) qs('badgeIdPlantilla').textContent = 'NUEVA';
        qs('badgeCongelada')?.classList.add('is-hidden');
        if (qs('selectPapelCodigo')) qs('selectPapelCodigo').value = 'CARTA';
        if (qs('selectOrientacion')) qs('selectOrientacion').value = 'H';
        if (qs('inputColorFondo')) qs('inputColorFondo').value = '#FFFFFF';
        if (qs('checkBordeDecorativo')) qs('checkBordeDecorativo').checked = true;
        state.globalStyle = { font_family: 'Montserrat, sans-serif', font_size_pt: 11, color: '#1B396A' };
        state.elements = buildDefaultElements();
    } else {
        if (qs('inputTituloPlantilla')) qs('inputTituloPlantilla').value = pl.titulo || '';
        const isFrozen = Number(pl.congelada || 0) === 1;
        if (qs('badgeIdPlantilla')) qs('badgeIdPlantilla').textContent = isFrozen ? 'Aprobada' : 'Borrador editable';
        qs('badgeCongelada')?.classList.toggle('is-hidden', !isFrozen);
        if (qs('selectTipoDocumento') && pl.codigo_tipo_documento) qs('selectTipoDocumento').value = pl.codigo_tipo_documento;
        if (qs('selectPapelCodigo') && pl.papel_codigo) qs('selectPapelCodigo').value = pl.papel_codigo;
        if (qs('selectOrientacion') && pl.orientacion) qs('selectOrientacion').value = pl.orientacion;
        if (qs('inputColorFondo') && pl.color_fondo) qs('inputColorFondo').value = pl.color_fondo;
        if (qs('checkBordeDecorativo')) qs('checkBordeDecorativo').checked = Boolean(Number(pl.borde_decorativo ?? 1));

        let gs = pl.global_style_json;
        if (typeof gs === 'string' && gs.trim() !== '') {
            try { gs = JSON.parse(gs); } catch { gs = null; }
        }
        state.globalStyle = (gs && typeof gs === 'object')
            ? { font_family: gs.font_family || 'Montserrat, sans-serif', font_size_pt: Number(gs.font_size_pt || 11), color: gs.color || '#1B396A' }
            : { font_family: 'Montserrat, sans-serif', font_size_pt: 11, color: '#1B396A' };

        let schema = pl.schema_json;
        if (typeof schema === 'string' && schema.trim() !== '') {
            try { schema = JSON.parse(schema); } catch { schema = null; }
        }
        state.elements = Array.isArray(schema?.elements) && schema.elements.length > 0
            ? schema.elements
            : buildDefaultElements();
    }

    if (qs('globalFontFamily')) qs('globalFontFamily').value = state.globalStyle.font_family;
    if (qs('globalFontSizePt')) qs('globalFontSizePt').value = String(state.globalStyle.font_size_pt);
    if (qs('globalTextColor')) qs('globalTextColor').value = state.globalStyle.color;

    renderCanvas();
    syncInspector();
}

function runPreflight(applyFixes = false) {
    const dim = getSheetDimensionsMm();
    const safe = 12.0;
    const issues = [];

    if (applyFixes) {
        pushUndoSnapshot();
    }

    state.elements.forEach((el) => {
        if (el.x_mm < safe || el.y_mm < safe || (el.x_mm + el.w_mm) > (dim.w - safe) || (el.y_mm + el.h_mm) > (dim.h - safe)) {
            issues.push({ level: 'warn', text: `Margen seguro (12mm): ${el.id} excede la zona segura.` });
            if (applyFixes && !el.locked) {
                el.x_mm = Math.max(safe, Math.min(el.x_mm, dim.w - safe - el.w_mm));
                el.y_mm = Math.max(safe, Math.min(el.y_mm, dim.h - safe - el.h_mm));
                if (el.x_mm + el.w_mm > dim.w - safe) el.w_mm = Math.max(15, dim.w - safe - el.x_mm);
            }
        }
        if (el.type === 'qr_block' && (el.w_mm < 22 || el.h_mm < 22)) {
            issues.push({ level: 'err', text: `QR mínimo (>= 22mm): ${el.id} mide ${el.w_mm}×${el.h_mm} mm.` });
            if (applyFixes && !el.locked) {
                el.w_mm = Math.max(22, el.w_mm);
                el.h_mm = Math.max(22, el.h_mm);
            }
        }
        if (el.type === 'text_block' && !el.shrink_to_fit) {
            issues.push({ level: 'warn', text: `Texto ${el.id} sin shrink_to_fit activo.` });
            if (applyFixes && !el.locked) {
                el.shrink_to_fit = true;
            }
        }
    });

    // Detección simple de solapamientos
    for (let i = 0; i < state.elements.length; i++) {
        for (let j = i + 1; j < state.elements.length; j++) {
            const a = state.elements[i];
            const b = state.elements[j];
            if (a.type === 'shape_block' || b.type === 'shape_block') continue;
            const overlap = a.x_mm < (b.x_mm + b.w_mm) && (a.x_mm + a.w_mm) > b.x_mm
                && a.y_mm < (b.y_mm + b.h_mm) && (a.y_mm + a.h_mm) > b.y_mm;
            if (overlap) {
                issues.push({ level: 'warn', text: `Solapamiento detectado entre ${a.id} y ${b.id}.` });
            }
        }
    }

    const list = qs('preflightList');
    if (list) {
        list.replaceChildren();
        if (issues.length === 0) {
            const li = document.createElement('li');
            li.className = 'preflight-item is-ok';
            li.textContent = '0 hallazgos Pre-Flight: márgenes 12mm, QR >= 22mm y bloques en orden.';
            list.appendChild(li);
        } else {
            issues.forEach((iss) => {
                const li = document.createElement('li');
                li.className = `preflight-item ${iss.level === 'err' ? 'is-err' : 'is-warn'}`;
                li.textContent = iss.text;
                list.appendChild(li);
            });
        }
    }

    if (applyFixes) {
        renderCanvas();
        syncInspector();
        showToast('Optimización Pre-Flight aplicada en 1 paso reversible (Ctrl+Z).');
    } else {
        showToast(`Pre-Flight completado: ${issues.length} hallazgo(s).`);
    }
}

async function apiFetch(url, options = {}) {
    const headers = Object.assign(
        {
            Accept: 'application/json',
            'X-CSRF-TOKEN': getCsrfToken(),
            'X-Requested-With': 'XMLHttpRequest',
        },
        options.headers || {}
    );
    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }
    const resp = await fetch(url, Object.assign({}, options, { headers, credentials: 'same-origin' }));
    const data = await resp.json().catch(() => ({}));
    return { status: resp.status, ok: resp.ok, data };
}

async function saveTemplate() {
    const endpoints = state.bootstrap?.endpoints || {};
    const titulo = (qs('inputTituloPlantilla')?.value || '').trim();
    if (!titulo) {
        showToast('Ingresa un título para la plantilla.');
        return null;
    }

    const payload = {
        id: state.current?.id || null,
        titulo,
        codigo_tipo_documento: qs('selectTipoDocumento')?.value || 'CONSTANCIA_PARTICIPANTE',
        papel_codigo: qs('selectPapelCodigo')?.value || 'CARTA',
        orientacion: qs('selectOrientacion')?.value || 'H',
        mascara_folio_codigo: qs('selectMascaraFolio')?.value || state.current?.mascara_folio_codigo || 'STANDARD_HEX',
        color_fondo: qs('inputColorFondo')?.value || '#FFFFFF',
        borde_decorativo: Boolean(qs('checkBordeDecorativo')?.checked),
        global_style_json: state.globalStyle,
        schema_json: buildSerializableSchema(),
    };

    const res = await apiFetch(endpoints.guardar || '/api/reconocimientos/v34/plantillas', {
        method: 'POST',
        body: JSON.stringify(payload),
    });

    if (res.status === 423) {
        showToast('Plantilla congelada (HTTP 423): usa "Clonar" para crear una nueva versión editable.');
        return null;
    }

    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'Error al guardar la plantilla.');
        return null;
    }

    const saved = res.data.data || {};
    if (!state.current) {
        state.current = { id: saved.id, id_plantilla: saved.id_plantilla, congelada: 0 };
    } else {
        state.current.id = saved.id || state.current.id;
        state.current.id_plantilla = saved.id_plantilla || state.current.id_plantilla;
    }
    if (qs('badgeIdPlantilla')) qs('badgeIdPlantilla').textContent = 'Guardada';
    await refreshTemplatesList(state.current.id);
    await refreshOperativoState();
    showToast(`Plantilla ${state.current.id_plantilla || ''} guardada correctamente.`);
    return state.current;
}

async function refreshTemplatesList(selectId = null) {
    const endpoints = state.bootstrap?.endpoints || {};
    const res = await apiFetch(endpoints.listar || '/api/reconocimientos/v34/plantillas');
    if (!res.ok || !res.data?.success) return;

    state.plantillas = res.data.plantillas || [];
    populateTemplatesDropdown(selectId || state.current?.id || '');
}

function populateTemplatesDropdown(selectedId = '') {
    const sel = qs('selectPlantillaActiva');
    if (!sel) return;
    sel.replaceChildren();

    const optNew = document.createElement('option');
    optNew.value = '';
    optNew.textContent = '+ Nueva Plantilla Oficial';
    sel.appendChild(optNew);

    state.plantillas.forEach((pl) => {
        const opt = document.createElement('option');
        opt.value = pl.id;
        const lockTag = Number(pl.congelada || 0) === 1 ? ' (Aprobada)' : '';
        opt.textContent = `${pl.titulo}${lockTag}`;
        sel.appendChild(opt);
    });

    const fullLink = qs('linkEstudioPantallaCompleta');
    if (fullLink && state.bootstrap?.endpoints?.estudio_fullscreen) {
        const baseFull = state.bootstrap.endpoints.estudio_fullscreen;
        fullLink.href = selectedId ? `${baseFull}/${encodeURIComponent(selectedId)}` : baseFull;
    }
    sel.value = selectedId || '';
}

async function cloneCurrentTemplate() {
    if (!state.current?.id) {
        showToast('Guarda primero la plantilla antes de clonar.');
        return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(state.current.id)}/clonar`, {
        method: 'POST',
        body: JSON.stringify({}),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudo clonar la plantilla.');
        return;
    }
    const nuevoId = res.data.data?.id;
    await refreshTemplatesList(nuevoId);
    if (nuevoId) {
        await fetchAndLoadTemplate(nuevoId);
    }
    showToast('Plantilla clonada con nuevo id_plantilla y credencial DRM rotada.');
}

async function publishAndFreeze() {
    let target = state.current;
    if (!target?.id) {
        target = await saveTemplate();
        if (!target?.id) return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(target.id)}/publicar`, {
        method: 'POST',
        body: JSON.stringify({ congelar: true }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudo publicar la versión congelada.');
        return;
    }
    await fetchAndLoadTemplate(target.id);
    await refreshTemplatesList(target.id);
    showToast('Versión congelada publicada (inmutable, HTTP 423 ante ediciones).');
}

async function fetchAndLoadTemplate(id) {
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(id)}`);
    if (!res.ok || !res.data?.success) {
        showToast('No se pudo cargar la plantilla seleccionada.');
        return;
    }
    state.versiones = res.data.versiones || [];
    loadTemplateIntoStudio(res.data.plantilla);
}

async function openAssignModal() {
    if (!state.current?.id) {
        showToast('Guarda y publica una versión congelada antes de asignar a convocatoria.');
        return;
    }
    await fetchAndLoadTemplate(state.current.id);
    const selVer = qs('assignVersionId');
    if (selVer) {
        selVer.replaceChildren();
        if (state.versiones.length === 0) {
            const opt = document.createElement('option');
            opt.value = '';
            opt.textContent = '(Publica primero una versión congelada)';
            selVer.appendChild(opt);
        } else {
            state.versiones.forEach((v) => {
                const opt = document.createElement('option');
                opt.value = v.id;
                opt.textContent = `v${v.numero_version} · ${v.publicada_at || v.created_at || v.id}`;
                selVer.appendChild(opt);
            });
        }
    }
    qs('modalAsignarConvocatoria')?.classList.remove('is-hidden');
}

async function confirmAssignConvocatoria() {
    const versionId = qs('assignVersionId')?.value || '';
    if (!state.current?.id || !versionId) {
        showToast('Debes publicar una versión congelada primero.');
        return;
    }
    const endpoints = state.bootstrap?.endpoints || {};
    const res = await apiFetch(endpoints.asignar || '/api/reconocimientos/v34/convocatorias/asignar', {
        method: 'POST',
        body: JSON.stringify({
            codigo_convocatoria: qs('assignConvocatoria')?.value || '',
            codigo_tipo_documento: qs('assignTipoDoc')?.value || '',
            codigo_eje: qs('assignEje')?.value || null,
            plantilla_id: state.current.id,
            plantilla_version_id: versionId,
        }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'Error al asignar la plantilla a la convocatoria.');
        return;
    }
    qs('modalAsignarConvocatoria')?.classList.add('is-hidden');
    showToast('Plantilla asignada oficialmente a la convocatoria.');
}

async function openSandboxPreview() {
    let target = state.current;
    if (!target?.id) {
        target = await saveTemplate();
        if (!target?.id) return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const iframe = qs('iframeSandboxV34');
    if (iframe) {
        iframe.src = `${base}/plantillas/${encodeURIComponent(target.id)}/preview?t=${Date.now()}`;
    }
    qs('modalSandboxPreview')?.classList.remove('is-hidden');
}

async function triggerExport(kind) {
    let target = state.current;
    if (!target?.id) {
        target = await saveTemplate();
        if (!target?.id) return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const suffix = kind === 'pdf' ? 'pdf-protegido' : 'html-protegido';
    window.open(`${base}/plantillas/${encodeURIComponent(target.id)}/${suffix}`, '_blank', 'noopener');
}

function fitZoomToStage() {
    const stage = qs('studioStage');
    if (!stage) return;
    const dim = getSheetDimensionsMm();
    const sheetW = dim.w * MM_TO_PX;
    const sheetH = dim.h * MM_TO_PX;
    const availW = Math.max(280, stage.clientWidth - 48);
    const availH = Math.max(360, stage.clientHeight - 48);
    const ratioW = availW / sheetW;
    const ratioH = availH / sheetH;
    state.zoom = Math.max(0.4, Math.min(1.15, Number(Math.min(ratioW, ratioH).toFixed(2))));
    renderCanvas();
}

function syncDataGridInspector(el) {
    const cat = getOrigenesCatalogo();
    const selSrc = qs('dgSourceSelect');
    if (selSrc) {
        selSrc.replaceChildren();
        (cat.origenes || []).forEach((o) => {
            const opt = document.createElement('option');
            opt.value = o.codigo_origen;
            opt.textContent = o.nombre;
            selSrc.appendChild(opt);
        });
        selSrc.value = el.source_code || 'RESULTADOS_EJE';
    }
    if (qs('dgTitleInput')) qs('dgTitleInput').value = el.title || '';
    if (qs('dgBorderStyle')) qs('dgBorderStyle').value = el.borderStyle || 'horizontal';
    if (qs('dgHeaderBg')) qs('dgHeaderBg').value = el.headerBg || '#11244D';
    if (qs('dgZebraCheck')) qs('dgZebraCheck').checked = el.zebra !== false;

    const list = qs('dgColumnsEditor');
    if (!list) return;
    list.replaceChildren();
    if (!Array.isArray(el.columns)) el.columns = [];

    el.columns.forEach((col, idx) => {
        const row = document.createElement('div');
        row.className = 'dg-col-row';

        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.checked = col.visible !== false;
        chk.title = 'Mostrar u ocultar columna';
        chk.addEventListener('change', () => {
            pushUndoSnapshot();
            col.visible = chk.checked;
            renderCanvas();
        });

        const inp = document.createElement('input');
        inp.type = 'text';
        inp.value = col.label || col.key;
        inp.title = 'Encabezado de la columna';
        inp.addEventListener('input', () => {
            col.label = inp.value;
            renderCanvas();
        });

        const al = document.createElement('select');
        [['left', 'Izq'], ['center', 'Cen'], ['right', 'Der']].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            al.appendChild(o);
        });
        al.value = col.align || 'left';
        al.addEventListener('change', () => {
            pushUndoSnapshot();
            col.align = al.value;
            renderCanvas();
        });

        const btnUp = document.createElement('button');
        btnUp.type = 'button';
        btnUp.className = 'studio-layer-btn';
        btnUp.textContent = '↑';
        btnUp.title = 'Mover arriba';
        btnUp.addEventListener('click', () => {
            if (idx <= 0) return;
            pushUndoSnapshot();
            [el.columns[idx - 1], el.columns[idx]] = [el.columns[idx], el.columns[idx - 1]];
            syncDataGridInspector(el);
            renderCanvas();
        });

        const btnDn = document.createElement('button');
        btnDn.type = 'button';
        btnDn.className = 'studio-layer-btn';
        btnDn.textContent = '↓';
        btnDn.title = 'Mover abajo';
        btnDn.addEventListener('click', () => {
            if (idx >= el.columns.length - 1) return;
            pushUndoSnapshot();
            [el.columns[idx + 1], el.columns[idx]] = [el.columns[idx], el.columns[idx + 1]];
            syncDataGridInspector(el);
            renderCanvas();
        });

        row.append(chk, inp, al, btnUp, btnDn);
        list.appendChild(row);
    });
}

function syncChartInspector(el) {
    const cat = getOrigenesCatalogo();
    const selType = qs('chartTypeSelect');
    if (selType) {
        selType.replaceChildren();
        (cat.tipos_grafico || []).forEach((t) => {
            const opt = document.createElement('option');
            opt.value = t.codigo_tipo_grafico;
            opt.textContent = t.nombre;
            selType.appendChild(opt);
        });
        selType.value = el.chart_type || 'BARRAS_H';
    }
    const selSrc = qs('chartSourceSelect');
    if (selSrc) {
        selSrc.replaceChildren();
        (cat.origenes || []).filter((o) => o.soporta_grafico).forEach((o) => {
            const opt = document.createElement('option');
            opt.value = o.codigo_origen;
            opt.textContent = o.nombre;
            selSrc.appendChild(opt);
        });
        selSrc.value = el.source_code || 'PERFIL_RIASEC';
    }
    if (qs('chartTitleInput')) qs('chartTitleInput').value = el.title || '';
    if (qs('chartPrimaryColor')) qs('chartPrimaryColor').value = el.primaryColor || '#0F766E';
    if (qs('chartAccentColor')) qs('chartAccentColor').value = el.accentColor || '#11244D';
}

function resizeTableElement(el, newRows, newCols) {
    const rCount = Math.max(1, Math.min(12, Number(newRows) || 1));
    const cCount = Math.max(1, Math.min(8, Number(newCols) || 1));
    const currentRows = el.rows || [];
    const nextRows = [];
    for (let r = 0; r < rCount; r++) {
        const prevCells = currentRows[r]?.cells || [];
        const cells = [];
        for (let c = 0; c < cCount; c++) {
            cells.push(prevCells[c] ? deepClone(prevCells[c]) : { type: 'rich_text', text: `Celda ${r + 1},${c + 1}`, token_styles: {} });
        }
        nextRows.push({ cells });
    }
    el.rows = nextRows;
}

function handleAction(action, triggerEl) {
    switch (action) {
        case 'save':
            saveTemplate();
            break;
        case 'undo':
            undo();
            break;
        case 'redo':
            redo();
            break;
        case 'clone':
            cloneCurrentTemplate();
            break;
        case 'publish-freeze':
            publishAndFreeze();
            break;
        case 'open-assign':
            openAssignModal();
            break;
        case 'confirm-assign':
            confirmAssignConvocatoria();
            break;
        case 'preview-sandbox':
            openSandboxPreview();
            break;
        case 'export-pdf':
            triggerExport('pdf');
            break;
        case 'export-html':
            triggerExport('html');
            break;
        case 'run-preflight':
            runPreflight(false);
            break;
        case 'new-template':
            if (qs('selectPlantillaActiva')) qs('selectPlantillaActiva').value = '';
            loadTemplateIntoStudio(null);
            showToast('Nueva plantilla lista para diseñar.');
            break;
        case 'new-template-goto-studio':
            switchSuiteTab('estudio');
            if (qs('selectPlantillaActiva')) qs('selectPlantillaActiva').value = '';
            loadTemplateIntoStudio(null);
            showToast('Nueva plantilla lista en el Estudio Visual.');
            break;
        case 'toggle-grid-2mm':
            qs('studioSheet')?.classList.toggle('is-grid-2mm');
            break;
        case 'toggle-preview-vars':
            state.previewSampleMode = !state.previewSampleMode;
            renderCanvas();
            showToast(state.previewSampleMode ? 'Mostrando datos reales de ejemplo en lienzo.' : 'Mostrando variables dinámicas en lienzo.');
            break;
        case 'load-template-row': {
            const tplId = triggerEl?.dataset?.tplId;
            if (tplId) {
                switchSuiteTab('estudio');
                if (qs('selectPlantillaActiva')) qs('selectPlantillaActiva').value = tplId;
                fetchAndLoadTemplate(tplId);
            }
            break;
        }
        case 'clone-template-row': {
            const tplId = triggerEl?.dataset?.tplId;
            if (tplId) cloneTemplateById(tplId);
            break;
        }
        case 'freeze-template-row': {
            const tplId = triggerEl?.dataset?.tplId;
            if (tplId) freezeTemplateById(tplId);
            break;
        }
        case 'inspect-drm-current':
            if (state.current?.id) inspectDrmKeyById(state.current.id);
            else showToast('Selecciona o guarda una plantilla primero.');
            break;
        case 'inspect-drm-row': {
            const tplId = triggerEl?.dataset?.tplId;
            if (tplId) inspectDrmKeyById(tplId);
            break;
        }
        case 'save-signers':
            savePlantillaSigners();
            break;
        case 'confirm-assign-tab':
            confirmAssignFromTab();
            break;
        case 'emit-batch':
            emitRecognitionBatch();
            break;
        case 'open-rectify-modal': {
            const emId = triggerEl?.dataset?.emisionId || '';
            const folio = triggerEl?.dataset?.folio || '';
            if (qs('rectificarEmisionId')) qs('rectificarEmisionId').value = emId;
            if (qs('rectificarMotivoInput')) qs('rectificarMotivoInput').value = '';
            if (qs('rectificarFolioSubtitle')) qs('rectificarFolioSubtitle').textContent = `Folio original: ${folio}`;
            qs('modalRectificarEmisionV34')?.classList.remove('is-hidden');
            break;
        }
        case 'confirm-rectify':
            confirmRectification();
            break;
        case 'verify-qr-inline':
            verifyFolioInline();
            break;
        case 'refresh-operativo':
            refreshOperativoState(true);
            break;
        case 'optimize-all':
            runPreflight(true);
            break;
        case 'zoom-in':
            state.zoom = Math.min(1.6, Number((state.zoom + 0.1).toFixed(2)));
            renderCanvas();
            break;
        case 'zoom-out':
            state.zoom = Math.max(0.35, Number((state.zoom - 0.1).toFixed(2)));
            renderCanvas();
            break;
        case 'zoom-fit':
            fitZoomToStage();
            break;
        case 'toggle-inspector': {
            const insp = qs('studioInspector');
            if (!insp) break;
            if (window.innerWidth < 1024) {
                insp.classList.toggle('is-drawer-open');
            } else {
                insp.classList.toggle('is-collapsed');
            }
            break;
        }
        case 'close-inspector': {
            const insp = qs('studioInspector');
            insp?.classList.remove('is-drawer-open');
            if (window.innerWidth >= 1024 && window.innerWidth < 1440) {
                insp?.classList.add('is-collapsed');
            }
            break;
        }
        case 'close-modal': {
            const modalId = triggerEl?.dataset?.modalId;
            if (modalId) qs(modalId)?.classList.add('is-hidden');
            break;
        }
        case 'add-datagrid': {
            pushUndoSnapshot();
            const cat = getOrigenesCatalogo();
            const defaultSrc = (cat.origenes || [])[0];
            const cols = (defaultSrc?.columnas || [
                { key: 'eje', label: 'Eje Temático', align: 'left', visible: true },
                { key: 'puntaje', label: 'Puntaje', align: 'center', visible: true },
                { key: 'nivel', label: 'Nivel de Desempeño', align: 'left', visible: true },
            ]).map((c) => ({ key: c.key, label: c.label, align: c.align || 'left', visible: c.visible !== false }));

            const el = {
                id: uid('dg'),
                type: 'data_grid',
                name: 'Tabla de Datos',
                x_mm: 16,
                y_mm: 64,
                w_mm: 184,
                h_mm: 70,
                z_index: state.elements.length + 5,
                source_code: defaultSrc?.codigo_origen || 'RESULTADOS_EJE',
                title: defaultSrc?.nombre || 'Resultados por Eje Temático',
                borderStyle: 'horizontal',
                zebra: true,
                headerBg: '#11244D',
                headerColor: '#FFFFFF',
                columns: cols,
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-chart': {
            pushUndoSnapshot();
            const el = {
                id: uid('cht'),
                type: 'chart_block',
                name: 'Gráfico de Datos',
                x_mm: 16,
                y_mm: 138,
                w_mm: 184,
                h_mm: 78,
                z_index: state.elements.length + 5,
                chart_type: 'BARRAS_H',
                source_code: 'PERFIL_RIASEC',
                title: 'Perfil Orientativo de Áreas de Interés',
                primaryColor: '#0F766E',
                accentColor: '#11244D',
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-image':
        case 'replace-image': {
            const inp = qs('inputUploadImagenStudio');
            if (inp) {
                inp.dataset.mode = action;
                inp.click();
            }
            break;
        }
        case 'add-line': {
            pushUndoSnapshot();
            const el = {
                id: uid('lin'),
                type: 'line',
                name: 'Línea Institucional',
                x_mm: 18,
                y_mm: 48,
                w_mm: 180,
                h_mm: 2,
                z_index: state.elements.length + 5,
                color: '#0F766E',
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-button': {
            pushUndoSnapshot();
            const el = {
                id: uid('btn'),
                type: 'button',
                name: 'Botón de Enlace',
                x_mm: 60,
                y_mm: 120,
                w_mm: 90,
                h_mm: 13,
                z_index: state.elements.length + 5,
                text: 'Abrir Portal Oficial',
                url: '{{correo.enlace_accion}}',
                bgColor: '#0F766E',
                textColor: '#FFFFFF',
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'toggle-layers': {
            qs('studioLayersPanel')?.classList.toggle('is-collapsed');
            setTimeout(() => fitZoomToStage(), 120);
            break;
        }
        case 'toggle-wide': {
            document.documentElement.classList.toggle('sidebar-is-collapsed');
            setTimeout(() => fitZoomToStage(), 180);
            break;
        }
        case 'dg-add-column': {
            const el = getSelectedElement();
            if (!el || el.type !== 'data_grid') return;
            const cat = getOrigenesCatalogo();
            const src = (cat.origenes || []).find((o) => o.codigo_origen === el.source_code);
            const existentes = new Set((el.columns || []).map((c) => c.key));
            const faltante = (src?.columnas || []).find((c) => !existentes.has(c.key));
            pushUndoSnapshot();
            if (faltante) {
                el.columns.push({ key: faltante.key, label: faltante.label, align: faltante.align || 'left', visible: true });
            } else {
                const idx = (el.columns?.length || 0) + 1;
                el.columns.push({ key: `col_${idx}`, label: `Columna ${idx}`, align: 'left', visible: true });
            }
            syncDataGridInspector(el);
            renderCanvas();
            break;
        }
        case 'activate-template-row': {
            const tplId = triggerEl?.dataset?.tplId;
            if (!tplId) return;
            apiFetch(`/api/reconocimientos/v34/plantillas/${encodeURIComponent(tplId)}/activar`, {
                method: 'POST',
                body: JSON.stringify({}),
            }).then((res) => {
                if (res?.success) {
                    showToast('Plantilla activada como diseño vigente.', 'success');
                    refreshSuiteData(false);
                } else {
                    showToast(res?.message || 'No fue posible activar la plantilla.', 'error');
                }
            });
            break;
        }
        case 'add-text': {
            pushUndoSnapshot();
            const el = {
                id: uid('txt'),
                type: 'text_block',
                x_mm: 24,
                y_mm: 52,
                w_mm: 160,
                h_mm: 16,
                z_index: state.elements.length + 5,
                align: 'left',
                text: 'Nuevo bloque de texto {{destinatario.nombre_completo}}',
                token_styles: {},
                shrink_to_fit: true,
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-table':
        case 'add-table-clean': {
            pushUndoSnapshot();
            const el = {
                id: uid('tbl'),
                type: 'table_block',
                x_mm: 24,
                y_mm: 96,
                w_mm: 210,
                h_mm: 28,
                z_index: state.elements.length + 5,
                border_mode: action === 'add-table-clean' ? 'none' : 'all',
                border_style: 'solid',
                border_width_mm: 0.35,
                border_color_outer: '#1B396A',
                border_color_inner: '#94A3B8',
                cell_padding_mm: 2,
                rows: [
                    {
                        cells: [
                            { type: 'rich_text', text: '{{plantel.nombre_oficial}}', token_styles: {} },
                            { type: 'rich_text', text: '{{eje.nombre}}', token_styles: {} },
                            { type: 'qr', text: '' },
                        ],
                    },
                    {
                        cells: [
                            { type: 'logo', label: 'LOGO ITNN' },
                            { type: 'rich_text', text: '{{registro.folio_principal}}', token_styles: {} },
                            { type: 'rich_text', text: '{{registro.fecha_emision}}', token_styles: {} },
                        ],
                    },
                ],
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            state.activeCell = { row: 0, col: 0 };
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-qr': {
            pushUndoSnapshot();
            const el = {
                id: uid('qr'),
                type: 'qr_block',
                x_mm: 224,
                y_mm: 146,
                w_mm: 28,
                h_mm: 28,
                z_index: state.elements.length + 5,
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-signature': {
            pushUndoSnapshot();
            const director = state.bootstrap?.director_vigente || {};
            const el = {
                id: uid('sig'),
                type: 'signature_block',
                x_mm: 86,
                y_mm: 146,
                w_mm: 105,
                h_mm: 30,
                z_index: state.elements.length + 5,
                nombre: director.nombre_completo || 'Dirección General ITNN',
                cargo: director.cargo || 'Director del Instituto Tecnológico del Norte de Nayarit',
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'add-shape': {
            pushUndoSnapshot();
            const el = {
                id: uid('shp'),
                type: 'shape_block',
                x_mm: 24,
                y_mm: 58,
                w_mm: 230,
                h_mm: 1.5,
                z_index: 4,
                fill: '#D4AF37',
                locked: false,
            };
            state.elements.push(el);
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'duplicate': {
            const el = getSelectedElement();
            if (!el) break;
            pushUndoSnapshot();
            const copy = deepClone(el);
            copy.id = uid(el.type.slice(0, 3));
            copy.x_mm = Number(copy.x_mm) + 6;
            copy.y_mm = Number(copy.y_mm) + 6;
            copy.locked = false;
            state.elements.push(copy);
            state.selectedId = copy.id;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'delete': {
            const el = getSelectedElement();
            if (!el || el.locked) break;
            pushUndoSnapshot();
            state.elements = state.elements.filter((x) => x.id !== el.id);
            state.selectedId = null;
            renderCanvas();
            syncInspector();
            break;
        }
        case 'toggle-lock': {
            const el = getSelectedElement();
            if (!el) break;
            pushUndoSnapshot();
            el.locked = !el.locked;
            renderCanvas();
            showToast(el.locked ? 'Elemento bloqueado.' : 'Elemento desbloqueado.');
            break;
        }
        case 'layer-up': {
            const el = getSelectedElement();
            if (!el) break;
            pushUndoSnapshot();
            el.z_index = Number(el.z_index || 1) + 1;
            renderCanvas();
            break;
        }
        case 'layer-down': {
            const el = getSelectedElement();
            if (!el) break;
            pushUndoSnapshot();
            el.z_index = Math.max(1, Number(el.z_index || 1) - 1);
            renderCanvas();
            break;
        }
        case 'apply-token-style': {
            const el = getSelectedElement();
            const tok = qs('selectTokenInBlock')?.value || '';
            if (!el || !tok) break;
            pushUndoSnapshot();
            const styleObj = {
                font_family: qs('tokenFontFamily')?.value || '',
                font_size_pt: qs('tokenFontSize')?.value ? Number(qs('tokenFontSize').value) : null,
                color: qs('tokenColor')?.value || '#1B396A',
                bg_color: qs('tokenBgColor')?.value || '#FFFFFF',
                bold: Boolean(qs('tokenBold')?.checked),
                italic: Boolean(qs('tokenItalic')?.checked),
                underline: Boolean(qs('tokenUnderline')?.checked),
                uppercase: Boolean(qs('tokenUppercase')?.checked),
            };
            if (el.type === 'text_block') {
                el.token_styles = el.token_styles || {};
                el.token_styles[tok] = styleObj;
            } else if (el.type === 'table_block') {
                const cell = el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col];
                if (cell) {
                    cell.token_styles = cell.token_styles || {};
                    cell.token_styles[tok] = styleObj;
                }
            }
            state.selectedTokenKey = tok;
            renderCanvas();
            showToast(`Formato individual aplicado a ${tok}.`);
            break;
        }
        default:
            break;
    }
}

function switchSuiteTab(tabId) {
    document.querySelectorAll('[data-studio-suite-tab]').forEach((btn) => {
        const active = btn.dataset.studioSuiteTab === tabId;
        btn.classList.toggle('bs-tab-active', active);
        btn.classList.toggle('bs-tab-inactive', !active);
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });
    document.querySelectorAll('[data-studio-suite-panel]').forEach((panel) => {
        const active = panel.dataset.studioSuitePanel === tabId;
        panel.classList.toggle('hidden', !active);
    });
    if (tabId === 'estudio') {
        renderCanvas();
    }
}

function createCell(text, cls = 'p-3') {
    const td = document.createElement('td');
    td.className = cls;
    td.textContent = String(text ?? '');
    return td;
}

function renderSuiteOperationalTables() {
    const bs = state.bootstrap || {};
    const tiposMap = {};
    (bs.catalogos?.tipos_documento || []).forEach((t) => {
        tiposMap[t.codigo_tipo_documento] = t.nombre;
    });

    if (qs('badgeTotalPlantillasSuite')) qs('badgeTotalPlantillasSuite').textContent = `${state.plantillas.length} plantillas`;
    if (qs('badgeTotalAsignacionesSuite')) qs('badgeTotalAsignacionesSuite').textContent = `${(bs.asignaciones_convocatoria || []).length} asignadas`;
    if (qs('badgeTotalEmisionesSuite')) qs('badgeTotalEmisionesSuite').textContent = `${(bs.emisiones_recientes || []).length} emitidas`;

    // 1. Tabla Biblioteca de Plantillas
    const tbBib = qs('tbodyBibliotecaPlantillasV34');
    if (tbBib) {
        tbBib.replaceChildren();
        if (state.plantillas.length === 0) {
            const tr = document.createElement('tr');
            const td = createCell('No hay plantillas registradas aún. Crea una nueva en el Estudio Visual.', 'p-6 text-center ri-text-soft');
            td.colSpan = 5;
            tr.appendChild(td);
            tbBib.appendChild(tr);
        } else {
            const catFiltro = state.libCategoriaFiltro || 'TODAS';
            const buscaTxt = String(qs('inputBuscarBibliotecaPlantillas')?.value || '').trim().toLowerCase();
            const filtradas = state.plantillas.filter((pl) => {
                const tipo = String(pl.codigo_tipo_documento || '').toUpperCase();
                if (catFiltro === 'KARDEX' && !tipo.includes('KARDEX')) return false;
                if (catFiltro === 'CORREOS' && !tipo.startsWith('CORREO_')) return false;
                if (catFiltro === 'RECONOCIMIENTOS' && !(tipo.includes('DIPLOMA') || tipo.includes('RECONOCIMIENTO') || tipo.includes('PREMIO') || tipo.includes('MENCION') || tipo.includes('PASE'))) return false;
                if (catFiltro === 'CONSTANCIAS' && !(tipo.includes('CONSTANCIA') || tipo.includes('OFICIO') || tipo.includes('CARTA'))) return false;
                if (buscaTxt && !`${pl.titulo || ''} ${tiposMap[tipo] || tipo}`.toLowerCase().includes(buscaTxt)) return false;
                return true;
            });

            filtradas.forEach((pl) => {
                const tr = document.createElement('tr');
                const tdInfo = document.createElement('td');
                tdInfo.className = 'p-3';
                const tTitle = document.createElement('div');
                tTitle.className = 'font-bold text-slate-900 dark:text-white';
                tTitle.textContent = pl.titulo || 'Plantilla Oficial';
                tdInfo.append(tTitle);

                const tdTipo = createCell(tiposMap[pl.codigo_tipo_documento] || pl.codigo_tipo_documento || '', 'p-3 font-semibold');
                const orientTxt = (pl.orientacion || 'H') === 'H' ? 'Horizontal' : 'Vertical';
                const tdFmt = createCell(`${pl.papel_codigo || 'CARTA'} · ${orientTxt}`, 'p-3 text-center');

                const tdEst = document.createElement('td');
                tdEst.className = 'p-3 text-center';
                const esActiva = String(pl.estado_codigo || '').toUpperCase() === 'ACTIVA';
                const frozen = Number(pl.congelada || 0) === 1;
                const bEst = document.createElement('span');
                bEst.className = `ri-badge ${esActiva ? 'ri-badge-accent' : 'ri-badge-gold'} text-[10px] font-bold`;
                bEst.textContent = esActiva ? 'Activa (Vigente)' : (frozen ? 'Aprobada' : 'En edición');
                tdEst.appendChild(bEst);

                const tdAcc = document.createElement('td');
                tdAcc.className = 'p-3 text-center whitespace-nowrap';
                const wrap = document.createElement('div');
                wrap.className = 'flex items-center justify-center gap-1.5 flex-wrap';

                const btnEdit = document.createElement('button');
                btnEdit.type = 'button';
                btnEdit.className = 'ri-btn ri-btn-primary text-[11px] px-2.5 py-1 font-bold cursor-pointer';
                btnEdit.dataset.studioAction = 'load-template-row';
                btnEdit.dataset.tplId = pl.id;
                btnEdit.textContent = frozen ? 'Ver' : 'Diseñar';

                const btnActivar = document.createElement('button');
                btnActivar.type = 'button';
                btnActivar.className = `ri-btn ${esActiva ? 'ri-btn-outline opacity-60' : 'ri-btn-outline'} text-[11px] px-2.5 py-1 font-bold cursor-pointer`;
                btnActivar.dataset.studioAction = 'activate-template-row';
                btnActivar.dataset.tplId = pl.id;
                btnActivar.textContent = esActiva ? 'Vigente' : 'Activar';

                const btnClone = document.createElement('button');
                btnClone.type = 'button';
                btnClone.className = 'ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer';
                btnClone.dataset.studioAction = 'clone-template-row';
                btnClone.dataset.tplId = pl.id;
                btnClone.textContent = 'Duplicar';

                wrap.append(btnEdit, btnActivar, btnClone);

                if (bs.puede_consultar_drm) {
                    const btnDrm = document.createElement('button');
                    btnDrm.type = 'button';
                    btnDrm.className = 'ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer';
                    btnDrm.dataset.studioAction = 'inspect-drm-row';
                    btnDrm.dataset.tplId = pl.id;
                    btnDrm.textContent = 'Clave de Edición';
                    wrap.appendChild(btnDrm);
                }

                tdAcc.appendChild(wrap);
                tr.append(tdInfo, tdTipo, tdFmt, tdEst, tdAcc);
                tbBib.appendChild(tr);
            });
        }
    }

    // 2. Selectores de Firmantes (Slots 1-4) y Versiones Publicadas
    const selSignerTpl = qs('signerPlantillaSelect');
    if (selSignerTpl) {
        const prev = selSignerTpl.value;
        selSignerTpl.replaceChildren();
        state.plantillas.forEach((pl) => {
            const opt = document.createElement('option');
            opt.value = pl.id;
            opt.textContent = `${pl.titulo} (${pl.id_plantilla})`;
            selSignerTpl.appendChild(opt);
        });
        if (prev && state.plantillas.some((p) => p.id === prev)) selSignerTpl.value = prev;
    }

    const autoridades = bs.autoridades_firmantes || [];
    ['signerSlot1', 'signerSlot2', 'signerSlot3', 'signerSlot4'].forEach((slotId, idx) => {
        const sel = qs(slotId);
        if (!sel) return;
        sel.replaceChildren();
        if (idx > 0) {
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = '— Sin firmante en este espacio —';
            sel.appendChild(emptyOpt);
        }
        autoridades.forEach((au) => {
            const opt = document.createElement('option');
            opt.value = au.id;
            opt.textContent = `${au.nombre_completo} · ${au.cargo_oficial}`;
            sel.appendChild(opt);
        });
    });
    syncSignerSlotsForSelectedTemplate();

    const selTabVer = qs('tabAssignVersion');
    if (selTabVer) {
        selTabVer.replaceChildren();
        const plsById = {};
        state.plantillas.forEach((p) => { plsById[p.id] = p; });
        (bs.versiones || []).forEach((v) => {
            const pl = plsById[v.plantilla_id];
            const opt = document.createElement('option');
            opt.value = `${v.plantilla_id}|${v.id}`;
            opt.textContent = `${pl ? pl.titulo : v.id_plantilla_snapshot} · Versión v${v.numero_version}`;
            selTabVer.appendChild(opt);
        });
    }

    // 3. Tabla de Asignaciones a Convocatoria
    const tbAsig = qs('tbodyAsignacionesConvV34');
    if (tbAsig) {
        tbAsig.replaceChildren();
        const asigs = bs.asignaciones_convocatoria || [];
        if (asigs.length === 0) {
            const tr = document.createElement('tr');
            const td = createCell('No hay plantillas vinculadas aún a la convocatoria.', 'p-5 text-center ri-text-soft');
            td.colSpan = 5;
            tr.appendChild(td);
            tbAsig.appendChild(tr);
        } else {
            const plsById = {};
            state.plantillas.forEach((p) => { plsById[p.id] = p; });
            asigs.forEach((a) => {
                const tr = document.createElement('tr');
                const pl = plsById[a.plantilla_id];
                tr.append(
                    createCell(a.codigo_convocatoria || '', 'p-3 font-bold'),
                    createCell(tiposMap[a.codigo_tipo_documento] || a.codigo_tipo_documento || '', 'p-3'),
                    createCell(a.codigo_eje || 'General (Todos)', 'p-3 text-center'),
                    createCell(pl ? `${pl.titulo} (${pl.id_plantilla})` : (a.plantilla_titulo || a.id_plantilla || ''), 'p-3 font-semibold'),
                    createCell(a.asignado_at || '', 'p-3 text-center font-mono text-[11px]')
                );
                tbAsig.appendChild(tr);
            });
        }
    }

    // 4. Selector de Lotes, Tarjetas Libro Maestro, Hojas y Emisiones
    const selLoteAsig = qs('loteConvPlantillaSelect');
    if (selLoteAsig) {
        selLoteAsig.replaceChildren();
        const plsById = {};
        state.plantillas.forEach((p) => { plsById[p.id] = p; });
        (bs.asignaciones_convocatoria || []).forEach((a) => {
            const pl = plsById[a.plantilla_id];
            const opt = document.createElement('option');
            opt.value = a.id;
            opt.textContent = `${a.codigo_convocatoria} · ${tiposMap[a.codigo_tipo_documento] || a.codigo_tipo_documento}${a.codigo_eje ? ` (${a.codigo_eje})` : ''} — ${pl ? pl.titulo : ''}`;
            selLoteAsig.appendChild(opt);
        });
    }

    const hojas = bs.hojas_libro_maestro || [];
    const emisiones = bs.emisiones_recientes || [];
    const hojaActiva = hojas[0] || null;
    if (qs('resumenLibroActivo')) qs('resumenLibroActivo').textContent = hojaActiva ? (hojaActiva.codigo_libro || 'Libro 01') : 'Libro 2027';
    if (qs('resumenHojaActual')) qs('resumenHojaActual').textContent = hojaActiva ? `Hoja ${String(hojaActiva.numero_hoja || 1).padStart(3, '0')}` : 'Hoja 001';
    if (qs('resumenRegistrosHoja')) qs('resumenRegistrosHoja').textContent = hojaActiva ? `${hojaActiva.registros_ocupados || 0} / ${hojaActiva.capacidad_maxima || 25} registros` : '0 / 25 registros';
    if (qs('resumenTotalEmitidos')) {
        const vigentes = emisiones.filter((e) => (e.estado_codigo || 'VIGENTE') === 'VIGENTE').length;
        qs('resumenTotalEmitidos').textContent = String(vigentes);
    }

    const tbHojas = qs('tbodyHojasLibroMaestroV34');
    if (tbHojas) {
        tbHojas.replaceChildren();
        if (hojas.length === 0) {
            const tr = document.createElement('tr');
            const td = createCell('Aún no se han abierto hojas en el Libro Maestro. Al emitir el primer lote se abrirá automáticamente la Hoja 001 (capacidad 25 registros).', 'p-5 text-center ri-text-soft');
            td.colSpan = 6;
            tr.appendChild(td);
            tbHojas.appendChild(tr);
        } else {
            hojas.forEach((h) => {
                const tr = document.createElement('tr');
                tr.append(
                    createCell(h.codigo_libro || '', 'p-3 font-mono font-bold'),
                    createCell(tiposMap[h.codigo_tipo_documento] || h.codigo_tipo_documento || '', 'p-3 text-center'),
                    createCell(`Hoja ${String(h.numero_hoja || 1).padStart(3, '0')}`, 'p-3 text-center font-bold'),
                    createCell(`${h.registros_ocupados || 0} / ${h.capacidad_maxima || 25}`, 'p-3 text-center font-mono'),
                    createCell(h.estado_codigo || 'ABIERTA', 'p-3 text-center font-bold'),
                    createCell(h.hash_cierre_hoja ? String(h.hash_cierre_hoja).slice(0, 18) + '…' : 'En curso', 'p-3 font-mono text-[11px]')
                );
                tbHojas.appendChild(tr);
            });
        }
    }

    const tbEm = qs('tbodyEmisionesRecientesV34');
    if (tbEm) {
        tbEm.replaceChildren();
        if (emisiones.length === 0) {
            const tr = document.createElement('tr');
            const td = createCell('No hay documentos emitidos todavía. Utiliza el formulario superior para emitir un lote oficial.', 'p-5 text-center ri-text-soft');
            td.colSpan = 5;
            tr.appendChild(td);
            tbEm.appendChild(tr);
        } else {
            emisiones.forEach((em) => {
                const tr = document.createElement('tr');
                const tdFolio = document.createElement('td');
                tdFolio.className = 'p-3';
                const fMain = document.createElement('div');
                fMain.className = 'font-mono font-bold text-slate-900 dark:text-white';
                fMain.textContent = em.folio_principal || '';
                const fQr = document.createElement('div');
                fQr.className = 'font-mono text-[11px] text-teal-700 dark:text-teal-300';
                fQr.textContent = `QR: ${em.codigo_corto_qr || ''}`;
                tdFolio.append(fMain, fQr);

                const tdPos = createCell(`${em.codigo_libro || 'L01'} · H-${em.numero_hoja || 1} · R-${em.numero_registro || 1}`, 'p-3 text-center font-mono text-[11px]');

                const tdBen = document.createElement('td');
                tdBen.className = 'p-3';
                const bNom = document.createElement('div');
                bNom.className = 'font-bold text-slate-900 dark:text-white';
                bNom.textContent = em.destinatario_nombre || '';
                const bPl = document.createElement('div');
                bPl.className = 'text-[11px] ri-text-soft';
                bPl.textContent = em.nombre_plantel_snapshot || em.clave_plantel_snapshot || '';
                tdBen.append(bNom, bPl);

                const est = (em.estado_codigo || 'VIGENTE').toUpperCase();
                const tdEst = document.createElement('td');
                tdEst.className = 'p-3 text-center';
                const badge = document.createElement('span');
                badge.className = `ri-badge ${est === 'VIGENTE' ? 'ri-badge-accent' : 'ri-badge-gold'} text-[10px] font-bold`;
                badge.textContent = est;
                tdEst.appendChild(badge);

                const tdAcc = document.createElement('td');
                tdAcc.className = 'p-3 text-center whitespace-nowrap';
                const wrap = document.createElement('div');
                wrap.className = 'flex items-center justify-center gap-1.5 flex-wrap';

                if (em.url_descarga_firmada) {
                    const aPdf = document.createElement('a');
                    aPdf.href = em.url_descarga_firmada;
                    aPdf.target = '_blank';
                    aPdf.rel = 'noopener';
                    aPdf.className = 'ri-btn ri-btn-primary text-[11px] px-2.5 py-1 font-bold';
                    aPdf.textContent = 'PDF DRM';
                    wrap.appendChild(aPdf);
                }
                if (em.url_verificacion_qr) {
                    const aQr = document.createElement('a');
                    aQr.href = em.url_verificacion_qr;
                    aQr.target = '_blank';
                    aQr.rel = 'noopener';
                    aQr.className = 'ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold';
                    aQr.textContent = 'Verificar QR';
                    wrap.appendChild(aQr);
                }
                if (bs.puede_rectificar && est === 'VIGENTE') {
                    const btnRec = document.createElement('button');
                    btnRec.type = 'button';
                    btnRec.className = 'ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer';
                    btnRec.dataset.studioAction = 'open-rectify-modal';
                    btnRec.dataset.emisionId = em.id;
                    btnRec.dataset.folio = em.folio_principal || '';
                    btnRec.textContent = 'Rectificar';
                    wrap.appendChild(btnRec);
                }

                tdAcc.appendChild(wrap);
                tr.append(tdFolio, tdPos, tdBen, tdEst, tdAcc);
                tbEm.appendChild(tr);
            });
        }
    }
}

function syncSignerSlotsForSelectedTemplate() {
    const tplId = qs('signerPlantillaSelect')?.value || '';
    if (!tplId) return;
    const asignados = (state.bootstrap?.firmantes_plantillas || []).filter((f) => f.plantilla_id === tplId);
    [1, 2, 3, 4].forEach((slotNum) => {
        const sel = qs(`signerSlot${slotNum}`);
        if (!sel) return;
        const found = asignados.find((a) => Number(a.slot_numero) === slotNum);
        if (found) {
            sel.value = found.autoridad_id;
        } else if (slotNum > 1) {
            sel.value = '';
        }
    });
}

async function refreshOperativoState(notify = false) {
    const url = state.bootstrap?.endpoints?.resumen_operativo || '/api/reconocimientos/v34/resumen-operativo';
    const res = await apiFetch(url);
    if (!res.ok || !res.data?.success) return;
    state.bootstrap = res.data.data;
    state.plantillas = state.bootstrap.plantillas || [];
    populateTemplatesDropdown(state.current?.id || '');
    renderSuiteOperationalTables();
    if (notify) showToast('Biblioteca, asignaciones y Libro Maestro actualizados.');
}

async function cloneTemplateById(tplId) {
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(tplId)}/clonar`, {
        method: 'POST',
        body: JSON.stringify({}),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudo clonar la plantilla.');
        return;
    }
    const nuevoId = res.data.data?.id;
    await refreshOperativoState();
    if (nuevoId) {
        switchSuiteTab('estudio');
        if (qs('selectPlantillaActiva')) qs('selectPlantillaActiva').value = nuevoId;
        await fetchAndLoadTemplate(nuevoId);
    }
    showToast('Plantilla clonada con nueva clave propietaria DRM.');
}

async function freezeTemplateById(tplId) {
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(tplId)}/publicar`, {
        method: 'POST',
        body: JSON.stringify({ congelar: true }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudo publicar la versión.');
        return;
    }
    await refreshOperativoState();
    if (state.current?.id === tplId) await fetchAndLoadTemplate(tplId);
    showToast('Versión congelada publicada exitosamente.');
}

async function inspectDrmKeyById(tplId) {
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(tplId)}/drm-clave`);
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No autorizado para consultar clave DRM.');
        return;
    }
    if (qs('drmModalPlantillaCode')) qs('drmModalPlantillaCode').textContent = `Plantilla: ${res.data.id_plantilla || ''}`;
    if (qs('drmModalOwnerKey')) qs('drmModalOwnerKey').textContent = res.data.drm_owner_password || '—';
    qs('modalClaveDrmAuditada')?.classList.remove('is-hidden');
}

async function savePlantillaSigners() {
    const tplId = qs('signerPlantillaSelect')?.value || '';
    if (!tplId) {
        showToast('Selecciona una plantilla.');
        return;
    }
    const firmantes = [];
    [1, 2, 3, 4].forEach((slotNum) => {
        const autId = qs(`signerSlot${slotNum}`)?.value || '';
        if (autId) {
            firmantes.push({
                slot_numero: slotNum,
                autoridad_id: autId,
                mostrar_linea: true,
                mostrar_firma: true,
                mostrar_cargo: true,
                escala_firma: 100,
            });
        }
    });
    if (firmantes.length === 0) {
        showToast('Debes elegir al menos 1 autoridad firmante.');
        return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/plantillas/${encodeURIComponent(tplId)}/firmantes`, {
        method: 'PUT',
        body: JSON.stringify({ firmantes }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudieron guardar los firmantes.');
        return;
    }
    await refreshOperativoState();
    showToast('Autoridades firmantes actualizadas en la plantilla.');
}

async function confirmAssignFromTab() {
    const comboVal = qs('tabAssignVersion')?.value || '';
    const [plantillaId, versionId] = comboVal.split('|');
    if (!plantillaId || !versionId) {
        showToast('Selecciona una plantilla con versión publicada.');
        return;
    }
    const endpoints = state.bootstrap?.endpoints || {};
    const res = await apiFetch(endpoints.asignar || '/api/reconocimientos/v34/convocatorias/asignar', {
        method: 'POST',
        body: JSON.stringify({
            codigo_convocatoria: qs('tabAssignConvocatoria')?.value || '',
            codigo_tipo_documento: qs('tabAssignTipoDoc')?.value || '',
            codigo_eje: qs('tabAssignEje')?.value || null,
            plantilla_id: plantillaId,
            plantilla_version_id: versionId,
        }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No fue posible asignar la plantilla a la convocatoria.');
        return;
    }
    await refreshOperativoState();
    showToast('Versión oficial asignada a la convocatoria.');
}

async function emitRecognitionBatch() {
    const convPlId = qs('loteConvPlantillaSelect')?.value || '';
    if (!convPlId) {
        showToast('Selecciona una asignación de convocatoria para emitir el lote.');
        return;
    }
    const btn = qs('btnEmitirLoteOficial');
    const msg = qs('loteFeedbackMsg');
    if (btn) btn.disabled = true;
    const url = state.bootstrap?.endpoints?.emitir_lote || '/api/reconocimientos/v34/lotes/emitir';
    const res = await apiFetch(url, {
        method: 'POST',
        body: JSON.stringify({
            convocatoria_plantilla_id: convPlId,
            clave_plantel: qs('lotePlantelSelect')?.value || null,
        }),
    });
    if (btn) btn.disabled = false;
    if (msg) {
        msg.classList.remove('hidden');
        if (res.ok && res.data?.success) {
            const lote = res.data.lote || {};
            msg.className = 'p-3 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300';
            msg.textContent = `Lote emitido en Libro Maestro: ${lote.emitidos ?? 0} documento(s) generados con DRM AES-256 (omitidos por unicidad: ${lote.omitidos ?? 0}).`;
            await refreshOperativoState();
        } else {
            msg.className = 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-300';
            msg.textContent = res.data?.message || 'No fue posible emitir el lote en este momento.';
        }
    }
}

async function confirmRectification() {
    const emisionId = qs('rectificarEmisionId')?.value || '';
    const motivo = (qs('rectificarMotivoInput')?.value || '').trim();
    if (!emisionId || motivo.length < 8) {
        showToast('El motivo de rectificación debe tener al menos 8 caracteres.');
        return;
    }
    const base = state.bootstrap?.endpoints?.base_api || '/api/reconocimientos/v34';
    const res = await apiFetch(`${base}/emisiones/${encodeURIComponent(emisionId)}/rectificar`, {
        method: 'POST',
        body: JSON.stringify({ motivo }),
    });
    if (!res.ok || !res.data?.success) {
        showToast(res.data?.message || 'No se pudo registrar el acta de rectificación.');
        return;
    }
    qs('modalRectificarEmisionV34')?.classList.add('is-hidden');
    await refreshOperativoState();
    showToast(`Acta de rectificación ${res.data.acta?.folio_acta || ''} registrada en el Libro Maestro.`);
}

async function verifyFolioInline() {
    const codigo = (qs('inputVerificarFolioInline')?.value || '').trim();
    const box = qs('resultadoVerificarFolioInline');
    if (!codigo || !box) {
        showToast('Ingresa un folio o código corto QR para verificar.');
        return;
    }
    const baseVer = state.bootstrap?.endpoints?.verificar_api || '/api/public/verificar-documento';
    const res = await apiFetch(`${baseVer}/${encodeURIComponent(codigo)}`);
    box.replaceChildren();
    box.classList.remove('hidden');
    if (res.ok && res.data?.valido && res.data?.documento) {
        const d = res.data.documento;
        box.className = 'p-4 rounded-2xl border border-emerald-300 bg-emerald-50/70 dark:bg-emerald-950/30 text-xs space-y-1.5';
        const h = document.createElement('div');
        h.className = 'font-black text-emerald-800 dark:text-emerald-300 uppercase';
        h.textContent = `Documento Oficial Auténtico · Estado: ${d.estado || 'VIGENTE'}`;
        const p1 = document.createElement('div');
        p1.textContent = `Beneficiario: ${d.destinatario_nombre || ''} · Plantel: ${d.plantel || ''}`;
        const p2 = document.createElement('div');
        p2.className = 'font-mono text-[11px]';
        p2.textContent = `Folio: ${d.folio_principal || codigo} · Libro ${d.libro || ''} · Hoja ${d.hoja || ''} · Reg. ${d.numero_registro || ''}`;
        box.append(h, p1, p2);
    } else {
        box.className = 'p-4 rounded-2xl border border-rose-300 bg-rose-50/70 dark:bg-rose-950/30 text-xs font-bold text-rose-800 dark:text-rose-300';
        box.textContent = res.data?.mensaje || 'No se localizó un documento vigente con el folio o código proporcionado.';
    }
}

function bindGlobalEventsOnce() {
    if (globalEventsBound) return;
    globalEventsBound = true;

    document.addEventListener('click', (ev) => {
        if (!qs('studioV34App')) return;

        const suiteTabBtn = ev.target.closest('[data-studio-suite-tab]');
        if (suiteTabBtn) {
            switchSuiteTab(suiteTabBtn.dataset.studioSuiteTab);
            return;
        }

        const tabBtn = ev.target.closest('[data-ribbon-tab]');
        if (tabBtn) {
            const target = tabBtn.dataset.ribbonTab;
            document.querySelectorAll('[data-ribbon-tab]').forEach((b) => {
                const active = b.dataset.ribbonTab === target;
                b.classList.toggle('is-active', active);
                b.setAttribute('aria-selected', active ? 'true' : 'false');
            });
            document.querySelectorAll('[data-ribbon-panel]').forEach((p) => {
                p.classList.toggle('is-active', p.dataset.ribbonPanel === target);
            });
            return;
        }

        const catBtn = ev.target.closest('[data-dyn-cat]');
        if (catBtn) {
            state.activeDynCategory = catBtn.dataset.dynCat;
            document.querySelectorAll('[data-dyn-cat]').forEach((b) => {
                b.classList.toggle('is-active', b.dataset.dynCat === state.activeDynCategory);
            });
            renderDynamicFieldsStrip();
            return;
        }

        const insertBtn = ev.target.closest('[data-insert-token]');
        if (insertBtn) {
            insertDynamicToken(insertBtn.dataset.insertToken);
            return;
        }

        const actionBtn = ev.target.closest('[data-studio-action]');
        if (actionBtn) {
            handleAction(actionBtn.dataset.studioAction, actionBtn);
            return;
        }

        const tokSpan = ev.target.closest('.dyn-token');
        if (tokSpan && tokSpan.dataset.token) {
            state.selectedTokenKey = tokSpan.dataset.token;
            const elNode = tokSpan.closest('[data-el-id]');
            if (elNode) state.selectedId = elNode.dataset.elId;
            renderCanvas();
            syncInspector();
            return;
        }

        const cellTd = ev.target.closest('td[data-cell-row]');
        if (cellTd) {
            const elNode = cellTd.closest('[data-el-id]');
            if (elNode) {
                state.selectedId = elNode.dataset.elId;
                state.activeCell = {
                    row: Number(cellTd.dataset.cellRow || 0),
                    col: Number(cellTd.dataset.cellCol || 0),
                };
                renderCanvas();
                syncInspector();
            }
        }
    });

    document.addEventListener('keydown', (ev) => {
        if (!qs('studioV34App')) return;
        const tag = (ev.target?.tagName || '').toLowerCase();
        const isEditingText = tag === 'input' || tag === 'textarea' || tag === 'select' || ev.target?.isContentEditable;

        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's') {
            ev.preventDefault();
            saveTemplate();
            return;
        }
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'z' && !isEditingText) {
            ev.preventDefault();
            undo();
            return;
        }
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'y' && !isEditingText) {
            ev.preventDefault();
            redo();
            return;
        }
        if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'd' && !isEditingText) {
            ev.preventDefault();
            handleAction('duplicate');
            return;
        }
        if (ev.key === 'Delete' && !isEditingText) {
            ev.preventDefault();
            handleAction('delete');
        }
    });
}

function bindInstanceEvents() {
    const appRoot = qs('studioV34App');
    if (!appRoot || appRoot.dataset.boundInstance === '1') return;
    appRoot.dataset.boundInstance = '1';

    qs('signerPlantillaSelect')?.addEventListener('change', syncSignerSlotsForSelectedTemplate);

    // Pointer Events para arrastrar / redimensionar en el lienzo (Móvil, Tablet, Laptop, PC)
    const sheet = qs('studioSheet');
    if (sheet) {
        sheet.addEventListener('pointerdown', (ev) => {
            const elNode = ev.target.closest('[data-el-id]');
            if (!elNode) {
                state.selectedId = null;
                renderCanvas();
                syncInspector();
                return;
            }

            const el = state.elements.find((x) => x.id === elNode.dataset.elId);
            if (!el) return;
            state.selectedId = el.id;
            renderCanvas();
            syncInspector();

            if (el.locked) return;
            const isResize = Boolean(ev.target.closest('[data-resize-handle]'));
            pushUndoSnapshot();
            state.drag = {
                id: el.id,
                mode: isResize ? 'resize' : 'move',
                startX: ev.clientX,
                startY: ev.clientY,
                origX: Number(el.x_mm || 0),
                origY: Number(el.y_mm || 0),
                origW: Number(el.w_mm || 20),
                origH: Number(el.h_mm || 10),
            };
            sheet.setPointerCapture(ev.pointerId);
        });

        sheet.addEventListener('pointermove', (ev) => {
            const rect = sheet.getBoundingClientRect();
            const curX = (ev.clientX - rect.left) / (MM_TO_PX * state.zoom);
            const curY = (ev.clientY - rect.top) / (MM_TO_PX * state.zoom);
            updateTelemetry(Math.max(0, curX), Math.max(0, curY));

            if (!state.drag) return;
            const el = state.elements.find((x) => x.id === state.drag.id);
            if (!el) return;

            const dxMm = (ev.clientX - state.drag.startX) / (MM_TO_PX * state.zoom);
            const dyMm = (ev.clientY - state.drag.startY) / (MM_TO_PX * state.zoom);

            if (state.drag.mode === 'move') {
                el.x_mm = Math.max(0, Number((state.drag.origX + dxMm).toFixed(1)));
                el.y_mm = Math.max(0, Number((state.drag.origY + dyMm).toFixed(1)));
            } else {
                el.w_mm = Math.max(10, Number((state.drag.origW + dxMm).toFixed(1)));
                el.h_mm = Math.max(6, Number((state.drag.origH + dyMm).toFixed(1)));
            }
            renderCanvas();
            syncInspector();
        });

        sheet.addEventListener('pointerup', () => {
            state.drag = null;
        });
    }

    // Cambios de selector de plantilla activa
    qs('selectPlantillaActiva')?.addEventListener('change', (ev) => {
        const val = ev.target.value;
        if (!val) {
            loadTemplateIntoStudio(null);
        } else {
            fetchAndLoadTemplate(val);
        }
    });

    // Cambios de estilo global y hoja
    ['globalFontFamily', 'globalFontSizePt', 'globalTextColor'].forEach((id) => {
        qs(id)?.addEventListener('change', () => {
            pushUndoSnapshot();
            state.globalStyle.font_family = qs('globalFontFamily')?.value || 'Montserrat, sans-serif';
            state.globalStyle.font_size_pt = Number(qs('globalFontSizePt')?.value || 11);
            state.globalStyle.color = qs('globalTextColor')?.value || '#1B396A';
            renderCanvas();
        });
    });

    ['selectPapelCodigo', 'selectOrientacion', 'inputColorFondo', 'checkBordeDecorativo', 'checkGuiasMargen'].forEach((id) => {
        qs(id)?.addEventListener('change', () => {
            renderCanvas();
        });
    });

    // Propiedades de geometría y texto
    ['propX', 'propY', 'propW', 'propH', 'propAlign'].forEach((id) => {
        qs(id)?.addEventListener('change', () => {
            const el = getSelectedElement();
            if (!el || el.locked) return;
            pushUndoSnapshot();
            el.x_mm = Number(qs('propX')?.value || el.x_mm);
            el.y_mm = Number(qs('propY')?.value || el.y_mm);
            el.w_mm = Math.max(5, Number(qs('propW')?.value || el.w_mm));
            el.h_mm = Math.max(5, Number(qs('propH')?.value || el.h_mm));
            el.align = qs('propAlign')?.value || 'left';
            renderCanvas();
        });
    });

    qs('propTextRaw')?.addEventListener('input', (ev) => {
        const el = getSelectedElement();
        if (!el || !['text_block', 'text', 'button'].includes(el.type) || el.locked) return;
        el.text = ev.target.value;
        renderCanvas();
        populateTokenSelector(el.text, el.token_styles || {});
    });

    // PLA-159: Listeners de DataGrid, Gráficos, Imágenes, Capas y Biblioteca
    qs('dgSourceSelect')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'data_grid') return;
        pushUndoSnapshot();
        el.source_code = ev.target.value;
        const cat = getOrigenesCatalogo();
        const src = (cat.origenes || []).find((o) => o.codigo_origen === el.source_code);
        if (src) {
            el.title = src.nombre;
            el.columns = (src.columnas || []).map((c) => ({ key: c.key, label: c.label, align: c.align || 'left', visible: c.visible !== false }));
        }
        syncDataGridInspector(el);
        renderCanvas();
    });

    qs('dgTitleInput')?.addEventListener('input', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'data_grid') return;
        el.title = ev.target.value;
        renderCanvas();
    });

    qs('dgBorderStyle')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'data_grid') return;
        pushUndoSnapshot();
        el.borderStyle = ev.target.value;
        renderCanvas();
    });

    qs('dgHeaderBg')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'data_grid') return;
        pushUndoSnapshot();
        el.headerBg = ev.target.value;
        renderCanvas();
    });

    qs('dgZebraCheck')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'data_grid') return;
        pushUndoSnapshot();
        el.zebra = Boolean(ev.target.checked);
        renderCanvas();
    });

    qs('chartTypeSelect')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'chart_block' && el.type !== 'riasec')) return;
        pushUndoSnapshot();
        el.chart_type = ev.target.value;
        renderCanvas();
    });

    qs('chartSourceSelect')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'chart_block' && el.type !== 'riasec')) return;
        pushUndoSnapshot();
        el.source_code = ev.target.value;
        renderCanvas();
    });

    qs('chartTitleInput')?.addEventListener('input', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'chart_block' && el.type !== 'riasec')) return;
        el.title = ev.target.value;
        renderCanvas();
    });

    qs('chartPrimaryColor')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'chart_block' && el.type !== 'riasec')) return;
        pushUndoSnapshot();
        el.primaryColor = ev.target.value;
        renderCanvas();
    });

    qs('chartAccentColor')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'chart_block' && el.type !== 'riasec')) return;
        pushUndoSnapshot();
        el.accentColor = ev.target.value;
        renderCanvas();
    });

    qs('imgFitSelect')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'image' && el.type !== 'logo')) return;
        pushUndoSnapshot();
        el.fit = ev.target.value;
        renderCanvas();
    });

    qs('imgOpacityRange')?.addEventListener('input', (ev) => {
        const el = getSelectedElement();
        if (!el || (el.type !== 'image' && el.type !== 'logo')) return;
        el.opacity = Math.max(0.1, Math.min(1, Number(ev.target.value) / 100));
        renderCanvas();
    });

    qs('inputUploadImagenStudio')?.addEventListener('change', async (ev) => {
        const file = ev.target.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('archivo', file);
        const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
        try {
            const resp = await fetch('/api/reconocimientos/v34/media/upload', {
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrf, Accept: 'application/json' },
                body: fd,
            });
            const data = await resp.json();
            if (!resp.ok || !data?.success || !data?.url) {
                showToast(data?.message || 'No se pudo subir la imagen.', 'error');
                return;
            }
            pushUndoSnapshot();
            if (ev.target.dataset.mode === 'replace-image') {
                const sel = getSelectedElement();
                if (sel && (sel.type === 'image' || sel.type === 'logo')) {
                    sel.src = data.url;
                    renderCanvas();
                    showToast('Imagen actualizada correctamente.', 'success');
                    return;
                }
            }
            const imgEl = {
                id: uid('img'),
                type: 'image',
                name: file.name.slice(0, 32),
                x_mm: 24,
                y_mm: 36,
                w_mm: 64,
                h_mm: 42,
                z_index: state.elements.length + 5,
                src: data.url,
                fit: 'contain',
                opacity: 1,
                locked: false,
            };
            state.elements.push(imgEl);
            state.selectedId = imgEl.id;
            renderCanvas();
            syncInspector();
            showToast('Imagen agregada a la hoja.', 'success');
        } catch {
            showToast('Error de conexión al subir la imagen.', 'error');
        } finally {
            ev.target.value = '';
        }
    });

    qs('inputBuscarCapaStudio')?.addEventListener('input', () => renderLayersPanel());

    qs('inputBuscarBibliotecaPlantillas')?.addEventListener('input', () => renderSuiteTables());

    qs('filtroCategoriasBiblioteca')?.addEventListener('click', (ev) => {
        const btn = ev.target.closest('[data-lib-cat]');
        if (!btn) return;
        state.libCategoriaFiltro = btn.dataset.libCat || 'TODAS';
        qs('filtroCategoriasBiblioteca')?.querySelectorAll('[data-lib-cat]').forEach((b) => {
            const active = b.dataset.libCat === state.libCategoriaFiltro;
            b.classList.toggle('ri-btn-primary', active);
            b.classList.toggle('ri-btn-outline', !active);
        });
        renderSuiteTables();
    });

    qs('propShrinkToFit')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'text_block') return;
        el.shrink_to_fit = Boolean(ev.target.checked);
    });

    qs('selectTokenInBlock')?.addEventListener('change', (ev) => {
        state.selectedTokenKey = ev.target.value || null;
        const el = getSelectedElement();
        if (!el) return;
        const styles = el.type === 'table_block'
            ? (el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col]?.token_styles || {})
            : (el.token_styles || {});
        populateTokenSelector(el.type === 'table_block' ? (el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col]?.text || '') : (el.text || ''), styles);
        renderCanvas();
    });

    // Propiedades de Tabla / Grid
    ['tblRows', 'tblCols', 'tblBorderMode', 'tblBorderStyle', 'tblBorderWidth', 'tblCellPadding', 'tblColorOuter', 'tblColorInner'].forEach((id) => {
        qs(id)?.addEventListener('change', () => {
            const el = getSelectedElement();
            if (!el || el.type !== 'table_block' || el.locked) return;
            pushUndoSnapshot();
            resizeTableElement(el, qs('tblRows')?.value, qs('tblCols')?.value);
            el.border_mode = qs('tblBorderMode')?.value || 'all';
            el.border_style = qs('tblBorderStyle')?.value || 'solid';
            el.border_width_mm = Math.max(0, Math.min(3, Number(qs('tblBorderWidth')?.value || 0)));
            el.cell_padding_mm = Math.max(0, Math.min(10, Number(qs('tblCellPadding')?.value || 2)));
            el.border_color_outer = qs('tblColorOuter')?.value || '#1B396A';
            el.border_color_inner = qs('tblColorInner')?.value || '#94A3B8';
            renderCanvas();
            syncInspector();
        });
    });

    qs('tblCellType')?.addEventListener('change', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'table_block' || el.locked) return;
        const cell = el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col];
        if (!cell) return;
        pushUndoSnapshot();
        cell.type = ev.target.value;
        if (cell.type === 'logo' && !cell.label) cell.label = 'LOGO ITNN';
        renderCanvas();
        syncInspector();
    });

    qs('tblCellContent')?.addEventListener('input', (ev) => {
        const el = getSelectedElement();
        if (!el || el.type !== 'table_block' || el.locked) return;
        const cell = el.rows?.[state.activeCell.row]?.cells?.[state.activeCell.col];
        if (!cell) return;
        if (cell.type === 'logo') {
            cell.label = ev.target.value;
        } else {
            cell.text = ev.target.value;
        }
        renderCanvas();
    });
}

function populateCatalogSelects() {
    const cats = state.bootstrap?.catalogos || {};
    const fillSelect = (id, rows, valKey, lblKey, keepFirst = false) => {
        const sel = qs(id);
        if (!sel) return;
        const firstOpt = keepFirst && sel.options.length > 0 ? sel.options[0].cloneNode(true) : null;
        sel.replaceChildren();
        if (firstOpt) sel.appendChild(firstOpt);
        (rows || []).forEach((r) => {
            const opt = document.createElement('option');
            opt.value = r[valKey] ?? '';
            opt.textContent = r[lblKey] ?? r[valKey] ?? '';
            sel.appendChild(opt);
        });
    };

    fillSelect('selectTipoDocumento', cats.tipos_documento, 'codigo_tipo_documento', 'nombre');
    fillSelect('assignTipoDoc', cats.tipos_documento, 'codigo_tipo_documento', 'nombre');
    fillSelect('assignConvocatoria', cats.convocatorias, 'codigo_convocatoria', 'nombre');
    fillSelect('assignEje', cats.ejes, 'codigo_eje', 'nombre', true);
    fillSelect('tabAssignTipoDoc', cats.tipos_documento, 'codigo_tipo_documento', 'nombre');
    fillSelect('tabAssignConvocatoria', cats.convocatorias, 'codigo_convocatoria', 'nombre');
    fillSelect('tabAssignEje', cats.ejes, 'codigo_eje', 'nombre', true);
    fillSelect('lotePlantelSelect', cats.planteles, 'clave_plantel', 'nombre', true);
}

export function bootStudioV34() {
    if (qs('screenCatalogoPlantillas')) return;
    if (!qs('studioV34App') || !qs('studioV34BootstrapData')) return;
    const raw = qs('studioV34BootstrapData')?.textContent || '{}';
    try {
        state.bootstrap = JSON.parse(raw);
    } catch {
        state.bootstrap = {};
    }

    state.plantillas = state.bootstrap.plantillas || [];
    bindGlobalEventsOnce();
    populateCatalogSelects();
    populateTemplatesDropdown(state.bootstrap.plantilla_activa?.id || '');
    renderDynamicFieldsStrip();
    bindInstanceEvents();
    renderSuiteOperationalTables();

    loadTemplateIntoStudio(state.bootstrap.plantilla_activa || null);

    if (window.innerWidth < 1280 || qs('studioV34App')?.dataset?.studioMode === 'embedded') {
        fitZoomToStage();
    }
}

document.addEventListener('DOMContentLoaded', bootStudioV34);
window.addEventListener('ri:modulo-cargado', (ev) => {
    if (!ev?.detail?.modulo || ev.detail.modulo === 'plantillas-documentos') {
        bootStudioV34();
    }
});
window.RetoIguana = Object.assign(window.RetoIguana || {}, { EstudioVisualV34: { init: bootStudioV34 } });
