/**
 * Editor de Publicaciones Tipo Documento Word (JSON v1.3), Vista Previa Fiel
 * y Centro Modal de Notificaciones Directas a Planteles Confirmados (SPEC-034).
 *
 * 100 % CSP-safe: cero inline handlers, cero style= inline en HTML editorial,
 * cero innerHTML directo con datos de usuario (DOMParser + allowlist estricta).
 */

let state = {};
let csrfToken = '';
let objetivosSeleccionados = [];
let publicacionActivaId = null;
let slugEditadoManualmente = false;
let globalPubEventsBound = false;
let savedWordRange = null;
let selectedWordFigure = null;

// Estado Modal Notificaciones Directas (SPEC-034)
let plantelesConfirmadosCache = [];
let plantelesModalSeleccionados = new Map();
let personasModalDisponibles = [];
let personasModalSeleccionadas = new Map();
let notifModalTimer = null;

const ALLOWED_WORD_CLASSES = new Set([
    'ri-doc-align-left',
    'ri-doc-align-center',
    'ri-doc-align-right',
    'ri-doc-align-justify',
    'ri-doc-size-sm',
    'ri-doc-size-md',
    'ri-doc-size-lg',
    'ri-doc-size-xl',
    'ri-doc-font-sans',
    'ri-doc-font-serif',
    'ri-doc-font-display',
    'ri-doc-font-mono',
    'ri-doc-tone-primary',
    'ri-doc-tone-accent',
    'ri-doc-tone-gold',
    'ri-doc-tone-danger',
    'ri-doc-tone-muted',
    'ri-doc-mark-gold',
    'ri-doc-mark-teal',
    'ri-doc-mark-navy',
    'ri-doc-lead-tight',
    'ri-doc-lead-relaxed',
    'ri-doc-table',
    'ri-doc-quote',
    'ri-doc-divider',
    'ri-doc-list-bullet',
    'ri-doc-list-decimal',
    'ri-doc-img-wrap',
    'ri-doc-img-left',
    'ri-doc-img-center',
    'ri-doc-img-right',
    'ri-doc-img-full',
    'ri-doc-w-25',
    'ri-doc-w-40',
    'ri-doc-w-50',
    'ri-doc-w-75',
    'ri-doc-w-100',
    'ri-doc-img-framed',
    'ri-doc-frame',
    'ri-doc-img',
    'ri-doc-frame-overlay',
    'ri-doc-caption',
]);

const ALLOWED_WORD_TAGS = new Set([
    'H1', 'H2', 'H3', 'H4', 'P', 'BR', 'STRONG', 'B', 'EM', 'I', 'U', 'S', 'MARK',
    'BLOCKQUOTE', 'UL', 'OL', 'LI', 'HR', 'TABLE', 'THEAD', 'TBODY', 'TR', 'TH', 'TD',
    'FIGURE', 'FIGCAPTION', 'DIV', 'SPAN', 'A', 'IMG',
]);

function qs(id) {
    return document.getElementById(id);
}

function setStatus(message, isError = false) {
    const bar = qs('pubStatusBar');
    if (!bar) return;
    bar.textContent = message;
    bar.classList.remove('is-hidden', 'is-error');
    if (isError) {
        bar.classList.add('is-error');
    }
}

function setModalError(message = '') {
    const bar = qs('pubModalErrorBar');
    if (!bar) return;
    if (!message) {
        bar.textContent = '';
        bar.classList.add('is-hidden');
        return;
    }
    bar.textContent = message;
    bar.classList.remove('is-hidden');
}

function clearElement(el) {
    while (el && el.firstChild) {
        el.removeChild(el.firstChild);
    }
}

function createEl(tag, className, text) {
    const el = document.createElement(tag);
    if (className) el.className = className;
    if (text !== undefined && text !== null) el.textContent = String(text);
    return el;
}

function obtenerBaseUrlPublica() {
    const base = String(state.base_url || window.BASE_URL || '').trim().replace(/\/+$/, '');
    return base;
}

function sanitizarRutaImagenLocal(raw) {
    let val = String(raw || '').trim();
    if (!val || val.includes('..')) return '';

    const base = obtenerBaseUrlPublica();
    if (base && val.startsWith(`${base}/`)) {
        val = val.slice(base.length);
    }
    try {
        if (base && /^https?:\/\//i.test(base)) {
            const basePath = new URL(base).pathname.replace(/\/+$/, '');
            if (basePath && basePath !== '/' && val.startsWith(`${basePath}/`)) {
                val = val.slice(basePath.length);
            }
        }
    } catch { /* ignore */ }

    if (/^https?:\/\//i.test(val)) return '';
    if (/^\/(storage|images|img)\/[A-Za-z0-9/_\.\-]+$/.test(val)) return val;
    if (/^(storage|images|img)\/[A-Za-z0-9/_\.\-]+$/.test(val)) return `/${val}`;
    return '';
}

function resolverUrlPublica(raw) {
    const canon = sanitizarRutaImagenLocal(raw);
    if (!canon) return '';
    const base = obtenerBaseUrlPublica();
    return base ? `${base}${canon}` : canon;
}

function sanitizarHrefSeguro(raw) {
    const val = String(raw || '').trim();
    if (!val) return '';
    if (val.startsWith('/') || /^https?:\/\//i.test(val) || /^mailto:/i.test(val)) {
        return val;
    }
    return '';
}

function filtrarClasesSeguras(classAttr) {
    return String(classAttr || '')
        .split(/\s+/)
        .map((c) => c.trim())
        .filter((c) => ALLOWED_WORD_CLASSES.has(c))
        .join(' ');
}

/**
 * Clona y purifica nodos de un fragmento HTML usando DOMParser + allowlist estricta (CSP-safe).
 */
function limpiarNodoEditorial(node, targetDoc, editableMode = false) {
    if (!node) return null;
    if (node.nodeType === Node.TEXT_NODE) {
        return targetDoc.createTextNode(node.textContent || '');
    }
    if (node.nodeType !== Node.ELEMENT_NODE) {
        return null;
    }

    let tag = node.tagName.toUpperCase();
    if (!ALLOWED_WORD_TAGS.has(tag)) {
        const frag = targetDoc.createDocumentFragment();
        Array.from(node.childNodes).forEach((ch) => {
            const cleaned = limpiarNodoEditorial(ch, targetDoc, editableMode);
            if (cleaned) frag.appendChild(cleaned);
        });
        return frag;
    }

    if (tag === 'B') tag = 'STRONG';
    if (tag === 'I') tag = 'EM';

    if (tag === 'IMG') {
        const srcSafe = sanitizarRutaImagenLocal(node.getAttribute('src'));
        if (!srcSafe) return null;
        const img = targetDoc.createElement('img');
        img.setAttribute('src', resolverUrlPublica(srcSafe));
        img.setAttribute('data-canonical-src', srcSafe);
        img.setAttribute('alt', node.getAttribute('alt') || 'Imagen de publicación');
        const cls = filtrarClasesSeguras(node.getAttribute('class'));
        if (cls) img.setAttribute('class', cls);
        return img;
    }

    const outEl = targetDoc.createElement(tag.toLowerCase());
    const cls = filtrarClasesSeguras(node.getAttribute('class'));
    if (cls) outEl.setAttribute('class', cls);

    if (tag === 'A') {
        const hrefSafe = sanitizarHrefSeguro(node.getAttribute('href'));
        if (hrefSafe) {
            outEl.setAttribute('href', hrefSafe);
            outEl.setAttribute('target', '_blank');
            outEl.setAttribute('rel', 'noopener noreferrer');
        }
    }

    if (tag === 'FIGURE' && outEl.classList.contains('ri-doc-img-wrap')) {
        outEl.setAttribute('data-ri-img', '1');
        if (editableMode) {
            outEl.setAttribute('contenteditable', 'false');
        }
    }

    Array.from(node.childNodes).forEach((ch) => {
        const cleaned = limpiarNodoEditorial(ch, targetDoc, editableMode);
        if (cleaned) outEl.appendChild(cleaned);
    });

    return outEl;
}

function construirFragmentoDesdeHtmlSeguro(rawHtml, editableMode = false) {
    const frag = document.createDocumentFragment();
    const raw = String(rawHtml || '').trim();
    if (!raw) return frag;

    const contieneTags = /<[a-z][\s\S]*>/i.test(raw);
    if (!contieneTags) {
        raw.split(/\n{2,}/).forEach((bloqueTxt) => {
            const p = document.createElement('p');
            p.textContent = bloqueTxt.trim();
            if (p.textContent) frag.appendChild(p);
        });
        return frag;
    }

    const parser = new DOMParser();
    const parsed = parser.parseFromString(raw, 'text/html');
    Array.from(parsed.body.childNodes).forEach((child) => {
        const cleanNode = limpiarNodoEditorial(child, document, editableMode);
        if (cleanNode) frag.appendChild(cleanNode);
    });
    return frag;
}

const VOID_HTML_TAGS = new Set(['BR', 'HR', 'IMG']);

function escapeAttrHtml(val) {
    return String(val || '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function escapeTextHtml(val) {
    return String(val || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function serializarNodoHtml(node) {
    if (!node) return '';
    if (node.nodeType === Node.TEXT_NODE) {
        return escapeTextHtml(node.textContent || '');
    }
    if (node.nodeType === Node.DOCUMENT_FRAGMENT_NODE) {
        return Array.from(node.childNodes).map(serializarNodoHtml).join('');
    }
    if (node.nodeType !== Node.ELEMENT_NODE) return '';

    const tag = node.tagName.toLowerCase();
    const attrs = Array.from(node.attributes || [])
        .filter((a) => a.name !== 'data-canonical-src')
        .map((a) => {
            if (tag === 'img' && a.name === 'src') {
                const canon = sanitizarRutaImagenLocal(node.getAttribute('data-canonical-src') || a.value);
                return ` src="${escapeAttrHtml(canon || a.value)}"`;
            }
            return ` ${a.name}="${escapeAttrHtml(a.value)}"`;
        })
        .join('');

    if (VOID_HTML_TAGS.has(node.tagName.toUpperCase())) {
        return `<${tag}${attrs}>`;
    }
    const hijos = Array.from(node.childNodes).map(serializarNodoHtml).join('');
    return `<${tag}${attrs}>${hijos}</${tag}>`;
}

function serializarWordEditorHtml() {
    const editor = qs('pubWordEditor');
    if (!editor) return '';
    return Array.from(editor.childNodes)
        .map((child) => serializarNodoHtml(limpiarNodoEditorial(child, document, false)))
        .join('')
        .trim();
}

function sincronizarHiddenParrafo() {
    const hiddenArea = qs('pubParrafo');
    const editor = qs('pubWordEditor');
    if (!editor) return;
    const plain = (editor.innerText || editor.textContent || '').trim();
    if (hiddenArea) hiddenArea.value = plain;
    const wcLabel = qs('pubWordCountLabel');
    if (wcLabel) {
        const palabras = plain ? plain.split(/\s+/).filter(Boolean).length : 0;
        wcLabel.textContent = `${palabras} palabra${palabras === 1 ? '' : 's'} · ${plain.length} caracteres`;
    }
}

function crearHeroiconAccion(nombre) {
    const paths = {
        'pencil-square': 'm16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10',
        'check-badge': 'M9 12.75 11.25 15 15 9.75M21 12c0 1.268-.63 2.39-1.593 3.068a3.745 3.745 0 0 1-1.043 3.296 3.745 3.745 0 0 1-3.296 1.043A3.745 3.745 0 0 1 12 21c-1.268 0-2.39-.63-3.068-1.593a3.746 3.746 0 0 1-3.296-1.043 3.745 3.745 0 0 1-1.043-3.296A3.745 3.745 0 0 1 3 12c0-1.268.63-2.39 1.593-3.068a3.745 3.745 0 0 1 1.043-3.296 3.746 3.746 0 0 1 3.296-1.043A3.746 3.746 0 0 1 12 3c1.268 0 2.39.63 3.068 1.593a3.746 3.746 0 0 1 3.296 1.043 3.746 3.746 0 0 1 1.043 3.296A3.745 3.745 0 0 1 21 12Z',
        'x-circle': 'm9.75 9.75 4.5 4.5m0-4.5-4.5 4.5M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Z',
        'eye': 'M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178ZM15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z',
    };
    const ns = 'http://www.w3.org/2000/svg';
    const svg = document.createElementNS(ns, 'svg');
    svg.setAttribute('viewBox', '0 0 24 24');
    svg.setAttribute('fill', 'none');
    svg.setAttribute('stroke', 'currentColor');
    svg.setAttribute('stroke-width', '1.8');
    svg.setAttribute('class', 'w-4 h-4');
    svg.setAttribute('aria-hidden', 'true');
    const path = document.createElementNS(ns, 'path');
    path.setAttribute('stroke-linecap', 'round');
    path.setAttribute('stroke-linejoin', 'round');
    path.setAttribute('d', paths[nombre] || paths['pencil-square']);
    svg.appendChild(path);
    return svg;
}

function activarPestana(tabId) {
    document.querySelectorAll('[data-pub-tab]').forEach((btn) => {
        const active = btn.getAttribute('data-pub-tab') === tabId;
        btn.classList.toggle('is-active', active);
        if (btn.classList.contains('bs-tab')) {
            btn.classList.toggle('bs-tab-active', active);
            btn.classList.toggle('bs-tab-inactive', !active);
        }
        btn.setAttribute('aria-selected', active ? 'true' : 'false');
    });

    document.querySelectorAll('[data-pub-panel]').forEach((panel) => {
        const active = panel.getAttribute('data-pub-panel') === tabId;
        panel.classList.toggle('is-active', active);
        if (panel.classList.contains('bs-tab-panel-wrapper')) {
            panel.classList.toggle('hidden', !active);
        }
    });
}

function renderSelectOptions(selectId, items, valueKey, labelKey, emptyLabel) {
    const select = qs(selectId);
    if (!select) return;
    clearElement(select);
    if (emptyLabel) {
        const opt = document.createElement('option');
        opt.value = '';
        opt.textContent = emptyLabel;
        select.appendChild(opt);
    }
    (items || []).forEach((item) => {
        const opt = document.createElement('option');
        opt.value = item[valueKey] || '';
        opt.textContent = item[labelKey] || item[valueKey] || '';
        select.appendChild(opt);
    });
}

function syncObjetivoCatalogoSelect() {
    const tipo = (qs('pubObjetivoTipo')?.value || '').toUpperCase();
    const selCat = qs('pubObjetivoCatalogo');
    if (!selCat) return;
    clearElement(selCat);

    const optEmpty = document.createElement('option');
    optEmpty.value = '';
    optEmpty.textContent = '— Seleccionar del catálogo —';
    selCat.appendChild(optEmpty);

    const cats = state.catalogos || {};
    if (tipo === 'PLANTEL') {
        (cats.planteles_confirmados || cats.planteles || []).forEach((pl) => {
            const opt = document.createElement('option');
            opt.value = pl.clave_plantel || '';
            opt.textContent = `${pl.clave_plantel} · ${pl.nombre_plantel || pl.nombre || ''}`;
            selCat.appendChild(opt);
        });
    } else if (tipo === 'SUBSISTEMA') {
        (cats.subsistemas || []).forEach((sub) => {
            const opt = document.createElement('option');
            opt.value = sub.cve_subsistema || sub.siglas || '';
            opt.textContent = `${sub.siglas || sub.cve_subsistema} · ${sub.nombre_subsistema || ''}`;
            selCat.appendChild(opt);
        });
    }
}

function renderObjetivosChips() {
    const list = qs('pubObjetivosList');
    if (!list) return;
    clearElement(list);

    objetivosSeleccionados.forEach((obj, idx) => {
        const chip = createEl('span', 'pub-chip');
        chip.appendChild(createEl('span', '', `${obj.tipo}: ${obj.clave}`));
        const btn = createEl('button', '', '×');
        btn.type = 'button';
        btn.setAttribute('aria-label', `Quitar objetivo ${obj.clave}`);
        btn.dataset.removeObjetivoIdx = String(idx);
        chip.appendChild(btn);
        list.appendChild(chip);
    });
}

function obtenerComboActivo() {
    const comboId = qs('pubCombo')?.value || '';
    const tipo = qs('pubTipo')?.value || 'COMUNICADO_ACADEMICO';
    const combos = state.catalogos?.combos || [];
    if (comboId) {
        const found = combos.find((c) => c.id === comboId);
        if (found) return found;
    }
    return combos.find((c) => c.tipo_publicacion_cod === tipo) || combos[0] || null;
}

function sincronizarReglasAudiencia() {
    const tipo = qs('pubTipo')?.value || 'COMUNICADO_ACADEMICO';
    const audSelect = qs('pubAudiencia');
    const chkLanding = qs('pubMostrarLanding');
    const chkCorreo = qs('pubEnviarCorreo');
    if (!audSelect || !chkLanding || !chkCorreo) return;

    if (tipo === 'MENSAJE_PRIVADO' && audSelect.value !== 'PRIVADO_CORREO') {
        const hasPriv = Array.from(audSelect.options).some((o) => o.value === 'PRIVADO_CORREO');
        if (hasPriv) audSelect.value = 'PRIVADO_CORREO';
    }

    const aud = audSelect.value;
    if (aud !== 'TODOS_PUBLICO') {
        chkLanding.checked = false;
        chkLanding.disabled = true;
    } else {
        chkLanding.disabled = false;
    }

    if (aud === 'PRIVADO_CORREO') {
        chkCorreo.checked = true;
        chkCorreo.disabled = true;
    } else {
        chkCorreo.disabled = false;
    }

    qs('pubSeccionObjetivos')?.classList.toggle('hidden', aud === 'TODOS_PUBLICO');
    actualizarVistaPrevia();
}

function slugifyTexto(txt) {
    return String(txt || '')
        .normalize('NFD').replace(/[\u0300-\u036f]/g, '')
        .toLowerCase()
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 140);
}

function buildMetaContenido() {
    const titulo = qs('pubTitulo')?.value || '';
    const slugVal = (qs('pubSlug')?.value || '').trim() || slugifyTexto(titulo);
    const portadaDefault = state.portada_default_url || '/images/logos/logo-reto-iguana.png';
    const portadaUrl = (qs('pubPortadaUrl')?.value || '').trim() || portadaDefault;
    return {
        slug: slugVal,
        portada_url: portadaUrl,
        aplicar_marco_oficial: Boolean(qs('pubAplicarMarcoOficial')?.checked ?? true),
        marco_oficial_url: state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg',
    };
}

function buildBloquesContenido() {
    const vinetasRaw = qs('pubVinetasTexto')?.value || '';
    const calloutTexto = qs('pubCalloutTexto')?.value || '';
    const calloutTitulo = qs('pubCalloutTitulo')?.value || '';
    const calloutVariante = qs('pubCalloutVariante')?.value || 'INFO';
    const ctaTexto = qs('pubCtaTexto')?.value || '';
    const ctaUrl = qs('pubCtaUrl')?.value || '';

    let htmlDoc = serializarWordEditorHtml();
    if (!htmlDoc) {
        const plainFallback = (qs('pubParrafo')?.value || '').trim();
        if (plainFallback) {
            htmlDoc = `<p>${plainFallback.replace(/[<>]/g, '')}</p>`;
        }
    }

    const bloques = [
        { id: 'b1', tipo: 'DOCUMENTO_WORD', html: htmlDoc },
    ];

    const items = vinetasRaw.split(/\r?\n/).map((s) => s.trim()).filter((s) => s.length > 0);
    if (items.length > 0) {
        bloques.push({ id: 'b2', tipo: 'LISTA_VINETAS', items });
    }

    if (calloutTexto.trim() !== '') {
        bloques.push({
            id: 'b3',
            tipo: 'RECUADRO_DESTACADO',
            variante: calloutVariante,
            titulo: calloutTitulo.trim() || 'Nota Institucional',
            texto: calloutTexto.trim(),
        });
    }

    if (ctaTexto.trim() !== '' && ctaUrl.trim() !== '') {
        bloques.push({ id: 'b5', tipo: 'BOTON_CTA', texto: ctaTexto.trim(), url: ctaUrl.trim() });
    }

    return bloques;
}

function renderBloquesEnContenedor(container, bloques) {
    if (!container) return;
    clearElement(container);

    const meta = buildMetaContenido();
    if (meta.portada_url) {
        const covFig = createEl('figure', 'relative aspect-video rounded-xl overflow-hidden border border-slate-200 bg-slate-50 flex items-center justify-center');
        const covImg = document.createElement('img');
        covImg.src = resolverUrlPublica(meta.portada_url);
        covImg.alt = qs('pubTitulo')?.value || 'Portada de publicación';
        covImg.className = 'w-full h-full object-contain';
        covFig.appendChild(covImg);
        if (meta.aplicar_marco_oficial) {
            const covOv = document.createElement('img');
            covOv.src = resolverUrlPublica(meta.marco_oficial_url);
            covOv.alt = 'Marco oficial';
            covOv.className = 'absolute inset-0 w-full h-full object-fill pointer-events-none';
            covFig.appendChild(covOv);
        }
        container.appendChild(covFig);
    }

    const resumen = (qs('pubResumen')?.value || '').trim();
    if (resumen !== '') {
        const pRes = createEl('p', 'font-semibold text-teal-800 italic border-l-4 border-teal-600 pl-3', resumen);
        container.appendChild(pRes);
    }

    bloques.forEach((b) => {
        const tipoB = String(b.tipo || '').toUpperCase();
        if ((tipoB === 'DOCUMENTO_WORD' || tipoB === 'PARRAFO') && b.html) {
            const docFlow = createEl('div', 'ri-doc-flow space-y-2');
            docFlow.appendChild(construirFragmentoDesdeHtmlSeguro(b.html, false));
            container.appendChild(docFlow);
        } else if (tipoB === 'LISTA_VINETAS' && Array.isArray(b.items)) {
            const ul = document.createElement('ul');
            ul.className = 'list-disc pl-5 space-y-1';
            b.items.forEach((it) => ul.appendChild(createEl('li', '', it)));
            container.appendChild(ul);
        } else if (tipoB === 'RECUADRO_DESTACADO') {
            const box = createEl('div', 'p-3 rounded-lg border-l-4 border-teal-700 bg-slate-50 space-y-1 clear-both');
            if (b.titulo) box.appendChild(createEl('div', 'font-bold text-slate-900', b.titulo));
            if (b.texto) box.appendChild(createEl('div', 'text-slate-700', b.texto));
            container.appendChild(box);
        } else if (tipoB === 'IMAGEN_MARCO' && b.url) {
            const al = b.alineacion || 'center';
            const esc = Number(b.escala_pct || 75);
            const wCls = (al === 'full' || esc >= 90) ? 'ri-doc-w-100' : (esc >= 65 ? 'ri-doc-w-75' : (esc >= 45 ? 'ri-doc-w-50' : 'ri-doc-w-40'));
            const alCls = al === 'left' ? 'ri-doc-img-left' : (al === 'right' ? 'ri-doc-img-right' : (al === 'full' ? 'ri-doc-img-full' : 'ri-doc-img-center'));
            const fig = createEl('figure', `ri-doc-img-wrap ${alCls} ${wCls}`);
            const frame = createEl('div', 'ri-doc-frame');
            const img = document.createElement('img');
            img.src = resolverUrlPublica(b.url);
            img.alt = b.alt || 'Imagen institucional';
            img.className = 'ri-doc-img';
            frame.appendChild(img);
            if (b.aplicar_marco !== false) {
                const ov = document.createElement('img');
                ov.src = resolverUrlPublica(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg');
                ov.alt = 'Marco oficial';
                ov.className = 'ri-doc-frame-overlay';
                frame.appendChild(ov);
            }
            fig.appendChild(frame);
            if (b.leyenda) fig.appendChild(createEl('figcaption', 'ri-doc-caption', b.leyenda));
            container.appendChild(fig);
        } else if (tipoB === 'BOTON_CTA' && b.texto) {
            const wrap = createEl('div', 'pt-2 clear-both');
            wrap.appendChild(createEl('span', 'inline-block px-3.5 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-bold', b.texto));
            container.appendChild(wrap);
        }
    });
}

function actualizarVistaPrevia() {
    sincronizarHiddenParrafo();

    const titulo = qs('pubTitulo')?.value || 'Título del comunicado institucional';
    const subtitulo = qs('pubSubtitulo')?.value || '';
    const audiencia = qs('pubAudiencia')?.value || 'TODOS_PUBLICO';
    const tipo = qs('pubTipo')?.value || 'COMUNICADO_ACADEMICO';
    const mostrarLanding = Boolean(qs('pubMostrarLanding')?.checked) && audiencia === 'TODOS_PUBLICO';
    const combo = obtenerComboActivo();
    const color = combo?.color_acento_hex || '#0F2942';

    const tipoNombre = (state.catalogos?.tipos_publicacion || []).find((t) => t.codigo === tipo)?.nombre || tipo;
    const audNombre = (state.catalogos?.audiencias || []).find((a) => a.codigo === audiencia)?.nombre || audiencia;

    const kickerEl = qs('previewKicker');
    const titleEl = qs('previewTitulo');
    const subEl = qs('previewSubtitulo');
    const bodyEl = qs('previewCuerpo');
    const bannerEl = qs('previewBannerBox');
    const comboBadge = qs('previewComboBadge');
    const landingNotice = qs('previewLandingPolicyNotice');

    if (kickerEl) kickerEl.textContent = `${tipoNombre} · ${audNombre}`;
    if (titleEl) titleEl.textContent = titulo;
    if (subEl) subEl.textContent = subtitulo;
    if (bannerEl) bannerEl.style.backgroundColor = color;
    if (comboBadge && combo) comboBadge.textContent = combo.nombre || combo.codigo_combo || 'Oficial';

    if (landingNotice) {
        if (mostrarLanding) {
            landingNotice.className = 'p-2.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300';
            landingNotice.textContent = 'Visible en portada principal y feed interno (audiencia pública habilitada).';
        } else {
            landingNotice.className = 'p-2.5 rounded-xl text-xs font-bold border border-amber-200 bg-amber-50/70 text-amber-800 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-300';
            landingNotice.textContent = 'Protegido contra exposición pública: solo visible para la audiencia segmentada o envío privado.';
        }
    }

    const meta = buildMetaContenido();
    const bloques = buildBloquesContenido();
    renderBloquesEnContenedor(bodyEl, bloques);

    const jsonPre = qs('pubSchemaJsonPreview');
    if (jsonPre) {
        jsonPre.textContent = JSON.stringify({ schema_version: '1.3', meta, bloques }, null, 2);
    }
}

/* ============================================================================
   Comandos del Editor Tipo Word (CSP-Safe, Cero style= inline)
   ============================================================================ */

function guardarSeleccionWord() {
    const editor = qs('pubWordEditor');
    const sel = window.getSelection();
    if (!editor || !sel || sel.rangeCount === 0) return;
    const range = sel.getRangeAt(0);
    if (editor.contains(range.commonAncestorContainer)) {
        savedWordRange = range.cloneRange();
    }
}

function restaurarSeleccionWord() {
    const editor = qs('pubWordEditor');
    if (!editor) return;
    editor.focus();
    const sel = window.getSelection();
    if (sel && savedWordRange) {
        sel.removeAllRanges();
        sel.addRange(savedWordRange);
    }
}

function obtenerBloqueActualEditor() {
    const editor = qs('pubWordEditor');
    const sel = window.getSelection();
    if (!editor || !sel || sel.rangeCount === 0) return null;
    let node = sel.anchorNode;
    while (node && node !== editor) {
        if (node.nodeType === Node.ELEMENT_NODE && ['P', 'H1', 'H2', 'H3', 'H4', 'BLOCKQUOTE', 'DIV', 'LI'].includes(node.tagName)) {
            return node;
        }
        node = node.parentNode;
    }
    return null;
}

function aplicarComandoWord(cmd, value = null) {
    restaurarSeleccionWord();
    try {
        document.execCommand('styleWithCSS', false, false);
    } catch {
        // Algunos navegadores ya usan etiquetas semánticas sin style=
    }
    document.execCommand(cmd, false, value);
    guardarSeleccionWord();
    actualizarVistaPrevia();
}

function aplicarAlineacionBloqueWord(align) {
    restaurarSeleccionWord();
    let bloque = obtenerBloqueActualEditor();
    if (!bloque) {
        document.execCommand('formatBlock', false, 'P');
        bloque = obtenerBloqueActualEditor();
    }
    if (bloque) {
        ['ri-doc-align-left', 'ri-doc-align-center', 'ri-doc-align-right', 'ri-doc-align-justify'].forEach((c) => bloque.classList.remove(c));
        bloque.classList.add(`ri-doc-align-${align}`);
        actualizarVistaPrevia();
    }
}

function aplicarClaseSpanSeleccion(grupoPrefix, claseNueva) {
    restaurarSeleccionWord();
    const sel = window.getSelection();
    const editor = qs('pubWordEditor');
    if (!sel || sel.rangeCount === 0 || !editor) return;
    const range = sel.getRangeAt(0);
    if (!editor.contains(range.commonAncestorContainer)) return;

    if (range.collapsed) {
        const bloque = obtenerBloqueActualEditor();
        if (bloque) {
            Array.from(bloque.classList).forEach((c) => {
                if (c.startsWith(grupoPrefix)) bloque.classList.remove(c);
            });
            if (claseNueva) bloque.classList.add(claseNueva);
            actualizarVistaPrevia();
        }
        return;
    }

    const span = document.createElement('span');
    if (claseNueva) span.className = claseNueva;
    const contenido = range.extractContents();
    span.appendChild(contenido);
    range.insertNode(span);
    sel.removeAllRanges();
    const newRange = document.createRange();
    newRange.selectNodeContents(span);
    sel.addRange(newRange);
    guardarSeleccionWord();
    actualizarVistaPrevia();
}

function seleccionarFiguraWord(figEl) {
    document.querySelectorAll('#pubWordEditor .ri-doc-img-wrap.is-selected').forEach((el) => el.classList.remove('is-selected'));
    selectedWordFigure = figEl;
    const bar = qs('pubWordImgToolbar');
    if (!figEl || !bar) {
        bar?.classList.add('hidden');
        return;
    }
    figEl.classList.add('is-selected');
    bar.classList.remove('hidden');

    const align = figEl.classList.contains('ri-doc-img-left') ? 'left'
        : (figEl.classList.contains('ri-doc-img-right') ? 'right'
            : (figEl.classList.contains('ri-doc-img-full') ? 'full' : 'center'));
    const widthMatch = Array.from(figEl.classList).find((c) => c.startsWith('ri-doc-w-'));
    const widthPct = widthMatch ? widthMatch.replace('ri-doc-w-', '') : '50';
    const tieneMarco = Boolean(figEl.querySelector('.ri-doc-frame-overlay'));
    const caption = figEl.querySelector('.ri-doc-caption')?.textContent || '';

    if (qs('pubWordImgAlign')) qs('pubWordImgAlign').value = align;
    if (qs('pubWordImgWidth')) qs('pubWordImgWidth').value = widthPct;
    if (qs('pubWordImgMarco')) qs('pubWordImgMarco').checked = tieneMarco;
    if (qs('pubWordImgCaption')) qs('pubWordImgCaption').value = caption;
}

function crearFiguraWord(url, align = 'center', widthPct = '50', conMarco = true, captionText = '') {
    const fig = document.createElement('figure');
    const wFinal = align === 'full' ? '100' : widthPct;
    fig.className = `ri-doc-img-wrap ri-doc-img-${align} ri-doc-w-${wFinal}`;
    fig.setAttribute('data-ri-img', '1');
    fig.setAttribute('contenteditable', 'false');

    const frame = document.createElement('div');
    frame.className = 'ri-doc-frame';

    const img = document.createElement('img');
    img.src = resolverUrlPublica(url);
    img.setAttribute('data-canonical-src', sanitizarRutaImagenLocal(url));
    img.alt = captionText || qs('pubTitulo')?.value || 'Fotografía oficial';
    img.className = 'ri-doc-img';
    frame.appendChild(img);

    if (conMarco) {
        const ov = document.createElement('img');
        ov.src = resolverUrlPublica(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg');
        ov.setAttribute('data-canonical-src', sanitizarRutaImagenLocal(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg'));
        ov.alt = 'Marco oficial';
        ov.className = 'ri-doc-frame-overlay';
        frame.appendChild(ov);
    }

    fig.appendChild(frame);
    if (captionText) {
        fig.appendChild(createEl('figcaption', 'ri-doc-caption', captionText));
    }
    return fig;
}

function insertarNodoEnCursorWord(node) {
    const editor = qs('pubWordEditor');
    if (!editor) return;
    restaurarSeleccionWord();
    const sel = window.getSelection();
    if (sel && sel.rangeCount > 0 && editor.contains(sel.anchorNode)) {
        const range = sel.getRangeAt(0);
        range.deleteContents();
        range.insertNode(node);
        range.setStartAfter(node);
        range.collapse(true);
        sel.removeAllRanges();
        sel.addRange(range);
    } else {
        editor.appendChild(node);
    }

    // Asegurar párrafo posterior editable para continuar redactando tras imagen/hr
    if (!node.nextSibling) {
        const pAfter = document.createElement('p');
        pAfter.appendChild(document.createElement('br'));
        editor.appendChild(pAfter);
    }
    guardarSeleccionWord();
    actualizarVistaPrevia();
}

function insertarTextoEnCursorWord(texto) {
    const editor = qs('pubWordEditor');
    if (!editor) return;
    restaurarSeleccionWord();
    const txtNode = document.createTextNode(texto);
    insertarNodoEnCursorWord(txtNode);
}

/* ============================================================================
   Carga / Reinicio / CRUD Publicaciones
   ============================================================================ */

function cargarPublicacionEnEditor(pub) {
    if (!pub) return;
    publicacionActivaId = pub.id;
    if (qs('pubFormModeTitle')) qs('pubFormModeTitle').textContent = `Editando: ${pub.titulo || 'Publicación'}`;
    if (qs('pubTipo') && pub.tipo_publicacion_cod) qs('pubTipo').value = pub.tipo_publicacion_cod;
    if (qs('pubCombo') && pub.combo_id) qs('pubCombo').value = pub.combo_id;
    if (qs('pubAudiencia') && pub.audiencia_cod) qs('pubAudiencia').value = pub.audiencia_cod;
    if (qs('pubMostrarLanding')) qs('pubMostrarLanding').checked = Boolean(Number(pub.mostrar_en_landing_home || 0));
    if (qs('pubEnviarCorreo')) qs('pubEnviarCorreo').checked = Boolean(Number(pub.enviar_correo_privado || 0));
    if (qs('pubTitulo')) qs('pubTitulo').value = pub.titulo || '';
    if (qs('pubSubtitulo')) qs('pubSubtitulo').value = pub.subtitulo || '';
    if (qs('pubResumen')) qs('pubResumen').value = pub.resumen_corto || '';
    if (qs('pubConvocatoria') && pub.codigo_convocatoria) qs('pubConvocatoria').value = pub.codigo_convocatoria;

    let schema = pub.content_schema_json;
    if (typeof schema === 'string') {
        try { schema = JSON.parse(schema); } catch { schema = null; }
    }
    const bloques = Array.isArray(schema?.bloques) ? schema.bloques : [];

    const editor = qs('pubWordEditor');
    if (editor) {
        clearElement(editor);
        bloques.forEach((b) => {
            const tipoB = String(b.tipo || '').toUpperCase();
            if ((tipoB === 'DOCUMENTO_WORD' || tipoB === 'PARRAFO') && b.html) {
                editor.appendChild(construirFragmentoDesdeHtmlSeguro(b.html, true));
            } else if (tipoB === 'ENCABEZADO' && b.texto) {
                const h = document.createElement((b.nivel === 'h3') ? 'h3' : 'h2');
                h.textContent = b.texto;
                editor.appendChild(h);
            } else if (tipoB === 'IMAGEN_MARCO' && b.url) {
                const esc = Number(b.escala_pct || 50);
                const wPct = esc >= 90 ? '100' : (esc >= 70 ? '75' : (esc >= 45 ? '50' : '40'));
                editor.appendChild(crearFiguraWord(b.url, b.alineacion || 'center', wPct, b.aplicar_marco !== false, b.leyenda || ''));
            }
        });
    }
    seleccionarFiguraWord(null);

    const bVin = bloques.find((b) => b.tipo === 'LISTA_VINETAS');
    const bCal = bloques.find((b) => b.tipo === 'RECUADRO_DESTACADO');
    const bCta = bloques.find((b) => b.tipo === 'BOTON_CTA');
    if (qs('pubVinetasTexto')) qs('pubVinetasTexto').value = (bVin && Array.isArray(bVin.items)) ? bVin.items.join('\n') : '';
    if (qs('pubCalloutVariante')) qs('pubCalloutVariante').value = bCal?.variante || 'INFO';
    if (qs('pubCalloutTitulo')) qs('pubCalloutTitulo').value = bCal?.titulo || '';
    if (qs('pubCalloutTexto')) qs('pubCalloutTexto').value = bCal?.texto || '';
    if (qs('pubCtaTexto')) qs('pubCtaTexto').value = bCta?.texto || '';
    if (qs('pubCtaUrl')) qs('pubCtaUrl').value = bCta?.url || '';

    const meta = schema?.meta || {};
    const slugRest = meta.slug || slugifyTexto(pub.titulo || '');
    slugEditadoManualmente = Boolean(meta.slug);
    if (qs('pubSlug')) qs('pubSlug').value = slugRest;
    if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = `/noticias/${slugRest || '...'}`;

    const defPortada = state.portada_default_url || '/images/logos/logo-reto-iguana.png';
    const portadaRest = meta.portada_url || defPortada;
    if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = meta.portada_url || '';
    if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = resolverUrlPublica(portadaRest);
    if (qs('pubPortadaEstadoBadge')) qs('pubPortadaEstadoBadge').textContent = meta.portada_url ? 'Portada personalizada + Marco oficial' : 'Por defecto (Logo Reto Iguana)';
    const conMarco = meta.aplicar_marco_oficial !== false;
    if (qs('pubAplicarMarcoOficial')) qs('pubAplicarMarcoOficial').checked = conMarco;
    qs('pubPortadaMarcoOverlay')?.classList.toggle('hidden', !conMarco);

    objetivosSeleccionados = Array.isArray(pub.objetivos)
        ? pub.objetivos.map((o) => ({ tipo: o.tipo_objetivo_cod, clave: o.clave_objetivo }))
        : [];
    renderObjetivosChips();
    sincronizarReglasAudiencia();
    activarPestana('editor');
    setStatus(`Publicación "${pub.titulo}" cargada en el editor.`);
}

function resetFormularioPublicacion() {
    publicacionActivaId = null;
    slugEditadoManualmente = false;
    objetivosSeleccionados = [];
    savedWordRange = null;
    seleccionarFiguraWord(null);
    if (qs('pubWordEditor')) clearElement(qs('pubWordEditor'));
    if (qs('pubFormModeTitle')) qs('pubFormModeTitle').textContent = 'Nueva Publicación';
    ['pubTitulo', 'pubSlug', 'pubSubtitulo', 'pubResumen', 'pubParrafo', 'pubVinetasTexto', 'pubCalloutTitulo', 'pubCalloutTexto', 'pubCtaTexto', 'pubCtaUrl', 'pubCorreosManuales'].forEach((id) => {
        if (qs(id)) qs(id).value = '';
    });
    if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = '/noticias/...';
    if (qs('pubAplicarMarcoOficial')) qs('pubAplicarMarcoOficial').checked = true;
    qs('pubPortadaMarcoOverlay')?.classList.remove('hidden');
    aplicarPortadaPorDefecto();
    renderObjetivosChips();
    sincronizarReglasAudiencia();
}

function renderTablaPublicaciones() {
    const tbody = qs('pubTablaBody');
    if (!tbody) return;
    clearElement(tbody);

    const filtroEst = (qs('pubFiltroEstadoTabla')?.value || '').toUpperCase();
    const lista = (state.publicaciones || []).filter((p) => !filtroEst || (p.estado_cod || '').toUpperCase() === filtroEst);

    if (qs('badgeTotalPublicacionesSpa')) {
        qs('badgeTotalPublicacionesSpa').textContent = `${(state.publicaciones || []).length} publicaciones`;
    }

    if (lista.length === 0) {
        const tr = document.createElement('tr');
        const td = createEl('td', 'p-5 text-center ri-text-soft', 'No hay publicaciones registradas con el filtro actual.');
        td.colSpan = 6;
        tr.appendChild(td);
        tbody.appendChild(tr);
        return;
    }

    lista.forEach((pub) => {
        const tr = document.createElement('tr');

        const tdTit = createEl('td', 'p-3');
        tdTit.appendChild(createEl('div', 'font-bold text-slate-900 dark:text-white', pub.titulo || ''));
        if (pub.resumen_corto) {
            tdTit.appendChild(createEl('div', 'text-[11px] ri-text-soft', pub.resumen_corto));
        }
        tr.appendChild(tdTit);

        tr.appendChild(createEl('td', 'p-3', pub.tipo_publicacion_nombre || pub.tipo_publicacion_cod || ''));
        tr.appendChild(createEl('td', 'p-3', pub.audiencia_nombre || pub.audiencia_cod || ''));

        const tdEstado = createEl('td', 'p-3 text-center');
        const estado = (pub.estado_cod || 'BORRADOR').toUpperCase();
        const badgeCls = estado === 'PUBLICADA'
            ? 'pub-badge pub-badge-publicada'
            : (estado === 'CANCELADA' ? 'pub-badge pub-badge-cancelada' : 'pub-badge pub-badge-borrador');
        tdEstado.appendChild(createEl('span', badgeCls, estado));
        tr.appendChild(tdEstado);

        tr.appendChild(createEl('td', 'p-3 text-center', pub.mostrar_en_landing_home ? 'Portada + Panel' : 'Segmentado / Privado'));

        const tdAcc = createEl('td', 'p-3 text-center');
        const accWrap = createEl('div', 'inline-flex items-center justify-center gap-1.5');

        if (estado === 'PUBLICADA') {
            let schemaObj = pub.content_schema_json;
            if (typeof schemaObj === 'string') {
                try { schemaObj = JSON.parse(schemaObj); } catch { schemaObj = {}; }
            }
            const slugPub = schemaObj?.meta?.slug || pub.id;
            const linkVer = document.createElement('a');
            linkVer.href = `${window.location.origin}${window.location.pathname.replace(/\/dashboard.*$/, '')}/noticias/${encodeURIComponent(slugPub)}`;
            linkVer.target = '_blank';
            linkVer.rel = 'noopener noreferrer';
            linkVer.title = 'Ver publicación en el portal web';
            linkVer.setAttribute('aria-label', 'Ver publicación en el portal web');
            linkVer.className = 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-teal-300 dark:border-teal-700 text-teal-700 dark:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/40 transition';
            linkVer.appendChild(crearHeroiconAccion('eye'));
            accWrap.appendChild(linkVer);
        }

        if (state.usuario?.puede_crear && estado !== 'CANCELADA') {
            const btnEdit = createEl('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer');
            btnEdit.type = 'button';
            btnEdit.title = 'Editar publicación';
            btnEdit.setAttribute('aria-label', 'Editar publicación');
            btnEdit.dataset.pubAction = 'edit-pub';
            btnEdit.dataset.pubId = pub.id;
            btnEdit.appendChild(crearHeroiconAccion('pencil-square'));
            accWrap.appendChild(btnEdit);
        }
        if (state.usuario?.puede_aprobar && (estado === 'BORRADOR' || estado === 'EN_REVISION')) {
            const btnApr = createEl('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-emerald-300 dark:border-emerald-700 text-emerald-700 dark:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/40 transition cursor-pointer');
            btnApr.type = 'button';
            btnApr.title = 'Aprobar y publicar';
            btnApr.setAttribute('aria-label', 'Aprobar y publicar');
            btnApr.dataset.pubAction = 'approve';
            btnApr.dataset.pubId = pub.id;
            btnApr.dataset.pubLanding = pub.mostrar_en_landing_home ? '1' : '0';
            btnApr.appendChild(crearHeroiconAccion('check-badge'));
            accWrap.appendChild(btnApr);
        }
        if (state.usuario?.puede_aprobar && estado !== 'CANCELADA') {
            const btnCan = createEl('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-red-200 dark:border-red-800 text-red-600 dark:text-red-400 hover:bg-red-50 dark:hover:bg-red-950/40 transition cursor-pointer');
            btnCan.type = 'button';
            btnCan.title = 'Cancelar publicación';
            btnCan.setAttribute('aria-label', 'Cancelar publicación');
            btnCan.dataset.pubAction = 'cancel';
            btnCan.dataset.pubId = pub.id;
            btnCan.appendChild(crearHeroiconAccion('x-circle'));
            accWrap.appendChild(btnCan);
        }
        tdAcc.appendChild(accWrap);
        tr.appendChild(tdAcc);
        tbody.appendChild(tr);
    });
}

function renderTablaOutbox() {
    const tbody = qs('pubOutboxBody');
    if (!tbody) return;
    clearElement(tbody);

    const lista = state.outbox || [];
    if (lista.length === 0) {
        const tr = document.createElement('tr');
        const td = createEl('td', 'p-5 text-center ri-text-soft', 'La bandeja de salida no tiene envíos registrados.');
        td.colSpan = 5;
        tr.appendChild(td);
        tbody.appendChild(tr);
        return;
    }

    lista.forEach((item) => {
        const tr = document.createElement('tr');
        tr.appendChild(createEl('td', 'p-3', item.evento_tipo_cod || ''));
        tr.appendChild(createEl('td', 'p-3 font-mono', item.destinatario_email || ''));
        tr.appendChild(createEl('td', 'p-3', item.asunto || ''));
        tr.appendChild(createEl('td', 'p-3 text-center font-bold', item.estado_envio_cod || ''));
        tr.appendChild(createEl('td', 'p-3 text-center font-mono text-[11px]', item.created_at || ''));
        tbody.appendChild(tr);
    });
}

async function apiFetch(url, options = {}) {
    const headers = {
        Accept: 'application/json',
        'X-CSRF-TOKEN': csrfToken,
        'X-Requested-With': 'XMLHttpRequest',
        ...(options.headers || {}),
    };
    if (options.body && !(options.body instanceof FormData)) {
        headers['Content-Type'] = 'application/json';
    }
    const resp = await fetch(url, { ...options, headers, credentials: 'same-origin' });
    const data = await resp.json().catch(() => ({}));
    if (!resp.ok) {
        throw new Error(data.message || `Error HTTP ${resp.status}`);
    }
    return data;
}

async function guardarPublicacion(aprobarInmediatamente = false) {
    const payload = {
        codigo_convocatoria: qs('pubConvocatoria')?.value || null,
        tipo_publicacion_cod: qs('pubTipo')?.value || 'COMUNICADO_ACADEMICO',
        combo_id: qs('pubCombo')?.value || null,
        audiencia_cod: qs('pubAudiencia')?.value || 'TODOS_PUBLICO',
        mostrar_en_landing_home: Boolean(qs('pubMostrarLanding')?.checked),
        enviar_correo_privado: Boolean(qs('pubEnviarCorreo')?.checked),
        titulo: qs('pubTitulo')?.value || '',
        subtitulo: qs('pubSubtitulo')?.value || '',
        resumen_corto: qs('pubResumen')?.value || '',
        content_schema_json: {
            schema_version: '1.3',
            meta: buildMetaContenido(),
            bloques: buildBloquesContenido(),
        },
        objetivos: objetivosSeleccionados.slice(),
    };

    try {
        const endpoint = publicacionActivaId
            ? `${state.endpoints.base_api}/${encodeURIComponent(publicacionActivaId)}`
            : state.endpoints.crear;
        const method = publicacionActivaId ? 'PUT' : 'POST';

        const res = await apiFetch(endpoint, { method, body: JSON.stringify(payload) });
        const savedPub = res.publicacion;
        if (savedPub) {
            publicacionActivaId = savedPub.id;
            state.publicaciones = [savedPub, ...(state.publicaciones || []).filter((p) => p.id !== savedPub.id)];
            renderTablaPublicaciones();
        }

        if (aprobarInmediatamente && savedPub?.id) {
            await aprobarPublicacion(savedPub.id, Boolean(payload.mostrar_en_landing_home));
            return;
        }

        setStatus('Borrador guardado correctamente en estructura JSON.');
    } catch (err) {
        setStatus(err.message, true);
    }
}

async function aprobarPublicacion(pubId, permitirLanding) {
    const correosRaw = qs('pubCorreosManuales')?.value || '';
    const destinatarios = correosRaw
        .split(/[\s,;]+/)
        .map((c) => c.trim())
        .filter((c) => c.length > 0);

    try {
        const res = await apiFetch(`${state.endpoints.base_api}/${encodeURIComponent(pubId)}/approve`, {
            method: 'POST',
            body: JSON.stringify({
                mostrar_en_landing_home: permitirLanding,
                destinatarios_correo: destinatarios,
            }),
        });
        setStatus(`Publicación aprobada y difundida. Correos encolados: ${res.publicacion?.outbox_encolados ?? 0}.`);
        await recargarDatos();
    } catch (err) {
        setStatus(err.message, true);
    }
}

async function cancelarPublicacion(pubId) {
    try {
        await apiFetch(`${state.endpoints.base_api}/${encodeURIComponent(pubId)}/cancel`, {
            method: 'POST',
            body: JSON.stringify({ motivo: 'Retiro administrativo desde el panel editorial.' }),
        });
        setStatus('Publicación cancelada y retirada de difusión.');
        await recargarDatos();
    } catch (err) {
        setStatus(err.message, true);
    }
}

async function recargarDatos() {
    try {
        const listRes = await apiFetch(state.endpoints.listar);
        state.publicaciones = listRes.publicaciones || [];
        renderTablaPublicaciones();

        if (state.usuario?.puede_aprobar && state.endpoints?.outbox) {
            const outRes = await apiFetch(state.endpoints.outbox);
            state.outbox = outRes.outbox || [];
            renderTablaOutbox();
        }
    } catch (err) {
        setStatus(err.message, true);
    }
}

function aplicarPortadaPorDefecto() {
    const defUrl = state.portada_default_url || '/images/logos/logo-reto-iguana.png';
    if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = '';
    if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = resolverUrlPublica(defUrl);
    if (qs('pubPortadaMarcoOverlay')) qs('pubPortadaMarcoOverlay').src = resolverUrlPublica(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg');
    if (qs('pubPortadaEstadoBadge')) qs('pubPortadaEstadoBadge').textContent = 'Por defecto (Logo Reto Iguana)';
    if (qs('pubPortadaFile')) qs('pubPortadaFile').value = '';
    actualizarVistaPrevia();
}

async function subirPortadaConMarco(ev) {
    const file = ev.target?.files?.[0];
    if (!file) return;
    const form = new FormData();
    form.append('archivo', file);
    form.append('alt_text', (qs('pubTitulo')?.value || 'Portada de publicación oficial').trim());
    try {
        const res = await apiFetch(state.endpoints.media_upload, { method: 'POST', body: form });
        const url = res?.asset?.url_web || '';
        if (url) {
            if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = sanitizarRutaImagenLocal(url);
            if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = resolverUrlPublica(url);
            if (qs('pubPortadaEstadoBadge')) qs('pubPortadaEstadoBadge').textContent = 'Portada personalizada + Marco oficial';
            setStatus('Portada cargada y enmarcada con el diseño oficial de publicaciones.', false);
            actualizarVistaPrevia();
        }
    } catch (err) {
        setStatus(err.message || 'No se pudo subir la imagen de portada.', true);
    }
}

async function subirYAgregarImagenCuerpo() {
    const inp = qs('pubGaleriaFile');
    const file = inp?.files?.[0];
    if (!file) {
        setStatus('Selecciona primero una fotografía o imagen para insertarla en el documento.', true);
        return;
    }
    const form = new FormData();
    form.append('archivo', file);
    form.append('alt_text', (qs('pubTitulo')?.value || 'Fotografía de publicación').trim());
    try {
        const res = await apiFetch(state.endpoints.media_upload, { method: 'POST', body: form });
        const asset = res?.asset;
        if (asset?.url_web) {
            const align = qs('pubWordNewImgAlign')?.value || 'center';
            const wPct = align === 'full' ? '100' : (align === 'center' ? '75' : '40');
            const fig = crearFiguraWord(
                asset.url_web,
                align,
                wPct,
                Boolean(qs('pubAplicarMarcoOficial')?.checked ?? true),
                asset.alt_text || ''
            );
            insertarNodoEnCursorWord(fig);
            seleccionarFiguraWord(fig);
            if (inp) inp.value = '';
            setStatus('Imagen insertada directamente en el documento. Haz clic sobre ella para alinear o ajustar su tamaño.', false);
        }
    } catch (err) {
        setStatus(err.message || 'No se pudo subir la imagen al documento.', true);
    }
}

/* ============================================================================
   Notificaciones Directas en Modal + Planteles Confirmados (SPEC-034)
   ============================================================================ */

function setModalNotifStep(step) {
    const p1 = qs('panelNotifPaso1');
    const p2 = qs('panelNotifPaso2');
    const t1 = qs('tabBtnNotifPaso1');
    const t2 = qs('tabBtnNotifPaso2');
    const btnAnt = qs('btnNotifPasoAnt');
    const btnSig = qs('btnNotifPasoSig');

    const esPaso1 = Number(step) === 1;
    p1?.classList.toggle('hidden', !esPaso1);
    p2?.classList.toggle('hidden', esPaso1);

    t1?.classList.toggle('bs-tab-active', esPaso1);
    t1?.classList.toggle('bs-tab-inactive', !esPaso1);
    t1?.setAttribute('aria-selected', esPaso1 ? 'true' : 'false');

    t2?.classList.toggle('bs-tab-active', !esPaso1);
    t2?.classList.toggle('bs-tab-inactive', esPaso1);
    t2?.setAttribute('aria-selected', !esPaso1 ? 'true' : 'false');

    btnAnt?.classList.toggle('hidden', esPaso1);
    btnSig?.classList.toggle('hidden', !esPaso1);

    if (!esPaso1) {
        renderResumenModalDestinatarios();
    }
}

function abrirModalNotifDirecta(codigoEvento = null) {
    const modal = qs('modalNotificacionDirecta');
    if (!modal) return;
    setModalError('');
    if (codigoEvento && qs('pubDirectaEvento')) {
        qs('pubDirectaEvento').value = codigoEvento;
        aplicarPlantillaEventoDirecto(codigoEvento);
    }
    setModalNotifStep(1);
    modal.classList.remove('hidden');
    cargarPlantelesConfirmadosYDestinatarios();
}

function cerrarModalNotifDirecta() {
    qs('modalNotificacionDirecta')?.classList.add('hidden');
}

function renderEventosDirectos() {
    const eventos = Array.isArray(state.eventos_directos) ? state.eventos_directos : [];
    const sel = qs('pubDirectaEvento');
    const lista = qs('pubListaEventosDirectos');
    if (sel) {
        renderSelectOptions('pubDirectaEvento', eventos, 'codigo', 'titulo');
        if (!sel.dataset.boundDirecta) {
            sel.dataset.boundDirecta = '1';
            sel.addEventListener('change', () => aplicarPlantillaEventoDirecto(sel.value));
        }
    }
    if (!lista) return;
    clearElement(lista);

    eventos.forEach((ev) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'w-full text-left p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-teal-600 transition space-y-1 cursor-pointer bg-white dark:bg-slate-900/40';
        const top = document.createElement('div');
        top.className = 'flex items-center justify-between gap-2';
        top.appendChild(createEl('span', 'font-black text-slate-800 dark:text-slate-100', ev.titulo || ev.codigo));
        top.appendChild(createEl('span', 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 dark:bg-teal-900/40 dark:text-teal-200 shrink-0', ev.destinatario_defecto || 'Usuario'));
        btn.appendChild(top);
        btn.appendChild(createEl('p', 'text-[11px] text-slate-500 dark:text-slate-400', ev.descripcion || ''));
        btn.addEventListener('click', () => abrirModalNotifDirecta(ev.codigo));
        lista.appendChild(btn);
    });

    if (eventos.length && sel) {
        aplicarPlantillaEventoDirecto(sel.value || eventos[0].codigo);
    }
}

function aplicarPlantillaEventoDirecto(codigo) {
    const eventos = Array.isArray(state.eventos_directos) ? state.eventos_directos : [];
    const ev = eventos.find((e) => e.codigo === codigo);
    if (!ev) return;
    if (qs('pubDirectaAsunto')) qs('pubDirectaAsunto').value = ev.asunto_plantilla || '';
    if (qs('pubDirectaCuerpo')) qs('pubDirectaCuerpo').value = ev.cuerpo_plantilla || '';
}

async function cargarPlantelesConfirmadosYDestinatarios() {
    const endpoint = state.endpoints?.destinatarios_confirmados || '/api/v1/publications/destinatarios-confirmados';
    const q = (qs('pubModalBuscarPlantel')?.value || '').trim();
    const sub = (qs('pubModalFiltroSubsistema')?.value || '').trim();
    const rol = (qs('pubModalFiltroRol')?.value || 'DIRECTOR').trim();
    const qPer = (qs('pubModalBuscarPersona')?.value || '').trim();

    const params = new URLSearchParams();
    if (q) params.set('q', q);
    if (sub) params.set('subsistema', sub);
    if (rol) params.set('rol', rol);
    if (qPer) params.set('q_persona', qPer);
    Array.from(plantelesModalSeleccionados.keys()).forEach((cct) => params.append('planteles[]', cct));

    try {
        const res = await apiFetch(`${endpoint}?${params.toString()}`);
        plantelesConfirmadosCache = Array.isArray(res.planteles) ? res.planteles : [];
        personasModalDisponibles = Array.isArray(res.destinatarios) ? res.destinatarios : [];
        renderListaPlantelesConfirmadosModal();
        renderListaPersonasConfirmadasModal();
    } catch (err) {
        setModalError(err.message || 'No fue posible cargar los planteles confirmados.');
    }
}

function renderListaPlantelesConfirmadosModal() {
    const box = qs('pubModalListaPlanteles');
    const chipsBox = qs('pubModalPlantelesChips');
    const counter = qs('pubModalPlantelesCounter');
    if (qs('badgePlantelesConfirmadosCount') && plantelesConfirmadosCache.length > 0) {
        qs('badgePlantelesConfirmadosCount').textContent = `${plantelesConfirmadosCache.length} planteles confirmados`;
    }

    if (counter) {
        counter.textContent = `${plantelesModalSeleccionados.size} plantel(es) confirmado(s) seleccionado(s)`;
    }

    if (chipsBox) {
        clearElement(chipsBox);
        plantelesModalSeleccionados.forEach((pl, cct) => {
            const chip = createEl('span', 'pub-chip');
            chip.appendChild(createEl('span', '', `${pl.siglas_subsistema || 'EMS'} · ${pl.nombre_plantel || cct}`));
            const btnX = createEl('button', '', '×');
            btnX.type = 'button';
            btnX.setAttribute('aria-label', `Quitar plantel ${cct}`);
            btnX.addEventListener('click', () => {
                plantelesModalSeleccionados.delete(cct);
                // Limpiar personas de ese plantel que quedaron fuera
                Array.from(personasModalSeleccionadas.entries()).forEach(([curp, per]) => {
                    if (String(per.clave_plantel || '').toUpperCase() === cct) {
                        personasModalSeleccionadas.delete(curp);
                    }
                });
                renderListaPlantelesConfirmadosModal();
                cargarPlantelesConfirmadosYDestinatarios();
            });
            chip.appendChild(btnX);
            chipsBox.appendChild(chip);
        });
    }

    if (!box) return;
    clearElement(box);

    if (plantelesConfirmadosCache.length === 0) {
        box.appendChild(createEl('div', 'p-4 text-center text-slate-500 italic', 'No hay planteles confirmados que coincidan con la búsqueda.'));
        return;
    }

    plantelesConfirmadosCache.forEach((pl) => {
        const cct = String(pl.clave_plantel || '').toUpperCase();
        const selected = plantelesModalSeleccionados.has(cct);

        const label = document.createElement('label');
        label.className = 'flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-slate-50 dark:hover:bg-slate-800/60 transition';

        const left = createEl('div', 'flex items-center gap-3 min-w-0');
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.className = 'rounded text-teal-700 h-4 w-4 shrink-0';
        chk.checked = selected;
        chk.addEventListener('change', () => {
            if (chk.checked) {
                plantelesModalSeleccionados.set(cct, pl);
            } else {
                plantelesModalSeleccionados.delete(cct);
                Array.from(personasModalSeleccionadas.entries()).forEach(([curp, per]) => {
                    if (String(per.clave_plantel || '').toUpperCase() === cct) {
                        personasModalSeleccionadas.delete(curp);
                    }
                });
            }
            renderListaPlantelesConfirmadosModal();
            cargarPlantelesConfirmadosYDestinatarios();
        });
        left.appendChild(chk);

        const info = createEl('div', 'min-w-0');
        info.appendChild(createEl('div', 'font-extrabold text-slate-900 dark:text-white truncate', pl.nombre_plantel || cct));
        const subline = `${pl.siglas_subsistema || 'EMS'} · ${pl.municipio || ''}, ${pl.estado || ''} · Director: ${pl.correo_director || pl.correo_contacto_plantel || 'Sin correo configurado'}`;
        info.appendChild(createEl('div', 'text-[11px] text-slate-500 dark:text-slate-400 truncate', subline));
        left.appendChild(info);

        const right = createEl('div', 'flex items-center gap-2 shrink-0');
        right.appendChild(createEl('span', 'font-mono text-[11px] font-bold px-2 py-0.5 rounded bg-slate-100 dark:bg-slate-800 text-slate-700 dark:text-slate-200', cct));
        right.appendChild(createEl('span', 'ri-badge ri-badge-accent text-[10px]', 'Confirmado'));

        label.appendChild(left);
        label.appendChild(right);
        box.appendChild(label);
    });
}

function renderListaPersonasConfirmadasModal() {
    const box = qs('pubModalListaPersonas');
    const counter = qs('pubModalPersonasCounter');
    if (counter) {
        counter.textContent = personasModalSeleccionadas.size > 0
            ? `${personasModalSeleccionadas.size} persona(s) individual(es) marcada(s)`
            : 'Director por defecto';
    }
    if (!box) return;
    clearElement(box);

    if (plantelesModalSeleccionados.size === 0) {
        box.appendChild(createEl('div', 'p-4 text-center text-slate-500 italic', 'Selecciona primero uno o más planteles confirmados arriba para filtrar sus directores, docentes o alumnos.'));
        return;
    }

    if (personasModalDisponibles.length === 0) {
        box.appendChild(createEl('div', 'p-4 text-center text-slate-500 italic', 'No se encontraron usuarios activos reales para el filtro seleccionado en estos planteles. Si envías ahora, se usará el correo oficial del Director/Plantel si está registrado.'));
        return;
    }

    personasModalDisponibles.forEach((per) => {
        const curp = String(per.curp || '').toUpperCase();
        const selected = personasModalSeleccionadas.has(curp);

        const label = document.createElement('label');
        label.className = 'flex items-center justify-between gap-3 px-3.5 py-2.5 cursor-pointer hover:bg-slate-100/70 dark:hover:bg-slate-800/60 transition';

        const left = createEl('div', 'flex items-center gap-3 min-w-0');
        const chk = document.createElement('input');
        chk.type = 'checkbox';
        chk.className = 'rounded text-teal-700 h-4 w-4 shrink-0';
        chk.checked = selected;
        chk.addEventListener('change', () => {
            if (chk.checked) {
                personasModalSeleccionadas.set(curp, per);
            } else {
                personasModalSeleccionadas.delete(curp);
            }
            renderListaPersonasConfirmadasModal();
        });
        left.appendChild(chk);

        const info = createEl('div', 'min-w-0');
        info.appendChild(createEl('div', 'font-bold text-slate-900 dark:text-white truncate', per.nombre_completo || curp));
        info.appendChild(createEl('div', 'text-[11px] font-mono text-slate-500 dark:text-slate-400 truncate', `${per.correo_acceso || ''} · ${per.nombre_plantel || per.clave_plantel || ''}`));
        left.appendChild(info);

        const badgeRol = createEl('span', 'ri-badge ri-badge-primary text-[10px] shrink-0', `${per.grupo_perfil || 'USUARIO'} (${per.codigo_rol || ''})`);
        label.appendChild(left);
        label.appendChild(badgeRol);
        box.appendChild(label);
    });
}

function renderResumenModalDestinatarios() {
    const resEl = qs('pubModalResumenDestinatarios');
    if (!resEl) return;
    clearElement(resEl);

    if (plantelesModalSeleccionados.size === 0) {
        const correoManual = (qs('pubDirectaCorreo')?.value || '').trim();
        const curpManual = (qs('pubDirectaCurp')?.value || '').trim();
        if (correoManual || curpManual) {
            resEl.textContent = `Envío puntual a ${correoManual || curpManual}`;
        } else {
            resEl.textContent = 'Aún no has seleccionado ningún plantel confirmado en el Paso 1.';
        }
        return;
    }

    const numPlanteles = plantelesModalSeleccionados.size;
    if (personasModalSeleccionadas.size > 0) {
        resEl.textContent = `${personasModalSeleccionadas.size} destinatario(s) individual(es) seleccionado(s) dentro de ${numPlanteles} plantel(es) confirmado(s).`;
    } else {
        resEl.textContent = `Envío institucional por defecto al Director de ${numPlanteles} plantel(es) confirmado(s) seleccionado(s).`;
    }
}

async function enviarNotificacionDirecta() {
    setModalError('');
    const codigo = (qs('pubDirectaEvento')?.value || '').trim();
    const correo = (qs('pubDirectaCorreo')?.value || '').trim();
    const curp = (qs('pubDirectaCurp')?.value || '').trim().toUpperCase();
    const asunto = (qs('pubDirectaAsunto')?.value || '').trim();
    const cuerpo = (qs('pubDirectaCuerpo')?.value || '').trim();
    const rolFiltro = (qs('pubModalFiltroRol')?.value || 'DIRECTOR').trim();

    const clavePlanteles = Array.from(plantelesModalSeleccionados.keys());
    const curpsDest = Array.from(personasModalSeleccionadas.keys());

    if (!codigo) {
        setModalError('Selecciona el escenario o tipo de notificación.');
        return;
    }
    if (clavePlanteles.length === 0 && !correo && !curp) {
        setModalError('Selecciona al menos un plantel confirmado en el Paso 1 (o indica un correo/CURP puntual).');
        setModalNotifStep(1);
        return;
    }

    const endpoint = state.endpoints?.notificacion_directa || '/api/v1/publications/notificacion-directa';
    const btn = qs('btnEnviarNotifDirecta');
    if (btn) btn.disabled = true;

    try {
        const res = await fetch(endpoint, {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Content-Type': 'application/json',
                Accept: 'application/json',
                'X-CSRF-TOKEN': csrfToken,
                'X-Requested-With': 'XMLHttpRequest',
            },
            body: JSON.stringify({
                codigo_evento: codigo,
                clave_planteles: clavePlanteles,
                rol_filtro: rolFiltro,
                curps_destinatarios: curpsDest,
                correo_destino: correo || null,
                curp_destinatario: curp || null,
                asunto_personalizado: asunto || null,
                cuerpo_personalizado: cuerpo || null,
            }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            setModalError(data.message || 'No fue posible encolar la notificación directa.');
            return;
        }

        cerrarModalNotifDirecta();
        setStatus(data.message || 'Notificación directa encolada correctamente.', false);
        if (Array.isArray(data.outbox_lista) && Array.isArray(state.outbox)) {
            state.outbox = [...data.outbox_lista, ...state.outbox];
            renderTablaOutbox();
        } else if (data.outbox && Array.isArray(state.outbox)) {
            state.outbox.unshift(data.outbox);
            renderTablaOutbox();
        }
    } finally {
        if (btn) btn.disabled = false;
    }
}

/* ============================================================================
   Event Binding Global e Instancia
   ============================================================================ */

function bindGlobalPubEventsOnce() {
    if (globalPubEventsBound) return;
    globalPubEventsBound = true;

    document.addEventListener('click', (event) => {
        if (!qs('pubV34Bootstrap')) return;
        const target = event.target instanceof HTMLElement ? event.target : null;
        if (!target) return;

        const tabBtn = target.closest('[data-pub-tab]');
        if (tabBtn) {
            activarPestana(tabBtn.getAttribute('data-pub-tab'));
            return;
        }

        const stepBtn = target.closest('[data-notif-step]');
        if (stepBtn) {
            setModalNotifStep(stepBtn.getAttribute('data-notif-step'));
            return;
        }

        const figWord = target.closest('#pubWordEditor .ri-doc-img-wrap');
        if (figWord) {
            seleccionarFiguraWord(figWord);
            return;
        }
        if (target.closest('#pubWordEditor') && !target.closest('.ri-doc-img-wrap')) {
            seleccionarFiguraWord(null);
        }

        const cmdBtn = target.closest('[data-word-cmd]');
        if (cmdBtn) {
            aplicarComandoWord(cmdBtn.getAttribute('data-word-cmd'));
            return;
        }

        const alignBtn = target.closest('[data-word-align]');
        if (alignBtn) {
            aplicarAlineacionBloqueWord(alignBtn.getAttribute('data-word-align'));
            return;
        }

        const viewBtn = target.closest('[data-word-view]');
        if (viewBtn) {
            const mode = viewBtn.getAttribute('data-word-view') || 'word';
            const ws = qs('pubWordWorkspaceGrid');
            if (ws) {
                ws.classList.remove('mode-word', 'mode-split', 'mode-preview');
                ws.classList.add(`mode-${mode}`);
            }
            document.querySelectorAll('[data-word-view]').forEach((b) => {
                b.classList.toggle('is-active', b.getAttribute('data-word-view') === mode);
            });
            actualizarVistaPrevia();
            return;
        }

        const wordActBtn = target.closest('[data-word-action]');
        if (wordActBtn) {
            const act = wordActBtn.getAttribute('data-word-action');
            if (act === 'insert-hr') {
                const hr = document.createElement('hr');
                hr.className = 'ri-doc-divider';
                insertarNodoEnCursorWord(hr);
            } else if (act === 'insert-table') {
                const tbl = document.createElement('table');
                tbl.className = 'ri-doc-table';
                const thead = document.createElement('thead');
                const trH = document.createElement('tr');
                ['Concepto', 'Detalle', 'Fecha / Estatus'].forEach((t) => trH.appendChild(createEl('th', '', t)));
                thead.appendChild(trH);
                const tbody = document.createElement('tbody');
                for (let r = 0; r < 2; r += 1) {
                    const tr = document.createElement('tr');
                    for (let c = 0; c < 3; c += 1) {
                        tr.appendChild(createEl('td', '', 'Escribe aquí...'));
                    }
                    tbody.appendChild(tr);
                }
                tbl.appendChild(thead);
                tbl.appendChild(tbody);
                insertarNodoEnCursorWord(tbl);
            } else if (act === 'insert-link') {
                const url = window.prompt('Ingresa la URL del enlace (https://... o ruta /...):', 'https://');
                if (url && sanitizarHrefSeguro(url)) {
                    aplicarComandoWord('createLink', url.trim());
                }
            }
            return;
        }

        const insertBtn = target.closest('[data-pub-insert]');
        if (insertBtn) {
            const snippet = insertBtn.getAttribute('data-pub-insert') || '';
            if (snippet) insertarTextoEnCursorWord(snippet);
            return;
        }

        if (target.dataset.removeObjetivoIdx !== undefined) {
            objetivosSeleccionados.splice(Number(target.dataset.removeObjetivoIdx), 1);
            renderObjetivosChips();
            return;
        }

        const actionBtn = target.closest('[data-pub-action]');
        if (!actionBtn) return;

        const action = actionBtn.getAttribute('data-pub-action');
        if (action === 'add-objetivo') {
            const tipo = qs('pubObjetivoTipo')?.value || '';
            const clave = (qs('pubObjetivoClave')?.value || qs('pubObjetivoCatalogo')?.value || '').trim().toUpperCase();
            if (tipo && clave) {
                objetivosSeleccionados.push({ tipo, clave });
                if (qs('pubObjetivoClave')) qs('pubObjetivoClave').value = '';
                if (qs('pubObjetivoCatalogo')) qs('pubObjetivoCatalogo').value = '';
                renderObjetivosChips();
            }
        } else if (action === 'reset-form') {
            resetFormularioPublicacion();
        } else if (action === 'save-draft') {
            guardarPublicacion(false);
        } else if (action === 'save-and-publish') {
            guardarPublicacion(true);
        } else if (action === 'refresh') {
            recargarDatos();
        } else if (action === 'edit-pub') {
            const pubId = actionBtn.getAttribute('data-pub-id') || '';
            const pub = (state.publicaciones || []).find((p) => p.id === pubId);
            cargarPublicacionEnEditor(pub);
        } else if (action === 'approve') {
            const pubId = actionBtn.getAttribute('data-pub-id') || '';
            const landing = actionBtn.getAttribute('data-pub-landing') === '1';
            if (pubId) aprobarPublicacion(pubId, landing);
        } else if (action === 'cancel') {
            const pubId = actionBtn.getAttribute('data-pub-id') || '';
            if (pubId) cancelarPublicacion(pubId);
        } else if (action === 'nueva-publicacion') {
            resetFormularioPublicacion();
            activarPestana('editor');
            qs('pubTitulo')?.focus();
        } else if (action === 'abrir-modal-directa') {
            abrirModalNotifDirecta();
        } else if (action === 'cerrar-modal-directa') {
            cerrarModalNotifDirecta();
        } else if (action === 'modal-seleccionar-todos-planteles') {
            plantelesConfirmadosCache.forEach((pl) => {
                const cct = String(pl.clave_plantel || '').toUpperCase();
                if (cct) plantelesModalSeleccionados.set(cct, pl);
            });
            renderListaPlantelesConfirmadosModal();
            cargarPlantelesConfirmadosYDestinatarios();
        } else if (action === 'modal-limpiar-planteles') {
            plantelesModalSeleccionados.clear();
            personasModalSeleccionadas.clear();
            renderListaPlantelesConfirmadosModal();
            renderListaPersonasConfirmadasModal();
        } else if (action === 'modal-limpiar-personas') {
            personasModalSeleccionadas.clear();
            renderListaPersonasConfirmadasModal();
        } else if (action === 'enviar-notificacion-directa') {
            enviarNotificacionDirecta();
        } else if (action === 'reset-portada-default') {
            aplicarPortadaPorDefecto();
        } else if (action === 'trigger-portada-file') {
            qs('pubPortadaFile')?.click();
        } else if (action === 'trigger-galeria-file') {
            qs('pubGaleriaFile')?.click();
        } else if (action === 'agregar-imagen-cuerpo') {
            subirYAgregarImagenCuerpo();
        }
    });
}

function bindInstancePubEvents() {
    const root = qs('moduloPublicacionesComboV34') || document.body;
    if (root.dataset.pubBound === '1') return;
    root.dataset.pubBound = '1';

    qs('pubObjetivoTipo')?.addEventListener('change', syncObjetivoCatalogoSelect);
    qs('pubObjetivoCatalogo')?.addEventListener('change', (ev) => {
        if (ev.target.value && qs('pubObjetivoClave')) {
            qs('pubObjetivoClave').value = ev.target.value;
        }
    });
    qs('pubFiltroEstadoTabla')?.addEventListener('change', renderTablaPublicaciones);

    ['pubAudiencia', 'pubTipo', 'pubCombo', 'pubMostrarLanding', 'pubEnviarCorreo', 'pubTitulo', 'pubSlug', 'pubSubtitulo', 'pubResumen', 'pubParrafo', 'pubVinetasTexto', 'pubCalloutVariante', 'pubCalloutTitulo', 'pubCalloutTexto', 'pubCtaTexto', 'pubCtaUrl', 'pubAplicarMarcoOficial'].forEach((id) => {
        const el = qs(id);
        if (!el) return;
        el.addEventListener('input', actualizarVistaPrevia);
        el.addEventListener('change', sincronizarReglasAudiencia);
    });

    const wordEd = qs('pubWordEditor');
    if (wordEd) {
        wordEd.addEventListener('keyup', guardarSeleccionWord);
        wordEd.addEventListener('mouseup', guardarSeleccionWord);
        wordEd.addEventListener('input', () => {
            guardarSeleccionWord();
            actualizarVistaPrevia();
        });
    }

    qs('pubWordBlockStyle')?.addEventListener('change', (ev) => {
        const val = ev.target.value || 'P';
        aplicarComandoWord('formatBlock', val);
    });
    qs('pubWordFontFamily')?.addEventListener('change', (ev) => {
        aplicarClaseSpanSeleccion('ri-doc-font-', ev.target.value || '');
        ev.target.value = '';
    });
    qs('pubWordFontSize')?.addEventListener('change', (ev) => {
        aplicarClaseSpanSeleccion('ri-doc-size-', ev.target.value || '');
        ev.target.value = '';
    });
    qs('pubWordTone')?.addEventListener('change', (ev) => {
        aplicarClaseSpanSeleccion('ri-doc-tone-', ev.target.value || '');
        ev.target.value = '';
    });
    qs('pubWordHighlight')?.addEventListener('change', (ev) => {
        aplicarClaseSpanSeleccion('ri-doc-mark-', ev.target.value || '');
        ev.target.value = '';
    });
    qs('pubWordLineHeight')?.addEventListener('change', (ev) => {
        const cls = ev.target.value || '';
        const ed = qs('pubWordEditor');
        if (ed) {
            ed.classList.remove('ri-doc-lead-tight', 'ri-doc-lead-relaxed');
            if (cls) ed.classList.add(cls);
        }
        actualizarVistaPrevia();
    });
    qs('pubWordInsertVar')?.addEventListener('change', (ev) => {
        const snippet = ev.target.value || '';
        if (snippet) insertarTextoEnCursorWord(snippet);
        ev.target.value = '';
    });
    qs('pubGaleriaFile')?.addEventListener('change', () => {
        if (qs('pubGaleriaFile')?.files?.length) {
            subirYAgregarImagenCuerpo();
        }
    });

    // Controles de imagen contextual
    qs('pubWordImgAlign')?.addEventListener('change', (ev) => {
        if (!selectedWordFigure) return;
        const align = ev.target.value || 'center';
        ['ri-doc-img-left', 'ri-doc-img-center', 'ri-doc-img-right', 'ri-doc-img-full'].forEach((c) => selectedWordFigure.classList.remove(c));
        selectedWordFigure.classList.add(`ri-doc-img-${align}`);
        if (align === 'full') {
            ['ri-doc-w-25', 'ri-doc-w-40', 'ri-doc-w-50', 'ri-doc-w-75'].forEach((c) => selectedWordFigure.classList.remove(c));
            selectedWordFigure.classList.add('ri-doc-w-100');
            if (qs('pubWordImgWidth')) qs('pubWordImgWidth').value = '100';
        }
        actualizarVistaPrevia();
    });
    qs('pubWordImgWidth')?.addEventListener('change', (ev) => {
        if (!selectedWordFigure) return;
        const pct = ev.target.value || '50';
        ['ri-doc-w-25', 'ri-doc-w-40', 'ri-doc-w-50', 'ri-doc-w-75', 'ri-doc-w-100'].forEach((c) => selectedWordFigure.classList.remove(c));
        selectedWordFigure.classList.add(`ri-doc-w-${pct}`);
        actualizarVistaPrevia();
    });
    qs('pubWordImgMarco')?.addEventListener('change', (ev) => {
        if (!selectedWordFigure) return;
        const frame = selectedWordFigure.querySelector('.ri-doc-frame');
        const oldOv = selectedWordFigure.querySelector('.ri-doc-frame-overlay');
        if (ev.target.checked && frame && !oldOv) {
            const ov = document.createElement('img');
            ov.src = resolverUrlPublica(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg');
            ov.setAttribute('data-canonical-src', sanitizarRutaImagenLocal(state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg'));
            ov.alt = 'Marco oficial';
            ov.className = 'ri-doc-frame-overlay';
            frame.appendChild(ov);
        } else if (!ev.target.checked && oldOv) {
            oldOv.remove();
        }
        actualizarVistaPrevia();
    });
    qs('pubWordImgCaption')?.addEventListener('input', (ev) => {
        if (!selectedWordFigure) return;
        const txt = ev.target.value.trim();
        let cap = selectedWordFigure.querySelector('.ri-doc-caption');
        if (txt === '') {
            cap?.remove();
        } else {
            if (!cap) {
                cap = createEl('figcaption', 'ri-doc-caption', txt);
                selectedWordFigure.appendChild(cap);
            } else {
                cap.textContent = txt;
            }
        }
        actualizarVistaPrevia();
    });
    qs('pubWordImgRemove')?.addEventListener('click', () => {
        if (!selectedWordFigure) return;
        selectedWordFigure.remove();
        seleccionarFiguraWord(null);
        actualizarVistaPrevia();
    });

    qs('pubTitulo')?.addEventListener('input', (ev) => {
        if (!slugEditadoManualmente && qs('pubSlug')) {
            const s = slugifyTexto(ev.target.value);
            qs('pubSlug').value = s;
            if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = `/noticias/${s || '...'}`;
        }
    });
    qs('pubSlug')?.addEventListener('input', (ev) => {
        slugEditadoManualmente = ev.target.value.trim() !== '';
        const s = slugifyTexto(ev.target.value);
        if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = `/noticias/${s || '...'}`;
    });
    qs('pubAplicarMarcoOficial')?.addEventListener('change', (ev) => {
        qs('pubPortadaMarcoOverlay')?.classList.toggle('hidden', !ev.target.checked);
        actualizarVistaPrevia();
    });
    qs('pubPortadaFile')?.addEventListener('change', subirPortadaConMarco);

    // Filtros reactivos dentro del Modal de Notificaciones Directas
    const debouncedModalFetch = () => {
        clearTimeout(notifModalTimer);
        notifModalTimer = setTimeout(() => cargarPlantelesConfirmadosYDestinatarios(), 220);
    };
    qs('pubModalBuscarPlantel')?.addEventListener('input', debouncedModalFetch);
    qs('pubModalFiltroSubsistema')?.addEventListener('change', () => cargarPlantelesConfirmadosYDestinatarios());
    qs('pubModalFiltroRol')?.addEventListener('change', () => cargarPlantelesConfirmadosYDestinatarios());
    qs('pubModalBuscarPersona')?.addEventListener('input', debouncedModalFetch);
}

export function inicializarPublicacionesV34() {
    const bootstrapEl = qs('pubV34Bootstrap');
    if (!bootstrapEl) return;

    try {
        state = JSON.parse(bootstrapEl.textContent || '{}');
    } catch {
        state = {};
    }
    csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    objetivosSeleccionados = [];
    publicacionActivaId = null;
    selectedWordFigure = null;
    savedWordRange = null;
    plantelesModalSeleccionados = new Map();
    personasModalSeleccionadas = new Map();

    const cat = state.catalogos || {};
    plantelesConfirmadosCache = Array.isArray(cat.planteles_confirmados) ? cat.planteles_confirmados : [];

    renderSelectOptions('pubTipo', cat.tipos_publicacion, 'codigo', 'nombre');
    renderSelectOptions('pubCombo', cat.combos, 'id', 'nombre', 'Seleccionar automáticamente según categoría');
    renderSelectOptions('pubAudiencia', cat.audiencias, 'codigo', 'nombre');
    renderSelectOptions('pubObjetivoTipo', cat.tipos_objetivo, 'codigo', 'nombre');
    renderSelectOptions('pubConvocatoria', cat.convocatorias, 'codigo_convocatoria', 'nombre', 'Convocatoria vigente');
    renderSelectOptions('pubModalFiltroSubsistema', cat.subsistemas, 'cve_subsistema', 'nombre_subsistema', 'Todos los subsistemas');

    bindGlobalPubEventsOnce();
    bindInstancePubEvents();
    syncObjetivoCatalogoSelect();
    renderTablaPublicaciones();
    renderTablaOutbox();
    renderEventosDirectos();
    renderListaPlantelesConfirmadosModal();
    renderListaPersonasConfirmadasModal();
    sincronizarReglasAudiencia();
}

document.addEventListener('DOMContentLoaded', inicializarPublicacionesV34);
window.addEventListener('ri:modulo-cargado', (ev) => {
    if (!ev?.detail?.modulo || ['publicaciones', 'editor-publicaciones', 'plantillas-publicaciones'].includes(ev.detail.modulo)) {
        inicializarPublicacionesV34();
    }
});
window.RetoIguana = Object.assign(window.RetoIguana || {}, { PublicacionesV34: { init: inicializarPublicacionesV34 } });
