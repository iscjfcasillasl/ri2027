<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $titulo ?? 'Activación de Plantel' }} — Reto Iguana ITNN</title>
    <link rel="stylesheet" href="{{ asset('css/theme-default.css') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@400;600;700;800;900&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        body { font-family: 'Inter', sans-serif; }
        h1, h2, h3, .font-heading { font-family: 'Outfit', sans-serif; }
    </style>
</head>
<body class="bg-slate-100 min-h-screen flex items-center justify-center p-4 antialiased">
    <div class="max-w-md w-full bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
        <!-- Encabezado Institucional -->
        <div class="bg-[#0b1528] px-8 py-6 text-center text-white relative">
            <div class="w-16 h-16 mx-auto mb-3 rounded-2xl bg-white/10 flex items-center justify-center border border-white/20">
                <i class="fas {{ ($esExpirado ?? false) ? 'fa-hourglass-end text-amber-400' : 'fa-circle-xmark text-rose-400' }} text-3xl"></i>
            </div>
            <h1 class="text-xl font-black uppercase tracking-wide text-white font-heading">
                {{ $titulo ?? 'Aviso de Activación' }}
            </h1>
            <p class="text-xs font-bold text-amber-400 mt-1 uppercase tracking-widest">
                Reto Iguana · ITNN
            </p>
        </div>

        <!-- Contenido -->
        <div class="p-8 text-center space-y-5">
            <p class="text-sm text-slate-600 leading-relaxed font-medium">
                {{ $mensaje ?? 'No se pudo procesar la activación con el enlace proporcionado.' }}
            </p>

            @if (!empty($nombrePlantel))
                <div class="bg-slate-50 border border-slate-200 rounded-2xl p-4 text-left space-y-1">
                    <span class="text-[10px] font-black uppercase text-slate-400 tracking-wider block">Plantel Seleccionado</span>
                    <span class="text-xs font-bold text-slate-800 block">{{ $nombrePlantel }}</span>
                    @if (!empty($clavePlantel))
                        <span class="inline-block text-[11px] font-mono font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded border border-teal-200">
                            CCT: {{ $clavePlantel }}
                        </span>
                    @endif
                </div>
            @endif

            <div class="pt-2 flex flex-col gap-3">
                <a href="{{ url('/') }}"
                   class="w-full py-3.5 px-4 rounded-xl bg-teal-700 hover:bg-teal-800 text-white font-bold text-xs uppercase tracking-wider transition shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                    <i class="fas fa-home"></i>
                    <span>Ir al Inicio de la Plataforma</span>
                </a>
                <a href="{{ url('/login') }}"
                   class="w-full py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs uppercase tracking-wider transition flex items-center justify-center gap-2">
                    <i class="fas fa-arrow-right-to-bracket"></i>
                    <span>Acceso al Sistema</span>
                </a>
            </div>
        </div>

        <!-- Pie de página -->
        <div class="bg-slate-50 border-t border-slate-100 py-4 px-6 text-center">
            <p class="text-[11px] text-slate-400 font-medium">
                Instituto Tecnológico del Norte de Nayarit · Depto. de Vinculación
            </p>
        </div>
    </div>
</body>
</html>
