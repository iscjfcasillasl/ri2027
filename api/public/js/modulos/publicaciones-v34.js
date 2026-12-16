/**
 * Editor de Publicaciones, Plantillas Combo y Mensajería Privada (CSP-safe ES6).
 * Compatible tanto con la vista dedicada (/dashboard/publicaciones) como con el Dashboard SPA (modulo=publicaciones).
 * Cero inline handlers, cero innerHTML con datos de usuario.
 */

let state = {};
let csrfToken = '';
let objetivosSeleccionados = [];
let publicacionActivaId = null;
let mediaAssetActiva = null;
let imagenesCuerpo = [];
let slugEditadoManualmente = false;
let globalPubEventsBound = false;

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
        (cats.planteles || []).forEach((pl) => {
            const opt = document.createElement('option');
            opt.value = pl.clave_plantel || '';
            opt.textContent = `${pl.clave_plantel} · ${pl.nombre || ''}`;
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

    actualizarVistaPrevia();
}

function buildBloquesContenido() {
    const parrafo = qs('pubParrafo')?.value || '';
    const vinetasRaw = qs('pubVinetasTexto')?.value || '';
    const calloutTexto = qs('pubCalloutTexto')?.value || '';
    const calloutTitulo = qs('pubCalloutTitulo')?.value || '';
    const calloutVariante = qs('pubCalloutVariante')?.value || 'INFO';
    const ctaTexto = qs('pubCtaTexto')?.value || '';
    const ctaUrl = qs('pubCtaUrl')?.value || '';

    const bloques = [
        { id: 'b1', tipo: 'PARRAFO', html: `<p>${parrafo.replace(/[<>]/g, '')}</p>` },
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

    if (mediaAssetActiva && mediaAssetActiva.id) {
        bloques.push({
            id: 'b4',
            tipo: 'IMAGEN_MARCO',
            asset_ulid: mediaAssetActiva.id,
            url: mediaAssetActiva.url_web || '',
            aplicar_marco: Boolean(qs('pubAplicarMarcoOficial')?.checked ?? true),
            alineacion: 'center',
            escala_pct: Number(qs('pubImgEscala')?.value || 75),
            alt: (qs('pubImgLeyenda')?.value || qs('pubTitulo')?.value || 'Imagen oficial ITNN').trim(),
            leyenda: (qs('pubImgLeyenda')?.value || '').trim(),
        });
    }

    imagenesCuerpo.forEach((imgItem, idx) => {
        if (!imgItem?.url) return;
        bloques.push({
            id: `img_${idx + 1}`,
            tipo: 'IMAGEN_MARCO',
            asset_ulid: imgItem.asset_ulid || '',
            url: imgItem.url,
            aplicar_marco: imgItem.aplicar_marco !== false,
            alineacion: imgItem.alineacion || 'center',
            escala_pct: Number(imgItem.escala_pct || 75),
            alt: imgItem.alt || qs('pubTitulo')?.value || 'Fotografía oficial',
            leyenda: imgItem.leyenda || '',
        });
    });

    if (ctaTexto.trim() !== '' && ctaUrl.trim() !== '') {
        bloques.push({ id: 'b5', tipo: 'BOTON_CTA', texto: ctaTexto.trim(), url: ctaUrl.trim() });
    }

    return bloques;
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

function renderBloquesEnContenedor(container, bloques) {
    if (!container) return;
    clearElement(container);

    const resumen = (qs('pubResumen')?.value || '').trim();
    if (resumen !== '') {
        const pRes = createEl('p', 'font-semibold text-teal-800', resumen);
        container.appendChild(pRes);
    }

    bloques.forEach((b) => {
        if (b.tipo === 'PARRAFO') {
            const texto = String(b.html || '').replace(/<\/?[^>]+(>|$)/g, '').trim();
            if (texto !== '') container.appendChild(createEl('p', '', texto));
        } else if (b.tipo === 'LISTA_VINETAS' && Array.isArray(b.items)) {
            const ul = document.createElement('ul');
            ul.className = 'list-disc pl-5 space-y-1';
            b.items.forEach((it) => ul.appendChild(createEl('li', '', it)));
            container.appendChild(ul);
        } else if (b.tipo === 'RECUADRO_DESTACADO') {
            const box = createEl('div', 'p-3 rounded-lg border-l-4 border-teal-700 bg-slate-50 space-y-1');
            if (b.titulo) box.appendChild(createEl('div', 'font-bold text-slate-900', b.titulo));
            if (b.texto) box.appendChild(createEl('div', 'text-slate-700', b.texto));
            container.appendChild(box);
        } else if (b.tipo === 'IMAGEN_MARCO' && (b.url || mediaAssetActiva?.url_web)) {
            const alignCls = b.alineacion === 'left'
                ? 'mr-auto text-left'
                : (b.alineacion === 'right' ? 'ml-auto text-right' : 'mx-auto text-center');
            const fig = createEl('figure', `space-y-1 ${alignCls}`);
            fig.style.width = b.alineacion === 'full' ? '100%' : `${b.escala_pct || 75}%`;
            const frame = createEl('div', 'relative rounded-lg overflow-hidden border border-slate-200 bg-white');
            const img = document.createElement('img');
            img.src = b.url || mediaAssetActiva.url_web;
            img.alt = b.alt || 'Imagen institucional';
            img.className = 'w-full h-auto block';
            frame.appendChild(img);
            if (b.aplicar_marco !== false) {
                const ov = document.createElement('img');
                ov.src = state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg';
                ov.alt = 'Marco oficial';
                ov.className = 'absolute inset-0 w-full h-full object-fill pointer-events-none';
                frame.appendChild(ov);
            }
            fig.appendChild(frame);
            if (b.leyenda) fig.appendChild(createEl('figcaption', 'text-[11px] text-slate-500', b.leyenda));
            container.appendChild(fig);
        } else if (b.tipo === 'BOTON_CTA') {
            const btn = createEl('span', 'inline-block px-3.5 py-1.5 rounded-lg bg-teal-700 text-white text-xs font-bold', b.texto);
            container.appendChild(btn);
        }
    });
}

function actualizarVistaPrevia() {
    const titulo = qs('pubTitulo')?.value || 'Título del comunicado institucional';
    const subtitulo = qs('pubSubtitulo')?.value || '';
    const resumen = qs('pubResumen')?.value || '';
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
    if (comboBadge && combo) comboBadge.textContent = combo.nombre || combo.codigo_combo || 'Combo Oficial';

    if (landingNotice) {
        if (mostrarLanding) {
            landingNotice.className = 'p-2.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300';
            landingNotice.textContent = 'Visible en portada principal y feed interno (audiencia pública habilitada).';
        } else {
            landingNotice.className = 'p-2.5 rounded-xl text-xs font-bold border border-amber-200 bg-amber-50/70 text-amber-800 dark:bg-amber-950/30 dark:border-amber-800 dark:text-amber-300';
            landingNotice.textContent = 'Protegido contra exposición pública: solo visible para la audiencia segmentada o envío privado.';
        }
    }

    const bloques = buildBloquesContenido();
    renderBloquesEnContenedor(bodyEl, bloques);

    // Sincronizar Vistas Multicanal (Tab 2)
    if (qs('multiMiniHero')) qs('multiMiniHero').style.background = `linear-gradient(135deg, ${color}, #0F2942)`;
    if (qs('multiMiniTag')) qs('multiMiniTag').textContent = tipoNombre;
    if (qs('multiMiniTitle')) qs('multiMiniTitle').textContent = titulo;
    if (qs('multiMiniResumen')) qs('multiMiniResumen').textContent = resumen || subtitulo || 'Comunicado oficial del Instituto Tecnológico del Norte de Nayarit.';
    if (qs('multiMailHeader')) qs('multiMailHeader').style.backgroundColor = color;
    if (qs('multiMailSubject')) qs('multiMailSubject').textContent = titulo;
    renderBloquesEnContenedor(qs('multiMailBody'), bloques);

    const matrix = qs('multiPerfilMatrix');
    if (matrix) {
        clearElement(matrix);
        const perfilesSim = [
            { rol: 'Super Admin / ITNN', ve: true, edita: true },
            { rol: 'Vinculación / Planeación', ve: true, edita: true },
            { rol: 'Director EMS', ve: audiencia !== 'SOLO_ALUMNOS' && audiencia !== 'PRIVADO_CORREO', edita: false },
            { rol: 'Docente EMS', ve: audiencia === 'TODOS_PUBLICO' || audiencia === 'SOLO_DOCENTES', edita: false },
            { rol: 'Estudiante', ve: audiencia === 'TODOS_PUBLICO' || audiencia === 'SOLO_ALUMNOS', edita: false },
        ];
        perfilesSim.forEach((pf) => {
            const card = createEl('div', 'p-3 rounded-xl border border-slate-200 dark:border-slate-700 space-y-1');
            card.appendChild(createEl('div', 'font-black text-slate-900 dark:text-white', pf.rol));
            card.appendChild(createEl('div', pf.ve ? 'text-emerald-700 dark:text-emerald-300 font-bold' : 'text-slate-400', pf.ve ? 'Recibe el comunicado' : 'Oculto por segmentación'));
            card.appendChild(createEl('div', 'text-[10.5px] text-slate-500', pf.edita ? 'Con privilegio editorial' : 'Solo lectura'));
            matrix.appendChild(card);
        });
    }
}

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
    const bPar = bloques.find((b) => b.tipo === 'PARRAFO');
    const bVin = bloques.find((b) => b.tipo === 'LISTA_VINETAS');
    const bCal = bloques.find((b) => b.tipo === 'RECUADRO_DESTACADO');
    const bCta = bloques.find((b) => b.tipo === 'BOTON_CTA');

    if (qs('pubParrafo')) qs('pubParrafo').value = bPar ? String(bPar.html || '').replace(/<\/?[^>]+(>|$)/g, '') : '';
    if (bVin && Array.isArray(bVin.items)) {
        qs('pubBoxVinetas')?.classList.remove('hidden');
        if (qs('pubVinetasTexto')) qs('pubVinetasTexto').value = bVin.items.join('\n');
    }
    if (bCal) {
        qs('pubBoxCallout')?.classList.remove('hidden');
        if (qs('pubCalloutVariante')) qs('pubCalloutVariante').value = bCal.variante || 'INFO';
        if (qs('pubCalloutTitulo')) qs('pubCalloutTitulo').value = bCal.titulo || '';
        if (qs('pubCalloutTexto')) qs('pubCalloutTexto').value = bCal.texto || '';
    }
    if (qs('pubCtaTexto')) qs('pubCtaTexto').value = bCta?.texto || '';
    if (qs('pubCtaUrl')) qs('pubCtaUrl').value = bCta?.url || '';

    // SPEC-021: Rehidratar slug, portada oficial y galería de imágenes del cuerpo
    const meta = schema?.meta || {};
    const slugRest = meta.slug || slugifyTexto(pub.titulo || '');
    slugEditadoManualmente = Boolean(meta.slug);
    if (qs('pubSlug')) qs('pubSlug').value = slugRest;
    if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = `/noticias/${slugRest || '...'}`;

    const defPortada = state.portada_default_url || '/images/logos/logo-reto-iguana.png';
    const portadaRest = meta.portada_url || defPortada;
    if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = meta.portada_url || '';
    if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = portadaRest;
    if (qs('pubPortadaEstadoBadge')) qs('pubPortadaEstadoBadge').textContent = meta.portada_url ? 'Portada personalizada + Marco oficial' : 'Por defecto (Logo Reto Iguana)';
    const conMarco = meta.aplicar_marco_oficial !== false;
    if (qs('pubAplicarMarcoOficial')) qs('pubAplicarMarcoOficial').checked = conMarco;
    qs('pubPortadaMarcoOverlay')?.classList.toggle('hidden', !conMarco);

    imagenesCuerpo = bloques
        .filter((b) => b.tipo === 'IMAGEN_MARCO' && b.url)
        .map((b) => ({
            asset_ulid: b.asset_ulid || '',
            url: b.url,
            alineacion: b.alineacion || 'center',
            escala_pct: Number(b.escala_pct || 75),
            aplicar_marco: b.aplicar_marco !== false,
            alt: b.alt || 'Fotografía oficial',
            leyenda: b.leyenda || '',
        }));
    renderGaleriaCuerpo();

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
    mediaAssetActiva = null;
    imagenesCuerpo = [];
    slugEditadoManualmente = false;
    objetivosSeleccionados = [];
    if (qs('pubFormModeTitle')) qs('pubFormModeTitle').textContent = 'Nueva Publicación o Mensaje Institucional';
    ['pubTitulo', 'pubSlug', 'pubSubtitulo', 'pubResumen', 'pubParrafo', 'pubVinetasTexto', 'pubCalloutTitulo', 'pubCalloutTexto', 'pubCtaTexto', 'pubCtaUrl', 'pubImgLeyenda', 'pubCorreosManuales'].forEach((id) => {
        if (qs(id)) qs(id).value = '';
    });
    if (qs('pubSlugPreview')) qs('pubSlugPreview').textContent = '/noticias/...';
    if (qs('pubAplicarMarcoOficial')) qs('pubAplicarMarcoOficial').checked = true;
    qs('pubPortadaMarcoOverlay')?.classList.remove('hidden');
    aplicarPortadaPorDefecto();
    renderGaleriaCuerpo();
    qs('pubBoxVinetas')?.classList.add('hidden');
    qs('pubBoxCallout')?.classList.add('hidden');
    renderObjetivosChips();
    sincronizarReglasAudiencia();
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

function renderTablaCombos() {
    const tbody = qs('pubCombosTablaBody');
    if (!tbody) return;
    clearElement(tbody);

    const combos = state.catalogos?.combos || [];
    if (qs('badgeTotalCombosSpa')) qs('badgeTotalCombosSpa').textContent = `${combos.length} plantillas disponibles`;

    combos.forEach((c) => {
        const tr = document.createElement('tr');
        const tdNom = createEl('td', 'p-3');
        tdNom.appendChild(createEl('div', 'font-bold text-slate-900 dark:text-white', c.nombre || ''));
        tdNom.appendChild(createEl('div', 'font-mono text-[10.5px] text-teal-700 dark:text-teal-300', c.codigo_combo || ''));
        tr.appendChild(tdNom);

        tr.appendChild(createEl('td', 'p-3', c.tipo_publicacion_nombre || c.tipo_publicacion_cod || ''));
        tr.appendChild(createEl('td', 'p-3 text-center', c.estilo_miniatura_nombre || c.estilo_miniatura_cod || ''));

        const tdCol = createEl('td', 'p-3 text-center');
        const swatch = createEl('span', 'inline-block px-2 py-0.5 rounded text-[10px] font-mono font-bold text-white', c.color_acento_hex || '#0F766E');
        swatch.style.backgroundColor = c.color_acento_hex || '#0F766E';
        tdCol.appendChild(swatch);
        tr.appendChild(tdCol);

        const tdAcc = createEl('td', 'p-3 text-center');
        const btnEdit = createEl('button', 'pub-btn pub-btn-secondary', 'Editar');
        btnEdit.type = 'button';
        btnEdit.dataset.pubAction = 'edit-combo';
        btnEdit.dataset.comboId = c.id;
        tdAcc.appendChild(btnEdit);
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

async function subirImagenPublicacion() {
    const fileInput = qs('pubMediaFile');
    const file = fileInput?.files?.[0];
    if (!file) {
        setStatus('Selecciona primero un archivo de imagen (PNG, JPG o WEBP).', true);
        return;
    }

    const form = new FormData();
    form.append('archivo', file);
    if (publicacionActivaId) form.append('publicacion_id', publicacionActivaId);
    form.append('alt_text', (qs('pubImgLeyenda')?.value || qs('pubTitulo')?.value || 'Imagen institucional').trim());

    try {
        const res = await apiFetch(state.endpoints.media_upload, { method: 'POST', body: form });
        mediaAssetActiva = res.asset || null;
        if (qs('pubMediaUploadBadge')) {
            qs('pubMediaUploadBadge').textContent = `Imagen lista (${mediaAssetActiva?.ancho_px || ''}×${mediaAssetActiva?.alto_px || ''} px)`;
        }
        actualizarVistaPrevia();
        setStatus('Imagen oficial procesada e integrada en la publicación.');
    } catch (err) {
        setStatus(err.message, true);
    }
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
            schema_version: '1.2',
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

        setStatus('Borrador guardado correctamente.');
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

async function guardarCombo() {
    const payload = {
        id: qs('comboEditId')?.value || null,
        codigo_combo: qs('comboCodigoInput')?.value || '',
        tipo_publicacion_cod: qs('comboTipoSelect')?.value || 'COMUNICADO_ACADEMICO',
        nombre: qs('comboNombreInput')?.value || '',
        estilo_miniatura_cod: qs('comboEstiloMiniSelect')?.value || 'BLUR_TRANSLUCIDO',
        color_acento_hex: qs('comboColorInput')?.value || '#0F766E',
        activo: true,
    };

    try {
        await apiFetch(state.endpoints.combos_guardar, { method: 'POST', body: JSON.stringify(payload) });
        const comboRes = await apiFetch(state.endpoints.combos);
        if (comboRes.data) {
            state.catalogos = comboRes.data;
            renderSelectOptions('pubCombo', state.catalogos.combos, 'id', 'nombre', 'Auto-seleccionar combo oficial por tipo');
            renderTablaCombos();
        }
        resetComboForm();
        setStatus('Plantilla de publicación guardada correctamente.');
    } catch (err) {
        setStatus(err.message, true);
    }
}

function resetComboForm() {
    if (qs('comboEditId')) qs('comboEditId').value = '';
    if (qs('comboCodigoInput')) qs('comboCodigoInput').value = '';
    if (qs('comboNombreInput')) qs('comboNombreInput').value = '';
    if (qs('comboColorInput')) qs('comboColorInput').value = '#0F766E';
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
        } else if (action === 'upload-media') {
            subirImagenPublicacion();
        } else if (action === 'toggle-vinetas') {
            qs('pubBoxVinetas')?.classList.toggle('hidden');
        } else if (action === 'toggle-callout') {
            qs('pubBoxCallout')?.classList.toggle('hidden');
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
        } else if (action === 'edit-combo') {
            const cid = actionBtn.getAttribute('data-combo-id') || '';
            const c = (state.catalogos?.combos || []).find((x) => x.id === cid);
            if (c) {
                if (qs('comboEditId')) qs('comboEditId').value = c.id;
                if (qs('comboCodigoInput')) qs('comboCodigoInput').value = c.codigo_combo || '';
                if (qs('comboTipoSelect')) qs('comboTipoSelect').value = c.tipo_publicacion_cod || '';
                if (qs('comboNombreInput')) qs('comboNombreInput').value = c.nombre || '';
                if (qs('comboEstiloMiniSelect')) qs('comboEstiloMiniSelect').value = c.estilo_miniatura_cod || '';
                if (qs('comboColorInput')) qs('comboColorInput').value = c.color_acento_hex || '#0F766E';
            }
        } else if (action === 'reset-combo-form') {
            resetComboForm();
        } else if (action === 'save-combo') {
            guardarCombo();
        } else if (action === 'nueva-publicacion') {
            resetFormularioPublicacion();
            activarPestana('editor');
            qs('pubTitulo')?.focus();
        } else if (action === 'enviar-notificacion-directa') {
            enviarNotificacionDirecta();
        } else if (action === 'reset-portada-default') {
            aplicarPortadaPorDefecto();
        } else if (action === 'agregar-imagen-cuerpo') {
            subirYAgregarImagenCuerpo();
        }
    });

    document.addEventListener('click', (ev) => {
        const insertBtn = ev.target?.closest?.('[data-pub-insert]');
        if (!insertBtn) return;
        const snippet = insertBtn.getAttribute('data-pub-insert') || '';
        const area = qs('pubParrafo');
        if (!area || !snippet) return;
        const start = area.selectionStart ?? area.value.length;
        const end = area.selectionEnd ?? area.value.length;
        area.value = area.value.slice(0, start) + snippet + area.value.slice(end);
        area.focus();
        area.setSelectionRange(start + snippet.length, start + snippet.length);
        actualizarVistaPrevia();
    });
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
    if (qs('pubDirectaPlantel')) {
        renderSelectOptions('pubDirectaPlantel', state.catalogos?.planteles || [], 'clave_plantel', 'nombre', '— Opcional: seleccionar plantel EMS —');
    }
    if (!lista) return;
    lista.textContent = '';
    eventos.forEach((ev) => {
        const btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'w-full text-left p-3 rounded-xl border border-slate-200 dark:border-slate-700 hover:border-teal-600 transition space-y-1 cursor-pointer bg-white dark:bg-slate-900/40';
        const top = document.createElement('div');
        top.className = 'flex items-center justify-between gap-2';
        const title = document.createElement('span');
        title.className = 'font-black text-slate-800 dark:text-slate-100';
        title.textContent = ev.titulo || ev.codigo;
        const badge = document.createElement('span');
        badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full bg-teal-50 text-teal-800 dark:bg-teal-900/40 dark:text-teal-200';
        badge.textContent = ev.destinatario_defecto || 'Usuario';
        top.appendChild(title);
        top.appendChild(badge);
        const desc = document.createElement('p');
        desc.className = 'text-[11px] text-slate-500 dark:text-slate-400';
        desc.textContent = ev.descripcion || '';
        btn.appendChild(top);
        btn.appendChild(desc);
        btn.addEventListener('click', () => {
            if (qs('pubDirectaEvento')) qs('pubDirectaEvento').value = ev.codigo;
            aplicarPlantillaEventoDirecto(ev.codigo);
        });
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

async function enviarNotificacionDirecta() {
    const codigo = (qs('pubDirectaEvento')?.value || '').trim();
    const correo = (qs('pubDirectaCorreo')?.value || '').trim();
    const curp = (qs('pubDirectaCurp')?.value || '').trim().toUpperCase();
    const plantel = (qs('pubDirectaPlantel')?.value || '').trim();
    const asunto = (qs('pubDirectaAsunto')?.value || '').trim();
    const cuerpo = (qs('pubDirectaCuerpo')?.value || '').trim();

    if (!codigo || (!correo && !curp && !plantel)) {
        setStatus('Selecciona un evento e indica un correo, una CURP o un plantel destinatario.', true);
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
                correo_destino: correo || null,
                curp_destinatario: curp || null,
                clave_plantel: plantel || null,
                asunto_personalizado: asunto || null,
                cuerpo_personalizado: cuerpo || null,
            }),
        });
        const data = await res.json().catch(() => ({}));
        if (!res.ok || !data.success) {
            setStatus(data.message || 'No fue posible encolar la notificación directa.', true);
            return;
        }
        setStatus(data.message || 'Notificación directa encolada correctamente.', false);
        if (data.outbox && Array.isArray(state.outbox)) {
            state.outbox.unshift(data.outbox);
            renderTablaOutbox();
        }
    } finally {
        if (btn) btn.disabled = false;
    }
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

    ['pubAudiencia', 'pubTipo', 'pubCombo', 'pubMostrarLanding', 'pubEnviarCorreo', 'pubTitulo', 'pubSlug', 'pubSubtitulo', 'pubResumen', 'pubParrafo', 'pubVinetasTexto', 'pubCalloutVariante', 'pubCalloutTitulo', 'pubCalloutTexto', 'pubCtaTexto', 'pubCtaUrl', 'pubImgEscala', 'pubImgLeyenda', 'pubAplicarMarcoOficial'].forEach((id) => {
        const el = qs(id);
        if (!el) return;
        el.addEventListener('input', actualizarVistaPrevia);
        el.addEventListener('change', sincronizarReglasAudiencia);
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
}

function aplicarPortadaPorDefecto() {
    const defUrl = state.portada_default_url || '/images/logos/logo-reto-iguana.png';
    if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = '';
    if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = defUrl;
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
            if (qs('pubPortadaUrl')) qs('pubPortadaUrl').value = url;
            if (qs('pubPortadaPreview')) qs('pubPortadaPreview').src = url;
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
        setStatus('Selecciona una fotografía o imagen para agregarla al cuerpo.', true);
        return;
    }
    const form = new FormData();
    form.append('archivo', file);
    form.append('alt_text', (qs('pubTitulo')?.value || 'Fotografía de publicación').trim());
    try {
        const res = await apiFetch(state.endpoints.media_upload, { method: 'POST', body: form });
        const asset = res?.asset;
        if (asset?.url_web) {
            imagenesCuerpo.push({
                asset_ulid: asset.id || '',
                url: asset.url_web,
                alineacion: 'center',
                escala_pct: 75,
                aplicar_marco: Boolean(qs('pubAplicarMarcoOficial')?.checked ?? true),
                alt: asset.alt_text || 'Fotografía oficial',
                leyenda: '',
            });
            if (inp) inp.value = '';
            renderGaleriaCuerpo();
            actualizarVistaPrevia();
            setStatus('Imagen agregada al cuerpo con marco oficial. Puedes ajustar su alineación y tamaño.', false);
        }
    } catch (err) {
        setStatus(err.message || 'No se pudo subir la imagen al cuerpo.', true);
    }
}

function renderGaleriaCuerpo() {
    const box = qs('pubGaleriaLista');
    const badge = qs('pubMediaUploadBadge');
    if (badge) badge.textContent = `${imagenesCuerpo.length} imagen(es) en cuerpo`;
    if (!box) return;
    clearElement(box);

    imagenesCuerpo.forEach((item, idx) => {
        const row = createEl('div', 'p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/40 grid grid-cols-1 sm:grid-cols-12 gap-2 items-center text-[11px]');
        const thumbWrap = createEl('div', 'sm:col-span-2 relative aspect-video rounded-lg overflow-hidden border border-slate-200 bg-slate-50');
        const img = document.createElement('img');
        img.src = item.url;
        img.alt = item.alt || 'Imagen';
        img.className = 'w-full h-full object-cover';
        thumbWrap.appendChild(img);
        if (item.aplicar_marco !== false) {
            const ov = document.createElement('img');
            ov.src = state.marco_oficial_url || '/images/marcos/marco_oficial_publicacion.svg';
            ov.alt = 'Marco';
            ov.className = 'absolute inset-0 w-full h-full object-fill pointer-events-none';
            thumbWrap.appendChild(ov);
        }
        row.appendChild(thumbWrap);

        const selAlign = document.createElement('select');
        selAlign.className = 'sm:col-span-2 ri-select text-[11px]';
        [['left', 'Izquierda'], ['center', 'Centro'], ['right', 'Derecha'], ['full', 'Ancho 100%']].forEach(([v, l]) => {
            const o = document.createElement('option');
            o.value = v; o.textContent = l;
            if (item.alineacion === v) o.selected = true;
            selAlign.appendChild(o);
        });
        selAlign.addEventListener('change', (e) => { item.alineacion = e.target.value; actualizarVistaPrevia(); });
        row.appendChild(selAlign);

        const selScale = document.createElement('select');
        selScale.className = 'sm:col-span-2 ri-select text-[11px]';
        [35, 50, 75, 100].forEach((pct) => {
            const o = document.createElement('option');
            o.value = String(pct); o.textContent = `${pct}%`;
            if (Number(item.escala_pct) === pct) o.selected = true;
            selScale.appendChild(o);
        });
        selScale.addEventListener('change', (e) => { item.escala_pct = Number(e.target.value); actualizarVistaPrevia(); });
        row.appendChild(selScale);

        const inpCap = document.createElement('input');
        inpCap.type = 'text';
        inpCap.className = 'sm:col-span-4 ri-input text-[11px]';
        inpCap.placeholder = 'Pie de foto (opcional)';
        inpCap.value = item.leyenda || '';
        inpCap.addEventListener('input', (e) => { item.leyenda = e.target.value; actualizarVistaPrevia(); });
        row.appendChild(inpCap);

        const acc = createEl('div', 'sm:col-span-2 flex items-center justify-end gap-1');
        const btnDel = createEl('button', 'inline-flex items-center justify-center w-8 h-8 rounded-lg border border-red-200 dark:border-red-800 text-red-600 hover:bg-red-50 cursor-pointer');
        btnDel.type = 'button';
        btnDel.title = 'Quitar imagen del cuerpo';
        btnDel.setAttribute('aria-label', 'Quitar imagen del cuerpo');
        btnDel.appendChild(crearHeroiconAccion('x-circle'));
        btnDel.addEventListener('click', () => {
            imagenesCuerpo.splice(idx, 1);
            renderGaleriaCuerpo();
            actualizarVistaPrevia();
        });
        acc.appendChild(btnDel);
        row.appendChild(acc);

        box.appendChild(row);
    });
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
    mediaAssetActiva = null;

    const cat = state.catalogos || {};
    renderSelectOptions('pubTipo', cat.tipos_publicacion, 'codigo', 'nombre');
    renderSelectOptions('pubCombo', cat.combos, 'id', 'nombre', 'Seleccionar automáticamente según categoría');
    renderSelectOptions('pubAudiencia', cat.audiencias, 'codigo', 'nombre');
    renderSelectOptions('pubObjetivoTipo', cat.tipos_objetivo, 'codigo', 'nombre');
    renderSelectOptions('pubConvocatoria', cat.convocatorias, 'codigo_convocatoria', 'nombre', 'Convocatoria vigente');
    renderSelectOptions('comboTipoSelect', cat.tipos_publicacion, 'codigo', 'nombre');
    renderSelectOptions('comboEstiloMiniSelect', cat.estilos_miniatura, 'codigo', 'nombre');

    bindGlobalPubEventsOnce();
    bindInstancePubEvents();
    syncObjetivoCatalogoSelect();
    renderTablaPublicaciones();
    renderTablaCombos();
    renderTablaOutbox();
    renderEventosDirectos();
    sincronizarReglasAudiencia();
}

document.addEventListener('DOMContentLoaded', inicializarPublicacionesV34);
window.addEventListener('ri:modulo-cargado', (ev) => {
    if (!ev?.detail?.modulo || ['publicaciones', 'editor-publicaciones', 'plantillas-publicaciones'].includes(ev.detail.modulo)) {
        inicializarPublicacionesV34();
    }
});
window.RetoIguana = Object.assign(window.RetoIguana || {}, { PublicacionesV34: { init: inicializarPublicacionesV34 } });
