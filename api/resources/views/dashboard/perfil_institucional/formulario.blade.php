@php
    $perfil = $perfil ?? app(\App\Services\PerfilInstitucionalService::class)->obtenerPerfil();
    $usuarioPerfil = auth('web')->user() ?? auth('api')->user();
    $rawRol = strtoupper((string) ($usuarioPerfil?->codigo_rol ?? 'INVITADO'));
    $esSuperAdminPerfil = (bool) ($usuarioPerfil && ($usuarioPerfil->esSuperAdmin() || in_array($rawRol, ['SUPER_ADMIN', 'ADM'], true)));
    $esAdmin = $esAdmin ?? (in_array($rawRol, ['SUPER_ADMIN', 'ADMIN', 'ADM', 'DIR_ITNN'], true) || $esSuperAdminPerfil);
    $soloLectura = $soloLectura ?? !$esAdmin;
    $generosCat = \Illuminate\Support\Facades\DB::table('vw_cat_generos')->orderBy('codigo_genero')->get();
    $resumenDomicilioItnn = trim(implode(' · ', array_filter([
        $perfil?->colonia_comunidad ?? 'El Venado',
        $perfil?->municipio ?? 'Ruiz',
        $perfil?->estado ?? 'Nayarit',
        ! empty($perfil?->codigo_postal) ? 'CP ' . $perfil->codigo_postal : 'CP 63610',
    ])));
@endphp

<div id="perfilInstitucionalApp"
     data-es-super-admin="{{ $esSuperAdminPerfil ? '1' : '0' }}"
     class="w-full max-w-none space-y-6 select-none animate-fadeIn">
    <!-- =========================================================================
         1. ENCABEZADO INSTITUCIONAL CON BADGES Y ACCIONES PRINCIPALES
         ========================================================================= -->
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 bg-white dark:bg-slate-800/95 p-6 rounded-2xl border border-slate-200 dark:border-slate-700/80 shadow-xs">
        <div class="flex items-start gap-4">
            <div class="w-14 h-14 rounded-2xl bg-teal-50 dark:bg-teal-950/40 border border-teal-200 dark:border-teal-800/60 p-2 flex items-center justify-center shrink-0 shadow-xs">
                <img 
                    id="headerLogoPreview" 
                    src="{{ $perfil?->logo_principal_url ?? asset('images/logos/logo_itnn.png') }}" 
                    alt="Logo ITNN" 
                    class="w-full h-full object-contain"
                    data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}"
                />
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h1 class="text-xl sm:text-2xl font-black text-slate-800 dark:text-slate-100 tracking-tight">
                        Perfil Institucional del Plantel ITNN
                    </h1>
                    <span class="inline-flex items-center gap-1.5 px-3 py-0.5 rounded-full text-xs font-bold bg-teal-100 dark:bg-teal-900/50 text-teal-800 dark:text-teal-200 border border-teal-300 dark:border-teal-700">
                        <span class="w-2 h-2 rounded-full bg-teal-500 animate-pulse"></span>
                        <span id="badgeClavePlantel">{{ $perfil?->clave_plantel ?? '18DIT0005W' }}</span>
                    </span>
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-100 dark:bg-amber-900/40 text-amber-800 dark:text-amber-300 border border-amber-300 dark:border-amber-700/50">
                        Sede Anfitriona Oficial
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                    Fuente oficial de identidad institucional para Login, Encabezados, Constancias foliadas con QR, Diplomas y Reportes de la Olimpiada Reto Iguana.
                </p>
            </div>
        </div>

        <!-- Botones de Acción Global -->
        <div class="flex items-center gap-2.5 self-end lg:self-center">
            @if(!$soloLectura)
            <button
                type="button"
                id="btnGuardarPerfilGlobal"
                data-perfil-accion="guardar"
                class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 active:bg-teal-800 text-white text-xs font-bold transition flex items-center gap-2 shadow-md hover:shadow-teal-500/20 cursor-pointer"
            >
                <svg id="btnGuardarIcono" class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 12.75l6 6 9-13.5" />
                </svg>
                <span id="btnGuardarSpinner" class="hidden w-4 h-4 border-2 border-white border-t-transparent rounded-full animate-spin"></span>
                <span id="btnGuardarTexto">Guardar</span>
            </button>
            @endif
        </div>
    </div>

    <!-- Alertas y Notificaciones Dinámicas -->
    <div id="alertaPerfil" class="hidden rounded-xl p-4 text-xs font-bold flex items-center gap-3 transition-all" role="alert"></div>

    <!-- =========================================================================
         2. NAV-TABS OFICIALES GLOBALES + HEROICONS ACOPLADOS AL CUERPO (PLA-154)
         ========================================================================= -->
    <div class="bs-tabs-coupled">
        <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones del Perfil Institucional">
            <li class="bs-tab-item">
                <button
                    type="button"
                    role="tab"
                    aria-selected="true"
                    id="tab-btn-identidad"
                    data-tab-target="seccion-identidad"
                    class="tab-nav-btn active bs-tab bs-tab-active whitespace-nowrap"
                >
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.building-library', ['solid' => false])
                    </span>
                    <span>1. Identidad</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    id="tab-btn-imagen"
                    data-tab-target="seccion-imagen"
                    class="tab-nav-btn bs-tab bs-tab-inactive whitespace-nowrap"
                >
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.sparkles', ['solid' => false])
                    </span>
                    <span>2. Imagen y Logos</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    id="tab-btn-contacto"
                    data-tab-target="seccion-contacto"
                    class="tab-nav-btn bs-tab bs-tab-inactive whitespace-nowrap"
                >
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.megaphone', ['solid' => false])
                    </span>
                    <span>3. Contacto y Redes</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    id="tab-btn-direccion"
                    data-tab-target="seccion-direccion"
                    class="tab-nav-btn bs-tab bs-tab-inactive whitespace-nowrap"
                >
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.home', ['solid' => false])
                    </span>
                    <span>4. Ubicación y Domicilio</span>
                </button>
            </li>
            <li class="bs-tab-item">
                <button
                    type="button"
                    role="tab"
                    aria-selected="false"
                    id="tab-btn-autoridades"
                    data-tab-target="seccion-autoridades"
                    class="tab-nav-btn bs-tab bs-tab-inactive whitespace-nowrap"
                >
                    <span class="size-4 inline-flex items-center justify-center shrink-0">
                        @include('partials.heroicons.user-group', ['solid' => false])
                    </span>
                    <span>5. Dirección del Plantel</span>
                </button>
            </li>
        </ul>

    <!-- =========================================================================
         3. FORMULARIO PRINCIPAL DE CAPTURA ASÍNCRONA (SIN RECARGA COMPLETA)
         ========================================================================= -->
    <form id="formPerfilInstitucional" enctype="multipart/form-data" novalidate>
        @csrf
        <input type="hidden" name="clave_plantel" id="inputClavePlantel" value="{{ $perfil?->clave_plantel ?? '18DIT0005W' }}">

        <!-- ---------------------------------------------------------------------
             SECCIÓN 1: IDENTIDAD INSTITUCIONAL
             --------------------------------------------------------------------- -->
        <div id="seccion-identidad" class="seccion-tab-content bs-tab-panel-wrapper space-y-6">
            <div class="border-b border-slate-100 dark:border-slate-700/60 pb-4">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                    <span>A. Identidad Institucional Oficial</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Definición formal del nombre, lema y siglas institucionales que identifican al plantel en todo el estado de Nayarit.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <!-- Nombre Oficial (Obligatorio) -->
                <div class="md:col-span-2 space-y-1.5">
                    <label for="nombre_oficial" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Nombre Oficial de la Institución <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="nombre_oficial" 
                        id="nombre_oficial" 
                        required
                        value="{{ old('nombre_oficial', $perfil?->nombre_oficial ?? 'Tecnológico Nacional de México - Instituto Tecnológico del Norte de Nayarit') }}"
                        placeholder="Ej. Tecnológico Nacional de México - Instituto Tecnológico del Norte de Nayarit"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 focus:border-transparent outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Nombre Corto / Siglas (Obligatorio) -->
                <div class="space-y-1.5">
                    <label for="nombre_corto" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Nombre Corto / Siglas <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="nombre_corto" 
                        id="nombre_corto" 
                        required
                        maxlength="50"
                        value="{{ old('nombre_corto', $perfil?->nombre_corto ?? 'ITNN') }}"
                        placeholder="Ej. ITNN"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-black uppercase tracking-wider focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Subsistema Educativo (Obligatorio) -->
                <div class="space-y-1.5">
                    <label for="subsistema" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Subsistema Educativo <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="subsistema" 
                        id="subsistema" 
                        required
                        value="{{ old('subsistema', $perfil?->subsistema ?? 'TecNM') }}"
                        placeholder="Ej. TecNM / Tecnológico Nacional de México"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Tipo de Institución -->
                <div class="space-y-1.5">
                    <label for="tipo_institucion" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Tipo de Institución <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="tipo_institucion" 
                        id="tipo_institucion" 
                        required
                        value="{{ old('tipo_institucion', $perfil?->tipo_institucion ?? 'Educación Superior') }}"
                        placeholder="Ej. Instituto Tecnológico / Educación Superior"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Lema Institucional (Obligatorio) -->
                <div class="md:col-span-2 space-y-1.5">
                    <label for="lema" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Lema Institucional Oficial <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="lema" 
                        id="lema" 
                        required
                        value="{{ old('lema', $perfil?->lema ?? 'Ciencia, Tecnología e Innovación para el Desarrollo') }}"
                        placeholder="Ej. Ciencia, Tecnología e Innovación para el Desarrollo"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs italic focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Eslogan de Campaña o Evento -->
                <div class="space-y-1.5">
                    <label for="eslogan_campana" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Eslogan de Campaña / Evento
                    </label>
                    <input 
                        type="text" 
                        name="eslogan_campana" 
                        id="eslogan_campana" 
                        value="{{ old('eslogan_campana', $perfil?->eslogan_campana ?? 'Somos Iguanas · Reto Iguana 2027') }}"
                        placeholder="Ej. Somos Iguanas"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- RFC Institucional -->
                <div class="space-y-1.5">
                    <label for="rfc_institucional" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        RFC Institucional
                    </label>
                    <input 
                        type="text" 
                        name="rfc_institucional" 
                        id="rfc_institucional" 
                        maxlength="15"
                        value="{{ old('rfc_institucional', $perfil?->rfc_institucional ?? 'ITN1009087H5') }}"
                        placeholder="Ej. ITN1009087H5"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Clave Institucional / CCT -->
                <div class="space-y-1.5">
                    <label for="clave_institucional" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Clave de Centro de Trabajo (CCT)
                    </label>
                    <input 
                        type="text" 
                        name="clave_institucional" 
                        id="clave_institucional" 
                        maxlength="30"
                        value="{{ old('clave_institucional', $perfil?->clave_institucional ?? '18DIT0005W') }}"
                        placeholder="Ej. 18DIT0005W"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono uppercase focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Estatus del Perfil -->
                <div class="space-y-1.5">
                    <label for="cve_estatus_perfil" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Estatus de Publicación
                    </label>
                    <select 
                        name="cve_estatus_perfil" 
                        id="cve_estatus_perfil"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-bold focus:ring-2 focus:ring-teal-500 outline-none transition"
                    >
                        <option value="ACTIVO" {{ ($perfil?->cve_estatus_perfil ?? 'ACTIVO') === 'ACTIVO' ? 'selected' : '' }}>ACTIVO - Perfil Oficial y Público</option>
                        <option value="BORRADOR" {{ ($perfil?->cve_estatus_perfil ?? '') === 'BORRADOR' ? 'selected' : '' }}>BORRADOR - En Edición Interna</option>
                        <option value="INACTIVO" {{ ($perfil?->cve_estatus_perfil ?? '') === 'INACTIVO' ? 'selected' : '' }}>INACTIVO - Deshabilitado</option>
                    </select>
                </div>

                <!-- Descripción Breve -->
                <div class="md:col-span-2 lg:col-span-3 space-y-1.5">
                    <label for="descripcion" class="block text-xs font-bold text-slate-700 dark:text-slate-200 flex justify-between">
                        <span>Descripción Breve del Plantel</span>
                        <span id="charCountDesc" class="text-[11px] text-slate-400 font-normal">0 / 500 caracteres</span>
                    </label>
                    <textarea 
                        name="descripcion" 
                        id="descripcion" 
                        rows="3" 
                        maxlength="500"
                        placeholder="Descripción oficial que sintetiza la misión y aporte educativo del ITNN a la región norte del estado de Nayarit..."
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    >{{ old('descripcion', $perfil?->descripcion ?? 'Institución de educación superior tecnológica comprometida con la excelencia académica, la investigación y el desarrollo integral del norte del estado de Nayarit.') }}</textarea>
                </div>
            </div>

            <!-- Navegación de Sección -->
            <div class="flex justify-end pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <button 
                    type="button" 
                    data-tab-nav="seccion-imagen"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <span>Siguiente: Imagen y Logos</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- ---------------------------------------------------------------------
             SECCIÓN 2: IMAGEN INSTITUCIONAL Y LOGOTIPOS OFICIALES (DATAGRID · PLA-151)
             --------------------------------------------------------------------- -->
        <div id="seccion-imagen" class="seccion-tab-content hidden bs-tab-panel-wrapper space-y-5">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 border-b border-slate-100 dark:border-slate-700/60 pb-4">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                        <span>B. Imagen Institucional y Logotipos del Evento en Curso</span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Administra los logotipos, banners y recursos visuales vigentes en una vista ordenada con miniatura, tipo de imagen, reemplazo y retiro.
                    </p>
                </div>
                @if(!$soloLectura)
                    <button type="button" id="btnAgregarMedioInstitucional" data-perfil-accion="abrir-medio" class="ri-btn ri-btn-primary text-xs px-4 py-2 flex items-center gap-1.5 shrink-0 cursor-pointer">
                        <i class="fas fa-plus"></i>
                        <span>+ Agregar / Subir Imagen</span>
                    </button>
                @endif
            </div>

            <!-- Barra de búsqueda y filtro de tipo -->
            <div class="flex flex-col sm:flex-row items-center justify-between gap-3">
                <input type="text" id="filtroBuscarMedioInst" placeholder="Filtrar por tipo de imagen, archivo o descripción..." class="ri-input text-xs w-full sm:max-w-md">
                <span id="contadorMediosInst" class="ri-badge ri-badge-primary text-[11px]">Evento en curso · Activos</span>
            </div>

            <!-- DataGrid Paginado de Imágenes Institucionales -->
            <div class="ri-card overflow-hidden border border-slate-200 dark:border-slate-700 rounded-xl">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-xs border-collapse">
                        <thead class="bg-slate-100 dark:bg-slate-900 text-slate-700 dark:text-slate-200 font-black uppercase text-[10.5px] tracking-wider border-b border-slate-200 dark:border-slate-700">
                            <tr>
                                <th class="py-3 px-3.5 text-center w-24">Miniatura</th>
                                <th class="py-3 px-3.5">Tipo de Imagen</th>
                                <th class="py-3 px-3.5">Archivo y Descripción</th>
                                <th class="py-3 px-3.5 text-center">Vigencia</th>
                                <th class="py-3 px-3.5 text-center w-44">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="tbodyMediosInstitucionalesBD"
                               data-ri-autolist="gridMediosInstitucionales"
                               data-ri-empty="Sin imágenes institucionales registradas para el evento en curso."
                               class="divide-y divide-slate-100 dark:divide-slate-700/60">
                            <tr>
                                <td colspan="5" class="py-6 text-center text-slate-400 text-xs">Cargando imágenes institucionales...</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                @include('partials.ri-datagrid-footer', ['gridId' => 'gridMediosInstitucionales', 'etiqueta' => 'imágenes'])
            </div>

            <!-- Navegación de Sección -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <button 
                    type="button" 
                    data-tab-nav="seccion-identidad"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-xs font-bold transition hover:bg-slate-100 dark:hover:bg-slate-700/60 cursor-pointer"
                >
                    Anterior
                </button>
                <button 
                    type="button" 
                    data-tab-nav="seccion-contacto"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <span>Siguiente: Contacto y Redes</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- ---------------------------------------------------------------------
             SECCIÓN 3: CONTACTO INSTITUCIONAL Y REDES SOCIALES
             --------------------------------------------------------------------- -->
        <div id="seccion-contacto" class="seccion-tab-content hidden bs-tab-panel-wrapper space-y-6">
            <div class="border-b border-slate-100 dark:border-slate-700/60 pb-4">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                    <span>C. Contacto Institucional y Canales Oficiales</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Vías de comunicación institucional para soporte a estudiantes, coordinadores de planteles EMS y autoridades.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
                <!-- Sitio Web (Obligatorio) -->
                <div class="space-y-1.5">
                    <label for="sitio_web" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Sitio Web Institucional <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="url" 
                        name="sitio_web" 
                        id="sitio_web" 
                        required
                        value="{{ old('sitio_web', $perfil?->sitio_web ?? 'https://nortenayarit.tecnm.mx') }}"
                        placeholder="https://nortenayarit.tecnm.mx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Correo Electrónico Institucional (Obligatorio) -->
                <div class="space-y-1.5">
                    <label for="correo_institucional" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Correo Institucional <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="email" 
                        name="correo_institucional" 
                        id="correo_institucional" 
                        required
                        value="{{ old('correo_institucional', $perfil?->correo_institucional ?? 'contacto@nortenayarit.tecnm.mx') }}"
                        placeholder="contacto@nortenayarit.tecnm.mx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Correo Soporte Técnico Plataforma -->
                <div class="space-y-1.5">
                    <label for="correo_soporte" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Correo Soporte Técnico Plataforma
                    </label>
                    <input 
                        type="email" 
                        name="correo_soporte" 
                        id="correo_soporte" 
                        value="{{ old('correo_soporte', $perfil?->correo_soporte ?? '') }}"
                        placeholder="soporte.retoiguana@nortenayarit.tecnm.mx"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                {{-- Campos planos preservados de forma transparente para compatibilidad con sp_guardar_perfil_institucional --}}
                <input type="hidden" name="telefono_principal" id="telefono_principal" value="{{ old('telefono_principal', $perfil?->telefono_principal ?? '3192330440') }}">
                <input type="hidden" name="extension_telefonica" id="extension_telefonica" value="{{ old('extension_telefonica', $perfil?->extension_telefonica ?? '') }}">
                <input type="hidden" name="telefono_secundario" id="telefono_secundario" value="{{ old('telefono_secundario', $perfil?->telefono_secundario ?? '') }}">
                <input type="hidden" name="telefono_soporte" id="telefono_soporte" value="{{ old('telefono_soporte', $perfil?->telefono_soporte ?? '') }}">
                <input type="hidden" name="red_facebook" id="red_facebook" value="{{ old('red_facebook', $perfil?->red_facebook ?? '') }}">
                <input type="hidden" name="red_twitter_x" id="red_twitter_x" value="{{ old('red_twitter_x', $perfil?->red_twitter_x ?? '') }}">
                <input type="hidden" name="red_instagram" id="red_instagram" value="{{ old('red_instagram', $perfil?->red_instagram ?? '') }}">
                <input type="hidden" name="red_youtube" id="red_youtube" value="{{ old('red_youtube', $perfil?->red_youtube ?? '') }}">
                <input type="hidden" name="red_tiktok" id="red_tiktok" value="{{ old('red_tiktok', $perfil?->red_tiktok ?? '') }}">

                <!-- SPEC-018 (#2): DIRECTORIO UNIFICADO DE MEDIOS DE CONTACTO Y REDES SOCIALES (plantel_itnn -> plantel_medios_contacto <- cat_tipos_contacto) -->
                <div class="md:col-span-2 lg:col-span-3 pt-4 border-t border-slate-200 dark:border-slate-700/80 space-y-4" id="panelEntidadesContactoBD">
                    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-2">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Entidad Unificada · Validación Dinámica por Tipo</span>
                            <h3 class="text-sm font-black text-slate-800 dark:text-slate-100">Directorio Unificado de Medios de Contacto y Redes Sociales</h3>
                            <p class="text-[11px] text-slate-500 dark:text-slate-400">Página web, correo electrónico, teléfono, WhatsApp y redes oficiales en una sola tabla con validación automática.</p>
                        </div>
                        <div class="flex items-center gap-2">
                            <span id="contadorMediosContacto" class="text-[11px] font-bold text-slate-500 dark:text-slate-400">0 canal(es) activos</span>
                            <button type="button" data-perfil-accion="sincronizar-entidades" class="px-3 py-1.5 rounded-lg border border-slate-300 dark:border-slate-600 text-[11px] font-bold hover:bg-slate-100 dark:hover:bg-slate-700 cursor-pointer">
                                <i class="fas fa-sync-alt mr-1"></i> Sincronizar
                            </button>
                        </div>
                    </div>

                    @if(!$soloLectura)
                    <div class="p-4 rounded-2xl border border-slate-200 dark:border-slate-700 bg-slate-50/80 dark:bg-slate-900/50 space-y-3" id="formMedioContactoUnificado">
                        <input type="hidden" id="editMedioContactoId" value="">
                        <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-end">
                            <div class="md:col-span-3 space-y-1">
                                <label for="nuevoMedioContactoTipo" class="block text-[11px] font-bold text-slate-700 dark:text-slate-200">Tipo de Contacto <span class="text-red-500">*</span></label>
                                <select id="nuevoMedioContactoTipo" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-bold"></select>
                            </div>
                            <div class="md:col-span-4 space-y-1">
                                <label for="nuevoMedioContactoValor" class="block text-[11px] font-bold text-slate-700 dark:text-slate-200">Valor / URL / Teléfono / Correo <span class="text-red-500">*</span></label>
                                <input type="text" id="nuevoMedioContactoValor" maxlength="255" placeholder="https://nortenayarit.tecnm.mx" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-mono">
                            </div>
                            <div class="md:col-span-2 space-y-1">
                                <label for="nuevoMedioContactoEtiqueta" class="block text-[11px] font-bold text-slate-700 dark:text-slate-200">Etiqueta / Área</label>
                                <input type="text" id="nuevoMedioContactoEtiqueta" maxlength="120" placeholder="Ej. Conmutador / Oficial" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs">
                            </div>
                            <div class="md:col-span-1 space-y-1 hidden" id="wrapMedioContactoExt">
                                <label for="nuevoMedioContactoExt" class="block text-[11px] font-bold text-slate-700 dark:text-slate-200">Ext.</label>
                                <input type="text" id="nuevoMedioContactoExt" maxlength="15" placeholder="1001" class="w-full px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 bg-white dark:bg-slate-800 text-xs font-mono">
                            </div>
                            <div class="md:col-span-2 flex items-center gap-2">
                                <button type="button" data-perfil-accion="guardar-medio-contacto" id="btnGuardarMedioContacto" class="flex-1 px-3 py-2 rounded-lg bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold cursor-pointer">
                                    + Guardar
                                </button>
                                <button type="button" data-perfil-accion="cancelar-medio-contacto" id="btnCancelarMedioContacto" class="hidden px-2.5 py-2 rounded-lg border border-slate-300 dark:border-slate-600 text-xs font-bold cursor-pointer">
                                    ✕
                                </button>
                            </div>
                        </div>
                        <div class="flex flex-wrap items-center justify-between gap-2 text-[11px]">
                            <p id="hintValidacionMedioContacto" class="text-slate-500 dark:text-slate-400">Selecciona el tipo de contacto para aplicar la validación correspondiente.</p>
                            <label class="inline-flex items-center gap-1.5 font-semibold text-slate-700 dark:text-slate-200 cursor-pointer">
                                <input type="checkbox" id="nuevoMedioContactoPrincipal" class="rounded border-slate-300 text-teal-600">
                                <span>Marcar como principal de este tipo</span>
                            </label>
                        </div>
                    </div>
                    @endif

                    <div class="rounded-2xl border border-slate-200 dark:border-slate-700 overflow-hidden bg-white dark:bg-slate-900/40">
                        <div class="overflow-x-auto">
                            <table class="w-full text-left border-collapse" id="tablaMediosContactoBD">
                                <thead>
                                    <tr class="border-b border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-800/80 text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">
                                        <th class="py-2.5 px-3">Tipo de Contacto</th>
                                        <th class="py-2.5 px-3">Canal / Valor</th>
                                        <th class="py-2.5 px-3">Etiqueta / Ext.</th>
                                        <th class="py-2.5 px-3 text-center">Prioridad</th>
                                        <th class="py-2.5 px-3 text-right">Acciones</th>
                                    </tr>
                                </thead>
                                <tbody id="tbodyMediosContactoBD" class="divide-y divide-slate-100 dark:divide-slate-800 text-xs">
                                    <tr>
                                        <td colspan="5" class="py-6 text-center text-slate-400 italic">Cargando directorio unificado de medios de contacto...</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navegación de Sección -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <button 
                    type="button" 
                    data-tab-nav="seccion-imagen"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-xs font-bold transition hover:bg-slate-100 dark:hover:bg-slate-700/60 cursor-pointer"
                >
                    Anterior
                </button>
                <button 
                    type="button" 
                    data-tab-nav="seccion-direccion"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <span>Siguiente: Domicilio y Ubicación</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- ---------------------------------------------------------------------
             SECCIÓN 4: DIRECCIÓN OFICIAL Y GEOLOCALIZACIÓN
             --------------------------------------------------------------------- -->
        <div id="seccion-direccion" class="seccion-tab-content hidden bs-tab-panel-wrapper space-y-6">
            <div class="border-b border-slate-100 dark:border-slate-700/60 pb-4">
                <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                    <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                    <span>D. Domicilio Oficial y Ubicación Geográfica</span>
                </h2>
                <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                    Dirección física del campus universitario para convocatorias impresas, constancias de participación y logística presencial.
                </p>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-5">
                <!-- Calle (Obligatorio) -->
                <div class="md:col-span-2 space-y-1.5">
                    <label for="calle" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Calle <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="calle" 
                        id="calle" 
                        required
                        value="{{ old('calle', $perfil?->calle ?? 'Carretera Ruiz - San Pedro') }}"
                        placeholder="Ej. Carretera Ruiz - San Pedro"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                    <p class="text-[11px] text-red-500 hidden error-msg"></p>
                </div>

                <!-- Número (Obligatorio) -->
                <div class="space-y-1.5">
                    <label for="numero_exterior" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Número <span class="text-red-500 font-black">*</span>
                    </label>
                    <input 
                        type="text" 
                        name="numero_exterior" 
                        id="numero_exterior" 
                        required
                        value="{{ old('numero_exterior', $perfil?->numero_exterior ?? 'Km 3.5') }}"
                        placeholder="Ej. Km 3.5 o S/N"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Número interior (opcional) -->
                <div class="space-y-1.5">
                    <label for="numero_interior" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Número interior (opcional)
                    </label>
                    <input 
                        type="text" 
                        name="numero_interior" 
                        id="numero_interior" 
                        value="{{ old('numero_interior', $perfil?->numero_interior ?? 'S/N') }}"
                        placeholder="Ej. Edificio A / S/N"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Componente Unificado SEPOMEX Predeterminado -->
                <div class="col-span-1 md:col-span-2 lg:col-span-4 pt-3 border-t border-slate-200 dark:border-slate-700/60">
                    <x-buscador-domicilio-sepomex
                        prefix="itnn_perfil"
                        cp-id="itnn_perfil_codigo_postal"
                        cp-name="codigo_postal"
                        :cp-value="old('codigo_postal', $perfil?->codigo_postal ?? '63610')"
                        asentamiento-id="itnn_perfil_id_asentamiento"
                        asentamiento-name="id_asentamiento"
                        :asentamiento-value="old('id_asentamiento', $perfil?->id_asentamiento ?? '01Y80')"
                        :resumen="$resumenDomicilioItnn"
                        titulo="Localización de Domicilio y Código Postal"
                        :requerido="true"
                    />
                    <input type="hidden" id="itnn_perfil_colonia" name="colonia_comunidad" value="{{ old('colonia_comunidad', $perfil?->colonia_comunidad ?? 'El Venado') }}" />
                    <input type="hidden" id="itnn_perfil_municipio" name="municipio" value="{{ old('municipio', $perfil?->municipio ?? 'Ruiz') }}" />
                    <input type="hidden" id="itnn_perfil_estado" name="estado" value="{{ old('estado', $perfil?->estado ?? 'Nayarit') }}" />
                </div>

                <!-- Referencia de Dirección -->
                <div class="md:col-span-2 space-y-1.5">
                    <label for="referencia_direccion" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Referencias o Indicaciones de Acceso
                    </label>
                    <input 
                        type="text" 
                        name="referencia_direccion" 
                        id="referencia_direccion" 
                        value="{{ old('referencia_direccion', $perfil?->referencia_direccion ?? 'Frente al entronque San Pedro Lagunillas, campus universitario ITNN') }}"
                        placeholder="Ej. Frente al entronque San Pedro Lagunillas"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <!-- Coordenadas Geográficas (Latitud y Longitud) -->
                <div class="space-y-1.5">
                    <label for="latitud" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Latitud (Decimal)
                    </label>
                    <input 
                        type="number" 
                        step="any"
                        name="latitud" 
                        id="latitud" 
                        value="{{ old('latitud', $perfil?->latitud ?? '21.9542000') }}"
                        placeholder="21.9542000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>

                <div class="space-y-1.5">
                    <label for="longitud" class="block text-xs font-bold text-slate-700 dark:text-slate-200">
                        Longitud (Decimal)
                    </label>
                    <input 
                        type="number" 
                        step="any"
                        name="longitud" 
                        id="longitud" 
                        value="{{ old('longitud', $perfil?->longitud ?? '-105.1438000') }}"
                        placeholder="-105.1438000"
                        class="w-full px-3.5 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 bg-slate-50 dark:bg-slate-900/50 text-slate-800 dark:text-slate-100 text-xs font-mono focus:ring-2 focus:ring-teal-500 outline-none transition"
                    />
                </div>
            </div>

            <!-- Navegación de Sección -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <button 
                    type="button" 
                    data-tab-nav="seccion-contacto"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-xs font-bold transition hover:bg-slate-100 dark:hover:bg-slate-700/60 cursor-pointer"
                >
                    Anterior
                </button>
                <button 
                    type="button" 
                    data-tab-nav="seccion-autoridades"
                    class="px-5 py-2.5 rounded-xl bg-teal-600 hover:bg-teal-700 text-white text-xs font-bold transition flex items-center gap-2 shadow-xs cursor-pointer"
                >
                    <span>Siguiente: Dirección Actual</span>
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5l7.5 7.5-7.5 7.5" />
                    </svg>
                </button>
            </div>
        </div>

        <!-- ---------------------------------------------------------------------
             SECCIÓN 5: DIRECCIÓN ACTUAL DEL PLANTEL (AUTORIDAD OFICIAL)
             --------------------------------------------------------------------- -->
        <div id="seccion-autoridades" class="seccion-tab-content hidden bs-tab-panel-wrapper space-y-5">
            <div class="border-b border-slate-100 dark:border-slate-700/60 pb-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-bold text-slate-800 dark:text-slate-100 flex items-center gap-2">
                        <span class="w-2.5 h-2.5 rounded-full bg-teal-500"></span>
                        <span>E. Directores del Plantel</span>
                        <span class="sr-only">Dirección Actual del Plantel ITNN</span>
                    </h2>
                    <p class="text-xs text-slate-500 dark:text-slate-400 mt-1">
                        Administración de directores y firmas oficiales para actas, oficios y reportes.
                    </p>
                </div>
                @if(!$soloLectura)
                    <button type="button" id="btnAbrirModalNuevoDirector" data-perfil-accion="abrir-nuevo-director" class="ri-btn ri-btn-primary text-xs px-4 py-2.5 flex items-center gap-1.5 cursor-pointer shadow-xs shrink-0">
                        <i class="fas fa-user-plus"></i>
                        <span>+ Nuevo Director(a)</span>
                    </button>
                @endif
            </div>

            <!-- Campos ocultos sincronizados para compatibilidad del guardado general del perfil -->
            <input type="hidden" name="director_nombre" id="director_nombre" value="{{ old('director_nombre', $perfil?->director_nombre ?? 'Dirección Institucional ITNN') }}">
            <input type="hidden" name="director_cargo" id="director_cargo" value="{{ old('director_cargo', $perfil?->director_cargo ?? 'Director del Instituto Tecnológico del Norte de Nayarit') }}">
            <input type="hidden" name="director_correo" id="director_correo" value="{{ old('director_correo', $perfil?->director_correo ?? 'direccion@nortenayarit.tecnm.mx') }}">

            <!-- DataGrid Principal de Directores del Plantel -->
            <div class="ri-card overflow-hidden border border-slate-200 dark:border-slate-700 rounded-xl">
                <div id="tablaHistorialDirectoresBD" class="text-xs text-slate-600 dark:text-slate-300">Cargando directorio de directores...</div>
                @include('partials.ri-datagrid-footer', ['gridId' => 'gridDirectoresItnn', 'etiqueta' => 'directores'])
            </div>

            <!-- Nota informativa en lenguaje natural -->
            <div class="flex items-start gap-2.5 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-900/50 border border-slate-200 dark:border-slate-700/80 text-xs text-slate-600 dark:text-slate-300">
                <i class="fas fa-circle-info text-teal-600 dark:text-teal-400 mt-0.5 shrink-0"></i>
                <p>Solo puede existir un director activo a la vez. Al activar otro registro, el sistema desactivará automáticamente al anterior.</p>
            </div>

            <!-- Navegación de Sección -->
            <div class="flex items-center justify-between pt-4 border-t border-slate-100 dark:border-slate-700/60">
                <button
                    type="button"
                    data-tab-nav="seccion-direccion"
                    class="px-4 py-2.5 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-300 text-xs font-bold transition hover:bg-slate-100 dark:hover:bg-slate-700/60 cursor-pointer"
                >
                    Anterior
                </button>
            </div>
        </div>
    </form>

    @if(!$soloLectura)
        <!-- MODAL TAB 2: AGREGAR / EDITAR / REEMPLAZAR IMAGEN INSTITUCIONAL -->
        <div id="modalMedioInstitucional" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tituloModalMedioInst">
            <div class="ri-modal-shell w-full max-w-xl max-h-[92vh] overflow-hidden flex flex-col">
                <div class="ri-modal-header">
                    <div>
                        <h3 id="tituloModalMedioInst" class="ri-modal-title">Agregar / Reemplazar Imagen Institucional</h3>
                        <p class="ri-modal-subtitle">Se aplicará inmediatamente para el evento en curso.</p>
                    </div>
                    <button type="button" data-perfil-accion="cerrar-medio" aria-label="Cerrar" class="ri-modal-close">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>
                <form id="formMedioInstitucional" class="flex-1 overflow-y-auto flex flex-col">
                    <div class="p-6 space-y-4 text-xs flex-1">
                        <input type="hidden" id="medioInstId" value="">
                        <div>
                            <label for="medioInstTipo" class="ri-label block font-bold mb-1">Tipo de Imagen Institucional <span class="text-red-500">*</span></label>
                            <select id="medioInstTipo" required class="ri-select w-full text-xs font-bold"></select>
                        </div>
                        <div>
                            <label for="medioInstAlt" class="ri-label block font-bold mb-1">Descripción / Etiqueta</label>
                            <input type="text" id="medioInstAlt" maxlength="255" placeholder="Ej. Logotipo Oficial del Evento 2027" class="ri-input w-full text-xs">
                        </div>
                        <div class="flex items-center gap-4">
                            <div class="w-28 h-20 rounded-xl bg-slate-50 dark:bg-slate-800 border border-slate-200 dark:border-slate-700 flex items-center justify-center p-2 overflow-hidden shrink-0">
                                <img id="medioInstPreview" src="{{ asset('images/logos/logo_itnn.png') }}" alt="Vista previa imagen" class="max-h-full max-w-full object-contain">
                            </div>
                            <div class="flex-1 space-y-1">
                                <label for="medioInstArchivo" class="ri-label block font-bold">Archivo de Imagen (PNG, JPG, WebP, SVG, ICO · Máx 4 MB)</label>
                                <input type="file" id="medioInstArchivo" accept=".png,.jpg,.jpeg,.webp,.svg,.ico" class="ri-input w-full text-xs py-1.5">
                                <p id="medioInstArchivoHint" class="text-[10.5px] text-slate-500 dark:text-slate-400">Obligatorio al crear; opcional al editar si solo actualizas tipo o descripción.</p>
                            </div>
                        </div>
                    </div>
                    <div class="ri-modal-footer">
                        <button type="button" data-perfil-accion="cerrar-medio" class="ri-btn ri-btn-outline text-xs cursor-pointer">Cancelar</button>
                        <button type="submit" id="btnGuardarMedioInst" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer">
                            <i class="fas fa-save mr-1"></i> Guardar Imagen
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <!-- MODAL TAB 5: WIZARD 3 PESTAÑAS PARA REGISTRAR NUEVO DIRECTOR ITNN -->
        <div id="modalNuevoDirectorItnn" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tituloModalNuevoDirItnn">
            <div class="ri-modal-shell w-full max-w-3xl max-h-[92vh] overflow-hidden flex flex-col">
                <div class="ri-modal-header">
                    <div>
                        <h3 id="tituloModalNuevoDirItnn" class="ri-modal-title">Registrar Nuevo Director(a) del Plantel ITNN</h3>
                        <p class="ri-modal-subtitle">Cierra automáticamente el periodo vigente, actualiza la firma digital institucional y envía actualización de contraseña al correo institucional permanente.</p>
                    </div>
                    <button type="button" data-perfil-accion="cerrar-nuevo-director" aria-label="Cerrar" class="ri-modal-close">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <!-- Nav-Tab Wizard 3 Pasos del Modal Nuevo Director -->
                <div class="ri-modal-tabs px-6 pt-3 pb-0 shrink-0">
                    <ul class="bs-nav-tabs" role="tablist" aria-label="Pasos de registro de nuevo director ITNN">
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="true" data-nuevo-dir-tab="personales" class="nuevo-dir-tab-btn bs-tab bs-tab-active whitespace-nowrap">
                                <i class="fas fa-user-tie text-xs"></i>
                                <span>1. Datos Personales</span>
                            </button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" data-nuevo-dir-tab="domicilio" class="nuevo-dir-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                <i class="fas fa-location-dot text-xs"></i>
                                <span>2. Domicilio Particular</span>
                            </button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" data-nuevo-dir-tab="firma" class="nuevo-dir-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                <i class="fas fa-signature text-xs"></i>
                                <span>3. Periodo, Fotografía y Firma</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <form id="formNuevoDirectorItnn" novalidate class="p-6 space-y-4 overflow-y-auto text-xs flex-1">
                    <!-- TAB 1: DATOS PERSONALES Y ADSCRIPCIÓN FIJA ITNN -->
                    <div id="nuevoDirPanelPersonales" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="histDirCurp" class="ri-label block font-bold mb-1">CURP Oficial (18 caracteres) <span class="text-red-500">*</span></label>
                                <input type="text" id="histDirCurp" maxlength="18" minlength="18" required placeholder="Ej. DIRN800101HNTABC01" class="ri-input w-full font-mono uppercase text-xs">
                            </div>
                            <div>
                                <label for="histDirCorreo" class="ri-label block font-bold mb-1">Correo Institucional Permanente</label>
                                <input type="email" id="histDirCorreo" value="{{ $perfil?->director_correo ?? 'direccion@nortenayarit.tecnm.mx' }}" readonly class="ri-input w-full font-mono text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="histDirNombre" class="ri-label block font-bold mb-1">Nombre(s) <span class="text-red-500">*</span></label>
                                <input type="text" id="histDirNombre" required maxlength="100" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirPaterno" class="ri-label block font-bold mb-1">Primer Apellido <span class="text-red-500">*</span></label>
                                <input type="text" id="histDirPaterno" required maxlength="100" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirMaterno" class="ri-label block font-bold mb-1">Segundo Apellido</label>
                                <input type="text" id="histDirMaterno" maxlength="100" class="ri-input w-full text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div>
                                <label for="histDirGenero" class="ri-label block font-bold mb-1">Género</label>
                                <select id="histDirGenero" class="ri-select w-full text-xs">
                                    <option value="">Seleccionar...</option>
                                    @foreach($generosCat as $gen)
                                        <option value="{{ $gen->codigo_genero }}">{{ $gen->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="histDirFechaNac" class="ri-label block font-bold mb-1">Fecha de Nacimiento</label>
                                <input type="date" id="histDirFechaNac" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirTelefonoPersonal" class="ri-label block font-bold mb-1">Teléfono</label>
                                <input type="text" id="histDirTelefonoPersonal" maxlength="20" placeholder="10 dígitos" class="ri-input w-full font-mono text-xs">
                            </div>
                            <div>
                                <label for="histDirCorreoPersonal" class="ri-label block font-bold mb-1">Correo Personal</label>
                                <input type="email" id="histDirCorreoPersonal" maxlength="150" placeholder="nombre@correo.com" class="ri-input w-full text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <div>
                                <label for="histDirCargo" class="ri-label block font-bold mb-1">Cargo Oficial (Fijo ITNN)</label>
                                <input type="text" id="histDirCargo" readonly value="Director del Instituto Tecnológico del Norte de Nayarit" class="ri-input w-full text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                            <div>
                                <label for="histDirPlantelFijo" class="ri-label block font-bold mb-1">Plantel ITNN (Fijo)</label>
                                <input type="text" id="histDirPlantelFijo" readonly value="18DIT0005W · Instituto Tecnológico del Norte de Nayarit" class="ri-input w-full text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: DOMICILIO PARTICULAR (SEPOMEX + CALLE/NÚMERO) -->
                    <div id="nuevoDirPanelDomicilio" class="hidden space-y-4">
                        <x-buscador-domicilio-sepomex
                            prefix="nuevo_dir_itnn"
                            cp-id="histDirCodigoPostal"
                            cp-name="codigo_postal"
                            asentamiento-id="histDirIdAsentamiento"
                            asentamiento-name="id_asentamiento"
                            titulo="Localización de Domicilio Particular"
                        />
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div class="sm:col-span-2">
                                <label for="histDirCalle" class="ri-label block font-bold mb-1">Calle</label>
                                <input type="text" id="histDirCalle" maxlength="150" placeholder="Ej. Av. Hidalgo" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirNumExt" class="ri-label block font-bold mb-1">Número</label>
                                <input type="text" id="histDirNumExt" maxlength="20" placeholder="Ej. 124" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirNumInt" class="ri-label block font-bold mb-1">Número interior (opcional)</label>
                                <input type="text" id="histDirNumInt" maxlength="20" placeholder="Ej. Int. 2" class="ri-input w-full text-xs">
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: PERIODO, FOTOGRAFÍA Y FIRMA AUTÓGRAFA -->
                    <div id="nuevoDirPanelFirma" class="hidden space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="histDirOficio" class="ri-label block font-bold mb-1">Oficio de Designación</label>
                                <input type="text" id="histDirOficio" maxlength="100" placeholder="Ej. OF-DG-2027-01" class="ri-input w-full font-mono text-xs">
                            </div>
                            <div>
                                <label for="histDirFechaInicio" class="ri-label block font-bold mb-1">Fecha Inicio Gestión <span class="text-red-500">*</span></label>
                                <input type="date" id="histDirFechaInicio" required value="{{ date('Y-m-d') }}" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="histDirEstatus" class="ri-label block font-bold mb-1">Estatus</label>
                                <input type="text" id="histDirEstatus" readonly value="ACTIVO" class="ri-input w-full text-xs font-bold bg-slate-100 dark:bg-slate-800 text-emerald-700 dark:text-emerald-300 cursor-not-allowed">
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40">
                            <div class="w-14 h-14 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-600 flex items-center justify-center overflow-hidden shrink-0">
                                <img id="previewHistDirFoto" alt="Avatar" class="hidden w-full h-full object-cover">
                                <i id="iconHistDirFoto" class="fas fa-user text-slate-400 dark:text-slate-300"></i>
                            </div>
                            <div class="flex-1">
                                <label for="histDirFoto" class="ri-label block font-bold mb-1">Fotografía / Avatar (Opcional · PNG, JPG, WebP)</label>
                                <input type="file" id="histDirFoto" accept=".png,.jpg,.jpeg,.webp" class="ri-input w-full text-[11px] py-1">
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-xl border border-dashed border-teal-300 dark:border-teal-700 bg-teal-50/30 dark:bg-slate-800/50">
                            <div class="w-56 h-24 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center p-2 overflow-hidden shrink-0">
                                <img id="previewHistDirFirma" alt="Vista previa firma" class="hidden max-h-full max-w-full object-contain">
                                <span id="placeholderHistDirFirma" class="text-[11px] text-slate-400 text-center">Vista previa de firma autógrafa PNG</span>
                            </div>
                            <div class="flex-1 space-y-2">
                                <label for="histDirFirma" class="ri-label block font-bold">Firma Autógrafa Digital (PNG transparente / WebP / SVG) <span class="text-red-500">*</span></label>
                                <input type="file" id="histDirFirma" required accept=".png,.jpg,.jpeg,.webp,.svg" class="ri-input w-full text-xs py-1.5">
                                <p class="text-[10.5px] text-slate-500">Se genera automáticamente la firma digital institucional al guardar y se cierra el periodo del director previo.</p>
                            </div>
                        </div>
                    </div>

                    <div class="ri-modal-footer justify-between px-0 pb-0 pt-3">
                        <button type="button" data-perfil-accion="cerrar-nuevo-director" class="ri-btn ri-btn-outline text-xs cursor-pointer">Cancelar</button>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnNuevoDirPrev" class="hidden ri-btn ri-btn-outline text-xs cursor-pointer">
                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                            </button>
                            <button type="button" id="btnNuevoDirNext" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                                Siguiente <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                            <button type="submit" id="btnGuardarNuevoDirector" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer">
                                <i class="fas fa-check-circle mr-1"></i> Designar Director y Guardar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif

    @if($esSuperAdminPerfil)
        {{-- Modal Wizard 3 Pestañas para Super Administrador: editar datos personales, domicilio, periodo, fotografía y firma de directores ITNN --}}
        <div id="modalEditarDirectorHistorico" class="fixed inset-0 z-50 hidden items-center justify-center p-4 bg-slate-950/70 backdrop-blur-xs" role="dialog" aria-modal="true" aria-labelledby="tituloModalEditDirHist">
            <div class="ri-modal-shell w-full max-w-3xl max-h-[92vh] overflow-hidden flex flex-col">
                <div class="ri-modal-header">
                    <div>
                        <h3 id="tituloModalEditDirHist" class="ri-modal-title">Editar Registro de Director ITNN</h3>
                        <p class="ri-modal-subtitle">Actualiza datos personales, domicilio particular, periodo, fotografía y firma autógrafa institucional.</p>
                    </div>
                    <button type="button" data-perfil-accion="cerrar-editar-director" aria-label="Cerrar" class="ri-modal-close">
                        <i class="fas fa-times text-xs"></i>
                    </button>
                </div>

                <!-- Nav-Tab Wizard 3 Pasos -->
                <div class="ri-modal-tabs px-6 pt-3 pb-0 shrink-0">
                    <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de edición de director ITNN">
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="true" data-edit-dir-tab="personales" class="edit-dir-tab-btn bs-tab bs-tab-active whitespace-nowrap">
                                <i class="fas fa-user-tie text-xs"></i>
                                <span>1. Datos Personales</span>
                            </button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" data-edit-dir-tab="domicilio" class="edit-dir-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                <i class="fas fa-location-dot text-xs"></i>
                                <span>2. Domicilio Particular</span>
                            </button>
                        </li>
                        <li class="bs-tab-item">
                            <button type="button" role="tab" aria-selected="false" data-edit-dir-tab="firma" class="edit-dir-tab-btn bs-tab bs-tab-inactive whitespace-nowrap">
                                <i class="fas fa-signature text-xs"></i>
                                <span>3. Periodo, Fotografía y Firma</span>
                            </button>
                        </li>
                    </ul>
                </div>

                <form id="formEditarDirectorHistorico" novalidate class="p-6 space-y-4 overflow-y-auto text-xs flex-1">
                    <input type="hidden" id="editHistDirFechaInicio">

                    <!-- TAB 1: DATOS PERSONALES -->
                    <div id="editDirPanelPersonales" class="space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                            <div>
                                <label for="editHistDirCurp" class="ri-label block font-semibold mb-1">CURP Oficial</label>
                                <input type="text" id="editHistDirCurp" readonly class="ri-input w-full font-mono uppercase text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                            <div>
                                <label for="editHistDirCorreo" class="ri-label block font-semibold mb-1">Correo Institucional *</label>
                                <input type="email" id="editHistDirCorreo" required maxlength="120" class="ri-input w-full text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="editHistDirNombrePila" class="ri-label block font-semibold mb-1">Nombre(s) *</label>
                                <input type="text" id="editHistDirNombrePila" required maxlength="100" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirPaterno" class="ri-label block font-semibold mb-1">Primer Apellido *</label>
                                <input type="text" id="editHistDirPaterno" required maxlength="100" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirMaterno" class="ri-label block font-semibold mb-1">Segundo Apellido</label>
                                <input type="text" id="editHistDirMaterno" maxlength="100" class="ri-input w-full text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div>
                                <label for="editHistDirGenero" class="ri-label block font-semibold mb-1">Género</label>
                                <select id="editHistDirGenero" class="ri-select w-full text-xs">
                                    <option value="">Seleccionar...</option>
                                    @foreach($generosCat as $gen)
                                        <option value="{{ $gen->codigo_genero }}">{{ $gen->nombre }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="editHistDirFechaNac" class="ri-label block font-semibold mb-1">Fecha de Nacimiento</label>
                                <input type="date" id="editHistDirFechaNac" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirTelefonoPersonal" class="ri-label block font-semibold mb-1">Teléfono</label>
                                <input type="text" id="editHistDirTelefonoPersonal" maxlength="20" class="ri-input w-full font-mono text-xs">
                            </div>
                            <div>
                                <label for="editHistDirCorreoPersonal" class="ri-label block font-semibold mb-1">Correo Personal</label>
                                <input type="email" id="editHistDirCorreoPersonal" maxlength="150" class="ri-input w-full text-xs">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <div>
                                <label for="editHistDirCargo" class="ri-label block font-semibold mb-1">Cargo Oficial (Fijo ITNN)</label>
                                <input type="text" id="editHistDirCargo" readonly value="Director del Instituto Tecnológico del Norte de Nayarit" class="ri-input w-full text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                            <div>
                                <label for="editHistDirPlantelFijo" class="ri-label block font-semibold mb-1">Plantel ITNN (Fijo)</label>
                                <input type="text" id="editHistDirPlantelFijo" readonly value="18DIT0005W · Instituto Tecnológico del Norte de Nayarit" class="ri-input w-full text-xs bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300 cursor-not-allowed">
                            </div>
                        </div>
                    </div>

                    <!-- TAB 2: DOMICILIO PARTICULAR -->
                    <div id="editDirPanelDomicilio" class="hidden space-y-4">
                        <x-buscador-domicilio-sepomex
                            prefix="edit_dir_itnn"
                            cp-id="editHistDirCodigoPostal"
                            cp-name="codigo_postal"
                            asentamiento-id="editHistDirIdAsentamiento"
                            asentamiento-name="id_asentamiento"
                            titulo="Localización de Domicilio Particular"
                        />
                        <div class="grid grid-cols-1 sm:grid-cols-4 gap-3">
                            <div class="sm:col-span-2">
                                <label for="editHistDirCalle" class="ri-label block font-semibold mb-1">Calle</label>
                                <input type="text" id="editHistDirCalle" maxlength="150" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirNumExt" class="ri-label block font-semibold mb-1">Número</label>
                                <input type="text" id="editHistDirNumExt" maxlength="20" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirNumInt" class="ri-label block font-semibold mb-1">Número interior (opcional)</label>
                                <input type="text" id="editHistDirNumInt" maxlength="20" class="ri-input w-full text-xs">
                            </div>
                        </div>
                    </div>

                    <!-- TAB 3: PERIODO, FOTOGRAFÍA Y FIRMA -->
                    <div id="editDirPanelFirma" class="hidden space-y-4">
                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div>
                                <label for="editHistDirOficio" class="ri-label block font-semibold mb-1">Oficio</label>
                                <input type="text" id="editHistDirOficio" maxlength="100" class="ri-input w-full font-mono text-xs">
                            </div>
                            <div>
                                <label for="editHistDirFechaFin" class="ri-label block font-semibold mb-1">Fecha de Conclusión</label>
                                <input type="date" id="editHistDirFechaFin" class="ri-input w-full text-xs">
                            </div>
                            <div>
                                <label for="editHistDirEstatus" class="ri-label block font-semibold mb-1">Estatus</label>
                                <select id="editHistDirEstatus" class="ri-select w-full text-xs">
                                    <option value="INACTIVO">INACTIVO</option>
                                    <option value="LICENCIA">LICENCIA</option>
                                    <option value="ACTIVO">ACTIVO</option>
                                </select>
                            </div>
                        </div>

                        <div class="flex items-center gap-3 p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40">
                            <div class="w-14 h-14 rounded-full bg-slate-100 dark:bg-slate-800 border border-slate-300 dark:border-slate-600 flex items-center justify-center overflow-hidden shrink-0">
                                <img id="previewEditDirFoto" alt="Avatar" class="hidden w-full h-full object-cover">
                                <i id="iconEditDirFoto" class="fas fa-user text-slate-400 dark:text-slate-300"></i>
                            </div>
                            <div class="flex-1">
                                <label for="editHistDirFoto" class="ri-label block font-semibold mb-1">Actualizar Fotografía / Avatar (Opcional)</label>
                                <input type="file" id="editHistDirFoto" accept=".png,.jpg,.jpeg,.webp" class="ri-input w-full text-[11px] py-1">
                            </div>
                        </div>

                        <div class="flex flex-col sm:flex-row items-center gap-4 p-4 rounded-xl border border-dashed border-teal-300 dark:border-teal-700 bg-teal-50/30 dark:bg-slate-800/50">
                            <div class="w-48 h-20 rounded-xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-700 flex items-center justify-center p-2 overflow-hidden shrink-0">
                                <img id="previewEditDirFirma" alt="Vista previa firma" class="hidden max-h-full max-w-full object-contain">
                                <span id="placeholderEditDirFirma" class="text-[11px] text-slate-400 text-center">Firma actual o nueva</span>
                            </div>
                            <div class="flex-1">
                                <label for="editHistDirFirma" class="ri-label block font-semibold mb-1">Actualizar Firma Autógrafa Digital (Opcional)</label>
                                <input type="file" id="editHistDirFirma" accept=".png,.jpg,.jpeg,.webp,.svg" class="ri-input w-full text-xs py-1.5">
                            </div>
                        </div>
                    </div>

                    <div class="ri-modal-footer justify-between px-0 pb-0 pt-3">
                        <button type="button" data-perfil-accion="cerrar-editar-director" class="ri-btn ri-btn-outline text-xs cursor-pointer">Cancelar</button>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnEditDirPrev" class="hidden ri-btn ri-btn-outline text-xs cursor-pointer">
                                <i class="fas fa-arrow-left mr-1"></i> Anterior
                            </button>
                            <button type="button" id="btnEditDirNext" class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                                Siguiente <i class="fas fa-arrow-right ml-1"></i>
                            </button>
                            <button type="submit" id="btnGuardarEditDirector" class="ri-btn ri-btn-primary text-xs px-4 py-2 cursor-pointer">Guardar Cambios</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    @endif
    </div>
</div>
