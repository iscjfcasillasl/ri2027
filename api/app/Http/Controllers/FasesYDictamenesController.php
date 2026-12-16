<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\AuditoriaAtomicaService;
use App\Services\ConvocatoriaPublicadaService;
use App\Services\GeneradorExamenesMasivoService;
use App\Services\SandboxGuardService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * Controlador para la Administración Dinámica de Fases de la Convocatoria
 * y Rúbricas Oficiales de Evaluación y Dictámenes (Fase 5).
 */
class FasesYDictamenesController extends Controller
{
    /**
     * Verifica si una convocatoria concluyó oficialmente (inactiva con fecha de evento vencida).
     */
    private function esConvocatoriaCerrada(string $codigoConvocatoria): bool
    {
        $row = DB::table('vw_convocatorias_catalogo')
            ->where('codigo_convocatoria', strtoupper(trim($codigoConvocatoria)))
            ->first(['es_cerrada']);

        return (int) ($row?->es_cerrada ?? 0) === 1;
    }

    /**
     * Determina si el usuario autenticado posee privilegios administrativos
     * para gobernar parámetros, fechas, indicaciones, bases, reglas e hitos.
     */
    private function puedeGestionarConvocatoria(?\App\Models\User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        if ($rbac->esUsuarioRealSuperAdmin($user)) {
            return true;
        }
        $rol = $rbac->obtenerRolEfectivo($user);
        $rolesPermitidos = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'];

        return in_array($rol, $rolesPermitidos, true)
            || (! $rbac->estaEnModoSimulacion() && $rbac->tieneAlgunoDeLosRoles($user, $rolesPermitidos));
    }

    /**
     * Conmuta el estado activo de una fase de la convocatoria.
     */
    public function conmutarFase(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $guard = app(SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user)) {
            return $guard->respuestaAislamiento('En el entorno Sandbox no se permite alterar fases oficiales de convocatoria.');
        }

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);

        if (!$rbac->esUsuarioRealSuperAdmin($user) && !in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para modificar el cronograma y fases de la convocatoria.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => 'required|string|max:20',
            'codigo_fase'         => 'required|string|max:20',
            'activa'              => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $codConv = strtoupper(trim((string) $request->codigo_convocatoria));
        if ($this->esConvocatoriaCerrada($codConv)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }

        $codFase = strtoupper(trim((string) $request->codigo_fase));
        $activa = $request->boolean('activa') ? 1 : 0;

        $fasePrevia = DB::table('vw_fases_convocatoria')
            ->where('codigo_convocatoria', $codConv)
            ->where('codigo_fase', $codFase)
            ->first(['activa']);

        if (! $fasePrevia) {
            return response()->json([
                'success' => false,
                'message' => "La fase {$codFase} no existe en la convocatoria {$codConv}.",
            ], 404);
        }

        $activaPrevia = (int) ($fasePrevia->activa ?? 0);

        DB::statement('CALL sp_conmutar_fase_convocatoria(?, ?, ?)', [
            $codConv,
            $codFase,
            $activa,
        ]);
        app(ConvocatoriaPublicadaService::class)->invalidarCache();

        app(AuditoriaAtomicaService::class)->registrarCambios(
            'fases_convocatoria',
            'UPDATE',
            $codFase,
            (string) ($user->curp ?? 'SISTEMA'),
            $request->ip(),
            substr((string) $request->userAgent(), 0, 255),
            "Conmutación de estado de fase {$codFase} en {$codConv} a " . ($activa ? 'ACTIVA' : 'INACTIVA'),
            ['activa' => $activaPrevia],
            ['activa' => $activa]
        );

        $reporteGeneracion = null;
        if ($codFase === 'FASE0VAL' && $activaPrevia === 1 && $activa === 0) {
            $reporteGeneracion = $this->ejecutarGeneracionNoBloqueante($codConv, false, (string) ($user->curp ?? 'SISTEMA'));
        }

        $respuesta = [
            'success' => true,
            'message' => 'Estado de la fase de convocatoria actualizado correctamente.',
            'activa'  => (bool) $activa,
        ];

        if ($reporteGeneracion !== null) {
            $respuesta['examenes_generados'] = (int) ($reporteGeneracion['generados'] ?? 0);
            $respuesta['omitidos_existentes'] = (int) ($reporteGeneracion['omitidos_existentes'] ?? 0);
            $respuesta['pendientes_por_deficit'] = $reporteGeneracion['pendientes_por_deficit'] ?? [];
            $respuesta['generacion_reporte'] = $reporteGeneracion;
            $respuesta['message'] .= sprintf(
                ' Se generaron %d examen(es) automáticamente (%d pendiente(s) por déficit de reactivos).',
                $respuesta['examenes_generados'],
                count($respuesta['pendientes_por_deficit'])
            );
        }

        return response()->json($respuesta);
    }

    /**
     * Edita nombre, modalidad, sede, fechas de inicio/fin, descripción, regla y estado activo
     * de una fase individual de convocatoria, publicando el cambio en el Landing Home (PLA-125).
     */
    public function actualizarFase(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user)) {
            return $guard->respuestaAislamiento('En el entorno Sandbox no se permite alterar fases oficiales de convocatoria.');
        }

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);
        if (!$rbac->esUsuarioRealSuperAdmin($user) && !in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado para editar fases de la convocatoria.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
            'codigo_fase'         => ['required', 'string', 'max:20'],
            'nombre'              => ['required', 'string', 'min:3', 'max:120'],
            'modalidad'           => ['required', 'string', 'max:60'],
            'sede'                => ['nullable', 'string', 'max:150'],
            'fecha_inicio'        => ['required', 'date'],
            'fecha_fin'           => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'descripcion'         => ['nullable', 'string', 'max:1000'],
            'regla_clave'         => ['nullable', 'string', 'max:250'],
            'activa'              => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
            if ($this->esConvocatoriaCerrada($codConv)) {
                return response()->json([
                    'success' => false,
                    'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
                ], 422);
            }

            $codFase = strtoupper(trim((string) $request->input('codigo_fase')));
            $fechaInicio = date('Y-m-d H:i:s', strtotime((string) $request->input('fecha_inicio')));
            $fechaFin = date('Y-m-d H:i:s', strtotime((string) $request->input('fecha_fin')));
            $activaNueva = $request->has('activa') ? ($request->boolean('activa') ? 1 : 0) : 1;

            $fasePrevia = DB::table('vw_fases_convocatoria')
                ->where('codigo_convocatoria', $codConv)
                ->where('codigo_fase', $codFase)
                ->first(['activa']);
            $activaPrevia = (int) ($fasePrevia?->activa ?? 0);

            $res = DB::select('CALL sp_actualizar_fase_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codConv,
                $codFase,
                trim((string) $request->input('nombre')),
                trim((string) $request->input('modalidad')),
                trim((string) ($request->input('sede') ?? '')) ?: 'TecNM | Norte Nayarit · Campus Ruiz',
                trim((string) ($request->input('descripcion') ?? '')) ?: null,
                trim((string) ($request->input('regla_clave') ?? '')) ?: null,
                $fechaInicio,
                $fechaFin,
                $activaNueva,
            ]);

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'fases_convocatoria',
                'UPDATE',
                $codFase,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Actualización de fase {$codFase} en convocatoria {$codConv}"
            );

            $reporteGeneracion = null;
            if ($codFase === 'FASE0VAL' && $activaPrevia === 1 && $activaNueva === 0) {
                $reporteGeneracion = $this->ejecutarGeneracionNoBloqueante($codConv, false, (string) $user->curp);
            }

            $respuesta = [
                'success' => true,
                'message' => "Fase {$codFase} actualizada y sincronizada en el portal oficial.",
                'fase'    => $res[0] ?? null,
            ];

            if ($reporteGeneracion !== null) {
                $respuesta['examenes_generados'] = (int) ($reporteGeneracion['generados'] ?? 0);
                $respuesta['omitidos_existentes'] = (int) ($reporteGeneracion['omitidos_existentes'] ?? 0);
                $respuesta['pendientes_por_deficit'] = $reporteGeneracion['pendientes_por_deficit'] ?? [];
                $respuesta['generacion_reporte'] = $reporteGeneracion;
                $respuesta['message'] .= sprintf(
                    ' Se generaron %d examen(es) automáticamente (%d pendiente(s) por déficit de reactivos).',
                    $respuesta['examenes_generados'],
                    count($respuesta['pendientes_por_deficit'])
                );
            }

            return response()->json($respuesta);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@actualizarFase',
                'No fue posible actualizar la fase en este momento.',
                422
            );
        }
    }

    /**
     * Registra un dictamen colegiado con validación estricta de exclusión por plantel.
     */
    public function registrarDictamen(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));

        if (!in_array($rol, ['SUPER_ADMIN', 'ADM', 'DOC_EVAL', 'SUB_ACAD', 'DPTO_ACAD'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo docentes evaluadores acreditados o autoridades académicas pueden dictaminar.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_rubrica'     => 'required|string|max:30',
            'curp_sustentante'   => 'required|string|size:18|regex:/^[A-Za-z0-9]{18}$/',
            'calificacion_final' => 'required|numeric|min:0|max:100',
            'observaciones'      => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $codigoDictamen = 'DICT-' . strtoupper(Str::random(12));
        $codRubrica = (string) $request->codigo_rubrica;
        $curpSustentante = strtoupper((string) $request->curp_sustentante);
        $curpEvaluador = strtoupper((string) ($user?->curp ?? ''));
        $calificacion = (float) $request->calificacion_final;
        $observaciones = (string) ($request->observaciones ?? 'Dictamen oficial colegiado emitido sin incidencias.');

        try {
            DB::statement('CALL sp_registrar_evaluacion_dictamen(?, ?, ?, ?, ?, ?)', [
                $codigoDictamen,
                $codRubrica,
                $curpSustentante,
                $curpEvaluador,
                $calificacion,
                $observaciones,
            ]);

            return response()->json([
                'success'         => true,
                'message'         => 'Dictamen colegiado registrado exitosamente con apego a las rúbricas oficiales.',
                'codigo_dictamen' => $codigoDictamen,
            ], 201);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Conflicto de interés')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Regla de Exclusión por Plantel: El docente evaluador pertenece al mismo plantel del sustentante.',
                ], 422);
            }

            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@registrarDictamen',
                'No fue posible registrar el dictamen colegiado en este momento.',
                500
            );
        }
    }

    /**
     * Actualiza los parámetros de configuración de la convocatoria activa (fechas, bases, imágenes)
     * sin perder la convocatoria vigente y reflejándose en las fases y cronograma oficial (PLA-108).
     */
    public function guardarParametrosConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (! $this->puedeGestionarConvocatoria($user)) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para modificar la configuración de la convocatoria vigente.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'nombre'                   => 'required|string|max:150',
            'lema'                     => 'nullable|string|max:200',
            'periodo'                  => 'nullable|string|max:50',
            'fecha_inicio_inscripcion' => 'required|date',
            'fecha_cierre_inscripcion' => 'required|date|after_or_equal:fecha_inicio_inscripcion',
            'fecha_fase1_inicio'       => 'nullable|date',
            'fecha_fase1_fin'          => 'nullable|date|after_or_equal:fecha_fase1_inicio',
            'fecha_evento'             => 'nullable|date|after_or_equal:fecha_cierre_inscripcion',
            'objetivo_general'         => 'nullable|string|max:3000',
            'indicaciones_generales'   => 'nullable|string|max:10000',
            'sede_campus'              => 'nullable|string|max:150',
            'permite_registro'         => 'nullable|boolean',
            'archivo_banner'           => 'nullable|file|mimes:jpg,jpeg,png,webp|max:5120',
            'archivo_logotipo'         => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
            'archivo_logo_tecnm'       => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
            'archivo_logo_itnn'        => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        try {
            $codigoSolicitado = strtoupper(trim((string) $request->input('codigo_convocatoria', '')));
            $convocatoria = $codigoSolicitado !== ''
                ? DB::table('vw_convocatorias_catalogo')->where('codigo_convocatoria', $codigoSolicitado)->first()
                : DB::table('vw_convocatorias_activas')->first();

            if (!$convocatoria) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró la convocatoria solicitada para configurar.',
                ], 404);
            }

            $codigoConv = (string) $convocatoria->codigo_convocatoria;
            if ((int) ($convocatoria->es_cerrada ?? 0) === 1) {
                return response()->json([
                    'success' => false,
                    'message' => "La convocatoria {$codigoConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
                ], 422);
            }
            $nombre = trim((string) $request->input('nombre', $convocatoria->nombre));
            $periodo = trim((string) $request->input('periodo', $convocatoria->periodo ?? ''));
            $lema = trim((string) $request->input('lema', $convocatoria->lema ?? ''));
            $objetivo = trim((string) $request->input('objetivo_general', $convocatoria->objetivo_general ?? ''));
            $sedeCampus = trim((string) $request->input('sede_campus', $convocatoria->sede_campus ?? ''));
            $fechaInicio = $request->input('fecha_inicio_inscripcion');
            $fechaCierre = $request->input('fecha_cierre_inscripcion');
            $fechaEvento = $request->filled('fecha_evento') ? $request->input('fecha_evento') : null;
            $permiteRegistro = $request->has('permite_registro')
                ? ($request->boolean('permite_registro') ? 1 : 0)
                : ((int) ($convocatoria->permite_registro ?? 1));

            $fase1Inicio = $request->filled('fecha_fase1_inicio') ? $request->input('fecha_fase1_inicio') . ' 08:00:00' : null;
            $fase1Fin = $request->filled('fecha_fase1_fin') ? $request->input('fecha_fase1_fin') . ' 18:00:00' : null;

            $directorioImg = public_path('img/convocatorias');
            if (!file_exists($directorioImg)) {
                @mkdir($directorioImg, 0755, true);
            }

            $guardarImagen = static function (string $campo, string $prefijo) use ($request, $directorioImg): ?string {
                if (!$request->hasFile($campo)) {
                    return null;
                }
                $file = $request->file($campo);
                $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
                $nomArchivo = $prefijo . '_' . time() . '_' . Str::random(6) . '.' . $ext;
                $file->move($directorioImg, $nomArchivo);
                return 'img/convocatorias/' . $nomArchivo;
            };

            $rutaBanner = $guardarImagen('archivo_banner', 'banner_conv');
            $rutaLogotipo = $guardarImagen('archivo_logotipo', 'logo_conv');
            $rutaLogoItnn = $guardarImagen('archivo_logo_itnn', 'logo_itnn');
            $rutaLogoTecnm = $guardarImagen('archivo_logo_tecnm', 'logo_tecnm');

            DB::statement('CALL sp_guardar_parametros_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigoConv,
                $nombre,
                $periodo,
                $lema,
                $objetivo,
                $sedeCampus,
                $fechaInicio,
                $fechaCierre,
                $fechaEvento,
                $permiteRegistro,
                $rutaBanner,
                $rutaLogotipo,
                $rutaLogoItnn,
                $rutaLogoTecnm,
                $fase1Inicio,
                $fase1Fin,
            ]);

            $indicacionesTexto = trim((string) $request->input('indicaciones_generales', ''));
            if ($indicacionesTexto !== '') {
                $codigoSecInd = substr('SEC-' . preg_replace('/[^A-Z0-9]/', '', $codigoConv) . '-INDICACIONES', 0, 40);
                $codigoBlqInd = substr('BLQ-' . $codigoSecInd, 0, 50);
                DB::statement('CALL sp_guardar_seccion_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $codigoSecInd,
                    $codigoConv,
                    'INDICACIONES',
                    'Indicaciones Generales y Logística Operativa',
                    2,
                    $codigoBlqInd,
                    'Disposiciones operativas e instrucciones para planteles y sustentantes',
                    $indicacionesTexto,
                    1,
                ]);
            }

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            return response()->json([
                'success' => true,
                'message' => 'Parámetros de la convocatoria actualizados con éxito y sincronizados en todas las fases.',
                'convocatoria' => DB::table('vw_convocatorias_catalogo')->where('codigo_convocatoria', $codigoConv)->first(),
            ]);
        } catch (\Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }
            Log::error('Error actualizando convocatoria: ' . $e->getMessage(), [
                'file' => $e->getFile(),
                'line' => $e->getLine(),
            ]);
            return response()->json([
                'success' => false,
                'message' => 'No fue posible actualizar los parámetros de la convocatoria. Verifica los datos ingresados.',
            ], 500);
        }
    }

    /**
     * Lista todas las convocatorias históricas, vigentes y programadas (PLA-117).
     */
    public function listarConvocatorias(): JsonResponse
    {
        return response()->json([
            'success'       => true,
            'convocatorias' => DB::table('vw_convocatorias_catalogo')->get(),
        ]);
    }

    /**
     * Crea una nueva convocatoria en BD con fases, cronograma y clonado de plantillas oficiales.
     */
    public function crearConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $user ? $rbac->obtenerRolEfectivo($user) : '';
        if (!$user || (!$rbac->esUsuarioRealSuperAdmin($user) && !in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true))) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Solo Super Administrador, Director ITNN o Subdirector Académico puede crear nuevas convocatorias.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria'           => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'nombre'                        => ['required', 'string', 'min:5', 'max:150'],
            'anio'                          => ['required', 'integer', 'min:2025', 'max:2045'],
            'periodo'                       => ['nullable', 'string', 'max:50'],
            'lema'                          => ['nullable', 'string', 'max:200'],
            'objetivo_general'              => ['nullable', 'string', 'max:3000'],
            'sede_campus'                   => ['nullable', 'string', 'max:150'],
            'fecha_inicio_inscripcion'      => ['required', 'date'],
            'fecha_cierre_inscripcion'      => ['required', 'date', 'after_or_equal:fecha_inicio_inscripcion'],
            'fecha_evento'                  => ['required', 'date', 'after_or_equal:fecha_cierre_inscripcion'],
            'permite_registro'              => ['nullable', 'boolean'],
            'activar'                       => ['nullable', 'boolean'],
            'convocatoria_plantilla_origen' => ['nullable', 'string', 'max:20'],
        ], [
            'codigo_convocatoria.regex'               => 'El código de convocatoria solo permite letras, números, guion y guion bajo.',
            'fecha_cierre_inscripcion.after_or_equal' => 'La fecha de cierre debe ser igual o posterior al inicio de inscripciones.',
            'fecha_evento.after_or_equal'             => 'La fecha del evento final debe ser posterior o igual al cierre de inscripciones.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $codigo = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        if (DB::table('vw_convocatorias_catalogo')->where('codigo_convocatoria', $codigo)->exists()) {
            return response()->json([
                'success' => false,
                'message' => "Ya existe una convocatoria registrada con el código [{$codigo}].",
            ], 422);
        }

        try {
            $activar = ($request->boolean('activar', false) || $request->boolean('activar_inmediatamente', false)) ? 1 : 0;
            $permite = $request->boolean('permite_registro', true) ? 1 : 0;

            $res = DB::select('CALL sp_crear_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigo,
                trim((string) $request->input('nombre')),
                (int) $request->input('anio'),
                $request->input('periodo'),
                $request->input('lema'),
                $request->input('objetivo_general'),
                $request->input('sede_campus'),
                $request->input('fecha_inicio_inscripcion'),
                $request->input('fecha_cierre_inscripcion'),
                $request->input('fecha_evento'),
                $permite,
                $activar,
                $request->input('convocatoria_plantilla_origen'),
            ]);

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'convocatorias',
                'INSERT',
                $codigo,
                (string) ($user?->curp ?? 'SISTEMA'),
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Creación de nueva convocatoria {$codigo}"
            );

            return response()->json([
                'success'      => true,
                'message'      => "Convocatoria {$codigo} creada con sus fases, cronograma y plantillas oficiales.",
                'convocatoria' => $res[0] ?? null,
            ], 201);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@crearConvocatoria',
                'No fue posible crear la convocatoria en este momento.',
                422
            );
        }
    }

    /**
     * Activa una convocatoria existente para publicarla de inmediato en el Landing Home.
     */
    public function activarConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $user ? $rbac->obtenerRolEfectivo($user) : '';
        if (!$user || (!$rbac->esUsuarioRealSuperAdmin($user) && !in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true))) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado para cambiar la convocatoria activa del portal.',
            ], 403);
        }

        $codigo = strtoupper(trim((string) $request->input('codigo_convocatoria', '')));
        if ($codigo === '') {
            return response()->json(['success' => false, 'message' => 'Código de convocatoria requerido.'], 422);
        }

        try {
            $res = DB::select('CALL sp_activar_convocatoria(?)', [$codigo]);
            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            return response()->json([
                'success'      => true,
                'message'      => "La convocatoria {$codigo} ahora está activa y publicada en el portal oficial.",
                'convocatoria' => $res[0] ?? null,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@activarConvocatoria',
                'No fue posible activar la convocatoria seleccionada.',
                422
            );
        }
    }

    /**
     * Edita una convocatoria existente (incluyendo la convocatoria activa actual) mediante `sp_actualizar_convocatoria`.
     */
    public function actualizarConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        if ($rbac->estaEnModoSimulacion()) {
            return response()->json(['success' => false, 'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).'], 403);
        }

        if (! $this->puedeGestionarConvocatoria($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Solo Super Administrador, Director ITNN o Subdirector Académico puede editar convocatorias.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria'      => ['required', 'string', 'min:4', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'nombre'                   => ['required', 'string', 'min:5', 'max:150'],
            'anio'                     => ['required', 'integer', 'min:2025', 'max:2045'],
            'periodo'                  => ['nullable', 'string', 'max:50'],
            'lema'                     => ['nullable', 'string', 'max:200'],
            'objetivo_general'         => ['nullable', 'string', 'max:3000'],
            'sede_campus'              => ['nullable', 'string', 'max:150'],
            'fecha_inicio_inscripcion' => ['required', 'date'],
            'fecha_cierre_inscripcion' => ['required', 'date', 'after_or_equal:fecha_inicio_inscripcion'],
            'fecha_evento'             => ['required', 'date', 'after_or_equal:fecha_cierre_inscripcion'],
            'permite_registro'         => ['nullable', 'boolean'],
            'activo'                   => ['nullable', 'boolean'],
        ], [
            'fecha_cierre_inscripcion.after_or_equal' => 'La fecha de cierre debe ser igual o posterior al inicio de inscripciones.',
            'fecha_evento.after_or_equal'             => 'La fecha del evento final debe ser posterior o igual al cierre de inscripciones.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $codigo = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        if ($this->esConvocatoriaCerrada($codigo)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codigo} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }
        $activo = ($request->boolean('activo', true) || $request->boolean('activar', false)) ? 1 : 0;
        $permite = $request->boolean('permite_registro', true) ? 1 : 0;

        try {
            $res = DB::select('CALL sp_actualizar_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigo,
                trim((string) $request->input('nombre')),
                (int) $request->input('anio'),
                $request->input('periodo'),
                $request->input('lema'),
                $request->input('objetivo_general'),
                $request->input('sede_campus'),
                $request->input('fecha_inicio_inscripcion'),
                $request->input('fecha_cierre_inscripcion'),
                $request->input('fecha_evento'),
                $permite,
                $activo,
            ]);

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'convocatorias',
                'UPDATE',
                $codigo,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Actualización de convocatoria {$codigo}"
            );

            return response()->json([
                'success'      => true,
                'message'      => "Convocatoria {$codigo} actualizada correctamente.",
                'convocatoria' => $res[0] ?? null,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@actualizarConvocatoria',
                'No fue posible actualizar la convocatoria.',
                422
            );
        }
    }

    /**
     * Sincroniza automáticamente el estatus de las fases de la convocatoria con el rango de fechas vigente (SP-Only).
     */
    public function sincronizarFasesPorFecha(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $user ? $rbac->obtenerRolEfectivo($user) : '';

        if (!$user || (!$rbac->esUsuarioRealSuperAdmin($user) && !in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true))) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para sincronizar fases por fecha.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
        ]);
        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        if ($this->esConvocatoriaCerrada($codConv)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }

        $fases = DB::select('CALL sp_sincronizar_fases_convocatoria_por_fecha(?)', [$codConv]);
        app(ConvocatoriaPublicadaService::class)->invalidarCache();

        return response()->json([
            'success' => true,
            'message' => "Fases de {$codConv} sincronizadas automáticamente conforme a la fecha y hora actual.",
            'fases'   => $fases,
        ]);
    }

    /**
     * Ejecuta de forma idempotente la generación masiva de exámenes pendientes para inscripciones confirmadas.
     * En entorno Sandbox fuerza aislamiento estricto ($soloSandbox = true).
     */
    public function generarExamenesPendientes(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $guard = app(SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);
        $rolesPermitidos = $enSandbox
            ? ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT']
            : ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'];

        if (! $rbac->esUsuarioRealSuperAdmin($user) && ! in_array($rol, $rolesPermitidos, true)) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para ejecutar la generación masiva de exámenes.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['nullable', 'string', 'max:20'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria', '')));
        if ($codConv === '') {
            $codConv = (string) (DB::table('vw_convocatorias_activas')
                ->where('activo', 1)
                ->orderByDesc('anio')
                ->value('codigo_convocatoria')
                ?? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->value('codigo_convocatoria')
                ?? '');
        }
        if ($codConv === '') {
            return response()->json(['success' => false, 'message' => 'No existe una convocatoria activa registrada en la base de datos.'], 422);
        }

        if ($this->esConvocatoriaCerrada($codConv)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }

        try {
            $soloSandbox = $enSandbox;
            $reporte = app(GeneradorExamenesMasivoService::class)
                ->generarPendientesPorConvocatoria($codConv, $soloSandbox, (string) ($user->curp ?? 'SISTEMA'));

            $totalDeficits = count($reporte['pendientes_por_deficit']);

            return response()->json([
                'success'                => true,
                'sandbox_isolated'       => $soloSandbox,
                'message'                => sprintf(
                    'Generación de exámenes en %s: %d generado(s), %d ya existente(s), %d pendiente(s) por déficit de banco.',
                    $codConv,
                    $reporte['generados'],
                    $reporte['omitidos_existentes'],
                    $totalDeficits
                ),
                'examenes_generados'     => $reporte['generados'],
                'omitidos_existentes'    => $reporte['omitidos_existentes'],
                'pendientes_por_deficit' => $reporte['pendientes_por_deficit'],
                'reporte'                => $reporte,
            ]);
        } catch (DomainException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 409);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@generarExamenesPendientes',
                'No fue posible completar la generación masiva de exámenes en este momento.',
                500
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function ejecutarGeneracionNoBloqueante(string $codigoConvocatoria, bool $soloSandbox, string $curpEjecutor): array
    {
        try {
            return app(GeneradorExamenesMasivoService::class)
                ->generarPendientesPorConvocatoria($codigoConvocatoria, $soloSandbox, $curpEjecutor);
        } catch (\Throwable $e) {
            Log::warning('Generación automática no bloqueante al cerrar FASE0VAL registró incidencia: ' . $e->getMessage(), [
                'convocatoria' => $codigoConvocatoria,
                'solo_sandbox' => $soloSandbox,
            ]);

            return [
                'codigo_convocatoria'    => $codigoConvocatoria,
                'solo_sandbox'           => $soloSandbox,
                'generados'              => 0,
                'omitidos_existentes'    => 0,
                'pendientes_por_deficit' => [],
                'total_deficits'         => 0,
                'error'                  => 'No fue posible completar el lote automático; puedes reintentarlo desde el panel de fases.',
            ];
        }
    }

    /**
     * Agrega y confirma un plantel EMS directamente en la convocatoria seleccionada.
     */
    public function inscribirPlantelConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
        if (!in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado para vincular planteles al evento.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
            'clave_plantel'       => ['required', 'string', 'max:30'],
            'confirmar'           => ['nullable', 'boolean'],
            'observaciones'       => ['nullable', 'string', 'max:500'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        try {
            $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
            if ($this->esConvocatoriaCerrada($codConv)) {
                return response()->json([
                    'success' => false,
                    'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
                ], 422);
            }
            $clavePlantel = strtoupper(trim((string) $request->input('clave_plantel')));
            $esPlantelSandbox = DB::table('vw_planteles_sandbox')
                ->where('clave_plantel', $clavePlantel)
                ->exists();
            if ($esPlantelSandbox) {
                return response()->json([
                    'success' => false,
                    'message' => 'No es posible incorporar planteles de la zona sandbox a la convocatoria oficial vigente.',
                ], 422);
            }
            $servicio = app(\App\Services\Planteles\InscripcionPlantelConvocatoriaService::class);
            $resultado = $servicio->inscribir($codConv, $clavePlantel, [
                'observaciones' => $request->input('observaciones', 'Vinculado desde gestión de convocatoria.'),
            ]);

            if ($request->boolean('confirmar', true)) {
                $servicio->confirmar($codConv, $clavePlantel, (string) ($user?->curp ?? 'SISTEMA'), 'Confirmado por gestión institucional.');
                $resultado['estado'] = 'CONF';
            }

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            return response()->json([
                'success' => true,
                'message' => "Plantel {$clavePlantel} incorporado a la convocatoria {$codConv}.",
                'data'    => $resultado,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@inscribirPlantelConvocatoria',
                'No fue posible incorporar el plantel a la convocatoria seleccionada.',
                422
            );
        }
    }

    /**
     * Crea o actualiza una sección normativa (bases, reglas, criterios o casos no previstos)
     * de una convocatoria mediante `sp_guardar_seccion_convocatoria` e invalida la caché pública.
     */
    public function guardarSeccionConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user)) {
            return $guard->respuestaAislamiento('En el entorno de prácticas no se permite modificar bases oficiales.');
        }

        if (! $this->puedeGestionarConvocatoria($user)) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para modificar secciones normativas de la convocatoria.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:36'],
            'codigo_seccion'      => ['required', 'string', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'codigo_tipo_seccion' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9_-]+$/'],
            'titulo'              => ['required', 'string', 'min:3', 'max:255'],
            'orden'               => ['nullable', 'integer', 'min:1', 'max:999'],
            'codigo_bloque'       => ['nullable', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/'],
            'subtitulo'           => ['nullable', 'string', 'max:255'],
            'contenido_texto'     => ['required', 'string', 'min:5', 'max:10000'],
            'activo'              => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        if ($this->esConvocatoriaCerrada($codConv)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }

        $codSeccion = strtoupper(trim((string) $request->input('codigo_seccion')));
        $codTipoSeccion = strtoupper(trim((string) $request->input('codigo_tipo_seccion')));
        $titulo = trim((string) $request->input('titulo'));
        $orden = (int) ($request->input('orden') ?? 1);
        $codBloque = strtoupper(trim((string) ($request->input('codigo_bloque') ?? '')));
        if ($codBloque === '') {
            $codBloque = substr('BLQ-' . $codSeccion, 0, 50);
        }
        $subtitulo = trim((string) ($request->input('subtitulo') ?? '')) ?: $titulo;
        $contenidoTexto = trim((string) $request->input('contenido_texto'));
        $activo = $request->has('activo') ? ($request->boolean('activo') ? 1 : 0) : 1;

        try {
            $res = DB::select('CALL sp_guardar_seccion_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codSeccion,
                $codConv,
                $codTipoSeccion,
                $titulo,
                $orden,
                $codBloque,
                $subtitulo,
                $contenidoTexto,
                $activo,
            ]);

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'convocatoria_seccion',
                'UPDATE',
                $codSeccion,
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Actualización de sección normativa {$codSeccion} en {$codConv}"
            );

            return response()->json([
                'success' => true,
                'message' => "Sección {$codSeccion} guardada y sincronizada en el portal oficial.",
                'bloques' => $res,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@guardarSeccionConvocatoria',
                'No fue posible guardar la sección normativa de la convocatoria.',
                422
            );
        }
    }

    /**
     * Crea o actualiza un hito del calendario oficial de la convocatoria (`cronograma_convocatoria`).
     */
    public function guardarHitoConvocatoria(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $guard = app(SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user)) {
            return $guard->respuestaAislamiento('En el entorno de prácticas no se permite modificar el cronograma oficial.');
        }

        if (! $this->puedeGestionarConvocatoria($user)) {
            return response()->json([
                'success' => false,
                'message' => 'No cuentas con autorización para modificar el calendario de la convocatoria.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
            'codigo_hito'         => ['nullable', 'string', 'max:30', 'regex:/^[A-Za-z0-9_-]+$/'],
            'orden'               => ['nullable', 'integer', 'min:1', 'max:999'],
            'fecha_texto'         => ['nullable', 'string', 'max:100'],
            'fecha_inicio'        => ['required', 'date'],
            'fecha_fin'           => ['required', 'date', 'after_or_equal:fecha_inicio'],
            'actividad'           => ['required', 'string', 'min:4', 'max:255'],
            'sede_canal'          => ['nullable', 'string', 'max:150'],
        ], [
            'fecha_fin.after_or_equal' => 'La fecha de cierre del hito debe ser igual o posterior al inicio.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $codConv = strtoupper(trim((string) $request->input('codigo_convocatoria')));
        if ($this->esConvocatoriaCerrada($codConv)) {
            return response()->json([
                'success' => false,
                'message' => "La convocatoria {$codConv} ya concluyó y se encuentra cerrada; solo permite consulta histórica.",
            ], 422);
        }

        try {
            $res = DB::select('CALL sp_guardar_hito_convocatoria(?, ?, ?, ?, ?, ?, ?, ?)', [
                $request->input('codigo_hito'),
                $codConv,
                (int) ($request->input('orden') ?? 1),
                $request->input('fecha_texto'),
                str_replace('T', ' ', (string) $request->input('fecha_inicio')),
                str_replace('T', ' ', (string) $request->input('fecha_fin')),
                trim((string) $request->input('actividad')),
                $request->input('sede_canal'),
            ]);

            app(ConvocatoriaPublicadaService::class)->invalidarCache();
            try {
                \App\Models\PerfilColorConvocatoria::invalidarCache();
                $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
                $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            } catch (\Throwable) {
                // Sin caché activa
            }

            app(AuditoriaAtomicaService::class)->registrarEvento(
                'cronograma_convocatoria',
                'UPDATE',
                (string) ($res[0]->codigo_hito ?? $request->input('codigo_hito') ?? 'NUEVO'),
                (string) $user->curp,
                $request->ip(),
                substr((string) $request->userAgent(), 0, 255),
                "Actualización de hito del calendario en {$codConv}"
            );

            return response()->json([
                'success' => true,
                'message' => 'Hito del calendario oficial actualizado y sincronizado.',
                'hito'    => $res[0] ?? null,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@guardarHitoConvocatoria',
                'No fue posible guardar el hito del calendario.',
                422
            );
        }
    }

    /**
     * Registra evaluación ciega de Doble Árbitro (A/B) y escala automáticamente a Tercer Árbitro (C)
     * cuando la discrepancia >= 20 pts (equivalente a 2.0 pts en rúbrica 0..10), con exclusión estricta por plantel.
     */
    public function registrarDobleArbitro(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
        if (! in_array($rol, ['SUPER_ADMIN', 'ADM', 'DOC_EVAL', 'EVALUADOR', 'SUB_ACAD', 'DPTO_ACAD'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Solo árbitros evaluadores acreditados o autoridades académicas pueden dictaminar.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_asignacion'   => ['nullable', 'string', 'max:50'],
            'codigo_convocatoria' => ['nullable', 'string', 'max:20'],
            'codigo_eje'          => ['required', 'string', 'max:20'],
            'curp_sustentante'    => ['required', 'string', 'size:18', 'regex:/^[A-Za-z0-9]{18}$/'],
            'criterio_contenido'  => ['required', 'numeric', 'min:0', 'max:3'],
            'criterio_proc'       => ['required', 'numeric', 'min:0', 'max:3'],
            'criterio_claridad'   => ['required', 'numeric', 'min:0', 'max:2'],
            'observaciones'       => ['nullable', 'string', 'max:1000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $codigoAsignacion = trim((string) $request->input('codigo_asignacion', ''));
        $codigoConv = strtoupper(trim((string) $request->input('codigo_convocatoria', '')));
        if ($codigoConv === '') {
            $codigoConv = (string) (DB::table('vw_convocatorias_activas')->where('activo', 1)->orderByDesc('anio')->value('codigo_convocatoria') ?? '');
        }
        $codigoEje = strtoupper(trim((string) $request->input('codigo_eje')));
        $curpSustentante = strtoupper((string) $request->input('curp_sustentante'));
        $curpArbitro = strtoupper((string) ($user?->curp ?? ''));

        try {
            $res = DB::select('CALL sp_registrar_doble_arbitro_evaluacion(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigoAsignacion,
                $codigoConv,
                $codigoEje,
                $curpSustentante,
                $curpArbitro,
                (float) $request->input('criterio_contenido'),
                (float) $request->input('criterio_proc'),
                (float) $request->input('criterio_claridad'),
                trim((string) ($request->input('observaciones') ?: 'Evaluación ciega registrada según rúbrica oficial.')),
            ]);

            $registro = $res[0] ?? null;

            return response()->json([
                'success'   => true,
                'dictamen'  => $registro,
                'message'   => ($registro && (int) ($registro->requiere_tercer_arbitro ?? 0) === 1 && ($registro->codigo_estado_dictamen ?? '') === 'DISCREPANCIA_C')
                    ? 'Evaluación registrada. Discrepancia >= 20% detectada: escalada automáticamente a Tercer Árbitro (C).'
                    : 'Evaluación colegiada Doble Árbitro registrada correctamente.',
            ], 201);
        } catch (\Throwable $e) {
            if (str_contains($e->getMessage(), 'Conflicto de interés')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Regla de Exclusión por Plantel: El árbitro evaluador pertenece al mismo plantel del sustentante.',
                ], 422);
            }

            return \App\Support\ErrorSeguro::responder(
                $e,
                'FasesYDictamenesController@registrarDobleArbitro',
                'No fue posible registrar la evaluación colegiada en este momento.',
                422
            );
        }
    }
}
