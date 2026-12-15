{{-- Parcial: Selector rápido de tema (Claro / Oscuro / Sistema) · PLA-041
     Colores exclusivamente por tokens --ri-*; conserva id y JS de plataforma. --}}
@php
    $id = $id ?? 'themeToggleBtn';
    $showLabel = $showLabel ?? false;
@endphp

<div class="theme-toggle-container relative inline-flex items-center" id="container-{{ $id }}">
    <button
        type="button"
        id="{{ $id }}"
        onclick="togglePlatformTheme()"
        class="header-icon-btn inline-flex items-center justify-center p-2 rounded-xl transition-all duration-200 focus:outline-none cursor-pointer"
        aria-label="Cambiar tema de la plataforma (Claro / Oscuro / Sistema)"
        title="Cambiar modo de tema"
    >
        {{-- Ícono Sol para Modo Claro (visible cuando dark activo) --}}
        <svg class="w-5 h-5 hidden dark:block transition-transform duration-200 hover:rotate-45 ri-text-gold" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M12 3v2.25m6.364.386l-1.591 1.591M21 12h-2.25m-.386 6.364l-1.591-1.591M12 18.75V21m-4.773-4.227l-1.591 1.591M5.25 12H3m4.227-4.773L5.636 5.636M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
        </svg>

        {{-- Ícono Luna para Modo Oscuro (visible cuando light activo) --}}
        <svg class="w-5 h-5 block dark:hidden transition-transform duration-200 hover:-rotate-12 ri-text-accent" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" d="M21.752 15.002A9.718 9.718 0 0118 15.75c-5.385 0-9.75-4.365-9.75-9.75 0-1.33.266-2.597.748-3.752A9.753 9.753 0 003 11.25C3 16.635 7.365 21 12.75 21a9.753 9.753 0 009.002-5.998z" />
        </svg>

        @if($showLabel)
            <span class="ml-2 text-xs font-semibold hidden md:inline header-text-main" id="{{ $id }}-label">
                Tema
            </span>
        @endif
    </button>
</div>
