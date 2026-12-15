<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\AuditoriaAtomicaService;
use App\Services\DistribuidorReactivosEvaluadoresService;
use App\Services\Rbac\RbacAutorizacionService;
use App\Services\SandboxGuardService;
use App\Support\ErrorSeguro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class BancoReactivosController extends Controller
{
    /**
     * Lista los reactivos del banco oficial (STEM o Psicométrico/IQ) con sus catálogos, opciones y recursos multimedia.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $seccion = (string) $request->query('seccion', 'stem');
            $user = $this->resolverUsuario($request);
            if (! $user || ! $this->tienePermisoEdicion($user)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No autorizado para consultar el banco oficial de reactivos.',
                ], $user ? 403 : 401);
            }
            $busqueda = trim((string) $request->query('q', ''));
            $filtro = trim((string) $request->query('filtro', ''));
            $soloAsignados = $request->boolean('solo_asignados', false);
            $guard = app(SandboxGuardService::class);
            $rbac = app(RbacAutorizacionService::class);
            $esSandbox = $guard->esSandboxActivo($request, $user);
            $ctxRoles = $this->resolverContextoRolesBanco($user, $rbac);
            $rolEfectivo = $ctxRoles['es_evaluador'] ? 'DOC_EVAL' : $ctxRoles['rol_efectivo'];
            $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);

            $tiposPregunta = DB::table('vw_cat_tipos_pregunta')->get();
            $asignaturasQuery = DB::table('vw_cat_asignaturas')->orderBy('nombre');
            $ejesQuery = DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre');
            if ($ejesAutorizados !== null) {
                if ($ejesAutorizados === []) {
                    $asignaturasQuery->whereRaw('1 = 0');
                    $ejesQuery->whereRaw('1 = 0');
                } else {
                    $asignaturasQuery->whereIn('codigo_eje', $ejesAutorizados);
                    $ejesQuery->whereIn('codigo_eje', $ejesAutorizados);
                }
            }
            $asignaturas = $asignaturasQuery->get();
            $ejes = $ejesQuery->get();
            $areasPsi = DB::table('vw_cat_areas_vocacionales')->get();
            $tiposPsi = DB::table('vw_cat_tipos_test_psicometrico')->get();

            if ($seccion === 'psicometrico' || $seccion === 'iq') {
                $query = DB::table('vw_reactivos_psicometricos_catalogo as rp')
                    ->select(
                        'rp.clave',
                        'rp.codigo_tipo',
                        'rp.nombre_tipo',
                        'rp.codigo_area',
                        'rp.nombre_area',
                        'rp.planteamiento',
                        'rp.instrucciones',
                        'rp.ruta_imagen',
                        'rp.orden',
                        'rp.activo'
                    );

                if ($esSandbox) {
                    $query->where(function ($q): void {
                        $q->where('rp.clave', 'LIKE', 'IQDEM%')
                            ->orWhere('rp.clave', 'LIKE', 'IQSBX%')
                            ->orWhere('rp.clave', 'LIKE', 'VOCDEM%')
                            ->orWhere('rp.clave', 'LIKE', 'VOCSBX%');
                    });
                } else {
                    $query->where('rp.clave', 'NOT LIKE', 'IQDEM%')
                        ->where('rp.clave', 'NOT LIKE', 'IQSBX%')
                        ->where('rp.clave', 'NOT LIKE', 'VOCDEM%')
                        ->where('rp.clave', 'NOT LIKE', 'VOCSBX%');
                }

                if ($filtro !== '') {
                    $query->where('rp.codigo_tipo', $filtro);
                }

                if ($busqueda !== '') {
                    $query->where(function ($q) use ($busqueda) {
                        $q->where('rp.clave', 'LIKE', "%{$busqueda}%")
                          ->orWhere('rp.planteamiento', 'LIKE', "%{$busqueda}%");
                    });
                }

                $reactivos = $query->orderBy('rp.codigo_tipo')->orderBy('rp.orden')->get();

                $claves = $reactivos->pluck('clave')->filter()->values()->toArray();
                $opciones = $claves !== []
                    ? DB::table('vw_opciones_psicometricas_catalogo')
                        ->whereIn('clave_reactivo_psi', $claves)
                        ->orderBy('letra_opcion')
                        ->get()
                        ->groupBy('clave_reactivo_psi')
                    : collect();

                $resultado = $reactivos->map(function ($r) use ($opciones) {
                    $ops = $opciones->get($r->clave, collect())->map(function ($op) {
                        return [
                            'letra_opcion' => $op->letra_opcion,
                            'texto_opcion' => $op->texto_opcion,
                            'ruta_imagen' => $op->ruta_imagen,
                            'imagen_url' => $op->ruta_imagen ? asset($op->ruta_imagen) : null,
                            'es_correcta' => (bool) $op->es_correcta,
                            'valor_ponderacion' => (float) $op->valor_ponderacion,
                        ];
                    })->values();

                    return [
                        'clave' => $r->clave,
                        'seccion' => 'psicometrico',
                        'codigo_tipo' => $r->codigo_tipo,
                        'tipo_etiqueta' => $r->nombre_tipo ?? $this->nombreLegibleTipoPsi((string) $r->codigo_tipo),
                        'codigo_area' => $r->codigo_area,
                        'area_etiqueta' => $r->nombre_area,
                        'planteamiento' => $r->planteamiento,
                        'instrucciones' => $r->instrucciones,
                        'ruta_imagen' => $r->ruta_imagen,
                        'imagen_url' => $r->ruta_imagen ? asset($r->ruta_imagen) : null,
                        'activo' => (bool) $r->activo,
                        'opciones' => $ops,
                    ];
                })->values();

                return response()->json([
                    'success' => true,
                    'seccion' => $seccion,
                    'total' => $resultado->count(),
                    'tipos_pregunta' => $tiposPregunta,
                    'asignaturas' => $asignaturas,
                    'ejes' => $ejes,
                    'areas_psi' => $areasPsi,
                    'tipos_psi' => $tiposPsi,
                    'reactivos' => $resultado,
                ]);
            }

            // Sección STEM (reactivos)
            $query = DB::table('vw_reactivos_stem_catalogo as r')
                ->select(
                    'r.clave',
                    'r.codigo_asignatura',
                    'r.nombre_asignatura',
                    'r.codigo_eje',
                    'r.nombre_eje',
                    'r.planteamiento',
                    'r.ruta_imagen',
                    'r.justificacion',
                    'r.nivel_dificultad',
                    'r.codigo_tipo_pregunta',
                    'r.nombre_tipo_pregunta',
                    'r.codigo_estado',
                    'r.curp_autor',
                    'r.clave_plantel_autor',
                    'r.nombre_plantel_autor',
                    'r.codigo_subsistema_autor',
                    'r.nombre_autor'
                );

            if ($esSandbox) {
                $query->where(function ($q): void {
                    $q->where('r.clave', 'LIKE', 'READEM%')
                        ->orWhere('r.clave', 'LIKE', 'REASBX%')
                        ->orWhere('r.curp_autor', 'LIKE', 'DEMO%');
                });
            } else {
                $query->where('r.clave', 'NOT LIKE', 'READEM%')
                    ->where('r.clave', 'NOT LIKE', 'REASBX%');
            }

            if ($filtro !== '') {
                $query->where('r.codigo_eje', $filtro);
            }

            if ($ejesAutorizados !== null) {
                if ($ejesAutorizados === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('r.codigo_eje', $ejesAutorizados);
                }
            }

            $curpActor = strtoupper((string) ($user->curp ?? ''));
            $plantelActor = strtoupper(trim((string) ($user->clave_plantel_asignada ?? '')));

            $asignacionesActivas = DB::table('vw_reactivo_asignaciones_evaluador')
                ->where('es_sandbox', $esSandbox ? 1 : 0)
                ->get()
                ->keyBy(static fn (object $a): string => strtoupper(trim((string) $a->clave_reactivo)));

            if ($soloAsignados) {
                $clavesAsignadasAMi = $asignacionesActivas
                    ->filter(static fn (object $a): bool => strtoupper(trim((string) $a->curp_evaluador)) === $curpActor
                        && in_array(strtoupper(trim((string) $a->codigo_estado_revision)), ['ASIGNADO', 'EN_REVISION'], true))
                    ->keys()
                    ->values()
                    ->all();

                if ($clavesAsignadasAMi === []) {
                    $query->whereRaw('1 = 0');
                } else {
                    $query->whereIn('r.clave', $clavesAsignadasAMi);
                }
            }

            if ($busqueda !== '') {
                $query->where(function ($q) use ($busqueda) {
                    $q->where('r.clave', 'LIKE', "%{$busqueda}%")
                      ->orWhere('r.planteamiento', 'LIKE', "%{$busqueda}%");
                });
            }

            $reactivos = $query->orderByDesc('r.clave')->limit(200)->get();

            $claves = $reactivos->pluck('clave')->filter()->values()->toArray();
            $opciones = $claves !== []
                ? DB::table('vw_opciones_respuesta_stem_catalogo')
                    ->whereIn('clave_reactivo', $claves)
                    ->orderBy('letra_opcion')
                    ->get()
                    ->groupBy('clave_reactivo')
                : collect();

            $resumenEjes = [];
            foreach ($ejes as $ejeObj) {
                $codEje = strtoupper((string) ($ejeObj->codigo_eje ?? ''));
                if ($codEje === '') {
                    continue;
                }
                $resumenEjes[$codEje] = [
                    'codigo_eje' => $codEje,
                    'nombre' => (string) ($ejeObj->nombre ?? $this->nombreLegibleEje($codEje)),
                    'borr' => 0,
                    'revi' => 0,
                    'apro' => 0,
                    'obso' => 0,
                    'total' => 0,
                ];
            }

            $qConteo = DB::table('vw_reactivos_stem_catalogo as rc');
            if ($esSandbox) {
                $qConteo->where(function ($q): void {
                    $q->where('rc.clave', 'LIKE', 'READEM%')
                        ->orWhere('rc.clave', 'LIKE', 'REASBX%')
                        ->orWhere('rc.curp_autor', 'LIKE', 'DEMO%');
                });
            } else {
                $qConteo->where('rc.clave', 'NOT LIKE', 'READEM%')
                    ->where('rc.clave', 'NOT LIKE', 'REASBX%');
            }
            if ($ejesAutorizados !== null) {
                if ($ejesAutorizados === []) {
                    $qConteo->whereRaw('1 = 0');
                } else {
                    $qConteo->whereIn('rc.codigo_eje', $ejesAutorizados);
                }
            }
            $filasConteo = $qConteo->select('rc.codigo_eje', 'rc.codigo_estado', DB::raw('COUNT(*) as total'))
                ->groupBy('rc.codigo_eje', 'rc.codigo_estado')
                ->get();

            foreach ($filasConteo as $fc) {
                $codEje = strtoupper((string) ($fc->codigo_eje ?? ''));
                $est = strtolower((string) ($fc->codigo_estado ?? 'borr'));
                if (! isset($resumenEjes[$codEje])) {
                    $resumenEjes[$codEje] = [
                        'codigo_eje' => $codEje,
                        'nombre' => $this->nombreLegibleEje($codEje),
                        'borr' => 0,
                        'revi' => 0,
                        'apro' => 0,
                        'obso' => 0,
                        'total' => 0,
                    ];
                }
                if (in_array($est, ['borr', 'revi', 'apro', 'obso'], true)) {
                    $resumenEjes[$codEje][$est] += (int) $fc->total;
                }
                $resumenEjes[$codEje]['total'] += (int) $fc->total;
            }

            $estadosLabels = [
                'BORR' => 'En Redacción',
                'REVI' => 'En Revisión',
                'APRO' => 'Aprobado · Solo lectura',
                'OBSO' => 'Dado de baja',
            ];

            $esComiteAprobador = $ctxRoles['es_comite'];

            $resultado = $reactivos->map(function ($r) use ($opciones, $estadosLabels, $rolEfectivo, $ctxRoles, $curpActor, $plantelActor, $esComiteAprobador, $guard, $asignacionesActivas) {
                $ops = $opciones->get($r->clave, collect())->map(function ($op) {
                    return [
                        'letra_opcion' => $op->letra_opcion,
                        'texto_opcion' => $op->texto_opcion,
                        'ruta_imagen' => $op->ruta_imagen,
                        'imagen_url' => $op->ruta_imagen ? asset($op->ruta_imagen) : null,
                        'es_correcta' => (bool) $op->es_correcta,
                    ];
                })->values();

                $estadoCod = strtoupper((string) ($r->codigo_estado ?? 'BORR'));
                $esAprobado = ($estadoCod === 'APRO');
                $esObsoleto = ($estadoCod === 'OBSO');
                $autorCurp = strtoupper((string) ($r->curp_autor ?? ''));
                $autorPlantel = strtoupper(trim((string) ($r->clave_plantel_autor ?? '')));
                $claveUpper = strtoupper((string) $r->clave);

                $puedeEnviarRevision = ($estadoCod === 'BORR')
                    && ($autorCurp === $curpActor || $ctxRoles['es_autoridad_global']);

                $mismoAutor = ($autorCurp !== '' && $autorCurp === $curpActor);
                $mismoPlantel = ($plantelActor !== '' && $autorPlantel !== '' && $autorPlantel === $plantelActor);
                $esAmbosSandbox = $guard->esCurpDemo($curpActor)
                    && (str_starts_with($claveUpper, 'READEM') || str_starts_with($claveUpper, 'REASBX'));

                $bloqueadoPorPlantel = $ctxRoles['es_evaluador']
                    && ($mismoAutor || ($mismoPlantel && ! $esAmbosSandbox));

                $puedeAprobar = $esComiteAprobador
                    && in_array($estadoCod, ['BORR', 'REVI'], true)
                    && ! $bloqueadoPorPlantel;

                $asigObj = $asignacionesActivas->get($claveUpper);
                $asignadoAMi = $asigObj !== null
                    && strtoupper(trim((string) $asigObj->curp_evaluador)) === $curpActor
                    && in_array(strtoupper(trim((string) $asigObj->codigo_estado_revision)), ['ASIGNADO', 'EN_REVISION'], true);

                return [
                    'clave' => $r->clave,
                    'seccion' => 'stem',
                    'codigo_eje' => $r->codigo_eje,
                    'eje_etiqueta' => $r->nombre_eje ?? $this->nombreLegibleEje((string) ($r->codigo_eje ?? '')),
                    'codigo_asignatura' => $r->codigo_asignatura,
                    'asignatura_etiqueta' => $r->nombre_asignatura,
                    'planteamiento' => $r->planteamiento,
                    'justificacion' => $r->justificacion,
                    'nivel_dificultad' => $r->nivel_dificultad,
                    'codigo_tipo_pregunta' => $r->codigo_tipo_pregunta ?? 'OPC_UNI',
                    'tipo_pregunta_etiqueta' => $r->nombre_tipo_pregunta ?? 'Opción Múltiple (Respuesta Única)',
                    'requiere_evidencia_imagen' => (($r->codigo_tipo_pregunta ?? '') === 'ABI_JUS'),
                    'codigo_estado' => $estadoCod,
                    'estado_etiqueta' => $estadosLabels[$estadoCod] ?? 'En Redacción',
                    'es_solo_lectura' => $esAprobado || $esObsoleto,
                    'puede_editar' => ! $esAprobado && ! $esObsoleto,
                    'puede_enviar_revision' => $puedeEnviarRevision,
                    'puede_aprobar' => $puedeAprobar,
                    'asignado_a_mi' => $asignadoAMi,
                    'evaluador_asignado_nombre' => $asigObj?->nombre_evaluador,
                    'estado_revision_etiqueta' => $asigObj?->nombre_estado_revision,
                    'activo' => $esAprobado,
                    'ruta_imagen' => $r->ruta_imagen,
                    'imagen_url' => $r->ruta_imagen ? asset($r->ruta_imagen) : null,
                    'curp_autor' => $r->curp_autor,
                    'nombre_autor' => $r->nombre_autor ?: 'Docente Evaluador',
                    'clave_plantel_autor' => $r->clave_plantel_autor,
                    'nombre_plantel_autor' => $r->nombre_plantel_autor,
                    'codigo_subsistema_autor' => $r->codigo_subsistema_autor,
                    'opciones' => $ops,
                ];
            })->values();

            return response()->json([
                'success' => true,
                'seccion' => 'stem',
                'total' => $resultado->count(),
                'rol_actual' => $rolEfectivo,
                'ejes_autorizados' => $ejesAutorizados,
                'puede_distribuir' => $this->puedeDistribuirReactivos($request, $user),
                'puede_filtrar_asignados' => $ctxRoles['es_evaluador'],
                'resumen_ejes' => array_values($resumenEjes),
                'tipos_pregunta' => $tiposPregunta,
                'asignaturas' => $asignaturas,
                'ejes' => $ejes,
                'areas_psi' => $areasPsi,
                'tipos_psi' => $tiposPsi,
                'reactivos' => $resultado,
            ]);
        } catch (\Throwable $e) {
            return ErrorSeguro::responder(
                $e,
                'BancoReactivosController@index',
                'Ocurrió un error al cargar el banco de reactivos.',
                500
            );
        }
    }

    /**
     * Sube una imagen segura (pregunta o respuesta) y retorna su ruta relativa indestructible.
     */
    public function subirImagen(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado para subir recursos gráficos.',
            ], 403);
        }

        $request->validate([
            'imagen' => ['required', 'file', 'mimes:jpg,jpeg,png,webp,gif,svg', 'max:5120'],
            'alcance' => ['nullable', 'string', 'in:pregunta,opcion'],
        ]);

        try {
            $archivo = $request->file('imagen');
            $extension = strtolower((string) $archivo->getClientOriginalExtension());
            $subcarpeta = date('Ym');
            $alcance = (string) $request->input('alcance', 'pregunta');
            $directorioRel = "images/reactivos/{$subcarpeta}";
            $directorioAbs = public_path($directorioRel);

            if (!is_dir($directorioAbs)) {
                mkdir($directorioAbs, 0755, true);
            }

            $nombreArchivo = ($alcance === 'opcion' ? 'opt_' : 'rea_') . Str::lower(Str::random(12)) . '.' . $extension;
            if ($extension === 'svg') {
                $svgSeguro = $this->sanitizarSvgSeguro((string) file_get_contents($archivo->getRealPath()));
                if ($svgSeguro === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'El archivo SVG no contiene elementos gráficos válidos.',
                    ], 422);
                }
                file_put_contents($directorioAbs . DIRECTORY_SEPARATOR . $nombreArchivo, $svgSeguro);
            } else {
                $archivo->move($directorioAbs, $nombreArchivo);
            }

            $rutaRelativa = "{$directorioRel}/{$nombreArchivo}";

            return response()->json([
                'success' => true,
                'ruta_imagen' => $rutaRelativa,
                'imagen_url' => asset($rutaRelativa),
                'message' => 'Imagen cargada correctamente.',
            ]);
        } catch (\Throwable $e) {
            return ErrorSeguro::responder(
                $e,
                'BancoReactivosController@subirImagen',
                'No fue posible guardar la imagen seleccionada.',
                500
            );
        }
    }

    /**
     * Elabora un nuevo reactivo (STEM o Psicométrico) soportando preguntas y respuestas con texto y/o imagen.
     */
    public function crear(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Se requiere perfil académico o administrador para elaborar reactivos.',
            ], 403);
        }

        $validated = $request->validate([
            'seccion' => ['required', 'string', 'in:stem,psicometrico,iq'],
            'planteamiento' => ['nullable', 'string', 'max:10000'],
            'ruta_imagen' => ['nullable', 'string', 'max:255'],
            'justificacion' => ['nullable', 'string', 'max:5000'],
            'instrucciones' => ['nullable', 'string', 'max:255'],
            'codigo_asignatura' => ['nullable', 'string', 'max:20'],
            'codigo_tipo_pregunta' => ['nullable', 'string', 'max:20'],
            'codigo_tipo' => ['nullable', 'string', 'max:20'],
            'codigo_area' => ['nullable', 'string', 'max:20'],
            'nivel_dificultad' => ['nullable', 'integer', 'min:1', 'max:5'],
            'activo' => ['nullable', 'boolean'],
            'opciones' => ['required', 'array', 'min:2'],
        ]);

        $planteamiento = $this->limpiarHtmlSeguro((string) ($validated['planteamiento'] ?? ''));
        $rutaImagen = !empty($validated['ruta_imagen']) ? trim((string) $validated['ruta_imagen']) : null;

        if ($planteamiento === '' && $rutaImagen === null) {
            return response()->json([
                'success' => false,
                'message' => 'El planteamiento de la pregunta debe incluir texto o una imagen adjunta.',
            ], 422);
        }

        $opcionesValidas = $this->normalizarYValidarOpciones($request->input('opciones', []));
        if ($opcionesValidas === null) {
            return response()->json([
                'success' => false,
                'message' => 'Cada opción de respuesta debe contener texto o una imagen adjunta.',
            ], 422);
        }

        try {
            $seccion = $validated['seccion'];
            $activo = $request->boolean('activo', true);
            $guard = app(SandboxGuardService::class);
            $esSandbox = $guard->esSandboxActivo($request, $user);

            if ($seccion === 'psicometrico' || $seccion === 'iq') {
                $codigoTipo = trim((string) ($validated['codigo_tipo'] ?? 'IQ_LOGICO'));
                $prefijoBase = str_contains($codigoTipo, 'RIASEC') || str_contains($codigoTipo, 'VOC') ? 'VOC' : 'IQ';
                $clave = $esSandbox
                    ? $prefijoBase . 'SBX-' . strtoupper(Str::random(7))
                    : $prefijoBase . '-' . strtoupper(Str::random(6));
                $codigoArea = ($prefijoBase === 'VOC') ? ($validated['codigo_area'] ?? 'I_INVESTIGATIVO') : ($validated['codigo_area'] ?? null);

                DB::statement(
                    'CALL sp_crear_reactivo_psicometrico(?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        $clave,
                        $codigoTipo,
                        $codigoArea,
                        $planteamiento,
                        $validated['instrucciones'] ?? null,
                        $rutaImagen,
                        0,
                        $activo ? 1 : 0,
                    ]
                );

                if ($esSandbox) {
                    $guard->registrarArtefacto('REACTIVO_PSI', $clave, (string) ($user?->curp ?? ''));
                }

                foreach ($opcionesValidas as $op) {
                    DB::statement(
                        'CALL sp_actualizar_opcion_psicometrica(?, ?, ?, ?, ?, ?)',
                        [
                            $clave,
                            $op['letra_opcion'],
                            $op['texto_opcion'],
                            $op['ruta_imagen'],
                            $op['es_correcta'] ? 1 : 0,
                            $op['valor_ponderacion'],
                        ]
                    );
                }
            } else {
                $codigoAsignatura = trim((string) ($validated['codigo_asignatura'] ?? 'MAT_ALG'));
                $rbac = app(RbacAutorizacionService::class);
                $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));
                $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);

                $asignaturaRow = DB::table('vw_cat_asignaturas')
                    ->where('codigo_asignatura', $codigoAsignatura)
                    ->first(['codigo_asignatura', 'codigo_eje']);

                if (! $asignaturaRow) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La asignatura seleccionada no existe o no se encuentra disponible.',
                    ], 422);
                }

                $ejeAsignatura = strtoupper(trim((string) ($asignaturaRow->codigo_eje ?? '')));
                if ($ejesAutorizados !== null && ($ejesAutorizados === [] || ! in_array($ejeAsignatura, $ejesAutorizados, true))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Acceso denegado: no cuentas con autorización para elaborar reactivos en este eje temático.',
                    ], 403);
                }

                $prefijoAsig = preg_replace('/[^A-Z0-9]/', '', strtoupper(substr($codigoAsignatura, 0, 5))) ?: 'STEM';
                $clave = $esSandbox
                    ? 'REASBX-' . strtoupper(substr($prefijoAsig, 0, 4)) . '-' . strtoupper(Str::random(6))
                    : 'REA-' . $prefijoAsig . '-' . strtoupper(Str::random(5));

                $estadoSolicitado = strtoupper(trim((string) $request->input('codigo_estado', 'BORR')));
                $ctxRoles = $this->resolverContextoRolesBanco($user, $rbac);
                $esComite = $ctxRoles['es_comite'];
                $estadoInicialStem = ($esComite && $estadoSolicitado === 'REVI') ? 'REVI' : 'BORR';

                DB::transaction(function () use ($clave, $codigoAsignatura, $user, $esSandbox, $planteamiento, $rutaImagen, $validated, $estadoInicialStem, $opcionesValidas, $guard): void {
                    DB::statement(
                        'CALL sp_crear_reactivo_stem(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                        [
                            $clave,
                            $codigoAsignatura,
                            (string) ($user?->curp ?? ''),
                            (string) ($user?->clave_plantel_asignada ?? ($esSandbox ? SandboxGuardService::PLANTEL_DEMO_PRINCIPAL : '')),
                            '',
                            $planteamiento,
                            $rutaImagen,
                            $this->limpiarHtmlSeguro((string) ($validated['justificacion'] ?? '')) ?: null,
                            (int) ($validated['nivel_dificultad'] ?? 2),
                            $validated['codigo_tipo_pregunta'] ?? 'OPC_UNI',
                            $estadoInicialStem,
                        ]
                    );

                    if ($esSandbox) {
                        $guard->registrarArtefacto('REACTIVO_STEM', $clave, (string) ($user?->curp ?? ''));
                    }

                    foreach ($opcionesValidas as $op) {
                        DB::statement(
                            'CALL sp_actualizar_opcion_respuesta_stem(?, ?, ?, ?, ?)',
                            [
                                $clave,
                                $op['letra_opcion'],
                                $op['texto_opcion'],
                                $op['ruta_imagen'],
                                $op['es_correcta'] ? 1 : 0,
                            ]
                        );
                    }
                });
            }

            $tablaAfectada = ($seccion === 'stem') ? 'reactivos' : 'reactivos_psicometricos';
            app(AuditoriaAtomicaService::class)->registrarEvento(
                $tablaAfectada,
                'INSERT',
                $clave,
                $user?->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Elaboración de nuevo reactivo «{$clave}» ({$seccion}) con soporte multimedia",
                [
                    ['nombre_campo' => 'planteamiento', 'valor_anterior' => null, 'valor_nuevo' => $planteamiento],
                    ['nombre_campo' => 'ruta_imagen', 'valor_anterior' => null, 'valor_nuevo' => $rutaImagen],
                ]
            );

            return response()->json([
                'success' => true,
                'clave' => $clave,
                'codigo_estado' => $seccion === 'stem' ? ($estadoInicialStem ?? 'BORR') : null,
                'message' => "Reactivo {$clave} elaborado y guardado correctamente en el banco oficial.",
            ], 201);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'BancoReactivosController@crear',
                'No fue posible registrar el nuevo reactivo en este momento.',
                500
            );
        }
    }

    /**
     * Edición en caliente: actualiza en tiempo real texto, ponderación, imagen y opciones de un reactivo.
     */
    public function actualizar(Request $request, string $clave): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: no cuentas con permisos académicos para editar reactivos.',
            ], 403);
        }

        $request->validate([
            'seccion' => ['required', 'string', 'in:stem,psicometrico,iq'],
            'planteamiento' => ['nullable', 'string', 'max:10000'],
            'ruta_imagen' => ['nullable', 'string', 'max:255'],
            'activo' => ['nullable', 'boolean'],
            'opciones' => ['nullable', 'array'],
        ]);

        $guard = app(SandboxGuardService::class);
        $seccionReq = (string) $request->input('seccion', 'stem');
        if ($guard->esSandboxActivo($request, $user) && !$guard->esReactivoSandbox($seccionReq, $clave)) {
            return $guard->respuestaAislamiento('Operación bloqueada en Sandbox: solo puedes editar reactivos vinculados a datos Demo.');
        }

        $planteamiento = $this->limpiarHtmlSeguro((string) $request->input('planteamiento', ''));
        $rutaImagen = $request->filled('ruta_imagen') ? trim((string) $request->input('ruta_imagen')) : null;

        if ($planteamiento === '' && $rutaImagen === null) {
            return response()->json([
                'success' => false,
                'message' => 'El planteamiento debe incluir texto o una imagen adjunta.',
            ], 422);
        }

        $opcionesValidas = null;
        if ($request->has('opciones') && is_array($request->input('opciones'))) {
            $opcionesValidas = $this->normalizarYValidarOpciones($request->input('opciones'));
            if ($opcionesValidas === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Cada opción de respuesta debe contener texto o una imagen adjunta.',
                ], 422);
            }
        }

        try {
            $seccion = (string) $request->input('seccion');
            $activo = $request->boolean('activo', true);
            $reactivoAnterior = null;

            if ($seccion === 'psicometrico' || $seccion === 'iq') {
                $reactivoAnterior = DB::table('vw_reactivos_psicometricos_catalogo')
                    ->where('clave', $clave)
                    ->first();

                if (!$reactivoAnterior) {
                    return response()->json(['success' => false, 'message' => 'Reactivo psicométrico no encontrado.'], 404);
                }

                DB::transaction(function () use ($clave, $planteamiento, $request, $rutaImagen, $activo, $opcionesValidas): void {
                    DB::statement(
                        'CALL sp_actualizar_reactivo_psicometrico(?, ?, ?, ?, ?)',
                        [
                            $clave,
                            $planteamiento,
                            $request->input('instrucciones'),
                            $rutaImagen,
                            $activo ? 1 : 0,
                        ]
                    );

                    if (is_array($opcionesValidas) && $opcionesValidas !== []) {
                        $letrasConservar = [];
                        foreach ($opcionesValidas as $op) {
                            $letrasConservar[] = $op['letra_opcion'];
                            DB::statement(
                                'CALL sp_actualizar_opcion_psicometrica(?, ?, ?, ?, ?, ?)',
                                [
                                    $clave,
                                    $op['letra_opcion'],
                                    $op['texto_opcion'],
                                    $op['ruta_imagen'],
                                    $op['es_correcta'] ? 1 : 0,
                                    $op['valor_ponderacion'],
                                ]
                            );
                        }
                        DB::statement('CALL sp_limpiar_opciones_sobrantes_psi(?, ?)', [
                            $clave,
                            implode(',', $letrasConservar),
                        ]);
                    }
                });
            } else {
                $reactivoAnterior = DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->first();
                if (!$reactivoAnterior) {
                    return response()->json(['success' => false, 'message' => 'Reactivo STEM no encontrado.'], 404);
                }

                $rbac = app(RbacAutorizacionService::class);
                $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));
                $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);
                $ejeReactivo = strtoupper(trim((string) ($reactivoAnterior->codigo_eje ?? '')));
                if ($ejesAutorizados !== null && ($ejesAutorizados === [] || ! in_array($ejeReactivo, $ejesAutorizados, true))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Acceso denegado: no tienes autorización para modificar reactivos de este eje temático.',
                    ], 403);
                }

                $estadoActual = strtoupper((string) ($reactivoAnterior->codigo_estado ?? 'BORR'));
                if ($estadoActual === 'APRO') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este reactivo ya fue aprobado o validado; su edición está cerrada permanentemente.',
                    ], 403);
                }

                if ($estadoActual === 'OBSO') {
                    return response()->json([
                        'success' => false,
                        'message' => 'Este reactivo fue dado de baja y no puede modificarse.',
                    ], 403);
                }

                $estadoPreservado = in_array($estadoActual, ['BORR', 'REVI'], true) ? $estadoActual : 'BORR';

                $nivelDificultadRaw = $request->input('nivel_dificultad', 2);
                $nivelDificultad = is_numeric($nivelDificultadRaw)
                    ? (int) $nivelDificultadRaw
                    : match (strtoupper((string) $nivelDificultadRaw)) {
                        'BAJO', 'FACIL', 'FÁCIL' => 1,
                        'ALTO', 'DIFICIL', 'DIFÍCIL' => 3,
                        default => 2,
                    };

                $codigoTipoPregunta = (string) $request->input('codigo_tipo_pregunta', 'OPC_UNI');
                $justificacionLimpia = $this->limpiarHtmlSeguro((string) $request->input('justificacion', '')) ?: null;

                DB::transaction(function () use ($clave, $planteamiento, $rutaImagen, $justificacionLimpia, $nivelDificultad, $estadoPreservado, $codigoTipoPregunta, $opcionesValidas): void {
                    DB::statement(
                        'CALL sp_actualizar_reactivo_stem(?, ?, ?, ?, ?, ?, ?)',
                        [
                            $clave,
                            $planteamiento,
                            $rutaImagen,
                            $justificacionLimpia,
                            $nivelDificultad,
                            $estadoPreservado,
                            $codigoTipoPregunta,
                        ]
                    );

                    if (is_array($opcionesValidas) && $opcionesValidas !== []) {
                        $letrasConservar = [];
                        foreach ($opcionesValidas as $op) {
                            $letrasConservar[] = $op['letra_opcion'];
                            DB::statement(
                                'CALL sp_actualizar_opcion_respuesta_stem(?, ?, ?, ?, ?)',
                                [
                                    $clave,
                                    $op['letra_opcion'],
                                    $op['texto_opcion'],
                                    $op['ruta_imagen'],
                                    $op['es_correcta'] ? 1 : 0,
                                ]
                            );
                        }
                        DB::statement('CALL sp_limpiar_opciones_sobrantes_stem(?, ?)', [
                            $clave,
                            implode(',', $letrasConservar),
                        ]);
                    }
                });
            }

            $tablaAfectada = ($seccion === 'stem') ? 'reactivos' : 'reactivos_psicometricos';
            $curpActor = $user?->curp;
            $userAgent = substr((string) $request->userAgent(), 0, 255);

            $valoresNuevos = ($seccion === 'stem')
                ? [
                    'planteamiento' => $planteamiento,
                    'ruta_imagen' => $rutaImagen,
                    'codigo_estado' => $estadoPreservado ?? 'BORR',
                ]
                : [
                    'planteamiento' => $planteamiento,
                    'ruta_imagen' => $rutaImagen,
                    'activo' => $activo ? 1 : 0,
                ];

            $camposCambiados = [];
            foreach ($valoresNuevos as $nombreCampo => $valorNuevo) {
                $valorAnterior = $reactivoAnterior?->{$nombreCampo} ?? null;

                if ((string) $valorAnterior !== (string) $valorNuevo) {
                    $camposCambiados[] = [
                        'nombre_campo' => $nombreCampo,
                        'valor_anterior' => $valorAnterior,
                        'valor_nuevo' => $valorNuevo,
                    ];
                }
            }

            try {
                $hashLegacy = hash('sha256', implode('|', [
                    $clave,
                    $seccion,
                    $planteamiento,
                    (string) $activo,
                    (string) ($curpActor ?? 'SISTEMA'),
                    now()->toIso8601String(),
                ]));

                DB::statement(
                    'CALL sp_registrar_bitacora_auditoria_legacy(?, ?, ?, ?, ?, ?, ?, ?)',
                    [
                        (string) Str::uuid(),
                        $hashLegacy,
                        $tablaAfectada,
                        'EDICION_REACTIVO_CALIENTE',
                        $clave,
                        $clave,
                        "Edición en caliente del reactivo «{$clave}» ({$seccion}); activo=" . ($activo ? '1' : '0'),
                        $request->ip(),
                    ]
                );
            } catch (\Throwable) {
                // La compatibilidad legacy es best-effort; la auditoría atómica es obligatoria.
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                $tablaAfectada,
                'UPDATE',
                $clave,
                $curpActor,
                $request->ip(),
                $userAgent,
                "Edición en caliente del reactivo «{$clave}» ({$seccion})",
                $camposCambiados
            );

            return response()->json([
                'success' => true,
                'message' => "Reactivo {$clave} actualizado exitosamente en caliente.",
                'clave' => $clave,
            ]);
        } catch (\Throwable $e) {
            $statusSql = $this->extraerCodigoHttpSql($e->getMessage(), 500);
            if ($statusSql !== 500) {
                return response()->json([
                    'success' => false,
                    'message' => $this->limpiarMensajeSql($e->getMessage()),
                ], $statusSql);
            }

            return ErrorSeguro::responder(
                $e,
                "BancoReactivosController@actualizar({$clave})",
                'No fue posible guardar las modificaciones del reactivo.',
                500
            );
        }
    }

    /**
     * Valida y normaliza opciones verificando que cada una cuente con texto o imagen.
     *
     * @param array<int, mixed> $opcionesRaw
     * @return array<int, array<string, mixed>>|null
     */
    protected function normalizarYValidarOpciones(array $opcionesRaw): ?array
    {
        $resultado = [];
        foreach ($opcionesRaw as $op) {
            if (!is_array($op) || empty($op['letra_opcion'])) {
                continue;
            }
            $texto = $this->limpiarHtmlSeguro((string) ($op['texto_opcion'] ?? ''));
            $ruta = !empty($op['ruta_imagen']) ? trim((string) $op['ruta_imagen']) : null;
            if ($texto === '' && $ruta === null) {
                return null;
            }
            $resultado[] = [
                'letra_opcion' => strtoupper(substr(trim((string) $op['letra_opcion']), 0, 1)),
                'texto_opcion' => $texto,
                'ruta_imagen' => $ruta,
                'es_correcta' => !empty($op['es_correcta']),
                'valor_ponderacion' => isset($op['valor_ponderacion']) ? (float) $op['valor_ponderacion'] : 0.0,
            ];
        }

        return $resultado;
    }

    /**
     * Sanitiza contenido HTML enriquecido preservando etiquetas seguras y fórmulas LaTeX ($...$).
     */
    protected function limpiarHtmlSeguro(string $html): string
    {
        $limpio = trim($html);
        if ($limpio === '') {
            return '';
        }

        // Remover completamente bloques peligrosos con su contenido
        $limpio = (string) preg_replace('#<\s*(script|style|iframe|object|embed|svg|math|form|input|textarea|button|meta|link)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $limpio);
        $limpio = (string) preg_replace('#<\s*(script|style|iframe|object|embed|svg|form|input|meta|link)\b[^>]*\/?>#is', '', $limpio);

        // Remover manejadores inline on*= y URLs javascript:/data:text/html
        $limpio = (string) preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $limpio);
        $limpio = (string) preg_replace('/\s+(?:href|src|action)\s*=\s*(?:"\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"]*"|\'\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^\']*\'|(?:javascript|vbscript):[^\s>]+)/i', '', $limpio);

        // Permitir solo etiquetas tipográficas, tablas y listas seguras (si existen etiquetas HTML)
        $etiquetasPermitidas = ['strong', 'b', 'em', 'i', 'u', 'sup', 'sub', 'ul', 'ol', 'li', 'br', 'p', 'span', 'code', 'pre', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
        $limpio = (string) preg_replace_callback('/<\/?([a-z0-9]+)(?:\s+[^>]*)?>/i', static function (array $m) use ($etiquetasPermitidas): string {
            $tag = strtolower($m[1]);
            $full = $m[0];
            if (!in_array($tag, $etiquetasPermitidas, true)) {
                return '';
            }
            if (str_starts_with($full, '</')) {
                return "</{$tag}>";
            }
            if ($tag === 'br') {
                return '<br>';
            }

            return "<{$tag}>";
        }, $limpio);

        return trim($limpio);
    }

    /**
     * Conmuta el estado activo/inactivo de una pregunta.
     */
    public function conmutarEstado(Request $request, string $clave): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado.',
            ], 403);
        }

        $seccion = (string) $request->query('seccion', 'stem');
        $guard = app(SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user) && !$guard->esReactivoSandbox($seccion, $clave)) {
            return $guard->respuestaAislamiento('Operación bloqueada en Sandbox: solo puedes cambiar el estado de reactivos Demo.');
        }

        try {
            $nuevoActivo = false;
            $nuevoEstado = null;

            if ($seccion === 'psicometrico' || $seccion === 'iq') {
                $filas = DB::select('CALL sp_conmutar_estado_reactivo_psicometrico(?)', [$clave]);
                $nuevoActivo = (bool) ($filas[0]->nuevo_activo ?? 0);
            } else {
                $actual = DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->first();
                if (! $actual) {
                    return response()->json(['success' => false, 'message' => 'Reactivo STEM no encontrado.'], 404);
                }

                $rbac = app(RbacAutorizacionService::class);
                $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));
                $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);
                $ejeActual = strtoupper(trim((string) ($actual->codigo_eje ?? '')));
                if ($ejesAutorizados !== null && ($ejesAutorizados === [] || ! in_array($ejeActual, $ejesAutorizados, true))) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Acceso denegado: no tienes autorización para modificar el estatus de reactivos en este eje temático.',
                    ], 403);
                }

                if (strtoupper((string) ($actual->codigo_estado ?? '')) === 'OBSO') {
                    return response()->json([
                        'success' => false,
                        'message' => 'No se permite reabrir o aprobar un reactivo mediante conmutación directa.',
                    ], 403);
                }

                $filas = DB::select('CALL sp_conmutar_estado_reactivo_stem(?)', [$clave]);
                $nuevoEstado = strtoupper((string) ($filas[0]->nuevo_estado ?? 'OBSO'));
                $nuevoActivo = ($nuevoEstado === 'APRO');

                if ($nuevoEstado === 'OBSO') {
                    try {
                        app(DistribuidorReactivosEvaluadoresService::class)->actualizarEstadoAsignacion(
                            $clave,
                            'REASIGNADO',
                            (string) ($user->curp ?? ''),
                            'Reactivo dado de baja.'
                        );
                    } catch (\Throwable) {
                    }
                }
            }

            $etiquetasEstados = [
                'BORR' => 'En Redacción',
                'REVI' => 'En Revisión',
                'APRO' => 'Aprobado',
                'OBSO' => 'Dado de baja',
            ];

            return response()->json([
                'success' => true,
                'clave' => $clave,
                'codigo_estado' => $nuevoEstado,
                'activo' => $nuevoActivo,
                'message' => $nuevoEstado !== null
                    ? "Estatus del reactivo {$clave} actualizado a «" . ($etiquetasEstados[$nuevoEstado] ?? 'Actualizado') . '».'
                    : "Estatus del reactivo {$clave} cambiado a " . ($nuevoActivo ? 'Activo' : 'Deshabilitado') . '.',
            ]);
        } catch (\Throwable $e) {
            $statusSql = $this->extraerCodigoHttpSql($e->getMessage(), 500);
            if ($statusSql !== 500) {
                return response()->json([
                    'success' => false,
                    'message' => $this->limpiarMensajeSql($e->getMessage()),
                ], $statusSql);
            }

            return ErrorSeguro::responder(
                $e,
                'BancoReactivosController@conmutarEstado',
                'Error al actualizar el estatus del reactivo.',
                500
            );
        }
    }

    /**
     * Transiciona de forma controlada el estado editorial de un reactivo STEM (BORR -> REVI -> APRO / OBSO).
     */
    public function transicionarEstado(Request $request, string $clave): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado para gestionar estados de reactivos.'], 403);
        }

        $validated = $request->validate([
            'nuevo_estado' => ['required', 'string', 'in:BORR,REVI,APRO,OBSO'],
        ]);

        $guard = app(SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user) && ! $guard->esReactivoSandbox('stem', $clave)) {
            return $guard->respuestaAislamiento('Operación bloqueada en entorno de demostración: solo puedes transicionar reactivos Demo.');
        }

        $reactivo = DB::table('vw_reactivos_stem_catalogo')->where('clave', $clave)->first();
        if (! $reactivo) {
            return response()->json(['success' => false, 'message' => 'El reactivo solicitado no existe.'], 404);
        }

        $nuevoEstado = strtoupper(trim($validated['nuevo_estado']));
        $estadoActual = strtoupper((string) ($reactivo->codigo_estado ?? 'BORR'));

        $rbac = app(RbacAutorizacionService::class);
        $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));
        $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);
        $ejeReactivo = strtoupper(trim((string) ($reactivo->codigo_eje ?? '')));
        if ($ejesAutorizados !== null && ($ejesAutorizados === [] || ! in_array($ejeReactivo, $ejesAutorizados, true))) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: no cuentas con autorización sobre el eje temático de este reactivo.',
            ], 403);
        }

        $curpActor = strtoupper((string) ($user->curp ?? ''));
        $plantelActor = strtoupper(trim((string) ($user->clave_plantel_asignada ?? '')));
        $curpAutor = strtoupper((string) ($reactivo->curp_autor ?? ''));
        $plantelAutor = strtoupper(trim((string) ($reactivo->clave_plantel_autor ?? '')));

        $ctxRoles = $this->resolverContextoRolesBanco($user, $rbac);
        $esAutoridadComite = $ctxRoles['es_comite'];

        if ($nuevoEstado === 'APRO') {
            if (! $esAutoridadComite) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo el comité académico o evaluadores autorizados pueden aprobar reactivos.',
                ], 403);
            }

            if ($ctxRoles['es_evaluador']) {
                $mismoAutor = ($curpAutor !== '' && $curpAutor === $curpActor);
                $mismoPlantel = ($plantelActor !== '' && $plantelAutor !== '' && $plantelActor === $plantelAutor);
                $claveUpper = strtoupper($clave);
                $esAmbosSandbox = $guard->esCurpDemo($curpActor)
                    && (str_starts_with($claveUpper, 'READEM') || str_starts_with($claveUpper, 'REASBX'));

                if ($mismoAutor) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Por regla de imparcialidad académica, no puedes aprobar tus propios reactivos.',
                    ], 403);
                }

                if ($mismoPlantel && ! $esAmbosSandbox) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Por regla de imparcialidad y exclusión por plantel, no puedes aprobar reactivos de tu mismo plantel.',
                    ], 403);
                }
            }
        } elseif ($nuevoEstado === 'REVI') {
            if (! $esAutoridadComite && $curpAutor !== $curpActor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo el autor o el comité académico puede enviar este reactivo a revisión.',
                ], 403);
            }
        } elseif ($nuevoEstado === 'OBSO') {
            if ($estadoActual === 'APRO' && ! $esAutoridadComite) {
                return response()->json([
                    'success' => false,
                    'message' => 'Solo una autoridad académica o comité puede dar de baja un reactivo ya aprobado.',
                ], 403);
            }
            if (! $esAutoridadComite && $curpAutor !== $curpActor) {
                return response()->json([
                    'success' => false,
                    'message' => 'No tienes permiso para dar de baja reactivos de otro autor.',
                ], 403);
            }
        } elseif ($nuevoEstado === 'BORR' && ! $esAutoridadComite) {
            return response()->json([
                'success' => false,
                'message' => 'Solo el comité académico puede devolver un reactivo en revisión a redacción.',
            ], 403);
        }

        try {
            $filas = DB::select('CALL sp_transicionar_estado_reactivo_stem(?, ?, ?)', [
                $clave,
                $nuevoEstado,
                (string) ($user->curp ?? ''),
            ]);
            $estadoFinal = strtoupper((string) ($filas[0]->nuevo_estado ?? $nuevoEstado));

            $estadoAsignacionMap = [
                'APRO' => 'APROBADO',
                'BORR' => 'RECHAZADO',
                'OBSO' => 'REASIGNADO',
            ];
            if (isset($estadoAsignacionMap[$estadoFinal])) {
                try {
                    app(DistribuidorReactivosEvaluadoresService::class)->actualizarEstadoAsignacion(
                        $clave,
                        $estadoAsignacionMap[$estadoFinal],
                        (string) ($user->curp ?? ''),
                        'Transición editorial del reactivo.'
                    );
                } catch (\Throwable) {
                    // Best-effort cuando el reactivo no tenía asignación vigente
                }
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'reactivos',
                'UPDATE',
                $clave,
                $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Transición de estado del reactivo «{$clave}»: {$estadoActual} -> {$estadoFinal}",
                [
                    ['nombre_campo' => 'codigo_estado', 'valor_anterior' => $estadoActual, 'valor_nuevo' => $estadoFinal],
                ]
            );

            $etiquetas = [
                'BORR' => 'En Redacción',
                'REVI' => 'En Revisión',
                'APRO' => 'Aprobado',
                'OBSO' => 'Dado de baja',
            ];

            return response()->json([
                'success' => true,
                'clave' => $clave,
                'codigo_estado' => $estadoFinal,
                'activo' => ($estadoFinal === 'APRO'),
                'message' => "El reactivo {$clave} pasó a estado «" . ($etiquetas[$estadoFinal] ?? 'Actualizado') . '».',
            ]);
        } catch (\Throwable $e) {
            $statusSql = $this->extraerCodigoHttpSql($e->getMessage(), 422);

            return response()->json([
                'success' => false,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ], $statusSql);
        }
    }

    /**
     * Ejecuta el reparto equitativo 1 a 1 de reactivos pendientes entre evaluadores por eje.
     */
    public function distribuirEquitativamente(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        if (! $this->puedeDistribuirReactivos($request, $user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: solo administración académica o coordinación autorizada puede distribuir reactivos entre evaluadores.',
            ], 403);
        }

        $validated = $request->validate([
            'codigo_eje'         => ['nullable', 'string', 'max:20'],
            'incluir_borradores' => ['nullable', 'boolean'],
        ]);

        try {
            $guard = app(SandboxGuardService::class);
            $soloSandbox = $guard->esSandboxActivo($request, $user);
            $codigoEje = strtoupper(trim((string) ($validated['codigo_eje'] ?? '')));
            $incluirBorradores = (bool) ($validated['incluir_borradores'] ?? false);
            $servicio = app(DistribuidorReactivosEvaluadoresService::class);
            $ip = $request->ip();
            $ua = substr((string) $request->userAgent(), 0, 255);

            if ($codigoEje !== '' && $codigoEje !== 'TODOS') {
                $res = $servicio->distribuirPorEje(
                    $codigoEje,
                    $soloSandbox,
                    $user->curp,
                    $incluirBorradores,
                    $ip,
                    $ua
                );

                return response()->json([
                    'success'      => true,
                    'solo_sandbox' => $soloSandbox,
                    'resumen'      => $res,
                    'message'      => $res['asignados_nuevos'] > 0
                        ? "Se distribuyeron {$res['asignados_nuevos']} reactivo(s) de {$res['nombre_eje']} de manera equitativa entre {$res['total_evaluadores']} evaluador(es)."
                        : ($res['total_evaluadores'] === 0
                            ? "No hay evaluadores activos asignados en {$res['nombre_eje']}."
                            : "No había reactivos nuevos pendientes de asignar en {$res['nombre_eje']}."),
                ], 200);
            }

            $resGlobal = $servicio->distribuirTodosLosEjes(
                $soloSandbox,
                $user->curp,
                $incluirBorradores,
                $ip,
                $ua
            );

            return response()->json([
                'success'      => true,
                'solo_sandbox' => $soloSandbox,
                'resumen'      => $resGlobal,
                'message'      => $resGlobal['total_asignados_nuevos'] > 0
                    ? "Distribución equitativa completada: {$resGlobal['total_asignados_nuevos']} reactivo(s) asignado(s) en {$resGlobal['ejes_procesados']} ejes."
                    : 'Distribución revisada: no se encontraron reactivos pendientes nuevos por asignar.',
            ], 200);
        } catch (\Throwable $e) {
            $statusSql = $this->extraerCodigoHttpSql($e->getMessage(), 500);
            if ($statusSql !== 500) {
                return response()->json([
                    'success' => false,
                    'message' => $this->limpiarMensajeSql($e->getMessage()),
                ], $statusSql);
            }

            return ErrorSeguro::responder(
                $e,
                'BancoReactivosController@distribuirEquitativamente',
                'No fue posible completar la distribución equitativa de reactivos.',
                $e instanceof \DomainException ? 422 : 500
            );
        }
    }

    /**
     * Devuelve el resumen de carga vigente asignada por eje y por evaluador.
     */
    public function resumenDistribucion(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        if (! $this->tienePermisoEdicion($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado para consultar la distribución de reactivos.',
            ], 403);
        }

        $validated = $request->validate([
            'codigo_eje' => ['nullable', 'string', 'max:20'],
        ]);

        try {
            $guard = app(SandboxGuardService::class);
            $rbac = app(RbacAutorizacionService::class);
            $soloSandbox = $guard->esSandboxActivo($request, $user);
            $ctxRoles = $this->resolverContextoRolesBanco($user, $rbac);
            $rolEfectivo = $ctxRoles['rol_efectivo'];
            $ejesAutorizados = $this->obtenerEjesAutorizadosSiAplica($user, $rolEfectivo);
            $curpEval = $ctxRoles['es_evaluador'] ? (string) $user->curp : null;

            $resumen = app(DistribuidorReactivosEvaluadoresService::class)->obtenerResumenDistribucion(
                $validated['codigo_eje'] ?? null,
                $soloSandbox,
                $ejesAutorizados,
                $curpEval
            );

            return response()->json([
                'success'          => true,
                'solo_sandbox'     => $soloSandbox,
                'puede_distribuir' => $this->puedeDistribuirReactivos($request, $user),
                'ejes'             => $resumen['ejes'],
                'evaluadores'      => $resumen['evaluadores'],
                'asignaciones'     => $resumen['asignaciones'],
                'totales'          => $resumen['totales'],
            ], 200);
        } catch (\Throwable $e) {
            return ErrorSeguro::responder(
                $e,
                'BancoReactivosController@resumenDistribucion',
                'No fue posible consultar el resumen de distribución de reactivos.',
                500
            );
        }
    }

    /**
     * Sanitiza un archivo SVG eliminando bloques script, objetos embebidos, atributos on* y URLs ejecutables.
     */
    protected function sanitizarSvgSeguro(string $svgRaw): string
    {
        $limpio = trim($svgRaw);
        if ($limpio === '' || stripos($limpio, '<svg') === false) {
            return '';
        }

        $limpio = (string) preg_replace('#<\s*(script|foreignObject|iframe|object|embed|meta|link)\b[^>]*>.*?<\s*/\s*\1\s*>#is', '', $limpio);
        $limpio = (string) preg_replace('#<\s*(script|foreignObject|iframe|object|embed|meta|link)\b[^>]*\/?>#is', '', $limpio);
        $limpio = (string) preg_replace('/\s+on[a-z0-9_-]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $limpio);
        $limpio = (string) preg_replace('/\s+(?:href|xlink:href|src)\s*=\s*(?:"\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^"]*"|\'\s*(?:javascript|vbscript|data\s*:\s*text\/html)[^\']*\'|(?:javascript|vbscript):[^\s>]+)/i', '', $limpio);

        return trim($limpio);
    }

    protected function extraerCodigoHttpSql(string $mensaje, int $default = 422): int
    {
        if (preg_match('/1644\s+\[(403|404|409|422)\]/i', $mensaje, $matches)) {
            $code = (int) $matches[1];

            return $code === 409 ? 422 : $code;
        }

        return $default;
    }

    protected function limpiarMensajeSql(string $mensaje): string
    {
        if (preg_match('/1644\s+(?:\[(?:403|404|409|422)\]\s*)?(.+?)(\s+\(Connection:|$)/i', $mensaje, $matches)) {
            return trim($matches[1]);
        }

        return 'No fue posible completar la operación sobre el reactivo.';
    }

    /**
     * Verifica si el usuario cuenta con permisos de edición o elaboración de reactivos.
     */
    protected function tienePermisoEdicion(?User $user): bool
    {
        if (! $user) {
            return false;
        }

        return app(RbacAutorizacionService::class)->puedeAnalizarBancoReactivos($user);
    }

    /**
     * Determina si el usuario está facultado para ejecutar el reparto equitativo de reactivos.
     */
    protected function puedeDistribuirReactivos(Request $request, ?User $user): bool
    {
        if (! $user) {
            return false;
        }

        $rbac = app(RbacAutorizacionService::class);
        $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));

        if (in_array($rolEfectivo, ['DOC_ASESOR', 'DOC_ORIENT', 'DOC_EVAL', 'DOC_EMS', 'ALUM', 'INVITADO'], true)) {
            return false;
        }

        if (
            ($rbac->esUsuarioRealSuperAdmin($user) && ! $rbac->estaEnModoSimulacion())
            || in_array($rolEfectivo, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'COMITE_CB'], true)
        ) {
            return true;
        }

        return in_array($rolEfectivo, ['DIR_EMS', 'COORD_EMS'], true)
            && app(SandboxGuardService::class)->esSandboxActivo($request, $user);
    }

    /**
     * Resuelve los roles activos reales en el Banco respetando Modo Simulación.
     *
     * @return array{rol_efectivo: string, roles_activos: array<int, string>, es_autoridad_global: bool, es_comite: bool, es_evaluador: bool}
     */
    protected function resolverContextoRolesBanco(User $user, RbacAutorizacionService $rbac): array
    {
        $rolEfectivo = strtoupper((string) $rbac->obtenerRolEfectivo($user));
        $rolesActivos = $rbac->estaEnModoSimulacion()
            ? [$rolEfectivo]
            : array_values(array_unique(array_merge(
                [$rolEfectivo],
                $rbac->obtenerRolesActivosUsuario((string) $user->curp)
            )));

        $esAutoridadGlobal = array_intersect(
            $rolesActivos,
            ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'COMITE_CB']
        ) !== [];
        $esEvaluador = ! $esAutoridadGlobal && in_array('DOC_EVAL', $rolesActivos, true);
        $esComite = $esAutoridadGlobal || $esEvaluador;

        return [
            'rol_efectivo'        => $rolEfectivo,
            'roles_activos'       => $rolesActivos,
            'es_autoridad_global' => $esAutoridadGlobal,
            'es_comite'           => $esComite,
            'es_evaluador'        => $esEvaluador,
        ];
    }

    /**
     * Devuelve la lista de ejes permitidos para DOC_EVAL/DOC_EMS, o null si no aplica restricción por eje.
     *
     * @return array<int, string>|null
     */
    protected function obtenerEjesAutorizadosSiAplica(User $user, string $rolEfectivo): ?array
    {
        $rbac = app(RbacAutorizacionService::class);
        $rolesActivos = $rbac->estaEnModoSimulacion()
            ? [strtoupper(trim($rolEfectivo))]
            : array_values(array_unique(array_merge(
                [strtoupper(trim($rolEfectivo))],
                $rbac->obtenerRolesActivosUsuario((string) $user->curp)
            )));

        if (array_intersect($rolesActivos, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'COMITE_CB']) !== []) {
            return null;
        }

        if (array_intersect($rolesActivos, ['DOC_EVAL', 'DOC_EMS']) !== []) {
            return $rbac->obtenerEjesAutorizados($user);
        }

        return null;
    }

    protected function nombreLegibleEje(string $codigoEje): string
    {
        return match (strtoupper(trim($codigoEje))) {
            'MAT', 'MATEMATICAS' => 'Matemáticas y Razonamiento Lógico',
            'FIS', 'FISICA' => 'Física Clásica y Aplicada',
            'QUI', 'QUIMICA' => 'Química General y Orgánica',
            'BIO', 'BIOLOGIA' => 'Biología y Ecología Regional',
            'ADM', 'ECO' => 'Economía, Administración y Contabilidad',
            default => 'Eje Temático',
        };
    }

    protected function nombreLegibleTipoPsi(string $codigoTipo): string
    {
        return match (strtoupper(trim($codigoTipo))) {
            'IQ_LOGICO' => 'Razonamiento Lógico-Abstracto',
            'VOCACIONAL_RIASEC' => 'Exploración Vocacional',
            default => 'Evaluación Psicométrica',
        };
    }

    /**
     * Resuelve el usuario autenticado exclusivamente mediante guard web o JWT.
     */
    protected function resolverUsuario(Request $request): ?User
    {
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }

        try {
            if ($jwtUser = auth('api')->user()) {
                return $jwtUser;
            }
        } catch (\Throwable $e) {
        }

        return null;
    }
}
