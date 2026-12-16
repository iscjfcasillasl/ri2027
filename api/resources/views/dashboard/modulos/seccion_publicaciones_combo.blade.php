{{--
    SPEC-027 + SPEC-034: Módulo Operativo de Publicaciones y Mensajería — Reto Iguana ITNN
    1. Publicaciones (Listado y acciones Heroicon)
    2. Editor Enriquecido tipo Word (formato de texto, colores/tamaños oficiales, imágenes alineables
       en flujo de texto, JSON estructurado `content_schema_json` y vista previa fiel al publicador)
    3. Notificaciones Directas vía Modal Institucional Acoplado con selección múltiple de planteles
       confirmados y filtro progresivo individual (Director por defecto, Docente, Alumno).
    100 % Heroicons v2.0.0, CSP-Safe y conectado a BD.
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
    $totalConfirmados = count($bootstrap['catalogos']['planteles_confirmados'] ?? []);
    $perfilPub = \Illuminate\Support\Facades\DB::table('vw_perfil_institucional_completo')->first();
    $institucionPub = trim((string) ($perfilPub?->nombre_oficial ?? 'Instituto Tecnológico del Norte de Nayarit'));
@endphp

<div class="space-y-5" id="moduloPublicacionesComboV34">
    {{-- Encabezado Limpio --}}
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <span class="ri-section-kicker">Comunicación Oficial y Mensajería</span>
            <h2 class="ri-section-title text-lg sm:text-xl">Publicaciones y Notificaciones</h2>
            <p class="ri-help">Diseña publicaciones enriquecidas con formato tipo documento y envía notificaciones directas a planteles confirmados o destinatarios individuales.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary font-bold" id="badgeTotalPublicacionesSpa">{{ $totalPublicaciones }} publicaciones</span>
            @if($esGestion)
                <button type="button" class="ri-btn ri-btn-primary text-xs px-3.5 py-2 font-black inline-flex items-center gap-1.5 cursor-pointer" data-pub-action="nueva-publicacion">
                    <x-ui.heroicon name="plus" class="w-4 h-4" />
                    <span>Nueva Publicación</span>
                </button>
            @endif
            @if($puedeCombos)
                <a href="#plantillas-documentos" data-nav-modulo="plantillas-documentos" title="Diseñar plantillas y marcos en el Diseñador" aria-label="Diseñar plantillas" class="inline-flex items-center justify-center w-9 h-9 rounded-xl border border-slate-300 dark:border-slate-600 text-slate-700 dark:text-slate-200 hover:bg-slate-100 dark:hover:bg-slate-700 transition">
                    <x-ui.heroicon name="swatch" class="w-4 h-4" />
                </a>
            @endif
            <x-ui.action-icon icon="arrow-path" label="Actualizar publicaciones" data-pub-action="refresh" />
        </div>
    </div>

    <div id="pubStatusBar" class="pub-status-bar is-hidden" role="status" aria-live="polite"></div>

    <div class="bs-tabs-coupled">
        <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de Publicaciones y Mensajería">
            <li class="bs-tab-item">
                <button type="button" role="tab" aria-selected="true"
                        data-pub-tab="listado" id="tabBtnPubListado"
                        class="bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                    <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.clipboard-document-list', ['solid' => false])</span>
                    <span>{{ $esGestion ? '1. Publicaciones' : 'Avisos Oficiales' }}</span>
                </button>
            </li>
            @if($esGestion)
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="editor" id="tabBtnPubEditor"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                        <span>2. Editor de Publicación</span>
                    </button>
                </li>
                <li class="bs-tab-item">
                    <button type="button" role="tab" aria-selected="false"
                            data-pub-tab="directas" id="tabBtnPubDirectas"
                            class="bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                        <span class="size-4 inline-flex items-center justify-center shrink-0">@include('partials.heroicons.bell-alert', ['solid' => false])</span>
                        <span>3. Notificaciones Directas</span>
                    </button>
                </li>
            @endif
        </ul>

        {{-- PESTAÑA 1 (POR DEFECTO): LISTADO LIMPIO DE PUBLICACIONES --}}
        <div id="panelPub_listado" data-pub-panel="listado" role="tabpanel" aria-labelledby="tabBtnPubListado" class="bs-tab-panel-wrapper pub-panel is-active space-y-4">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">
                    {{ $esGestion ? 'Mensajes y Publicaciones Registradas' : 'Avisos Dirigidos a tu Perfil' }}
                </h3>
                @if($esGestion)
                    <div class="ri-input-icon-wrap w-full sm:w-56">
                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="funnel" class="w-4 h-4" /></span>
                        <select id="pubFiltroEstadoTabla" class="ri-select ri-input-with-icon text-xs font-bold w-full">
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
                                <th class="p-3 text-center">Canales</th>
                                <th class="p-3 text-center">Acciones</th>
                            </tr>
                        </thead>
                        <tbody id="pubTablaBody" class="divide-y divide-[var(--ri-border-subtle)]"></tbody>
                    </table>
                </div>
            </div>
        </div>

        @if($esGestion)
            @php
                $portadaDefRel = ltrim((string) ($bootstrap['portada_default_url'] ?? 'images/logos/logo-reto-iguana.png'), '/');
                $marcoDefRel = ltrim((string) ($bootstrap['marco_oficial_url'] ?? 'images/marcos/marco_oficial_publicacion.svg'), '/');
            @endphp
            {{-- PESTAÑA 2: EDITOR DOCUMENTAL TIPO MICROSOFT WORD + VISTA PREVIA FIEL (SPEC-035) --}}
            <div id="panelPub_editor" data-pub-panel="editor" role="tabpanel" aria-labelledby="tabBtnPubEditor" class="hidden bs-tab-panel-wrapper pub-panel space-y-4">
                {{-- Barra Superior del Documento (Título + Modos de Vista + Guardar/Publicar) --}}
                <div class="ri-word-docbar">
                    <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
                        <div class="flex-1 min-w-0 space-y-1.5">
                            <div class="flex items-center gap-2">
                                <span class="inline-flex items-center justify-center w-8 h-8 rounded-lg bg-[#11244D] text-white shrink-0" aria-hidden="true">
                                    <x-ui.heroicon name="document-text" class="w-4 h-4" />
                                </span>
                                <input type="text" id="pubTitulo"
                                       class="w-full bg-transparent border-0 border-b-2 border-transparent focus:border-teal-600 focus:outline-none text-base sm:text-lg font-black text-slate-900 dark:text-white placeholder:text-slate-400 px-1 py-0.5"
                                       maxlength="220"
                                       placeholder="Título del documento oficial, aviso o noticia...">
                                <span id="pubFormModeTitle" class="hidden">Nueva Publicación</span>
                            </div>
                            <div class="flex flex-wrap items-center gap-x-4 gap-y-1 pl-10 text-[11px] text-slate-500">
                                <span class="inline-flex items-center gap-1">
                                    <x-ui.heroicon name="link" class="w-3.5 h-3.5 text-teal-700" />
                                    <span id="pubSlugPreview" class="font-mono text-teal-700 dark:text-[#ffcd65]">/noticias/...</span>
                                </span>
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" id="pubMostrarLanding" checked class="rounded text-teal-700">
                                    <span>Portal Web</span>
                                </label>
                                <label class="inline-flex items-center gap-1.5 font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                    <input type="checkbox" id="pubEnviarCorreo" checked class="rounded text-teal-700">
                                    <span>Correo Electrónico (Usuario / Plantel)</span>
                                </label>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center gap-2 shrink-0">
                            <div class="ri-word-view-switch" role="group" aria-label="Modo de vista del editor">
                                <button type="button" class="ri-word-view-btn is-active" data-word-view="word" title="Hoja Word a ancho completo">Hoja Word</button>
                                <button type="button" class="ri-word-view-btn" data-word-view="split" title="Hoja Word y Vista Previa en paralelo">Dividida</button>
                                <button type="button" class="ri-word-view-btn" data-word-view="preview" title="Vista Previa Fiel del Publicador">Vista Previa</button>
                            </div>

                            <button type="button" class="ri-btn ri-btn-outline text-xs px-3 py-1.5 font-bold cursor-pointer" data-pub-action="save-draft">
                                Guardar Borrador
                            </button>
                            @if($puedeAprobar)
                                <button type="button" class="ri-btn ri-btn-primary text-xs px-4 py-1.5 font-black cursor-pointer" data-pub-action="save-and-publish">
                                    Publicar Ahora
                                </button>
                            @endif
                            <x-ui.action-icon icon="x-mark" label="Limpiar formulario" data-pub-action="reset-form" />
                        </div>
                    </div>

                    {{-- Panel Compacto Plegable de Propiedades: Tipo, Audiencia, Slug y Portada Oficial --}}
                    <details class="ri-word-props-drawer mt-3 pt-3 border-t border-[var(--ri-border-subtle)]" open>
                        <summary class="text-xs font-extrabold uppercase tracking-wider text-slate-600 dark:text-slate-300 cursor-pointer select-none flex items-center justify-between">
                            <span class="inline-flex items-center gap-1.5">
                                <x-ui.heroicon name="adjustments-horizontal" class="w-4 h-4 text-teal-700" />
                                <span>Propiedades de Publicación: Audiencia, Enlace y Portada Oficial</span>
                            </span>
                            <span id="pubPortadaEstadoBadge" class="ri-badge ri-badge-muted text-[10px]">Por defecto (Logo Reto Iguana)</span>
                        </summary>

                        <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pt-3 text-xs items-start">
                            <div class="lg:col-span-7 space-y-2.5">
                                <div class="grid grid-cols-1 sm:grid-cols-3 gap-2.5">
                                    <div>
                                        <label for="pubTipo" class="ri-label font-bold block mb-1">Tipo *</label>
                                        <div class="ri-input-icon-wrap">
                                            <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="megaphone" class="w-4 h-4" /></span>
                                            <select id="pubTipo" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="pubAudiencia" class="ri-label font-bold block mb-1">¿Quién lo verá? *</label>
                                        <div class="ri-input-icon-wrap">
                                            <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="users" class="w-4 h-4" /></span>
                                            <select id="pubAudiencia" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                        </div>
                                    </div>
                                    <div>
                                        <label for="pubSlug" class="ri-label font-bold block mb-1">Enlace Web (Slug)</label>
                                        <div class="ri-input-icon-wrap">
                                            <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="link" class="w-4 h-4" /></span>
                                            <input type="text" id="pubSlug" class="ri-input ri-input-with-icon w-full text-xs font-mono" maxlength="140" placeholder="automatico">
                                        </div>
                                    </div>
                                </div>
                                <div class="hidden">
                                    <select id="pubCombo"></select>
                                    <select id="pubConvocatoria"></select>
                                </div>

                                <div id="pubSeccionObjetivos" class="hidden pt-2 border-t border-slate-200 dark:border-slate-700 space-y-2">
                                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-2 items-center">
                                        <select id="pubObjetivoTipo" class="sm:col-span-3 ri-select text-xs"></select>
                                        <select id="pubObjetivoCatalogo" class="sm:col-span-4 ri-select text-xs"></select>
                                        <input type="text" id="pubObjetivoClave" class="sm:col-span-3 ri-input text-xs font-mono" placeholder="CURP o Clave">
                                        <button type="button" data-pub-action="add-objetivo" class="sm:col-span-2 ri-btn ri-btn-outline text-xs py-2 font-bold cursor-pointer">+ Agregar</button>
                                    </div>
                                    <div id="pubObjetivosList" class="flex flex-wrap gap-1.5"></div>
                                    <input type="text" id="pubCorreosManuales" class="ri-input w-full text-xs font-mono" placeholder="Correos adicionales separados por coma (opcional)">
                                </div>
                            </div>

                            <div class="lg:col-span-5 flex items-center gap-3 p-2.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40">
                                <div class="relative w-32 h-20 rounded-lg overflow-hidden border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 shrink-0 flex items-center justify-center">
                                    <img id="pubPortadaPreview" src="{{ asset($portadaDefRel) }}" alt="Portada oficial" class="w-full h-full object-contain">
                                    <img id="pubPortadaMarcoOverlay" src="{{ asset($marcoDefRel) }}" alt="Marco oficial" class="absolute inset-0 w-full h-full object-fill pointer-events-none">
                                </div>
                                <div class="flex-1 min-w-0 space-y-1.5">
                                    <input type="hidden" id="pubPortadaUrl" value="">
                                    <input type="file" id="pubPortadaFile" accept="image/png,image/jpeg,image/webp" class="hidden">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <button type="button" data-pub-action="trigger-portada-file" class="ri-btn ri-btn-primary text-[11px] px-2.5 py-1.5 font-bold inline-flex items-center gap-1 cursor-pointer">
                                            <x-ui.heroicon name="arrow-up-tray" class="w-3.5 h-3.5" />
                                            <span>Cambiar Portada</span>
                                        </button>
                                        <button type="button" data-pub-action="reset-portada-default" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">
                                            Logo Evento
                                        </button>
                                    </div>
                                    <label class="inline-flex items-center gap-1.5 text-[11px] font-bold text-slate-700 dark:text-slate-200 cursor-pointer">
                                        <input type="checkbox" id="pubAplicarMarcoOficial" checked class="rounded text-teal-700">
                                        <span>Aplicar marco oficial de publicaciones</span>
                                    </label>
                                </div>
                            </div>
                        </div>
                    </details>
                </div>

                {{-- Área Principal: Hoja Word a Ancho Completo (+ Panel Vista Previa según modo) --}}
                <div id="pubWordWorkspaceGrid" class="ri-word-workspace mode-word">
                    <div id="pubWordEditorPane" class="ri-word-shell">
                        {{-- CINTA RIBBON ESTILO MICROSOFT WORD CON GRUPOS E ICONOS SVG --}}
                        <div class="ri-word-ribbon" role="toolbar" aria-label="Cinta de herramientas tipo Word">
                            <div class="ri-ribbon-group">
                                <div class="ri-ribbon-controls">
                                    <button type="button" class="ri-word-btn" data-word-cmd="undo" title="Deshacer (Ctrl+Z)" aria-label="Deshacer">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 14L4 9l5-5"/><path d="M20 20v-7a4 4 0 0 0-4-4H4"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="redo" title="Rehacer (Ctrl+Y)" aria-label="Rehacer">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M15 14l5-5-5-5"/><path d="M4 20v-7a4 4 0 0 1 4-4h12"/></svg>
                                    </button>
                                </div>
                                <span class="ri-ribbon-label">Historial</span>
                            </div>

                            <span class="ri-ribbon-divider" aria-hidden="true"></span>

                            <div class="ri-ribbon-group">
                                <div class="ri-ribbon-controls">
                                    <select id="pubWordBlockStyle" class="ri-word-select" aria-label="Estilo de párrafo">
                                        <option value="P">Normal</option>
                                        <option value="H1">Título 1</option>
                                        <option value="H2">Título 2</option>
                                        <option value="H3">Subtítulo 3</option>
                                        <option value="BLOCKQUOTE">Cita Destacada</option>
                                    </select>
                                    <select id="pubWordFontFamily" class="ri-word-select" aria-label="Tipografía">
                                        <option value="">Inter (Oficial)</option>
                                        <option value="ri-doc-font-display">Montserrat</option>
                                        <option value="ri-doc-font-serif">Editorial Serif</option>
                                        <option value="ri-doc-font-mono">Monoespaciada</option>
                                    </select>
                                    <select id="pubWordFontSize" class="ri-word-select" aria-label="Tamaño de fuente">
                                        <option value="">12 pt</option>
                                        <option value="ri-doc-size-sm">10 pt</option>
                                        <option value="ri-doc-size-md">14 pt</option>
                                        <option value="ri-doc-size-lg">18 pt</option>
                                        <option value="ri-doc-size-xl">24 pt</option>
                                    </select>
                                    <button type="button" class="ri-word-btn font-black" data-word-cmd="bold" title="Negrita (Ctrl+B)">B</button>
                                    <button type="button" class="ri-word-btn italic font-serif" data-word-cmd="italic" title="Cursiva (Ctrl+I)">I</button>
                                    <button type="button" class="ri-word-btn underline" data-word-cmd="underline" title="Subrayado (Ctrl+U)">U</button>
                                    <button type="button" class="ri-word-btn line-through" data-word-cmd="strikeThrough" title="Tachado">S</button>
                                    <select id="pubWordTone" class="ri-word-select" aria-label="Color oficial de texto">
                                        <option value="">Color A</option>
                                        <option value="ri-doc-tone-primary">Navy ITNN</option>
                                        <option value="ri-doc-tone-accent">Teal Institucional</option>
                                        <option value="ri-doc-tone-gold">Oro / Ámbar</option>
                                        <option value="ri-doc-tone-danger">Guinda Énfasis</option>
                                        <option value="ri-doc-tone-muted">Gris Editorial</option>
                                    </select>
                                    <select id="pubWordHighlight" class="ri-word-select" aria-label="Resaltado">
                                        <option value="">Resaltar</option>
                                        <option value="ri-doc-mark-gold">Amarillo Oro</option>
                                        <option value="ri-doc-mark-teal">Teal Suave</option>
                                        <option value="ri-doc-mark-navy">Azul Marino</option>
                                    </select>
                                    <button type="button" class="ri-word-btn" data-word-cmd="removeFormat" title="Borrar formato" aria-label="Borrar formato">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M4 7V4h16v3"/><path d="M9 20h6"/><path d="M12 4v16"/><path d="M3 21L21 3"/></svg>
                                    </button>
                                </div>
                                <span class="ri-ribbon-label">Fuente</span>
                            </div>

                            <span class="ri-ribbon-divider" aria-hidden="true"></span>

                            <div class="ri-ribbon-group">
                                <div class="ri-ribbon-controls">
                                    <button type="button" class="ri-word-btn" data-word-align="left" title="Alinear a la izquierda" aria-label="Alinear a la izquierda">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="15" y2="12"/><line x1="3" y1="18" x2="18" y2="18"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-align="center" title="Centrar" aria-label="Centrar">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="6" y1="12" x2="18" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-align="right" title="Alinear a la derecha" aria-label="Alinear a la derecha">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="9" y1="12" x2="21" y2="12"/><line x1="6" y1="18" x2="21" y2="18"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-align="justify" title="Justificar" aria-label="Justificar">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="insertUnorderedList" title="Lista con viñetas" aria-label="Lista con viñetas">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="8" y1="6" x2="21" y2="6"/><line x1="8" y1="12" x2="21" y2="12"/><line x1="8" y1="18" x2="21" y2="18"/><circle cx="4" cy="6" r="1" fill="currentColor"/><circle cx="4" cy="12" r="1" fill="currentColor"/><circle cx="4" cy="18" r="1" fill="currentColor"/></svg>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-cmd="insertOrderedList" title="Lista numerada" aria-label="Lista numerada">
                                        <svg class="w-4 h-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="10" y1="6" x2="21" y2="6"/><line x1="10" y1="12" x2="21" y2="12"/><line x1="10" y1="18" x2="21" y2="18"/><path d="M4 6h1v4"/><path d="M4 10h2"/><path d="M6 18H4c0-1 2-2 2-3s-1-1.5-2-1"/></svg>
                                    </button>
                                    <select id="pubWordLineHeight" class="ri-word-select" aria-label="Interlineado">
                                        <option value="">Interlineado 1.5</option>
                                        <option value="ri-doc-lead-tight">Compacto 1.15</option>
                                        <option value="ri-doc-lead-relaxed">Amplio 1.85</option>
                                    </select>
                                </div>
                                <span class="ri-ribbon-label">Párrafo</span>
                            </div>

                            <span class="ri-ribbon-divider" aria-hidden="true"></span>

                            <div class="ri-ribbon-group">
                                <div class="ri-ribbon-controls">
                                    <input type="file" id="pubGaleriaFile" accept="image/png,image/jpeg,image/webp" class="hidden">
                                    <select id="pubWordNewImgAlign" class="ri-word-select" aria-label="Alineación inicial de imagen">
                                        <option value="center">Centrada</option>
                                        <option value="left">Flotar Izq.</option>
                                        <option value="right">Flotar Der.</option>
                                        <option value="full">Ancho 100%</option>
                                    </select>
                                    <button type="button" data-pub-action="trigger-galeria-file" class="ri-word-btn ri-word-btn-accent" title="Insertar imagen en el cursor del documento">
                                        <x-ui.heroicon name="photo" class="w-4 h-4" />
                                        <span>Imagen</span>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-action="insert-table" title="Insertar tabla 3×2">
                                        <x-ui.heroicon name="table-cells" class="w-4 h-4" />
                                        <span>Tabla</span>
                                    </button>
                                    <button type="button" class="ri-word-btn" data-word-action="insert-hr" title="Insertar línea divisoria">—</button>
                                    <button type="button" class="ri-word-btn" data-word-action="insert-link" title="Insertar enlace web">
                                        <x-ui.heroicon name="link" class="w-4 h-4" />
                                    </button>
                                    <select id="pubWordInsertVar" class="ri-word-select font-mono" aria-label="Insertar variable dinámica">
                                        <option value="">+ Campo</option>
                                        <option value="@{{nombre}}">@{{nombre}}</option>
                                        <option value="@{{plantel}}">@{{plantel}}</option>
                                        <option value="@{{fase}}">@{{fase}}</option>
                                        <option value="@{{lugar}}">@{{lugar}}</option>
                                    </select>
                                </div>
                                <span class="ri-ribbon-label">Insertar</span>
                            </div>
                        </div>

                        <div id="pubWordImgToolbar" class="ri-word-img-toolbar hidden">
                            <span class="font-black text-teal-900">Formato de Imagen:</span>
                            <select id="pubWordImgAlign" class="ri-word-select" aria-label="Alineación de imagen seleccionada">
                                <option value="left">Ajuste Cuadrado Izquierda</option>
                                <option value="center">Centrada en línea</option>
                                <option value="right">Ajuste Cuadrado Derecha</option>
                                <option value="full">Ancho Completo (100%)</option>
                            </select>
                            <select id="pubWordImgWidth" class="ri-word-select" aria-label="Tamaño de imagen seleccionada">
                                <option value="25">25%</option>
                                <option value="40">40%</option>
                                <option value="50">50%</option>
                                <option value="75">75%</option>
                                <option value="100">100%</option>
                            </select>
                            <label class="inline-flex items-center gap-1 font-bold text-slate-700 cursor-pointer">
                                <input type="checkbox" id="pubWordImgMarco" checked class="rounded text-teal-700">
                                <span>Marco oficial</span>
                            </label>
                            <input type="text" id="pubWordImgCaption" class="ri-input text-xs py-1 flex-1 min-w-[140px]" placeholder="Pie de foto...">
                            <button type="button" id="pubWordImgRemove" class="ri-btn ri-btn-outline text-[11px] px-2 py-1 font-bold text-rose-700 cursor-pointer">Quitar</button>
                        </div>

                        <div class="ri-word-ruler" aria-hidden="true">
                            <div class="ri-word-ruler-inner">
                                @for($cm = 1; $cm <= 17; $cm++)
                                    <span>{{ $cm }}</span>
                                @endfor
                            </div>
                        </div>

                        <div class="ri-word-desk">
                            <div class="ri-word-page">
                                <div id="pubWordEditor"
                                     class="ri-word-editor"
                                     contenteditable="true"
                                     role="textbox"
                                     aria-multiline="true"
                                     aria-label="Hoja editable de publicación estilo Word"
                                     data-placeholder="Empieza a redactar tu comunicado, aviso o noticia aquí como en un documento de Word. Puedes dar formato al texto, insertar tablas y colocar fotografías con ajuste a la izquierda, derecha o centro..."></div>
                            </div>
                        </div>

                        <div class="ri-word-statusbar">
                            <div class="flex items-center gap-4">
                                <span>Hoja 1 de 1</span>
                                <span id="pubWordCountLabel">0 palabras · 0 caracteres</span>
                            </div>
                            <div class="flex items-center gap-3">
                                <span id="pubMediaUploadBadge" class="font-bold text-teal-700 dark:text-teal-300">JSON v1.3 · CSP-Safe</span>
                                <span>Diseño de Impresión · 100%</span>
                            </div>
                        </div>

                        <textarea id="pubParrafo" class="hidden" aria-hidden="true"></textarea>
                        <div id="pubGaleriaLista" class="hidden"></div>
                    </div>

                    <div id="pubWordPreviewPane" class="space-y-4">
                        <div class="ri-card p-5 space-y-3">
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Vista Previa Fiel al Publicador</h3>
                                <span id="previewComboBadge" class="ri-badge ri-badge-primary text-[10px] font-bold">Oficial</span>
                            </div>
                            <div id="previewLandingPolicyNotice" class="p-2.5 rounded-xl text-xs font-bold border border-emerald-200 bg-emerald-50/70 text-emerald-800 dark:bg-emerald-950/30 dark:border-emerald-800 dark:text-emerald-300">
                                Visible en Portal Web y paneles autorizados.
                            </div>

                            <div class="pub-preview-frame rounded-2xl overflow-hidden border border-slate-200 dark:border-slate-700 bg-white">
                                <div id="previewBannerBox" class="pub-preview-banner">
                                    <div id="previewKicker" class="pub-preview-kicker">Comunicado Oficial</div>
                                    <h3 id="previewTitulo" class="font-black">Título de la publicación</h3>
                                    <div id="previewSubtitulo" class="text-xs opacity-90 mt-1"></div>
                                </div>
                                <div id="previewCuerpo" class="pub-preview-body ri-editorial-doc bg-white text-slate-800 space-y-3">
                                    <p>Aquí verás exactamente cómo se publicará tu documento, con sus formatos e imágenes integradas.</p>
                                </div>
                                <div class="px-4 py-2.5 bg-slate-50 border-t border-slate-200 text-[11px] text-slate-500 text-center">
                                    {{ $institucionPub }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="grid grid-cols-1 lg:grid-cols-2 gap-3 text-xs">
                    <details class="ri-card p-3">
                        <summary class="font-bold text-slate-700 dark:text-slate-200 cursor-pointer select-none">Complementos (Subtítulo, Resumen, Lista, Recuadro o Botón CTA)</summary>
                        <div class="pt-3 space-y-3">
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                                <div>
                                    <label for="pubSubtitulo" class="ri-label font-bold block mb-1">Subtítulo</label>
                                    <input type="text" id="pubSubtitulo" class="ri-input w-full text-xs" maxlength="260">
                                </div>
                                <div>
                                    <label for="pubResumen" class="ri-label font-bold block mb-1">Resumen corto</label>
                                    <input type="text" id="pubResumen" class="ri-input w-full text-xs" maxlength="400">
                                </div>
                            </div>
                            <div>
                                <label for="pubVinetasTexto" class="ri-label font-bold block mb-1">Lista con viñetas adicional (una línea por punto)</label>
                                <textarea id="pubVinetasTexto" rows="2" class="ri-textarea w-full text-xs"></textarea>
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-3 gap-2">
                                <select id="pubCalloutVariante" class="ri-select text-xs">
                                    <option value="INFO">Recuadro Informativo</option>
                                    <option value="AVISO">Aviso Importante</option>
                                    <option value="EXITO">Confirmación</option>
                                    <option value="ALERTA">Atención Prioritaria</option>
                                </select>
                                <input type="text" id="pubCalloutTitulo" class="ri-input text-xs" placeholder="Título del recuadro" maxlength="140">
                                <input type="text" id="pubCalloutTexto" class="ri-input text-xs" placeholder="Texto del recuadro" maxlength="800">
                            </div>
                            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                                <input type="text" id="pubCtaTexto" class="ri-input text-xs" placeholder="Texto del botón (ej. Consultar Bases)" maxlength="80">
                                <input type="url" id="pubCtaUrl" class="ri-input text-xs font-mono" placeholder="https://...">
                            </div>
                        </div>
                    </details>

                    <details class="ri-card p-3">
                        <summary class="font-bold text-slate-700 dark:text-slate-200 cursor-pointer select-none">Estructura JSON del documento (`content_schema_json`)</summary>
                        <div class="pt-2">
                            <pre id="pubSchemaJsonPreview" class="p-3 rounded-lg bg-slate-950 text-emerald-300 font-mono text-[11px] overflow-x-auto max-h-48"></pre>
                        </div>
                    </details>
                </div>
            </div>

            {{-- PESTAÑA 3: NOTIFICACIONES DIRECTAS EN MODAL + ESCENARIOS + HISTORIAL --}}
            <div id="panelPub_directas" data-pub-panel="directas" role="tabpanel" aria-labelledby="tabBtnPubDirectas" class="hidden bs-tab-panel-wrapper pub-panel space-y-5">
                <div class="ri-card p-5 flex flex-col md:flex-row md:items-center justify-between gap-4">
                    <div class="space-y-1">
                        <div class="flex items-center gap-2 flex-wrap">
                            <span class="text-[10px] font-black uppercase tracking-wider text-teal-700 dark:text-[#ffcd65]">Envío Segmentado por Plantel Confirmado</span>
                            <span class="ri-badge ri-badge-accent text-[10px] font-bold" id="badgePlantelesConfirmadosCount">{{ $totalConfirmados }} planteles confirmados</span>
                        </div>
                        <h3 class="text-base font-black text-slate-900 dark:text-white">Centro de Notificaciones Directas</h3>
                        <p class="text-xs ri-text-soft">Selecciona una o más escuelas confirmadas de la convocatoria vigente y filtra destinatarios individuales (Director por defecto, Docentes o Alumnos) mediante formulario modal.</p>
                    </div>
                    <div class="shrink-0">
                        <button type="button" id="btnAbrirModalNotifDirecta" data-pub-action="abrir-modal-directa" class="ri-btn ri-btn-primary text-xs px-5 py-2.5 font-black inline-flex items-center gap-2 cursor-pointer">
                            <x-ui.heroicon name="paper-airplane" class="w-4 h-4" />
                            <span>Nueva Notificación Directa</span>
                        </button>
                    </div>
                </div>

                {{-- 10 Escenarios Automáticos (clic abre el Modal precargado) --}}
                <div class="ri-card p-5 space-y-3">
                    <div class="flex items-center justify-between gap-2">
                        <h4 class="text-xs font-black uppercase tracking-wider text-slate-700 dark:text-slate-200">Escenarios Preconfigurados (Clic para redactar en Modal)</h4>
                    </div>
                    <div id="pubListaEventosDirectos" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-2.5 text-xs"></div>
                </div>

                @if($puedeAprobar)
                    <div class="ri-card overflow-hidden">
                        <div class="p-4 border-b border-[var(--ri-border-subtle)] flex items-center justify-between">
                            <h3 class="text-sm font-black uppercase tracking-wider text-slate-900 dark:text-white">Historial Reciente de Correos Enviados</h3>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="ri-table text-xs w-full">
                                <thead>
                                    <tr>
                                        <th class="p-3 text-left">Evento</th>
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
                @endif
            </div>

            {{-- MODAL INSTITUCIONAL ACOPLADO DE NOTIFICACIONES DIRECTAS (PLANTELES CONFIRMADOS + FILTRO INDIVIDUAL) --}}
            <div id="modalNotificacionDirecta" class="ri-pub-modal-backdrop hidden" role="dialog" aria-modal="true" aria-labelledby="modalNotifDirectaTitle">
                <div class="ri-modal-shell">
                    <div class="ri-modal-header flex items-center justify-between gap-3 px-5 py-4 border-b border-[var(--ri-border-subtle)]">
                        <div class="flex items-center gap-3 min-w-0">
                            <span class="size-9 rounded-xl bg-teal-50 dark:bg-teal-950/60 text-teal-700 dark:text-teal-300 flex items-center justify-center shrink-0">
                                <x-ui.heroicon name="bell-alert" class="w-5 h-5" />
                            </span>
                            <div class="min-w-0">
                                <h3 id="modalNotifDirectaTitle" class="ri-modal-title text-sm font-black text-slate-900 dark:text-white truncate">Enviar Notificación Directa a Planteles Confirmados</h3>
                                <p class="ri-modal-subtitle text-[11px] ri-text-soft truncate">Solo planteles con participación confirmada · Si no eliges personas, se envía al Director del plantel.</p>
                            </div>
                        </div>
                        <button type="button" class="ri-modal-close inline-flex items-center justify-center w-8 h-8 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800 cursor-pointer" data-pub-action="cerrar-modal-directa" aria-label="Cerrar ventana">
                            <x-ui.heroicon name="x-mark" class="w-4 h-4" />
                        </button>
                    </div>

                    <div class="px-5 pt-3 border-b border-[var(--ri-border-subtle)]">
                        <ul class="bs-nav-tabs" role="tablist">
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="true" id="tabBtnNotifPaso1" data-notif-step="1" class="bs-tab bs-tab-active text-xs cursor-pointer">
                                    1. Escuelas Confirmadas y Destinatarios
                                </button>
                            </li>
                            <li class="bs-tab-item">
                                <button type="button" role="tab" aria-selected="false" id="tabBtnNotifPaso2" data-notif-step="2" class="bs-tab bs-tab-inactive text-xs cursor-pointer">
                                    2. Escenario y Mensaje
                                </button>
                            </li>
                        </ul>
                    </div>

                    <div class="ri-modal-body space-y-4">
                        <div id="pubModalErrorBar" class="pub-status-bar is-error is-hidden" role="alert"></div>

                        {{-- PASO 1: BUSCADOR DE PLANTELES CONFIRMADOS + FILTRO INDIVIDUAL --}}
                        <div id="panelNotifPaso1" class="space-y-4 text-xs">
                            {{-- Replicación del selector de escuelas del Módulo de Planteles --}}
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/70 dark:bg-slate-900/40 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <x-ui.heroicon name="building-library" class="w-4 h-4 text-teal-700" />
                                        <span>Seleccionar Escuela(s) con Participación Confirmada</span>
                                    </span>
                                    <span class="text-[11px] font-bold text-teal-700 dark:text-teal-300">Solo planteles confirmados en convocatoria vigente</span>
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                    <div class="md:col-span-6 ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="magnifying-glass" class="w-4 h-4" /></span>
                                        <input type="text" id="pubModalBuscarPlantel" class="ri-input ri-input-with-icon w-full text-xs uppercase" placeholder="Buscar plantel por nombre, CCT o municipio...">
                                    </div>
                                    <div class="md:col-span-4">
                                        <select id="pubModalFiltroSubsistema" class="ri-select w-full text-xs">
                                            <option value="">Todos los subsistemas</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-2 flex items-center justify-end gap-1.5">
                                        <button type="button" data-pub-action="modal-seleccionar-todos-planteles" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Todos</button>
                                        <button type="button" data-pub-action="modal-limpiar-planteles" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Limpiar</button>
                                    </div>
                                </div>

                                <div id="pubModalListaPlanteles" class="max-h-48 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800"></div>

                                <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                                    <span id="pubModalPlantelesCounter" class="text-[11px] font-bold text-slate-600 dark:text-slate-300">0 planteles confirmados seleccionados</span>
                                    <div id="pubModalPlantelesChips" class="flex flex-wrap gap-1.5"></div>
                                </div>
                            </div>

                            {{-- Filtro Individual Progresivo (Director / Docente / Alumno) --}}
                            <div class="p-4 rounded-xl border border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-900/30 space-y-3">
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <span class="font-black text-slate-900 dark:text-white flex items-center gap-1.5">
                                        <x-ui.heroicon name="users" class="w-4 h-4 text-teal-700" />
                                        <span>Filtrar Destinatarios Individuales (Opcional)</span>
                                    </span>
                                    <span id="pubModalPersonasCounter" class="ri-badge ri-badge-muted text-[10px]">Director por defecto</span>
                                </div>

                                <div class="p-2.5 rounded-lg border border-teal-200 bg-teal-50/70 dark:bg-teal-950/30 dark:border-teal-800 text-[11px] font-semibold text-teal-900 dark:text-teal-200">
                                    Si seleccionas planteles y no marcas docentes ni alumnos específicos, la notificación se enviará por defecto al <strong>Director</strong> de cada plantel elegido.
                                </div>

                                <div class="grid grid-cols-1 md:grid-cols-12 gap-2.5 items-center">
                                    <div class="md:col-span-4">
                                        <select id="pubModalFiltroRol" class="ri-select w-full text-xs font-bold">
                                            <option value="DIRECTOR">Director (Por defecto)</option>
                                            <option value="DOCENTE">Docentes / Evaluadores</option>
                                            <option value="ALUMNO">Alumnos Inscritos</option>
                                            <option value="TODOS">Todos los perfiles del plantel</option>
                                        </select>
                                    </div>
                                    <div class="md:col-span-6 ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="magnifying-glass" class="w-4 h-4" /></span>
                                        <input type="text" id="pubModalBuscarPersona" class="ri-input ri-input-with-icon w-full text-xs" placeholder="Filtrar persona por nombre, correo o CURP...">
                                    </div>
                                    <div class="md:col-span-2 flex items-center justify-end gap-1.5">
                                        <button type="button" data-pub-action="modal-limpiar-personas" class="ri-btn ri-btn-outline text-[11px] px-2.5 py-1.5 font-bold cursor-pointer">Por defecto</button>
                                    </div>
                                </div>

                                <div id="pubModalListaPersonas" class="max-h-44 overflow-y-auto rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/40 dark:bg-slate-900 divide-y divide-slate-100 dark:divide-slate-800"></div>
                            </div>
                        </div>

                        {{-- PASO 2: ESCENARIO Y MENSAJE --}}
                        <div id="panelNotifPaso2" class="hidden space-y-3 text-xs">
                            <div class="p-3 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50 dark:bg-slate-900/50 space-y-1.5">
                                <span class="text-[11px] font-black uppercase tracking-wider text-slate-600 dark:text-slate-300">Resumen de Destinatarios</span>
                                <div id="pubModalResumenDestinatarios" class="text-xs font-semibold text-slate-800 dark:text-slate-100"></div>
                            </div>

                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                <div class="md:col-span-2">
                                    <label for="pubDirectaEvento" class="ri-label font-bold block mb-1">Tipo de Notificación *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="bell-alert" class="w-4 h-4" /></span>
                                        <select id="pubDirectaEvento" class="ri-select ri-input-with-icon w-full text-xs font-bold"></select>
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="pubDirectaAsunto" class="ri-label font-bold block mb-1">Asunto *</label>
                                    <div class="ri-input-icon-wrap">
                                        <span class="ri-input-icon-slot" aria-hidden="true"><x-ui.heroicon name="document-text" class="w-4 h-4" /></span>
                                        <input type="text" id="pubDirectaAsunto" maxlength="220" class="ri-input ri-input-with-icon w-full text-xs font-bold">
                                    </div>
                                </div>
                                <div class="md:col-span-2">
                                    <label for="pubDirectaCuerpo" class="ri-label font-bold block mb-1">Mensaje *</label>
                                    <textarea id="pubDirectaCuerpo" rows="5" class="ri-textarea w-full text-xs"></textarea>
                                </div>
                                <div>
                                    <label for="pubDirectaCorreo" class="ri-label font-bold block mb-1">Correo puntual adicional (Opcional)</label>
                                    <input type="email" id="pubDirectaCorreo" class="ri-input w-full text-xs font-mono" placeholder="Opcional si ya elegiste planteles confirmados">
                                </div>
                                <div>
                                    <label for="pubDirectaCurp" class="ri-label font-bold block mb-1">CURP puntual (Opcional)</label>
                                    <input type="text" id="pubDirectaCurp" maxlength="18" class="ri-input w-full text-xs font-mono uppercase" placeholder="Opcional">
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="ri-modal-footer flex items-center justify-between gap-2 px-5 py-3.5 border-t border-[var(--ri-border-subtle)] bg-slate-50/80 dark:bg-slate-900/60">
                        <button type="button" class="ri-btn ri-btn-outline text-xs px-4 py-2 font-bold cursor-pointer" data-pub-action="cerrar-modal-directa">
                            Cancelar
                        </button>
                        <div class="flex items-center gap-2">
                            <button type="button" id="btnNotifPasoAnt" class="ri-btn ri-btn-secondary text-xs px-4 py-2 font-bold hidden cursor-pointer" data-notif-step="1">
                                Anterior
                            </button>
                            <button type="button" id="btnNotifPasoSig" class="ri-btn ri-btn-secondary text-xs px-4 py-2 font-bold cursor-pointer" data-notif-step="2">
                                Siguiente
                            </button>
                            <button type="button" id="btnEnviarNotifDirecta" class="ri-btn ri-btn-primary text-xs px-5 py-2 font-black inline-flex items-center gap-1.5 cursor-pointer" data-pub-action="enviar-notificacion-directa">
                                <x-ui.heroicon name="paper-airplane" class="w-4 h-4" />
                                <span>Enviar Notificación</span>
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        @endif
    </div>

    <script type="application/json" id="pubV34Bootstrap">@json($bootstrap)</script>
</div>
