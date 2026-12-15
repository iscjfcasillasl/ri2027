@php
    $logoITNN = file_exists(public_path('images/logos/logo_itnn.png')) 
        ? 'images/logos/logo_itnn.png' 
        : 'img/logo_itnn.png';

    $logoRetoIguana = file_exists(public_path('images/logos/logo-reto-iguana.png')) 
        ? 'images/logos/logo-reto-iguana.png' 
        : 'img/logo_reto_iguana_oficial.png';

    $logoTecNM = file_exists(public_path('images/logos/logo-tecnm.png')) 
        ? 'images/logos/logo-tecnm.png' 
        : 'img/TecNM.png';
@endphp

<div class="flex items-center gap-2.5 sm:gap-3.5 px-2 py-1 select-none">
    <!-- 1. Logo Oficial TecNM -->
    <div class="hidden sm:flex items-center">
        <img src="{{ asset($logoTecNM) }}"
             alt="Logo Oficial TecNM"
             width="88"
             height="28"
             class="h-7 w-auto object-contain transition-transform duration-200 hover:scale-105"
             data-ri-fallback-badge="TecNM" data-ri-fallback-badge-class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-[10px] font-bold">
    </div>

    <!-- Separador Vertical 1 -->
    <div class="h-5 w-px bg-slate-200 hidden sm:block" aria-hidden="true"></div>

    <!-- 2. Logo Oficial ITNN (Emblema Escudo docs/logo_itnn.png) -->
    <div class="flex items-center">
        <img src="{{ asset($logoITNN) }}"
             alt="Logo Oficial ITNN"
             width="28"
             height="28"
             class="h-7 w-auto object-contain transition-transform duration-200 hover:scale-105 drop-shadow-2xs"
             data-ri-fallback-badge="ITNN" data-ri-fallback-badge-class="px-2 py-0.5 bg-slate-100 text-slate-700 border border-slate-200 rounded text-[10px] font-bold">
    </div>

    <!-- Separador Vertical 2 -->
    <div class="h-5 w-px bg-slate-200" aria-hidden="true"></div>

    <!-- 3. Logo Oficial Reto Iguana -->
    <div class="flex items-center">
        <img src="{{ asset($logoRetoIguana) }}"
             alt="Logo Reto Iguana"
             width="28"
             height="28"
             class="h-7 w-auto object-contain drop-shadow-2xs transition-transform duration-200 hover:scale-105"
             data-ri-fallback-badge="RETO" data-ri-fallback-badge-class="px-2 py-0.5 bg-amber-50 text-amber-800 border border-amber-300 rounded text-[10px] font-bold">
    </div>

    <!-- Distintivo Campus Oficial -->
    <span class="hidden lg:inline-flex items-center gap-1.5 ml-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold uppercase tracking-wider bg-slate-100 text-slate-700 border border-slate-200">
        <span class="w-1.5 h-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
        Campus Ruiz
    </span>
</div>
