{{-- Restablecer Contraseña — Diseño unificado Split 70/30 idéntico a Login Home y SIN exposición de datos de cuenta (PLA-140) --}}
<!DOCTYPE html>
<html lang="es" class="h-full" data-theme="light" data-force-light="1">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">

    <title>Restablecer Contraseña — Reto Iguana {{ $convocatoriaActiva?->anio ?? '2027' }} | ITNN</title>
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

        <!-- Mitad Derecha (30%): Misma tarjeta elevada y logos oficiales del Login Home, sin mostrar correo ni CURP -->
        <main class="login-panel">
            <div class="login-panel__box">
                <div class="login-card space-y-2.5">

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
                            Enlace Verificado
                        </span>
                        <h1 class="text-2xl sm:text-[1.55rem] font-black text-[#0d1b33] font-montserrat tracking-tight leading-tight">
                            Restablecer Contraseña
                        </h1>
                    </div>

                    @if ($errors->any())
                        <div role="alert" class="p-2.5 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-start gap-2">
                            <i class="fas fa-circle-exclamation text-rose-600 mt-0.5 shrink-0"></i>
                            <div class="space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <p>{{ $error }}</p>
                                @endforeach
                            </div>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('password.update') }}" class="space-y-2.5 w-full" id="formRestablecerContrasena">
                        @csrf
                        <input type="hidden" name="token" value="{{ $token }}">

                        <div>
                            <label for="password" class="block text-xs font-extrabold text-[#0d1b33] uppercase tracking-wider mb-1">
                                Nueva Contraseña <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fas fa-lock text-sm"></i>
                                </span>
                                <input id="password"
                                       type="password"
                                       name="password"
                                       required
                                       minlength="8"
                                       maxlength="14"
                                       autocomplete="new-password"
                                       placeholder="Entre 8 y 14 caracteres"
                                       class="w-full pl-9 pr-10 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-semibold placeholder:text-slate-400 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 transition">
                                <button type="button"
                                        data-toggle-pass="password"
                                        aria-label="Mostrar u ocultar nueva contraseña"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer bg-transparent border-0">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <div>
                            <label for="password_confirmation" class="block text-xs font-extrabold text-[#0d1b33] uppercase tracking-wider mb-1">
                                Confirmar Contraseña <span class="text-rose-600">*</span>
                            </label>
                            <div class="relative">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-slate-400 pointer-events-none">
                                    <i class="fas fa-lock text-sm"></i>
                                </span>
                                <input id="password_confirmation"
                                       type="password"
                                       name="password_confirmation"
                                       required
                                       minlength="8"
                                       maxlength="14"
                                       autocomplete="new-password"
                                       placeholder="Repita la nueva contraseña"
                                       class="w-full pl-9 pr-10 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-semibold placeholder:text-slate-400 outline-none focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 transition">
                                <button type="button"
                                        data-toggle-pass="password_confirmation"
                                        aria-label="Mostrar u ocultar confirmación"
                                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-700 cursor-pointer bg-transparent border-0">
                                    <i class="fas fa-eye text-sm"></i>
                                </button>
                            </div>
                        </div>

                        <!-- Indicadores en tiempo real exactamente sincronizados con RecuperacionContrasenaService -->
                        <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 text-[11px] space-y-1 text-slate-600">
                            <p id="regla-longitud" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Entre 8 y 14 caracteres</p>
                            <p id="regla-mayus" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Una mayúscula (A-Z)</p>
                            <p id="regla-minus" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Una minúscula (a-z)</p>
                            <p id="regla-num" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Un número (0-9)</p>
                            <p id="regla-especial" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Un carácter especial (@$!%*?&#amp;^._-)</p>
                            <p id="regla-match" class="flex items-center gap-1.5"><i class="fas fa-circle text-[7px] text-slate-300"></i> Ambas contraseñas coinciden</p>
                        </div>

                        <button type="submit"
                                class="w-full py-3 px-4 rounded-xl font-black text-xs uppercase tracking-wider text-white bg-[#0d1b33] hover:bg-teal-800 shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
                            <i class="fas fa-key text-amber-300 text-xs"></i>
                            <span>Actualizar Contraseña</span>
                        </button>
                    </form>

                    <div class="pt-2 border-t border-slate-100 text-center space-y-1.5">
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
