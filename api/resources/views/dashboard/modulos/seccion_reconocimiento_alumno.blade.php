{{-- Módulo Oficial: Reconocimiento del Sustentante con Formato Unificado TecNM (Vista = PDF = Impresión), Firma Autógrafa Digital, Libro Maestro y QR Protegido --}}
@php
    $curp = (string) ($user?->curp ?? auth('web')->user()?->curp ?? 'DEMO010101HNNSAL01');
    $nombreAlumno = (string) ($user?->name ?? auth('web')->user()?->name ?? 'Aspirante Sustentante');

    // Obtener información del alumno y plantel (SP/View-Only)
    $alumnoInfo = \Illuminate\Support\Facades\DB::table('vw_alumnos_perfil')->where('curp', $curp)->first();
    $clavePlantel = $alumnoInfo?->clave_plantel_actual ?? ($user?->clave_plantel_asignada ?? '18DCT0100F');
    $plantelDetalle = $clavePlantel !== ''
        ? \Illuminate\Support\Facades\DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $clavePlantel)->first()
        : null;

    $convActiva = \Illuminate\Support\Facades\DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
    $codigoConv = (string) ($convActiva?->codigo_convocatoria ?? 'CONV2027');

    // Obtener documento oficial de Reconocimiento de Participación (excluyendo Pase Directo para no mezclarlos)
    $doc = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
        ->where('curp_destinatario', $curp)
        ->where('codigo_tipo_documento', '<>', 'PASE_DIRECTO_ITNN')
        ->orderBy('fecha_expedicion', 'desc')
        ->first();

    $disenoSvcRec = app(\App\Services\PlantillaDisenoService::class);
    $firmantePrincipalRec = $disenoSvcRec->resolverFirmantePrincipal(null);

    if (!$doc) {
        try {
            $plantillaActiva = \Illuminate\Support\Facades\DB::table('vw_plantillas_reconocimientos_catalogo')
                ->where('codigo_convocatoria', $codigoConv)
                ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
                ->where('activo', 1)
                ->orderByDesc('version')
                ->first()
                ?? \Illuminate\Support\Facades\DB::table('vw_plantillas_reconocimientos_catalogo')
                    ->where('activo', 1)
                    ->orderByDesc('version')
                    ->first();

            $codigoPlantilla = (string) ($plantillaActiva?->codigo_plantilla ?? 'PLANTILLA-PART-RI2027-V2');
            $leyendaConv = $convActiva?->nombre ?? 'la Olimpiada Regional del Conocimiento Reto Iguana';
            $firmantePl = $disenoSvcRec->resolverFirmantePrincipal($plantillaActiva);
            $curpExpedidorRec = (string) ($firmantePl['curp'] ?: (\Illuminate\Support\Facades\DB::table('vw_firmas_autografas_vigentes')->value('curp') ?? ''));

            if ($curpExpedidorRec !== '') {
                \Illuminate\Support\Facades\DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_folio, @p_sello, @p_qr)', [
                    $codigoPlantilla,
                    'ALUMNO',
                    $curp,
                    $clavePlantel,
                    $nombreAlumno,
                    "Por su destacada participación en {$leyendaConv}",
                    $curpExpedidorRec,
                ]);
            }

            $doc = \Illuminate\Support\Facades\DB::table('vw_documentos_expedidos_detalle')
                ->where('curp_destinatario', $curp)
                ->where('codigo_tipo_documento', '<>', 'PASE_DIRECTO_ITNN')
                ->orderBy('fecha_expedicion', 'desc')
                ->first();
        } catch (\Throwable $e) {
            // Fallback seguro
        }
    }

    $folioService = app(\App\Services\FolioHexadecimalService::class);
    $folioHexDefault = 'ITNN-2027-RECO-' . strtoupper(substr(md5($curp . '|RECO|2027'), 0, 8));
    $folio = (string) ($doc?->folio_documento ?? $folioHexDefault);
    $folioUrlHex = $folioService->codificarFolioUrlHex($folio);
    $folioParticipante = (string) ($doc?->folio_registro_participante ?? ('RI27-' . strtoupper(substr(md5($curp . '|RI27'), 0, 8))));
    $selloHash = (string) ($doc?->sello_digital_hash ?? hash('sha256', $curp . 'RETO_IGUANA_2027'));
    $urlQrProtegida = url('/verificar-documento/' . $folioUrlHex);

    $numeroLibro = (int) ($doc?->numero_libro ?? ($convActiva?->anio ?? 2027));
    $numeroHoja = (int) ($doc?->numero_hoja ?? 1);
    $numeroRegistroHoja = (int) ($doc?->numero_registro_hoja ?? 1);
    $fechaExpedicionFmt = !empty($doc?->fecha_expedicion) ? date('d/m/Y', strtotime((string) $doc->fecha_expedicion)) : date('d/m/Y');

    // Concordancia de género del participante
    $persona = \Illuminate\Support\Facades\DB::table('vw_personas_identidad')->where('curp', $curp)->first();
    $codigoGenero = strtoupper((string) ($persona?->codigo_genero ?? ''));
    $prefijoParticipante = match($codigoGenero) {
        'M' => 'Al alumno participante:',
        'F' => 'A la alumna participante:',
        default => 'A la persona participante:',
    };

    // Logotipo del Plantel de Procedencia
    $medioPlantel = \Illuminate\Support\Facades\DB::table('vw_institucional_recursos_graficos')
        ->where('clave_plantel', $clavePlantel)
        ->whereIn('codigo_tipo_recurso', ['LOGO_PRINCIPAL', 'LOGOTIPO'])
        ->where('es_activo', 1)
        ->orderByDesc('version')
        ->first();
    $rutaLogoPl = $medioPlantel?->ruta_archivo;
    if (empty($rutaLogoPl)) {
        $subInfo = \Illuminate\Support\Facades\DB::table('vw_cat_subsistemas_activos')
            ->where('cve_subsistema', $plantelDetalle?->codigo_subsistema ?? '')
            ->orWhere('siglas', $plantelDetalle?->codigo_subsistema ?? '')
            ->first();
        $rutaLogoPl = $subInfo?->ruta_logotipo;
    }
    $logoPlantelUrl = (!empty($rutaLogoPl) && is_file(public_path(ltrim((string) $rutaLogoPl, '/'))))
        ? asset(ltrim((string) $rutaLogoPl, '/'))
        : null;

    // Perfil Institucional ITNN y Director Vigente (fuente oficial en vivo)
    $perfilItnn = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')
        ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
        ->first();
    $plantillaDocRec = !empty($doc?->codigo_plantilla)
        ? \Illuminate\Support\Facades\DB::table('vw_plantillas_reconocimientos_catalogo')->where('codigo_plantilla', $doc->codigo_plantilla)->first()
        : null;
    $firmanteRec = $disenoSvcRec->resolverFirmantePrincipal($plantillaDocRec);
    $usarDirVigRec = ! $plantillaDocRec || (int) ($plantillaDocRec->usar_director_vigente ?? 1) === 1;
    $nombreDirector = $usarDirVigRec
        ? $firmanteRec['nombre']
        : (string) ($doc?->nombre_firmante_1 ?: $firmanteRec['nombre']);
    $cargoDirector = $usarDirVigRec
        ? $firmanteRec['cargo']
        : (string) ($doc?->cargo_firmante_1 ?: $firmanteRec['cargo']);
    $firmaDirectorUrl = $usarDirVigRec
        ? $firmanteRec['firma_url']
        : $disenoSvcRec->resolverUrlPublica((string) ($doc?->ruta_sello_o_firma_1 ?? $firmanteRec['ruta_firma']), 'images/firmas/firma_director_itnn.png');

    $logoItnnUrl = $disenoSvcRec->resolverUrlPublica(
        (string) ($perfilItnn?->ruta_logo_principal ?? $perfilItnn?->ruta_logo_secundario ?? ''),
        'images/logos/logo_itnn.png'
    );
    $logoEventoUrl = $disenoSvcRec->resolverUrlPublica(
        (string) ($convActiva?->ruta_logotipo ?? $perfilItnn?->ruta_isotipo ?? ''),
        'images/logos/logo-reto-iguana.png'
    );

    // SPEC-036: Respetar estrictamente el diseño de la plantilla — NUNCA inventar fondo si la plantilla no tiene uno
    $fondoPlantillaUrl = null;
    if (!empty($doc?->ruta_fondo)) {
        $relFondo = ltrim((string) $doc->ruta_fondo, '/');
        if (is_file(public_path($relFondo))) {
            $fondoPlantillaUrl = asset($relFondo);
        }
    }
    $encabezadoPlantillaUrl = null;
    if (!empty($doc?->ruta_encabezado)) {
        $relEnc = ltrim((string) $doc->ruta_encabezado, '/');
        if (is_file(public_path($relEnc))) {
            $encabezadoPlantillaUrl = asset($relEnc);
        }
    }
    $piePlantillaUrl = null;
    if (!empty($doc?->ruta_pie_pagina)) {
        $relPie = ltrim((string) $doc->ruta_pie_pagina, '/');
        if (is_file(public_path($relPie))) {
            $piePlantillaUrl = asset($relPie);
        }
    }

    $domicilioItnn = trim(($perfilItnn?->calle ?? 'Carretera Ruiz - San Pedro') . ' ' . ($perfilItnn?->numero_exterior ?? 'Km 3.5') . ', ' . ($perfilItnn?->municipio ?? 'Ruiz') . ', ' . ($perfilItnn?->estado ?? 'Nayarit') . ' · C.P. ' . ($perfilItnn?->codigo_postal ?? '63600'));
    $nombrePlantelReco = $plantelDetalle?->nombre_plantel ?? $plantelDetalle?->nombre ?? 'Centro de Estudios Tecnológicos Industrial y de Servicios #100';
    $subsistemaReco = $plantelDetalle?->nombre_subsistema ?? 'Bachillerato y Educación Media Superior';
    $municipioReco = $plantelDetalle?->municipio ?? 'Tepic';
@endphp

<div class="space-y-6" id="contenedorReconocimientoAlumno">

    <!-- Encabezado y Acciones -->
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4 pb-4 border-b border-slate-200 dark:border-slate-800 ri-no-print">
        <div>
            <span class="ri-section-kicker">Acreditación Oficial y Certificación TecNM</span>
            <h2 class="ri-section-title text-xl sm:text-2xl font-black text-slate-900 dark:text-white flex items-center gap-2.5">
                <i class="fas fa-award text-teal-700 dark:text-[#ffcd65]"></i>
                <span>Reconocimiento Oficial de Participación</span>
            </h2>
            <p class="ri-help text-xs sm:text-sm text-slate-500 max-w-2xl">
                Reconocimiento curricular institucional registrado en el Libro Maestro con firma autógrafa digital y validación pública mediante código QR.
            </p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <a href="{{ route('reconocimiento.pdf', ['folio' => $folio]) }}" class="ri-btn ri-btn-primary text-xs cursor-pointer shadow-md inline-flex items-center gap-1.5" title="Descargar Reconocimiento Oficial en PDF">
                <x-ui.heroicon name="arrow-down-tray" class="w-4 h-4" />
                <span>Reconocimiento PDF</span>
            </a>
            <a href="{{ route('reconocimientos.v34.kardex_estudiante') }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-outline text-xs cursor-pointer inline-flex items-center gap-1.5" title="Descargar Kárdex Integral Oficial">
                <x-ui.heroicon name="document-text" class="w-4 h-4" />
                <span>Kárdex PDF</span>
            </a>
            <button type="button" id="btnImprimirReconocimientoAlumno" data-ri-action="print" class="ri-btn ri-btn-outline text-xs cursor-pointer inline-flex items-center gap-1.5" title="Imprimir documento">
                <x-ui.heroicon name="printer" class="w-4 h-4" />
                <span class="sr-only sm:not-sr-only">Imprimir</span>
            </button>
            <a href="{{ $urlQrProtegida }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-ghost text-xs cursor-pointer inline-flex items-center gap-1.5" title="Verificar autenticidad en Libro Maestro">
                <x-ui.heroicon name="qr-code" class="w-4 h-4" />
                <span>QR</span>
            </a>
        </div>
    </div>

    @include('partials.centro-documentos-alumno', [
        'user' => $user,
        'ocultarBotonReconocimiento' => true,
    ])

    @php
        $emisionesV34Alumno = collect();
        try {
            $emisionesV34Alumno = \Illuminate\Support\Facades\DB::table('vw_doc_emisiones_reconocimientos')
                ->where('destinatario_curp', $curp)
                ->where('estado_codigo', 'VIGENTE')
                ->orderByDesc('emitido_at')
                ->get();
        } catch (\Throwable) {
            $emisionesV34Alumno = collect();
        }
    @endphp

    @if($emisionesV34Alumno->isNotEmpty())
        <section class="ri-card p-5 rounded-2xl border border-teal-200 dark:border-teal-800 space-y-3 ri-no-print" id="panelEmisionesOficialesV34Alumno">
            <div class="flex flex-wrap items-center justify-between gap-2 pb-2 border-b border-slate-200 dark:border-slate-800">
                <div>
                    <span class="ri-section-kicker">Bóveda Documental Cifrada · Libro Maestro Oficial</span>
                    <h3 class="text-sm font-black text-slate-900 dark:text-white">Mis Documentos y Reconocimientos Oficiales Certificados (PDF DRM)</h3>
                </div>
                <span class="ri-badge ri-badge-accent text-[11px] font-bold">{{ $emisionesV34Alumno->count() }} documento(s) vigente(s)</span>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                @foreach($emisionesV34Alumno as $emAl)
                    @php
                        $urlDescargaFirmadaAl = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                            'reconocimientos.emisiones.descargar_firmada',
                            now()->addMinutes(15),
                            ['emisionId' => (string) $emAl->id]
                        );
                        $urlVerifQrAl = route('verificar.documento', ['folio' => (string) ($emAl->codigo_corto_qr ?: $emAl->folio_principal)]);
                    @endphp
                    <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 flex flex-col justify-between gap-3">
                        <div class="space-y-1">
                            <div class="font-black text-slate-900 dark:text-white">{{ $emAl->plantilla_titulo ?? 'Reconocimiento Oficial ITNN' }}</div>
                            <div class="font-mono text-[11px] font-bold text-teal-700 dark:text-teal-300">Folio: {{ $emAl->folio_principal }}</div>
                            <div class="text-[11px] text-slate-500">Libro {{ $emAl->codigo_libro }} · Hoja {{ $emAl->numero_hoja }} · Registro {{ $emAl->numero_registro }}</div>
                        </div>
                        <div class="flex items-center gap-2 flex-wrap">
                            <a href="{{ $urlDescargaFirmadaAl }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-primary text-[11px] px-3 py-1.5 font-bold">
                                Descargar PDF Oficial
                            </a>
                            <a href="{{ $urlVerifQrAl }}" target="_blank" rel="noopener noreferrer" class="ri-btn ri-btn-outline text-[11px] px-3 py-1.5 font-bold">
                                Validar QR
                            </a>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>
    @endif

    <!-- LIENZO OFICIAL UNIFICADO 1:1 CON ESTUDIO VISUAL v3.4 (VISTA PREVIA = PDF = IMPRESIÓN · SPEC-037) -->
    @php
        $htmlPreviewV34 = null;
        try {
            $pltV34Rec = \Illuminate\Support\Facades\DB::table('vw_doc_plantillas')
                ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
                ->where('estado_codigo', 'ACTIVA')
                ->orderByDesc('updated_at')
                ->first();
            if ($pltV34Rec) {
                $hydV34Rec = app(\App\Domains\Reconocimientos\Services\DynamicTokenHydratorService::class);
                $renV34Rec = app(\App\Domains\Reconocimientos\Services\DocumentRenderService::class);
                $datosPrevV34 = $hydV34Rec->obtenerDatosEstudianteReal($curp);
                $datosPrevV34['destinatario']['nombre_completo'] = (string) ($doc?->nombre_impreso_destinatario ?? ($user?->name ?? 'Aspirante Sustentante'));
                $datosPrevV34['destinatario']['curp'] = $curp;
                $datosPrevV34['destinatario']['prefijo_genero'] = $prefijoParticipante;
                $datosPrevV34['destinatario']['tipo'] = (string) ($doc?->tipo_destinatario ?? 'ALUMNO');
                $datosPrevV34['plantel']['nombre_oficial'] = $nombrePlantelReco;
                $datosPrevV34['plantel']['cct'] = $clavePlantel;
                $datosPrevV34['plantel']['subsistema'] = $subsistemaReco;
                $datosPrevV34['plantel']['municipio'] = $municipioReco;
                $datosPrevV34['registro']['folio_principal'] = $folio;
                $datosPrevV34['registro']['folio_participante'] = $folioParticipante;
                $datosPrevV34['registro']['codigo_corto_qr'] = $folioUrlHex;
                $datosPrevV34['registro']['url_verificacion_qr'] = $urlQrProtegida;
                $qrRespPrev = app(\App\Http\Controllers\PsicometricoEstudianteController::class)->generarQrConLogo($folio);
                $datosPrevV34['registro']['qr_png_base64'] = 'data:image/png;base64,' . base64_encode((string) $qrRespPrev->getContent());
                $datosPrevV34['registro']['libro'] = (string) $numeroLibro;
                $datosPrevV34['registro']['hoja'] = str_pad((string) $numeroHoja, 3, '0', STR_PAD_LEFT);
                $datosPrevV34['registro']['numero_registro'] = str_pad((string) $numeroRegistroHoja, 2, '0', STR_PAD_LEFT);
                $datosPrevV34['registro']['fecha_emision'] = $fechaExpedicionFmt;
                $datosPrevV34['registro']['sello_corto'] = substr($selloHash, 0, 12) . '...' . substr($selloHash, -8);
                $datosPrevV34['registro']['fase'] = str_replace('_', ' ', (string) ($doc?->fase_premiacion ?? 'FASE 1'));
                $datosPrevV34['institucion']['director_nombre'] = $nombreDirector;
                $datosPrevV34['institucion']['director_cargo'] = $cargoDirector;
                $datosPrevV34['documento']['lugar_y_fecha'] = 'Ruiz, Nayarit, a ' . $fechaExpedicionFmt;

                $htmlPreviewV34 = $renV34Rec->renderizarHtmlDocumento((array) $pltV34Rec, $datosPrevV34, false);
            }
        } catch (\Throwable) {
            $htmlPreviewV34 = null;
        }
    @endphp

    @if(!empty($htmlPreviewV34))
        <div id="lienzoReconocimiento"
             data-origen-plantilla="studio-v34"
             class="ri-doc-preview-shell bg-white shadow-xl rounded-2xl relative mx-auto overflow-hidden border border-slate-200">
            <iframe
                id="iframeLienzoReconocimiento"
                title="Vista previa oficial del Reconocimiento"
                srcdoc="{{ $htmlPreviewV34 }}"
                class="ri-doc-preview-frame"></iframe>
        </div>
    @else
    <div id="lienzoReconocimiento"
         class="bg-white text-slate-900 shadow-lg rounded-xl relative mx-auto overflow-hidden border border-slate-200"
         style="width: 100%; max-width: 816px; min-height: 1056px;">

        @if($fondoPlantillaUrl)
            <img src="{{ $fondoPlantillaUrl }}" alt="" aria-hidden="true"
                 class="absolute inset-0 w-full h-full object-fill pointer-events-none select-none"
                 style="opacity: 0.92; z-index: 0;">
        @endif

        <div class="relative z-10 flex flex-col justify-between px-10 py-11 sm:px-14 sm:py-12" style="min-height: 1056px;">
            <!-- 1. ENCABEZADO OFICIAL CON LOGOTIPOS TECNM, ITNN Y RETO IGUANA -->
            <header class="space-y-3 pt-2">
                <div class="flex items-center justify-between gap-4">
                    <div class="flex items-center gap-3">
                        @if($encabezadoPlantillaUrl)
                            <img src="{{ $encabezadoPlantillaUrl }}" alt="SEP · Tecnológico Nacional de México" class="h-10 sm:h-11 w-auto object-contain">
                        @else
                            <img src="{{ asset('images/logos/logo-tecnm.png') }}" alt="TecNM" class="h-11 w-auto object-contain">
                        @endif
                    </div>
                    <div class="flex items-center gap-3 shrink-0">
                        <img src="{{ $logoItnnUrl }}" alt="ITNN" class="h-11 sm:h-12 w-auto object-contain">
                        <img src="{{ $logoEventoUrl }}" alt="Reto Iguana 2027" class="h-12 sm:h-13 w-auto object-contain">
                    </div>
                </div>

                <div class="text-center pt-1">
                    <span class="text-[10.5px] font-extrabold uppercase tracking-[0.16em] text-slate-600 block">
                        TECNOLÓGICO NACIONAL DE MÉXICO
                    </span>
                    <span class="text-xs sm:text-sm font-black uppercase tracking-[0.14em] text-[#0d1b33] block mt-0.5">
                        INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT
                    </span>
                    <span class="text-[10px] font-semibold uppercase tracking-widest text-teal-800 block mt-0.5">
                        Sede Oficial Ruiz, Nayarit · {{ $convActiva?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}
                    </span>
                </div>
            </header>

            <!-- 2. CUERPO PRINCIPAL DEL RECONOCIMIENTO -->
            <main class="py-8 text-center space-y-4 my-auto">
                <span class="text-[11px] font-bold uppercase tracking-[0.2em] text-[#8c6d3f] block">
                    EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE
                </span>

                <h1 class="text-4xl sm:text-[42px] font-black text-[#0d1b33] uppercase tracking-[0.14em] leading-none"
                    style="font-family: 'Montserrat', sans-serif;">
                    RECONOCIMIENTO
                </h1>

                <p class="text-xs font-bold uppercase tracking-[0.16em] text-teal-800">
                    Reconocimiento Oficial de Participación Académica
                </p>

                <p class="text-sm text-slate-600 italic font-serif pt-2">
                    {{ $prefijoParticipante }}
                </p>

                <!-- Nombre Oficial del Participante -->
                <div class="py-2 flex flex-col items-center justify-center">
                    <h2 class="text-2xl sm:text-[26px] font-black text-[#0d1b33] uppercase tracking-wider px-4 font-serif leading-tight">
                        {{ $doc?->nombre_impreso_destinatario ?? ($user?->name ?? 'Aspirante Sustentante') }}
                    </h2>
                    <span class="text-[11px] font-mono font-semibold text-slate-600 block mt-1.5">
                        CURP: {{ $curp }} · Folio de Participante: <strong class="text-[#0d1b33]">{{ $folioParticipante }}</strong>
                    </span>
                </div>

                <!-- Motivo y Escuela de Procedencia -->
                <p class="text-xs sm:text-[13.5px] text-slate-700 max-w-xl mx-auto leading-relaxed pt-1">
                    Por su comprometida y destacada participación académica representando dignamente a su institución educativa:
                </p>

                <div class="flex items-center justify-center gap-2.5 max-w-xl mx-auto pt-1">
                    @if(!empty($logoPlantelUrl))
                        <img src="{{ $logoPlantelUrl }}" alt="Escudo de la escuela" class="h-8 max-w-[48px] object-contain">
                    @endif
                    <p class="text-sm font-black text-[#0d1b33] uppercase leading-snug">
                        {{ $nombrePlantelReco }}
                    </p>
                </div>
                <p class="text-[11.5px] text-slate-600">
                    CCT: <strong>{{ $clavePlantel }}</strong> · {{ $subsistemaReco }} · {{ $municipioReco }}, Nayarit
                </p>

                <p class="text-xs sm:text-[13px] text-slate-700 max-w-xl mx-auto leading-relaxed pt-1">
                    En el marco de la <strong>{{ $convActiva?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027' }}</strong>, demostrando excelencia académica, disciplina y talento en los Ejes de Conocimiento Oficiales del certamen.
                </p>

                <p class="text-[11.5px] font-semibold text-slate-600 pt-2">
                    Ruiz, Nayarit, a {{ $fechaExpedicionFmt }}
                </p>
            </main>

            <!-- 3. FIRMA AUTÓGRAFA DIGITAL Y CÓDIGO QR DE VALIDACIÓN -->
            <section class="pt-6 pb-4 grid grid-cols-12 gap-4 items-end">
                <div class="col-span-3 flex flex-col items-start">
                    <div class="size-22 bg-white p-1 border border-slate-200 rounded-md">
                        <img src="{{ route('reconocimiento.qr', ['folio' => $folioUrlHex]) }}"
                             alt="Código QR de Validación Oficial ITNN"
                             class="size-full object-contain">
                    </div>
                    <span class="text-[8.5px] font-bold uppercase tracking-wide text-slate-600 mt-1">
                        Validación Pública QR
                    </span>
                </div>

                <div class="col-span-6 text-center space-y-0.5">
                    <div class="h-14 flex items-end justify-center mb-1">
                        <img src="{{ $firmaDirectorUrl }}"
                             alt="Firma Digital Dirección ITNN"
                             class="max-h-14 max-w-[175px] object-contain">
                    </div>
                    <span class="font-black text-xs text-[#0d1b33] uppercase block">{{ $nombreDirector }}</span>
                    <span class="text-[10.5px] font-bold uppercase text-slate-700 block">{{ $cargoDirector }}</span>
                    <span class="text-[9.5px] text-slate-500 block">Tecnológico Nacional de México · Campus Norte de Nayarit</span>
                </div>

                <div class="col-span-3 text-right space-y-1 text-[8.5px] font-mono text-slate-600">
                    <div class="font-bold text-[#0d1b33] text-[9.5px]">
                        Certificación Digital ITNN
                    </div>
                    <p class="break-all leading-tight text-slate-500">
                        Sello: {{ substr($selloHash, 0, 18) }}...{{ substr($selloHash, -10) }}
                    </p>
                    <span class="block text-slate-500">Fase: {{ str_replace('_', ' ', (string) ($doc?->fase_premiacion ?? 'FASE 1')) }}</span>
                </div>
            </section>

            <!-- 4. PIE DE PÁGINA OFICIAL: DATOS DE REGISTRO EN LIBRO MAESTRO + URL PROTEGIDA + PIE TECNM -->
            <footer class="pt-3 space-y-2">
                <div class="rounded-lg bg-slate-50/90 border border-slate-200/80 px-3.5 py-2 text-[9px] text-slate-700">
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-left">
                        <div>
                            <span class="text-[8px] font-bold uppercase text-slate-500 block">Libro Maestro</span>
                            <span class="font-bold text-[#0d1b33]">Libro {{ $numeroLibro }} · Hoja {{ $numeroHoja }} · Reg. {{ $numeroRegistroHoja }}</span>
                        </div>
                        <div>
                            <span class="text-[8px] font-bold uppercase text-slate-500 block">Folio del Documento</span>
                            <span class="font-mono font-bold text-teal-800">{{ $folio }}</span>
                        </div>
                        <div>
                            <span class="text-[8px] font-bold uppercase text-slate-500 block">Folio de Participante</span>
                            <span class="font-mono font-bold text-[#0d1b33]">{{ $folioParticipante }}</span>
                        </div>
                        <div>
                            <span class="text-[8px] font-bold uppercase text-slate-500 block">Fecha · Titular</span>
                            <span class="font-bold text-slate-800">{{ $fechaExpedicionFmt }} · {{ $doc?->tipo_destinatario ?? 'ALUMNO' }}</span>
                        </div>
                    </div>
                    <div class="mt-1.5 pt-1 border-t border-slate-200/70 text-[8px] font-mono text-slate-600 break-all">
                        Verificación oficial: <a href="{{ $urlQrProtegida }}" target="_blank" rel="noopener noreferrer" class="text-teal-800 underline">{{ $urlQrProtegida }}</a>
                    </div>
                </div>

                @if($piePlantillaUrl)
                    <div class="text-center pt-1">
                        <img src="{{ $piePlantillaUrl }}" alt="Pie institucional TecNM ITNN" class="w-full max-h-12 object-contain mx-auto">
                    </div>
                @else
                    <p class="text-center text-[9px] text-slate-600">
                        Instituto Tecnológico del Norte de Nayarit (TecNM) · {{ $domicilioItnn }} · Tel. {{ $perfilItnn?->telefono_principal ?? '319 233 0440' }}
                    </p>
                @endif
            </footer>
        </div>
    </div>
    @endif

</div>

<style>
    @media print {
        @page {
            size: letter portrait;
            margin: 0;
        }
        body * {
            visibility: hidden;
        }
        #lienzoReconocimiento, #lienzoReconocimiento * {
            visibility: visible;
        }
        #lienzoReconocimiento {
            position: fixed;
            left: 0;
            top: 0;
            width: 8.5in !important;
            max-width: 8.5in !important;
            height: 11in !important;
            min-height: 11in !important;
            margin: 0 !important;
            box-shadow: none !important;
            border: none !important;
            border-radius: 0 !important;
            background: #ffffff !important;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
            page-break-inside: avoid;
        }
    }
</style>
