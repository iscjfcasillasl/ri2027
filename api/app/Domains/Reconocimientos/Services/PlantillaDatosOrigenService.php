<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use App\Services\CodigoQrService;
use Illuminate\Support\Facades\DB;

/**
 * Servicio de Orígenes de Datos Reales para Tablas (DataGrids) y Gráficos del Estudio de Plantillas.
 * Cumple estrictamente SP-Only / View-Only (lecturas únicamente sobre `vw_*`).
 */
final class PlantillaDatosOrigenService
{
    /**
     * Devuelve el catálogo completo de orígenes, columnas disponibles y tipos de gráfico.
     *
     * @return array{
     *   origenes: list<array<string, mixed>>,
     *   tipos_grafico: list<array<string, mixed>>,
     *   muestras: array<string, list<array<string, mixed>>>
     * }
     */
    public function obtenerCatalogoCompleto(): array
    {
        $origenes = DB::table('vw_cat_origenes_datos_plantilla')
            ->orderBy('orden')
            ->get()
            ->map(static fn (object $r): array => (array) $r)
            ->all();

        $columnasPorOrigen = [];
        $columnas = DB::table('vw_cat_origen_datos_columnas')
            ->orderBy('codigo_origen')
            ->orderBy('orden')
            ->get();

        foreach ($columnas as $col) {
            $cod = (string) $col->codigo_origen;
            $columnasPorOrigen[$cod][] = [
                'key' => (string) $col->codigo_columna,
                'label' => (string) $col->etiqueta_default,
                'align' => (string) $col->alineacion_default,
                'visible' => (bool) $col->visible_default,
                'orden' => (int) $col->orden,
            ];
        }

        foreach ($origenes as &$origen) {
            $cod = (string) ($origen['codigo_origen'] ?? '');
            $origen['columnas'] = $columnasPorOrigen[$cod] ?? [];
            $origen['soporta_tabla'] = (bool) ($origen['soporta_tabla'] ?? true);
            $origen['soporta_grafico'] = (bool) ($origen['soporta_grafico'] ?? false);
        }
        unset($origen);

        $tiposGrafico = DB::table('vw_cat_tipos_grafico_plantilla')
            ->orderBy('orden')
            ->get()
            ->map(static fn (object $r): array => (array) $r)
            ->all();

        $muestras = [];
        foreach ($origenes as $o) {
            $cod = (string) ($o['codigo_origen'] ?? '');
            if ($cod !== '') {
                $muestras[$cod] = $this->resolverFilas($cod, null, 'demo');
            }
        }

        return [
            'origenes' => $origenes,
            'tipos_grafico' => $tiposGrafico,
            'muestras' => $muestras,
        ];
    }

    /**
     * Resuelve filas para un DataGrid o Gráfico desde vistas reales (`vw_*`) o muestra controlada.
     *
     * @param array<string, mixed>|null $datosContexto
     * @return list<array<string, mixed>>
     */
    public function resolverFilas(string $codigoOrigen, ?array $datosContexto = null, string $modo = 'real'): array
    {
        $codigo = strtoupper(trim($codigoOrigen));
        $curp = is_array($datosContexto)
            ? trim((string) ($datosContexto['destinatario']['curp'] ?? $datosContexto['participante']['curp'] ?? ''))
            : '';

        if ($modo === 'real' && $curp !== '') {
            // En modo real JAMÁS inyectar filas ficticias de muestra cuando el alumno aún no tiene datos
            return $this->consultarFilasReales($codigo, $curp);
        }

        if ($modo === 'extremo') {
            return $this->filasPruebaExtrema($codigo);
        }

        return $this->filasMuestraRealista($codigo);
    }

    /**
     * Convierte filas de un origen en series numéricas [{label, value}] para gráficos SVG.
     *
     * @param list<array<string, mixed>> $filas
     * @return list<array{label: string, value: float}>
     */
    public function extraerSeriesGrafico(string $codigoOrigen, array $filas): array
    {
        $codigo = strtoupper(trim($codigoOrigen));
        $series = [];

        foreach ($filas as $fila) {
            $label = match ($codigo) {
                'PERFIL_RIASEC' => (string) ($fila['area'] ?? $fila['label'] ?? 'Área'),
                'INDICADORES_APTITUD' => (string) ($fila['dimension'] ?? $fila['label'] ?? 'Dimensión'),
                'RESUMEN_PLANTEL' => (string) ($fila['plantel'] ?? $fila['label'] ?? 'Plantel'),
                default => (string) ($fila['eje'] ?? $fila['carrera'] ?? $fila['label'] ?? 'Categoría'),
            };

            $rawVal = match ($codigo) {
                'PERFIL_RIASEC' => $fila['afinidad'] ?? $fila['value'] ?? 0,
                'RESUMEN_PLANTEL' => $fila['promedio'] ?? $fila['value'] ?? 0,
                default => $fila['puntaje'] ?? $fila['porcentaje'] ?? $fila['calificacion'] ?? $fila['value'] ?? 0,
            };

            $num = (float) preg_replace('/[^0-9.\-]/', '', (string) $rawVal);
            $series[] = [
                'label' => $label,
                'value' => max(0.0, min(100.0, $num)),
            ];
        }

        return array_slice($series, 0, 8);
    }

    /**
     * Obtiene perfiles reales de estudiantes desde la BD (`vw_*`) junto con sus filas reales
     * de DataGrids y Gráficos + su código QR SVG escaneable para vista previa con datos reales.
     *
     * @return list<array<string, mixed>>
     */
    public function obtenerMuestrasEstudiantesReales(int $limite = 4): array
    {
        $qrService = app(CodigoQrService::class);
        $estudiantes = [];

        try {
            // Priorizar alumnos que tienen perfil orientativo real en vw_perfil_macro_area_puntaje + resultados
            $curpsConPerfil = DB::table('vw_perfil_macro_area_puntaje')
                ->select('curp_alumno')
                ->distinct()
                ->limit($limite)
                ->pluck('curp_alumno')
                ->all();

            $curpsConResultados = DB::table('vw_resultados_alumnos_detalle')
                ->select('curp_alumno')
                ->distinct()
                ->limit($limite)
                ->pluck('curp_alumno')
                ->all();

            $curpsPriorizadas = array_values(array_unique(array_merge($curpsConPerfil, $curpsConResultados)));
            $curpsConResultados = array_slice($curpsPriorizadas, 0, $limite);

            $query = DB::table('vw_alumnos_inscritos_resultados')
                ->select([
                    'curp_alumno',
                    'nombre_completo',
                    'clave_plantel',
                    'nombre_plantel',
                    'codigo_convocatoria',
                    'folio_inscripcion',
                    'folio_participante_evento',
                    'codigo_estado',
                ]);

            if (count($curpsConResultados) > 0) {
                $query->whereIn('curp_alumno', $curpsConResultados);
            }

            $rows = $query->limit($limite)->get();

            // Si no alcanzó el límite, completar con otros alumnos inscritos
            if ($rows->count() < $limite) {
                $ya = $rows->pluck('curp_alumno')->all();
                $extra = DB::table('vw_alumnos_inscritos_resultados')
                    ->when(count($ya) > 0, static fn ($q) => $q->whereNotIn('curp_alumno', $ya))
                    ->limit($limite - $rows->count())
                    ->get();
                $rows = $rows->concat($extra);
            }

            $perfilBd = DB::table('vw_perfil_institucional_completo')->first();
            $convActiva = DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first()
                ?? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->first();
            $nombreCortoInst = trim((string) ($perfilBd?->nombre_corto ?? ''));
            $nombreOficialInst = trim((string) ($perfilBd?->nombre_oficial ?? ''));
            $lugarExp = trim(implode(', ', array_filter([
                trim((string) ($perfilBd?->nombre_municipio ?? $perfilBd?->municipio ?? '')),
                trim((string) ($perfilBd?->nombre_estado ?? $perfilBd?->estado ?? '')),
            ])));
            $anioConv = (string) ($convActiva?->anio ?? date('Y'));
            $nombreConv = trim((string) ($convActiva?->nombre ?? ''));

            $idx = 1;
            foreach ($rows as $al) {
                $curp = (string) ($al->curp_alumno ?? '');
                if ($curp === '') {
                    continue;
                }
                $nombre = trim((string) ($al->nombre_completo ?? ''));
                $plantel = trim((string) ($al->nombre_plantel ?? ''));
                $plantelInfo = ! empty($al->clave_plantel)
                    ? DB::table('vw_planteles_participantes_postal')->where('clave_plantel', $al->clave_plantel)->first()
                    : null;
                $subsistemaAl = trim((string) ($plantelInfo?->codigo_subsistema ?? $plantelInfo?->siglas_subsistema ?? ''));
                $folioBase = trim((string) ($al->folio_participante_evento ?: $al->folio_inscripcion ?: ($nombreCortoInst . '-' . $anioConv . '-KDX-' . str_pad((string) $idx, 4, '0', STR_PAD_LEFT))));
                $codigoCorto = strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $folioBase) ?: ($anioConv . '001'), -8));
                $urlQr = url('/verificar-documento/' . $codigoCorto);

                $ctx = ['destinatario' => ['curp' => $curp]];
                $origenes = [];
                foreach (['RESULTADOS_EJE', 'HISTORIAL_PARTICIPACIONES', 'PERFIL_RIASEC', 'CARRERAS_AFINES', 'INDICADORES_APTITUD', 'RESUMEN_PLANTEL'] as $cod) {
                    $origenes[$cod] = $this->resolverFilas($cod, $ctx, 'real');
                }

                $estudiantes[] = [
                    'id' => 'real_' . $idx,
                    'curp' => $curp,
                    'etiqueta' => "Datos reales: {$nombre} (" . mb_substr($plantel, 0, 24) . ')',
                    'qr_svg' => $qrService->generarSvg($urlQr, '#11244D'),
                    'campos' => [
                        'destinatario.nombre_completo' => $nombre,
                        'destinatario.curp' => $curp,
                        'participante.nombre' => $nombre,
                        'participante.curp' => $curp,
                        'plantel.nombre_oficial' => $plantel,
                        'plantel.nombre' => $plantel,
                        'plantel.subsistema' => $subsistemaAl,
                        'certamen.nombre' => $nombreConv,
                        'institucion.nombre_oficial' => $nombreOficialInst,
                        'registro.folio_principal' => $folioBase,
                        'registro.codigo_corto_qr' => $codigoCorto,
                        'registro.url_verificacion_qr' => $urlQr,
                        'registro.libro' => $anioConv,
                        'registro.hoja' => '001',
                        'registro.numero' => str_pad((string) $idx, 2, '0', STR_PAD_LEFT),
                        'registro.fecha_emision' => date('d/m/Y'),
                        'documento.numero_oficio' => trim($nombreCortoInst, '/') . '/SUB-ACAD/' . $anioConv . '/' . str_pad((string) $idx, 4, '0', STR_PAD_LEFT),
                        'documento.asunto' => 'Kárdex Integral de Resultados y Perfil Vocacional — ' . $nombreConv,
                        'documento.acuse_destinatario' => $nombre !== '' ? $nombre : 'A QUIEN CORRESPONDA:',
                        'documento.lugar_y_fecha' => ($lugarExp !== '' ? $lugarExp . ', a ' : '') . date('d/m/Y'),
                        'documento.titulo' => 'Kárdex Integral de Resultados y Perfil Vocacional',
                        'documento.pagina_actual' => '1',
                        'documento.total_paginas' => '1',
                        'documento.paginacion_texto' => 'Página 1 de 1',
                        'documento.paginacion_corta' => '1 / 1',
                        'correo.usuario_acceso' => trim((string) ($al->correo_electronico ?? '')),
                        'correo.enlace_accion' => $urlQr,
                        'correo.estado_registro' => (string) ($al->codigo_estado ?? 'VALIDADO'),
                        'resultados.resumen' => count($origenes['RESULTADOS_EJE']) . ' ejes evaluados · Consulta disponible en portal oficial',
                    ],
                    'origenes' => $origenes,
                ];
                $idx++;
            }
        } catch (\Throwable) {
            // Fallback seguro si no hay registros
        }

        return $estudiantes;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function consultarFilasReales(string $codigo, string $curp): array
    {
        try {
            return match ($codigo) {
                'RESULTADOS_EJE' => DB::table('vw_resultados_alumnos_detalle')
                    ->where('curp_alumno', $curp)
                    ->limit(24)
                    ->get()
                    ->map(static function (object $r): array {
                        $cal = (float) ($r->puntaje_total ?? 0);
                        return [
                            'eje' => (string) ($r->codigo_eje ?? 'Eje STEM'),
                            'aciertos' => (string) ((int) ($r->total_aciertos ?? 0)),
                            'puntaje' => number_format($cal, 1),
                            'porcentaje' => number_format($cal, 1) . '%',
                            'nivel' => $cal >= 90 ? 'Sobresaliente' : ($cal >= 80 ? 'Destacado' : ($cal >= 60 ? 'Satisfactorio' : 'En desarrollo')),
                            'observacion' => (string) ($r->codigo_estado_examen ?? 'Acreditado'),
                        ];
                    })
                    ->all(),

                'HISTORIAL_PARTICIPACIONES' => DB::table('vw_alumnos_inscritos_resultados')
                    ->where('curp_alumno', $curp)
                    ->limit(15)
                    ->get()
                    ->map(static fn (object $r): array => [
                        'convocatoria' => (string) ($r->codigo_convocatoria ?? 'CONV2027'),
                        'eje' => 'Participación Integral STEM',
                        'plantel' => (string) ($r->nombre_plantel ?? $r->clave_plantel ?? 'Plantel EMS'),
                        'calificacion' => 'Registrada',
                        'estatus' => (string) ($r->codigo_estado ?? 'INSCRITO'),
                    ])
                    ->all(),

                'PERFIL_RIASEC' => DB::table('vw_perfil_macro_area_puntaje')
                    ->where('curp_alumno', $curp)
                    ->orderByDesc('puntaje_ponderado')
                    ->limit(6)
                    ->get()
                    ->map(static function (object $r): array {
                        $pts = max(0.0, min(100.0, (float) ($r->puntaje_ponderado ?? 0)));
                        return [
                            'area' => (string) ($r->nombre_macro_area ?? $r->clave_macro_area ?? 'Área de Interés'),
                            'afinidad' => (string) round($pts),
                            'nivel' => $pts >= 80 ? 'Alta afinidad' : ($pts >= 60 ? 'Afinidad media' : 'Complementaria'),
                            'descripcion' => (string) ($r->descripcion_macro_area ?? 'Indicador orientativo no clínico de interés vocacional.'),
                        ];
                    })
                    ->all(),

                'CARRERAS_AFINES' => DB::table('vw_orientador_arquetipos')
                    ->where('curp_alumno', $curp)
                    ->limit(6)
                    ->get()
                    ->map(static fn (object $r): array => [
                        'carrera' => (string) ($r->carrera_sugerida ?? $r->nombre_arquetipo ?? 'Ingeniería ITNN'),
                        'area' => (string) ($r->macro_area_dominante ?? $r->arquetipo ?? 'STEM'),
                        'porcentaje' => isset($r->afinidad_pct) ? number_format((float) $r->afinidad_pct, 1) . '%' : 'Afinidad Alta',
                        'campus' => 'ITNN · TecNM',
                    ])
                    ->all(),

                'INDICADORES_APTITUD' => DB::table('vw_perfil_estimacion')
                    ->where('curp_alumno', $curp)
                    ->orderByDesc('puntaje_estimado')
                    ->limit(6)
                    ->get()
                    ->map(static function (object $r): array {
                        $pts = max(0.0, min(100.0, (float) ($r->puntaje_estimado ?? $r->valor ?? 0)));
                        return [
                            'dimension' => (string) ($r->nombre_dimension ?? $r->codigo_dimension ?? 'Dimensión'),
                            'puntaje' => number_format($pts, 1),
                            'nivel' => $pts >= 80 ? 'Fortaleza destacada' : ($pts >= 60 ? 'En consolidación' : 'En exploración'),
                        ];
                    })
                    ->all(),

                'RESUMEN_PLANTEL' => DB::table('vw_planteles_participantes_convocatoria')
                    ->limit(8)
                    ->get()
                    ->map(static fn (object $r): array => [
                        'plantel' => (string) ($r->nombre_plantel ?? $r->clave_plantel ?? 'Plantel EMS'),
                        'subsistema' => (string) ($r->codigo_subsistema ?? 'EMS'),
                        'municipio' => (string) ($r->municipio ?? 'Nayarit'),
                        'participantes' => (string) ($r->total_alumnos ?? $r->participantes ?? '—'),
                        'promedio' => number_format((float) ($r->promedio_general ?? 85.0), 1),
                    ])
                    ->all(),

                default => [],
            };
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filasMuestraRealista(string $codigo): array
    {
        return match ($codigo) {
            'HISTORIAL_PARTICIPACIONES' => [
                ['convocatoria' => 'Reto Iguana 2027', 'eje' => 'Matemáticas Aplicadas', 'plantel' => 'CBTis No. 100', 'calificacion' => '94.5', 'estatus' => 'Acreditado'],
                ['convocatoria' => 'Reto Iguana 2027', 'eje' => 'Física y Mecánica', 'plantel' => 'CBTis No. 100', 'calificacion' => '89.0', 'estatus' => 'Acreditado'],
                ['convocatoria' => 'Reto Iguana 2026', 'eje' => 'Pensamiento Computacional', 'plantel' => 'CBTis No. 100', 'calificacion' => '91.2', 'estatus' => 'Destacado'],
            ],
            'PERFIL_RIASEC' => [
                ['area' => 'Investigativo / Científico', 'afinidad' => '92', 'nivel' => 'Alta afinidad', 'descripcion' => 'Análisis, método científico y resolución de problemas'],
                ['area' => 'Realista / Técnico-Práctico', 'afinidad' => '84', 'nivel' => 'Alta afinidad', 'descripcion' => 'Diseño aplicado, tecnología e infraestructura'],
                ['area' => 'Convencional / Analítico', 'afinidad' => '76', 'nivel' => 'Afinidad media', 'descripcion' => 'Orden, datos, modelos y gestión estructurada'],
                ['area' => 'Emprendedor / Liderazgo', 'afinidad' => '68', 'nivel' => 'Afinidad media', 'descripcion' => 'Dirección de proyectos e innovación productiva'],
                ['area' => 'Social / Colaborativo', 'afinidad' => '61', 'nivel' => 'Complementaria', 'descripcion' => 'Trabajo en equipo y vinculación comunitaria'],
                ['area' => 'Artístico / Creativo', 'afinidad' => '54', 'nivel' => 'Complementaria', 'descripcion' => 'Expresión visual y diseño de soluciones'],
            ],
            'CARRERAS_AFINES' => [
                ['carrera' => 'Ingeniería en Tecnologías de la Información', 'area' => 'Ciencias Exactas e Ingenierías', 'afinidad' => '94%', 'modalidad' => 'Escolarizada'],
                ['carrera' => 'Ingeniería en Agronomía', 'area' => 'Ciencias Agropecuarias', 'afinidad' => '86%', 'modalidad' => 'Escolarizada'],
                ['carrera' => 'Ingeniería en Administración', 'area' => 'Ciencias Económico-Administrativas', 'afinidad' => '79%', 'modalidad' => 'Mixta'],
            ],
            'INDICADORES_APTITUD' => [
                ['dimension' => 'Razonamiento Lógico', 'puntaje' => '92', 'percentil' => 'P94', 'nivel' => 'Sobresaliente'],
                ['dimension' => 'Resolución Práctica', 'puntaje' => '88', 'percentil' => 'P89', 'nivel' => 'Destacado'],
                ['dimension' => 'Abstracción Numérica', 'puntaje' => '85', 'percentil' => 'P84', 'nivel' => 'Destacado'],
                ['dimension' => 'Comprensión Espacial', 'puntaje' => '79', 'percentil' => 'P76', 'nivel' => 'Satisfactorio'],
            ],
            'RESUMEN_PLANTEL' => [
                ['plantel' => 'CBTis No. 100', 'subsistema' => 'DGETI', 'municipio' => 'Tepic', 'participantes' => '148', 'promedio' => '88.4'],
                ['plantel' => 'COBAEN Plantel 04 Ruiz', 'subsistema' => 'COBAEN', 'municipio' => 'Ruiz', 'participantes' => '112', 'promedio' => '86.9'],
                ['plantel' => 'CECyTEN Tuxpan', 'subsistema' => 'CECyTE', 'municipio' => 'Tuxpan', 'participantes' => '96', 'promedio' => '84.5'],
            ],
            default => [
                ['eje' => 'Matemáticas Aplicadas', 'aciertos' => '28/30', 'puntaje' => '93.3', 'porcentaje' => '93.3%', 'nivel' => 'Sobresaliente', 'observacion' => 'Dominio superior en álgebra y cálculo'],
                ['eje' => 'Física y Ciencias Experimentales', 'aciertos' => '26/30', 'puntaje' => '86.7', 'porcentaje' => '86.7%', 'nivel' => 'Destacado', 'observacion' => 'Sólida comprensión de mecánica'],
                ['eje' => 'Química y Biología Aplicada', 'aciertos' => '25/30', 'puntaje' => '83.3', 'porcentaje' => '83.3%', 'nivel' => 'Destacado', 'observacion' => 'Buen desempeño en estequiometría'],
                ['eje' => 'Pensamiento Computacional', 'aciertos' => '29/30', 'puntaje' => '96.7', 'porcentaje' => '96.7%', 'nivel' => 'Sobresaliente', 'observacion' => 'Excelente lógica algorítmica'],
            ],
        };
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function filasPruebaExtrema(string $codigo): array
    {
        if ($codigo === 'PERFIL_RIASEC') {
            return [
                ['area' => 'Investigativo Científico y Desarrollo Tecnológico', 'afinidad' => '96', 'nivel' => 'Alta afinidad', 'descripcion' => 'Análisis avanzado de datos y experimentación'],
                ['area' => 'Realista Técnico-Operativo en Ingeniería', 'afinidad' => '89', 'nivel' => 'Alta afinidad', 'descripcion' => 'Prototipado e implementación práctica'],
                ['area' => 'Convencional y Sistematización de Procesos', 'afinidad' => '74', 'nivel' => 'Afinidad media', 'descripcion' => 'Planeación, control y auditoría técnica'],
            ];
        }

        return [
            ['eje' => 'Matemáticas Aplicadas y Modelado Numérico Avanzado', 'aciertos' => '30/30', 'puntaje' => '100.0', 'porcentaje' => '100.0%', 'nivel' => 'Sobresaliente con Mención', 'observacion' => 'Máximo puntaje estatal registrado'],
            ['eje' => 'Física Experimental, Mecánica y Electromagnetismo', 'aciertos' => '27/30', 'puntaje' => '90.0', 'porcentaje' => '90.0%', 'nivel' => 'Sobresaliente', 'observacion' => 'Desempeño sobresaliente sostenido'],
            ['eje' => 'Pensamiento Computacional y Algoritmia Aplicada', 'aciertos' => '28/30', 'puntaje' => '93.3', 'porcentaje' => '93.3%', 'nivel' => 'Sobresaliente', 'observacion' => 'Resolución óptima en tiempo récord'],
        ];
    }
}
