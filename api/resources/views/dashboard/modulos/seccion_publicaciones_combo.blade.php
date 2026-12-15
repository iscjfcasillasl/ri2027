{{--
    Módulo Operativo para Usuarios: Publicaciones y Mensajería — Reto Iguana ITNN (PLA-158)
    Flujo claro e intuitivo: El usuario elige una Plantilla Aprobada, escribe su mensaje, elige destinatarios,
    previsualiza el resultado final y publica o envía sin complejidad técnica ni desbordamientos.
--}}
@php
    $usuarioPub = $user ?? (auth('web')->user() ?? auth('api')->user());
    $pubCtrl = app(\App\Http\Controllers\PublicacionesComboController::class);
    $ctxPub = $pubCtrl->construirBootstrap($usuarioPub instanceof \App\Models\User ? $usuarioPub : null);
    $esGestion = (bool) ($ctxPub['esGestion'] ?? false);
    $bootstrap = $ctxPub['bootstrap'] ?? [];
    $puedeCombos = (bool) ($bootstrap['usuario']['puede_gestionar_combos'] ?? false);
    $puedeAprobar = (bool) ($bootstrap['usuario']['puede_aprobar'] ?? false);
    $totalPublicaciones = count($bootstrap['publicaciones'] ?? []);
@endphp

<div class="space-y-5" id="moduloPublicacionesComboV34">
    {{-- Encabezado Limpio --}}
    <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Comunicación Oficial y Mensajería Institucional</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Publicaciones y Mensajes Oficiales</h2>
            <p class="ri-help">Redacta avisos, comunicados o mensajes privados utilizando las plantillas institucionales aprobadas. El formato visual y los logotipos se aplican de forma automática.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold" id="badgeTotalPublicacionesSpa">{{ $totalPublicaciones }} publicaciones</span>
            @if($esGestion)
                <button type="button" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-black cursor-pointer" data-pub-action="nueva-publicacion">
                    + Nueva Publicación
                </button>
            @endif
            @if($puedeCombos)
                <a href="#plantillas-documentos" data-nav-modulo="plantillas-documentos"
                   class="ri-btn ri-btn-outline text-xs px-3 py-2 font-bold cursor-pointer">
                    Administrar Plantillas
                </a>
            @endif
            <button type="button" title="Actualizar lista" aria-label="Actualizar lista" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition cursor-pointer" data-pub-action="refresh">
                <x-ui.heroicon name="arrow-path" class="w-4 h-4" />
            </button>
        </div>
    </div>

    <div id="pubStatusBar" class="pub-status-bar is-hidden" role="status" aria-live="polite"></div>

    <div class="bs-tabs-coupled">
        <ul class="bs-nav-tabs" role="tablist" aria-label="Opciones de Publicaciones y Mensajería">
            <li class="bs-tab-item">
                <button type="button" role="tab" aria-selected="true"
                        data-pub-tab="listado" id="tabBtnPubListado"
                        class="bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.clipboard-document-list', ['solid' => false])</span>
                    <span>{{ $esGestion ? '1. Publicaciones y Mensajes' : 'Avisos para tu Perfil' }}</span>
                </button>
            </li>
            @if($esGestion)
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="editor" id="tabBtnPubEditor"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                        <span>2. Editor Avanzado</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="multicanal" id="tabBtnPubMulticanal"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.sparkles', ['solid' => false])</span>
                        <span>3. Vista Previa</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="directas" id="tabBtnPubDirectas"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.bell-alert', ['solid' => false])</span>
                        <span>4. Notificaciones Directas</span>
                    </button>
                </li>
            @endif
            @if($puedeAprobar)
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="outbox" id="tabBtnPubOutbox"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.document-check', ['solid' => false])</span>
                        <span>5. Historial de Correos</span>
                    </button>
                </li>
            @endif
        </ul>

        @if($esGestion)
            {{-- PESTAÑA 2: EDITOR AVANZADO MULTICANAL (PORTAL WEB + CORREO ELECTRÓNICO) --}}
            <div id="panelPub_editor" data-pub-panel="editor" role="tabpanel" aria-labelledby="tabBtnPubEditor" class="hidden bs-tab-panel-wrapper pub-panel space-y-4">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                    <div class="xl:col-span-7 ri-card p-5 space-y-4">
                        <div class="flex flex-wrap items-center justify-between gap-2 pb-3 border-b border-[var(--ri-border-subtle)]">
                            <div>
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white" id="pubFormModeTitle">Nueva Publicación o Mensaje</h3>
                                <p class="text-xs ri-text-soft">Paso 1: Elige una plantilla institucional · Paso 2: Selecciona destinatarios · Paso 3: Redacta tu mensaje.</p>
                            </div>
                            <button type="button" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 font-bold cursor-pointer" data-pub-action="reset-form">
                                Limpiar Formulario
                            </button>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-3 text-xs">
                            <div>
                                <label for="pubCombo" class="ri-label font-bold block mb-1">1. Plantilla Oficial *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="swatch" class="w-4 h-4" /></span>
                                    <select id="pubCombo" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                </div>
                            </div>
                            <div>
                                <label for="pubTipo" class="ri-label font-bold block mb-1">2. Tipo de Aviso *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="megaphone" class="w-4 h-4" /></span>
                                    <select id="pubTipo" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                </div>
                            </div>
                            <div>
                                <label for="pubAudiencia" class="ri-label font-bold block mb-1">3. ¿Quién lo verá? *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="users" class="w-4 h-4" /></span>
                                    <select id="pubAudiencia" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                </div>
                            </div>
                        </div>

                        <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-800/40 flex flex-wrap items-center gap-5 text-xs">
                            <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">Canales de entrega:</span>
                            <label class="inline-flex items-center gap-2 font-bold cursor-pointer">
                                <input type="checkbox" id="pubMostrarLanding" checked class="rounded text-teal-700">
                                <span>Portal Web (Inicio / Tablero)</span>
                            </label>
                            <label class="inline-flex items-center gap-2 font-bold cursor-pointer">
                                <input type="checkbox" id="pubEnviarCorreo" checked class="rounded text-teal-700">
                                <span>Correo Electrónico (Por defecto al usuario o plantel)</span>
                            </label>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div class="md:col-span-2">
                                <label for="pubTitulo" class="ri-label font-bold block mb-1">Título del Aviso o Mensaje *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="document-text" class="w-4 h-4" /></span>
                                    <input type="text" id="pubTitulo" class="ri-input ri-input-with-icon w-full text-xs font-bold" maxlength="220" placeholder="Ej. Inicio de evaluaciones — Reto Iguana 2027">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubSlug" class="ri-label font-bold block mb-1">Enlace Amigable (Slug Web)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="link" class="w-4 h-4" /></span>
                                    <input type="text" id="pubSlug" class="ri-input ri-input-with-icon w-full text-xs font-mono" maxlength="140" placeholder="inicio-de-evaluaciones-reto-iguana-2027">
                                </div>
                                <p class="text-[10.5px] text-slate-500 mt-0.5">Se genera automáticamente desde el título · URL pública: <span id="pubSlugPreview" class="font-mono text-teal-700 dark:text-[#ffcd65]">/noticias/...</span></p>
                            </div>
                            <div>
                                <label for="pubSubtitulo" class="ri-label font-bold block mb-1">Subtítulo (Opcional)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="tag" class="w-4 h-4" /></span>
                                    <input type="text" id="pubSubtitulo" class="ri-input ri-input-with-icon w-full text-xs" maxlength="260" placeholder="Ej. Dirigido a estudiantes y docentes asesores">
                                </div>
                            </div>
                            <div>
                                <label for="pubConvocatoria" class="ri-label font-bold block mb-1">Convocatoria</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="calendar" class="w-4 h-4" /></span>
                                    <select id="pubConvocatoria" class="ri-select ri-input-with-icon w-full text-xs"></select>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubResumen" class="ri-label font-bold block mb-1">Resumen Corto para Tarjeta</label>
                                <textarea id="pubResumen" rows="2" class="ri-textarea w-full text-xs" maxlength="400" placeholder="Breve descripción visible en la tarjeta principal..."></textarea>
                            </div>
                        </div>

                        <div class="space-y-2 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <label for="pubParrafo" class="ri-label font-bold">Mensaje Principal (Editor Avanzado) *</label>
                                <div class="flex items-center gap-1.5 flex-wrap">
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-black cursor-pointer" data-pub-insert="**texto en negrita**">B</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 italic cursor-pointer" data-pub-insert="*texto en cursiva*">I</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-mono cursor-pointer" data-pub-insert="@{{nombre}}">@{{nombre}}</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-mono cursor-pointer" data-pub-insert="@{{plantel}}">@{{plantel}}</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-mono cursor-pointer" data-pub-insert="@{{fase}}">@{{fase}}</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-mono cursor-pointer" data-pub-insert="@{{lugar}}">@{{lugar}}</button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer" data-pub-action="toggle-vinetas">
                                        + Lista
                                    </button>
                                    <button type="button" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer" data-pub-action="toggle-callout">
                                        + Recuadro
                                    </button>
                                </div>
                            </div>
                            <textarea id="pubParrafo" rows="5" class="ri-textarea w-full text-xs" placeholder="Escribe aquí el contenido completo de tu publicación o mensaje..."></textarea>
                        </div>

                        <div id="pubBoxVinetas" class="hidden p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2 text-xs">
                            <label for="pubVinetasTexto" class="ri-label font-bold block">Puntos de la Lista (uno por línea)</label>
                            <textarea id="pubVinetasTexto" rows="3" class="ri-textarea w-full text-xs"></textarea>
                        </div>

                        <div id="pubBoxCallout" class="hidden p-3.5 rounded-xl border border-teal-200 dark:border-teal-800 bg-teal-50/40 dark:bg-teal-950/20 space-y-2.5 text-xs">
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                <div>
                                    <label for="pubCalloutVariante" class="ri-label font-bold block mb-1">Estilo</label>
                                    <select id="pubCalloutVariante" class="ri-select w-full text-xs font-bold">
                                        <option value="INFO">Informativo</option>
                                        <option value="AVISO">Aviso Importante</option>
                                        <option value="EXITO">Confirmación</option>
                                        <option value="ALERTA">Atención Prioritaria</option>
                                    </select>
                                </div>
                                <div class="sm:col-span-2">
                                    <label for="pubCalloutTitulo" class="ri-label font-bold block mb-1">Título del Recuadro</label>
                                    <input type="text" id="pubCalloutTitulo" class="ri-input w-full text-xs font-bold" maxlength="140">
                                </div>
                            </div>
                            <div>
                                <label for="pubCalloutTexto" class="ri-label font-bold block mb-1">Texto del Recuadro</label>
                                <textarea id="pubCalloutTexto" rows="2" class="ri-textarea w-full text-xs" maxlength="800"></textarea>
                            </div>
                        </div>

                        {{-- Portada Oficial con Marco Automático + Fallback Logo Reto Iguana (SPEC-021) --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/60 dark:bg-slate-900/40 space-y-3 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <div>
                                    <span class="font-black text-slate-800 dark:text-slate-100 block">Imagen de Portada con Marco Oficial</span>
                                    <span class="text-[10.5px] text-slate-500">Si no subes una portada, se usará automáticamente el Logo Reto Iguana del Perfil Institucional.</span>
                                </div>
                                <label class="inline-flex items-center gap-1.5 font-bold cursor-pointer">
                                    <input type="checkbox" id="pubAplicarMarcoOficial" checked class="rounded text-teal-700">
                                    <span>Aplicar marco oficial</span>
                                </label>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 items-center">
                                <div class="sm:col-span-5 relative aspect-video rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 flex items-center justify-center">
                                    <img id="pubPortadaPreview" src="{{ $bootstrap['portada_default_url'] ?? '/images/logos/logo-reto-iguana.png' }}" alt="Portada de publicación" class="w-full h-full object-contain">
                                    <img id="pubPortadaMarcoOverlay" src="{{ $bootstrap['marco_oficial_url'] ?? '/images/marcos/marco_oficial_publicacion.svg' }}" alt="Marco oficial" class="absolute inset-0 w-full h-full object-fill pointer-events-none">
                                </div>
                                <div class="sm:col-span-7 space-y-2">
                                    <input type="hidden" id="pubPortadaUrl" value="">
                                    <input type="file" id="pubPortadaFile" accept="image/png,image/jpeg,image/webp" class="ri-input w-full text-xs py-1.5">
                                    <div class="flex items-center gap-2">
                                        <button type="button" data-pub-action="reset-portada-default" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1 font-bold cursor-pointer">
                                            Usar Logo Reto Iguana por defecto
                                        </button>
                                        <span id="pubPortadaEstadoBadge" class="ri-badge ri-badge-muted text-[10px]">Por defecto (Logo Reto Iguana)</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        {{-- Imágenes Libres en el Cuerpo de la Publicación (SPEC-021) --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-black text-slate-800 dark:text-slate-100">Imágenes en el Cuerpo (Acomodo Libre + Marco Oficial)</span>
                                <span id="pubMediaUploadBadge" class="ri-badge ri-badge-muted text-[10px]">0 imagen(es) en cuerpo</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                <input type="file" id="pubGaleriaFile" accept="image/png,image/jpeg,image/webp" class="ri-input flex-1 text-xs py-1.5">
                                <button type="button" data-pub-action="agregar-imagen-cuerpo" title="Subir y agregar imagen al cuerpo" aria-label="Subir y agregar imagen al cuerpo" class="ri-btn ri-btn-primary text-xs px-3 py-2 font-bold inline-flex items-center gap-1.5 cursor-pointer">
                                    <x-ui.heroicon name="photo" class="w-4 h-4" />
                                    <span>+ Imagen</span>
                                </button>
                            </div>
                            <div id="pubGaleriaLista" class="space-y-2"></div>
                        </div>

                        {{-- Imagen Opcional (compatibilidad) --}}
                        <div class="hidden p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2.5 text-xs">
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <span class="font-bold text-slate-800 dark:text-slate-100">Imagen de Apoyo (Opcional)</span>
                                <span id="pubMediaUploadBadgeLegacy" class="ri-badge ri-badge-muted text-[10px]">Sin imagen adjunta</span>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
                                <div class="sm:col-span-2">
                                    <input type="file" id="pubMediaFile" accept="image/png,image/jpeg,image/webp" class="ri-input w-full text-xs">
                                </div>
                                <div>
                                    <select id="pubImgEscala" class="ri-select w-full text-xs font-bold" aria-label="Tamaño de imagen">
                                        <option value="50">Tamaño Mediano (50%)</option>
                                        <option value="75" selected>Tamaño Recomendado (75%)</option>
                                        <option value="100">Ancho Completo (100%)</option>
                                    </select>
                                </div>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5 items-end">
                                <div class="sm:col-span-2">
                                    <input type="text" id="pubImgLeyenda" class="ri-input w-full text-xs" maxlength="220" placeholder="Descripción breve de la imagen (opcional)">
                                </div>
                                <div>
                                    <button type="button" class="ri-btn ri-btn-outline w-full py-2 text-xs font-bold cursor-pointer" data-pub-action="upload-media">
                                        Adjuntar Imagen
                                    </button>
                                </div>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 text-xs">
                            <div>
                                <label for="pubCtaTexto" class="ri-label font-bold block mb-1">Texto de Botón (Opcional)</label>
                                <input type="text" id="pubCtaTexto" class="ri-input w-full text-xs" maxlength="80" placeholder="Ej. Ver Calendario">
                            </div>
                            <div>
                                <label for="pubCtaUrl" class="ri-label font-bold block mb-1">Enlace del Botón (Opcional)</label>
                                <input type="text" id="pubCtaUrl" class="ri-input w-full text-xs" maxlength="240" placeholder="/dashboard/admin?modulo=cronograma">
                            </div>
                        </div>

                        {{-- Destinatarios Específicos --}}
                        <div class="p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 space-y-2.5 text-xs">
                            <label class="ri-label font-bold block">Dirigido a Escuelas o Subsistemas Específicos (Opcional)</label>
                            <div class="grid grid-cols-1 sm:grid-cols-12 gap-2">
                                <div class="sm:col-span-4">
                                    <select id="pubObjetivoTipo" class="ri-select w-full text-xs font-bold" aria-label="Tipo de destinatario"></select>
                                </div>
                                <div class="sm:col-span-5">
                                    <select id="pubObjetivoCatalogo" class="ri-select w-full text-xs mb-1.5" aria-label="Elegir escuela o subsistema"></select>
                                    <input type="text" id="pubObjetivoClave" class="ri-input w-full text-xs font-mono" maxlength="50" placeholder="O escribe clave o CURP...">
                                </div>
                                <div class="sm:col-span-3">
                                    <button type="button" class="ri-btn ri-btn-outline w-full py-2 text-xs font-bold cursor-pointer" data-pub-action="add-objetivo">
                                        + Agregar
                                    </button>
                                </div>
                            </div>
                            <div id="pubObjetivosList" class="pub-chip-list"></div>
                        </div>

                        <div class="text-xs">
                            <label for="pubCorreosManuales" class="ri-label font-bold block mb-1">Correos Electrónicos Directos (separados por coma, opcional)</label>
                            <input type="text" id="pubCorreosManuales" class="ri-input w-full text-xs" placeholder="correo1@nortenayarit.tecnm.mx, direccion@plantel.edu.mx">
                        </div>

                        <div class="pt-3 border-t border-[var(--ri-border-subtle)] flex flex-wrap items-center justify-end gap-2.5">
                            <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2.5 font-bold cursor-pointer" data-pub-action="save-draft">
                                Guardar Borrador
                            </button>
                            @if($puedeAprobar)
                                <button type="button" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 font-black cursor-pointer" data-pub-action="save-and-publish">
                                    Guardar y Publicar Oficialmente
                                </button>
                            @endif
                        </div>
                    </div>

                    {{-- Columna Derecha: Vista Previa en Tiempo Real --}}
                    <div class="xl:col-span-5 space-y-4">
                        <div class="ri-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Vista Previa</h3>
                                <span id="previewComboBadge" class="ri-badge ri-badge-primary text-[10px] font-bold">Plantilla ITNN</span>
                            </div>
                            <div id="previewLandingPolicyNotice" class="p-2.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300">
                                Visible en la portada pública y paneles internos.
                            </div>

                            <div class="pub-preview-frame rounded-xl overflow-hidden border border-slate-200 dark:border-slate-700">
                                <div id="previewBannerBox" class="pub-preview-banner">
                                    <div id="previewKicker" class="pub-preview-kicker">Comunicado Oficial</div>
                                    <h3 id="previewTitulo" class="font-black">Título del comunicado</h3>
                                    <div id="previewSubtitulo" class="text-xs opacity-90 mt-1"></div>
                                </div>
                                <div id="previewCuerpo" class="pub-preview-body bg-white text-slate-800 space-y-2.5">
                                    <p>Aquí verás cómo lucirá tu publicación con el diseño oficial del ITNN.</p>
                                </div>
                                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500 text-center">
                                    Tecnológico Nacional de México · Instituto Tecnológico del Norte de Nayarit
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {{-- PESTAÑA 2: VISTA PREVIA DE TARJETA Y CORREO --}}
            <div id="panelPub_multicanal" data-pub-panel="multicanal" role="tabpanel" aria-labelledby="tabBtnPubMulticanal" class="hidden bs-tab-panel-wrapper pub-panel space-y-5">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
                    <div class="ri-card p-5 space-y-3">
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Tarjeta en Portada</h3>
                        <div class="rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 max-w-md shadow-sm bg-white dark:bg-slate-900">
                            <div id="multiMiniHero" class="p-5 text-white min-h-[150px] flex flex-col justify-end bg-gradient-to-br from-[#0F2942] to-[#0F766E]">
                                <span id="multiMiniTag" class="text-[10px] font-black uppercase tracking-widest opacity-90">COMUNICADO OFICIAL</span>
                                <h4 id="multiMiniTitle" class="text-base font-black leading-snug mt-1">Título del comunicado</h4>
                            </div>
                            <div class="p-4 text-xs text-slate-600 dark:text-slate-300" id="multiMiniResumen">
                                Resumen ejecutivo de la tarjeta.
                            </div>
                        </div>
                    </div>

                    <div class="ri-card p-5 space-y-3">
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Vista Previa de Correo Electrónico</h3>
                        <div class="rounded-2xl overflow-hidden border border-slate-300 bg-white text-slate-800 max-w-lg shadow-sm">
                            <div id="multiMailHeader" class="p-4 text-center text-white bg-[#0F2942]">
                                <div class="text-[10px] uppercase tracking-widest opacity-80">TecNM · Instituto Tecnológico del Norte de Nayarit</div>
                                <div id="multiMailSubject" class="text-sm font-black mt-1">Asunto del correo</div>
                            </div>
                            <div id="multiMailBody" class="p-4 text-xs space-y-2 leading-relaxed"></div>
                            <div class="p-3 bg-slate-50 border-t border-slate-200 text-[10.5px] text-slate-500 text-center">
                                Aviso informativo oficial del Instituto Tecnológico del Norte de Nayarit.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="ri-card p-5 space-y-3">
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">¿Quiénes recibirán esta publicación?</h3>
                    <div id="multiPerfilMatrix" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 text-xs"></div>
                </div>
            </div>

            {{-- PESTAÑA 4: NOTIFICACIONES DIRECTAS TRANSACCIONALES (SPEC-020 #6) --}}
            <div id="panelPub_directas" data-pub-panel="directas" role="tabpanel" aria-labelledby="tabBtnPubDirectas" class="hidden bs-tab-panel-wrapper pub-panel space-y-5">
                <div class="grid grid-cols-1 xl:grid-cols-12 gap-5">
                    <div class="xl:col-span-5 ri-card p-5 space-y-3">
                        <div>
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Catálogo Transaccional Completo (10 Escenarios)</span>
                            <h3 class="text-sm font-black text-slate-900 dark:text-white">Notificaciones Directas al Alumno, Usuario o Plantel</h3>
                            <p class="text-xs ri-text-soft">Selecciona un evento para cargar su plantilla y enviarlo directamente al correo del usuario o plantel.</p>
                        </div>
                        <div id="pubListaEventosDirectos" class="space-y-2 max-h-[420px] overflow-y-auto pr-1 text-xs"></div>
                    </div>

                    <div class="xl:col-span-7 ri-card p-5 space-y-4">
                        <div class="border-b border-[var(--ri-border-subtle)] pb-3">
                            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Envío de Notificación Directa por Correo Oficial</h3>
                            <p class="text-xs ri-text-soft">Resuelve automáticamente el correo por defecto del alumno (CURP) o del plantel EMS si no capturas un correo manual.</p>
                        </div>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-3 text-xs">
                            <div class="md:col-span-2">
                                <label for="pubDirectaEvento" class="ri-label font-bold block mb-1">Evento Transaccional *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="bell-alert" class="w-4 h-4" /></span>
                                    <select id="pubDirectaEvento" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                </div>
                            </div>
                            <div>
                                <label for="pubDirectaCorreo" class="ri-label font-bold block mb-1">Correo Directo (Opcional si indicas CURP o Plantel)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="envelope" class="w-4 h-4" /></span>
                                    <input type="email" id="pubDirectaCorreo" class="ri-input ri-input-with-icon w-full text-xs font-mono" placeholder="alumno@plantel.edu.mx">
                                </div>
                            </div>
                            <div>
                                <label for="pubDirectaCurp" class="ri-label font-bold block mb-1">CURP del Alumno / Usuario (Por defecto)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="identification" class="w-4 h-4" /></span>
                                    <input type="text" id="pubDirectaCurp" maxlength="18" class="ri-input ri-input-with-icon w-full text-xs font-mono uppercase" placeholder="18 caracteres">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubDirectaPlantel" class="ri-label font-bold block mb-1">Plantel EMS (Por defecto al correo institucional del plantel)</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="building-library" class="w-4 h-4" /></span>
                                    <select id="pubDirectaPlantel" class="ri-select ri-input-with-icon w-full text-xs"></select>
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubDirectaAsunto" class="ri-label font-bold block mb-1">Asunto del Correo *</label>
                                <div class="ri-input-icon-wrap">
                                    <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="document-text" class="w-4 h-4" /></span>
                                    <input type="text" id="pubDirectaAsunto" maxlength="220" class="ri-input ri-input-with-icon w-full text-xs font-bold">
                                </div>
                            </div>
                            <div class="md:col-span-2">
                                <label for="pubDirectaCuerpo" class="ri-label font-bold block mb-1">Mensaje Directo *</label>
                                <textarea id="pubDirectaCuerpo" rows="4" class="ri-textarea w-full text-xs"></textarea>
                            </div>
                        </div>
                        <div class="flex justify-end pt-2 border-t border-[var(--ri-border-subtle)]">
                            <button type="button" id="btnEnviarNotifDirecta" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 font-black cursor-pointer" data-pub-action="enviar-notificacion-directa">
                                Enviar Notificación Directa
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif

        {{-- PESTAÑA 1 (POR DEFECTO): PUBLICACIONES Y MENSAJES REALIZADOS --}}
        <div id="panelPub_listado" data-pub-panel="listado" role="tabpanel" aria-labelledby="tabBtnPubListado" class="bs-tab-panel-wrapper pub-panel is-active space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <div>
                    <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">
                        {{ $esGestion ? 'Publicaciones y Mensajes Registrados' : 'Avisos Dirigidos a tu Perfil' }}
                    </h3>
                </div>
                @if($esGestion)
                    <div>
                        <select id="pubFiltroEstadoTabla" class="ri-select text-xs font-bold">
                            <option value="">Todos los estados</option>
                            <option value="BORRADOR">Borradores</option>
                            <option value="PUBLICADA">Publicadas</option>
                            <option value="CANCELADA">Canceladas</option>
                        </select>
                    </div>
                @endif
            </div>

            <div class="ri-card overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="ri-table text-xs w-full">
                        <thead>
                            <tr>
                                <th class="p-3 text-left">Título y Resumen</th>
                                <th class="p-3 text-left">Categoría</th>
                                <th class="p-3 text-left">Destinatarios</th>
                                <th class="p-3 text-center">Estado</th>
                                <th class="p-3 text-center">Visibilidad</th>
                                <th class="p-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pubTablaBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($puedeAprobar)
            {{-- PESTAÑA 4: HISTORIAL DE CORREOS --}}
            <div id="panelPub_outbox" data-pub-panel="outbox" role="tabpanel" aria-labelledby="tabBtnPubOutbox" class="hidden bs-tab-panel-wrapper pub-panel space-y-4">
                <div class="ri-card overflow-hidden">
                    <div class="p-4 border-b border-[var(--ri-border-subtle)]">
                        <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Historial de Correos Enviados</h3>
                        <p class="text-xs ri-text-soft">Seguimiento de avisos y mensajes privados enviados por correo electrónico.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="ri-table text-xs w-full">
                            <thead>
                                <tr>
                                    <th class="p-3 text-left">Tipo</th>
                                    <th class="p-3 text-left">Destinatario</th>
                                    <th class="p-3 text-left">Asunto</th>
                                    <th class="p-3 text-center">Estado</th>
                                    <th class="p-3 text-center">Fecha</th>
                                </tr>
                            </thead>
                            <tbody id="pubOutboxBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script type="application/json" id="pubV34Bootstrap">@json($bootstrap)</script>
</div>
