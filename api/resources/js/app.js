import './bootstrap';
import './components/wizard-tabs';

/*
|--------------------------------------------------------------------------
| Regla Global de Enlaces Externos — Reto Iguana ITNN
|--------------------------------------------------------------------------
| Todo enlace a un dominio distinto (incluido contenido dinámico traído de
| MySQL) se abre en una pestaña nueva de forma segura y NUNCA es
| interceptado por `wire:navigate`.
*/
const ATRIBUTOS_NAVEGACION = ['wire:navigate', 'wire:navigate.hover'];

function esEnlaceExterno(enlace) {
    try {
        const destino = new URL(enlace.getAttribute('href'), window.location.href);
        return ['http:', 'https:'].includes(destino.protocol) && destino.hostname !== window.location.hostname;
    } catch {
        return false;
    }
}

export function procesarEnlacesExternos(raiz = document) {
    raiz.querySelectorAll('a[href^="http://"], a[href^="https://"]').forEach((enlace) => {
        if (!esEnlaceExterno(enlace)) {
            return;
        }

        enlace.setAttribute('target', '_blank');
        enlace.setAttribute('rel', 'noopener noreferrer');
        ATRIBUTOS_NAVEGACION.forEach((atributo) => enlace.removeAttribute(atributo));
    });
}

let temporizadorMutaciones = null;
const observador = new MutationObserver(() => {
    clearTimeout(temporizadorMutaciones);
    temporizadorMutaciones = setTimeout(() => procesarEnlacesExternos(), 60);
});

function iniciarObservador() {
    procesarEnlacesExternos();
    observador.disconnect();
    observador.observe(document.body, { childList: true, subtree: true });
}

document.addEventListener('DOMContentLoaded', iniciarObservador);
document.addEventListener('livewire:navigated', iniciarObservador);

window.RetoIguana = Object.assign(window.RetoIguana || {}, { procesarEnlacesExternos });
