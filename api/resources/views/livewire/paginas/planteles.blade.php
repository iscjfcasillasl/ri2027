<div class="ri-page w-full space-y-8"
     x-data="{
         busqueda: '',
         subsistemaSeleccionado: 'TODOS',
         vistaModalidad: 'tabla',
         paginaActual: 1,
         porPagina: 10,
         planteles: @js($plantelesValidados),
         get plantelesFiltrados() {
             const q = (this.busqueda || '').toLowerCase().trim();
             return this.planteles.filter(p => {
                 const coincideTexto = !q ||
                     (p.nombre_plantel && p.nombre_plantel.toLowerCase().includes(q)) ||
                     (p.nombre && p.nombre.toLowerCase().includes(q)) ||
                     (p.clave_plantel && p.clave_plantel.toLowerCase().includes(q)) ||
                     (p.municipio && p.municipio.toLowerCase().includes(q)) ||
                     (p.localidad && p.localidad.toLowerCase().includes(q)) ||
                     (p.codigo_postal && p.codigo_postal.toLowerCase().includes(q)) ||
                     (p.siglas_subsistema && p.siglas_subsistema.toLowerCase().includes(q)) ||
                     (p.nombre_subsistema && p.nombre_subsistema.toLowerCase().includes(q));

                 const coincideSub = this.subsistemaSeleccionado === 'TODOS' ||
                     p.codigo_subsistema === this.subsistemaSeleccionado ||
                     p.siglas_subsistema === this.subsistemaSeleccionado;

                 return coincideTexto && coincideSub;
             });
         },
         get totalPaginas() {
             return Math.max(1, Math.ceil(this.plantelesFiltrados.length / this.porPagina));
         },
         get plantelesPaginados() {
             const inicio = (this.paginaActual - 1) * this.porPagina;
             return this.plantelesFiltrados.slice(inicio, inicio + this.porPagina);
         },
         get listaSubsistemas() {
             const set = new Set();
             this.planteles.forEach(p => {
                 if (p.siglas_subsistema) set.add(p.siglas_subsistema);
             });
             return Array.from(set).sort();
         },
         contarPorSubsistema(sub) {
             if (sub === 'TODOS') return this.planteles.length;
             return this.planteles.filter(p => p.siglas_subsistema === sub || p.codigo_subsistema === sub).length;
         },
         cambiarPagina(nueva) {
             if (nueva >= 1 && nueva <= this.totalPaginas) {
                 this.paginaActual = nueva;
             }
         },
         resolverLogo(p) {
             if (p.ruta_emblema) return '{{ asset('') }}' + p.ruta_emblema.replace(/^\/+/, '');
             if (p.logo_plantel) return '{{ asset('') }}' + p.logo_plantel.replace(/^\/+/, '');
             if (p.logo_subsistema) return '{{ asset('') }}' + p.logo_subsistema.replace(/^\/+/, '');
             return null;
         }
     }"
     x-init="$watch('busqueda', () => paginaActual = 1); $watch('subsistemaSeleccionado', () => paginaActual = 1); $watch('porPagina', () => paginaActual = 1)">

    <!-- =========================================================================
         ENCABEZADO DE PÁGINA INSTITUCIONAL
         ========================================================================= -->
    <header class="ri-page-header flex flex-col md:flex-row md:items-center md:justify-between gap-4 pb-6 border-b border-slate-200 dark:border-slate-800">
        <div class="space-y-1.5">
            <span class="ri-page-kicker inline-flex items-center gap-2 text-xs font-black uppercase tracking-wider text-[var(--ri-primary)] dark:text-[#ffcd65]">
                <i class="fas fa-school-flag"></i> Padrón Oficial de Instituciones Acreditadas
            </span>
            <h1 class="ri-page-title text-2xl sm:text-3xl font-black text-slate-900 dark:text-white uppercase tracking-tight"
                style="font-family: 'Montserrat', sans-serif;">
                Planteles de Educación Media Superior Validados
            </h1>
            <p class="ri-page-subtitle text-xs sm:text-sm text-slate-600 dark:text-slate-300 max-w-3xl font-normal leading-relaxed">
                Directorio oficial de bachilleratos, preparatorias y colegios con participación confirmada en la 
                <strong>{{ $convocatoria->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}</strong>. 
                Los estudiantes regulares de estos planteles pueden inscribirse y concursar con pase preferencial.
            </p>
        </div>

        <div class="flex items-center gap-3 shrink-0">
            <div class="px-5 py-2.5 rounded-2xl bg-gradient-to-br from-[var(--ri-primary)] to-[#0d1b33] border-2 border-[#bc955c] shadow-lg text-center text-white">
                <span class="text-2xl sm:text-3xl font-black text-[#ffcd65] block font-mono" x-text="planteles.length">0</span>
                <span class="text-[9px] uppercase font-black text-slate-200 tracking-wider">Planteles Confirmados</span>
            </div>
            
            <a href="{{ route('login') }}"
               class="ri-btn ri-btn-gold px-4 py-2.5 rounded-xl font-black text-xs shadow-md hover:scale-105 transition flex items-center gap-2">
                <i class="fas fa-arrow-right-to-bracket"></i>
                <span>Acceso Institucional</span>
            </a>
        </div>
    </header>

    <!-- =========================================================================
         BANNER DE REGLA INSTITUCIONAL DE EXCLUSIÓN POR PLANTEL
         ========================================================================= -->
    <div class="p-3.5 rounded-2xl bg-gradient-to-r from-[#0d1b33] via-[var(--ri-primary)] to-[#0d1b33] border border-[#bc955c]/60 shadow-md text-white flex flex-col sm:flex-row items-center justify-between gap-3">
        <div class="flex items-center gap-3">
            <div class="size-10 rounded-xl bg-amber-400/20 border border-amber-300/40 text-amber-300 flex items-center justify-center shrink-0">
                <i class="fas fa-shield-halved text-lg"></i>
            </div>
            <div>
                <h2 class="text-xs font-black uppercase text-amber-300 tracking-wider">Regla Estricta de Exclusión por Plantel</h2>
                <p class="text-[11px] text-slate-200 leading-snug">
                    Por rigor ético e imparcialidad, los reactivos elaborados por docentes de un plantel jamás se aplicarán a sustentantes de ese mismo plantel.
                </p>
            </div>
        </div>
        <div class="shrink-0 flex items-center gap-2">
            <span class="text-[10px] font-mono font-bold text-[#ffcd65] bg-black/40 px-3 py-1 rounded-lg border border-[#bc955c]/40">
                Criterio 100% Auditado
            </span>
        </div>
    </div>

    <!-- =========================================================================
         BARRA DE HERRAMIENTAS, FILTROS Y CONMUTADOR DE VISTAS (TABLA / TARJETAS)
         ========================================================================= -->
    <div class="ri-card p-4 sm:p-5 rounded-2xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-[#0f1d33] shadow-md space-y-4">
        
        <!-- Fila Superior: Buscador Rápido, Conmutador Tabla/Tarjetas y Selección por Página -->
        <div class="flex flex-col md:flex-row gap-3 items-stretch md:items-center justify-between">
            <div class="relative flex-1">
                <div class="absolute inset-y-0 left-0 pl-3.5 flex items-center pointer-events-none text-slate-400">
                    <i class="fas fa-magnifying-glass text-xs"></i>
                </div>
                <input type="text"
                       x-model="busqueda"
                       placeholder="Buscar por nombre de escuela, CCT, código postal, municipio o subsistema..."
                       class="w-full pl-9 pr-9 py-2.5 rounded-xl bg-slate-50 dark:bg-[#0a1424] border border-slate-300 dark:border-white/20 text-slate-900 dark:text-white placeholder-slate-400 text-xs focus:outline-none focus:border-[#bc955c] focus:ring-1 focus:ring-[#bc955c] transition">
                <button type="button"
                        x-show="busqueda"
                        @click="busqueda = ''"
                        class="absolute inset-y-0 right-0 pr-3 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-white text-xs">
                    <i class="fas fa-times-circle"></i>
                </button>
            </div>

            <div class="flex items-center gap-2 shrink-0 flex-wrap">
                <!-- Selector de vista: Tabla (DataGrid) vs Tarjetas -->
                <div class="inline-flex rounded-xl bg-slate-100 dark:bg-white/5 p-1 border border-slate-200 dark:border-white/10">
                    <button type="button"
                            @click="vistaModalidad = 'tabla'"
                            :class="vistaModalidad === 'tabla' ? 'bg-[#0d1b33] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-table-list"></i>
                        <span>Lista (Tabla)</span>
                    </button>
                    <button type="button"
                            @click="vistaModalidad = 'tarjetas'"
                            :class="vistaModalidad === 'tarjetas' ? 'bg-[#0d1b33] text-white shadow-sm' : 'text-slate-600 dark:text-slate-300 hover:text-slate-900'"
                            class="px-3 py-1.5 rounded-lg text-xs font-bold transition flex items-center gap-1.5 cursor-pointer">
                        <i class="fas fa-grip"></i>
                        <span>Tarjetas</span>
                    </button>
                </div>

                <!-- Selector de Paginación Universal: 10, 20, 30 registros -->
                <div class="flex items-center gap-1.5 bg-slate-100 dark:bg-white/5 px-3 py-1.5 rounded-xl border border-slate-200 dark:border-white/10 text-xs font-semibold text-slate-700 dark:text-slate-300">
                    <span class="text-[11px] font-bold">Mostrar:</span>
                    <select x-model.number="porPagina"
                            class="bg-white dark:bg-[#0a1424] border border-slate-300 dark:border-white/20 rounded-lg px-2 py-1 text-xs font-bold text-slate-900 dark:text-white focus:outline-none focus:border-[#bc955c]">
                        <option value="10">10</option>
                        <option value="20">20</option>
                        <option value="30">30</option>
                    </select>
                </div>

                <!-- Botón General 'Todos los Subsistemas' -->
                <button type="button"
                        @click="subsistemaSeleccionado = 'TODOS'"
                        class="px-3.5 py-2 rounded-xl text-xs font-black transition cursor-pointer shrink-0 shadow-sm"
                        :class="subsistemaSeleccionado === 'TODOS'
                            ? 'bg-[#bc955c] text-[#0d1b33] font-black'
                            : 'bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/10'">
                    Todos (<span x-text="planteles.length"></span>)
                </button>
            </div>
        </div>

        <!-- Fila Inferior: Pastillas de Selección por Subsistema con Contadores -->
        <div class="flex flex-wrap items-center gap-1.5 pt-2 border-t border-slate-100 dark:border-white/10">
            <span class="text-[10px] font-bold text-slate-500 dark:text-slate-400 uppercase tracking-wider mr-1">
                Filtrar por Subsistema:
            </span>
            <template x-for="sub in listaSubsistemas" :key="sub">
                <button type="button"
                        @click="subsistemaSeleccionado = (subsistemaSeleccionado === sub ? 'TODOS' : sub)"
                        class="px-3 py-1 rounded-lg text-[11px] font-bold transition cursor-pointer flex items-center gap-1.5"
                        :class="subsistemaSeleccionado === sub
                            ? 'bg-[#0f766e] text-white shadow'
                            : 'bg-slate-100 dark:bg-white/5 hover:bg-slate-200 dark:hover:bg-white/10 text-slate-700 dark:text-slate-300 border border-slate-200 dark:border-white/10'">
                    <span x-text="sub"></span>
                    <span class="text-[9px] px-1.5 py-0.2 rounded-full font-mono"
                          :class="subsistemaSeleccionado === sub ? 'bg-[#ffcd65] text-[#0d1b33]' : 'bg-slate-200 dark:bg-white/10 text-slate-600 dark:text-slate-400'"
                          x-text="contarPorSubsistema(sub)"></span>
                </button>
            </template>
        </div>

    </div>

    <!-- =========================================================================
         MODALIDAD A: LISTA TABLE-DATA (DATAGRID CON LOGO/ESCUDO EN MINIATURA)
         ========================================================================= -->
    <div x-show="vistaModalidad === 'tabla' && plantelesFiltrados.length > 0"
         class="ri-card bg-white dark:bg-[#0e192d] rounded-2xl border border-slate-200 dark:border-white/10 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs border-collapse">
                <thead>
                    <tr class="bg-[#0d1b33] text-white border-b border-[#bc955c]/30 text-[11px] font-black uppercase tracking-wider">
                        <th class="py-3 px-4 w-14 text-center">Escudo</th>
                        <th class="py-3 px-4 w-28">Clave CCT</th>
                        <th class="py-3 px-4 min-w-[220px]">Plantel / Escuela</th>
                        <th class="py-3 px-4 min-w-[150px]">Subsistema</th>
                        <th class="py-3 px-4 min-w-[140px]">Ubicación</th>
                        <th class="py-3 px-4 text-center w-28">Estatus</th>
                        <th class="py-3 px-4 text-right w-24">Acción</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 dark:divide-white/5 font-medium text-slate-800 dark:text-slate-200">
                    <template x-for="p in plantelesPaginados" :key="p.clave_plantel">
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-white/5 transition duration-150">
                            <!-- Miniatura del Escudo o Logotipo Institucional -->
                            <td class="py-3 px-4 text-center">
                                <div class="size-11 rounded-xl bg-white border border-slate-200 dark:border-white/20 flex items-center justify-center p-1 mx-auto overflow-hidden shadow-xs">
                                    <template x-if="resolverLogo(p)">
                                        <img :src="resolverLogo(p)"
                                             :alt="p.nombre_plantel || p.nombre"
                                             class="max-h-full max-w-full object-contain">
                                    </template>
                                    <span x-show="!resolverLogo(p)" class="text-xs font-black text-[#0f766e]">
                                        <i class="fas fa-school"></i>
                                    </span>
                                </div>
                            </td>

                            <!-- Clave CCT -->
                            <td class="py-3 px-4">
                                <span class="px-2.5 py-1 rounded-lg bg-slate-100 dark:bg-[#0a1424] text-[#0d1b33] dark:text-[#ffcd65] font-mono font-black border border-slate-200 dark:border-white/15 block text-center"
                                      x-text="p.clave_plantel"></span>
                            </td>

                            <!-- Nombre del Plantel -->
                            <td class="py-3 px-4">
                                <p class="font-black text-slate-900 dark:text-white text-xs sm:text-sm leading-snug"
                                   x-text="p.nombre_plantel || p.nombre"></p>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5"
                                   x-text="'Sostenimiento ' + (p.tipo_sostenimiento || 'PÚBLICO')"></p>
                            </td>

                            <!-- Subsistema -->
                            <td class="py-3 px-4">
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[10px] font-black bg-teal-50 dark:bg-teal-950/40 text-teal-800 dark:text-teal-300 border border-teal-200 dark:border-teal-800"
                                      x-text="p.siglas_subsistema || p.codigo_subsistema"></span>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 truncate max-w-xs mt-0.5"
                                   x-text="p.nombre_subsistema"></p>
                            </td>

                            <!-- Ubicación Geográfica -->
                            <td class="py-3 px-4">
                                <p class="font-bold text-slate-900 dark:text-slate-100 flex items-center gap-1">
                                    <i class="fas fa-location-dot text-[#bc955c] text-[10px]"></i>
                                    <span x-text="p.municipio || 'Nayarit'"></span>
                                </p>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400"
                                   x-text="(p.localidad ? p.localidad + ' · ' : '') + 'C.P. ' + (p.codigo_postal || 'N/D')"></p>
                            </td>

                            <!-- Estatus de Validación -->
                            <td class="py-3 px-4 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-[10px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                                    <i class="fas fa-circle-check text-emerald-600 dark:text-emerald-400"></i>
                                    <span>Validado</span>
                                </span>
                            </td>

                            <!-- Botón de Acción -->
                            <td class="py-3 px-4 text-right">
                                <a href="{{ route('login') }}"
                                   class="inline-flex items-center gap-1 px-3 py-1.5 rounded-lg bg-[#0f766e] hover:bg-[#0d9488] text-white font-bold text-[11px] shadow-xs transition">
                                    <span>Acceso</span>
                                    <i class="fas fa-chevron-right text-[8px]"></i>
                                </a>
                            </td>
                        </tr>
                    </template>
                </tbody>
            </table>
        </div>
    </div>

    <!-- =========================================================================
         MODALIDAD B: GRILLA DE TARJETAS (CON LOGO/ESCUDO EN MINIATURA)
         ========================================================================= -->
    <div x-show="vistaModalidad === 'tarjetas' && plantelesFiltrados.length > 0"
         class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
        
        <template x-for="p in plantelesPaginados" :key="p.clave_plantel">
            <div class="bg-white dark:bg-[#0e192d] rounded-2xl p-4 sm:p-5 text-slate-900 dark:text-white shadow-sm border border-slate-200 dark:border-white/10 hover:border-emerald-500 dark:hover:border-emerald-500 hover:shadow-xl transition-all duration-200 flex flex-col justify-between group">
                
                <div>
                    <!-- Header de la Tarjeta del Plantel con Escudo en miniatura -->
                    <div class="flex items-start justify-between gap-3 mb-3">
                        <div class="flex items-center gap-2.5">
                            <div class="size-12 rounded-xl bg-white border border-slate-200 dark:border-white/20 flex items-center justify-center p-1.5 overflow-hidden shrink-0 shadow-xs">
                                <template x-if="resolverLogo(p)">
                                    <img :src="resolverLogo(p)"
                                         :alt="p.nombre_plantel || p.nombre"
                                         class="max-h-full max-w-full object-contain">
                                </template>
                                <span x-show="!resolverLogo(p)" class="text-sm font-black text-[#0f766e]">
                                    <i class="fas fa-school"></i>
                                </span>
                            </div>
                            <div>
                                <span class="px-2 py-0.5 rounded bg-[var(--ri-primary)] text-white font-mono text-[10px] font-black uppercase tracking-wider shadow-xs"
                                      x-text="p.clave_plantel"></span>
                                <p class="text-[10px] text-slate-500 dark:text-slate-400 mt-0.5"
                                   x-text="'C.P. ' + (p.codigo_postal || 'N/D')"></p>
                            </div>
                        </div>
                        
                        <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[9px] font-black uppercase tracking-wider bg-emerald-100 text-emerald-800 dark:bg-emerald-900/40 dark:text-emerald-300 border border-emerald-300 dark:border-emerald-700">
                            <i class="fas fa-check-circle text-emerald-600 dark:text-emerald-400"></i>
                            <span>Validado</span>
                        </span>
                    </div>

                    <!-- Nombre del Plantel -->
                    <h3 class="text-sm font-black text-slate-900 dark:text-white leading-snug group-hover:text-[var(--ri-primary)] dark:group-hover:text-[#ffcd65] transition"
                        x-text="p.nombre_plantel || p.nombre"></h3>
                    
                    <!-- Información Geográfica y Académica -->
                    <div class="mt-3 space-y-1.5 text-xs text-slate-600 dark:text-slate-300">
                        <div class="flex items-center gap-1.5">
                            <i class="fas fa-graduation-cap text-[#bc955c] text-xs shrink-0"></i>
                            <span class="font-bold text-slate-800 dark:text-slate-100" x-text="p.siglas_subsistema || p.codigo_subsistema"></span>
                            <span class="text-slate-400">•</span>
                            <span class="truncate text-[11px]" x-text="p.nombre_subsistema"></span>
                        </div>
                        <div class="flex items-center gap-1.5">
                            <i class="fas fa-location-dot text-[#0f766e] dark:text-[#ffcd65] text-xs shrink-0"></i>
                            <span class="text-[11px]" x-text="(p.municipio || 'Nayarit') + (p.localidad ? ', ' + p.localidad : '')"></span>
                        </div>
                    </div>
                </div>

                <!-- Footer de la Tarjeta con Estatus Institucional -->
                <div class="mt-4 pt-3 border-t border-slate-100 dark:border-white/10 flex items-center justify-between gap-2">
                    <span class="text-[10px] font-bold text-emerald-700 dark:text-emerald-300 bg-emerald-50 dark:bg-emerald-950/40 px-2 py-0.5 rounded border border-emerald-200 dark:border-emerald-800">
                        Acreditado {{ $convocatoriaActiva?->anio ?? date('Y') }}
                    </span>
                    <a href="{{ route('login') }}"
                       class="px-3 py-1.5 rounded-xl text-[11px] font-black text-white hover:brightness-110 shadow transition flex items-center gap-1.5 shrink-0"
                       style="background: var(--ri-primary);">
                        <span>Acceso EMS</span>
                        <i class="fas fa-chevron-right text-[9px]"></i>
                    </a>
                </div>

            </div>
        </template>

    </div>

    <!-- =========================================================================
         BARRA DE PAGINACIÓN UNIVERSAL (10, 20, 30 REGISTROS CON BOTONES)
         ========================================================================= -->
    <div x-show="plantelesFiltrados.length > 0"
         class="p-4 rounded-2xl bg-white dark:bg-[#0e192d] border border-slate-200 dark:border-white/10 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs shadow-sm">
        <div class="text-slate-600 dark:text-slate-300">
            Mostrando 
            <strong class="text-slate-900 dark:text-white" x-text="Math.min((paginaActual - 1) * porPagina + 1, plantelesFiltrados.length)"></strong>
            a 
            <strong class="text-slate-900 dark:text-white" x-text="Math.min(paginaActual * porPagina, plantelesFiltrados.length)"></strong>
            de 
            <strong class="text-slate-900 dark:text-white" x-text="plantelesFiltrados.length"></strong>
            planteles validados
        </div>

        <div class="flex items-center gap-1.5">
            <button type="button"
                    @click="cambiarPagina(paginaActual - 1)"
                    :disabled="paginaActual <= 1"
                    :class="paginaActual <= 1 ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-100 dark:hover:bg-white/10 cursor-pointer'"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-white/15 text-slate-700 dark:text-white font-bold transition flex items-center gap-1">
                <i class="fas fa-chevron-left text-[10px]"></i>
                <span>Anterior</span>
            </button>

            <div class="px-3 py-1.5 rounded-lg bg-slate-100 dark:bg-white/5 font-mono font-bold text-slate-800 dark:text-slate-200">
                Pág. <span x-text="paginaActual"></span> / <span x-text="totalPaginas"></span>
            </div>

            <button type="button"
                    @click="cambiarPagina(paginaActual + 1)"
                    :disabled="paginaActual >= totalPaginas"
                    :class="paginaActual >= totalPaginas ? 'opacity-40 cursor-not-allowed' : 'hover:bg-slate-100 dark:hover:bg-white/10 cursor-pointer'"
                    class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-white/15 text-slate-700 dark:text-white font-bold transition flex items-center gap-1">
                <span>Siguiente</span>
                <i class="fas fa-chevron-right text-[10px]"></i>
            </button>
        </div>
    </div>

    <!-- =========================================================================
         ESTADO VACÍO CUANDO NO HAY COINCIDENCIAS
         ========================================================================= -->
    <div x-show="plantelesFiltrados.length === 0"
         x-cloak
         class="ri-card p-10 text-center space-y-3 rounded-2xl border border-slate-200 dark:border-white/10 bg-white dark:bg-[#0f1d33]">
        <div class="size-14 rounded-full bg-slate-100 dark:bg-white/5 border border-slate-200 dark:border-white/10 flex items-center justify-center mx-auto text-slate-400 text-2xl">
            <i class="fas fa-school-circle-xmark"></i>
        </div>
        <h3 class="text-base font-black text-slate-800 dark:text-white uppercase tracking-wider">
            No se encontraron planteles con ese criterio
        </h3>
        <p class="text-xs text-slate-500 dark:text-slate-400 max-w-md mx-auto">
            Verifica la ortografía o intenta buscar por municipio, código postal, siglas del subsistema o clave CCT del centro de trabajo.
        </p>
        <button type="button"
                @click="busqueda = ''; subsistemaSeleccionado = 'TODOS'"
                class="px-4 py-2 rounded-xl bg-[var(--ri-primary)] text-white font-bold text-xs hover:bg-[#14294d] shadow transition cursor-pointer">
            Restablecer Filtros
        </button>
    </div>

    <!-- =========================================================================
         LLAMADO A LA ACCIÓN INFERIOR Y ENLACES OFICIALES
         ========================================================================= -->
    <div class="p-6 rounded-2xl bg-gradient-to-r from-slate-100 to-slate-200 dark:from-[#0d1b33] dark:to-[#14294d] border border-slate-200 dark:border-[#bc955c]/30 flex flex-col md:flex-row items-center justify-between gap-4">
        <div class="space-y-1 text-center md:text-left">
            <h3 class="text-sm font-black text-slate-900 dark:text-white uppercase">
                ¿Tu plantel aún no figura en el padrón oficial?
            </h3>
            <p class="text-xs text-slate-600 dark:text-slate-300 max-w-xl">
                Los directores y coordinadores pueden solicitar su acreditación oficial enviando los criterios de evaluación requeridos a vinculación del ITNN.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0">
            <a href="{{ route('convocatoria') }}" wire:navigate
               class="px-4 py-2 rounded-xl border border-slate-300 dark:border-white/20 text-xs font-bold text-slate-700 dark:text-white hover:bg-white dark:hover:bg-white/10 transition">
                <i class="fas fa-file-pdf mr-1 text-[#bc955c]"></i> Consultar Bases
            </a>
            <a href="{{ route('contacto') }}" wire:navigate
               class="btn-gold px-4 py-2 rounded-xl text-xs font-black shadow hover:scale-105 transition">
                <i class="fas fa-envelope mr-1"></i> Contactar Vinculación
            </a>
        </div>
    </div>

</div>
