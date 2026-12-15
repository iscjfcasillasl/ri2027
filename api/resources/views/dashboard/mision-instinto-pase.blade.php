<!DOCTYPE html>
<html lang="es" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Carta Oficial de Aceptación y Pase — Reto Iguana 2027</title>
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Montserrat:wght@700;800;900&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
</head>
<body class="min-h-screen bg-slate-100 text-slate-900 py-6 px-4 flex flex-col items-center justify-start">

    <!-- Barra de acciones no imprimible -->
    <div class="w-full max-w-3xl mb-5 flex flex-wrap items-center justify-between gap-3 ri-no-print">
        <a href="{{ route('estudiante.mision-instinto') }}"
           class="inline-flex items-center gap-2 px-4 py-2 rounded-xl text-xs font-bold text-slate-700 bg-white hover:bg-slate-50 border border-slate-300 transition shadow-xs">
            <i class="fas fa-arrow-left text-teal-700"></i>
            <span>Volver a Misión Instinto</span>
        </a>
        <button type="button"
                id="btnImprimirCartaPaseOficial"
                class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl text-xs font-black uppercase tracking-wider text-white bg-[#0d1b33] hover:bg-teal-800 transition shadow-sm cursor-pointer">
            <i class="fas fa-print text-amber-300"></i>
            <span>Imprimir / Guardar Carta en PDF</span>
        </button>
    </div>

    <!-- Hoja Oficial Tamaño Carta -->
    <main class="w-full max-w-3xl">
        @include('partials.carta-pase-oficial', [
            'pase'           => $pase,
            'user'           => $user,
            'institucional'  => $institucional ?? null,
            'firmaDirector'  => $firmaDirector ?? null,
            'plantelLogoUrl' => $plantelLogoUrl ?? null,
            'generoAlumno'   => $generoAlumno ?? null,
            'n1Aprobado'     => (bool) ($pase->n1_completado ?? true),
        ])
    </main>

    <footer class="mt-5 text-center text-[11px] text-slate-500 ri-no-print">
        Olimpiada del Conocimiento Reto Iguana 2027 · Instituto Tecnológico del Norte de Nayarit (TecNM)
    </footer>

    <script>
        (function () {
            var btn = document.getElementById('btnImprimirCartaPaseOficial');
            if (btn) {
                btn.addEventListener('click', function () {
                    window.print();
                });
            }
        })();
    </script>
</body>
</html>
