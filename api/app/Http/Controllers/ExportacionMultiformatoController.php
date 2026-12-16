<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Services\ExportacionAnaliticaService;
use App\Services\Rbac\RbacAutorizacionService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportacionMultiformatoController extends Controller
{
    public function __construct(
        protected ExportacionAnaliticaService $exportService,
        protected RbacAutorizacionService $rbacService
    ) {}

    /**
     * Exporta datos tabulares de cualquier módulo a 4 formatos: xlsx, csv, pdf, docx
     */
    public function exportar(Request $request, string $modulo): Response|StreamedResponse
    {
        $user = Auth::guard('web')->user() ?? auth('api')->user();
        if (!$user) {
            abort(401, 'No autorizado para exportar reportes.');
        }

        $rolCanonico = $this->rbacService->normalizarRolCanonico((string) ($user->codigo_rol ?? 'ALUM'));
        if ($rolCanonico === 'ALUM') {
            abort(403, 'Acceso denegado: los alumnos sustentantes no pueden exportar padrones institucionales.');
        }

        $rolesPermitidos = ['SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'DIR_EMS', 'COORD_EMS', 'DOC_EVAL', 'DOC_ORIENT', 'DOC_EMS'];
        if (!in_array($rolCanonico, $rolesPermitidos, true)) {
            abort(403, 'Rol no autorizado para exportar padrones o reportes.');
        }

        $formato = strtolower((string) ($request->query('formato') ?: 'csv'));
        $clavePlantel = trim((string) ($user->clave_plantel_asignada ?? ''));
        $esAmbitoGlobal = in_array($rolCanonico, ['SUPER_ADMIN', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD'], true);

        if (!$esAmbitoGlobal && $clavePlantel === '') {
            abort(403, 'Acceso denegado: tu cuenta no tiene un plantel EMS asignado para delimitar la exportación.');
        }

        return match ($modulo) {
            'docentes'               => $this->exportarDocentes($formato, $clavePlantel, $esAmbitoGlobal),
            'estudiantes'            => $this->exportarEstudiantes($formato, $clavePlantel, $esAmbitoGlobal),
            'resultados'             => $this->exportarResultados($formato, $clavePlantel, $esAmbitoGlobal),
            'libro-maestro'          => $this->exportarLibroMaestro($formato, $esAmbitoGlobal),
            'estado-situacional'     => $this->exportarEstadoSituacional($request, $user, $formato, $clavePlantel, $esAmbitoGlobal),
            'psicometrico-vocacional'=> $this->exportarPsicometricoVocacional($user, $formato, $clavePlantel, $esAmbitoGlobal),
            'por-eje'                => $this->exportarPorEje($formato),
            'fortalezas-debilidades' => $this->exportarFortalezasDebilidades($formato, $user),
            'subsistemas'            => $this->exportarSubsistemas($formato),
            'participacion'          => $this->exportarSubsistemas($formato, 'Reporte Regional de Participación por Subsistema'),
            'participacion-plantel'  => $this->exportarParticipacionPlantel($formato, $clavePlantel, $esAmbitoGlobal),
            'avance-evaluaciones'    => $this->exportarAvanceEvaluaciones($formato),
            'emision-documentos'     => $this->exportarEmisionDocumentos($formato, $clavePlantel, $esAmbitoGlobal),
            'integridad-datos'       => $this->exportarIntegridadDatos($formato, $esAmbitoGlobal),
            'reporte-pedagogico'     => $this->exportarReportePedagogico($formato, $clavePlantel, $esAmbitoGlobal, $user),
            'conversion'             => $this->exportarConversionVocacional($formato, $clavePlantel, $esAmbitoGlobal),
            default                  => abort(404, 'Módulo de exportación no reconocido.'),
        };
    }

    private function exportarEstadoSituacional(Request $request, \App\Models\User $user, string $formato, ?string $clavePlantel, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        $srv = app(\App\Services\ResultadosInstitucionalesService::class);
        $modoReq = $esAmbitoGlobal ? (string) $request->query('modo', '') : 'plantel';
        $subReq = $esAmbitoGlobal ? $request->query('subsistema') : null;
        $plantelReq = $esAmbitoGlobal ? $request->query('plantel') : $clavePlantel;
        $comparar = $esAmbitoGlobal ? [
            'sub_a'     => $request->query('sub_a'),
            'sub_b'     => $request->query('sub_b'),
            'plantel_a' => $request->query('plantel_a'),
            'plantel_b' => $request->query('plantel_b'),
        ] : [];

        $estado = $srv->obtenerEstadoSituacionalPlantel(
            $user,
            is_string($plantelReq) ? $plantelReq : null,
            $modoReq !== '' ? $modoReq : null,
            is_string($subReq) ? $subReq : null,
            $comparar
        );
        $modoActivo = (string) ($estado['modo'] ?? 'plantel');
        $diag = $srv->obtenerDiagnosticoIntegralAcademicoYVocacional($user, $modoActivo === 'plantel' ? ($estado['plantel']['clave_plantel'] ?? null) : null);

        $encabezados = ['Bloque / Indicador', 'Valor Observado', 'Detalle Estratégico'];
        $filas = [
            ['Alcance Evaluado', $estado['plantel']['nombre'] ?? 'ITNN', ($estado['plantel']['clave_plantel'] ?? '') . ' · ' . ($estado['plantel']['subsistema'] ?? 'EMS')],
            ['Planteles Participantes en Alcance', (int) ($estado['kpis']['planteles_alcance'] ?? 1), 'Convocatoria ' . ($estado['plantel']['codigo_convocatoria'] ?? '')],
            ['Estudiantes Inscritos', (int) ($estado['kpis']['alumnos_inscritos'] ?? 0), 'Matrícula acreditada'],
            ['Misión Instinto Iniciados', (int) ($estado['kpis']['mision_iniciados'] ?? 0), ($estado['kpis']['tasa_participacion_pct'] ?? 0) . '% participación vocacional'],
            ['Exámenes Finalizados', (int) ($estado['kpis']['examenes_fase1_fin'] ?? 0) . ' / ' . (int) ($estado['kpis']['examenes_fase1_asign'] ?? 0), 'Aprovechamiento: ' . ($estado['kpis']['promedio_aciertos'] ?? 0) . ' / 100 (' . ($estado['kpis']['tasa_evaluacion_pct'] ?? 0) . '%)'],
            ['Reactivos Aprobados', (int) ($estado['kpis']['reactivos_aprobados'] ?? 0) . ' / ' . (int) ($estado['kpis']['reactivos_aportados'] ?? 0), 'Aportación docente en el alcance'],
        ];

        if (in_array($modoActivo, ['global', 'subsistema', 'comparativo'], true)) {
            foreach ($estado['comparativa_subsistemas']['lista'] ?? [] as $subRow) {
                $filas[] = [
                    'Subsistema · ' . ($subRow['subsistema'] ?? ''),
                    ($subRow['planteles_activos'] ?? 0) . ' planteles · ' . ($subRow['alumnos'] ?? 0) . ' alumnos',
                    'Exámenes: ' . ($subRow['examenes_finalizados'] ?? 0) . '/' . ($subRow['examenes_asignados'] ?? 0) . ' · Promedio: ' . ($subRow['promedio'] ?? 0) . ' pts',
                ];
            }
        }
        if ($modoActivo === 'comparativo' || $modoActivo === 'subsistema') {
            foreach ($estado['planteles_alcance'] ?? [] as $plRow) {
                $filas[] = [
                    'Plantel · ' . ($plRow['clave_plantel'] ?? ''),
                    ($plRow['nombre_plantel'] ?? '') . ' (' . ($plRow['siglas_subsistema'] ?? '') . ')',
                    ($plRow['alumnos_inscritos'] ?? 0) . ' alumnos · Exámenes: ' . ($plRow['examenes_finalizados'] ?? 0) . '/' . ($plRow['examenes_asignados'] ?? 0) . ' · Promedio: ' . ($plRow['promedio_calificacion'] ?? 0) . ' pts',
                ];
            }
        }

        foreach ($estado['macroareas'] ?? [] as $ma) {
            $filas[] = ['Preferencia Vocacional', ($ma['nombre'] ?? '') . ' (' . ($ma['porcentaje'] ?? 0) . '%)', ($ma['total_estudiantes'] ?? 0) . ' participantes'];
        }
        foreach ($estado['preguntas_estrategicas'] ?? [] as $pe) {
            $filas[] = [$pe['pregunta'] ?? 'Pregunta', $pe['estado'] ?? 'info', $pe['respuesta'] ?? ''];
        }

        $tituloEtiqueta = match ($modoActivo) {
            'global'      => 'Panorama Global Participantes',
            'subsistema'  => 'Subsistema ' . ($estado['subsistema_actual']['siglas_subsistema'] ?? ''),
            'comparativo' => 'Comparativo Subsistemas y Planteles',
            default       => (string) ($estado['plantel']['clave_plantel'] ?? 'ITNN'),
        };

        return $this->exportService->exportarPorFormato(
            $formato,
            'Estado Situacional y Diagnóstico Estratégico — ' . $tituloEtiqueta,
            $encabezados,
            $filas,
            $diag['respuestas_clave'] ?? []
        );
    }

    private function exportarPsicometricoVocacional(\App\Models\User $user, string $formato, ?string $clavePlantel, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        $srv = app(\App\Services\ResultadosInstitucionalesService::class);
        $rows = $srv->obtenerEvaluacionesIqVocacional($user, $esAmbitoGlobal ? null : $clavePlantel);
        $analitica = $srv->construirAnaliticaPsicometricaVocacional($rows);

        $encabezados = ['CURP', 'Estudiante', 'Plantel EMS', 'Subsistema', 'Género', 'Evaluación', 'Resultado / Perfil', 'Preferencia de Estudio'];
        $filas = [];
        foreach (array_slice($rows, 0, 1000) as $r) {
            $esIq = ! empty($r['es_iq']);
            $ci = $r['ci_normalizado'] ?? null;
            $resultado = $esIq
                ? ($ci !== null ? "Índice ~{$ci}" : 'Sin cálculo')
                : (string) ($r['area_primaria_nombre'] ?? 'Perfil Vocacional');
            $filas[] = [
                (string) ($r['curp_alumno'] ?? ''),
                (string) ($r['nombre_completo'] ?? $r['nombre_alumno'] ?? ''),
                (string) ($r['nombre_plantel'] ?? $r['clave_plantel'] ?? ''),
                (string) ($r['siglas_subsistema'] ?? 'EMS'),
                (string) ($r['genero_etiqueta'] ?? 'Sin especificar'),
                (string) ($r['tipo_etiqueta'] ?? 'Vocacional'),
                $resultado,
                (string) ($r['macro_area_preferida'] ?? ''),
            ];
        }

        $resumenExtra = array_values(array_map(
            static fn (string $k, string $v): array => ['Hallazgo Vocacional EMS', $k, $v],
            ['Preferencia dominante', 'Subsistema líder', 'Capacidad lógica'],
            [
                (string) ($analitica['interpretacion']['preferencia_dominante'] ?? ''),
                (string) ($analitica['interpretacion']['fortaleza_subsistema'] ?? ''),
                (string) ($analitica['interpretacion']['capacidad_resolucion'] ?? ''),
            ]
        ));

        return $this->exportService->exportarPorFormato($formato, 'Diagnóstico Psicométrico y Analítica Vocacional EMS', $encabezados, $filas, $resumenExtra);
    }

    private function exportarPorEje(string $formato): Response|StreamedResponse
    {
        $rows = DB::table('vw_analitica_por_eje')->orderByDesc('promedio_calificacion')->get();
        $encabezados = ['Código Eje', 'Eje Temático', 'Sustentantes Inscritos', 'Exámenes Finalizados', 'Índice de Aprovechamiento Promedio'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->codigo_eje,
                $r->nombre_eje,
                (int) ($r->total_inscritos ?? 0),
                (int) ($r->examenes_finalizados ?? 0),
                number_format((float) ($r->promedio_calificacion ?? 0), 2) . ' / 100',
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Aprovechamiento Académico por Eje Temático', $encabezados, $filas);
    }

    private function exportarFortalezasDebilidades(string $formato, \App\Models\User $user): Response|StreamedResponse
    {
        $diag = app(\App\Services\ResultadosInstitucionalesService::class)->obtenerDiagnosticoIntegralAcademicoYVocacional($user);
        $rows = DB::table('vw_metricas_reactivos_detalladas')->orderByDesc('tasa_error_pct')->limit(500)->get();

        $encabezados = ['Clave Reactivo', 'Eje', 'Asignatura', 'Aplicaciones', 'Errores', 'Tasa Error (%)', 'Tasa Éxito (%)', 'Clasificación'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->clave_reactivo,
                $r->nombre_eje,
                $r->nombre_asignatura,
                (int) ($r->total_aplicaciones ?? 0),
                (int) ($r->total_errores ?? 0),
                number_format((float) ($r->tasa_error_pct ?? 0), 1) . '%',
                number_format((float) ($r->tasa_exito_pct ?? 0), 1) . '%',
                !empty($r->es_critico) ? 'Área Débil (Crítico >= 75% error)' : ((float) ($r->tasa_exito_pct ?? 0) >= 75.0 ? 'Fortaleza Académica' : 'Desempeño Estándar'),
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Diagnóstico de Fortalezas y Áreas Débiles Académicas', $encabezados, $filas, $diag['respuestas_clave'] ?? []);
    }

    private function exportarSubsistemas(string $formato, string $titulo = 'Análisis Comparativo por Subsistema EMS'): Response|StreamedResponse
    {
        $rows = DB::table('vw_analitica_por_subsistema')->orderByDesc('alumnos_inscritos')->get();
        $encabezados = ['Subsistema', 'Nombre Subsistema', 'Planteles Activos', 'Alumnos Inscritos', 'Exámenes Finalizados', 'Promedio Calificación'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->codigo_subsistema,
                $r->nombre_subsistema ?? $r->codigo_subsistema,
                (int) ($r->planteles_activos ?? 0),
                (int) ($r->alumnos_inscritos ?? 0),
                (int) ($r->examenes_finalizados ?? 0),
                number_format((float) ($r->promedio_calificacion ?? 0), 2),
            ];
        }

        return $this->exportService->exportarPorFormato($formato, $titulo, $encabezados, $filas);
    }

    private function exportarConversionVocacional(string $formato, ?string $clavePlantel, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        $q = DB::table('vw_estado_situacional_macroareas_plantel')
            ->select('clave_macro_area', 'nombre_macro_area', DB::raw('SUM(total_estudiantes) as total_estudiantes'))
            ->groupBy('clave_macro_area', 'nombre_macro_area')
            ->orderByDesc('total_estudiantes');
        if (!$esAmbitoGlobal && $clavePlantel) {
            $q->where('clave_plantel', $clavePlantel);
        }
        $rows = $q->get();
        $encabezados = ['Clave Área', 'Área Universal del Conocimiento', 'Estudiantes con Preferencia'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [$r->clave_macro_area, $r->nombre_macro_area, (int) ($r->total_estudiantes ?? 0)];
        }

        return $this->exportService->exportarPorFormato($formato, 'Preferencias de Estudio por Área del Conocimiento', $encabezados, $filas);
    }

    private function exportarDocentes(string $formato, ?string $clavePlantel, bool $esSuperAdmin): Response|StreamedResponse
    {
        $query = DB::table('vw_docentes_evaluadores_detalle');
        if (!$esSuperAdmin && $clavePlantel) {
            $query->where('clave_plantel', $clavePlantel);
        }

        $registros = $query->get();
        $encabezados = ['CURP', 'Nombre Completo', 'Correo Institucional', 'Teléfono', 'Especialidad', 'Función', 'Clave Plantel'];
        $filas = [];

        foreach ($registros as $r) {
            $filas[] = [
                'curp'        => $r->curp_docente ?? $r->curp ?? '',
                'nombre'      => $r->nombre_completo ?? $r->nombre_docente ?? '',
                'correo'      => $r->correo_electronico ?? $r->correo_contacto ?? '',
                'telefono'    => $r->telefono ?? '',
                'especialidad'=> $r->especialidad ?? 'Ciencias Básicas',
                'funcion'     => !empty($r->es_evaluador_acreditado) ? 'Evaluador Acreditado' : 'Coordinador de Plantel',
                'plantel'     => $r->clave_plantel ?? $clavePlantel ?? '',
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Padrón de Docentes y Evaluadores', $encabezados, $filas);
    }

    private function exportarEstudiantes(string $formato, ?string $clavePlantel, bool $esSuperAdmin): Response|StreamedResponse
    {
        $query = DB::table('vw_alumnos_perfil');
        if (!$esSuperAdmin && $clavePlantel) {
            $query->where('clave_plantel_actual', $clavePlantel);
        }

        $registros = $query->take(1000)->get();
        $encabezados = ['CURP', 'Nombre Completo', 'Matrícula EMS', 'Semestre', 'Plantel EMS', 'Municipio'];
        $filas = [];

        foreach ($registros as $r) {
            $filas[] = [
                'curp'      => $r->curp,
                'nombre'    => trim(($r->nombre ?? '') . ' ' . ($r->primer_apellido ?? '') . ' ' . ($r->segundo_apellido ?? '')),
                'matricula' => $r->numero_control_ems ?? 'S/N',
                'semestre'  => $r->semestre ? "{$r->semestre}º Sem" : 'N/A',
                'plantel'   => $r->clave_plantel_actual ?? '',
                'municipio' => $r->nombre_municipio ?? '',
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Padrón de Alumnos Sustentantes', $encabezados, $filas);
    }

    private function exportarResultados(string $formato, ?string $clavePlantel, bool $esSuperAdmin): Response|StreamedResponse
    {
        $query = DB::table('vw_resultados_alumnos_detalle');
        if (!$esSuperAdmin && $clavePlantel) {
            $query->where('clave_plantel', $clavePlantel);
        }

        $registros = $query->take(1000)->get();
        $encabezados = ['Folio Examen', 'Alumno', 'Plantel', 'Eje STEM', 'Puntaje', 'Aciertos', 'Estatus'];
        $filas = [];

        foreach ($registros as $r) {
            $filas[] = [
                'folio'    => $r->folio_examen ?? '',
                'alumno'   => $r->nombre_alumno ?? '',
                'plantel'  => $r->nombre_plantel ?? '',
                'eje'      => $r->codigo_eje ?? 'MAT',
                'puntaje'  => $r->puntaje_total ?? 0,
                'aciertos' => $r->total_aciertos ?? 0,
                'estatus'  => $r->codigo_estado_examen ?? 'CONCLUIDO',
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Resultados Oficiales de Examen', $encabezados, $filas);
    }

    private function exportarLibroMaestro(string $formato, bool $esSuperAdmin): Response|StreamedResponse
    {
        if (!$esSuperAdmin) {
            abort(403, 'Exclusivo para la Dirección General y Super-Admin ITNN.');
        }

        $anioLibro = (int) (DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->value('anio') ?? date('Y'));
        $registros = DB::table('vw_documentos_expedidos_detalle')->orderBy('numero_registro_consecutivo', 'asc')->get();
        $encabezados = ['Folio Digital', 'Libro', 'Hoja', 'Registro', 'Titular', 'CURP', 'Tipo Documento', 'Sello SHA-256'];
        $filas = [];

        foreach ($registros as $r) {
            $filas[] = [
                'folio'     => $r->folio_documento,
                'libro'     => $r->numero_libro ?? $anioLibro,
                'hoja'      => $r->numero_hoja ?? 1,
                'registro'  => $r->numero_registro_hoja ?? 1,
                'titular'   => $r->nombre_impreso_destinatario,
                'curp'      => $r->curp_destinatario,
                'tipo'      => $r->nombre_tipo_documento ?? 'Constancia',
                'sello'     => substr((string) ($r->sello_digital_hash ?? ''), 0, 16) . '...',
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Libro Maestro Oficial ' . $anioLibro, $encabezados, $filas);
    }

    /**
     * SPEC-022: Reporte ejecutivo de participación y avance por plantel EMS (es_sandbox = 0).
     */
    private function exportarParticipacionPlantel(string $formato, ?string $clavePlantel, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        $q = DB::table('vw_reporte_participacion_plantel')->orderByDesc('alumnos_inscritos')->orderBy('nombre_plantel');
        if (! $esAmbitoGlobal && $clavePlantel) {
            $q->where('clave_plantel', $clavePlantel);
        }
        $rows = $q->get();
        $encabezados = ['Clave Plantel', 'Plantel EMS', 'Subsistema', 'Estatus', 'Inscritos', 'Exámenes Iniciados', 'Exámenes Finalizados', '% Avance', 'Promedio'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->clave_plantel,
                $r->nombre_plantel,
                $r->nombre_subsistema,
                $r->codigo_estado_participacion,
                (int) $r->alumnos_inscritos,
                (int) $r->examenes_iniciados,
                (int) $r->examenes_finalizados,
                (float) $r->pct_avance_evaluacion . '%',
                (float) $r->promedio_calificacion,
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Participación y Cobertura por Plantel EMS (Operación Real)', $encabezados, $filas);
    }

    /**
     * SPEC-022: Reporte operativo de avance de evaluaciones por eje temático (es_sandbox = 0).
     */
    private function exportarAvanceEvaluaciones(string $formato): Response|StreamedResponse
    {
        $rows = DB::table('vw_reporte_avance_evaluaciones_y_contingencias')->orderBy('codigo_eje')->get();
        $encabezados = ['Código Eje', 'Eje Temático', 'Inscritos', 'Exámenes Iniciados', 'Exámenes Finalizados', 'Pendientes', 'Promedio'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->codigo_eje,
                $r->nombre_eje,
                (int) $r->inscritos_eje,
                (int) $r->examenes_iniciados,
                (int) $r->examenes_finalizados,
                (int) $r->examenes_pendientes,
                (float) $r->promedio_eje,
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Avance Operativo de Evaluaciones por Eje Temático', $encabezados, $filas);
    }

    /**
     * SPEC-022: Reporte consolidado de emisión de documentos oficiales y Kárdex (es_sandbox = 0).
     */
    private function exportarEmisionDocumentos(string $formato, ?string $clavePlantel, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        $q = DB::table('vw_reporte_emision_documentos_resumen')->orderByDesc('total_emitidos');
        if (! $esAmbitoGlobal && $clavePlantel) {
            $q->where('clave_plantel', $clavePlantel);
        }
        $rows = $q->get();
        $encabezados = ['Tipo Documento', 'Categoría', 'Clave Plantel', 'Plantel', 'Total Emitidos', 'Vigentes', 'Última Expedición'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->codigo_tipo_documento,
                $r->categoria_documento,
                $r->clave_plantel,
                $r->nombre_plantel,
                (int) $r->total_emitidos,
                (int) $r->total_vigentes,
                (string) ($r->ultima_expedicion ?? ''),
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Consolidado de Emisión de Documentos Oficiales y Kárdex', $encabezados, $filas);
    }

    /**
     * SPEC-022: Auditoría de integridad de información requisitada en BD (Real vs. Sandbox).
     */
    private function exportarIntegridadDatos(string $formato, bool $esAmbitoGlobal): Response|StreamedResponse
    {
        if (! $esAmbitoGlobal) {
            abort(403, 'Exclusivo para administradores y dirección ITNN.');
        }
        $rows = DB::table('vw_reporte_integridad_datos_requisitos')->get();
        $encabezados = ['Código Requisito', 'Entidad Requisitada', 'Registros Reales', 'Registros Sandbox', 'Mínimo Requerido', 'Estatus'];
        $filas = [];
        foreach ($rows as $r) {
            $filas[] = [
                $r->codigo_requisito,
                $r->etiqueta,
                (int) $r->total_real,
                (int) $r->total_sandbox,
                (int) $r->requisito_minimo,
                $r->estatus_requisito,
            ];
        }

        return $this->exportService->exportarPorFormato($formato, 'Verificación de Integridad de Datos Requisitados (Real vs. Sandbox)', $encabezados, $filas);
    }

    /**
     * SPEC-023: Exportación dedicada del Reporte Pedagógico Diferenciado (ejes, subsistemas y brechas).
     */
    private function exportarReportePedagogico(string $formato, ?string $clavePlantel, bool $esAmbitoGlobal, \App\Models\User $user): Response|StreamedResponse
    {
        $srv = app(\App\Services\ResultadosInstitucionalesService::class);
        $rp = $srv->obtenerReportePedagogicoDiferenciado($esAmbitoGlobal ? null : $clavePlantel, $user);

        $encabezados = ['Dimensión', 'Concepto / Eje / Asignatura', 'Métrica Principal', 'Observación Pedagógica'];
        $filas = [];

        foreach ($rp['por_eje'] ?? [] as $eje) {
            $e = (array) $eje;
            $filas[] = [
                'Eje Temático',
                (string) ($e['nombre_eje'] ?? $e['codigo_eje'] ?? ''),
                'Promedio: ' . number_format((float) ($e['promedio'] ?? $e['promedio_calificacion'] ?? 0), 1) . ' / 100',
                'Inscritos: ' . (int) ($e['total_inscritos'] ?? $e['inscritos'] ?? 0) . ' · Finalizados: ' . (int) ($e['examenes_finalizados'] ?? $e['finalizados'] ?? 0),
            ];
        }

        foreach ($rp['por_subsistema'] ?? [] as $sub) {
            $s = (array) $sub;
            $filas[] = [
                'Subsistema',
                (string) ($s['nombre_subsistema'] ?? $s['codigo_subsistema'] ?? ''),
                'Promedio: ' . number_format((float) ($s['promedio'] ?? $s['promedio_calificacion'] ?? 0), 1) . ' / 100',
                'Planteles: ' . (int) ($s['planteles_activos'] ?? $s['planteles'] ?? 0) . ' · Alumnos: ' . (int) ($s['alumnos_inscritos'] ?? $s['alumnos'] ?? 0),
            ];
        }

        foreach ($rp['por_asignatura'] ?? [] as $asig) {
            $a = (array) $asig;
            $filas[] = [
                'Brecha Curricular',
                (string) ($a['nombre_asignatura'] ?? $a['asignatura'] ?? $a['nombre'] ?? 'Asignatura'),
                'Error: ' . number_format((float) ($a['promedio_error_pct'] ?? $a['tasa_error_promedio'] ?? $a['tasa_error'] ?? 0), 1) . '%',
                'Reactivos analizados: ' . (int) ($a['total_reactivos'] ?? 1),
            ];
        }

        if ($filas === []) {
            $filas[] = ['Resumen', 'Sin registros evaluados suficientes', '0', 'En espera de aplicación de exámenes reales'];
        }

        return $this->exportService->exportarPorFormato($formato, 'Reporte Pedagógico Diferenciado — Reto Iguana ITNN', $encabezados, $filas);
    }
}
