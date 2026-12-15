{{-- Recuperar Contraseña — Diseño unificado Split 70/30 idéntico a Login Home (PLA-140) --}}
<!DOCTYPE html>
<html lang="es" class="h-full" data-theme="light" data-force-light="1">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">

    <title>Recuperar Contraseña — Reto Iguana {{ $convocatoriaActiva?->anio ?? '2027' }} | ITNN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" as="image" href="{{ asset('images/teki/fondo_login_home.webp') }}" fetchpriority="high">
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
</head>
<body class="h-full w-full m-0 p-0 bg-white text-slate-900 select-none overflow-hidden">

    <div class="login-shell">

        <!-- Mitad Izquierda (70%): Mismo escenario oficial ITNN + Tekí del Login Home -->
        <aside class="login-hero">
            <img src="{{ asset('images/teki/fondo_login_home.webp') }}"
                 alt="Instituto Tecnológico del Norte de Nayarit — Reto Iguana"
                 class="login-hero__media">
            <div class="login-hero__veil"></div>

            <div class="login-hero__scrim">
                <a href="{{ route('inicio') }}"
                   class="login-btn-volver group"
                   title="Volver al Portal Oficial (Landing Home)">
                    <span class="size-10 rounded-xl bg-white/20 group-hover:bg-white/30 border border-white/30 flex items-center justify-center p-1.5 transition-all shrink-0 shadow-sm backdrop-blur-md">
                        <img src="{{ asset('images/teki/iguana.png') }}"
                             alt="Volver al Portal Oficial"
                             width="32" height="32"
                             class="h-7 w-auto object-contain drop-shadow-xs">
                    </span>
                    <i class="fas fa-arrow-left text-xs text-amber-300 group-hover:-translate-x-0.5 transition-transform"></i>
                    <span class="font-black tracking-wide text-white">Volver al Portal Oficial</span>
                </a>
            </div>
        </aside>

        <!-- Mitad Derecha (30%): Misma tarjeta elevada y logos oficiales del Login Home -->
        <main class="login-panel">
            <div class="login-panel__box">
                <div class="login-card space-y-3">

                    <!-- Barra de logos TecNM e ITNN -->
                    <div class="login-logos-bar">
                        <a href="https://www.tecnm.mx/" target="_blank" rel="noopener noreferrer" title="Tecnológico Nacional de México" class="flex items-center hover:opacity-90 transition shrink-0">
                            <img src="{{ asset('images/logos/logo-tecnm.webp') }}" alt="TecNM" class="h-10 sm:h-12 w-auto object-contain">
                        </a>
                        <div class="h-8 w-px bg-slate-200 shrink-0"></div>
                        <a href="{{ route('inicio') }}" title="Instituto Tecnológico del Norte de Nayarit" class="flex items-center gap-2.5 hover:opacity-90 transition">
                            <img src="{{ asset('images/logos/logo-itnn.webp') }}" alt="Logo Oficial ITNN" class="h-10 sm:h-12 w-auto object-contain">
                            <div class="flex flex-col leading-none text-left">
                                <span class="text-sm font-black text-[#0d1b33] uppercase">ITNN</span>
                                <span class="text-[10.5px] font-bold text-slate-500">Norte Nayarit</span>
                            </div>
                        </a>
                    </div>

                    <div class="text-center sm:text-left pt-0.5">
                        <span class="text-xs font-black uppercase tracking-wider text-teal-700 block">
                            Recuperación de Acceso
                        </span>
                        <h1 class="text-2xl sm:text-[1.6rem] font-black text-[#0d1b33] font-montserrat tracking-tight leading-tight">
                            Recuperar Contraseña
                        </h1>
                        <p class="text-xs text-slate-600 mt-1 leading-relaxed">
                            Ingresa tu CURP o correo institucional para recibir un enlace temporal de restablecimiento.
                        </p>
                    </div>

                    @if (session('status'))
                        <div role="status" class="p-3 rounded-xl bg-teal-50 border border-teal-200 text-teal-900 text-xs space-y-1">
                            <div class="font-bold flex items-center gap-1.5 text-teal-800">
                                <i class="fas fa-circle-check text-teal-600"></i>
                                <span>Enlace Seguro Enviado</span>
                            </div>
                            <p class="leading-relaxed text-teal-800">{{ session('status') }}</p>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div role="alert" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-start gap-2">
                            <i class="fas fa-circle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                            <div>
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.email') }}" class="space-y-3 w-full">
                        @csrf

                        <div>
                            <label for="identificador" class="block text-xs font-extrabold text-[#0d1b33] uppercase tracking-wider mb-1">
                                Correo Institucional o CURP <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fas fa-id-card text-sm"></i>
                                </span>
                                <input id="identificador"
                                       type="text"
                                       name="identificador"
                                       value="{{ old('identificador') }}"
                                       required
                                       autofocus
                                       maxlength="150"
                                       placeholder="usuario@nortenayarit.tecnm.mx o CURP"
                                       class="w-full pl-9 pr-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-semibold placeholder:text-slate-400 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 transition">
                            </div>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-xl font-black text-xs uppercase tracking-wider text-white bg-[#0d1b33] hover:bg-teal-800 shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
                            <i class="fas fa-paper-plane text-amber-300 text-xs"></i>
                            <span>Solicitar Enlace de Recuperación</span>
                        </button>
                    </form>

                    <div class="pt-2 border-t border-slate-100 text-center space-y-2">
                        <a href="{{ route('login') }}" class="inline-flex items-center gap-1.5 text-xs font-bold text-teal-700 hover:text-teal-900 hover:underline transition">
                            <i class="fas fa-arrow-left text-[11px]"></i>
                            <span>Volver al Inicio de Sesión</span>
                        </a>
                        <div class="flex items-center justify-center gap-1.5 text-[11px] font-semibold text-slate-400">
                            <i class="fas fa-lock text-teal-600/80"></i>
                            <span>Conexión cifrada · Identidad CURP · TecNM ITNN</span>
                        </div>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/modulos/auth-portal.js') }}" defer></script>
</body>
</html>
