<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Planteles\CoordinadorPlantelService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class CoordinadorPlantelController extends Controller
{
    public function __construct(
        private readonly CoordinadorPlantelService $coordinadorService
    ) {}

    /**
     * Resuelve el usuario actual.
     */
    protected function resolverUsuario(Request $request): ?User
    {
        return Auth::guard('web')->user() ?? auth('api')->user();
    }

    /**
     * Lista los coordinadores asignados a planteles de EMS.
     */
    public function listar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $clavePlantel = $request->query('clave_plantel');
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);

        if ($rol === 'ALUM') {
            return response()->json(['success' => false, 'message' => 'Acceso restringido al directorio institucional.'], 403);
        }

        $query = DB::table('vw_coordinadores_planteles_directorio');

        // Excluir datos DEMO/Sandbox en operación real (PLA-140)
        $esActorDemo = str_starts_with(strtoupper((string) ($user->curp ?? '')), 'DEMO')
            || str_starts_with(strtoupper((string) ($user->curp ?? '')), 'SBX');
        if (!$esActorDemo) {
            $query->where('curp_coordinador', 'not like', 'DEMO%')
                ->where('curp_coordinador', 'not like', 'SBX%')
                ->where('clave_plantel', 'not like', '18DEMO%')
                ->where('clave_plantel', 'not like', 'DEMO%');
        }

        // Scoping estricto por plantel si es personal EMS (incluye rechazo ante plantel vacío)
        if ($rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $claveUser = trim((string) ($user->clave_plantel_asignada ?? ''));
            if ($claveUser === '') {
                return response()->json(['success' => false, 'message' => 'No cuentas con un plantel asignado válido.'], 403);
            }
            $query->where('clave_plantel', $claveUser);
        } elseif (!empty($clavePlantel) && $clavePlantel !== 'TODOS') {
            $query->where('clave_plantel', $clavePlantel);
        }

        if ($request->query('estado') === 'ACT') {
            $query->where('codigo_estado', 'ACT')->whereNull('fecha_fin');
        }

        $coordinadores = $query->orderByDesc('fecha_inicio')->get();

        return response()->json([
            'success' => true,
            'total'   => $coordinadores->count(),
            'coordinadores' => $coordinadores,
        ]);
    }

    /**
     * Lista los planteles EMS inscritos en la convocatoria vigente elegibles para designar coordinador (SP/View-Only).
     */
    public function plantelesElegibles(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);
        if ($rol === 'ALUM') {
            return response()->json(['success' => false, 'message' => 'Acceso restringido al catálogo de planteles.'], 403);
        }

        $convActiva = DB::table('vw_convocatorias_catalogo')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->first()
            ?? DB::table('vw_convocatorias_catalogo')
                ->where('es_cerrada', 0)
                ->orderByDesc('anio')
                ->first();

        $codigoConv = (string) ($convActiva?->codigo_convocatoria ?? '');
        $query = DB::table('vw_convocatoria_planteles_participantes as cpp')
            ->join('vw_planteles_busqueda_completa as pl', 'pl.clave_plantel', '=', 'cpp.clave_plantel')
            ->whereNull('pl.deleted_at')
            ->whereNotIn('cpp.codigo_estado', ['BAJA', 'RECH', 'CANCELADA'])
            ->select([
                'pl.clave_plantel',
                'pl.nombre',
                'pl.nombre as nombre_plantel',
                'pl.codigo_subsistema',
                'pl.siglas_subsistema',
                'pl.municipio',
                'cpp.codigo_convocatoria',
                'cpp.codigo_estado as estado_convocatoria',
            ]);

        if ($codigoConv !== '') {
            $query->where('cpp.codigo_convocatoria', $codigoConv);
        }

        // Excluir planteles DEMO/TEST/Sandbox para usuarios reales (PLA-140 / PLA-148)
        $esActorDemo = str_starts_with(strtoupper((string) ($user->curp ?? '')), 'DEMO')
            || str_starts_with(strtoupper((string) ($user->curp ?? '')), 'SBX');
        if (!$esActorDemo) {
            $query->where('pl.clave_plantel', 'not like', '18DEMO%')
                ->where('pl.clave_plantel', 'not like', 'DEMO%')
                ->where('pl.clave_plantel', 'not like', 'TEST%')
                ->where('pl.clave_plantel', 'not like', 'SBX%')
                ->where('pl.clave_plantel', 'not like', 'PRUEBA%');
        }

        if ($rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $claveUser = trim((string) ($user->clave_plantel_asignada ?? ''));
            if ($claveUser === '') {
                return response()->json(['success' => false, 'message' => 'No cuentas con un plantel asignado válido.'], 403);
            }
            $query->where('pl.clave_plantel', $claveUser);
        }

        $termino = trim((string) $request->query('q', ''));
        if ($termino !== '') {
            $like = '%' . $termino . '%';
            $query->where(static function ($q) use ($like): void {
                $q->where('pl.clave_plantel', 'like', $like)
                    ->orWhere('pl.nombre', 'like', $like)
                    ->orWhere('pl.municipio', 'like', $like);
            });
        }

        $planteles = $query->orderBy('pl.nombre')->get();

        return response()->json([
            'success'             => true,
            'codigo_convocatoria' => $codigoConv,
            'total'               => $planteles->count(),
            'data'                => $planteles,
        ]);
    }

    /**
     * Consulta los datos de una persona por CURP para hidratar el Wizard sin alterar identidad registrada.
     */
    public function consultarCurp(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $esAdmin = $user->esSuperAdmin() || in_array($rol, ['ADM', 'SUPER_ADMIN'], true);
        $esDirector = in_array($rol, ['DIR_EMS', 'DIR_PLANT'], true);
        if (!$esAdmin && !$esDirector) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado para consultar CURP de coordinadores.'], 403);
        }

        $curp = strtoupper(trim((string) $request->query('curp', '')));
        if (preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/', $curp) !== 1) {
            return response()->json([
                'success' => false,
                'message' => 'La CURP ingresada no cumple con el formato oficial de 18 caracteres.',
            ], 422);
        }

        $clavePlantel = $request->query('clave_plantel');
        if ($esDirector && !$esAdmin) {
            $clavePlantel = $user->clave_plantel_asignada;
        }

        $info = $this->coordinadorService->consultarPorCurp($curp, $clavePlantel !== null ? (string) $clavePlantel : null);

        // Si no existe previamente en el padrón ni como alumno, exigir validación RENAPO estricta (fecha calendario y entidad)
        if (! ($info['existe_persona'] ?? false) && ! ($info['es_alumno'] ?? false)) {
            $errorCurp = $this->coordinadorService->validarCurpRenapoEstricta($curp);
            if ($errorCurp !== null) {
                return response()->json([
                    'success' => false,
                    'message' => $errorCurp,
                ], 422);
            }
        }

        return response()->json(array_merge(['success' => true], $info));
    }

    /**
     * Designa (o ratifica/traslada) a un coordinador para un plantel.
     */
    public function designar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $validated = $request->validate([
            'clave_plantel'      => ['required', 'string', 'max:30'],
            'curp'               => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/'],
            'nombre'             => ['required', 'string', 'min:2', 'max:100'],
            'primer_apellido'    => ['required', 'string', 'min:2', 'max:100'],
            'segundo_apellido'   => ['nullable', 'string', 'max:100'],
            'correo_acceso'      => ['required', 'email:rfc', 'max:150'],
            'telefono'           => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'codigo_genero'      => ['nullable', 'string', 'in:M,F,H'],
            'fecha_nacimiento'   => ['nullable', 'date'],
            'codigo_postal'      => ['nullable', 'string', 'max:10'],
            'id_asentamiento'    => ['nullable', 'string', 'max:30'],
            'calle'              => ['nullable', 'string', 'max:150'],
            'numero_exterior'    => ['nullable', 'string', 'max:30'],
            'numero_interior'    => ['nullable', 'string', 'max:30'],
            'oficio_designacion' => ['nullable', 'string', 'max:100'],
            'fecha_inicio'       => ['nullable', 'date'],
            'confirmar_traslado' => ['nullable', 'boolean'],
        ], [
            'clave_plantel.required'   => 'Selecciona un plantel participante de la convocatoria vigente.',
            'curp.required'            => 'La CURP oficial es obligatoria.',
            'curp.size'                => 'La CURP debe tener exactamente 18 caracteres.',
            'curp.regex'               => 'El formato de la CURP oficial no es válido.',
            'nombre.required'          => 'El nombre del coordinador es obligatorio.',
            'nombre.min'               => 'El nombre debe contener al menos 2 caracteres.',
            'primer_apellido.required' => 'El primer apellido es obligatorio.',
            'correo_acceso.required'   => 'El correo electrónico institucional es obligatorio.',
            'correo_acceso.email'      => 'Ingresa un correo electrónico con formato válido.',
            'telefono.regex'           => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
        ]);

        $clavePlantel = trim($validated['clave_plantel']);
        $curp = strtoupper(trim($validated['curp']));

        $errorCurp = $this->coordinadorService->validarCurpRenapoEstricta($curp);
        if ($errorCurp !== null) {
            return response()->json([
                'success' => false,
                'message' => $errorCurp,
            ], 422);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $esAdmin = $user->esSuperAdmin() || in_array($rol, ['ADM', 'SUPER_ADMIN'], true);
        $esDirector = in_array($rol, ['DIR_EMS', 'DIR_PLANT'], true);

        // Regla: Solo directores de plantel en su adscripción o super admins pueden designar
        if (!$esAdmin && !$esDirector) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Los coordinadores solo pueden ser agregados y designados vía el Director del Plantel o Super Administrador.',
            ], 403);
        }

        if ($esDirector && !$esAdmin) {
            $clavePlantelUser = $user->clave_plantel_asignada;
            if (!$clavePlantelUser || $clavePlantelUser !== $clavePlantel) {
                return response()->json([
                    'success' => false,
                    'message' => 'ABAC Denegado: Como Director de Plantel solo puede designar coordinadores para su propio plantel de adscripción (' . ($clavePlantelUser ?: 'Sin adscripción') . ').',
                ], 403);
            }
        }

        try {
            $opciones = [
                'nombre'             => trim($validated['nombre']),
                'primer_apellido'    => trim($validated['primer_apellido']),
                'segundo_apellido'   => !empty($validated['segundo_apellido']) ? trim($validated['segundo_apellido']) : null,
                'correo_acceso'      => trim($validated['correo_acceso']),
                'telefono'           => !empty($validated['telefono']) ? trim($validated['telefono']) : null,
                'codigo_genero'      => !empty($validated['codigo_genero']) ? ($validated['codigo_genero'] === 'H' ? 'M' : $validated['codigo_genero']) : null,
                'fecha_nacimiento'   => !empty($validated['fecha_nacimiento']) ? $validated['fecha_nacimiento'] : null,
                'codigo_postal'      => !empty($validated['codigo_postal']) ? trim($validated['codigo_postal']) : null,
                'id_asentamiento'    => !empty($validated['id_asentamiento']) ? trim($validated['id_asentamiento']) : null,
                'calle'              => !empty($validated['calle']) ? trim($validated['calle']) : null,
                'numero_exterior'    => !empty($validated['numero_exterior']) ? trim($validated['numero_exterior']) : null,
                'numero_interior'    => !empty($validated['numero_interior']) ? trim($validated['numero_interior']) : null,
                'oficio_designacion' => !empty($validated['oficio_designacion']) ? trim($validated['oficio_designacion']) : null,
                'fecha_inicio'       => $validated['fecha_inicio'] ?? now()->toDateString(),
                'confirmar_traslado' => $request->boolean('confirmar_traslado'),
            ];

            $resultado = $this->coordinadorService->designar($clavePlantel, $curp, $opciones);

            return response()->json([
                'success'   => true,
                'message'   => "Coordinador(a) designado exitosamente para el plantel {$clavePlantel}.",
                'resultado' => $resultado,
            ]);
        } catch (DomainException $e) {
            $requiereTraslado = str_contains($e->getMessage(), 'ya es coordinadora vigente del plantel');

            return response()->json([
                'success' => false,
                'code'    => $requiereTraslado ? 'TRASLADO_REQUERIDO' : 'VALIDACION_NEGOCIO',
                'message' => $e->getMessage(),
            ], $requiereTraslado ? 409 : 422);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'CoordinadorPlantelController@designar',
                'Ocurrió un error al procesar la designación del coordinador.',
                500
            );
        }
    }

    /**
     * Concluye formalmente el periodo vigente del coordinador.
     */
    public function concluir(Request $request, string $clavePlantel, string $curp): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $clavePlantel = trim($clavePlantel);
        $curp = strtoupper(trim($curp));

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $esAdmin = $user->esSuperAdmin() || in_array($rol, ['ADM', 'SUPER_ADMIN'], true);
        $esDirector = in_array($rol, ['DIR_EMS', 'DIR_PLANT'], true);

        if (!$esAdmin && !$esDirector) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: Solo el Director del Plantel o un Super Administrador pueden concluir periodos de coordinación.',
            ], 403);
        }

        if ($esDirector && !$esAdmin) {
            $clavePlantelUser = $user->clave_plantel_asignada;
            if (!$clavePlantelUser || $clavePlantelUser !== $clavePlantel) {
                return response()->json([
                    'success' => false,
                    'message' => 'ABAC Denegado: Solo puede concluir periodos de coordinadores pertenecientes a su propio plantel de adscripción.',
                ], 403);
            }
        }

        try {
            DB::statement('CALL sp_concluir_periodo_coordinador(?, ?)', [
                $clavePlantel,
                $curp,
            ]);

            return response()->json([
                'success' => true,
                'message' => "El periodo de coordinación de {$curp} en el plantel {$clavePlantel} ha concluido satisfactoriamente.",
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'CoordinadorPlantelController@concluir',
                'No fue posible concluir el periodo de coordinación en este momento.',
                500
            );
        }
    }
}
