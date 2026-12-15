<div class="ri-page w-full space-y-6 py-6">
    <!-- Encabezado Institucional con Logotipos Oficiales desde el Perfil Institucional ITNN -->
    <header class="ri-card p-6 bg-gradient-to-r from-[#0d1b33] via-[#14294d] to-[#0f766e] text-white rounded-2xl shadow-md">
        <div class="flex flex-col md:flex-row items-center justify-between gap-5">
            <div class="flex items-center gap-3.5 shrink-0">
                <div class="bg-white/95 p-2 rounded-xl shadow-xs flex items-center gap-2.5">
                    <img src="{{ asset('images/logos/logo-tecnm.png') }}" alt="TecNM" class="h-10 sm:h-11 w-auto object-contain" data-ri-fallback-hide="1">
                    <img src="{{ $logoItnnUrl ?: asset('images/logos/logo_itnn.png') }}" alt="ITNN" class="h-10 sm:h-11 w-auto object-contain" data-ri-fallback-src="{{ asset('images/logos/logo_itnn.png') }}">
                </div>
            </div>

            <div class="text-center flex-1 space-y-1">
                <span class="inline-flex items-center gap-1.5 text-[11px] font-black uppercase tracking-widest text-[#ffcd65]">
                    <i class="fas fa-shield-halved"></i>
                    <span>Portal Oficial de Validación y Autenticidad QR · Libro Maestro ITNN</span>
                </span>
                <h1 class="text-2xl sm:text-3xl font-black tracking-tight text-white font-montserrat">
                    Verificación Oficial de Documento Electrónico
                </h1>
                <p class="text-xs sm:text-sm text-slate-200">
                    {{ $perfilItnn?->nombre_oficial ?? 'Tecnológico Nacional de México · Instituto Tecnológico del Norte de Nayarit' }}
                </p>
            </div>

            <div class="shrink-0">
                <div class="bg-white/95 p-2 rounded-xl shadow-xs">
                    <img src="{{ $logoEventoUrl ?: asset('images/logos/logo-reto-iguana.png') }}" alt="Logo Evento Reto Iguana" class="h-11 sm:h-12 w-auto object-contain" data-ri-fallback-src="{{ asset('images/logos/logo-reto-iguana.png') }}">
                </div>
            </div>
        </div>
    </header>

    @if ($encontrado && $documento)
        <!-- Tarjeta Principal de Certificación Oficial -->
        <div class="ri-card overflow-hidden border border-slate-200 rounded-2xl shadow-sm bg-white">
            <!-- Barra de Estado Exitoso con Folios Hexadecimales -->
            <div class="bg-[#0f766e] px-6 py-4 flex flex-col lg:flex-row lg:items-center justify-between gap-3 text-white">
                <div class="flex items-center gap-3">
                    <div class="size-10 rounded-full bg-white/20 flex items-center justify-center shrink-0">
                        <i class="fas fa-check text-white text-base"></i>
                    </div>
                    <div>
                        <p class="text-sm font-black uppercase tracking-wide">Documento Auténtico y Verificado en el Libro Maestro</p>
                        <p class="text-xs text-teal-100">Certificación oficial registrada en la base de datos del Instituto Tecnológico del Norte de Nayarit ({{ $perfilItnn?->clave_plantel ?? '18DIT0005W' }})</p>
                    </div>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <div class="font-mono text-xs font-bold bg-black/25 px-3 py-1.5 rounded-lg border border-white/25">
                        <span class="text-teal-200 text-[10px] block uppercase">Folio del Documento</span>
                        <span>{{ $folioDocumentoHex }}</span>
                    </div>
                    <div class="font-mono text-xs font-bold bg-black/25 px-3 py-1.5 rounded-lg border border-white/25">
                        <span class="text-[#ffcd65] text-[10px] block uppercase">Folio de Participante</span>
                        <span>{{ $folioParticipanteHex }}</span>
                    </div>
                </div>
            </div>

            <!-- Cuerpo de Datos Oficiales -->
            <div class="p-6 sm:p-8 space-y-6">
                <!-- 1. Datos de Identidad y Tipo de Certificación -->
                <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-start">
                    <div class="md:col-span-5 space-y-1">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Tipo de Certificación</span>
                        <p class="text-lg font-black text-[#0f766e]">
                            @if(($documento->codigo_tipo_documento ?? '') === 'PASE_DIRECTO_ITNN')
                                Certificado Oficial de Admisión y Pase Directo
                            @elseif(($documento->codigo_tipo_documento ?? '') === 'CONSTANCIA_PARTICIPANTE')
                                Reconocimiento Oficial de Participación
                            @else
                                {{ $documento->nombre_tipo_documento ?? 'Reconocimiento Oficial' }}
                            @endif
                        </p>
                        <p class="text-xs font-semibold text-slate-600">{{ $documento->nombre_convocatoria ?? ($convocatoria?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027') }}</p>
                    </div>

                    <div class="md:col-span-7 space-y-1">
                        <span class="text-[11px] font-black uppercase tracking-wider text-slate-500">Titular o Beneficiario Acreditado</span>
                        <p class="text-xl font-black text-[#0d1b33] uppercase">{{ $documento->nombre_impreso_destinatario }}</p>
                        <div class="flex flex-wrap items-center gap-2 text-xs pt-0.5">
                            <span class="px-2.5 py-0.5 rounded-full font-bold bg-teal-50 text-teal-800 border border-teal-200">
                                Calidad: {{ $documento->tipo_destinatario ?? 'ALUMNO' }}
                            </span>
                            @if(!empty($documento->curp_destinatario))
                                <span class="font-mono font-bold text-slate-600">
                                    CURP: {{ substr((string) $documento->curp_destinatario, 0, 4) . '**********' . substr((string) $documento->curp_destinatario, -4) }}
                                </span>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- 2. Convención Oficial de Registro en el Libro Maestro (Libro, Hoja, Registro, Fecha, Evento, Fase, Folios Hex) -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 space-y-3">
                    <div class="flex items-center justify-between flex-wrap gap-2">
                        <span class="text-xs font-black uppercase tracking-wider text-[#0d1b33] flex items-center gap-2">
                            <i class="fas fa-book-bookmark text-teal-700"></i>
                            <span>Datos de Registro del Documento en el Libro Maestro Institucional</span>
                        </span>
                        <span class="text-[11px] font-mono font-bold text-teal-800 bg-teal-50 px-2.5 py-0.5 rounded-md border border-teal-200">
                            Regla Canónica: 25 registros por Hoja Oficial
                        </span>
                    </div>

                    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 text-xs">
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Libro Oficial</span>
                            <span class="font-mono font-black text-sm text-[#0d1b33]">Libro {{ $documento->numero_libro ?? 2027 }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Número de Hoja</span>
                            <span class="font-mono font-black text-sm text-[#0d1b33]">Hoja {{ $documento->numero_hoja ?? 1 }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Acta / Registro</span>
                            <span class="font-mono font-black text-sm text-[#0d1b33]">Reg. {{ $documento->numero_registro_hoja ?? 1 }} <span class="text-[10px] text-slate-500">(#{{ $documento->numero_registro_consecutivo ?? 1 }})</span></span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Fecha de Registro</span>
                            <span class="font-mono font-bold text-slate-900">{{ \Carbon\Carbon::parse($documento->fecha_expedicion)->format('d/m/Y H:i') }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Fase del Certamen</span>
                            <span class="font-bold text-teal-800">{{ str_replace('_', ' ', (string) ($documento->fase_premiacion ?: 'FASE 1 VIRTUAL')) }}</span>
                        </div>
                        <div class="p-3 rounded-xl bg-white border border-slate-200">
                            <span class="text-[10px] font-bold uppercase text-slate-500 block">Estatus del Folio</span>
                            <span class="font-black text-emerald-700">{{ $documento->codigo_estado ?? 'EMITIDO VIGENTE' }}</span>
                        </div>
                    </div>
                </div>

                <!-- 3. Datos de Participación del Alumno, Escuela de Procedencia y Distinción -->
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                    <div class="p-5 rounded-2xl bg-white border border-slate-200 space-y-2.5">
                        <span class="text-[11px] font-black uppercase tracking-wider text-teal-800 flex items-center gap-1.5">
                            <i class="fas fa-user-graduate"></i>
                            <span>Datos de Participación y Escuela de Procedencia</span>
                        </span>
                        <div class="space-y-1.5 text-xs">
                            <div>
                                <span class="text-[10px] font-bold uppercase text-slate-500 block">Institución / Bachillerato de Adscripción</span>
                                <span class="font-black text-slate-900 text-sm block">{{ $documento->nombre_plantel_destinatario ?: 'Sede Institucional ITNN' }}</span>
                                <span class="text-slate-600">CCT: <strong class="font-mono">{{ $documento->clave_plantel_destinatario ?: '18DIT0005W' }}</strong> · {{ $documento->nombre_subsistema_plantel ?: 'Educación Media Superior' }}</span>
                            </div>
                            <div class="grid grid-cols-2 gap-2 pt-2">
                                <div class="p-2.5 rounded-lg bg-slate-50">
                                    <span class="text-[10px] font-bold uppercase text-slate-500 block">Folio de Participante</span>
                                    <span class="font-mono font-black text-teal-800">{{ $folioParticipanteHex }}</span>
                                </div>
                                <div class="p-2.5 rounded-lg bg-slate-50">
                                    <span class="text-[10px] font-bold uppercase text-slate-500 block">Fecha de Inscripción</span>
                                    <span class="font-mono font-bold text-slate-800">
                                        {{ !empty($documento->fecha_inscripcion_alumno) ? \Carbon\Carbon::parse($documento->fecha_inscripcion_alumno)->format('d/m/Y') : \Carbon\Carbon::parse($documento->fecha_expedicion)->format('d/m/Y') }}
                                    </span>
                                </div>
                            </div>
                            @if($alumnoPerfil)
                                <div class="pt-1 text-[11px] text-slate-600">
                                    Semestre acreditado: <strong>{{ $alumnoPerfil->semestre ?? 6 }}° semestre</strong> · Ejes inscritos: <strong>Ejes Oficiales de Conocimiento ({{ $documento->codigo_convocatoria ?? 'CONV2027' }})</strong>
                                </div>
                            @endif
                        </div>
                    </div>

                    <div class="p-5 rounded-2xl bg-amber-50/50 border border-[#bc955c]/40 space-y-2.5 flex flex-col justify-between">
                        <div class="space-y-2">
                            <span class="text-[11px] font-black uppercase tracking-wider text-[#8c6d3f] flex items-center gap-1.5">
                                <i class="fas fa-award"></i>
                                <span>Distinción Oficial y Evento Académico</span>
                            </span>
                            <p class="text-sm font-bold text-[#0d1b33] leading-relaxed">
                                {{ $documento->texto_distincion }}
                            </p>
                        </div>
                        <div class="grid grid-cols-2 gap-2 pt-2 text-xs">
                            <div class="p-2.5 rounded-lg bg-white border border-amber-200/70">
                                <span class="text-[10px] font-bold uppercase text-slate-500 block">Folio del Documento</span>
                                <span class="font-mono font-black text-[#0d1b33]">{{ $folioDocumentoHex }}</span>
                            </div>
                            <div class="p-2.5 rounded-lg bg-white border border-amber-200/70">
                                <span class="text-[10px] font-bold uppercase text-slate-500 block">Código de Verificación</span>
                                <span class="font-mono font-bold text-slate-700 text-[10px] break-all">{{ $folioUrlHex ?: $folioAsciiHex }}</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Sello Digital Institucional y Código QR Oficial -->
                <div class="rounded-2xl bg-slate-50 border border-slate-200 p-5 grid grid-cols-1 lg:grid-cols-12 gap-5 items-center">
                    <div class="lg:col-span-9 space-y-2.5">
                        <p class="text-xs font-black text-[#0d1b33] uppercase tracking-wider flex items-center gap-1.5">
                            <i class="fas fa-lock text-teal-700"></i>
                            <span>Sello Digital Institucional (Integridad Inmutable Garantizada)</span>
                        </p>
                        <div class="bg-white p-3 rounded-xl border border-slate-200 font-mono text-xs text-slate-700 break-all select-all">
                            {{ $documento->sello_digital_hash }}
                        </div>
                        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between text-xs text-slate-600 gap-2">
                            <span>Fecha y Hora de Expedición: <strong>{{ \Carbon\Carbon::parse($documento->fecha_expedicion)->format('d/m/Y H:i:s') }}</strong></span>
                            <span>Certificación: <strong>Sello Digital Institucional · Libro Maestro ITNN</strong></span>
                        </div>
                    </div>
                    <div class="lg:col-span-3 flex flex-col items-center justify-center text-center">
                        <div class="size-24 bg-white p-1.5 rounded-xl border border-slate-200 shadow-2xs">
                            <img src="{{ route('reconocimiento.qr', ['folio' => $documento->folio_documento]) }}" alt="Código QR Oficial" class="size-full object-contain">
                        </div>
                        <span class="text-[10px] font-mono font-bold text-slate-500 mt-1">Matriz QR Verificada</span>
                    </div>
                </div>

                <!-- 5. Autoridades Certificadoras (Fuente Oficial: Perfil Institucional ITNN) -->
                <div>
                    <span class="text-[11px] font-black uppercase tracking-wider text-slate-500 block mb-3">Autoridades Certificadoras del Instituto Tecnológico del Norte de Nayarit</span>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center space-y-1">
                            @if(!empty($firmaDirectorUrl))
                                <img src="{{ $firmaDirectorUrl }}" alt="Firma Director ITNN" class="h-10 mx-auto object-contain mb-1" data-ri-fallback-hide="1">
                            @endif
                            <p class="text-xs font-black text-[#0d1b33] uppercase">{{ $documento->nombre_firmante_1 ?: ($perfilItnn?->director_nombre ?? 'M.C. Dirección General ITNN') }}</p>
                            <p class="text-[11px] font-semibold text-slate-600">{{ $documento->cargo_firmante_1 ?: ($perfilItnn?->director_cargo ?? 'Director del Instituto Tecnológico del Norte de Nayarit') }}</p>
                        </div>
                        <div class="p-4 rounded-xl bg-slate-50 border border-slate-200 text-center flex flex-col justify-center space-y-1">
                            <p class="text-xs font-black text-[#0d1b33] uppercase">{{ $documento->nombre_firmante_2 ?: 'Comité Académico y Evaluador Reto Iguana' }}</p>
                            <p class="text-[11px] font-semibold text-slate-600">{{ $documento->cargo_firmante_2 ?: 'Coordinación General de la Olimpiada del Conocimiento ITNN' }}</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Pie de la Tarjeta con Datos Oficiales del Perfil Institucional ITNN -->
            <div class="bg-slate-50 px-6 py-4 border-t border-slate-200 flex flex-col sm:flex-row items-center justify-between gap-3 text-xs text-slate-600">
                <p>
                    <strong>{{ $perfilItnn?->nombre_oficial ?? 'Instituto Tecnológico del Norte de Nayarit' }}</strong> • {{ $perfilItnn?->calle ?? 'Carretera Ruiz-San Pedro' }} {{ $perfilItnn?->numero_exterior ?? 'km 3.5' }}, {{ $perfilItnn?->municipio ?? 'Ruiz' }}, {{ $perfilItnn?->estado ?? 'Nayarit' }} • Tel. {{ $perfilItnn?->telefono_principal ?? '319 233 0440' }}
                </p>
                <a href="{{ route('inicio') }}" wire:navigate class="inline-flex items-center gap-1.5 font-bold text-[#0f766e] hover:underline shrink-0">
                    <span>Ir al portal Reto Iguana</span>
                    <span>&rarr;</span>
                </a>
            </div>
        </div>
    @else
        <!-- Tarjeta de Documento No Encontrado -->
        <div class="ri-card border-2 border-[var(--ri-danger)] overflow-hidden text-center p-8 sm:p-12 space-y-4">
            <div class="size-16 rounded-full bg-rose-50 text-rose-600 flex items-center justify-center mx-auto">
                <i class="fas fa-triangle-exclamation text-2xl"></i>
            </div>
            <h2 class="ri-section-title text-xl">Documento No Localizado o Inválido</h2>
            <p class="text-sm text-slate-600 max-w-md mx-auto">
                El folio hexadecimal <strong>{{ $folio !== '' ? $folio : 'no especificado' }}</strong> no se encuentra registrado en el Libro Maestro de certificación electrónica del ITNN.
            </p>
            <div class="pt-4">
                <a href="{{ route('inicio') }}" wire:navigate class="ri-btn ri-btn-secondary">
                    Volver al Portal Institucional
                </a>
            </div>
        </div>
    @endif
</div>
