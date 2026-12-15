/**
 * @fileoverview Mapa Visual de Fortalezas Vocacionales (0-100) y Top Macro-Áreas.
 * @module RetoIguana/MapaFortalezasVocacional
 * Cumple CSP estricta (sin JS inline ni .innerHTML inseguro) y reacciona
 * dinámicamente al cambio de modo claro/oscuro mediante MutationObserver.
 */

const RADAR_DEFAULT_LABELS = [
    'Razonamiento Lógico',
    'Claridad Vocacional',
    'Desempeño en Escenarios',
    'Resiliencia y Adaptación',
    'Consistencia del Perfil',
];

function esModoOscuroActivo() {
    const html = document.documentElement;
    return html.classList.contains('dark') || html.getAttribute('data-theme') === 'dark';
}

function obtenerPaletaTema() {
    const oscuro = esModoOscuroActivo();
    return oscuro
        ? {
              texto: '#e2e8f0',
              textoSuave: '#94a3b8',
              rejilla: 'rgba(148, 163, 184, 0.24)',
              eje: 'rgba(148, 163, 184, 0.34)',
              relleno: 'rgba(45, 212, 191, 0.26)',
              borde: '#5eead4',
              punto: '#fde047',
              puntoBorde: '#0f172a',
              badgeFondo: 'rgba(15, 23, 42, 0.78)',
              barraFondo: '#334155',
              barraRelleno: '#2dd4bf',
          }
        : {
              texto: '#1e293b',
              textoSuave: '#64748b',
              rejilla: 'rgba(15, 23, 42, 0.12)',
              eje: 'rgba(15, 23, 42, 0.20)',
              relleno: 'rgba(15, 118, 110, 0.20)',
              borde: '#0f766e',
              punto: '#f59e0b',
              puntoBorde: '#ffffff',
              badgeFondo: 'rgba(255, 255, 255, 0.90)',
              barraFondo: '#e2e8f0',
              barraRelleno: '#0f766e',
          };
}

function dividirEtiqueta(texto, maxChars = 16) {
    const palabras = String(texto || '').trim().split(/\s+/);
    const lineas = [];
    let actual = '';
    for (const p of palabras) {
        if ((actual + ' ' + p).trim().length <= maxChars) {
            actual = (actual + ' ' + p).trim();
        } else {
            if (actual) lineas.push(actual);
            actual = p;
        }
    }
    if (actual) lineas.push(actual);
    return lineas.slice(0, 2);
}

function dibujarRadarCanvas(canvas, dimensiones) {
    if (!canvas || !canvas.getContext) return;
    const rect = canvas.parentElement?.getBoundingClientRect();
    const width = Math.max(260, Math.round(rect?.width || 320));
    const height = Math.max(230, Math.round(rect?.height || 260));
    const dpr = Math.min(2, window.devicePixelRatio || 1);

    canvas.width = width * dpr;
    canvas.height = height * dpr;
    canvas.style.width = `${width}px`;
    canvas.style.height = `${height}px`;

    const ctx = canvas.getContext('2d');
    if (!ctx) return;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    ctx.clearRect(0, 0, width, height);

    const paleta = obtenerPaletaTema();
    const items = Array.isArray(dimensiones) && dimensiones.length >= 3
        ? dimensiones
        : RADAR_DEFAULT_LABELS.map((etiqueta) => ({ etiqueta, valor: 0 }));

    const n = items.length;
    const cx = width / 2;
    const cy = height / 2 + 4;
    const radio = Math.max(48, Math.min(width, height) * 0.30);
    const pasoAngulo = (Math.PI * 2) / n;
    const anguloInicial = -Math.PI / 2;

    // 1. Anillos concéntricos 20..100
    const niveles = [20, 40, 60, 80, 100];
    ctx.lineWidth = 1;
    for (const niv of niveles) {
        const r = (radio * niv) / 100;
        ctx.beginPath();
        for (let i = 0; i < n; i++) {
            const ang = anguloInicial + i * pasoAngulo;
            const x = cx + Math.cos(ang) * r;
            const y = cy + Math.sin(ang) * r;
            if (i === 0) ctx.moveTo(x, y);
            else ctx.lineTo(x, y);
        }
        ctx.closePath();
        ctx.strokeStyle = paleta.rejilla;
        ctx.stroke();

        if (niv === 40 || niv === 80 || niv === 100) {
            ctx.fillStyle = paleta.textoSuave;
            ctx.font = '600 9px Inter, system-ui, sans-serif';
            ctx.textAlign = 'left';
            ctx.textBaseline = 'middle';
            ctx.fillText(String(niv), cx + 4, cy - r);
        }
    }

    // 2. Ejes radiales y etiquetas externas
    for (let i = 0; i < n; i++) {
        const ang = anguloInicial + i * pasoAngulo;
        const cos = Math.cos(ang);
        const sin = Math.sin(ang);
        const xFin = cx + cos * radio;
        const yFin = cy + sin * radio;

        ctx.beginPath();
        ctx.moveTo(cx, cy);
        ctx.lineTo(xFin, yFin);
        ctx.strokeStyle = paleta.eje;
        ctx.lineWidth = 1;
        ctx.stroke();

        const labelDist = radio + 18;
        const lx = cx + cos * labelDist;
        const ly = cy + sin * labelDist;
        const lineas = dividirEtiqueta(items[i].etiqueta);
        const valorNum = Math.round(Math.min(100, Math.max(0, Number(items[i].valor || 0))));

        ctx.fillStyle = paleta.texto;
        ctx.font = '700 10.5px Inter, system-ui, sans-serif';
        if (Math.abs(cos) < 0.2) ctx.textAlign = 'center';
        else if (cos > 0) ctx.textAlign = 'left';
        else ctx.textAlign = 'right';
        ctx.textBaseline = sin > 0.35 ? 'top' : (sin < -0.35 ? 'bottom' : 'middle');

        const baseOffset = lineas.length > 1 && sin < -0.35 ? -12 : 0;
        lineas.forEach((linea, idx) => {
            ctx.fillText(linea, lx, ly + baseOffset + idx * 12);
        });

        ctx.fillStyle = paleta.borde;
        ctx.font = '700 9.5px Inter, system-ui, sans-serif';
        ctx.fillText(`${valorNum}/100`, lx, ly + baseOffset + lineas.length * 12);
    }

    // 3. Polígono de perfil normalizado 0-100
    const puntos = items.map((item, i) => {
        const val = Math.min(100, Math.max(0, Number(item.valor || 0)));
        const r = (radio * val) / 100;
        const ang = anguloInicial + i * pasoAngulo;
        return {
            x: cx + Math.cos(ang) * r,
            y: cy + Math.sin(ang) * r,
        };
    });

    ctx.beginPath();
    puntos.forEach((pt, idx) => {
        if (idx === 0) ctx.moveTo(pt.x, pt.y);
        else ctx.lineTo(pt.x, pt.y);
    });
    ctx.closePath();
    ctx.fillStyle = paleta.relleno;
    ctx.fill();
    ctx.strokeStyle = paleta.borde;
    ctx.lineWidth = 2.2;
    ctx.stroke();

    // 4. Puntos en vértices
    for (const pt of puntos) {
        ctx.beginPath();
        ctx.arc(pt.x, pt.y, 4.2, 0, Math.PI * 2);
        ctx.fillStyle = paleta.punto;
        ctx.fill();
        ctx.lineWidth = 1.6;
        ctx.strokeStyle = paleta.puntoBorde;
        ctx.stroke();
    }
}

function renderizarBarrasMacroAreas(contenedor, topMacroAreas) {
    if (!contenedor) return;
    const lista = Array.isArray(topMacroAreas) ? topMacroAreas : [];
    const paleta = obtenerPaletaTema();
    contenedor.textContent = '';

    if (lista.length === 0) {
        return;
    }

    lista.forEach((area, idx) => {
        const pct = Math.min(100, Math.max(0, Number(area.afinidad_pct || 0)));

        const card = document.createElement('div');
        card.className = 'p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/60 space-y-1.5';

        const topRow = document.createElement('div');
        topRow.className = 'flex items-center justify-between gap-2 text-xs font-bold';

        const titulo = document.createElement('span');
        titulo.className = 'text-slate-900 dark:text-slate-100';
        titulo.textContent = `#${idx + 1} ${String(area.nombre || area.clave_macro_area || '')}`;

        const badge = document.createElement('span');
        badge.className = 'font-mono font-black text-teal-700 dark:text-teal-300 shrink-0';
        badge.textContent = `${pct.toFixed(1)}%`;

        topRow.appendChild(titulo);
        topRow.appendChild(badge);

        const track = document.createElement('div');
        track.className = 'w-full h-2 rounded-full overflow-hidden';
        track.style.backgroundColor = paleta.barraFondo;

        const fill = document.createElement('div');
        fill.className = 'h-2 rounded-full transition-all duration-300';
        fill.style.width = `${pct}%`;
        fill.style.backgroundColor = paleta.barraRelleno;

        track.appendChild(fill);

        card.appendChild(topRow);
        card.appendChild(track);

        if (area.explicacion) {
            const desc = document.createElement('p');
            desc.className = 'text-[11px] text-slate-600 dark:text-slate-300 leading-snug';
            desc.textContent = String(area.explicacion);
            card.appendChild(desc);
        }

        contenedor.appendChild(card);
    });
}

function renderizarInstanciaMapa(rootEl) {
    const raw = rootEl.getAttribute('data-perfil-json') || '{}';
    let payload = {};
    try {
        payload = JSON.parse(raw);
    } catch (_) {
        payload = {};
    }

    const canvas = rootEl.querySelector('[data-ri-radar-vocacional="1"]');
    if (canvas) {
        dibujarRadarCanvas(canvas, payload.radar_dimensiones || []);
    }

    const barrasContenedor = rootEl.querySelector('[data-ri-barras-macroareas="1"]');
    if (barrasContenedor) {
        renderizarBarrasMacroAreas(barrasContenedor, payload.top_macro_areas || []);
    }
}

let observadorTema = null;
let observadorResize = false;

function actualizarTodosLosMapas() {
    document.querySelectorAll('[data-ri-mapa-vocacional="1"]').forEach((el) => {
        renderizarInstanciaMapa(el);
    });
}

export function initMapaFortalezas(scope = document) {
    const contenedores = (scope || document).querySelectorAll('[data-ri-mapa-vocacional="1"]');
    if (contenedores.length === 0) return;

    contenedores.forEach((el) => renderizarInstanciaMapa(el));

    if (!observadorTema) {
        observadorTema = new MutationObserver(() => {
            actualizarTodosLosMapas();
        });
        observadorTema.observe(document.documentElement, {
            attributes: true,
            attributeFilter: ['class', 'data-theme'],
        });
    }

    if (!observadorResize) {
        observadorResize = true;
        window.addEventListener('resize', () => {
            actualizarTodosLosMapas();
        });
    }
}

window.RetoIguana = window.RetoIguana || {};
window.RetoIguana.MapaFortalezasVocacional = {
    init: initMapaFortalezas,
    redibujar: actualizarTodosLosMapas,
};

window.addEventListener('ri:modulo-cargado', (ev) => {
    initMapaFortalezas(ev?.detail?.container || document);
});

if (document.readyState !== 'loading') {
    initMapaFortalezas(document);
} else {
    document.addEventListener('DOMContentLoaded', () => initMapaFortalezas(document));
}
