<?php

declare(strict_types=1);

namespace App\Services\Planteles;

use App\Services\Rbac\RbacAutorizacionService;
use App\Services\SandboxGuardService;
use App\Support\ErrorSeguro;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Throwable;

/**
 * Servicio de dominio para administración de sustentantes y personal operativo de planteles EMS (PLA-147).
 * Extraído de PlantelesEmsController bajo arquitectura SP-Only y manejo seguro de excepciones.
 */
final class PersonalPlantelService
{
    public function __construct(
        private readonly RbacAutorizacionService $rbac,
        private readonly SandboxGuardService $sandboxGuard
    ) {}

    public function actualizarAlumnoInstitucional(Request $request, string $folio): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        if (! in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'SUPER_ADMIN', 'ADM'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso restringido: solo el personal directivo o coordinador puede editar sustentantes.',
            ], 403);
        }

        $enSandbox = $this->sandboxGuard->esSandboxActivo($request, $user);
        if ($enSandbox && $this->sandboxGuard->solicitaCambioContrasena($request)) {
            return $this->sandboxGuard->respuestaBloqueoContrasena();
        }

        $folioLimpio = trim($folio);
        if ($enSandbox && ! $this->sandboxGuard->esInscripcionSandbox($folioLimpio)) {
            return $this->sandboxGuard->respuestaAislamiento('En el entorno Sandbox solo puedes editar alumnos vinculados a datos Demo.');
        }

        $alumno = DB::table('vw_alumnos_inscritos_resultados')
            ->where('folio_inscripcion', $folioLimpio)
            ->first();

        if (! $alumno) {
            return response()->json([
                'success' => false,
                'message' => 'El aspirante con el folio especificado no existe o no se encuentra inscrito.',
            ], 404);
        }

        if (in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT'], true)) {
            $plantelAsignado = trim((string) ($user->clave_plantel_asignada ?? ''));
            if ($plantelAsignado === '' || $alumno->clave_plantel !== $plantelAsignado) {
                return response()->json([
                    'success' => false,
                    'message' => 'Acceso denegado: solo puedes gestionar alumnos pertenecientes a tu institución.',
                ], 403);
            }
        }

        $validated = $request->validate([
            'nombre'             => ['required', 'string', 'max:100'],
            'primer_apellido'    => ['required', 'string', 'max:100'],
            'segundo_apellido'   => ['nullable', 'string', 'max:100'],
            'curp'               => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/'],
            'correo_electronico' => ['required', 'email:rfc', 'max:150'],
            'telefono'           => ['nullable', 'string', 'regex:/^[0-9]{10}$/'],
            'numero_control_ems' => ['required', 'string', 'min:3', 'max:50'],
            'semestre'           => ['required', 'integer', 'between:1,6'],
            'calle'              => ['nullable', 'string', 'max:150'],
            'numero_exterior'    => ['nullable', 'string', 'max:20'],
            'numero_interior'    => ['nullable', 'string', 'max:20'],
            'codigo_postal'      => ['nullable', 'string', 'max:5'],
            'id_asentamiento'    => ['nullable', 'string', 'max:10'],
            'participa_evento'   => ['nullable'],
        ], [
            'nombre.required'             => 'El nombre del estudiante es obligatorio.',
            'primer_apellido.required'    => 'El primer apellido es obligatorio.',
            'curp.required'               => 'La CURP es obligatoria (18 caracteres oficiales).',
            'curp.regex'                  => 'La CURP no cumple con el formato oficial de RENAPO.',
            'correo_electronico.required' => 'El correo electrónico es obligatorio.',
            'numero_control_ems.required' => 'El número de control o matrícula escolar es obligatorio.',
            'semestre.required'           => 'Debes indicar el semestre en curso.',
            'semestre.between'            => 'El semestre debe estar comprendido entre 1 y 6.',
            'telefono.regex'              => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
        ]);

        try {
            DB::beginTransaction();
            $curpOriginal = $alumno->curp_alumno;
            $personaActual = DB::table('vw_personas_identidad')->where('curp', $curpOriginal)->first();
            $codigoPostal = ! empty($validated['codigo_postal']) ? trim((string) $validated['codigo_postal']) : ($personaActual->codigo_postal ?? null);
            $fechaNac = $personaActual->fecha_nacimiento ?? '2008-01-01';
            $genero = $personaActual->codigo_genero ?? 'M';

            DB::statement('CALL sp_actualizar_datos_persona_civil(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $curpOriginal,
                mb_strtoupper(trim($validated['nombre']), 'UTF-8'),
                mb_strtoupper(trim($validated['primer_apellido']), 'UTF-8'),
                ! empty($validated['segundo_apellido']) ? mb_strtoupper(trim($validated['segundo_apellido']), 'UTF-8') : null,
                ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
                strtolower(trim($validated['correo_electronico'])),
                $codigoPostal,
                $fechaNac,
                $genero,
            ]);

            $calle = ! empty($validated['calle']) ? mb_strtoupper(trim((string) $validated['calle']), 'UTF-8') : null;
            $numExt = ! empty($validated['numero_exterior']) ? trim((string) $validated['numero_exterior']) : null;
            $numInt = ! empty($validated['numero_interior']) ? trim((string) $validated['numero_interior']) : null;
            // Clave natural alfanumérica (PLA-144/147): nunca convertir a (int)
            $idAsent = ! empty($validated['id_asentamiento']) ? trim((string) $validated['id_asentamiento']) : null;

            if ($calle !== null || $codigoPostal !== null || $idAsent !== null) {
                DB::statement('CALL sp_actualizar_domicilio_y_foto_participante(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $curpOriginal,
                    $genero,
                    $fechaNac,
                    $codigoPostal,
                    $idAsent,
                    $calle,
                    $numExt,
                    $numInt,
                    null,
                ]);
            }

            DB::statement('CALL sp_actualizar_datos_escolares_alumno(?, ?, ?, ?)', [
                $curpOriginal,
                mb_strtoupper(trim($validated['numero_control_ems']), 'UTF-8'),
                (int) $validated['semestre'],
                ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
            ]);

            if (isset($validated['participa_evento'])) {
                $participa = in_array((string) $validated['participa_evento'], ['1', 'true', 'si', 'SI'], true);
                $nuevoEstado = $participa ? 'CONF' : 'INAC';
                try {
                    DB::statement('CALL sp_validar_inscripcion_alumno(?, ?, ?, ?)', [
                        $folioLimpio,
                        (string) ($user->curp ?? 'DIR_EMS'),
                        $nuevoEstado,
                        'Actualización de estatus de participación escolar',
                    ]);
                } catch (Throwable) {
                    // Silenciar si ya se encontraba en el estado deseado
                }
            }

            DB::commit();

            return response()->json([
                'success' => true,
                'message' => 'Los datos del sustentante y matrícula escolar han sido actualizados exitosamente.',
                'alumno'  => [
                    'folio'              => $folioLimpio,
                    'nombre_completo'    => trim("{$validated['nombre']} {$validated['primer_apellido']} " . ($validated['segundo_apellido'] ?? '')),
                    'curp'               => $curpOriginal,
                    'numero_control_ems' => mb_strtoupper(trim($validated['numero_control_ems']), 'UTF-8'),
                    'semestre'           => (int) $validated['semestre'],
                    'correo_electronico' => strtolower(trim($validated['correo_electronico'])),
                    'telefono'           => ! empty($validated['telefono']) ? trim($validated['telefono']) : null,
                ],
            ]);
        } catch (Throwable $e) {
            DB::rollBack();

            return ErrorSeguro::responder(
                $e,
                "PersonalPlantelService@actualizarAlumnoInstitucional({$folio})",
                'Ocurrió un error al persistir los cambios del sustentante en la base de datos.',
                500
            );
        }
    }

    public function registrarDocenteInstitucional(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rol = $this->rbac->obtenerRolEfectivo($user);
        if (! in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'SUPER_ADMIN', 'ADM'], true)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso restringido: únicamente directores y administradores pueden registrar docentes.',
            ], 403);
        }

        $validated = $request->validate([
            'curp'                   => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/'],
            'nombre'                 => ['required', 'string', 'max:100'],
            'primer_apellido'        => ['required', 'string', 'max:100'],
            'segundo_apellido'       => ['nullable', 'string', 'max:100'],
            'codigo_genero'          => ['nullable', 'string', 'size:1', 'in:H,M,F,X'],
            'fecha_nacimiento'       => ['nullable', 'date'],
            'codigo_postal'          => ['nullable', 'string', 'max:5'],
            'id_asentamiento'        => ['nullable', 'string', 'max:10'],
            'calle'                  => ['nullable', 'string', 'max:150'],
            'numero_exterior'        => ['nullable', 'string', 'max:20'],
            'numero_interior'        => ['nullable', 'string', 'max:20'],
            'telefono'               => ['required', 'string', 'regex:/^[0-9]{10}$/'],
            'correo_electronico'     => ['required', 'email:rfc', 'max:150'],
            'funcion_institucional'  => ['nullable', 'string', 'max:30'],
            'roles'                  => ['nullable', 'array'],
            'roles.*'                => ['string', 'max:20'],
            'ejes'                   => ['nullable', 'array'],
            'ejes.*'                 => ['string', 'max:20'],
            'participa_convocatoria' => ['nullable', 'boolean'],
            'especialidad'           => ['nullable', 'string', 'max:100'],
            'cedula_profesional'     => ['nullable', 'string', 'max:30'],
            'clave_plantel'          => ['nullable', 'string', 'max:30'],
        ], [
            'curp.required'                  => 'La CURP oficial de 18 caracteres es obligatoria.',
            'curp.regex'                     => 'La CURP no cumple con la estructura oficial de RENAPO.',
            'nombre.required'                => 'El nombre del docente es obligatorio.',
            'primer_apellido.required'       => 'El primer apellido es obligatorio.',
            'telefono.required'              => 'El número telefónico de contacto es obligatorio.',
            'telefono.regex'                 => 'El teléfono debe contener exactamente 10 dígitos numéricos.',
            'correo_electronico.required'    => 'El correo electrónico institucional es obligatorio.',
            'correo_electronico.email'       => 'El formato del correo electrónico no es válido.',
        ]);

        $funcionRaw = strtoupper(trim((string) ($validated['funcion_institucional'] ?? '')));
        $rolesInput = is_array($validated['roles'] ?? null) ? $validated['roles'] : [];

        if ($funcionRaw === '' && $rolesInput === []) {
            return response()->json([
                'success' => false,
                'message' => 'Debes seleccionar al menos un rol o función operativa para el personal.',
            ], 422);
        }

        $rolesExpandidos = [];
        $esDualCompat = in_array($funcionRaw, ['DOC_EVAL_COORD', 'AMBOS'], true);
        if ($rolesInput !== []) {
            $rolesExpandidos = $rolesInput;
        } elseif ($esDualCompat) {
            $rolesExpandidos = ['DOC_EVAL', 'COORD_EMS'];
        } else {
            $rolesExpandidos = [$funcionRaw];
        }

        $validacionRoles = $this->validarListaRolesPlantel($user, $rolesExpandidos);
        if (! ($validacionRoles['success'] ?? false)) {
            return response()->json($validacionRoles, $validacionRoles['status'] ?? 422);
        }
        $rolesCanonicos = $validacionRoles['roles'];

        if (isset($validated['ejes']) && is_array($validated['ejes']) && $validated['ejes'] !== []) {
            $validacionEjes = $this->validarListaEjes($validated['ejes']);
            if ($validacionEjes !== null) {
                return response()->json($validacionEjes, 422);
            }
        }

        $curpDocente = strtoupper(trim($validated['curp']));
        $correoDocente = strtolower(trim($validated['correo_electronico']));

        $cuentaExiste = DB::table('vw_cuentas_acceso_identidad')->where('curp', $curpDocente)->exists();
        if ($cuentaExiste) {
            return response()->json([
                'success' => false,
                'message' => 'Ya existe una cuenta de usuario registrada con esta CURP en la plataforma.',
            ], 422);
        }

        $enSandbox = $this->sandboxGuard->esSandboxActivo($request, $user);
        if ($enSandbox && $this->sandboxGuard->solicitaCambioContrasena($request)) {
            return $this->sandboxGuard->respuestaBloqueoContrasena();
        }

        $clavePlantel = in_array($rol, ['DIR_EMS', 'DIR_PLANT'], true)
            ? trim((string) ($user->clave_plantel_asignada ?? ''))
            : strtoupper(trim((string) ($validated['clave_plantel'] ?? $user->clave_plantel_asignada ?? '')));

        if ($enSandbox) {
            if ($clavePlantel !== '' && $clavePlantel !== SandboxGuardService::PLANTEL_DEMO_PRINCIPAL) {
                return $this->sandboxGuard->respuestaAislamiento('En el entorno Sandbox solo puedes registrar personal vinculado al plantel Demo.');
            }
            $clavePlantel = SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
        }

        if ($clavePlantel === '') {
            return response()->json([
                'success' => false,
                'message' => 'Tu perfil no cuenta con una clave de plantel válida asignada para registrar personal docente.',
            ], 422);
        }

        $convocatoria = DB::table('vw_convocatorias_activas')->where('activo', 1)->first();
        $codigoConvocatoria = $convocatoria->codigo_convocatoria ?? 'CONV2027';
        $participaConvocatoria = $request->has('participa_convocatoria')
            ? $request->boolean('participa_convocatoria')
            : true;

        try {
            DB::beginTransaction();

            $genero = $this->normalizarGenero($validated['codigo_genero'] ?? null, $curpDocente) ?? 'M';

            $fechaNac = $validated['fecha_nacimiento'] ?? null;
            if (! $fechaNac && strlen($curpDocente) === 18) {
                $aa = substr($curpDocente, 4, 2);
                $mm = substr($curpDocente, 6, 2);
                $dd = substr($curpDocente, 8, 2);
                $siglo = ((int) $aa < 30) ? '20' : '19';
                $fechaNac = "{$siglo}{$aa}-{$mm}-{$dd}";
            }

            DB::statement('CALL sp_guardar_aspirante_persona(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $curpDocente,
                mb_strtoupper(trim($validated['nombre']), 'UTF-8'),
                mb_strtoupper(trim($validated['primer_apellido']), 'UTF-8'),
                ! empty($validated['segundo_apellido']) ? mb_strtoupper(trim($validated['segundo_apellido']), 'UTF-8') : null,
                $genero,
                $fechaNac,
                trim($validated['telefono']),
                $correoDocente,
                ! empty($validated['codigo_postal']) ? trim((string) $validated['codigo_postal']) : null,
                ! empty($validated['id_asentamiento']) ? trim((string) $validated['id_asentamiento']) : null,
                ! empty($validated['calle']) ? mb_strtoupper(trim((string) $validated['calle']), 'UTF-8') : null,
                ! empty($validated['numero_exterior']) ? mb_strtoupper(trim((string) $validated['numero_exterior']), 'UTF-8') : null,
                ! empty($validated['numero_interior']) ? mb_strtoupper(trim((string) $validated['numero_interior']), 'UTF-8') : null,
            ]);

            $especialidad = ! empty($validated['especialidad'])
                ? mb_strtoupper(trim((string) $validated['especialidad']), 'UTF-8')
                : 'Ciencias Básicas (Matemáticas / Física)';
            $cedula = ! empty($validated['cedula_profesional'])
                ? mb_strtoupper(trim((string) $validated['cedula_profesional']), 'UTF-8')
                : null;

            DB::statement('CALL sp_guardar_docente_plantel(?, ?, ?, ?)', [
                $curpDocente,
                $clavePlantel,
                $cedula,
                $especialidad,
            ]);

            DB::statement('CALL sp_activar_docente_plantel(?, ?, ?)', [
                $curpDocente,
                $clavePlantel,
                date('Y-m-d'),
            ]);

            if ($participaConvocatoria) {
                DB::statement('CALL sp_vincular_docente_convocatoria(?, ?, ?, ?)', [
                    $codigoConvocatoria,
                    $curpDocente,
                    $clavePlantel,
                    date('Y-m-d'),
                ]);
            }

            $passwordTemporal = Str::password(16);
            $hashContrasena = Hash::make($passwordTemporal);
            $tokenActivacion = Str::random(40);
            $expira = date('Y-m-d H:i:s', strtotime('+60 days'));
            $rolPrincipal = $rolesCanonicos[0];
            $curpOperador = $user->curp ?? 'SISTEMA_RETOIGUANA';

            if ($rolPrincipal === 'COORD_EMS') {
                DB::statement('CALL sp_crear_cuenta_coordinador(?, ?, ?, ?, ?)', [
                    $curpDocente,
                    $correoDocente,
                    $hashContrasena,
                    $tokenActivacion,
                    $expira,
                ]);
                // Preservar COORD si se solicitó explícitamente como COORD heredado, o COORD_EMS canónico
                $codigoCuentaCoord = ($funcionRaw === 'COORD') ? 'COORD_EMS' : 'COORD_EMS';
                DB::statement('CALL sp_rbac_actualizar_rol_cuenta(?, ?)', [$curpDocente, $codigoCuentaCoord]);
            } else {
                DB::statement('CALL sp_crear_cuenta_docente(?, ?, ?, ?, ?)', [
                    $curpDocente,
                    $correoDocente,
                    $hashContrasena,
                    $tokenActivacion,
                    $expira,
                ]);
                DB::statement('CALL sp_rbac_actualizar_rol_cuenta(?, ?)', [$curpDocente, $rolPrincipal]);
                if ($rolPrincipal === 'DOC_ORIENT') {
                    try {
                        DB::statement('CALL sp_rbac_asignar_perfil_usuario(?, ?, ?, ?)', [$curpOperador, $curpDocente, 'PERFIL_ORIENTADOR_EMS', 1]);
                    } catch (Throwable) {
                    }
                }
                if ($esDualCompat) {
                    try {
                        DB::statement('CALL sp_rbac_asignar_perfil_usuario(?, ?, ?, ?)', [$curpOperador, $curpDocente, 'PERFIL_COORDINADOR_EMS', 0]);
                    } catch (Throwable) {
                    }
                }
            }

            Log::info("Enlace de activación institucional generado para docente {$curpDocente} ({$correoDocente}).");
            DB::commit();

            // Operaciones mediante SPs con transacción propia (evita commit implícito dentro de DB::beginTransaction)
            try {
                DB::select('CALL sp_rbac_asignar_plantel_usuario(?, ?, ?, ?)', [$curpOperador, $curpDocente, $clavePlantel, 1]);
            } catch (Throwable) {
            }

            foreach (array_slice($rolesCanonicos, 1) as $rolExtra) {
                $this->rbac->asignarRolUsuario($user, $curpDocente, $rolExtra, false);
            }

            $permiteEjes = $this->rbac->puedeGestionarEjesTematicos($rolesCanonicos);
            if ($permiteEjes && isset($validated['ejes']) && is_array($validated['ejes'])) {
                $this->rbac->sincronizarEjesUsuario($user, $curpDocente, $validated['ejes']);
            } elseif (! $permiteEjes) {
                $this->rbac->sincronizarEjesUsuario($user, $curpDocente, []);
            }

            if ($enSandbox) {
                $this->sandboxGuard->registrarArtefacto('DOCENTE', $curpDocente, $user->curp);
            }

            return response()->json([
                'success'          => true,
                'sandbox_isolated' => $enSandbox,
                'message'          => $enSandbox
                    ? 'Docente registrado en el entorno Sandbox (vinculado a datos Demo; gestión de contraseña bloqueada).'
                    : 'Docente y evaluador registrado y acreditado exitosamente para el plantel.',
                'url_activacion'   => $enSandbox ? null : url('/activar-cuenta/' . $tokenActivacion),
                'docente'          => [
                    'curp'            => $curpDocente,
                    'nombre_completo' => trim("{$validated['nombre']} {$validated['primer_apellido']} " . ($validated['segundo_apellido'] ?? '')),
                    'clave_plantel'   => $clavePlantel,
                    'funcion'         => $funcionRaw !== '' ? $funcionRaw : $rolPrincipal,
                    'roles'           => $rolesCanonicos,
                    'permite_ejes'    => $permiteEjes,
                ],
            ]);
        } catch (Throwable $e) {
            if (DB::transactionLevel() > 0) {
                DB::rollBack();
            }

            return ErrorSeguro::responder(
                $e,
                'PersonalPlantelService@registrarDocenteInstitucional',
                'No fue posible registrar al docente en este momento.',
                500
            );
        }
    }

    public function editarPersonalPlantel(Request $request): JsonResponse
    {
        $actor = auth('web')->user() ?? auth('api')->user();
        if (! $actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        if ($this->rbac->estaEnModoSimulacion()) {
            return response()->json(['success' => false, 'message' => 'Operación bloqueada en Modo Simulación (Solo Lectura).'], 403);
        }

        $rolActor = $this->rbac->obtenerRolEfectivo($actor);
        $esAdminGlobal = $this->rbac->esUsuarioRealSuperAdmin($actor)
            || in_array($rolActor, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
        $esDirectorPlantel = in_array($rolActor, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD'], true);

        if (! $esAdminGlobal && ! $esDirectorPlantel) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        $validated = $request->validate([
            'curp_objetivo'          => ['required', 'string', 'size:18'],
            'nombre'                 => ['required', 'string', 'max:100'],
            'primer_apellido'        => ['required', 'string', 'max:100'],
            'segundo_apellido'       => ['nullable', 'string', 'max:100'],
            'codigo_genero'          => ['nullable', 'string', 'size:1', 'in:H,M,F,X'],
            'fecha_nacimiento'       => ['nullable', 'date'],
            'correo_acceso'          => ['nullable', 'email:rfc', 'max:150'],
            'correo_electronico'     => ['nullable', 'email:rfc', 'max:150'],
            'telefono'               => ['nullable', 'string', 'max:20'],
            'contrasena'             => ['nullable', 'string', 'min:8', 'max:100'],
            'codigo_postal'          => ['nullable', 'string', 'max:5'],
            'id_asentamiento'        => ['nullable', 'string', 'max:10'],
            'calle'                  => ['nullable', 'string', 'max:150'],
            'numero_exterior'        => ['nullable', 'string', 'max:20'],
            'numero_interior'        => ['nullable', 'string', 'max:20'],
            'especialidad'           => ['nullable', 'string', 'max:100'],
            'cedula_profesional'     => ['nullable', 'string', 'max:30'],
            'participa_convocatoria' => ['nullable', 'boolean'],
            'clave_plantel'          => ['nullable', 'string', 'max:30'],
            'roles'                  => ['nullable', 'array'],
            'roles.*'                => ['string', 'max:20'],
            'ejes'                   => ['nullable', 'array'],
            'ejes.*'                 => ['string', 'max:20'],
        ]);

        $correoFinal = strtolower(trim((string) ($validated['correo_acceso'] ?? $validated['correo_electronico'] ?? '')));
        if ($correoFinal === '') {
            return response()->json([
                'success' => false,
                'message' => 'El correo electrónico institucional es obligatorio.',
            ], 422);
        }

        $curpObjetivo = strtoupper(trim((string) $validated['curp_objetivo']));

        if (
            ($this->sandboxGuard->esSandboxActivo($request, $actor) || $this->sandboxGuard->esPersonaSandbox($curpObjetivo))
            && (! empty($validated['contrasena']) || $this->sandboxGuard->solicitaCambioContrasena($request))
        ) {
            return $this->sandboxGuard->respuestaBloqueoContrasena();
        }

        if ($this->sandboxGuard->esSandboxActivo($request, $actor) && ! $this->sandboxGuard->esPersonaSandbox($curpObjetivo)) {
            return $this->sandboxGuard->respuestaAislamiento('En el entorno Sandbox solo puedes editar personal Demo.');
        }

        $rolesSolicitados = null;
        if ($request->has('roles')) {
            $rolesRaw = is_array($validated['roles'] ?? null) ? $validated['roles'] : [];
            if ($rolesRaw === []) {
                return response()->json([
                    'success' => false,
                    'message' => 'El personal debe conservar al menos un rol operativo asignado.',
                ], 422);
            }
            $validacionRoles = $this->validarListaRolesPlantel($actor, $rolesRaw);
            if (! ($validacionRoles['success'] ?? false)) {
                return response()->json($validacionRoles, $validacionRoles['status'] ?? 422);
            }
            $rolesSolicitados = $validacionRoles['roles'];
        }

        if ($request->has('ejes')) {
            $validacionEjes = $this->validarListaEjes($validated['ejes'] ?? []);
            if ($validacionEjes !== null) {
                return response()->json($validacionEjes, 422);
            }
        }

        // Validación previa RBAC (jerarquía, pares y alcance de plantel) antes de escribir
        try {
            $permitirMismoNivel = $this->rbac->tienePermiso($actor, 'rbac.editar_mismo_nivel') ? 1 : 0;
            DB::statement('CALL sp_rbac_validar_gestion_usuario(?, ?, ?, NULL, 1)', [
                $actor->curp,
                $curpObjetivo,
                $permitirMismoNivel,
            ]);
        } catch (Throwable $e) {
            $status = $this->extraerCodigoHttpSql($e->getMessage(), 403);

            return response()->json([
                'success' => false,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ], $status);
        }

        $plantelObjetivo = $esAdminGlobal
            ? strtoupper(trim((string) ($validated['clave_plantel'] ?? '')))
            : trim((string) ($actor->clave_plantel_asignada ?? ''));
        if ($plantelObjetivo === '') {
            $plantelObjetivo = (string) (DB::table('vw_usuarios_roles_asignacion')->where('curp', $curpObjetivo)->value('clave_plantel') ?? '');
        }

        $convocatoria = DB::table('vw_convocatorias_activas')->where('activo', 1)->first();
        $codigoConvocatoria = $convocatoria->codigo_convocatoria ?? 'CONV2027';

        $generoNormalizado = ! empty($validated['codigo_genero'])
            ? $this->normalizarGenero($validated['codigo_genero'], $curpObjetivo)
            : null;
        $participaConv = $request->has('participa_convocatoria')
            ? ($request->boolean('participa_convocatoria') ? 1 : 0)
            : 1;

        $tieneCamposExtendidos = $request->hasAny([
            'codigo_genero',
            'fecha_nacimiento',
            'codigo_postal',
            'id_asentamiento',
            'calle',
            'numero_exterior',
            'numero_interior',
            'especialidad',
            'cedula_profesional',
            'participa_convocatoria',
        ]);
        $existeEnDocentes = DB::table('vw_docentes_docente')->where('curp', $curpObjetivo)->exists();

        try {
            $usuarioActualizado = null;
            if ($tieneCamposExtendidos || $existeEnDocentes) {
                $usuarioActualizado = DB::select('CALL sp_actualizar_personal_plantel_completo(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $curpObjetivo,
                    mb_strtoupper(trim((string) $validated['nombre']), 'UTF-8'),
                    mb_strtoupper(trim((string) $validated['primer_apellido']), 'UTF-8'),
                    array_key_exists('segundo_apellido', $validated)
                        ? (! empty($validated['segundo_apellido']) ? mb_strtoupper(trim((string) $validated['segundo_apellido']), 'UTF-8') : '')
                        : null,
                    $generoNormalizado,
                    $validated['fecha_nacimiento'] ?? null,
                    ! empty($validated['telefono']) ? trim((string) $validated['telefono']) : null,
                    $correoFinal,
                    ! empty($validated['codigo_postal']) ? trim((string) $validated['codigo_postal']) : null,
                    ! empty($validated['id_asentamiento']) ? trim((string) $validated['id_asentamiento']) : null,
                    ! empty($validated['calle']) ? mb_strtoupper(trim((string) $validated['calle']), 'UTF-8') : null,
                    ! empty($validated['numero_exterior']) ? mb_strtoupper(trim((string) $validated['numero_exterior']), 'UTF-8') : null,
                    array_key_exists('numero_interior', $validated)
                        ? (! empty($validated['numero_interior']) ? mb_strtoupper(trim((string) $validated['numero_interior']), 'UTF-8') : '')
                        : null,
                    array_key_exists('especialidad', $validated)
                        ? (! empty($validated['especialidad']) ? mb_strtoupper(trim((string) $validated['especialidad']), 'UTF-8') : '')
                        : null,
                    array_key_exists('cedula_profesional', $validated)
                        ? (! empty($validated['cedula_profesional']) ? mb_strtoupper(trim((string) $validated['cedula_profesional']), 'UTF-8') : '')
                        : null,
                    $participaConv,
                    $plantelObjetivo !== '' ? $plantelObjetivo : null,
                    $codigoConvocatoria,
                ]);
            }

            if (! $tieneCamposExtendidos && ! $existeEnDocentes || ! empty($validated['contrasena'])) {
                $resPwd = $this->rbac->actualizarUsuario($actor, $curpObjetivo, [
                    'nombre'           => mb_strtoupper(trim((string) $validated['nombre']), 'UTF-8'),
                    'primer_apellido'  => mb_strtoupper(trim((string) $validated['primer_apellido']), 'UTF-8'),
                    'segundo_apellido' => (string) ($validated['segundo_apellido'] ?? ''),
                    'correo_acceso'    => $correoFinal,
                    'telefono'         => (string) ($validated['telefono'] ?? ''),
                    'contrasena'       => (string) ($validated['contrasena'] ?? ''),
                    'clave_plantel'    => $plantelObjetivo,
                ]);
                if (! ($resPwd['success'] ?? false)) {
                    return response()->json($resPwd, $resPwd['status'] ?? 422);
                }
                if ($usuarioActualizado === null && isset($resPwd['usuario'])) {
                    $usuarioActualizado = [$resPwd['usuario']];
                }
            }

            if ($rolesSolicitados !== null) {
                $resRoles = $this->sincronizarRolesPlantelUsuario($actor, $curpObjetivo, $rolesSolicitados);
                if (! ($resRoles['success'] ?? false)) {
                    return response()->json($resRoles, $resRoles['status'] ?? 422);
                }
            }

            $rolesActivosResultantes = $rolesSolicitados ?? $this->rbac->obtenerRolesActivosUsuario($curpObjetivo);
            $permiteEjes = $this->rbac->puedeGestionarEjesTematicos($rolesActivosResultantes);

            if (! $permiteEjes) {
                $resEjes = $this->rbac->sincronizarEjesUsuario($actor, $curpObjetivo, []);
                if (! ($resEjes['success'] ?? false)) {
                    return response()->json($resEjes, $resEjes['status'] ?? 422);
                }
            } elseif ($request->has('ejes')) {
                $resEjes = $this->rbac->sincronizarEjesUsuario($actor, $curpObjetivo, $validated['ejes'] ?? []);
                if (! ($resEjes['success'] ?? false)) {
                    return response()->json($resEjes, $resEjes['status'] ?? 422);
                }
            }

            app(\App\Services\CacheInstitucionalService::class)->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_RBAC);
            $this->rbac->registrarAuditoria(
                $actor,
                'usuarios-gestion',
                'ACTUALIZACION_PERSONAL_PLANTEL',
                $curpObjetivo,
                'AUTORIZADO',
                'Actualización integral de personal del plantel.'
            );

            return response()->json([
                'success'      => true,
                'status'       => 200,
                'usuario'      => $usuarioActualizado[0] ?? null,
                'permite_ejes' => $permiteEjes,
                'message'      => 'Datos del personal del plantel actualizados correctamente.',
            ], 200);
        } catch (Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => $this->limpiarMensajeSql($e->getMessage()),
            ], $this->extraerCodigoHttpSql($e->getMessage(), 422));
        }
    }

    public function alternarEstadoPersonalPlantel(Request $request): JsonResponse
    {
        $actor = auth('web')->user() ?? auth('api')->user();
        if (! $actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rolActor = $this->rbac->obtenerRolEfectivo($actor);
        if (
            ! $this->rbac->esUsuarioRealSuperAdmin($actor)
            && ! in_array($rolActor, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS'], true)
        ) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'activo'        => ['required', 'boolean'],
        ]);

        $res = $this->rbac->alternarEstadoUsuario($actor, $validated['curp_objetivo'], $validated['activo'] ? 1 : 0);

        return response()->json($res, $res['status'] ?? 200);
    }

    public function sincronizarEjesPersonalPlantel(Request $request): JsonResponse
    {
        $actor = auth('web')->user() ?? auth('api')->user();
        if (! $actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rolActor = $this->rbac->obtenerRolEfectivo($actor);
        if (
            ! $this->rbac->esUsuarioRealSuperAdmin($actor)
            && ! in_array($rolActor, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS'], true)
        ) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'ejes'          => ['nullable', 'array'],
            'ejes.*'        => ['string', 'max:20'],
        ]);

        $res = $this->rbac->sincronizarEjesUsuario($actor, $validated['curp_objetivo'], $validated['ejes'] ?? []);

        return response()->json($res, $res['status'] ?? 200);
    }

    public function gestionarRolPersonalPlantel(Request $request): JsonResponse
    {
        $actor = auth('web')->user() ?? auth('api')->user();
        if (! $actor) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 401);
        }

        $rolActor = $this->rbac->obtenerRolEfectivo($actor);
        $esAdminGlobal = $this->rbac->esUsuarioRealSuperAdmin($actor)
            || in_array($rolActor, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true);
        $esDirectorEms = in_array($rolActor, ['DIR_EMS', 'DIR_PLANT'], true);

        if (! $esAdminGlobal && ! $esDirectorEms) {
            return response()->json(['success' => false, 'message' => 'Solo el Director de Plantel EMS o Administración ITNN puede gestionar roles del plantel.'], 403);
        }

        $validated = $request->validate([
            'curp_objetivo' => ['required', 'string', 'size:18'],
            'codigo_rol'    => ['required', 'string', 'max:20'],
            'accion'        => ['required', 'string', 'in:asignar,revocar'],
            'es_principal'  => ['nullable', 'boolean'],
        ]);

        if ($this->sandboxGuard->esSandboxActivo($request, $actor) && ! $this->sandboxGuard->esPersonaSandbox((string) $validated['curp_objetivo'])) {
            return $this->sandboxGuard->respuestaAislamiento('En el entorno Sandbox solo puedes gestionar roles sobre cuentas Demo.');
        }

        $curpObjetivo = strtoupper(trim((string) $validated['curp_objetivo']));
        $rolObjetivo = strtoupper(trim((string) $validated['codigo_rol']));

        $validacion = $this->rbac->validarRolOperativoPlantel($actor, $rolObjetivo, true);
        if (! ($validacion['success'] ?? false)) {
            return response()->json($validacion, $validacion['status'] ?? 403);
        }

        $rolCanonico = (string) ($validacion['rol_canonico'] ?? $rolObjetivo);

        if ($validated['accion'] === 'asignar') {
            $rolesActivos = DB::table('vw_rbac_usuario_roles')
                ->where('curp', $curpObjetivo)
                ->where('activo', 1)
                ->pluck('codigo_rol')
                ->all();

            foreach ($rolesActivos as $rolExistente) {
                if ($this->rbac->normalizarRolCanonico((string) $rolExistente) === $rolCanonico) {
                    return response()->json([
                        'success' => false,
                        'message' => 'El usuario ya cuenta con este rol asignado de forma activa; no se permiten roles duplicados.',
                    ], 422);
                }
            }

            $res = $this->rbac->asignarRolUsuario($actor, $curpObjetivo, $rolCanonico, (bool) ($validated['es_principal'] ?? false));
        } else {
            $res = $this->rbac->revocarRolUsuario($actor, $curpObjetivo, $rolObjetivo);
        }

        if ($res['success'] ?? false) {
            $rolesRestantes = $this->rbac->obtenerRolesActivosUsuario($curpObjetivo);
            if (! $this->rbac->puedeGestionarEjesTematicos($rolesRestantes)) {
                $this->rbac->sincronizarEjesUsuario($actor, $curpObjetivo, []);
            }
            $res['permite_ejes'] = $this->rbac->puedeGestionarEjesTematicos($rolesRestantes);
        }

        return response()->json($res, $res['status'] ?? 200);
    }

    /**
     * Valida lista de roles de plantel: sin duplicados canónicos (422) y estrictamente < jerarquía 60 en SCHOOL/AXIS (403).
     *
     * @param array<int, string> $rolesRaw
     * @return array<string, mixed>
     */
    private function validarListaRolesPlantel(\App\Models\User $actor, array $rolesRaw): array
    {
        $canonicos = [];
        $vistos = [];

        foreach ($rolesRaw as $raw) {
            $cod = strtoupper(trim((string) $raw));
            if ($cod === '') {
                continue;
            }

            $validacion = $this->rbac->validarRolOperativoPlantel($actor, $cod, true);
            if (! ($validacion['success'] ?? false)) {
                return $validacion;
            }

            $rolCanon = (string) $validacion['rol_canonico'];
            if (isset($vistos[$rolCanon])) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'message' => 'Se detectaron roles duplicados o equivalentes en la selección; cada rol operativo debe asignarse una sola vez.',
                ];
            }

            $vistos[$rolCanon] = true;
            $canonicos[] = $rolCanon;
        }

        if ($canonicos === []) {
            return [
                'success' => false,
                'status'  => 422,
                'message' => 'Debes seleccionar al menos un rol operativo válido.',
            ];
        }

        return [
            'success' => true,
            'roles'   => $canonicos,
        ];
    }

    /**
     * Devuelve el catálogo legible de roles operativos de plantel con indicador `permite_ejes`.
     *
     * @return array<int, array{codigo_rol: string, nombre_legible: string, descripcion: string, permite_ejes: bool}>
     */
    public function obtenerCatalogoRolesPlantelLegibles(): array
    {
        return [
            [
                'codigo_rol'     => 'DOC_EVAL',
                'nombre_legible' => 'Docente Evaluador',
                'descripcion'    => 'Elaboración y dictamen de reactivos por eje asignado',
                'permite_ejes'   => true,
            ],
            [
                'codigo_rol'     => 'DOC_EMS',
                'nombre_legible' => 'Docente de Plantel',
                'descripcion'    => 'Acompañamiento y redacción de reactivos en sus ejes',
                'permite_ejes'   => true,
            ],
            [
                'codigo_rol'     => 'COORD_EMS',
                'nombre_legible' => 'Coordinador(a) EMS',
                'descripcion'    => 'Enlace y validación operativa del plantel',
                'permite_ejes'   => false,
            ],
            [
                'codigo_rol'     => 'DOC_ORIENT',
                'nombre_legible' => 'Orientador(a) Vocacional',
                'descripcion'    => 'Seguimiento vocacional y psicométrico',
                'permite_ejes'   => false,
            ],
            [
                'codigo_rol'     => 'DOC_ASESOR',
                'nombre_legible' => 'Asesor(a) STEM',
                'descripcion'    => 'Asesoría académica de sustentantes',
                'permite_ejes'   => false,
            ],
        ];
    }

    /**
     * Valida que los códigos de eje temático pertenezcan al catálogo oficial activo.
     *
     * @param array<int, string> $ejesRaw
     * @return array<string, mixed>|null
     */
    private function validarListaEjes(array $ejesRaw): ?array
    {
        $activos = DB::table('vw_cat_ejes_conocimiento_activos')
            ->pluck('codigo_eje')
            ->map(static fn ($c): string => strtoupper(trim((string) $c)))
            ->all();

        foreach ($ejesRaw as $eje) {
            $cod = strtoupper(trim((string) $eje));
            if ($cod !== '' && ! in_array($cod, $activos, true)) {
                return [
                    'success' => false,
                    'status'  => 422,
                    'message' => 'El eje temático seleccionado no es válido o se encuentra inactivo.',
                ];
            }
        }

        return null;
    }

    /**
     * Sincroniza los roles operativos de una persona en el plantel usando únicamente SPs RBAC.
     *
     * @param array<int, string> $rolesSolicitados
     * @return array<string, mixed>
     */
    private function sincronizarRolesPlantelUsuario(\App\Models\User $actor, string $curpObjetivo, array $rolesSolicitados): array
    {
        $filasActuales = DB::table('vw_rbac_usuario_roles')
            ->where('curp', $curpObjetivo)
            ->where('activo', 1)
            ->get(['codigo_rol', 'es_principal']);

        $mapaActuales = [];
        $principalActualCanon = null;
        foreach ($filasActuales as $f) {
            $codReal = strtoupper(trim((string) $f->codigo_rol));
            $canon = $this->rbac->normalizarRolCanonico($codReal);
            $mapaActuales[$codReal] = $canon;
            if (! empty($f->es_principal)) {
                $principalActualCanon = $canon;
            }
        }

        $actualesCanonicos = array_values(array_unique(array_values($mapaActuales)));
        $principalConservado = $principalActualCanon !== null && in_array($principalActualCanon, $rolesSolicitados, true);
        $asignadoPrincipal = false;

        foreach ($rolesSolicitados as $rolSolicitado) {
            if (! in_array($rolSolicitado, $actualesCanonicos, true)) {
                $esPrincipal = ! $principalConservado && ! $asignadoPrincipal;
                if ($esPrincipal) {
                    $asignadoPrincipal = true;
                }
                $resAsig = $this->rbac->asignarRolUsuario($actor, $curpObjetivo, $rolSolicitado, $esPrincipal);
                if (! ($resAsig['success'] ?? false)) {
                    return $resAsig;
                }
            }
        }

        foreach ($mapaActuales as $codReal => $canon) {
            if ($canon === 'ALUM') {
                continue;
            }
            if (! in_array($canon, $rolesSolicitados, true)) {
                $resRev = $this->rbac->revocarRolUsuario($actor, $curpObjetivo, $codReal);
                if (! ($resRev['success'] ?? false)) {
                    return $resRev;
                }
            }
        }

        return ['success' => true, 'status' => 200];
    }

    private function normalizarGenero(?string $generoRaw, string $curp): ?string
    {
        $limpio = strtoupper(trim((string) $generoRaw));
        $charCurp = strlen($curp) >= 11 ? strtoupper(substr($curp, 10, 1)) : '';

        if ($limpio === 'H') {
            return 'M';
        }
        if (in_array($limpio, ['M', 'F', 'X'], true)) {
            return $limpio;
        }
        if ($charCurp === 'H') {
            return 'M';
        }
        if ($charCurp === 'M') {
            return 'F';
        }

        return $limpio === '' ? 'X' : null;
    }

    private function extraerCodigoHttpSql(string $mensaje, int $default = 422): int
    {
        if (preg_match('/1644\s+\[(403|404|409|422)\]/i', $mensaje, $matches)) {
            $code = (int) $matches[1];

            return $code === 409 ? 422 : $code;
        }

        return $default;
    }

    private function limpiarMensajeSql(string $mensaje): string
    {
        if (preg_match('/1644\s+(?:\[(?:403|404|409|422)\]\s*)?(.+?)(\s+\(Connection:|$)/i', $mensaje, $matches)) {
            return trim($matches[1]);
        }

        return 'No fue posible actualizar la información del personal del plantel.';
    }
}
