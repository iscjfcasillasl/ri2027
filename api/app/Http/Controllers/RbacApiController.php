<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class RbacApiController extends Controller
{
    /**
     * 1. PUT /api/personas/mi-perfil
     * Permite a cualquier persona autenticada actualizar sus datos civiles base (Entidad Central Persona).
     */
    public function actualizarMiPerfil(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'codigo' => 'UNAUTHORIZED',
                'mensaje' => 'No autorizado. Se requiere token o sesión activa.',
            ], 401);
        }

        $validated = $request->validate([
            'nombre'             => ['required', 'string', 'max:100'],
            'primer_apellido'    => ['required', 'string', 'max:100'],
            'segundo_apellido'   => ['nullable', 'string', 'max:100'],
            'telefono'           => ['nullable', 'string', 'max:20'],
            'correo_electronico' => ['required', 'email', 'max:150'],
            'codigo_postal'      => ['nullable', 'string', 'size:5'],
            'fecha_nacimiento'   => ['nullable', 'date'],
            'codigo_genero'      => ['nullable', 'string', 'in:M,F,O'],
        ]);

        try {
            DB::statement('CALL sp_actualizar_datos_persona_civil(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $user->curp,
                trim($validated['nombre']),
                trim($validated['primer_apellido']),
                !empty($validated['segundo_apellido']) ? trim($validated['segundo_apellido']) : null,
                !empty($validated['telefono']) ? trim($validated['telefono']) : null,
                trim(strtolower($validated['correo_electronico'])),
                !empty($validated['codigo_postal']) ? trim($validated['codigo_postal']) : null,
                !empty($validated['fecha_nacimiento']) ? $validated['fecha_nacimiento'] : null,
                !empty($validated['codigo_genero']) ? strtoupper($validated['codigo_genero']) : null,
            ]);

            $persona = DB::table('vw_personas_identidad')->where('curp', $user->curp)->first();

            return response()->json([
                'success' => true,
                'mensaje' => 'Información personal actualizada correctamente en la entidad central Persona.',
                'datos'   => [
                    'curp' => $persona->curp,
                    'nombre_completo' => trim("{$persona->nombre} {$persona->primer_apellido} " . ($persona->segundo_apellido ?? '')),
                    'nombre' => $persona->nombre,
                    'primer_apellido' => $persona->primer_apellido,
                    'segundo_apellido' => $persona->segundo_apellido,
                    'correo_electronico' => $persona->correo_electronico,
                    'telefono' => $persona->telefono,
                    'codigo_postal' => $persona->codigo_postal,
                    'codigo_genero' => $persona->codigo_genero,
                    'fecha_nacimiento' => $persona->fecha_nacimiento,
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error('Error en RbacApiController::actualizarMiPerfil: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'codigo' => 'INTERNAL_ERROR',
                'mensaje' => \App\Support\ErrorSeguro::mensajeSeguro($e, 'Error al actualizar los datos personales.'),
            ], 500);
        }
    }

    /**
     * 2. POST /api/vinculacion/planteles/{clave_plantel}/director
     * Sustituye al director de un plantel EMS preservando el correo institucional y registrando auditoría.
     */
    public function sustituirDirectorPlantel(Request $request, string $clave_plantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'codigo' => 'UNAUTHORIZED',
                'mensaje' => 'No autorizado.',
            ], 401);
        }

        // Políticas RBAC: Sólo Vinculación, Dirección ITNN o SuperAdmin pueden sustituir directores EMS
        $rolesAutorizados = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'DPTO_VINC'];
        if (!in_array($user->codigo_rol, $rolesAutorizados, true) && !$user->esSuperAdmin()) {
            return response()->json([
                'success' => false,
                'codigo' => 'FORBIDDEN',
                'mensaje' => 'No cuenta con privilegios institucionales para sustituir a la autoridad directiva del plantel.',
            ], 403);
        }

        $validated = $request->validate([
            'curp_nuevo_director'  => ['required', 'string', 'size:18'],
            'correo_institucional' => ['required', 'email', 'max:150'],
            'motivo'               => ['required', 'string', 'max:255'],
        ]);

        $clavePlantel = strtoupper(trim($clave_plantel));
        $curpNuevo = strtoupper(trim($validated['curp_nuevo_director']));
        $correoInst = strtolower(trim($validated['correo_institucional']));
        $motivo = trim($validated['motivo']);

        $folioMovimiento = 'MOV-DIR-' . date('Ymd') . '-' . strtoupper(Str::random(6));

        try {
            DB::statement('CALL sp_sustituir_director_plantel_ems(?, ?, ?, ?, ?, ?)', [
                $folioMovimiento,
                $clavePlantel,
                $curpNuevo,
                $correoInst,
                $user->curp,
                $motivo,
            ]);

            return response()->json([
                'success' => true,
                'mensaje' => "Sustitución de titular directivo procesada exitosamente para el plantel {$clavePlantel}.",
                'movimiento' => [
                    'folio_movimiento' => $folioMovimiento,
                    'clave_plantel' => $clavePlantel,
                    'curp_nuevo_director' => $curpNuevo,
                    'correo_institucional' => $correoInst,
                    'operador_curp' => $user->curp,
                    'motivo' => $motivo,
                    'fecha' => now()->toIso8601String(),
                ],
            ], 200);
        } catch (\Throwable $e) {
            Log::error("Error en sustituirDirectorPlantel ({$clavePlantel}): " . $e->getMessage());
            return response()->json([
                'success' => false,
                'codigo' => 'PROCESS_ERROR',
                'mensaje' => \App\Support\ErrorSeguro::mensajeSeguro($e, 'Error al procesar la sustitución directiva.'),
            ], 422);
        }
    }

    /**
     * 3. PATCH /api/planteles/{clave_plantel}/inscripciones/{folio_inscripcion}/dictamen
     * Dictamen formal (validación/rechazo) de inscripción de alumno por Director o Coordinador EMS.
     */
    public function dictaminarInscripcion(Request $request, string $clave_plantel, string $folio_inscripcion): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'codigo' => 'UNAUTHORIZED',
                'mensaje' => 'No autorizado.',
            ], 401);
        }

        $clavePlantel = strtoupper(trim($clave_plantel));
        $folio = trim($folio_inscripcion);

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user) && !$guard->esInscripcionSandbox($folio_inscripcion)) {
            return $guard->respuestaAislamiento('Operación bloqueada en Sandbox: solo puedes dictaminar inscripciones vinculadas a datos Demo.');
        }

        // ABAC Scoping: El usuario debe tener rol autorizado de plantilla/dirección o administración y pertenecer al plantel
        $rolEfectivo = app(\App\Services\Rbac\RbacAutorizacionService::class)->obtenerRolEfectivo($user);
        $rolesAutorizados = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS'];
        if (!in_array($rolEfectivo, $rolesAutorizados, true)) {
            return response()->json([
                'success' => false,
                'codigo' => 'FORBIDDEN_ROL',
                'mensaje' => 'Acceso denegado: tu rol actual no tiene permisos para dictaminar inscripciones.',
            ], 403);
        }

        $esAdmin = $user->esSuperAdmin() || in_array($rolEfectivo, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
        if (!$esAdmin) {
            $plantelUser = $user->clave_plantel_asignada;
            if (!$plantelUser || $plantelUser !== $clavePlantel) {
                return response()->json([
                    'success' => false,
                    'codigo' => 'FORBIDDEN_PLANTEL',
                    'mensaje' => 'Acceso denegado: Únicamente la autoridad asignada al plantel puede dictaminar sus aspirantes.',
                ], 403);
            }
        }

        $validated = $request->validate([
            'dictamen'        => ['required', 'string', 'in:CONF,RECH,OB,IC,REG,IR'],
            'motivo_dictamen' => ['nullable', 'string', 'max:500'],
        ]);

        $dictamen = strtoupper($validated['dictamen']);
        $observaciones = trim($validated['motivo_dictamen'] ?? "Dictamen emitido por {$user->codigo_rol}.");

        try {
            DB::statement('CALL sp_validar_inscripcion_alumno(?, ?, ?, ?)', [
                $folio,
                $user->curp,
                $dictamen,
                $observaciones,
            ]);

            return response()->json([
                'success' => true,
                'mensaje' => "El dictamen de la inscripción {$folio} se registró con éxito en estado: {$dictamen}.",
                'folio_inscripcion' => $folio,
                'clave_plantel'     => $clavePlantel,
                'estado_dictamen'   => $dictamen,
                'dictaminado_por'   => $user->curp,
                'fecha_dictamen'    => now()->toIso8601String(),
            ], 200);
        } catch (\Throwable $e) {
            Log::error("Error en dictaminarInscripcion ({$folio}): " . $e->getMessage());
            return response()->json([
                'success' => false,
                'codigo' => 'DICTAMEN_ERROR',
                'mensaje' => \App\Support\ErrorSeguro::mensajeSeguro($e, 'Error al dictaminar inscripción.'),
            ], 422);
        }
    }

    /**
     * 4. GET /api/publico/convocatorias/{codigo_convocatoria}/resultados
     * Consulta pública de resultados oficiales y dictamen de ganadores por eje temático.
     */
    public function consultarResultadosPublicos(Request $request, string $codigo_convocatoria): JsonResponse
    {
        $convocatoria = strtoupper(trim($codigo_convocatoria));
        $codigoEje = $request->query('eje');

        try {
            $query = DB::table('vw_resultados_oficiales_evento');

            if ($codigoEje) {
                $query->where('codigo_eje', trim($codigoEje));
            }

            $resultados = $query->orderBy('posicion_ranking', 'asc')->get()->map(static function ($row) {
                $r = (array) $row;
                unset($r['curp_alumno'], $r['correo_electronico']);
                return (object) $r;
            });

            return response()->json([
                'success'             => true,
                'convocatoria'        => $convocatoria,
                'filtro_eje'          => $codigoEje,
                'total_publicados'    => $resultados->count(),
                'resultados'          => $resultados,
                'fecha_publicacion'   => now()->toIso8601String(),
                'validez_institucional'=> 'Tecnológico Nacional de México — Campus ITNN Ruiz',
            ], 200);
        } catch (\Throwable $e) {
            Log::error("Error en consultarResultadosPublicos: " . $e->getMessage());
            return response()->json([
                'success' => false,
                'codigo' => 'QUERY_ERROR',
                'mensaje' => 'No fue posible consultar los resultados públicos en este momento.',
            ], 500);
        }
    }

    /**
     * 5. GET /api/consulta-folio-aspirante
     * Consulta pública y rápida de folio y estatus de aspirante para estudiantes EMS (PLA-092).
     * Consume estrictamente vistas normalizadas (vw_inscripciones_aspirantes, vw_personas_identidad, vw_planteles_participantes_postal).
     */
    public function consultarFolioAspirante(Request $request): JsonResponse
    {
        $curp = strtoupper(trim((string) $request->query('curp', '')));
        if (strlen($curp) < 10) {
            return response()->json([
                'success' => false,
                'message' => 'Ingresa una CURP válida.',
            ], 422);
        }

        try {
            $registro = DB::table('vw_inscripciones_aspirantes')
                ->where('curp_alumno', $curp)
                ->orderByDesc('fecha_inscripcion')
                ->first();

            if (!$registro) {
                return response()->json([
                    'success' => false,
                    'message' => 'No se encontró registro para la CURP proporcionada en la convocatoria activa.',
                ], 404);
            }

            $persona = DB::table('vw_personas_identidad')->where('curp', $curp)->first();
            $plantel = DB::table('vw_planteles_participantes_postal')->where('clave_plantel', $registro->clave_plantel)->first();

            return response()->json([
                'success' => true,
                'registro' => [
                    'folio_participante' => $registro->folio_participante_evento,
                    'folio_inscripcion'  => $registro->folio_inscripcion,
                    'nombre_completo'    => $persona->nombre_completo ?? 'Aspirante Registrado',
                    'nombre_plantel'     => $plantel->nombre_plantel ?? $registro->clave_plantel,
                    'subsistema'         => $plantel->siglas_subsistema ?? 'EMS',
                    'municipio'          => $plantel->municipio ?? '',
                    'codigo_estado'      => $registro->codigo_estado,
                    'estado_texto'       => in_array($registro->codigo_estado, ['CONF', 'VALIDADO', 'ACTIVO'], true) ? 'Participación Confirmada' : 'Pre-Registro en Proceso',
                    'es_confirmado'      => in_array($registro->codigo_estado, ['CONF', 'VALIDADO', 'ACTIVO'], true),
                ],
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'RbacApiController::consultarFolioAspirante', 'No fue posible consultar el folio en este momento.');
        }
    }

    /**
     * Resuelve el usuario estrictamente a partir de sesión web autenticada o token JWT verificado.
     * Prohibida la suplantación por cabeceras o parámetros no autenticados (PLA-120).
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
        } catch (\Throwable $e) {}

        return null;
    }
}
