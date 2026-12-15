@php
    $nombreCompletoCarta = trim((string) ($pase->nombre_completo ?? $user?->name ?? 'Participante Reto Iguana'));
    $curpCarta = trim((string) ($pase->curp ?? $user?->curp ?? 'PENDIENTE'));
    $folioCarta = trim((string) ($pase->folio_pase ?? ('ITNN-2027-ACPT-' . strtoupper(substr(md5($curpCarta . '2027-TEKI'), 0, 8)))));
    $folioServiceCarta = app(\App\Services\FolioHexadecimalService::class);
    $folioUrlHexCarta = $folioServiceCarta->codificarFolioUrlHex($folioCarta);
    $urlVerificacionCarta = url('/verificar-documento/' . $folioUrlHexCarta);
    $folioParticipanteCarta = trim((string) ($pase->folio_participante_hex ?? ('RI27-' . strtoupper(substr(md5($curpCarta . '|RI27'), 0, 8)))));
    $nombrePlantelCarta = trim((string) ($pase->nombre_plantel ?? 'Bachillerato Participante - Nayarit'));
    $clavePlantelCarta = trim((string) ($pase->clave_plantel ?? $user?->clave_plantel_asignada ?? '18DCT0100F'));
    $semestreCarta = (string) ($pase->semestre ?? '6');
    $n1Aprobado = (bool) ($n1Aprobado ?? ($pase->n1_completado ?? false));

    $generoNorm = strtoupper(trim((string) ($generoAlumno ?? $user?->persona?->codigo_genero ?? '')));
    $esFemenino = in_array($generoNorm, ['F', 'FEMENINO', 'MUJER', 'FEMALE'], true);
    $articuloSustentante = $esFemenino ? 'la sustentante acreditada' : 'el sustentante acreditado';
    $aceptadoTexto = $esFemenino ? 'ACEPTADA' : 'ACEPTADO';
    $etiquetaGeneroCarta = $esFemenino ? 'Alumna Sustentante' : 'Alumno Sustentante';

    $disenoSvcCarta = app(\App\Services\PlantillaDisenoService::class);
    $firmanteCarta = $disenoSvcCarta->resolverFirmantePrincipal(null);
    $nombreDirectorCarta = $firmanteCarta['nombre'];
    $cargoDirectorCarta = $firmanteCarta['cargo'];
    $firmaAutografaUrl = $firmanteCarta['firma_url'];

    $logoItnnCartaUrl = $disenoSvcCarta->resolverUrlPublica(
        (string) ($institucional->ruta_logo_principal ?? $institucional->ruta_logo_secundario ?? ''),
        'images/logos/logo_itnn.png'
    );
    $logoEventoCartaUrl = $disenoSvcCarta->resolverUrlPublica(
        (string) ($institucional->ruta_isotipo ?? ''),
        'images/logos/logo-reto-iguana.png'
    );

    $encabezadoCartaUrl = is_file(public_path('img/header_logos.png')) ? asset('img/header_logos.png') : null;
    $fondoCartaUrl = is_file(public_path('img/background_frame.jpg')) ? asset('img/background_frame.jpg') : null;
    $pieCartaUrl = is_file(public_path('img/footer.png')) ? asset('img/footer.png') : null;

    $firmaDigitalHash = trim((string) ($firmaDirector->hash_sha256_firma ?? $institucional->firma_director ?? ''));
    $selloVerificacionCarta = strtoupper(substr(hash('sha256', $folioCarta . '|' . $curpCarta . '|' . $firmaDigitalHash . '|ITNN2027'), 0, 32));

    $fechaEmisionCarta = !empty($pase->fecha_pase)
        ? \Carbon\Carbon::parse($pase->fecha_pase)->format('d/m/Y')
        : date('d/m/Y');

    $consecutivoHex = hexdec(substr(md5($curpCarta), 0, 2)) + 1;
    $hojaLibroCarta = (int) ceil($consecutivoHex / 25.0);
    $regHojaCarta = (($consecutivoHex - 1) % 25) + 1;
    $domicilioItnnCarta = trim(($institucional->calle ?? 'Carretera Ruiz - San Pedro') . ' ' . ($institucional->numero_exterior ?? 'Km 3.5') . ', ' . ($institucional->municipio ?? 'Ruiz') . ', ' . ($institucional->estado ?? 'Nayarit') . ' · C.P. ' . ($institucional->codigo_postal ?? '63600'));
@endphp

<article class="ri-pase-carta bg-white text-slate-900 relative rounded-xl overflow-hidden border border-slate-200 shadow-md mx-auto"
         style="width: 100%; max-width: 816px; min-height: 1020px;">

    @if($fondoCartaUrl)
        <img src="{{ $fondoCartaUrl }}" alt="" aria-hidden="true"
             class="absolute inset-0 w-full h-full object-fill pointer-events-none select-none"
             style="opacity: 0.9; z-index: 0;">
    @endif

    <div class="relative z-10 flex flex-col justify-between px-10 py-11 sm:px-14 sm:py-12" style="min-height: 1020px;">
        {{-- 1. ENCABEZADO OFICIAL TECNM · ITNN · RETO IGUANA --}}
        <header class="space-y-4">
            <div class="flex items-center justify-between gap-4">
                <div class="flex items-center gap-3">
                    @if($encabezadoCartaUrl)
                        <img src="{{ $encabezadoCartaUrl }}" alt="SEP · Tecnológico Nacional de México" class="h-10 sm:h-11 w-auto object-contain">
                    @else
                        <img src="{{ asset('images/logos/logo-tecnm.png') }}" alt="TecNM" class="h-11 w-auto object-contain">
                    @endif
                </div>
                <div class="flex items-center gap-3 shrink-0">
                    <img src="{{ $logoItnnCartaUrl }}" alt="ITNN" class="h-11 sm:h-12 w-auto object-contain">
                    <img src="{{ $logoEventoCartaUrl }}" alt="Reto Iguana 2027" class="h-12 sm:h-13 w-auto object-contain">
                </div>
            </div>

            <div class="flex flex-wrap items-start justify-between gap-3 pt-2 border-t border-slate-200">
                <div>
                    <p class="text-[10px] font-extrabold uppercase tracking-[0.16em] text-slate-500">
                        Tecnológico Nacional de México · Campus Norte de Nayarit
                    </p>
                    <p class="text-xs font-black uppercase tracking-wider text-[#0d1b33]">
                        Instituto Tecnológico del Norte de Nayarit
                    </p>
                </div>
                <div class="text-right space-y-1">
                    <p class="text-xs font-bold text-slate-700">Ruiz, Nayarit, a {{ $fechaEmisionCarta }}</p>
                    <p class="text-[11px] font-semibold text-teal-800">
                        Asunto: Carta Oficial de Aceptación y Pase — Fase 1
                    </p>
                    <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-full text-[9.5px] font-black uppercase tracking-wider {{ $n1Aprobado ? 'bg-emerald-100 text-emerald-900' : 'bg-amber-100 text-amber-900' }}">
                        <i class="fas {{ $n1Aprobado ? 'fa-check-circle' : 'fa-clock' }}"></i>
                        <span>{{ $n1Aprobado ? 'Etapa 1 Acreditada · Pase Activo' : 'Borrador Previo · Pendiente Etapa 1' }}</span>
                    </span>
                </div>
            </div>
        </header>

        {{-- 2. CUERPO FORMAL CON REDACCIÓN INSTITUCIONAL TECNM --}}
        <main class="py-7 space-y-5 my-auto">
            <div class="text-center space-y-1.5 pb-2">
                <p class="text-[10.5px] font-extrabold uppercase tracking-[0.2em] text-[#8c6d3f]">
                    Olimpiada Regional del Conocimiento Reto Iguana 2027
                </p>
                <h2 class="text-xl sm:text-2xl font-black text-[#0d1b33] font-montserrat uppercase tracking-wide">
                    Carta Oficial de Aceptación y Pase
                </h2>
                <p class="text-xs font-bold uppercase tracking-widest text-teal-800">
                    Acreditación para Evaluaciones Oficiales de Fase 1 Virtual
                </p>
            </div>

            {{-- Destinatario formal --}}
            <div class="space-y-0.5 text-sm">
                <p class="font-black text-[#0d1b33] uppercase tracking-wide">C. {{ $nombreCompletoCarta }}</p>
                <p class="text-xs font-bold text-slate-600 uppercase">{{ $etiquetaGeneroCarta }} · {{ $nombrePlantelCarta }}</p>
                <p class="text-xs font-bold text-slate-600 uppercase">P R E S E N T E.</p>
            </div>

            {{-- Párrafos formales del oficio --}}
            <div class="space-y-3.5 text-xs sm:text-[13.5px] text-slate-800 leading-relaxed text-justify">
                <p>
                    Por medio de la presente constancia institucional, el Comité Organizador del
                    <strong>Instituto Tecnológico del Norte de Nayarit (TecNM)</strong> hace constar que
                    <strong>{{ $articuloSustentante }}</strong> ha cumplido satisfactoriamente los requisitos de registro y la Etapa Inicial de <em>Misión Instinto</em>, quedando formalmente <strong>{{ $aceptadoTexto }}</strong> para presentar las evaluaciones en los Ejes de Conocimiento Oficiales de la <strong>Olimpiada Regional del Conocimiento Reto Iguana 2027</strong>.
                </p>
                <p>
                    La presente acreditación otorga acceso oficial a la Sala Virtual de Evaluación Cronometrada bajo estricto apego a las reglas de equidad académica, segmentación por subsistema y exclusión de reactivos de su plantel de procedencia establecidas en la convocatoria vigente.
                </p>
            </div>

            {{-- Ficha estructurada de datos del sustentante --}}
            <div class="rounded-xl bg-slate-50/95 border border-slate-200 p-4 sm:p-5 space-y-3">
                <p class="text-[10px] font-black uppercase tracking-widest text-[#0d1b33] border-b border-slate-200 pb-1.5">
                    Datos Oficiales de Acreditación del Participante
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-xs">
                    <div>
                        <span class="text-[9.5px] font-bold uppercase text-slate-500 block">Nombre del Participante</span>
                        <span class="font-black text-slate-900 uppercase">{{ $nombreCompletoCarta }}</span>
                    </div>
                    <div>
                        <span class="text-[9.5px] font-bold uppercase text-slate-500 block">Clave Única de Registro de Población (CURP)</span>
                        <span class="font-mono font-black text-slate-900">{{ $curpCarta }}</span>
                    </div>
                    <div class="sm:col-span-2 flex items-center gap-3">
                        @if(!empty($plantelLogoUrl) && is_file(public_path(ltrim((string) $plantelLogoUrl, '/'))))
                            <img src="{{ asset(ltrim((string) $plantelLogoUrl, '/')) }}" alt="Escudo {{ $nombrePlantelCarta }}" class="size-10 object-contain shrink-0 bg-white rounded-lg p-1 border border-slate-200">
                        @endif
                        <div class="min-w-0">
                            <span class="text-[9.5px] font-bold uppercase text-slate-500 block">Institución Educativa de Procedencia</span>
                            <span class="font-bold text-slate-900 block">{{ $nombrePlantelCarta }}</span>
                            <span class="text-[10.5px] font-mono text-slate-600">CCT: {{ $clavePlantelCarta }} · Semestre: {{ $semestreCarta }}°</span>
                        </div>
                    </div>
                </div>
            </div>

            <p class="text-xs text-slate-700 text-center italic pt-1">
                Se extiende la presente para los fines académicos y de acreditación oficial que correspondan.
            </p>
        </main>

        {{-- 3. FIRMA AUTÓGRAFA DIGITAL Y CÓDIGO QR ESCANEABLE --}}
        <section class="pt-6 pb-4 grid grid-cols-12 gap-4 items-end">
            <div class="col-span-3 flex flex-col items-start">
                <div class="size-22 bg-white p-1 border border-slate-200 rounded-md">
                    <img src="{{ route('reconocimiento.qr', ['folio' => $folioUrlHexCarta]) }}"
                         alt="Código QR de verificación oficial"
                         class="size-full object-contain">
                </div>
                <span class="text-[8.5px] font-bold uppercase tracking-wide text-slate-600 mt-1">
                    Validación Pública QR
                </span>
            </div>

            <div class="col-span-6 text-center space-y-0.5">
                <p class="text-[9.5px] font-black uppercase tracking-widest text-slate-500 mb-1">A T E N T A M E N T E</p>
                <div class="h-14 flex items-end justify-center mb-1">
                    <img src="{{ $firmaAutografaUrl }}"
                         alt="Firma autógrafa digital"
                         class="max-h-14 max-w-[170px] object-contain">
                </div>
                <p class="text-xs font-black text-[#0d1b33] uppercase">{{ $nombreDirectorCarta }}</p>
                <p class="text-[10.5px] font-bold uppercase text-slate-700">{{ $cargoDirectorCarta }}</p>
                <p class="text-[9.5px] text-slate-500">Tecnológico Nacional de México · Campus Norte de Nayarit</p>
            </div>

            <div class="col-span-3 text-right space-y-1 text-[8.5px] font-mono text-slate-600">
                <div class="font-bold text-[#0d1b33] text-[9.5px]">Firma Digital ITNN</div>
                <p class="break-all leading-tight text-teal-800">{{ substr($selloVerificacionCarta, 0, 18) }}...</p>
                <span class="block text-slate-500">Fase 1 · Virtual</span>
            </div>
        </section>

        {{-- 4. PIE DE PÁGINA: REGISTRO EN LIBRO MAESTRO + URL HEX PROTEGIDA + PIE TECNM --}}
        <footer class="pt-3 space-y-2">
            <div class="rounded-lg bg-slate-50/90 border border-slate-200/80 px-3.5 py-2 text-[9px] text-slate-700">
                <div class="grid grid-cols-2 sm:grid-cols-4 gap-2 text-left">
                    <div>
                        <span class="text-[8px] font-bold uppercase text-slate-500 block">Libro Maestro</span>
                        <span class="font-bold text-[#0d1b33]">Libro 2027 · Hoja {{ $hojaLibroCarta }} · Reg. {{ $regHojaCarta }}</span>
                    </div>
                    <div>
                        <span class="text-[8px] font-bold uppercase text-slate-500 block">Folio del Documento</span>
                        <span class="font-mono font-bold text-teal-800">{{ $folioCarta }}</span>
                    </div>
                    <div>
                        <span class="text-[8px] font-bold uppercase text-slate-500 block">Folio de Participante</span>
                        <span class="font-mono font-bold text-[#0d1b33]">{{ $folioParticipanteCarta }}</span>
                    </div>
                    <div>
                        <span class="text-[8px] font-bold uppercase text-slate-500 block">Tipo · Evento</span>
                        <span class="font-bold text-slate-800">Carta de Aceptación · Reto Iguana 2027</span>
                    </div>
                </div>
                <div class="mt-1.5 pt-1 border-t border-slate-200/70 text-[8px] font-mono text-slate-600 break-all">
                    Verificación oficial: <a href="{{ $urlVerificacionCarta }}" target="_blank" rel="noopener noreferrer" class="text-teal-800 underline">{{ $urlVerificacionCarta }}</a>
                </div>
            </div>

            @if($pieCartaUrl)
                <div class="text-center pt-1">
                    <img src="{{ $pieCartaUrl }}" alt="Pie institucional TecNM ITNN" class="w-full max-h-12 object-contain mx-auto">
                </div>
            @else
                <p class="text-center text-[9px] text-slate-500">
                    Instituto Tecnológico del Norte de Nayarit (TecNM) · {{ $domicilioItnnCarta }} · Tel. {{ $institucional->telefono_principal ?? '319 233 0440' }}
                </p>
            @endif
        </footer>
    </div>
</article>
