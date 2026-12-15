<x-layouts.app title="Inscripción Institucional EMS · Reto Iguana ITNN">
    <section class="max-w-4xl mx-auto px-4 sm:px-6 py-12 sm:py-16">
        <div class="bg-white rounded-3xl shadow-xl border border-slate-200 overflow-hidden">
            <div class="px-6 sm:px-10 py-6 border-b border-slate-200 flex items-center justify-between gap-4 bg-slate-50">
                <div>
                    <span class="inline-flex items-center gap-2 px-3 py-1 rounded-full text-xs font-extrabold uppercase tracking-wider bg-amber-100 text-amber-900">
                        Norma Oficial · Misión Instinto
                    </span>
                    <h1 class="mt-2 text-2xl sm:text-3xl font-black text-slate-900">
                        El registro es gestionado exclusivamente por tu Plantel EMS
                    </h1>
                </div>
            </div>

            <div class="p-6 sm:p-10 space-y-6 text-slate-700 leading-relaxed">
                <p class="text-base sm:text-lg font-medium text-slate-800">
                    Conforme a la convocatoria oficial vigente de <strong>Reto Iguana · Instituto Tecnológico del Norte de Nayarit</strong>,
                    <span class="underline decoration-amber-500 decoration-2 font-bold">no existe pre-registro abierto o individual por parte del estudiante</span>.
                </p>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-teal-800 mb-1">Paso 1 · Acreditación de Plantel</div>
                        <p class="text-sm text-slate-600">El Director o Coordinador de tu preparatoria (EMS) registra tus datos institucionales y genera tu folio único.</p>
                    </div>
                    <div class="p-4 rounded-2xl border border-slate-200 bg-slate-50">
                        <div class="text-xs font-extrabold uppercase tracking-wider text-teal-800 mb-1">Paso 2 · Activación y Misión</div>
                        <p class="text-sm text-slate-600">Recibirás tu enlace oficial de activación para definir tu contraseña e iniciar el Nivel 1 en <strong>Misión Instinto</strong>.</p>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200 flex flex-wrap items-center gap-3">
                    <a href="{{ route('login') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-sm text-white shadow-sm" style="background: var(--ri-primary, #11244d);">
                        <span>Ir a Acceso con CURP / Correo</span>
                    </a>
                    <a href="{{ route('inicio') }}" class="inline-flex items-center gap-2 px-5 py-3 rounded-xl font-bold text-sm text-slate-800 bg-slate-100 hover:bg-slate-200">
                        <span>Volver al Portal Oficial</span>
                    </a>
                    <a href="{{ route('sandbox.acceso') }}" class="inline-flex items-center gap-2 px-4 py-3 rounded-xl font-semibold text-sm text-teal-900 bg-teal-50 hover:bg-teal-100 border border-teal-200">
                        <span>Explorar Entorno Sandbox Demo</span>
                    </a>
                </div>
            </div>
        </div>
    </section>
</x-layouts.app>

