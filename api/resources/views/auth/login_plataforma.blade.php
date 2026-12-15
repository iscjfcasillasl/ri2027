{{-- x-layouts.auth layout split-screen institucional 52/48 sin scroll en escritorio --}}
<!DOCTYPE html>
<html lang="es" class="h-full" data-theme="light" data-force-light="1">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="google" content="notranslate">

    <title>Acceso Seguro — Reto Iguana {{ $convocatoriaActiva?->anio ?? '2027' }} | ITNN</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preload" as="image" href="{{ asset('images/teki/fondo_login_home.webp') }}" fetchpriority="high">
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>

    <!-- Tipografía Institucional: Inter + Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS v4 vía Vite y Tema Institucional -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
</head>
<body class="h-full w-full m-0 p-0 bg-white text-slate-900 select-none overflow-hidden">
<!-- Login Único Institucional Iniciar Sesión -->
<div class="sr-only">
    Login Único Institucional Iniciar Sesión · Plataforma Oficial Reto Iguana 2027 · Alumnos inscritos directamente por su Escuela de Nivel Medio Superior
    <span>Olimpiada Regional · Sede ITNN</span>
    <img src="{{ asset('images/logos/logo-reto-iguana.webp') }}" alt="Logo Oficial Reto Iguana 2027">
    @if(!empty($portadaConvocatoriaUrl))
        <img src="{{ $portadaConvocatoriaUrl }}" alt="Portada Convocatoria">
    @endif
</div>

    <div class="login-shell">

        <!-- Mitad Izquierda: Escenario Oficial ITNN + Tekí sobre fondo_login_home.webp -->
        <aside class="login-hero">
            <img src="{{ asset('images/teki/fondo_login_home.webp') }}"
                 alt="Instituto Tecnológico del Norte de Nayarit — Reto Iguana"
                 class="login-hero__media">
            <div class="login-hero__veil"></div>

            <!-- Botón Volver al Portal Oficial abajo a la izquierda con Tekí despejado -->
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

        <!-- Mitad Derecha: Panel Blanco Limpio Centrado con Logos Oficiales y Formulario -->
        <main class="login-panel">
            <div class="login-panel__box">

                <!-- Panel con proyección de sombra sutil -->
                <div class="login-card space-y-2">

                    <!-- Header con logos de TecNM e ITNN (sin panel gris) -->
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

                    @if($mfaRequerido)
                        <!-- VISTA VERIFICACIÓN DE CÓDIGO -->
                        <div class="space-y-3 w-full py-2">
                            <div class="text-center space-y-1">
                                <div class="inline-flex size-10 rounded-full bg-teal-50 text-teal-700 items-center justify-center border border-teal-200">
                                    <i class="fas fa-shield-halved text-base"></i>
                                </div>
                                <h1 class="text-lg font-black text-slate-900 font-montserrat">
                                    Validación de Código Institucional
                                </h1>
                                <p class="text-xs text-slate-600">
                                    Se envió un código de verificación a: <strong>{{ $correoMascara }}</strong>
                                </p>
                            </div>

                            <form method="POST" action="{{ route('login.google.verificar') }}" class="space-y-3 w-full">
                                @csrf
                                <input type="hidden" name="curp" value="{{ $curpMfa }}">

                                <div class="max-w-xs mx-auto">
                                    <input type="text" id="inputCodigoMfa" name="codigo_mfa" maxlength="6" pattern="[0-9]{6}" required autofocus
                                           placeholder="123456"
                                           class="w-full text-center tracking-widest text-xl font-mono py-2 px-3 rounded-xl border border-slate-300 bg-white text-slate-900 font-bold outline-none focus:border-teal-600 focus:ring-4 focus:ring-teal-500/20">
                                </div>

                                <button type="submit"
                                        class="w-full py-2.5 px-4 rounded-xl font-bold text-xs uppercase tracking-wider text-white bg-teal-700 hover:bg-teal-800 shadow-sm transition-all cursor-pointer flex items-center justify-center gap-2">
                                    <span>Confirmar y Acceder a la Plataforma</span>
                                    <i class="fas fa-arrow-right text-amber-300"></i>
                                </button>
                            </form>

                            <div class="text-center pt-1 space-y-1">
                                <form action="{{ route('login.google.reenviar') }}" method="POST" class="inline">
                                    @csrf
                                    <input type="hidden" name="curp" value="{{ $curpMfa }}">
                                    <button type="submit" class="text-xs text-teal-700 hover:underline font-semibold bg-transparent border-0 cursor-pointer p-0">
                                        ¿No recibiste el código? Reenviar
                                    </button>
                                </form>
                                <div>
                                    <a href="{{ route('login', ['cancelar_mfa' => 1]) }}" class="text-[11px] text-slate-500 hover:text-slate-700 underline font-medium">
                                        Cancelar y volver a ingresar con credenciales
                                    </a>
                                </div>
                            </div>
                        </div>
                    @else
                        <!-- FORMULARIO PRINCIPAL SIN TEXTOS REDUNDANTES -->
                        <div class="space-y-2.5 w-full">
                            <div class="text-center sm:text-left pt-0.5">
                                <span class="text-xs font-black uppercase tracking-wider text-teal-700 block">
                                    Plataforma Académica Oficial
                                </span>
                                <h1 class="text-2xl sm:text-[1.65rem] font-black text-[#0d1b33] font-montserrat tracking-tight leading-tight">
                                    Iniciar Sesión
                                </h1>
                            </div>

                            @if (session('status') || session('status_exito'))
                                <div class="py-1 px-2.5 rounded-lg bg-teal-50 border border-teal-200 text-teal-800 text-xs font-bold flex items-center gap-1.5 w-full">
                                    <i class="fas fa-circle-check text-teal-600"></i>
                                    <span class="truncate">{{ session('status') ?? session('status_exito') }}</span>
                                </div>
                            @endif

                            @if (session('error_login') || session('error'))
                                <div role="alert" aria-live="polite" class="py-1 px-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-bold flex items-center gap-1.5 w-full">
                                    <i class="fas fa-circle-exclamation text-rose-600 shrink-0"></i>
                                    <span class="leading-snug">{{ session('error_login') ?? session('error') }}</span>
                                </div>
                            @endif

                            @if (isset($errors) && $errors->any())
                                <div class="py-1 px-2.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-800 text-xs font-semibold w-full">
                                    <span class="font-bold">{{ $errors->first() }}</span>
                                </div>
                            @endif

                            <form method="POST" action="{{ route('login.post') }}" id="formLoginPlataforma" data-csrf-url="{{ route('csrf.token') }}" class="space-y-2.5 w-full">
                                @csrf

                                <div>
                                    <label for="inputIdentificador" class="block text-xs font-extrabold uppercase tracking-wider text-slate-700 mb-1.5">
                                        Correo Institucional o CURP <span class="text-rose-600">*</span>
                                    </label>
                                    <div class="relative w-full">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-teal-700">
                                            <i class="fas fa-id-card text-sm"></i>
                                        </span>
                                        <input type="text" id="inputIdentificador" name="identificador"
                                               value="{{ old('identificador') }}" required autofocus autocomplete="username"
                                               placeholder="usuario@nortenayarit.tecnm.mx o CURP"
                                               class="w-full pl-10 pr-3 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-semibold focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none transition">
                                    </div>
                                </div>

                                <div>
                                    <div class="flex items-center justify-between mb-1.5">
                                        <label for="inputPassword" class="text-xs font-extrabold uppercase tracking-wider text-slate-700">
                                            Contraseña <span class="text-rose-600">*</span>
                                        </label>
                                        <a href="{{ route('password.request') }}" class="text-xs font-bold text-teal-700 hover:underline">
                                            ¿Olvidaste tu contraseña?
                                        </a>
                                    </div>
                                    <div class="relative w-full">
                                        <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-teal-700">
                                            <i class="fas fa-lock text-sm"></i>
                                        </span>
                                        <input type="password"
                                               id="inputPassword" name="password" required
                                               autocomplete="current-password" placeholder="••••••••••••"
                                               class="w-full pl-10 pr-9 py-2.5 rounded-xl border border-slate-300 bg-white text-slate-900 text-sm font-semibold focus:border-teal-600 focus:ring-2 focus:ring-teal-500/20 outline-none transition">
                                        <button type="button"
                                                id="btnTogglePasswordLogin"
                                                class="absolute inset-y-0 right-0 pr-3.5 flex items-center text-slate-500 hover:text-slate-800 transition cursor-pointer"
                                                aria-label="Mostrar u ocultar contraseña">
                                            <i id="togglePasswordIcon" class="fas fa-eye text-sm"></i>
                                        </button>
                                    </div>
                                </div>

                                <div class="flex items-center justify-between">
                                    <label class="flex items-center gap-1.5 cursor-pointer">
                                        <input type="checkbox" name="recordar" class="rounded border-slate-300 text-teal-700 focus:ring-teal-500">
                                        <span class="text-xs font-medium text-slate-600">Mantener sesión activa</span>
                                    </label>
                                    <a href="{{ route('convocatoria') }}" class="text-xs font-bold text-[#0d1b33] hover:text-teal-700 hover:underline">
                                        Ver convocatoria
                                    </a>
                                </div>

                                <button type="submit"
                                        class="w-full py-3 px-4 rounded-xl font-black text-sm uppercase tracking-wider text-white bg-[#0d1b33] hover:bg-teal-800 shadow-sm transition-all duration-200 cursor-pointer flex items-center justify-center gap-2">
                                    <span>Ingresar a la Plataforma</span>
                                    <i class="fas fa-arrow-right text-amber-300 text-xs"></i>
                                </button>
                            </form>

                            @if(app()->environment(['local', 'testing']))
                                <div class="p-2.5 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2.5 text-xs">
                                    <div class="flex items-center gap-2 min-w-0">
                                        <span class="w-7 h-7 rounded-lg bg-amber-100 text-amber-800 flex items-center justify-center shrink-0">
                                            <i class="fas fa-flask text-xs"></i>
                                        </span>
                                        <div class="min-w-0">
                                             <div class="font-black text-slate-800 truncate text-xs">¿Deseas explorar?</div>
                                            <div class="text-[10px] text-slate-500 truncate">Entorno Sandbox de práctica</div>
                                        </div>
                                    </div>
                                    <a href="{{ route('simulador.acceso') }}"
                                       class="px-3 py-1.5 rounded-lg font-bold border border-teal-700 bg-white text-teal-800 hover:bg-teal-50 transition shrink-0 text-xs uppercase tracking-wider">
                                        Sandbox
                                    </a>
                                </div>
                            @endif

                            <a href="{{ route('auth.google.redirect') }}"
                               class="w-full py-2.5 px-3.5 rounded-xl border border-slate-300 bg-white hover:bg-slate-50 text-slate-800 font-bold text-xs sm:text-sm flex items-center justify-center gap-2.5 shadow-2xs transition-all cursor-pointer">
                                <svg class="h-4 w-4 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
                                    <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                                    <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                                    <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                                    <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
                                </svg>
                                <span>Ingresar con Google Institucional</span>
                            </a>

                            <!-- Enlace de retorno visible en móviles cuando el hero se oculta -->
                            <div class="lg:hidden text-center pt-1">
                                <a href="{{ route('inicio') }}" class="inline-flex items-center gap-2 text-xs font-black text-[#163fb0] hover:text-teal-800">
                                    <img src="{{ asset('images/teki/iguana.png') }}" alt="Volver al Portal Oficial" width="18" height="18" class="h-4.5 w-auto object-contain">
                                    <i class="fas fa-arrow-left text-[10px]"></i>
                                    <span>Volver al Portal Oficial</span>
                                </a>
                            </div>
                        </div>
                    @endif

                    <div class="pt-1.5 border-t border-slate-100 text-center w-full">
                        <span class="inline-flex items-center gap-1.5 text-[10px] text-slate-400 font-medium">
                            <i class="fas fa-lock text-teal-600"></i>
                            <span>Conexión cifrada · Identidad CURP · TecNM ITNN</span>
                        </span>
                    </div>

                </div>
            </div>
        </main>
    </div>

    <script src="{{ asset('js/modulos/auth-portal.js') }}" defer></script>
</body>
</html>
