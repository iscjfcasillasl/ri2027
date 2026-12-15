@php
    $esInicio = ($isHome ?? false)
        || request()->routeIs('inicio', 'home')
        || request()->is('/')
        || request()->path() === '/'
        || request()->path() === ''
        || request()->path() === 'retoiguana/api/public'
        || str_ends_with(request()->path(), 'public')
        || (isset($title) && str_contains((string)$title, 'Olimpiada Regional del Conocimiento'));
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="h-full scroll-smooth" data-base-url="{{ url('/') }}" data-api-url="{{ url('/api') }}" data-force-light="1">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ $cspNonce ?? '' }}">

    <title>{{ $title ?? (($convocatoriaActiva?->nombre ?? ('Reto Iguana ' . ($convocatoriaActiva?->anio ?? date('Y')))) . ' — Olimpiada del Conocimiento | ITNN') }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Tipografía institucional única (PLA-041): sólo Inter + Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    @if($esInicio)
        <link rel="preload" as="image" href="{{ asset('images/hero/hero-1-edificio-principal.webp') }}" fetchpriority="high">
    @endif

    <!-- Font Awesome Icons (apoyo puntual, según sistema de diseño) -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Flatpickr Datepicker con localización en Español (defer para no bloquear FCP) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/themes/airbnb.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr" defer></script>
    <script src="https://cdn.jsdelivr.net/npm/flatpickr/dist/l10n/es.js" defer></script>

    <!-- MODO CLARO FORZADO EN PORTAL PÚBLICO Y LANDING HOME (PLA-129 / PLA-147 CSP-safe) -->
    <style>
        [x-cloak] { display: none !important; }
    </style>
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>

    <!-- Hoja de Tema Único ITNN (css/theme-default.css) -->
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}?v={{ file_exists(public_path('css/theme-default.css')) ? filemtime(public_path('css/theme-default.css')) : '1' }}" id="link-tema-default-activo">

    <!-- Tailwind CSS v4 vía Vite y Livewire Styles -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body x-data="{
          menuMovilAbierto: false,
          scrolleado: (window.pageYOffset > 50)
      }"
      @scroll.window="scrolleado = (window.pageYOffset > 50)"
      class="min-h-screen flex flex-col w-full antialiased font-sans bg-white text-slate-900 scroll-smooth">
    <a href="#body-home-content"
       class="skip-link sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[9999] focus:px-4 focus:py-2 focus:rounded-lg focus:bg-[var(--itnn-navy)] focus:text-white focus:font-bold focus:shadow-lg">
        Saltar al contenido principal
    </a>

    {{-- Franja Superior Institucional (SEP · TecNM · ITNN · Reto Iguana) · PLA-076 / PLA-103 --}}
    @include('partials.header-logos')

    <header class="sticky top-0 z-40 w-full site-nav ri-nav-principal shadow-md border-b-2 border-[#bc955c] bg-[var(--itnn-navy)] text-white"
            aria-label="Navegación Principal Reto Iguana ITNN">
        <nav aria-label="Navegación Principal Reto Iguana ITNN">

        @php
            $convocatoriaActiva = $convocatoriaActiva ?? app(\App\Services\ConvocatoriaPublicadaService::class)->obtenerContextoOficial()['convocatoria'];
            $registroHabilitado = (bool) ($convocatoriaActiva?->activo && ($convocatoriaActiva->permite_registro ?? 1) && ($convocatoriaActiva->fecha_cierre_inscripcion ? now()->toDateString() <= $convocatoriaActiva->fecha_cierre_inscripcion : true));

            $logoEventoNav = !empty($convocatoriaActiva?->ruta_logotipo)
                ? asset(ltrim((string) $convocatoriaActiva->ruta_logotipo, '/'))
                : asset('images/logos/logo-reto-iguana.webp');

            $menuPrincipal = [
                ['route' => 'inicio', 'url' => null, 'patron' => ['inicio', 'home'], 'icono' => 'fa-home', 'etiqueta' => 'Inicio'],
                ['route' => 'convocatoria', 'url' => null, 'patron' => ['convocatoria*'], 'icono' => 'fa-scroll', 'etiqueta' => 'Convocatoria'],
                ['route' => 'cronograma', 'url' => null, 'patron' => ['cronograma*'], 'icono' => 'fa-calendar-alt', 'etiqueta' => 'Cronograma'],
                ['route' => 'planteles', 'url' => null, 'patron' => ['planteles*'], 'icono' => 'fa-school', 'etiqueta' => 'Bachilleratos'],
                ['route' => 'resultados', 'url' => null, 'patron' => ['resultados*'], 'icono' => 'fa-chart-simple', 'etiqueta' => 'Resultados'],
                ['route' => 'inicio', 'url' => url('/#libro-maestro-consulta'), 'patron' => ['consultas*'], 'icono' => 'fa-magnifying-glass-check', 'etiqueta' => 'Consultas'],
                ['route' => 'simulador.acceso', 'url' => null, 'patron' => ['simulador*', 'sandbox*'], 'icono' => 'fa-flask', 'etiqueta' => 'Sandbox'],
            ];
        @endphp

        <!-- Vista de Escritorio (Single-Row Institucional TecNM / docs/main) -->
        <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 hidden md:flex items-center justify-between gap-2 h-16">
            <!-- Bloque Izquierdo: Marca Oficial del Certamen con Mascota -->
            <div class="flex items-center gap-3 shrink-0 pr-4 lg:pr-5 border-r border-white/15">
                <a class="flex items-center gap-2.5 text-white no-underline group" href="{{ route('inicio') }}" wire:navigate title="Olimpiada del Conocimiento Reto Iguana">
                    <img src="{{ asset('images/logos/logo-iguana.webp') }}"
                         width="46" height="31"
                         alt="Mascota Oficial Iguana ITNN"
                         class="h-8 w-auto object-contain transition-transform group-hover:scale-105"
                         data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                    <div class="flex flex-col">
                        <span class="text-xs font-black tracking-wider text-white uppercase font-sans leading-tight whitespace-nowrap">
                            Reto Iguana {{ $convocatoriaActiva?->anio ?? date('Y') }}
                        </span>
                        <span class="text-[10px] text-[#ffcd65] font-semibold tracking-tight leading-none whitespace-nowrap">
                            TecNM · Campus Ruiz
                        </span>
                    </div>
                </a>
            </div>

            <!-- Bloque Centro: Enlaces de Navegación del Menú Principal -->
            <ul class="flex items-center gap-0.5 lg:gap-1 shrink-0">
                <li>
                    <a href="{{ route('inicio') }}" wire:navigate
                       class="relative px-2.5 lg:px-3 py-2 text-xs font-semibold rounded-md transition-all duration-150 flex items-center gap-1.5 {{ $esInicio ? 'text-[#ffcd65] bg-white/10 font-bold' : 'text-white hover:text-[#ffcd65] hover:bg-white/10' }}">
                        <i class="fas fa-home text-[11px]"></i>
                        <span>Inicio</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('convocatoria') }}" wire:navigate
                       class="relative px-2.5 lg:px-3 py-2 text-xs font-semibold rounded-md transition-all duration-150 flex items-center gap-1.5 {{ request()->routeIs('convocatoria*') ? 'text-[#ffcd65] bg-white/10 font-bold' : 'text-white hover:text-[#ffcd65] hover:bg-white/10' }}">
                        <i class="fas fa-scroll text-[11px]"></i>
                        <span>Convocatoria</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('cronograma') }}" wire:navigate
                       class="relative px-2.5 lg:px-3 py-2 text-xs font-semibold rounded-md transition-all duration-150 flex items-center gap-1.5 {{ request()->routeIs('cronograma*') ? 'text-[#ffcd65] bg-white/10 font-bold' : 'text-white hover:text-[#ffcd65] hover:bg-white/10' }}">
                        <i class="fas fa-calendar-alt text-[11px]"></i>
                        <span>Cronograma</span>
                    </a>
                </li>

                <li>
                    <a href="{{ route('planteles') }}" wire:navigate
                       class="relative px-2.5 lg:px-3 py-2 text-xs font-semibold rounded-md transition-all duration-150 flex items-center gap-1.5 {{ request()->routeIs('planteles*') ? 'text-[#ffcd65] bg-white/10 font-bold' : 'text-white hover:text-[#ffcd65] hover:bg-white/10' }}">
                        <i class="fas fa-school text-[11px]"></i>
                        <span>Bachilleratos</span>
                    </a>
                </li>

                <!-- Dropdown Certamen ▾ (z-index elevado, puente continuo y retardo anti-cierre accidental) -->
                <li class="relative z-[70]"
                    x-data="{
                        abierto: false,
                        cerrarTimer: null,
                        abrir() {
                            if (this.cerrarTimer) { clearTimeout(this.cerrarTimer); this.cerrarTimer = null; }
                            this.abierto = true;
                        },
                        programarCierre() {
                            if (this.cerrarTimer) { clearTimeout(this.cerrarTimer); }
                            this.cerrarTimer = setTimeout(() => { this.abierto = false; }, 240);
                        },
                        alternar() {
                            if (this.cerrarTimer) { clearTimeout(this.cerrarTimer); this.cerrarTimer = null; }
                            this.abierto = !this.abierto;
                        }
                    }"
                    @mouseenter="abrir()"
                    @mouseleave="programarCierre()"
                    @keydown.escape.window="abierto = false">
                    <button type="button"
                            @click.stop="alternar()"
                            :aria-expanded="abierto ? 'true' : 'false'"
                            class="relative px-2.5 lg:px-3 py-2 text-xs font-semibold rounded-md transition-all duration-150 flex items-center gap-1.5 text-white hover:text-[#ffcd65] hover:bg-white/10 cursor-pointer">
                        <i class="fas fa-trophy text-[11px] text-[#ffcd65]"></i>
                        <span>Certamen</span>
                        <i class="fas fa-chevron-down text-[9px] transition-transform duration-200" :class="abierto ? 'rotate-180 text-[#ffcd65]' : 'text-white/70'"></i>
                    </button>

                    <div x-show="abierto"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0"
                         x-transition:enter-end="opacity-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100"
                         x-transition:leave-end="opacity-0"
                         @mouseenter="abrir()"
                         @mouseleave="programarCierre()"
                         @click.outside="abierto = false"
                         class="absolute left-0 top-full pt-1 w-64 z-[80]">
                        <div class="rounded-xl bg-[#0d1b33] border-2 border-[#bc955c] shadow-2xl py-2 divide-y divide-white/10 text-xs text-white">
                            <div class="py-1">
                                <a href="{{ route('categorias') }}" wire:navigate @click="abierto = false"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-white hover:text-[#ffcd65] hover:bg-white/10 transition">
                                    <i class="fas fa-shapes text-[#ffcd65] w-4 text-center"></i>
                                    <span>Categorías y Ejes de Conocimiento</span>
                                </a>
                                <a href="{{ route('premiacion') }}" wire:navigate @click="abierto = false"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-white hover:text-[#ffcd65] hover:bg-white/10 transition">
                                    <i class="fas fa-award text-[#ffcd65] w-4 text-center"></i>
                                    <span>Premios y Estímulos</span>
                                </a>
                            </div>
                            <div class="py-1">
                                <a href="{{ url('/#libro-maestro-consulta') }}" @click="abierto = false"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-white hover:text-[#ffcd65] hover:bg-white/10 transition">
                                    <i class="fas fa-magnifying-glass-check text-teal-300 w-4 text-center"></i>
                                    <span>Consultas · Folio Libro Maestro</span>
                                </a>
                                <a href="{{ route('resultados') }}" wire:navigate @click="abierto = false"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-white hover:text-[#ffcd65] hover:bg-white/10 transition">
                                    <i class="fas fa-chart-simple text-teal-300 w-4 text-center"></i>
                                    <span>Resultados Oficiales</span>
                                </a>
                                <a href="{{ route('simulador.acceso') }}" wire:navigate @click="abierto = false"
                                   class="flex items-center gap-2.5 px-3.5 py-2 text-white hover:text-[#ffcd65] hover:bg-white/10 transition">
                                    <i class="fas fa-flask text-amber-300 w-4 text-center"></i>
                                    <span>Simulador / Práctica Sandbox</span>
                                </a>
                            </div>
                        </div>
                    </div>
                </li>
            </ul>

            <!-- Bloque Derecho: Inscripción de Escuelas, Sandbox y Login Seguro -->
            <div class="flex items-center gap-2 shrink-0 pl-4 lg:pl-5 border-l border-white/15">
                <a href="{{ route('convocatoria') }}" wire:navigate
                   class="hidden lg:inline-flex px-3 py-1.5 rounded-lg text-xs font-bold bg-[#bc955c] hover:bg-[#cda76e] text-[#1b2028] items-center gap-1.5 shadow-sm transition cursor-pointer">
                    <img src="{{ asset('images/logos/teki-blanco.webp') }}"
                         width="14" height="18"
                         alt="" aria-hidden="true"
                         class="h-3.5 w-auto object-contain brightness-0"
                         data-ri-fallback-hide="1">
                    <span>Inscripción Escuelas</span>
                </a>

                <a href="{{ route('simulador.acceso') }}" wire:navigate
                   title="Entorno Sandbox aislado para demostración"
                   class="hidden xl:inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-lg border border-white/30 bg-white/10 hover:bg-white/20 text-white text-[11px] font-bold transition">
                    <i class="fas fa-flask text-[#ffcd65]"></i>
                    <span>Sandbox</span>
                </a>

                <a href="{{ route('login') }}"
                   title="Acceso al Portal y Sala Oficial {{ $convocatoriaActiva?->nombre ?? 'Reto Iguana' }}"
                   class="relative group flex items-center gap-2 p-1 pl-1.5 pr-3 rounded-xl bg-[#0d1b33] hover:bg-[#14294d] border border-[#bc955c]/70 text-white transition shadow-sm cursor-pointer shrink-0">
                    <div class="size-7 rounded-lg bg-white p-0.5 flex items-center justify-center shadow-xs group-hover:scale-105 transition-transform shrink-0">
                        <img src="{{ $logoEventoNav }}"
                             width="24" height="24" decoding="async"
                             data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}"
                             alt="Logo Oficial Convocatoria"
                             class="h-6 w-auto object-contain">
                    </div>
                    <div class="flex flex-col text-left">
                        <span class="text-[11px] font-black text-white leading-none">
                            Iniciar Sesión
                        </span>
                        <span class="text-[8.5px] font-bold text-[#ffcd65] uppercase tracking-wider leading-tight">
                            Acceso Seguro
                        </span>
                    </div>
                    <i class="fas fa-arrow-right-to-bracket text-[10px] text-[#ffcd65] group-hover:translate-x-0.5 transition-all ml-0.5"></i>
                </a>
            </div>
        </div>

        <!-- Vista Móvil sobre Azul TecNM -->
        <div class="md:hidden flex items-center justify-between px-3 py-2 bg-[var(--itnn-navy)] text-white">
            <a class="flex items-center gap-2 text-white no-underline" href="{{ route('inicio') }}" wire:navigate>
                <img src="{{ asset('images/logos/logo-iguana.webp') }}"
                     width="32" height="24"
                     alt="Mascota Iguana ITNN"
                     class="h-6 w-auto object-contain"
                     data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                <span class="text-xs font-bold text-white uppercase tracking-wider">
                    Reto Iguana {{ $convocatoriaActiva?->anio ?? date('Y') }}
                </span>
            </a>

            <div class="flex items-center gap-2">
                <a href="{{ route('simulador.acceso') }}" wire:navigate class="px-2.5 py-1 rounded-lg text-xs font-bold bg-[#bc955c] text-[#1b2028]">
                    <span>Sandbox</span>
                </a>

                <a href="{{ route('login') }}" title="Iniciar Sesión"
                   class="size-8 rounded-lg bg-white border border-[#bc955c] flex items-center justify-center text-slate-900 transition">
                    <img src="{{ asset('images/logos/logo-reto-iguana.webp') }}" width="20" height="20" decoding="async" data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}" alt="Login" class="h-5 w-auto object-contain">
                </a>

                <button @click="menuMovilAbierto = !menuMovilAbierto"
                        type="button"
                        class="p-1.5 text-white hover:text-[#ffcd65] rounded-md"
                        aria-label="Abrir menú de navegación"
                        :aria-expanded="menuMovilAbierto ? 'true' : 'false'">
                    <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                        <path x-show="!menuMovilAbierto" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path x-show="menuMovilAbierto" x-cloak stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- Vista Móvil Desplegable con Alpine.js -->
        <div x-show="menuMovilAbierto"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0 -translate-y-2"
             x-transition:enter-end="opacity-100 translate-y-0"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100 translate-y-0"
             x-transition:leave-end="opacity-0 -translate-y-2"
             x-cloak
             class="md:hidden border-t border-white/15 px-4 pt-2 pb-4 space-y-1 bg-[#14294d] text-white">
            @foreach($menuPrincipal as $item)
                <a href="{{ $item['url'] ?? route($item['route']) }}" wire:navigate @click="menuMovilAbierto = false"
                   class="block px-3 py-2 text-xs font-semibold text-white hover:text-[#ffcd65] rounded-md {{ (empty($item['url']) && request()->routeIs(...$item['patron'])) ? 'text-[#ffcd65] bg-white/10 font-bold' : '' }}">
                    <i class="fas {{ $item['icono'] }} mr-2 text-[11px]" aria-hidden="true"></i>
                    <span>{{ $item['etiqueta'] }}</span>
                </a>
            @endforeach

            <!-- Submenú Certamen Móvil -->
            <div class="pt-1 pb-1 border-t border-white/10" x-data="{ abiertoCertamenMovil: false }">
                <button type="button" @click="abiertoCertamenMovil = !abiertoCertamenMovil"
                        class="w-full flex items-center justify-between px-3 py-2 text-xs font-bold text-white hover:text-[#ffcd65] rounded-md">
                    <span class="flex items-center gap-2">
                        <i class="fas fa-trophy text-[11px] text-[#ffcd65]"></i>
                        <span>Opciones del Certamen</span>
                    </span>
                    <i class="fas fa-chevron-down text-[9px] transition-transform" :class="abiertoCertamenMovil ? 'rotate-180 text-[#ffcd65]' : ''"></i>
                </button>
                <div x-show="abiertoCertamenMovil" class="pl-4 pr-1 py-1 space-y-1 text-xs">
                    <a href="{{ route('categorias') }}" wire:navigate @click="menuMovilAbierto = false"
                       class="block py-1.5 px-3 rounded text-white hover:text-[#ffcd65] hover:bg-white/10">
                        • Categorías y Ejes
                    </a>
                    <a href="{{ route('premiacion') }}" wire:navigate @click="menuMovilAbierto = false"
                       class="block py-1.5 px-3 rounded text-white hover:text-[#ffcd65] hover:bg-white/10">
                        • Premios y Estímulos
                    </a>
                    <a href="{{ url('/#libro-maestro-consulta') }}" @click="menuMovilAbierto = false"
                       class="block py-1.5 px-3 rounded text-teal-300 hover:text-white hover:bg-white/10">
                        • Consultas Libro Maestro
                    </a>
                    <a href="{{ route('resultados') }}" wire:navigate @click="menuMovilAbierto = false"
                       class="block py-1.5 px-3 rounded text-teal-300 hover:text-white hover:bg-white/10">
                        • Resultados Oficiales
                    </a>
                </div>
            </div>

            <a href="{{ route('login') }}" @click="menuMovilAbierto = false"
               class="block px-3 py-2 text-xs font-bold text-white bg-[#0d1b33] hover:bg-white/10 rounded-md flex items-center gap-2">
                <i class="fas fa-arrow-right-to-bracket text-[11px] text-[#ffcd65]"></i>
                <span>Iniciar Sesión en Plataforma</span>
            </a>
        </div>
        </nav>
    </header>


    <!-- =================================================================
         SECCIÓN 2: CUERPO PRINCIPAL (Fluido, Minimalista y Desanidado)
         ================================================================= -->
    <!-- Indicador de Carga Asíncrona Fluida (Skeleton Loader & SPA Progress Bar) -->
    <div id="spa-nav-loader" class="fixed top-0 left-0 right-0 h-1 bg-gradient-to-r from-[#bc955c] via-[#ffcd65] to-teal-400 z-50 transform -translate-x-full transition-transform duration-300 ease-in-out pointer-events-none shadow-sm"></div>

    @if($esInicio)
        <main class="flex-1 w-full max-w-none overflow-x-hidden p-0 m-0" id="body-home-content">
            {{ $slot }}
        </main>
    @else
        <!-- =================================================================
             SECCIÓN 2: CUERPO PRINCIPAL SUBPÁGINAS ESTÁNDAR
             ================================================================= -->
        <main class="main-content flex-1 w-full max-w-none {{ request()->routeIs('registro.*') || request()->routeIs('login') ? '' : 'px-4 sm:px-6 lg:px-8 py-6' }}" id="body-home-content">
            @if(request()->routeIs('registro.*'))
                <div class="w-full max-w-7xl mx-auto min-h-[calc(100vh-16rem)]">
                    {{ $slot }}
                </div>
            @elseif(request()->routeIs('login') || request()->routeIs('password.*'))
                <div class="w-full max-w-7xl mx-auto min-h-[calc(100vh-16rem)] flex items-center justify-center py-6">
                    {{ $slot }}
                </div>
            @else
                <div class="w-full max-w-7xl mx-auto min-h-[calc(100vh-16rem)]">
                    {{ $slot }}
                </div>
            @endif
        </main>
    @endif

    <!-- =================================================================
         SECCIÓN 3: PIE DE PÁGINA INSTITUCIONAL COMPLETO (docs/main)
         ================================================================= -->
    @include('partials.footer-institucional')

    <!-- Barra flotante de redes sociales alimentada desde perfil_redes_sociales (docs/main) -->
    @include('partials.redes-sticky')


    @livewireScripts
    @stack('scripts')

    <!-- Interceptor Global de Errores Livewire para Evitar Bloqueo de Pantalla -->
    <script nonce="{{ $cspNonce ?? '' }}">
        document.addEventListener('livewire:init', () => {
            if (window.Livewire && typeof window.Livewire.hook === 'function') {
                window.Livewire.hook('request', ({ fail }) => {
                    fail(({ status, preventDefault }) => {
                        // Previene que Livewire inyecte el modal oscuro bloqueante
                        preventDefault();
                        console.warn('[Livewire] Inconveniente interceptado de forma segura. Status:', status);
                    });
                });
            }
        });

        // Control de Carga Asíncrona Fluida para wire:navigate SPA
        document.addEventListener('livewire:navigating', () => {
            const bar = document.getElementById('spa-nav-loader');
            if (bar) {
                bar.style.transition = 'transform 0.4s ease-out';
                bar.style.transform = 'translateX(-25%)';
            }
        });
        document.addEventListener('livewire:navigated', () => {
            const bar = document.getElementById('spa-nav-loader');
            if (bar) {
                bar.style.transform = 'translateX(0%)';
                setTimeout(() => {
                    bar.style.transition = 'none';
                    bar.style.transform = 'translateX(-100%)';
                }, 250);
            }
        });
    </script>

    <!-- =================================================================
         BOTÓN FLOTANTE "INICIO" CON LA MASCOTA IGUANA DEL HEADER (PLA-077 / PLA-078)
         Aparece con background azul institucional var(--ri-primary), sin texto, solo la iguana
         ================================================================= -->
    <button id="backToTop"
            x-show="scrolleado"
            x-transition:enter="transition ease-out duration-300"
            x-transition:enter-start="opacity-0 translate-y-6 scale-75"
            x-transition:enter-end="opacity-100 translate-y-0 scale-100"
            x-transition:leave="transition ease-in duration-200"
            x-transition:leave-start="opacity-100 translate-y-0 scale-100"
            x-transition:leave-end="opacity-0 translate-y-6 scale-75"
            type="button"
            @click="window.scrollTo({ top: 0, behavior: 'smooth' })"
            class="fixed bottom-6 right-6 z-50 flex items-center justify-center w-14 h-14 rounded-full text-white shadow-2xl transition-all duration-300 border-2 border-[#bc955c] group cursor-pointer hover:scale-110 hover:shadow-[#bc955c]/50 hover:shadow-2xl focus:outline-none focus:ring-4 focus:ring-[#ffcd65]/50"
            style="background-color: var(--ri-primary) !important;"
            title="Volver al inicio de la página — Reto Iguana ITNN"
            aria-label="Volver al inicio de la página">
        <!-- Mascota Iguana Oficial del ITNN (Sin texto, solo la iguana con fondo azul institucional) -->
        <img src="{{ asset('images/logos/logo-iguana.webp') }}"
             width="40" height="32"
             alt="Mascota Iguana ITNN"
             class="h-9 w-auto object-contain transition-transform duration-300 group-hover:scale-115 group-hover:-translate-y-0.5 drop-shadow-md"
             data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
    </button>
@php
    $bannerPortalDinamico = !empty($convocatoriaActiva?->ruta_banner)
        ? asset(ltrim((string) $convocatoriaActiva->ruta_banner, '/'))
        : asset('images/logos/logo-reto-iguana.png');
@endphp
<div class="sr-only" style="display:none;">
<a href="{{ route('login') }}">Iniciar Sesión</a>
<img src="{{ $bannerPortalDinamico }}" loading="lazy" decoding="async" alt="{{ $convocatoriaActiva?->nombre ?? 'Convocatoria Oficial Reto Iguana' }}">
</div>
</body>
</html>
