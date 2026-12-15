<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider;
use App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge;
use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use App\Domains\Reconocimientos\Services\LedgerBookService;
use App\Domains\Reconocimientos\Services\PlantillaDatosOrigenService;
use App\Domains\Reconocimientos\Services\RecognitionDeliveryService;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Controlador API del Estudio Visual, DRM y Emisión de Reconocimientos v3.4.
 * Cumplimiento absoluto SP-Only / View-Only (lecturas en vw_* y escrituras vía CALL sp_*).
 */
final class ReconocimientosStudioController extends Controller
{
    public function __construct(
        private readonly PerfilInstitucionalProvider $perfilProvider,
        private readonly RepositorioDocumentalBridge $bridge,
        private readonly DrmPasswordService $drmService,
        private readonly DynamicTokenHydratorService $hydrator,
        private readonly DocumentRenderService $renderService,
        private readonly LedgerBookService $ledgerService,
        private readonly RecognitionDeliveryService $deliveryService,
    ) {}

    private function resolverUsuario(): ?User
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        return $user instanceof User ? $user : null;
    }

    private function puedeVerPlantillas(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || $rbac->tienePermiso($user, 'document_templates.view')
            || $rbac->tienePermiso($user, 'document_templates.create_edit')
            || $rbac->tienePermiso($user, 'reconocimientos.disenar');
    }

    private function puedeDisenar(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || $rbac->tienePermiso($user, 'document_templates.create_edit')
            || $rbac->tienePermiso($user, 'reconocimientos.disenar');
    }

    private function puedePublicarPlantilla(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || $rbac->tienePermiso($user, 'document_templates.publish');
    }

    private function puedeDesactivarPlantilla(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || $rbac->tienePermiso($user, 'document_templates.delete');
    }

    private function puedeConsultarDrm(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'], true)
            || $rbac->tienePermiso($user, 'reconocimientos.drm_consultar');
    }

    /**
     * Limpia campos sensibles de DRM antes de serializar una plantilla a JSON.
     *
     * @return array<string, mixed>
     */
    private function sanitizarPlantillaParaRespuesta(object $row): array
    {
        $data = (array) $row;
        unset($data['drm_salt'], $data['drm_owner_password_enc']);
        return $data;
    }

    private function puedeAbrirEstudio(?User $user): bool
    {
        return $this->puedeVerPlantillas($user);
    }

    /**
     * Construye el paquete completo de hidratación para la vista integrada en Dashboard SPA
     * (`Ajustes -> Plantillas Oficiales`) y para el Estudio Visual en pantalla completa.
     *
     * @return array<string, mixed>
     */
    public function construirBootstrapIntegrado(?User $user, ?string $idPlantilla = null): array
    {
        $plantillas = DB::table('vw_doc_plantillas')
            ->orderByDesc('updated_at')
            ->get()
            ->map(fn (object $r): array => $this->sanitizarPlantillaParaRespuesta($r))
            ->all();

        $plantillaActiva = null;
        if ($idPlantilla !== null && trim($idPlantilla) !== '') {
            $clave = trim($idPlantilla);
            foreach ($plantillas as $pl) {
                if (($pl['id'] ?? '') === $clave || ($pl['id_plantilla'] ?? '') === $clave) {
                    $plantillaActiva = $pl;
                    break;
                }
            }
        }
        if ($plantillaActiva === null && count($plantillas) > 0) {
            $plantillaActiva = $plantillas[0];
        }

        $versiones = DB::table('vw_doc_plantillas_versiones')
            ->orderByDesc('publicado_at')
            ->orderByDesc('numero_version')
            ->get()
            ->map(static fn (object $v): array => (array) $v)
            ->all();

        $asignaciones = DB::table('vw_doc_convocatoria_plantillas')
            ->orderByDesc('asignado_at')
            ->get()
            ->map(static fn (object $a): array => (array) $a)
            ->all();

        $autoridades = DB::table('vw_cat_autoridades_firmantes')
            ->where('activo', 1)
            ->orderBy('orden_jerarquico')
            ->orderBy('nombre_completo')
            ->get()
            ->map(static fn (object $au): array => (array) $au)
            ->all();

        $firmantesPlantillas = DB::table('vw_doc_plantilla_firmantes')
            ->orderBy('plantilla_id')
            ->orderBy('slot_numero')
            ->get()
            ->map(static fn (object $fp): array => (array) $fp)
            ->all();

        $lotes = DB::table('vw_doc_lotes_emision')
            ->orderByDesc('created_at')
            ->limit(40)
            ->get()
            ->map(static fn (object $l): array => (array) $l)
            ->all();

        $hojasLibro = $this->ledgerService->listarHojas(null);

        $emisiones = DB::table('vw_doc_emisiones_reconocimientos')
            ->orderByDesc('emitido_at')
            ->limit(60)
            ->get()
            ->map(static function (object $em): array {
                $row = (array) $em;
                $row['url_descarga_firmada'] = \Illuminate\Support\Facades\URL::temporarySignedRoute(
                    'reconocimientos.emisiones.descargar_firmada',
                    now()->addMinutes(15),
                    ['emisionId' => (string) $em->id]
                );
                $row['url_verificacion_qr'] = route('verificar.documento', [
                    'folio' => (string) ($em->codigo_corto_qr ?? $em->folio_principal ?? ''),
                ]);
                return $row;
            })
            ->all();

        $actasRectificacion = DB::table('vw_doc_actas_rectificacion')
            ->orderByDesc('registrado_at')
            ->limit(30)
            ->get()
            ->map(static fn (object $ac): array => (array) $ac)
            ->all();

        $planteles = DB::table('vw_planteles_activos')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->limit(160)
            ->get(['clave_plantel', 'nombre', 'codigo_subsistema'])
            ->map(static fn (object $pl): array => (array) $pl)
            ->all();

        $catalogos = [
            'tipos_documento' => DB::table('vw_cat_tipos_documento_expedido')->where('activo', 1)->orderBy('nombre')->get()->all(),
            'tamanios_papel' => DB::table('vw_cat_tamanios_papel')->where('activo', 1)->get()->all(),
            'mascaras_folio' => DB::table('vw_cat_mascaras_folio')->where('activo', 1)->get()->all(),
            'origenes' => DB::table('vw_cat_origenes_plantilla')->where('activo', 1)->get()->all(),
            'estados_plantilla' => DB::table('vw_cat_estados_plantilla_doc')->where('activo', 1)->get()->all(),
            'campos_dinamicos' => $this->hydrator->listarCatalogoCampos(),
            'convocatorias' => DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->get()->all(),
            'ejes' => DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get()->all(),
            'planteles' => $planteles,
            'origenes_datos' => app(PlantillaDatosOrigenService::class)->obtenerCatalogoCompleto(),
            'logos_institucionales' => DB::table('vw_institucional_logos_versiones')->get()->map(static fn (object $r): array => (array) $r)->all(),
            'muestras_estudiantes_reales' => app(PlantillaDatosOrigenService::class)->obtenerMuestrasEstudiantesReales(4),
            'qr_svg_demo' => app(\App\Services\CodigoQrService::class)->generarSvg(url('/verificar-documento/KDX-01A4'), '#11244D', 2),
        ];

        $qrPortalConfig = DB::table('vw_doc_qr_portal_config')->where('codigo', 'DEFAULT_ITNN')->first();

        return [
            'plantillas' => $plantillas,
            'plantilla_activa' => $plantillaActiva,
            'versiones' => $versiones,
            'asignaciones_convocatoria' => $asignaciones,
            'autoridades_firmantes' => $autoridades,
            'firmantes_plantillas' => $firmantesPlantillas,
            'lotes_emision' => $lotes,
            'hojas_libro_maestro' => $hojasLibro,
            'emisiones_recientes' => $emisiones,
            'actas_rectificacion' => $actasRectificacion,
            'catalogos' => $catalogos,
            'qr_portal_config' => $qrPortalConfig ? (array) $qrPortalConfig : null,
            'permisos_plantillas' => [
                'view' => $this->puedeVerPlantillas($user),
                'create_edit' => $this->puedeDisenar($user),
                'publish' => $this->puedePublicarPlantilla($user),
                'delete' => $this->puedeDesactivarPlantilla($user),
            ],
            'perfil_institucional' => $this->perfilProvider->obtenerPerfilInstitucional(),
            'director_vigente' => $this->perfilProvider->obtenerDirectorVigente(),
            'activos_graficos' => $this->perfilProvider->listarActivosGraficos(),
            'puede_consultar_drm' => $this->puedeConsultarDrm($user),
            'puede_rectificar' => $this->puedeRectificar($user),
            'endpoints' => [
                'listar' => route('reconocimientos.v34.plantillas.listar'),
                'guardar' => route('reconocimientos.v34.plantillas.guardar'),
                'asignar' => route('reconocimientos.v34.convocatorias.asignar'),
                'emitir_lote' => route('reconocimientos.v34.lotes.emitir'),
                'libro_hojas' => route('reconocimientos.v34.libro_maestro.hojas'),
                'autoridades' => route('reconocimientos.v34.autoridades.listar'),
                'resumen_operativo' => route('reconocimientos.v34.resumen.operativo'),
                'verificador_config' => route('reconocimientos.v34.verificador.config'),
                'verificar_api' => url('/api/public/verificar-documento'),
                'estudio_fullscreen' => url('/dashboard/reconocimientos/estudio'),
                'base_api' => url('/api/reconocimientos/v34'),
                'portal_qr' => route('verificar.documento'),
                'volver_dashboard' => url('/dashboard/admin?modulo=plantillas-documentos'),
            ],
        ];
    }

    /**
     * `GET /api/reconocimientos/v34/resumen-operativo`
     * Hidrata versiones, asignaciones, lotes, hojas del Libro Maestro, emisiones y actas en tiempo real.
     */
    public function resumenOperativo(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeVerPlantillas($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $this->construirBootstrapIntegrado(
                $user,
                $request->filled('plantilla_id') ? (string) $request->query('plantilla_id') : null
            ),
        ]);
    }

    /**
     * Renderiza el Estudio Visual de Plantillas Documentales v3.4 en pantalla completa.
     * Cumplimiento estricto SP-Only / View-Only y cero exposición de secretos DRM.
     */
    public function mostrarEstudio(Request $request, ?string $idPlantilla = null): View
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAbrirEstudio($user)) {
            abort(403, 'No autorizado para abrir el Estudio Visual de Reconocimientos v3.4.');
        }

        $bootstrap = $this->construirBootstrapIntegrado($user, $idPlantilla);

        return view('reconocimientos.estudio_visual_v34', [
            'user' => $user,
            'bootstrap' => $bootstrap,
            'plantillaActiva' => $bootstrap['plantilla_activa'],
            'catalogos' => $bootstrap['catalogos'],
            'volverDashboardUrl' => $bootstrap['endpoints']['volver_dashboard'],
            'portalQrUrl' => $bootstrap['endpoints']['portal_qr'],
        ]);
    }

    public function listar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeVerPlantillas($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar el catálogo de plantillas.'], 403);
        }

        $q = DB::table('vw_doc_plantillas')->orderByDesc('updated_at');

        if ($request->filled('codigo_convocatoria')) {
            $q->where('codigo_convocatoria', trim((string) $request->query('codigo_convocatoria')));
        }
        if ($request->filled('codigo_tipo_documento')) {
            $q->where('codigo_tipo_documento', trim((string) $request->query('codigo_tipo_documento')));
        }

        $plantillas = $q->get()->map(fn (object $r): array => $this->sanitizarPlantillaParaRespuesta($r))->all();

        return response()->json([
            'success' => true,
            'plantillas' => $plantillas,
            'catalogos' => [
                'tipos_documento' => DB::table('vw_cat_tipos_documento_expedido')->where('activo', 1)->orderBy('nombre')->get(),
                'tamanios_papel' => DB::table('vw_cat_tamanios_papel')->where('activo', 1)->get(),
                'mascaras_folio' => DB::table('vw_cat_mascaras_folio')->where('activo', 1)->get(),
                'origenes' => DB::table('vw_cat_origenes_plantilla')->where('activo', 1)->get(),
                'estados_plantilla' => DB::table('vw_cat_estados_plantilla_doc')->where('activo', 1)->get(),
                'campos_dinamicos' => $this->hydrator->listarCatalogoCampos(),
                'convocatorias' => DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->get(),
                'ejes' => DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->get(),
            ],
            'perfil_institucional' => $this->perfilProvider->obtenerPerfilInstitucional(),
            'director_vigente' => $this->perfilProvider->obtenerDirectorVigente(),
            'activos_graficos' => $this->perfilProvider->listarActivosGraficos(),
        ]);
    }

    public function obtener(string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeVerPlantillas($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')
            ->where('id', $id)
            ->orWhere('id_plantilla', $id)
            ->first();

        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $versiones = DB::table('vw_doc_plantillas_versiones')
            ->where('plantilla_id', (string) $plantilla->id)
            ->orderByDesc('numero_version')
            ->get();

        return response()->json([
            'success' => true,
            'plantilla' => $this->sanitizarPlantillaParaRespuesta($plantilla),
            'versiones' => $versiones,
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'id' => ['nullable', 'string', 'size:26'],
            'titulo' => ['required', 'string', 'max:180'],
            'codigo_tipo_documento' => ['required', 'string', 'max:30'],
            'prefijo_folio' => ['nullable', 'string', 'max:8'],
            'codigo_convocatoria' => ['nullable', 'string', 'max:20'],
            'anio_evento' => ['nullable', 'integer', 'min:2020', 'max:2100'],
            'nombre_evento' => ['nullable', 'string', 'max:120'],
            'papel_codigo' => ['nullable', 'string', 'max:24'],
            'orientacion' => ['nullable', 'in:H,V'],
            'mascara_folio_codigo' => ['nullable', 'string', 'max:24'],
            'color_fondo' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'schema_json' => ['required'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $id = $request->filled('id') ? (string) $request->input('id') : (string) Str::ulid();
        $existente = DB::table('vw_doc_plantillas')->where('id', $id)->first();

        if ($existente && (int) $existente->congelada === 1) {
            return response()->json([
                'success' => false,
                'message' => 'La plantilla está congelada (solo lectura). Debe clonarla para editar una nueva versión.',
            ], 423);
        }

        $tipoDoc = DB::table('vw_cat_tipos_documento_expedido')
            ->where('codigo_tipo_documento', (string) $request->input('codigo_tipo_documento'))
            ->first();

        $prefijo = strtoupper(trim((string) ($request->input('prefijo_folio') ?: ($tipoDoc->prefijo_folio ?? 'DOC'))));
        $anio = (int) ($request->input('anio_evento') ?: date('Y'));

        if ($existente) {
            $idPlantilla = (string) $existente->id_plantilla;
            $codigoInterno = (string) $existente->codigo_interno;
            $drmSalt = (string) $existente->drm_salt;
            $drmHash = (string) $existente->drm_owner_password_hash;
            $drmEnc = (string) $existente->drm_owner_password_enc;
        } else {
            $sufijo = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
            $idPlantilla = "PLT-ITNN-{$anio}-{$prefijo}-{$sufijo}";
            $codigoInterno = "INT-{$anio}-{$prefijo}-{$sufijo}";
            $credenciales = $this->drmService->generarCredenciales($idPlantilla);
            $drmSalt = $credenciales['salt'];
            $drmHash = $credenciales['hash'];
            $drmEnc = $credenciales['encrypted'];
        }

        $schemaJson = is_string($request->input('schema_json'))
            ? (string) $request->input('schema_json')
            : (string) json_encode($request->input('schema_json'), JSON_UNESCAPED_UNICODE);

        $globalStyle = $request->input('global_style_json');
        $globalStyleJson = is_string($globalStyle)
            ? $globalStyle
            : ($globalStyle !== null ? (string) json_encode($globalStyle, JSON_UNESCAPED_UNICODE) : null);

        $estadoSolicitado = trim((string) $request->input('estado_codigo', ''));
        if ($estadoSolicitado === '') {
            $estadoExistente = $request->filled('id')
                ? (string) (DB::table('vw_doc_plantillas')->where('id', $id)->value('estado_codigo') ?? '')
                : '';
            $estadoSolicitado = $estadoExistente !== '' ? $estadoExistente : 'BORRADOR';
        }

        $res = DB::selectOne(
            'CALL sp_doc_guardar_plantilla(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id,
                $idPlantilla,
                $codigoInterno,
                trim((string) $request->input('titulo')),
                (string) $request->input('codigo_tipo_documento'),
                $prefijo,
                (string) ($request->input('origen_categoria_codigo') ?: 'ACTIVO'),
                $estadoSolicitado,
                $request->input('codigo_convocatoria') ? (string) $request->input('codigo_convocatoria') : null,
                $anio,
                (string) ($request->input('nombre_evento') ?: "Reto Iguana {$anio}"),
                (string) ($request->input('papel_codigo') ?: 'CARTA'),
                (string) ($request->input('orientacion') ?: 'H'),
                (string) ($request->input('mascara_folio_codigo') ?: 'STANDARD_HEX'),
                (string) ($request->input('color_fondo') ?: '#FFFFFF'),
                $request->boolean('borde_decorativo', true) ? 1 : 0,
                (float) ($request->input('opacidad_marca_agua') ?? 0.07),
                $globalStyleJson,
                $drmSalt,
                $drmHash,
                $drmEnc,
                $request->boolean('drm_vectorizar_fuentes', false) ? 1 : 0,
                1,
                1,
                0,
                0,
                $request->input('notas') ? (string) $request->input('notas') : null,
                $schemaJson,
                $user?->curp ? (string) $user->curp : null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla guardada correctamente.',
            'data' => $res,
        ]);
    }

    public function clonar(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $origen = DB::table('vw_doc_plantillas')->where('id', $id)->first();
        if (! $origen) {
            return response()->json(['success' => false, 'message' => 'Plantilla origen no encontrada.'], 404);
        }

        $nuevoId = (string) Str::ulid();
        $anio = (int) ($request->input('anio_evento') ?: date('Y'));
        $prefijo = (string) ($origen->prefijo_folio ?: 'DOC');
        $sufijo = strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
        $nuevoIdPlantilla = "PLT-ITNN-{$anio}-{$prefijo}-{$sufijo}";
        $nuevoCodigoInterno = "INT-{$anio}-{$prefijo}-{$sufijo}";
        $credenciales = $this->drmService->generarCredenciales($nuevoIdPlantilla);

        $res = DB::selectOne(
            'CALL sp_doc_clonar_plantilla(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id,
                $nuevoId,
                $nuevoIdPlantilla,
                $nuevoCodigoInterno,
                $request->input('titulo') ? trim((string) $request->input('titulo')) : null,
                $request->input('codigo_convocatoria') ? (string) $request->input('codigo_convocatoria') : null,
                $anio,
                $credenciales['salt'],
                $credenciales['hash'],
                $credenciales['encrypted'],
                $user?->curp ? (string) $user->curp : null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla clonada con nueva credencial DRM.',
            'data' => $res,
        ], 201);
    }

    public function publicarVersion(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedePublicarPlantilla($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para publicar versiones oficiales (requiere document_templates.publish).'], 403);
        }

        $versionId = (string) Str::ulid();
        $logosSnapshot = json_encode($this->perfilProvider->listarActivosGraficos(), JSON_UNESCAPED_UNICODE);
        $congelar = $request->boolean('congelar', false) ? 1 : 0;

        $res = DB::selectOne(
            'CALL sp_doc_publicar_version_plantilla(?, ?, ?, ?, ?)',
            [
                $versionId,
                $id,
                $logosSnapshot,
                $congelar,
                $user?->curp ? (string) $user->curp : null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Versión inmutable publicada correctamente.',
            'version' => $res,
        ], 201);
    }

    public function asignarConvocatoria(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedePublicarPlantilla($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para asignar plantillas a convocatoria (requiere document_templates.publish).'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_convocatoria' => ['required', 'string', 'max:20'],
            'codigo_tipo_documento' => ['required', 'string', 'max:30'],
            'codigo_eje' => ['nullable', 'string', 'max:20'],
            'plantilla_id' => ['required', 'string', 'size:26'],
            'plantilla_version_id' => ['required', 'string', 'size:26'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $asignacionId = (string) Str::ulid();
        $res = DB::selectOne(
            'CALL sp_doc_asignar_convocatoria_plantilla(?, ?, ?, ?, ?, ?, ?)',
            [
                $asignacionId,
                (string) $request->input('codigo_convocatoria'),
                (string) $request->input('codigo_tipo_documento'),
                $request->input('codigo_eje') ? (string) $request->input('codigo_eje') : null,
                (string) $request->input('plantilla_id'),
                (string) $request->input('plantilla_version_id'),
                $user?->curp ? (string) $user->curp : null,
            ]
        );

        return response()->json([
            'success' => true,
            'message' => 'Plantilla asignada oficialmente a la convocatoria.',
            'asignacion' => $res,
        ], 201);
    }

    public function vistaPreviaSandbox(string $id): Response|JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeVerPlantillas($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $datosSandbox = $this->hydrator->obtenerDatosSandbox();
        $html = $this->renderService->renderizarHtmlDocumento((array) $plantilla, $datosSandbox, true);

        return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
    }

    public function descargarPdfProtegido(string $id): Response|JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $ownerPassword = $this->drmService->descifrarClave((string) $plantilla->drm_owner_password_enc);
        $datosSandbox = $this->hydrator->obtenerDatosSandbox();
        $pdf = $this->renderService->renderizarPdfProtegido((array) $plantilla, $datosSandbox, $ownerPassword, true);

        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $plantilla->id_plantilla) . '_sandbox_drm.pdf';

        return response($pdf['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'X-DRM-Engine' => $pdf['engine'],
            'X-Document-SHA256' => $pdf['sha256'],
        ]);
    }

    public function descargarHtmlProtegido(string $id): Response|JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $datosSandbox = $this->hydrator->obtenerDatosSandbox();
        $html = $this->renderService->renderizarHtmlProtegidoOffline(
            (array) $plantilla,
            $datosSandbox,
            (string) $plantilla->drm_owner_password_hash,
            true
        );

        $filename = preg_replace('/[^A-Za-z0-9_-]/', '_', (string) $plantilla->id_plantilla) . '_offline_drm.html';

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    public function emitirLote(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para emitir lotes.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'convocatoria_plantilla_id' => ['required', 'string', 'size:26'],
            'clave_plantel' => ['nullable', 'string', 'max:30'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
        $aprobadoPor = ($user?->esSuperAdmin() || in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true))
            ? (string) ($user?->curp ?? '')
            : null;

        try {
            $resultado = $this->deliveryService->emitirLote(
                (string) $request->input('convocatoria_plantilla_id'),
                $user?->curp ? (string) $user->curp : null,
                $aprobadoPor,
                $request->input('clave_plantel') ? (string) $request->input('clave_plantel') : null,
            );

            return response()->json(['success' => true, 'lote' => $resultado]);
        } catch (\RuntimeException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    public function descargarEmisionFirmada(Request $request, string $emisionId): StreamedResponse|JsonResponse
    {
        if (! $request->hasValidSignature()) {
            return response()->json(['success' => false, 'message' => 'El enlace temporal de descarga expiró o es inválido.'], 403);
        }

        $user = $this->resolverUsuario();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Debe iniciar sesión para descargar su documento oficial.'], 401);
        }

        $emision = DB::table('vw_doc_emisiones_reconocimientos')->where('id', $emisionId)->first();
        if (! $emision) {
            return response()->json(['success' => false, 'message' => 'Documento no encontrado.'], 404);
        }

        if (! $this->deliveryService->puedeAccederEmision($user, $emision)) {
            return response()->json(['success' => false, 'message' => 'No cuenta con autorización para descargar este documento.'], 403);
        }

        $ruta = (string) $emision->pdf_storage_path;
        if (! Storage::disk('local')->exists($ruta)) {
            return response()->json(['success' => false, 'message' => 'Archivo oficial no localizado en bóveda privada.'], 404);
        }

        $this->bridge->registrarAcceso(
            (string) $emision->id,
            (string) $emision->plantilla_id,
            'DESCARGA_PDF',
            (string) ($user->curp ?? ''),
            (string) ($user->codigo_rol ?? ''),
            $request->ip(),
            $request->userAgent(),
            'Descarga oficial vía URL firmada TTL 5 min.'
        );

        return Storage::disk('local')->download($ruta, $emision->folio_principal . '.pdf', [
            'Content-Type' => 'application/pdf',
        ]);
    }

    /**
     * Consulta auditada de clave DRM: EXCLUSIVA para SUPER_ADMIN y DIR_ITNN.
     */
    public function consultarClaveDrm(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeConsultarDrm($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: la consulta de claves DRM está restringida a SUPER_ADMIN y DIR_ITNN.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $clave = $this->drmService->descifrarClave((string) $plantilla->drm_owner_password_enc);

        $this->bridge->registrarAcceso(
            null,
            (string) $plantilla->id,
            'CONSULTA_CLAVE_DRM',
            (string) ($user?->curp ?? ''),
            (string) ($user?->codigo_rol ?? ''),
            $request->ip(),
            $request->userAgent(),
            'Consulta auditada de clave de propietario DRM para ' . $plantilla->id_plantilla
        );

        return response()->json([
            'success' => true,
            'id_plantilla' => (string) $plantilla->id_plantilla,
            'drm_owner_password' => $clave,
            'auditado' => true,
        ]);
    }

    public function listarLibroMaestro(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        return response()->json([
            'success' => true,
            'hojas' => $this->ledgerService->listarHojas(
                $request->filled('codigo_libro') ? (string) $request->query('codigo_libro') : null
            ),
        ]);
    }

    private function puedeRectificar(?User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        return $user->esSuperAdmin()
            || in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'], true)
            || $rbac->tienePermiso($user, 'reconocimientos.rectificar');
    }

    /**
     * Brecha A-02: Registra un Acta de Rectificación Oficial sobre una emisión existente.
     * `POST /api/reconocimientos/v34/emisiones/{emisionId}/rectificar`
     */
    public function rectificarEmision(Request $request, string $emisionId): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeRectificar($user)) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: la rectificación oficial está restringida a SUPER_ADMIN, DIR_ITNN y SUB_ACAD.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'motivo' => ['required', 'string', 'min:8', 'max:300'],
            'emision_nueva_id' => ['nullable', 'string', 'size:26'],
            'detalle_cambios' => ['nullable', 'array'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $emision = DB::table('vw_doc_emisiones_reconocimientos')->where('id', $emisionId)->first();
        if (! $emision) {
            return response()->json(['success' => false, 'message' => 'Emisión no encontrada en el Libro Maestro.'], 404);
        }

        $acta = $this->ledgerService->registrarRectificacion(
            $emisionId,
            $request->filled('emision_nueva_id') ? (string) $request->input('emision_nueva_id') : null,
            (string) $request->input('motivo'),
            is_array($request->input('detalle_cambios')) ? $request->input('detalle_cambios') : [],
            $user?->curp ? (string) $user->curp : null
        );

        $this->bridge->registrarAcceso(
            $emisionId,
            (string) ($emision->plantilla_id ?? ''),
            'RECTIFICACION_ACTA',
            (string) ($user?->curp ?? ''),
            (string) ($user?->codigo_rol ?? ''),
            $request->ip(),
            $request->userAgent(),
            'Rectificación oficial registrada: ' . mb_substr((string) $request->input('motivo'), 0, 200)
        );

        return response()->json([
            'success' => true,
            'acta' => $acta,
        ]);
    }

    /**
     * Brecha A-03: Lista autoridades firmantes activas desde `vw_cat_autoridades_firmantes`.
     * `GET /api/reconocimientos/v34/autoridades-firmantes`
     */
    public function listarAutoridadesFirmantes(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar autoridades firmantes.'], 403);
        }

        $autoridades = DB::table('vw_cat_autoridades_firmantes')
            ->where('activo', 1)
            ->orderBy('orden_jerarquico')
            ->orderBy('nombre_completo')
            ->get()
            ->all();

        $firmantesPlantilla = [];
        if ($request->filled('plantilla_id')) {
            $firmantesPlantilla = DB::table('vw_doc_plantilla_firmantes')
                ->where('plantilla_id', trim((string) $request->query('plantilla_id')))
                ->orderBy('slot_numero')
                ->get()
                ->all();
        }

        return response()->json([
            'success' => true,
            'autoridades' => $autoridades,
            'firmantes_plantilla' => $firmantesPlantilla,
        ]);
    }

    /**
     * Brecha A-03: Asigna o actualiza firmantes (slots 1-4) en una plantilla vía `sp_doc_guardar_plantilla_firmante`.
     * `PUT /api/reconocimientos/v34/plantillas/{id}/firmantes`
     */
    public function guardarPlantillaFirmantes(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para asignar firmantes a la plantilla.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $validator = Validator::make($request->all(), [
            'firmantes' => ['required', 'array', 'min:1', 'max:4'],
            'firmantes.*.slot_numero' => ['required', 'integer', 'between:1,4'],
            'firmantes.*.autoridad_id' => ['required', 'string', 'size:26'],
            'firmantes.*.nombre_override' => ['nullable', 'string', 'max:180'],
            'firmantes.*.cargo_override' => ['nullable', 'string', 'max:200'],
            'firmantes.*.mostrar_linea' => ['nullable', 'boolean'],
            'firmantes.*.mostrar_firma' => ['nullable', 'boolean'],
            'firmantes.*.mostrar_cargo' => ['nullable', 'boolean'],
            'firmantes.*.escala_firma' => ['nullable', 'integer', 'between:40,200'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $guardados = [];
        foreach ($request->input('firmantes') as $slot) {
            $row = DB::selectOne(
                'CALL sp_doc_guardar_plantilla_firmante(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    (string) Str::ulid(),
                    (string) $plantilla->id,
                    (string) $slot['autoridad_id'],
                    (int) $slot['slot_numero'],
                    isset($slot['nombre_override']) && trim((string) $slot['nombre_override']) !== '' ? trim((string) $slot['nombre_override']) : null,
                    isset($slot['cargo_override']) && trim((string) $slot['cargo_override']) !== '' ? trim((string) $slot['cargo_override']) : null,
                    isset($slot['mostrar_linea']) ? (int) (bool) $slot['mostrar_linea'] : 1,
                    isset($slot['mostrar_firma']) ? (int) (bool) $slot['mostrar_firma'] : 1,
                    isset($slot['mostrar_cargo']) ? (int) (bool) $slot['mostrar_cargo'] : 1,
                    (int) ($slot['escala_firma'] ?? 100),
                ]
            );
            if ($row) {
                $guardados[] = (array) $row;
            }
        }

        return response()->json([
            'success' => true,
            'plantilla_id' => (string) $plantilla->id,
            'firmantes' => $guardados,
        ]);
    }

    /**
     * PLA-159: Catálogo de orígenes de datos reales, columnas configurables y tipos de gráfico.
     * `GET /api/reconocimientos/v34/origenes-datos`
     */
    public function origenesDatos(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAbrirEstudio($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar orígenes de datos.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => app(PlantillaDatosOrigenService::class)->obtenerCatalogoCompleto(),
        ]);
    }

    /**
     * PLA-159: Activa atómicamente una plantilla como vigente para su tipo de documento/correo
     * desactivando las demás del mismo subtipo vía `sp_doc_activar_plantilla_por_tipo`.
     * `POST /api/reconocimientos/v34/plantillas/{id}/activar`
     */
    public function activarPlantilla(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedePublicarPlantilla($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para activar plantillas oficiales (requiere document_templates.publish).'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $codigoConv = trim((string) ($request->input('codigo_convocatoria')
            ?? $plantilla->codigo_convocatoria
            ?? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->value('codigo_convocatoria')
            ?? ''));

        $res = DB::selectOne('CALL sp_doc_activar_plantilla_por_tipo(?, ?, ?)', [
            (string) $plantilla->id,
            $codigoConv !== '' ? $codigoConv : null,
            (string) ($user?->curp ?? ''),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Plantilla activada como diseño vigente para este tipo de documento.',
            'data' => $res ? (array) $res : ['id' => (string) $plantilla->id, 'estado_codigo' => 'ACTIVA'],
        ]);
    }

    /**
     * PLA-160: Desactiva lógicamente una plantilla sin borrado físico vía `sp_doc_desactivar_plantilla`.
     * `POST /api/reconocimientos/v34/plantillas/{id}/desactivar`
     */
    public function desactivarPlantilla(Request $request, string $id): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDesactivarPlantilla($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para desactivar plantillas oficiales (requiere document_templates.delete).'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')->where('id', $id)->orWhere('id_plantilla', $id)->first();
        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $res = DB::selectOne('CALL sp_doc_desactivar_plantilla(?, ?)', [
            (string) $plantilla->id,
            (string) ($user?->curp ?? ''),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Plantilla desactivada correctamente (se conserva en el historial sin borrado físico).',
            'data' => $res ? (array) $res : ['id' => (string) $plantilla->id, 'estado_codigo' => 'ARCHIVADA'],
        ]);
    }

    /**
     * PLA-159: Carga validada de imágenes (PNG/JPG/WebP/GIF/SVG saneado) para el Estudio de Plantillas.
     * `POST /api/reconocimientos/v34/media/upload`
     */
    public function subirImagenMedia(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para subir recursos gráficos.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'archivo' => ['required', 'file', 'max:4096'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $file = $request->file('archivo');
        if (! $file) {
            return response()->json(['success' => false, 'message' => 'Archivo no recibido.'], 422);
        }

        $mime = strtolower((string) ($file->getMimeType() ?? ''));
        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
        ];

        if (! isset($allowed[$mime])) {
            return response()->json(['success' => false, 'message' => 'Formato no permitido. Usa PNG, JPG, WebP, GIF o SVG.'], 422);
        }

        $ext = $allowed[$mime];
        $nombre = 'plt_' . strtolower((string) Str::ulid()) . '.' . $ext;
        $rutaRelativa = 'plantillas_media/' . $nombre;

        if ($ext === 'svg') {
            $rawSvg = (string) file_get_contents((string) $file->getRealPath());
            $saneado = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $rawSvg) ?? '';
            $saneado = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $saneado) ?? '';
            $saneado = preg_replace('/javascript\s*:/i', '', $saneado) ?? '';
            Storage::disk('public')->put($rutaRelativa, $saneado);
        } else {
            Storage::disk('public')->putFileAs('plantillas_media', $file, $nombre);
        }

        return response()->json([
            'success' => true,
            'url' => '/storage/' . $rutaRelativa,
            'mime' => $mime,
            'nombre' => $nombre,
        ]);
    }

    /**
     * PLA-161: Historial de versiones de logotipos institucionales (SP-Only: vw_*).
     * `GET /api/reconocimientos/v34/logos/historial`
     */
    public function historialLogos(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAbrirEstudio($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar historial de logotipos.'], 403);
        }

        $rows = DB::table('vw_institucional_logos_versiones')
            ->get()
            ->map(static fn (object $r): array => (array) $r)
            ->all();

        return response()->json([
            'success' => true,
            'data' => $rows,
        ]);
    }

    /**
     * PLA-161: Actualiza un logotipo institucional creando una nueva versión inmutable en BD
     * (`sp_doc_registrar_nueva_version_logo`), conservando intactas las imágenes anteriores
     * para los documentos ya emitidos.
     * `POST /api/reconocimientos/v34/logos/actualizar`
     */
    public function actualizarLogoVersionado(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para actualizar logotipos oficiales.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_tipo_recurso' => ['required', 'string', 'in:LOGO_PRINCIPAL,LOGO_SECUNDARIO,ISOTIPO,LOGO_TECNM,LOGO_SEP,LOGO_RETO_IGUANA'],
            'archivo' => ['required', 'file', 'max:4096'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $file = $request->file('archivo');
        if (! $file) {
            return response()->json(['success' => false, 'message' => 'Archivo no recibido.'], 422);
        }

        $mime = strtolower((string) ($file->getMimeType() ?? ''));
        $allowed = [
            'image/png' => 'png',
            'image/jpeg' => 'jpg',
            'image/webp' => 'webp',
            'image/gif' => 'gif',
            'image/svg+xml' => 'svg',
        ];

        if (! isset($allowed[$mime])) {
            return response()->json(['success' => false, 'message' => 'Formato no permitido. Usa PNG, JPG, WebP, GIF o SVG.'], 422);
        }

        $tipo = strtoupper(trim((string) $request->input('codigo_tipo_recurso')));
        $ext = $allowed[$mime];
        $nombre = strtolower($tipo) . '_' . strtolower((string) Str::ulid()) . '.' . $ext;
        $rutaRelativa = 'plantillas_media/logos/' . $nombre;

        if ($ext === 'svg') {
            $rawSvg = (string) file_get_contents((string) $file->getRealPath());
            $saneado = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $rawSvg) ?? '';
            $saneado = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $saneado) ?? '';
            $saneado = preg_replace('/javascript\s*:/i', '', $saneado) ?? '';
            Storage::disk('public')->put($rutaRelativa, $saneado);
            $binarioEspejo = $saneado;
            $sha256 = hash('sha256', $saneado);
        } else {
            Storage::disk('public')->putFileAs('plantillas_media/logos', $file, $nombre);
            $binarioEspejo = (string) file_get_contents((string) $file->getRealPath());
            $sha256 = hash_file('sha256', (string) $file->getRealPath()) ?: hash('sha256', $nombre);
        }

        // Espejo físico en public/storage/plantillas_media/logos cuando public/storage no es symlink (Windows/XAMPP)
        $dirPublicLogos = public_path('storage/plantillas_media/logos');
        if (! is_link(public_path('storage')) && (is_dir($dirPublicLogos) || @mkdir($dirPublicLogos, 0755, true)) && is_writable($dirPublicLogos)) {
            @file_put_contents($dirPublicLogos . DIRECTORY_SEPARATOR . $nombre, $binarioEspejo);
        }

        $urlPublica = '/storage/' . $rutaRelativa;
        $clavePlantel = (string) (DB::table('vw_perfil_institucional_completo')->value('clave_plantel') ?? '18DIT0005W');

        $registrado = DB::selectOne('CALL sp_doc_registrar_nueva_version_logo(?, ?, ?, ?, ?)', [
            $clavePlantel,
            $tipo,
            $urlPublica,
            $sha256,
            (string) ($user?->curp ?? ''),
        ]);

        // SPEC-017: Espejo bidireccional hacia `medios_institucionales` para tipos que el SP no duplica en
        // `institucional_recursos_graficos` (LOGO_TECNM, LOGO_SEP, LOGO_RETO_IGUANA -> LOGO_CONVOCATORIA),
        // manteniendo ambos catálogos institucionales sincronizados para el portal y perfil ITNN.
        $mapaMedioInst = [
            'LOGO_TECNM'       => 'LOGO_TECNM',
            'LOGO_SEP'         => 'LOGO_SEP',
            'LOGO_RETO_IGUANA' => 'LOGO_CONVOCATORIA',
        ];
        if (isset($mapaMedioInst[$tipo])) {
            try {
                DB::select('CALL sp_actualizar_o_reemplazar_medio_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    (string) Str::uuid(),
                    $clavePlantel,
                    $mapaMedioInst[$tipo],
                    $nombre,
                    ltrim($urlPublica, '/'),
                    $mime,
                    strlen($binarioEspejo),
                    'Logotipo institucional actualizado desde Estudio de Plantillas (' . $tipo . ')',
                    1,
                    (string) ($user?->curp ?? ''),
                ]);
            } catch (\Throwable) {
                // No interrumpir el registro versionado documental si el catálogo de perfil no acepta el código
            }
        }

        try {
            app(\App\Services\CacheInstitucionalService::class)->invalidarTodo();
        } catch (\Throwable) {
            // Sin caché activa
        }

        $historial = DB::table('vw_institucional_logos_versiones')
            ->get()
            ->map(static fn (object $r): array => (array) $r)
            ->all();

        return response()->json([
            'success' => true,
            'message' => 'Logotipo actualizado con nueva versión. Las versiones anteriores permanecen preservadas para documentos ya emitidos.',
            'url' => $urlPublica,
            'version' => (int) ($registrado->version ?? 1),
            'codigo_tipo_recurso' => $tipo,
            'historial' => $historial,
        ]);
    }

    /**
     * PLA-162: Devuelve perfiles reales de estudiantes desde la BD con sus DataGrids,
     * Gráficos y Código QR SVG escaneable para la vista previa con datos reales.
     * `GET /api/reconocimientos/v34/datos-reales-muestra`
     */
    public function datosRealesMuestra(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeAbrirEstudio($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => app(PlantillaDatosOrigenService::class)->obtenerMuestrasEstudiantesReales(6),
        ]);
    }

    /**
     * PLA-162: Genera el Kárdex Integral Oficial (formato Oficio PDF protegido) de un estudiante
     * utilizando directamente la plantilla `KARDEX_INTEGRAL` ACTIVA en `doc_plantillas`.
     * Control estricto de privacidad: un alumno solo puede descargar su propia CURP.
     * `GET /api/reconocimientos/v34/kardex-estudiante/{curp?}`
     */
    public function descargarKardexEstudiante(Request $request, ?string $curp = null): Response|JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }

        $rbacSrv = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = strtoupper($rbacSrv->obtenerRolEfectivo($user));
        $curpActor = strtoupper(trim((string) ($user->curp ?? '')));
        $curpObjetivo = strtoupper(trim((string) ($curp ?? $curpActor)));

        if ($rol === 'ALUM') {
            if ($curpObjetivo !== $curpActor) {
                return response()->json(['success' => false, 'message' => 'No autorizado para consultar el kárdex de otro estudiante.'], 403);
            }
        } elseif (in_array($rol, ['SUPER_ADMIN', 'ADM', 'ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'JEFE_CB', 'COORD_ITNN'], true)) {
            // Ámbito institucional completo autorizado
        } elseif (in_array($rol, ['DIR_EMS', 'COORD_EMS', 'DOC_ORIENT', 'DOC_EMS'], true)) {
            // Aislamiento ABAC estricto por plantel (SCHOOL)
            $plantelActor = strtoupper(trim((string) ($user->clave_plantel_asignada ?? '')));
            $plantelAlumno = strtoupper(trim((string) (DB::table('vw_alumnos_perfil')->where('curp', $curpObjetivo)->value('clave_plantel_actual') ?? '')));
            if ($plantelActor === '' || $plantelAlumno === '' || $plantelActor !== $plantelAlumno) {
                return response()->json(['success' => false, 'message' => 'No autorizado para consultar el kárdex de un estudiante fuera de su plantel.'], 403);
            }
        } else {
            return response()->json(['success' => false, 'message' => 'No cuenta con privilegios para descargar el kárdex estudiantil.'], 403);
        }

        $plantilla = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'KARDEX_INTEGRAL')
            ->where('estado_codigo', 'ACTIVA')
            ->orderByDesc('updated_at')
            ->first();

        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'No hay plantilla activa de Kárdex Integral.'], 404);
        }

        $alumno = DB::table('vw_alumnos_inscritos_resultados')
            ->where('curp_alumno', $curpObjetivo)
            ->first();

        $nombre = trim((string) ($alumno->nombre_completo ?? $user->name ?? 'Estudiante Participante'));
        $plantel = trim((string) ($alumno->nombre_plantel ?? 'Plantel EMS Participante'));
        $folioBase = trim((string) ($alumno->folio_participante_evento ?? $alumno->folio_inscripcion ?? ('ITNN-' . date('Y') . '-KDX-' . substr($curpObjetivo, -6))));
        $codigoQr = strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $folioBase) ?: 'KDX2027', -8));
        $urlQr = url('/verificar-documento/' . urlencode($codigoQr));

        $datos = $this->hydrator->obtenerDatosSandbox();
        $datos['destinatario']['nombre_completo'] = $nombre;
        $datos['destinatario']['curp'] = $curpObjetivo;
        $datos['participante']['nombre'] = $nombre;
        $datos['participante']['curp'] = $curpObjetivo;
        $datos['plantel']['nombre_oficial'] = $plantel;
        $datos['registro']['folio_principal'] = $folioBase;
        $datos['registro']['codigo_corto_qr'] = $codigoQr;
        $datos['registro']['url_verificacion_qr'] = $urlQr;
        $datos['documento']['numero_oficio'] = 'ITNN/SUB-ACAD/RI-' . date('Y') . '/' . $codigoQr;
        $datos['documento']['asunto'] = 'Kárdex Integral de Resultados y Perfil Vocacional — Reto Iguana ' . date('Y');
        $datos['documento']['acuse_destinatario'] = 'A QUIEN CORRESPONDA:';
        $datos['documento']['lugar_y_fecha'] = 'Ruiz, Nayarit, a ' . date('d/m/Y');

        if ($request->boolean('html')) {
            $html = $this->renderService->renderizarHtmlDocumento((array) $plantilla, $datos, false);
            return response($html, 200, ['Content-Type' => 'text/html; charset=UTF-8']);
        }

        $ownerPass = $this->drmService->descifrarClave((string) ($plantilla->drm_owner_password_enc ?? ''));
        $pdf = $this->renderService->renderizarPdfProtegido((array) $plantilla, $datos, $ownerPass, false);
        $nombreArchivo = 'Kardex_Oficial_' . preg_replace('/[^A-Za-z0-9\-_]/', '', $curpObjetivo) . '.pdf';

        return response($pdf['bytes'], 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => "inline; filename=\"{$nombreArchivo}\"",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * SPEC-002: Obtiene la configuración activa del Portal del Verificador Oficial QR (`vw_doc_qr_portal_config`).
     * `GET /api/reconocimientos/v34/verificador-config`
     */
    public function obtenerConfigVerificador(): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeVerPlantillas($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar la configuración del verificador.'], 403);
        }

        $cfg = DB::table('vw_doc_qr_portal_config')->where('codigo', 'DEFAULT_ITNN')->first();

        return response()->json([
            'success' => true,
            'data' => $cfg ? (array) $cfg : null,
        ]);
    }

    /**
     * SPEC-002: Guarda la configuración visual y textos del Portal del Verificador Oficial QR
     * exclusivamente vía `CALL sp_doc_guardar_qr_portal_config` (CQRS estricto).
     * `POST /api/reconocimientos/v34/verificador-config`
     */
    public function guardarConfigVerificador(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario();
        if (! $this->puedeDisenar($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para editar el Verificador Oficial de Documentos (requiere document_templates.create_edit).'], 403);
        }

        $validator = Validator::make($request->all(), [
            'titulo_portal' => ['required', 'string', 'max:160'],
            'subtitulo_portal' => ['required', 'string', 'max:220'],
            'color_header' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'color_acento' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'mostrar_logos_header' => ['nullable', 'boolean'],
            'mostrar_preview_doc' => ['nullable', 'boolean'],
            'mostrar_libro_hash' => ['nullable', 'boolean'],
            'mostrar_sello_drm' => ['nullable', 'boolean'],
            'texto_vigente' => ['required', 'string', 'max:255'],
            'texto_rectificado' => ['required', 'string', 'max:255'],
            'texto_no_valido' => ['required', 'string', 'max:255'],
            'pie_legal' => ['required', 'string', 'max:300'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $extra = $request->input('config_extra_json');
        $extraJson = is_string($extra) ? $extra : ($extra !== null ? (string) json_encode($extra, JSON_UNESCAPED_UNICODE) : null);

        $actualizado = DB::selectOne('CALL sp_doc_guardar_qr_portal_config(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            'DEFAULT_ITNN',
            trim((string) $request->input('titulo_portal')),
            trim((string) $request->input('subtitulo_portal')),
            strtoupper((string) ($request->input('color_header') ?: '#1B396A')),
            strtoupper((string) ($request->input('color_acento') ?: '#0F766E')),
            $request->has('mostrar_logos_header') ? ($request->boolean('mostrar_logos_header') ? 1 : 0) : 1,
            $request->has('mostrar_preview_doc') ? ($request->boolean('mostrar_preview_doc') ? 1 : 0) : 1,
            $request->has('mostrar_libro_hash') ? ($request->boolean('mostrar_libro_hash') ? 1 : 0) : 1,
            $request->has('mostrar_sello_drm') ? ($request->boolean('mostrar_sello_drm') ? 1 : 0) : 1,
            trim((string) $request->input('texto_vigente')),
            trim((string) $request->input('texto_rectificado')),
            trim((string) $request->input('texto_no_valido')),
            trim((string) $request->input('pie_legal')),
            $extraJson,
            (string) ($user?->curp ?? ''),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Configuración del Verificador Oficial actualizada correctamente.',
            'data' => $actualizado ? (array) $actualizado : null,
        ]);
    }
}
