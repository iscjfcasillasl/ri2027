@php
    use Illuminate\Support\Facades\DB;

    $authUserLayout = auth('web')->user() ?? auth('api')->user();
    $curpLayout = is_object($authUserLayout) ? (string) ($authUserLayout->curp ?? '') : '';
    $prefUsuarioLayout = null;
    if ($curpLayout !== '') {
        try {
            $prefUsuarioLayout = DB::table('vw_preferencias_usuario_detalle')
                ->where('curp', $curpLayout)
                ->first();
        } catch (\Throwable) {
            $prefUsuarioLayout = null;
        }
    }

    $temaRawLayout = strtolower(trim((string) ($prefUsuarioLayout?->codigo_modo_tema ?? ($authUserLayout?->theme_mode ?? 'light'))));
    $temaUsuarioLayout = in_array($temaRawLayout, ['light', 'dark', 'system'], true) ? $temaRawLayout : 'light';
    $esOscuroInicial = $temaUsuarioLayout === 'dark';
    $sidebarColapsadoInicial = (bool) ($prefUsuarioLayout?->sidebar_colapsado ?? false);
@endphp
<!DOCTYPE html>
<html lang="es"
    class="h-full{{ $esOscuroInicial ? ' dark' : '' }}{{ $sidebarColapsadoInicial ? ' sidebar-is-collapsed' : '' }}"
    data-user-theme="{{ $temaUsuarioLayout }}"
    data-user-curp="{{ $curpLayout }}"
    data-sidebar-collapsed="{{ $sidebarColapsadoInicial ? '1' : '0' }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="csp-nonce" content="{{ $cspNonce ?? '' }}">
    <title>@yield('title', 'Dashboard') — Ciencias Básicas ITNN | Reto Iguana</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Tipografías institucionales autohospedadas (PLA-041 / SPEC-003): Inter + Montserrat -->
    <link rel="stylesheet" href="{{ asset('css/fonts-locales.css') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- KaTeX cargado bajo demanda por módulo mediante DashboardShell.cargarKaTeX() (PLA-124) -->
    <!-- Chart.js diferido para gráficas de diagnóstico situacional y reporte pedagógico (PLA-140) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.6/dist/chart.umd.min.js" defer></script>
    <!-- Componente Oficial Predeterminado SEPOMEX Unificado (PLA-148) -->
    <script src="{{ asset('js/core/sepomex-unificado.js') }}" defer></script>
    <!-- Kit UI Global SPEC-003: Drag & Drop de Imágenes y Protección de Formularios -->
    <script src="{{ asset('js/core/ri-image-dropzone.js') }}" defer></script>
    <script src="{{ asset('js/core/ri-form-guard.js') }}" defer></script>

    <!-- Tailwind CSS v4 vía Vite y Tema Institucional Unificado (tokens + componentes) -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @include('partials.estilos-paleta-convocatoria')
    <link rel="stylesheet" href="{{ asset('css/estudio-visual-v34.css') }}?v={{ file_exists(public_path('css/estudio-visual-v34.css')) ? filemtime(public_path('css/estudio-visual-v34.css')) : '1' }}">
    <link rel="stylesheet" href="{{ asset('css/publicaciones-v34.css') }}?v={{ file_exists(public_path('css/publicaciones-v34.css')) ? filemtime(public_path('css/publicaciones-v34.css')) : '1' }}">

    <!-- SCRIPT ANTI-FOUC DESACOPLADO CSP-SAFE (PLA-147) -->
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>

    @yield('styles')

    <style>
        /* =====================================================================
           ESTRUCTURA DEL SHELL DEL DASHBOARD — PLA-041
           La identidad visual (colores, tipografía, tarjetas, botones y tablas)
           vive en `tokens.css` + `themes/theme-default.css`. Este bloque sólo
           conserva el layout estructural del sidebar/header, el colapso, las
           transiciones y los z-index. Prohibido añadir aquí colores literales.
           ===================================================================== */

        /* Dimensiones de navegación (mismos valores que tokens.css; respaldo
           local por si el bundle del tema aún no está compilado). */
        :root {
            --sidebar-expanded-w: 296px;
            --sidebar-collapsed-w: 70px;
            --sidebar-actual-width: var(--sidebar-expanded-w);
        }

        html { height: 100%; }
        body {
            min-height: 100vh;
            min-height: 100dvh;
            display: flex;
            overflow-x: hidden;
            overflow-y: auto;
        }

        /* Sidebar institucional anclado por debajo del Header (64px) */
        .sidebar-institucional {
            position: fixed !important;
            top: 4rem !important;
            bottom: 0 !important;
            left: 0 !important;
            height: calc(100vh - 4rem) !important;
            height: calc(100dvh - 4rem) !important;
            max-height: calc(100vh - 4rem) !important;
            width: var(--sidebar-actual-width);
            z-index: 45 !important;
            overflow: visible !important;
        }

        .sidebar-nav-container {
            height: 100% !important;
            overflow-y: auto !important;
            overflow-x: hidden !important;
        }

        #sidebarCenterToggle {
            position: absolute !important;
            top: 50% !important;
            transform: translateY(-50%) !important;
            right: -14px !important;
            width: 30px !important;
            min-width: 30px !important;
            max-width: 30px !important;
            height: 30px !important;
            min-height: 30px !important;
            max-height: 30px !important;
            border-radius: 9999px !important;
            aspect-ratio: 1 / 1 !important;
            flex-shrink: 0 !important;
            display: flex !important;
            align-items: center !important;
            justify-content: center !important;
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.25) !important;
            z-index: 60 !important;
            box-sizing: border-box !important;
        }

        /* Estructura principal desplazada por header + sidebar */
        .main-wrap {
            margin-left: var(--sidebar-actual-width);
            margin-top: 4rem;
            flex: 1;
            min-height: calc(100vh - 4rem);
            min-height: calc(100dvh - 4rem);
            display: flex;
            flex-direction: column;
            width: calc(100% - var(--sidebar-actual-width));
            transition: margin-left 0.3s cubic-bezier(0.4, 0, 0.2, 1), width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            overflow-y: auto;
            overflow-x: hidden;
        }

        /* Barra superior fija a ancho completo con líneas suaves delimitadoras (PLA-099) */
        .topbar-header {
            height: 4rem;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            width: 100%;
            z-index: 50;
            display: flex;
            align-items: center;
            justify-content: space-between;
            border-bottom: 1px solid var(--ri-border-subtle, rgba(226, 232, 240, 0.85));
            box-shadow: 0 1px 3px rgba(0, 0, 0, 0.02);
        }

        .sidebar-brand-header {
            width: var(--sidebar-actual-width);
            transition: width 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            border-right: 1px solid var(--ri-border-subtle, rgba(226, 232, 240, 0.85));
            height: 100%;
            display: flex;
            align-items: center;
        }

        .sidebar-institucional {
            border-right: 1px solid var(--ri-border-subtle, rgba(226, 232, 240, 0.85));
        }

        html.dark .topbar-header,
        html.dark .sidebar-brand-header,
        html.dark .sidebar-institucional {
            border-color: rgba(51, 65, 85, 0.65) !important;
        }

        .sidebar-category-header {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 0.75rem;
            margin-top: 0.5rem;
        }

        .main-content {
            padding: 20px 24px;
            flex: 1;
        }

        /* =====================================================================
           ESTADOS DEL SIDEBAR: EXPANDIDO vs. COLAPSADO (sólo estructura)
           ===================================================================== */
        html.sidebar-is-collapsed {
            --sidebar-actual-width: var(--sidebar-collapsed-w);
        }

        html.sidebar-is-collapsed .sidebar-institucional {
            width: var(--sidebar-collapsed-w) !important;
        }

        html.sidebar-is-collapsed .sidebar-text-expand {
            display: none !important;
        }

        html.sidebar-is-collapsed #toggleChevronLeft {
            display: none !important;
        }

        html.sidebar-is-collapsed #toggleChevronRight {
            display: block !important;
        }

        html.sidebar-is-collapsed .nav-link-btn {
            justify-content: center !important;
            padding-left: 0.5rem !important;
            padding-right: 0.5rem !important;
        }

        /* Modo colapsado: el submenú se despliega DEBAJO del icono padre, en el
           mismo formato compacto (sólo iconos + tooltip nativo), sin paneles
           flotantes que tapen el contenido ni dependan del hover. */
        html.sidebar-is-collapsed .submenu-accordion:not(.hidden) {
            display: flex !important;
            flex-direction: column;
            align-items: center;
            margin: 0.25rem 0 0.5rem !important;
            padding: 0.25rem 0 !important;
            border-left: 0 !important;
            gap: 0.25rem;
        }

        html.sidebar-is-collapsed .submenu-accordion .submenu-item {
            justify-content: center !important;
            width: 2.75rem !important;
            padding: 0.55rem 0 !important;
            border-radius: 10px !important;
            border-left: 0 !important;
        }

        html.sidebar-is-collapsed .submenu-accordion .submenu-label {
            display: none !important;
        }

        /* Tooltips en modo colapsado */
        html.sidebar-is-collapsed .nav-group-item:hover .sidebar-tooltip,
        html.sidebar-is-collapsed .nav-link-btn:focus .sidebar-tooltip {
            display: block !important;
            opacity: 1 !important;
        }

        /* Al abrir un submenú, se oculta el tooltip del padre para no taparlo. */
        html.sidebar-is-collapsed .nav-group-item.submenu-open .sidebar-tooltip {
            display: none !important;
        }

        /* Responsive Mobile (< 768px) */
        @media (max-width: 767px) {
            body {
                --sidebar-actual-width: 0px;
            }
            .sidebar-brand-header {
                width: auto !important;
                border-right: none !important;
            }
            .sidebar-institucional {
                transform: translateX(-100%);
                width: var(--sidebar-expanded-w) !important;
            }
            .sidebar-institucional.mobile-open {
                transform: translateX(0);
            }
            .main-wrap {
                margin-left: 0 !important;
                width: 100% !important;
            }
            #sidebarCenterToggle {
                display: none !important;
            }
        }

        /* Diálogo global accesible: sólo comportamiento; la tarjeta usa ri-card */
        .modal-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: var(--ri-overlay);
            backdrop-filter: blur(4px);
            z-index: 200;
            align-items: center;
            justify-content: center;
        }
        .modal-overlay.show { display: flex; }

        /* Scrollbar del sidebar (medidas; el color lo define el tema) */
        .custom-scrollbar::-webkit-scrollbar { width: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }

        /* Skeleton Loader para Cargas Asíncronas */
        .skeleton-pulse {
            animation: skeleton-pulse 1.5s ease-in-out infinite;
        }
        @keyframes skeleton-pulse {
            0%, 100% { opacity: 0.4; }
            50% { opacity: 0.8; }
        }
    </style>
</head>
@php
    $authUserBody = auth('web')->user() ?? auth('api')->user();
    $jwtTokenBody = session('jwt_token');
    $jwtCurpBody = session('jwt_token_curp');
    if ($authUserBody && (!$jwtTokenBody || $jwtCurpBody !== $authUserBody->curp)) {
        try {
            $jwtTokenBody = \Tymon\JWTAuth\Facades\JWTAuth::fromUser($authUserBody);
            session([
                'jwt_token' => $jwtTokenBody,
                'jwt_token_curp' => $authUserBody->curp,
            ]);
        } catch (\Throwable $e) {}
    }
    $userPayloadBody = $authUserBody ? [
        'curp' => $authUserBody->curp,
        'name' => $authUserBody->name,
        'email' => $authUserBody->email,
        'role' => [
            'id' => $authUserBody->codigo_rol,
            'name' => $authUserBody->codigo_rol,
            'nombre' => $authUserBody->rol_etiqueta,
        ],
        'rol_etiqueta' => $authUserBody->rol_etiqueta,
    ] : null;
@endphp
<body id="riDashboardBody"
      class="antialiased selection:bg-amber-400 selection:text-slate-900"
      data-api-url="{{ url('/api') }}"
      data-base-url="{{ url('/') }}"
      @if($jwtTokenBody) data-jwt-token="{{ $jwtTokenBody }}" @endif
      @if($userPayloadBody) data-user-json='@json($userPayloadBody)' @endif>

    <!-- =====================================================================
         1. BARRA SUPERIOR INSTITUCIONAL (Header Fijo a Ancho Completo)
         ===================================================================== -->
    <header class="topbar-header">
        <!-- Izquierda: Encabezado Institucional del Sidebar + Título / Breadcrumb -->
        <div class="flex items-center h-full">
            <!-- 1. Encabezado Institucional del Sidebar (Logo ampliado y sin fondo · PLA-140) -->
            <div class="sidebar-brand-header h-full flex items-center px-3.5 overflow-hidden shrink-0">
                <a href="{{ route('inicio') }}" class="flex items-center gap-3 w-full">
                    <img src="{{ asset('images/logos/logo-reto-iguana.webp') }}" alt="Reto Iguana ITNN"
                        class="w-14 h-14 sm:w-16 sm:h-16 object-contain shrink-0 bg-transparent border-0 shadow-none"
                        data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}" />
                    <div class="sidebar-text-expand flex flex-col overflow-hidden transition-opacity duration-200">
                        <span class="header-brand-title font-display font-black text-base tracking-wider uppercase leading-none">Reto Iguana</span>
                        <span class="header-text-sec text-[10px] font-bold uppercase tracking-wider mt-1 truncate">TecNM | Norte Nayarit</span>
                    </div>
                </a>
            </div>

            <!-- Título del Módulo / Breadcrumb -->
            <div class="flex items-center gap-3 px-4 sm:px-6">
                <button 
                    type="button" 
                    id="mobileMenuBtn"
                    data-sidebar-mobile-toggle="1"
                    class="header-icon-btn md:hidden p-2 rounded-xl transition focus:outline-none focus:ring-2 focus:ring-amber-400 cursor-pointer"
                    aria-label="Abrir menú lateral de navegación"
                >
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                    </svg>
                </button>

                <div>
                    <h2 class="header-text-main text-base font-extrabold tracking-tight flex items-center gap-2" id="topbarModuleTitle">
                        @yield('topbar-title', 'Plataforma Reto Iguana')
                    </h2>
                </div>
            </div>
        </div>

        <!-- Derecha: Conmutador de Modo Claro/Oscuro + Avatar y Menú de Usuario -->
        <div class="flex items-center gap-3 px-4 sm:px-6">
            <!-- Toggle de Tema Claro/Oscuro -->
            @include('partials.theme-toggle')

            <!-- Menú Desplegable con Avatar Dinámico (Género/Iniciales) -->
            @include('partials.user-dropdown-menu')
        </div>
    </header>

    <!-- =====================================================================
         2. MENÚ SIDEBAR COLAPSABLE (Inicia por debajo del Header)
         ===================================================================== -->
    @include('partials.dashboard-sidebar')

    <!-- =====================================================================
         3. CONTENEDOR PRINCIPAL
         ===================================================================== -->
    <div class="main-wrap" id="mainWrap">

        <!-- =================================================================
             3. CONTENIDO PRINCIPAL ASÍNCRONO (#mainContent)
             ================================================================= -->
        <main class="main-content" id="mainContent" role="main">
            @php
                $rbacShellService = app(\App\Services\Rbac\RbacAutorizacionService::class);
                $shellUser = auth('web')->user() ?? auth('api')->user();
                $enSimulacionRbac = $rbacShellService->estaEnModoSimulacion();
                $rolSimuladoActual = $enSimulacionRbac ? $rbacShellService->obtenerRolEfectivo($shellUser) : null;
                $ambitoSimuladoActual = $enSimulacionRbac ? $rbacShellService->obtenerAmbitoEfectivo($shellUser, $rolSimuladoActual) : null;
            @endphp

            @if($enSimulacionRbac)
                <div id="rbacSimulationBanner" class="mb-5 rounded-2xl border border-amber-300 bg-amber-50/90 dark:bg-amber-950/40 dark:border-amber-700/80 px-4 py-3 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <span class="px-2.5 py-1 rounded-lg bg-amber-500 text-slate-950 text-[11px] font-black uppercase tracking-wider shrink-0">
                            MODO SIMULACIÓN · SOLO LECTURA
                        </span>
                        <div class="text-xs text-slate-800 dark:text-amber-100">
                            Visualizando interfaz como <strong class="font-black">{{ $rolSimuladoActual }}</strong>
                            (Ámbito: <span class="font-mono font-bold">{{ $ambitoSimuladoActual }}</span>) ·
                            Sesión real protegida: <span class="font-mono font-bold">{{ $shellUser?->curp }}</span>
                        </div>
                    </div>
                    <button
                        type="button"
                        id="rbacRestoreProfileBtn"
                        data-detener-simulacion-url="{{ url('/institucional/detener-simulacion') }}"
                        class="px-3 py-1.5 rounded-xl bg-slate-900 text-white hover:bg-teal-700 text-xs font-bold transition shrink-0 cursor-pointer"
                    >
                        Restaurar Perfil Real (Super Admin)
                    </button>
                </div>
            @endif

            <!-- Skeleton Loader Transitorio (visible durante cargas asíncronas) -->
            <div id="mainContentSkeleton" class="hidden space-y-4">
                <div class="h-8 w-64 bg-slate-200 dark:bg-slate-700 rounded-xl skeleton-pulse"></div>
                <div class="h-4 w-96 bg-slate-200 dark:bg-slate-700 rounded-lg skeleton-pulse"></div>
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mt-6">
                    <div class="h-28 bg-slate-200 dark:bg-slate-700 rounded-2xl skeleton-pulse"></div>
                    <div class="h-28 bg-slate-200 dark:bg-slate-700 rounded-2xl skeleton-pulse"></div>
                    <div class="h-28 bg-slate-200 dark:bg-slate-700 rounded-2xl skeleton-pulse"></div>
                </div>
                <div class="h-72 bg-slate-200 dark:bg-slate-700 rounded-2xl skeleton-pulse mt-6"></div>
            </div>

            <!-- Contenedor Principal de Módulos Asíncronos (#main-body-content + #moduleViewContainer) -->
            <section id="main-body-content" aria-live="polite">
                <div id="moduleViewContainer" data-initial-modulo="{{ $moduloInicial ?? 'dashboard' }}">
                    @yield('content')
                </div>
            </section>
        </main>
    </div>

    <!-- Global App Dialog Modal (Alerta y Confirmación Accesible con Identidad Institucional) -->
    <div class="modal-overlay z-[9999]" id="appDialogOverlay" role="dialog" aria-modal="true">
        <div class="modal ri-card w-[440px] max-w-[92vw] p-8 text-center" id="appDialogModal">
            <div id="appDialogIcon" class="text-5xl mb-4"></div>
            <h3 id="appDialogTitle" class="ri-section-title mb-3"></h3>
            <p id="appDialogMessage" class="text-[13.5px] leading-relaxed text-[var(--ri-text-secondary)] mb-6"></p>
            <div class="flex gap-3 justify-center flex-wrap" id="appDialogButtons"></div>
        </div>
    </div>

    <!-- =====================================================================
         4. MOTOR JAVASCRIPT GLOBAL: NAVEGACIÓN ASÍNCRONA, TEMAS Y AVATAR
         ===================================================================== -->
    <script src="{{ asset('js/core/dashboard-shell.js') }}?v={{ filemtime(public_path('js/core/dashboard-shell.js')) }}"></script>
    <script src="{{ asset('js/modulos/dashboard-inicio.js') }}?v={{ file_exists(public_path('js/modulos/dashboard-inicio.js')) ? filemtime(public_path('js/modulos/dashboard-inicio.js')) : '1' }}"></script>
    <script src="{{ asset('js/core/ri-datagrid.js') }}?v={{ filemtime(public_path('js/core/ri-datagrid.js')) }}"></script>
    <script src="{{ asset('js/core/plantel-buscador.js') }}?v={{ filemtime(public_path('js/core/plantel-buscador.js')) }}"></script>
    <script src="{{ asset('js/core/ri-rich-editor.js') }}?v={{ filemtime(public_path('js/core/ri-rich-editor.js')) }}"></script>
    <script src="{{ asset('js/modulos/usuarios-gestion.js') }}?v={{ filemtime(public_path('js/modulos/usuarios-gestion.js')) }}"></script>
    <script src="{{ asset('js/modulos/tipos-usuario.js') }}?v={{ filemtime(public_path('js/modulos/tipos-usuario.js')) }}"></script>
    <script src="{{ asset('js/modulos/docentes-plantel.js') }}?v={{ filemtime(public_path('js/modulos/docentes-plantel.js')) }}"></script>
    <script src="{{ asset('js/modulos/perfil-institucional.js') }}?v={{ filemtime(public_path('js/modulos/perfil-institucional.js')) }}"></script>
    <script src="{{ asset('js/modulos/plantillas-documentos.js') }}?v={{ filemtime(public_path('js/modulos/plantillas-documentos.js')) }}"></script>
    <script src="{{ asset('js/modulos/convocatorias.js') }}?v={{ filemtime(public_path('js/modulos/convocatorias.js')) }}"></script>
    <script src="{{ asset('js/modulos/banco-reactivos.js') }}?v={{ filemtime(public_path('js/modulos/banco-reactivos.js')) }}"></script>
    <script src="{{ asset('js/modulos/estado-situacional.js') }}?v={{ file_exists(public_path('js/modulos/estado-situacional.js')) ? filemtime(public_path('js/modulos/estado-situacional.js')) : '1' }}"></script>
    <script src="{{ asset('js/modulos/psicometrico-vocacional.js') }}?v={{ file_exists(public_path('js/modulos/psicometrico-vocacional.js')) ? filemtime(public_path('js/modulos/psicometrico-vocacional.js')) : '1' }}"></script>
    <script src="{{ asset('js/modulos/reprogramaciones.js') }}?v={{ file_exists(public_path('js/modulos/reprogramaciones.js')) ? filemtime(public_path('js/modulos/reprogramaciones.js')) : '1' }}"></script>
    <script src="{{ asset('js/modulos/rubricas-dictamenes.js') }}?v={{ file_exists(public_path('js/modulos/rubricas-dictamenes.js')) ? filemtime(public_path('js/modulos/rubricas-dictamenes.js')) : '1' }}"></script>
    <script src="{{ asset('js/modulos/comites-evaluacion.js') }}?v={{ file_exists(public_path('js/modulos/comites-evaluacion.js')) ? filemtime(public_path('js/modulos/comites-evaluacion.js')) : '1' }}"></script>
    <script type="module" src="{{ asset('js/modulos/mapa-fortalezas-vocacional.js') }}?v={{ file_exists(public_path('js/modulos/mapa-fortalezas-vocacional.js')) ? filemtime(public_path('js/modulos/mapa-fortalezas-vocacional.js')) : '1' }}"></script>
    <script type="module" src="{{ asset('js/modulos/orientador-vocacional.js') }}?v={{ file_exists(public_path('js/modulos/orientador-vocacional.js')) ? filemtime(public_path('js/modulos/orientador-vocacional.js')) : '1' }}"></script>
    <script type="module" src="{{ asset('js/modulos/estudio-visual-v34.js') }}?v={{ file_exists(public_path('js/modulos/estudio-visual-v34.js')) ? filemtime(public_path('js/modulos/estudio-visual-v34.js')) : '1' }}"></script>
    <script type="module" src="{{ asset('js/modulos/estudio-plantillas-unificado.js') }}?v={{ file_exists(public_path('js/modulos/estudio-plantillas-unificado.js')) ? filemtime(public_path('js/modulos/estudio-plantillas-unificado.js')) : '1' }}"></script>
    <script type="module" src="{{ asset('js/modulos/publicaciones-v34.js') }}?v={{ file_exists(public_path('js/modulos/publicaciones-v34.js')) ? filemtime(public_path('js/modulos/publicaciones-v34.js')) : '1' }}"></script>
    @yield('scripts')
</body>
</html>
