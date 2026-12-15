<div class="ri-page w-full space-y-8">
    <header class="ri-page-header">
        <span class="ri-page-kicker inline-flex items-center gap-2">
            <i class="fas fa-location-dot"></i> Atención y Coordinación
        </span>
        <h1 class="ri-page-title mt-1">
            Contacto y Sede Oficial del ITNN
        </h1>
        <p class="ri-page-subtitle mt-1">
            Comité Organizador de {{ $convocatoria->nombre ?? 'la Olimpiada Regional del Conocimiento Reto Iguana' }}.
        </p>
    </header>

    <div class="grid grid-cols-1 md:grid-cols-2 gap-8 max-w-5xl">
        <!-- Tarjeta de Datos de Contacto -->
        <section class="ri-card">
            <div class="ri-card-header flex items-center gap-2">
                <i class="fas fa-envelope ri-text-accent"></i> Canales de Comunicación
            </div>
            <div class="ri-card-body space-y-6">
                <div class="space-y-4 text-xs sm:text-sm">
                    <div class="flex items-start gap-3">
                        <div class="size-9 rounded-lg bg-[var(--ri-primary-soft)] text-[var(--ri-primary)] flex items-center justify-center shrink-0">
                            <i class="fas fa-at"></i>
                        </div>
                        <div>
                            <span class="ri-label">Correo Electrónico Oficial:</span>
                            <a href="mailto:{{ $convocatoria->correo_contacto ?? 'retoiguana@nortenayarit.tecnm.mx' }}" class="ri-text-accent font-semibold hover:underline">
                                {{ $convocatoria->correo_contacto ?? 'retoiguana@nortenayarit.tecnm.mx' }}
                            </a>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="size-9 rounded-lg bg-[var(--ri-accent-soft)] text-[var(--ri-accent)] flex items-center justify-center shrink-0">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div>
                            <span class="ri-label">Sede Campus ITNN:</span>
                            <p class="text-slate-600">
                                Carretera Ruiz-San Pedro km 3.5, C.P. 63400, Ruiz, Nayarit, México.
                            </p>
                        </div>
                    </div>

                    <div class="flex items-start gap-3">
                        <div class="size-9 rounded-lg bg-[var(--ri-amber-soft)] text-[var(--ri-oro-700)] flex items-center justify-center shrink-0">
                            <i class="fas fa-users"></i>
                        </div>
                        <div>
                            <span class="ri-label">Coordinación de Vinculación:</span>
                            <p class="text-slate-600">
                                Departamento de Gestión Tecnológica y Vinculación ITNN.
                            </p>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-200">
                    <span class="ri-stat-label block mb-2">Redes Sociales Oficiales</span>
                    <div class="flex items-center gap-3">
                        <a href="https://www.facebook.com/ITNNayaritOficial" target="_blank" rel="noopener noreferrer"
                           aria-label="Facebook oficial del ITNN"
                           class="size-9 rounded-lg bg-slate-100 hover:bg-[var(--ri-primary)] hover:text-white text-slate-700 flex items-center justify-center text-sm transition">
                            <i class="fab fa-facebook-f"></i>
                        </a>
                        <a href="https://www.instagram.com/ITNNayaritOficial" target="_blank" rel="noopener noreferrer"
                           aria-label="Instagram oficial del ITNN"
                           class="size-9 rounded-lg bg-slate-100 hover:bg-[var(--ri-amber)] hover:text-white text-slate-700 flex items-center justify-center text-sm transition">
                            <i class="fab fa-instagram"></i>
                        </a>
                        <a href="https://x.com/ITNNayaritOficial" target="_blank" rel="noopener noreferrer"
                           aria-label="X (Twitter) oficial del ITNN"
                           class="size-9 rounded-lg bg-slate-100 hover:bg-[var(--ri-accent)] hover:text-white text-slate-700 flex items-center justify-center text-sm transition">
                            <i class="fab fa-x-twitter"></i>
                        </a>
                        <a href="https://www.youtube.com/@ITNNayaritOficial" target="_blank" rel="noopener noreferrer"
                           aria-label="YouTube oficial del ITNN"
                           class="size-9 rounded-lg bg-slate-100 hover:bg-[var(--ri-danger)] hover:text-white text-slate-700 flex items-center justify-center text-sm transition">
                            <i class="fab fa-youtube"></i>
                        </a>
                    </div>
                </div>
            </div>
        </section>

        <!-- Tarjeta de Sede y Mapa/Orientación -->
        <section class="ri-page-header flex flex-col justify-between">
            <div>
                <span class="ri-page-kicker">Sede Presencial — Gran Final</span>
                <h3 class="ri-page-title text-2xl uppercase mt-1">{{ $convocatoria->sede_campus ?? 'Campus Ruiz' }}, Nayarit</h3>
                <p class="ri-page-subtitle mt-2 leading-relaxed">
                    Instalaciones de primer nivel con laboratorios de cómputo, talleres de ingeniería y áreas al aire libre para los desafíos científicos y tecnológicos de la Fase 2.
                </p>

                <div class="mt-6 space-y-2 text-xs">
                    <div class="p-3 bg-white/10 rounded-xl">
                        <strong class="ri-page-kicker block">Horario de Atención:</strong>
                        <span>Lunes a Viernes de 08:00 a 16:00 horas (Tiempo del Pacífico).</span>
                    </div>
                    <div class="p-3 bg-white/10 rounded-xl">
                        <strong class="ri-page-kicker block">Lema Institucional:</strong>
                        <span class="italic">"{{ $convocatoria->lema ?? 'Descubre tu talento, impulsa tu futuro' }}"</span>
                    </div>
                </div>
            </div>

            <div class="mt-6 pt-4 border-t border-white/20 flex items-center justify-between gap-2">
                <span class="text-[11px] text-[var(--ri-cielo-200)]">{{ $convocatoria->institucion_convocante ?? 'TecNM Campus Norte de Nayarit' }}</span>
                <a href="{{ route('login') }}" class="text-xs font-bold text-[var(--ri-gold)] hover:underline">
                    Acceso a Plataforma &rarr;
                </a>
            </div>
        </section>
    </div>
</div>
