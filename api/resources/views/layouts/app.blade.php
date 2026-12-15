<!DOCTYPE html>
<html lang="es" class="h-full" data-base-url="{{ url('/') }}" data-api-url="{{ url('/api') }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csp-nonce" content="{{ $cspNonce ?? '' }}">
    <title>{{ $title ?? 'Plataforma Oficial — Reto Iguana ITNN' }}</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">

    <!-- Tipografías institucionales únicas (PLA-041): Inter + Montserrat -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Montserrat:wght@600;700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- KaTeX para Fórmulas Matemáticas Nativas (Sala de Examen) -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.css">
    <script src="https://cdn.jsdelivr.net/npm/katex@0.16.8/dist/katex.min.js"></script>

    <!-- Bootstrap CSP-safe (PLA-147) + Tailwind CSS v4 compilado vía Vite -->
    <script src="{{ asset('js/core/theme-boot.js') }}"></script>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
    @livewireStyles
</head>
<body class="min-h-screen flex flex-col w-full text-slate-100 font-sans antialiased selection:bg-[var(--ri-gold)] selection:text-[var(--ri-marino-950)]"
      style="background-color: var(--ri-marino-950);">

    <!-- Encabezado de Plataforma Sobrio (Sin Menú para evitar distracciones en Examen) -->
    <header class="w-full border-b border-white/10 backdrop-blur-md sticky top-0 z-50"
            style="background-color: var(--ri-marino-900);">
        <div class="w-full max-w-none px-4 sm:px-6 lg:px-10 h-16 flex items-center justify-between">
            <div class="flex items-center gap-3">
                <img src="{{ !empty($convocatoriaActiva?->ruta_logotipo) ? asset(ltrim((string) $convocatoriaActiva->ruta_logotipo, '/')) : asset('images/logos/logo-reto-iguana.png') }}"
                     alt="{{ $convocatoriaActiva?->nombre ?? 'Reto Iguana ITNN' }}"
                     data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}"
                     class="h-10 sm:h-12 w-auto object-contain">
                <div>
                    <span class="font-display text-white tracking-wide text-base sm:text-lg block">RETO IGUANA {{ $convocatoriaActiva?->anio ?? date('Y') }}</span>
                    <span class="text-[10px] text-[var(--ri-gold)] font-bold tracking-wider uppercase block -mt-1">TecNM Campus Norte de Nayarit</span>
                </div>
            </div>

            <div class="flex items-center gap-4 text-xs">
                <span class="hidden sm:inline text-slate-400 font-mono">Sala de Evaluación y Seguridad</span>
                <span class="ri-badge ri-badge-gold">
                    <i class="fas fa-shield-halved" aria-hidden="true"></i> Sesión Protegida
                </span>
            </div>
        </div>
    </header>

    <!-- Cuerpo a Ancho Completo -->
    <main class="flex-1 w-full max-w-none">
        {{ $slot }}
    </main>

    <!-- Pie Sobrio de Plataforma -->
    <footer class="w-full ri-footer py-6 text-center text-xs mt-auto">
        <div class="w-full max-w-none px-4 sm:px-6 lg:px-10">
            <p class="font-semibold text-[var(--ri-marino-100)]">&copy; {{ date('Y') }} Instituto Tecnológico del Norte de Nayarit • Plataforma Reto Iguana</p>
            <p class="mt-1 text-[var(--ri-marino-200)]">Estrategia Dual STEM para Educación Media Superior • Sistema Oficial de Evaluación</p>
        </div>
    </footer>

    @livewireScripts
</body>
</html>
