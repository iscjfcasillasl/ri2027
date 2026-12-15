<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Rbac\RbacAutorizacionService;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResultadosInstitucionalesController extends Controller
{
    public function __construct(
        protected ResultadosInstitucionalesService $resultadosService,
        protected RbacAutorizacionService $rbacService
    ) {}

    /**
     * Obtiene los resultados de exámenes de sustentantes con estricta delimitación (Scoped) por rol y plantel.
     */
    public function obtenerResultados(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
            }
            $clavePlantel = $request->query('clave_plantel');
            $eje = $request->query('eje');

            if ($user && is_string($clavePlantel) && trim($clavePlantel) !== '') {
                if (!$this->rbacService->puedeAccederPlantel($user, $clavePlantel)) {
                    $this->rbacService->registrarAuditoria(
                        $user,
                        'resultados_institucionales',
                        'BLOQUEO_IDOR_PLANTEL',
                        $clavePlantel,
                        'DENEGADO',
                        'Intento de consultar resultados de un plantel ajeno al ámbito SCHOOL asignado.'
                    );

                    return response()->json([
                        'success' => false,
                        'message' => 'Aislamiento por plantel (Anti-IDOR): No tiene autorización para consultar resultados de otra institución.',
                    ], 403);
                }
            }

            $resultados = $this->resultadosService->obtenerResultadosExamen($user, $clavePlantel, $eje);

            return response()->json([
                'success'         => true,
                'total'           => count($resultados),
                'rol_solicitante' => $this->rbacService->estaEnModoSimulacion()
                    ? $this->rbacService->obtenerRolEfectivo($user)
                    : ($user?->codigo_rol ?? 'INVITADO'),
                'ambito_rbac'     => $this->rbacService->obtenerAmbitoEfectivo($user),
                'modo_simulacion' => $this->rbacService->estaEnModoSimulacion(),
                'plantel_scoped'  => $this->rbacService->obtenerPlantelAutorizado($user) ?? $clavePlantel,
                'resultados'      => $resultados,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en obtenerResultados: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al consultar los resultados de exámenes.',
            ], 500);
        }
    }

    /**
     * Obtiene las evaluaciones psicométricas de IQ y perfil vocacional (RIASEC) de alumnos.
     */
    public function obtenerIqVocacional(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
            }
            $clavePlantel = $request->query('clave_plantel');
            $tipoTest = $request->query('tipo_test');

            if ($user && !$this->rbacService->tienePermiso($user, 'iq_riasec.view')) {
                $this->rbacService->registrarAuditoria(
                    $user,
                    'psicometria_iq_riasec',
                    'DENEGACION_PERMISO',
                    'iq_riasec.view',
                    'DENEGADO',
                    'El rol actual no cuenta con autorización para consultar diagnósticos de IQ y RIASEC.'
                );

                return response()->json([
                    'success' => false,
                    'message' => 'No cuenta con el permiso iq_riasec.view para consultar evaluaciones psicométricas.',
                ], 403);
            }

            if ($user && is_string($clavePlantel) && trim($clavePlantel) !== '') {
                if (!$this->rbacService->puedeAccederPlantel($user, $clavePlantel)) {
                    $this->rbacService->registrarAuditoria(
                        $user,
                        'psicometria_iq_riasec',
                        'BLOQUEO_IDOR_PLANTEL',
                        $clavePlantel,
                        'DENEGADO',
                        'Intento de consultar diagnósticos IQ/RIASEC de otro plantel.'
                    );

                    return response()->json([
                        'success' => false,
                        'message' => 'Aislamiento por plantel (Anti-IDOR): No puede consultar evaluaciones de otra institución.',
                    ], 403);
                }
            }

            $evaluaciones = $this->resultadosService->obtenerEvaluacionesIqVocacional($user, $clavePlantel, $tipoTest);

            return response()->json([
                'success'         => true,
                'total'           => count($evaluaciones),
                'rol_solicitante' => $this->rbacService->estaEnModoSimulacion()
                    ? $this->rbacService->obtenerRolEfectivo($user)
                    : ($user?->codigo_rol ?? 'INVITADO'),
                'ambito_rbac'     => $this->rbacService->obtenerAmbitoEfectivo($user),
                'plantel_scoped'  => $this->rbacService->obtenerPlantelAutorizado($user) ?? $clavePlantel,
                'evaluaciones'    => $evaluaciones,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en obtenerIqVocacional: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al consultar las evaluaciones de IQ y perfil vocacional.',
            ], 500);
        }
    }

    /**
     * Obtiene el listado de docentes de la institución y el estatus de acreditación como evaluador.
     */
    public function obtenerDocentesEvaluadores(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
            }
            $clavePlantel = $request->query('clave_plantel');

            if (
                $user
                && !$this->rbacService->tienePermiso($user, 'docentes.view')
                && !$this->rbacService->tienePermiso($user, 'evaluadores.view')
            ) {
                $this->rbacService->registrarAuditoria(
                    $user,
                    'docentes_evaluadores',
                    'DENEGACION_PERMISO',
                    'docentes.view',
                    'DENEGADO',
                    'El perfil actual no tiene permiso para consultar plantillas docentes ni evaluadores.'
                );

                return response()->json([
                    'success' => false,
                    'message' => 'No cuenta con autorización para consultar el padrón de docentes y evaluadores.',
                ], 403);
            }

            if ($user && is_string($clavePlantel) && trim($clavePlantel) !== '') {
                if (!$this->rbacService->puedeAccederPlantel($user, $clavePlantel)) {
                    $this->rbacService->registrarAuditoria(
                        $user,
                        'docentes_evaluadores',
                        'BLOQUEO_IDOR_PLANTEL',
                        $clavePlantel,
                        'DENEGADO',
                        'Intento de consultar docentes de otro plantel educativo.'
                    );

                    return response()->json([
                        'success' => false,
                        'message' => 'Aislamiento por plantel (Anti-IDOR): Solo puede consultar docentes de su propio plantel.',
                    ], 403);
                }
            }

            $docentes = $this->resultadosService->obtenerDocentesEvaluadoresPlantel($user, $clavePlantel);

            return response()->json([
                'success'         => true,
                'total'           => count($docentes),
                'rol_solicitante' => $this->rbacService->estaEnModoSimulacion()
                    ? $this->rbacService->obtenerRolEfectivo($user)
                    : ($user?->codigo_rol ?? 'INVITADO'),
                'ambito_rbac'     => $this->rbacService->obtenerAmbitoEfectivo($user),
                'plantel_scoped'  => $this->rbacService->obtenerPlantelAutorizado($user) ?? $clavePlantel,
                'docentes'        => $docentes,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en obtenerDocentesEvaluadores: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al consultar la plantilla docente.',
            ], 500);
        }
    }

    /**
     * Obtiene los alumnos inscritos de la institución o globales.
     */
    public function obtenerAlumnos(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
            }
            $clavePlantel = $request->query('clave_plantel');

            if (
                $user
                && !$this->rbacService->tienePermiso($user, 'alumnos.view')
                && !$this->rbacService->tienePermiso($user, 'alumnos.view_school')
                && !$this->rbacService->tienePermiso($user, 'alumnos.view_own')
            ) {
                $this->rbacService->registrarAuditoria(
                    $user,
                    'padron_alumnos',
                    'DENEGACION_PERMISO',
                    'alumnos.view',
                    'DENEGADO',
                    'El perfil actual no tiene permiso para consultar el padrón de alumnos.'
                );

                return response()->json([
                    'success' => false,
                    'message' => 'No cuenta con autorización para consultar el padrón de alumnos.',
                ], 403);
            }

            if ($user && is_string($clavePlantel) && trim($clavePlantel) !== '') {
                if (!$this->rbacService->puedeAccederPlantel($user, $clavePlantel)) {
                    $this->rbacService->registrarAuditoria(
                        $user,
                        'padron_alumnos',
                        'BLOQUEO_IDOR_PLANTEL',
                        $clavePlantel,
                        'DENEGADO',
                        'Intento de consultar alumnos de un plantel distinto al autorizado.'
                    );

                    return response()->json([
                        'success' => false,
                        'message' => 'Aislamiento por plantel (Anti-IDOR): Solo puede consultar alumnos inscritos en su propio plantel.',
                    ], 403);
                }
            }

            $alumnos = $this->resultadosService->obtenerAlumnosInscritos($user, $clavePlantel);

            return response()->json([
                'success'         => true,
                'total'           => count($alumnos),
                'rol_solicitante' => $this->rbacService->estaEnModoSimulacion()
                    ? $this->rbacService->obtenerRolEfectivo($user)
                    : ($user?->codigo_rol ?? 'INVITADO'),
                'ambito_rbac'     => $this->rbacService->obtenerAmbitoEfectivo($user),
                'plantel_scoped'  => $this->rbacService->obtenerPlantelAutorizado($user) ?? $clavePlantel,
                'alumnos'         => $alumnos,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en obtenerAlumnos: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Ocurrió un error al consultar el padrón de alumnos.',
            ], 500);
        }
    }

    /**
     * Catálogo exhaustivo de tipos de usuario, sus alcances y su matriz de permisos.
     */
    public function obtenerTiposUsuario(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $catalogo = $this->resultadosService->obtenerCatalogoTiposUsuario();
        $rol = $this->rbacService->obtenerRolEfectivo($user);
        $esAdmin = in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'], true);

        return response()->json([
            'success'                => true,
            'total_perfiles'         => count($catalogo),
            'tipos_usuario'          => $catalogo,
            'contexto_rbac_actual'   => $this->rbacService->obtenerResumenContextoUsuario($user),
            'usuarios_canonicos_itnn'=> $esAdmin ? $this->rbacService->obtenerUsuariosCanonicosItnn() : [],
        ]);
    }

    /**
     * Retorna métricas de departamentos internos del ITNN.
     */
    public function obtenerMetricasDepartamento(Request $request, string $depto): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbacService->obtenerRolEfectivo($user);
        if ($rol === 'ALUM' || $this->rbacService->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            return response()->json(['success' => false, 'message' => 'Acceso restringido a métricas departamentales internas.'], 403);
        }

        $metricas = $this->resultadosService->obtenerMetricasDepartamentoItnn($depto);

        return response()->json([
            'success'  => true,
            'metricas' => $metricas,
        ]);
    }

    /**
     * Simula el cambio de perfil activo en MODO SIMULACIÓN AISLADO (SOLO LECTURA)
     * sin suplantar identidades ni reemplazar la sesión real del Super Administrador (Sección 11).
     */
    public function simularPerfil(Request $request): JsonResponse
    {
        $request->validate([
            'codigo_rol'    => ['required', 'string', 'in:SUPER_ADMIN,ADM,DIR_ITNN,SUB_ACAD,SUB_ADM,SUB_PLAN,DPTO_PLAN,DPTO_VINC,DPTO_ACAD,DPTO_PPP,DPTO_DEP,DPTO_ESC,COMITE_CB,DPTO_ING,DPTO_FIN,DPTO_RH,DPTO_MAT,DIR_EMS,DIR_PLANT,COORD_EMS,DOC_EVAL,DOC_ASESOR,ALUM'],
            'clave_plantel' => ['nullable', 'string', 'max:30'],
            'ejes'          => ['nullable', 'array'],
        ]);

        $rol = strtoupper((string) $request->input('codigo_rol'));
        $usuarioActual = $this->resolverUsuario($request);

        if (!$usuarioActual || !$this->rbacService->esUsuarioRealSuperAdmin($usuarioActual)) {
            $this->rbacService->registrarAuditoria(
                $usuarioActual,
                'seguridad_rbac',
                'INTENTO_SIMULACION_DENEGADO',
                $rol,
                'DENEGADO',
                'Usuario sin privilegios de Super Administrador intentó activar el Simulador de Perfiles.'
            );

            return response()->json([
                'success' => false,
                'message' => 'No tienes autorización para simular perfiles. Función exclusiva para Super Administrador.',
            ], 403);
        }

        $resultado = $this->rbacService->iniciarSimulacionPerfil(
            $usuarioActual,
            $rol,
            $request->input('clave_plantel'),
            $request->input('ejes')
        );

        session(['simulando_rol' => $rol]);

        return response()->json([
            'success'         => (bool) ($resultado['success'] ?? true),
            'message'         => $resultado['message'] ?? "Perfil simulado cambiado exitosamente a: {$rol}",
            'rol_simulado'    => $rol,
            'modo_simulacion' => (bool) ($resultado['modo_simulacion'] ?? true),
            'solo_lectura'    => (bool) ($resultado['solo_lectura'] ?? true),
            'ambito_simulado' => $resultado['ambito_simulado'] ?? $this->rbacService->obtenerAmbitoEfectivo($usuarioActual, $rol),
            'user' => [
                'curp'          => $usuarioActual->curp,
                'name'          => $usuarioActual->name,
                'codigo_rol'    => $rol,
                'rol_real'      => $usuarioActual->codigo_rol,
                'rol_etiqueta'  => $rol,
                'clave_plantel' => $resultado['plantel_simulado'] ?? $usuarioActual->clave_plantel_asignada,
            ],
        ], (int) ($resultado['status'] ?? 200));
    }

    /**
     * Finaliza el Modo Simulación y restaura la vista del perfil real del Super Administrador.
     */
    public function detenerSimulacion(Request $request): JsonResponse
    {
        $usuarioActual = $this->resolverUsuario($request);
        session()->forget('simulando_rol');

        $resultado = $this->rbacService->detenerSimulacionPerfil($usuarioActual);

        return response()->json($resultado, (int) ($resultado['status'] ?? 200));
    }

    /**
     * Permite a un usuario con múltiples roles asignados cambiar su perfil activo de trabajo.
     */
    public function cambiarPerfilActivo(Request $request): JsonResponse
    {
        $request->validate([
            'codigo_rol' => ['required', 'string', 'max:20'],
        ]);

        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado. Debe iniciar sesión.',
            ], 401);
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user) && !$guard->esPersonaSandbox((string) $validated['curp_alumno'])) {
            return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes evaluar sustentantes Demo.');
        }

        $resultado = $this->rbacService->cambiarPerfilActivo($user, (string) $request->input('codigo_rol'));

        return response()->json($resultado, (int) ($resultado['status'] ?? 200));
    }

    /**
     * Devuelve el estado completo del sistema RBAC para el usuario autenticado.
     */
    public function obtenerContextoRbac(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
        }

        $rol = $this->rbacService->obtenerRolEfectivo($user);
        $esAdmin = in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'], true);

        return response()->json([
            'success'                 => true,
            'contexto'                => $this->rbacService->obtenerResumenContextoUsuario($user),
            'usuarios_canonicos_itnn' => $esAdmin ? $this->rbacService->obtenerUsuariosCanonicosItnn() : [],
        ]);
    }

    /**
     * Endpoint de evaluación académica de sustentante por Docente Evaluador (DOC_EVAL).
     * Aplica en el servidor la REGLA OBLIGATORIA DE EXCLUSIÓN ESTRICTA POR PLANTEL (Sección 3 Rol 4).
     */
    public function evaluarSustentante(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'curp_alumno'          => ['required', 'string', 'size:18'],
            'clave_plantel_alumno' => ['nullable', 'string', 'max:30'],
            'codigo_eje'           => ['nullable', 'string', 'max:20'],
            'puntaje'              => ['required', 'numeric', 'min:0', 'max:100'],
            'observaciones'        => ['nullable', 'string', 'max:500'],
        ]);

        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado. Debe iniciar sesión.',
            ], 401);
        }

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->esSandboxActivo($request, $user) && !$guard->esPersonaSandbox((string) $validated['curp_alumno'])) {
            return $guard->respuestaAislamiento('En el entorno Sandbox solo puedes evaluar sustentantes Demo.');
        }

        $verificacion = $this->rbacService->validarEvaluacionSustentantePorEvaluador(
            $user,
            (string) $validated['curp_alumno'],
            $validated['clave_plantel_alumno'] ?? null,
            $validated['codigo_eje'] ?? null
        );

        if (!$verificacion['autorizado']) {
            return response()->json([
                'success'                 => false,
                'bloqueo_exclusion'       => true,
                'clave_plantel_evaluador' => $verificacion['clave_plantel_evaluador'],
                'clave_plantel_alumno'    => $verificacion['clave_plantel_alumno'],
                'message'                 => $verificacion['motivo'],
            ], 403);
        }

        $this->rbacService->registrarAuditoria(
            $user,
            'evaluaciones',
            'CALIFICACION_SUSTENTANTE_AUTORIZADA',
            (string) $validated['curp_alumno'],
            'AUTORIZADO',
            'Calificación registrada cumpliendo exclusión por plantel y eje asignado.'
        );

        return response()->json([
            'success'                 => true,
            'curp_evaluador'          => $user->curp,
            'curp_alumno'             => strtoupper((string) $validated['curp_alumno']),
            'clave_plantel_evaluador' => $verificacion['clave_plantel_evaluador'],
            'clave_plantel_alumno'    => $verificacion['clave_plantel_alumno'],
            'puntaje'                 => (float) $validated['puntaje'],
            'message'                 => $verificacion['motivo'],
        ]);
    }

    /**
     * Asigna un rol a un usuario validando jerarquía, no auto-escalamiento y protección de usuarios canónicos.
     */
    public function asignarRolRbac(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_rol'    => ['required', 'string', 'max:20'],
            'es_principal'  => ['nullable', 'boolean'],
        ]);

        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $res = $this->rbacService->asignarRolUsuario(
            $user,
            (string) $validated['curp_objetivo'],
            (string) $validated['codigo_rol'],
            (bool) ($validated['es_principal'] ?? false)
        );

        return response()->json($res, (int) ($res['status'] ?? 200));
    }

    /**
     * Revoca un rol a un usuario respetando la protección de usuarios canónicos del ITNN.
     */
    public function revocarRolRbac(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_rol'    => ['required', 'string', 'max:20'],
        ]);

        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $res = $this->rbacService->revocarRolUsuario(
            $user,
            (string) $validated['curp_objetivo'],
            (string) $validated['codigo_rol']
        );

        return response()->json($res, (int) ($res['status'] ?? 200));
    }

    /**
     * Valida, observa o aprueba formalmente la inscripción de un alumno bajo la política ABAC del coordinador.
     */
    public function validarInscripcionAlumno(Request $request): JsonResponse
    {
        $request->validate([
            'folio_inscripcion' => ['required', 'string', 'max:25'],
            'nuevo_estado'      => ['required', 'string', 'in:CONF,CF,OB,IC,REG,IR'],
            'observaciones'     => ['nullable', 'string', 'max:500'],
        ]);

        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado. Se requiere iniciar sesión.',
            ], 401);
        }

        $folio = trim((string) $request->input('folio_inscripcion'));
        $guard = app(\App\Services\SandboxGuardService::class);
        $enSandbox = $guard->esSandboxActivo($request, $user);

        if ($enSandbox) {
            if (!$guard->esInscripcionSandbox($folio)) {
                return response()->json([
                    'success'          => false,
                    'sandbox_isolated' => true,
                    'modo_simulacion'  => true,
                    'message'          => 'Operación bloqueada en entorno Sandbox: solo puedes validar inscripciones Demo.',
                ], 403);
            }
        } elseif ($this->rbacService->estaEnModoSimulacion()) {
            return response()->json([
                'success'          => false,
                'modo_simulacion'  => true,
                'message'          => 'Operación bloqueada: No se permite modificar inscripciones durante el Modo Simulación (Solo Lectura).',
            ], 403);
        }

        try {
            $nuevoEstado = strtoupper(trim((string) $request->input('nuevo_estado')));
            $observaciones = trim((string) ($request->input('observaciones') ?? 'Validación realizada desde el panel institucional.'));

            // PLA-151: Bloquear validación/confirmación si el estudiante no cuenta con correo electrónico válido
            // (indispensable para el envío del enlace de activación y registro oficial).
            if (in_array($nuevoEstado, ['CONF', 'CF'], true)) {
                $registroAlumno = DB::table('vw_alumnos_inscritos_resultados')
                    ->where('folio_inscripcion', $folio)
                    ->first();

                $correoAlumno = trim((string) ($registroAlumno?->correo_electronico ?? ''));
                if ($correoAlumno === '' && ! empty($registroAlumno?->curp_alumno)) {
                    $correoAlumno = trim((string) (DB::table('vw_personas_identidad')
                        ->where('curp', $registroAlumno->curp_alumno)
                        ->value('correo_electronico') ?? ''));
                }

                $esCorreoInvalido = $correoAlumno === ''
                    || filter_var($correoAlumno, FILTER_VALIDATE_EMAIL) === false
                    || str_ends_with(strtolower($correoAlumno), '@sin-correo.local')
                    || strtolower($correoAlumno) === 'correo@institucion.edu.mx';

                if ($esCorreoInvalido) {
                    return response()->json([
                        'success'         => false,
                        'requiere_correo' => true,
                        'message'         => 'No se puede enviar la validación porque el estudiante no tiene un correo electrónico válido registrado. Captura primero su correo en "Editar datos del alumno", ya que por ese medio se envía la activación de cuenta y el registro oficial.',
                    ], 422);
                }
            }

            DB::statement('CALL sp_validar_inscripcion_alumno(?, ?, ?, ?)', [
                $folio,
                $user->curp,
                $nuevoEstado,
                $observaciones,
            ]);

            return response()->json([
                'success' => true,
                'message' => "La inscripción {$folio} ha sido actualizada al estatus {$nuevoEstado} correctamente.",
                'folio' => $folio,
                'nuevo_estado' => $nuevoEstado,
            ]);
        } catch (\PDOException $e) {
            if (str_contains($e->getMessage(), 'ABAC Denegado')) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado por política ABAC: Solo el coordinador o director del plantel asignado puede validar a sus propios aspirantes.',
                ], 403);
            }

            return \App\Support\ErrorSeguro::responder(
                $e,
                'ResultadosInstitucionalesController@validarInscripcion',
                'No fue posible validar la inscripción del aspirante en este momento.',
                500
            );
        }
    }

    /**
     * Actualiza los datos de un alumno sustentante inscrito (nombre, CURP, contacto, semestre).
     */
    public function actualizarAlumno(Request $request, string $folio): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$user) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado. Se requiere iniciar sesión.',
            ], 401);
        }

        $folio = trim($folio);
        $guard = app(\App\Services\SandboxGuardService::class);
        if ($guard->solicitaCambioContrasena($request) && ($guard->esSandboxActivo($request, $user) || $guard->esInscripcionSandbox($folio))) {
            return $guard->respuestaBloqueoContrasena();
        }
        if ($guard->esSandboxActivo($request, $user)) {
            if (!$guard->esInscripcionSandbox($folio)) {
                return response()->json([
                    'success'          => false,
                    'sandbox_isolated' => true,
                    'modo_simulacion'  => true,
                    'message'          => 'Operación bloqueada en entorno Sandbox: solo puedes editar registros Demo.',
                ], 403);
            }
        } elseif ($this->rbacService->estaEnModoSimulacion()) {
            return response()->json([
                'success'         => false,
                'modo_simulacion' => true,
                'message'         => 'Operación bloqueada: No se permite editar registros durante el Modo Simulación (Solo Lectura).',
            ], 403);
        }

        $validated = $request->validate([
            'nombre'             => ['required', 'string', 'max:100'],
            'primer_apellido'    => ['required', 'string', 'max:100'],
            'segundo_apellido'   => ['nullable', 'string', 'max:100'],
            'curp'               => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/'],
            'correo_electronico' => ['required', 'email', 'max:150'],
            'telefono'           => ['nullable', 'string', 'max:20'],
            'semestre'           => ['nullable', 'integer', 'min:1', 'max:12'],
            'numero_control_ems' => ['nullable', 'string', 'max:50'],
        ]);

        $inscripcion = DB::table('vw_inscripciones_aspirantes')->where('folio_inscripcion', $folio)->first();
        if (!$inscripcion) {
            return response()->json([
                'success' => false,
                'message' => "La inscripción con folio {$folio} no fue encontrada.",
            ], 404);
        }

        // Validación de permisos ABAC si no es Admin / SuperAdmin
        if (!$user->esSuperAdmin() && !in_array($user->codigo_rol, ['ADM', 'SUPER_ADMIN'], true)) {
            $clavePlantelUser = $user->clave_plantel_asignada;
            if (!$clavePlantelUser || $clavePlantelUser !== $inscripcion->clave_plantel) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado por política ABAC: No tiene autorización para modificar alumnos de otro plantel.',
                ], 403);
            }
        }

        $nuevaCurp = strtoupper(trim($validated['curp']));

        try {
            DB::select('CALL sp_actualizar_datos_sustentante(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $folio,
                $user->curp,
                trim($validated['nombre']),
                trim($validated['primer_apellido']),
                !empty($validated['segundo_apellido']) ? trim($validated['segundo_apellido']) : null,
                $nuevaCurp,
                trim($validated['correo_electronico']),
                !empty($validated['telefono']) ? trim($validated['telefono']) : null,
                isset($validated['semestre']) ? (int) $validated['semestre'] : null,
                !empty($validated['numero_control_ems']) ? trim($validated['numero_control_ems']) : null,
            ]);

            return response()->json([
                'success' => true,
                'message' => "Los datos del aspirante con folio {$folio} han sido actualizados exitosamente.",
                'folio'   => $folio,
                'curp'    => $nuevaCurp,
                'nombre_completo' => trim("{$validated['nombre']} {$validated['primer_apellido']} " . ($validated['segundo_apellido'] ?? '')),
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                "ResultadosInstitucionalesController@actualizarAlumno({$folio})",
                'No fue posible actualizar los datos del sustentante en este momento.',
                422
            );
        }
    }

    /**
     * Obtiene los alumnos desde la vista 5NF vw_alumnos_coordinador_plantel con scoping por plantel.
     */
    public function obtenerAlumnosCoordinador(Request $request): JsonResponse
    {
        try {
            $user = $this->resolverUsuario($request);
            if (! $user) {
                return response()->json(['success' => false, 'message' => 'Sesión requerida.'], 401);
            }

            $rol = $this->rbacService->obtenerRolEfectivo($user);
            if ($rol === 'ALUM') {
                return response()->json(['success' => false, 'message' => 'Acceso restringido al padrón escolar.'], 403);
            }

            $query = DB::table('vw_alumnos_coordinador_plantel');

            // Excluir estrictamente alumnos/planteles DEMO/Sandbox en operación real (PLA-140)
            $esActorDemo = str_starts_with(strtoupper((string) ($user->curp ?? '')), 'DEMO')
                || str_starts_with(strtoupper((string) ($user->curp ?? '')), 'SBX');
            if (!$esActorDemo) {
                $query->where('curp_alumno', 'not like', 'DEMO%')
                    ->where('curp_alumno', 'not like', 'SBX%')
                    ->where('clave_plantel', 'not like', '18DEMO%')
                    ->where('clave_plantel', 'not like', 'DEMO%')
                    ->where(static function ($q): void {
                        $q->whereNull('correo_electronico')
                            ->orWhere(static function ($q2): void {
                                $q2->where('correo_electronico', 'not like', 'demo.%')
                                    ->where('correo_electronico', 'not like', '%@retoiguana.mx');
                            });
                    });
            }

            if ($this->rbacService->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
                $clavePlantel = trim((string) ($user->clave_plantel_asignada ?? ''));
                if ($clavePlantel === '') {
                    return response()->json(['success' => false, 'message' => 'Plantel no asignado en la cuenta escolar.'], 403);
                }
                $query->where('clave_plantel', $clavePlantel);
            } elseif ($request->filled('clave_plantel')) {
                $query->where('clave_plantel', $request->query('clave_plantel'));
            }

            if ($request->filled('estado')) {
                $query->where('estado_inscripcion', $request->query('estado'));
            }

            $alumnos = $query->orderBy('nombre_completo')->get();

            return response()->json([
                'success' => true,
                'total' => $alumnos->count(),
                'alumnos' => $alumnos,
            ]);
        } catch (\Throwable $e) {
            Log::error('Error en obtenerAlumnosCoordinador: ' . $e->getMessage());
            return response()->json([
                'success' => false,
                'message' => 'Error al consultar aspirantes de la institución.',
            ], 500);
        }
    }

    /**
     * Resuelve el usuario activo de la petición.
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
