<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditoriaAtomicaService;
use App\Services\PerfilPsicometricoIntegralService;
use App\Services\Rbac\RbacAutorizacionService;
use App\Services\SandboxGuardService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response as SymfonyResponse;

/**
 * PLA-119 / PLA-153: Controlador Unificado para Panel Orientador/Coach (no etiquetador + privacidad n>=10),
 * Ventanas Diferidas por Plantel/Eje, Reprogramación por Contingencias (SUB_ACAD),
 * Firmas Autógrafas Certificadas y Seguimiento de Egresados ITNN.
 *
 * Cumplimiento 100% SP-Only (`vw_*` y `CALL sp_*`).
 */
class OrientadorYContingenciasController extends Controller
{
    private const MAX_EVIDENCIAS = 5;
    private const MAX_EVIDENCIA_BYTES = 5242880; // 5 MB

    /** @var array<string, string> */
    private const MAPA_MIME_EVIDENCIA = [
        'image/jpeg'      => 'jpg',
        'image/png'       => 'png',
        'image/webp'      => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function __construct(
        private readonly RbacAutorizacionService $rbac,
        private readonly PerfilPsicometricoIntegralService $perfilIntegral
    ) {}

    private function resolverUsuario(Request $request): ?\App\Models\User
    {
        return Auth::guard('web')->user() ?? auth('api')->user();
    }

    private function enSandboxAislado(?Request $request = null): bool
    {
        $req = $request ?? request();
        return app(SandboxGuardService::class)->esSandboxActivo($req, $this->resolverUsuario($req));
    }

    private function esPlantelSandbox(?string $clavePlantel): bool
    {
        $clave = strtoupper(trim((string) $clavePlantel));
        if ($clave === '') {
            return false;
        }

        return $clave === SandboxGuardService::PLANTEL_DEMO_PRINCIPAL
            || str_starts_with($clave, '18DEMO')
            || str_starts_with($clave, 'DEMO')
            || str_starts_with($clave, 'SBX');
    }

    private function esReprogramacionSandbox(object $registro, SandboxGuardService $guard): bool
    {
        if ((int) ($registro->es_sandbox ?? 0) === 1) {
            return true;
        }

        $curpAlum = strtoupper(trim((string) ($registro->curp_alumno ?? '')));
        $curpSol = strtoupper(trim((string) ($registro->curp_solicitante ?? '')));
        $plantel = strtoupper(trim((string) ($registro->clave_plantel ?? '')));

        return ($curpAlum !== '' && $guard->esPersonaSandbox($curpAlum))
            || ($curpSol !== '' && $guard->esPersonaSandbox($curpSol))
            || $this->esPlantelSandbox($plantel);
    }

    /**
     * Resumen del Panel del Orientador / Coach (no etiquetador, sin CI numérico determinista, umbral grupal n>=10).
     */
    public function orientadorResumen(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! $this->rbac->puedeAccederModulo($user, 'orientador')) {
            return response()->json(['success' => false, 'message' => 'Acceso no autorizado al Panel Orientador.'], 403);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        if ($this->rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL' || $rol === 'DOC_ORIENT') {
            $clavePlantel = trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? ''));
            if ($clavePlantel === '') {
                return response()->json(['success' => false, 'message' => 'Tu cuenta escolar no tiene un plantel asignado válido.'], 403);
            }
        } else {
            $clavePlantel = $request->filled('clave_plantel') ? strtoupper(trim((string) $request->query('clave_plantel'))) : null;
        }

        $grupo = $this->perfilIntegral->obtenerAnaliticaGrupoOrientador($clavePlantel, $enSandbox);

        $perfiles = collect();
        if (empty($grupo['privacidad_protegida'])) {
            $perfilesQuery = DB::table('vw_orientador_arquetipos')
                ->where('es_sandbox', $enSandbox ? 1 : 0);
            if (! empty($clavePlantel)) {
                $perfilesQuery->where('clave_plantel', $clavePlantel);
            }
            $perfiles = $perfilesQuery->limit(100)->get();
        }

        $curpDetalle = strtoupper(trim((string) $request->query('curp', '')));
        $detalleAlumno = null;
        if ($curpDetalle !== '') {
            if ($enSandbox && ! $guard->esPersonaSandbox($curpDetalle)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes consultar perfiles vocacionales de demostración.');
            }
            if (! $enSandbox && $guard->esPersonaSandbox($curpDetalle)) {
                return $guard->respuestaAislamiento('No es posible consultar perfiles de demostración desde el entorno productivo.');
            }

            if (! empty($clavePlantel)) {
                $perteneceAlPlantel = DB::table('vw_historial_alumnos_activos_resumen')
                    ->where('curp', $curpDetalle)
                    ->where('clave_plantel', $clavePlantel)
                    ->exists();
                if (! $perteneceAlPlantel) {
                    return response()->json(['success' => false, 'message' => 'Aislamiento por plantel: el estudiante consultado no pertenece a tu plantel.'], 403);
                }
            }

            $consentimiento = DB::table('vw_mision_consentimientos')
                ->where('curp_alumno', $curpDetalle)
                ->first();

            $calculo = $this->perfilIntegral->calcularPerfilIntegral($curpDetalle);
            $detalleAlumno = [
                'curp'                  => $curpDetalle,
                'consentimiento_opt_in' => ($consentimiento?->acepta_vinculacion_vocacional ?? 0) === 1
                    && ($consentimiento?->estado_consentimiento ?? 'OTORGADO') === 'OTORGADO',
                'arquetipos'            => $calculo['arquetipos'] ?? [],
                'macro_area'            => $calculo['macro_area'] ?? null,
                'nombre_macro_area'     => $calculo['nombre_macro_area'] ?? null,
            ];
        }

        return response()->json([
            'success'        => true,
            'rol'            => $rol,
            'clave_plantel'  => $clavePlantel,
            'grupo'          => $grupo,
            'perfiles'       => $perfiles,
            'detalle_alumno' => $detalleAlumno,
        ]);
    }

    /**
     * Lista las ventanas de aplicación diferidas por plantel EMS y eje temático.
     */
    public function listarVentanas(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        $query = DB::table('vw_plantel_ventanas_eje');
        if ($this->rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $plantel = trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? ''));
            if ($plantel === '') {
                return response()->json(['success' => false, 'message' => 'Plantel no asignado en la cuenta escolar.'], 403);
            }
            $query->where('clave_plantel', $plantel);
        } elseif ($rol === 'ALUM') {
            $plantel = trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? ''));
            if ($plantel !== '') {
                $query->where('clave_plantel', $plantel);
            } else {
                $query->whereRaw('1 = 0');
            }
        }

        return response()->json([
            'success'  => true,
            'ventanas' => $query->limit(250)->get(),
        ]);
    }

    /**
     * Registra o actualiza una ventana horaria diferida para un plantel y eje temático.
     */
    public function guardarVentana(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        if ($this->enSandboxAislado()) {
            return response()->json(['success' => false, 'sandbox_isolated' => true, 'message' => 'Acción bloqueada en modo Sandbox.'], 403);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Solo Administración, Subdirección Académica o Dirección ITNN puede definir ventanas por plantel.'], 403);
        }

        $v = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
            'clave_plantel'       => ['required', 'string', 'max:30'],
            'codigo_eje'          => ['required', 'string', 'max:20'],
            'codigo_fase'         => ['nullable', 'string', 'max:20'],
            'fecha_apertura'      => ['required', 'date'],
            'fecha_cierre'        => ['required', 'date', 'after:fecha_apertura'],
            'tolerancia_minutos'  => ['nullable', 'integer', 'min:0', 'max:120'],
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $codigoConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        $convRow = DB::table('vw_convocatorias_catalogo')
            ->where('codigo_convocatoria', $codigoConv)
            ->first();
        if ($convRow && (int) ($convRow->es_cerrada ?? 0) === 1) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codigoConv} está cerrada; no admite nuevas ventanas de aplicación.",
            ], 422);
        }

        $aperturaDt = date('Y-m-d H:i:s', strtotime((string) $request->input('fecha_apertura')));
        $cierreDt = date('Y-m-d H:i:s', strtotime((string) $request->input('fecha_cierre')));
        $apDate = substr($aperturaDt, 0, 10);
        $ciDate = substr($cierreDt, 0, 10);

        $codigoFaseReq = strtoupper(trim((string) $request->input('codigo_fase', '')));
        $fasesConv = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', $codigoConv)
            ->get();

        if ($fasesConv->isNotEmpty()) {
            if ($codigoFaseReq !== '') {
                $faseObj = $fasesConv->firstWhere('codigo_fase', $codigoFaseReq);
                if ($faseObj && ! empty($faseObj->fecha_inicio) && ! empty($faseObj->fecha_fin)) {
                    $fIni = substr((string) $faseObj->fecha_inicio, 0, 10);
                    $fFin = substr((string) $faseObj->fecha_fin, 0, 10);
                    if ($apDate < $fIni || $ciDate > $fFin) {
                        return response()->json([
                            'success' => false,
                            'message' => "Las fechas de la ventana ({$apDate} a {$ciDate}) deben ubicarse dentro del periodo de aplicación de la fase «{$faseObj->nombre}» ({$fIni} a {$fFin}).",
                        ], 422);
                    }
                }
            } else {
                $dentroDeAlgunaFase = $fasesConv->contains(static function (object $f) use ($apDate, $ciDate): bool {
                    if (empty($f->fecha_inicio) || empty($f->fecha_fin)) {
                        return true;
                    }
                    $fIni = substr((string) $f->fecha_inicio, 0, 10);
                    $fFin = substr((string) $f->fecha_fin, 0, 10);
                    return $apDate >= $fIni && $ciDate <= $fFin;
                });

                if (! $dentroDeAlgunaFase) {
                    $minFase = substr((string) $fasesConv->min('fecha_inicio'), 0, 10);
                    $maxFase = substr((string) $fasesConv->max('fecha_fin'), 0, 10);
                    if ($apDate < $minFase || $ciDate > $maxFase) {
                        return response()->json([
                            'success' => false,
                            'message' => "Las fechas de la ventana ({$apDate} a {$ciDate}) quedan fuera del periodo de aplicación de las fases de la convocatoria {$codigoConv} ({$minFase} a {$maxFase}).",
                        ], 422);
                    }
                }
            }
        }

        try {
            $res = DB::select('CALL sp_registrar_ventana_plantel_eje(?, ?, ?, ?, ?, ?, ?, ?)', [
                trim((string) $request->input('codigo_ventana_eje', '')),
                $codigoConv,
                strtoupper(trim((string) $request->input('clave_plantel'))),
                strtoupper(trim((string) $request->input('codigo_eje'))),
                $aperturaDt,
                $cierreDt,
                (int) $request->input('tolerancia_minutos', 15),
                $user->curp,
            ]);

            return response()->json([
                'success'            => true,
                'codigo_ventana_eje' => $res[0]->codigo_ventana_eje ?? 'VEN-OK',
                'message'            => 'Ventana horaria guardada correctamente.',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Activa o desactiva una ventana de aplicación existente (SP-Only).
     */
    public function conmutarVentana(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        if ($this->enSandboxAislado()) {
            return response()->json(['success' => false, 'sandbox_isolated' => true, 'message' => 'Acción bloqueada en modo Sandbox.'], 403);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: no cuentas con permisos para activar o desactivar ventanas.'], 403);
        }

        $v = Validator::make($request->all(), [
            'codigo_ventana_eje' => ['required', 'string', 'max:50'],
            'activo'             => ['required', 'boolean'],
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $codigo = trim((string) $request->input('codigo_ventana_eje'));
        $activo = $request->boolean('activo') ? 1 : 0;

        try {
            $filas = DB::select('CALL sp_conmutar_ventana_plantel_eje(?, ?)', [$codigo, $activo]);
            $ventana = $filas[0] ?? null;
            if (! $ventana) {
                return response()->json(['success' => false, 'message' => 'Ventana no encontrada.'], 404);
            }

            return response()->json([
                'success' => true,
                'ventana' => $ventana,
                'message' => $activo ? 'Ventana activada correctamente.' : 'Ventana desactivada correctamente.',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Crea o actualiza un eje temático de evaluación en cat_ejes_conocimiento (SP-Only).
     */
    public function guardarEjeTematico(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        if ($this->enSandboxAislado()) {
            return response()->json(['success' => false, 'sandbox_isolated' => true, 'message' => 'Acción bloqueada en modo Sandbox.'], 403);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: no tienes autorización para administrar ejes temáticos.'], 403);
        }

        $v = Validator::make($request->all(), [
            'codigo_eje'  => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'nombre'      => ['required', 'string', 'min:2', 'max:100'],
            'descripcion' => ['nullable', 'string', 'max:255'],
            'activo'      => ['nullable', 'boolean'],
        ], [
            'codigo_eje.regex' => 'El código del eje solo acepta letras, números, guion y guion bajo.',
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $codigoEje = strtoupper(trim((string) $request->input('codigo_eje')));
        $nombre = trim((string) $request->input('nombre'));
        $descripcion = trim((string) $request->input('descripcion', ''));
        $activo = $request->has('activo') ? ($request->boolean('activo') ? 1 : 0) : 1;

        try {
            $filas = DB::select('CALL sp_guardar_eje_conocimiento(?, ?, ?, ?)', [
                $codigoEje,
                $nombre,
                $descripcion !== '' ? $descripcion : null,
                $activo,
            ]);
            app(\App\Services\CacheInstitucionalService::class)
                ->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_CATALOGOS);

            return response()->json([
                'success' => true,
                'eje'     => $filas[0] ?? null,
                'message' => "Eje temático «{$nombre}» ({$codigoEje}) guardado correctamente.",
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Activa o desactiva un eje temático del catálogo (SP-Only).
     */
    public function conmutarEjeTematico(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        if ($this->enSandboxAislado()) {
            return response()->json(['success' => false, 'sandbox_isolated' => true, 'message' => 'Acción bloqueada en modo Sandbox.'], 403);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: no tienes autorización para cambiar el estatus de ejes temáticos.'], 403);
        }

        $v = Validator::make($request->all(), [
            'codigo_eje' => ['required', 'string', 'max:20'],
            'activo'     => ['required', 'boolean'],
        ]);
        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $codigoEje = strtoupper(trim((string) $request->input('codigo_eje')));
        $activo = $request->boolean('activo') ? 1 : 0;

        try {
            $filas = DB::select('CALL sp_conmutar_eje_conocimiento(?, ?)', [$codigoEje, $activo]);
            app(\App\Services\CacheInstitucionalService::class)
                ->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_CATALOGOS);

            $eje = $filas[0] ?? null;
            if (! $eje) {
                return response()->json(['success' => false, 'message' => 'Eje temático no encontrado.'], 404);
            }

            return response()->json([
                'success' => true,
                'eje'     => $eje,
                'message' => $activo ? "Eje {$codigoEje} activado." : "Eje {$codigoEje} desactivado.",
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Lista solicitudes y resoluciones de reprogramación por contingencia.
     */
    public function listarReprogramaciones(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        $rol = $this->rbac->obtenerRolEfectivo($user);
        $query = DB::table('vw_reprogramaciones_ventana')
            ->where('es_sandbox', $enSandbox ? 1 : 0);

        if ($this->rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $plantel = trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? ''));
            if ($plantel === '') {
                return response()->json(['success' => false, 'message' => 'Plantel no asignado en la cuenta escolar.'], 403);
            }
            $query->where('clave_plantel', $plantel);
        } elseif ($rol === 'ALUM') {
            $query->where('curp_alumno', $user->curp);
        } elseif (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_ACAD', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Acceso no autorizado a reprogramaciones por contingencia.'], 403);
        }

        return response()->json([
            'success'          => true,
            'reprogramaciones' => $query->limit(200)->get(),
        ]);
    }

    /**
     * Registra una solicitud de reprogramación por contingencia (corte eléctrico, red, incidencia)
     * aceptando tanto JSON legado como multipart/form-data con múltiples tipos, ejes, fechas, desglose y evidencias privadas.
     */
    public function solicitarReprogramacion(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DIR_EMS', 'COORD_EMS'], true)) {
            return response()->json(['success' => false, 'message' => 'Solo directores/coordinadores EMS o Subdirección Académica pueden levantar actas de contingencia.'], 403);
        }

        $tiposInput = $this->normalizarArregloEntrada($request, 'tipos_contingencia');
        $ejesInput = $this->normalizarArregloEntrada($request, 'ejes');
        $datosValidacion = $request->all();
        if ($tiposInput !== null) {
            $datosValidacion['tipos_contingencia'] = $tiposInput;
        }
        if ($ejesInput !== null) {
            $datosValidacion['ejes'] = $ejesInput;
        }

        $v = Validator::make($datosValidacion, [
            'curp_alumno'            => ['nullable', 'string', 'size:18'],
            'clave_plantel'          => ['nullable', 'string', 'max:30'],
            'codigo_eje'             => ['nullable', 'string', 'max:20'],
            'ejes'                   => ['nullable', 'array'],
            'ejes.*'                 => ['nullable', 'string', 'max:20'],
            'tipos_contingencia'     => ['nullable', 'array'],
            'tipos_contingencia.*'   => ['nullable', 'string', 'max:24'],
            'folio_examen'           => ['nullable', 'string', 'max:40'],
            'codigo_fase'            => ['nullable', 'string', 'max:30'],
            'fecha_incidencia'       => ['nullable', 'date'],
            'fecha_propuesta'        => ['nullable', 'date'],
            'fecha_propuesta_inicio' => ['nullable', 'date'],
            'fecha_propuesta_fin'    => ['nullable', 'date'],
            'folio_telefonico'       => ['nullable', 'string', 'max:40'],
            'motivo_solicitud'       => ['required', 'string', 'min:10', 'max:1000'],
            'desglose_afectacion'    => ['nullable', 'string', 'max:4000'],
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $contentType = strtolower((string) $request->header('Content-Type', ''));
        $esMultipart = str_contains($contentType, 'multipart/form-data') || $request->hasFile('evidencias');
        $incluyeClaveTipos = $request->exists('tipos_contingencia');

        $tiposCatalogo = DB::table('vw_cat_tipos_contingencia')
            ->pluck('codigo_tipo_contingencia')
            ->map(static fn ($c): string => strtoupper(trim((string) $c)))
            ->all();

        if (! $esMultipart && ! $incluyeClaveTipos) {
            $tiposSeleccionados = ['OTRA_CONTINGENCIA'];
        } else {
            $tiposNorm = array_values(array_unique(array_filter(array_map(
                static fn ($t): string => strtoupper(trim((string) $t)),
                $tiposInput ?? []
            ), static fn (string $t): bool => $t !== '')));

            if ($tiposNorm === []) {
                return response()->json([
                    'success' => false,
                    'message' => 'Debes seleccionar al menos un tipo de contingencia válido.',
                ], 422);
            }
            foreach ($tiposNorm as $tCod) {
                if (! in_array($tCod, $tiposCatalogo, true)) {
                    return response()->json([
                        'success' => false,
                        'message' => "El tipo de contingencia «{$tCod}» no es válido o no está activo.",
                    ], 422);
                }
            }
            $tiposSeleccionados = $tiposNorm;
        }

        $evidenciasValidadas = $this->validarYExtraerEvidencias($request);
        if ($evidenciasValidadas instanceof JsonResponse) {
            return $evidenciasValidadas;
        }

        $ambitoActor = $this->rbac->obtenerAmbitoEfectivo($user);
        $plantelActor = strtoupper(trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? '')));
        $clavePlantelReq = strtoupper(trim((string) $request->input('clave_plantel', '')));

        if ($ambitoActor === 'SCHOOL') {
            if ($plantelActor === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Tu cuenta escolar no tiene un plantel asignado válido.',
                ], 403);
            }
            if ($clavePlantelReq !== '' && $clavePlantelReq !== $plantelActor) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado: no puedes registrar solicitudes de contingencia para otro plantel distinto al asignado.',
                ], 403);
            }
            $clavePlantelSolicitada = $plantelActor;
        } else {
            $clavePlantelSolicitada = $clavePlantelReq !== '' ? $clavePlantelReq : $plantelActor;
        }

        $convActiva = DB::table('vw_convocatorias_activas')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->first();
        if (! $convActiva) {
            return response()->json([
                'success' => false,
                'message' => 'No existe una convocatoria activa disponible para registrar reprogramaciones.',
            ], 422);
        }

        $faseRaw = strtoupper(trim((string) ($request->input('codigo_fase', '') ?: 'FASE1LOC')));
        $mapaAliasFase = [
            'FASE1'             => 'FASE1LOC',
            'FASE_1_VIRTUAL'    => 'FASE1LOC',
            'FASE2'             => 'FASE2FIN',
            'FASE_2_PRESENCIAL' => 'FASE2FIN',
        ];
        $faseCanonica = $mapaAliasFase[$faseRaw] ?? $faseRaw;

        $fasesConv = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', $convActiva->codigo_convocatoria)
            ->get();
        $faseRow = $fasesConv->firstWhere('codigo_fase', $faseCanonica)
            ?? $fasesConv->firstWhere('codigo_fase', $faseRaw);

        if (! $faseRow) {
            return response()->json([
                'success' => false,
                'message' => 'La fase seleccionada no corresponde a la convocatoria activa.',
            ], 422);
        }

        if ((int) ($faseRow->es_fase_examen ?? 1) === 0) {
            return response()->json([
                'success' => false,
                'message' => 'La fase seleccionada no corresponde a una fase de aplicación de examen.',
            ], 422);
        }

        $faseSolicitada = (string) $faseRow->codigo_fase;
        $hoyDate = now()->toDateString();
        $faseIniDate = ! empty($faseRow->fecha_inicio) ? substr((string) $faseRow->fecha_inicio, 0, 10) : null;
        $faseFinDate = ! empty($faseRow->fecha_fin) ? substr((string) $faseRow->fecha_fin, 0, 10) : null;
        if ($faseFinDate !== null && $faseFinDate < $hoyDate) {
            return response()->json([
                'success' => false,
                'message' => 'La fase seleccionada ya concluyó y no admite solicitudes de reprogramación.',
            ], 422);
        }

        $convIniDate = ! empty($convActiva->fecha_inicio_inscripcion) ? substr((string) $convActiva->fecha_inicio_inscripcion, 0, 10) : null;
        $convFinDate = ! empty($convActiva->fecha_evento) ? substr((string) $convActiva->fecha_evento, 0, 10) : null;
        foreach (['fecha_incidencia', 'fecha_propuesta', 'fecha_propuesta_inicio', 'fecha_propuesta_fin'] as $campoFecha) {
            if ($request->filled($campoFecha)) {
                $ts = strtotime((string) $request->input($campoFecha));
                if ($ts === false) {
                    return response()->json(['success' => false, 'message' => 'La fecha indicada no tiene un formato válido.'], 422);
                }
                $fechaEval = date('Y-m-d', $ts);
                if (($convIniDate && $fechaEval < $convIniDate) || ($convFinDate && $fechaEval > $convFinDate)) {
                    return response()->json([
                        'success' => false,
                        'message' => "La fecha indicada ({$fechaEval}) queda fuera del calendario de la convocatoria activa ({$convIniDate} a {$convFinDate}).",
                    ], 422);
                }
                if (($faseIniDate && $fechaEval < $faseIniDate) || ($faseFinDate && $fechaEval > $faseFinDate)) {
                    return response()->json([
                        'success' => false,
                        'message' => "La fecha indicada ({$fechaEval}) queda fuera del periodo oficial de la fase ({$faseIniDate} a {$faseFinDate}).",
                    ], 422);
                }
            }
        }

        $fechaIncidenciaDt = $this->formatearFechaHora($request->input('fecha_incidencia'));
        $fechaPropInicioRaw = $request->input('fecha_propuesta_inicio') ?: $request->input('fecha_propuesta');
        $fechaPropInicioDt = $this->formatearFechaHora($fechaPropInicioRaw);
        $fechaPropFinDt = $this->formatearFechaHora($request->input('fecha_propuesta_fin'), true);

        if ($fechaPropInicioDt !== null && $fechaPropFinDt !== null && $fechaPropFinDt < $fechaPropInicioDt) {
            return response()->json([
                'success' => false,
                'message' => 'La fecha propuesta de cierre no puede ser anterior a la fecha propuesta de inicio.',
            ], 422);
        }

        $curpSolicitada = strtoupper(trim((string) $request->input('curp_alumno', '')));
        $guard = app(SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user)) {
            if ($curpSolicitada !== '' && ! $guard->esPersonaSandbox($curpSolicitada)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes solicitar reprogramaciones para sustentantes de demostración.');
            }
            $folioReq = trim((string) $request->input('folio_examen', ''));
            if ($folioReq !== '' && ! $guard->esExamenSandbox($folioReq)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes vincular folios de examen de demostración.');
            }
            if ($curpSolicitada === '' && $clavePlantelSolicitada !== '' && ! $this->esPlantelSandbox($clavePlantelSolicitada)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes registrar contingencias para el plantel de demostración.');
            }
        } elseif ($this->esPlantelSandbox($clavePlantelSolicitada) || ($curpSolicitada !== '' && $guard->esPersonaSandbox($curpSolicitada))) {
            return $guard->respuestaAislamiento('No es posible registrar solicitudes para el plantel o cuentas de demostración desde el entorno productivo.');
        }

        $motivoLimpio = trim((string) $request->input('motivo_solicitud'));
        $desgloseLimpio = trim((string) $request->input('desglose_afectacion', ''));
        $folioTelLimpio = trim((string) $request->input('folio_telefonico', ''));
        $curpActor = strtoupper(trim((string) ($user->curp ?? '')));

        // Si es solicitud por plantel y eje(s) temático(s) (PLA-143 / PLA-152 / PLA-153)
        if ($curpSolicitada === '') {
            if ($clavePlantelSolicitada === '') {
                return response()->json(['success' => false, 'message' => 'Debes indicar el plantel educativo para la solicitud de contingencia.'], 422);
            }

            if (is_array($ejesInput) && $ejesInput !== []) {
                $ejesNorm = array_values(array_unique(array_filter(array_map(
                    static fn ($e): string => strtoupper(trim((string) $e)),
                    $ejesInput
                ), static fn ($e): bool => $e !== '')));
            } else {
                $ejeUnico = strtoupper(trim((string) $request->input('codigo_eje', '')));
                $ejesNorm = $ejeUnico !== '' ? [$ejeUnico] : ['TODOS'];
            }

            if ($ejesNorm === [] || in_array('TODOS', $ejesNorm, true) || in_array('ALL', $ejesNorm, true)) {
                $ejesAProcesar = [''];
            } else {
                $ejesCatalogo = DB::table('vw_cat_ejes_conocimiento_activos')
                    ->pluck('codigo_eje')
                    ->map(static fn ($c): string => strtoupper(trim((string) $c)))
                    ->all();
                foreach ($ejesNorm as $eCod) {
                    if (! in_array($eCod, $ejesCatalogo, true)) {
                        return response()->json([
                            'success' => false,
                            'message' => "El eje temático «{$eCod}» no es válido o no está activo.",
                        ], 422);
                    }
                }
                $ejesAProcesar = $ejesNorm;
            }

            $foliosGenerados = [];
            $archivosEscritos = [];

            try {
                DB::beginTransaction();
                foreach ($ejesAProcesar as $ejeItem) {
                    $res = DB::select('CALL sp_registrar_reprogramacion_contingencia(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                        (string) $convActiva->codigo_convocatoria,
                        $clavePlantelSolicitada,
                        $ejeItem !== '' ? $ejeItem : null,
                        $faseSolicitada,
                        null,
                        null,
                        $folioTelLimpio !== '' ? $folioTelLimpio : null,
                        $fechaIncidenciaDt,
                        $fechaPropInicioDt,
                        $fechaPropFinDt,
                        $motivoLimpio,
                        $desgloseLimpio !== '' ? $desgloseLimpio : null,
                        $curpActor !== '' ? $curpActor : null,
                    ]);

                    $folioGen = strtoupper(trim((string) ($res[0]->codigo_reprogramacion ?? '')));
                    if ($folioGen === '' || ! preg_match('/^[A-Z0-9_-]{4,50}$/', $folioGen)) {
                        throw new \RuntimeException('No fue posible generar un folio de contingencia válido.');
                    }
                    $foliosGenerados[] = $folioGen;

                    foreach ($tiposSeleccionados as $tipoCod) {
                        DB::select('CALL sp_registrar_tipo_reprogramacion(?, ?)', [$folioGen, $tipoCod]);
                    }

                    DB::select('CALL sp_registrar_eje_reprogramacion(?, ?)', [
                        $folioGen,
                        $ejeItem === '' ? 'TODOS' : $ejeItem,
                    ]);

                    foreach ($evidenciasValidadas as $evFile) {
                        $rutaRelativa = $this->almacenarEvidenciaPrivada($folioGen, $evFile);
                        $archivosEscritos[] = $rutaRelativa;
                        DB::select('CALL sp_registrar_evidencia_reprogramacion(?, ?, ?, ?, ?, ?, ?)', [
                            $folioGen,
                            $rutaRelativa,
                            'Evidencia documental de contingencia',
                            $evFile['nombre_original'],
                            $evFile['mime_type'],
                            $evFile['tamano_bytes'],
                            $curpActor !== '' ? $curpActor : null,
                        ]);
                    }
                }
                DB::commit();

                return response()->json([
                    'success'               => true,
                    'codigo_reprogramacion' => $foliosGenerados[0] ?? 'REP-PLANT',
                    'folios'                => $foliosGenerados,
                    'tipos_contingencia'    => $tiposSeleccionados,
                    'evidencias_adjuntas'   => count($evidenciasValidadas),
                    'message'               => count($foliosGenerados) > 1
                        ? 'Solicitudes de reprogramación registradas (' . count($foliosGenerados) . ' folios) y turnadas a Subdirección Académica.'
                        : 'Solicitud de reprogramación por contingencia institucional registrada y turnada a Subdirección Académica.',
                ], 201);
            } catch (\Throwable $e) {
                DB::rollBack();
                $this->limpiarArchivosHuerfanos($archivosEscritos);

                return \App\Support\ErrorSeguro::responder(
                    $e,
                    'OrientadorYContingenciasController@solicitarReprogramacionColectiva',
                    'No fue posible registrar la solicitud de reprogramación en este momento.',
                    422
                );
            }
        }

        // Flujo individual por CURP
        if ($this->rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $perteneceAlPlantel = $plantelActor !== '' && DB::table('vw_historial_alumnos_activos_resumen')
                ->where('curp', $curpSolicitada)
                ->where('clave_plantel', $plantelActor)
                ->exists();
            if (! $perteneceAlPlantel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Aislamiento por plantel: solo puedes levantar reprogramaciones para sustentantes de tu plantel.',
                ], 403);
            }
        }

        $existeEnFase = DB::table('vw_reprogramaciones_ventana')
            ->where('curp_alumno', $curpSolicitada)
            ->where('codigo_fase', $faseSolicitada)
            ->whereIn('codigo_estado', ['SOLICITADA', 'EN_REVISION', 'APROBADA'])
            ->exists();

        if ($existeEnFase) {
            return response()->json([
                'success' => false,
                'message' => 'Regla de Contingencia: Solo se permite 1 solicitud/reprogramación por fase para este sustentante.',
            ], 422);
        }

        $plantelIndiv = $clavePlantelSolicitada;
        if ($plantelIndiv === '') {
            $plantelIndiv = strtoupper(trim((string) (DB::table('vw_alumnos_perfil')
                ->where('curp', $curpSolicitada)
                ->value('clave_plantel_actual') ?? '')));
        }
        $ejeIndiv = strtoupper(trim((string) $request->input('codigo_eje', '')));
        $folioExamenIndiv = trim((string) $request->input('folio_examen', ''));

        $archivosEscritosIndiv = [];

        try {
            DB::beginTransaction();

            $res = DB::select('CALL sp_registrar_reprogramacion_contingencia(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                (string) $convActiva->codigo_convocatoria,
                $plantelIndiv !== '' ? $plantelIndiv : null,
                $ejeIndiv !== '' && $ejeIndiv !== 'TODOS' ? $ejeIndiv : null,
                $faseSolicitada,
                $curpSolicitada,
                $folioExamenIndiv !== '' ? $folioExamenIndiv : null,
                $folioTelLimpio !== '' ? $folioTelLimpio : null,
                $fechaIncidenciaDt,
                $fechaPropInicioDt,
                $fechaPropFinDt,
                $motivoLimpio,
                $desgloseLimpio !== '' ? $desgloseLimpio : null,
                $curpActor !== '' ? $curpActor : null,
            ]);

            $folioGen = strtoupper(trim((string) ($res[0]->codigo_reprogramacion ?? '')));
            if ($folioGen === '' || ! preg_match('/^[A-Z0-9_-]{4,50}$/', $folioGen)) {
                throw new \RuntimeException('No fue posible generar un folio de contingencia válido.');
            }

            foreach ($tiposSeleccionados as $tipoCod) {
                DB::select('CALL sp_registrar_tipo_reprogramacion(?, ?)', [$folioGen, $tipoCod]);
            }

            if ($ejeIndiv !== '' && $ejeIndiv !== 'TODOS') {
                DB::select('CALL sp_registrar_eje_reprogramacion(?, ?)', [$folioGen, $ejeIndiv]);
            }

            foreach ($evidenciasValidadas as $evFile) {
                $rutaRelativa = $this->almacenarEvidenciaPrivada($folioGen, $evFile);
                $archivosEscritosIndiv[] = $rutaRelativa;
                DB::select('CALL sp_registrar_evidencia_reprogramacion(?, ?, ?, ?, ?, ?, ?)', [
                    $folioGen,
                    $rutaRelativa,
                    'Evidencia documental de contingencia',
                    $evFile['nombre_original'],
                    $evFile['mime_type'],
                    $evFile['tamano_bytes'],
                    $curpActor !== '' ? $curpActor : null,
                ]);
            }

            DB::commit();

            return response()->json([
                'success'               => true,
                'codigo_reprogramacion' => $folioGen,
                'tipos_contingencia'    => $tiposSeleccionados,
                'evidencias_adjuntas'   => count($evidenciasValidadas),
                'message'               => 'Solicitud de reprogramación por contingencia turnada a Subdirección Académica.',
            ], 201);
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->limpiarArchivosHuerfanos($archivosEscritosIndiv);

            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Dictamina (EN_REVISION / APROBADA / RECHAZADA) una reprogramación por contingencia.
     * Exclusivo SUB_ACAD / ADM / SUPER_ADMIN.
     */
    public function resolverReprogramacion(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Atribución exclusiva de Subdirección Académica para autorizar reprogramaciones.',
            ], 403);
        }

        $v = Validator::make($request->all(), [
            'codigo_reprogramacion' => ['required', 'string', 'max:50'],
            'curp_alumno'           => ['nullable', 'string', 'size:18'],
            'folio_examen'          => ['nullable', 'string', 'max:40'],
            'codigo_fase'           => ['nullable', 'string', 'in:FASE1LOC,FASEINT,FASE2FIN,FASE2ITNN,FASE3PREM,FASE1,FASE2,FASE_1_VIRTUAL,FASE_2_PRESENCIAL'],
            'codigo_estado'         => ['required', 'string', 'in:EN_REVISION,APROBADA,RECHAZADA'],
            'fecha_nueva_asignada'  => ['nullable', 'date'],
            'observaciones'         => ['nullable', 'string', 'max:1000'],
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $codigoReprog = trim((string) $request->input('codigo_reprogramacion'));
        $registroReprog = DB::table('vw_reprogramaciones_ventana')
            ->where('codigo_reprogramacion', $codigoReprog)
            ->first();

        if (! $registroReprog) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró la solicitud de reprogramación indicada.',
            ], 404);
        }

        $curpAlum = strtoupper(trim((string) ($request->input('curp_alumno') ?: ($registroReprog->curp_alumno ?? ''))));
        $plantelReprog = strtoupper(trim((string) ($registroReprog->clave_plantel ?? '')));
        $esReprogDemo = $this->esReprogramacionSandbox($registroReprog, $guard)
            || ($curpAlum !== '' && $guard->esPersonaSandbox($curpAlum));

        if ($enSandbox) {
            if (! $esReprogDemo) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes dictaminar reprogramaciones del plantel o sustentantes de demostración.');
            }
            if ($curpAlum !== '' && ! $guard->esPersonaSandbox($curpAlum)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes dictaminar reprogramaciones vinculadas a sustentantes de demostración.');
            }
            if ($curpAlum === '' && $plantelReprog !== '' && ! $this->esPlantelSandbox($plantelReprog)) {
                return $guard->respuestaAislamiento('En este entorno de práctica solo puedes dictaminar reprogramaciones del plantel de demostración.');
            }
        } elseif ($esReprogDemo) {
            return $guard->respuestaAislamiento('No es posible dictaminar registros de demostración desde el entorno productivo.');
        }

        $estadoDestino = strtoupper(trim((string) $request->input('codigo_estado')));
        $observaciones = trim((string) $request->input('observaciones', ''));
        if ($estadoDestino === 'RECHAZADA' && mb_strlen($observaciones, 'UTF-8') < 5) {
            return response()->json([
                'success' => false,
                'message' => 'Debes indicar el motivo u observaciones detalladas al rechazar la contingencia.',
            ], 422);
        }

        $fechaNueva = null;
        if ($request->filled('fecha_nueva_asignada')) {
            $fechaNueva = $this->formatearFechaHora($request->input('fecha_nueva_asignada'));
        } elseif ($estadoDestino === 'APROBADA' && ! empty($registroReprog->fecha_propuesta_inicio)) {
            $fechaNueva = $this->formatearFechaHora((string) $registroReprog->fecha_propuesta_inicio);
        }

        if ($estadoDestino === 'APROBADA' && $fechaNueva === null) {
            return response()->json([
                'success' => false,
                'message' => 'Debes especificar la nueva fecha de aplicación al aprobar la contingencia.',
            ], 422);
        }

        $obsFinal = $observaciones !== ''
            ? $observaciones
            : match ($estadoDestino) {
                'EN_REVISION' => 'Solicitud tomada en revisión por Subdirección Académica ITNN.',
                'APROBADA'    => 'Aprobada por Subdirección Académica ITNN.',
                default       => 'Resuelto por Subdirección Académica ITNN.',
            };

        try {
            $estadoActual = strtoupper(trim((string) ($registroReprog->codigo_estado ?? '')));
            if (in_array($estadoActual, ['APROBADA', 'RECHAZADA'], true) && $curpAlum !== '') {
                return response()->json([
                    'success' => false,
                    'message' => 'La solicitud ya se encuentra en un estado terminal y no puede modificarse.',
                ], 409);
            }

            if ($curpAlum !== '' && $estadoDestino !== 'EN_REVISION') {
                $res = DB::select('CALL sp_reprogramar_ventana(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $codigoReprog,
                    $curpAlum,
                    trim((string) ($request->input('folio_examen') ?: ($registroReprog->folio_examen ?? ''))),
                    (string) ($request->input('codigo_fase') ?: ($registroReprog->codigo_fase ?? 'FASE1')),
                    trim((string) ($request->input('folio_telefonico') ?: ($registroReprog->folio_telefonico ?? ''))),
                    trim((string) ($request->input('motivo_solicitud') ?: ($registroReprog->motivo_solicitud ?? 'Resolución por contingencia documentada.'))),
                    $fechaNueva,
                    $user->curp,
                    $estadoDestino,
                    $obsFinal,
                ]);
            } else {
                $res = DB::select('CALL sp_resolver_reprogramacion_contingencia(?, ?, ?, ?, ?)', [
                    $codigoReprog,
                    $fechaNueva,
                    $user->curp,
                    $estadoDestino,
                    $obsFinal,
                ]);
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'reprogramacion_ventana',
                'UPDATE',
                $codigoReprog,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                'Resolución de reprogramación por contingencia: ' . $estadoDestino
            );

            $actualizada = DB::table('vw_reprogramaciones_ventana')
                ->where('codigo_reprogramacion', $codigoReprog)
                ->first();
            $historial = DB::table('vw_historial_reprogramaciones')
                ->where('codigo_reprogramacion', $codigoReprog)
                ->get();

            $mensaje = match ($estadoDestino) {
                'EN_REVISION' => 'Solicitud marcada en revisión por Subdirección Académica.',
                'APROBADA'    => 'Contingencia aprobada: ventanas del plantel y exámenes programados actualizados automáticamente.',
                'RECHAZADA'   => 'Solicitud de contingencia rechazada con observaciones registradas.',
                default       => 'Reprogramación procesada conforme al protocolo institucional.',
            };

            return response()->json([
                'success'               => true,
                'codigo_reprogramacion' => $res[0]->codigo_reprogramacion ?? $codigoReprog,
                'codigo_estado'         => $actualizada->codigo_estado ?? $estadoDestino,
                'reprogramacion'        => $actualizada,
                'historial'             => $historial,
                'message'               => $mensaje,
            ]);
        } catch (\Throwable $e) {
            $rawMsg = (string) $e->getMessage();
            $httpCode = str_contains($rawMsg, '[409]') ? 409 : (str_contains($rawMsg, '[404]') ? 404 : 422);

            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController@resolverReprogramacion',
                'No fue posible resolver la reprogramación en este momento.',
                $httpCode
            );
        }
    }

    /**
     * Descarga segura con RBAC estricto y aislamiento Sandbox de una evidencia privada de contingencia.
     */
    public function descargarEvidencia(Request $request, string $codigoEvidencia): SymfonyResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $codigoEvidLimpio = trim($codigoEvidencia);
        if ($codigoEvidLimpio === '') {
            return response()->json(['success' => false, 'message' => 'Evidencia no especificada.'], 404);
        }

        $evidencia = DB::table('vw_reprogramacion_evidencias')
            ->where('codigo_evidencia', $codigoEvidLimpio)
            ->first();

        if (! $evidencia) {
            return response()->json(['success' => false, 'message' => 'Archivo de evidencia no encontrado.'], 404);
        }

        $autorizado = $this->autorizarAccesoReprogramacion($request, (string) $evidencia->codigo_reprogramacion);
        if ($autorizado instanceof JsonResponse) {
            return $autorizado;
        }

        $disk = Storage::disk('contingencias_privadas');
        $jailReal = realpath($disk->path(''));
        $rutaRelativa = ltrim(str_replace('\\', '/', (string) $evidencia->ruta_archivo_evidencia), '/');
        if ($jailReal === false || $rutaRelativa === '' || str_contains($rutaRelativa, '..')) {
            return response()->json(['success' => false, 'message' => 'Ruta de evidencia inválida.'], 404);
        }

        $archivoReal = realpath($disk->path($rutaRelativa));
        $jailPrefix = rtrim($jailReal, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
        if ($archivoReal === false || ! str_starts_with($archivoReal, $jailPrefix) || ! is_file($archivoReal)) {
            return response()->json(['success' => false, 'message' => 'El archivo de evidencia no se encuentra disponible.'], 404);
        }

        $nombreDescarga = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) ($evidencia->nombre_original ?: basename($archivoReal)));
        if (! is_string($nombreDescarga) || $nombreDescarga === '') {
            $nombreDescarga = basename($archivoReal);
        }

        $mime = (string) ($evidencia->mime_type ?: 'application/octet-stream');

        return response()->download($archivoReal, $nombreDescarga, [
            'Content-Type'            => $mime,
            'Content-Disposition'     => 'attachment; filename="' . $nombreDescarga . '"',
            'X-Content-Type-Options'  => 'nosniff',
            'Cache-Control'           => 'private, no-store, max-age=0',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
        ]);
    }

    /**
     * Consulta el historial inmutable de cambios de estado, tipos, ejes y evidencias de una contingencia.
     */
    public function obtenerHistorialReprogramacion(Request $request, string $codigo): JsonResponse
    {
        $codigoLimpio = trim($codigo);
        $autorizado = $this->autorizarAccesoReprogramacion($request, $codigoLimpio);
        if ($autorizado instanceof JsonResponse) {
            return $autorizado;
        }

        $historial = DB::table('vw_historial_reprogramaciones')
            ->where('codigo_reprogramacion', $codigoLimpio)
            ->get();

        $evidencias = DB::table('vw_reprogramacion_evidencias')
            ->where('codigo_reprogramacion', $codigoLimpio)
            ->get();

        $tipos = DB::table('vw_reprogramacion_tipos')
            ->where('codigo_reprogramacion', $codigoLimpio)
            ->get();

        $ejes = DB::table('vw_reprogramacion_ejes')
            ->where('codigo_reprogramacion', $codigoLimpio)
            ->get();

        return response()->json([
            'success'        => true,
            'reprogramacion' => $autorizado,
            'historial'      => $historial,
            'evidencias'     => $evidencias,
            'tipos'          => $tipos,
            'ejes'           => $ejes,
        ]);
    }

    /**
     * Guardia compartida de autorización RBAC + Sandbox + plantel propietario para contingencias.
     *
     * @return \stdClass|JsonResponse
     */
    private function autorizarAccesoReprogramacion(Request $request, string $codigoReprogramacion): object
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        $esAdminGlobal = in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DIR_ITNN'], true);
        $esDirectivoPlantel = in_array($rol, ['DIR_EMS', 'COORD_EMS'], true);

        if (! $esAdminGlobal && ! $esDirectivoPlantel) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: no cuentas con permisos para consultar detalles o evidencias de contingencias.',
            ], 403);
        }

        $reprog = DB::table('vw_reprogramaciones_ventana')
            ->where('codigo_reprogramacion', $codigoReprogramacion)
            ->first();

        if (! $reprog) {
            return response()->json([
                'success' => false,
                'message' => 'Solicitud de contingencia no encontrada.',
            ], 404);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);
        $esDemoReg = $this->esReprogramacionSandbox($reprog, $guard);

        if ($enSandbox && ! $esDemoReg) {
            return $guard->respuestaAislamiento('En este entorno de práctica solo puedes consultar contingencias de demostración.');
        }
        if (! $enSandbox && $esDemoReg) {
            return $guard->respuestaAislamiento('No es posible consultar registros de demostración desde el entorno productivo.');
        }

        if ($esDirectivoPlantel) {
            $plantelActor = strtoupper(trim((string) ($this->rbac->obtenerPlantelAutorizado($user) ?? '')));
            $plantelPropietario = strtoupper(trim((string) ($reprog->clave_plantel ?? '')));
            if ($plantelPropietario === '' && ! empty($reprog->curp_alumno)) {
                $plantelPropietario = strtoupper(trim((string) (DB::table('vw_alumnos_perfil')
                    ->where('curp', (string) $reprog->curp_alumno)
                    ->value('clave_plantel_actual') ?? '')));
            }

            if ($plantelActor === '' || $plantelPropietario === '' || $plantelActor !== $plantelPropietario) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado: solo puedes consultar contingencias y evidencias pertenecientes a tu plantel.',
                ], 403);
            }
        }

        return $reprog;
    }

    /**
     * Valida hasta 5 archivos de evidencia (máx. 5 MB c/u) inspeccionando bytes mágicos reales.
     *
     * @return list<array{contenido:string,nombre_original:string,mime_type:string,extension:string,tamano_bytes:int}>|JsonResponse
     */
    private function validarYExtraerEvidencias(Request $request): array|JsonResponse
    {
        if (! $request->hasFile('evidencias')) {
            return [];
        }

        $archivosRaw = $request->file('evidencias');
        $listaArchivos = is_array($archivosRaw) ? $archivosRaw : [$archivosRaw];
        $listaArchivos = array_values(array_filter($listaArchivos));

        if (count($listaArchivos) > self::MAX_EVIDENCIAS) {
            return response()->json([
                'success' => false,
                'message' => 'Solo puedes adjuntar un máximo de ' . self::MAX_EVIDENCIAS . ' archivos de evidencia por solicitud.',
            ], 422);
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $resultado = [];

        try {
            foreach ($listaArchivos as $archivo) {
                if (! $archivo instanceof \Illuminate\Http\UploadedFile || ! $archivo->isValid()) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Uno de los archivos de evidencia no pudo cargarse correctamente.',
                    ], 422);
                }

                $tamano = (int) $archivo->getSize();
                if ($tamano <= 0 || $tamano > self::MAX_EVIDENCIA_BYTES) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Cada archivo de evidencia debe pesar máximo 5 MB y no estar vacío.',
                    ], 422);
                }

                $realPath = $archivo->getRealPath();
                if ($realPath === false || ! is_file($realPath)) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Archivo temporal de evidencia inaccesible.',
                    ], 422);
                }

                $mimeReal = $finfo ? strtolower(trim((string) finfo_file($finfo, $realPath))) : '';
                if (! isset(self::MAPA_MIME_EVIDENCIA[$mimeReal])) {
                    return response()->json([
                        'success' => false,
                        'message' => 'Formato de evidencia no permitido. Solo se aceptan PDF, JPG, PNG o WEBP válidos.',
                    ], 422);
                }

                $extensionReal = self::MAPA_MIME_EVIDENCIA[$mimeReal];
                if ($mimeReal === 'application/pdf') {
                    $fh = @fopen($realPath, 'rb');
                    $cabecera = $fh !== false ? fread($fh, 5) : '';
                    if ($fh !== false) {
                        fclose($fh);
                    }
                    if ($cabecera !== '%PDF-') {
                        return response()->json([
                            'success' => false,
                            'message' => 'El archivo PDF adjunto no tiene una firma documental válida.',
                        ], 422);
                    }
                } else {
                    $imgInfo = @getimagesize($realPath);
                    $tipoEsperado = match ($mimeReal) {
                        'image/jpeg' => IMAGETYPE_JPEG,
                        'image/png'  => IMAGETYPE_PNG,
                        'image/webp' => IMAGETYPE_WEBP,
                        default      => -1,
                    };
                    if (! is_array($imgInfo) || ($imgInfo[2] ?? -1) !== $tipoEsperado) {
                        return response()->json([
                            'success' => false,
                            'message' => 'La imagen adjunta no corresponde a un archivo JPG, PNG o WEBP íntegro.',
                        ], 422);
                    }
                }

                $contenido = @file_get_contents($realPath);
                if (! is_string($contenido) || $contenido === '') {
                    return response()->json([
                        'success' => false,
                        'message' => 'No fue posible leer el contenido del archivo adjunto.',
                    ], 422);
                }

                $nombreOrig = preg_replace('/[^\pL\pN._ -]/u', '_', basename((string) $archivo->getClientOriginalName()));
                $nombreOrig = is_string($nombreOrig) && $nombreOrig !== ''
                    ? mb_substr($nombreOrig, 0, 180, 'UTF-8')
                    : ('evidencia.' . $extensionReal);

                $resultado[] = [
                    'contenido'       => $contenido,
                    'nombre_original' => $nombreOrig,
                    'mime_type'       => $mimeReal,
                    'extension'       => $extensionReal,
                    'tamano_bytes'    => strlen($contenido),
                ];
            }
        } finally {
            if ($finfo) {
                finfo_close($finfo);
            }
        }

        return $resultado;
    }

    /**
     * Almacena una evidencia validada en el disco privado `contingencias_privadas` usando UUID + extensión derivada del MIME real.
     *
     * @param array{contenido:string,nombre_original:string,mime_type:string,extension:string,tamano_bytes:int} $evidencia
     */
    private function almacenarEvidenciaPrivada(string $folioSeguro, array $evidencia): string
    {
        $nombreArchivo = Str::uuid()->toString() . '.' . $evidencia['extension'];
        $rutaRelativa = $folioSeguro . '/' . $nombreArchivo;

        $guardado = Storage::disk('contingencias_privadas')->put($rutaRelativa, $evidencia['contenido']);
        if (! $guardado) {
            throw new \RuntimeException('No fue posible guardar el archivo de evidencia en el almacenamiento privado.');
        }

        return $rutaRelativa;
    }

    /**
     * Elimina archivos escritos en disco privado si ocurre un rollback transaccional.
     *
     * @param list<string> $rutasRelativas
     */
    private function limpiarArchivosHuerfanos(array $rutasRelativas): void
    {
        if ($rutasRelativas === []) {
            return;
        }

        $disk = Storage::disk('contingencias_privadas');
        $carpetas = [];

        foreach ($rutasRelativas as $ruta) {
            $rel = ltrim(str_replace('\\', '/', $ruta), '/');
            if ($rel === '' || str_contains($rel, '..')) {
                continue;
            }
            $abs = $disk->path($rel);
            if (is_file($abs)) {
                @unlink($abs);
            }
            $carpetas[] = dirname($abs);
        }

        foreach (array_unique($carpetas) as $dir) {
            if (is_dir($dir)) {
                $elementos = @scandir($dir);
                if (is_array($elementos) && count($elementos) <= 2) {
                    @rmdir($dir);
                }
            }
        }
    }

    /**
     * Normaliza un campo de entrada que puede venir como arreglo o JSON serializado en multipart/form-data.
     *
     * @return array<int, mixed>|null
     */
    private function normalizarArregloEntrada(Request $request, string $clave): ?array
    {
        if (! $request->exists($clave)) {
            return null;
        }

        $valor = $request->input($clave);
        if (is_array($valor)) {
            return $valor;
        }

        if (is_string($valor)) {
            $trim = trim($valor);
            if ($trim === '') {
                return [];
            }
            if (str_starts_with($trim, '[')) {
                $decodificado = json_decode($trim, true);
                if (is_array($decodificado)) {
                    return $decodificado;
                }
            }

            return [$trim];
        }

        return null;
    }

    private function formatearFechaHora(mixed $valor, bool $finDeDiaSiSoloFecha = false): ?string
    {
        if ($valor === null) {
            return null;
        }
        $texto = trim((string) $valor);
        if ($texto === '') {
            return null;
        }
        $ts = strtotime($texto);
        if ($ts === false) {
            return null;
        }
        if ($finDeDiaSiSoloFecha && strlen($texto) <= 10) {
            return date('Y-m-d 23:59:59', $ts);
        }

        return date('Y-m-d H:i:s', $ts);
    }

    /**
     * Lista firmas autógrafas digitales registradas y vigentes.
     */
    public function listarFirmas(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = strtoupper($this->rbac->obtenerRolEfectivo($user));
        if (in_array($rol, ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'JEFE_CB', 'COORD_ITNN'], true)) {
            return response()->json([
                'success' => true,
                'firmas'  => DB::table('vw_firmas_autografas_vigentes')->get(),
            ]);
        }

        if ($rol === 'DIR_EMS') {
            return response()->json([
                'success' => true,
                'firmas'  => DB::table('vw_firmas_autografas_vigentes')
                    ->where('curp_autoridad', strtoupper((string) $user->curp))
                    ->get(),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'No autorizado para consultar firmas autógrafas institucionales.'], 403);
    }

    /**
     * Registra/actualiza la firma autógrafa digital certificada de una autoridad autorizada (ej. Director ITNN / EMS).
     */
    public function guardarFirmaAutografa(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'DIR_EMS'], true)) {
            return response()->json(['success' => false, 'message' => 'Solo Dirección General o Administración puede registrar firmas autógrafas.'], 403);
        }

        $v = Validator::make($request->all(), [
            'curp'          => ['nullable', 'string', 'size:18'],
            'cargo_oficial' => ['required', 'string', 'max:150'],
            'institucion'   => ['required', 'string', 'max:200'],
            'archivo_firma' => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'ruta_firma'    => ['nullable', 'string', 'max:255'],
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        $curpFirmante = $rol === 'DIR_EMS'
            ? strtoupper((string) $user->curp)
            : strtoupper(trim((string) ($request->input('curp') ?: $user->curp)));

        $ruta = trim((string) $request->input('ruta_firma', 'img/firma_director_itnn.png'));
        $hash = hash('sha256', $curpFirmante . '|' . $ruta . '|' . date('Ymd'));

        if ($request->hasFile('archivo_firma') && $request->file('archivo_firma')->isValid()) {
            $file = $request->file('archivo_firma');
            $hash = hash_file('sha256', $file->getRealPath()) ?: $hash;
            $dir = public_path('img/firmas');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $nom = 'firma_' . $curpFirmante . '_' . Str::random(6) . '.' . strtolower($file->getClientOriginalExtension() ?: 'png');
            $file->move($dir, $nom);
            $ruta = 'img/firmas/' . $nom;
        }

        try {
            $res = DB::select('CALL sp_guardar_firma_autografa(?, ?, ?, ?, ?, ?)', [
                'FIRM-AUT-' . $curpFirmante . '-' . strtoupper(Str::random(4)),
                $curpFirmante,
                $ruta,
                $hash,
                trim((string) $request->input('cargo_oficial')),
                trim((string) $request->input('institucion')),
            ]);

            $perfilSvc = app(\App\Services\PerfilInstitucionalService::class);
            if (method_exists($perfilSvc, 'invalidarCacheIdentidad')) {
                $perfilSvc->invalidarCacheIdentidad();
            }

            return response()->json([
                'success'      => true,
                'codigo_firma' => $res[0]->codigo_firma ?? 'FIRM-OK',
                'ruta_imagen'  => $ruta,
                'hash_sha256'  => $hash,
                'message'      => 'Firma autógrafa digital registrada y vinculada al Libro Maestro.',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }

    /**
     * Lista el padrón longitudinal de seguimiento de egresados Reto Iguana -> ITNN/EMS.
     */
    public function listarEgresados(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        if (! $this->rbac->puedeAccederModulo($user, 'egresados')) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar seguimiento de egresados.'], 403);
        }

        return response()->json([
            'success'   => true,
            'egresados' => DB::table('vw_seguimiento_egresados')->limit(200)->get(),
        ]);
    }

    /**
     * Registra o actualiza trayectoria de egreso e ingreso superior de ex-participantes.
     */
    public function registrarEgresado(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }
        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'SUB_ACAD', 'DPTO_VINC', 'DPTO_PLAN', 'DIR_ITNN'], true)) {
            return response()->json(['success' => false, 'message' => 'Acceso restringido para registrar seguimiento de egresados.'], 403);
        }

        $v = Validator::make($request->all(), [
            'curp_alumno'                 => ['required', 'string', 'size:18'],
            'codigo_convocatoria_origen'  => ['required', 'string', 'max:20'],
            'anio_ingreso'                => ['required', 'integer', 'min:2024', 'max:2045'],
            'institucion_destino'         => ['required', 'string', 'max:200'],
            'carrera_destino'             => ['required', 'string', 'max:150'],
            'estudio_stem_itnn'           => ['nullable', 'boolean'],
            'estatus_academico'           => ['nullable', 'string', 'max:30'],
            'observaciones'               => ['nullable', 'string', 'max:1000'],
        ]);

        if ($v->fails()) {
            return response()->json(['success' => false, 'message' => $v->errors()->first()], 422);
        }

        try {
            $res = DB::select('CALL sp_registrar_seguimiento_egresado(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                trim((string) $request->input('codigo_seguimiento', '')),
                strtoupper(trim((string) $request->input('curp_alumno'))),
                strtoupper(trim((string) $request->input('codigo_convocatoria_origen'))),
                (int) $request->input('anio_ingreso'),
                trim((string) $request->input('institucion_destino')),
                trim((string) $request->input('carrera_destino')),
                $request->boolean('estudio_stem_itnn', true) ? 1 : 0,
                trim((string) $request->input('estatus_academico', 'INSCRITO_ITNN')),
                trim((string) $request->input('observaciones', '')),
            ]);

            return response()->json([
                'success'            => true,
                'codigo_seguimiento' => $res[0]->codigo_seguimiento ?? 'EGR-OK',
                'message'            => 'Seguimiento de egresado registrado correctamente.',
            ], 201);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'OrientadorYContingenciasController',
                'No fue posible procesar la operación solicitada.',
                422
            );
        }
    }
}
