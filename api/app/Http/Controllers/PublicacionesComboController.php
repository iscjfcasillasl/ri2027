<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Publicaciones\Services\NotificacionDirectaEventoService;
use App\Domains\Publicaciones\Services\PublicacionComboService;
use App\Domains\Publicaciones\Services\PublicationMediaService;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/**
 * Controlador del Editor de Publicaciones, Plantillas Combo y Mensajería Privada (Bloque B).
 * Cumplimiento estricto SP-Only / View-Only y matriz RBAC/ABAC de Fase 0.
 */
final class PublicacionesComboController extends Controller
{
    private const ROLES_TOTAL = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'];

    private const ROLES_DEPTO = [
        'SUB_ADM', 'SUB_PLAN', 'DPTO_ACAD', 'DPTO_VINC', 'DPTO_PLAN',
        'DPTO_DEP', 'DPTO_ESC', 'DPTO_FIN', 'DPTO_ING', 'DPTO_MAT', 'DPTO_PPP', 'DPTO_RH',
    ];

    private const ROLES_COMBOS = ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'];

    public function __construct(
        private readonly PublicacionComboService $service,
        private readonly PublicationMediaService $mediaService,
    ) {}

    private function resolverUsuario(): ?User
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        return $user instanceof User ? $user : null;
    }

    private function rolNormalizado(?User $user): string
    {
        return strtoupper((string) ($user?->codigo_rol ?? ''));
    }

    private function puedeCrearOEditar(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = $this->rolNormalizado($user);
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, self::ROLES_TOTAL, true)
            || in_array($rol, self::ROLES_DEPTO, true)
            || $rol === 'COMITE_CB'
            || $rbac->tienePermiso($user, 'publications.create')
            || $rbac->tienePermiso($user, 'publications.update');
    }

    private function puedeAprobarOCancelar(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = $this->rolNormalizado($user);
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, self::ROLES_TOTAL, true)
            || in_array($rol, self::ROLES_DEPTO, true)
            || $rbac->tienePermiso($user, 'publications.approve');
    }

    private function puedePublicarLanding(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = $this->rolNormalizado($user);
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, self::ROLES_TOTAL, true)
            || $rbac->tienePermiso($user, 'publications.publish_landing');
    }

    private function puedeGestionarCombos(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = $this->rolNormalizado($user);
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, self::ROLES_COMBOS, true)
            || $rbac->tienePermiso($user, 'publications.combos.manage');
    }

    /**
     * Construye el estado inicial compartido por la vista integrada SPA (`modulo=publicaciones`)
     * y por la ruta directa `/dashboard/publicaciones`.
     *
     * @return array{esGestion: bool, bootstrap: array<string, mixed>}
     */
    public function construirBootstrap(?User $user): array
    {
        $esGestion = $this->puedeCrearOEditar($user);
        $catalogos = $this->service->obtenerCatalogosYCombos();
        $publicaciones = $user ? $this->service->listarPublicaciones($user, $esGestion) : [];
        $outbox = ($user && $this->puedeAprobarOCancelar($user)) ? $this->service->listarOutbox(40) : [];
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rolEfectivo = $rbac->obtenerRolEfectivo($user);

        return [
            'esGestion' => $esGestion,
            'bootstrap' => [
                'usuario' => [
                    'rol' => $rolEfectivo,
                    'rol_etiqueta' => $rbac->obtenerNombreLegibleRol($rolEfectivo),
                    'puede_crear' => $esGestion,
                    'puede_aprobar' => $this->puedeAprobarOCancelar($user),
                    'puede_publicar_landing' => $this->puedePublicarLanding($user),
                    'puede_gestionar_combos' => $this->puedeGestionarCombos($user),
                ],
                'catalogos' => $catalogos,
                'publicaciones' => $publicaciones,
                'outbox' => $outbox,
                'eventos_directos' => app(NotificacionDirectaEventoService::class)->listarEventosDisponibles(),
                'base_url' => rtrim(url('/'), '/'),
                'portada_default_url' => $this->service->resolverPortadaPorDefectoEvento(),
                'marco_oficial_url' => '/images/marcos/marco_oficial_publicacion.svg',
                'endpoints' => [
                    'combos' => route('publications.api.combos.index'),
                    'combos_guardar' => route('publications.api.combos.store'),
                    'listar' => route('publications.api.index'),
                    'crear' => route('publications.api.store'),
                    'media_upload' => route('publications.api.media.upload'),
                    'outbox' => route('publications.api.outbox'),
                    'eventos_directos' => route('publications.api.eventos_directos.index'),
                    'destinatarios_confirmados' => route('publications.api.destinatarios_confirmados.index'),
                    'notificacion_directa' => route('publications.api.notificacion_directa.send'),
                    'base_api' => url('/api/v1/publications'),
                    'volver_dashboard' => url('/dashboard/admin?modulo=publicaciones'),
                ],
            ],
        ];
    }

    /**
     * Vista Web del Editor de Publicaciones, Combo y Mensajería Privada (`GET /dashboard/publicaciones`).
     */
    public function mostrarEditor(Request $request): View
    {
        $user = $this->resolverUsuario();
        if (! $user) {
            abort(401, 'Debe iniciar sesión para acceder al módulo de Publicaciones.');
        }
        if (! $this->puedeCrearOEditar($user)) {
            abort(403, 'No cuenta con privilegios para acceder al Editor de Publicaciones.');
        }

        $ctx = $this->construirBootstrap($user);

        return view('publicaciones.editor_publicaciones_v34', [
            'user' => $user,
            'bootstrap' => $ctx['bootstrap'],
            'esGestion' => $ctx['esGestion'],
            'volverDashboardUrl' => url('/dashboard/admin?modulo=publicaciones'),
        ]);
    }

    /**
     * `GET /api/v1/publications/combos`
     */
    public function listarCombos(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar plantillas de publicación.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->service->obtenerCatalogosYCombos(),
        ]);
    }

    /**
     * `POST /api/v1/publications/combos`
     */
    public function guardarCombo(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeGestionarCombos($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: gestión de combos exclusiva de SUPER_ADMIN y DIR_ITNN.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['nullable', 'string', 'size:26'],
            'codigo_combo' => ['required', 'string', 'max:32'],
            'tipo_publicacion_cod' => ['required', 'string', 'max:32'],
            'nombre' => ['required', 'string', 'max:140'],
            'estilo_miniatura_cod' => ['nullable', 'string', 'max:24'],
            'color_acento_hex' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'config_combo_json' => ['nullable'],
            'activo' => ['nullable', 'boolean'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $combo = $this->service->guardarCombo($request->all());
            return response()->json(['success' => true, 'combo' => $combo], 201);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * `GET /api/v1/publications`
     */
    public function listar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $esGestion = $this->puedeCrearOEditar($user);
        $publicaciones = $this->service->listarPublicaciones($user, $esGestion, [
            'estado_cod' => $request->query('estado_cod'),
            'tipo_publicacion_cod' => $request->query('tipo_publicacion_cod'),
            'audiencia_cod' => $request->query('audiencia_cod'),
        ]);

        return response()->json([
            'success' => true,
            'modo' => $esGestion ? 'gestion' : 'feed_segmentado',
            'publicaciones' => $publicaciones,
        ]);
    }

    /**
     * `POST /api/v1/publications`
     */
    public function crear(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: su rol no puede crear publicaciones.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['nullable', 'string', 'max:20'],
            'tipo_publicacion_cod' => ['required', 'string', 'max:32'],
            'combo_id' => ['nullable', 'string', 'size:26'],
            'audiencia_cod' => ['required', 'string', 'max:32'],
            'mostrar_en_landing_home' => ['nullable', 'boolean'],
            'enviar_correo_privado' => ['nullable', 'boolean'],
            'departamento_emisor_cod' => ['nullable', 'string', 'max:20'],
            'titulo' => ['required', 'string', 'max:220'],
            'subtitulo' => ['nullable', 'string', 'max:260'],
            'resumen_corto' => ['nullable', 'string', 'max:400'],
            'content_schema_json' => ['required'],
            'vigente_hasta_at' => ['nullable', 'date'],
            'objetivos' => ['nullable', 'array'],
            'objetivos.*.tipo' => ['required_with:objetivos', 'string', 'max:24'],
            'objetivos.*.clave' => ['required_with:objetivos', 'string', 'max:50'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $pub = $this->service->guardarBorrador(
                $request->all(),
                is_array($request->input('objetivos')) ? $request->input('objetivos') : [],
                $user,
                null
            );

            return response()->json(['success' => true, 'publicacion' => $pub], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * `PUT /api/v1/publications/{ulid}`
     */
    public function actualizar(Request $request, string $ulid): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: su rol no puede editar publicaciones.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['nullable', 'string', 'max:20'],
            'tipo_publicacion_cod' => ['required', 'string', 'max:32'],
            'combo_id' => ['nullable', 'string', 'size:26'],
            'audiencia_cod' => ['required', 'string', 'max:32'],
            'mostrar_en_landing_home' => ['nullable', 'boolean'],
            'enviar_correo_privado' => ['nullable', 'boolean'],
            'departamento_emisor_cod' => ['nullable', 'string', 'max:20'],
            'titulo' => ['required', 'string', 'max:220'],
            'subtitulo' => ['nullable', 'string', 'max:260'],
            'resumen_corto' => ['nullable', 'string', 'max:400'],
            'content_schema_json' => ['required'],
            'vigente_hasta_at' => ['nullable', 'date'],
            'objetivos' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $pub = $this->service->guardarBorrador(
                $request->all(),
                is_array($request->input('objetivos')) ? $request->input('objetivos') : [],
                $user,
                $ulid
            );

            return response()->json(['success' => true, 'publicacion' => $pub]);
        } catch (\RuntimeException $e) {
            $code = in_array($e->getCode(), [404, 409], true) ? $e->getCode() : 422;
            return response()->json(['success' => false, 'message' => $e->getMessage()], $code);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * `POST /api/v1/publications/{ulid}/approve`
     */
    public function aprobar(Request $request, string $ulid): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAprobarOCancelar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: no cuenta con permiso de aprobación editorial.'], 403);
        }

        $solicitaLanding = (bool) $request->boolean('mostrar_en_landing_home', false);
        if ($solicitaLanding && ! $this->puedePublicarLanding($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: requiere permiso publications.publish_landing para publicar en Landing-Home.'], 403);
        }

        $correos = is_array($request->input('destinatarios_correo'))
            ? array_values(array_map('strval', $request->input('destinatarios_correo')))
            : [];

        try {
            $pub = $this->service->aprobarYPublicar(
                $ulid,
                $user,
                $solicitaLanding && $this->puedePublicarLanding($user),
                $correos
            );

            return response()->json(['success' => true, 'publicacion' => $pub]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * `POST /api/v1/publications/{ulid}/cancel`
     */
    public function cancelar(Request $request, string $ulid): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAprobarOCancelar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: no cuenta con permiso para cancelar publicaciones.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'motivo' => ['required', 'string', 'min:5', 'max:255'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $pub = $this->service->cancelarPublicacion($ulid, $user, (string) $request->input('motivo'));
            return response()->json(['success' => true, 'publicacion' => $pub]);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * `POST /api/v1/publications/media/upload`
     */
    public function subirMedia(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado para subir activos multimedia.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'archivo' => ['required', 'file', 'max:10240'],
            'alt_text' => ['required', 'string', 'max:220'],
            'publicacion_id' => ['nullable', 'string', 'size:26'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        try {
            $asset = $this->mediaService->procesarYRegistrar(
                $request->file('archivo'),
                (string) $request->input('alt_text'),
                (string) $user->curp,
                $request->filled('publicacion_id') ? (string) $request->input('publicacion_id') : null
            );

            return response()->json(['success' => true, 'asset' => $asset], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    /**
     * `GET /api/v1/publications/outbox`
     */
    public function listarOutbox(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAprobarOCancelar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado a la bandeja de salida institucional.'], 403);
        }

        $limit = (int) $request->query('limit', '50');
        return response()->json([
            'success' => true,
            'outbox' => $this->service->listarOutbox($limit),
        ]);
    }

    /**
     * SPEC-020 (#6): Lista el catálogo completo de eventos de notificación directa al usuario/alumno/plantel.
     * `GET /api/v1/publications/eventos-directos`
     */
    public function listarEventosDirectos(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        return response()->json([
            'success' => true,
            'eventos' => app(NotificacionDirectaEventoService::class)->listarEventosDisponibles(),
        ]);
    }

    /**
     * SPEC-034: Lista planteles con participación confirmada ('CONF', es_sandbox = 0)
     * y destinatarios individuales filtrables (DIRECTOR, DOCENTE, ALUMNO).
     * `GET /api/v1/publications/destinatarios-confirmados`
     */
    public function listarDestinatariosConfirmados(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado.'], 403);
        }

        $plantelesParam = $request->input('planteles', []);
        if (is_string($plantelesParam)) {
            $plantelesParam = array_filter(array_map('trim', explode(',', $plantelesParam)));
        }

        $datos = $this->service->listarPlantelesConfirmadosYDestinatarios([
            'q'         => $request->query('q', ''),
            'subsistema'=> $request->query('subsistema', ''),
            'rol'       => $request->query('rol', ''),
            'q_persona' => $request->query('q_persona', ''),
            'planteles' => is_array($plantelesParam) ? $plantelesParam : [],
        ]);

        return response()->json([
            'success'       => true,
            'planteles'     => $datos['planteles'],
            'destinatarios' => $datos['destinatarios'],
        ]);
    }

    /**
     * SPEC-020 (#6) + SPEC-034: Encola notificaciones directas en modal a uno o más
     * planteles confirmados (por defecto a su Director) o a docentes/alumnos individuales
     * filtrados de esos planteles vía `sp_outbox_encolar`.
     * `POST /api/v1/publications/notificacion-directa`
     */
    public function enviarNotificacionDirecta(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeCrearOEditar($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado para enviar notificaciones directas.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_evento'        => ['required', 'string', 'max:48'],
            'correo_destino'       => ['nullable', 'email:rfc', 'max:180'],
            'curp_destinatario'    => ['nullable', 'string', 'size:18'],
            'clave_plantel'        => ['nullable', 'string', 'max:15'],
            'clave_planteles'      => ['nullable', 'array', 'max:150'],
            'clave_planteles.*'    => ['string', 'max:15'],
            'curps_destinatarios'  => ['nullable', 'array', 'max:250'],
            'curps_destinatarios.*'=> ['string', 'size:18'],
            'rol_filtro'           => ['nullable', 'string', 'in:TODOS,DIRECTOR,DOCENTE,ALUMNO'],
            'asunto_personalizado' => ['nullable', 'string', 'max:220'],
            'cuerpo_personalizado' => ['nullable', 'string', 'max:4000'],
            'variables'            => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first(), 'errors' => $validator->errors()], 422);
        }

        $variablesBase = is_array($request->input('variables')) ? $request->input('variables') : [];
        $asuntoPers = $request->filled('asunto_personalizado') ? (string) $request->input('asunto_personalizado') : null;
        $cuerpoPers = $request->filled('cuerpo_personalizado') ? (string) $request->input('cuerpo_personalizado') : null;
        $srv = app(NotificacionDirectaEventoService::class);

        $clavesMulti = is_array($request->input('clave_planteles')) ? $request->input('clave_planteles') : [];
        if ($clavesMulti === [] && $request->filled('clave_plantel')) {
            $clavesMulti = [(string) $request->input('clave_plantel')];
        }
        $curpsMulti = is_array($request->input('curps_destinatarios')) ? $request->input('curps_destinatarios') : [];

        // 1. Modo Institucional SPEC-034: uno o varios planteles confirmados (+ personas individuales opcionales)
        if ($clavesMulti !== []) {
            try {
                $destinatarios = $this->service->resolverDestinatariosConfirmadosDirectos($clavesMulti, $curpsMulti);
                $encolados = [];
                foreach ($destinatarios as $dest) {
                    $vars = array_merge($variablesBase, [
                        'nombre'        => $variablesBase['nombre'] ?? $dest['nombre'],
                        'plantel'       => $variablesBase['plantel'] ?? $dest['plantel'],
                        'clave_plantel' => $variablesBase['clave_plantel'] ?? $dest['clave_plantel'],
                        'rol'           => $variablesBase['rol'] ?? $dest['rol'],
                    ]);
                    $encolados[] = $srv->encolarNotificacionDirecta(
                        (string) $request->input('codigo_evento'),
                        $dest['email'],
                        $vars,
                        null,
                        $asuntoPers,
                        $cuerpoPers,
                        (string) ($user?->curp ?? '')
                    );
                }

                $total = count($encolados);
                return response()->json([
                    'success'         => true,
                    'message'         => $total === 1
                        ? 'Notificación directa encolada correctamente para 1 destinatario confirmado.'
                        : "Notificación directa encolada correctamente para {$total} destinatarios confirmados.",
                    'total_encolados' => $total,
                    'destinatarios'   => $destinatarios,
                    'outbox'          => $encolados[0] ?? null,
                    'outbox_lista'    => $encolados,
                ], 201);
            } catch (\InvalidArgumentException $e) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }
        }

        // 2. Compatibilidad directa puntual (CURP individual o correo explícito)
        $correoDestino = trim((string) ($request->input('correo_destino') ?? ''));
        $variables = $variablesBase;

        if ($correoDestino === '' && $request->filled('curp_destinatario')) {
            $curpObj = strtoupper(trim((string) $request->input('curp_destinatario')));
            $personaDest = DB::table('vw_pub_destinatarios_confirmados')->where('curp', $curpObj)->first()
                ?? DB::table('vw_usuarios_seguridad_principal')->where('curp', $curpObj)->first();
            if ($personaDest) {
                $correoDestino = trim((string) ($personaDest->correo_acceso ?? ''));
                $variables['nombre'] = $variables['nombre'] ?? trim((string) ($personaDest->nombre_completo ?? 'Participante'));
                $variables['plantel'] = $variables['plantel'] ?? trim((string) ($personaDest->nombre_plantel ?? ''));
            }
        }

        if ($correoDestino === '') {
            return response()->json([
                'success' => false,
                'message' => 'Selecciona al menos un plantel confirmado o indica un correo/CURP destinatario válido.',
            ], 422);
        }

        try {
            $encolado = $srv->encolarNotificacionDirecta(
                (string) $request->input('codigo_evento'),
                $correoDestino,
                $variables,
                null,
                $asuntoPers,
                $cuerpoPers,
                (string) ($user?->curp ?? '')
            );

            return response()->json([
                'success'         => true,
                'message'         => 'Notificación directa encolada correctamente para envío por correo oficial.',
                'total_encolados' => 1,
                'outbox'          => $encolado,
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
