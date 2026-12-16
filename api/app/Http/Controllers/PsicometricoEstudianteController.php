<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Validator;
use App\Mail\EnvioDocumentoOficialAlumnoMailable;
use App\Services\CacheInstitucionalService;
use App\Services\PlantillaDisenoService;

/**
 * Controlador de Baterías Psicométricas y Expedición de Reconocimientos para el Estudiante.
 * Acceso a datos 100% Zero-Trust: Lecturas por vistas (vw_) y escrituras por SPs (CALL sp_).
 */
class PsicometricoEstudianteController extends Controller
{
    /**
     * Inicia o recupera el estado de una evaluación psicométrica (RIASEC o IQ).
     */
    public function obtenerOIniciar(Request $request, string $tipo): JsonResponse
    {
        $tipoUpper = strtoupper($tipo);
        $tipoEvaluacion = match ($tipoUpper) {
            'VOCACIONAL', 'RIASEC', 'VOCACIONAL_RIASEC' => 'VOCACIONAL_RIASEC',
            'IQ', 'IQ_LOGICO' => 'IQ_LOGICO',
            default => null,
        };

        if (!$tipoEvaluacion) {
            return response()->json(['success' => false, 'message' => 'Tipo de prueba psicométrica no válida.'], 400);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $curp = (string) $user->curp;
        $evaluacion = $this->asegurarEvaluacionActiva($curp, $tipoEvaluacion);

        // Obtener reactivos y opciones del catálogo mediante vistas
        $reactivos = DB::table('vw_reactivos_psicometricos_catalogo')
            ->where('codigo_tipo', $tipoEvaluacion)
            ->where('activo', 1)
            ->orderBy('orden', 'asc')
            ->get();

        $clavesReactivos = $reactivos->pluck('clave')->toArray();

        $opciones = DB::table('vw_opciones_psicometricas_catalogo')
            ->whereIn('clave_reactivo_psi', $clavesReactivos)
            ->orderBy('letra_opcion', 'asc')
            ->get()
            ->groupBy('clave_reactivo_psi');

        // Obtener respuestas previas mediante vista
        $respuestasRegistradas = [];
        if ($evaluacion) {
            $respuestasRegistradas = DB::table('vw_respuestas_aspirantes_psi')
                ->where('folio_evaluacion_psi', $evaluacion->folio_evaluacion_psi)
                ->pluck('letra_opcion_seleccionada', 'clave_reactivo_psi')
                ->toArray();
        }

        $reactivosFormateados = $reactivos->map(function ($r) use ($opciones) {
            return [
                'clave' => $r->clave,
                'area' => $r->codigo_area,
                'planteamiento' => $r->planteamiento,
                'instrucciones' => $r->instrucciones,
                'ruta_imagen' => $r->ruta_imagen,
                'texto_alt_imagen' => $r->texto_alt_imagen ?? null,
                'orden' => $r->orden,
                'opciones' => ($opciones[$r->clave] ?? collect())->map(function ($op) {
                    return [
                        'letra' => $op->letra_opcion,
                        'texto' => $op->texto_opcion,
                        'ruta_imagen' => $op->ruta_imagen,
                    ];
                })->values(),
            ];
        });

        return response()->json([
            'success' => true,
            'evaluacion' => [
                'folio' => $evaluacion?->folio_evaluacion_psi,
                'codigo_tipo' => $evaluacion?->codigo_tipo,
                'codigo_estado' => $evaluacion?->codigo_estado,
                'puntaje_obtenido' => $evaluacion?->puntaje_obtenido,
                'percentil_estimado' => $evaluacion?->percentil_estimado,
                'perfil_resultante' => $evaluacion?->perfil_resultante,
                'codigo_area_primaria' => $evaluacion?->codigo_area_primaria,
                'codigo_area_secundaria' => $evaluacion?->codigo_area_secundaria,
                'ultimo_reactivo_clave' => $evaluacion?->ultimo_reactivo_clave ?? null,
                'respuestas' => $respuestasRegistradas,
            ],
            'reactivos' => $reactivosFormateados,
        ]);
    }

    /**
     * Obtiene o inicializa de forma atómica una evaluación psicométrica activa para el estudiante.
     */
    public function asegurarEvaluacionActiva(string $curp, string $tipoEvaluacion): ?object
    {
        $evaluacion = DB::table('vw_evaluaciones_aspirantes')
            ->where('curp_alumno', $curp)
            ->where('codigo_tipo', $tipoEvaluacion)
            ->orderBy('fecha_inicio', 'desc')
            ->first();

        if ($evaluacion) {
            return $evaluacion;
        }

        $folioInscripcion = DB::table('vw_inscripciones_aspirantes')
            ->where('curp_alumno', $curp)
            ->orderByDesc('fecha_inscripcion')
            ->value('folio_inscripcion');

        $folio = 'PSI-' . ($tipoEvaluacion === 'IQ_LOGICO' ? 'IQ' : 'VOC') . '-' . strtoupper(substr(hash('crc32b', $curp . microtime()), 0, 8));
        DB::statement('CALL sp_iniciar_evaluacion_aspirante(?, ?, ?, ?)', [
            $folio,
            $curp,
            $tipoEvaluacion,
            $folioInscripcion,
        ]);

        return DB::table('vw_evaluaciones_aspirantes')
            ->where('folio_evaluacion_psi', $folio)
            ->first();
    }

    /**
     * Guarda una respuesta individual de forma asíncrona mediante SP.
     */
    public function guardarRespuesta(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folio' => 'nullable|string|max:35',
            'clave_reactivo' => 'required|string|max:25',
            'letra_opcion' => 'required|string|size:1',
            'tiempo_segundos' => 'nullable|integer|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $clave = (string) $request->clave_reactivo;
        $folio = trim((string) $request->input('folio', ''));
        if ($folio === '') {
            $tipo = str_starts_with(strtoupper($clave), 'IQ') ? 'IQ_LOGICO' : 'VOCACIONAL_RIASEC';
            $folio = (string) ($this->asegurarEvaluacionActiva((string) $user->curp, $tipo)?->folio_evaluacion_psi ?? '');
        } else {
            $evPropia = DB::table('vw_evaluaciones_aspirantes')
                ->where('folio_evaluacion_psi', $folio)
                ->first();
            if ($evPropia && strtoupper((string) $evPropia->curp_alumno) !== strtoupper((string) $user->curp)) {
                return response()->json(['success' => false, 'message' => 'No autorizado para registrar respuestas en un folio ajeno.'], 403);
            }
        }
        $letra = strtoupper((string) $request->letra_opcion);
        $tiempoSegundos = (int) $request->input('tiempo_segundos', 0);

        // Obtener ponderación de la opción mediante vista
        $opcion = DB::table('vw_opciones_psicometricas_catalogo')
            ->where('clave_reactivo_psi', $clave)
            ->where('letra_opcion', $letra)
            ->first();

        $puntaje = (float) ($opcion?->valor_ponderacion ?? 0);
        $esCorrecta = (bool) ($opcion?->es_correcta ?? false);

        DB::statement('CALL sp_guardar_respuesta_psicometrica(?, ?, ?, ?)', [
            $folio,
            $clave,
            $letra,
            $puntaje,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Respuesta registrada al instante.',
            'folio' => $folio,
            'clave' => $clave,
            'letra' => $letra,
            'es_correcta' => $esCorrecta,
            'tiempo_segundos' => $tiempoSegundos,
        ]);
    }

    /**
     * Finaliza la batería Vocacional y calcula el perfil de forma neutral mediante SP.
     */
    public function finalizarVocacional(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folio' => 'nullable|string|max:35',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $folio = trim((string) $request->input('folio', ''));
        if ($folio === '') {
            $folio = (string) ($this->asegurarEvaluacionActiva((string) $user->curp, 'VOCACIONAL_RIASEC')?->folio_evaluacion_psi ?? '');
        } else {
            $evPropia = DB::table('vw_evaluaciones_aspirantes')
                ->where('folio_evaluacion_psi', $folio)
                ->first();
            if ($evPropia && strtoupper((string) $evPropia->curp_alumno) !== strtoupper((string) $user->curp)) {
                return response()->json(['success' => false, 'message' => 'No autorizado para finalizar un folio ajeno.'], 403);
            }
        }

        // Calcular puntajes acumulados por área RIASEC mediante vistas
        $respuestas = DB::table('vw_respuestas_aspirantes_psi as rap')
            ->join('vw_reactivos_psicometricos_catalogo as rp', 'rap.clave_reactivo_psi', '=', 'rp.clave')
            ->where('rap.folio_evaluacion_psi', $folio)
            ->select('rp.codigo_area', DB::raw('SUM(rap.puntaje_asignado) as puntaje_area'))
            ->groupBy('rp.codigo_area')
            ->get();

        $areas = [
            'R_REALISTA' => 0.0,
            'I_INVESTIGATIVO' => 0.0,
            'A_ARTISTICO' => 0.0,
            'S_SOCIAL' => 0.0,
            'E_EMPRENDEDOR' => 0.0,
            'C_CONVENCIONAL' => 0.0,
        ];

        foreach ($respuestas as $r) {
            if ($r->codigo_area && isset($areas[$r->codigo_area])) {
                $areas[$r->codigo_area] = (float) $r->puntaje_area;
            }
        }

        arsort($areas);
        $keys = array_keys($areas);
        $primaria = $keys[0] ?? 'I_INVESTIGATIVO';
        $secundaria = $keys[1] ?? 'R_REALISTA';

        $totalPuntos = array_sum($areas);

        $nombresDominios = [
            'R_REALISTA' => 'Habilidad Técnica, Aplicada y Experimental',
            'I_INVESTIGATIVO' => 'Pensamiento Científico, Analítico e Investigación',
            'A_ARTISTICO' => 'Creatividad, Diseño y Pensamiento Divergente',
            'S_SOCIAL' => 'Liderazgo Empático, Humanidades y Colaboración',
            'E_EMPRENDEDOR' => 'Iniciativa Estratégica, Gestión y Emprendimiento',
            'C_CONVENCIONAL' => 'Precisión, Estructura, Datos y Método',
        ];

        $perfilTexto = "Perfil Dominante: {$nombresDominios[$primaria]} con complemento en {$nombresDominios[$secundaria]}.";

        DB::statement('CALL sp_finalizar_evaluacion_vocacional(?, ?, ?, ?, ?)', [
            $folio,
            $totalPuntos,
            $primaria,
            $secundaria,
            $perfilTexto,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Evaluación de intereses profesionales completada con éxito.',
            'perfil' => [
                'area_primaria' => $primaria,
                'area_primaria_nombre' => $nombresDominios[$primaria],
                'area_secundaria' => $secundaria,
                'area_secundaria_nombre' => $nombresDominios[$secundaria],
                'puntaje_total' => $totalPuntos,
                'desglose_areas' => $areas,
                'descripcion_neutral' => $perfilTexto,
            ],
        ]);
    }

    /**
     * Finaliza el Diagnóstico de Razonamiento Lógico y Espacial mediante SP.
     */
    public function finalizarIq(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'folio' => 'nullable|string|max:35',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => $validator->errors()->first()], 422);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $folio = trim((string) $request->input('folio', ''));
        if ($folio === '') {
            $folio = (string) ($this->asegurarEvaluacionActiva((string) $user->curp, 'IQ_LOGICO')?->folio_evaluacion_psi ?? '');
        } else {
            $evPropia = DB::table('vw_evaluaciones_aspirantes')
                ->where('folio_evaluacion_psi', $folio)
                ->first();
            if ($evPropia && strtoupper((string) $evPropia->curp_alumno) !== strtoupper((string) $user->curp)) {
                return response()->json(['success' => false, 'message' => 'No autorizado para finalizar un folio ajeno.'], 403);
            }
        }

        // Validar aciertos correctos mediante vistas
        $aciertos = DB::table('vw_respuestas_aspirantes_psi as rap')
            ->join('vw_opciones_psicometricas_catalogo as op', function ($join) {
                $join->on('rap.clave_reactivo_psi', '=', 'op.clave_reactivo_psi')
                     ->on('rap.letra_opcion_seleccionada', '=', 'op.letra_opcion');
            })
            ->where('rap.folio_evaluacion_psi', $folio)
            ->where('op.es_correcta', 1)
            ->count();

        $totalReactivos = DB::table('vw_reactivos_psicometricos_catalogo')
            ->where('codigo_tipo', 'IQ_LOGICO')
            ->where('activo', 1)
            ->count();

        $totalReactivos = max($totalReactivos, 1);
        $tasaAciertos = $aciertos / $totalReactivos;

        $ciEstimado = round(85 + ($tasaAciertos * 45), 0);
        $percentil = round(min(99.0, max(50.0, 50.0 + ($tasaAciertos * 49.0))), 1);

        $clasificacion = match (true) {
            $ciEstimado >= 125 => 'Rango Muy Superior (Alto Potencial Cognitivo)',
            $ciEstimado >= 115 => 'Rango Superior (Destacada Fluidez Analítica)',
            $ciEstimado >= 105 => 'Rango Promedio Alto (Sólida Capacidad Deductiva)',
            default => 'Rango Promedio Normal',
        };

        DB::statement('CALL sp_finalizar_evaluacion_iq(?, ?, ?, ?)', [
            $folio,
            $ciEstimado,
            $clasificacion,
            $percentil,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Diagnóstico de razonamiento lógico registrado correctamente.',
            'resultado' => [
                'aciertos' => $aciertos,
                'total_reactivos' => $totalReactivos,
                'ci_estimado' => $ciEstimado,
                'percentil' => $percentil,
                'clasificacion' => $clasificacion,
            ],
        ]);
    }

    /**
     * Reinicia la prueba (Repetibilidad Dinámica) mediante SP.
     */
    public function reiniciarTest(Request $request, string $tipo): JsonResponse
    {
        $tipoUpper = strtoupper($tipo);
        $tipoEvaluacion = match ($tipoUpper) {
            'VOCACIONAL', 'RIASEC', 'VOCACIONAL_RIASEC' => 'VOCACIONAL_RIASEC',
            'IQ', 'IQ_LOGICO' => 'IQ_LOGICO',
            default => null,
        };

        if (!$tipoEvaluacion) {
            return response()->json(['success' => false, 'message' => 'Tipo inválido.'], 400);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $curp = (string) $user->curp;
        $folioInscripcion = DB::table('vw_inscripciones_aspirantes')
            ->where('curp_alumno', $curp)
            ->orderByDesc('fecha_inscripcion')
            ->value('folio_inscripcion');

        $nuevoFolio = 'PSI-' . ($tipoEvaluacion === 'IQ_LOGICO' ? 'IQ' : 'VOC') . '-' . strtoupper(substr(hash('crc32b', $curp . microtime()), 0, 8));

        DB::statement('CALL sp_iniciar_evaluacion_aspirante(?, ?, ?, ?)', [
            $nuevoFolio,
            $curp,
            $tipoEvaluacion,
            $folioInscripcion,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Nueva sesión de evaluación iniciada correctamente.',
            'nuevo_folio' => $nuevoFolio,
        ]);
    }

    /**
     * Expedición u obtención de reconocimiento oficial foliado mediante SP.
     */
    public function obtenerReconocimiento(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $curp = (string) $user->curp;
        $convActiva = DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $codigoConv = (string) ($convActiva?->codigo_convocatoria ?? 'CONV2027');

        // Buscar documento existente para la convocatoria activa mediante vista
        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->where('curp_destinatario', $curp)
            ->where('codigo_convocatoria', $codigoConv)
            ->orderBy('fecha_expedicion', 'desc')
            ->first();

        if (!$doc) {
            $alumnoInfo = DB::table('vw_alumnos_perfil')->where('curp', $curp)->first();
            $clavePlantel = $alumnoInfo?->clave_plantel_actual ?? '18DCM0002V';
            $nombreAlumno = (string) ($user->name ?? 'Aspirante Sustentante');

            $plantillaActiva = DB::table('vw_plantillas_reconocimientos_catalogo')
                ->where('codigo_convocatoria', $codigoConv)
                ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
                ->where('activo', 1)
                ->orderByDesc('version')
                ->first()
                ?? DB::table('vw_plantillas_reconocimientos_catalogo')
                    ->where('activo', 1)
                    ->orderByDesc('version')
                    ->first();

            $codigoPlantilla = (string) ($plantillaActiva?->codigo_plantilla ?? 'PLANTILLA-PART-RI2027');
            $leyendaConv = $convActiva?->nombre ?? 'la Olimpiada Regional del Conocimiento Reto Iguana';

            $firmantePrincipal = app(PlantillaDisenoService::class)->resolverFirmantePrincipal($plantillaActiva);
            $curpExpedidor = (string) ($firmantePrincipal['curp'] ?: (DB::table('vw_firmas_autografas_vigentes')->value('curp') ?? ''));

            if ($curpExpedidor !== '') {
                DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_folio, @p_sello, @p_qr)', [
                    $codigoPlantilla,
                    'ALUMNO',
                    $curp,
                    $clavePlantel,
                    $nombreAlumno,
                    "Por su destacada participación en {$leyendaConv}",
                    $curpExpedidor,
                ]);
            }

            $doc = DB::table('vw_documentos_expedidos_detalle')
                ->where('curp_destinatario', $curp)
                ->where('codigo_convocatoria', $codigoConv)
                ->orderBy('fecha_expedicion', 'desc')
                ->first();
        }

        $plantel = DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $doc?->clave_plantel_destinatario)->first();

        return response()->json([
            'success' => true,
            'documento' => [
                'folio' => $doc?->folio_documento,
                'nombre_destinatario' => $doc?->nombre_impreso_destinatario,
                'curp_destinatario' => $doc?->curp_destinatario,
                'plantel' => $plantel?->nombre_plantel ?? 'Plantel EMS de Nayarit',
                'clave_plantel' => $doc?->clave_plantel_destinatario,
                'texto_distincion' => $doc?->texto_distincion,
                'sello_hash' => $doc?->sello_digital_hash,
                'codigo_qr' => $doc?->codigo_qr_contenido,
                'fecha_expedicion' => $doc?->fecha_expedicion,
                'url_verificacion' => url('/verificar-documento/' . ($doc?->folio_documento ?? '')),
            ],
        ]);
    }

    /**
     * Genera dinámicamente en local un Código QR estándar ISO/IEC 18004 con URL protegida
     * en formato hexadecimal completo y emblema oficial del ITNN incrustado en el centro (PLA-141).
     */
    public function generarQrConLogo(string $folio)
    {
        $folioSeguro = preg_replace('/[^A-Za-z0-9\-_]/', '', $folio) ?: 'FOLIO-ITNN';
        $folioService = app(\App\Services\FolioHexadecimalService::class);
        $folioUrlHex = $folioService->codificarFolioUrlHex($folioSeguro);
        $urlValidacion = url('/verificar-documento/' . $folioUrlHex);
        $cacheService = app(CacheInstitucionalService::class);
        $cacheKey = 'qr_iso_hex_png_v2_' . md5($urlValidacion . '|' . $folioUrlHex);

        $pngData = $cacheService->remember($cacheKey, 86400, function () use ($urlValidacion): string {
            $logoPath = public_path('images/logos/logo_itnn.png');
            if (! is_file($logoPath)) {
                $logoPath = public_path('img/logo_itnn.png');
            }
            $qrService = app(\App\Services\CodigoQrService::class);

            return $qrService->generarPng($urlValidacion, 300, is_file($logoPath) ? $logoPath : null);
        }, [CacheInstitucionalService::NS_PSICOMETRICO]);

        return response($pngData)
            ->header('Content-Type', 'image/png')
            ->header('Cache-Control', 'public, max-age=86400');
    }

    /**
     * Construye los datos oficiales y renderiza el PDF Tamaño Carta para descarga o envío por correo.
     *
     * @return array{folio: string, datos: array<string, mixed>, pdfBytes: string, nombreArchivo: string}
     */
    protected function prepararDocumentoPdf(string $folio, ?\App\Models\User $user = null): array
    {
        $folioService = app(\App\Services\FolioHexadecimalService::class);
        $variantesFolio = $folioService->obtenerVariantesBusqueda($folio);

        $doc = DB::table('vw_documentos_expedidos_detalle')
            ->whereIn('folio_documento', $variantesFolio)
            ->first();

        // Soporte directo para Carta Oficial de Aceptación / Pase de Misión Instinto (ACPT / RI2027-PASE)
        if (! $doc && (str_contains(strtoupper($folio), 'ACPT') || str_contains(strtoupper($folio), 'RI2027-PASE'))) {
            $curpBusqueda = $user?->curp;
            $paseRow = DB::table('vw_mision_instinto_pase_oficial')
                ->where('folio_pase', strtoupper($folio))
                ->when(! empty($curpBusqueda), fn ($q) => $q->orWhere('curp', $curpBusqueda))
                ->first();
            if ($paseRow) {
                $doc = (object) [
                    'folio_documento'             => $paseRow->folio_pase,
                    'codigo_plantilla'            => 'PLANTILLA-ACPT-RI2027',
                    'nombre_plantilla'            => 'Carta Oficial de Aceptación y Pase — Fase 1 Virtual',
                    'codigo_convocatoria'         => 'CONV2027',
                    'nombre_convocatoria'         => 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
                    'codigo_tipo_documento'       => 'CARTA_ACEPTACION',
                    'nombre_tipo_documento'       => 'Carta Oficial de Aceptación y Pase',
                    'tipo_destinatario'           => 'ALUMNO',
                    'curp_destinatario'           => $paseRow->curp,
                    'clave_plantel_destinatario'  => $paseRow->clave_plantel,
                    'nombre_plantel_destinatario' => $paseRow->nombre_plantel,
                    'nombre_subsistema_plantel'   => 'Educación Media Superior',
                    'nombre_impreso_destinatario' => $paseRow->nombre_completo,
                    'texto_distincion'            => 'Acreditación satisfactoria de la Etapa Inicial de Misión Instinto y aceptación oficial para presentar las evaluaciones de los Ejes de Conocimiento Oficiales.',
                    'numero_libro'                => 2027,
                    'numero_hoja'                 => 1,
                    'numero_registro_hoja'        => 1,
                    'numero_registro_consecutivo' => 1,
                    'categoria_documento'         => 'PARTICIPACION',
                    'fase_premiacion'             => 'FASE_1',
                    'sello_digital_hash'          => hash('sha256', $paseRow->folio_pase . '|' . $paseRow->curp . '|ITNN2027'),
                    'fecha_expedicion'            => $paseRow->fecha_pase ?? now()->toDateTimeString(),
                    'folio_registro_participante' => $paseRow->folio_participante_hex ?? ('RI27-' . strtoupper(substr(md5($paseRow->curp . '|RI27'), 0, 8))),
                    'texto_introductorio'         => 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT EXTIENDE LA PRESENTE',
                    'texto_motivo'                => 'Por haber completado satisfactoriamente la Etapa Inicial de Misión Instinto, quedando formalmente ACEPTADO/A para presentar las evaluaciones de la Fase 1 representando dignamente a su escuela de procedencia:',
                ];
                $folio = $paseRow->folio_pase;
            }
        }

        if (!$doc && $user) {
            $doc = DB::table('vw_documentos_expedidos_detalle')
                ->where('curp_destinatario', $user->curp)
                ->where('codigo_tipo_documento', '<>', 'PASE_DIRECTO_ITNN')
                ->orderBy('fecha_expedicion', 'desc')
                ->first();

            if (!$doc) {
                try {
                    $curpUser = (string) $user->curp;
                    $plantelInfo = DB::table('vw_alumnos_perfil')->where('curp', $curpUser)->first();
                    $cvePlantel = $plantelInfo?->clave_plantel_actual ?? ($user->clave_plantel_asignada ?? '');
                    $plantillaDef = DB::table('vw_plantillas_reconocimientos_catalogo')
                        ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
                        ->where('activo', 1)
                        ->orderByDesc('version')
                        ->first()
                        ?? DB::table('vw_plantillas_reconocimientos_catalogo')->where('activo', 1)->first();
                    $codigoPlantilla = $plantillaDef?->codigo_plantilla ?? 'PLANTILLA-PART-RI2027';
                    $firmanteDef = app(PlantillaDisenoService::class)->resolverFirmantePrincipal($plantillaDef);
                    $curpFirmante = (string) ($firmanteDef['curp'] ?: (DB::table('vw_firmas_autografas_vigentes')->value('curp') ?? ''));
                    if ($curpFirmante !== '') {
                        DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_folio, @p_sello, @p_qr)', [
                            $codigoPlantilla,
                            'ALUMNO',
                            $curpUser,
                            $cvePlantel,
                            (string) ($user->name ?? 'Estudiante Participante'),
                            'Por su valiosa participación en la Olimpiada Regional del Conocimiento Reto Iguana',
                            $curpFirmante
                        ]);
                    }
                    $doc = DB::table('vw_documentos_expedidos_detalle')
                        ->where('curp_destinatario', $curpUser)
                        ->orderBy('fecha_expedicion', 'desc')
                        ->first();
                } catch (\Throwable $e) {}
            }
            if ($doc) {
                $folio = $doc->folio_documento;
            }
        }

        $curp = (string) ($doc?->curp_destinatario ?? ($user?->curp ?? 'PART000000XXXX0001'));
        $puedeVerCurpCompleta = $user && (
            strtoupper((string) $user->curp) === strtoupper($curp)
            || app(\App\Services\Rbac\RbacAutorizacionService::class)->obtenerRolEfectivo($user) !== 'ALUM'
        );
        $curpVisual = $puedeVerCurpCompleta
            ? $curp
            : (strlen($curp) >= 8 ? substr($curp, 0, 4) . '**********' . substr($curp, -4) : '**********');
        $nombreAlumno = $doc?->nombre_impreso_destinatario ?? ($user?->name ?? 'Estudiante Participante');

        $clavePlantel = $doc?->clave_plantel_destinatario ?? ($user?->clave_plantel_asignada ?? '');
        $plantel = $clavePlantel !== ''
            ? DB::table('vw_planteles_medio_superior_detalle')->where('clave_plantel', $clavePlantel)->first()
            : null;
        $nombrePlantel = $doc?->nombre_plantel_destinatario ?? $plantel?->nombre_plantel ?? $plantel?->nombre ?? 'Plantel de Educación Media Superior Participante';
        $municipioPlantel = $plantel?->municipio ?? 'Nayarit';

        $selloHash = $doc?->sello_digital_hash ?? hash('sha256', $curp . 'RETO_IGUANA_2027');
        $fechaExpedicion = $doc?->fecha_expedicion ? date('d/m/Y', strtotime((string) $doc->fecha_expedicion)) : date('d/m/Y');

        $dualidadFolio = $folioService->formatearDualidad($folio);
        $folioHexDocumento = $dualidadFolio['folio_estandar'] ?? $folio;
        $folioAsciiHex = $dualidadFolio['folio_ascii_hex'] ?? $folio;

        $folioParticipanteHex = (string) ($doc?->folio_registro_participante ?? '');
        if ($folioParticipanteHex === '') {
            $folioParticipanteHex = (string) (DB::table('vw_inscripciones_aspirantes')
                ->where('curp_alumno', $curp)
                ->orderByDesc('fecha_inscripcion')
                ->value('folio_participante_evento') ?? '');
        }
        if ($folioParticipanteHex === '' || !preg_match('/[0-9A-F]{6,}/i', $folioParticipanteHex)) {
            $folioParticipanteHex = 'RI27-' . strtoupper(substr(md5($curp . '|RI27'), 0, 8));
        }

        // Generar QR en base64 con logo integrado para DomPDF
        $qrResponse = $this->generarQrConLogo($folio);
        $qrPng = $qrResponse->getContent();
        $qrBase64 = 'data:image/png;base64,' . base64_encode($qrPng);

        $disenoService = app(PlantillaDisenoService::class);

        // Cargar plantilla oficial asociada antes de resolver firmante para respetar usar_director_vigente
        $codigoTipoDoc = strtoupper((string) ($doc?->codigo_tipo_documento ?? 'CONSTANCIA_PARTICIPANTE'));
        $codigoPlantillaDoc = (string) ($doc?->codigo_plantilla ?? '');
        $plantillaCfg = $codigoPlantillaDoc !== ''
            ? DB::table('vw_plantillas_reconocimientos_catalogo')->where('codigo_plantilla', $codigoPlantillaDoc)->first()
            : null;
        if (! $plantillaCfg) {
            $plantillaCfg = DB::table('vw_plantillas_reconocimientos_catalogo')
                ->where('codigo_tipo_documento', $codigoTipoDoc)
                ->where('activo', 1)
                ->orderByDesc('version')
                ->first();
        }

        // 1. Datos y Firma Autógrafa Certificada Oficial del Director de ITNN (en vivo cuando usar_director_vigente = 1)
        $perfilItnn = DB::table('vw_perfil_institucional_completo')
            ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 ELSE 1 END")
            ->first() ?? DB::table('vw_perfil_institucional_publico')->first();
        $firmante = $disenoService->resolverFirmantePrincipal($plantillaCfg);
        $usarDirVigente = (int) ($plantillaCfg->usar_director_vigente ?? 1) === 1;
        $nombreDirector = $usarDirVigente
            ? $firmante['nombre']
            : ($doc?->nombre_firmante_1 ?: $firmante['nombre']);
        $cargoDirector = $usarDirVigente
            ? $firmante['cargo']
            : ($doc?->cargo_firmante_1 ?: $firmante['cargo']);
        $firmaDirectorBase64 = $usarDirVigente
            ? $firmante['firma_base64']
            : $disenoService->resolverImagenBase64($doc?->ruta_sello_o_firma_1 ?? $firmante['ruta_firma'], ['images/firmas/firma_director_itnn.png']);

        // 2. Fotografía / Imagen Oficial del Participante
        $cuenta = DB::table('vw_usuarios_seguridad_principal')->where('curp', $curp)->first();
        $fotoUrl = $cuenta?->foto_personal_url ?? $cuenta?->avatar_url;
        $fotoAlumnoBase64 = '';
        if (!empty($fotoUrl)) {
            $fotoRelativa = ltrim((string) parse_url((string) $fotoUrl, PHP_URL_PATH), '/');
            $fotoAlumnoBase64 = $disenoService->resolverImagenBase64($fotoRelativa);
        }

        // 3. Logotipos Oficiales del Perfil Institucional ITNN, Convocatoria y TecNM
        $convocatoria = DB::table('vw_convocatorias_activas')->where('activo', 1)->first();
        $logoTecnmBase64 = $disenoService->resolverImagenBase64('images/logos/logo-tecnm.png');
        $logoItnnBase64 = $disenoService->resolverImagenBase64(
            $perfilItnn?->ruta_logo_principal ?? $perfilItnn?->ruta_logo_secundario ?? null,
            ['images/logos/logo_itnn.png']
        );
        $logoRetoBase64 = $disenoService->resolverImagenBase64(
            $convocatoria?->ruta_logotipo ?? $perfilItnn?->ruta_isotipo ?? null,
            ['images/logos/logo-reto-iguana.png']
        );

        // 3B. Imagen de Fondo, Encabezado y Pie de Página: NUNCA inventar fondo si la plantilla diseñada no tiene uno (SPEC-036)
        $fondoPlantillaBase64 = $disenoService->resolverImagenBase64($plantillaCfg?->ruta_fondo ?? ($doc?->ruta_fondo ?? null), []);
        $encabezadoPlantillaBase64 = $disenoService->resolverImagenBase64($plantillaCfg?->ruta_encabezado ?? ($doc?->ruta_encabezado ?? null), []);
        $piePlantillaBase64 = $disenoService->resolverImagenBase64($plantillaCfg?->ruta_pie_pagina ?? ($doc?->ruta_pie_pagina ?? null), []);
        $folioUrlHex = app(\App\Services\FolioHexadecimalService::class)->codificarFolioUrlHex($folioHexDocumento);
        $urlVerificacionHex = url('/verificar-documento/' . $folioUrlHex);

        // 4. Género gramatical del participante y logotipo del plantel
        $persona = DB::table('vw_personas_identidad')->where('curp', $curp)->first();
        $codigoGenero = strtoupper((string) ($persona?->codigo_genero ?? ''));
        $prefijoParticipante = match($codigoGenero) {
            'M' => 'Al alumno participante:',
            'F' => 'A la alumna participante:',
            default => 'A la persona participante:',
        };

        $medioPlantel = DB::table('vw_institucional_recursos_graficos')
            ->where('clave_plantel', $clavePlantel)
            ->whereIn('codigo_tipo_recurso', ['LOGO_PRINCIPAL', 'LOGOTIPO'])
            ->where('es_activo', 1)
            ->orderByDesc('version')
            ->first();
        $rutaLogoPlantel = $medioPlantel?->ruta_archivo;
        if (empty($rutaLogoPlantel)) {
            $subInfo = DB::table('vw_cat_subsistemas_activos')
                ->where('cve_subsistema', $plantel?->codigo_subsistema ?? '')
                ->orWhere('siglas', $plantel?->codigo_subsistema ?? '')
                ->first();
            $rutaLogoPlantel = $subInfo?->ruta_logotipo;
        }
        $logoPlantelBase64 = $disenoService->resolverImagenBase64($rutaLogoPlantel);

        $esPaseDirecto = ($codigoTipoDoc === 'PASE_DIRECTO_ITNN');
        $tituloPrincipalDoc = match ($codigoTipoDoc) {
            'PASE_DIRECTO_ITNN'      => 'CERTIFICADO OFICIAL DE ADMISIÓN Y PASE DIRECTO',
            'CARTA_ACEPTACION'       => 'CARTA OFICIAL DE ACEPTACIÓN Y PASE',
            'DIPLOMA_GANADOR'        => 'DIPLOMA DE EXCELENCIA ACADÉMICA',
            'CONSTANCIA_ASESOR'      => 'RECONOCIMIENTO A DOCENTE ASESOR',
            'RECONOCIMIENTO_PLANTEL' => 'RECONOCIMIENTO INSTITUCIONAL',
            default                  => 'RECONOCIMIENTO',
        };
        $subtituloTipoDoc = match ($codigoTipoDoc) {
            'PASE_DIRECTO_ITNN' => 'Acreditación de Ingreso Directo a Educación Superior Tecnológica · ITNN',
            'CARTA_ACEPTACION'  => 'Pase Oficial de Participación — Fase 1 Virtual · Reto Iguana',
            'DIPLOMA_GANADOR'   => 'Galardón Oficial de Mérito Académico · Olimpiada Reto Iguana',
            default             => 'Reconocimiento Oficial de Participación Académica',
        };

        $bloquesDiseno = $disenoService->obtenerBloques((string) ($plantillaCfg?->codigo_plantilla ?? $codigoPlantillaDoc));
        $orientacionDoc = strtoupper((string) ($plantillaCfg?->orientacion ?? 'VERTICAL'));
        $paperOrientation = $orientacionDoc === 'HORIZONTAL' ? 'landscape' : 'portrait';
        $qrFinalBase64 = ($plantillaCfg && (int) ($plantillaCfg->incluye_codigo_qr ?? 1) === 0) ? '' : $qrBase64;

        $disenoDocumento = null;
        if (! empty($plantillaCfg?->diseno_documento_json)) {
            $rawDocDiseno = json_decode((string) $plantillaCfg->diseno_documento_json, true);
            if (is_array($rawDocDiseno) && ! empty($rawDocDiseno['capas'])) {
                $normDocDiseno = $disenoService->normalizarDisenoDocumento($rawDocDiseno, (array) $plantillaCfg);
                $disenoDocumento = $disenoService->prepararCapasParaRender($normDocDiseno, [
                    'NOMBRE_ALUMNO'         => $nombreAlumno,
                    'CURP'                  => $curpVisual,
                    'PLANTEL'               => $nombrePlantel,
                    'SUBSISTEMA'            => $doc?->nombre_subsistema_plantel ?? ($plantel?->nombre_subsistema ?? 'Educación Media Superior'),
                    'EJE_TEMATICO'          => 'Ejes Oficiales de Conocimiento',
                    'CONVOCATORIA'          => $convocatoria?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana',
                    'FOLIO'                 => $folioHexDocumento,
                    'FECHA_EMISION'         => $fechaExpedicion,
                    'DIRECTOR_NOMBRE'       => $nombreDirector,
                    'DIRECTOR_CARGO'        => $cargoDirector,
                    'FIRMA_DIRECTOR_BASE64' => $firmaDirectorBase64,
                    'QR_BASE64'             => $qrFinalBase64,
                ], true);
            }
        }

        $datos = [
            'folio'                 => $folioHexDocumento,
            'folioAsciiHex'         => $folioAsciiHex,
            'folioUrlHex'           => $folioUrlHex,
            'urlVerificacionHex'    => $urlVerificacionHex,
            'folioParticipanteHex'  => $folioParticipanteHex,
            'esPaseDirecto'         => $esPaseDirecto,
            'codigoTipoDoc'         => $codigoTipoDoc,
            'tituloDocumento'       => $plantillaCfg?->nombre_plantilla ?: $tituloPrincipalDoc,
            'subtituloTipoDoc'      => $subtituloTipoDoc,
            'nombreAlumno'          => $nombreAlumno,
            'curp'                  => $curpVisual,
            'curpRaw'               => $curp,
            'tipoDestinatario'      => $doc?->tipo_destinatario ?? 'ALUMNO',
            'nombrePlantel'         => $nombrePlantel,
            'clavePlantel'          => $clavePlantel,
            'subsistemaPlantel'     => $doc?->nombre_subsistema_plantel ?? ($plantel?->nombre_subsistema ?? 'Educación Media Superior'),
            'municipioPlantel'      => $municipioPlantel,
            'numeroLibro'           => (int) ($doc?->numero_libro ?? ($convocatoria?->anio ?? 2027)),
            'numeroHoja'            => (int) ($doc?->numero_hoja ?? 1),
            'numeroRegistroHoja'    => (int) ($doc?->numero_registro_hoja ?? 1),
            'faseEvento'            => $doc?->fase_premiacion ?? 'FASE_1',
            'selloHash'             => $selloHash,
            'fechaExpedicion'       => $fechaExpedicion,
            'qrBase64'              => $qrFinalBase64,
            'logoTecnmBase64'       => $logoTecnmBase64,
            'logoItnnBase64'        => $logoItnnBase64,
            'logoRetoBase64'        => $logoRetoBase64,
            'logoPlantelBase64'     => $logoPlantelBase64,
            'fondoPlantillaBase64'      => $fondoPlantillaBase64,
            'encabezadoPlantillaBase64' => $encabezadoPlantillaBase64,
            'piePlantillaBase64'        => $piePlantillaBase64,
            'prefijoParticipante'   => $prefijoParticipante,
            'firmaDirectorBase64'   => $firmaDirectorBase64,
            'nombreDirector'        => $nombreDirector,
            'cargoDirector'         => $cargoDirector,
            'fotoAlumnoBase64'      => $fotoAlumnoBase64,
            'nombreConvocatoria'    => $convocatoria?->nombre ?? 'Olimpiada Regional del Conocimiento Reto Iguana',
            'domicilioItnn'         => trim(($perfilItnn?->calle ?? 'Carretera Ruiz - San Pedro') . ' ' . ($perfilItnn?->numero_exterior ?? 'Km 3.5') . ', ' . ($perfilItnn?->municipio ?? 'Ruiz') . ', ' . ($perfilItnn?->estado ?? 'Nayarit') . ' · C.P. ' . ($perfilItnn?->codigo_postal ?? '63600')),
            'telefonoItnn'          => $perfilItnn?->telefono_principal ?? '319 233 0440',
            'correoItnn'            => $perfilItnn?->correo_institucional ?? 'contacto@nortenayarit.tecnm.mx',
            'sitioWebItnn'          => $perfilItnn?->sitio_web ?? 'https://nortenayarit.tecnm.mx',
            'encabezadoTexto'       => $plantillaCfg?->texto_introductorio ?: ($esPaseDirecto
                ? 'EL TECNOLÓGICO NACIONAL DE MÉXICO A TRAVÉS DEL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT EXPIDE EL PRESENTE'
                : ($doc?->texto_introductorio ?? 'EL INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT OTORGA EL PRESENTE')),
            'cuerpoTexto'           => $plantillaCfg?->texto_motivo ?: ($esPaseDirecto
                ? 'Por su sobresaliente desempeño y mérito académico acreditado en los Ejes de Conocimiento Oficiales del certamen, otorgándole el beneficio institucional de ingreso directo sin examen de admisión a los programas de educación superior del Instituto Tecnológico del Norte de Nayarit, representando con honor a su institución de procedencia:'
                : ($doc?->texto_motivo ?? 'Por su comprometida y destacada participación académica representando dignamente a la institución de Educación Media Superior:')),
            'piePaginaTexto'        => $plantillaCfg?->texto_legal_acreditacion ?: ($doc?->texto_legal_acreditacion ?? null),
            'nombreFirmante2'       => $plantillaCfg?->nombre_firmante_2 ?: ($doc?->nombre_firmante_2 ?? null),
            'cargoFirmante2'        => $plantillaCfg?->cargo_firmante_2 ?: ($doc?->cargo_firmante_2 ?? null),
            'colorPrincipal'        => $plantillaCfg?->color_texto_principal ?: '#0d1b33',
            'colorAcento'           => $plantillaCfg?->color_texto_acento ?: ($doc?->color_texto_acento ?? '#bc955c'),
            'fuenteFamilia'         => $plantillaCfg?->fuente_familia ?: 'Helvetica, Arial, sans-serif',
            'orientacionDocumento'  => $orientacionDoc,
            'bloquesDiseno'         => $bloquesDiseno,
            'disenoDocumento'       => $disenoDocumento,
        ];

        // SPEC-036: Priorizar SIEMPRE la plantilla oficial activa diseñada en Estudio Visual v3.4 (`vw_doc_plantillas`)
        // Garantiza paridad 1:1 (sin fondos inventados, 1 sola hoja exacta y diseño editable desde el Estudio).
        $tiposStudioV34 = match ($codigoTipoDoc) {
            'CARTA_ACEPTACION'       => ['CARTA_ACEPTACION'],
            'PASE_DIRECTO_ITNN'      => ['PASE_DIRECTO_ITNN'],
            'DIPLOMA_GANADOR'        => ['PREMIO_GENERAL', 'PREMIO_SUBSISTEMA', 'PREMIO_PLANTEL'],
            'CONSTANCIA_ASESOR'      => ['CONSTANCIA_ASESOR'],
            'RECONOCIMIENTO_PLANTEL' => ['PREMIO_PLANTEL', 'CONSTANCIA_PARTICIPANTE'],
            default                  => ['CONSTANCIA_PARTICIPANTE'],
        };

        $plantillaStudioV34 = DB::table('vw_doc_plantillas')
            ->whereIn('codigo_tipo_documento', $tiposStudioV34)
            ->where('estado_codigo', 'ACTIVA')
            ->orderByDesc('updated_at')
            ->first();

        if ($plantillaStudioV34) {
            $hydratorV34 = app(\App\Domains\Reconocimientos\Services\DynamicTokenHydratorService::class);
            $renderV34 = app(\App\Domains\Reconocimientos\Services\DocumentRenderService::class);
            $drmV34 = app(\App\Domains\Reconocimientos\Services\DrmPasswordService::class);

            $datosV34 = $hydratorV34->obtenerDatosEstudianteReal($curp);
            $datosV34['destinatario']['nombre_completo'] = $nombreAlumno;
            $datosV34['destinatario']['curp'] = $curpVisual;
            $datosV34['destinatario']['prefijo_genero'] = $prefijoParticipante;
            $datosV34['destinatario']['tipo'] = (string) ($datos['tipoDestinatario'] ?? 'ALUMNO');
            $datosV34['participante']['nombre'] = $nombreAlumno;
            $datosV34['participante']['curp'] = $curpVisual;
            $datosV34['plantel']['nombre_oficial'] = $nombrePlantel;
            $datosV34['plantel']['nombre'] = $nombrePlantel;
            $datosV34['plantel']['cct'] = $clavePlantel;
            $datosV34['plantel']['clave'] = $clavePlantel;
            $datosV34['plantel']['subsistema'] = (string) ($datos['subsistemaPlantel'] ?? 'Educación Media Superior');
            $datosV34['plantel']['municipio'] = $municipioPlantel;
            $datosV34['registro']['folio_principal'] = $folioHexDocumento;
            $datosV34['registro']['folio_participante'] = $folioParticipanteHex;
            $datosV34['registro']['codigo_corto_qr'] = $folioUrlHex;
            $datosV34['registro']['url_verificacion_qr'] = $urlVerificacionHex;
            $datosV34['registro']['qr_png_base64'] = $qrFinalBase64;
            $datosV34['registro']['libro'] = (string) $datos['numeroLibro'];
            $datosV34['registro']['hoja'] = str_pad((string) $datos['numeroHoja'], 3, '0', STR_PAD_LEFT);
            $datosV34['registro']['numero_registro'] = str_pad((string) $datos['numeroRegistroHoja'], 2, '0', STR_PAD_LEFT);
            $datosV34['registro']['fecha_emision'] = $fechaExpedicion;
            $datosV34['registro']['sello_corto'] = substr((string) $selloHash, 0, 12) . '...' . substr((string) $selloHash, -8);
            $datosV34['registro']['fase'] = str_replace('_', ' ', (string) ($datos['faseEvento'] ?? 'FASE 1'));
            $datosV34['institucion']['director_nombre'] = $nombreDirector;
            $datosV34['institucion']['director_cargo'] = $cargoDirector;
            $datosV34['institucion']['director_firma_base64'] = $firmaDirectorBase64;
            $datosV34['documento']['asunto'] = (string) ($plantillaStudioV34->titulo ?: $tituloPrincipalDoc);
            $datosV34['documento']['lugar_y_fecha'] = 'Ruiz, Nayarit, a ' . $fechaExpedicion;
            $datosV34['eje']['nombre'] = $datosV34['eje']['nombre'] ?: 'Ciencias Básicas Oficiales';

            $ownerPassV34 = $drmV34->descifrarClave((string) ($plantillaStudioV34->drm_owner_password_enc ?? ''));
            $pdfV34 = $renderV34->renderizarPdfProtegido((array) $plantillaStudioV34, $datosV34, $ownerPassV34, false);
            $datos['plantilla_v34_id'] = (string) $plantillaStudioV34->id;
            $datos['plantilla_v34_titulo'] = (string) ($plantillaStudioV34->titulo ?? '');

            return [
                'folio'         => $folioHexDocumento,
                'datos'         => $datos,
                'pdfBytes'      => $pdfV34['bytes'],
                'nombreArchivo' => "Documento_Oficial_{$folioHexDocumento}.pdf",
            ];
        }

        $pdfBytes = $disenoService->renderizarPdfProtegido('dashboard.reconocimiento_carta_pdf', $datos, $paperOrientation, $folioHexDocumento);

        return [
            'folio'         => $folioHexDocumento,
            'datos'         => $datos,
            'pdfBytes'      => $pdfBytes,
            'nombreArchivo' => "Documento_Oficial_{$folioHexDocumento}.pdf",
        ];
    }

    /**
     * Descarga el documento oficial seleccionado en formato estándar Tamaño Carta.
     */
    public function descargarPdfCarta(string $folio)
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        $preparado = $this->prepararDocumentoPdf($folio, $user);

        return response($preparado['pdfBytes'], 200, [
            'Content-Type'        => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="' . $preparado['nombreArchivo'] . '"',
        ]);
    }

    /**
     * Envía por correo electrónico el documento oficial elegido por el estudiante (con logos ITNN y del evento y PDF adjunto).
     */
    public function enviarDocumentoPorCorreo(Request $request): JsonResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (! $user) {
            return response()->json(['success' => false, 'message' => 'Sesión no autenticada.'], 401);
        }

        $validator = Validator::make($request->all(), [
            'folio'          => ['required', 'string', 'max:80'],
            'correo_destino' => ['nullable', 'email', 'max:160'],
        ], [
            'folio.required'       => 'Selecciona el documento oficial que deseas enviar.',
            'correo_destino.email' => 'Ingresa una dirección de correo electrónico válida.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
            ], 422);
        }

        $folioReq = trim((string) $request->input('folio'));
        $correoDestino = trim((string) ($request->input('correo_destino') ?: ($user->correo_acceso ?? $user->email ?? '')));
        if ($correoDestino === '' || ! filter_var($correoDestino, FILTER_VALIDATE_EMAIL)) {
            return response()->json([
                'success' => false,
                'message' => 'Tu cuenta no tiene un correo electrónico válido configurado. Escribe el correo donde deseas recibir el documento.',
            ], 422);
        }

        $preparado = $this->prepararDocumentoPdf($folioReq, $user);
        $datos = $preparado['datos'];
        $rol = app(\App\Services\Rbac\RbacAutorizacionService::class)->obtenerRolEfectivo($user);

        if ($rol === 'ALUM' && strtoupper((string) ($datos['curpRaw'] ?? '')) !== strtoupper((string) $user->curp)) {
            return response()->json([
                'success' => false,
                'message' => 'No tienes autorización para enviar documentos pertenecientes a otro estudiante.',
            ], 403);
        }

        try {
            Mail::to($correoDestino)->send(new EnvioDocumentoOficialAlumnoMailable($datos, $preparado['pdfBytes']));

            return response()->json([
                'success'        => true,
                'folio'          => $preparado['folio'],
                'correo_destino' => $correoDestino,
                'message'        => "Tu documento oficial ({$preparado['folio']}) fue enviado exitosamente a {$correoDestino} con los logotipos oficiales y el PDF adjunto.",
            ]);
        } catch (\Throwable $e) {
            Log::warning('Fallo el envio de documento oficial por correo: ' . $e->getMessage(), [
                'folio' => $preparado['folio'],
                'correo_destino' => $correoDestino,
            ]);

            return response()->json([
                'success' => false,
                'message' => 'No fue posible completar el envío de correo en este momento. Puedes descargar el PDF directamente desde este panel.',
            ], 500);
        }
    }

    /**
     * Consulta pública de autenticidad de constancias y reconocimientos por Folio Digital en el Libro Maestro (PLA-101).
     * Retorna metadatos oficiales: Libro, Hoja, Registro, Destinatario, Distinción, Sello Digital y QR con logo.
     */
    public function consultarFolioLibroMaestro(Request $request): JsonResponse
    {
        $folio = trim((string) ($request->query('folio') ?: $request->input('folio')));
        if ($folio === '') {
            return response()->json([
                'success' => false,
                'message' => 'Debes proporcionar un Folio Digital válido.',
            ], 422);
        }

        $folioService = app(\App\Services\FolioHexadecimalService::class);
        $variantes = $folioService->obtenerVariantesBusqueda($folio);

        $documento = DB::table('vw_documentos_expedidos_detalle')
            ->whereIn('folio_documento', $variantes)
            ->first();

        if (!$documento) {
            return response()->json([
                'success' => false,
                'message' => "El Folio Digital '{$folio}' no se encuentra registrado en el Libro Maestro institucional.",
            ], 404);
        }

        $user = Auth::guard('web')->user() ?? auth('api')->user();
        $curpRaw = (string) ($documento->curp_destinatario ?? '');
        $puedeVerCurpCompleta = $user && (
            strtoupper((string) $user->curp) === strtoupper($curpRaw)
            || app(\App\Services\Rbac\RbacAutorizacionService::class)->obtenerRolEfectivo($user) !== 'ALUM'
        );
        $curpProtegida = $puedeVerCurpCompleta
            ? $curpRaw
            : (strlen($curpRaw) >= 8 ? substr($curpRaw, 0, 4) . '**********' . substr($curpRaw, -4) : '**********');

        return response()->json([
            'success'   => true,
            'autentico' => true,
            'documento' => [
                'folio'                      => $documento->folio_documento,
                'folio_estandar'             => $folioService->formatearDualidad($documento->folio_documento)['folio_estandar'],
                'folio_ascii_hex'            => $folioService->formatearDualidad($documento->folio_documento)['folio_ascii_hex'],
                'folio_participante_hex'     => $documento->folio_registro_participante ?? ('RI27-' . strtoupper(substr(md5(($curpRaw ?: $documento->folio_documento) . '|RI27'), 0, 8))),
                'mascara_dual'               => $folioService->formatearDualidad($documento->folio_documento),
                'tipo_certificacion'         => $documento->nombre_tipo_documento ?? 'Reconocimiento Oficial',
                'categoria'                  => $documento->categoria_documento ?? 'PARTICIPACION',
                'evento'                     => $documento->nombre_convocatoria ?? 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
                'codigo_convocatoria'        => $documento->codigo_convocatoria ?? 'CONV2027',
                'destinatario'               => $documento->nombre_impreso_destinatario,
                'tipo_destinatario'          => $documento->tipo_destinatario,
                'curp_destinatario'          => $curpProtegida,
                'distincion'                 => $documento->texto_distincion,
                'plantel'                    => $documento->nombre_plantel_destinatario ?? 'Sede Anfitriona ITNN',
                'clave_plantel'              => $documento->clave_plantel_destinatario ?? '18DIT0005W',
                'subsistema'                 => $documento->nombre_subsistema_plantel ?? 'Educación Media Superior',
                'libro_maestro'              => [
                    'numero_libro'     => (int) ($documento->numero_libro ?? 2027),
                    'numero_hoja'      => (int) ($documento->numero_hoja ?? 1),
                    'numero_registro'  => (int) ($documento->numero_registro_hoja ?? 1),
                    'consecutivo'      => (int) ($documento->numero_registro_consecutivo ?? 1),
                    'regla_paginacion' => 'Exactamente 25 registros por Hoja de Libro Oficial',
                ],
                'fase_premiacion'            => $documento->fase_premiacion,
                'lugar_obtenido'             => $documento->lugar_obtenido,
                'sello_digital_hash'         => $documento->sello_digital_hash,
                'fecha_expedicion'           => $documento->fecha_expedicion,
                'autoridades'                => [
                    'director_general'      => $documento->nombre_firmante_1 ?? 'M.C. Dirección General ITNN',
                    'cargo_director'         => $documento->cargo_firmante_1 ?? 'Director General del ITNN',
                    'coordinador_evaluador' => $documento->nombre_firmante_2 ?? 'Dr. Coordinación Académica',
                    'cargo_coordinador'     => $documento->cargo_firmante_2 ?? 'Presidente del Comité Evaluador',
                ],
                'qr_url'                     => url('/reconocimiento/qr/' . $documento->folio_documento),
                'pdf_url'                    => url('/reconocimiento/pdf/' . $documento->folio_documento),
                'verificacion_url'           => url('/verificar-documento/' . $documento->folio_documento),
            ]
        ]);
    }
}
