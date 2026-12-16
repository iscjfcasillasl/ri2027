<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Controlador de Conformación de Comités de Evaluación por Convocatoria y Eje Temático (SPEC-035).
 * Cumple CQRS estricto: lecturas desde vw_* y escrituras vía sp_registrar_integrante_comite_eje / sp_eliminar_integrante_comite.
 */
class ComitesEvaluacionController extends Controller
{
    private function resolverUsuario(Request $request): ?User
    {
        $u = auth('web')->user() ?? auth('api')->user() ?? $request->user();
        return $u instanceof User ? $u : null;
    }

    private function puedeVer(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);

        return in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'COMITE_CB', 'DPTO_ACAD', 'DPTO_ING', 'DOC_EVAL'], true)
            || $rbac->tienePermiso($user, 'comites.view')
            || $rbac->tienePermiso($user, 'comites.manage');
    }

    private function puedeGestionar(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);

        return in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'COMITE_CB'], true)
            || $rbac->tienePermiso($user, 'comites.manage');
    }

    public function datos(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->puedeVer($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar los comités de evaluación.'], 403);
        }

        $convocatoria = trim((string) $request->query('convocatoria', ''));
        $eje = strtoupper(trim((string) $request->query('eje', '')));
        $soloActivos = $request->boolean('solo_activos', false);

        $convocatorias = DB::table('vw_convocatorias_catalogo')
            ->orderByDesc('activo')
            ->orderByDesc('anio')
            ->get(['codigo_convocatoria', 'nombre', 'anio', 'activo'])
            ->map(static function (object $c): object {
                $c->es_sandbox = str_contains(strtoupper((string) $c->codigo_convocatoria), 'SANDBOX') ? 1 : 0;
                return $c;
            });

        if ($convocatoria === '' && $convocatorias->isNotEmpty()) {
            $activa = $convocatorias->firstWhere('activo', 1) ?? $convocatorias->first();
            $convocatoria = (string) ($activa->codigo_convocatoria ?? '');
        }

        $ejes = DB::table('vw_cat_ejes_conocimiento_activos')
            ->orderBy('nombre')
            ->get(['codigo_eje', 'nombre']);

        $cargos = DB::table('vw_cat_cargos_comite')
            ->where('es_activo', 1)
            ->orderBy('orden_jerarquico')
            ->get(['cve_cargo_comite', 'nombre_cargo', 'cve_tipo_comite', 'aparece_en_constancias', 'orden_jerarquico']);

        $qIntegrantes = DB::table('vw_convocatoria_comite_detalle')
            ->when($convocatoria !== '', fn ($q) => $q->where('cve_convocatoria', $convocatoria))
            ->when($eje === 'GENERAL', fn ($q) => $q->whereNull('codigo_eje'))
            ->when($eje !== '' && $eje !== 'GENERAL' && $eje !== 'TODOS', fn ($q) => $q->where('codigo_eje', $eje))
            ->when($soloActivos, fn ($q) => $q->where('es_activo', 1))
            ->orderByDesc('es_activo')
            ->orderBy('orden_firma')
            ->orderBy('integrante_nombre_completo');

        $integrantes = $qIntegrantes->get();

        // Candidatos elegibles (personal ITNN, evaluadores, docentes y comités activos)
        $esSandboxConv = (bool) ($convocatorias->firstWhere('codigo_convocatoria', $convocatoria)?->es_sandbox ?? false);
        $candidatos = DB::table('vw_usuarios_seguridad_principal as u')
            ->where('u.activo', 1)
            ->whereIn('u.codigo_rol', [
                'SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'SUB_ADM', 'SUB_PLAN',
                'COMITE_CB', 'DPTO_ACAD', 'DPTO_VINC', 'DPTO_ING', 'DPTO_DEP', 'DPTO_ESC',
                'DOC_EVAL', 'DOC_EMS', 'DIR_EMS', 'COORD_EMS',
            ])
            ->when(! $esSandboxConv, fn ($q) => $q->whereRaw("UPPER(u.curp) NOT LIKE 'DEMO%'"))
            ->orderBy('u.nombre_completo')
            ->limit(250)
            ->get(['u.curp', 'u.nombre_completo', 'u.correo_acceso', 'u.codigo_rol', 'u.clave_plantel']);

        return response()->json([
            'success'             => true,
            'puede_gestionar'     => $this->puedeGestionar($user),
            'convocatoria_activa' => $convocatoria,
            'convocatorias'       => $convocatorias,
            'ejes'                => $ejes,
            'cargos'              => $cargos,
            'integrantes'         => $integrantes,
            'candidatos'          => $candidatos,
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->puedeGestionar($user)) {
            return response()->json(['success' => false, 'message' => 'No cuenta con privilegios para conformar o modificar comités de evaluación.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'cve_convocatoria'         => ['required', 'string', 'max:20'],
            'curp'                     => ['required', 'string', 'size:18'],
            'cve_cargo_comite'         => ['required', 'string', 'max:25'],
            'codigo_eje'               => ['nullable', 'string', 'max:20'],
            'grado_academico'          => ['nullable', 'string', 'max:25'],
            'departamento_adscripcion' => ['nullable', 'string', 'max:120'],
            'orden_firma'              => ['nullable', 'integer', 'min:1', 'max:99'],
            'es_activo'                => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos inválidos para registrar integrante del comité.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $d = $validator->validated();
        $ejeVal = strtoupper(trim((string) ($d['codigo_eje'] ?? '')));
        if ($ejeVal === '' || $ejeVal === 'GENERAL') {
            $ejeVal = null;
        }

        try {
            $res = DB::selectOne(
                'CALL sp_registrar_integrante_comite_eje(?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    trim((string) $d['cve_convocatoria']),
                    strtoupper(trim((string) $d['curp'])),
                    trim((string) $d['cve_cargo_comite']),
                    $ejeVal,
                    trim((string) ($d['grado_academico'] ?? 'M.C.')),
                    trim((string) ($d['departamento_adscripcion'] ?? 'Comité Evaluador Reto Iguana ITNN')),
                    (int) ($d['orden_firma'] ?? 1),
                    array_key_exists('es_activo', $d) ? ((bool) $d['es_activo'] ? 1 : 0) : 1,
                ]
            );

            return response()->json([
                'success' => true,
                'message' => 'Integrante del Comité de Evaluación registrado y sincronizado correctamente.',
                'data'    => $res,
            ], 201);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No se pudo guardar el integrante del comité: ' . $e->getMessage(),
            ], 422);
        }
    }

    public function desactivar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->puedeGestionar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para desactivar integrantes del comité.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'cve_convocatoria' => ['required', 'string', 'max:20'],
            'curp'             => ['required', 'string', 'size:18'],
            'cve_cargo_comite' => ['required', 'string', 'max:25'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Identificadores incompletos.', 'errors' => $validator->errors()], 422);
        }

        $d = $validator->validated();
        DB::selectOne('CALL sp_eliminar_integrante_comite(?, ?, ?)', [
            trim((string) $d['cve_convocatoria']),
            strtoupper(trim((string) $d['curp'])),
            trim((string) $d['cve_cargo_comite']),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Integrante desactivado del comité sin borrado físico.',
        ]);
    }
}
