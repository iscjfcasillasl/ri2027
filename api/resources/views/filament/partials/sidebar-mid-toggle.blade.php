{{-- Botón conmutador flotante posicionado exactamente a la mitad vertical (50% Y) del Sidebar --}}
<div class="hidden lg:block select-none" aria-hidden="false">
    <button
        type="button"
        x-data="{}"
        x-on:click="$store.sidebar.isOpen ? $store.sidebar.close() : $store.sidebar.open()"
        x-bind:title="$store.sidebar.isOpen ? 'Contraer barra lateral' : 'Expandir barra lateral'"
        aria-label="Alternar barra lateral de navegación"
        class="fi-sidebar-mid-toggle fixed top-1/2 -translate-y-1/2 z-50 flex h-9 w-6 items-center justify-center rounded-r-lg shadow-lg border border-l-0 hover:w-7 transition-all duration-200 cursor-pointer"
        x-bind:style="$store.sidebar.isOpen ? 'left: 16.5rem;' : 'left: 4.5rem;'"
    >
        <!-- Ícono cuando está expandido (Flecha hacia la izquierda para contraer) -->
        <svg x-show="$store.sidebar.isOpen" class="h-4 w-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
        </svg>

        <!-- Ícono cuando está contraído en mini-rail (Flecha hacia la derecha para expandir) -->
        <svg x-show="!$store.sidebar.isOpen" x-cloak class="h-4 w-4 transition-transform duration-200" fill="none" viewBox="0 0 24 24" stroke-width="2.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
        </svg>
    </button>
</div>
