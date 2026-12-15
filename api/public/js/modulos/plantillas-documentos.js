/**
 * Módulo de Gestión y Estudio Visual de Documentos Oficiales
 * Reto Iguana ITNN — CSP strict modular ES6 controller (cero innerHTML con datos de usuario).
 * Soporta editor visual tipo procesador de documentos en hoja Carta (arrastrar, redimensionar,
 * tipografía, formatos, campos dinámicos, imágenes y capas Z), composición por bloques 5FN
 * y exportación fiel en vista previa, impresión y PDF protegido.
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    let gridInstance = null;
    let bloquesEstado = [];
    let disenoDocumentoEstado = null;
    let capaSeleccionadaId = null;
    let zoomActual = 0.6;
    let imagenesPreview = {
        encabezado: '',
        fondo: '',
        pie: ''
    };
    let codigoActualEditor = '';
    let dragInfo = null;

    const BLOQUES_FALLBACK = [
        { codigo_bloque: 'ENCABEZADO_LOGOS',    nombre_bloque: 'Logotipos Institucionales',      orden: 1,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 0, etiqueta_personalizada: '' },
        { codigo_bloque: 'INSTITUCION_SEDE',    nombre_bloque: 'Nombre de Institución y Sede',   orden: 2,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 2, etiqueta_personalizada: '' },
        { codigo_bloque: 'ENCABEZADO_TEXTO',    nombre_bloque: 'Leyenda Introductoria',          orden: 3,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 4, etiqueta_personalizada: '' },
        { codigo_bloque: 'TITULO_DOCUMENTO',    nombre_bloque: 'Título y Tipo de Documento',     orden: 4,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 2, etiqueta_personalizada: '' },
        { codigo_bloque: 'DESTINATARIO',        nombre_bloque: 'Nombre del Destinatario y CURP', orden: 5,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 3, etiqueta_personalizada: '' },
        { codigo_bloque: 'MOTIVO_MERITO',       nombre_bloque: 'Texto de Motivo y Mérito',       orden: 6,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 3, etiqueta_personalizada: '' },
        { codigo_bloque: 'PLANTEL_ADSCRIPCION', nombre_bloque: 'Plantel EMS y Subsistema',       orden: 7,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 3, etiqueta_personalizada: '' },
        { codigo_bloque: 'TEXTO_LEGAL',         nombre_bloque: 'Fundamento Legal y Fecha',       orden: 8,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 3, etiqueta_personalizada: '' },
        { codigo_bloque: 'FIRMAS_Y_QR',         nombre_bloque: 'Firmas Autógrafas y Código QR',  orden: 9,  visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 5, etiqueta_personalizada: '' },
        { codigo_bloque: 'PIE_VALIDACION',      nombre_bloque: 'Libro Maestro y Pie Oficial',    orden: 10, visible: 1, codigo_alineacion: 'CENTER', escala_fuente: 100, margen_superior_mm: 4, etiqueta_personalizada: '' }
    ];

    function getBaseUrl() {
        if (window.BASE_URL) return window.BASE_URL.replace(/\/+$/, '');
        if (window.RetoIguana?.DashboardShell?.baseUrl) return window.RetoIguana.DashboardShell.baseUrl.replace(/\/+$/, '');
        const metaBase = document.querySelector('meta[name="base-url"]')?.getAttribute('content');
        if (metaBase) return metaBase.replace(/\/+$/, '');
        const match = window.location.pathname.match(/^(.*?\/public)/);
        if (match) return window.location.origin + match[1];
        return '';
    }

    function obtenerDatosDirectorVigente() {
        const root = document.getElementById('moduloPlantillasOficiales');
        return {
            nombre: root?.dataset.directorNombre || 'Dirección General ITNN',
            cargo: root?.dataset.directorCargo || 'Director del Instituto Tecnológico del Norte de Nayarit',
            firma: root?.dataset.directorFirma || `${getBaseUrl()}/images/firmas/firma_director_itnn.png`
        };
    }

    function obtenerBloquesBase() {
        const root = document.getElementById('moduloPlantillasOficiales');
        if (root?.dataset.bloquesDefault) {
            try {
                const parsed = JSON.parse(root.dataset.bloquesDefault);
                if (Array.isArray(parsed) && parsed.length) {
                    return parsed.map((b, i) => ({ ...b, orden: Number(b.orden || i + 1) }));
                }
            } catch (_e) {
                // fallback
            }
        }
        return BLOQUES_FALLBACK.map((b) => ({ ...b }));
    }

    function generarDisenoDesdeFormulario() {
        const val = (id, def = '') => (document.getElementById(id)?.value ?? def).trim() || def;
        const orientacion = val('pl_orientacion', 'HORIZONTAL').toUpperCase() === 'VERTICAL' ? 'VERTICAL' : 'HORIZONTAL';
        const colPrim = val('pl_color_texto_principal', '#0d1b33');
        const colAcc = val('pl_color_texto_acento', '#bc955c');
        const titulo = val('pl_nombre_plantilla', 'RECONOCIMIENTO OFICIAL');
        const intro = val('pl_texto_introductorio', 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE');
        const motivo = val('pl_texto_motivo', 'Por su sobresaliente participación académica en {{CONVOCATORIA}}.');
        const legal = val('pl_texto_legal_acreditacion', 'Ruiz, Nayarit, a {{FECHA_EMISION}} · Folio {{FOLIO}}');
        const firm2 = val('pl_nombre_firmante_2', '');
        const cargo2 = val('pl_cargo_firmante_2', 'Comité Evaluador');
        const incluyeQr = document.getElementById('pl_incluye_qr')?.checked !== false;
        const usarDirVig = document.getElementById('pl_usar_director_vigente')?.checked !== false ? 1 : 0;

        const capas = [
            { id: 'logo_encabezado', tipo: 'imagen', x_pct: 6, y_pct: 5, w_pct: 36, h_pct: 8, z_index: 2, fuente: 'DejaVu Sans', tamano_pt: 10, color: colPrim, negrita: false, cursiva: false, subrayado: false, alineacion: 'left', texto: '', ruta_imagen: 'img/header_logos.png' },
            { id: 'logo_itnn', tipo: 'imagen', x_pct: 72, y_pct: 5, w_pct: 10, h_pct: 8, z_index: 3, fuente: 'DejaVu Sans', tamano_pt: 10, color: colPrim, negrita: false, cursiva: false, subrayado: false, alineacion: 'right', texto: '', ruta_imagen: 'images/logos/logo_itnn.png' },
            { id: 'logo_evento', tipo: 'imagen', x_pct: 84, y_pct: 5, w_pct: 10, h_pct: 8, z_index: 4, fuente: 'DejaVu Sans', tamano_pt: 10, color: colPrim, negrita: false, cursiva: false, subrayado: false, alineacion: 'right', texto: '', ruta_imagen: 'images/logos/logo-reto-iguana.png' },
            { id: 'txt_institucion', tipo: 'texto', x_pct: 8, y_pct: 15, w_pct: 84, h_pct: 6, z_index: 5, fuente: 'DejaVu Sans', tamano_pt: 11, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center', texto: 'TECNOLÓGICO NACIONAL DE MÉXICO · INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT', ruta_imagen: '' },
            { id: 'txt_intro', tipo: 'texto', x_pct: 10, y_pct: 22, w_pct: 80, h_pct: 6, z_index: 6, fuente: 'DejaVu Sans', tamano_pt: 10, color: colAcc, negrita: true, cursiva: false, subrayado: false, alineacion: 'center', texto: intro, ruta_imagen: '' },
            { id: 'txt_titulo', tipo: 'texto', x_pct: 8, y_pct: 29, w_pct: 84, h_pct: 9, z_index: 7, fuente: 'DejaVu Sans', tamano_pt: 22, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center', texto: titulo, ruta_imagen: '' },
            { id: 'txt_destinatario', tipo: 'texto', x_pct: 10, y_pct: 40, w_pct: 80, h_pct: 10, z_index: 8, fuente: 'Times-Roman', tamano_pt: 19, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center', texto: '{{NOMBRE_ALUMNO}} · {{CURP}} · {{PLANTEL}}', ruta_imagen: '' },
            { id: 'linea_dest', tipo: 'linea', x_pct: 24, y_pct: 50, w_pct: 52, h_pct: 1, z_index: 9, fuente: 'DejaVu Sans', tamano_pt: 10, color: colAcc, negrita: false, cursiva: false, subrayado: false, alineacion: 'center', texto: '', ruta_imagen: '' },
            { id: 'txt_motivo', tipo: 'texto', x_pct: 10, y_pct: 52, w_pct: 80, h_pct: 12, z_index: 10, fuente: 'DejaVu Sans', tamano_pt: 11, color: '#334155', negrita: false, cursiva: false, subrayado: false, alineacion: 'center', texto: motivo, ruta_imagen: '' },
            { id: 'txt_legal', tipo: 'texto', x_pct: 10, y_pct: 65, w_pct: 80, h_pct: 6, z_index: 11, fuente: 'DejaVu Sans', tamano_pt: 9, color: '#475569', negrita: false, cursiva: true, subrayado: false, alineacion: 'center', texto: legal, ruta_imagen: '' }
        ];

        if (incluyeQr) {
            capas.push({ id: 'qr_validacion', tipo: 'qr', x_pct: 8, y_pct: 73, w_pct: 13, h_pct: 15, z_index: 12, fuente: 'DejaVu Sans', tamano_pt: 8, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center', texto: 'Validación QR', ruta_imagen: '' });
        }

        capas.push({
            id: 'firma_dir', tipo: 'firma_director', x_pct: firm2 ? 25 : 31, y_pct: 72, w_pct: firm2 ? 32 : 38, h_pct: 16, z_index: 13,
            fuente: 'DejaVu Sans', tamano_pt: 9, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center',
            texto: '{{DIRECTOR_NOMBRE}} — {{DIRECTOR_CARGO}}', ruta_imagen: ''
        });

        if (firm2) {
            capas.push({
                id: 'firma_sec', tipo: 'firma_2', x_pct: 60, y_pct: 72, w_pct: 30, h_pct: 16, z_index: 14,
                fuente: 'DejaVu Sans', tamano_pt: 9, color: colPrim, negrita: true, cursiva: false, subrayado: false, alineacion: 'center',
                texto: `${firm2} — ${cargo2}`, ruta_imagen: ''
            });
        }

        capas.push({ id: 'pie_institucional', tipo: 'imagen', x_pct: 8, y_pct: 90, w_pct: 84, h_pct: 6, z_index: 15, fuente: 'DejaVu Sans', tamano_pt: 8, color: '#64748b', negrita: false, cursiva: false, subrayado: false, alineacion: 'center', texto: '', ruta_imagen: 'img/pie_documentos_tecnm.png' });

        return {
            version: 1,
            orientacion,
            ancho_px: orientacion === 'HORIZONTAL' ? 1056 : 816,
            alto_px: orientacion === 'HORIZONTAL' ? 816 : 1056,
            fondo_ruta: 'img/background_frame.jpg',
            color_principal: colPrim,
            color_acento: colAcc,
            usar_director_vigente: usarDirVig,
            capas
        };
    }

    function resolverRutaPublica(ruta) {
        if (!ruta) return '';
        if (ruta.startsWith('data:') || ruta.startsWith('http://') || ruta.startsWith('https://')) return ruta;
        return `${getBaseUrl()}/${String(ruta).replace(/^\/+/, '')}`;
    }

    function abrirModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.remove('hidden');
            document.body.style.overflow = 'hidden';
        }
    }

    function cerrarModal(id) {
        const modal = document.getElementById(id);
        if (modal) {
            modal.classList.add('hidden');
            document.body.style.overflow = '';
        }
    }

    function cambiarSubTabEditor(tab) {
        const paneles = {
            textos: 'plEditorTabTextos',
            acomodo: 'plEditorTabAcomodo',
            estilo: 'plEditorTabEstilo'
        };
        Object.entries(paneles).forEach(([k, id]) => {
            document.getElementById(id)?.classList.toggle('hidden', k !== tab);
        });
        document.querySelectorAll('.pl-editor-tab-btn').forEach((btn) => {
            const act = btn.dataset.plEditorTab === tab;
            btn.setAttribute('aria-selected', act ? 'true' : 'false');
            btn.className = 'pl-editor-tab-btn bs-tab text-xs whitespace-nowrap ' + (act ? 'bs-tab-active' : 'bs-tab-inactive');
        });
    }

    function moverBloque(idx, delta) {
        const dest = idx + delta;
        if (dest < 0 || dest >= bloquesEstado.length) return;
        const temp = bloquesEstado[idx];
        bloquesEstado[idx] = bloquesEstado[dest];
        bloquesEstado[dest] = temp;
        bloquesEstado.forEach((b, i) => { b.orden = i + 1; });
        renderizarListaBloquesEditor();
        renderizarCanvasDocumento();
    }

    function renderizarListaBloquesEditor() {
        const box = document.getElementById('listaBloquesEditorPlantilla');
        if (!box) return;
        box.textContent = '';

        bloquesEstado.sort((a, b) => Number(a.orden || 0) - Number(b.orden || 0));

        bloquesEstado.forEach((b, idx) => {
            const card = document.createElement('div');
            card.className = 'p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 space-y-2';

            const top = document.createElement('div');
            top.className = 'flex items-center justify-between gap-2';

            const lbl = document.createElement('label');
            lbl.className = 'flex items-center gap-2 font-bold text-slate-800 dark:text-slate-100 cursor-pointer min-w-0';
            const chk = document.createElement('input');
            chk.type = 'checkbox';
            chk.checked = Number(b.visible) !== 0;
            chk.className = 'rounded border-slate-300 text-teal-600';
            chk.addEventListener('change', () => {
                b.visible = chk.checked ? 1 : 0;
                renderizarCanvasDocumento();
            });
            const spanTit = document.createElement('span');
            spanTit.className = 'truncate text-[11px]';
            spanTit.textContent = `${idx + 1}. ${b.nombre_bloque || b.codigo_bloque}`;
            lbl.append(chk, spanTit);

            const btns = document.createElement('div');
            btns.className = 'flex items-center gap-1 shrink-0';

            const btnUp = document.createElement('button');
            btnUp.type = 'button';
            btnUp.disabled = idx === 0;
            btnUp.className = 'px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-600 text-[10px] font-bold hover:bg-white disabled:opacity-40 cursor-pointer';
            btnUp.textContent = '↑';
            btnUp.title = 'Subir elemento';
            btnUp.addEventListener('click', () => moverBloque(idx, -1));

            const btnDown = document.createElement('button');
            btnDown.type = 'button';
            btnDown.disabled = idx === bloquesEstado.length - 1;
            btnDown.className = 'px-1.5 py-0.5 rounded border border-slate-300 dark:border-slate-600 text-[10px] font-bold hover:bg-white disabled:opacity-40 cursor-pointer';
            btnDown.textContent = '↓';
            btnDown.title = 'Bajar elemento';
            btnDown.addEventListener('click', () => moverBloque(idx, 1));

            btns.append(btnUp, btnDown);
            top.append(lbl, btns);

            const ctrls = document.createElement('div');
            ctrls.className = 'grid grid-cols-12 gap-1.5 items-center';

            const alinWrap = document.createElement('div');
            alinWrap.className = 'col-span-5 flex rounded-lg overflow-hidden border border-slate-300 dark:border-slate-600';
            [['LEFT', 'Izq'], ['CENTER', 'Cen'], ['RIGHT', 'Der']].forEach(([cod, txt]) => {
                const ba = document.createElement('button');
                ba.type = 'button';
                const activo = String(b.codigo_alineacion || 'CENTER').toUpperCase() === cod;
                ba.className = 'flex-1 py-0.5 text-[10px] font-bold cursor-pointer ' + (activo ? 'bg-teal-600 text-white' : 'bg-white dark:bg-slate-900 text-slate-600 dark:text-slate-300');
                ba.textContent = txt;
                ba.addEventListener('click', () => {
                    b.codigo_alineacion = cod;
                    renderizarListaBloquesEditor();
                    renderizarCanvasDocumento();
                });
                alinWrap.appendChild(ba);
            });

            const escWrap = document.createElement('div');
            escWrap.className = 'col-span-3 flex items-center gap-1';
            const inpEsc = document.createElement('input');
            inpEsc.type = 'number';
            inpEsc.min = '70';
            inpEsc.max = '160';
            inpEsc.step = '5';
            inpEsc.value = String(b.escala_fuente || 100);
            inpEsc.title = 'Escala tipográfica (%)';
            inpEsc.className = 'ri-input w-full text-[10px] py-0.5 px-1.5 font-mono text-center';
            inpEsc.addEventListener('input', () => {
                b.escala_fuente = Math.max(70, Math.min(160, Number(inpEsc.value || 100)));
                renderizarCanvasDocumento();
            });
            escWrap.appendChild(inpEsc);

            const etqWrap = document.createElement('div');
            etqWrap.className = 'col-span-4';
            const inpEtq = document.createElement('input');
            inpEtq.type = 'text';
            inpEtq.maxLength = 255;
            inpEtq.value = b.etiqueta_personalizada || '';
            inpEtq.placeholder = 'Texto propio (opc.)';
            inpEtq.className = 'ri-input w-full text-[10px] py-0.5 px-1.5';
            inpEtq.addEventListener('input', () => {
                b.etiqueta_personalizada = inpEtq.value;
                renderizarCanvasDocumento();
            });
            etqWrap.appendChild(inpEtq);

            ctrls.append(alinWrap, escWrap, etqWrap);
            card.append(top, ctrls);
            box.appendChild(card);
        });
    }

    function obtenerCapaSeleccionada() {
        if (!disenoDocumentoEstado || !Array.isArray(disenoDocumentoEstado.capas)) return null;
        return disenoDocumentoEstado.capas.find((c) => c.id === capaSeleccionadaId) || null;
    }

    function sincronizarBarraHerramientasConCapa() {
        const capa = obtenerCapaSeleccionada();
        const barraTxt = document.getElementById('plBarraTextoCapa');
        const inpTxt = document.getElementById('tbInputTextoCapa');
        const coords = document.getElementById('tbCoordsCapa');

        if (!capa) {
            barraTxt?.classList.add('hidden');
            return;
        }

        const setV = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
        setV('tbFuente', capa.fuente || 'DejaVu Sans');
        setV('tbTamanoPt', String(Math.round(Number(capa.tamano_pt || 12))));
        if (/^#[0-9a-fA-F]{6}$/.test(String(capa.color || ''))) {
            setV('tbColorTexto', capa.color);
        }

        document.getElementById('tbBtnNegrita')?.classList.toggle('bg-teal-600', !!capa.negrita);
        document.getElementById('tbBtnNegrita')?.classList.toggle('text-white', !!capa.negrita);
        document.getElementById('tbBtnCursiva')?.classList.toggle('bg-teal-600', !!capa.cursiva);
        document.getElementById('tbBtnCursiva')?.classList.toggle('text-white', !!capa.cursiva);
        document.getElementById('tbBtnSubrayado')?.classList.toggle('bg-teal-600', !!capa.subrayado);
        document.getElementById('tbBtnSubrayado')?.classList.toggle('text-white', !!capa.subrayado);

        document.querySelectorAll('.tb-align-btn').forEach((btn) => {
            const act = btn.dataset.tbAlign === (capa.alineacion || 'center');
            btn.classList.toggle('bg-teal-600', act);
            btn.classList.toggle('text-white', act);
        });

        if (barraTxt) {
            const esTextoEditable = ['texto', 'firma_director', 'firma_2', 'qr'].includes(capa.tipo);
            barraTxt.classList.toggle('hidden', !esTextoEditable);
        }
        if (inpTxt) {
            inpTxt.value = String(capa.texto || '').replace(/<br\s*\/?>/gi, '\n').replace(/<[^>]+>/g, '');
        }
        if (coords) {
            coords.textContent = `X:${Number(capa.x_pct).toFixed(1)}% Y:${Number(capa.y_pct).toFixed(1)}% · ${Number(capa.w_pct).toFixed(1)}%×${Number(capa.h_pct).toFixed(1)}% · Z:${capa.z_index}`;
        }
    }

    function sustituirPlaceholdersPreview(texto) {
        const usarDirVig = document.getElementById('pl_usar_director_vigente')?.checked !== false;
        const dirVig = obtenerDatosDirectorVigente();
        const dirNom = usarDirVig ? dirVig.nombre : ((document.getElementById('pl_nombre_firmante_1')?.value || '').trim() || dirVig.nombre);
        const dirCargo = usarDirVig ? dirVig.cargo : ((document.getElementById('pl_cargo_firmante_1')?.value || '').trim() || dirVig.cargo);
        const convCod = (document.getElementById('pl_codigo_convocatoria')?.value || 'CONV2027').trim();

        const mapa = {
            '{{NOMBRE_ALUMNO}}': 'C. ESTUDIANTE DE MUESTRA',
            '{{CURP}}': 'ALUM080510HNTABC01',
            '{{PLANTEL}}': 'CBTIS NO. 100 - FRANCISCO I. MADERO',
            '{{SUBSISTEMA}}': 'DGETI',
            '{{EJE_TEMATICO}}': 'Matemáticas y Pensamiento Analítico',
            '{{CONVOCATORIA}}': `Olimpiada Reto Iguana (${convCod})`,
            '{{FOLIO}}': 'ITNN-MUESTRA-001',
            '{{FECHA_EMISION}}': new Date().toLocaleDateString('es-MX'),
            '{{DIRECTOR_NOMBRE}}': dirNom,
            '{{DIRECTOR_CARGO}}': dirCargo
        };

        let out = String(texto || '');
        Object.entries(mapa).forEach(([k, v]) => {
            out = out.split(k).join(v);
        });
        return out;
    }

    /**
     * Renderiza texto enriquecido con saltos <br> y estilos inline permitidos sin usar innerHTML directo.
     */
    function renderizarTextoSeguroEnContenedor(contenedor, rawHtml) {
        contenedor.textContent = '';
        const textoConPlaceholders = sustituirPlaceholdersPreview(rawHtml);
        const limpioSinTags = textoConPlaceholders
            .replace(/<br\s*\/?>/gi, '\n')
            .replace(/<\/(p|div|li)>/gi, '\n')
            .replace(/<[^>]+>/g, '');

        const lineas = limpioSinTags.split('\n');
        lineas.forEach((linea, idx) => {
            if (idx > 0) contenedor.appendChild(document.createElement('br'));
            contenedor.appendChild(document.createTextNode(linea));
        });
    }

    function mapearFuenteCss(fuente) {
        switch (fuente) {
            case 'Times-Roman':
            case 'DejaVu Serif':
                return "'Times New Roman', Georgia, serif";
            case 'Courier':
            case 'DejaVu Sans Mono':
                return "'Courier New', monospace";
            default:
                return 'Helvetica, Arial, sans-serif';
        }
    }

    function renderizarCanvasDocumento() {
        const canvas = document.getElementById('wysiwygPreviewCanvas');
        const wrap = document.getElementById('plCanvasEscalaWrap');
        if (!canvas) return;
        canvas.textContent = '';

        if (!disenoDocumentoEstado) {
            disenoDocumentoEstado = generarDisenoDesdeFormulario();
        }

        const oriForm = (document.getElementById('pl_orientacion')?.value || disenoDocumentoEstado.orientacion || 'HORIZONTAL').toUpperCase();
        const esHoriz = oriForm === 'HORIZONTAL';
        disenoDocumentoEstado.orientacion = esHoriz ? 'HORIZONTAL' : 'VERTICAL';
        disenoDocumentoEstado.ancho_px = esHoriz ? 1056 : 816;
        disenoDocumentoEstado.alto_px = esHoriz ? 816 : 1056;
        disenoDocumentoEstado.color_principal = (document.getElementById('pl_color_texto_principal')?.value || disenoDocumentoEstado.color_principal || '#0d1b33').trim();
        disenoDocumentoEstado.color_acento = (document.getElementById('pl_color_texto_acento')?.value || disenoDocumentoEstado.color_acento || '#bc955c').trim();
        disenoDocumentoEstado.usar_director_vigente = document.getElementById('pl_usar_director_vigente')?.checked !== false ? 1 : 0;

        const badgeOri = document.getElementById('badgeOrientacionCanvas');
        if (badgeOri) badgeOri.textContent = `Carta · ${disenoDocumentoEstado.orientacion}`;

        const anchoBase = disenoDocumentoEstado.ancho_px;
        const altoBase = disenoDocumentoEstado.alto_px;

        if (wrap) {
            wrap.style.width = `${Math.round(anchoBase * zoomActual)}px`;
            wrap.style.height = `${Math.round(altoBase * zoomActual)}px`;
        }

        canvas.style.width = `${anchoBase}px`;
        canvas.style.height = `${altoBase}px`;
        canvas.style.transformOrigin = 'top left';
        canvas.style.transform = `scale(${zoomActual})`;
        canvas.style.border = `8px double ${disenoDocumentoEstado.color_acento}`;

        // Fondo del documento
        const fondoUrl = imagenesPreview.fondo || (disenoDocumentoEstado.fondo_ruta ? resolverRutaPublica(disenoDocumentoEstado.fondo_ruta) : '');
        if (fondoUrl) {
            const imgBg = document.createElement('img');
            imgBg.src = fondoUrl;
            imgBg.alt = '';
            imgBg.className = 'absolute inset-0 w-full h-full object-cover opacity-20 pointer-events-none';
            imgBg.style.zIndex = '0';
            canvas.appendChild(imgBg);
        }

        const dirVig = obtenerDatosDirectorVigente();
        const usarDirVig = disenoDocumentoEstado.usar_director_vigente === 1;
        const capasOrdenadas = disenoDocumentoEstado.capas.slice().sort((a, b) => Number(a.z_index || 1) - Number(b.z_index || 1));

        capasOrdenadas.forEach((capa) => {
            const box = document.createElement('div');
            const seleccionada = capa.id === capaSeleccionadaId;
            box.dataset.capaId = capa.id;
            box.style.position = 'absolute';
            box.style.left = `${Number(capa.x_pct)}%`;
            box.style.top = `${Number(capa.y_pct)}%`;
            box.style.width = `${Number(capa.w_pct)}%`;
            box.style.height = `${Number(capa.h_pct)}%`;
            box.style.zIndex = String(capa.z_index || 1);
            box.style.cursor = 'move';
            box.style.boxSizing = 'border-box';
            box.style.outline = seleccionada ? '2px dashed #0f766e' : '1px dashed transparent';
            box.style.backgroundColor = seleccionada ? 'rgba(15, 118, 110, 0.05)' : 'transparent';

            if (capa.tipo === 'linea') {
                const ln = document.createElement('div');
                ln.style.width = '100%';
                ln.style.height = '2px';
                ln.style.backgroundColor = capa.color || disenoDocumentoEstado.color_acento;
                ln.style.marginTop = '3px';
                box.appendChild(ln);
            } else if (capa.tipo === 'imagen') {
                const img = document.createElement('img');
                img.src = resolverRutaPublica(capa.ruta_imagen);
                img.alt = 'Elemento gráfico';
                img.className = 'w-full h-full object-contain pointer-events-none';
                box.appendChild(img);
            } else if (capa.tipo === 'qr') {
                const qrWrap = document.createElement('div');
                qrWrap.className = 'w-full h-full flex flex-col items-center justify-center border border-slate-300 bg-slate-50 rounded p-1 pointer-events-none';
                const qrTit = document.createElement('span');
                qrTit.className = 'text-[10px] font-black text-teal-800';
                qrTit.textContent = 'QR OFICIAL';
                const qrSub = document.createElement('span');
                qrSub.className = 'text-[8px] text-slate-500';
                qrSub.textContent = sustituirPlaceholdersPreview(capa.texto || 'Validación');
                qrWrap.append(qrTit, qrSub);
                box.appendChild(qrWrap);
            } else if (capa.tipo === 'firma_director' || capa.tipo === 'firma_2') {
                const fWrap = document.createElement('div');
                fWrap.className = 'w-full h-full flex flex-col items-center justify-end text-center pointer-events-none px-1';
                if (capa.tipo === 'firma_director') {
                    const fImg = document.createElement('img');
                    fImg.src = dirVig.firma;
                    fImg.alt = 'Firma Director';
                    fImg.className = 'max-h-12 max-w-[160px] object-contain mb-0.5';
                    fWrap.appendChild(fImg);
                }
                const fLine = document.createElement('div');
                fLine.className = 'w-4/5 border-t border-slate-400 pt-0.5';
                fLine.style.fontFamily = mapearFuenteCss(capa.fuente);
                fLine.style.fontSize = `${Math.round(Number(capa.tamano_pt || 9) * 1.33)}px`;
                fLine.style.color = capa.color || disenoDocumentoEstado.color_principal;
                fLine.style.fontWeight = capa.negrita ? 'bold' : 'normal';
                const textoFirma = capa.tipo === 'firma_director' && usarDirVig
                    ? `${dirVig.nombre}\n${dirVig.cargo}`
                    : (capa.texto || '{{DIRECTOR_NOMBRE}}');
                renderizarTextoSeguroEnContenedor(fLine, textoFirma);
                fWrap.appendChild(fLine);
                box.appendChild(fWrap);
            } else {
                const txtBox = document.createElement('div');
                txtBox.className = 'w-full h-full overflow-hidden pointer-events-none px-1';
                txtBox.style.fontFamily = mapearFuenteCss(capa.fuente);
                txtBox.style.fontSize = `${Math.round(Number(capa.tamano_pt || 12) * 1.33)}px`;
                txtBox.style.color = capa.color || disenoDocumentoEstado.color_principal;
                txtBox.style.fontWeight = capa.negrita ? 'bold' : 'normal';
                txtBox.style.fontStyle = capa.cursiva ? 'italic' : 'normal';
                txtBox.style.textDecoration = capa.subrayado ? 'underline' : 'none';
                txtBox.style.textAlign = capa.alineacion || 'center';
                txtBox.style.lineHeight = '1.25';
                renderizarTextoSeguroEnContenedor(txtBox, capa.texto || 'Texto de documento');
                box.appendChild(txtBox);
            }

            if (seleccionada) {
                const handle = document.createElement('div');
                handle.dataset.resizeHandle = 'se';
                handle.dataset.capaId = capa.id;
                handle.style.position = 'absolute';
                handle.style.right = '-5px';
                handle.style.bottom = '-5px';
                handle.style.width = '10px';
                handle.style.height = '10px';
                handle.style.backgroundColor = '#0f766e';
                handle.style.border = '1.5px solid #ffffff';
                handle.style.borderRadius = '2px';
                handle.style.cursor = 'nwse-resize';
                box.appendChild(handle);
            }

            canvas.appendChild(box);
        });

        sincronizarBarraHerramientasConCapa();
    }

    function seleccionarCapa(id) {
        capaSeleccionadaId = id;
        renderizarCanvasDocumento();
    }

    function iniciarInteraccionCanvas(ev) {
        const canvas = document.getElementById('wysiwygPreviewCanvas');
        if (!canvas || !disenoDocumentoEstado) return;

        const handle = ev.target.closest('[data-resize-handle]');
        const box = ev.target.closest('[data-capa-id]');

        if (!box) {
            capaSeleccionadaId = null;
            renderizarCanvasDocumento();
            return;
        }

        const capaId = (handle || box).dataset.capaId;
        const capa = disenoDocumentoEstado.capas.find((c) => c.id === capaId);
        if (!capa) return;

        ev.preventDefault();
        capaSeleccionadaId = capaId;
        renderizarCanvasDocumento();

        dragInfo = {
            modo: handle ? 'resize' : 'move',
            capaId,
            startX: ev.clientX,
            startY: ev.clientY,
            origX: Number(capa.x_pct),
            origY: Number(capa.y_pct),
            origW: Number(capa.w_pct),
            origH: Number(capa.h_pct),
            anchoPx: disenoDocumentoEstado.ancho_px * zoomActual,
            altoPx: disenoDocumentoEstado.alto_px * zoomActual
        };
    }

    function moverInteraccionCanvas(ev) {
        if (!dragInfo || !disenoDocumentoEstado) return;
        const capa = disenoDocumentoEstado.capas.find((c) => c.id === dragInfo.capaId);
        if (!capa) return;

        const dxPct = ((ev.clientX - dragInfo.startX) / dragInfo.anchoPx) * 100;
        const dyPct = ((ev.clientY - dragInfo.startY) / dragInfo.altoPx) * 100;

        if (dragInfo.modo === 'move') {
            capa.x_pct = Math.max(0, Math.min(98 - capa.w_pct, Math.round((dragInfo.origX + dxPct) * 10) / 10));
            capa.y_pct = Math.max(0, Math.min(98 - capa.h_pct, Math.round((dragInfo.origY + dyPct) * 10) / 10));
        } else {
            capa.w_pct = Math.max(3, Math.min(100 - capa.x_pct, Math.round((dragInfo.origW + dxPct) * 10) / 10));
            capa.h_pct = Math.max(1.5, Math.min(100 - capa.y_pct, Math.round((dragInfo.origH + dyPct) * 10) / 10));
        }

        renderizarCanvasDocumento();
    }

    function finalizarInteraccionCanvas() {
        dragInfo = null;
    }

    function abrirNuevaPlantillaDocumento() {
        const form = document.getElementById('formPlantillaOficial');
        if (form) form.reset();

        codigoActualEditor = '';
        const tit = document.getElementById('tituloEditorPlantilla');
        if (tit) tit.textContent = 'Crear y Diseñar Nueva Plantilla Oficial';

        document.getElementById('badgeModoInmutable')?.classList.add('hidden');
        document.getElementById('btnExportarPdfEditor')?.classList.add('hidden');

        const plCodigo = document.getElementById('pl_codigo_plantilla');
        if (plCodigo) {
            plCodigo.readOnly = false;
            plCodigo.value = 'PLANTILLA-DOC-' + Math.floor(1000 + Math.random() * 9000);
        }

        const setVal = (id, v) => { const el = document.getElementById(id); if (el) el.value = v; };
        setVal('pl_orientacion', 'HORIZONTAL');
        setVal('pl_color_texto_principal', '#0d1b33');
        setVal('pl_color_principal_picker', '#0d1b33');
        setVal('pl_color_texto_acento', '#bc955c');
        setVal('pl_color_picker', '#bc955c');
        setVal('pl_fuente_familia', 'Helvetica, Arial, sans-serif');
        setVal('pl_nombre_plantilla', 'RECONOCIMIENTO OFICIAL');
        setVal('pl_texto_introductorio', 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE');
        setVal('pl_texto_motivo', 'Por su sobresaliente participación académica en {{CONVOCATORIA}}.');

        const dirVig = obtenerDatosDirectorVigente();
        setVal('pl_nombre_firmante_1', dirVig.nombre);
        setVal('pl_cargo_firmante_1', dirVig.cargo);

        const act = document.getElementById('pl_activo');
        if (act) act.checked = true;
        const qr = document.getElementById('pl_incluye_qr');
        if (qr) qr.checked = true;
        const chkDir = document.getElementById('pl_usar_director_vigente');
        if (chkDir) chkDir.checked = true;

        imagenesPreview = { encabezado: '', fondo: '', pie: '' };
        bloquesEstado = obtenerBloquesBase();
        disenoDocumentoEstado = generarDisenoDesdeFormulario();
        capaSeleccionadaId = disenoDocumentoEstado.capas[0]?.id || null;

        cambiarSubTabEditor('textos');
        renderizarListaBloquesEditor();
        renderizarCanvasDocumento();
        abrirModal('modalEditarPlantilla');
    }

    function cargarPlantillaEnEditor(pl) {
        if (!pl) return;
        const setVal = (id, v) => {
            const el = document.getElementById(id);
            if (el) el.value = v ?? '';
        };

        codigoActualEditor = pl.codigo_plantilla || '';
        setVal('pl_codigo_plantilla', codigoActualEditor);
        setVal('pl_codigo_convocatoria', pl.codigo_convocatoria || '');
        setVal('pl_codigo_tipo_documento', pl.codigo_tipo_documento || '');
        setVal('pl_orientacion', pl.orientacion || 'HORIZONTAL');
        setVal('pl_fuente_familia', pl.fuente_familia || 'Helvetica, Arial, sans-serif');
        setVal('pl_nombre_plantilla', pl.nombre_plantilla || '');
        setVal('pl_texto_introductorio', pl.texto_introductorio || '');
        setVal('pl_texto_motivo', pl.texto_motivo || '');
        setVal('pl_texto_legal_acreditacion', pl.texto_legal_acreditacion || '');
        setVal('pl_nombre_firmante_1', pl.nombre_firmante_1 || '');
        setVal('pl_cargo_firmante_1', pl.cargo_firmante_1 || '');
        setVal('pl_nombre_firmante_2', pl.nombre_firmante_2 || '');
        setVal('pl_cargo_firmante_2', pl.cargo_firmante_2 || '');

        const lblEnc = document.getElementById('pl_ruta_encabezado_actual');
        if (lblEnc) lblEnc.textContent = pl.ruta_encabezado ? `Actual: ${pl.ruta_encabezado}` : 'Encabezado institucional por defecto';
        const lblFondo = document.getElementById('pl_ruta_fondo_actual');
        if (lblFondo) lblFondo.textContent = pl.ruta_fondo ? `Actual: ${pl.ruta_fondo}` : 'Sin imagen de fondo personalizada';
        const lblPie = document.getElementById('pl_ruta_pie_actual');
        if (lblPie) lblPie.textContent = pl.ruta_pie_pagina ? `Actual: ${pl.ruta_pie_pagina}` : 'Sin imagen de pie personalizada';

        imagenesPreview = {
            encabezado: pl.ruta_encabezado ? resolverRutaPublica(pl.ruta_encabezado) : '',
            fondo: pl.ruta_fondo ? resolverRutaPublica(pl.ruta_fondo) : '',
            pie: pl.ruta_pie_pagina ? resolverRutaPublica(pl.ruta_pie_pagina) : ''
        };

        const colPrim = pl.color_texto_principal || '#0d1b33';
        setVal('pl_color_texto_principal', colPrim);
        const pPrim = document.getElementById('pl_color_principal_picker');
        if (pPrim && /^#([A-Fa-f0-9]{6})$/.test(colPrim)) pPrim.value = colPrim;

        const colAcento = pl.color_texto_acento || '#bc955c';
        setVal('pl_color_texto_acento', colAcento);
        const picker = document.getElementById('pl_color_picker');
        if (picker && /^#([A-Fa-f0-9]{6})$/.test(colAcento)) picker.value = colAcento;

        const act = document.getElementById('pl_activo');
        if (act) act.checked = Number(pl.activo ?? 1) === 1;
        const qr = document.getElementById('pl_incluye_qr');
        if (qr) qr.checked = Number(pl.incluye_codigo_qr ?? 1) === 1;
        const chkDir = document.getElementById('pl_usar_director_vigente');
        if (chkDir) chkDir.checked = Number(pl.usar_director_vigente ?? 1) === 1;

        const btnPdfEd = document.getElementById('btnExportarPdfEditor');
        if (btnPdfEd && codigoActualEditor) {
            btnPdfEd.href = `${getBaseUrl()}/institucional/plantillas/${encodeURIComponent(codigoActualEditor)}/pdf`;
            btnPdfEd.classList.remove('hidden');
            btnPdfEd.classList.add('inline-flex');
        }

        const expedidos = Number(pl.total_documentos_emitidos || 0);
        const badge = document.getElementById('badgeModoInmutable');
        const tit = document.getElementById('tituloEditorPlantilla');
        if (expedidos > 0) {
            badge?.classList.remove('hidden');
            if (tit) tit.textContent = `Diseñar Nueva Versión Inmutable (${pl.codigo_plantilla})`;
        } else {
            badge?.classList.add('hidden');
            if (tit) tit.textContent = `Diseñar Plantilla Oficial (${pl.codigo_plantilla})`;
        }

        bloquesEstado = Array.isArray(pl.bloques_diseno) && pl.bloques_diseno.length
            ? pl.bloques_diseno.map((b, i) => ({ ...b, orden: Number(b.orden || i + 1) }))
            : obtenerBloquesBase();

        if (pl.diseno_documento && Array.isArray(pl.diseno_documento.capas) && pl.diseno_documento.capas.length) {
            disenoDocumentoEstado = JSON.parse(JSON.stringify(pl.diseno_documento));
        } else {
            disenoDocumentoEstado = generarDisenoDesdeFormulario();
            if (pl.ruta_fondo) disenoDocumentoEstado.fondo_ruta = pl.ruta_fondo;
        }
        capaSeleccionadaId = disenoDocumentoEstado.capas[0]?.id || null;

        cambiarSubTabEditor('textos');
        renderizarListaBloquesEditor();
        renderizarCanvasDocumento();
        abrirModal('modalEditarPlantilla');
    }

    async function previsualizarPlantilla(codigo) {
        if (!codigo) return;
        const cod = encodeURIComponent(codigo.trim());
        const tit = document.getElementById('prevModalTitulo');
        const codBadge = document.getElementById('prevModalCodigo');
        const iframe = document.getElementById('iframePrevisualizacion');
        const btnPdf = document.getElementById('btnExportarPdfPrevia');

        if (codBadge) codBadge.textContent = codigo;
        if (tit) tit.textContent = `Previsualización: ${codigo}`;
        if (btnPdf) btnPdf.href = `${getBaseUrl()}/institucional/plantillas/${cod}/pdf`;

        abrirModal('modalPrevisualizarPlantilla');

        if (iframe) {
            iframe.srcdoc = '<div style="font-family:sans-serif;padding:3rem;text-align:center;color:#64748b;">Generando previsualización oficial del documento...</div>';
            try {
                const res = await fetch(`${getBaseUrl()}/institucional/plantillas/${cod}/previsualizar`, {
                    headers: {
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    credentials: 'same-origin'
                });
                const data = await res.json();
                if (!res.ok || !data.success) {
                    throw new Error(data.message || 'Error al generar la previsualización');
                }
                iframe.srcdoc = data.html || '';
            } catch (_err) {
                iframe.srcdoc = '<div style="font-family:sans-serif;padding:3rem;text-align:center;color:#dc2626;">Error al cargar previsualización.</div>';
            }
        }
    }

    async function subirImagenCanvas(file) {
        if (!file) return;
        const fd = new FormData();
        fd.append('imagen', file);

        try {
            const res = await fetch(`${getBaseUrl()}/institucional/plantillas/subir-imagen`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: fd
            });
            const data = await res.json().catch(() => ({}));
            if (!res.ok || !data.success || !data.ruta) {
                throw new Error(data.message || 'No fue posible subir la imagen al editor.');
            }

            if (!disenoDocumentoEstado) disenoDocumentoEstado = generarDisenoDesdeFormulario();
            const maxZ = disenoDocumentoEstado.capas.reduce((m, c) => Math.max(m, Number(c.z_index || 1)), 1);
            const nuevaId = 'img_' + Date.now().toString(36);
            disenoDocumentoEstado.capas.push({
                id: nuevaId,
                tipo: 'imagen',
                x_pct: 15,
                y_pct: 15,
                w_pct: 18,
                h_pct: 15,
                z_index: maxZ + 1,
                fuente: 'DejaVu Sans',
                tamano_pt: 10,
                color: '#0d1b33',
                negrita: false,
                cursiva: false,
                subrayado: false,
                alineacion: 'center',
                texto: '',
                ruta_imagen: data.ruta
            });
            seleccionarCapa(nuevaId);
        } catch (err) {
            if (typeof window.appAlert === 'function') {
                window.appAlert(err.message || 'No fue posible subir la imagen.', 'error', 'Error de Imagen');
            }
        }
    }

    async function guardarPlantillaOficial(e) {
        if (e) e.preventDefault();
        const form = document.getElementById('formPlantillaOficial');
        const btn = document.getElementById('btnGuardarPlantillaOficial');
        if (!form || !btn) return;

        const formData = new FormData(form);
        formData.set('activo', document.getElementById('pl_activo')?.checked ? '1' : '0');
        formData.set('incluye_codigo_qr', document.getElementById('pl_incluye_qr')?.checked ? '1' : '0');
        formData.set('usar_director_vigente', document.getElementById('pl_usar_director_vigente')?.checked ? '1' : '0');
        formData.set('bloques_diseno', JSON.stringify(bloquesEstado));
        if (disenoDocumentoEstado) {
            formData.set('diseno_documento_json', JSON.stringify(disenoDocumentoEstado));
        }

        btn.disabled = true;
        const textoOriginal = btn.textContent;
        btn.textContent = 'Guardando diseño...';

        try {
            const res = await fetch(`${getBaseUrl()}/institucional/plantillas/guardar`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin',
                body: formData
            });
            const data = await res.json();
            if (!res.ok || !data.success) {
                const detalle = data.errors ? Object.values(data.errors).flat().join(' ') : '';
                throw new Error((data.message || 'Error') + (detalle ? ' ' + detalle : ''));
            }

            cerrarModal('modalEditarPlantilla');

            if (typeof window.appAlert === 'function') {
                window.appAlert(data.message, 'success', 'Diseño de Plantilla Guardado');
            }

            if (typeof window.cargarModuloAsincrono === 'function') {
                const modActual = document.getElementById('perfilInstitucionalApp')
                    ? 'perfil-institucional'
                    : 'plantillas-documentos';
                window.cargarModuloAsincrono(modActual);
            } else {
                window.location.reload();
            }
        } catch (err) {
            if (typeof window.appAlert === 'function') {
                window.appAlert(err.message || 'No fue posible guardar la plantilla.', 'error', 'Error de Validación');
            }
        } finally {
            btn.disabled = false;
            btn.textContent = textoOriginal || 'Guardar Diseño Oficial';
        }
    }

    function filtrarFilasPlantillas() {
        const busqueda = (document.getElementById('filtroBuscarPlantilla')?.value || '').trim().toLowerCase();
        const conv = (document.getElementById('filtroConvocatoriaPlantilla')?.value || '').trim();
        const tipo = (document.getElementById('filtroTipoPlantilla')?.value || '').trim();

        const filas = document.querySelectorAll('#tbodyPlantillasOficiales tr[data-ri-item="1"]');
        filas.forEach((tr) => {
            const texto = tr.textContent.toLowerCase();
            const filaConv = tr.dataset.convocatoria || '';
            const filaTipo = tr.dataset.tipo || '';

            const coincide = (!busqueda || texto.includes(busqueda))
                && (!conv || filaConv === conv)
                && (!tipo || filaTipo === tipo);

            tr.dataset.riFiltered = coincide ? '1' : '0';
        });

        if (gridInstance) {
            gridInstance.currentPage = 1;
            gridInstance.refresh();
        }
    }

    function initDataGrid() {
        const tbody = document.getElementById('tbodyPlantillasOficiales');
        if (!tbody) return;
        if (window.RetoIguana?.RiDataGrid) {
            gridInstance = new window.RetoIguana.RiDataGrid({
                gridId: 'gridPlantillasOficiales',
                tbody: tbody,
                searchInput: 'filtroBuscarPlantilla',
                perPage: 10,
                filterFn: (row) => row.dataset.riFiltered !== '0'
            });
        }
    }

    function vincularPreviewArchivo(inputId, claveImagen) {
        const inp = document.getElementById(inputId);
        if (!inp) return;
        inp.addEventListener('change', () => {
            const f = inp.files?.[0];
            if (!f) return;
            const reader = new FileReader();
            reader.onload = (ev) => {
                imagenesPreview[claveImagen] = String(ev.target?.result || '');
                renderizarCanvasDocumento();
            };
            reader.readAsDataURL(f);
        });
    }

    function bindToolbarDocumento() {
        document.getElementById('tbFuente')?.addEventListener('change', (e) => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.fuente = e.target.value;
            renderizarCanvasDocumento();
        });
        document.getElementById('tbTamanoPt')?.addEventListener('input', (e) => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.tamano_pt = Math.max(6, Math.min(72, Number(e.target.value || 12)));
            renderizarCanvasDocumento();
        });
        document.getElementById('tbBtnNegrita')?.addEventListener('click', () => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.negrita = !c.negrita;
            renderizarCanvasDocumento();
        });
        document.getElementById('tbBtnCursiva')?.addEventListener('click', () => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.cursiva = !c.cursiva;
            renderizarCanvasDocumento();
        });
        document.getElementById('tbBtnSubrayado')?.addEventListener('click', () => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.subrayado = !c.subrayado;
            renderizarCanvasDocumento();
        });
        document.getElementById('tbColorTexto')?.addEventListener('input', (e) => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.color = e.target.value;
            renderizarCanvasDocumento();
        });
        document.querySelectorAll('.tb-align-btn').forEach((btn) => {
            btn.addEventListener('click', () => {
                const c = obtenerCapaSeleccionada();
                if (!c) return;
                c.alineacion = btn.dataset.tbAlign || 'center';
                renderizarCanvasDocumento();
            });
        });

        document.getElementById('tbBtnAgregarTexto')?.addEventListener('click', () => {
            if (!disenoDocumentoEstado) disenoDocumentoEstado = generarDisenoDesdeFormulario();
            const maxZ = disenoDocumentoEstado.capas.reduce((m, c) => Math.max(m, Number(c.z_index || 1)), 1);
            const id = 'txt_' + Date.now().toString(36);
            disenoDocumentoEstado.capas.push({
                id,
                tipo: 'texto',
                x_pct: 15,
                y_pct: 20,
                w_pct: 45,
                h_pct: 10,
                z_index: maxZ + 1,
                fuente: 'DejaVu Sans',
                tamano_pt: 12,
                color: disenoDocumentoEstado.color_principal || '#0d1b33',
                negrita: false,
                cursiva: false,
                subrayado: false,
                alineacion: 'center',
                texto: 'Nuevo cuadro de texto',
                ruta_imagen: ''
            });
            seleccionarCapa(id);
            document.getElementById('tbInputTextoCapa')?.focus();
        });

        document.getElementById('tbBtnAgregarImagen')?.addEventListener('click', () => {
            document.getElementById('plCanvasSubirImagenInput')?.click();
        });
        document.getElementById('plCanvasSubirImagenInput')?.addEventListener('change', (e) => {
            const file = e.target.files?.[0];
            if (file) subirImagenCanvas(file);
            e.target.value = '';
        });

        document.getElementById('tbBtnInsertarCampo')?.addEventListener('click', () => {
            const campo = document.getElementById('tbSelectCampoDinamico')?.value || '{{NOMBRE_ALUMNO}}';
            let c = obtenerCapaSeleccionada();
            if (!c || !['texto', 'firma_director', 'firma_2', 'qr'].includes(c.tipo)) {
                if (!disenoDocumentoEstado) disenoDocumentoEstado = generarDisenoDesdeFormulario();
                const maxZ = disenoDocumentoEstado.capas.reduce((m, item) => Math.max(m, Number(item.z_index || 1)), 1);
                const id = 'campo_' + Date.now().toString(36);
                c = {
                    id,
                    tipo: 'texto',
                    x_pct: 20,
                    y_pct: 35,
                    w_pct: 60,
                    h_pct: 8,
                    z_index: maxZ + 1,
                    fuente: 'DejaVu Sans',
                    tamano_pt: 14,
                    color: disenoDocumentoEstado.color_principal || '#0d1b33',
                    negrita: true,
                    cursiva: false,
                    subrayado: false,
                    alineacion: 'center',
                    texto: campo,
                    ruta_imagen: ''
                };
                disenoDocumentoEstado.capas.push(c);
                capaSeleccionadaId = id;
            } else {
                c.texto = (c.texto ? c.texto + ' ' : '') + campo;
            }
            renderizarCanvasDocumento();
        });

        document.getElementById('tbInputTextoCapa')?.addEventListener('input', (e) => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.texto = e.target.value;
            renderizarCanvasDocumento();
        });

        document.getElementById('tbBtnZSubir')?.addEventListener('click', () => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.z_index = Math.min(100, Number(c.z_index || 1) + 1);
            renderizarCanvasDocumento();
        });
        document.getElementById('tbBtnZBajar')?.addEventListener('click', () => {
            const c = obtenerCapaSeleccionada();
            if (!c) return;
            c.z_index = Math.max(1, Number(c.z_index || 1) - 1);
            renderizarCanvasDocumento();
        });
        document.getElementById('tbBtnEliminarCapa')?.addEventListener('click', () => {
            if (!capaSeleccionadaId || !disenoDocumentoEstado) return;
            disenoDocumentoEstado.capas = disenoDocumentoEstado.capas.filter((c) => c.id !== capaSeleccionadaId);
            capaSeleccionadaId = disenoDocumentoEstado.capas[0]?.id || null;
            renderizarCanvasDocumento();
        });

        document.getElementById('tbZoomCanvas')?.addEventListener('change', (e) => {
            zoomActual = Math.max(0.35, Math.min(1.2, Number(e.target.value || 0.6)));
            renderizarCanvasDocumento();
        });
    }

    function bindPlantillasModulo() {
        const root = document.getElementById('moduloPlantillasOficiales');
        if (!root || root.dataset.bound === '1') return;
        root.dataset.bound = '1';

        initDataGrid();
        bindToolbarDocumento();

        const canvas = document.getElementById('wysiwygPreviewCanvas');
        canvas?.addEventListener('pointerdown', iniciarInteraccionCanvas);
        canvas?.addEventListener('dblclick', () => {
            const inp = document.getElementById('tbInputTextoCapa');
            if (inp && !document.getElementById('plBarraTextoCapa')?.classList.contains('hidden')) {
                inp.focus();
                inp.select();
            }
        });
        document.addEventListener('pointermove', moverInteraccionCanvas);
        document.addEventListener('pointerup', finalizarInteraccionCanvas);

        root.addEventListener('click', (ev) => {
            const tabBtn = ev.target.closest('[data-pl-editor-tab]');
            if (tabBtn) {
                cambiarSubTabEditor(tabBtn.dataset.plEditorTab);
                return;
            }

            const btnAccion = ev.target.closest('[data-accion-plantilla]');
            if (btnAccion) {
                const accion = btnAccion.dataset.accionPlantilla;
                if (accion === 'nueva') {
                    abrirNuevaPlantillaDocumento();
                } else if (accion === 'previsualizar') {
                    previsualizarPlantilla(btnAccion.dataset.codigo);
                } else if (accion === 'editar') {
                    try {
                        cargarPlantillaEnEditor(JSON.parse(btnAccion.dataset.plantilla || '{}'));
                    } catch (_e) {
                        // noop
                    }
                }
                return;
            }

            const btnClose = ev.target.closest('[data-modal-close]');
            if (btnClose) {
                if (btnClose.dataset.modalClose === 'previsualizar') cerrarModal('modalPrevisualizarPlantilla');
                if (btnClose.dataset.modalClose === 'editor') cerrarModal('modalEditarPlantilla');
                return;
            }

            if (ev.target.closest('#btnImprimirPrevia')) {
                const iframe = document.getElementById('iframePrevisualizacion');
                if (iframe?.contentWindow) {
                    iframe.contentWindow.focus();
                    iframe.contentWindow.print();
                }
            }
        });

        const bindColor = (pickerId, textId) => {
            const p = document.getElementById(pickerId);
            const t = document.getElementById(textId);
            if (!p || !t) return;
            p.addEventListener('input', () => { t.value = p.value; renderizarCanvasDocumento(); });
            t.addEventListener('input', () => {
                if (/^#([A-Fa-f0-9]{6})$/.test(t.value)) p.value = t.value;
                renderizarCanvasDocumento();
            });
        };
        bindColor('pl_color_picker', 'pl_color_texto_acento');
        bindColor('pl_color_principal_picker', 'pl_color_texto_principal');

        [
            'pl_nombre_plantilla', 'pl_codigo_tipo_documento', 'pl_codigo_convocatoria',
            'pl_orientacion', 'pl_fuente_familia', 'pl_texto_introductorio', 'pl_texto_motivo',
            'pl_texto_legal_acreditacion', 'pl_nombre_firmante_1', 'pl_cargo_firmante_1',
            'pl_nombre_firmante_2', 'pl_cargo_firmante_2', 'pl_incluye_qr', 'pl_usar_director_vigente'
        ].forEach((id) => {
            const el = document.getElementById(id);
            if (!el) return;
            el.addEventListener('input', renderizarCanvasDocumento);
            el.addEventListener('change', renderizarCanvasDocumento);
        });

        vincularPreviewArchivo('pl_archivo_encabezado', 'encabezado');
        vincularPreviewArchivo('pl_archivo_fondo', 'fondo');
        vincularPreviewArchivo('pl_archivo_pie', 'pie');

        document.getElementById('filtroConvocatoriaPlantilla')?.addEventListener('change', filtrarFilasPlantillas);
        document.getElementById('filtroTipoPlantilla')?.addEventListener('change', filtrarFilasPlantillas);
        document.getElementById('formPlantillaOficial')?.addEventListener('submit', guardarPlantillaOficial);

        document.addEventListener('keydown', (ev) => {
            if (ev.key === 'Escape') {
                cerrarModal('modalPrevisualizarPlantilla');
                cerrarModal('modalEditarPlantilla');
            }
        });
    }

    window.RetoIguana.PlantillasDocumentos = {
        mount: bindPlantillasModulo,
        abrirNuevaPlantillaDocumento,
        cargarPlantillaEnEditor,
        previsualizarPlantilla,
        guardarPlantillaOficial,
        renderizarCanvasDocumento,
        renderizarCanvasWysiwyg: renderizarCanvasDocumento
    };

    window.abrirNuevaPlantillaDocumento = abrirNuevaPlantillaDocumento;
    window.cargarPlantillaEnEditor = cargarPlantillaEnEditor;
    window.previsualizarPlantilla = previsualizarPlantilla;
    window.guardarPlantillaOficial = guardarPlantillaOficial;

    if (window.RetoIguana?.DashboardShell?.registrarModulo) {
        window.RetoIguana.DashboardShell.registrarModulo('plantillas-documentos', { mount: bindPlantillasModulo });
    }

    if (document.readyState === 'complete' || document.readyState === 'interactive') {
        setTimeout(bindPlantillasModulo, 50);
    } else {
        document.addEventListener('DOMContentLoaded', bindPlantillasModulo);
    }
})(window, document);
