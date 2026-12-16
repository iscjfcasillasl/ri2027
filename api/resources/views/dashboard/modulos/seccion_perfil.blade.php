{{--
    Módulo: Mi Perfil Institucional - Reto Iguana ITNN (PLA-071 / PLA-141)
    Organizado mediante Wizard Nav Tabs con Heroicons acoplados al cuerpo del panel.
--}}
@php
    $user = $user ?? (auth('web')->user() ?? auth('api')->user());
    $curp = $user?->curp ?? '';
    $name = $user?->name ?? 'Usuario Institucional';
    $email = $user?->email ?? '';
    $roleLabel = $user?->rol_etiqueta ?? 'Perfil Institucional';
    $genero = $user?->persona?->codigo_genero ?? $user?->gender ?? null;
    $plantel = $user?->clave_plantel_asignada ?? 'Sede ITNN';
    $fotoPersonal = $user?->foto_personal_url ?? null;
    $avatarGoogle = $user?->avatar_url ?? null;
    $tipoAvatar = $user?->tipo_avatar_efectivo ?? 'iniciales';
    $avatarStyleActual = $user?->avatar_style ?? 'auto';
    $esAlumno = in_array(strtoupper((string) ($user?->codigo_rol ?? '')), ['ALUM', 'ALUMNO', 'STUDENT'], true);
    $personaRow = $user?->persona;
    $telefonoPersona = $personaRow?->telefono ?? '';
    $correoPersona = $personaRow?->correo_electronico ?? $email;
    $nombrePersona = $personaRow?->nombre ?? '';
    $primerApellidoPersona = $personaRow?->primer_apellido ?? '';
    $segundoApellidoPersona = $personaRow?->segundo_apellido ?? '';
    $callePersona = $personaRow?->calle ?? '';
    $numExtPersona = $personaRow?->numero_exterior ?? '';
    $numIntPersona = $personaRow?->numero_interior ?? '';
    $cpPersona = $personaRow?->codigo_postal ?? '';
    $idAsentPersona = $personaRow?->id_asentamiento ?? '';
    $resumenDomicilioPerfil = '';
    if (!empty($idAsentPersona)) {
        $asentPerfilRow = \Illuminate\Support\Facades\DB::table('vista_consulta_codigo_postal')
            ->where('id_asentamiento', (string) $idAsentPersona)
            ->first();
        if ($asentPerfilRow) {
            $resumenDomicilioPerfil = mb_strtoupper(
                trim((string) $asentPerfilRow->asentamiento) . ' (' . trim((string) $asentPerfilRow->tipo_asentamiento) . ') · ' .
                trim((string) ($asentPerfilRow->ciudad ?: $asentPerfilRow->municipio)) . ' · ' .
                trim((string) $asentPerfilRow->municipio) . ' · ' .
                trim((string) $asentPerfilRow->estado) . ' · CP ' .
                trim((string) $asentPerfilRow->codigo_postal),
                'UTF-8'
            );
        }
    }
    $alumnoDatos = null;
    $plantelDetalle = null;
    if ($esAlumno && !empty($curp)) {
        $alumnoDatos = \Illuminate\Support\Facades\DB::table('vw_alumnos_perfil')->where('curp', $curp)->first();
        $cvePlantel = $alumnoDatos?->clave_plantel_actual ?? $user?->clave_plantel_asignada;
        if (!empty($cvePlantel)) {
            $plantelDetalle = \Illuminate\Support\Facades\DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $cvePlantel)->first();
        }
    }

    $rbacPerfilSrv = app(\App\Services\Rbac\RbacAutorizacionService::class);
    $privilegiosAgrupados = $rbacPerfilSrv->obtenerPrivilegiosLegiblesAgrupados($user);
    $puedePublicarPerfil = $rbacPerfilSrv->tienePermiso($user, 'publications.create') || $rbacPerfilSrv->tienePermiso($user, 'publications.approve');
    $puedePlantillasPerfil = $rbacPerfilSrv->tienePermiso($user, 'reconocimientos.disenar');
    $totalPrivilegiosActivos = array_sum(array_map('count', $privilegiosAgrupados));
    $puestoPerfilRow = !empty($curp)
        ? \Illuminate\Support\Facades\DB::table('vw_perfil_puesto_institucional')->where('curp', $curp)->first()
        : null;
    $completitudPerfilPct = (int) ($puestoPerfilRow?->porcentaje_completitud_perfil ?? 0);
    $plantelNombrePerfil = trim((string) ($puestoPerfilRow?->nombre_plantel ?? $plantel));
    $totalCargosComitePerfil = (int) ($puestoPerfilRow?->total_cargos_comite ?? 0);
    $totalEjesAsignadosPerfil = (int) ($puestoPerfilRow?->total_ejes_asignados ?? 0);

    $tabsPerfil = [
        ['id' => 'identidad',    'titulo' => 'Identidad y Cuenta',      'icono' => 'user'],
        ['id' => 'avatar',       'titulo' => 'Fotografía y Avatar',     'icono' => 'sparkles'],
    ];
    if ($esAlumno) {
        $tabsPerfil[] = ['id' => 'escolar', 'titulo' => 'Datos Escolares', 'icono' => 'academic-cap'];
    }
    $tabsPerfil[] = ['id' => 'privilegios',  'titulo' => 'Privilegios y Facultades', 'icono' => 'shield-check'];
    $tabsPerfil[] = ['id' => 'preferencias', 'titulo' => 'Apariencia y Seguridad',   'icono' => 'adjustments-horizontal'];
@endphp

<div class="space-y-4" id="seccionPerfilUsuario">
    <!-- Encabezado Minimalista -->
    <div class="flex flex-wrap items-center justify-between gap-3">
        <div>
            <h1 class="text-lg sm:text-xl font-black tracking-tight" style="color: var(--ri-text);">Mi Perfil de Usuario</h1>
            <p class="text-xs ri-text-soft">Identidad institucional, avatar y preferencias personales</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-accent text-[11px]">
                <i class="fas fa-shield-alt text-[10px]" aria-hidden="true"></i>
                <span>{{ $roleLabel }}</span>
            </span>
            <span class="ri-badge {{ $completitudPerfilPct >= 100 ? 'ri-badge-success' : 'ri-badge-warning' }} text-[11px] font-bold">
                <span>Perfil {{ $completitudPerfilPct }}% completo</span>
            </span>
            <span class="ri-badge ri-badge-outline text-[11px]">
                <i class="fas fa-lock text-[10px] text-emerald-500" aria-hidden="true"></i>
                <span>Sesión Protegida</span>
            </span>
        </div>
    </div>

    <!-- WIZARD NAV TABS v2.1 (ESTILO CARPETA EJECUTIVO + HEROICONS · PLA-145) -->
    <div id="perfilWizardContenedor" class="w-full">
        <!-- Barra de Pestañas Acopladas -->
        <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de Mi Perfil">
            @foreach($tabsPerfil as $idxTab => $tabItem)
                @php $esInicial = ($idxTab === 0); @endphp
                <li class="bs-tab-item -mb-px">
                    <button
                        type="button"
                        role="tab"
                        id="tabPerfilBtn_{{ $tabItem['id'] }}"
                        aria-selected="{{ $esInicial ? 'true' : 'false' }}"
                        aria-controls="panelPerfilTab_{{ $tabItem['id'] }}"
                        data-perfil-tab="{{ $tabItem['id'] }}"
                        class="perfil-wiz-tab bs-tab {{ $esInicial ? 'bs-tab-active is-active' : 'bs-tab-inactive' }}"
                    >
                        <span class="size-4 shrink-0 inline-flex items-center justify-center">
                            @include('partials.heroicons.' . $tabItem['icono'], ['solid' => false])
                        </span>
                        <span>{{ $idxTab + 1 }}. {{ $tabItem['titulo'] }}</span>
                    </button>
                </li>
            @endforeach
        </ul>

        <!-- Cuerpo Acoplado Directamente a las Pestañas -->
        <div class="bs-tab-panel-wrapper relative z-0">

            <!-- =================================================================
                 TAB 1: IDENTIDAD Y DATOS DE CUENTA
                 ================================================================= -->
            <div id="panelPerfilTab_identidad" data-perfil-panel="identidad" role="tabpanel" aria-labelledby="tabPerfilBtn_identidad" class="space-y-6">
                <!-- Resumen de Acreditación Oficial (Solo Lectura) -->
                <div class="p-4 sm:p-5 rounded-2xl border" style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                    <div class="flex items-center justify-between gap-2 pb-3 mb-4 border-b" style="border-color: var(--ri-border-subtle);">
                        <h3 class="text-xs font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--ri-text);">
                            <span class="size-4 text-teal-600">@include('partials.heroicons.shield-check', ['solid' => false])</span>
                            <span>Datos de Acreditación Oficial</span>
                        </h3>
                        <span class="ri-badge ri-badge-muted text-[10px]">CURP y Plantel protegidos</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                        <div>
                            <span class="ri-help block font-bold text-[10px] uppercase tracking-wider mb-0.5">Nombre Completo</span>
                            <p class="font-bold text-sm" style="color: var(--ri-text);">{{ $name }}</p>
                        </div>
                        <div>
                            <span class="ri-help block font-bold text-[10px] uppercase tracking-wider mb-0.5">CURP (Identidad Central)</span>
                            <p class="font-mono font-bold text-xs tracking-wider" style="color: var(--ri-text);">{{ $curp }}</p>
                        </div>
                        <div>
                            <span class="ri-help block font-bold text-[10px] uppercase tracking-wider mb-0.5">Género Registrado</span>
                            <p class="font-bold flex items-center gap-1.5" style="color: var(--ri-text);">
                                @if(in_array(strtoupper(trim((string)$genero)), ['M', 'H', 'MASCULINO', 'HOMBRE']))
                                    <i class="fas fa-mars text-teal-600"></i> Masculino
                                @elseif(in_array(strtoupper(trim((string)$genero)), ['F', 'MUJER', 'FEMENINO']))
                                    <i class="fas fa-venus text-amber-500"></i> Femenino
                                @else
                                    <i class="fas fa-genderless ri-text-soft"></i> No especificado
                                @endif
                            </p>
                        </div>
                        <div>
                            <span class="ri-help block font-bold text-[10px] uppercase tracking-wider mb-0.5">Plantel de Adscripción</span>
                            <p class="font-bold text-xs" style="color: var(--ri-text);">{{ $plantelNombrePerfil }} ({{ $plantel }})</p>
                            @if($totalCargosComitePerfil > 0 || $totalEjesAsignadosPerfil > 0)
                                <p class="text-[10.5px] font-semibold text-teal-700 dark:text-teal-300 mt-0.5">
                                    Comités: {{ $totalCargosComitePerfil }} · Ejes asignados: {{ $totalEjesAsignadosPerfil }}
                                </p>
                            @endif
                        </div>
                    </div>
                </div>

                <!-- Formulario de Datos Permitidos (Grid Proporcional + Heroicons + Guard SPEC-003) -->
                <form id="formPerfilGeneralUsuario" class="space-y-4" data-ri-guard-submit="1" data-ri-dirty-guard="1">
                    <h3 class="text-xs font-black uppercase tracking-wider" style="color: var(--ri-text);">
                        Editar Datos de Perfil, Contacto y Domicilio
                    </h3>

                    @if(!$esAlumno)
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                            <x-ui.input
                                id="perfil_nombre"
                                name="nombre"
                                label="Nombre(s)"
                                icon="user"
                                :value="$nombrePersona"
                                :required="true"
                                maxlength="100"
                                span="md"
                                class="uppercase"
                            />
                            <x-ui.input
                                id="perfil_primer_apellido"
                                name="primer_apellido"
                                label="Primer Apellido"
                                icon="user"
                                :value="$primerApellidoPersona"
                                :required="true"
                                maxlength="100"
                                span="md"
                                class="uppercase"
                            />
                            <x-ui.input
                                id="perfil_segundo_apellido"
                                name="segundo_apellido"
                                label="Segundo Apellido"
                                icon="user"
                                :value="$segundoApellidoPersona"
                                maxlength="100"
                                span="md"
                                class="uppercase"
                            />
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                            <x-ui.select
                                id="perfil_genero"
                                name="codigo_genero"
                                label="Género"
                                icon="identification"
                                span="sm"
                                class="text-xs"
                            >
                                <option value="">-- Seleccionar --</option>
                                <option value="M" {{ in_array(strtoupper(trim((string) $genero)), ['M', 'H', 'MASCULINO', 'HOMBRE'], true) ? 'selected' : '' }}>Masculino</option>
                                <option value="F" {{ in_array(strtoupper(trim((string) $genero)), ['F', 'FEMENINO', 'MUJER'], true) ? 'selected' : '' }}>Femenino</option>
                            </x-ui.select>
                            <x-ui.input
                                id="perfil_fecha_nacimiento"
                                name="fecha_nacimiento"
                                type="date"
                                label="Fecha de Nacimiento"
                                icon="calendar"
                                :value="$personaRow?->fecha_nacimiento ? substr((string) $personaRow->fecha_nacimiento, 0, 10) : ''"
                                span="sm"
                                class="text-xs font-mono"
                            />
                        </div>
                    @endif

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-4">
                        <x-ui.input
                            id="perfil_correo_contacto"
                            name="correo_electronico"
                            type="email"
                            label="Correo Electrónico de Contacto"
                            icon="envelope"
                            :value="$correoPersona"
                            :required="true"
                            maxlength="150"
                            span="lg"
                            help="Correo donde recibirás notificaciones y documentos del certamen."
                        />
                        <x-ui.input
                            id="perfil_telefono_contacto"
                            name="telefono"
                            type="tel"
                            label="Teléfono Móvil (10 Dígitos)"
                            icon="device-phone-mobile"
                            :value="$telefonoPersona"
                            maxlength="10"
                            placeholder="Ej. 3191234501"
                            span="md"
                            class="font-mono"
                            help="Número directo a 10 dígitos para avisos oficiales."
                        />
                    </div>

                    <!-- Domicilio Particular con Componente Oficial SEPOMEX Unificado (PLA-148 / PLA-149) -->
                    <div class="pt-4 border-t space-y-3" style="border-color: var(--ri-border-subtle);">
                        <x-buscador-domicilio-sepomex
                            prefix="perfil"
                            cp-id="perfil_cp"
                            asentamiento-id="perfil_asentamiento"
                            :cp-value="$cpPersona"
                            :asentamiento-value="$idAsentPersona"
                            :resumen="$resumenDomicilioPerfil"
                            titulo="Domicilio Particular" />

                        <div class="grid grid-cols-1 sm:grid-cols-12 gap-3 pt-1">
                            <x-ui.input
                                id="perfil_calle"
                                name="calle"
                                label="Calle"
                                icon="map-pin"
                                :value="$callePersona"
                                maxlength="150"
                                placeholder="Ej. Av. Hidalgo"
                                span="lg"
                                class="uppercase text-xs"
                            />
                            <x-ui.input
                                id="perfil_num_ext"
                                name="numero_exterior"
                                label="Número"
                                icon="home"
                                :value="$numExtPersona"
                                maxlength="20"
                                placeholder="Ej. 120 o S/N"
                                span="sm"
                                class="font-mono text-xs"
                            />
                            <x-ui.input
                                id="perfil_num_int"
                                name="numero_interior"
                                label="Número interior (opcional)"
                                icon="hashtag"
                                :value="$numIntPersona"
                                maxlength="20"
                                placeholder="Opcional"
                                span="sm"
                                class="font-mono text-xs"
                            />
                        </div>
                    </div>

                    <div id="mensajeFeedbackPerfilGeneral" class="hidden p-3 rounded-xl text-xs font-bold"></div>

                    <div class="pt-3 flex flex-wrap items-center justify-between gap-3 border-t" style="border-color: var(--ri-border-subtle);">
                        <button type="submit" id="btnGuardarPerfilGeneral" data-ri-loading-text="Guardando..." class="ri-btn ri-btn-primary px-5 py-2.5 rounded-xl font-black text-xs inline-flex items-center gap-2 cursor-pointer shadow-sm">
                            <x-ui.heroicon name="check" class="w-4 h-4" />
                            <span>Guardar Datos de Perfil</span>
                        </button>
                        <button type="button" data-perfil-next="avatar" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                            Siguiente: Fotografía y Avatar →
                        </button>
                    </div>
                </form>
            </div>

            <!-- =================================================================
                 TAB 2: FOTOGRAFÍA Y AVATAR
                 ================================================================= -->
            <div id="panelPerfilTab_avatar" data-perfil-panel="avatar" role="tabpanel" aria-labelledby="tabPerfilBtn_avatar" class="hidden space-y-5">
                <!-- Selector de Modo de Avatar -->
                <div class="p-4 rounded-2xl border" id="selectorModoAvatar" style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                    <div class="flex flex-wrap items-center justify-between gap-2 mb-3">
                        <div>
                            <h4 class="font-extrabold text-xs sm:text-sm" style="color: var(--ri-text);">
                                Elige cómo mostrar tu imagen en el portal
                            </h4>
                            <p class="text-[11px] ri-text-soft">Alterna libremente entre tu fotografía personal, avatar de Google, Tekí o tus iniciales.</p>
                        </div>
                        <span class="ri-badge ri-badge-muted text-[10px]" id="badgeEstadoGuardarAvatar">Sincronizado</span>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-{{ !empty($avatarGoogle) ? '5' : '4' }} gap-2.5 text-xs">
                        @php
                            $modosAvatarUi = [
                                ['codigo' => 'imagen', 'titulo' => 'Mi Fotografía / Auto', 'desc' => $fotoPersonal ? 'Muestra la fotografía que subiste.' : 'Muestra tu foto o respaldo automático.', 'icono' => 'fa-camera', 'color' => 'var(--ri-accent)'],
                            ];
                            if (!empty($avatarGoogle)) {
                                $modosAvatarUi[] = [
                                    'codigo' => 'google',
                                    'titulo' => 'Avatar Google',
                                    'desc' => 'Usa la imagen oficial de tu cuenta Google.',
                                    'icono' => 'fab fa-google',
                                    'color' => '#2563eb',
                                ];
                            }
                            $modosAvatarUi = array_merge($modosAvatarUi, [
                                ['codigo' => 'teki', 'titulo' => 'Avatar Oficial Tekí', 'desc' => 'Usa la ilustración oficial de Tekí.', 'icono' => 'fa-dragon', 'color' => '#0f766e'],
                                ['codigo' => 'genero', 'titulo' => 'Ilustración de Perfil', 'desc' => 'Dibuja el ícono institucional según perfil.', 'icono' => 'fa-user-astronaut', 'color' => 'var(--ri-amber)'],
                                ['codigo' => 'iniciales', 'titulo' => 'Mis Siglas (Iniciales)', 'desc' => 'Monograma limpio con tus iniciales: ' . \App\Models\User::getUserInitials($name), 'icono' => 'fa-font', 'color' => 'var(--ri-primary)'],
                            ]);
                        @endphp
                        @foreach($modosAvatarUi as $modoAv)
                            @php
                                $esActivoModo = ($avatarStyleActual === $modoAv['codigo']) || ($avatarStyleActual === 'auto' && $modoAv['codigo'] === 'imagen');
                                $claseIconoAv = str_starts_with($modoAv['icono'], 'fab ') ? $modoAv['icono'] : ('fas ' . $modoAv['icono']);
                            @endphp
                            <button type="button"
                                    data-avatar-style="{{ $modoAv['codigo'] }}"
                                    class="btn-modo-avatar text-left p-3 rounded-xl border transition-all cursor-pointer {{ $esActivoModo ? 'ring-2 ring-[var(--ri-accent)] border-[var(--ri-accent)] shadow-xs' : 'border-slate-200 dark:border-slate-700 hover:border-teal-400' }}"
                                    style="background-color: var(--ri-surface);">
                                <span class="font-bold flex items-center gap-1.5 text-xs" style="color: {{ $modoAv['color'] }};">
                                    <i class="{{ $claseIconoAv }}"></i>
                                    <span>{{ $modoAv['titulo'] }}</span>
                                </span>
                                <span class="block text-[10.5px] ri-text-soft mt-1 leading-snug">{{ $modoAv['desc'] }}</span>
                            </button>
                        @endforeach
                    </div>
                </div>

                <!-- Vista Previa + Carga de Fotografía -->
                <div class="flex flex-col lg:flex-row items-center lg:items-start gap-6 pt-1">
                    <div class="flex flex-col items-center text-center shrink-0 w-full lg:w-64">
                        <div class="relative group inline-flex transition-transform duration-300 hover:scale-105" id="perfilAvatarDisplayContainer">
                            @include('partials.user-avatar', [
                                'user' => $user,
                                'name' => $name,
                                'gender' => $genero,
                                'size' => '3xl',
                                'sinMarco' => true,
                                'id' => 'perfilAvatarPrincipal'
                            ])
                        </div>

                        <div class="mt-3" id="badgeOrigenAvatar">
                            @if($tipoAvatar === 'personal')
                                <span class="ri-badge ri-badge-accent py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-check-circle text-emerald-400"></i>
                                    <span>Fotografía Personal</span>
                                </span>
                            @elseif($tipoAvatar === 'google')
                                <span class="ri-badge ri-badge-outline py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5" style="border-color: var(--ri-primary); color: var(--ri-primary);">
                                    <i class="fab fa-google"></i>
                                    <span>Cuenta Google</span>
                                </span>
                            @elseif($tipoAvatar === 'teki')
                                <span class="ri-badge ri-badge-accent py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-dragon text-amber-300"></i>
                                    <span>Avatar Oficial Tekí</span>
                                </span>
                            @else
                                <span class="ri-badge ri-badge-muted py-1 px-3 text-xs font-bold inline-flex items-center gap-1.5">
                                    <i class="fas fa-font"></i>
                                    <span>Monograma de Iniciales</span>
                                </span>
                            @endif
                        </div>

                        <div class="mt-3 w-full {{ $fotoPersonal ? 'block' : 'hidden' }}" id="contenedorBotonEliminarFoto">
                            <button
                                type="button"
                                id="btnEliminarFotoPersonal"
                                onclick="window.RetoIguana.PerfilUsuario.eliminarFotoPersonal()"
                                class="w-full py-2 px-3 rounded-xl text-xs font-bold transition flex items-center justify-center gap-2 text-rose-600 hover:text-white hover:bg-rose-600 border border-rose-300 dark:border-rose-900/50 cursor-pointer"
                            >
                                <i class="fas fa-trash-alt text-xs"></i>
                                <span>Quitar fotografía personal</span>
                            </button>
                        </div>
                    </div>

                    <div class="flex-1 w-full space-y-4">
                        <div>
                            <h3 class="text-sm font-extrabold" style="color: var(--ri-text);">Subir Nueva Fotografía Personal</h3>
                            <p class="ri-help text-xs mt-0.5">Al subir tu fotografía se establecerá como tu imagen predeterminada en toda la plataforma.</p>
                        </div>

                        <div
                            id="dropzoneAvatar"
                            class="relative border-2 border-dashed rounded-2xl p-6 text-center cursor-pointer transition-all duration-200 group"
                            style="border-color: var(--ri-border-subtle); background-color: var(--ri-surface-muted);"
                            onclick="document.getElementById('inputFotoPersonal').click()"
                        >
                            <input
                                type="file"
                                id="inputFotoPersonal"
                                name="foto"
                                accept="image/jpeg,image/png,image/jpg,image/webp"
                                class="hidden"
                                onchange="window.RetoIguana.PerfilUsuario.manejarSeleccionArchivo(this)"
                            />

                            <div id="dropzonePrompt" class="space-y-2 py-2">
                                <div class="w-11 h-11 rounded-2xl mx-auto flex items-center justify-center transition-transform group-hover:scale-110"
                                     style="background-color: var(--ri-surface); color: var(--ri-accent);">
                                    <i class="fas fa-cloud-upload-alt text-lg"></i>
                                </div>
                                <div>
                                    <p class="text-xs font-bold" style="color: var(--ri-text);">
                                        <span style="color: var(--ri-accent);">Haz clic para seleccionar</span> o arrastra tu imagen aquí
                                    </p>
                                    <p class="text-[11px] ri-text-soft mt-0.5">JPG, PNG, WEBP (Máximo 2 MB)</p>
                                </div>
                            </div>

                            <div id="dropzonePreview" class="hidden flex-col items-center gap-3 py-2">
                                <div class="relative inline-flex">
                                    <img id="imgPrevisualizacionLocal" src="" alt="Previsualización"
                                         class="w-20 h-20 rounded-full object-cover border-2 shadow-md" style="border-color: var(--ri-accent);" />
                                    <span class="absolute bottom-0 right-0 w-6 h-6 rounded-full bg-emerald-500 text-white flex items-center justify-center text-xs shadow-xs">
                                        <i class="fas fa-check"></i>
                                    </span>
                                </div>
                                <div>
                                    <p class="text-xs font-bold" id="nombreArchivoPrevia" style="color: var(--ri-text);">archivo.jpg</p>
                                    <p class="text-[10.5px] text-emerald-600 dark:text-emerald-400 font-semibold" id="tamanoArchivoPrevia">150 KB</p>
                                </div>
                            </div>
                        </div>

                        <div id="botoneraConfirmarCarga" class="hidden flex items-center gap-3 pt-1">
                            <button type="button" id="btnSubirFotoConfirmar" onclick="window.RetoIguana.PerfilUsuario.subirFotoConfirmada()"
                                    class="ri-btn ri-btn-primary px-5 py-2.5 rounded-xl font-bold text-xs flex items-center gap-2 cursor-pointer">
                                <i class="fas fa-save text-xs"></i>
                                <span>Guardar como Avatar Predeterminado</span>
                            </button>
                            <button type="button" onclick="window.RetoIguana.PerfilUsuario.cancelarSeleccion()"
                                    class="ri-btn ri-btn-outline px-4 py-2.5 rounded-xl font-bold text-xs cursor-pointer">
                                Cancelar
                            </button>
                            <span id="subiendoSpinner" class="hidden items-center gap-2 text-xs font-bold" style="color: var(--ri-accent);">
                                <i class="fas fa-circle-notch fa-spin"></i> Subiendo imagen...
                            </span>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between gap-3 border-t" style="border-color: var(--ri-border-subtle);">
                    <button type="button" data-perfil-next="identidad" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                        ← Anterior: Identidad
                    </button>
                    <button type="button" data-perfil-next="{{ $esAlumno ? 'escolar' : 'preferencias' }}" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                        Siguiente: {{ $esAlumno ? 'Datos Escolares' : 'Apariencia y Seguridad' }} →
                    </button>
                </div>
            </div>

            <!-- =================================================================
                 TAB 3 (SOLO ALUMNOS): DATOS ESCOLARES
                 ================================================================= -->
            @if($esAlumno)
            <div id="panelPerfilTab_escolar" data-perfil-panel="escolar" role="tabpanel" aria-labelledby="tabPerfilBtn_escolar" class="hidden space-y-5">
                <form id="formDatosEscolaresAlumno" onsubmit="guardarDatosEscolaresAlumno(event)" class="space-y-5">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <div>
                            <label for="input_numero_control" class="ri-label text-xs font-bold mb-1.5 block">
                                Número de Control / Matrícula Escolar
                            </label>
                            <input type="text" id="input_numero_control" name="numero_control_ems"
                                   value="{{ $alumnoDatos?->numero_control_ems ?? '' }}" readonly maxlength="50"
                                   class="ri-input w-full uppercase font-mono font-bold bg-slate-100 text-slate-600 cursor-not-allowed">
                            <p class="ri-help mt-1 text-[11px]">Administrada por la coordinación de tu bachillerato o preparatoria.</p>
                        </div>

                        <div>
                            <label for="select_semestre" class="ri-label text-xs font-bold mb-1.5 block">
                                Semestre en que te encuentras inscrito *
                            </label>
                            <select id="select_semestre" name="semestre" required class="ri-select w-full font-bold">
                                <option value="">-- Selecciona tu semestre actual --</option>
                                @for($sem = 1; $sem <= 6; $sem++)
                                    <option value="{{ $sem }}" {{ ($alumnoDatos?->semestre ?? 4) == $sem ? 'selected' : '' }}>{{ $sem }}° Semestre de Bachillerato</option>
                                @endfor
                            </select>
                        </div>

                        <div>
                            <label for="input_telefono_alumno" class="ri-label text-xs font-bold mb-1.5 block">
                                Teléfono Móvil de Contacto (10 Dígitos)
                            </label>
                            <input type="tel" id="input_telefono_alumno" name="telefono" value="{{ $telefonoPersona }}"
                                   maxlength="10" placeholder="Ej. 3191234501" class="ri-input w-full font-mono">
                        </div>

                        <div>
                            <span class="ri-label text-xs font-bold mb-1.5 block">Bachillerato / Preparatoria de Procedencia</span>
                            <div class="p-3 rounded-xl border" style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                                <p class="font-bold text-xs uppercase" style="color: var(--ri-text);">{{ $plantelDetalle?->nombre_plantel ?? $plantelDetalle?->nombre ?? $plantel }}</p>
                                <p class="text-[11px] ri-text-soft mt-0.5">CCT: <span class="font-mono font-bold">{{ $plantelDetalle?->clave_plantel ?? ($cvePlantel ?? 'Sin CCT') }}</span> · {{ $plantelDetalle?->municipio ?? 'Nayarit' }}</p>
                            </div>
                        </div>
                    </div>

                    <div id="mensajeFeedbackEscolar" class="hidden p-3 rounded-xl text-xs font-bold"></div>

                    <div class="pt-3 flex flex-wrap items-center justify-between gap-3 border-t" style="border-color: var(--ri-border-subtle);">
                        <div class="flex items-center gap-2">
                            <button type="button" data-perfil-next="avatar" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                                ← Anterior
                            </button>
                            <button type="submit" id="btnGuardarDatosEscolares" class="ri-btn ri-btn-primary px-5 py-2.5 rounded-xl font-black text-xs inline-flex items-center gap-2 cursor-pointer shadow-sm">
                                <i class="fas fa-save"></i>
                                <span>Guardar Cambios de Escolaridad</span>
                            </button>
                        </div>
                        <button type="button" data-perfil-next="preferencias" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                            Siguiente: Apariencia y Seguridad →
                        </button>
                    </div>
                </form>
            </div>
            @endif

            <!-- =================================================================
                 TAB: PRIVILEGIOS Y FACULTADES INSTITUCIONALES (PLA-158)
                 ================================================================= -->
            <div id="panelPerfilTab_privilegios" data-perfil-panel="privilegios" role="tabpanel" aria-labelledby="tabPerfilBtn_privilegios" class="hidden space-y-5">
                <div class="p-4 sm:p-5 rounded-2xl border flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3"
                     style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                    <div class="space-y-1">
                        <h3 class="text-xs font-black uppercase tracking-wider flex items-center gap-2" style="color: var(--ri-text);">
                            <span class="size-4 text-teal-600">@include('partials.heroicons.shield-check', ['solid' => false])</span>
                            <span>Facultades y Privilegios Activos de {{ $roleLabel }}</span>
                        </h3>
                        <p class="text-xs ri-text-soft">
                            Capacidades habilitadas para tu cuenta institucional dentro de la plataforma Reto Iguana ITNN ({{ $totalPrivilegiosActivos }} facultades activas).
                        </p>
                    </div>
                    <div class="flex items-center gap-2 flex-wrap shrink-0">
                        @if($puedePublicarPerfil)
                            <a href="#publicaciones" data-nav-modulo="publicaciones"
                               class="ri-btn ri-btn-primary text-xs px-3.5 py-2 rounded-xl font-bold inline-flex items-center gap-1.5 cursor-pointer">
                                <span class="size-4 inline-flex items-center justify-center">@include('partials.heroicons.megaphone', ['solid' => false])</span>
                                <span>Editor de Publicaciones</span>
                            </a>
                        @endif
                        @if($puedePlantillasPerfil)
                            <a href="#plantillas-documentos" data-nav-modulo="plantillas-documentos"
                               class="ri-btn ri-btn-outline text-xs px-3.5 py-2 rounded-xl font-bold inline-flex items-center gap-1.5 cursor-pointer">
                                <span class="size-4 inline-flex items-center justify-center">@include('partials.heroicons.document-check', ['solid' => false])</span>
                                <span>Editor de Plantillas Oficiales</span>
                            </a>
                        @endif
                    </div>
                </div>

                @if(!empty($privilegiosAgrupados))
                    <div class="grid grid-cols-1 lg:grid-cols-2 gap-4">
                        @foreach($privilegiosAgrupados as $grupoTitulo => $itemsGrupo)
                            <div class="p-4 rounded-2xl border space-y-2.5" style="background-color: var(--ri-surface); border-color: var(--ri-border-subtle);">
                                <div class="flex items-center justify-between gap-2 pb-2 border-b" style="border-color: var(--ri-border-subtle);">
                                    <h4 class="text-xs font-black uppercase tracking-wider text-teal-800 dark:text-teal-300">{{ $grupoTitulo }}</h4>
                                    <span class="ri-badge ri-badge-accent text-[10px] font-bold">{{ count($itemsGrupo) }} facultades</span>
                                </div>
                                <ul class="space-y-2 text-xs">
                                    @foreach($itemsGrupo as $privItem)
                                        <li class="flex items-start justify-between gap-2">
                                            <div class="min-w-0">
                                                <div class="font-bold" style="color: var(--ri-text);">{{ $privItem['nombre'] }}</div>
                                                @if(!empty($privItem['descripcion']))
                                                    <div class="text-[11px] ri-text-soft">{{ $privItem['descripcion'] }}</div>
                                                @endif
                                            </div>
                                            <span class="ri-badge ri-badge-muted text-[10px] shrink-0">{{ $privItem['ambito'] }}</span>
                                        </li>
                                    @endforeach
                                </ul>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="p-6 rounded-2xl border text-center text-xs ri-text-soft" style="border-color: var(--ri-border-subtle);">
                        Tu cuenta cuenta con los permisos estándar de consulta y participación correspondientes a tu perfil institucional.
                    </div>
                @endif

                <div class="pt-3 flex items-center justify-between gap-3 border-t" style="border-color: var(--ri-border-subtle);">
                    <button type="button" data-perfil-next="{{ $esAlumno ? 'escolar' : 'avatar' }}" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                        ← Anterior
                    </button>
                    <button type="button" data-perfil-next="preferencias" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                        Siguiente: Apariencia y Seguridad →
                    </button>
                </div>
            </div>

            <!-- =================================================================
                 TAB 5: APARIENCIA Y SEGURIDAD
                 ================================================================= -->
            <div id="panelPerfilTab_preferencias" data-perfil-panel="preferencias" role="tabpanel" aria-labelledby="tabPerfilBtn_preferencias" class="hidden space-y-5">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-5 text-xs">
                    <div class="p-4 rounded-2xl border space-y-3" style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                        <h3 class="text-xs font-black uppercase tracking-wider" style="color: var(--ri-text);">Modo de Apariencia Visual</h3>
                        <div class="grid grid-cols-3 gap-2">
                            <button type="button" onclick="window.RetoIguana.DashboardShell.setPlatformTheme('light')"
                                    class="p-3 rounded-xl border flex flex-col items-center gap-1.5 font-bold text-[11px] transition cursor-pointer hover:border-[var(--ri-accent)]"
                                    style="border-color: var(--ri-border-subtle); background-color: var(--ri-surface);">
                                <i class="fas fa-sun text-amber-500 text-base"></i>
                                <span>Claro</span>
                            </button>
                            <button type="button" onclick="window.RetoIguana.DashboardShell.setPlatformTheme('dark')"
                                    class="p-3 rounded-xl border flex flex-col items-center gap-1.5 font-bold text-[11px] transition cursor-pointer hover:border-[var(--ri-accent)]"
                                    style="border-color: var(--ri-border-subtle); background-color: var(--ri-surface);">
                                <i class="fas fa-moon text-indigo-400 text-base"></i>
                                <span>Oscuro</span>
                            </button>
                            <button type="button" onclick="window.RetoIguana.DashboardShell.setPlatformTheme('system')"
                                    class="p-3 rounded-xl border flex flex-col items-center gap-1.5 font-bold text-[11px] transition cursor-pointer hover:border-[var(--ri-accent)]"
                                    style="border-color: var(--ri-border-subtle); background-color: var(--ri-surface);">
                                <i class="fas fa-desktop text-teal-500 text-base"></i>
                                <span>Sistema</span>
                            </button>
                        </div>
                    </div>

                    <div class="p-4 rounded-2xl border space-y-3" style="background-color: var(--ri-surface-muted); border-color: var(--ri-border-subtle);">
                        <h3 class="text-xs font-black uppercase tracking-wider" style="color: var(--ri-text);">Navegación y Seguridad de Cuenta</h3>
                        <div class="flex items-center justify-between p-3 rounded-xl border" style="background-color: var(--ri-surface); border-color: var(--ri-border-subtle);">
                            <span class="font-bold text-xs" style="color: var(--ri-text);">Menú lateral colapsable</span>
                            <button type="button" onclick="(window.RetoIguana?.DashboardShell?.toggleSidebarColapso || window.toggleSidebarColapso)()"
                                    class="ri-btn ri-btn-outline py-1 px-3 text-xs font-bold rounded-lg cursor-pointer">
                                Alternar
                            </button>
                        </div>
                        <div class="flex items-center justify-between p-3 rounded-xl border" style="background-color: var(--ri-surface); border-color: var(--ri-border-subtle);">
                            <span class="font-bold text-xs" style="color: var(--ri-text);">Restablecer contraseña de acceso</span>
                            <a href="{{ route('password.request') }}" class="ri-btn ri-btn-outline py-1 px-3 text-xs font-bold rounded-lg">
                                Gestionar
                            </a>
                        </div>
                    </div>
                </div>

                <div class="pt-3 flex items-center justify-between gap-3 border-t" style="border-color: var(--ri-border-subtle);">
                    <button type="button" data-perfil-next="{{ $esAlumno ? 'escolar' : 'avatar' }}" class="ri-btn ri-btn-outline px-4 py-2 rounded-xl text-xs font-bold cursor-pointer">
                        ← Anterior
                    </button>
                    <span class="text-[11px] ri-text-soft">Tus preferencias se guardan automáticamente en tu cuenta.</span>
                </div>
            </div>
        </div>
    </div>
</div>

@php
    $perfilJsPath = public_path('js/modulos/perfil-usuario.js');
    $perfilJsVersion = file_exists($perfilJsPath) ? filemtime($perfilJsPath) : time();
@endphp
<script src="{{ asset('js/modulos/perfil-usuario.js') }}?v={{ $perfilJsVersion }}"></script>
<script>
    if (window.RetoIguana && window.RetoIguana.PerfilUsuario) {
        window.RetoIguana.PerfilUsuario.init();
    }

    (function inicializarTabsPerfilWizard() {
        const root = document.getElementById('perfilWizardContenedor');
        if (!root) return;

        function activarTabPerfil(tabId) {
            root.querySelectorAll('.perfil-wiz-tab').forEach((btn) => {
                const activo = btn.getAttribute('data-perfil-tab') === tabId;
                btn.classList.toggle('bs-tab-active', activo);
                btn.classList.toggle('is-active', activo);
                btn.classList.toggle('bs-tab-inactive', !activo);
                btn.setAttribute('aria-selected', activo ? 'true' : 'false');
            });
            root.querySelectorAll('[data-perfil-panel]').forEach((panel) => {
                const activo = panel.getAttribute('data-perfil-panel') === tabId;
                panel.classList.toggle('hidden', !activo);
            });
        }

        root.addEventListener('click', (e) => {
            const tabBtn = e.target.closest('.perfil-wiz-tab');
            if (tabBtn) {
                activarTabPerfil(tabBtn.getAttribute('data-perfil-tab'));
                return;
            }
            const nextBtn = e.target.closest('[data-perfil-next]');
            if (nextBtn) {
                activarTabPerfil(nextBtn.getAttribute('data-perfil-next'));
            }
        });

        const formPerfilGeneral = document.getElementById('formPerfilGeneralUsuario');
        if (formPerfilGeneral && !formPerfilGeneral.dataset.boundSubmit) {
            formPerfilGeneral.dataset.boundSubmit = '1';
            formPerfilGeneral.addEventListener('submit', guardarPerfilGeneralUsuario);
        }

        window.RetoIguana?.SepomexUnificado?.init(root);
    })();

    async function guardarPerfilGeneralUsuario(event) {
        event.preventDefault();
        const btn = document.getElementById('btnGuardarPerfilGeneral');
        const msg = document.getElementById('mensajeFeedbackPerfilGeneral');
        const payload = {
            correo_electronico: document.getElementById('perfil_correo_contacto')?.value || '',
            telefono: document.getElementById('perfil_telefono_contacto')?.value || '',
            calle: document.getElementById('perfil_calle')?.value || '',
            numero_exterior: document.getElementById('perfil_num_ext')?.value || '',
            numero_interior: document.getElementById('perfil_num_int')?.value || '',
            codigo_postal: document.getElementById('perfil_cp')?.value || '',
            id_asentamiento: document.getElementById('perfil_asentamiento')?.value || null
        };
        const nombreInput = document.getElementById('perfil_nombre');
        const primerApInput = document.getElementById('perfil_primer_apellido');
        const segundoApInput = document.getElementById('perfil_segundo_apellido');
        const generoInput = document.getElementById('perfil_genero');
        const fechaNacInput = document.getElementById('perfil_fecha_nacimiento');
        if (nombreInput) payload.nombre = nombreInput.value;
        if (primerApInput) payload.primer_apellido = primerApInput.value;
        if (segundoApInput) payload.segundo_apellido = segundoApInput.value;
        if (generoInput && generoInput.value) payload.codigo_genero = generoInput.value;
        if (fechaNacInput && fechaNacInput.value) payload.fecha_nacimiento = fechaNacInput.value;

        if (btn) btn.disabled = true;

        try {
            const res = await fetch('{{ url('/usuario/perfil/actualizar-datos') }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                    'Accept': 'application/json'
                },
                body: JSON.stringify(payload)
            });
            const data = await res.json().catch(() => ({}));
            if (res.ok && data.success) {
                if (data.datos?.nombre_completo) {
                    const topName = document.getElementById('topbarUserName');
                    if (topName) topName.textContent = data.datos.nombre_completo;
                    const menuName = document.getElementById('menuUserName');
                    if (menuName) menuName.textContent = data.datos.nombre_completo;
                }
                if (data.datos?.correo_electronico) {
                    const menuEmail = document.getElementById('menuUserEmail');
                    if (menuEmail) menuEmail.textContent = data.datos.correo_electronico;
                }
            }
            if (msg) {
                msg.className = res.ok && data.success
                    ? 'p-3 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300'
                    : 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-300';
                msg.textContent = data.message || (res.ok ? 'Datos actualizados.' : 'Revisa los campos capturados.');
                msg.classList.remove('hidden');
            }
        } catch (err) {
            if (msg) {
                msg.className = 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-300';
                msg.textContent = 'Error de conexión al guardar los cambios.';
                msg.classList.remove('hidden');
            }
        } finally {
            if (btn) btn.disabled = false;
        }
    }

    function guardarDatosEscolaresAlumno(event) {
        event.preventDefault();
        const btn = document.getElementById('btnGuardarDatosEscolares');
        const msg = document.getElementById('mensajeFeedbackEscolar');
        const numControl = document.getElementById('input_numero_control').value;
        const semestre = document.getElementById('select_semestre').value;
        const telefono = document.getElementById('input_telefono_alumno').value;

        btn.disabled = true;
        btn.textContent = 'Guardando...';

        fetch('{{ url('/usuario/estudiante/actualizar-datos') }}', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
                'Accept': 'application/json'
            },
            body: JSON.stringify({
                numero_control_ems: numControl,
                semestre: parseInt(semestre, 10),
                telefono: telefono
            })
        })
        .then(r => r.json())
        .then(data => {
            btn.disabled = false;
            btn.textContent = 'Guardar Cambios de Escolaridad';
            if (msg) {
                msg.className = data.success
                    ? 'p-3 rounded-xl text-xs font-bold bg-emerald-50 text-emerald-800 border border-emerald-300'
                    : 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-300';
                msg.textContent = data.message || (data.success ? 'Datos guardados.' : 'Error al guardar.');
                msg.classList.remove('hidden');
            }
        })
        .catch(() => {
            btn.disabled = false;
            btn.textContent = 'Guardar Cambios de Escolaridad';
            if (msg) {
                msg.className = 'p-3 rounded-xl text-xs font-bold bg-rose-50 text-rose-800 border border-rose-300';
                msg.textContent = 'Error de conexión al servidor.';
                msg.classList.remove('hidden');
            }
        });
    }
</script>
