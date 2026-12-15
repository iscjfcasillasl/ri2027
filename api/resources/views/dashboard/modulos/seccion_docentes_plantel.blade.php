@php
    $rolActual = strtoupper((string) ($user?->codigo_rol ?? ''));
    $enSandboxDoc = (bool) session('es_sesion_sandbox', false)
        || str_starts_with(strtoupper((string) ($user?->curp ?? '')), 'DEMO');
    $esDirectorEms = in_array($rolActual, ['DIR_EMS', 'DIR_PLANT'], true);
    $esAdmin = in_array($rolActual, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
    $clavePlantelDirector = trim((string) ($user?->clave_plantel_asignada ?? ''));

    $ejesDisponibles = !empty($ejesCatalogo)
        ? $ejesCatalogo
        : \Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get();

    $generosCatalogo = \Illuminate\Support\Facades\DB::table('vw_cat_generos_docente')->orderBy('codigo_genero')->get();
    $convActiva = \Illuminate\Support\Facades\DB::table('vw_convocatorias_activas')->where('activo', 1)->first();
    $codigoConvActiva = $convActiva->codigo_convocatoria ?? 'CONV2027';

    $personalIndexado = [];
    $qUsuarios = \Illuminate\Support\Facades\DB::table('vw_usuarios_roles_asignacion')
        ->where('codigo_rol_principal', '<>', 'ALUM');
    if ($enSandboxDoc) {
        $qUsuarios->where(function ($sub): void {
            $sub->whereRaw("UPPER(COALESCE(curp, '')) LIKE 'DEMO%'")
                ->orWhereIn('curp', function ($qTmp): void {
                    $qTmp->select('clave_registro')
                        ->from('vw_sandbox_registros_temporales')
                        ->where('tipo_entidad', 'DOCENTE');
                });
        });
    } else {
        $qUsuarios->whereRaw("UPPER(COALESCE(curp, '')) NOT LIKE 'DEMO%'");
    }
    if ($esDirectorEms) {
        if ($clavePlantelDirector !== '') {
            $qUsuarios->where('clave_plantel', $clavePlantelDirector);
        } else {
            $qUsuarios->whereRaw('1 = 0');
        }
    }
    $filasRbacPlantel = $qUsuarios->orderBy('nombre_completo')->limit(200)->get();
    foreach ($filasRbacPlantel as $row) {
        $c = strtoupper((string) $row->curp);
        $rolPrinRaw = strtoupper((string) ($row->codigo_rol_principal ?? 'DOC_EMS'));
        $rolPrinCanon = match ($rolPrinRaw) {
            'COORD', 'COORD_PLANT' => 'COORD_EMS',
            'DIR_PLANT' => 'DIR_EMS',
            default => $rolPrinRaw,
        };
        $personalIndexado[$c] = [
            'curp' => $c,
            'nombre' => $row->nombre ?? '',
            'primer_apellido' => $row->primer_apellido ?? '',
            'segundo_apellido' => $row->segundo_apellido ?? '',
            'nombre_completo' => $row->nombre_completo ?? '',
            'correo_acceso' => $row->correo_acceso ?? '',
            'telefono' => $row->telefono ?? '',
            'clave_plantel' => $row->clave_plantel ?? '',
            'codigo_rol' => $rolPrinCanon,
            'roles_detalle' => $row->roles_asignados_detalle ?? '',
            'ejes_asignados' => $row->ejes_asignados ?? '',
            'activo' => !empty($row->activo),
            'es_evaluador' => str_contains(strtoupper((string) ($row->roles_asignados_detalle ?? '')), 'DOC_EVAL') || $rolPrinCanon === 'DOC_EVAL',
            'codigo_genero' => 'M',
            'fecha_nacimiento' => '',
            'codigo_postal' => '',
            'id_asentamiento' => '',
            'calle' => '',
            'numero_exterior' => '',
            'numero_interior' => '',
            'especialidad' => '',
            'cedula_profesional' => '',
            'participa_convocatoria' => '1',
        ];
    }

    foreach (($docentes ?? []) as $doc) {
        $c = strtoupper((string) ($doc['curp_docente'] ?? $doc['curp'] ?? ''));
        if ($c === '') continue;
        if (!isset($personalIndexado[$c])) {
            $personalIndexado[$c] = [
                'curp' => $c,
                'nombre' => $doc['nombre'] ?? '',
                'primer_apellido' => $doc['primer_apellido'] ?? '',
                'segundo_apellido' => $doc['segundo_apellido'] ?? '',
                'nombre_completo' => $doc['nombre_docente'] ?? $doc['nombre_completo'] ?? '',
                'correo_acceso' => $doc['correo_contacto'] ?? $doc['correo_electronico'] ?? '',
                'telefono' => $doc['telefono'] ?? '',
                'clave_plantel' => $doc['clave_plantel'] ?? $clavePlantelDirector,
                'codigo_rol' => !empty($doc['es_evaluador_acreditado']) ? 'DOC_EVAL' : 'DOC_EMS',
                'roles_detalle' => '',
                'ejes_asignados' => '',
                'activo' => true,
                'es_evaluador' => !empty($doc['es_evaluador_acreditado']),
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '',
                'codigo_postal' => '',
                'id_asentamiento' => '',
                'calle' => '',
                'numero_exterior' => '',
                'numero_interior' => '',
                'especialidad' => $doc['especialidad'] ?? '',
                'cedula_profesional' => '',
                'participa_convocatoria' => '1',
            ];
        }
    }

    $curpsLista = array_keys($personalIndexado);
    if ($curpsLista !== []) {
        $personasInfo = \Illuminate\Support\Facades\DB::table('vw_personas_identidad')
            ->whereIn('curp', $curpsLista)
            ->get()
            ->keyBy(static fn ($p) => strtoupper((string) $p->curp));

        $docentesInfo = \Illuminate\Support\Facades\DB::table('vw_docentes_docente')
            ->whereIn('curp', $curpsLista)
            ->get()
            ->keyBy(static fn ($d) => strtoupper((string) $d->curp));

        $convDocInfo = \Illuminate\Support\Facades\DB::table('vw_convocatoria_docentes_plantel')
            ->where('codigo_convocatoria', $codigoConvActiva)
            ->whereIn('curp_docente', $curpsLista)
            ->get()
            ->keyBy(static fn ($cd) => strtoupper((string) $cd->curp_docente));

        foreach ($personalIndexado as $c => &$item) {
            if ($p = $personasInfo->get($c)) {
                $item['codigo_genero'] = strtoupper((string) ($p->codigo_genero ?? 'M'));
                $item['fecha_nacimiento'] = $p->fecha_nacimiento ? substr((string) $p->fecha_nacimiento, 0, 10) : '';
                $item['codigo_postal'] = trim((string) ($p->codigo_postal ?? ''));
                $item['id_asentamiento'] = trim((string) ($p->id_asentamiento ?? ''));
                $item['calle'] = (string) ($p->calle ?? '');
                $item['numero_exterior'] = (string) ($p->numero_exterior ?? '');
                $item['numero_interior'] = (string) ($p->numero_interior ?? '');
            }
            if ($dInfo = $docentesInfo->get($c)) {
                $item['especialidad'] = (string) ($dInfo->especialidad ?? $item['especialidad']);
                $item['cedula_profesional'] = (string) ($dInfo->cedula_profesional ?? '');
            }
            if ($cd = $convDocInfo->get($c)) {
                $item['participa_convocatoria'] = strtoupper((string) ($cd->codigo_estado ?? 'ACT')) === 'BAJA' ? '0' : '1';
            }
        }
        unset($item);
    }

    $listaPersonal = array_values($personalIndexado);
    $totalDocentes = count($listaPersonal);
    $totalEvaluadores = count(array_filter($listaPersonal, static fn($d) => !empty($d['es_evaluador'])));

    $catalogoRolesPlantel = app(\App\Services\Planteles\PersonalPlantelService::class)->obtenerCatalogoRolesPlantelLegibles();

    $mapaNombresRoles = [
        'SUPER_ADMIN' => 'Administrador General',
        'ADM' => 'Administrador General',
        'DIR_ITNN' => 'Dirección del ITNN',
        'SUB_ACAD' => 'Subdirección Académica',
        'DPTO_ACAD' => 'Desarrollo Académico',
        'COMITE_CB' => 'Comité de Ciencias Básicas',
        'DIR_EMS' => 'Director(a) de Plantel EMS',
        'DIR_PLANT' => 'Director(a) de Plantel EMS',
        'COORD_EMS' => 'Coordinador(a) EMS',
        'COORD' => 'Coordinador(a) EMS',
        'COORD_PLANT' => 'Coordinador(a) EMS',
        'DOC_EVAL' => 'Docente Evaluador',
        'EVALUADOR' => 'Docente Evaluador',
        'DOC_EMS' => 'Docente de Plantel',
        'DOCENTE' => 'Docente de Plantel',
        'DOC_ORIENT' => 'Orientador(a) Vocacional',
        'ORIENTADOR' => 'Orientador(a) Vocacional',
        'DOC_ASESOR' => 'Asesor(a) STEM',
        'ASESOR' => 'Asesor(a) STEM',
    ];
    foreach ($catalogoRolesPlantel as $rolMeta) {
        $mapaNombresRoles[$rolMeta['codigo_rol']] = $rolMeta['nombre_legible'];
    }

    $mapaNombresEjes = [];
    foreach ($ejesDisponibles as $ejeCat) {
        $codEjeCat = strtoupper(trim((string) ($ejeCat->codigo_eje ?? '')));
        if ($codEjeCat !== '') {
            $mapaNombresEjes[$codEjeCat] = trim((string) ($ejeCat->nombre ?? $codEjeCat));
        }
    }
    $nombreConvActiva = trim((string) ($convActiva->nombre ?? 'Convocatoria Vigente'));
@endphp

<div class="seccion-docentes-plantel space-y-4" id="moduloDocentesPlantel">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <h2 class="ri-section-title text-lg sm:text-xl">
                @if($esDirectorEms)
                    Personal Docente, Coordinadores y Evaluadores de Mi Plantel
                @else
                    Padrón de Docentes y Evaluadores Acreditados Reto Iguana
                @endif
            </h2>
            <p class="ri-help">Registra o edita datos personales, domicilio, roles operativos y ejes temáticos del personal de tu institución.</p>
        </div>
        <div class="flex items-center gap-2 shrink-0 flex-wrap">
            <span class="ri-badge ri-badge-primary">{{ $totalEvaluadores }} / {{ $totalDocentes }} evaluadores</span>
            <span class="ri-badge ri-badge-accent">Exclusión por Plantel: Activa</span>
            <span class="ri-badge ri-badge-muted">
                {{ $esDirectorEms ? ('Plantel: ' . ($clavePlantelDirector !== '' ? $clavePlantelDirector : 'Sin asignar')) : 'Vista Estatal · TecNM | Norte Nayarit' }}
            </span>
            @if(($esDirectorEms && $clavePlantelDirector !== '') || $esAdmin)
                <button type="button" data-accion="abrir-registro-docente"
                        class="ri-btn ri-btn-primary flex items-center gap-1.5 shadow-sm text-xs py-2 px-3 cursor-pointer">
                    <i class="fas fa-user-plus"></i>
                    <span>Registrar Personal</span>
                </button>
            @endif
        </div>
    </div>

    <div class="ri-alert ri-alert-warning">
        <span class="text-base leading-none">⚖️</span>
        <p class="text-xs leading-relaxed">
            <strong>Alcance Director de Plantel:</strong> Puedes gestionar únicamente al personal operativo adscrito a tu escuela de nivel medio superior (Coordinador EMS, Evaluador, Docente, Orientador o Asesor) sin alterar cuentas directivas ni alumnos de otros planteles.
        </p>
    </div>

    <div class="ri-card p-3">
        <label for="buscadorDocentesPlantel" class="sr-only">Buscar personal del plantel</label>
        <input type="text" id="buscadorDocentesPlantel" placeholder="Filtrar personal por CURP, nombre, correo, rol o eje temático..." class="ri-input text-xs" />
    </div>

    <div class="ri-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="ri-table text-xs w-full" id="tablaDocentesPlantel">
                <thead>
                    <tr>
                        <th class="p-3 text-left">Docente / CURP</th>
                        <th class="p-3 text-left">Contacto</th>
                        <th class="p-3 text-left">Ejes Temáticos</th>
                        <th class="p-3 text-center">Roles en Plantel</th>
                        <th class="p-3 text-center">Plantel</th>
                        <th class="p-3 text-center">Estado</th>
                        <th class="p-3 text-center">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[var(--ri-border-subtle)]" data-ri-autolist="gridDocentesPlantel" data-ri-search="buscadorDocentesPlantel" data-ri-empty="Sin personal docente registrado para este criterio.">
                    @foreach($listaPersonal as $doc)
                        @php
                            $rolRow = $doc['codigo_rol'];
                            $puedeEditarRow = in_array($rolRow, ['DOC_EVAL', 'DOC_EMS', 'COORD_EMS', 'COORD', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_ASESOR'], true)
                                || ($esAdmin && !in_array($rolRow, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'], true));
                            $rolesMostrar = [];
                            foreach (explode('||', (string) ($doc['roles_detalle'] ?? '')) as $part) {
                                $codPart = strtoupper(trim((string) explode(':', $part)[0]));
                                if ($codPart === '' || $codPart === 'ALUM') continue;
                                $codCanon = match ($codPart) {
                                    'COORD', 'COORD_PLANT' => 'COORD_EMS',
                                    'DIR_PLANT' => 'DIR_EMS',
                                    default => $codPart,
                                };
                                $rolesMostrar[$codCanon] = true;
                            }
                            if ($rolesMostrar === []) {
                                $rolesMostrar[$rolRow] = true;
                            }
                            $tieneFacultadEjesRow = count(array_intersect(array_keys($rolesMostrar), ['DOC_EVAL', 'DOC_EMS'])) > 0;
                            $ejesLegiblesRow = [];
                            if ($tieneFacultadEjesRow && trim((string) $doc['ejes_asignados']) !== '') {
                                foreach (explode(',', (string) $doc['ejes_asignados']) as $codEjeRow) {
                                    $codEjeNorm = strtoupper(trim($codEjeRow));
                                    if ($codEjeNorm !== '') {
                                        $ejesLegiblesRow[] = $mapaNombresEjes[$codEjeNorm] ?? 'Eje Temático';
                                    }
                                }
                            }
                        @endphp
                        <tr class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition">
                            <td class="p-3">
                                <div class="font-bold text-slate-800 dark:text-slate-100">{{ $doc['nombre_completo'] }}</div>
                                <div class="font-mono text-[10.5px] text-teal-700 dark:text-teal-300">{{ $doc['curp'] }}</div>
                            </td>
                            <td class="p-3">
                                <div class="text-slate-700 dark:text-slate-200 font-mono text-[11px]">{{ $doc['correo_acceso'] }}</div>
                                <div class="text-[10px] text-slate-500 dark:text-slate-400">Tel: {{ $doc['telefono'] ?: 'Sin registrar' }}</div>
                            </td>
                            <td class="p-3">
                                @if(!$tieneFacultadEjesRow)
                                    <span class="ri-badge ri-badge-muted text-[10px]">No aplica para este rol</span>
                                @elseif($ejesLegiblesRow !== [])
                                    <div class="flex flex-wrap items-center gap-1">
                                        @foreach($ejesLegiblesRow as $nombreEjeLegible)
                                            <span class="ri-badge ri-badge-accent text-[10px] font-bold">{{ $nombreEjeLegible }}</span>
                                        @endforeach
                                    </div>
                                @else
                                    <span class="ri-badge ri-badge-muted text-[10px] font-bold">Sin eje asignado</span>
                                @endif
                            </td>
                            <td class="p-3 text-center">
                                <div class="flex flex-wrap items-center justify-center gap-1">
                                    @foreach(array_keys($rolesMostrar) as $codBadge)
                                        <span class="ri-badge {{ $codBadge === 'DOC_EVAL' ? 'ri-badge-gold' : 'ri-badge-primary' }} text-[10px] font-bold">
                                            {{ $mapaNombresRoles[$codBadge] ?? 'Personal Operativo' }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="p-3 text-center font-mono font-bold text-xs">
                                {{ $doc['clave_plantel'] ?: '—' }}
                            </td>
                            <td class="p-3 text-center">
                                <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[10px] font-bold {{ $doc['activo'] ? 'bg-emerald-100 text-emerald-800' : 'bg-red-100 text-red-800' }}">
                                    {{ $doc['activo'] ? 'Activo' : 'Inactivo' }}
                                </span>
                            </td>
                            <td class="p-3 text-center whitespace-nowrap">
                                @if($puedeEditarRow)
                                    <div class="flex items-center justify-center gap-1">
                                        <button type="button" data-accion="editar-personal"
                                                data-curp="{{ $doc['curp'] }}"
                                                data-nombre="{{ $doc['nombre'] }}"
                                                data-primer-apellido="{{ $doc['primer_apellido'] }}"
                                                data-segundo-apellido="{{ $doc['segundo_apellido'] }}"
                                                data-nombre-completo="{{ $doc['nombre_completo'] }}"
                                                data-codigo-genero="{{ $doc['codigo_genero'] }}"
                                                data-fecha-nacimiento="{{ $doc['fecha_nacimiento'] }}"
                                                data-correo="{{ $doc['correo_acceso'] }}"
                                                data-telefono="{{ $doc['telefono'] }}"
                                                data-codigo-postal="{{ $doc['codigo_postal'] }}"
                                                data-id-asentamiento="{{ $doc['id_asentamiento'] }}"
                                                data-calle="{{ $doc['calle'] }}"
                                                data-numero-exterior="{{ $doc['numero_exterior'] }}"
                                                data-numero-interior="{{ $doc['numero_interior'] }}"
                                                data-especialidad="{{ $doc['especialidad'] }}"
                                                data-cedula-profesional="{{ $doc['cedula_profesional'] }}"
                                                data-participa-convocatoria="{{ $doc['participa_convocatoria'] }}"
                                                data-clave-plantel="{{ $doc['clave_plantel'] }}"
                                                data-rol="{{ $doc['codigo_rol'] }}"
                                                data-roles-detalle="{{ $doc['roles_detalle'] }}"
                                                data-ejes="{{ $doc['ejes_asignados'] }}"
                                                class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-indigo-600 dark:hover:text-indigo-300 hover:bg-indigo-50 dark:hover:bg-indigo-950/60 cursor-pointer" title="Editar perfil completo del personal">
                                            <i class="fas fa-user-pen text-xs"></i>
                                        </button>
                                        <button type="button" data-accion="roles-personal"
                                                data-curp="{{ $doc['curp'] }}"
                                                data-nombre="{{ $doc['nombre'] }}"
                                                data-primer-apellido="{{ $doc['primer_apellido'] }}"
                                                data-segundo-apellido="{{ $doc['segundo_apellido'] }}"
                                                data-nombre-completo="{{ $doc['nombre_completo'] }}"
                                                data-codigo-genero="{{ $doc['codigo_genero'] }}"
                                                data-fecha-nacimiento="{{ $doc['fecha_nacimiento'] }}"
                                                data-correo="{{ $doc['correo_acceso'] }}"
                                                data-telefono="{{ $doc['telefono'] }}"
                                                data-codigo-postal="{{ $doc['codigo_postal'] }}"
                                                data-id-asentamiento="{{ $doc['id_asentamiento'] }}"
                                                data-calle="{{ $doc['calle'] }}"
                                                data-numero-exterior="{{ $doc['numero_exterior'] }}"
                                                data-numero-interior="{{ $doc['numero_interior'] }}"
                                                data-especialidad="{{ $doc['especialidad'] }}"
                                                data-cedula-profesional="{{ $doc['cedula_profesional'] }}"
                                                data-participa-convocatoria="{{ $doc['participa_convocatoria'] }}"
                                                data-clave-plantel="{{ $doc['clave_plantel'] }}"
                                                data-rol="{{ $doc['codigo_rol'] }}"
                                                data-roles-detalle="{{ $doc['roles_detalle'] }}"
                                                data-ejes="{{ $doc['ejes_asignados'] }}"
                                                class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 hover:text-teal-600 dark:hover:text-teal-300 hover:bg-teal-50 dark:hover:bg-teal-950/60 cursor-pointer" title="Gestionar roles y ejes temáticos">
                                            <i class="fas fa-shield-halved text-xs"></i>
                                        </button>
                                        <button type="button" data-accion="estado-personal"
                                                data-curp="{{ $doc['curp'] }}"
                                                data-nombre-completo="{{ $doc['nombre_completo'] }}"
                                                data-activo="{{ $doc['activo'] ? '1' : '0' }}"
                                                class="p-1.5 rounded-lg text-slate-600 dark:text-slate-300 {{ $doc['activo'] ? 'hover:text-rose-600 dark:hover:text-rose-300 hover:bg-rose-50 dark:hover:bg-rose-950/60' : 'hover:text-emerald-600 dark:hover:text-emerald-300 hover:bg-emerald-50 dark:hover:bg-emerald-950/60' }} cursor-pointer"
                                                title="{{ $doc['activo'] ? 'Desactivar personal' : 'Activar personal' }}">
                                            <i class="fas {{ $doc['activo'] ? 'fa-user-slash' : 'fa-user-check' }} text-xs"></i>
                                        </button>
                                    </div>
                                @else
                                    <span class="text-[10px] text-slate-400 font-semibold">Nivel protegido</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @include('partials.ri-datagrid-footer', ['gridId' => 'gridDocentesPlantel', 'etiqueta' => 'docentes y personal', 'selectId' => 'perPageDocentes'])
    </div>

    <!-- MODAL ÚNICO DE GESTIÓN INTEGRAL DE PERSONAL DEL PLANTEL (Estándar .bs-nav-tabs 3 pasos + SEPOMEX) -->
    <div id="modalGestionPersonalPlantel"
         class="fixed inset-0 z-50 flex items-center justify-center p-3 sm:p-4 bg-slate-900/70 backdrop-blur-xs hidden"
         role="dialog" aria-modal="true" aria-labelledby="tituloModalGestionPersonal">
        <div class="ri-modal-shell bg-[var(--ri-card-bg)] rounded-2xl shadow-2xl border border-slate-200 dark:border-slate-700 w-full max-w-4xl max-h-[92vh] overflow-hidden flex flex-col text-slate-800 dark:text-slate-100">
            <div class="ri-modal-header flex items-center justify-between gap-3 px-6 py-3.5 border-b border-slate-200 dark:border-slate-700 shrink-0">
                <div>
                    <h3 id="tituloModalGestionPersonal" class="text-sm font-black uppercase tracking-wide text-slate-800 dark:text-white">
                        Gestión de Personal del Plantel
                    </h3>
                    <p id="subtituloModalGestionPersonal" class="text-[11px] text-slate-500 dark:text-slate-400">
                        Alta y actualización integral de datos personales, domicilio, roles operativos y ejes temáticos
                    </p>
                </div>
                <button type="button" data-accion="cerrar-modal" data-modal="modalGestionPersonalPlantel" aria-label="Cerrar"
                        class="h-8 w-8 rounded-lg border border-slate-300 dark:border-slate-600 text-slate-600 dark:text-slate-300 hover:bg-slate-100 dark:hover:bg-slate-800 transition cursor-pointer flex items-center justify-center">
                    <i class="fas fa-times text-xs"></i>
                </button>
            </div>

            <div class="px-6 pt-3 bg-slate-50/70 dark:bg-slate-900/60 shrink-0">
                <ul class="bs-nav-tabs" role="tablist" aria-label="Secciones de gestión del personal del plantel">
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="true"
                                data-accion="tab-personal" data-tab="1"
                                class="pers-tab-btn bs-tab bs-tab-active whitespace-nowrap cursor-pointer">
                            <i class="fas fa-id-card text-xs"></i>
                            <span>1. Datos Personales</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false"
                                data-accion="tab-personal" data-tab="2"
                                class="pers-tab-btn bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-location-dot text-xs"></i>
                            <span>2. Domicilio Particular</span>
                        </button>
                    </li>
                    <li class="bs-tab-item">
                        <button type="button" role="tab" aria-selected="false"
                                data-accion="tab-personal" data-tab="3"
                                class="pers-tab-btn bs-tab bs-tab-inactive whitespace-nowrap cursor-pointer">
                            <i class="fas fa-user-shield text-xs"></i>
                            <span>3. Participación, Roles y Ejes Temáticos</span>
                        </button>
                    </li>
                </ul>
            </div>

            <form id="formGestionPersonalPlantel" novalidate class="p-6 space-y-4 overflow-y-auto flex-1 text-xs">
                <input type="hidden" id="pers_modo" value="crear">
                <input type="hidden" id="pers_clave_plantel" value="{{ $clavePlantelDirector }}">

                <!-- PESTAÑA 1: DATOS PERSONALES -->
                <div id="pers_panel_1" class="pers-tab-panel space-y-4">
                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="pers_curp" class="ri-label">CURP (18 caracteres) <span class="text-rose-500">*</span></label>
                            <input type="text" id="pers_curp" maxlength="18" required placeholder="ABCD010203HNNRXX01"
                                   class="ri-input font-mono uppercase font-bold text-xs">
                        </div>
                        <div>
                            <label for="pers_genero" class="ri-label">Género <span class="text-rose-500">*</span></label>
                            <select id="pers_genero" class="ri-select text-xs">
                                @forelse($generosCatalogo as $gen)
                                    <option value="{{ $gen->codigo_genero }}">{{ $gen->nombre }}</option>
                                @empty
                                    <option value="M">Masculino</option>
                                    <option value="F">Femenino</option>
                                    <option value="X">No binario / Otro</option>
                                @endforelse
                            </select>
                        </div>
                        <div>
                            <label for="pers_fecha_nacimiento" class="ri-label">Fecha de Nacimiento</label>
                            <input type="date" id="pers_fecha_nacimiento" class="ri-input text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                        <div>
                            <label for="pers_nombre" class="ri-label">Nombre(s) <span class="text-rose-500">*</span></label>
                            <input type="text" id="pers_nombre" required maxlength="100" class="ri-input uppercase text-xs">
                        </div>
                        <div>
                            <label for="pers_primer_apellido" class="ri-label">Primer Apellido <span class="text-rose-500">*</span></label>
                            <input type="text" id="pers_primer_apellido" required maxlength="100" class="ri-input uppercase text-xs">
                        </div>
                        <div>
                            <label for="pers_segundo_apellido" class="ri-label">Segundo Apellido</label>
                            <input type="text" id="pers_segundo_apellido" maxlength="100" class="ri-input uppercase text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="pers_correo" class="ri-label">Correo Institucional <span class="text-rose-500">*</span></label>
                            <input type="email" id="pers_correo" required maxlength="150" placeholder="docente@plantel.edu.mx" class="ri-input text-xs">
                        </div>
                        <div>
                            <label for="pers_telefono" class="ri-label">Teléfono Móvil (10 dígitos) <span id="pers_tel_req" class="text-rose-500">*</span></label>
                            <input type="tel" id="pers_telefono" maxlength="10" pattern="[0-9]{10}" placeholder="3111234567" class="ri-input font-mono text-xs">
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label for="pers_especialidad" class="ri-label">Especialidad Académica</label>
                            <input type="text" id="pers_especialidad" maxlength="100" list="pers_lista_especialidades"
                                   placeholder="Ej. Ciencias Básicas / Matemáticas" class="ri-input text-xs">
                            <datalist id="pers_lista_especialidades">
                                @foreach($ejesDisponibles as $eje)
                                    <option value="{{ $eje->nombre }}"></option>
                                @endforeach
                            </datalist>
                        </div>
                        <div>
                            <label for="pers_cedula" class="ri-label">Cédula Profesional</label>
                            <input type="text" id="pers_cedula" maxlength="30" placeholder="Opcional" class="ri-input uppercase font-mono text-xs">
                        </div>
                    </div>

                    <div id="pers_bloque_password" class="hidden">
                        @if($enSandboxDoc)
                            <div class="p-2.5 rounded-xl bg-amber-50 border border-amber-200 text-amber-900 text-[11px] font-semibold flex items-center gap-2">
                                <i class="fas fa-lock text-amber-700"></i>
                                <span>Entorno de demostración: no está permitido modificar ni restablecer contraseñas.</span>
                            </div>
                        @else
                            <label for="pers_password" class="ri-label">Nueva Contraseña (Opcional)</label>
                            <input type="password" id="pers_password" minlength="8" maxlength="100" autocomplete="new-password"
                                   placeholder="Dejar vacío para conservar contraseña actual" class="ri-input font-mono text-xs">
                        @endif
                    </div>
                </div>

                <!-- PESTAÑA 2: DOMICILIO PARTICULAR -->
                <div id="pers_panel_2" class="pers-tab-panel hidden space-y-4">
                    <x-buscador-domicilio-sepomex
                        prefix="pers_plantel"
                        cp-id="pers_plantel_codigo_postal"
                        asentamiento-id="pers_plantel_id_asentamiento"
                        titulo="Localización de Domicilio Particular" />

                    <div class="grid grid-cols-1 sm:grid-cols-12 gap-3">
                        <div class="sm:col-span-6">
                            <label for="pers_calle" class="ri-label">Calle</label>
                            <input type="text" id="pers_calle" maxlength="150" placeholder="Ej. Av. Hidalgo" class="ri-input uppercase text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label for="pers_numero_exterior" class="ri-label">Número</label>
                            <input type="text" id="pers_numero_exterior" maxlength="20" placeholder="Ej. 124 o S/N" class="ri-input uppercase font-mono text-xs">
                        </div>
                        <div class="sm:col-span-3">
                            <label for="pers_numero_interior" class="ri-label">Número interior (opcional)</label>
                            <input type="text" id="pers_numero_interior" maxlength="20" placeholder="Opcional" class="ri-input uppercase font-mono text-xs">
                        </div>
                    </div>
                </div>

                <!-- PESTAÑA 3: PARTICIPACIÓN, ROLES Y EJES TEMÁTICOS -->
                <div id="pers_panel_3" class="pers-tab-panel hidden space-y-4">
                    <div class="flex items-center justify-between gap-3 p-3.5 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                        <div>
                            <span class="font-bold text-slate-800 dark:text-white block">Participa en evento activo ({{ $nombreConvActiva }})</span>
                            <span class="text-[11px] text-slate-500 dark:text-slate-400">Habilita o suspende la participación activa de este personal en la convocatoria vigente.</span>
                        </div>
                        <label class="relative inline-flex items-center cursor-pointer shrink-0">
                            <input type="checkbox" id="pers_participa_convocatoria" value="1" class="sr-only peer" checked>
                            <div class="w-11 h-6 bg-slate-300 dark:bg-slate-600 peer-focus:outline-hidden rounded-full peer peer-checked:after:translate-x-full peer-checked:after:border-white after:content-[''] after:absolute after:top-[2px] after:left-[2px] after:bg-white after:border-slate-300 after:border after:rounded-full after:h-5 after:w-5 after:transition-all peer-checked:bg-[var(--ri-accent)]"></div>
                        </label>
                    </div>

                    <div class="space-y-2 p-3.5 rounded-xl border border-slate-200 dark:border-slate-700 bg-slate-50/50 dark:bg-slate-900/30">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="ri-label mb-0">Roles operativos asignados (menores a Dirección EMS) <span class="text-rose-500">*</span></span>
                            <span class="text-[10.5px] text-slate-500 dark:text-slate-400">Sin duplicidad de funciones en el plantel</span>
                        </div>
                        <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($catalogoRolesPlantel as $rolOpt)
                                <label class="flex items-start gap-2.5 p-2.5 rounded-xl border border-[var(--ri-border-subtle)] bg-[var(--ri-card-bg)] hover:border-teal-500/60 cursor-pointer">
                                    <input type="checkbox" name="pers_roles[]" value="{{ $rolOpt['codigo_rol'] }}"
                                           data-permite-ejes="{{ $rolOpt['permite_ejes'] ? '1' : '0' }}"
                                           class="mt-0.5 rounded text-teal-700 border-slate-300 dark:border-slate-600">
                                    <span class="min-w-0 flex-1">
                                        <span class="flex items-center justify-between gap-2">
                                            <span class="font-bold text-slate-800 dark:text-slate-100">{{ $rolOpt['nombre_legible'] }}</span>
                                            <span class="px-1.5 py-0.5 rounded text-[9.5px] font-semibold {{ $rolOpt['permite_ejes'] ? 'bg-teal-100 dark:bg-teal-950/60 text-teal-800 dark:text-teal-300' : 'bg-slate-100 dark:bg-slate-800 text-slate-600 dark:text-slate-300' }}">
                                                {{ $rolOpt['permite_ejes'] ? 'Con ejes' : 'Sin ejes' }}
                                            </span>
                                        </span>
                                        <span class="text-[10.5px] text-slate-500 dark:text-slate-400 block mt-0.5">{{ $rolOpt['descripcion'] }}</span>
                                    </span>
                                </label>
                            @endforeach
                        </div>
                    </div>

                    <div id="bloqueEjesTematicosPersonal" class="space-y-2.5 p-3.5 rounded-xl border border-teal-200/80 dark:border-teal-800/60 bg-teal-50/30 dark:bg-teal-950/20">
                        <div class="flex items-center justify-between gap-2 flex-wrap">
                            <span class="ri-label mb-0 block">Ejes Temáticos Asignados</span>
                            <span class="text-[10.5px] font-semibold text-teal-700 dark:text-teal-300">Exclusivo para Docente Evaluador y Docente de Plantel</span>
                        </div>
                        <div id="avisoEjesNoDisponibles" class="hidden p-2.5 rounded-xl bg-amber-50 dark:bg-amber-950/40 border border-amber-200 dark:border-amber-800 text-amber-900 dark:text-amber-200 text-[11px] font-medium flex items-start gap-2">
                            <i class="fas fa-circle-info mt-0.5 shrink-0"></i>
                            <span>Los roles operativos seleccionados (Asesor STEM, Orientador Vocacional o Coordinador EMS) no analizan ni dictaminan ejes temáticos. Marca Docente Evaluador o Docente de Plantel para habilitar esta sección.</span>
                        </div>
                        <div id="gridCheckboxesEjesPersonal" class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                            @foreach($ejesDisponibles as $eje)
                                <label class="flex items-center gap-2 p-2.5 rounded-xl border border-[var(--ri-border-subtle)] bg-[var(--ri-card-bg)] hover:border-teal-500/60 cursor-pointer">
                                    <input type="checkbox" name="pers_ejes[]" value="{{ strtoupper((string) $eje->codigo_eje) }}"
                                           class="rounded text-teal-700 border-slate-300 dark:border-slate-600">
                                    <span class="font-bold text-slate-800 dark:text-slate-100">{{ $eje->nombre }}</span>
                                </label>
                            @endforeach
                        </div>
                    </div>
                </div>

                <div class="flex items-center justify-between gap-2 pt-4 border-t border-slate-200 dark:border-slate-800">
                    <button type="button" data-accion="cerrar-modal" data-modal="modalGestionPersonalPlantel"
                            class="ri-btn ri-btn-outline text-xs cursor-pointer">
                        Cancelar
                    </button>
                    <div class="flex items-center gap-2">
                        <button type="button" id="btnPersAnterior" data-accion="pers-nav" data-dir="-1"
                                class="hidden ri-btn ri-btn-outline text-xs cursor-pointer">
                            <i class="fas fa-arrow-left mr-1"></i> Anterior
                        </button>
                        <button type="button" id="btnPersSiguiente" data-accion="pers-nav" data-dir="1"
                                class="ri-btn ri-btn-secondary text-xs cursor-pointer">
                            Siguiente <i class="fas fa-arrow-right ml-1"></i>
                        </button>
                        <button type="submit" id="btnGuardarGestionPersonal"
                                class="ri-btn ri-btn-primary text-xs flex items-center gap-1.5 shadow-md cursor-pointer">
                            <i class="fas fa-save"></i>
                            <span id="txtBtnGuardarPersonal">Guardar Personal</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
