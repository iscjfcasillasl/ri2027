<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Publicaciones\Services\PublicacionComboService;
use App\Domains\Publicaciones\Services\PublicationMediaService;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
                'endpoints' => [
                    'combos' => route('publications.api.combos.index'),
                    'combos_guardar' => route('publications.api.combos.store'),
                    'listar' => route('publications.api.index'),
                    'crear' => route('publications.api.store'),
                    'media_upload' => route('publications.api.media.upload'),
                    'outbox' => route('publications.api.outbox'),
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
}
