/**
 * Editor de Texto Enriquecido y Sanitizador XSS-Safe DOMParser + LaTeX
 * Reto Iguana ITNN — Reutilizable en Pregunta y Respuestas de Reactivos
 */
(function (window, document) {
    'use strict';

    window.RetoIguana = window.RetoIguana || {};

    const TAGS_PERMITIDOS = new Set([
        'B', 'STRONG', 'I', 'EM', 'U', 'S', 'SUB', 'SUP',
        'BR', 'P', 'UL', 'OL', 'LI', 'SPAN', 'CODE', 'PRE', 'BLOCKQUOTE', 'IMG'
    ]);

    function urlImagenSegura(ruta) {
        if (!ruta) return '';
        const limpia = String(ruta).trim();
        if (!limpia || /^javascript:/i.test(limpia) || /^data:(?!image\/)/i.test(limpia)) return '';
        if (limpia.startsWith('http://') || limpia.startsWith('https://') || limpia.startsWith('data:image/')) {
            return limpia;
        }
        const base = (window.BASE_URL || '').replace(/\/+$/, '');
        if (base && limpia.startsWith(base)) return limpia;
        return `${base}/${limpia.replace(/^\/+/, '')}`;
    }

    function clonarNodoSeguro(nodo, docDestino) {
        if (nodo.nodeType === Node.TEXT_NODE) {
            return docDestino.createTextNode(nodo.textContent || '');
        }
        if (nodo.nodeType !== Node.ELEMENT_NODE) {
            return null;
        }
        const tag = nodo.tagName.toUpperCase();
        if (!TAGS_PERMITIDOS.has(tag)) {
            const frag = docDestino.createDocumentFragment();
            Array.from(nodo.childNodes).forEach((hijo) => {
                const limpio = clonarNodoSeguro(hijo, docDestino);
                if (limpio) frag.appendChild(limpio);
            });
            return frag;
        }
        const el = docDestino.createElement(tag.toLowerCase());
        if (tag === 'IMG') {
            const srcSegura = urlImagenSegura(nodo.getAttribute('src') || '');
            if (!srcSegura) return null;
            el.setAttribute('src', srcSegura);
            el.setAttribute('alt', (nodo.getAttribute('alt') || 'Imagen').slice(0, 120));
            el.className = 'max-h-36 rounded-lg my-1 inline-block object-contain';
            return el;
        }
        Array.from(nodo.childNodes).forEach((hijo) => {
            const limpio = clonarNodoSeguro(hijo, docDestino);
            if (limpio) el.appendChild(limpio);
        });
        return el;
    }

    function textoConMarkdownBasicoSeguro(raw) {
        let s = String(raw ?? '');
        // Convertir saltos simples solo si no viene HTML estructurado
        if (!/<[a-z][\s\S]*>/i.test(s)) {
            s = s.replace(/\n/g, '<br>');
        }
        s = s.replace(/!\[([^\]]*)\]\(([^)]+)\)/g, (_m, alt, u) => {
            const src = urlImagenSegura(u);
            if (!src) return '';
            const altSafe = String(alt || '').replace(/"/g, '&quot;');
            return `<img src="${src}" alt="${altSafe}">`;
        });
        return s;
    }

    const RiRichEditor = {
        insertarFormato(textarea, antes, despues = '', textoDefecto = '') {
            if (!textarea) return;
            const start = textarea.selectionStart ?? textarea.value.length;
            const end = textarea.selectionEnd ?? textarea.value.length;
            const valor = textarea.value || '';
            const seleccion = valor.substring(start, end) || textoDefecto;
            textarea.value = valor.substring(0, start) + antes + seleccion + despues + valor.substring(end);
            textarea.focus();
            textarea.selectionStart = start + antes.length;
            textarea.selectionEnd = start + antes.length + seleccion.length;
            textarea.dispatchEvent(new Event('input', { bubbles: true }));
        },

        renderizarEnContenedor(contenedor, raw) {
            if (!contenedor) return;
            const htmlPreparado = textoConMarkdownBasicoSeguro(raw);
            const parser = new DOMParser();
            const parsed = parser.parseFromString(htmlPreparado, 'text/html');
            const frag = document.createDocumentFragment();
            Array.from(parsed.body.childNodes).forEach((nodo) => {
                const limpio = clonarNodoSeguro(nodo, document);
                if (limpio) frag.appendChild(limpio);
            });
            contenedor.replaceChildren(frag);
            this.renderizarFormulas(contenedor);
        },

        async renderizarFormulas(contenedor) {
            if (!contenedor) return;
            const texto = contenedor.textContent || '';
            if (!texto.includes('$') && !texto.includes('\\(') && !texto.includes('\\[')) {
                return;
            }
            if (typeof window.RetoIguana?.DashboardShell?.cargarKaTeX === 'function') {
                try {
                    await window.RetoIguana.DashboardShell.cargarKaTeX();
                } catch (_err) {
                    // Continuar con fallback si KaTeX no está disponible
                }
            }
            if (typeof window.renderMathInElement === 'function') {
                window.renderMathInElement(contenedor, {
                    delimiters: [
                        { left: '$$', right: '$$', display: true },
                        { left: '$', right: '$', display: false },
                        { left: '\\(', right: '\\)', display: false },
                        { left: '\\[', right: '\\]', display: true }
                    ],
                    throwOnError: false
                });
            } else if (window.MathJax?.typesetPromise) {
                window.MathJax.typesetPromise([contenedor]).catch(() => {});
            }
        }
    };

    window.RetoIguana.RiRichEditor = RiRichEditor;
})(window, document);
