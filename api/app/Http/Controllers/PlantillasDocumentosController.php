<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\PerfilInstitucionalService;
use App\Services\PlantillaDisenoService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/**
 * PLA-117 / PLA-152: Gestión de Plantillas Oficiales de Documentos por Convocatoria,
 * Historial Inmutable y Editor Visual de Documentos fiel en Impresión y PDF Protegido.
 * Cumplimiento absoluto SP-Only (lecturas en vw_* y mutaciones en sp_*).
 */
class PlantillasDocumentosController extends Controller
{
    public function __construct(
        protected PerfilInstitucionalService $perfilService,
        protected PlantillaDisenoService $disenoService
    ) {}

    protected function resolverUsuario(Request $request): ?\App\Models\User
    {
        return Auth::guard('web')->user() ?? auth('api')->user();
    }

    protected function estaAutorizado(?\App\Models\User $user): bool
    {
        if (! $user) {
            return false;
        }
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        return $user->esSuperAdmin() || in_array($rol, ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD'], true);
    }

    public function listar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para gestionar plantillas oficiales.'], 403);
        }

        $codigoConv = trim((string) $request->query('codigo_convocatoria', ''));
        $tipoDoc = trim((string) $request->query('codigo_tipo_documento', ''));
        $incluirHistoricas = $request->boolean('incluir_historicas', true);

        $query = DB::table('vw_plantillas_reconocimientos_catalogo');
        if ($codigoConv !== '') {
            $query->where('codigo_convocatoria', $codigoConv);
        }
        if ($tipoDoc !== '') {
            $query->where('codigo_tipo_documento', $tipoDoc);
        }
        if (! $incluirHistoricas) {
            $query->where('activo', 1);
        }

        $plantillas = $query->orderByDesc('convocatoria_activa')
            ->orderByDesc('anio_convocatoria')
            ->orderBy('codigo_tipo_documento')
            ->orderByDesc('activo')
            ->orderByDesc('version')
            ->get()
            ->map(function ($pl) {
                $pl->bloques_diseno = $this->disenoService->obtenerBloques((string) $pl->codigo_plantilla);
                $rawJson = ! empty($pl->diseno_documento_json) ? json_decode((string) $pl->diseno_documento_json, true) : null;
                $pl->diseno_documento = is_array($rawJson)
                    ? $this->disenoService->normalizarDisenoDocumento($rawJson, (array) $pl)
                    : null;
                $pl->usar_director_vigente = (int) ($pl->usar_director_vigente ?? 1);
                return $pl;
            });

        $tipos = DB::table('vw_cat_tipos_documento_expedido')
            ->where('activo', 1)
            ->orderBy('nombre')
            ->get();

        $convocatorias = DB::table('vw_convocatorias_catalogo')->get();
        $firmante = $this->disenoService->resolverFirmantePrincipal(null);

        return response()->json([
            'success'               => true,
            'plantillas'            => $plantillas,
            'bloques_default'       => $this->disenoService->bloquesPredeterminados(),
            'tipos'                 => $tipos,
            'convocatorias'         => $convocatorias,
            'director_itnn'         => [
                'nombre' => $firmante['nombre'],
                'cargo'  => $firmante['cargo'],
                'firma'  => $firmante['firma_url'],
            ],
        ]);
    }

    /**
     * PLA-151: Retorna los bloques de composición visual 5FN de una plantilla.
     */
    public function obtenerBloques(Request $request, string $codigo): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado.'], 403);
        }

        return response()->json([
            'success'        => true,
            'codigo'         => strtoupper(trim($codigo)),
            'bloques_diseno' => $this->disenoService->obtenerBloques($codigo),
        ]);
    }

    public function guardar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'Acceso denegado: solo autoridades académicas o administración pueden editar plantillas oficiales.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_plantilla'        => ['required', 'string', 'min:4', 'max:40', 'regex:/^[A-Za-z0-9_-]+$/'],
            'nombre_plantilla'        => ['required', 'string', 'min:5', 'max:150'],
            'codigo_tipo_documento'   => ['required', 'string', 'max:30'],
            'codigo_convocatoria'     => ['required', 'string', 'max:20'],
            'color_texto_principal'   => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_texto_acento'      => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'fuente_familia'          => ['nullable', 'string', 'max:50'],
            'orientacion'             => ['required', 'in:HORIZONTAL,VERTICAL'],
            'texto_introductorio'     => ['required', 'string', 'max:1000'],
            'texto_motivo'            => ['required', 'string', 'max:2000'],
            'texto_legal_acreditacion' => ['nullable', 'string', 'max:1000'],
            'nombre_firmante_1'       => ['nullable', 'string', 'max:150'],
            'cargo_firmante_1'        => ['nullable', 'string', 'max:150'],
            'nombre_firmante_2'       => ['nullable', 'string', 'max:150'],
            'cargo_firmante_2'        => ['nullable', 'string', 'max:150'],
            'incluye_codigo_qr'       => ['nullable', 'boolean'],
            'activo'                  => ['nullable', 'boolean'],
            'archivo_encabezado'      => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'archivo_fondo'           => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:4096'],
            'archivo_pie'             => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:3072'],
            'usar_director_vigente'   => ['nullable', 'boolean'],
        ], [
            'codigo_plantilla.regex' => 'El código de plantilla solo admite letras, números, guion y guion bajo.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $codigo = strtoupper(trim((string) $request->input('codigo_plantilla')));
        $existente = DB::table('vw_plantillas_reconocimientos_catalogo')
            ->where('codigo_plantilla', $codigo)
            ->first();

        $guardarRecurso = static function (Request $req, string $input, ?string $fallback): ?string {
            if (! $req->hasFile($input)) {
                return $fallback;
            }
            $file = $req->file($input);
            if (! $file || ! $file->isValid()) {
                return $fallback;
            }
            $dir = public_path('img/plantillas');
            if (! is_dir($dir)) {
                mkdir($dir, 0755, true);
            }
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $base = $input . '_' . Str::random(12);
            if ($ext === 'webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
                $img = @imagecreatefromwebp((string) $file->getRealPath());
                if ($img) {
                    try {
                        imagealphablending($img, false);
                        imagesavealpha($img, true);
                        $namePng = $base . '.png';
                        imagepng($img, $dir . DIRECTORY_SEPARATOR . $namePng);
                        return 'img/plantillas/' . $namePng;
                    } finally {
                        imagedestroy($img);
                    }
                }
            }
            $name = $base . '.' . $ext;
            $file->move($dir, $name);
            return 'img/plantillas/' . $name;
        };

        $firmante = $this->disenoService->resolverFirmantePrincipal($existente);
        $directorNombreDef = $firmante['nombre'];
        $directorCargoDef = $firmante['cargo'];
        $firmaDirDef = $firmante['ruta_firma'] ?: 'images/firmas/firma_director_itnn.png';

        $rutaEncabezado = $guardarRecurso($request, 'archivo_encabezado', $existente?->ruta_encabezado ?? 'img/encabezado_documentos_oficiales.png');
        $rutaFondo = $guardarRecurso($request, 'archivo_fondo', $existente?->ruta_fondo ?? 'img/fondo_diploma_reto_iguana.png');
        $rutaPie = $guardarRecurso($request, 'archivo_pie', $existente?->ruta_pie_pagina ?? 'img/pie_documentos_tecnm.png');

        try {
            $res = DB::select('CALL sp_guardar_plantilla_documento(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $codigo,
                trim((string) $request->input('nombre_plantilla')),
                strtoupper(trim((string) $request->input('codigo_tipo_documento'))),
                strtoupper(trim((string) $request->input('codigo_convocatoria'))),
                $rutaEncabezado,
                $rutaFondo,
                $rutaPie,
                (string) ($request->input('color_texto_principal') ?: '#0d1b33'),
                (string) ($request->input('color_texto_acento') ?: '#bc955c'),
                (string) ($request->input('fuente_familia') ?: 'Helvetica, Arial, sans-serif'),
                (string) $request->input('orientacion', 'HORIZONTAL'),
                trim((string) $request->input('texto_introductorio')),
                trim((string) $request->input('texto_motivo')),
                trim((string) $request->input('texto_legal_acreditacion', '')),
                trim((string) ($request->input('nombre_firmante_1') ?: $directorNombreDef)),
                trim((string) ($request->input('cargo_firmante_1') ?: $directorCargoDef)),
                $firmaDirDef,
                trim((string) ($request->input('nombre_firmante_2') ?: '')),
                trim((string) ($request->input('cargo_firmante_2') ?: '')),
                $existente?->ruta_sello_o_firma_2 ?? 'img/firma_presidente_comite.png',
                $request->boolean('incluye_codigo_qr', true) ? 1 : 0,
                '/verificar-documento',
                $request->boolean('activo', true) ? 1 : 0,
                $user->curp,
            ]);

            $codigoFinal = (string) ($res[0]->codigo_plantilla ?? $codigo);
            $accion = (string) ($res[0]->accion ?? 'GUARDADA');

            // Persistir composición visual de bloques en tabla normalizada 5FN plantilla_bloques_diseno (SP-Only)
            $bloquesRaw = $request->input('bloques_diseno');
            if (is_string($bloquesRaw) && trim($bloquesRaw) !== '') {
                $bloquesDecoded = json_decode($bloquesRaw, true);
                if (is_array($bloquesDecoded)) {
                    $this->disenoService->guardarBloques($codigoFinal, $bloquesDecoded);
                }
            } elseif (is_array($bloquesRaw) && $bloquesRaw !== []) {
                $this->disenoService->guardarBloques($codigoFinal, $bloquesRaw);
            }

            // Persistir diseño visual completo de documento (diseno_documento_json v1) cuando aplique
            $disenoRaw = $request->input('diseno_documento_json');
            $tieneDisenoEnReq = $request->has('diseno_documento_json') && (
                (is_string($disenoRaw) && trim($disenoRaw) !== '')
                || is_array($disenoRaw)
            );
            $tieneUsarDirEnReq = $request->has('usar_director_vigente');

            if ($tieneDisenoEnReq || $tieneUsarDirEnReq || in_array($accion, ['CREADA', 'VERSIONADA'], true)) {
                $disenoDecoded = is_string($disenoRaw) ? json_decode($disenoRaw, true) : (is_array($disenoRaw) ? $disenoRaw : null);
                if (! is_array($disenoDecoded) && ! empty($existente?->diseno_documento_json)) {
                    $disenoDecoded = json_decode((string) $existente->diseno_documento_json, true);
                }

                $usarDirectorVigente = $request->has('usar_director_vigente')
                    ? ($request->boolean('usar_director_vigente', true) ? 1 : 0)
                    : (int) ($existente?->usar_director_vigente ?? 1);

                $jsonSanitizado = null;
                if (is_array($disenoDecoded) && ! empty($disenoDecoded['capas'])) {
                    $normalizado = $this->disenoService->normalizarDisenoDocumento($disenoDecoded, [
                        'orientacion'           => (string) $request->input('orientacion', 'HORIZONTAL'),
                        'color_texto_principal' => (string) ($request->input('color_texto_principal') ?: '#0d1b33'),
                        'color_texto_acento'    => (string) ($request->input('color_texto_acento') ?: '#bc955c'),
                        'fuente_familia'        => (string) ($request->input('fuente_familia') ?: 'DejaVu Sans'),
                        'ruta_fondo'            => $rutaFondo,
                        'usar_director_vigente' => $usarDirectorVigente,
                    ]);
                    $jsonSanitizado = json_encode($normalizado, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                }

                if ($jsonSanitizado !== null || $tieneUsarDirEnReq) {
                    DB::select('CALL sp_guardar_diseno_documento_plantilla(?, ?, ?)', [
                        $codigoFinal,
                        $jsonSanitizado ?? ($existente?->diseno_documento_json ?: null),
                        $usarDirectorVigente,
                    ]);
                }
            }

            $plantillaActualizada = DB::table('vw_plantillas_reconocimientos_catalogo')
                ->where('codigo_plantilla', $codigoFinal)
                ->first();
            if ($plantillaActualizada) {
                $plantillaActualizada->bloques_diseno = $this->disenoService->obtenerBloques($codigoFinal);
                $rawJsonAct = ! empty($plantillaActualizada->diseno_documento_json)
                    ? json_decode((string) $plantillaActualizada->diseno_documento_json, true)
                    : null;
                $plantillaActualizada->diseno_documento = is_array($rawJsonAct)
                    ? $this->disenoService->normalizarDisenoDocumento($rawJsonAct, (array) $plantillaActualizada)
                    : null;
            }

            return response()->json([
                'success'          => true,
                'accion'           => $accion,
                'codigo_plantilla' => $codigoFinal,
                'message'          => $accion === 'VERSIONADA'
                    ? "Se conservó inmutable la versión previa y se publicó la nueva versión [{$codigoFinal}]."
                    : "Plantilla [{$codigoFinal}] guardada con su diseño visual y vinculada a la convocatoria.",
                'plantilla'        => $plantillaActualizada,
                'bloques_diseno'   => $this->disenoService->obtenerBloques($codigoFinal),
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'PlantillasDocumentosController@guardar',
                'No fue posible guardar la plantilla documental.',
                422
            );
        }
    }

    /**
     * Sube una imagen o logotipo para el lienzo del editor de documentos (transcodifica WebP a PNG).
     */
    public function subirImagenCanvas(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para subir recursos visuales.'], 403);
        }

        $validator = Validator::make($request->all(), [
            'imagen' => ['required', 'file', 'mimes:png,jpg,jpeg,webp', 'max:4096'],
        ], [
            'imagen.required' => 'Selecciona un archivo de imagen válido.',
            'imagen.mimes'    => 'Formatos permitidos: PNG, JPG, JPEG o WebP.',
            'imagen.max'      => 'La imagen no debe exceder 4 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $file = $request->file('imagen');
        $dir = public_path('img/plantillas/canvas');
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $base = 'capa_' . Str::random(14);
        $rutaRelativa = '';

        if ($ext === 'webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $img = @imagecreatefromwebp((string) $file->getRealPath());
            if ($img) {
                try {
                    imagealphablending($img, false);
                    imagesavealpha($img, true);
                    $nomPng = $base . '.png';
                    imagepng($img, $dir . DIRECTORY_SEPARATOR . $nomPng);
                    $rutaRelativa = 'img/plantillas/canvas/' . $nomPng;
                } finally {
                    imagedestroy($img);
                }
            }
        }

        if ($rutaRelativa === '') {
            $nom = $base . '.' . $ext;
            $file->move($dir, $nom);
            $rutaRelativa = 'img/plantillas/canvas/' . $nom;
        }

        return response()->json([
            'success' => true,
            'message' => 'Imagen incorporada al editor visual.',
            'ruta'    => $rutaRelativa,
            'url'     => $this->disenoService->resolverUrlPublica($rutaRelativa),
        ]);
    }

    /**
     * Previsualiza una plantilla oficial con datos institucionales reales del Director ITNN y folio muestra.
     */
    public function previsualizar(Request $request, string $codigo)
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para previsualizar plantillas.'], 403);
        }

        $codigo = strtoupper(trim($codigo));
        $plantilla = DB::table('vw_plantillas_reconocimientos_catalogo')
            ->where('codigo_plantilla', $codigo)
            ->first();

        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta();
        $firmante = $this->disenoService->resolverFirmantePrincipal($plantilla);
        $directorNombre = $firmante['nombre'];
        $directorCargo = $firmante['cargo'];
        $firmaDirector = $firmante['ruta_firma'];

        $anio = (int) ($plantilla->anio_convocatoria ?? 2027);
        $folioMuestra = "ITNN-{$anio}-MUESTRA-" . strtoupper(substr(md5($codigo), 0, 8));
        $selloHash = hash('sha256', "{$folioMuestra}||{$codigo}||{$directorNombre}||MUESTRA_DOCUMENTAL");
        $urlQr = url("/verificar-documento/{$folioMuestra}");
        $fechaImpresion = now()->locale('es')->isoFormat('D [de] MMMM [de] YYYY');

        $disenoDocumento = null;
        if (! empty($plantilla->diseno_documento_json)) {
            $rawDoc = json_decode((string) $plantilla->diseno_documento_json, true);
            if (is_array($rawDoc) && ! empty($rawDoc['capas'])) {
                $normDoc = $this->disenoService->normalizarDisenoDocumento($rawDoc, (array) $plantilla);
                $contextoDoc = [
                    'NOMBRE_ALUMNO'       => 'C. ESTUDIANTE DE PRUEBA Y DEMOSTRACIÓN',
                    'CURP'                => 'ALUM080510HNTABC01',
                    'PLANTEL'             => 'CBTIS NO. 100 - FRANCISCO I. MADERO (PUGA)',
                    'SUBSISTEMA'          => 'DGETI',
                    'EJE_TEMATICO'        => 'Matemáticas y Pensamiento Analítico',
                    'CONVOCATORIA'        => $plantilla->nombre_convocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana',
                    'FOLIO'               => $folioMuestra,
                    'FECHA_EMISION'       => $fechaImpresion,
                    'DIRECTOR_NOMBRE'     => $directorNombre,
                    'DIRECTOR_CARGO'      => $directorCargo,
                    'FIRMA_DIRECTOR_URL'  => $firmante['firma_url'],
                    'QR_URL'              => route('reconocimiento.qr', ['folio' => $folioMuestra]),
                ];
                $disenoDocumento = $this->disenoService->prepararCapasParaRender($normDoc, $contextoDoc, false);
            }
        }

        $bloquesDiseno = $this->disenoService->obtenerBloques($codigo);
        $datosPrevia = [
            'plantilla'               => $plantilla,
            'bloquesDiseno'           => $bloquesDiseno,
            'disenoDocumento'         => $disenoDocumento,
            'perfil'                  => $identidad['perfil'] ?? null,
            'director_nombre'         => $directorNombre,
            'director_cargo'          => $directorCargo,
            'firma_director'          => $firmaDirector,
            'firma_director_url'      => $firmante['firma_url'],
            'firmante_2_nombre'       => $plantilla->nombre_firmante_2 ?? '',
            'firmante_2_cargo'        => $plantilla->cargo_firmante_2 ?? '',
            'firma_2'                 => $plantilla->ruta_sello_o_firma_2 ?? 'images/firmas/firma_presidente_comite.png',
            'encabezado_url'          => $this->disenoService->resolverUrlPublica((string) ($plantilla->ruta_encabezado ?? ''), ''),
            'fondo_url'               => $this->disenoService->resolverUrlPublica((string) ($plantilla->ruta_fondo ?? ''), ''),
            'pie_url'                 => $this->disenoService->resolverUrlPublica((string) ($plantilla->ruta_pie_pagina ?? ''), ''),
            'destinatario_nombre'     => 'C. ESTUDIANTE DE PRUEBA Y DEMOSTRACIÓN',
            'destinatario_curp'       => 'ALUM080510HNTABC01',
            'destinatario_plantel'    => 'CBTIS NO. 100 - FRANCISCO I. MADERO (PUGA)',
            'destinatario_subsistema' => 'DGETI',
            'folio_documento'         => $folioMuestra,
            'sello_hash'              => $selloHash,
            'url_qr'                  => $urlQr,
            'fecha_impresion'         => $fechaImpresion,
        ];

        $html = view('dashboard.modulos.previsualizacion_plantilla', $datosPrevia)->render();

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'        => true,
                'codigo'         => $codigo,
                'bloques_diseno' => $bloquesDiseno,
                'html'           => $html,
            ]);
        }

        return response($html);
    }

    /**
     * Exporta la plantilla oficial como PDF protegido respetando exactamente el diseño visual.
     */
    public function exportarPdf(Request $request, string $codigo)
    {
        $user = $this->resolverUsuario($request);
        if (! $this->estaAutorizado($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para exportar plantillas en PDF.'], 403);
        }

        $codigo = strtoupper(trim($codigo));
        $plantilla = DB::table('vw_plantillas_reconocimientos_catalogo')
            ->where('codigo_plantilla', $codigo)
            ->first();

        if (! $plantilla) {
            return response()->json(['success' => false, 'message' => 'Plantilla no encontrada.'], 404);
        }

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta();
        $perfilItnn = $identidad['perfil'] ?? null;
        $firmante = $this->disenoService->resolverFirmantePrincipal($plantilla);
        $directorNombre = $firmante['nombre'];
        $directorCargo = $firmante['cargo'];
        $anio = (int) ($plantilla->anio_convocatoria ?? 2027);
        $folioMuestra = "ITNN-{$anio}-MUESTRA-" . strtoupper(substr(md5($codigo), 0, 8));
        $selloHash = hash('sha256', "{$folioMuestra}||{$codigo}||{$directorNombre}||PDF_OFICIAL");
        $folioUrlHex = app(\App\Services\FolioHexadecimalService::class)->codificarFolioUrlHex($folioMuestra);
        $urlVerifHex = url('/verificar-documento/' . $folioUrlHex);

        $qrPng = app(\App\Services\CodigoQrService::class)->generarPng(
            $urlVerifHex,
            240,
            is_file(public_path('images/logos/logo_itnn.png')) ? public_path('images/logos/logo_itnn.png') : null
        );
        $qrBase64 = 'data:image/png;base64,' . base64_encode($qrPng);

        $orientacion = strtoupper((string) ($plantilla->orientacion ?? 'HORIZONTAL'));
        $paperOrient = $orientacion === 'HORIZONTAL' ? 'landscape' : 'portrait';

        $disenoDocumento = null;
        if (! empty($plantilla->diseno_documento_json)) {
            $rawDoc = json_decode((string) $plantilla->diseno_documento_json, true);
            if (is_array($rawDoc) && ! empty($rawDoc['capas'])) {
                $normDoc = $this->disenoService->normalizarDisenoDocumento($rawDoc, (array) $plantilla);
                $contextoDoc = [
                    'NOMBRE_ALUMNO'         => 'C. ESTUDIANTE DE PRUEBA Y DEMOSTRACIÓN',
                    'CURP'                  => 'ALUM080510HNTABC01',
                    'PLANTEL'               => 'CBTIS NO. 100 - FRANCISCO I. MADERO (PUGA)',
                    'SUBSISTEMA'            => 'DGETI / UEMSTIS',
                    'EJE_TEMATICO'          => 'Matemáticas y Pensamiento Analítico',
                    'CONVOCATORIA'          => $plantilla->nombre_convocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana',
                    'FOLIO'                 => $folioMuestra,
                    'FECHA_EMISION'         => date('d/m/Y'),
                    'DIRECTOR_NOMBRE'       => $directorNombre,
                    'DIRECTOR_CARGO'        => $directorCargo,
                    'FIRMA_DIRECTOR_BASE64' => $firmante['firma_base64'],
                    'QR_BASE64'             => ! empty($plantilla->incluye_codigo_qr) ? $qrBase64 : '',
                ];
                $disenoDocumento = $this->disenoService->prepararCapasParaRender($normDoc, $contextoDoc, true);
            }
        }

        $datos = [
            'folio'                     => $folioMuestra,
            'folioUrlHex'               => $folioUrlHex,
            'urlVerificacionHex'        => $urlVerifHex,
            'folioParticipanteHex'      => 'A1B2C3D41352F509E8F7A6B',
            'esPaseDirecto'             => strtoupper((string) $plantilla->codigo_tipo_documento) === 'PASE_DIRECTO_ITNN',
            'codigoTipoDoc'             => strtoupper((string) $plantilla->codigo_tipo_documento),
            'tituloDocumento'           => $plantilla->nombre_plantilla,
            'subtituloTipoDoc'          => $plantilla->nombre_tipo_documento ?? 'Documento Oficial Institucional',
            'nombreAlumno'              => 'C. ESTUDIANTE DE PRUEBA Y DEMOSTRACIÓN',
            'curp'                      => 'ALUM080510HNTABC01',
            'tipoDestinatario'          => 'ALUMNO',
            'nombrePlantel'             => 'CBTIS NO. 100 - FRANCISCO I. MADERO (PUGA)',
            'clavePlantel'              => '18DCT0100F',
            'subsistemaPlantel'         => 'DGETI / UEMSTIS',
            'municipioPlantel'          => 'Tepic',
            'numeroLibro'               => $anio,
            'numeroHoja'                => 1,
            'numeroRegistroHoja'        => 1,
            'faseEvento'                => 'FASE 1',
            'selloHash'                 => $selloHash,
            'fechaExpedicion'           => date('d/m/Y'),
            'qrBase64'                  => ! empty($plantilla->incluye_codigo_qr) ? $qrBase64 : '',
            'logoTecnmBase64'           => $this->disenoService->resolverImagenBase64('images/logos/logo-tecnm.png'),
            'logoItnnBase64'            => $this->disenoService->resolverImagenBase64($perfilItnn?->ruta_logo_principal ?? 'images/logos/logo_itnn.png', ['images/logos/logo_itnn.png']),
            'logoRetoBase64'            => $this->disenoService->resolverImagenBase64($perfilItnn?->ruta_isotipo ?? 'images/logos/logo-reto-iguana.png', ['images/logos/logo-reto-iguana.png']),
            'logoPlantelBase64'         => '',
            'fondoPlantillaBase64'      => $this->disenoService->resolverImagenBase64($plantilla->ruta_fondo ?? null, ['img/background_frame.jpg', 'img/fondo_diploma_reto_iguana.png']),
            'encabezadoPlantillaBase64' => $this->disenoService->resolverImagenBase64($plantilla->ruta_encabezado ?? null, ['img/header_logos.png', 'img/encabezado_documentos_oficiales.png']),
            'piePlantillaBase64'        => $this->disenoService->resolverImagenBase64($plantilla->ruta_pie_pagina ?? null, ['img/footer.png', 'img/pie_documentos_tecnm.png']),
            'prefijoParticipante'       => 'Al alumno participante:',
            'firmaDirectorBase64'       => $firmante['firma_base64'],
            'nombreDirector'            => $directorNombre,
            'cargoDirector'             => $directorCargo,
            'fotoAlumnoBase64'          => '',
            'nombreConvocatoria'        => $plantilla->nombre_convocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana',
            'domicilioItnn'             => trim(($perfilItnn?->calle ?? 'Carretera Ruiz - San Pedro') . ' ' . ($perfilItnn?->numero_exterior ?? 'Km 3.5') . ', ' . ($perfilItnn?->municipio ?? 'Ruiz') . ', ' . ($perfilItnn?->estado ?? 'Nayarit')),
            'telefonoItnn'              => $perfilItnn?->telefono_principal ?? '319 233 0440',
            'encabezadoTexto'           => $plantilla->texto_introductorio,
            'cuerpoTexto'               => $plantilla->texto_motivo,
            'piePaginaTexto'            => $plantilla->texto_legal_acreditacion,
            'nombreFirmante2'           => $plantilla->nombre_firmante_2 ?: null,
            'cargoFirmante2'            => $plantilla->cargo_firmante_2 ?: null,
            'colorPrincipal'            => $plantilla->color_texto_principal ?: '#0d1b33',
            'colorAcento'               => $plantilla->color_texto_acento ?: '#bc955c',
            'fuenteFamilia'             => $plantilla->fuente_familia ?: 'Helvetica, Arial, sans-serif',
            'orientacionDocumento'      => $orientacion,
            'bloquesDiseno'             => $this->disenoService->obtenerBloques($codigo),
            'disenoDocumento'           => $disenoDocumento,
        ];

        $pdfBytes = $this->disenoService->renderizarPdfProtegido('dashboard.reconocimiento_carta_pdf', $datos, $paperOrient, $folioMuestra);

        return response($pdfBytes, 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="Plantilla_' . preg_replace('/[^A-Za-z0-9_-]/', '', $codigo) . '.pdf"',
        ]);
    }
}

