<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PerfilInstitucionalService;
use App\Services\PerfilPsicometricoIntegralService;
use App\Services\PlantillaDisenoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * PLA-109: Controlador del Videojuego Web Misión Instinto y Telemetría Psicométrica.
 * Cumplimiento riguroso de gobernanza SP-Only:
 * - Consultas vía vistas normalizadas (`vw_mision_instinto_*`)
 * - Mutaciones y registros vía Stored Procedures (`sp_mision_*`)
 */
class MisionInstintoController extends Controller
{
    public function __construct(
        private readonly ?PerfilPsicometricoIntegralService $perfilIntegralService = null
    ) {}

    /**
     * Muestra la interfaz del videojuego dentro de la sesión del alumno.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        $curp = $user?->curp ?? 'DEMO010101HNNSAL01';

        // Consultar catálogo de niveles vía vista autorizada
        $niveles = DB::table('vw_mision_instinto_catalogo_niveles')->get()->toArray();
        $insignias = DB::table('vw_mision_instinto_insignias_catalogo')->get()->toArray();
        $macroAreas = DB::table('vw_mision_instinto_macro_areas')->get()->toArray();

        // Consultar estado previo del alumno vía procedimiento almacenado
        $estadoProgreso = [];
        try {
            $estadoProgreso = DB::select('CALL sp_mision_obtener_estado_alumno(?)', [$curp]);
        } catch (\Throwable $e) {
            $estadoProgreso = [];
        }

        // Consultar pase oficial si completó el Gate N1 y estado de consentimiento opt-in
        $paseOficial = DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curp)->first();
        $consentimientoMision = DB::table('vw_mision_consentimientos')->where('curp_alumno', $curp)->first();

        return view('dashboard.mision-instinto', [
            'user'                 => $user,
            'curp'                 => $curp,
            'niveles'              => $niveles,
            'insignias'            => $insignias,
            'macroAreas'           => $macroAreas,
            'estadoProgreso'       => $estadoProgreso,
            'paseOficial'          => $paseOficial,
            'consentimientoMision' => $consentimientoMision,
        ]);
    }

    /**
     * Genera y visualiza el Pase Oficial a la Olimpiada ITNN 2027 tras aprobar el Gate N1.
     */
    public function verPase(Request $request, ?string $curp = null): View
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            abort(401, 'Debes iniciar sesión para visualizar tu Pase Oficial.');
        }

        $curpObjetivo = $curp ? strtoupper(trim($curp)) : strtoupper((string) $user->curp);

        if (strtoupper((string) ($user->curp ?? '')) !== $curpObjetivo) {
            $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
            $rol = $rbac->obtenerRolEfectivo($user);
            $rolesAutorizados = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_EMS', 'DOC_ORIENT', 'DOC_EVAL', 'DPTO_ACAD', 'SUB_ACAD', 'GEST_VINC'];
            if (! in_array($rol, $rolesAutorizados, true)) {
                abort(403, 'Acceso no autorizado para consultar el pase de otro participante.');
            }
            if ($rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
                $plantelActor = trim((string) ($user->clave_plantel_asignada ?? ''));
                $datosObjetivo = DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curpObjetivo)->first()
                    ?? DB::table('vw_inscripciones_aspirantes')->where('curp_alumno', $curpObjetivo)->first();
                if ($plantelActor === '' || ! $datosObjetivo || strtoupper((string) ($datosObjetivo->clave_plantel ?? '')) !== strtoupper($plantelActor)) {
                    abort(403, 'Aislamiento por plantel: no puedes consultar pases de otro plantel.');
                }
            }
        }

        $datosPase = DB::table('vw_mision_instinto_pase_oficial')->where('curp', $curpObjetivo)->first();

        if (! $datosPase) {
            $datosPase = (object) [
                'curp'               => $curpObjetivo,
                'nombre'             => $user->name ?? 'Participante Reto Iguana',
                'primer_apellido'    => '',
                'segundo_apellido'   => '',
                'nombre_completo'    => $user->name ?? 'Participante Reto Iguana',
                'correo_electronico' => $user->email ?? 'participante@tecnm.mx',
                'numero_control_ems' => 'PENDIENTE-F1',
                'semestre'           => 6,
                'nombre_plantel'     => 'Plantel de Educación Media Superior - Nayarit',
                'clave_plantel'      => $user->clave_plantel_asignada ?? '18EMS0001Z',
                'n1_completado'      => 1,
                'puntaje_n1'         => 100,
                'fecha_pase'         => date('Y-m-d H:i:s'),
                'folio_pase'         => 'RI2027-PASE-' . strtoupper(substr(md5($curpObjetivo . '2027-TEKI'), 0, 8)),
            ];
        }

        // Consultar perfil institucional, director vigente y firma activa exclusivamente vía vistas vw_* (SP-Only)
        $institucional = DB::table('vw_perfil_institucional_completo')
            ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
            ->first();
        $directorVigente = app(PerfilInstitucionalService::class)->obtenerDirectorVigenteItnn();
        $firmante = app(PlantillaDisenoService::class)->resolverFirmantePrincipal(null);
        $firmaDirector = DB::table('vw_firmas_autografas_vigentes')
            ->where('activo', 1)
            ->first();
        if ($institucional && $directorVigente) {
            $institucional->director_nombre = $firmante['nombre'];
            $institucional->director_cargo = $firmante['cargo'];
            $institucional->firma_director = $firmante['ruta_firma'];
        }
        $personaPase = DB::table('vw_personas_identidad')->where('curp', $curpObjetivo)->first();
        $perfilAlumno = DB::table('vw_alumnos_perfil')->where('curp', $curpObjetivo)->first();
        $cvePlantelPase = $datosPase->clave_plantel ?? $perfilAlumno?->clave_plantel_actual ?? null;
        $plantelLogoUrl = null;
        if (! empty($cvePlantelPase)) {
            $plantelLogoUrl = DB::table('vw_institucional_recursos_graficos')
                ->where('clave_plantel', $cvePlantelPase)
                ->whereIn('codigo_tipo_recurso', ['LOGO_PRINCIPAL', 'LOGOTIPO'])
                ->where('es_activo', 1)
                ->orderByDesc('version')
                ->value('ruta_archivo');
            if (empty($plantelLogoUrl)) {
                $plantelDetalle = DB::table('vw_planteles_medio_superior_detalle')
                    ->where('clave_plantel', $cvePlantelPase)
                    ->first();
                if ($plantelDetalle) {
                    $plantelLogoUrl = DB::table('vw_cat_subsistemas_activos')
                        ->where('cve_subsistema', $plantelDetalle->codigo_subsistema ?? '')
                        ->orWhere('siglas', $plantelDetalle->codigo_subsistema ?? '')
                        ->value('ruta_logotipo');
                }
            }
        }

        return view('dashboard.mision-instinto-pase', [
            'pase'           => $datosPase,
            'user'           => $user,
            'institucional'  => $institucional,
            'firmaDirector'  => $firmaDirector,
            'plantelLogoUrl' => $plantelLogoUrl,
            'generoAlumno'   => $personaPase?->codigo_genero ?? $user?->persona?->codigo_genero ?? null,
        ]);
    }

    /**
     * Resuelve de forma segura la CURP objetivo desde la sesión o token autenticado.
     */
    private function resolverCurpSegura(Request $request): string
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user || empty($user->curp)) {
            abort(401, 'Sesión autenticada requerida para acceder a Misión Instinto.');
        }

        return strtoupper(trim((string) $user->curp));
    }

    /**
     * Inicia una nueva sesión interactiva de Misión Instinto.
     */
    public function iniciarSesion(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $ip = $request->ip() ?? '127.0.0.1';
        $ua = substr($request->userAgent() ?? 'WebBrowser', 0, 250);

        try {
            $resultado = DB::select('CALL sp_mision_iniciar_sesion(?, ?, ?, @codigo_sesion)', [$curp, $ip, $ua]);
            $codigoSesion = $resultado[0]->codigo_sesion ?? ('SES-' . $curp . '-' . time());

            return response()->json([
                'success'       => true,
                'codigo_sesion' => $codigoSesion,
                'mensaje'       => 'Sesión de Misión Instinto iniciada con éxito.',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'MisionInstintoController@iniciarSesion',
                'No fue posible iniciar la sesión de Misión Instinto en este momento.',
                500,
                'error'
            );
        }
    }

    /**
     * Registra un evento de telemetría psicométrica en tiempo real.
     */
    public function registrarEvento(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $codigoSesion = substr(trim((string) $request->input('codigo_sesion')), 0, 50);
        $tipoEvento = substr((string) $request->input('tipo_evento', 'CLICK'), 0, 40);
        $nodo = substr((string) $request->input('nodo', 'PANTALLA_PRINCIPAL'), 0, 50);
        $tiempoDeltaMs = max(0, (int) $request->input('tiempo_delta_ms', 0));
        $x = $request->has('x') ? (int) $request->input('x') : null;
        $y = $request->has('y') ? (int) $request->input('y') : null;
        $dato = substr((string) $request->input('dato', ''), 0, 255);

        if ($codigoSesion === '') {
            return response()->json(['success' => false, 'error' => 'Código de sesión requerido'], 400);
        }
        if (!$this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión de juego no autorizada para este participante.'], 403);
        }

        try {
            DB::statement('CALL sp_mision_registrar_evento(?, ?, ?, ?, ?, ?, ?)', [
                $codigoSesion,
                $tipoEvento,
                $nodo,
                $tiempoDeltaMs,
                $x,
                $y,
                $dato,
            ]);

            return response()->json(['success' => true]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error registrando evento Misión Instinto: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No fue posible registrar el evento de juego.'], 500);
        }
    }

    /**
     * Registra en lote hasta 50 eventos de telemetría por llamada HTTP para 1,000+ usuarios concurrentes (PLA-116).
     */
    public function registrarEventosLote(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $validado = $request->validate([
            'codigo_sesion'           => ['required', 'string', 'max:50'],
            'eventos'                 => ['required', 'array', 'min:1', 'max:50'],
            'eventos.*.tipo_evento'   => ['required', 'string', 'max:40'],
            'eventos.*.nodo'          => ['required', 'string', 'max:50'],
            'eventos.*.tiempo_delta_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'eventos.*.x'             => ['nullable', 'integer', 'min:0', 'max:2000'],
            'eventos.*.y'             => ['nullable', 'integer', 'min:0', 'max:2000'],
            'eventos.*.dato'          => ['nullable', 'string', 'max:255'],
        ]);

        if (!$this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión de juego no autorizada para este participante.'], 403);
        }

        $codigoSesion = trim((string) $validado['codigo_sesion']);
        $lote = $this->construirLoteEventos($validado['eventos']);

        try {
            $res = DB::select('CALL sp_mision_registrar_eventos_lote(?, ?)', [$codigoSesion, $lote]);

            return response()->json([
                'success'             => true,
                'eventos_registrados' => (int) ($res[0]->eventos_registrados ?? count($validado['eventos'])),
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error registrando lote Misión Instinto: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No fue posible registrar el lote de eventos.'], 500);
        }
    }

    /**
     * Guarda el puntaje y resultado de una ronda completada.
     */
    public function guardarProgresoRonda(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $codigoNivel = substr((string) $request->input('codigo_nivel', 'N1'), 0, 20);
        $puntaje = (int) $request->input('puntaje', 0);
        $tiempoSegundos = (int) $request->input('tiempo_segundos', 0);
        $completado = (int) $request->input('completado', 1);

        try {
            DB::statement('CALL sp_mision_guardar_progreso_ronda(?, ?, ?, ?, ?)', [
                $curp,
                $codigoNivel,
                $puntaje,
                $tiempoSegundos,
                $completado,
            ]);

            return response()->json([
                'success' => true,
                'mensaje' => "Progreso de nivel {$codigoNivel} registrado correctamente.",
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Asigna una insignia alcanzada por el alumno.
     */
    public function asignarInsignia(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $codigoInsignia = substr((string) $request->input('codigo_insignia'), 0, 40);

        if ($codigoInsignia === '') {
            return response()->json(['success' => false, 'error' => 'Código de insignia requerido'], 400);
        }

        try {
            DB::statement('CALL sp_mision_asignar_insignia(?, ?)', [$curp, $codigoInsignia]);

            return response()->json([
                'success' => true,
                'mensaje' => "Insignia {$codigoInsignia} otorgada con éxito.",
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Finaliza la sesión del juego y genera la estimación vocacional STEM integral
     * cruzando Misión Instinto + RIASEC + IQ en servidor (sin confiar en valores cliente).
     */
    public function finalizarSesion(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $codigoSesion = trim((string) $request->input('codigo_sesion', ''));
        $rondaNumero = max(1, min(20, (int) $request->input('ronda_numero', 1)));
        $macroAreaCliente = substr(trim((string) $request->input('macro_area', '')), 0, 20);
        $carreraCliente = substr(trim((string) $request->input('carrera', '')), 0, 20);

        if ($codigoSesion === '') {
            return response()->json(['success' => false, 'error' => 'Código de sesión requerido'], 400);
        }
        if (!$this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión de juego no autorizada para este participante.'], 403);
        }

        try {
            $integralService = $this->perfilIntegralService ?? app(PerfilPsicometricoIntegralService::class);
            $perfilIntegral = $integralService->calcularPerfilIntegral(
                $curp,
                $codigoSesion,
                $carreraCliente !== '' ? $carreraCliente : null,
                $macroAreaCliente !== '' ? $macroAreaCliente : null
            );

            $estadoDiagnostico = (string) ($perfilIntegral['estado_diagnostico'] ?? 'PENDIENTE');
            $arqs = $perfilIntegral['arquetipos'] ?? [];
            $top3 = is_array($arqs['top3'] ?? null) ? $arqs['top3'] : [];
            $rondasCompletadasReales = (int) ($arqs['rondas_completadas'] ?? 0);
            $macroAreaRaw = $perfilIntegral['macro_area'] ?? null;
            $macroArea = is_string($macroAreaRaw) && trim($macroAreaRaw) !== '' ? substr(trim($macroAreaRaw), 0, 20) : null;
            $carrera = 'NEUTRO';
            $afinidad = (float) ($perfilIntegral['afinidad_integral'] ?? 0.0);
            $analisis = (string) ($perfilIntegral['diagnostico_integral'] ?? '');
            if ($rondaNumero > 1 && $analisis !== '') {
                $analisis = "[Ronda {$rondaNumero}] " . $analisis;
            }

            // P1-3: Jamás persistir etiquetas fabricadas ('CIENCIA', 'Explorador sistemático') sin rondas reales o en estado PENDIENTE.
            if ($rondasCompletadasReales === 0 || $estadoDiagnostico === 'PENDIENTE' || $macroArea === null) {
                return response()->json([
                    'success'            => true,
                    'codigo_estimacion'  => null,
                    'estado_diagnostico' => 'PENDIENTE',
                    'macro_area'         => null,
                    'carrera'            => $carrera,
                    'afinidad'           => 0.0,
                    'ronda_numero'       => $rondaNumero,
                    'perfil_integral'    => $perfilIntegral,
                    'mensaje'            => 'Sesión cerrada sin evidencia suficiente aún; completa al menos una etapa de Misión Instinto para generar tu estimación vocacional.',
                ]);
            }

            $resultado = DB::select('CALL sp_mision_finalizar_sesion_estimacion(?, ?, ?, ?, ?, ?)', [
                $codigoSesion,
                $curp,
                $macroArea,
                $carrera,
                $afinidad,
                substr($analisis, 0, 1000),
            ]);

            if (count($top3) >= 3 && ! empty($arqs['arquetipo_principal'])) {
                try {
                    DB::statement('CALL sp_mision_guardar_perfil_analitico(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                        $curp,
                        $codigoSesion,
                        (string) $top3[0]['nombre'],
                        (float) ($top3[0]['probabilidad'] ?? 0.0),
                        (string) $top3[1]['nombre'],
                        (float) ($top3[1]['probabilidad'] ?? 0.0),
                        (string) $top3[2]['nombre'],
                        (float) ($top3[2]['probabilidad'] ?? 0.0),
                        (string) ($arqs['nivel_confianza'] ?? 'BAJO'),
                        $rondasCompletadasReales,
                    ]);
                } catch (\Throwable) {
                    // No bloquear el cierre del juego si el registro analítico auxiliar falla
                }
            }

            return response()->json([
                'success'            => true,
                'codigo_estimacion'  => $resultado[0]->codigo_estimacion ?? 'EST-FINAL',
                'estado_diagnostico' => $estadoDiagnostico,
                'macro_area'         => $macroArea,
                'carrera'            => $carrera,
                'afinidad'           => $afinidad,
                'ronda_numero'       => $rondaNumero,
                'perfil_integral'    => $perfilIntegral,
                'mensaje'            => 'Misión completada con éxito. Perfil de áreas de conocimiento calculado.',
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error finalizando sesión Misión Instinto: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'No fue posible finalizar la sesión en este momento.'], 500);
        }
    }

    /**
     * Obtiene el estado actual del alumno en Misión Instinto.
     */
    public function obtenerEstado(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);

        try {
            $estado = DB::select('CALL sp_mision_obtener_estado_alumno(?)', [$curp]);
            $consent = DB::table('vw_mision_consentimientos')
                ->where('curp_alumno', $curp)
                ->first();
            $consentOtorgado = strtoupper((string) ($consent->estado_consentimiento ?? '')) === 'OTORGADO';

            $nivelesCompletados = [];
            $puntajeTotal = 0;
            foreach ($estado as $row) {
                $puntajeTotal += (int) ($row->puntaje_obtenido ?? 0);
                if ((int) ($row->completado ?? 0) === 1) {
                    $nivelesCompletados[] = strtoupper((string) ($row->codigo_nivel ?? ''));
                }
            }
            $siguiente = 'COMPLETO';
            foreach (['N1', 'N2', 'N3', 'N4', 'N5'] as $codNiv) {
                if (! in_array($codNiv, $nivelesCompletados, true)) {
                    $siguiente = $codNiv;
                    break;
                }
            }

            return response()->json([
                'success'                 => true,
                'curp'                    => $curp,
                'consentimiento_otorgado' => $consentOtorgado,
                'niveles_completados'     => $nivelesCompletados,
                'siguiente_nivel'         => $siguiente,
                'puntaje_acumulado'       => $puntajeTotal,
                'niveles'                 => $estado,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Consulta y exporta la delegación de alumnos acreditados de un plantel EMS (con control ABAC).
     */
    public function exportarDelegacionPlantel(Request $request, string $clave_plantel): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'error' => 'Autenticación requerida.'], 401);
        }

        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->obtenerRolEfectivo($user);
        if ($rol === 'ALUM') {
            return response()->json(['success' => false, 'error' => 'Acceso restringido a personal institucional.'], 403);
        }

        if ($rbac->obtenerAmbitoEfectivo($user) === 'SCHOOL') {
            $plantelUsuario = trim((string) ($user->clave_plantel_asignada ?? ''));
            if ($plantelUsuario === '' || strtoupper($plantelUsuario) !== strtoupper(trim($clave_plantel))) {
                return response()->json(['success' => false, 'error' => 'Solo puedes exportar la delegación de tu propio plantel EMS.'], 403);
            }
        }

        try {
            $alumnos = DB::table('vw_mision_instinto_pase_oficial')
                ->where('clave_plantel', $clave_plantel)
                ->where('n1_completado', 1)
                ->select([
                    'curp',
                    'nombre_completo',
                    'numero_control_ems',
                    'semestre',
                    'nombre_plantel',
                    'clave_plantel',
                    'folio_pase',
                    'fecha_pase',
                ])
                ->get();

            return response()->json([
                'success'       => true,
                'clave_plantel' => $clave_plantel,
                'total'         => count($alumnos),
                'alumnos'       => $alumnos,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error exportando delegación: ' . $e->getMessage());
            return response()->json(['success' => false, 'error' => 'Error al consultar la delegación del plantel.'], 500);
        }
    }

    /**
     * Valida que la escritura de progreso/nodos N4-N5 pertenezca a una sesión real del alumno.
     * Si se envía codigo_sesion, exige que exista y pertenezca al CURP activo (rechaza sesiones forjadas).
     */
    private function verificarSesionJuegoValida(Request $request, string $curp): bool
    {
        $codSes = trim((string) $request->input('codigo_sesion', ''));
        if ($codSes !== '') {
            return DB::table('vw_mision_instinto_sesiones')
                ->where('codigo_sesion_juego', $codSes)
                ->where('curp_alumno', $curp)
                ->exists();
        }

        return Auth::guard('web')->check() || (bool) auth('api')->user();
    }

    /**
     * Registra la solución construida en N4 (La Creación: módulos ITNN + externos neutrales).
     */
    public function registrarCreacionN4(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        if (! $this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión no autorizada para guardar creación N4.'], 403);
        }

        $validated = $request->validate([
            'modulos'             => ['required', 'array', 'min:1', 'max:8'],
            'modulos.*'           => ['string', 'max:60'],
            'balance_energia'     => ['nullable', 'integer', 'min:0', 'max:300'],
            'impacto_comunitario' => ['nullable', 'integer', 'min:0', 'max:300'],
        ]);

        try {
            $res = DB::select('CALL sp_mision_guardar_creacion_n4(?, ?, ?, ?)', [
                $curp,
                implode('|', $validated['modulos']),
                (int) ($validated['balance_energia'] ?? 100),
                (int) ($validated['impacto_comunitario'] ?? 100),
            ]);

            return response()->json([
                'success'         => true,
                'codigo_creacion' => $res[0]->codigo_creacion ?? 'CREA-OK',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Registra la respuesta ante la crisis dinámica de N5 (El Imprevisto).
     */
    public function registrarCrisisN5(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        if (! $this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión no autorizada para registrar crisis N5.'], 403);
        }

        $validated = $request->validate([
            'superada'         => ['nullable', 'boolean'],
            'tiempo_ms'        => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'estrategia'       => ['required', 'string', 'max:500'],
        ]);

        try {
            $res = DB::select('CALL sp_mision_guardar_crisis_n5(?, ?, ?, ?)', [
                $curp,
                ($validated['superada'] ?? true) ? 1 : 0,
                (int) ($validated['tiempo_ms'] ?? 0),
                trim((string) $validated['estrategia']),
            ]);

            return response()->json([
                'success'       => true,
                'codigo_crisis' => $res[0]->codigo_crisis ?? 'CRIS-OK',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Registra telemetría del flujo de Fracaso Controlado / Resiliencia en Ronda 2+ (R-FRACASO-1..6).
     */
    public function registrarFracaso(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        if (! $this->verificarSesionJuegoValida($request, $curp)) {
            return response()->json(['success' => false, 'error' => 'Sesión no autorizada para registrar resiliencia.'], 403);
        }

        $validated = $request->validate([
            'codigo_nivel'     => ['required', 'string', 'in:N1,N2,N3,N4,N5'],
            'codigo_microjuego'=> ['nullable', 'string', 'max:40'],
            'motivo_fallo'     => ['required', 'string', 'max:255'],
            'tiempo_segundos'  => ['nullable', 'integer', 'min:0', 'max:7200'],
            'intentos_previos' => ['nullable', 'integer', 'min:0', 'max:100'],
        ]);

        try {
            $res = DB::select('CALL sp_mision_registrar_fracaso(?, ?, ?, ?, ?, ?)', [
                $curp,
                $validated['codigo_nivel'],
                (string) ($validated['codigo_microjuego'] ?? ''),
                trim((string) $validated['motivo_fallo']),
                (int) ($validated['tiempo_segundos'] ?? 0),
                (int) ($validated['intentos_previos'] ?? 1),
            ]);

            return response()->json([
                'success'        => true,
                'codigo_fracaso' => $res[0]->codigo_fracaso ?? 'FRAC-OK',
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Gestiona el consentimiento opt-in / revocación de vinculación vocacional (LGPDPPSO).
     */
    public function guardarConsentimiento(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'error' => 'Autenticación requerida para gestionar tus preferencias de privacidad.'], 401);
        }
        $curp = strtoupper((string) $user->curp);

        $validated = $request->validate([
            'acepta_vinculacion_vocacional' => ['required', 'boolean'],
            'acepta_anonimato_orientador'   => ['nullable', 'boolean'],
            'estado_consentimiento'         => ['nullable', 'string', 'in:OTORGADO,REVOCADO'],
            'tipo_asentimiento'             => ['nullable', 'string', 'max:30'],
        ]);

        $estado = $validated['estado_consentimiento'] ?? ($validated['acepta_vinculacion_vocacional'] ? 'OTORGADO' : 'REVOCADO');

        try {
            $res = DB::select('CALL sp_mision_guardar_consentimiento(?, ?, ?, ?, ?, ?)', [
                $curp,
                $validated['acepta_vinculacion_vocacional'] ? 1 : 0,
                ($validated['acepta_anonimato_orientador'] ?? true) ? 1 : 0,
                $estado,
                (string) ($validated['tipo_asentimiento'] ?? 'ESTUDIANTE_DIRECTO'),
                substr((string) $request->ip(), 0, 45),
            ]);

            return response()->json([
                'success'               => true,
                'codigo_consentimiento' => $res[0]->codigo_consentimiento ?? "CONS-{$curp}",
                'estado_consentimiento' => $estado,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder($e, 'MisionInstintoController', 'No fue posible procesar la acción de Misión Instinto en este momento.', 500, 'error');
        }
    }

    /**
     * Devuelve el catálogo de temas narrativos por ronda y catálogo de macro-áreas.
     */
    public function obtenerTemasRonda(): JsonResponse
    {
        return response()->json([
            'success'     => true,
            'temas'       => DB::table('vw_mision_instinto_temas_ronda')->get(),
            'insignias'   => DB::table('vw_mision_instinto_insignias_catalogo')->get(),
            'macro_areas' => DB::table('vw_mision_instinto_macro_areas')->get(),
        ]);
    }

    /**
     * Devuelve el catálogo de microjuegos (40 títulos en 5 niveles) con filtros opcionales.
     */
    public function obtenerCatalogoMicrojuegos(Request $request): JsonResponse
    {
        $query = DB::table('vw_mision_catalogo_microjuegos');

        $nivel = strtoupper(trim((string) $request->query('nivel', '')));
        if ($nivel !== '' && $nivel !== 'ALL' && $nivel !== 'TODOS') {
            $query->where('codigo_nivel', $nivel);
        }

        $motor = strtoupper(trim((string) $request->query('motor', '')));
        if ($motor !== '' && $motor !== 'ALL' && $motor !== 'TODOS') {
            $query->where('tipo_motor', $motor);
        }

        if ($request->boolean('solo_hibridos')) {
            $query->where('es_hibrido', 1);
        }

        $lista = $query->orderBy('numero_catalogo')->get()->values()->all();

        return response()->json([
            'success'     => true,
            'total'       => count($lista),
            'niveles_max' => 15,
            'microjuegos' => $lista,
        ]);
    }

    /**
     * Obtiene el perfil arcade del alumno y los rankings por microjuego, nivel y acumulado global.
     */
    public function obtenerRankingArcade(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);
        $codigoMicrojuego = strtoupper(trim((string) $request->query('codigo_microjuego', '')));
        $codigoNivel = strtoupper(trim((string) $request->query('codigo_nivel', '')));

        $miAlias = DB::table('vw_mision_perfil_arcade_alias')
            ->where('curp_alumno', $curp)
            ->first();

        $topMicrojuego = $this->consultarTopRanking($curp, 'codigo_microjuego', $codigoMicrojuego);
        $topNivel = $this->consultarTopRanking($curp, 'codigo_nivel', $codigoNivel);

        $esDemoJugador = str_starts_with(strtoupper($curp), 'DEMO');

        $todasMarcasQuery = DB::table('vw_mision_ranking_arcade')
            ->select([
                'curp_alumno',
                'alias_jugador',
                'codigo_avatar',
                'nivel_alcanzado',
                'tiempo_total_ms',
                'precision_porcentaje',
            ]);
        if (! $esDemoJugador) {
            $todasMarcasQuery->whereRaw("UPPER(curp_alumno) NOT LIKE 'DEMO%'");
        }
        $todasMarcas = $todasMarcasQuery->get();

        $agrupado = [];
        foreach ($todasMarcas as $marca) {
            $alias = (string) ($marca->alias_jugador ?? '');
            $avatar = (string) ($marca->codigo_avatar ?? 'TEKI_AR');
            $clave = $alias . '|' . $avatar;
            $esPropioMarca = strtoupper(trim((string) ($marca->curp_alumno ?? ''))) === $curp;

            if (! isset($agrupado[$clave])) {
                $agrupado[$clave] = [
                    'alias_jugador'       => $alias,
                    'codigo_avatar'       => $avatar,
                    'juegos_completados'  => 0,
                    'niveles_acumulados'  => 0,
                    'tiempo_acumulado_ms' => 0,
                    '_precision_suma'     => 0.0,
                    'es_propio'           => false,
                ];
            }

            $agrupado[$clave]['juegos_completados']++;
            $agrupado[$clave]['niveles_acumulados'] += (int) ($marca->nivel_alcanzado ?? 0);
            $agrupado[$clave]['tiempo_acumulado_ms'] += (int) ($marca->tiempo_total_ms ?? 0);
            $agrupado[$clave]['_precision_suma'] += (float) ($marca->precision_porcentaje ?? 0.0);
            $agrupado[$clave]['es_propio'] = $agrupado[$clave]['es_propio'] || $esPropioMarca;
        }

        $rankingGlobal = [];
        foreach ($agrupado as $item) {
            $juegos = max(1, $item['juegos_completados']);
            $rankingGlobal[] = [
                'alias_jugador'       => $item['alias_jugador'],
                'codigo_avatar'       => $item['codigo_avatar'],
                'juegos_completados'  => $item['juegos_completados'],
                'niveles_acumulados'  => $item['niveles_acumulados'],
                'tiempo_acumulado_ms' => $item['tiempo_acumulado_ms'],
                'precision_promedio'  => round($item['_precision_suma'] / $juegos, 2),
                'es_propio'           => $item['es_propio'],
            ];
        }

        usort($rankingGlobal, static function (array $a, array $b): int {
            return ($b['niveles_acumulados'] <=> $a['niveles_acumulados'])
                ?: ($a['tiempo_acumulado_ms'] <=> $b['tiempo_acumulado_ms'])
                ?: ($b['precision_promedio'] <=> $a['precision_promedio']);
        });

        $rankingGlobal = array_slice($rankingGlobal, 0, 25);
        foreach ($rankingGlobal as $idx => &$filaGlobal) {
            $filaGlobal['posicion'] = $idx + 1;
        }
        unset($filaGlobal);

        // Ranking de Avance en Modo Historia (etapas completadas y puntaje acumulado, sin exponer CURP)
        $rankingHistoria = [];
        try {
            $histQuery = DB::table('vw_mision_ranking_historia')
                ->orderByDesc('etapas_completadas')
                ->orderByDesc('puntaje_total')
                ->orderBy('tiempo_total_seg');
            if (! $esDemoJugador) {
                $histQuery->whereRaw("UPPER(curp_alumno) NOT LIKE 'DEMO%'");
            }
            $filasHist = $histQuery->limit(25)->get();
            foreach ($filasHist as $idxH => $fh) {
                $rankingHistoria[] = [
                    'posicion'           => $idxH + 1,
                    'alias_jugador'      => (string) ($fh->alias_jugador ?? 'Agente'),
                    'codigo_avatar'      => (string) ($fh->codigo_avatar ?? 'TEKI_AGENTE'),
                    'etapas_completadas' => (int) ($fh->etapas_completadas ?? 0),
                    'puntaje_total'      => (int) ($fh->puntaje_total ?? 0),
                    'tiempo_total_seg'   => (int) ($fh->tiempo_total_seg ?? 0),
                    'es_propio'          => strtoupper(trim((string) ($fh->curp_alumno ?? ''))) === $curp,
                ];
            }
        } catch (\Throwable) {
            $rankingHistoria = [];
        }

        return response()->json([
            'success'          => true,
            'perfil_arcade'    => $miAlias,
            'top_microjuego'   => $topMicrojuego,
            'top_nivel'        => $topNivel,
            'ranking_global'   => $rankingGlobal,
            'ranking_historia' => $rankingHistoria,
        ]);
    }

    /**
     * Configura o actualiza el alias único y avatar de Tekí para el Modo Arcade (opt-in).
     */
    public function guardarAliasArcade(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);

        $validado = $request->validate([
            'alias'         => ['required', 'string', 'min:3', 'max:20', 'regex:/^[A-Za-z0-9_\-\s]+$/'],
            'codigo_avatar' => ['nullable', 'string', 'in:TEKI_AR,TEKI_TALLER,TEKI_MEDIADOR,TEKI_LAB,TEKI_CRISIS'],
            'opt_in_activo' => ['nullable', 'boolean'],
        ]);

        $alias = trim((string) $validado['alias']);
        $avatar = trim((string) ($validado['codigo_avatar'] ?? ''));
        if ($avatar === '') {
            $avatar = 'TEKI_AR';
        }
        $optIn = array_key_exists('opt_in_activo', $validado) && $validado['opt_in_activo'] !== null
            ? ($validado['opt_in_activo'] ? 1 : 0)
            : 1;

        try {
            $res = DB::select('CALL sp_mision_configurar_alias_arcade(?, ?, ?, ?)', [
                $curp,
                $alias,
                $avatar,
                $optIn,
            ]);

            return response()->json([
                'success'       => true,
                'perfil_arcade' => $res[0] ?? null,
            ]);
        } catch (\Throwable $e) {
            $error = $this->resolverErrorSp($e, 'No fue posible guardar tu alias arcade en este momento.');
            if ($error['status'] === 500) {
                \Illuminate\Support\Facades\Log::warning('Error configurando alias arcade: ' . $e->getMessage());
            }

            return response()->json([
                'success' => false,
                'error'   => $error['message'],
                'message' => $error['message'],
            ], $error['status']);
        }
    }

    /**
     * Registra la marca alcanzada por el alumno en un microjuego Arcade (escala 1..15).
     */
    public function registrarResultadoArcade(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);

        $validado = $request->validate([
            'codigo_microjuego'    => ['required', 'string', 'max:30'],
            'nivel_alcanzado'      => ['required', 'integer', 'min:1', 'max:15'],
            'tiempo_total_ms'      => ['required', 'integer', 'min:0', 'max:36000000'],
            'errores_cometidos'    => ['nullable', 'integer', 'min:0', 'max:255'],
            'precision_porcentaje' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'cambio_mecanica_ms'   => ['nullable', 'integer', 'min:0', 'max:3600000'],
        ]);

        try {
            $res = DB::select('CALL sp_mision_registrar_ranking_arcade(?, ?, ?, ?, ?, ?, ?)', [
                $curp,
                strtoupper(trim((string) $validado['codigo_microjuego'])),
                (int) $validado['nivel_alcanzado'],
                (int) $validado['tiempo_total_ms'],
                (int) ($validado['errores_cometidos'] ?? 0),
                round((float) ($validado['precision_porcentaje'] ?? 100.0), 2),
                isset($validado['cambio_mecanica_ms']) ? (int) $validado['cambio_mecanica_ms'] : null,
            ]);

            return response()->json([
                'success'  => true,
                'registro' => $res[0] ?? null,
            ]);
        } catch (\Throwable $e) {
            $error = $this->resolverErrorSp($e, 'No fue posible registrar el resultado del microjuego.');
            if ($error['status'] === 500) {
                \Illuminate\Support\Facades\Log::warning('Error registrando ranking arcade: ' . $e->getMessage());
            }

            return response()->json([
                'success' => false,
                'error'   => $error['message'],
                'message' => $error['message'],
            ], $error['status']);
        }
    }

    /**
     * Endpoint unificado de telemetría del Manifiesto (§1.2) para evento único o lote.
     */
    public function registrarTelemetriaUnificada(Request $request): JsonResponse
    {
        $curp = $this->resolverCurpSegura($request);

        $validado = $request->validate([
            'codigo_sesion'                => ['nullable', 'string', 'max:50'],
            'microjuego_id'                => ['nullable', 'string', 'max:30'],
            'accion'                       => ['required_without_all:eventos,tipo_evento', 'nullable', 'string', 'in:CLIC,ERROR,ACIERTO,CAMBIO_MECANICA,GLITCH,START_GAME,MICRO_FAIL'],
            'tipo_evento'                  => ['nullable', 'string', 'max:40'],
            'nivel_actual'                 => ['nullable', 'integer', 'min:1', 'max:15'],
            'tiempo_delta_ms'              => ['nullable', 'integer', 'min:0', 'max:36000000'],
            'cambio_mecanica_ms'           => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'nodo'                         => ['nullable', 'string', 'max:50'],
            'x'                            => ['nullable', 'integer', 'min:0', 'max:2000'],
            'y'                            => ['nullable', 'integer', 'min:0', 'max:2000'],
            'dato'                         => ['nullable', 'string', 'max:255'],
            'eventos'                      => ['nullable', 'array', 'min:1', 'max:50'],
            'eventos.*.tipo_evento'        => ['nullable', 'string', 'max:40'],
            'eventos.*.accion'             => ['nullable', 'string', 'in:CLIC,ERROR,ACIERTO,CAMBIO_MECANICA,GLITCH,START_GAME,MICRO_FAIL'],
            'eventos.*.microjuego_id'      => ['nullable', 'string', 'max:30'],
            'eventos.*.nivel_actual'       => ['nullable', 'integer', 'min:1', 'max:15'],
            'eventos.*.nodo'               => ['nullable', 'string', 'max:50'],
            'eventos.*.tiempo_delta_ms'    => ['nullable', 'integer', 'min:0', 'max:36000000'],
            'eventos.*.cambio_mecanica_ms' => ['nullable', 'integer', 'min:0', 'max:3600000'],
            'eventos.*.x'                  => ['nullable', 'integer', 'min:0', 'max:2000'],
            'eventos.*.y'                  => ['nullable', 'integer', 'min:0', 'max:2000'],
            'eventos.*.dato'               => ['nullable', 'string', 'max:255'],
        ]);

        $codigoSesion = trim((string) ($validado['codigo_sesion'] ?? ''));
        if ($codigoSesion !== '') {
            $sesionValida = DB::table('vw_mision_instinto_sesiones')
                ->where('codigo_sesion_juego', $codigoSesion)
                ->where('curp_alumno', $curp)
                ->exists();

            if (! $sesionValida) {
                return response()->json([
                    'success' => false,
                    'error'   => 'La sesión de juego indicada no existe o no pertenece al participante autenticado.',
                ], 422);
            }
        } else {
            $ultimaSesion = DB::table('vw_mision_instinto_sesiones')
                ->where('curp_alumno', $curp)
                ->where('estado_sesion', 'EN_CURSO')
                ->orderByDesc('fecha_inicio')
                ->first()
                ?? DB::table('vw_mision_instinto_sesiones')
                    ->where('curp_alumno', $curp)
                    ->orderByDesc('fecha_inicio')
                    ->first();

            if (! $ultimaSesion || empty($ultimaSesion->codigo_sesion_juego)) {
                return response()->json([
                    'success' => false,
                    'error'   => 'No existe una sesión activa de Misión Instinto para registrar telemetría. Inicia una sesión primero.',
                ], 422);
            }

            $codigoSesion = (string) $ultimaSesion->codigo_sesion_juego;
        }

        if (! empty($validado['eventos'])) {
            $lote = $this->construirLoteEventos($validado['eventos']);

            try {
                $res = DB::select('CALL sp_mision_registrar_eventos_lote(?, ?)', [$codigoSesion, $lote]);

                return response()->json([
                    'success'             => true,
                    'codigo_sesion'       => $codigoSesion,
                    'eventos_registrados' => (int) ($res[0]->eventos_registrados ?? count($validado['eventos'])),
                ]);
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::warning('Error registrando lote de telemetría unificada: ' . $e->getMessage());

                return response()->json([
                    'success' => false,
                    'error'   => 'No fue posible registrar el lote de telemetría.',
                ], 500);
            }
        }

        $accion = strtoupper(trim((string) ($validado['accion'] ?? '')));
        $tipoEvento = substr(trim((string) ($validado['tipo_evento'] ?? ($accion !== '' ? $accion : 'CLIC'))), 0, 40);
        $microjuegoId = strtoupper(trim((string) ($validado['microjuego_id'] ?? '')));
        $nodo = substr(trim((string) ($validado['nodo'] ?? ($microjuegoId !== '' ? $microjuegoId : 'MODO_ARCADE'))), 0, 50);
        $tiempoDeltaMs = max(0, (int) ($validado['tiempo_delta_ms'] ?? 0));
        $x = isset($validado['x']) ? (int) $validado['x'] : null;
        $y = isset($validado['y']) ? (int) $validado['y'] : null;
        $dato = $this->empacarDatoTelemetria($validado);

        try {
            DB::statement('CALL sp_mision_registrar_evento(?, ?, ?, ?, ?, ?, ?)', [
                $codigoSesion,
                $tipoEvento,
                $nodo,
                $tiempoDeltaMs,
                $x,
                $y,
                $dato,
            ]);

            return response()->json([
                'success'             => true,
                'codigo_sesion'       => $codigoSesion,
                'eventos_registrados' => 1,
            ]);
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::warning('Error registrando telemetría unificada: ' . $e->getMessage());

            return response()->json([
                'success' => false,
                'error'   => 'No fue posible registrar el evento de telemetría.',
            ], 500);
        }
    }

    /**
     * Consulta hasta 25 registros de ranking desde la vista normalizada omitiendo siempre curp_alumno.
     *
     * @return list<array<string, mixed>>
     */
    private function consultarTopRanking(string $curp, string $columnaFiltro, string $valorFiltro): array
    {
        $query = DB::table('vw_mision_ranking_arcade');
        if ($valorFiltro !== '' && $valorFiltro !== 'ALL' && $valorFiltro !== 'TODOS') {
            $query->where($columnaFiltro, $valorFiltro);
        }

        $filas = $query
            ->orderByDesc('nivel_alcanzado')
            ->orderBy('tiempo_total_ms')
            ->orderByDesc('precision_porcentaje')
            ->limit(25)
            ->get();

        $resultado = [];
        foreach ($filas as $idx => $row) {
            $curpFila = strtoupper(trim((string) ($row->curp_alumno ?? '')));
            $resultado[] = [
                'posicion'                => $idx + 1,
                'codigo_registro_ranking' => (string) ($row->codigo_registro_ranking ?? ''),
                'alias_jugador'           => (string) ($row->alias_jugador ?? ''),
                'codigo_avatar'           => (string) ($row->codigo_avatar ?? 'TEKI_AR'),
                'codigo_microjuego'       => (string) ($row->codigo_microjuego ?? ''),
                'nombre_microjuego'       => (string) ($row->nombre_microjuego ?? ''),
                'codigo_nivel'            => (string) ($row->codigo_nivel ?? ''),
                'tipo_motor'              => (string) ($row->tipo_motor ?? ''),
                'nivel_alcanzado'         => (int) ($row->nivel_alcanzado ?? 1),
                'tiempo_total_ms'         => (int) ($row->tiempo_total_ms ?? 0),
                'errores_cometidos'       => (int) ($row->errores_cometidos ?? 0),
                'precision_porcentaje'    => round((float) ($row->precision_porcentaje ?? 0), 2),
                'cambio_mecanica_ms'      => $row->cambio_mecanica_ms !== null ? (int) $row->cambio_mecanica_ms : null,
                'fecha_registro'          => (string) ($row->fecha_registro ?? ''),
                'es_propio'               => $curpFila === $curp,
            ];
        }

        return $resultado;
    }

    /**
     * Empaca los metadatos de un evento de telemetría en formato compacto <= 255 caracteres.
     *
     * @param array<string, mixed> $payload
     */
    private function empacarDatoTelemetria(array $payload): string
    {
        $partes = [];
        $microjuegoId = strtoupper(trim((string) ($payload['microjuego_id'] ?? '')));
        $accion = strtoupper(trim((string) ($payload['accion'] ?? '')));
        $nivelActual = $payload['nivel_actual'] ?? null;
        $cambioMecanicaMs = $payload['cambio_mecanica_ms'] ?? null;
        $datoExtra = trim((string) ($payload['dato'] ?? ''));

        if ($microjuegoId !== '') {
            $partes[] = 'mj=' . substr($microjuegoId, 0, 30);
        }
        if ($accion !== '') {
            $partes[] = 'acc=' . substr($accion, 0, 20);
        }
        if ($nivelActual !== null && $nivelActual !== '') {
            $partes[] = 'niv=' . (int) $nivelActual;
        }
        if ($cambioMecanicaMs !== null && $cambioMecanicaMs !== '') {
            $partes[] = 'cmb=' . (int) $cambioMecanicaMs;
        }
        if ($datoExtra !== '') {
            $partes[] = $datoExtra;
        }

        return substr(implode('|', $partes), 0, 255);
    }

    /**
     * Serializa un arreglo de eventos en líneas delimitadas por pipe para sp_mision_registrar_eventos_lote.
     *
     * @param array<int, array<string, mixed>> $eventos
     */
    private function construirLoteEventos(array $eventos): string
    {
        $limpiar = static fn (string $val, int $max): string => substr(
            str_replace(['|', "\r", "\n"], ' ', trim($val)),
            0,
            $max
        );

        $lineas = [];
        foreach ($eventos as $ev) {
            $tipoRaw = (string) ($ev['tipo_evento'] ?? $ev['accion'] ?? 'CLIC');
            $nodoRaw = (string) ($ev['nodo'] ?? $ev['microjuego_id'] ?? 'PANTALLA_PRINCIPAL');
            $tipo = $limpiar($tipoRaw, 40);
            $nodo = $limpiar($nodoRaw, 50);
            $delta = max(0, (int) ($ev['tiempo_delta_ms'] ?? 0));
            $cx = isset($ev['x']) ? (string) ((int) $ev['x']) : 'NULL';
            $cy = isset($ev['y']) ? (string) ((int) $ev['y']) : 'NULL';
            $datoB64 = base64_encode($this->empacarDatoTelemetria($ev));

            $lineas[] = "{$tipo}|{$nodo}|{$delta}|{$cx}|{$cy}|{$datoB64}";
        }

        return implode("\n", $lineas);
    }

    /**
     * Extrae código HTTP y mensaje limpio desde una excepción SQL lanzada por un Stored Procedure.
     *
     * @return array{status: int, message: string}
     */
    private function resolverErrorSp(\Throwable $e, string $fallback): array
    {
        $raw = $e->getMessage();
        $status = 500;

        if (str_contains($raw, '[409]')) {
            $status = 409;
        } elseif (str_contains($raw, '[422]')) {
            $status = 422;
        } elseif (str_contains($raw, '[404]')) {
            $status = 404;
        }

        $limpio = preg_replace('/^.*1644\s+(?:\[(?:403|404|409|422)\]\s*)?(.+?)(\s+\(Connection:|$).*$/s', '$1', $raw);
        $mensaje = ($status !== 500 && is_string($limpio) && trim($limpio) !== '') ? trim($limpio) : $fallback;

        return [
            'status'  => $status,
            'message' => $mensaje,
        ];
    }
}
