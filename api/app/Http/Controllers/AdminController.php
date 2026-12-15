<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Exam;
use App\Models\ExamSchedule;
use App\Models\Question;
use App\Models\Option;
use App\Models\User;
use App\Models\Role;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * Controlador de Administración.
 * CRUD de horarios, preguntas, ranking global y gestión de usuarios.
 */
class AdminController extends Controller
{
    // ========== ESTADÍSTICAS DEL DASHBOARD ==========
    
    /**
     * Obtener conteos rápidos y analítica real para los KPIs del Dashboard,
     * delimitados al rol, ámbito y modo Sandbox del usuario autenticado (PLA-115 / PLA-152).
     */
    public function stats(Request $request): \Illuminate\Http\JsonResponse
    {
        $usuario = auth('web')->user() ?? auth('api')->user();
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($usuario);

        if ($rol === 'ALUM') {
            return response()->json([
                'message' => 'Acceso restringido: métricas institucionales globales no disponibles para sustentantes.',
            ], 403);
        }

        $esSandbox = app(\App\Services\SandboxGuardService::class)->esSandboxActivo($request, $usuario);
        $resumenScoped = app(\App\Services\ResultadosInstitucionalesService::class)
            ->obtenerResumenDashboardScoped($usuario, $esSandbox);

        // Usuarios recientes desde vistas de identidad de personas, cuentas y catálogo de roles (sin N+1 y delimitados)
        $queryRecientes = \Illuminate\Support\Facades\DB::table('vw_cuentas_acceso_identidad as c')
            ->join('vw_personas_identidad as p', 'c.curp', '=', 'p.curp')
            ->leftJoin('vw_rbac_roles_gestion as rg', 'rg.codigo_rol', '=', 'c.codigo_rol')
            ->select([
                'p.nombre_completo as name',
                'c.correo_acceso as email',
                'c.codigo_rol as role_code',
                \Illuminate\Support\Facades\DB::raw('COALESCE(rg.nombre, c.codigo_rol) as role'),
            ]);

        if (! $esSandbox) {
            $queryRecientes->where('c.curp', 'not like', 'DEMO%')->where('c.curp', 'not like', 'SBX%');
        } else {
            $queryRecientes->where(static function ($q): void {
                $q->where('c.curp', 'like', 'DEMO%')->orWhere('c.curp', 'like', 'SBX%');
            });
        }

        if ($rbac->obtenerAmbitoEfectivo($usuario) === 'SCHOOL') {
            $plantelAsignado = trim((string) ($rbac->obtenerPlantelAutorizado($usuario) ?? ''));
            if ($plantelAsignado === '') {
                $recientes = collect();
            } else {
                $recientes = $queryRecientes->join('vw_usuarios_planteles_activos as up', 'up.curp', '=', 'c.curp')
                    ->where('up.clave_plantel', $plantelAsignado)
                    ->limit(5)
                    ->get();
            }
        } else {
            $recientes = $queryRecientes->limit(5)->get();
        }

        $recientes = $recientes->map(static function (object $u): object {
            $u->role = self::etiquetaRolInstitucional((string) ($u->role_code ?? ''), (string) ($u->role ?? ''));
            return $u;
        });

        return response()->json([
            'alumnos'       => (int) ($resumenScoped['alumnos'] ?? 0),
            'evaluadores'   => (int) ($resumenScoped['evaluadores'] ?? 0),
            'coordinadores' => (int) ($resumenScoped['coordinadores'] ?? 0),
            'reactivos'     => (int) ($resumenScoped['reactivos'] ?? 0),
            'encurso'       => (int) ($resumenScoped['encurso'] ?? 0),
            'finalizados'   => (int) ($resumenScoped['finalizados'] ?? 0),
            'recientes'     => $recientes,
            'analitica'     => [
                'promedio_general'   => (float) ($resumenScoped['promedio_general'] ?? 0),
                'planteles_activos'  => (int) ($resumenScoped['planteles_activos'] ?? 0),
                'reactivos_criticos' => (int) ($resumenScoped['reactivos_criticos'] ?? 0),
                'evaluaciones_psi'   => (int) ($resumenScoped['evaluaciones_psi'] ?? 0),
                'subsistemas'        => $resumenScoped['subsistemas'] ?? [],
                'ejes'               => $resumenScoped['ejes'] ?? [],
            ],
        ]);
    }

    // ========== RANKING / RESULTADOS ==========

    /**
     * Obtener ranking global o delimitado por plantel de alumnos ordenados por puntuación.
     */
    public function ranking(Request $request)
    {
        $limit = $request->query('limit');
        $limitInt = $limit ? (int) $limit : 50;
        $limitInt = min(max($limitInt, 1), 200);

        $usuario = auth('web')->user() ?? auth('api')->user();
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $usuario ? $rbac->obtenerRolEfectivo($usuario) : 'INVITADO';
        $esSandbox = app(\App\Services\SandboxGuardService::class)->esSandboxActivo($request, $usuario);

        try {
            $query = \Illuminate\Support\Facades\DB::table('vw_resultados_oficiales_evento')
                ->select([
                    'posicion_ranking',
                    'folio_examen',
                    'folio_participante',
                    'codigo_eje',
                    'nombre_eje',
                    'curp_alumno',
                    'nombre_alumno',
                    'correo_electronico',
                    'clave_plantel',
                    'nombre_plantel',
                    'subsistema_siglas',
                    'calificacion_obtenida',
                    'tiempo_invertido_seg',
                ]);

            if ($esSandbox) {
                $query->where(static function ($q): void {
                    $q->where('curp_alumno', 'like', 'DEMO%')
                        ->orWhere('curp_alumno', 'like', 'SBX%');
                });
            } else {
                $query->where('curp_alumno', 'not like', 'DEMO%')
                    ->where('curp_alumno', 'not like', 'SBX%')
                    ->where('clave_plantel', '<>', \App\Services\SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                    ->where('clave_plantel', 'not like', '18DEMO%');
            }

            if ($rol === 'ALUM' && $usuario) {
                $query->where('curp_alumno', $usuario->curp);
            } elseif (
                in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true)
                || $rbac->obtenerAmbitoEfectivo($usuario) === 'SCHOOL'
            ) {
                $plantelScope = trim((string) ($rbac->obtenerPlantelAutorizado($usuario) ?? ''));
                if ($plantelScope === '') {
                    return response()->json([]);
                }
                $query->where('clave_plantel', $plantelScope);
            }

            $rows = $query->orderBy('posicion_ranking', 'asc')
                ->orderBy('calificacion_obtenida', 'desc')
                ->limit($limitInt)
                ->get();

            $results = [];
            $pos = 1;
            foreach ($rows as $r) {
                $score = (float) ($r->calificacion_obtenida ?? 0);
                $seg = max(0, (int) ($r->tiempo_invertido_seg ?? 0));
                $tiempoFmt = $seg > 0 ? sprintf('%02dm %02ds', intdiv($seg, 60), $seg % 60) : '-';
                $results[] = [
                    'posicion'           => (int) ($r->posicion_ranking ?: $pos++),
                    'alumno_id'          => $r->curp_alumno,
                    'alumno'             => $r->nombre_alumno,
                    'nombre'             => $r->nombre_alumno,
                    'escuela'            => $r->nombre_plantel,
                    'subsistema'         => $r->subsistema_siglas,
                    'no_control'         => $r->folio_participante,
                    'puntuacion'         => (int) round($score),
                    'puntos'             => (int) round($score),
                    'puntuacion_general' => (int) round($score),
                    'puntuacion_bruta'   => (int) round($score),
                    'duration'           => $seg,
                    'tiempo_formateado'  => $tiempoFmt,
                    'categorias'         => [$r->nombre_eje => (int) round($score)],
                ];
            }

            return response()->json($results);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error consultando ranking institucional: ' . $e->getMessage());
            return response()->json([]);
        }
    }

    private static function etiquetaRolInstitucional(string $codigoRol, string $nombreCatalogo = ''): string
    {
        $cod = strtoupper(trim($codigoRol));
        $nombreLimpio = trim($nombreCatalogo);
        if ($nombreLimpio !== '' && strtoupper($nombreLimpio) !== $cod) {
            return $nombreLimpio;
        }

        return match ($cod) {
            'SUPER_ADMIN', 'ADM' => 'Super Administrador',
            'DIR_ITNN' => 'Director del ITNN',
            'SUB_ACAD' => 'Subdirección Académica ITNN',
            'DPTO_VINC' => 'Departamento de Vinculación',
            'DPTO_PLAN' => 'Departamento de Planeación',
            'DPTO_ACAD' => 'Departamento de Desarrollo Académico',
            'DIR_EMS', 'DIR_PLANT' => 'Director de Plantel EMS',
            'COORD', 'COORD_EMS', 'COORD_PLANT' => 'Coordinador de Plantel EMS',
            'DOC_EVAL', 'COMITE_CB' => 'Docente Evaluador',
            'DOC_EMS' => 'Docente de Plantel EMS',
            'DOC_ORIENT' => 'Docente de Orientación Vocacional',
            'DOC_ASESOR' => 'Docente Asesor EMS',
            'ALUM' => 'Alumno Sustentante',
            default => 'Participante',
        };
    }

        private function formatearSegundos($segundos)
    {
        if (!$segundos) return 'N/A';
        $h = floor($segundos / 3600);
        $m = floor(($segundos % 3600) / 60);
        $s = $segundos % 60;
        return sprintf('%02d:%02d:%02d', $h, $m, $s);
    }

    // ========== GESTIÓN DE EVENTOS ==========
    public function crearEvento(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'title'    => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at'   => 'required|date|after:start_at',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $filas = \Illuminate\Support\Facades\DB::select(
            'CALL sp_crear_evento_concurso(?, ?, ?, ?)',
            [
                $request->input('title'),
                $request->input('start_at'),
                $request->input('end_at'),
                $request->boolean('is_active') ? 1 : 0,
            ]
        );
        $idGenerado = $filas[0]->id ?? null;
        $schedule = ExamSchedule::find($idGenerado);

        return response()->json([
            'message'  => 'Evento de concurso creado.',
            'schedule' => $schedule,
        ], 201);
    }

    public function listarEventos()
    {
        return response()->json(ExamSchedule::orderBy('start_at', 'desc')->get());
    }

    public function actualizarEvento(Request $request, $id)
    {
        $schedule = ExamSchedule::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'title'    => 'required|string|max:255',
            'start_at' => 'required|date',
            'end_at'   => 'required|date|after:start_at',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        \Illuminate\Support\Facades\DB::statement(
            'CALL sp_actualizar_evento_concurso(?, ?, ?, ?, ?)',
            [
                (int) $id,
                $request->input('title'),
                $request->input('start_at'),
                $request->input('end_at'),
                $request->boolean('is_active') ? 1 : 0,
            ]
        );
        $schedule = ExamSchedule::find($id);

        return response()->json([
            'message'  => 'Evento actualizado correctamente.',
            'schedule' => $schedule,
        ]);
    }

    public function eliminarEvento($id)
    {
        \Illuminate\Support\Facades\DB::statement('CALL sp_eliminar_evento_concurso(?)', [(int) $id]);
        return response()->json(['message' => 'Evento eliminado correctamente.']);
    }

    // ========== GESTIÓN DE PREGUNTAS ==========

    public function crearPregunta(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'category_id'              => 'required|exists:categories,id',
            'exam_schedule_id'         => 'required|exists:exam_schedules,id',
            'question_text'            => 'required|string',
            'requires_justification'   => 'required|boolean',
            'question_type'            => 'required|in:single,multiple',
            'options'                  => 'required|array|min:2',
            'options.*.option_text'    => 'required|string',
            'options.*.is_correct'     => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }
        DB::statement('CALL sp_crear_pregunta_legacy(?, ?, ?, ?, ?)', [
            $request->category_id,
            $request->exam_schedule_id,
            $request->question_text,
            $request->requires_justification ? 1 : 0,
            $request->question_type,
        ]);
        $question = new Question($request->only('category_id', 'exam_schedule_id', 'question_text', 'requires_justification', 'question_type'));
        $question->id = 1;

        foreach ($request->options as $opt) {
            $question->options()->create($opt);
        }

        return response()->json([
            'message'  => 'Pregunta creada con sus opciones.',
            'question' => $question->load('options', 'category'),
        ], 201);
    }

    public function listarPreguntas()
    {
        try {
            return response()->json(\Illuminate\Support\Facades\DB::table('vw_reactivos_stem_catalogo')->limit(100)->get());
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    public function actualizarPregunta(Request $request, $id)
    {
        $question = Question::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'category_id'              => 'required|exists:categories,id',
            'exam_schedule_id'         => 'required|exists:exam_schedules,id',
            'question_text'            => 'required|string',
            'requires_justification'   => 'required|boolean',
            'question_type'            => 'required|in:single,multiple',
            'options'                  => 'required|array|min:2',
            'options.*.option_text'    => 'required|string',
            'options.*.is_correct'     => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $question->update($request->only('category_id', 'exam_schedule_id', 'question_text', 'requires_justification', 'question_type'));

        // Recrear opciones (enfoque simple para este sistema de concurso)
        $question->options()->delete();
        foreach ($request->options as $opt) {
            $question->options()->create($opt);
        }

        return response()->json([
            'message'  => 'Pregunta actualizada correctamente.',
            'question' => $question->load('options', 'category'),
        ]);
    }

    public function eliminarPregunta($id)
    {
        $question = Question::findOrFail($id);
        $question->delete();
        return response()->json(['message' => 'Pregunta eliminada correctamente.']);
    }

    // ========== GESTIÓN DE USUARIOS ==========

    public function listarUsuarios()
    {
        try {
            $usuarios = DB::table('vw_usuarios_seguridad_principal')
                ->select([
                    'curp',
                    'correo_acceso as email',
                    'nombre_completo as name',
                    'codigo_rol as role',
                    'clave_plantel as school',
                    'avatar_url',
                    'activo as is_active'
                ])
                ->get();

            return response()->json($usuarios);
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    public function listarCategorias()
    {
        try {
            return response()->json(\Illuminate\Support\Facades\DB::table('vw_cat_ejes_conocimiento_activos')->get());
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    public function listarExamenes()
    {
        try {
            return response()->json(\Illuminate\Support\Facades\DB::table('vw_examenes_asignados')->limit(100)->get());
        } catch (\Throwable $e) {
            return response()->json([]);
        }
    }

    /**
     * Crear un usuario de cualquier rol (alumno, evaluador, coordinador).
     * Genera contraseña aleatoria y envía credenciales por correo.
     */
    public function crearUsuario(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'name'           => 'required|string|max:255',
            'email'          => 'required|email|unique:users,email',
            'role'           => 'required|in:student,evaluator,coordinator',
            'school'         => 'nullable|string|max:255',
            'control_number' => 'nullable|string',
            'curp'           => ['nullable', 'string', 'size:18', 'unique:users,curp', 'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/'],
            'gender'         => 'nullable|in:M,F,Otro',
            'phone'          => 'nullable|string|max:20',
            'categories'     => 'nullable|array',
            'categories.*'   => 'exists:categories,id',
        ], [
            'curp.regex'  => 'El formato de la CURP es inválido.',
            'curp.unique' => 'Esta CURP ya se encuentra registrada.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        $role = Role::where('name', $request->role)->first();
        $passwordPlano = \Illuminate\Support\Str::random(10);

        $curpUpper = $request->curp ? strtoupper((string) $request->curp) : null;
        DB::statement('CALL sp_crear_usuario_legacy(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $request->name,
            $request->email,
            bcrypt($passwordPlano),
            $role?->id ?? 1,
            $request->school,
            $request->control_number,
            $curpUpper,
            $request->gender,
            $request->phone,
        ]);

        $user = User::where('curp', $curpUpper)->first() ?? User::where('correo_acceso', $request->email)->first() ?? new User([
            'curp' => $curpUpper,
            'correo_acceso' => $request->email,
        ]);

        if ($request->has('categories') && in_array($request->role, ['student', 'evaluator', 'coordinator'])) {
            $user->categories()->sync($request->categories);
        }

        // Enviar credenciales por correo
        \Illuminate\Support\Facades\Mail::to($user->email)->send(
            new \App\Mail\CredencialesAlumno($user->name, $user->email, $passwordPlano)
        );

        return response()->json([
            'message' => 'Usuario creado. Credenciales enviadas a ' . $user->email,
            'user'    => $user->load('role'),
        ], 201);
    }

    /**
     * Actualizar un usuario (incluyendo contraseña opcional).
     */
    public function actualizarUsuario(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $validator = Validator::make($request->all(), [
            'name'           => 'sometimes|required|string|max:255',
            'email'          => 'sometimes|required|email|unique:users,email,'.$id,
            'role'           => 'sometimes|required|in:student,evaluator,coordinator',
            'password'       => 'nullable|string|min:6',
            'school'         => 'nullable|string|max:255',
            'control_number' => 'nullable|string',
            'curp'           => ['nullable', 'string', 'size:18', 'unique:users,curp,'.$id, 'regex:/^[A-Z]{4}\d{6}[HM][A-Z]{5}[A-Z0-9]\d$/'],
            'gender'         => 'nullable|in:M,F,Otro',
            'phone'          => 'nullable|string|max:20',
            'categories'     => 'nullable|array',
            'categories.*'   => 'exists:categories,id',
        ], [
            'curp.regex'  => 'El formato de la CURP es inválido.',
            'curp.unique' => 'Esta CURP ya se encuentra registrada.',
        ]);

        if ($validator->fails()) {
            return response()->json(['errors' => $validator->errors()], 422);
        }

        if ($request->has('role')) {
            $role = Role::where('name', $request->role)->first();
            if ($role) {
                $user->role_id = $role->id;
            }
        }

        $user->fill($request->only('name', 'email', 'school', 'control_number', 'gender', 'phone'));

        $guard = app(\App\Services\SandboxGuardService::class);
        if ($request->filled('password')) {
            if ($guard->esSandboxActivo($request, auth()->user()) || $guard->esCurpDemo((string) $user->curp) || $guard->esCorreoDemo((string) $user->email)) {
                return $guard->respuestaBloqueoContrasena();
            }
            $user->password = bcrypt($request->password);
            // Prohibido almacenar contraseñas en texto plano (Regla 5 de AGENTS.md)
        }
        if ($guard->esSandboxActivo($request, auth()->user()) && !$guard->esPersonaSandbox((string) $user->curp)) {
            return $guard->respuestaAislamiento();
        }

        if ($request->filled('curp')) {
            $user->curp = strtoupper($request->curp);
        }

        $user->save();

        if ($request->has('categories') && in_array($user->role->name, ['student', 'evaluator', 'coordinator'])) {
            $user->categories()->sync($request->categories);
        }

        return response()->json([
            'message' => 'Usuario actualizado correctamente.',
            'user'    => $user->load('role', 'categories'),
        ]);
    }

    /**
     * Eliminar un usuario.
     */
    public function eliminarUsuario($id)
    {
        $user = User::findOrFail($id);
        if ($user->id === auth()->id()) {
            return response()->json(['message' => 'No puedes eliminarte a ti mismo.'], 403);
        }
        // Blindaje contra degradación o eliminación de cuentas canónicas institucionales ITNN
        $canonicos = ['ADMI010101HNNSXX01', 'DIRT010101HNNRXX01', 'SUBD010101HNNRXX01', 'VINC010101HNNRXX01', 'PLAN010101HNNRXX01', 'ACAD010101HNNRXX01'];
        if (in_array(strtoupper((string) $user->curp), $canonicos, true)) {
            return response()->json(['message' => 'Operación denegada: Las cuentas canónicas institucionales del ITNN están blindadas.'], 403);
        }

        // Desactivación lógica obligatoria para preservar auditoría, exámenes e historial académico
        $user->activo = 0;
        $user->save();
        return response()->json(['message' => 'Usuario eliminado correctamente.']);
    }

    /**
     * Reenviar credenciales (Genera nueva contraseña).
     */
    public function reenviarCredenciales($id)
    {
        $user = User::findOrFail($id);
        $guard = app(\App\Services\SandboxGuardService::class);

        if ($guard->esSandboxActivo(request(), auth()->user()) || $guard->esCurpDemo((string) $user->curp) || $guard->esCorreoDemo((string) $user->email)) {
            return $guard->respuestaBloqueoContrasena('Operación denegada: Las cuentas demo o en entorno Sandbox tienen restringido el reseteo de contraseña.');
        }

        // Generar nueva contraseña
        $passwordPlano = \Illuminate\Support\Str::random(10);
        $user->password = bcrypt($passwordPlano);
        // Regla Técnica Absoluta 5: Prohibido almacenar contraseñas en texto plano
        $user->save();

        // Enviar credenciales por correo
        \Illuminate\Support\Facades\Mail::to($user->email)->send(
            new \App\Mail\CredencialesAlumno($user->name, $user->email, $passwordPlano)
        );

        return response()->json([
            'message' => 'Contraseña regenerada. Nuevas credenciales enviadas a ' . $user->email,
        ]);
    }

    /**
     * Listar roles disponibles.
     */
    public function listarRoles()
    {
        return response()->json(Role::all());
    }

    public function generarReconocimiento(Request $request, $id)
    {
        $user = User::with(['categories'])->findOrFail($id);
        
        // Obtener el evento del examen registrado/participado del alumno para la fecha
        $userExam = Exam::where('user_id', $user->id)
            ->whereNotNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();
        if (!$userExam) {
            $userExam = Exam::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->first();
        }

        if ($userExam && $userExam->schedule) {
            $schedule = $userExam->schedule;
        } else {
            $schedule = ExamSchedule::where('is_active', true)->first() ?? ExamSchedule::latest()->first();
        }
        
        $tipo = $request->query('tipo', 'participacion');
        $lugar = $request->query('lugar');
        $categoria = $request->query('categoria');
        
        if ($request->query('stream') === 'true') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
            $pdf->setPaper('letter', 'portrait');
            return $pdf->stream('Reconocimiento_' . str_replace(' ', '_', $user->name) . '.pdf');
        }

        if ($request->query('download') === 'true') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
            $pdf->setPaper('letter', 'portrait');
            return $pdf->download('Reconocimiento_' . str_replace(' ', '_', $user->name) . '.pdf');
        }

        return view('dashboard.reconocimiento', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
    }

    /**
     * Enviar reconocimiento PDF adjunto al correo registrado del alumno.
     */
    public function enviarReconocimientoEmail(Request $request, $id)
    {
        $user = User::findOrFail($id);
        
        $tipo = $request->input('tipo', 'participacion');
        $lugar = $request->input('lugar');
        $categoria = $request->input('categoria');
        
        // Obtener el schedule del evento del examen registrado/participado del alumno
        $userExam = Exam::where('user_id', $user->id)
            ->whereNotNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();
        if (!$userExam) {
            $userExam = Exam::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->first();
        }

        if ($userExam && $userExam->schedule) {
            $schedule = $userExam->schedule;
        } else {
            $schedule = ExamSchedule::where('is_active', true)->first() ?? ExamSchedule::latest()->first();
        }

        $eventoNombre = $schedule?->title ?? 'Concurso de Ciencias Básicas';

        // Generar PDF usando DomPDF para garantizar el diseño correcto
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
        $pdf->setPaper('letter', 'portrait');
        $pdfContent = $pdf->output();

        // Enviar por correo electrónico
        \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($user, $pdfContent, $eventoNombre) {
            $cidTecNM = $message->embed(public_path('img/TecNM_white_bg.jpg'));
            $cidITNN = $message->embed(public_path('img/logo_itnn.png'));

            $message->to($user->email)
                ->subject('RECONOCIMIENTO OFICIAL - ' . mb_strtoupper($eventoNombre, 'UTF-8'))
                ->attachData($pdfContent, 'Reconocimiento_' . str_replace(' ', '_', $user->name) . '.pdf', [
                    'mime' => 'application/pdf',
                ])
                ->html('
                    <div style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; margin: 0;">
                        <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                            
                            <!-- Header con Logotipos -->
                            <div style="background: #ffffff; padding: 20px; border-bottom: 3px solid #1a365d;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin-bottom: 15px;">
                                    <tr>
                                        <td align="left" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;">
                                            <img src="' . $cidTecNM . '" alt="TecNM" style="height: 60px; max-width: 100%; display: block;">
                                        </td>
                                        <td align="right" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;">
                                            <img src="' . $cidITNN . '" alt="ITNN" style="height: 60px; max-width: 100%; display: block; margin-left: auto;">
                                        </td>
                                    </tr>
                                </table>
                                <h1 style="color: #1a365d; margin: 0; font-size: 22px; text-align: center;">' . htmlspecialchars($eventoNombre) . '</h1>
                                <p style="color: #4a5568; margin: 5px 0 0 0; font-size: 14px; text-align: center;">Instituto Tecnológico del Norte de Nayarit</p>
                            </div>

                            <!-- Contenido Principal -->
                            <div style="padding: 30px;">
                                <h2 style="color: #2d3748; margin-top: 0;">Estimado(a) <strong>' . mb_strtoupper($user->name, 'UTF-8') . '</strong>,</h2>
                                <p style="color: #4a5568; line-height: 1.6; font-size: 15px;">
                                    Nos complace hacerte llegar de manera oficial tu <strong>Reconocimiento de Participación</strong> en el <strong>' . htmlspecialchars($eventoNombre) . '</strong> celebrado en nuestro plantel.
                                </p>
                                <p style="color: #4a5568; line-height: 1.6; font-size: 15px;">
                                    Queremos felicitarte sinceramente por tu destacado esfuerzo, dedicación y compromiso en este certamen académico. Tu desempeño y espíritu de superación ponen en alto el nombre de nuestra institución.
                                </p>

                                <!-- Caja informativa del adjunto -->
                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #b38e5d; border-radius: 6px; padding: 20px; margin: 25px 0; text-align: center;">
                                    <p style="margin: 0; color: #1e293b; font-size: 15px; font-weight: bold;">
                                        🏆 ¡Tu reconocimiento digital en PDF ya está disponible!
                                    </p>
                                    <p style="margin: 8px 0 0 0; color: #64748b; font-size: 13px;">
                                        Se encuentra adjunto en este mismo correo en alta calidad y formato oficial de impresión.
                                    </p>
                                </div>

                                <div style="border-top: 1px solid #e2e8f0; margin-top: 30px; padding-top: 20px; text-align: center;">
                                    <p style="margin: 0; font-size: 14px; color: #718096; line-height: 1.5;">
                                        Atentamente,<br>
                                        <strong style="color: #1a365d; font-size: 15px; display: block; margin-top: 5px;">ING. EDGAR RAUL OLAGUE CRESPO</strong>
                                        Director del Instituto Tecnológico del Norte de Nayarit
                                    </p>
                                </div>
                            </div>

                            <!-- Pie de página de la SEP/TecNM -->
                            <div style="background: #ffffff; text-align: center; padding: 0;">
                                <img src="https://ecbitnn.nortenayarit.tecnm.mx/img/footer.png" alt="Pie de Página TecNM ITNN" style="width: 100%; height: auto; display: block;">
                            </div>

                        </div>
                    </div>
                ');
        });

        return response()->json([
            'message' => 'El reconocimiento ha sido enviado con éxito al correo registrado (' . $user->email . ').'
        ]);
    }

    /**
     * Verificar la autenticidad del reconocimiento de un participante mediante token cifrado.
     */
    public function verificarParticipante($token)
    {
        try {
            // Restaurar base64 estándar
            $originalBase64 = str_replace(['-', '_'], ['+', '/'], $token);
            $id = \Illuminate\Support\Facades\Crypt::decryptString($originalBase64);
            $user = User::with(['categories'])->findOrFail($id);
        } catch (\Exception $e) {
            abort(404, 'Código de verificación de reconocimiento inválido o manipulado.');
        }

        $userExam = Exam::where('user_id', $user->id)
            ->whereNotNull('verified_at')
            ->orderBy('created_at', 'desc')
            ->first();
        if (!$userExam) {
            $userExam = Exam::where('user_id', $user->id)
                ->orderBy('created_at', 'desc')
                ->first();
        }

        if ($userExam && $userExam->schedule) {
            $schedule = $userExam->schedule;
        } else {
            $schedule = ExamSchedule::where('is_active', true)->first() ?? ExamSchedule::latest()->first();
        }
        
        return view('dashboard.verificar_reconocimiento', compact('user', 'schedule'));
    }

    /**
     * Generar la vista del reconocimiento para un evaluador.
     */
    public function generarReconocimientoEvaluador(Request $request, $id)
    {
        $user = User::with(['categories'])->findOrFail($id);

        // El schedule del reconocimiento del evaluador: el evento activo o el más reciente
        $schedule = ExamSchedule::where('is_active', true)->first()
                 ?? ExamSchedule::latest('start_at')->first();

        $tipo = 'evaluador';
        $lugar = null;
        $categoria = null;

        // Auto-descargar fuentes requeridas para DomPDF si no existen
        $fontDir = public_path('fonts');
        if (!file_exists($fontDir)) { @mkdir($fontDir, 0777, true); }
        $fonts = [
            'Montserrat-Bold.ttf' => 'https://github.com/googlefonts/montserrat/raw/main/fonts/ttf/Montserrat-Bold.ttf',
            'Lora-Regular.ttf' => 'https://github.com/googlefonts/lora/raw/main/fonts/ttf/Lora-Regular.ttf'
        ];
        foreach ($fonts as $filename => $url) {
            $path = $fontDir . '/' . $filename;
            if (!file_exists($path)) {
                try { file_put_contents($path, file_get_contents($url)); } catch (\Exception $e) {}
            }
        }

        if ($request->query('stream') === 'true') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
            $pdf->setPaper('letter', 'portrait');
            return $pdf->stream('Reconocimiento_Evaluador_' . str_replace(' ', '_', $user->name) . '.pdf');
        }

        if ($request->query('download') === 'true') {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
            $pdf->setPaper('letter', 'portrait');
            return $pdf->download('Reconocimiento_Evaluador_' . str_replace(' ', '_', $user->name) . '.pdf');
        }

        return view('dashboard.reconocimiento', compact('user', 'schedule', 'tipo'));
    }

    /**
     * Enviar reconocimiento del evaluador por correo.
     */
    public function enviarReconocimientoEvaluadorEmail(Request $request, $id)
    {
        $user = User::findOrFail($id);

        $schedule = ExamSchedule::where('is_active', true)->first()
                 ?? ExamSchedule::latest('start_at')->first();
        $eventoNombre = $schedule?->title ?? 'Concurso de Ciencias Básicas';
        
        $tipo = 'evaluador';
        $lugar = null;
        $categoria = null;

        // Generar PDF usando DomPDF para garantizar el diseño correcto
        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('dashboard.reconocimiento_pdf', compact('user', 'schedule', 'tipo', 'lugar', 'categoria'));
        $pdf->setPaper('letter', 'portrait');
        $pdfContent = $pdf->output();

        \Illuminate\Support\Facades\Mail::send([], [], function ($message) use ($user, $pdfContent, $eventoNombre) {
            $cidTecNM = $message->embed(public_path('img/TecNM_white_bg.jpg'));
            $cidITNN = $message->embed(public_path('img/logo_itnn.png'));

            $message->to($user->email)
                ->subject('RECONOCIMIENTO OFICIAL — ' . mb_strtoupper($eventoNombre, 'UTF-8'))
                ->attachData($pdfContent, 'Reconocimiento_Evaluador_' . str_replace(' ', '_', $user->name) . '.pdf', [
                    'mime' => 'application/pdf',
                ])
                ->html('
                    <div style="font-family: Arial, sans-serif; background: #f4f4f4; padding: 20px; margin: 0;">
                        <div style="max-width: 600px; margin: 0 auto; background: #ffffff; border-radius: 8px; overflow: hidden; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
                            <div style="background: #ffffff; padding: 20px; border-bottom: 3px solid #1a365d;">
                                <table width="100%" border="0" cellspacing="0" cellpadding="0" style="margin-bottom: 15px;">
                                    <tr>
                                        <td align="left" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;"><img src="' . $cidTecNM . '" alt="TecNM" style="height: 60px; max-width: 100%; display: block;"></td>
                                        <td align="right" valign="middle" style="width: 50%; background-color: #ffffff; background-image: linear-gradient(#ffffff, #ffffff); padding: 6px;"><img src="' . $cidITNN . '" alt="ITNN" style="height: 60px; max-width: 100%; display: block; margin-left: auto;"></td>
                                    </tr>
                                </table>
                                <h1 style="color: #1a365d; margin: 0; font-size: 22px; text-align: center;">' . $eventoNombre . '</h1>
                                <p style="color: #4a5568; margin: 5px 0 0 0; font-size: 14px; text-align: center;">Instituto Tecnológico del Norte de Nayarit</p>
                            </div>
                            <div style="padding: 30px;">
                                <h2 style="color: #2d3748; margin-top: 0;">Estimado(a) <strong>' . mb_strtoupper($user->name, 'UTF-8') . '</strong>,</h2>
                                <p style="color: #4a5568; line-height: 1.6; font-size: 15px;">
                                    Nos complace hacerte llegar de manera oficial tu <strong>Reconocimiento como Evaluador</strong> en el <strong>' . $eventoNombre . '</strong> celebrado en nuestro plantel.
                                </p>
                                <p style="color: #4a5568; line-height: 1.6; font-size: 15px;">
                                    Agradecemos tu valiosa participación y dedicación en el proceso de evaluación, contribuyendo al éxito del concurso académico.
                                </p>
                                <div style="background: #f8fafc; border: 1px solid #e2e8f0; border-left: 4px solid #b38e5d; border-radius: 6px; padding: 20px; margin: 25px 0; text-align: center;">
                                    <p style="margin: 0; color: #1e293b; font-size: 15px; font-weight: bold;">🏅 Tu reconocimiento digital en PDF ya está disponible!</p>
                                    <p style="margin: 8px 0 0 0; color: #64748b; font-size: 13px;">Se encuentra adjunto en este mismo correo en alta calidad y formato oficial.</p>
                                </div>
                                <div style="border-top: 1px solid #e2e8f0; margin-top: 30px; padding-top: 20px; text-align: center;">
                                    <p style="margin: 0; font-size: 14px; color: #718096; line-height: 1.5;">Atentamente,<br>
                                        <strong style="color: #1a365d; font-size: 15px; display: block; margin-top: 5px;">ING. EDGAR RAUL OLAGUE CRESPO</strong>
                                        Director del Instituto Tecnológico del Norte de Nayarit
                                    </p>
                                </div>
                            </div>
                            <div style="background: #ffffff; text-align: center; padding: 0;">
                                <img src="https://ecbitnn.nortenayarit.tecnm.mx/img/footer.png" alt="Pie TecNM ITNN" style="width: 100%; height: auto; display: block;">
                            </div>
                        </div>
                        </div>
                    </div>
                ');
        });

        return response()->json([
            'message' => 'Reconocimiento enviado exitosamente al correo (' . $user->email . ').'
        ]);
    }
}
