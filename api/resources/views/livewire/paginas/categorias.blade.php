<div class="ri-page w-full space-y-8">
    <!-- Encabezado de Página -->
    <header class="ri-page-header flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div>
            <span class="ri-page-kicker inline-flex items-center gap-2">
                <i class="fas fa-shapes"></i> Categorías
            </span>
            <h1 class="ri-page-title mt-1">
                Categorías
            </h1>
            <p class="ri-page-subtitle mt-1">
                Los participantes pueden competir en una o más áreas disciplinares según su perfil y vocación académica.
            </p>
        </div>

        <div>
            <a href="{{ route('login') }}"
               class="ri-btn ri-btn-gold">
                <i class="fas fa-arrow-right-to-bracket"></i>
                <span>Acceso Participantes e Inscripción EMS</span>
            </a>
        </div>
    </header>

    <!-- Las Categorías Oficiales Dinámicas desde la Base de Datos -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6 lg:gap-8 items-stretch">
        @if($convocatoria && $convocatoria->tracks->isNotEmpty())
            @php
                $iconosFallback = ['fa-calculator', 'fa-chart-line', 'fa-leaf', 'fa-atom', 'fa-flask-vial'];
                $badges = ['CIENCIAS EXACTAS', 'GESTIÓN Y NEGOCIOS', 'MEDIO AMBIENTE Y SOCIEDAD'];
                $descripciones = [
                    'TRACKTIC' => 'Desarrolla el razonamiento lógico-matemático, análisis cuantitativo y resolución de problemas algorítmicos.',
                    'TRACKIGE' => 'Enfocada en la toma de decisiones financieras, gestión estratégica, administración de recursos y modelos económicos.',
                    'TRACKIDC' => 'Dirigida a la comprensión ecológica, análisis biológico-químico y sustentabilidad en beneficio de las comunidades.'
                ];
                $disciplinas = [
                    'TRACKTIC' => ['Matemáticas (Álgebra, Geometría, Cálculo)', 'Física Clásica y Moderna', 'Lógica Computacional y Algoritmos'],
                    'TRACKIGE' => ['Administración General y Estratégica', 'Contabilidad y Costos', 'Economía y Mercados', 'Matemáticas Financieras'],
                    'TRACKIDC' => ['Química Orgánica e Inorgánica', 'Biología y Celular', 'Ecología y Recursos Naturales', 'Ciencias Sociales y Entorno Rural']
                ];
            @endphp
            @foreach($convocatoria->tracks->sortBy('orden') as $idx => $track)
                @php
                    $color = $track->color_hex ?: '#0F766E';
                    $icono = $iconosFallback[$idx % count($iconosFallback)];
                    $badge = $badges[$idx % count($badges)];
                    $desc = $track->descripcion ?: ($descripciones[$track->codigo_track] ?? 'Área de evaluación académica disciplinar para la olimpiada.');
                    $discs = $disciplinas[$track->codigo_track] ?? ['Evaluación teórico-práctica', 'Resolución de problemas', 'Pensamiento crítico'];
                @endphp
                <article class="ri-card border-t-4 p-6 sm:p-8 flex flex-col justify-between relative overflow-hidden group hover:-translate-y-1 transition duration-200"
                         style="border-top-color: {{ $color }};">
                    <div class="absolute top-0 right-0 px-4 py-1.5 text-white font-display text-xs rounded-bl-2xl uppercase font-black"
                         style="background-color: {{ $color }};">
                        Área 0{{ $track->orden ?: ($idx + 1) }}
                    </div>

                    <div>
                        <div class="size-14 rounded-2xl flex items-center justify-center text-2xl mb-4 group-hover:scale-110 transition-transform"
                             style="background-color: {{ $color }}15; color: {{ $color }}; border: 1px solid {{ $color }}30;">
                            <i class="fas {{ $icono }}"></i>
                        </div>

                        <span class="ri-badge uppercase text-[10px] font-black tracking-wider"
                              style="background-color: {{ $color }}20; color: {{ $color }};">
                            {{ $badge }}
                        </span>

                        <h2 class="ri-section-title text-xl mt-2 uppercase">
                            {{ $track->nombre }}
                        </h2>

                        <p class="ri-help mt-2 leading-relaxed">
                            {{ $desc }}
                        </p>

                        <div class="mt-4 p-3 bg-slate-50 rounded-xl border border-slate-200">
                            <span class="ri-stat-label block mb-1">Disciplinas Evaluadas:</span>
                            <ul class="text-xs font-semibold text-slate-700 space-y-1">
                                @foreach($discs as $d)
                                    <li><i class="fas fa-angle-right mr-1" style="color: {{ $color }};"></i> {{ $d }}</li>
                                @endforeach
                            </ul>
                        </div>
                    </div>
                </article>
            @endforeach
        @endif
    </div>

    <!-- Regla de Inscripción Multicategoría -->
    <section class="ri-alert ri-alert-info flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
        <div class="flex items-center gap-3">
            <div class="size-10 rounded-xl bg-[var(--ri-primary)] text-white flex items-center justify-center text-lg shrink-0">
                <i class="fas fa-info"></i>
            </div>
            <div>
                <h4 class="ri-section-title text-sm">Modalidad Multicategoría Habilitada</h4>
                <p class="ri-help">Tu plantel puede inscribirte en hasta 3 áreas disciplinares compatibles según los horarios de aplicación.</p>
            </div>
        </div>

        <a href="{{ route('login') }}"
           class="ri-btn ri-btn-primary whitespace-nowrap">
            Acceder como Participante / EMS
        </a>
    </section>
</div>
