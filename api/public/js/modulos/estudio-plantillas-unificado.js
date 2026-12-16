/**
 * Estudio Unificado de Plantillas Oficiales — Reto Iguana ITNN (PLA-160)
 * Flujo nativo de 2 pantallas (Catálogo Visual con miniaturas -> Diseñador Iconográfico)
 * 100% CSP estricto (cero innerHTML inseguro, cero inline JS, creación nativa de nodos DOM).
 */

const MM_TO_PX = 3.7795275591;

const SAMPLE_PROFILES = {
    template: null,
    real_1: {
        'destinatario.nombre_completo': 'Sofía Ramírez López',
        'destinatario.curp': 'RALS080514MNNRML02',
        'participante.nombre': 'Sofía Ramírez López',
        'participante.curp': 'RALS080514MNNRML02',
        'plantel.nombre_oficial': 'CBTis No. 100 — Tepic, Nayarit',
        'plantel.nombre': 'CBTis No. 100',
        'plantel.subsistema': 'DGETI',
        'registro.folio_principal': 'ITNN-2027-KDX-000001A4',
        'registro.codigo_corto_qr': 'KDX-01A4',
        'registro.libro': '2027',
        'registro.hoja': '001',
        'registro.numero': '04',
        'registro.fecha_emision': '15 de junio de 2027',
        'eje.nombre': 'Matemáticas Aplicadas',
        'certamen.nombre': 'Reto Iguana 2027',
        'institucion.nombre_oficial': 'Instituto Tecnológico del Norte de Nayarit',
        'correo.codigo_mfa': '482910',
        'correo.minutos_vigencia': '15',
        'correo.usuario_acceso': 'sofia.ramirez@cbtis100.edu.mx',
        'correo.clave_temporal': 'Iguana#2027',
        'correo.enlace_accion': 'https://retoiguana.itnn.edu.mx/activar',
        'correo.estado_registro': 'VALIDADO POR COORDINACIÓN',
        'documento.titulo': 'Reconocimiento Oficial de Participación',
        'resultados.resumen': 'Promedio general: 94.5 · Perfil orientativo: Investigativo / Científico',
    },
    real_2: {
        'destinatario.nombre_completo': 'Diego Alejandro Morales Castro',
        'destinatario.curp': 'MOCD081122HNNMRL08',
        'participante.nombre': 'Diego Alejandro Morales Castro',
        'participante.curp': 'MOCD081122HNNMRL08',
        'plantel.nombre_oficial': 'COBAEN Plantel 04 — Ruiz, Nayarit',
        'plantel.nombre': 'COBAEN Plantel 04',
        'plantel.subsistema': 'COBAEN',
        'registro.folio_principal': 'ITNN-2027-DIP-00000012',
        'registro.codigo_corto_qr': 'DIP-0012',
        'registro.libro': '2027',
        'registro.hoja': '001',
        'registro.numero': '12',
        'registro.fecha_emision': '15 de junio de 2027',
        'eje.nombre': 'Pensamiento Computacional',
        'certamen.nombre': 'Reto Iguana 2027',
        'institucion.nombre_oficial': 'Instituto Tecnológico del Norte de Nayarit',
        'correo.codigo_mfa': '915044',
        'correo.minutos_vigencia': '10',
        'correo.usuario_acceso': 'diego.morales@cobaen.edu.mx',
        'correo.clave_temporal': 'Reto#2027',
        'correo.enlace_accion': 'https://retoiguana.itnn.edu.mx/resultados',
        'correo.estado_registro': 'ACREDITADO',
        'documento.titulo': 'Diploma de Primer Lugar',
        'resultados.resumen': 'Promedio general: 97.2 · Perfil orientativo: Realista / Técnico',
    },
    extremo: {
        'destinatario.nombre_completo': 'María Guadalupe de la Concepción Hernández Villavicencio del Rosario',
        'destinatario.curp': 'HEVM080930MNNHVL09',
        'participante.nombre': 'María Guadalupe de la Concepción Hernández Villavicencio del Rosario',
        'participante.curp': 'HEVM080930MNNHVL09',
        'plantel.nombre_oficial': 'Centro de Bachillerato Tecnológico Industrial y de Servicios No. 100 de Tepic, Nayarit',
        'plantel.nombre': 'Centro de Bachillerato Tecnológico Industrial y de Servicios No. 100',
        'plantel.subsistema': 'DGETI / UEMSTIS',
        'registro.folio_principal': '49544E4E-2027-4B4458-000000FF',
        'registro.codigo_corto_qr': 'KDX-00FF',
        'registro.libro': '2027-EXT',
        'registro.hoja': '012',
        'registro.numero': '25',
        'registro.fecha_emision': '29 de noviembre de 2027',
        'eje.nombre': 'Matemáticas Aplicadas y Modelado Numérico Avanzado',
        'certamen.nombre': 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
        'institucion.nombre_oficial': 'Instituto Tecnológico del Norte de Nayarit · TecNM',
        'correo.codigo_mfa': '884219',
        'correo.minutos_vigencia': '120',
        'correo.usuario_acceso': 'maria.hernandez.villavicencio@cbtis100.nayarit.edu.mx',
        'correo.clave_temporal': 'TemporalSuperSegura#2027',
        'correo.enlace_accion': 'https://retoiguana.itnn.edu.mx/verificacion-extendida',
        'correo.estado_registro': 'PENDIENTE DE VALIDACIÓN POR COORDINADOR DE PLANTEL',
        'documento.titulo': 'Reconocimiento Especial de Excelencia Académica Estatal',
        'resultados.resumen': 'Promedio general sobresaliente 99.4 con mención estatal en ciencias exactas',
    },
};

const PAPER_SIZES_MM = {
    CARTA: [215.9, 279.4],
    A4: [210.0, 297.0],
    OFICIO: [215.9, 340.0],
    LEGAL: [215.9, 355.6],
    TABLOIDE: [279.4, 431.8],
    HALF_LETTER: [139.7, 215.9],
};

const st = {
    bootstrap: {},
    plantillas: [],
    libCat: 'TODAS',
    libState: 'ALL',
    libSearch: '',
    currentTpl: null,
    elements: [],
    currentPage: 1,
    totalPages: 1,
    selectedId: null,
    editingId: null,
    dataMode: 'template',
    showGuides: true,
    zoom: 0.85,
    layersMode: 'sections',
    dynCat: 'PARTICIPANTE',
    undoStack: [],
    redoStack: [],
    drag: null,
    sidebarWasCollapsed: false,
    globalBound: false,
};

const qs = (id) => document.getElementById(id);
const deepClone = (v) => JSON.parse(JSON.stringify(v));
const uid = (p) => `${p}_${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 6)}`;

function apiUrl(subPath) {
    const base = (qs('moduloMotorPlantillasV34')?.dataset?.apiBase || '/api/reconocimientos/v34').replace(/\/+$/, '');
    const clean = String(subPath || '').replace(/^\/+/, '');
    return clean ? `${base}/${clean}` : base;
}

function appUrl(subPath) {
    if (!subPath) return '';
    if (/^(https?:|data:|blob:)/i.test(subPath)) return subPath;
    const base = (qs('moduloMotorPlantillasV34')?.dataset?.appBase || '').replace(/\/+$/, '');
    const clean = String(subPath).replace(/^\/+/, '');
    if (base && subPath.startsWith(base)) return subPath;
    return base ? `${base}/${clean}` : `/${clean}`;
}

function getRealStudents() {
    return st.bootstrap?.catalogos?.muestras_estudiantes_reales || [];
}

function getActiveRealStudent(mode) {
    const list = getRealStudents();
    if (mode === 'template' || mode === 'extremo') return null;
    return list.find((s) => s.id === mode) || list[0] || null;
}

function renderSvgMarkupSafely(target, svgString) {
    if (!svgString || !svgString.trim().startsWith('<svg')) return false;
    try {
        const doc = new DOMParser().parseFromString(svgString, 'image/svg+xml');
        const svg = doc.documentElement;
        if (svg && svg.nodeName.toLowerCase() === 'svg') {
            target.appendChild(document.importNode(svg, true));
            return true;
        }
    } catch {
        return false;
    }
    return false;
}

function showToast(msg, type = 'info') {
    const t = qs('studioToast');
    if (!t) return;
    t.textContent = msg;
    t.className = `studio-toast is-${type}`;
    clearTimeout(t._timer);
    t._timer = setTimeout(() => t.classList.add('is-hidden'), 3200);
}

function getCsrf() {
    return document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
}

async function apiJson(url, opts = {}) {
    const res = await fetch(url, {
        credentials: 'same-origin',
        headers: {
            Accept: 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': getCsrf(),
            ...(opts.headers || {}),
        },
        ...opts,
    });
    const data = await res.json().catch(() => ({}));
    return { ok: res.ok, status: res.status, data };
}

function getOrigenesCatalogo() {
    return st.bootstrap?.catalogos?.origenes_datos || { origenes: [], tipos_grafico: [], muestras: {} };
}

function getTiposMap() {
    const map = {};
    (st.bootstrap?.catalogos?.tipos_documento || []).forEach((t) => {
        map[t.codigo_tipo_documento] = t.nombre;
    });
    return map;
}

function getPageDimsMm(papel, orientacion) {
    const base = PAPER_SIZES_MM[String(papel || 'CARTA').toUpperCase()] || PAPER_SIZES_MM.CARTA;
    const isH = String(orientacion || 'V').toUpperCase() === 'H';
    return { w: isH ? base[1] : base[0], h: isH ? base[0] : base[1] };
}

function classifyCategory(tpl) {
    const tipo = String(tpl.codigo_tipo_documento || '').toUpperCase();
    if (tipo.includes('VERIFICADOR')) return 'VERIFICADOR';
    if (tipo.includes('KARDEX')) return 'KARDEX';
    if (tipo.startsWith('CORREO_')) return 'CORREOS';
    if (tipo.includes('AVISO') || tipo.includes('COMUNICADO') || tipo.includes('PUBLICACION') || tipo.includes('NOTICIA')) return 'PUBLICACIONES';
    if (tipo.includes('CONSTANCIA') || tipo.includes('OFICIO') || tipo.includes('CARTA')) return 'CONSTANCIAS';
    return 'RECONOCIMIENTOS';
}

function parseSchema(tpl) {
    let schema = tpl?.schema_json;
    if (typeof schema === 'string') {
        try { schema = JSON.parse(schema); } catch { schema = {}; }
    }
    if (!schema || typeof schema !== 'object' || Array.isArray(schema)) {
        return {};
    }
    return schema;
}

function stripSimpleHtml(raw) {
    return String(raw || '')
        .replace(/<br\s*\/?>/gi, '\n')
        .replace(/<[^>]+>/g, '')
        .replace(/&nbsp;/gi, ' ')
        .replace(/&amp;/gi, '&')
        .replace(/&lt;/gi, '<')
        .replace(/&gt;/gi, '>')
        .replace(/&quot;/gi, '"');
}

function appendRichTextSafely(container, rawHtml, mode) {
    container.replaceChildren();
    const src = String(rawHtml || '');
    if (!/[<>]/.test(src)) {
        appendTextWithPills(container, src, mode, false);
        return;
    }
    const tokenRegex = /(<br\s*\/?>|<\/?(?:strong|b|em|i|u|span)[^>]*>)/gi;
    const parts = src.split(tokenRegex);
    const stack = [container];
    parts.forEach((part) => {
        if (!part) return;
        if (/^<br\s*\/?>$/i.test(part)) {
            stack[stack.length - 1].appendChild(document.createElement('br'));
        } else if (/^<(strong|b)\b/i.test(part)) {
            const el = document.createElement('strong');
            stack[stack.length - 1].appendChild(el);
            stack.push(el);
        } else if (/^<(em|i)\b/i.test(part)) {
            const el = document.createElement('em');
            stack[stack.length - 1].appendChild(el);
            stack.push(el);
        } else if (/^<u\b/i.test(part)) {
            const el = document.createElement('u');
            stack[stack.length - 1].appendChild(el);
            stack.push(el);
        } else if (/^<span\b/i.test(part)) {
            const el = document.createElement('span');
            stack[stack.length - 1].appendChild(el);
            stack.push(el);
        } else if (/^<\/(?:strong|b|em|i|u|span)>$/i.test(part)) {
            if (stack.length > 1) stack.pop();
        } else {
            appendTextWithPills(stack[stack.length - 1], stripSimpleHtml(part), mode, false);
        }
    });
}

function parseElements(tpl) {
    const schema = parseSchema(tpl);
    const arr = Array.isArray(schema?.elements) ? deepClone(schema.elements) : [];
    return arr.map((el, idx) => normalizeElement(el, idx));
}

function normalizeElement(raw, idx = 0) {
    const el = { ...raw };
    el.id = el.id || uid('el');
    el.x_mm = Number(el.x_mm ?? el.x ?? 15);
    el.y_mm = Number(el.y_mm ?? el.y ?? (15 + idx * 12));
    el.w_mm = Number(el.w_mm ?? el.w ?? el.width ?? 80);
    el.h_mm = Number(el.h_mm ?? el.h ?? el.height ?? 14);
    el.z_index = Number(el.z_index ?? el.zIndex ?? (10 + idx));
    if (!el.section) {
        if (el.y_mm < 32) el.section = 'Encabezado';
        else if (el.y_mm > 220) el.section = 'Pie de página';
        else el.section = 'Cuerpo';
    }
    return el;
}

function resolveText(raw, mode) {
    const str = String(raw || '');
    if (mode === 'template') return str;
    const realStu = getActiveRealStudent(mode);
    const prof = realStu?.campos || SAMPLE_PROFILES[mode] || SAMPLE_PROFILES.real_1;
    const merged = {
        ...prof,
        'documento.pagina_actual': String(st.currentPage || 1),
        'documento.total_paginas': String(st.totalPages || 1),
        'documento.paginacion_texto': `Página ${st.currentPage || 1} de ${st.totalPages || 1}`,
        'documento.paginacion_corta': `${st.currentPage || 1} / ${st.totalPages || 1}`,
    };
    return str.replace(/\{\{\s*([a-zA-Z0-9_]+\.[a-zA-Z0-9_]+)\s*\}\}/g, (_, k) => merged[k] ?? `[${k}]`);
}

function getFriendlyTokenLabel(tokenKey) {
    const clean = String(tokenKey || '').replace(/[{}]/g, '').trim();
    const campos = st.bootstrap?.catalogos?.campos_dinamicos || [];
    const found = campos.find((c) => String(c.placeholder_token || '').replace(/[{}]/g, '').trim() === clean);
    if (found?.etiqueta_visible) return found.etiqueta_visible;
    const fallbacks = {
        'destinatario.nombre_completo': 'Nombre completo',
        'destinatario.curp': 'CURP',
        'participante.nombre': 'Nombre completo',
        'participante.curp': 'CURP',
        'plantel.nombre_oficial': 'Plantel',
        'plantel.nombre': 'Plantel',
        'plantel.subsistema': 'Subsistema',
        'institucion.nombre_oficial': 'Institución',
        'certamen.nombre': 'Convocatoria',
        'eje.nombre': 'Eje Temático',
        'registro.folio_principal': 'Folio Oficial',
        'registro.codigo_corto_qr': 'Código QR',
        'correo.codigo_mfa': 'Código de Verificación',
        'correo.enlace_accion': 'Enlace de Acción',
        'correo.minutos_vigencia': 'Vigencia (min)',
        'correo.usuario_acceso': 'Usuario de Acceso',
        'correo.clave_temporal': 'Clave Temporal',
        'correo.estado_registro': 'Estado de Registro',
        'documento.titulo': 'Título del Documento',
        'resultados.resumen': 'Resumen de Resultados',
    };
    return fallbacks[clean] || clean.split('.').pop()?.replace(/_/g, ' ') || 'Dato';
}

function getFriendlyElementName(el) {
    if (el.name && !/^(text_block|table_block|qr_block|signature_block|shape_block|data_grid|chart_block)$/i.test(el.name)) {
        return el.name;
    }
    const type = String(el.type || 'text').toLowerCase();
    if (type === 'data_grid') return el.title || 'Tabla de Datos';
    if (type === 'chart_block' || type === 'riasec') return el.title || 'Gráfico de Datos';
    if (type === 'table' || type === 'table_block') return 'Tabla de Maquetación';
    if (type === 'qr' || type === 'qr_block') return 'Código QR Oficial';
    if (type === 'signature' || type === 'signature_block') return el.signerName || el.nombre || 'Bloque de Firma';
    if (type === 'logo') return el.logoCode ? `Logo ${el.logoCode.replace('LOGO_', '')}` : 'Logo Institucional';
    if (type === 'image') return 'Imagen';
    if (type === 'line' || type === 'shape' || type === 'shape_block') return 'Línea / Marco Decorativo';
    if (type === 'button') return el.text || 'Botón de Enlace';
    if (type === 'field') return (el.labelText || '').replace(/:$/, '') || getFriendlyTokenLabel(el.token);
    const raw = stripSimpleHtml(el.text || el.html || el.content || '').replace(/\{\{[^}]+\}\}/g, '').replace(/\s+/g, ' ').trim();
    return raw ? raw.slice(0, 28) : 'Bloque de Texto';
}

function getLogosHistorial() {
    return st.bootstrap?.catalogos?.logos_institucionales || [];
}

function getActiveLogoUrl(codigo) {
    const found = getLogosHistorial().find((l) => l.codigo_tipo_recurso === codigo && Number(l.es_activo) === 1);
    if (!found?.ruta_archivo) return '';
    return appUrl(found.ruta_archivo);
}

function appendTextWithPills(container, raw, mode, clear = true) {
    if (clear) container.replaceChildren();
    const lines = String(mode === 'template' ? (raw || '') : resolveText(raw, mode)).split('\n');
    lines.forEach((line, lIdx) => {
        if (lIdx > 0) container.appendChild(document.createElement('br'));
        if (mode !== 'template') {
            container.appendChild(document.createTextNode(line));
            return;
        }
        const parts = line.split(/(\{\{\s*[a-zA-Z0-9_]+\.[a-zA-Z0-9_]+\s*\}\})/g);
        parts.forEach((p) => {
            if (/^\{\{.*\}\}$/.test(p)) {
                const sp = document.createElement('span');
                sp.className = 'ed-token-pill';
                sp.textContent = getFriendlyTokenLabel(p);
                container.appendChild(sp);
            } else if (p) {
                container.appendChild(document.createTextNode(p));
            }
        });
    });
}

function makeSvgIcon(pathD, extra = '') {
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('class', `stu-ico-sm ${extra}`.trim());
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '2');
    svg.setAttribute('aria-hidden', 'true');
    pathD.forEach((d) => {
        const p = document.createElementNS(ns, 'path');
        p.setAttribute('d', d);
        svg.appendChild(p);
    });
    return svg;
}

/* =========================================================================
   RENDERIZADO DE ELEMENTOS (USADO EN MINIATURAS DEL CATÁLOGO Y EN EL LIENZO)
   ========================================================================= */
function resolveDataRows(sourceCode, mode) {
    const src = String(sourceCode || 'RESULTADOS_EJE').toUpperCase();
    const realStu = getActiveRealStudent(mode);
    if (realStu?.origenes && Array.isArray(realStu.origenes[src]) && realStu.origenes[src].length > 0) {
        return realStu.origenes[src];
    }
    const cat = getOrigenesCatalogo();
    return (cat.muestras && cat.muestras[src]) || [];
}

function buildDataGridDom(el, mode = 'template') {
    const rows = resolveDataRows(el.source_code, mode);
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
    const trh = document.createElement('tr');
    cols.forEach((c) => {
        const th = document.createElement('th');
        th.textContent = c.label || c.key;
        th.style.background = el.headerBg || '#11244D';
        th.style.color = el.headerColor || '#FFFFFF';
        th.style.textAlign = c.align || 'left';
        trh.appendChild(th);
    });
    thead.appendChild(trh);
    table.appendChild(thead);

    const tbody = document.createElement('tbody');
    const bStyle = el.borderStyle || 'horizontal';
    rows.slice(0, 8).forEach((r, idx) => {
        const tr = document.createElement('tr');
        if (el.zebra !== false && idx % 2 === 1) tr.style.background = '#F8FAFC';
        cols.forEach((c) => {
            const td = document.createElement('td');
            td.textContent = mode === 'template' && idx === 0
                ? String(r[c.key] ?? `[${c.label || c.key}]`)
                : String(r[c.key] ?? '—');
            td.style.textAlign = c.align || 'left';
            if (bStyle === 'full') td.style.border = '0.25mm solid #CBD5E1';
            else if (bStyle === 'horizontal') td.style.borderBottom = '0.25mm solid #E2E8F0';
            else td.style.border = 'none';
            tr.appendChild(td);
        });
        tbody.appendChild(tr);
    });
    table.appendChild(tbody);
    wrap.appendChild(table);
    return wrap;
}

function buildChartDom(el, mode = 'template') {
    const cType = String(el.chart_type || 'BARRAS_H').toUpperCase();
    const rows = resolveDataRows(el.source_code || 'PERFIL_RIASEC', mode);
    const primary = el.primaryColor || '#0F766E';
    const accent = el.accentColor || '#11244D';
    const palette = [primary, accent, '#F5AE06', '#458D1E', '#1B396A', '#9D2449'];

    const series = rows.slice(0, 6).map((r) => {
        const label = String(r.area || r.eje || r.dimension || r.plantel || r.carrera || 'Dato');
        const raw = String(r.afinidad ?? r.puntaje ?? r.promedio ?? r.porcentaje ?? 75);
        return { label, value: Math.max(0, Math.min(100, Number(raw.replace(/[^0-9.]/g, '')) || 0)) };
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

    const add = (tag, attrs, txt = null) => {
        const n = document.createElementNS(ns, tag);
        Object.entries(attrs).forEach(([k, v]) => n.setAttribute(k, String(v)));
        if (txt !== null) n.textContent = String(txt);
        svg.appendChild(n);
    };

    if (cType === 'BARRAS_V') {
        const n = Math.max(1, series.length);
        const slot = 420 / n;
        const bw = Math.min(36, slot * 0.58);
        series.forEach((s, i) => {
            const bh = (s.value / 100) * 115;
            const bx = 20 + i * slot + (slot - bw) / 2;
            const by = 142 - bh;
            add('rect', { x: bx, y: by, width: bw, height: bh, rx: 4, fill: palette[i % palette.length] });
            add('text', { x: bx + bw / 2, y: by - 4, 'text-anchor': 'middle', 'font-size': 10, 'font-weight': 700, fill: '#11244D' }, Math.round(s.value));
            add('text', { x: bx + bw / 2, y: 162, 'text-anchor': 'middle', 'font-size': 8.5, fill: '#475569' }, s.label.slice(0, 13));
        });
    } else if (cType === 'RADAR') {
        const cx = 180;
        const cy = 94;
        const rad = 64;
        const n = Math.max(3, series.length);
        [0.33, 0.66, 1].forEach((f) => {
            const pts = [];
            for (let i = 0; i < n; i++) {
                const a = -Math.PI / 2 + (2 * Math.PI * i) / n;
                pts.push(`${(cx + rad * f * Math.cos(a)).toFixed(1)},${(cy + rad * f * Math.sin(a)).toFixed(1)}`);
            }
            add('polygon', { points: pts.join(' '), fill: 'none', stroke: '#CBD5E1', 'stroke-width': 1 });
        });
        const poly = [];
        series.forEach((s, i) => {
            const a = -Math.PI / 2 + (2 * Math.PI * i) / n;
            const r = rad * (s.value / 100);
            poly.push(`${(cx + r * Math.cos(a)).toFixed(1)},${(cy + r * Math.sin(a)).toFixed(1)}`);
            add('text', { x: (cx + (rad + 14) * Math.cos(a)).toFixed(1), y: (cy + (rad + 14) * Math.sin(a)).toFixed(1), 'text-anchor': 'middle', 'font-size': 8.5, 'font-weight': 600, fill: '#11244D' }, s.label.slice(0, 12));
        });
        add('polygon', { points: poly.join(' '), fill: primary, 'fill-opacity': 0.28, stroke: primary, 'stroke-width': 2 });
    } else if (cType === 'DONA') {
        const cx = 100;
        const cy = 92;
        const r = 52;
        const circ = 2 * Math.PI * r;
        const tot = Math.max(1, series.reduce((a, b) => a + b.value, 0));
        let off = 0;
        series.forEach((s, i) => {
            const dash = (s.value / tot) * circ;
            const col = palette[i % palette.length];
            add('circle', { cx, cy, r, fill: 'none', stroke: col, 'stroke-width': 22, 'stroke-dasharray': `${dash.toFixed(1)} ${circ.toFixed(1)}`, 'stroke-dashoffset': (-off).toFixed(1), transform: `rotate(-90 ${cx} ${cy})` });
            off += dash;
            const ly = 28 + i * 24;
            add('rect', { x: 200, y: ly - 9, width: 10, height: 10, rx: 2, fill: col });
            add('text', { x: 216, y: ly, 'font-size': 9.5, fill: '#1E293B' }, `${s.label.slice(0, 24)} (${Math.round(s.value)})`);
        });
    } else if (cType === 'PROGRESO') {
        series.forEach((s, i) => {
            const y = 16 + i * 27;
            const bw = (s.value / 100) * 250;
            add('text', { x: 8, y: y + 10, 'font-size': 9.5, 'font-weight': 600, fill: '#1E293B' }, s.label.slice(0, 22));
            add('rect', { x: 155, y, width: 250, height: 11, rx: 5.5, fill: '#E2E8F0' });
            add('rect', { x: 155, y, width: bw.toFixed(1), height: 11, rx: 5.5, fill: palette[i % palette.length] });
            add('text', { x: 414, y: y + 10, 'font-size': 9.5, 'font-weight': 700, fill: '#11244D' }, `${Math.round(s.value)}%`);
        });
    } else {
        series.forEach((s, i) => {
            const y = 16 + i * 27;
            const bw = (s.value / 100) * 245;
            add('text', { x: 8, y: y + 11, 'font-size': 9.5, fill: '#1E293B' }, s.label.slice(0, 22));
            add('rect', { x: 158, y, width: 245, height: 14, rx: 4, fill: '#F1F5F9' });
            add('rect', { x: 158, y, width: bw.toFixed(1), height: 14, rx: 4, fill: palette[i % palette.length] });
            add('text', { x: 412, y: y + 11, 'font-size': 9.5, 'font-weight': 700, fill: '#11244D' }, Math.round(s.value));
        });
    }
    box.appendChild(svg);
    return box;
}

function buildElementNode(el, mode, interactive) {
    const node = document.createElement('div');
    node.className = interactive ? 'ed-el' : 'ed-el-static';
    node.style.position = 'absolute';
    node.style.left = `${el.x_mm}mm`;
    node.style.top = `${el.y_mm}mm`;
    node.style.width = `${el.w_mm}mm`;
    node.style.minHeight = `${el.h_mm}mm`;
    node.style.zIndex = String(el.z_index || 10);
    if (el.opacity !== undefined) node.style.opacity = String(el.opacity);
    if (el.bgColor && el.type !== 'button') node.style.background = el.bgColor;
    if (el.boxBorderStyle && el.boxBorderStyle !== 'none') {
        const bc = el.boxBorderColor || '#11244D';
        if (el.boxBorderStyle === 'thick') node.style.border = `2px solid ${bc}`;
        else if (el.boxBorderStyle === 'dashed') node.style.border = `1.5px dashed ${bc}`;
        else node.style.border = `1px solid ${bc}`;
    }

    if (interactive) {
        node.dataset.elId = el.id;
        if (el.id === st.selectedId) node.classList.add('is-selected');
        if (el.locked) node.classList.add('is-locked');
    }

    const type = String(el.type || 'text').toLowerCase();
    const style = el.style || {};

    if (type === 'data_grid') {
        node.appendChild(buildDataGridDom(el, mode));
    } else if (type === 'chart_block' || type === 'riasec') {
        node.appendChild(buildChartDom(el, mode));
    } else if (type === 'table' || type === 'table_block') {
        const tbl = document.createElement('table');
        tbl.style.width = '100%';
        tbl.style.borderCollapse = 'collapse';
        tbl.style.fontSize = '8.5pt';
        const bMode = el.border_mode || el.borderStyle || 'horizontal';
        const tbody = document.createElement('tbody');
        (el.rows || []).forEach((r, rIdx) => {
            const tr = document.createElement('tr');
            const cells = Array.isArray(r?.cells) ? r.cells : (Array.isArray(r) ? r : []);
            cells.forEach((cell, cIdx) => {
                const td = document.createElement('td');
                td.style.padding = '1.5mm 2mm';
                if (bMode === 'all' || bMode === 'full') td.style.border = '0.25mm solid #CBD5E1';
                else if (bMode === 'horizontal') td.style.borderBottom = '0.25mm solid #CBD5E1';
                else td.style.border = 'none';
                td.dataset.r = String(rIdx);
                td.dataset.c = String(cIdx);
                const txt = typeof cell === 'string' ? cell : (cell?.text || cell?.label || '');
                appendTextWithPills(td, txt, mode);
                tr.appendChild(td);
            });
            tbody.appendChild(tr);
        });
        tbl.appendChild(tbody);
        node.appendChild(tbl);
    } else if (type === 'field') {
        node.style.textAlign = style.align || el.align || 'left';
        node.style.fontFamily = style.fontFamily || 'Inter, sans-serif';
        node.style.fontSize = `${style.fontSize || 10.5}pt`;
        node.style.color = style.color || '#11244D';
        node.style.fontWeight = style.bold ? '700' : '400';
        node.style.fontStyle = style.italic ? 'italic' : 'normal';
        node.style.textDecoration = style.underline ? 'underline' : 'none';
        if (el.showLabel && el.labelText) {
            const lbl = document.createElement('span');
            lbl.textContent = `${el.labelText} `;
            lbl.style.fontWeight = el.labelBold ? '700' : '400';
            lbl.style.color = el.labelColor || '#0F766E';
            if (el.layout === 'stacked') lbl.style.display = 'block';
            node.appendChild(lbl);
        }
        const valSpan = document.createElement('span');
        const tok = `{{${String(el.token || 'destinatario.nombre_completo').replace(/[{}]/g, '')}}}`;
        appendTextWithPills(valSpan, tok, mode);
        node.appendChild(valSpan);
    } else if (type === 'line') {
        node.style.height = `${el.h_mm}mm`;
        node.style.display = 'flex';
        node.style.alignItems = 'center';
        const bar = document.createElement('div');
        bar.style.width = '100%';
        bar.style.height = '0.7mm';
        bar.style.background = el.color || '#0F766E';
        bar.style.borderRadius = '1mm';
        node.appendChild(bar);
    } else if (type === 'shape' || type === 'shape_block') {
        node.style.height = `${el.h_mm}mm`;
        node.style.background = el.fill || '#FACC15';
        if (el.borderRadiusMm) node.style.borderRadius = `${Number(el.borderRadiusMm)}mm`;
    } else if (type === 'button') {
        node.style.height = `${el.h_mm}mm`;
        node.style.display = 'flex';
        node.style.alignItems = 'center';
        node.style.justifyContent = 'center';
        node.style.background = el.bgColor || '#0F766E';
        node.style.color = el.textColor || '#FFFFFF';
        node.style.borderRadius = '2mm';
        node.style.fontWeight = '700';
        node.style.fontSize = '9.5pt';
        node.textContent = resolveText(el.text || 'Abrir Enlace', mode);
    } else if (type === 'image' || type === 'logo') {
        node.style.height = `${el.h_mm}mm`;
        node.style.overflow = 'hidden';
        const resolvedSrc = type === 'logo'
            ? ((el.logoCode ? getActiveLogoUrl(el.logoCode) : '') || (el.src ? appUrl(el.src) : ''))
            : (el.src ? appUrl(el.src) : '');
        if (resolvedSrc) {
            const img = document.createElement('img');
            img.src = resolvedSrc;
            img.alt = getFriendlyElementName(el);
            img.style.width = '100%';
            img.style.height = '100%';
            img.style.objectFit = el.fit || 'contain';
            node.appendChild(img);
        } else {
            node.style.border = '0.4mm dashed #11244D';
            node.style.display = 'flex';
            node.style.alignItems = 'center';
            node.style.justifyContent = 'center';
            node.style.fontSize = '8pt';
            node.style.fontWeight = '700';
            node.style.color = '#11244D';
            node.style.background = '#F8FAFC';
            node.textContent = type === 'logo' ? 'LOGO INSTITUCIONAL ITNN' : 'Imagen (clic para subir)';
        }
    } else if (type === 'qr' || type === 'qr_block') {
        node.style.height = `${el.h_mm}mm`;
        const qrWrap = document.createElement('div');
        qrWrap.className = 'ed-qr-wrap';
        const realStu = getActiveRealStudent(mode);
        const svgStr = realStu?.qr_svg || st.bootstrap?.catalogos?.qr_svg_demo || '';
        const okSvg = renderSvgMarkupSafely(qrWrap, svgStr);
        if (!okSvg) {
            qrWrap.textContent = 'QR OFICIAL';
        }
        if (el.caption) {
            const capTxt = document.createElement('div');
            capTxt.style.fontSize = '6.2pt';
            capTxt.style.fontWeight = '700';
            capTxt.style.letterSpacing = '0.4px';
            capTxt.style.textTransform = 'uppercase';
            capTxt.style.color = '#334155';
            capTxt.style.textAlign = 'center';
            capTxt.style.marginTop = '1mm';
            capTxt.textContent = String(el.caption);
            qrWrap.appendChild(capTxt);
        }
        if (el.showUrl) {
            const cap = document.createElement('div');
            cap.className = 'ed-qr-url-cap';
            cap.textContent = resolveText('{{registro.url_verificacion_qr}}', mode === 'template' ? 'real_1' : mode);
            qrWrap.appendChild(cap);
        }
        node.appendChild(qrWrap);
    } else if (type === 'pagination') {
        const pStyle = el.style || {};
        node.style.fontFamily = pStyle.fontFamily || 'Inter, sans-serif';
        node.style.fontSize = `${pStyle.fontSize || 8.5}pt`;
        node.style.color = pStyle.color || '#475569';
        node.style.fontWeight = pStyle.bold ? '700' : '600';
        node.style.textAlign = pStyle.align || el.align || 'right';
        const fmt = el.format || 'long';
        const pAct = st.currentPage || 1;
        const pTot = st.totalPages || 1;
        node.textContent = fmt === 'short' ? `${pAct} / ${pTot}` : (fmt === 'sheet' ? `Hoja ${pAct} de ${pTot}` : `Página ${pAct} de ${pTot}`);
    } else if (type === 'signature' || type === 'signature_block') {
        node.style.textAlign = 'center';
        if (el.firma_src) {
            const imgWrap = document.createElement('div');
            imgWrap.style.height = '14mm';
            imgWrap.style.marginBottom = '1mm';
            imgWrap.style.display = 'flex';
            imgWrap.style.alignItems = 'center';
            imgWrap.style.justifyContent = 'center';
            const fImg = document.createElement('img');
            fImg.src = appUrl(el.firma_src);
            fImg.alt = 'Firma Oficial';
            fImg.style.maxHeight = '14mm';
            fImg.style.maxWidth = '48mm';
            fImg.style.objectFit = 'contain';
            imgWrap.appendChild(fImg);
            node.appendChild(imgWrap);
        } else {
            node.style.paddingTop = '9mm';
        }
        const ln = document.createElement('div');
        if (!el.firma_src) ln.style.borderTop = '0.35mm solid #11244D';
        ln.style.paddingTop = '1mm';
        ln.style.fontWeight = '800';
        ln.style.fontSize = '8.6pt';
        ln.style.color = '#0D1B33';
        ln.textContent = resolveText(el.signerName || el.nombre || 'Dirección ITNN', mode);
        const cr = document.createElement('div');
        cr.style.fontSize = '7.4pt';
        cr.style.fontWeight = '700';
        cr.style.color = '#334155';
        cr.textContent = resolveText(el.signerRole || el.cargo || 'Director(a)', mode);
        node.append(ln, cr);
        if (el.signerSubtitle) {
            const sub = document.createElement('div');
            sub.style.fontSize = '6.8pt';
            sub.style.color = '#64748B';
            sub.style.marginTop = '0.4mm';
            sub.textContent = resolveText(el.signerSubtitle, mode);
            node.appendChild(sub);
        }
    } else {
        const box = document.createElement('div');
        box.className = 'ed-text-inner';
        box.style.width = '100%';
        box.style.height = '100%';
        box.style.fontFamily = style.fontFamily || 'Montserrat, sans-serif';
        box.style.fontSize = `${style.fontSize || 11.5}pt`;
        box.style.color = style.color || '#1E293B';
        box.style.fontWeight = style.fontWeight ? String(style.fontWeight) : (style.bold ? '700' : '400');
        box.style.fontStyle = style.italic ? 'italic' : 'normal';
        box.style.textDecoration = style.underline ? 'underline' : 'none';
        box.style.textAlign = style.align || el.align || 'left';
        box.style.lineHeight = String(style.lineHeight || 1.3);
        if (style.letterSpacing) box.style.letterSpacing = `${Number(style.letterSpacing)}px`;
        if (style.textTransform) box.style.textTransform = String(style.textTransform);
        if (el.paddingMm) box.style.padding = `${Number(el.paddingMm)}mm`;
        if (el.borderRadiusMm) box.style.borderRadius = `${Number(el.borderRadiusMm)}mm`;
        const textSource = el.html || el.text || el.content || '';
        appendRichTextSafely(box, textSource, mode);
        node.appendChild(box);
    }

    if (interactive && !el.locked) {
        ['nw', 'n', 'ne', 'e', 'se', 's', 'sw', 'w'].forEach((dir) => {
            const h = document.createElement('div');
            h.className = `ed-rh ed-rh-${dir}`;
            h.dataset.resizeDir = dir;
            node.appendChild(h);
        });
    }
    return node;
}

/* =========================================================================
   PANTALLA 1: CATÁLOGO VISUAL CON MINIATURAS REALES Y ACCIONES RÁPIDAS
   ========================================================================= */
function renderCatalog() {
    const grid = qs('catalogoPlantillasGrid');
    if (!grid) return;
    grid.replaceChildren();

    const tiposMap = getTiposMap();
    const term = st.libSearch.trim().toLowerCase();

    const list = st.plantillas.filter((pl) => {
        const cat = classifyCategory(pl);
        if (st.libCat !== 'TODAS' && cat !== st.libCat) return false;
        const activa = String(pl.estado_codigo || '').toUpperCase() === 'ACTIVA';
        if (st.libState === 'ACTIVA' && !activa) return false;
        if (st.libState === 'INACTIVA' && activa) return false;
        if (term) {
            const hay = `${pl.titulo || ''} ${tiposMap[pl.codigo_tipo_documento] || pl.codigo_tipo_documento || ''}`.toLowerCase();
            if (!hay.includes(term)) return false;
        }
        return true;
    });

    if (list.length === 0) {
        const empty = document.createElement('div');
        empty.className = 'col-span-full text-center py-12 text-slate-500 text-sm font-semibold';
        empty.textContent = 'No se encontraron plantillas con este filtro. Crea una nueva plantilla o cambia de categoría.';
        grid.appendChild(empty);
        return;
    }

    list.forEach((pl) => {
        const activa = String(pl.estado_codigo || '').toUpperCase() === 'ACTIVA';
        const catCode = classifyCategory(pl);
        const catNames = {
            KARDEX: 'Kárdex de Resultados',
            RECONOCIMIENTOS: 'Reconocimientos',
            CONSTANCIAS: 'Oficios y Constancias',
            VERIFICADOR: 'Verificador Oficial QR',
            PUBLICACIONES: 'Publicaciones',
            CORREOS: 'Correos Institucionales',
        };
        const isCorreo = catCode === 'CORREOS';
        const fmtBadgeText = isCorreo
            ? 'Formato Correo'
            : (catCode === 'PUBLICACIONES' ? 'Formato Web' : `${(pl.orientacion || 'V') === 'H' ? 'Horizontal' : 'Vertical'} ${pl.papel_codigo || 'Carta'}`);

        const card = document.createElement('article');
        card.className = `stu-card ${activa ? 'is-active-tpl' : ''}`;

        // 1. Miniatura viva escalada (estilo exacto de Captura 4)
        const thumb = document.createElement('div');
        thumb.className = 'stu-card-thumb';
        thumb.title = 'Clic para abrir en el diseñador';
        thumb.addEventListener('click', () => openEditor(pl));

        if (activa) {
            const bAct = document.createElement('span');
            bAct.className = 'stu-card-badge-left';
            bAct.textContent = 'ACTIVA';
            thumb.appendChild(bAct);
        }

        const bFmt = document.createElement('span');
        bFmt.className = 'stu-card-fmt-pill';
        bFmt.textContent = fmtBadgeText;
        thumb.appendChild(bFmt);

        const dims = getPageDimsMm(pl.papel_codigo, pl.orientacion);
        const wPx = dims.w * MM_TO_PX;
        const hPx = dims.h * MM_TO_PX;
        const scale = Math.min(250 / wPx, 172 / hPx);

        const wrap = document.createElement('div');
        wrap.className = 'stu-thumb-sheet-wrap';
        wrap.style.width = `${Math.round(wPx * scale)}px`;
        wrap.style.height = `${Math.round(hPx * scale)}px`;

        const miniSheet = document.createElement('div');
        miniSheet.style.position = 'relative';
        miniSheet.style.width = `${dims.w}mm`;
        miniSheet.style.height = `${dims.h}mm`;
        miniSheet.style.background = pl.color_fondo || '#FFFFFF';
        miniSheet.style.transform = `scale(${scale})`;
        miniSheet.style.transformOrigin = 'top left';
        miniSheet.style.pointerEvents = 'none';

        const plPg = parseSchema(pl).page_config || {};
        if (plPg.background_image) {
            const miniBg = document.createElement('img');
            miniBg.src = appUrl(plPg.background_image);
            miniBg.alt = '';
            miniBg.style.position = 'absolute';
            miniBg.style.inset = '0';
            miniBg.style.width = '100%';
            miniBg.style.height = '100%';
            miniBg.style.objectFit = plPg.background_fit || 'fill';
            miniBg.style.opacity = String(plPg.background_opacity ?? 1);
            miniBg.style.pointerEvents = 'none';
            miniSheet.appendChild(miniBg);
        }

        if (isCorreo) {
            const hdr = document.createElement('div');
            hdr.style.position = 'absolute';
            hdr.style.top = '0';
            hdr.style.left = '0';
            hdr.style.right = '0';
            hdr.style.height = '26mm';
            hdr.style.background = '#11244D';
            hdr.style.borderBottom = '2.2mm solid #FACC15';
            miniSheet.appendChild(hdr);
        } else if (Number(pl.borde_decorativo || 0) === 1) {
            const f1 = document.createElement('div');
            f1.className = 'ed-frame-outer';
            const f2 = document.createElement('div');
            f2.className = 'ed-frame-inner';
            miniSheet.append(f1, f2);
        }

        parseElements(pl).forEach((el) => {
            if (!el.hidden) miniSheet.appendChild(buildElementNode(el, 'real_1', false));
        });

        wrap.appendChild(miniSheet);
        thumb.appendChild(wrap);

        // 2. Cuerpo limpio: categoría + título
        const body = document.createElement('div');
        body.className = 'stu-card-body';
        const catLbl = document.createElement('div');
        catLbl.className = 'stu-card-cat-lbl';
        catLbl.textContent = catNames[catCode] || (tiposMap[pl.codigo_tipo_documento] || 'Documento Oficial');

        const title = document.createElement('h3');
        title.className = 'stu-card-title';
        title.textContent = pl.titulo || 'Plantilla Oficial';
        body.append(catLbl, title);

        // 3. Footer limpio estilo Captura 4: Izquierda toggle Activa/Activar, Derecha 4 iconos (Editar, Copiar, Vista Previa, Desactivar)
        const footer = document.createElement('div');
        footer.className = 'stu-card-footer';

        const perms = st.bootstrap?.permisos_plantillas || { view: true, create_edit: true, publish: true, delete: true };
        const canToggle = activa ? Boolean(perms.delete) : Boolean(perms.publish);

        const btnToggle = document.createElement('button');
        btnToggle.type = 'button';
        btnToggle.className = `stu-card-toggle ${activa ? 'is-on' : ''}`;
        btnToggle.title = canToggle
            ? (activa ? 'Plantilla activa (clic para desactivar sin borrar historial)' : 'Activar como plantilla vigente para este tipo')
            : 'Permiso insuficiente para cambiar estado oficial de la plantilla';
        btnToggle.textContent = activa ? '☑ Activa' : '☐ Activar';
        btnToggle.disabled = !canToggle;
        if (canToggle) {
            btnToggle.addEventListener('click', () => toggleTemplateActive(pl.id, !activa));
        }

        const iconBtns = document.createElement('div');
        iconBtns.className = 'flex items-center gap-1';

        const mkIconBtn = (paths, tooltip, onClick, warn = false) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `stu-card-icon-btn ${warn ? 'is-warn' : ''}`;
            b.title = tooltip;
            b.appendChild(makeSvgIcon(paths));
            b.addEventListener('click', onClick);
            return b;
        };

        iconBtns.appendChild(
            mkIconBtn(
                ['M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7', 'M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z'],
                perms.create_edit ? 'Editar diseño' : 'Inspeccionar diseño (solo lectura)',
                () => openEditor(pl)
            )
        );
        if (perms.create_edit) {
            iconBtns.appendChild(
                mkIconBtn(['M9 9h11a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2v-9a2 2 0 0 1 2-2z', 'M5 15H4a2 2 0 0 1-2-2V4a2 2 0 0 1 2-2h9a2 2 0 0 1 2 2v1'], 'Copiar plantilla', () => cloneTemplate(pl.id))
            );
        }
        iconBtns.appendChild(
            mkIconBtn(['M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z', 'M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0'], 'Vista previa limpia', () => openServerPreview(pl.id))
        );
        if (canToggle) {
            iconBtns.appendChild(
                mkIconBtn(['M21 8v13H3V8', 'M1 3h22v5H1z', 'M10 12h4'], activa ? 'Desactivar plantilla (conserva historial)' : 'Activar plantilla', () => toggleTemplateActive(pl.id, !activa), activa)
            );
        }

        footer.append(btnToggle, iconBtns);
        card.append(thumb, body, footer);
        grid.appendChild(card);
    });
}

/* =========================================================================
   PANTALLA 2: EDITOR ICONOGRÁFICO + ZOOM + CAPAS + BARRA CONTEXTUAL
   ========================================================================= */
function syncFondoRapidoSelect(bgUrl) {
    const sel = qs('selectFondoRapidoPlantilla');
    if (!sel) return;
    const clean = String(bgUrl || '').trim();
    if (!clean) {
        sel.value = '';
    } else if (Array.from(sel.options).some((o) => o.value === clean)) {
        sel.value = clean;
    } else {
        sel.value = '__CUSTOM__';
    }
}

function openEditor(tpl) {
    st.currentTpl = deepClone(tpl);
    const schema = parseSchema(st.currentTpl);
    st.currentTpl.schema_json = schema;
    st.elements = parseElements(st.currentTpl);
    let maxP = Math.max(1, Number(schema?.total_pages || 1));
    st.elements.forEach((e) => { maxP = Math.max(maxP, Number(e.page || 1)); });
    st.totalPages = maxP;
    st.currentPage = 1;
    st.selectedId = null;
    st.editingId = null;
    st.undoStack = [];
    st.redoStack = [];
    updatePageNavUi();

    // Colapsar sidebar del Dashboard para dar espacio máximo al diseñador
    st.sidebarWasCollapsed = document.documentElement.classList.contains('sidebar-is-collapsed');
    document.documentElement.classList.add('sidebar-is-collapsed');

    const catScreen = qs('screenCatalogoPlantillas');
    const edScreen = qs('studioV34App');
    if (catScreen) { catScreen.classList.add('is-hidden'); catScreen.hidden = true; }
    if (edScreen) { edScreen.classList.remove('is-hidden'); edScreen.hidden = false; }
    window.scrollTo({ top: 0, behavior: 'instant' });
    const mainArea = document.getElementById('mainContent');
    if (mainArea) mainArea.scrollTop = 0;

    if (qs('inputTituloPlantilla')) qs('inputTituloPlantilla').value = st.currentTpl.titulo || 'Nueva Plantilla';
    const tiposMap = getTiposMap();
    if (qs('badgeTipoPlantillaEditor')) {
        qs('badgeTipoPlantillaEditor').textContent = tiposMap[st.currentTpl.codigo_tipo_documento] || 'Plantilla';
    }
    if (qs('selectTipoDocumento')) qs('selectTipoDocumento').value = st.currentTpl.codigo_tipo_documento || 'KARDEX_INTEGRAL';
    if (qs('selectPapelCodigo')) qs('selectPapelCodigo').value = st.currentTpl.papel_codigo || 'CARTA';
    if (qs('selectOrientacion')) qs('selectOrientacion').value = st.currentTpl.orientacion || 'V';
    if (qs('inputColorFondo')) qs('inputColorFondo').value = st.currentTpl.color_fondo || '#FFFFFF';
    if (qs('checkBordeDecorativo')) qs('checkBordeDecorativo').checked = Number(st.currentTpl.borde_decorativo ?? 1) === 1;
    if (qs('selectMascaraFolio')) qs('selectMascaraFolio').value = st.currentTpl.mascara_folio_codigo || 'STANDARD_HEX';

    const pgInit = parseSchema(st.currentTpl).page_config || {};
    if (qs('inputHeaderHeightMm')) qs('inputHeaderHeightMm').value = String(Number(pgInit.header_height_mm || 0));
    if (qs('inputHeaderBg')) qs('inputHeaderBg').value = pgInit.header_bg || '#11244D';
    if (qs('inputFooterHeightMm')) qs('inputFooterHeightMm').value = String(Number(pgInit.footer_height_mm || 0));
    if (qs('inputFooterBg')) qs('inputFooterBg').value = pgInit.footer_bg || '#11244D';
    if (qs('inputBackgroundImageUrl')) qs('inputBackgroundImageUrl').value = pgInit.background_image || '';
    syncFondoRapidoSelect(pgInit.background_image || '');
    if (qs('selectBackgroundFit')) qs('selectBackgroundFit').value = pgInit.background_fit || 'fill';
    const bgOpPct = Math.round(Math.max(0.1, Math.min(1, Number(pgInit.background_opacity ?? 0.94))) * 100);
    if (qs('inputBackgroundOpacity')) qs('inputBackgroundOpacity').value = String(bgOpPct);
    if (qs('labelBackgroundOpacity')) qs('labelBackgroundOpacity').textContent = `${bgOpPct}%`;
    if (qs('inputWatermarkText')) qs('inputWatermarkText').value = pgInit.watermark_text || '';
    ['inputHeaderHeightMm', 'inputHeaderBg', 'inputFooterHeightMm', 'inputFooterBg', 'inputBackgroundImageUrl', 'selectBackgroundFit', 'inputBackgroundOpacity', 'inputWatermarkText'].forEach((ctlId) => {
        const ctl = qs(ctlId);
        if (ctl && ctl.dataset.pgBound !== '1') {
            ctl.dataset.pgBound = '1';
            const onUpdate = () => {
                if (ctlId === 'inputBackgroundImageUrl') syncFondoRapidoSelect(ctl.value);
                if (ctlId === 'inputBackgroundOpacity' && qs('labelBackgroundOpacity')) {
                    qs('labelBackgroundOpacity').textContent = `${ctl.value}%`;
                }
                renderCanvas();
            };
            ctl.addEventListener('input', onUpdate);
            ctl.addEventListener('change', onUpdate);
        }
    });
    const selFondo = qs('selectFondoRapidoPlantilla');
    if (selFondo && selFondo.dataset.pgBound !== '1') {
        selFondo.dataset.pgBound = '1';
        selFondo.addEventListener('change', () => {
            if (selFondo.value === '__CUSTOM__') return;
            if (qs('inputBackgroundImageUrl')) qs('inputBackgroundImageUrl').value = selFondo.value;
            if (selFondo.value && qs('selectBackgroundFit')) qs('selectBackgroundFit').value = 'fill';
            renderCanvas();
        });
    }

    renderDynamicFieldsStrip();
    renderCanvas();
    renderLayersPanel();
    renderContextualBar();
    setTimeout(() => fitZoomToStage(), 60);
}

function backToCatalog(forceClean = false) {
    if (!forceClean && st.undoStack.length > 0) {
        if (!window.confirm('Tienes cambios sin guardar en el diseño. ¿Deseas volver al listado de plantillas sin guardar?')) {
            return;
        }
    }
    const catScreen = qs('screenCatalogoPlantillas');
    const edScreen = qs('studioV34App');
    if (edScreen) { edScreen.classList.add('is-hidden'); edScreen.hidden = true; }
    if (catScreen) { catScreen.classList.remove('is-hidden'); catScreen.hidden = false; }
    if (!st.sidebarWasCollapsed) {
        document.documentElement.classList.remove('sidebar-is-collapsed');
    }
    window.scrollTo({ top: 0, behavior: 'instant' });
    renderCatalog();
}

function pushUndo() {
    st.undoStack.push(deepClone(st.elements));
    if (st.undoStack.length > 40) st.undoStack.shift();
    st.redoStack = [];
}

function setZoom(z) {
    st.zoom = Math.max(0.4, Math.min(2.0, Number(z.toFixed(2))));
    if (qs('labelZoomPct')) qs('labelZoomPct').textContent = `${Math.round(st.zoom * 100)}%`;
    applyCanvasZoomLayout();
}

function fitZoomToStage() {
    const stage = qs('studioStage');
    if (!stage || !st.currentTpl) return;
    const dims = getPageDimsMm(qs('selectPapelCodigo')?.value || st.currentTpl.papel_codigo, qs('selectOrientacion')?.value || st.currentTpl.orientacion);
    const wPx = dims.w * MM_TO_PX;
    const hPx = dims.h * MM_TO_PX;
    const availW = Math.max(320, stage.clientWidth - 64);
    const availH = Math.max(380, stage.clientHeight - 72);
    setZoom(Math.min(1.25, Math.min(availW / wPx, availH / hPx)));
}

function applyCanvasZoomLayout() {
    const sheet = qs('studioSheet');
    const scaler = qs('studioCanvasScaler');
    if (!sheet || !scaler || !st.currentTpl) return;
    const dims = getPageDimsMm(qs('selectPapelCodigo')?.value || st.currentTpl.papel_codigo, qs('selectOrientacion')?.value || st.currentTpl.orientacion);
    const wPx = dims.w * MM_TO_PX;
    const hPx = dims.h * MM_TO_PX;
    sheet.style.width = `${dims.w}mm`;
    sheet.style.height = `${dims.h}mm`;
    sheet.style.transform = `scale(${st.zoom})`;
    sheet.style.transformOrigin = 'top left';
    scaler.style.width = `${Math.round(wPx * st.zoom)}px`;
    scaler.style.height = `${Math.round(hPx * st.zoom)}px`;
}

function updatePageNavUi() {
    if (qs('labelPageNav')) qs('labelPageNav').textContent = `Pág. ${st.currentPage} / ${st.totalPages}`;
    const btnDel = qs('btnRemovePage');
    if (btnDel) btnDel.classList.toggle('is-hidden', st.totalPages <= 1);
}

function renderCanvas() {
    const sheet = qs('studioSheet');
    const layer = qs('studioCanvasElements');
    if (!sheet || !layer || !st.currentTpl) return;

    sheet.style.background = qs('inputColorFondo')?.value || '#FFFFFF';
    sheet.classList.toggle('show-guides', st.showGuides);
    const showBorder = Boolean(qs('checkBordeDecorativo')?.checked);
    qs('sheetBorderOuter')?.classList.toggle('is-hidden', !showBorder);
    qs('sheetBorderInner')?.classList.toggle('is-hidden', !showBorder);
    qs('sheetSafeGuide')?.classList.toggle('is-hidden', !st.showGuides);

    applyCanvasZoomLayout();
    layer.replaceChildren();

    // Renderizar capas globales de página (fondo imagen, encabezado, pie y marca de agua · SPEC-016)
    const pgCfg = getCurrentPageConfig();
    if (pgCfg.background_image) {
        const bgImg = document.createElement('img');
        bgImg.src = appUrl(pgCfg.background_image);
        bgImg.alt = '';
        bgImg.style.position = 'absolute';
        bgImg.style.inset = '0';
        bgImg.style.width = '100%';
        bgImg.style.height = '100%';
        bgImg.style.objectFit = pgCfg.background_fit || 'cover';
        bgImg.style.opacity = String(pgCfg.background_opacity ?? 1);
        bgImg.style.pointerEvents = 'none';
        layer.appendChild(bgImg);
    }
    if (Number(pgCfg.header_height_mm || 0) > 0) {
        const hdrBand = document.createElement('div');
        hdrBand.style.position = 'absolute';
        hdrBand.style.left = '0';
        hdrBand.style.right = '0';
        hdrBand.style.top = '0';
        hdrBand.style.height = `${Number(pgCfg.header_height_mm)}mm`;
        hdrBand.style.background = pgCfg.header_bg || '#11244D';
        hdrBand.style.pointerEvents = 'none';
        layer.appendChild(hdrBand);
    }
    if (Number(pgCfg.footer_height_mm || 0) > 0) {
        const ftrBand = document.createElement('div');
        ftrBand.style.position = 'absolute';
        ftrBand.style.left = '0';
        ftrBand.style.right = '0';
        ftrBand.style.bottom = '0';
        ftrBand.style.height = `${Number(pgCfg.footer_height_mm)}mm`;
        ftrBand.style.background = pgCfg.footer_bg || '#11244D';
        ftrBand.style.pointerEvents = 'none';
        layer.appendChild(ftrBand);
    }
    if (pgCfg.watermark_text) {
        const wm = document.createElement('div');
        wm.style.position = 'absolute';
        wm.style.inset = '0';
        wm.style.display = 'flex';
        wm.style.alignItems = 'center';
        wm.style.justifyContent = 'center';
        wm.style.pointerEvents = 'none';
        const wmSpan = document.createElement('span');
        wmSpan.textContent = pgCfg.watermark_text;
        wmSpan.style.fontSize = '38pt';
        wmSpan.style.fontWeight = '900';
        wmSpan.style.color = '#11244D';
        wmSpan.style.opacity = String(pgCfg.watermark_opacity ?? 0.08);
        wmSpan.style.transform = 'rotate(-28deg)';
        wm.appendChild(wmSpan);
        layer.appendChild(wm);
    }

    st.elements.forEach((el) => {
        if (el.hidden) return;
        const elPage = Number(el.page || 1);
        if (elPage !== st.currentPage && !el.repeatOnAllPages) return;
        layer.appendChild(buildElementNode(el, st.dataMode, true));
    });

    syncRibbonWithSelection();
}

function getSel() {
    return st.elements.find((e) => e.id === st.selectedId) || null;
}

function syncRibbonWithSelection() {
    const el = getSel();
    if (!el) return;
    const style = el.style || {};
    if (qs('ctlFontFamily') && style.fontFamily) qs('ctlFontFamily').value = style.fontFamily;
    if (qs('ctlFontSize')) qs('ctlFontSize').value = String(style.fontSize || 11.5);
    if (qs('ctlTextColor') && style.color) qs('ctlTextColor').value = style.color;
    if (qs('ctlBgColor') && el.bgColor) qs('ctlBgColor').value = el.bgColor;
    if (qs('ctlBorderStyle')) qs('ctlBorderStyle').value = el.boxBorderStyle || 'none';
    if (qs('ctlBorderColor')) qs('ctlBorderColor').value = el.boxBorderColor || '#11244D';
    if (qs('ctlOpacity')) qs('ctlOpacity').value = String(Math.round((el.opacity ?? 1) * 100));
    qs('ctlBtnBold')?.classList.toggle('is-active', Boolean(style.bold));
    qs('ctlBtnItalic')?.classList.toggle('is-active', Boolean(style.italic));
    qs('ctlBtnUnderline')?.classList.toggle('is-active', Boolean(style.underline));
}

function renderLayersPanel() {
    const list = qs('studioLayersList');
    if (!list) return;
    if (qs('layersCountBadge')) qs('layersCountBadge').textContent = String(st.elements.length);
    const term = String(qs('inputBuscarCapaStudio')?.value || '').trim().toLowerCase();
    list.replaceChildren();

    const makeRow = (el) => {
        const name = getFriendlyElementName(el);
        if (term && !String(name).toLowerCase().includes(term)) return null;

        const row = document.createElement('div');
        row.className = 'ed-layer-row';
        if (el.id === st.selectedId) row.classList.add('is-selected');
        if (el.hidden) row.classList.add('is-hidden-el');
        row.addEventListener('click', () => {
            st.selectedId = el.id;
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();
        });

        const chip = document.createElement('span');
        chip.className = 'ed-layer-chip';
        const tMap = { data_grid: 'TBL', table: 'TBL', table_block: 'TBL', chart_block: 'GRF', riasec: 'GRF', image: 'IMG', logo: 'IMG', qr: 'QR', qr_block: 'QR', line: 'FRM', shape: 'FRM', shape_block: 'FRM', field: 'DAT' };
        chip.textContent = tMap[el.type] || 'T';

        const lbl = document.createElement('span');
        lbl.className = 'truncate flex-1';
        lbl.title = 'Doble clic para renombrar elemento';
        lbl.textContent = name;
        lbl.addEventListener('dblclick', (ev) => {
            ev.stopPropagation();
            const inp = document.createElement('input');
            inp.type = 'text';
            inp.className = 'ed-layers-input';
            inp.value = name;
            lbl.replaceWith(inp);
            inp.focus();
            inp.select();
            const commit = () => {
                const v = inp.value.trim();
                if (v) { pushUndo(); el.name = v; }
                renderLayersPanel();
            };
            inp.addEventListener('blur', commit, { once: true });
            inp.addEventListener('keydown', (ke) => { if (ke.key === 'Enter') inp.blur(); });
        });

        const acts = document.createElement('div');
        acts.className = 'ed-layer-acts';

        const addSvgBtn = (paths, title, extraCls, fn) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = `ed-layer-act-btn ${extraCls}`.trim();
            b.title = title;
            b.appendChild(makeSvgIcon(paths));
            b.addEventListener('click', (ev) => { ev.stopPropagation(); fn(); });
            acts.appendChild(b);
        };

        // Ojo descriptivo (Visible / Oculto)
        addSvgBtn(
            el.hidden
                ? ['M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94', 'M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19', 'M1 1l22 22']
                : ['M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z', 'M12 12m-3 0a3 3 0 1 0 6 0a3 3 0 1 0 -6 0'],
            el.hidden ? 'Mostrar elemento en la hoja' : 'Ocultar elemento en la hoja',
            el.hidden ? 'is-hidden-on' : '',
            () => { pushUndo(); el.hidden = !el.hidden; renderCanvas(); renderLayersPanel(); }
        );

        // Candado descriptivo (Abierto vs Cerrado en ámbar solo si está bloqueado)
        addSvgBtn(
            el.locked
                ? ['M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z', 'M7 11V7a5 5 0 0 1 10 0v4']
                : ['M5 11h14a2 2 0 0 1 2 2v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7a2 2 0 0 1 2-2z', 'M7 11V7a5 5 0 0 1 9.9-1'],
            el.locked ? 'Desbloquear posición del elemento' : 'Bloquear posición del elemento',
            el.locked ? 'is-locked-on' : '',
            () => { pushUndo(); el.locked = !el.locked; renderCanvas(); renderLayersPanel(); }
        );

        // Papelera descriptiva (Quitar de la hoja)
        addSvgBtn(
            ['M3 6h18', 'M8 6V4h8v2', 'M19 6l-1 14H6L5 6'],
            'Quitar elemento de la hoja',
            'is-del',
            () => {
                pushUndo();
                st.elements = st.elements.filter((x) => x.id !== el.id);
                if (st.selectedId === el.id) st.selectedId = null;
                renderCanvas();
                renderLayersPanel();
                renderContextualBar();
            }
        );

        row.append(chip, lbl, acts);
        return row;
    };

    if (st.layersMode === 'sections') {
        const groups = {};
        st.elements.forEach((el) => {
            const sec = el.section || 'Cuerpo';
            if (!groups[sec]) groups[sec] = [];
            groups[sec].push(el);
        });
        Object.entries(groups).forEach(([sec, items]) => {
            const rows = items.map(makeRow).filter(Boolean);
            if (rows.length === 0) return;
            const hdr = document.createElement('div');
            hdr.className = 'ed-layer-section-hdr';
            hdr.textContent = `${sec} (${rows.length})`;
            list.appendChild(hdr);
            rows.forEach((r) => list.appendChild(r));
        });
    } else {
        [...st.elements].reverse().forEach((el) => {
            const r = makeRow(el);
            if (r) list.appendChild(r);
        });
    }
}

function alignElementOnPage(el, dir) {
    if (!el || el.locked) return;
    const dims = getPageDimsMm(qs('selectPapelCodigo')?.value || st.currentTpl?.papel_codigo, qs('selectOrientacion')?.value || st.currentTpl?.orientacion);
    const margin = 12;
    pushUndo();
    if (dir === 'left') el.x_mm = margin;
    else if (dir === 'centerH') el.x_mm = Math.round(((dims.w - el.w_mm) / 2) * 2) / 2;
    else if (dir === 'right') el.x_mm = Math.max(0, Math.round((dims.w - el.w_mm - margin) * 2) / 2);
    else if (dir === 'top') el.y_mm = margin;
    else if (dir === 'centerV') el.y_mm = Math.round(((dims.h - el.h_mm) / 2) * 2) / 2;
    else if (dir === 'bottom') el.y_mm = Math.max(0, Math.round((dims.h - el.h_mm - margin) * 2) / 2);
    renderCanvas();
}

function appendPageAlignControls(bar, el) {
    const grp = document.createElement('div');
    grp.className = 'ed-align-group';
    const lbl = document.createElement('span');
    lbl.className = 'ed-align-lbl';
    lbl.textContent = 'Alinear a hoja:';
    grp.appendChild(lbl);

    [
        ['Izq', 'left', 'Alinear al margen izquierdo'],
        ['Cen H', 'centerH', 'Centrar horizontalmente en la hoja'],
        ['Der', 'right', 'Alinear al margen derecho'],
        ['Arr', 'top', 'Alinear al margen superior'],
        ['Med V', 'centerV', 'Centrar verticalmente en la hoja'],
        ['Abj', 'bottom', 'Alinear al margen inferior'],
    ].forEach(([txt, dir, tip]) => {
        const b = document.createElement('button');
        b.type = 'button';
        b.className = 'ed-align-btn';
        b.textContent = txt;
        b.title = tip;
        b.addEventListener('click', () => alignElementOnPage(el, dir));
        grp.appendChild(b);
    });
    bar.appendChild(grp);
}

function renderContextualBar() {
    const bar = qs('studioContextualBar');
    if (!bar) return;
    const el = getSel();
    if (!el) {
        bar.classList.add('is-hidden');
        bar.hidden = true;
        bar.replaceChildren();
        return;
    }

    bar.classList.remove('is-hidden');
    bar.hidden = false;
    bar.replaceChildren();

    const addLabel = (txt) => {
        const s = document.createElement('span');
        s.className = 'ed-ctx-title';
        s.textContent = txt;
        bar.appendChild(s);
    };

    const type = String(el.type || 'text').toLowerCase();
    const cat = getOrigenesCatalogo();

    if (type === 'data_grid') {
        addLabel('Tabla de Datos:');
        const selSrc = document.createElement('select');
        selSrc.className = 'ed-ctx-select';
        (cat.origenes || []).forEach((o) => {
            const opt = document.createElement('option');
            opt.value = o.codigo_origen;
            opt.textContent = o.nombre;
            selSrc.appendChild(opt);
        });
        selSrc.value = el.source_code || 'RESULTADOS_EJE';
        selSrc.addEventListener('change', () => {
            pushUndo();
            el.source_code = selSrc.value;
            const src = (cat.origenes || []).find((o) => o.codigo_origen === el.source_code);
            if (src) {
                el.title = src.nombre;
                el.columns = (src.columnas || []).map((c) => ({ key: c.key, label: c.label, align: c.align || 'left', visible: c.visible !== false }));
            }
            renderCanvas();
            renderContextualBar();
        });

        const inpTtl = document.createElement('input');
        inpTtl.type = 'text';
        inpTtl.className = 'ed-ctx-input';
        inpTtl.value = el.title || '';
        inpTtl.placeholder = 'Título de la tabla';
        inpTtl.addEventListener('input', () => { el.title = inpTtl.value; renderCanvas(); });

        const selBdr = document.createElement('select');
        selBdr.className = 'ed-ctx-select';
        [['horizontal', 'Líneas horizontales'], ['full', 'Bordes completos'], ['none', 'Sin bordes']].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            selBdr.appendChild(o);
        });
        selBdr.value = el.borderStyle || 'horizontal';
        selBdr.addEventListener('change', () => { pushUndo(); el.borderStyle = selBdr.value; renderCanvas(); });

        const chkZ = document.createElement('label');
        chkZ.className = 'ed-inline-check';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = el.zebra !== false;
        cb.addEventListener('change', () => { pushUndo(); el.zebra = cb.checked; renderCanvas(); });
        chkZ.append(cb, document.createTextNode('Cebra'));

        const btnCols = document.createElement('button');
        btnCols.type = 'button';
        btnCols.className = 'ed-ctl-btn ed-ctl-primary';
        btnCols.textContent = 'Configurar Columnas';
        btnCols.addEventListener('click', () => openDataGridColumnsModal(el));

        bar.append(selSrc, inpTtl, selBdr, chkZ, btnCols);
    } else if (type === 'chart_block' || type === 'riasec') {
        addLabel('Gráfico:');
        const selType = document.createElement('select');
        selType.className = 'ed-ctx-select';
        (cat.tipos_grafico || []).forEach((t) => {
            const o = document.createElement('option');
            o.value = t.codigo_tipo_grafico;
            o.textContent = t.nombre;
            selType.appendChild(o);
        });
        selType.value = el.chart_type || 'BARRAS_H';
        selType.addEventListener('change', () => { pushUndo(); el.chart_type = selType.value; renderCanvas(); });

        const selSrc = document.createElement('select');
        selSrc.className = 'ed-ctx-select';
        (cat.origenes || []).filter((o) => o.soporta_grafico).forEach((o) => {
            const opt = document.createElement('option');
            opt.value = o.codigo_origen;
            opt.textContent = o.nombre;
            selSrc.appendChild(opt);
        });
        selSrc.value = el.source_code || 'PERFIL_RIASEC';
        selSrc.addEventListener('change', () => { pushUndo(); el.source_code = selSrc.value; renderCanvas(); });

        const inpTtl = document.createElement('input');
        inpTtl.type = 'text';
        inpTtl.className = 'ed-ctx-input';
        inpTtl.value = el.title || '';
        inpTtl.placeholder = 'Título del gráfico';
        inpTtl.addEventListener('input', () => { el.title = inpTtl.value; renderCanvas(); });

        const colP = document.createElement('input');
        colP.type = 'color';
        colP.className = 'ed-ctl-color';
        colP.title = 'Color principal';
        colP.value = el.primaryColor || '#0F766E';
        colP.addEventListener('change', () => { pushUndo(); el.primaryColor = colP.value; renderCanvas(); });

        bar.append(selType, selSrc, inpTtl, colP);
    } else if (type === 'image' || type === 'logo') {
        addLabel('Logo / Imagen:');
        const selLogo = document.createElement('select');
        selLogo.className = 'ed-ctx-select';
        selLogo.title = 'Vincular a logotipo institucional versionado en base de datos';
        [
            ['', 'Imagen libre (solo esta plantilla)'],
            ['LOGO_PRINCIPAL', 'Logo Oficial ITNN (BD)'],
            ['LOGO_TECNM', 'Logo TecNM (BD)'],
            ['LOGO_RETO_IGUANA', 'Logo Reto Iguana (BD)'],
            ['LOGO_SEP', 'Logo SEP (BD)'],
            ['ISOTIPO', 'Isotipo Institucional (BD)'],
        ].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            selLogo.appendChild(o);
        });
        selLogo.value = el.logoCode || (type === 'logo' ? 'LOGO_PRINCIPAL' : '');
        selLogo.addEventListener('change', () => {
            pushUndo();
            el.logoCode = selLogo.value;
            if (el.logoCode) {
                el.src = getActiveLogoUrl(el.logoCode);
                el.name = selLogo.options[selLogo.selectedIndex].textContent.replace(' (BD)', '');
            }
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();
        });

        bar.appendChild(selLogo);

        const activeCode = selLogo.value;
        if (activeCode) {
            const versiones = getLogosHistorial().filter((l) => l.codigo_tipo_recurso === activeCode);
            if (versiones.length > 0) {
                const selVer = document.createElement('select');
                selVer.className = 'ed-ctx-select';
                selVer.title = 'Versiones históricas preservadas en base de datos';
                versiones.forEach((v) => {
                    const url = v.ruta_archivo.startsWith('/') || v.ruta_archivo.startsWith('http') ? v.ruta_archivo : `/${v.ruta_archivo}`;
                    const o = document.createElement('option');
                    o.value = url;
                    o.textContent = `v${v.version} · ${Number(v.es_activo) === 1 ? 'Vigente' : 'Histórica'}`;
                    selVer.appendChild(o);
                });
                if (el.src) selVer.value = el.src;
                selVer.addEventListener('change', () => { pushUndo(); el.src = selVer.value; renderCanvas(); });
                bar.appendChild(selVer);
            }

            const btnUpLogo = document.createElement('button');
            btnUpLogo.type = 'button';
            btnUpLogo.className = 'ed-ctl-btn ed-ctl-accent';
            btnUpLogo.title = 'Sube una nueva imagen, actualiza la versión vigente en la base de datos y preserva la anterior en documentos ya emitidos';
            btnUpLogo.textContent = 'Actualizar Logo (Nueva Versión BD)';
            btnUpLogo.addEventListener('click', () => {
                const inp = qs('inputUploadLogoVersionado');
                if (inp) { inp.dataset.logoCode = activeCode; inp.click(); }
            });
            bar.appendChild(btnUpLogo);
        } else {
            const btnImg = document.createElement('button');
            btnImg.type = 'button';
            btnImg.className = 'ed-ctl-btn ed-ctl-primary';
            btnImg.textContent = 'Cambiar Imagen';
            btnImg.addEventListener('click', () => {
                const inp = qs('inputUploadImagenStudio');
                if (inp) { inp.dataset.mode = 'replace-image'; inp.click(); }
            });
            bar.appendChild(btnImg);
        }

        const selFit = document.createElement('select');
        selFit.className = 'ed-ctx-select';
        [['contain', 'Ajustar completa'], ['cover', 'Cubrir espacio']].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            selFit.appendChild(o);
        });
        selFit.value = el.fit || 'contain';
        selFit.addEventListener('change', () => { pushUndo(); el.fit = selFit.value; renderCanvas(); });
        bar.appendChild(selFit);
    } else if (type === 'table' || type === 'table_block') {
        addLabel('Tabla Libre:');
        const selB = document.createElement('select');
        selB.className = 'ed-ctx-select';
        [['horizontal', 'Líneas horizontales'], ['all', 'Bordes completos'], ['none', 'Sin bordes']].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            selB.appendChild(o);
        });
        selB.value = el.border_mode || el.borderStyle || 'horizontal';
        selB.addEventListener('change', () => { pushUndo(); el.border_mode = selB.value; el.borderStyle = selB.value; renderCanvas(); });

        const mkTblBtn = (txt, fn) => {
            const b = document.createElement('button');
            b.type = 'button';
            b.className = 'ed-align-btn';
            b.textContent = txt;
            b.addEventListener('click', () => { pushUndo(); fn(); renderCanvas(); });
            return b;
        };

        bar.append(
            selB,
            mkTblBtn('+ Fila', () => {
                const cCount = (el.rows?.[0]?.cells?.length || el.rows?.[0]?.length || 2);
                el.rows = el.rows || [];
                el.rows.push({ cells: Array.from({ length: cCount }, () => ({ type: 'rich_text', text: 'Nuevo dato' })) });
            }),
            mkTblBtn('− Fila', () => { if ((el.rows?.length || 0) > 1) el.rows.pop(); }),
            mkTblBtn('+ Col', () => { (el.rows || []).forEach((r) => { if (r.cells) r.cells.push({ type: 'rich_text', text: 'Dato' }); else if (Array.isArray(r)) r.push('Dato'); }); }),
            mkTblBtn('− Col', () => { (el.rows || []).forEach((r) => { if (r.cells && r.cells.length > 1) r.cells.pop(); else if (Array.isArray(r) && r.length > 1) r.pop(); }); }),
        );
    } else if (type === 'signature' || type === 'signature_block') {
        addLabel('Firma:');
        const inpN = document.createElement('input');
        inpN.type = 'text';
        inpN.className = 'ed-ctx-input';
        inpN.value = el.signerName || el.nombre || '';
        inpN.placeholder = 'Nombre del firmante';
        inpN.addEventListener('input', () => { el.signerName = inpN.value; el.nombre = inpN.value; renderCanvas(); });
        const inpC = document.createElement('input');
        inpC.type = 'text';
        inpC.className = 'ed-ctx-input';
        inpC.value = el.signerRole || el.cargo || '';
        inpC.placeholder = 'Cargo oficial';
        inpC.addEventListener('input', () => { el.signerRole = inpC.value; el.cargo = inpC.value; renderCanvas(); });
        bar.append(inpN, inpC);
    } else if (type === 'qr' || type === 'qr_block') {
        addLabel('Código QR:');
        const chkUrl = document.createElement('label');
        chkUrl.className = 'ed-inline-check';
        const cb = document.createElement('input');
        cb.type = 'checkbox';
        cb.checked = Boolean(el.showUrl);
        cb.addEventListener('change', () => { pushUndo(); el.showUrl = cb.checked; renderCanvas(); });
        chkUrl.append(cb, document.createTextNode('Mostrar URL debajo del QR'));

        const btnAddUrl = document.createElement('button');
        btnAddUrl.type = 'button';
        btnAddUrl.className = 'ed-ctl-btn ed-ctl-primary';
        btnAddUrl.textContent = '+ Insertar campo Dirección de Validación QR';
        btnAddUrl.addEventListener('click', () => handleAction('add-qr-url'));

        bar.append(chkUrl, btnAddUrl);
    } else if (type === 'pagination') {
        addLabel('Paginación:');
        const selFmt = document.createElement('select');
        selFmt.className = 'ed-ctx-select';
        [['long', 'Página 1 de 3'], ['short', '1 / 3'], ['sheet', 'Hoja 1 de 3']].forEach(([v, t]) => {
            const o = document.createElement('option');
            o.value = v;
            o.textContent = t;
            selFmt.appendChild(o);
        });
        selFmt.value = el.format || 'long';
        selFmt.addEventListener('change', () => { pushUndo(); el.format = selFmt.value; renderCanvas(); });

        const chkRep = document.createElement('label');
        chkRep.className = 'ed-inline-check';
        const cbR = document.createElement('input');
        cbR.type = 'checkbox';
        cbR.checked = Boolean(el.repeatOnAllPages);
        cbR.addEventListener('change', () => { pushUndo(); el.repeatOnAllPages = cbR.checked; renderCanvas(); });
        chkRep.append(cbR, document.createTextNode('Repetir en todas las páginas'));

        bar.append(selFmt, chkRep);
    } else if (type === 'button') {
        addLabel('Botón:');
        const inpT = document.createElement('input');
        inpT.type = 'text';
        inpT.className = 'ed-ctx-input';
        inpT.value = el.text || '';
        inpT.placeholder = 'Texto del botón';
        inpT.addEventListener('input', () => { el.text = inpT.value; renderCanvas(); });
        const inpU = document.createElement('input');
        inpU.type = 'text';
        inpU.className = 'ed-ctx-input';
        inpU.value = el.url || '';
        inpU.placeholder = 'Enlace o {{correo.enlace_accion}}';
        inpU.addEventListener('input', () => { el.url = inpU.value; });
        const colB = document.createElement('input');
        colB.type = 'color';
        colB.className = 'ed-ctl-color';
        colB.value = el.bgColor || '#0F766E';
        colB.addEventListener('change', () => { pushUndo(); el.bgColor = colB.value; renderCanvas(); });
        bar.append(inpT, inpU, colB);
    } else if (type === 'line' || type === 'shape' || type === 'shape_block') {
        addLabel(type === 'line' ? 'Línea:' : 'Forma:');
        const colShape = document.createElement('input');
        colShape.type = 'color';
        colShape.className = 'ed-ctl-color';
        colShape.title = 'Color de forma o línea';
        colShape.value = type === 'line' ? (el.color || '#0F766E') : (el.fill || '#FACC15');
        colShape.addEventListener('change', () => {
            pushUndo();
            if (type === 'line') el.color = colShape.value;
            else el.fill = colShape.value;
            renderCanvas();
        });
        bar.append(colShape);
    } else {
        // Texto / Campo Dinámico (exacto a Captura 2 y 3!)
        addLabel('Texto / Dato:');
        const selTok = document.createElement('select');
        selTok.className = 'ed-ctx-select';
        const o0 = document.createElement('option');
        o0.value = '';
        o0.textContent = 'Reemplazar dato automático...';
        selTok.appendChild(o0);
        (st.bootstrap?.catalogos?.campos_dinamicos || []).forEach((c) => {
            const o = document.createElement('option');
            o.value = String(c.placeholder_token || '').replace(/[{}]/g, '').trim();
            o.textContent = c.etiqueta_visible || o.value;
            selTok.appendChild(o);
        });
        selTok.addEventListener('change', () => {
            if (!selTok.value) return;
            pushUndo();
            if (type === 'field') el.token = selTok.value;
            else el.text = `${el.text || ''} {{${selTok.value}}}`.trim();
            selTok.value = '';
            renderCanvas();
            renderContextualBar();
        });

        const valorTextoActual = type === 'field' ? (el.labelText || el.text || '') : (el.text || '');
        const esMultilinea = valorTextoActual.includes('\n');
        const inpTxt = document.createElement(esMultilinea ? 'textarea' : 'input');
        if (!esMultilinea) inpTxt.type = 'text';
        else inpTxt.rows = 2;
        inpTxt.className = 'ed-ctx-input';
        inpTxt.value = valorTextoActual;
        inpTxt.placeholder = type === 'field' ? 'Etiqueta o texto del campo...' : 'Escribe o edita el texto aquí...';
        inpTxt.addEventListener('input', () => {
            if (type === 'field' && el.labelText !== undefined) el.labelText = inpTxt.value;
            else el.text = inpTxt.value;
            renderCanvas();
            renderLayersPanel();
        });

        bar.append(selTok, inpTxt);
        if (type === 'field') {
            const chkL = document.createElement('label');
            chkL.className = 'ed-inline-check';
            const cb = document.createElement('input');
            cb.type = 'checkbox';
            cb.checked = Boolean(el.showLabel);
            cb.addEventListener('change', () => { pushUndo(); el.showLabel = cb.checked; renderCanvas(); });
            chkL.append(cb, document.createTextNode('Etiqueta'));
            bar.appendChild(chkL);
        }
    }

    // Controles numéricos de posición y tamaño (X, Y, Ancho, Alto en mm · SPEC-016)
    const posFields = [
        ['X', 'x_mm', 'x'],
        ['Y', 'y_mm', 'y'],
        ['An', 'w_mm', 'w'],
        ['Al', 'h_mm', 'h'],
    ];
    posFields.forEach(([lbl, keyMm, keyShort]) => {
        const wrap = document.createElement('label');
        wrap.className = 'ed-inline-field';
        const sp = document.createElement('span');
        sp.textContent = `${lbl}:`;
        const num = document.createElement('input');
        num.type = 'number';
        num.step = '0.5';
        num.className = 'ed-ctl-input w-14';
        num.value = String(Number(el[keyMm] ?? el[keyShort] ?? 0));
        num.addEventListener('change', () => {
            const v = Number(num.value);
            if (!Number.isFinite(v)) return;
            pushUndo();
            el[keyMm] = v;
            el[keyShort] = v;
            renderCanvas();
        });
        wrap.append(sp, num);
        bar.appendChild(wrap);
    });

    appendPageAlignControls(bar, el);
}

function getCurrentPageConfig() {
    const base = parseSchema(st.currentTpl).page_config || {};
    const opRaw = qs('inputBackgroundOpacity')?.value;
    const opNum = opRaw !== undefined && opRaw !== ''
        ? Math.max(0.1, Math.min(1, Number(opRaw) / 100))
        : Number(base.background_opacity ?? 1.0);
    return {
        background_image: String(qs('inputBackgroundImageUrl')?.value ?? base.background_image ?? '').trim(),
        background_fit: String(qs('selectBackgroundFit')?.value || base.background_fit || 'fill'),
        background_opacity: Number(opNum.toFixed(2)),
        header_height_mm: Number(qs('inputHeaderHeightMm')?.value ?? base.header_height_mm ?? 0),
        header_bg: String(qs('inputHeaderBg')?.value ?? base.header_bg ?? '#11244D'),
        footer_height_mm: Number(qs('inputFooterHeightMm')?.value ?? base.footer_height_mm ?? 0),
        footer_bg: String(qs('inputFooterBg')?.value ?? base.footer_bg ?? '#11244D'),
        watermark_text: String(qs('inputWatermarkText')?.value ?? base.watermark_text ?? '').trim(),
        watermark_opacity: Number(base.watermark_opacity ?? 0.08),
    };
}

function openDataGridColumnsModal(el) {
    const modal = qs('modalConfigurarColumnasGrid');
    const list = qs('dgColumnsModalList');
    if (!modal || !list) return;

    const rebuild = () => {
        list.replaceChildren();
        if (!Array.isArray(el.columns)) el.columns = [];
        el.columns.forEach((col, idx) => {
            const row = document.createElement('div');
            row.className = 'dg-col-row';

            const chk = document.createElement('input');
            chk.type = 'checkbox';
            chk.checked = col.visible !== false;
            chk.title = 'Mostrar u ocultar columna';
            chk.addEventListener('change', () => { pushUndo(); col.visible = chk.checked; renderCanvas(); });

            const inp = document.createElement('input');
            inp.type = 'text';
            inp.value = col.label || col.key;
            inp.addEventListener('input', () => { col.label = inp.value; renderCanvas(); });

            const al = document.createElement('select');
            [['left', 'Izquierda'], ['center', 'Centro'], ['right', 'Derecha']].forEach(([v, t]) => {
                const o = document.createElement('option');
                o.value = v;
                o.textContent = t;
                al.appendChild(o);
            });
            al.value = col.align || 'left';
            al.addEventListener('change', () => { pushUndo(); col.align = al.value; renderCanvas(); });

            const bUp = document.createElement('button');
            bUp.type = 'button';
            bUp.className = 'ed-ctl-btn';
            bUp.textContent = '↑';
            bUp.title = 'Subir orden';
            bUp.addEventListener('click', () => {
                if (idx <= 0) return;
                pushUndo();
                [el.columns[idx - 1], el.columns[idx]] = [el.columns[idx], el.columns[idx - 1]];
                rebuild();
                renderCanvas();
            });

            const bDn = document.createElement('button');
            bDn.type = 'button';
            bDn.className = 'ed-ctl-btn';
            bDn.textContent = '↓';
            bDn.title = 'Bajar orden';
            bDn.addEventListener('click', () => {
                if (idx >= el.columns.length - 1) return;
                pushUndo();
                [el.columns[idx + 1], el.columns[idx]] = [el.columns[idx], el.columns[idx + 1]];
                rebuild();
                renderCanvas();
            });

            row.append(chk, inp, al, bUp, bDn);
            list.appendChild(row);
        });
    };

    rebuild();
    modal.dataset.activeDgId = el.id;
    modal._rebuild = rebuild;
    modal.classList.remove('is-hidden');
}

function renderDynamicFieldsStrip() {
    const list = qs('dynFieldsList');
    if (!list) return;
    list.replaceChildren();
    const all = st.bootstrap?.catalogos?.campos_dinamicos || [];
    const filtered = all.filter((c) => {
        const cat = String(c.categoria_codigo || '').toUpperCase();
        return cat === st.dynCat || cat.startsWith(st.dynCat);
    });

    filtered.forEach((c) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'ed-dyn-chip';
        btn.textContent = `+ ${c.etiqueta_visible || c.codigo}`;
        btn.title = `Insertar ${c.etiqueta_visible || c.codigo}`;
        btn.addEventListener('click', () => insertDynamicField(c));
        list.appendChild(btn);
    });
}

function insertDynamicField(campo) {
    const token = String(campo.placeholder_token || '').replace(/[{}]/g, '').trim();
    const sel = getSel();
    pushUndo();
    if (sel && (sel.type === 'text' || sel.type === 'text_block')) {
        sel.text = `${sel.text || ''} {{${token}}}`.trim();
        renderCanvas();
        return;
    }
    const el = normalizeElement({
        id: uid('fld'),
        type: 'field',
        section: 'Cuerpo',
        name: campo.etiqueta_visible || 'Campo Dinámico',
        x_mm: 20,
        y_mm: 48,
        w_mm: 120,
        h_mm: 10,
        labelText: `${String(campo.etiqueta_visible || 'DATO').toUpperCase()}:`,
        showLabel: true,
        labelBold: true,
        labelColor: '#0F766E',
        layout: 'inline',
        token,
        style: { fontFamily: 'Inter, sans-serif', fontSize: 11, color: '#11244D', bold: false, align: 'left' },
    }, st.elements.length);
    st.elements.push(el);
    st.selectedId = el.id;
    renderCanvas();
    renderLayersPanel();
    renderContextualBar();
}

/* =========================================================================
   PERSISTENCIA Y ACCIONES DEL SERVIDOR
   ========================================================================= */
async function refreshTemplates() {
    const res = await apiJson(apiUrl('plantillas'));
    const lista = Array.isArray(res.data?.plantillas) ? res.data.plantillas : res.data?.data;
    if (res.ok && Array.isArray(lista)) {
        st.plantillas = lista;
        renderCatalog();
    }
}

async function saveCurrentTemplate(asCopy = false) {
    if (!st.currentTpl) return false;
    const titulo = String(qs('inputTituloPlantilla')?.value || st.currentTpl.titulo || 'Plantilla Oficial').trim();
    const tipo = qs('selectTipoDocumento')?.value || st.currentTpl.codigo_tipo_documento || 'KARDEX_INTEGRAL';
    const papel = qs('selectPapelCodigo')?.value || st.currentTpl.papel_codigo || 'CARTA';
    const orient = qs('selectOrientacion')?.value || st.currentTpl.orientacion || 'V';
    const fondo = qs('inputColorFondo')?.value || '#FFFFFF';
    const borde = qs('checkBordeDecorativo')?.checked ? 1 : 0;
    const mascara = qs('selectMascaraFolio')?.value || 'STANDARD_HEX';
    const estadoGuardar = asCopy ? 'BORRADOR' : (st.currentTpl.estado_codigo || 'BORRADOR');

    const payload = {
        id: asCopy ? null : (st.currentTpl.id || null),
        titulo: asCopy ? `${titulo} (Copia)` : titulo,
        codigo_tipo_documento: tipo,
        estado_codigo: estadoGuardar,
        papel_codigo: papel,
        orientacion: orient,
        mascara_folio_codigo: mascara,
        color_fondo: fondo,
        borde_decorativo: borde,
        schema_json: { version: '3.6', total_pages: st.totalPages, page_config: getCurrentPageConfig(), elements: st.elements },
        global_style_json: { font_family: 'Montserrat, Inter, sans-serif', color: '#11244D', font_size_pt: 11 },
    };

    const res = await apiJson(apiUrl('plantillas'), {
        method: 'POST',
        body: JSON.stringify(payload),
    });

    if (res.ok && res.data?.success) {
        const saved = res.data?.data || res.data?.plantilla;
        if (saved && saved.id) {
            st.currentTpl = { ...st.currentTpl, ...payload, ...saved };
            if (qs('inputTituloPlantilla')) qs('inputTituloPlantilla').value = st.currentTpl.titulo || payload.titulo;
        }
        st.undoStack = [];
        st.redoStack = [];
        await refreshTemplates();
        showToast(asCopy ? 'Copia guardada en el catálogo.' : 'Cambios guardados correctamente.', 'success');
        return true;
    }

    showToast(res.data?.message || 'No se pudieron guardar los cambios.', 'error');
    return false;
}

async function cloneTemplate(id) {
    const res = await apiJson(apiUrl(`plantillas/${encodeURIComponent(id)}/clonar`), {
        method: 'POST',
        body: JSON.stringify({}),
    });
    if (res.ok && res.data?.success) {
        await refreshTemplates();
        showToast('Plantilla copiada correctamente.', 'success');
    } else {
        showToast(res.data?.message || 'No fue posible copiar la plantilla.', 'error');
    }
}

async function toggleTemplateActive(id, activate) {
    const endpoint = activate
        ? apiUrl(`plantillas/${encodeURIComponent(id)}/activar`)
        : apiUrl(`plantillas/${encodeURIComponent(id)}/desactivar`);

    const res = await apiJson(endpoint, { method: 'POST', body: JSON.stringify({}) });
    if (res.ok && res.data?.success) {
        await refreshTemplates();
        showToast(activate ? 'Plantilla activada como vigente.' : 'Plantilla desactivada (conservada en historial).', 'success');
    } else {
        showToast(res.data?.message || 'No se pudo actualizar el estado de la plantilla.', 'error');
    }
}

function openServerPreview(id) {
    const modal = qs('modalSandboxPreview');
    const iframe = qs('iframeSandboxV34');
    if (!modal || !iframe) return;
    modal.dataset.previewId = id || st.currentTpl?.id || '';
    if (modal.dataset.previewId) {
        iframe.src = apiUrl(`plantillas/${encodeURIComponent(modal.dataset.previewId)}/preview`);
    }
    modal.classList.remove('is-hidden');
}

function openNewTemplateModal() {
    const selTipo = qs('nuevaTplTipo');
    const selBase = qs('nuevaTplBase');
    if (selTipo) {
        selTipo.replaceChildren();
        (st.bootstrap?.catalogos?.tipos_documento || []).forEach((t) => {
            const o = document.createElement('option');
            o.value = t.codigo_tipo_documento;
            o.textContent = t.nombre;
            selTipo.appendChild(o);
        });
    }
    if (selBase) {
        selBase.replaceChildren();
        const optBlank = document.createElement('option');
        optBlank.value = '';
        optBlank.textContent = 'Hoja en blanco (desde cero)';
        selBase.appendChild(optBlank);
        st.plantillas.forEach((p) => {
            const o = document.createElement('option');
            o.value = p.id;
            o.textContent = `Basada en: ${p.titulo}`;
            selBase.appendChild(o);
        });
    }
    if (qs('nuevaTplNombre')) qs('nuevaTplNombre').value = '';
    qs('modalNuevaPlantillaBase')?.classList.remove('is-hidden');
}

function createTemplateFromModal() {
    const nombre = String(qs('nuevaTplNombre')?.value || '').trim() || 'Nueva Plantilla Oficial';
    const tipo = qs('nuevaTplTipo')?.value || 'KARDEX_INTEGRAL';
    const baseId = qs('nuevaTplBase')?.value || '';
    const papel = qs('nuevaTplPapel')?.value || 'CARTA';
    const orient = qs('nuevaTplOrient')?.value || 'V';

    let baseElements = [
        {
            id: uid('hdr'),
            type: 'text',
            section: 'Encabezado',
            name: 'Encabezado Institucional',
            x_mm: 16, y_mm: 14, w_mm: 180, h_mm: 14,
            text: 'INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT — RETO IGUANA',
            style: { fontFamily: 'Montserrat, sans-serif', fontSize: 13, color: '#11244D', bold: true, align: 'center' },
        },
        {
            id: uid('lin'),
            type: 'line',
            section: 'Encabezado',
            name: 'Línea Institucional',
            x_mm: 16, y_mm: 30, w_mm: 180, h_mm: 2,
            color: '#FACC15',
        },
    ];

    let basePageConfig = {};
    let baseBorde = 1;
    if (baseId) {
        const found = st.plantillas.find((p) => p.id === baseId);
        if (found) {
            baseElements = parseElements(found);
            basePageConfig = deepClone(parseSchema(found).page_config || {});
            baseBorde = Number(found.borde_decorativo ?? 0);
        }
    }

    qs('modalNuevaPlantillaBase')?.classList.add('is-hidden');
    openEditor({
        id: null,
        titulo: nombre,
        codigo_tipo_documento: tipo,
        papel_codigo: papel,
        orientacion: orient,
        color_fondo: '#FFFFFF',
        borde_decorativo: baseBorde,
        mascara_folio_codigo: 'STANDARD_HEX',
        schema_json: { version: '3.6', page_config: basePageConfig, elements: baseElements },
    });
}

/* =========================================================================
   ACCIONES DEL EDITOR Y EVENTOS
   ========================================================================= */
function handleAction(action, triggerEl) {
    switch (action) {
        case 'open-new-modal': openNewTemplateModal(); break;
        case 'confirm-create-template': createTemplateFromModal(); break;
        case 'back-to-catalog': backToCatalog(); break;
        case 'toggle-layers':
            qs('studioLayersPanel')?.classList.toggle('is-collapsed');
            setTimeout(() => fitZoomToStage(), 120);
            break;
        case 'toggle-guides':
            st.showGuides = !st.showGuides;
            qs('btnToggleGuiasTop')?.classList.toggle('is-active', st.showGuides);
            renderCanvas();
            break;
        case 'page-prev':
            if (st.currentPage > 1) { st.currentPage--; st.selectedId = null; updatePageNavUi(); renderCanvas(); renderContextualBar(); }
            break;
        case 'page-next':
            if (st.currentPage < st.totalPages) { st.currentPage++; st.selectedId = null; updatePageNavUi(); renderCanvas(); renderContextualBar(); }
            break;
        case 'page-add':
            pushUndo();
            st.totalPages++;
            st.currentPage = st.totalPages;
            st.selectedId = null;
            updatePageNavUi();
            renderCanvas();
            renderContextualBar();
            showToast(`Página ${st.currentPage} agregada.`, 'success');
            break;
        case 'page-remove':
            if (st.totalPages <= 1) return;
            pushUndo();
            st.elements = st.elements.filter((e) => Number(e.page || 1) !== st.currentPage);
            st.elements.forEach((e) => { if (Number(e.page || 1) > st.currentPage) e.page = Number(e.page) - 1; });
            st.totalPages--;
            st.currentPage = Math.min(st.currentPage, st.totalPages);
            st.selectedId = null;
            updatePageNavUi();
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();
            break;
        case 'zoom-in': setZoom(st.zoom + 0.1); break;
        case 'zoom-out': setZoom(st.zoom - 0.1); break;
        case 'zoom-fit': fitZoomToStage(); break;
        case 'undo':
            if (st.undoStack.length > 0) {
                st.redoStack.push(deepClone(st.elements));
                st.elements = st.undoStack.pop();
                renderCanvas();
                renderLayersPanel();
                renderContextualBar();
            }
            break;
        case 'redo':
            if (st.redoStack.length > 0) {
                st.undoStack.push(deepClone(st.elements));
                st.elements = st.redoStack.pop();
                renderCanvas();
                renderLayersPanel();
                renderContextualBar();
            }
            break;
        case 'save': saveCurrentTemplate(false); break;
        case 'save-as-copy': saveCurrentTemplate(true); break;
        case 'save-and-back':
            saveCurrentTemplate(false).then((ok) => { if (ok) backToCatalog(true); });
            break;
        case 'preview-sandbox':
            if (st.currentTpl?.id) openServerPreview(st.currentTpl.id);
            else showToast('Guarda primero la plantilla para generar la vista previa.', 'info');
            break;
        case 'export-pdf': {
            const id = qs('modalSandboxPreview')?.dataset?.previewId || st.currentTpl?.id;
            if (id) window.open(apiUrl(`plantillas/${encodeURIComponent(id)}/pdf-protegido`), '_blank');
            else showToast('Guarda primero la plantilla para descargar PDF.', 'info');
            break;
        }
        case 'export-html': {
            const id = qs('modalSandboxPreview')?.dataset?.previewId || st.currentTpl?.id;
            if (id) window.open(apiUrl(`plantillas/${encodeURIComponent(id)}/html-protegido`), '_blank');
            break;
        }
        case 'close-modal': {
            const mId = triggerEl?.dataset?.modalId;
            if (mId) qs(mId)?.classList.add('is-hidden');
            break;
        }
        case 'toggle-bold': toggleStyleProp('bold'); break;
        case 'toggle-italic': toggleStyleProp('italic'); break;
        case 'toggle-underline': toggleStyleProp('underline'); break;
        case 'align-left': setStyleProp('align', 'left'); break;
        case 'align-center': setStyleProp('align', 'center'); break;
        case 'align-right': setStyleProp('align', 'right'); break;
        case 'align-justify': setStyleProp('align', 'justify'); break;
        case 'clear-bg': {
            const el = getSel();
            if (el) { pushUndo(); delete el.bgColor; renderCanvas(); }
            break;
        }
        case 'layer-up': moveLayer(1); break;
        case 'layer-down': moveLayer(-1); break;
        case 'duplicate': {
            const el = getSel();
            if (!el) return;
            pushUndo();
            const copy = deepClone(el);
            copy.id = uid('dup');
            copy.x_mm += 5;
            copy.y_mm += 5;
            st.elements.push(copy);
            st.selectedId = copy.id;
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();
            break;
        }
        case 'delete': {
            const el = getSel();
            if (!el || el.locked) return;
            pushUndo();
            st.elements = st.elements.filter((x) => x.id !== el.id);
            st.selectedId = null;
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();
            break;
        }
        case 'dg-add-column': {
            const modal = qs('modalConfigurarColumnasGrid');
            const el = st.elements.find((x) => x.id === (modal?.dataset?.activeDgId || st.selectedId));
            if (!el || el.type !== 'data_grid') return;
            const cat = getOrigenesCatalogo();
            const src = (cat.origenes || []).find((o) => o.codigo_origen === el.source_code);
            const used = new Set((el.columns || []).map((c) => c.key));
            const nextCol = (src?.columnas || []).find((c) => !used.has(c.key));
            pushUndo();
            if (nextCol) el.columns.push({ key: nextCol.key, label: nextCol.label, align: nextCol.align || 'left', visible: true });
            else el.columns.push({ key: `col_${el.columns.length + 1}`, label: `Columna ${el.columns.length + 1}`, align: 'left', visible: true });
            if (modal?._rebuild) modal._rebuild();
            renderCanvas();
            break;
        }
        case 'add-text':
            addNewElement({ type: 'text', name: 'Texto Editable', section: 'Cuerpo', w_mm: 120, h_mm: 12, text: 'Doble clic para editar este texto', style: { fontFamily: 'Montserrat, sans-serif', fontSize: 12, color: '#11244D', bold: false, align: 'left' } });
            break;
        case 'add-field':
            addNewElement({ type: 'field', name: 'Campo Dinámico', section: 'Cuerpo', w_mm: 120, h_mm: 10, labelText: 'NOMBRE:', showLabel: true, labelBold: true, labelColor: '#0F766E', layout: 'inline', token: 'destinatario.nombre_completo', style: { fontFamily: 'Inter, sans-serif', fontSize: 11, color: '#11244D', bold: true, align: 'left' } });
            break;
        case 'add-datagrid': {
            const cat = getOrigenesCatalogo();
            const src = (cat.origenes || [])[0];
            const cols = (src?.columnas || [{ key: 'eje', label: 'Eje Temático', align: 'left', visible: true }, { key: 'puntaje', label: 'Puntaje', align: 'center', visible: true }]).map((c) => ({ key: c.key, label: c.label, align: c.align || 'left', visible: c.visible !== false }));
            addNewElement({ type: 'data_grid', name: 'Tabla de Datos', section: 'Cuerpo', w_mm: 180, h_mm: 68, source_code: src?.codigo_origen || 'RESULTADOS_EJE', title: src?.nombre || 'Resultados por Eje Temático', borderStyle: 'horizontal', zebra: true, headerBg: '#11244D', headerColor: '#FFFFFF', columns: cols });
            break;
        }
        case 'add-chart':
            addNewElement({ type: 'chart_block', name: 'Gráfico de Datos', section: 'Cuerpo', w_mm: 180, h_mm: 78, chart_type: 'BARRAS_H', source_code: 'PERFIL_RIASEC', title: 'Perfil Orientativo de Áreas de Interés', primaryColor: '#0F766E', accentColor: '#11244D' });
            break;
        case 'add-table':
        case 'add-table-clean':
            addNewElement({ type: 'table_block', name: 'Tabla Libre', section: 'Cuerpo', w_mm: 170, h_mm: 28, border_mode: action === 'add-table-clean' ? 'none' : 'horizontal', rows: [{ cells: [{ type: 'rich_text', text: 'Columna 1' }, { type: 'rich_text', text: 'Columna 2' }] }, { cells: [{ type: 'rich_text', text: '{{participante.nombre}}' }, { type: 'rich_text', text: '{{plantel.nombre}}' }] }] });
            break;
        case 'add-image': {
            const inp = qs('inputUploadImagenStudio');
            if (inp) { inp.dataset.mode = 'add-image'; inp.click(); }
            break;
        }
        case 'upload-background': {
            const inp = qs('inputUploadImagenStudio');
            if (inp) { inp.dataset.mode = 'background-image'; inp.click(); }
            break;
        }
        case 'clear-background': {
            if (qs('inputBackgroundImageUrl')) qs('inputBackgroundImageUrl').value = '';
            syncFondoRapidoSelect('');
            renderCanvas();
            showToast('Fondo de hoja retirado. Guarda para aplicar el cambio.', 'info');
            break;
        }
        case 'add-logo':
            addNewElement({ type: 'logo', name: 'Logo Oficial ITNN', section: 'Encabezado', logoCode: 'LOGO_PRINCIPAL', src: getActiveLogoUrl('LOGO_PRINCIPAL'), x_mm: 18, y_mm: 12, w_mm: 40, h_mm: 16 });
            break;
        case 'add-signature':
            addNewElement({ type: 'signature', name: 'Bloque de Firma', section: 'Pie de página', x_mm: 64, y_mm: 226, w_mm: 86, h_mm: 28, signerName: 'Dirección General ITNN', signerRole: 'Director del Instituto Tecnológico del Norte de Nayarit' });
            break;
        case 'add-oficio-num':
            addNewElement({ type: 'field', name: 'Número de Oficio', section: 'Encabezado', x_mm: 96, y_mm: 32, w_mm: 106, h_mm: 8, labelText: 'OFICIO No.:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'documento.numero_oficio', style: { fontFamily: 'Inter, sans-serif', fontSize: 9, color: '#1E293B', bold: false, align: 'right' } });
            break;
        case 'add-oficio-asunto':
            addNewElement({ type: 'field', name: 'Asunto del Oficio', section: 'Encabezado', x_mm: 96, y_mm: 40, w_mm: 106, h_mm: 10, labelText: 'ASUNTO:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'documento.asunto', style: { fontFamily: 'Inter, sans-serif', fontSize: 9, color: '#1E293B', bold: false, align: 'right' } });
            break;
        case 'add-oficio-acuse':
            addNewElement({ type: 'text', name: 'Acuse A Quien Corresponda', section: 'Cuerpo', x_mm: 16, y_mm: 54, w_mm: 100, h_mm: 9, text: '{{documento.acuse_destinatario}}', style: { fontFamily: 'Montserrat, sans-serif', fontSize: 10.5, color: '#11244D', bold: true, align: 'left' } });
            break;
        case 'add-pagination':
            addNewElement({ type: 'pagination', name: 'Paginación del Documento', section: 'Pie de página', repeatOnAllPages: true, format: 'long', x_mm: 152, y_mm: 263, w_mm: 50, h_mm: 8, style: { fontFamily: 'Inter, sans-serif', fontSize: 8.5, color: '#475569', bold: true, align: 'right' } });
            break;
        case 'add-libro':
            addNewElement({ type: 'field', name: 'Libro Oficial', section: 'Pie de página', x_mm: 16, y_mm: 256, w_mm: 40, h_mm: 8, labelText: 'LIBRO:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'registro.libro', style: { fontFamily: 'Inter, sans-serif', fontSize: 8.5, color: '#334155', align: 'left' } });
            break;
        case 'add-hoja':
            addNewElement({ type: 'field', name: 'Hoja Oficial', section: 'Pie de página', x_mm: 58, y_mm: 256, w_mm: 36, h_mm: 8, labelText: 'HOJA:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'registro.hoja', style: { fontFamily: 'Inter, sans-serif', fontSize: 8.5, color: '#334155', align: 'left' } });
            break;
        case 'add-registro':
            addNewElement({ type: 'field', name: 'Número de Registro', section: 'Pie de página', x_mm: 96, y_mm: 256, w_mm: 40, h_mm: 8, labelText: 'REG.:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'registro.numero', style: { fontFamily: 'Inter, sans-serif', fontSize: 8.5, color: '#334155', align: 'left' } });
            break;
        case 'add-folio':
            addNewElement({ type: 'field', name: 'Folio Oficial', section: 'Pie de página', x_mm: 16, y_mm: 264, w_mm: 120, h_mm: 8, labelText: 'FOLIO:', showLabel: true, labelBold: true, labelColor: '#11244D', layout: 'inline', token: 'registro.folio_principal', style: { fontFamily: 'Inter, sans-serif', fontSize: 8.5, color: '#334155', align: 'left' } });
            break;
        case 'add-qr-url':
            addNewElement({ type: 'field', name: 'Dirección de Validación QR', section: 'Pie de página', x_mm: 16, y_mm: 255, w_mm: 150, h_mm: 8, labelText: 'VERIFICAR EN:', showLabel: true, labelBold: true, labelColor: '#0F766E', layout: 'inline', token: 'registro.url_verificacion_qr', style: { fontFamily: 'Inter, sans-serif', fontSize: 7.5, color: '#334155', align: 'left' } });
            break;
        case 'add-qr':
            addNewElement({ type: 'qr', name: 'Código QR de Validación', section: 'Pie de página', x_mm: 170, y_mm: 224, w_mm: 30, h_mm: 30, showUrl: false });
            break;
        case 'add-line':
            addNewElement({ type: 'line', name: 'Línea Institucional', section: 'Encabezado', w_mm: 180, h_mm: 2, color: '#0F766E' });
            break;
        case 'add-button':
            addNewElement({ type: 'button', name: 'Botón de Enlace', section: 'Cuerpo', x_mm: 60, y_mm: 120, w_mm: 92, h_mm: 13, text: 'Abrir Portal Oficial', url: '{{correo.enlace_accion}}', bgColor: '#0F766E', textColor: '#FFFFFF' });
            break;
        default:
            break;
    }
}

function addNewElement(spec) {
    pushUndo();
    const el = normalizeElement({ id: uid(spec.type || 'el'), page: st.currentPage || 1, x_mm: 18, y_mm: 52, ...spec }, st.elements.length);
    st.elements.push(el);
    st.selectedId = el.id;
    renderCanvas();
    renderLayersPanel();
    renderContextualBar();
}

function toggleStyleProp(prop) {
    const el = getSel();
    if (!el || el.locked) return;
    pushUndo();
    el.style = el.style || {};
    el.style[prop] = !el.style[prop];
    renderCanvas();
}

function setStyleProp(prop, val) {
    const el = getSel();
    if (!el || el.locked) return;
    pushUndo();
    el.style = el.style || {};
    el.style[prop] = val;
    if (prop === 'align') el.align = val;
    renderCanvas();
}

function moveLayer(delta) {
    const idx = st.elements.findIndex((e) => e.id === st.selectedId);
    const target = idx + delta;
    if (idx < 0 || target < 0 || target >= st.elements.length) return;
    pushUndo();
    const [item] = st.elements.splice(idx, 1);
    st.elements.splice(target, 0, item);
    st.elements.forEach((e, i) => { e.z_index = 10 + i; });
    renderCanvas();
    renderLayersPanel();
}

function bindEvents() {
    const root = qs('moduloMotorPlantillasV34');
    if (!root || root.dataset.boundPla160 === '1') return;
    root.dataset.boundPla160 = '1';

    root.addEventListener('click', (ev) => {
        const actBtn = ev.target.closest('[data-studio-action]');
        if (actBtn) { handleAction(actBtn.dataset.studioAction, actBtn); return; }

        const ribBtn = ev.target.closest('[data-ribbon-tab]');
        if (ribBtn) {
            const tab = ribBtn.dataset.ribbonTab;
            root.querySelectorAll('[data-ribbon-tab]').forEach((b) => b.classList.toggle('is-active', b.dataset.ribbonTab === tab));
            root.querySelectorAll('[data-ribbon-panel]').forEach((p) => p.classList.toggle('is-active', p.dataset.ribbonPanel === tab));
            return;
        }

        const catBtn = ev.target.closest('[data-lib-cat]');
        if (catBtn) {
            st.libCat = catBtn.dataset.libCat || 'TODAS';
            root.querySelectorAll('[data-lib-cat]').forEach((b) => b.classList.toggle('is-active', b.dataset.libCat === st.libCat));
            renderCatalog();
            return;
        }

        const stateBtn = ev.target.closest('[data-lib-state]');
        if (stateBtn) {
            st.libState = stateBtn.dataset.libState || 'ALL';
            root.querySelectorAll('[data-lib-state]').forEach((b) => b.classList.toggle('is-active', b.dataset.libState === st.libState));
            renderCatalog();
            return;
        }

        const dynBtn = ev.target.closest('[data-dyn-cat]');
        if (dynBtn) {
            st.dynCat = dynBtn.dataset.dynCat || 'PARTICIPANTE';
            root.querySelectorAll('[data-dyn-cat]').forEach((b) => b.classList.toggle('is-active', b.dataset.dynCat === st.dynCat));
            renderDynamicFieldsStrip();
            return;
        }

        const lMode = ev.target.closest('[data-layers-mode]');
        if (lMode) {
            st.layersMode = lMode.dataset.layersMode || 'sections';
            root.querySelectorAll('[data-layers-mode]').forEach((b) => b.classList.toggle('is-active', b.dataset.layersMode === st.layersMode));
            renderLayersPanel();
        }
    });

    qs('libSearchInput')?.addEventListener('input', (ev) => {
        st.libSearch = ev.target.value || '';
        renderCatalog();
    });

    qs('inputBuscarCapaStudio')?.addEventListener('input', () => renderLayersPanel());
    qs('selectModoDatosVista')?.addEventListener('change', (ev) => { st.dataMode = ev.target.value; renderCanvas(); });

    qs('ctlFontFamily')?.addEventListener('change', (ev) => setStyleProp('fontFamily', ev.target.value));
    qs('ctlFontSize')?.addEventListener('change', (ev) => setStyleProp('fontSize', Number(ev.target.value) || 11));
    qs('ctlTextColor')?.addEventListener('change', (ev) => setStyleProp('color', ev.target.value));
    qs('ctlBgColor')?.addEventListener('change', (ev) => {
        const el = getSel();
        if (!el) return;
        pushUndo();
        el.bgColor = ev.target.value;
        renderCanvas();
    });
    qs('ctlBorderStyle')?.addEventListener('change', (ev) => {
        const el = getSel();
        if (!el) return;
        pushUndo();
        el.boxBorderStyle = ev.target.value;
        renderCanvas();
    });
    qs('ctlBorderColor')?.addEventListener('change', (ev) => {
        const el = getSel();
        if (!el) return;
        pushUndo();
        el.boxBorderColor = ev.target.value;
        if (!el.boxBorderStyle || el.boxBorderStyle === 'none') el.boxBorderStyle = 'thin';
        if (qs('ctlBorderStyle')) qs('ctlBorderStyle').value = el.boxBorderStyle;
        renderCanvas();
    });
    qs('ctlOpacity')?.addEventListener('input', (ev) => {
        const el = getSel();
        if (!el) return;
        el.opacity = Math.max(0.1, Math.min(1, Number(ev.target.value) / 100));
        renderCanvas();
    });

    // Subida versionada de logotipo institucional en BD (conserva historial para documentos ya emitidos)
    qs('inputUploadLogoVersionado')?.addEventListener('change', async (ev) => {
        const file = ev.target.files?.[0];
        const code = ev.target.dataset.logoCode || 'LOGO_PRINCIPAL';
        if (!file) return;
        const fd = new FormData();
        fd.append('codigo_tipo_recurso', code);
        fd.append('archivo', file);
        try {
            const resp = await fetch(apiUrl('logos/actualizar'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': getCsrf(), Accept: 'application/json' },
                body: fd,
            });
            const data = await resp.json();
            if (!resp.ok || !data?.success || !data?.url) {
                showToast(data?.message || 'No se pudo actualizar el logotipo.', 'error');
                return;
            }
            if (Array.isArray(data.historial) && st.bootstrap?.catalogos) {
                st.bootstrap.catalogos.logos_institucionales = data.historial;
            }
            const sel = getSel();
            if (sel && (sel.type === 'logo' || sel.type === 'image')) {
                pushUndo();
                sel.logoCode = code;
                sel.src = data.url;
                renderCanvas();
                renderContextualBar();
            }
            showToast(`Logo actualizado a v${data.version}. Las versiones anteriores se preservan en documentos ya emitidos.`, 'success');
        } catch {
            showToast('Error al actualizar el logotipo institucional.', 'error');
        } finally {
            ev.target.value = '';
        }
    });

    ['selectPapelCodigo', 'selectOrientacion', 'inputColorFondo', 'checkBordeDecorativo'].forEach((id) => {
        qs(id)?.addEventListener('change', () => { renderCanvas(); fitZoomToStage(); });
    });

    qs('selectTipoDocumento')?.addEventListener('change', (ev) => {
        if (!st.currentTpl) return;
        st.currentTpl.codigo_tipo_documento = ev.target.value;
        const tMap = getTiposMap();
        if (qs('badgeTipoPlantillaEditor')) qs('badgeTipoPlantillaEditor').textContent = tMap[ev.target.value] || 'Plantilla';
    });

    // Subida real de imágenes
    qs('inputUploadImagenStudio')?.addEventListener('change', async (ev) => {
        const file = ev.target.files?.[0];
        if (!file) return;
        const fd = new FormData();
        fd.append('archivo', file);
        try {
            const resp = await fetch(apiUrl('media/upload'), {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'X-CSRF-TOKEN': getCsrf(), Accept: 'application/json' },
                body: fd,
            });
            const data = await resp.json();
            if (!resp.ok || !data?.success || !data?.url) {
                showToast(data?.message || 'Formato de imagen no válido.', 'error');
                return;
            }
            if (ev.target.dataset.mode === 'background-image') {
                if (qs('inputBackgroundImageUrl')) qs('inputBackgroundImageUrl').value = data.url;
                syncFondoRapidoSelect(data.url);
                if (qs('selectBackgroundFit')) qs('selectBackgroundFit').value = 'fill';
                renderCanvas();
                showToast('Imagen de fondo cargada en la hoja. Guarda la plantilla para conservarla.', 'success');
                return;
            }
            if (ev.target.dataset.mode === 'replace-image') {
                const sel = getSel();
                if (sel && (sel.type === 'image' || sel.type === 'logo')) {
                    pushUndo();
                    sel.src = data.url;
                    renderCanvas();
                    showToast('Imagen actualizada.', 'success');
                    return;
                }
            }
            addNewElement({ type: 'image', name: file.name.slice(0, 28), section: 'Cuerpo', w_mm: 64, h_mm: 42, src: data.url, fit: 'contain', opacity: 1 });
            showToast('Imagen insertada en la hoja.', 'success');
        } catch {
            showToast('No se pudo subir la imagen.', 'error');
        } finally {
            ev.target.value = '';
        }
    });

    // Zoom con Ctrl + Rueda en el lienzo
    qs('studioStage')?.addEventListener('wheel', (ev) => {
        if (!ev.ctrlKey) return;
        ev.preventDefault();
        setZoom(st.zoom + (ev.deltaY < 0 ? 0.08 : -0.08));
    }, { passive: false });

    // Interacción en el lienzo (selección, arrastre, 8 tiradores, doble clic)
    const sheet = qs('studioSheet');
    if (sheet) {
        sheet.addEventListener('mousedown', (ev) => {
            const rh = ev.target.closest('[data-resize-dir]');
            const elNode = ev.target.closest('[data-el-id]');
            if (!elNode) {
                st.selectedId = null;
                renderCanvas();
                renderLayersPanel();
                renderContextualBar();
                return;
            }
            const id = elNode.dataset.elId;
            if (st.editingId === id) return;
            st.selectedId = id;
            renderCanvas();
            renderLayersPanel();
            renderContextualBar();

            const el = getSel();
            if (!el || el.locked) return;
            ev.preventDefault();

            if (rh) {
                st.drag = { mode: 'resize', dir: rh.dataset.resizeDir, startX: ev.clientX, startY: ev.clientY, orig: { x: el.x_mm, y: el.y_mm, w: el.w_mm, h: el.h_mm } };
            } else {
                st.drag = { mode: 'move', startX: ev.clientX, startY: ev.clientY, orig: { x: el.x_mm, y: el.y_mm, w: el.w_mm, h: el.h_mm } };
            }
        });

        sheet.addEventListener('dblclick', (ev) => {
            const elNode = ev.target.closest('[data-el-id]');
            if (!elNode) return;
            const el = st.elements.find((x) => x.id === elNode.dataset.elId);
            if (!el || el.locked) return;

            if (el.type === 'text' || el.type === 'text_block') {
                const box = elNode.querySelector('.ed-text-inner');
                if (!box) return;
                st.editingId = el.id;
                box.contentEditable = 'true';
                box.textContent = el.text || stripSimpleHtml(el.html || el.content || '');
                box.focus();
                box.addEventListener('blur', () => {
                    pushUndo();
                    el.text = box.textContent || '';
                    delete el.html;
                    st.editingId = null;
                    renderCanvas();
                }, { once: true });
            } else if (el.type === 'table' || el.type === 'table_block') {
                const td = ev.target.closest('td');
                if (!td) return;
                const r = Number(td.dataset.r);
                const c = Number(td.dataset.c);
                st.editingId = el.id;
                td.contentEditable = 'true';
                td.focus();
                td.addEventListener('blur', () => {
                    pushUndo();
                    if (el.rows?.[r]?.cells?.[c]) el.rows[r].cells[c].text = td.textContent || '';
                    else if (Array.isArray(el.rows?.[r])) el.rows[r][c] = td.textContent || '';
                    st.editingId = null;
                    renderCanvas();
                }, { once: true });
            } else if (el.type === 'data_grid') {
                openDataGridColumnsModal(el);
            } else if (el.type === 'field' || el.type === 'button' || el.type === 'signature' || el.type === 'signature_block') {
                const ctxInp = qs('studioContextualBar')?.querySelector('input[type="text"]');
                if (ctxInp) { ctxInp.focus(); ctxInp.select(); }
            } else if (el.type === 'logo' || el.type === 'image') {
                if (el.logoCode) {
                    const inp = qs('inputUploadLogoVersionado');
                    if (inp) { inp.dataset.logoCode = el.logoCode; inp.click(); }
                } else {
                    const inp = qs('inputUploadImagenStudio');
                    if (inp) { inp.dataset.mode = 'replace-image'; inp.click(); }
                }
            }
        });
    }

    if (!st.globalBound) {
        st.globalBound = true;
        window.addEventListener('mousemove', (ev) => {
            if (!st.drag) return;
            const el = getSel();
            if (!el) return;
            const dx = (ev.clientX - st.drag.startX) / (MM_TO_PX * st.zoom);
            const dy = (ev.clientY - st.drag.startY) / (MM_TO_PX * st.zoom);
            const o = st.drag.orig;

            if (st.drag.mode === 'move') {
                let nx = Math.max(0, Math.round((o.x + dx) * 2) / 2);
                let ny = Math.max(0, Math.round((o.y + dy) * 2) / 2);
                const dims = getPageDimsMm(qs('selectPapelCodigo')?.value || st.currentTpl?.papel_codigo, qs('selectOrientacion')?.value || st.currentTpl?.orientacion);
                const sv = qs('snapGuideV');
                const sh = qs('snapGuideH');
                if (Math.abs((nx + el.w_mm / 2) - dims.w / 2) < 2) {
                    nx = Math.round(((dims.w - el.w_mm) / 2) * 2) / 2;
                    if (sv) { sv.style.display = 'block'; sv.style.left = `${dims.w / 2}mm`; }
                } else if (sv) sv.style.display = 'none';
                if (Math.abs((ny + el.h_mm / 2) - dims.h / 2) < 2) {
                    ny = Math.round(((dims.h - el.h_mm) / 2) * 2) / 2;
                    if (sh) { sh.style.display = 'block'; sh.style.top = `${dims.h / 2}mm`; }
                } else if (sh) sh.style.display = 'none';
                el.x_mm = nx;
                el.y_mm = ny;
                renderCanvas();
            } else if (st.drag.mode === 'resize') {
                const d = st.drag.dir;
                if (d.includes('e')) el.w_mm = Math.max(10, Math.round((o.w + dx) * 2) / 2);
                if (d.includes('s')) el.h_mm = Math.max(4, Math.round((o.h + dy) * 2) / 2);
                if (d.includes('w')) {
                    const nw = Math.max(10, Math.round((o.w - dx) * 2) / 2);
                    el.x_mm = Math.max(0, o.x + (o.w - nw));
                    el.w_mm = nw;
                }
                if (d.includes('n')) {
                    const nh = Math.max(4, Math.round((o.h - dy) * 2) / 2);
                    el.y_mm = Math.max(0, o.y + (o.h - nh));
                    el.h_mm = nh;
                }
                renderCanvas();
            }
        });

        window.addEventListener('mouseup', () => {
            if (!st.drag) return;
            if (qs('snapGuideV')) qs('snapGuideV').style.display = 'none';
            if (qs('snapGuideH')) qs('snapGuideH').style.display = 'none';
            pushUndo();
            st.drag = null;
            renderContextualBar();
        });

        window.addEventListener('keydown', (ev) => {
            if (qs('studioV34App')?.classList.contains('is-hidden')) return;
            const inInput = ['INPUT', 'TEXTAREA', 'SELECT'].includes(document.activeElement?.tagName) || document.activeElement?.isContentEditable;
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 's') { ev.preventDefault(); saveCurrentTemplate(false); return; }
            if (inInput) return;
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'z') { ev.preventDefault(); handleAction('undo'); }
            else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'y') { ev.preventDefault(); handleAction('redo'); }
            else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'd') { ev.preventDefault(); handleAction('duplicate'); }
            else if (ev.key === 'Delete') { ev.preventDefault(); handleAction('delete'); }
        });
    }
}

export function bootEstudioPlantillasUnificado() {
    if (!qs('screenCatalogoPlantillas') || !qs('studioV34BootstrapData')) return;
    try {
        st.bootstrap = JSON.parse(qs('studioV34BootstrapData').textContent || '{}');
    } catch {
        st.bootstrap = {};
    }
    st.plantillas = st.bootstrap.plantillas || [];

    const selTipo = qs('selectTipoDocumento');
    if (selTipo) {
        selTipo.replaceChildren();
        (st.bootstrap?.catalogos?.tipos_documento || []).forEach((t) => {
            const o = document.createElement('option');
            o.value = t.codigo_tipo_documento;
            o.textContent = t.nombre;
            selTipo.appendChild(o);
        });
    }

    const selModo = qs('selectModoDatosVista');
    if (selModo) {
        selModo.replaceChildren();
        const o0 = document.createElement('option');
        o0.value = 'template';
        o0.textContent = 'Modo Plantilla (campos)';
        selModo.appendChild(o0);

        const reales = getRealStudents();
        if (reales.length > 0) {
            reales.forEach((s) => {
                const o = document.createElement('option');
                o.value = s.id;
                o.textContent = s.etiqueta;
                selModo.appendChild(o);
            });
        } else {
            [['real_1', 'Datos reales: Sofía Ramírez (CBTis 100)'], ['real_2', 'Datos reales: Diego Morales (COBAEN 04)']].forEach(([v, t]) => {
                const o = document.createElement('option');
                o.value = v;
                o.textContent = t;
                selModo.appendChild(o);
            });
        }
        const oExt = document.createElement('option');
        oExt.value = 'extremo';
        oExt.textContent = 'Prueba texto muy largo';
        selModo.appendChild(oExt);
    }

    // Garantizar que al entrar al módulo solo se muestre el Catálogo y el Editor permanezca oculto
    const catScreen = qs('screenCatalogoPlantillas');
    const edScreen = qs('studioV34App');
    if (catScreen) { catScreen.classList.remove('is-hidden'); catScreen.hidden = false; }
    if (edScreen) { edScreen.classList.add('is-hidden'); edScreen.hidden = true; }

    bindEvents();
    renderCatalog();
}

document.addEventListener('DOMContentLoaded', bootEstudioPlantillasUnificado);
window.addEventListener('ri:modulo-cargado', (ev) => {
    if (!ev?.detail?.modulo || ev.detail.modulo === 'plantillas-documentos') {
        bootEstudioPlantillasUnificado();
    }
});
