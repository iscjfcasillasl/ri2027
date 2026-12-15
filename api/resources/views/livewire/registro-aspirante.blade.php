<div class="w-full font-sans">

    <!-- Navegación Superior y Estado de Convocatoria -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 mb-5">
        <a href="{{ route('inicio') }}" wire:navigate class="ri-btn ri-btn-outline">
            <i class="fas fa-arrow-left"></i>
            <span>Volver a la Convocatoria Oficial</span>
        </a>
        @if(!$periodo_registro_abierto)
            <div class="ri-badge ri-badge-gold flex items-center gap-2">
                <i class="fas fa-calendar-alt text-[var(--ri-amber)]"></i>
                <span>{{ $mensaje_periodo_badge ?? 'Registro Fuera de Periodo' }}</span>
            </div>
        @else
            <div class="ri-badge ri-badge-gold">
                <span class="size-2 rounded-full bg-[var(--ri-amber)] animate-pulse"></span>
                <span>{{ $mensaje_periodo_badge ?? 'Edición Oficial 2027 • Registro en Línea Abierto' }}</span>
            </div>
        @endif
    </div>

    <!-- Banner Compacto Oficial del Pre-Registro -->
    <div class="mb-6 ri-page-header relative overflow-hidden">
        <div class="relative z-10 flex flex-col md:flex-row items-center justify-between gap-6">
            <div class="space-y-1.5 text-center md:text-left">
                <span class="ri-badge ri-badge-gold">
                    <i class="fas fa-building-columns"></i> TecNM • Campus Norte de Nayarit
                </span>
                <h1 class="ri-page-title text-2xl sm:text-3xl tracking-wide mt-1">
                    Pre-Registro Oficial de Aspirantes
                </h1>
                <p class="ri-page-subtitle max-w-2xl leading-relaxed">
                    Olimpiada Regional del Conocimiento Reto Iguana 2027. Completa tu información paso a paso con validación ágil y asegura tu folio de participación.
                </p>
            </div>
            <div class="shrink-0 flex items-center gap-4">
                <img src="{{ asset('images/logos/logo_itnn.png') }}" alt="Instituto Tecnológico del Norte de Nayarit" width="160" height="42" loading="lazy" class="h-10 sm:h-12 w-auto object-contain brightness-0 invert opacity-90 hidden sm:block">
                <img src="{{ asset('images/logos/logo-reto-iguana.png') }}" alt="Reto Iguana 2027" width="140" height="48" loading="lazy" class="h-12 sm:h-14 w-auto object-contain drop-shadow-md">
            </div>
        </div>
        <div class="absolute -right-10 -bottom-10 size-48 rounded-full bg-white/10 pointer-events-none"></div>
    </div>

    @if(!$periodo_registro_abierto)
        <div class="mb-6 p-5 sm:p-6 rounded-2xl bg-amber-50 border-2 border-amber-300 text-amber-950 shadow-sm flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
            <div class="flex items-start gap-3.5">
                <div class="size-11 rounded-xl bg-amber-200 text-amber-900 flex items-center justify-center font-black text-xl shrink-0 shadow-xs">
                    <i class="fas fa-calendar-day"></i>
                </div>
                <div class="space-y-1">
                    <h3 class="text-sm font-black uppercase tracking-wide text-amber-950">
                        Aviso Institucional de Fechas de Convocatoria
                    </h3>
                    <p class="text-xs sm:text-sm text-amber-900 leading-relaxed font-normal">
                        {{ $mensaje_periodo_registro }}
                    </p>
                    <div class="flex flex-wrap items-center gap-4 text-xs font-bold text-amber-800 pt-1">
                        <span><i class="fas fa-calendar-check mr-1.5 text-amber-700"></i> Apertura: {{ $fecha_inicio_formato ?? '01 de febrero de 2027' }}</span>
                        <span><i class="fas fa-calendar-xmark mr-1.5 text-amber-700"></i> Cierre: {{ $fecha_cierre_formato ?? '28 de febrero de 2027' }}</span>
                    </div>
                </div>
            </div>
            <a href="{{ route('convocatoria') }}" wire:navigate class="ri-btn ri-btn-outline text-xs whitespace-nowrap self-start sm:self-auto shrink-0">
                <i class="fas fa-scroll"></i> Ver Bases Oficiales
            </a>
        </div>
    @endif

    @if($registro_exitoso)
        <!-- ================= PANTALLA DE CONFIRMACIÓN Y ÉXITO ================= -->
        <div class="ri-card border-2 border-[var(--ri-accent)] p-6 sm:p-10 animate-fade-in">
            <div class="text-center max-w-3xl mx-auto mb-8">
                <div class="size-20 bg-[var(--ri-accent-soft)] text-[var(--ri-accent)] rounded-full flex items-center justify-center mx-auto mb-4 text-4xl">
                    <i class="fas fa-check-circle"></i>
                </div>
                <span class="ri-badge ri-badge-accent">
                    ¡Pre-Registro Asentado Exitosamente!
                </span>
                <h2 class="ri-section-title text-2xl sm:text-3xl mt-2">
                    Bienvenido a la Olimpiada Reto Iguana 2027
                </h2>
                <p class="ri-help mt-2 leading-relaxed">
                    Tus datos se registraron con éxito en el padrón de participantes. Guarda tu folio para el seguimiento de tu pase al examen.
                </p>

                <!-- Folios Oficiales en Rejilla con Badges Compactos 5NF -->
                <div class="mt-6 grid grid-cols-1 sm:grid-cols-2 gap-4 text-left">
                    <div class="bg-[var(--ri-amber-soft)] border-2 border-[var(--ri-oro-300)] rounded-2xl p-5 flex flex-col items-start justify-center">
                        <span class="ri-stat-label text-[var(--ri-oro-800)] block mb-2">Folio de Inscripción</span>
                        <div class="inline-flex items-center px-3.5 py-1.5 text-xl sm:text-2xl font-mono font-black tracking-wider whitespace-nowrap rounded-xl border border-[var(--ri-oro-300)] bg-white text-[var(--ri-oro-900)]">
                            {{ $resumen_registro['folio'] }}
                        </div>
                    </div>
                    <div class="bg-[var(--ri-primary-soft)] border-2 border-[var(--ri-marino-200)] rounded-2xl p-5 flex flex-col items-start justify-center">
                        <span class="ri-stat-label block mb-2">Folio Participante del Evento</span>
                        <div class="inline-flex items-center px-3.5 py-1.5 text-xl sm:text-2xl font-mono font-black tracking-wider whitespace-nowrap rounded-xl border border-[var(--ri-marino-300)] bg-white text-[var(--ri-primary)]">
                            {{ $resumen_registro['folio_participante'] }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- Ficha Resumen de Registro -->
            <div class="ri-card-flat bg-slate-50 p-6 max-w-4xl mx-auto mb-8">
                <h3 class="ri-section-title text-sm uppercase tracking-wider mb-4 pb-2 border-b border-slate-200">
                    <i class="fas fa-id-card ri-text-accent mr-2"></i> Ficha Resumen del Participante
                </h3>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                    <div>
                        <span class="ri-stat-label block">Nombre Completo:</span>
                        <span class="font-extrabold text-slate-900 text-sm">{{ $resumen_registro['nombre_completo'] }}</span>
                    </div>
                    <div>
                        <span class="ri-stat-label block">CURP:</span>
                        <span class="font-mono font-bold text-slate-800 text-sm">{{ $resumen_registro['curp'] }}</span>
                    </div>
                    <div>
                        <span class="ri-stat-label block">Correo Electrónico:</span>
                        <span class="font-semibold text-slate-800">{{ $resumen_registro['correo'] }}</span>
                    </div>
                    <div>
                        <span class="ri-stat-label block">Teléfono:</span>
                        <span class="font-semibold text-slate-800">{{ $resumen_registro['telefono'] }}</span>
                    </div>
                    <div>
                        <span class="ri-stat-label block">Matrícula / Núm. Control:</span>
                        <span class="font-mono font-bold text-slate-800">{{ $resumen_registro['numero_control'] ?? 'N/A' }}</span>
                    </div>
                    <div class="lg:col-span-2">
                        <span class="ri-stat-label block">Plantel de Procedencia:</span>
                        <span class="font-semibold text-slate-800">{{ $resumen_registro['plantel'] }} ({{ $resumen_registro['subsistema'] }})</span>
                    </div>
                    <div class="lg:col-span-2">
                        <span class="ri-stat-label block">Categorías / Ejes de Conocimiento:</span>
                        <div class="flex flex-wrap gap-1 mt-1">
                            @foreach($resumen_registro['ejes'] as $eje)
                                <span class="ri-badge ri-badge-primary">{{ $eje }}</span>
                            @endforeach
                        </div>
                    </div>
                </div>
            </div>

            <!-- Acciones Finales -->
            <div class="flex flex-col sm:flex-row items-center justify-center gap-4">
                <a href="{{ $resumen_registro['enlace_activacion'] }}" class="ri-btn ri-btn-primary w-full sm:w-auto">
                    <i class="fas fa-key"></i>
                    <span>Activar Cuenta y Establecer Contraseña</span>
                </a>
                <button type="button" wire:click="reiniciar" class="ri-btn ri-btn-outline w-full sm:w-auto">
                    <span>Registrar Otro Aspirante</span>
                </button>
            </div>
        </div>
    @else
        <!-- ================= WIZARD MULTIPASO COMPACTO A ANCHO COMPLETO ================= -->
        <div class="ri-card overflow-hidden">
            <!-- Stepper / Encabezado Visual del Wizard (3 Pasos Oficiales) -->
            <div class="bg-slate-50 border-b border-slate-200 px-4 sm:px-6 py-4">
                <div class="grid grid-cols-3 gap-2 sm:gap-4">
                    <!-- Paso 1: Datos Personales e Identidad -->
                    <button type="button" wire:click="irAlPaso(1)" class="flex items-center gap-3 text-left focus:outline-none transition group {{ $paso_actual === 1 ? 'opacity-100' : ($paso_actual > 1 ? 'opacity-90 hover:opacity-100' : 'opacity-50 cursor-not-allowed') }}">
                        <div class="size-9 sm:size-10 rounded-xl shrink-0 flex items-center justify-center font-bold text-sm transition-all {{ $paso_actual === 1 ? 'bg-[var(--ri-primary)] text-white ring-4 ring-[var(--ri-primary-soft)]' : ($paso_actual > 1 ? 'bg-[var(--ri-accent)] text-white' : 'bg-slate-200 text-slate-600') }}">
                            @if($paso_actual > 1) <i class="fas fa-check"></i> @else 1 @endif
                        </div>
                        <div class="hidden sm:block overflow-hidden">
                            <span class="ri-section-kicker block">Paso 1</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 block truncate">Identidad y Datos</span>
                        </div>
                    </button>

                    <!-- Paso 2: Domicilio y Contacto -->
                    <button type="button" wire:click="irAlPaso(2)" class="flex items-center gap-3 text-left focus:outline-none transition group {{ $paso_actual === 2 ? 'opacity-100' : ($paso_actual > 2 ? 'opacity-90 hover:opacity-100' : ($paso_actual < 2 ? 'opacity-50 cursor-not-allowed' : '')) }}">
                        <div class="size-9 sm:size-10 rounded-xl shrink-0 flex items-center justify-center font-bold text-sm transition-all {{ $paso_actual === 2 ? 'bg-[var(--ri-primary)] text-white ring-4 ring-[var(--ri-primary-soft)]' : ($paso_actual > 2 ? 'bg-[var(--ri-accent)] text-white' : 'bg-slate-200 text-slate-600') }}">
                            @if($paso_actual > 2) <i class="fas fa-check"></i> @else 2 @endif
                        </div>
                        <div class="hidden sm:block overflow-hidden">
                            <span class="ri-section-kicker block">Paso 2</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 block truncate">Domicilio y Contacto</span>
                        </div>
                    </button>

                    <!-- Paso 3: Procedencia Académica, Categorías y Confirmación -->
                    <button type="button" wire:click="irAlPaso(3)" class="flex items-center gap-3 text-left focus:outline-none transition group {{ $paso_actual === 3 ? 'opacity-100' : ($paso_actual < 3 ? 'opacity-50 cursor-not-allowed' : '') }}">
                        <div class="size-9 sm:size-10 rounded-xl shrink-0 flex items-center justify-center font-bold text-sm transition-all {{ $paso_actual === 3 ? 'bg-[var(--ri-primary)] text-white ring-4 ring-[var(--ri-primary-soft)]' : 'bg-slate-200 text-slate-600' }}">
                            3
                        </div>
                        <div class="hidden sm:block overflow-hidden">
                            <span class="ri-section-kicker block">Paso 3</span>
                            <span class="text-xs sm:text-sm font-bold text-slate-800 block truncate">Escuela y Categorías</span>
                        </div>
                    </button>
                </div>
            </div>

            <!-- Cuerpo del Formulario -->
            <form wire:submit.prevent="registrar" class="p-6 sm:p-8 lg:p-10">

                <!-- ================= PASO 1: DATOS PERSONALES E IDENTIDAD ================= -->
                @if($paso_actual === 1)
                    <div class="space-y-6 animate-fade-in">
                        <div class="border-b border-slate-200 pb-3">
                            <h2 class="ri-section-title flex items-center gap-2">
                                <i class="fas fa-id-card ri-text-accent"></i>
                                <span>Paso 1: Datos Personales e Identidad Oficial</span>
                            </h2>
                            <p class="ri-help">Ingresa tu CURP oficial (18 caracteres). Los datos de género y fecha de nacimiento se sincronizarán automáticamente.</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                            <!-- CURP (18 caracteres estrictos) -->
                            <div class="md:col-span-2 lg:col-span-2">
                                <label for="curp" class="ri-label">
                                    CURP (18 Caracteres Oficiales) <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <div class="relative">
                                    <input type="text"
                                           id="curp"
                                           wire:model.blur="curp"
                                           maxlength="18"
                                           minlength="18"
                                           x-data
                                           @input="$el.value = $el.value.toUpperCase().replace(/[^A-Z0-9]/g, '')"
                                           placeholder="ABCD010203HNNRXX01"
                                           class="ri-input font-mono uppercase tracking-wider {{ $errors->has('curp') ? 'border-[var(--ri-danger)]' : '' }}">
                                    <span wire:loading wire:target="curp" class="absolute right-3.5 top-3 ri-text-accent text-xs">
                                        <i class="fas fa-spinner fa-spin"></i>
                                    </span>
                                </div>
                                @error('curp') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Género -->
                            <div>
                                <label for="codigo_genero" class="ri-label">
                                    Género <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <select id="codigo_genero" wire:model.blur="codigo_genero" class="ri-select">
                                    @foreach($generos_catalogo as $gen)
                                        <option value="{{ $gen->codigo_genero }}">{{ $gen->nombre }}</option>
                                    @endforeach
                                </select>
                                @error('codigo_genero') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Fecha de Nacimiento -->
                            <div>
                                <label for="fecha_nacimiento" class="ri-label">
                                    Fecha de Nacimiento <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <input type="date" id="fecha_nacimiento" wire:model.blur="fecha_nacimiento" max="{{ date('Y-m-d', strtotime('-12 years')) }}" class="ri-input">
                                @error('fecha_nacimiento') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Nombre(s) -->
                            <div class="md:col-span-2 lg:col-span-2">
                                <label for="nombre" class="ri-label">
                                    Nombre(s) <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <input type="text"
                                       id="nombre"
                                       wire:model.blur="nombre"
                                       maxlength="100"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase().replace(/[^A-ZÁÉÍÓÚÑ\s\.\,\-]/g, '')"
                                       placeholder="EJ. JUAN CARLOS"
                                       class="ri-input uppercase {{ $errors->has('nombre') ? 'border-[var(--ri-danger)]' : '' }}">
                                @error('nombre') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Primer Apellido -->
                            <div>
                                <label for="primer_apellido" class="ri-label">
                                    Primer Apellido <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <input type="text"
                                       id="primer_apellido"
                                       wire:model.blur="primer_apellido"
                                       maxlength="100"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase().replace(/[^A-ZÁÉÍÓÚÑ\s\.\,\-]/g, '')"
                                       placeholder="EJ. PÉREZ"
                                       class="ri-input uppercase {{ $errors->has('primer_apellido') ? 'border-[var(--ri-danger)]' : '' }}">
                                @error('primer_apellido') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <!-- Segundo Apellido -->
                            <div>
                                <label for="segundo_apellido" class="ri-label">
                                    Segundo Apellido
                                </label>
                                <input type="text"
                                       id="segundo_apellido"
                                       wire:model.blur="segundo_apellido"
                                       maxlength="100"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase().replace(/[^A-ZÁÉÍÓÚÑ\s\.\,\-]/g, '')"
                                       placeholder="EJ. LÓPEZ"
                                       class="ri-input uppercase">
                                @error('segundo_apellido') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Barra de Navegación del Paso 1 -->
                        <div class="pt-6 border-t border-slate-200 flex justify-end">
                            <button type="button" wire:click="siguientePaso" wire:loading.attr="disabled" class="ri-btn ri-btn-primary">
                                <span>Continuar a Domicilio y Contacto</span>
                                <i class="fas fa-arrow-right" wire:loading.remove wire:target="siguientePaso"></i>
                                <i class="fas fa-spinner fa-spin" wire:loading wire:target="siguientePaso"></i>
                            </button>
                        </div>
                    </div>
                @endif

                <!-- ================= PASO 2: DOMICILIO Y CONTACTO ================= -->
                @if($paso_actual === 2)
                    <div class="space-y-6 animate-fade-in">
                        <div class="border-b border-slate-200 pb-3">
                            <h2 class="ri-section-title flex items-center gap-2">
                                <i class="fas fa-map-marked-alt ri-text-accent"></i>
                                <span>Paso 2: Domicilio y Contacto Directo</span>
                            </h2>
                            <p class="ri-help">Localiza tu colonia o código postal mediante el catálogo postal oficial e ingresa tus medios de comunicación.</p>
                        </div>

                        <!-- Componente Reutilizable: Buscador de Códigos Postales -->
                        <x-componente-cp-asentamiento
                            :postal-resuelto="$postal_resuelto"
                            :codigo-postal="$codigo_postal"
                            :id-asentamiento="$id_asentamiento"
                            :domicilio-resumen="$domicilio_seleccionado_resumen"
                            :mostrar-sugerencias="$mostrar_sugerencias"
                            :asentamientos-sugeridos="$asentamientos_sugeridos"
                            :termino-busqueda="$termino_busqueda_domicilio"
                            :modo-busqueda="$modo_busqueda_domicilio"
                            :estados="$estados_domicilio"
                            :municipios="$municipios_domicilio"
                            :asentamientos-municipio="$asentamientos_municipio"
                            :filtro-estado="$filtro_estado_domicilio"
                            :filtro-municipio="$filtro_municipio_domicilio"
                            :termino-asentamiento="$termino_asentamiento_municipio"
                            wire-termino="termino_busqueda_domicilio"
                            wire-seleccionar="seleccionarAsentamiento"
                            wire-cambiar="cambiarDomicilio"
                            wire-cambiar-modo="cambiarModoBusquedaDomicilio"
                            wire-estado="filtro_estado_domicilio"
                            wire-municipio="filtro_municipio_domicilio"
                            wire-termino-asentamiento="termino_asentamiento_municipio"
                        />

                        <!-- Calle y Números -->
                        <div class="grid grid-cols-1 md:grid-cols-3 lg:grid-cols-4 gap-4 sm:gap-6">
                            <div class="md:col-span-2 lg:col-span-2">
                                <label for="calle" class="ri-label">Calle o Vialidad</label>
                                <input type="text"
                                       id="calle"
                                       wire:model.blur="calle"
                                       maxlength="150"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase()"
                                       placeholder="EJ. AV. JUÁREZ / DOMICILIO CONOCIDO"
                                       class="ri-input uppercase">
                            </div>
                            <div>
                                <label for="numero_exterior" class="ri-label">No. Exterior</label>
                                <input type="text"
                                       id="numero_exterior"
                                       wire:model.blur="numero_exterior"
                                       maxlength="20"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase()"
                                       placeholder="EJ. 123 / S/N"
                                       class="ri-input uppercase">
                            </div>
                            <div>
                                <label for="numero_interior" class="ri-label">No. Interior (Opcional)</label>
                                <input type="text"
                                       id="numero_interior"
                                       wire:model.blur="numero_interior"
                                       maxlength="20"
                                       x-data
                                       @input="$el.value = $el.value.toUpperCase()"
                                       placeholder="EJ. DEPTO 4B"
                                       class="ri-input uppercase">
                            </div>
                        </div>

                        <!-- Sección de Contacto Directo -->
                        <div class="border-t border-slate-200 pt-5">
                            <h3 class="ri-section-kicker mb-3">
                                Canales de Contacto Directo
                            </h3>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 sm:gap-6">
                                <!-- Teléfono Móvil (10 dígitos exactos) -->
                                <div>
                                    <label for="telefono" class="ri-label">
                                        Teléfono Móvil (10 Dígitos Numéricos) <span class="text-[var(--ri-danger)]">*</span>
                                    </label>
                                    <div class="relative">
                                        <input type="tel"
                                               id="telefono"
                                               wire:model.blur="telefono"
                                               maxlength="10"
                                               minlength="10"
                                               inputmode="numeric"
                                               x-data
                                               @input="$el.value = $el.value.replace(/[^0-9]/g, '').slice(0, 10)"
                                               placeholder="3111234567"
                                               class="ri-input font-mono tracking-wider {{ $errors->has('telefono') ? 'border-[var(--ri-danger)]' : '' }}">
                                    </div>
                                    @error('telefono') <span class="ri-error block">{{ $message }}</span> @enderror
                                </div>

                                <!-- Correo Electrónico Oficial -->
                                <div>
                                    <label for="correo_electronico" class="ri-label">
                                        Correo Electrónico Oficial <span class="text-[var(--ri-danger)]">*</span>
                                    </label>
                                    <input type="email"
                                           id="correo_electronico"
                                           wire:model.blur="correo_electronico"
                                           maxlength="150"
                                           x-data
                                           @input="$el.value = $el.value.toLowerCase().trim()"
                                           placeholder="estudiante@ejemplo.com"
                                           class="ri-input {{ $errors->has('correo_electronico') ? 'border-[var(--ri-danger)]' : '' }}">
                                    @error('correo_electronico') <span class="ri-error block">{{ $message }}</span> @enderror
                                </div>
                            </div>
                        </div>

                        <!-- Barra de Navegación del Paso 2 -->
                        <div class="pt-6 border-t border-slate-200 flex items-center justify-between">
                            <button type="button" wire:click="pasoAnterior" class="ri-btn ri-btn-outline">
                                <i class="fas fa-arrow-left"></i> Paso Anterior
                            </button>
                            <button type="button" wire:click="siguientePaso" wire:loading.attr="disabled" class="ri-btn ri-btn-primary">
                                <span>Continuar a Escuela y Categorías</span>
                                <i class="fas fa-arrow-right" wire:loading.remove wire:target="siguientePaso"></i>
                                <i class="fas fa-spinner fa-spin" wire:loading wire:target="siguientePaso"></i>
                            </button>
                        </div>
                    </div>
                @endif

                <!-- ================= PASO 3: PROCEDENCIA ACADÉMICA, CATEGORÍAS Y CONFIRMACIÓN ================= -->
                @if($paso_actual === 3)
                    <div class="space-y-6 animate-fade-in">
                        <div class="border-b border-slate-200 pb-3">
                            <h2 class="ri-section-title flex items-center gap-2">
                                <i class="fas fa-graduation-cap ri-text-accent"></i>
                                <span>Paso 3: Escuela de Procedencia, Categorías Disciplinares y Confirmación</span>
                            </h2>
                            <p class="ri-help">Selecciona el plantel participante al que perteneces, tu semestre y las categorías donde demostrarás tu talento.</p>
                        </div>

                        <!-- Selección Obligatoria de Plantel EMS Participante con Modal -->
                        <div class="ri-card-flat p-4 sm:p-5 transition-all">
                            @if(!$plantel_resuelto || empty($clave_plantel))
                                <div class="rounded-2xl border-2 border-dashed border-teal-300 bg-teal-50/40 p-6 text-center space-y-4">
                                    <div class="size-14 rounded-2xl bg-teal-700 text-white flex items-center justify-center mx-auto shadow-md">
                                        <i class="fas fa-school text-2xl"></i>
                                    </div>
                                    <div class="max-w-md mx-auto">
                                        <h3 class="text-base font-black text-slate-900 mb-1">
                                            Selección Obligatoria de Escuela de Procedencia
                                        </h3>
                                        <p class="text-xs text-slate-600 leading-relaxed">
                                            Para registrarte como alumno debes elegir tu plantel EMS confirmado en la convocatoria oficial vigente. No se toma ningún plantel por defecto.
                                        </p>
                                    </div>

                                    <div>
                                        <button type="button"
                                                wire:click="abrirModalSeleccionPlantel"
                                                class="ri-btn ri-btn-gold font-black text-sm px-6 py-3 shadow-lg inline-flex items-center gap-2">
                                            <i class="fas fa-search-location"></i>
                                            <span>Elegir Plantel EMS Participante</span>
                                        </button>
                                    </div>
                                    @error('clave_plantel')
                                        <span class="ri-error block text-center font-bold text-xs mt-2">{{ $message }}</span>
                                    @enderror
                                </div>
                            @else
                                <!-- Plantel Seleccionado y Confirmado -->
                                <div class="rounded-xl p-5 bg-white border-2 border-teal-600 shadow-md flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                                    <div class="flex items-start gap-4 min-w-0">
                                        @if(!empty($plantel_seleccionado_detalle['logo_subsistema']))
                                            <img src="{{ asset($plantel_seleccionado_detalle['logo_subsistema']) }}" alt="Subsistema" class="size-14 object-contain shrink-0 rounded-xl p-1 bg-slate-50 border border-slate-200">
                                        @else
                                            <div class="size-14 rounded-xl bg-teal-800 text-white flex items-center justify-center font-black text-base shrink-0 shadow-sm">
                                                {{ $plantel_seleccionado_detalle['siglas_subsistema'] ?? 'EMS' }}
                                            </div>
                                        @endif
                                        <div class="min-w-0">
                                            <div class="flex flex-wrap items-center gap-2 mb-1">
                                                <span class="px-2 py-0.5 rounded text-[10px] font-black bg-emerald-100 text-emerald-800 border border-emerald-300">
                                                    ✓ Plantel Confirmado
                                                </span>
                                                <span class="text-xs font-bold text-teal-700">
                                                    {{ $plantel_seleccionado_detalle['siglas_subsistema'] ?? 'EMS' }}
                                                </span>
                                                <span class="ri-badge {{ ($plantel_seleccionado_detalle['tipo_sostenimiento'] ?? 'PUBLICO') === 'PRIVADO' ? 'ri-badge-gold' : 'ri-badge-primary' }}">
                                                    {{ $plantel_seleccionado_detalle['tipo_sostenimiento'] ?? 'PUBLICO' }}
                                                </span>
                                            </div>
                                            <h4 class="text-base font-black text-slate-900 leading-snug">
                                                {{ $plantel_seleccionado_detalle['nombre_plantel'] ?? $plantel_seleccionado_resumen }}
                                            </h4>
                                            <p class="text-xs text-slate-600 mt-1">
                                                Clave CCT: <strong class="font-mono text-slate-800">{{ $clave_plantel }}</strong> • 
                                                Ubicación: <strong>{{ $plantel_seleccionado_detalle['localidad'] ?? '' }}{{ !empty($plantel_seleccionado_detalle['localidad']) ? ', ' : '' }}{{ $plantel_seleccionado_detalle['municipio'] ?? '' }}, {{ $plantel_seleccionado_detalle['estado'] ?? '' }}</strong>
                                            </p>
                                        </div>
                                    </div>
                                    <button type="button"
                                            wire:click="abrirModalSeleccionPlantel"
                                            class="ri-btn ri-btn-outline text-xs shrink-0 font-bold">
                                        <i class="fas fa-sync-alt"></i> Cambiar Plantel
                                    </button>
                                </div>
                            @endif
                        </div>

                        <!-- Datos Escolares: Semestre y Número de Control / Matrícula -->
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                            <div>
                                <label for="semestre" class="ri-label">
                                    Semestre en Curso <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <select id="semestre" wire:model.blur="semestre" class="ri-select w-full">
                                    @for($i = 1; $i <= 6; $i++)
                                        <option value="{{ $i }}">{{ $i }}° Semestre</option>
                                    @endfor
                                </select>
                                <p class="ri-help">Semestre que cursas actualmente en tu bachillerato.</p>
                                @error('semestre') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>

                            <div>
                                <label for="numero_control_ems" class="ri-label">
                                    Número de Control o Matrícula Escolar <span class="text-[var(--ri-danger)]">*</span>
                                </label>
                                <input type="text"
                                       id="numero_control_ems"
                                       wire:model.blur="numero_control_ems"
                                       placeholder="EJ. 21320054 / 2024EMS102"
                                       class="ri-input uppercase font-mono w-full">
                                <p class="ri-help">Identificación oficial, matrícula o número de control expedido por tu plantel.</p>
                                @error('numero_control_ems') <span class="ri-error block">{{ $message }}</span> @enderror
                            </div>
                        </div>

                        <!-- Categorías Disciplinares / Ejes Temáticos -->
                        <div class="mt-2">
                            <span class="ri-label">
                                Categoría(s) o Ejes Temáticos de Participación <span class="text-[var(--ri-danger)]">*</span>
                            </span>
                            <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-4 gap-3">
                                @foreach($ejes_catalogo as $eje)
                                    <button type="button"
                                            wire:click="toggleEje('{{ $eje->codigo_eje }}')"
                                            class="p-4 rounded-2xl border-2 text-left transition flex items-start gap-3 {{ in_array($eje->codigo_eje, $codigos_ejes, true) ? 'border-[var(--ri-accent)] bg-[var(--ri-accent-soft)] text-slate-900 ring-2 ring-[var(--ri-accent-soft)]' : 'border-slate-200 hover:border-slate-300 bg-white text-slate-700' }}">
                                        <div class="size-5 rounded-md flex items-center justify-center mt-0.5 border {{ in_array($eje->codigo_eje, $codigos_ejes, true) ? 'bg-[var(--ri-accent)] border-[var(--ri-accent)] text-white' : 'border-slate-300 bg-white' }}">
                                            @if(in_array($eje->codigo_eje, $codigos_ejes, true))
                                                <i class="fas fa-check text-[10px]"></i>
                                            @endif
                                        </div>
                                        <div>
                                            <span class="font-extrabold text-sm block">{{ $eje->nombre }}</span>
                                            <span class="text-[11px] text-slate-500 font-mono">{{ $eje->codigo_eje }}</span>
                                        </div>
                                    </button>
                                @endforeach
                            </div>
                            @error('codigos_ejes') <span class="ri-error block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Cláusulas Legales y Términos Oficiales -->
                        <div class="p-5 rounded-2xl bg-slate-50 border border-slate-200 space-y-3">
                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" wire:model.blur="acepto_terminos" class="size-4.5 rounded mt-0.5">
                                <span class="text-xs text-slate-700 leading-relaxed">
                                    Acepto las <a href="{{ route('terminos') }}" target="_blank" rel="noopener noreferrer" class="ri-text-accent font-bold underline">Bases de Participación Oficiales</a> del Reto Iguana 2027 y declaro que la información asentada es fidedigna. <span class="text-[var(--ri-danger)]">*</span>
                                </span>
                            </label>
                            @error('acepto_terminos') <span class="ri-error block">{{ $message }}</span> @enderror

                            <label class="flex items-start gap-3 cursor-pointer">
                                <input type="checkbox" wire:model.blur="acepto_privacidad" class="size-4.5 rounded mt-0.5">
                                <span class="text-xs text-slate-700 leading-relaxed">
                                    He leído y acepto el <a href="{{ route('privacidad') }}" target="_blank" rel="noopener noreferrer" class="ri-text-accent font-bold underline">Aviso de Privacidad Institucional</a> del Instituto Tecnológico del Norte de Nayarit. <span class="text-[var(--ri-danger)]">*</span>
                                </span>
                            </label>
                            @error('acepto_privacidad') <span class="ri-error block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Barra de Navegación Final -->
                        <div class="pt-6 border-t border-slate-200 flex items-center justify-between">
                            <button type="button" wire:click="pasoAnterior" class="ri-btn ri-btn-outline">
                                <i class="fas fa-arrow-left"></i> Paso Anterior
                            </button>
                            <button type="submit" wire:loading.attr="disabled" class="ri-btn ri-btn-gold">
                                <span wire:loading.remove wire:target="registrar">Confirmar y Emitir Folio</span>
                                <span wire:loading wire:target="registrar">Procesando Registro...</span>
                                <i class="fas fa-paper-plane" wire:loading.remove wire:target="registrar"></i>
                                <i class="fas fa-spinner fa-spin" wire:loading wire:target="registrar"></i>
                            </button>
                        </div>
                    </div>
                @endif
            </form>
        </div>
    @endif

    <!-- =========================================================================
         MODAL DE SELECCIÓN DE PLANTEL EMS CON FILTRADO EN CASCADA
         ========================================================================= -->
    @if($mostrar_modal_plantel)
        <div class="fixed inset-0 z-50 overflow-y-auto bg-slate-900/70 backdrop-blur-sm flex items-center justify-center p-3 sm:p-6"
             style="animation: fadeIn 0.2s ease-out;"
             x-data
             @keydown.escape.window="$wire.cerrarModalSeleccionPlantel()">
            
            <div class="relative w-full max-w-4xl bg-white rounded-2xl shadow-2xl border border-slate-200 overflow-hidden flex flex-col max-h-[92vh]">
                
                <!-- Encabezado del Modal -->
                <div class="px-6 py-5 bg-gradient-to-r from-slate-900 via-slate-800 to-teal-900 text-white flex items-center justify-between">
                    <div class="flex items-center gap-3">
                        <div class="size-10 rounded-xl bg-teal-500/20 border border-teal-400/30 flex items-center justify-center text-teal-300">
                            <i class="fas fa-school text-lg"></i>
                        </div>
                        <div>
                            <h3 class="text-base sm:text-lg font-black tracking-wide text-white">
                                Seleccionar Plantel EMS Participante
                            </h3>
                            <p class="text-xs text-teal-200/80">
                                Filtra por ubicación geográfica y subsistema para ubicar tu escuela confirmada en la convocatoria vigente.
                            </p>
                        </div>
                    </div>
                    <button type="button" 
                            wire:click="cerrarModalSeleccionPlantel" 
                            class="size-8 rounded-lg bg-white/10 hover:bg-white/20 text-slate-300 hover:text-white flex items-center justify-center transition">
                        <i class="fas fa-times"></i>
                    </button>
                </div>

                <!-- Filtros en Cascada (Estado, Municipio, Localidad, Subsistema) y Buscador -->
                <div class="p-4 sm:p-6 bg-slate-50 border-b border-slate-200 space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
                        
                        <!-- 1. Filtro: Estado -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                1. Estado / Entidad
                            </label>
                            <select wire:model.live="filtro_modal_estado" class="ri-select text-xs w-full">
                                <option value="">-- Todos los Estados --</option>
                                @foreach($modal_estados as $edo)
                                    <option value="{{ $edo }}">{{ $edo }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 2. Filtro: Municipio -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                2. Municipio
                            </label>
                            <select wire:model.live="filtro_modal_municipio" class="ri-select text-xs w-full">
                                <option value="">-- Todos los Municipios --</option>
                                @foreach($modal_municipios as $mun)
                                    <option value="{{ $mun }}">{{ $mun }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 3. Filtro: Localidad -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                3. Localidad
                            </label>
                            <select wire:model.live="filtro_modal_localidad" class="ri-select text-xs w-full">
                                <option value="">-- Todas las Localidades --</option>
                                @foreach($modal_localidades as $loc)
                                    <option value="{{ $loc }}">{{ $loc }}</option>
                                @endforeach
                            </select>
                        </div>

                        <!-- 4. Filtro: Subsistema -->
                        <div>
                            <label class="block text-[11px] font-bold text-slate-700 uppercase tracking-wider mb-1">
                                4. Subsistema EMS
                            </label>
                            <select wire:model.live="filtro_modal_subsistema" class="ri-select text-xs w-full">
                                <option value="">-- Todos los Subsistemas --</option>
                                @foreach($modal_subsistemas as $sub)
                                    <option value="{{ $sub['codigo_subsistema'] }}">
                                        {{ $sub['siglas_subsistema'] }} • {{ $sub['nombre_subsistema'] }}
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>

                    <!-- Búsqueda por Texto y Botón Limpiar -->
                    <div class="flex flex-col sm:flex-row items-center gap-3">
                        <div class="relative flex-1 w-full">
                            <input type="text"
                                   wire:model.live.debounce.300ms="filtro_modal_busqueda"
                                   placeholder="Buscar por clave CCT o nombre de la escuela..."
                                   class="ri-input text-xs w-full pl-9 uppercase">
                            <span class="absolute left-3 top-2.5 text-slate-400">
                                <i class="fas fa-search"></i>
                            </span>
                        </div>
                        <button type="button" 
                                wire:click="limpiarFiltrosModalPlantel" 
                                class="ri-btn ri-btn-outline text-xs whitespace-nowrap shrink-0 w-full sm:w-auto">
                            <i class="fas fa-undo"></i> Limpiar Filtros
                        </button>
                    </div>
                </div>

                <!-- Listado de Resultados de Planteles -->
                <div class="p-4 sm:p-6 overflow-y-auto flex-1 ri-scroll space-y-3 bg-white">
                    <div class="flex items-center justify-between text-xs text-slate-500 mb-2">
                        <span class="font-bold">
                            Planteles Confirmados y Participantes: 
                            <strong class="text-teal-700 font-mono font-bold">{{ count($modal_planteles_filtrados) }}</strong>
                        </span>
                        <span class="text-[11px] text-slate-400">
                            Mostrando hasta 50 resultados
                        </span>
                    </div>

                    @forelse($modal_planteles_filtrados as $plantelItem)
                        <div class="p-4 rounded-xl border border-slate-200 hover:border-teal-500 hover:shadow-md transition bg-slate-50/50 hover:bg-teal-50/30 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-4">
                            <div class="flex items-start gap-3.5 min-w-0">
                                @if(!empty($plantelItem['logo_subsistema']))
                                    <img src="{{ asset($plantelItem['logo_subsistema']) }}" alt="Logo" class="size-11 object-contain shrink-0 rounded-lg p-1 bg-white border border-slate-200">
                                @else
                                    <div class="size-11 rounded-lg bg-teal-700 text-white flex items-center justify-center font-black text-xs shrink-0">
                                        {{ $plantelItem['siglas_subsistema'] ?? 'EMS' }}
                                    </div>
                                @endif
                                <div class="min-w-0">
                                    <div class="flex flex-wrap items-center gap-2 mb-1">
                                        <span class="font-mono text-xs font-black px-2 py-0.5 rounded bg-slate-200 text-slate-800">
                                            {{ $plantelItem['clave_plantel'] }}
                                        </span>
                                        <span class="text-xs font-bold text-teal-700">
                                            {{ $plantelItem['siglas_subsistema'] }} • {{ $plantelItem['nombre_subsistema'] }}
                                        </span>
                                        <span class="ri-badge {{ ($plantelItem['tipo_sostenimiento'] ?? 'PUBLICO') === 'PRIVADO' ? 'ri-badge-gold' : 'ri-badge-primary' }}">
                                            {{ $plantelItem['tipo_sostenimiento'] ?? 'PUBLICO' }}
                                        </span>
                                        <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                            ✓ Confirmado
                                        </span>
                                    </div>
                                    <h4 class="text-sm font-extrabold text-slate-900 leading-snug">
                                        {{ $plantelItem['nombre_plantel'] ?? $plantelItem['nombre'] }}
                                    </h4>
                                    <p class="text-xs text-slate-500 mt-0.5">
                                        📍 {{ $plantelItem['localidad'] ?? '' }}{{ !empty($plantelItem['localidad']) ? ', ' : '' }}{{ $plantelItem['municipio'] }}, {{ $plantelItem['estado'] }}
                                    </p>
                                </div>
                            </div>

                            <button type="button"
                                    wire:click="seleccionarPlantelModal('{{ $plantelItem['clave_plantel'] }}')"
                                    class="ri-btn ri-btn-primary text-xs shrink-0 w-full sm:w-auto font-bold">
                                <i class="fas fa-check-circle"></i> Seleccionar este Plantel
                            </button>
                        </div>
                    @empty
                        <div class="py-12 text-center text-slate-500 space-y-2">
                            <div class="size-12 rounded-full bg-slate-100 text-slate-400 flex items-center justify-center mx-auto text-xl">
                                <i class="fas fa-school-circle-exclamation"></i>
                            </div>
                            <p class="font-bold text-sm text-slate-700">No se encontraron planteles con los filtros especificados.</p>
                            <p class="text-xs text-slate-500 max-w-md mx-auto">
                                Verifica que los filtros de Estado, Municipio, Localidad o Subsistema coincidan con escuelas confirmadas en esta convocatoria.
                            </p>
                            <button type="button" wire:click="limpiarFiltrosModalPlantel" class="ri-btn ri-btn-outline text-xs mt-2">
                                Restablecer Filtros
                            </button>
                        </div>
                    @endforelse
                </div>

                <!-- Pie del Modal -->
                <div class="px-6 py-4 bg-slate-100 border-t border-slate-200 flex items-center justify-between">
                    <span class="text-xs text-slate-500">
                        Solo se listan planteles inscritos, activos y confirmados para la convocatoria vigente.
                    </span>
                    <button type="button" 
                            wire:click="cerrarModalSeleccionPlantel" 
                            class="ri-btn ri-btn-outline text-xs">
                        Cerrar
                    </button>
                </div>
            </div>
        </div>
    @endif

    <script>
        (function () {
            function forzarMayusculasInputs(e) {
                if (e.target && e.target.matches('input[type="text"]:not([type="email"]):not([type="date"]):not([type="password"])')) {
                    const cursorInicio = e.target.selectionStart;
                    const cursorFin = e.target.selectionEnd;
                    const valorOriginal = e.target.value;
                    const valorMayus = valorOriginal.toUpperCase();
                    if (valorOriginal !== valorMayus) {
                        e.target.value = valorMayus;
                        if (cursorInicio !== null && cursorFin !== null) {
                            e.target.setSelectionRange(cursorInicio, cursorFin);
                        }
                    }
                }
            }
            document.addEventListener('input', forzarMayusculasInputs, true);
        })();
    </script>
</div>
