<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ResultadosInstitucionalesService
{
    private function esContextoSandbox(?User $usuario = null): bool
    {
        return app(SandboxGuardService::class)->esSandboxActivo(request(), $usuario);
    }

    private function resolverAmbitoCache(?User $usuario = null): string
    {
        if ($usuario === null) {
            return 'GLOBAL';
        }
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $ambito = $rbac->obtenerAmbitoEfectivo($usuario);
        if ($ambito === 'SCHOOL') {
            $plantel = strtoupper(trim((string) ($rbac->obtenerPlantelAutorizado($usuario) ?? 'SIN_PLANTEL')));
            return 'SCHOOL_' . ($plantel !== '' ? $plantel : 'SIN_PLANTEL');
        }

        return $ambito;
    }

    private function calcularPorcentajeSeguro(int|float $numerador, int|float $denominador): float
    {
        if ($denominador <= 0 || $numerador <= 0) {
            return 0.0;
        }

        return round(($numerador / $denominador) * 100.0, 1);
    }

    private function obtenerCodigoConvocatoriaActiva(): string
    {
        return (string) (DB::table('vw_convocatorias_activas')
            ->where('activo', 1)
            ->orderByDesc('anio')
            ->value('codigo_convocatoria') ?? 'CONV2027');
    }

    private function aplicarFiltroAislamientoCurp(object $query, string $columna, bool $esSandbox): void
    {
        if ($esSandbox) {
            $query->where(static function ($q) use ($columna): void {
                $q->where($columna, 'like', 'DEMO%')
                    ->orWhere($columna, 'like', 'SBX%');
            });
            return;
        }

        $query->where($columna, 'not like', 'DEMO%')
            ->where($columna, 'not like', 'SBX%');
    }

    private function aplicarFiltroAislamientoReactivo(object $query, string $colClave, string $colPlantel, bool $esSandbox): void
    {
        if ($esSandbox) {
            $query->where(static function ($q) use ($colClave, $colPlantel): void {
                $q->where($colClave, 'like', 'READEM%')
                    ->orWhere($colClave, 'like', 'REASBX%')
                    ->orWhere($colPlantel, SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                    ->orWhere($colPlantel, 'like', '18DEMO%');
            });
            return;
        }

        $query->where($colClave, 'not like', 'READEM%')
            ->where($colClave, 'not like', 'REASBX%')
            ->where($colPlantel, '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
            ->where($colPlantel, 'not like', '18DEMO%');
    }

    /**
     * Obtiene el desglose real de personal activo por plantel desde vw_usuarios_planteles_activos
     * y vw_rbac_usuario_roles (evitando propiedades inexistentes de vistas de docentes).
     *
     * @param  array<int, string>  $clavesPlantel
     * @return array{
     *   total: int,
     *   docentes_ems: int,
     *   evaluadores: int,
     *   coordinadores: int,
     *   orientadores: int,
     *   asesores: int,
     *   directores: int
     * }
     */
    private function obtenerResumenPersonalPlanteles(array $clavesPlantel, bool $esSandbox): array
    {
        $vacio = [
            'total'         => 0,
            'docentes_ems'  => 0,
            'evaluadores'   => 0,
            'coordinadores' => 0,
            'orientadores'  => 0,
            'asesores'      => 0,
            'directores'    => 0,
        ];

        if ($clavesPlantel === []) {
            return $vacio;
        }

        $qPersonal = DB::table('vw_usuarios_planteles_activos as up')
            ->join('vw_cuentas_acceso_identidad as c', 'c.curp', '=', 'up.curp')
            ->whereIn('up.clave_plantel', $clavesPlantel)
            ->where('up.activo', 1)
            ->where('c.activo', 1)
            ->where('c.codigo_rol', '<>', 'ALUM');

        $this->aplicarFiltroAislamientoCurp($qPersonal, 'up.curp', $esSandbox);
        if (! $esSandbox) {
            $qPersonal->where('up.clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                ->where('up.clave_plantel', 'not like', '18DEMO%');
        }

        $cuentas = $qPersonal->get(['up.curp', 'c.codigo_rol'])->unique('curp');
        if ($cuentas->isEmpty()) {
            return $vacio;
        }

        $curps = $cuentas->pluck('curp')->map(static fn ($c): string => strtoupper(trim((string) $c)))->all();
        $rolesPorCurp = [];
        foreach ($cuentas as $cta) {
            $c = strtoupper(trim((string) $cta->curp));
            $r = strtoupper(trim((string) $cta->codigo_rol));
            if ($r !== '' && $r !== 'ALUM') {
                $rolesPorCurp[$c][$r] = true;
            }
        }

        $rolesExtra = DB::table('vw_rbac_usuario_roles')
            ->whereIn('curp', $curps)
            ->where('activo', 1)
            ->get(['curp', 'codigo_rol']);

        foreach ($rolesExtra as $re) {
            $c = strtoupper(trim((string) $re->curp));
            $r = strtoupper(trim((string) $re->codigo_rol));
            if ($r !== '' && $r !== 'ALUM') {
                $rolesPorCurp[$c][$r] = true;
            }
        }

        $res = $vacio;
        $res['total'] = count($rolesPorCurp);
        foreach ($rolesPorCurp as $setRoles) {
            $roles = array_keys($setRoles);
            if (array_intersect($roles, ['DOC_EMS']) !== []) {
                $res['docentes_ems']++;
            }
            if (array_intersect($roles, ['DOC_EVAL', 'COMITE_CB']) !== []) {
                $res['evaluadores']++;
            }
            if (array_intersect($roles, ['COORD', 'COORD_EMS', 'COORD_PLANT']) !== []) {
                $res['coordinadores']++;
            }
            if (array_intersect($roles, ['DOC_ORIENT']) !== []) {
                $res['orientadores']++;
            }
            if (array_intersect($roles, ['DOC_ASESOR']) !== []) {
                $res['asesores']++;
            }
            if (array_intersect($roles, ['DIR_EMS', 'DIR_PLANT']) !== []) {
                $res['directores']++;
            }
        }

        return $res;
    }

    /**
     * Obtiene CURPs únicas de alumnos del alcance con aislamiento estricto Sandbox vs Producción.
     *
     * @param  array<int, string>  $clavesPlantel
     * @return array<int, string>
     */
    private function obtenerCurpsAlumnosScoped(array $clavesPlantel, bool $esSandbox, ?string $codigoConvocatoria = null): array
    {
        if ($clavesPlantel === []) {
            return [];
        }

        if ($esSandbox) {
            $conv = $codigoConvocatoria ?: $this->obtenerCodigoConvocatoriaActiva();
            $qSbx = DB::table('vw_inscripciones_aspirantes')
                ->whereIn('clave_plantel', $clavesPlantel)
                ->where('codigo_convocatoria', $conv)
                ->where('codigo_estado', 'CONF');
            $this->aplicarFiltroAislamientoCurp($qSbx, 'curp_alumno', true);

            return $qSbx->pluck('curp_alumno')->filter()->map(static fn ($c): string => strtoupper(trim((string) $c)))->unique()->values()->all();
        }

        $qAlum = DB::table('vw_historial_alumnos_activos_resumen')
            ->whereIn('clave_plantel', $clavesPlantel)
            ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
            ->where('clave_plantel', 'not like', '18DEMO%');
        $this->aplicarFiltroAislamientoCurp($qAlum, 'curp', false);
        $curps = $qAlum->pluck('curp')->filter()->map(static fn ($c): string => strtoupper(trim((string) $c)))->unique()->values()->all();

        if ($curps === []) {
            $qCoordAlum = DB::table('vw_alumnos_coordinador_plantel')
                ->whereIn('clave_plantel', $clavesPlantel)
                ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                ->where('clave_plantel', 'not like', '18DEMO%');
            $this->aplicarFiltroAislamientoCurp($qCoordAlum, 'curp_alumno', false);
            $curps = $qCoordAlum->pluck('curp_alumno')->filter()->map(static fn ($c): string => strtoupper(trim((string) $c)))->unique()->values()->all();
        }

        return $curps;
    }
    /**
     * Obtiene los resultados de exámenes de forma estrictamente delimitada (Scoped) según el rol.
     */
    public function obtenerResultadosExamen(
        ?User $usuario,
        ?string $clavePlantelFiltro = null,
        ?string $ejeFiltro = null
    ): array {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->estaEnModoSimulacion()
            ? $rbac->obtenerRolEfectivo($usuario)
            : strtoupper((string) ($usuario?->codigo_rol ?? 'INVITADO'));
        $curp = (string) ($usuario?->curp ?? '');
        $clavePlantel = in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true)
            ? ($rbac->obtenerPlantelAutorizado($usuario) ?? '__SIN_PLANTEL_ASIGNADO__')
            : $clavePlantelFiltro;
        if ($clavePlantel === '__SIN_PLANTEL_ASIGNADO__') {
            return [];
        }

        try {
            $res = DB::select('CALL sp_obtener_resultados_institucionales(?, ?, ?, ?)', [
                $curp,
                $rol,
                $clavePlantel,
                $ejeFiltro
            ]);

            // Regla PLA-108 / PLA-153: Aislamiento estricto Sandbox (DEMO/SBX) vs Producción
            $esConsultanteDemo = $this->esContextoSandbox($usuario)
                || str_starts_with(strtoupper($curp), 'DEMO')
                || str_starts_with(strtoupper($curp), 'SBX');
            $filtrados = [];
            foreach ($res as $row) {
                $item = (array) $row;
                $curpAlumno = strtoupper(trim((string) ($item['curp_alumno'] ?? $item['curp'] ?? '')));
                $esDemo = str_starts_with($curpAlumno, 'DEMO') || str_starts_with($curpAlumno, 'SBX');
                if ($esDemo !== $esConsultanteDemo) {
                    continue;
                }
                $item['es_demo'] = $esDemo;
                if ($esDemo) {
                    $item['observacion_oficial'] = 'MODO INDUCCIÓN / SIMULACIÓN — Sin Validez Oficial';
                }
                $filtrados[] = $item;
            }

            return $filtrados;
        } catch (\Throwable $e) {
            Log::error('Error al obtener resultados institucionales: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene las evaluaciones de IQ y perfil vocacional (RIASEC) scoped según el rol.
     */
    public function obtenerEvaluacionesIqVocacional(
        ?User $usuario,
        ?string $clavePlantelFiltro = null,
        ?string $tipoTest = null
    ): array {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->estaEnModoSimulacion()
            ? $rbac->obtenerRolEfectivo($usuario)
            : strtoupper((string) ($usuario?->codigo_rol ?? 'INVITADO'));
        $curp = (string) ($usuario?->curp ?? '');
        $clavePlantel = in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true)
            ? ($rbac->obtenerPlantelAutorizado($usuario) ?? '__SIN_PLANTEL_ASIGNADO__')
            : $clavePlantelFiltro;
        if ($clavePlantel === '__SIN_PLANTEL_ASIGNADO__') {
            return [];
        }

        try {
            $res = DB::select('CALL sp_obtener_evaluaciones_iq_vocacional(?, ?, ?, ?)', [
                $curp,
                $rol,
                $clavePlantel,
                $tipoTest
            ]);

            $esConsultanteDemo = $this->esContextoSandbox($usuario)
                || str_starts_with(strtoupper($curp), 'DEMO')
                || str_starts_with(strtoupper($curp), 'SBX');
            $filtrados = [];
            foreach ($res as $row) {
                $item = (array) $row;
                $curpAlumno = strtoupper(trim((string) ($item['curp_alumno'] ?? $item['curp'] ?? '')));
                $esDemo = str_starts_with($curpAlumno, 'DEMO') || str_starts_with($curpAlumno, 'SBX');
                if ($esDemo !== $esConsultanteDemo) {
                    continue;
                }
                $item['es_demo'] = $esDemo;
                $filtrados[] = $item;
            }

            return array_map(function ($item) {
                $tipoUpper = strtoupper((string) ($item['codigo_tipo'] ?? $item['codigo_tipo_evaluacion'] ?? ''));
                $esIq = in_array($tipoUpper, ['IQ', 'IQ_LOGICO'], true);
                $areaPrimaria = strtoupper(trim((string) ($item['codigo_area_primaria'] ?? '')));
                $areaSecundaria = strtoupper(trim((string) ($item['codigo_area_secundaria'] ?? '')));

                $areaNombre = trim((string) ($item['area_primaria_nombre'] ?? ''));
                if ($areaNombre === '' || str_contains($areaNombre, '_')) {
                    $areaNombre = $this->traducirCodigoAreaVocacional($areaPrimaria);
                }
                $areaSecNombre = trim((string) ($item['area_secundaria_nombre'] ?? ''));
                if ($areaSecNombre === '' && $areaSecundaria !== '') {
                    $areaSecNombre = $this->traducirCodigoAreaVocacional($areaSecundaria);
                }

                $macroPreferida = match (true) {
                    str_contains($areaPrimaria, 'INVESTIGATIVO') || str_starts_with($areaPrimaria, 'I_') => 'Ciencias Exactas, Físico-Matemáticas y TIC',
                    str_contains($areaPrimaria, 'REALISTA') || str_starts_with($areaPrimaria, 'R_')      => 'Ingenierías Industriales, Agropecuarias y Procesos',
                    str_contains($areaPrimaria, 'EMPRENDEDOR') || str_starts_with($areaPrimaria, 'E_')   => 'Gestión Empresarial, Negocios y Liderazgo',
                    str_contains($areaPrimaria, 'CONVENCIONAL') || str_starts_with($areaPrimaria, 'C_')  => 'Finanzas, Contabilidad y Ciencia de Datos',
                    str_contains($areaPrimaria, 'SOCIAL') || str_starts_with($areaPrimaria, 'S_')        => 'Ciencias Sociales, Salud y Educación',
                    str_contains($areaPrimaria, 'ARTISTICO') || str_starts_with($areaPrimaria, 'A_')     => 'Arquitectura, Diseño y Medios Digitales',
                    default => $esIq ? 'Razonamiento Lógico y Resolución STEM' : 'Formación Científica y Tecnológica General',
                };

                $sectores = match (true) {
                    str_contains($areaPrimaria, 'INVESTIGATIVO') || str_starts_with($areaPrimaria, 'I_') => ['Ciencias Físico-Matemáticas', 'Tecnologías de la Información e Ingenierías'],
                    str_contains($areaPrimaria, 'REALISTA') || str_starts_with($areaPrimaria, 'R_')      => ['Ingenierías de Procesos', 'Mantenimiento, Mecatrónica y Agroindustrias'],
                    str_contains($areaPrimaria, 'EMPRENDEDOR') || str_starts_with($areaPrimaria, 'E_')   => ['Ciencias Económico-Administrativas', 'Gestión y Negocios'],
                    str_contains($areaPrimaria, 'CONVENCIONAL') || str_starts_with($areaPrimaria, 'C_')  => ['Finanzas, Contabilidad y Sistemas de Información'],
                    str_contains($areaPrimaria, 'SOCIAL') || str_starts_with($areaPrimaria, 'S_')        => ['Ciencias Sociales, Salud y Desarrollo Comunitario'],
                    str_contains($areaPrimaria, 'ARTISTICO') || str_starts_with($areaPrimaria, 'A_')     => ['Diseño, Arquitectura y Medios Digitales'],
                    default => ['Ciencias Exactas e Ingenierías', 'Ciencias Administrativas', 'Ciencias Agropecuarias y Ambientales'],
                };

                $rawPuntaje = (float) ($item['puntaje_obtenido'] ?? $item['coeficiente_intelectual'] ?? 0);
                $pctEst = (float) ($item['percentil_estimado'] ?? $item['percentil'] ?? 0);
                $ciNorm = null;
                if ($esIq) {
                    if ($rawPuntaje <= 0) {
                        $ciNorm = $pctEst > 0 ? (int) round(85 + (($pctEst / 100) * 45)) : null;
                    } elseif ($rawPuntaje <= 35) {
                        $ciNorm = (int) round(85 + (min(1, $rawPuntaje / 15) * 45));
                    } else {
                        $ciNorm = (int) round($rawPuntaje);
                    }
                }
                $nivelResolucion = match (true) {
                    !$esIq || $ciNorm === null => '',
                    $ciNorm >= 115 => 'Sobresaliente (115+)',
                    $ciNorm >= 105 => 'Superior (105 - 114)',
                    $ciNorm >= 90  => 'Promedio esperado (90 - 104)',
                    default        => 'En desarrollo (< 90)',
                };

                $codSub = strtoupper(trim((string) ($item['codigo_subsistema'] ?? 'GENERAL')));
                $siglasSub = trim((string) ($item['siglas_subsistema'] ?? ''));
                if ($siglasSub === '' || $siglasSub === 'SIN_SUBSISTEMA') {
                    $siglasSub = $codSub !== '' && $codSub !== 'GENERAL' ? $codSub : 'Sin subsistema';
                }
                $codGen = strtoupper(trim((string) ($item['codigo_genero'] ?? 'N')));
                $genEtiqueta = trim((string) ($item['genero_etiqueta'] ?? ''));
                if ($genEtiqueta === '') {
                    $genEtiqueta = match ($codGen) {
                        'F' => 'Femenino',
                        'M' => 'Masculino',
                        'X' => 'No binario / Otro',
                        default => 'Sin especificar',
                    };
                }

                $item['es_iq'] = $esIq;
                $item['tipo_clave'] = $esIq ? 'IQ' : 'RIASEC';
                $item['tipo_etiqueta'] = $esIq ? 'Resolución Práctica' : 'Orientación Vocacional';
                $item['ci_normalizado'] = $ciNorm;
                $item['nivel_resolucion'] = $nivelResolucion;
                $item['area_primaria_nombre'] = $areaNombre;
                $item['area_secundaria_nombre'] = $areaSecNombre;
                $item['macro_area_preferida'] = $macroPreferida;
                $item['codigo_subsistema'] = $codSub !== '' ? $codSub : 'GENERAL';
                $item['siglas_subsistema'] = $siglasSub;
                $item['codigo_genero'] = $codGen !== '' ? $codGen : 'N';
                $item['genero_etiqueta'] = $genEtiqueta;
                $item['sectores_afines'] = $sectores;
                $item['carreras_afines_itnn'] = $sectores;
                return $item;
            }, $filtrados);
        } catch (\Throwable $e) {
            Log::error('Error al obtener evaluaciones de IQ y vocacional: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Traduce códigos RIASEC internos a denominación institucional legible (cero códigos técnicos en UI).
     */
    private function traducirCodigoAreaVocacional(string $codigoArea): string
    {
        return match (true) {
            str_contains($codigoArea, 'INVESTIGATIVO') || str_starts_with($codigoArea, 'I_') => 'Investigativo / Científico',
            str_contains($codigoArea, 'REALISTA') || str_starts_with($codigoArea, 'R_')      => 'Realista / Práctico-Operativo',
            str_contains($codigoArea, 'EMPRENDEDOR') || str_starts_with($codigoArea, 'E_')   => 'Emprendedor / Liderazgo-Gestión',
            str_contains($codigoArea, 'CONVENCIONAL') || str_starts_with($codigoArea, 'C_')  => 'Convencional / Metódico-Organización',
            str_contains($codigoArea, 'SOCIAL') || str_starts_with($codigoArea, 'S_')        => 'Social / Humanístico-Asistencial',
            str_contains($codigoArea, 'ARTISTICO') || str_starts_with($codigoArea, 'A_')     => 'Artístico / Expresivo-Creativo',
            default => 'Perfil Vocacional Integral',
        };
    }

    /**
     * Genera catálogos de filtros, series analíticas e interpretación vocacional EMS
     * a partir de la muestra actual de evaluaciones.
     *
     * @param  array<int, array<string, mixed>>  $evaluaciones
     * @return array<string, mixed>
     */
    public function construirAnaliticaPsicometricaVocacional(array $evaluaciones): array
    {
        $subsistemasMap = [];
        $generosMap = [];
        $plantelesMap = [];
        $macroAreasMap = [];
        $preferenciasVocCount = [];
        $nivelesCiCount = [
            'Sobresaliente (115+)'       => 0,
            'Superior (105 - 114)'       => 0,
            'Promedio esperado (90 - 104)' => 0,
            'En desarrollo (< 90)'       => 0,
        ];
        $porSubsistema = [];
        $porGenero = [];
        $cis = [];
        $alumnosUnicos = [];
        $totalIq = 0;
        $totalVoc = 0;

        foreach ($evaluaciones as $ev) {
            $esIq = ! empty($ev['es_iq']);
            $curpAl = strtoupper(trim((string) ($ev['curp_alumno'] ?? '')));
            if ($curpAl !== '') {
                $alumnosUnicos[$curpAl] = true;
            }
            if ($esIq) {
                $totalIq++;
                if (isset($ev['ci_normalizado']) && $ev['ci_normalizado'] !== null) {
                    $cis[] = (int) $ev['ci_normalizado'];
                }
                $niv = (string) ($ev['nivel_resolucion'] ?? '');
                if ($niv !== '' && isset($nivelesCiCount[$niv])) {
                    $nivelesCiCount[$niv]++;
                }
            } else {
                $totalVoc++;
                $macro = (string) ($ev['macro_area_preferida'] ?? 'Formación Científica y Tecnológica General');
                $preferenciasVocCount[$macro] = ($preferenciasVocCount[$macro] ?? 0) + 1;
                $macroAreasMap[$macro] = $macro;
            }

            $codSub = (string) ($ev['codigo_subsistema'] ?? 'GENERAL');
            $sigSub = (string) ($ev['siglas_subsistema'] ?? 'Sin subsistema');
            $subsistemasMap[$sigSub] = $sigSub;

            if (! isset($porSubsistema[$sigSub])) {
                $porSubsistema[$sigSub] = ['label' => $sigSub, 'vocacional' => 0, 'iq' => 0, 'total' => 0, 'areas' => []];
            }
            $porSubsistema[$sigSub]['total']++;
            if ($esIq) {
                $porSubsistema[$sigSub]['iq']++;
            } else {
                $porSubsistema[$sigSub]['vocacional']++;
                $m = (string) ($ev['macro_area_preferida'] ?? 'General');
                $porSubsistema[$sigSub]['areas'][$m] = ($porSubsistema[$sigSub]['areas'][$m] ?? 0) + 1;
            }

            $genEtiqueta = (string) ($ev['genero_etiqueta'] ?? 'Sin especificar');
            $generosMap[$genEtiqueta] = $genEtiqueta;
            if (! isset($porGenero[$genEtiqueta])) {
                $porGenero[$genEtiqueta] = ['label' => $genEtiqueta, 'vocacional' => 0, 'iq' => 0, 'total' => 0, 'areas' => []];
            }
            $porGenero[$genEtiqueta]['total']++;
            if ($esIq) {
                $porGenero[$genEtiqueta]['iq']++;
            } else {
                $porGenero[$genEtiqueta]['vocacional']++;
                $m = (string) ($ev['macro_area_preferida'] ?? 'General');
                $porGenero[$genEtiqueta]['areas'][$m] = ($porGenero[$genEtiqueta]['areas'][$m] ?? 0) + 1;
            }

            $clavePl = trim((string) ($ev['clave_plantel'] ?? ''));
            $nomPl = trim((string) ($ev['nombre_plantel'] ?? ''));
            if ($clavePl !== '' && ! isset($plantelesMap[$clavePl])) {
                $plantelesMap[$clavePl] = $nomPl !== '' ? "{$nomPl} ({$clavePl})" : $clavePl;
            }
        }

        arsort($preferenciasVocCount);
        $seriePreferencias = [];
        foreach ($preferenciasVocCount as $area => $cnt) {
            $seriePreferencias[] = [
                'label' => $area,
                'count' => $cnt,
                'pct'   => $totalVoc > 0 ? round(($cnt / $totalVoc) * 100, 1) : 0.0,
            ];
        }

        uasort($porSubsistema, static fn ($a, $b) => $b['total'] <=> $a['total']);
        $serieSub = array_values(array_map(static function (array $s): array {
            arsort($s['areas']);
            $topArea = array_key_first($s['areas']) ?: 'Sin perfil vocacional aún';
            return [
                'label'      => $s['label'],
                'vocacional' => $s['vocacional'],
                'iq'         => $s['iq'],
                'total'      => $s['total'],
                'top_area'   => $topArea,
            ];
        }, $porSubsistema));

        uasort($porGenero, static fn ($a, $b) => $b['total'] <=> $a['total']);
        $serieGen = array_values(array_map(static function (array $g): array {
            arsort($g['areas']);
            $topArea = array_key_first($g['areas']) ?: 'Sin perfil vocacional aún';
            return [
                'label'      => $g['label'],
                'vocacional' => $g['vocacional'],
                'iq'         => $g['iq'],
                'total'      => $g['total'],
                'top_area'   => $topArea,
            ];
        }, $porGenero));

        $promedioCi = count($cis) > 0 ? (int) round(array_sum($cis) / count($cis)) : null;
        $topPref = $seriePreferencias[0] ?? null;
        $segPref = $seriePreferencias[1] ?? null;
        $topSub = $serieSub[0] ?? null;

        ksort($subsistemasMap);
        ksort($generosMap);
        asort($plantelesMap);
        ksort($macroAreasMap);

        return [
            'kpis' => [
                'total'           => count($evaluaciones),
                'total_iq'        => $totalIq,
                'total_vocacional'=> $totalVoc,
                'promedio_ci'     => $promedioCi,
                'alumnos_unicos'  => count($alumnosUnicos),
            ],
            'filtros' => [
                'subsistemas' => array_values($subsistemasMap),
                'generos'     => array_values($generosMap),
                'planteles'   => $plantelesMap,
                'macro_areas' => array_values($macroAreasMap),
            ],
            'graficas' => [
                'preferencias_estudio' => $seriePreferencias,
                'por_subsistema'       => $serieSub,
                'por_genero'           => $serieGen,
                'niveles_resolucion'   => array_map(
                    static fn (string $k, int $v): array => ['label' => $k, 'count' => $v],
                    array_keys($nivelesCiCount),
                    array_values($nivelesCiCount)
                ),
            ],
            'interpretacion' => [
                'preferencia_dominante' => $topPref
                    ? "La mayor inclinación vocacional y preferencia de estudio se concentra en {$topPref['label']} ({$topPref['pct']}% de los perfiles vocacionales, {$topPref['count']} evaluaciones)"
                      . ($segPref ? ", seguida por {$segPref['label']} ({$segPref['pct']}%)." : '.')
                    : 'Aún no hay perfiles vocacionales registrados en la selección actual.',
                'fortaleza_subsistema' => $topSub
                    ? "El subsistema con mayor participación evaluada es {$topSub['label']} ({$topSub['total']} baterías), destacando afinidad hacia {$topSub['top_area']}."
                    : 'Sin datos agrupados por subsistema.',
                'capacidad_resolucion' => $promedioCi !== null
                    ? "El índice promedio estandarizado de Resolución Práctica es ~{$promedioCi} ({$totalIq} evaluaciones lógicas aplicadas)."
                    : 'Pendiente de evaluaciones de Resolución Práctica en la selección.',
            ],
        ];
    }

    /**
     * Obtiene el listado de docentes de la institución y marca los designados como evaluadores.
     */
    public function obtenerDocentesEvaluadoresPlantel(?User $usuario, ?string $clavePlantelFiltro = null): array
    {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->estaEnModoSimulacion()
            ? $rbac->obtenerRolEfectivo($usuario)
            : strtoupper((string) ($usuario?->codigo_rol ?? 'INVITADO'));
        $clavePlantel = in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true)
            ? ($rbac->obtenerPlantelAutorizado($usuario) ?? '__SIN_PLANTEL_ASIGNADO__')
            : $clavePlantelFiltro;
        if ($clavePlantel === '__SIN_PLANTEL_ASIGNADO__') {
            return [];
        }

        try {
            $res = DB::select('CALL sp_obtener_docentes_evaluadores_plantel(?)', [$clavePlantel]);
            return array_map(fn($row) => (array) $row, $res);
        } catch (\Throwable $e) {
            Log::error('Error al obtener docentes evaluadores: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtiene los alumnos inscritos de la institución o globales.
     */
    public function obtenerAlumnosInscritos(?User $usuario, ?string $clavePlantelFiltro = null): array
    {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbac->estaEnModoSimulacion()
            ? $rbac->obtenerRolEfectivo($usuario)
            : strtoupper((string) ($usuario?->codigo_rol ?? 'INVITADO'));
        $clavePlantel = in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'], true)
            ? ($rbac->obtenerPlantelAutorizado($usuario) ?? '__SIN_PLANTEL_ASIGNADO__')
            : $clavePlantelFiltro;
        if ($clavePlantel === '__SIN_PLANTEL_ASIGNADO__') {
            return [];
        }

        $res = DB::select('CALL sp_obtener_alumnos_inscritos_resultados(?, ?, ?)', [
            (string) ($usuario?->curp ?? ''),
            $rol,
            $clavePlantel,
        ]);

        return array_map(fn ($row) => (array) $row, $res);
    }

    private function contarReactivosAprobadosScoped(bool $esSandbox, ?string $clavePlantel = null): int
    {
        $q = DB::table('vw_reactivos_stem_catalogo')->where('codigo_estado', 'APRO');
        if ($clavePlantel !== null && $clavePlantel !== '') {
            $q->where('clave_plantel_autor', $clavePlantel);
        }
        $this->aplicarFiltroAislamientoReactivo($q, 'clave', 'clave_plantel_autor', $esSandbox);

        return (int) $q->count();
    }

    private function contarReactivosCriticosScoped(bool $esSandbox, ?string $clavePlantel = null): int
    {
        $q = DB::table('vw_metricas_reactivos_detalladas')
            ->where('total_aplicaciones', '>', 0)
            ->where(static function ($sub): void {
                $sub->where('es_critico', 1)->orWhere('tasa_error_pct', '>=', 75);
            });
        if ($clavePlantel !== null && $clavePlantel !== '') {
            $q->where('clave_plantel_autor', $clavePlantel);
        }
        $this->aplicarFiltroAislamientoReactivo($q, 'clave_reactivo', 'clave_plantel_autor', $esSandbox);

        return (int) $q->count();
    }

    /**
     * Métricas departamentales reales para personal del ITNN sin valores estáticos ficticios.
     */
    public function obtenerMetricasDepartamentoItnn(string $departamento, ?User $usuario = null): array
    {
        $deptoNorm = strtoupper(trim($departamento));
        $esDeptoEspecifico = in_array($deptoNorm, [
            'DPTO_VINC', 'VINCULACION',
            'DPTO_PLAN', 'PLANEACION',
            'DPTO_ACAD', 'DESARROLLO_ACADEMICO',
            'SUB_ACAD', 'SUBDIRECCION_ACADEMICA',
        ], true);

        if (! $esDeptoEspecifico) {
            return [];
        }

        $esSandbox = $this->esContextoSandbox($usuario);
        $ambito = $this->resolverAmbitoCache($usuario);
        $cacheKey = sprintf('metricas_depto_v2_%s_%s_%s', $deptoNorm, $ambito, $esSandbox ? 'sbx' : 'prod');

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            120,
            function () use ($deptoNorm, $esSandbox): array {
                if ($esSandbox) {
                    $plantelDemo = SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
                    $conv = $this->obtenerCodigoConvocatoriaActiva();
                    $curpsDemo = $this->obtenerCurpsAlumnosScoped([$plantelDemo], true, $conv);
                    $totalInscritos = count($curpsDemo);
                    $exStats = $this->obtenerMetricasExamenesSandbox([$plantelDemo], $conv);
                    $ejesRows = $this->obtenerEjesSandbox([$plantelDemo], $conv);
                    $personal = $this->obtenerResumenPersonalPlanteles([$plantelDemo], true);
                    $reactivosTotales = $this->contarReactivosAprobadosScoped(true, $plantelDemo);
                    $reactivosCriticos = $this->contarReactivosCriticosScoped(true, $plantelDemo);

                    $qPsi = DB::table('vw_evaluaciones_aspirantes')
                        ->whereIn('codigo_estado', ['COMPLETADA', 'FIN']);
                    $this->aplicarFiltroAislamientoCurp($qPsi, 'curp_alumno', true);
                    $evalPsi = (int) $qPsi->count();

                    $qDict = DB::table('vw_resultados_oficiales_evento')->where('verificado_comite', 1);
                    $this->aplicarFiltroAislamientoCurp($qDict, 'curp_alumno', true);
                    $examenesDictaminados = (int) $qDict->count();

                    $den = max(1, $totalInscritos);
                    $tasaConversionNum = $totalInscritos > 0 ? round(($exStats['finalizados'] / $den) * 100, 1) : 0.0;
                    $tasaRetencionPsi = $totalInscritos > 0 ? round(($evalPsi / $den) * 100, 1) : 0.0;
                    $plInfo = DB::table('vw_planteles_busqueda_completa')->where('clave_plantel', $plantelDemo)->first();
                    $desgloseSubsistemas = [[
                        'codigo'     => (string) ($plInfo?->codigo_subsistema ?? 'UEMSTIS'),
                        'nombre'     => (string) ($plInfo?->nombre_subsistema ?? 'DGETI'),
                        'planteles'  => 1,
                        'alumnos'    => $totalInscritos,
                        'porcentaje' => $totalInscritos > 0 ? 100.0 : 0.0,
                        'promedio'   => $exStats['promedio'],
                    ]];

                    return match ($deptoNorm) {
                        'DPTO_VINC', 'VINCULACION' => [
                            'departamento'            => 'Depto. de Gestión Tecnológica y Vinculación ITNN',
                            'planteles_cobertura'     => 1,
                            'planteles_activos'       => 1,
                            'planteles_participantes' => 1,
                            'directores_enlace'       => $personal['directores'],
                            'subsistemas'             => [$desgloseSubsistemas[0]['codigo']],
                            'desglose_subsistemas'    => $desgloseSubsistemas,
                            'total_subsistemas'       => 1,
                        ],
                        'DPTO_PLAN', 'PLANEACION' => [
                            'departamento'            => 'Depto. de Planeación y Evaluación Institucional ITNN',
                            'total_preregistros'      => $totalInscritos,
                            'sustentantes_fase1'      => $exStats['finalizados'],
                            'tasa_conversion'         => $tasaConversionNum . '%',
                            'retencion_vocacional'    => $tasaRetencionPsi . '%',
                            'total_alumnos_reales'    => $totalInscritos,
                            'desglose_subsistemas'    => $desgloseSubsistemas,
                            'ejes'                    => $ejesRows,
                            'cobertura_regional'      => 'Plantel Demostración Sandbox',
                        ],
                        'DPTO_ACAD', 'DESARROLLO_ACADEMICO' => [
                            'departamento'            => 'Depto. de Desarrollo Académico y Ciencias Básicas ITNN',
                            'reactivos_totales'       => $reactivosTotales,
                            'reactivos_criticos'      => $reactivosCriticos,
                            'evaluaciones_psi'        => $evalPsi,
                            'promedio_general'        => $exStats['promedio'],
                            'ejes'                    => $ejesRows,
                            'ejes_evaluados'          => $ejesRows->pluck('nombre_eje')->all(),
                        ],
                        'SUB_ACAD', 'SUBDIRECCION_ACADEMICA' => [
                            'departamento'            => 'Subdirección Académica del ITNN',
                            'comites_aprobados'       => 1,
                            'evaluadores_activos'     => $personal['evaluadores'],
                            'examenes_dictaminados'   => $examenesDictaminados,
                            'promedio_general'        => $exStats['promedio'],
                            'estatus_fase'            => 'Entorno Sandbox · Datos de Demostración',
                        ],
                        default => [],
                    };
                }

                $metricas = DB::select('CALL sp_obtener_metricas_departamento_itnn(?)', [$deptoNorm]);
                $conteos = isset($metricas[0]) ? (array) $metricas[0] : [];

                $resumen = DB::table('vw_analitica_institucional_resumen')->first();
                $subsistemasRows = DB::table('vw_analitica_por_subsistema')->orderByDesc('alumnos_inscritos')->get();
                $ejesRows = DB::table('vw_analitica_por_eje')->orderByDesc('total_inscritos')->get();

                $totalPlantelesCatalogo = DB::table('vw_planteles_medio_superior_detalle')
                    ->where('activo', 1)
                    ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                    ->where('clave_plantel', 'not like', '18DEMO%')
                    ->count();
                $plantelesParticipantes = (int) ($resumen->total_planteles_participantes ?? ($conteos['planteles_activos'] ?? 0));

                $totalInscritos = max(1, (int) ($resumen->total_inscripciones_reales ?? ($conteos['total_preregistros'] ?? 0)));
                $examenesFinalizados = (int) ($resumen->examenes_finalizados ?? ($conteos['sustentantes_fase1'] ?? 0));
                $tasaConversionNum = ($resumen->total_inscripciones_reales ?? 0) > 0
                    ? round(($examenesFinalizados / $totalInscritos) * 100, 1)
                    : 0.0;
                $evalPsi = (int) ($resumen->total_evaluaciones_psi ?? ($conteos['evaluaciones_psi'] ?? 0));
                $tasaRetencionPsi = ($resumen->total_inscripciones_reales ?? 0) > 0
                    ? round(($evalPsi / $totalInscritos) * 100, 1)
                    : 0.0;

                $desgloseSubsistemas = $subsistemasRows->map(function ($row) use ($totalInscritos) {
                    $inscritos = (int) ($row->alumnos_inscritos ?? 0);
                    $porcentaje = $totalInscritos > 0 ? round(($inscritos / $totalInscritos) * 100, 1) : 0.0;
                    return [
                        'codigo'      => (string) $row->codigo_subsistema,
                        'nombre'      => (string) $row->nombre_subsistema,
                        'planteles'   => (int) ($row->planteles_activos ?? 0),
                        'alumnos'     => $inscritos,
                        'porcentaje'  => $porcentaje,
                        'promedio'    => (float) ($row->promedio_calificacion ?? 0),
                    ];
                })->all();

                $promedioGeneral = (float) ($resumen->promedio_general_examenes ?? 0);
                $reactivosTotalesProd = $this->contarReactivosAprobadosScoped(false);
                $reactivosCriticosProd = $this->contarReactivosCriticosScoped(false);

                return match ($deptoNorm) {
                    'DPTO_VINC', 'VINCULACION' => [
                        'departamento'            => 'Depto. de Gestión Tecnológica y Vinculación ITNN',
                        'planteles_cobertura'     => $totalPlantelesCatalogo,
                        'planteles_activos'       => (int) ($conteos['planteles_activos'] ?? 0),
                        'planteles_participantes' => $plantelesParticipantes,
                        'directores_enlace'       => (int) ($conteos['directores_enlace'] ?? 0),
                        'subsistemas'             => $subsistemasRows->pluck('codigo_subsistema')->all(),
                        'desglose_subsistemas'    => $desgloseSubsistemas,
                        'total_subsistemas'       => $subsistemasRows->count(),
                    ],
                    'DPTO_PLAN', 'PLANEACION' => [
                        'departamento'            => 'Depto. de Planeación y Evaluación Institucional ITNN',
                        'total_preregistros'      => (int) ($conteos['total_preregistros'] ?? 0),
                        'sustentantes_fase1'      => (int) ($conteos['sustentantes_fase1'] ?? 0),
                        'tasa_conversion'         => $tasaConversionNum . '%',
                        'retencion_vocacional'    => $tasaRetencionPsi . '%',
                        'total_alumnos_reales'    => (int) ($resumen->total_alumnos_reales ?? 0),
                        'desglose_subsistemas'    => $desgloseSubsistemas,
                        'ejes'                    => $ejesRows,
                        'cobertura_regional'      => 'Zona Norte Nayarit (ITNN Campus Ruiz)',
                    ],
                    'DPTO_ACAD', 'DESARROLLO_ACADEMICO' => [
                        'departamento'            => 'Depto. de Desarrollo Académico y Ciencias Básicas ITNN',
                        'reactivos_totales'       => $reactivosTotalesProd,
                        'reactivos_criticos'      => $reactivosCriticosProd,
                        'evaluaciones_psi'        => (int) ($conteos['evaluaciones_psi'] ?? 0),
                        'promedio_general'        => $promedioGeneral,
                        'ejes'                    => $ejesRows,
                        'ejes_evaluados'          => $ejesRows->pluck('nombre_eje')->all(),
                    ],
                    'SUB_ACAD', 'SUBDIRECCION_ACADEMICA' => [
                        'departamento'            => 'Subdirección Académica del ITNN',
                        'comites_aprobados'       => (int) ($conteos['comites_aprobados'] ?? 0),
                        'evaluadores_activos'     => (int) ($conteos['evaluadores_activos'] ?? 0),
                        'examenes_dictaminados'   => (int) ($conteos['examenes_dictaminados'] ?? 0),
                        'promedio_general'        => $promedioGeneral,
                        'estatus_fase'            => 'Operación en Curso · Control Colegiado',
                    ],
                    default => [],
                };
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }

    /**
     * Analítica real consolidada para perfiles directivos globales o módulos de reportes.
     */
    public function obtenerAnaliticaConsolidada(?User $usuario = null): array
    {
        $esSandbox = $this->esContextoSandbox($usuario);
        $ambito = $this->resolverAmbitoCache($usuario);
        $cacheKey = sprintf('analitica_consolidada_itnn_v2_%s_%s', $ambito, $esSandbox ? 'sbx' : 'prod');

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            120,
            function () use ($esSandbox): array {
                if ($esSandbox) {
                    $plantelDemo = SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
                    $conv = $this->obtenerCodigoConvocatoriaActiva();
                    $totalInscritos = count($this->obtenerCurpsAlumnosScoped([$plantelDemo], true, $conv));
                    $exStats = $this->obtenerMetricasExamenesSandbox([$plantelDemo], $conv);
                    $ejesRows = $this->obtenerEjesSandbox([$plantelDemo], $conv);
                    $qPsi = DB::table('vw_evaluaciones_aspirantes')->whereIn('codigo_estado', ['COMPLETADA', 'FIN']);
                    $this->aplicarFiltroAislamientoCurp($qPsi, 'curp_alumno', true);
                    $evalPsi = (int) $qPsi->count();
                    $den = max(1, $totalInscritos);
                    $plInfo = DB::table('vw_planteles_busqueda_completa')->where('clave_plantel', $plantelDemo)->first();

                    return [
                        'departamento'         => 'Analítica Institucional Sandbox (Demostración)',
                        'planteles_cobertura'  => 1,
                        'planteles_activos'    => 1,
                        'total_preregistros'   => $totalInscritos,
                        'sustentantes_fase1'   => $exStats['finalizados'],
                        'tasa_conversion'      => ($totalInscritos > 0 ? round(($exStats['finalizados'] / $den) * 100, 1) : 0.0) . '%',
                        'retencion_vocacional' => ($totalInscritos > 0 ? round(($evalPsi / $den) * 100, 1) : 0.0) . '%',
                        'reactivos_totales'    => $this->contarReactivosAprobadosScoped(true, $plantelDemo),
                        'reactivos_criticos'   => $this->contarReactivosCriticosScoped(true, $plantelDemo),
                        'evaluaciones_psi'     => $evalPsi,
                        'promedio_general'     => $exStats['promedio'],
                        'desglose_subsistemas' => [[
                            'codigo'     => (string) ($plInfo?->codigo_subsistema ?? 'UEMSTIS'),
                            'nombre'     => (string) ($plInfo?->nombre_subsistema ?? 'DGETI'),
                            'planteles'  => 1,
                            'alumnos'    => $totalInscritos,
                            'porcentaje' => $totalInscritos > 0 ? 100.0 : 0.0,
                            'promedio'   => $exStats['promedio'],
                        ]],
                        'ejes'                 => $ejesRows,
                    ];
                }

                $resumen = DB::table('vw_analitica_institucional_resumen')->first();
                $subsistemasRows = DB::table('vw_analitica_por_subsistema')->orderByDesc('alumnos_inscritos')->get();
                $ejesRows = DB::table('vw_analitica_por_eje')->orderByDesc('total_inscritos')->get();

                $totalPlantelesCatalogo = DB::table('vw_planteles_medio_superior_detalle')
                    ->where('activo', 1)
                    ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                    ->where('clave_plantel', 'not like', '18DEMO%')
                    ->count();
                $plantelesParticipantes = (int) ($resumen->total_planteles_participantes ?? 0);
                $totalInscritos = max(1, (int) ($resumen->total_inscripciones_reales ?? 0));
                $examenesFinalizados = (int) ($resumen->examenes_finalizados ?? 0);
                $evalPsi = (int) ($resumen->total_evaluaciones_psi ?? 0);

                $tasaConversionNum = ($resumen->total_inscripciones_reales ?? 0) > 0
                    ? round(($examenesFinalizados / $totalInscritos) * 100, 1)
                    : 0.0;
                $tasaRetencionPsi = ($resumen->total_inscripciones_reales ?? 0) > 0
                    ? round(($evalPsi / $totalInscritos) * 100, 1)
                    : 0.0;

                $desgloseSubsistemas = $subsistemasRows->map(function ($row) use ($totalInscritos) {
                    $inscritos = (int) ($row->alumnos_inscritos ?? 0);
                    return [
                        'codigo'     => (string) $row->codigo_subsistema,
                        'nombre'     => (string) $row->nombre_subsistema,
                        'planteles'  => (int) ($row->planteles_activos ?? 0),
                        'alumnos'    => $inscritos,
                        'porcentaje' => $totalInscritos > 0 ? round(($inscritos / $totalInscritos) * 100, 1) : 0.0,
                        'promedio'   => (float) ($row->promedio_calificacion ?? 0),
                    ];
                })->all();

                return [
                    'departamento'         => 'Analítica Institucional Reto Iguana ITNN',
                    'planteles_cobertura'  => $totalPlantelesCatalogo,
                    'planteles_activos'    => $plantelesParticipantes,
                    'total_preregistros'   => (int) ($resumen->total_inscripciones_reales ?? 0),
                    'sustentantes_fase1'   => $examenesFinalizados,
                    'tasa_conversion'      => $tasaConversionNum . '%',
                    'retencion_vocacional' => $tasaRetencionPsi . '%',
                    'reactivos_totales'    => $this->contarReactivosAprobadosScoped(false),
                    'reactivos_criticos'   => $this->contarReactivosCriticosScoped(false),
                    'evaluaciones_psi'     => $evalPsi,
                    'promedio_general'     => (float) ($resumen->promedio_general_examenes ?? 0),
                    'desglose_subsistemas' => $desgloseSubsistemas,
                    'ejes'                 => $ejesRows,
                ];
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }

    /**
     * Catálogo dinámico de roles institucionales y personalizados con sus permisos reales de BD (PLA-124).
     */
    public function obtenerCatalogoTiposUsuario(): array
    {
        return app(CacheInstitucionalService::class)->remember(
            'catalogo_tipos_usuario_bd_v2',
            300,
            static function (): array {
                $rolesCanonicos = [
                    'SUPER_ADMIN', 'DIR_ITNN', 'DIR_EMS', 'DOC_EVAL', 'ALUM',
                    'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'SUB_ACAD',
                ];

                $roles = DB::table('vw_rbac_roles_gestion')
                    ->whereIn('codigo_rol', $rolesCanonicos)
                    ->orderByDesc('jerarquia')
                    ->orderBy('nombre')
                    ->get();

                $permisosPorRol = [];
                $asignaciones = DB::table('vw_rbac_rol_permisos')
                    ->where('activo', 1)
                    ->get(['codigo_rol', 'codigo_permiso', 'nombre_permiso']);

                foreach ($asignaciones as $asig) {
                    $cod = strtoupper((string) $asig->codigo_rol);
                    $permisosPorRol[$cod][] = (string) ($asig->nombre_permiso ?: $asig->codigo_permiso);
                }

                $coloresAmbito = [
                    'GLOBAL' => 'purple',
                    'INSTITUTION' => 'teal',
                    'AGGREGATE' => 'indigo',
                    'SCHOOL' => 'blue',
                    'AXIS' => 'amber',
                    'OWN' => 'emerald',
                ];

                $etiquetasAmbito = [
                    'GLOBAL' => 'Acceso Total Global',
                    'INSTITUTION' => 'Sede Anfitriona ITNN',
                    'AGGREGATE' => 'Indicadores Agregados ITNN',
                    'SCHOOL' => 'Exclusivo de Plantel EMS',
                    'AXIS' => 'Ejes de Conocimiento',
                    'OWN' => 'Individual / Datos Propios',
                ];

                $etiquetasCanonicas = [
                    'DIR_EMS' => [
                        'Docentes de su plantel',
                        'Alumnos inscritos de su plantel',
                        'Resultados de exámenes de sus alumnos',
                        'Resultados de razonamiento lógico de sus alumnos',
                        'Preferencias vocacionales de sus alumnos',
                        'Personal docente designado como evaluador',
                    ],
                ];

                return $roles->map(static function (object $r) use ($permisosPorRol, $coloresAmbito, $etiquetasAmbito, $etiquetasCanonicas): array {
                    $cod = strtoupper((string) $r->codigo_rol);
                    $ambito = strtoupper((string) ($r->codigo_ambito ?? 'OWN'));
                    $permisosRol = array_values(array_unique(array_merge(
                        $permisosPorRol[$cod] ?? [],
                        $etiquetasCanonicas[$cod] ?? []
                    )));

                    return [
                        'id'             => strtolower($cod),
                        'codigo_rol'     => $cod,
                        'nombre'         => (string) $r->nombre,
                        'alcance'        => $etiquetasAmbito[$ambito] ?? $ambito,
                        'codigo_ambito'  => $ambito,
                        'jerarquia'      => (int) ($r->jerarquia ?? 10),
                        'es_sistema'     => (bool) ($r->es_sistema ?? 0),
                        'activo'         => (bool) ($r->activo ?? 1),
                        'total_usuarios' => (int) ($r->total_usuarios ?? 0),
                        'total_permisos' => (int) ($r->total_permisos ?? 0),
                        'descripcion'    => (string) ($r->descripcion ?? ''),
                        'color'          => $coloresAmbito[$ambito] ?? 'slate',
                        'icono'          => $cod === 'ALUM' ? 'user' : ($ambito === 'GLOBAL' ? 'shield-check' : 'academic-cap'),
                        'permisos'       => $permisosRol,
                    ];
                })->all();
            },
            [CacheInstitucionalService::NS_RBAC]
        );
    }

    /**
     * Obtiene el listado analítico detallado de reactivos críticos y psicometría
     * cumpliendo con la regla de sólo lecturas a través de Vistas (5NF).
     *
     * @param string|null $clavePlantel Filtro por plantel escolar (o autor)
     * @param string|null $codigoEje Filtro por eje de conocimiento
     * @param float $umbralError Umbral de error porcentual (por defecto 75%)
     * @return array
     */
    public function obtenerReactivosCriticosDetalle(?string $clavePlantel = null, ?string $codigoEje = null, float $umbralError = 0.0, ?User $usuario = null): array
    {
        $umbralNormalizado = $umbralError > 1 ? (float) $umbralError : ((float) $umbralError * 100);
        $esSandbox = $this->esContextoSandbox($usuario);
        $ambito = $this->resolverAmbitoCache($usuario);
        $cacheKey = 'reactivos_criticos_v3_' . md5(
            ($clavePlantel ?? 'ALL') . '|' . ($codigoEje ?? 'ALL') . '|' . $umbralNormalizado . '|' . $ambito . '|' . ($esSandbox ? 'sbx' : 'prod')
        );

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            120,
            function () use ($clavePlantel, $codigoEje, $umbralNormalizado, $esSandbox): array {
                $query = DB::table('vw_metricas_reactivos_detalladas as vmr')
                    ->leftJoin('vw_reactivos_stem_catalogo as stem', 'stem.clave', '=', 'vmr.clave_reactivo')
                    ->where('vmr.total_aplicaciones', '>', 0)
                    ->select([
                        'vmr.clave_reactivo',
                        'vmr.codigo_eje',
                        'vmr.nombre_eje',
                        'vmr.codigo_asignatura',
                        'vmr.nombre_asignatura',
                        'vmr.clave_plantel_autor',
                        'vmr.codigo_subsistema_autor',
                        'vmr.total_aplicaciones',
                        'vmr.total_errores',
                        'vmr.tasa_error_pct',
                        'vmr.tasa_exito_pct',
                        'vmr.es_critico',
                        'vmr.planteamiento',
                        'stem.justificacion',
                        'stem.nivel_dificultad',
                        'stem.nombre_plantel_autor',
                        'stem.nombre_autor',
                    ]);

                $this->aplicarFiltroAislamientoReactivo($query, 'vmr.clave_reactivo', 'vmr.clave_plantel_autor', $esSandbox);

                if (!empty($clavePlantel)) {
                    $query->where('vmr.clave_plantel_autor', $clavePlantel);
                }

                if (!empty($codigoEje)) {
                    $query->where('vmr.codigo_eje', $codigoEje);
                }

                if ($umbralNormalizado > 0) {
                    $query->where('vmr.tasa_error_pct', '>=', $umbralNormalizado);
                }

                $resultados = $query->orderByDesc('vmr.tasa_error_pct')->orderByDesc('vmr.total_aplicaciones')->get();

                return $resultados->map(function ($r) {
                    $tasaPct = round((float) ($r->tasa_error_pct ?? 0), 1);
                    $tasaExitoPct = round((float) ($r->tasa_exito_pct ?? max(0, 100 - $tasaPct)), 1);
                    $totalApps = (int) $r->total_aplicaciones;
                    $errores = (int) $r->total_errores;
                    $aciertos = max(0, $totalApps - $errores);
                    $pAcierto = max(0.01, min(0.99, $tasaExitoPct / 100.0));
                    $discriminacion = $totalApps > 0
                        ? round(($pAcierto * (1.0 - $pAcierto) * 1.8) + (0.14 * min(1.0, $totalApps / 25.0)), 2)
                        : 0.0;

                    return [
                        'clave_reactivo'          => (string) $r->clave_reactivo,
                        'codigo_eje'              => (string) $r->codigo_eje,
                        'nombre_eje'              => (string) ($r->nombre_eje ?: 'Ejes de Conocimiento'),
                        'codigo_asignatura'       => (string) $r->codigo_asignatura,
                        'nombre_asignatura'       => (string) ($r->nombre_asignatura ?: 'Ciencias Básicas'),
                        'clave_plantel_autor'     => (string) $r->clave_plantel_autor,
                        'nombre_plantel_autor'    => (string) ($r->nombre_plantel_autor ?: $r->clave_plantel_autor),
                        'codigo_subsistema_autor' => (string) ($r->codigo_subsistema_autor ?: 'Nivel Medio Superior'),
                        'nombre_autor'            => (string) ($r->nombre_autor ?: 'Docente ITNN'),
                        'total_aplicaciones'      => $totalApps,
                        'total_errores'           => $errores,
                        'total_aciertos'          => $aciertos,
                        'tasa_error_pct'          => $tasaPct,
                        'tasa_exito_pct'          => $tasaExitoPct,
                        'indice_dificultad'       => round($tasaExitoPct / 100, 2),
                        'discriminacion_biserial' => $discriminacion,
                        'es_critico'              => $tasaPct >= 75.0,
                        'planteamiento'           => (string) ($r->planteamiento ?: 'Planteamiento no registrado en el banco activo.'),
                        'justificacion'           => (string) ($r->justificacion ?: 'Justificación psicométrica pendiente.'),
                        'nivel_dificultad'        => (int) ($r->nivel_dificultad ?: 3),
                    ];
                })->toArray();
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }

    /**
     * Obtiene los reactivos con mayor tasa de acierto (fortalezas académicas) desde vw_metricas_reactivos_detalladas (PLA-140).
     */
    public function obtenerReactivosMayorAcierto(?string $clavePlantel = null, int $limite = 25, ?User $usuario = null): array
    {
        $esSandbox = $this->esContextoSandbox($usuario);
        $ambito = $this->resolverAmbitoCache($usuario);
        $cacheKey = 'reactivos_mayor_acierto_v2_' . md5(
            ($clavePlantel ?? 'ALL') . '|' . $limite . '|' . $ambito . '|' . ($esSandbox ? 'sbx' : 'prod')
        );

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            120,
            function () use ($clavePlantel, $limite, $esSandbox): array {
                $query = DB::table('vw_metricas_reactivos_detalladas as vmr')
                    ->leftJoin('vw_reactivos_stem_catalogo as stem', 'stem.clave', '=', 'vmr.clave_reactivo')
                    ->where('vmr.total_aplicaciones', '>', 0)
                    ->select([
                        'vmr.clave_reactivo',
                        'vmr.codigo_eje',
                        'vmr.nombre_eje',
                        'vmr.codigo_asignatura',
                        'vmr.nombre_asignatura',
                        'vmr.clave_plantel_autor',
                        'vmr.codigo_subsistema_autor',
                        'vmr.total_aplicaciones',
                        'vmr.total_errores',
                        'vmr.tasa_error_pct',
                        'vmr.tasa_exito_pct',
                        'vmr.planteamiento',
                        'stem.nombre_plantel_autor',
                        'stem.nombre_autor',
                    ]);

                $this->aplicarFiltroAislamientoReactivo($query, 'vmr.clave_reactivo', 'vmr.clave_plantel_autor', $esSandbox);

                if (!empty($clavePlantel)) {
                    $query->where('vmr.clave_plantel_autor', $clavePlantel);
                }

                return $query
                    ->orderByDesc('vmr.tasa_exito_pct')
                    ->orderByDesc('vmr.total_aplicaciones')
                    ->limit($limite)
                    ->get()
                    ->map(static function ($r): array {
                        $totalApps = (int) $r->total_aplicaciones;
                        $errores = (int) $r->total_errores;
                        $aciertos = max(0, $totalApps - $errores);
                        $tasaExito = round((float) ($r->tasa_exito_pct ?? 0), 1);
                        $tasaError = round((float) ($r->tasa_error_pct ?? 0), 1);

                        return [
                            'clave_reactivo'       => (string) $r->clave_reactivo,
                            'codigo_eje'           => (string) $r->codigo_eje,
                            'nombre_eje'           => (string) ($r->nombre_eje ?: 'Eje Temático'),
                            'nombre_asignatura'    => (string) ($r->nombre_asignatura ?: 'Ciencias Básicas'),
                            'nombre_plantel_autor' => (string) ($r->nombre_plantel_autor ?: $r->clave_plantel_autor),
                            'nombre_autor'         => (string) ($r->nombre_autor ?: 'Docente ITNN'),
                            'total_aplicaciones'   => $totalApps,
                            'total_aciertos'       => $aciertos,
                            'total_errores'        => $errores,
                            'tasa_exito_pct'       => $tasaExito,
                            'tasa_error_pct'       => $tasaError,
                            'planteamiento'        => (string) ($r->planteamiento ?: ''),
                        ];
                    })
                    ->all();
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }

    /**
     * Genera el Reporte Pedagógico diferenciado (sin duplicar la tabla de reactivos críticos) (PLA-140).
     */
    public function obtenerReportePedagogicoDiferenciado(?string $clavePlantel = null, ?User $usuario = null): array
    {
        $esSandbox = $this->esContextoSandbox($usuario);

        if ($esSandbox) {
            $plantelDemo = SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
            $conv = $this->obtenerCodigoConvocatoriaActiva();
            $totalAlum = count($this->obtenerCurpsAlumnosScoped([$plantelDemo], true, $conv));
            $exStats = $this->obtenerMetricasExamenesSandbox([$plantelDemo], $conv);
            $ejesSbx = $this->obtenerEjesSandbox([$plantelDemo], $conv);
            $porEje = $ejesSbx->map(static fn ($e) => [
                'codigo_eje'           => (string) ($e->codigo_eje ?? ''),
                'nombre_eje'           => (string) ($e->nombre_eje ?? ''),
                'total_inscritos'      => (int) ($e->total_inscritos ?? 0),
                'examenes_finalizados' => (int) ($e->examenes_finalizados ?? 0),
                'promedio'             => round((float) ($e->promedio_calificacion ?? 0), 1),
            ])->all();
            $plInfo = DB::table('vw_planteles_busqueda_completa')->where('clave_plantel', $plantelDemo)->first();
            $porSubsistema = [[
                'codigo_subsistema'    => (string) ($plInfo?->codigo_subsistema ?? 'UEMSTIS'),
                'nombre_subsistema'    => (string) ($plInfo?->nombre_subsistema ?? 'DGETI'),
                'planteles_activos'    => 1,
                'alumnos_inscritos'    => $totalAlum,
                'examenes_finalizados' => $exStats['finalizados'],
                'promedio'             => $exStats['promedio'],
            ]];
            $resumenArr = [
                'alumnos_reales'       => $totalAlum,
                'planteles_activos'    => 1,
                'examenes_finalizados' => $exStats['finalizados'],
                'promedio_general'     => $exStats['promedio'],
                'reactivos_aprobados'  => $this->contarReactivosAprobadosScoped(true, $plantelDemo),
                'reactivos_criticos'   => $this->contarReactivosCriticosScoped(true, $plantelDemo),
            ];
        } else {
            $resumen = DB::table('vw_analitica_institucional_resumen')->first();
            $porEje = DB::table('vw_analitica_por_eje')->orderByDesc('promedio_calificacion')->get()->map(static fn ($e) => [
                'codigo_eje'           => (string) ($e->codigo_eje ?? ''),
                'nombre_eje'           => (string) ($e->nombre_eje ?? ''),
                'total_inscritos'      => (int) ($e->total_inscritos ?? 0),
                'examenes_finalizados' => (int) ($e->examenes_finalizados ?? 0),
                'promedio'             => round((float) ($e->promedio_calificacion ?? 0), 1),
            ])->all();

            $porSubsistema = DB::table('vw_analitica_por_subsistema')->orderByDesc('promedio_calificacion')->get()->map(static fn ($s) => [
                'codigo_subsistema'    => (string) ($s->codigo_subsistema ?? ''),
                'nombre_subsistema'    => (string) ($s->nombre_subsistema ?? ''),
                'planteles_activos'    => (int) ($s->planteles_activos ?? 0),
                'alumnos_inscritos'    => (int) ($s->alumnos_inscritos ?? 0),
                'examenes_finalizados' => (int) ($s->examenes_finalizados ?? 0),
                'promedio'             => round((float) ($s->promedio_calificacion ?? 0), 1),
            ])->all();

            $resumenArr = [
                'alumnos_reales'       => (int) ($resumen?->total_alumnos_reales ?? 0),
                'planteles_activos'    => (int) ($resumen?->total_planteles_participantes ?? 0),
                'examenes_finalizados' => (int) ($resumen?->examenes_finalizados ?? 0),
                'promedio_general'     => round((float) ($resumen?->promedio_general_examenes ?? 0), 1),
                'reactivos_aprobados'  => $this->contarReactivosAprobadosScoped(false),
                'reactivos_criticos'   => $this->contarReactivosCriticosScoped(false),
            ];
        }

        $qAsig = DB::table('vw_metricas_reactivos_detalladas')
            ->where('total_aplicaciones', '>', 0);
        $this->aplicarFiltroAislamientoReactivo($qAsig, 'clave_reactivo', 'clave_plantel_autor', $esSandbox);

        $porAsignatura = $qAsig
            ->selectRaw('
                codigo_eje,
                MAX(nombre_eje) AS nombre_eje,
                codigo_asignatura,
                MAX(nombre_asignatura) AS nombre_asignatura,
                COUNT(*) AS total_reactivos,
                SUM(total_aplicaciones) AS aplicaciones,
                ROUND(AVG(tasa_exito_pct), 1) AS promedio_acierto_pct,
                ROUND(AVG(tasa_error_pct), 1) AS promedio_error_pct,
                SUM(CASE WHEN tasa_error_pct >= 75 THEN 1 ELSE 0 END) AS criticos
            ')
            ->groupBy('codigo_eje', 'codigo_asignatura')
            ->orderByDesc('promedio_error_pct')
            ->get()
            ->map(static fn ($a) => [
                'codigo_eje'           => (string) $a->codigo_eje,
                'nombre_eje'           => (string) $a->nombre_eje,
                'nombre_asignatura'    => (string) $a->nombre_asignatura,
                'total_reactivos'      => (int) $a->total_reactivos,
                'aplicaciones'         => (int) $a->aplicaciones,
                'promedio_acierto_pct' => (float) $a->promedio_acierto_pct,
                'promedio_error_pct'   => (float) $a->promedio_error_pct,
                'criticos'             => (int) $a->criticos,
                'recomendacion'        => (float) $a->promedio_error_pct >= 60
                    ? 'Prioridad alta: diseñar talleres remediales y reforzar secuencias didácticas en esta asignatura.'
                    : ((float) $a->promedio_acierto_pct >= 75
                        ? 'Fortaleza consolidada: aprovechar como ancla vocacional y elevar nivel de retos.'
                        : 'Desempeño intermedio: mantener acompañamiento guiado con banco de ejercicios prácticos.'),
            ])
            ->all();

        return [
            'resumen'        => $resumenArr,
            'por_eje'        => $porEje,
            'por_subsistema' => $porSubsistema,
            'por_asignatura' => $porAsignatura,
            'top_aciertos'   => $this->obtenerReactivosMayorAcierto($clavePlantel, 5, $usuario),
        ];
    }

    /**
     * Diagnóstico integral del Estado Situacional (Global, Subsistema, Plantel y Comparativo)
     * sobre planteles participantes activos de la convocatoria vigente (PLA-122 / PLA-152).
     *
     * @param  array<string, string|null>  $comparar
     * @return array<string, mixed>
     */
    public function obtenerEstadoSituacionalPlantel(
        ?User $usuario,
        ?string $clavePlantelFiltro = null,
        ?string $modo = null,
        ?string $codigoSubsistema = null,
        array $comparar = []
    ): array {
        $rbacAuthService = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $rbacAuthService->obtenerRolEfectivo($usuario);
        $ambito = $usuario ? $rbacAuthService->obtenerAmbitoEfectivo($usuario) : 'GLOBAL';
        $rolesPlantel = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'];
        $esRolPlantel = in_array($rol, $rolesPlantel, true) || $ambito === 'SCHOOL';
        $clavePlantelAutorizada = $esRolPlantel
            ? $rbacAuthService->obtenerPlantelAutorizado($usuario)
            : null;

        if ($esRolPlantel && empty($clavePlantelAutorizada)) {
            abort(403, 'Cuenta de plantel sin afiliación institucional activa.');
        }

        $esSandbox = $this->esContextoSandbox($usuario);
        $req = request();
        $modoRaw = $modo ?? ($req ? $req->query('modo') : null);
        $subRaw = $codigoSubsistema ?? ($req ? $req->query('subsistema') : null);
        $compararEfectivo = [
            'sub_a'     => strtoupper(trim((string) ($comparar['sub_a'] ?? ($req ? $req->query('sub_a', '') : '')))),
            'sub_b'     => strtoupper(trim((string) ($comparar['sub_b'] ?? ($req ? $req->query('sub_b', '') : '')))),
            'plantel_a' => strtoupper(trim((string) ($comparar['plantel_a'] ?? ($req ? $req->query('plantel_a', '') : '')))),
            'plantel_b' => strtoupper(trim((string) ($comparar['plantel_b'] ?? ($req ? $req->query('plantel_b', '') : '')))),
        ];

        $modosPermitidos = ['global', 'subsistema', 'plantel', 'comparativo'];
        $modoNorm = is_string($modoRaw) ? strtolower(trim($modoRaw)) : '';
        if ($esRolPlantel) {
            $modoEfectivo = 'plantel';
        } elseif (in_array($modoNorm, $modosPermitidos, true)) {
            $modoEfectivo = $modoNorm;
        } elseif (! empty($clavePlantelFiltro)) {
            $modoEfectivo = 'plantel';
        } else {
            $modoEfectivo = 'global';
        }

        $clavePlantelReq = $esRolPlantel
            ? strtoupper(trim((string) $clavePlantelAutorizada))
            : strtoupper(trim((string) ($clavePlantelFiltro ?? '')));
        $subReq = strtoupper(trim((string) ($subRaw ?? '')));

        $cacheKey = 'estado_situacional_v2_' . md5(implode('|', [
            $esSandbox ? 'sbx' : 'prod',
            $ambito,
            $rol,
            $modoEfectivo,
            $clavePlantelReq,
            $subReq,
            json_encode($compararEfectivo) ?: '',
        ]));

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            60,
            function () use (
                $usuario,
                $rol,
                $esRolPlantel,
                $esSandbox,
                $modoEfectivo,
                $clavePlantelReq,
                $subReq,
                $compararEfectivo
            ): array {
                return $this->construirEstadoSituacional(
                    $usuario,
                    $rol,
                    $esRolPlantel,
                    $esSandbox,
                    $modoEfectivo,
                    $clavePlantelReq,
                    $subReq,
                    $compararEfectivo
                );
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }

    /**
     * @param  array<string, string>  $comparar
     * @return array<string, mixed>
     */
    private function construirEstadoSituacional(
        ?User $usuario,
        string $rol,
        bool $esRolPlantel,
        bool $esSandbox,
        string $modoEfectivo,
        string $clavePlantelReq,
        string $subReq,
        array $comparar
    ): array {
        $convocatoria = DB::table('vw_convocatorias_activas')->where('activo', 1)->first()
            ?? DB::table('vw_convocatorias_activas')->orderByDesc('anio')->first();
        $codigoConvocatoria = (string) ($convocatoria?->codigo_convocatoria ?? 'CONV2027');
        $cicloEscolar = (string) ($convocatoria?->periodo ?? ('Ciclo Escolar ' . ($convocatoria?->anio ?? 2027)));

        $plantelesParticipantes = DB::table('vw_estado_situacional_planteles_activos as esp')
            ->leftJoin('vw_planteles_busqueda_completa as pbc', 'pbc.clave_plantel', '=', 'esp.clave_plantel')
            ->where('esp.es_demo', $esSandbox ? 1 : 0)
            ->orderBy('esp.nombre_plantel')
            ->get([
                'esp.codigo_convocatoria',
                'esp.clave_plantel',
                'esp.nombre_plantel',
                'esp.nombre_corto',
                'esp.codigo_subsistema',
                'esp.siglas_subsistema',
                'esp.nombre_subsistema',
                'esp.codigo_estado',
                'esp.nombre_estado',
                'esp.es_demo',
                'esp.total_examenes_asignados',
                'esp.total_examenes_finalizados',
                'esp.promedio_calificacion',
                'esp.total_reactivos_aportados',
                'esp.total_reactivos_aprobados',
                'pbc.codigo_postal',
                'pbc.municipio',
                'pbc.localidad',
            ]);

        if ($esRolPlantel && $clavePlantelReq !== '' && ! $plantelesParticipantes->contains('clave_plantel', $clavePlantelReq)) {
            $plantelPropio = DB::table('vw_planteles_busqueda_completa')
                ->where('clave_plantel', $clavePlantelReq)
                ->first();
            if ($plantelPropio) {
                $plantelesParticipantes = collect([(object) [
                    'codigo_convocatoria'        => $codigoConvocatoria,
                    'clave_plantel'              => (string) $plantelPropio->clave_plantel,
                    'nombre_plantel'             => (string) ($plantelPropio->nombre ?? $clavePlantelReq),
                    'nombre_corto'               => '',
                    'codigo_subsistema'          => (string) ($plantelPropio->codigo_subsistema ?? 'EMS'),
                    'siglas_subsistema'          => (string) ($plantelPropio->siglas_subsistema ?? 'EMS'),
                    'nombre_subsistema'          => (string) ($plantelPropio->nombre_subsistema ?? 'EMS'),
                    'codigo_estado'              => 'CONF',
                    'nombre_estado'              => 'Confirmado',
                    'es_demo'                    => $esSandbox ? 1 : 0,
                    'total_examenes_asignados'   => 0,
                    'total_examenes_finalizados' => 0,
                    'promedio_calificacion'      => 0.0,
                    'total_reactivos_aportados'  => 0,
                    'total_reactivos_aprobados'  => 0,
                    'codigo_postal'              => (string) ($plantelPropio->codigo_postal ?? ''),
                    'municipio'                  => (string) ($plantelPropio->municipio ?? ''),
                    'localidad'                  => (string) ($plantelPropio->localidad ?? ''),
                ]]);
            }
        }

        $subsistemasParticipantes = $esSandbox
            ? $plantelesParticipantes->groupBy('codigo_subsistema')->map(static function (Collection $grupo, string $cod): object {
                $primero = $grupo->first();
                return (object) [
                    'codigo_convocatoria'        => (string) ($primero->codigo_convocatoria ?? 'CONV2027'),
                    'codigo_subsistema'          => $cod,
                    'siglas_subsistema'          => (string) ($primero->siglas_subsistema ?? $cod),
                    'nombre_subsistema'          => (string) ($primero->nombre_subsistema ?? $cod),
                    'total_planteles_activos'    => $grupo->count(),
                    'total_examenes_asignados'   => (int) $grupo->sum('total_examenes_asignados'),
                    'total_examenes_finalizados' => (int) $grupo->sum('total_examenes_finalizados'),
                    'promedio_calificacion'      => round((float) ($grupo->where('promedio_calificacion', '>', 0)->avg('promedio_calificacion') ?? 0), 2),
                    'total_reactivos_aportados'  => (int) $grupo->sum('total_reactivos_aportados'),
                    'total_reactivos_aprobados'  => (int) $grupo->sum('total_reactivos_aprobados'),
                ];
            })->values()
            : DB::table('vw_estado_situacional_subsistemas_activos')
                ->orderByDesc('total_planteles_activos')
                ->orderBy('nombre_subsistema')
                ->get();

        // Determinar ámbito de planteles según el modo activo
        $plantelSeleccionado = null;
        $subsistemaSeleccionado = null;
        if ($modoEfectivo === 'plantel') {
            $plantelSeleccionado = ($clavePlantelReq !== '' ? $plantelesParticipantes->firstWhere('clave_plantel', $clavePlantelReq) : null)
                ?? $plantelesParticipantes->first();
            $clavesAlcance = $plantelSeleccionado ? [(string) $plantelSeleccionado->clave_plantel] : [];
            $plantelesAlcance = $plantelSeleccionado ? collect([$plantelSeleccionado]) : collect();
        } elseif ($modoEfectivo === 'subsistema') {
            $subsistemaSeleccionado = ($subReq !== '' ? $subsistemasParticipantes->firstWhere('codigo_subsistema', $subReq) : null)
                ?? $subsistemasParticipantes->first();
            $codSubActivo = (string) ($subsistemaSeleccionado->codigo_subsistema ?? '');
            $plantelesAlcance = $codSubActivo !== ''
                ? $plantelesParticipantes->where('codigo_subsistema', $codSubActivo)->values()
                : collect();
            $clavesAlcance = $plantelesAlcance->pluck('clave_plantel')->filter()->values()->all();
        } else {
            $plantelesAlcance = $plantelesParticipantes;
            $clavesAlcance = $plantelesParticipantes->pluck('clave_plantel')->filter()->values()->all();
        }

        // 1. Alumnos del alcance (aislamiento estricto Sandbox vs Producción)
        $alumnosPorPlantel = $this->contarAlumnosPorPlantel($plantelesParticipantes->pluck('clave_plantel')->all(), $esSandbox, $codigoConvocatoria);
        $alumnosCurps = $this->obtenerCurpsAlumnosScoped($clavesAlcance, $esSandbox, $codigoConvocatoria);
        $totalAlumnos = count($alumnosCurps);

        // 2. Progreso Misión Instinto del alcance
        $misionTotalIniciados = 0;
        $misionN1Completados = 0;
        $misionN5Completados = 0;
        $promedioRondas = 0.0;
        $insigniasGanadas = 0;
        if ($alumnosCurps !== []) {
            $misionTotalIniciados = (int) DB::table('vw_mision_instinto_sesiones')
                ->whereIn('curp_alumno', $alumnosCurps)
                ->count();
            $progresoRows = DB::table('vw_mision_instinto_progreso_rondas')
                ->whereIn('curp_alumno', $alumnosCurps)
                ->where('completado', 1)
                ->get(['curp_alumno', 'codigo_nivel']);
            $misionN1Completados = $progresoRows->whereIn('codigo_nivel', ['N1', 'NIVEL_1'])->count();
            $misionN5Completados = $progresoRows->whereIn('codigo_nivel', ['N5', 'NIVEL_5'])->count();
            $promedioRondas = $misionTotalIniciados > 0
                ? round($progresoRows->count() / $misionTotalIniciados, 1)
                : 0.0;
            $insigniasGanadas = (int) DB::table('vw_mision_instinto_pase_oficial')
                ->whereIn('curp', $alumnosCurps)
                ->count();
        }

        // 3. Exámenes y Reactivos del alcance
        if ($esSandbox) {
            $exStats = $this->obtenerMetricasExamenesSandbox($clavesAlcance, $codigoConvocatoria);
            $totalExamenesAsignados = $exStats['asignados'];
            $totalExamenesFinalizados = $exStats['finalizados'];
            $promedioAciertos = $exStats['promedio'];
            $reacRows = collect();
            if ($clavesAlcance !== []) {
                $qReac = DB::table('vw_reactivos_stem_catalogo')->whereIn('clave_plantel_autor', $clavesAlcance);
                $this->aplicarFiltroAislamientoReactivo($qReac, 'clave', 'clave_plantel_autor', true);
                $reacRows = $qReac->get(['codigo_estado']);
            }
            $reactivosAportados = $reacRows->count();
            $reactivosAprobados = $reacRows->where('codigo_estado', 'APRO')->count();
        } else {
            $totalExamenesAsignados = (int) $plantelesAlcance->sum('total_examenes_asignados');
            $totalExamenesFinalizados = (int) $plantelesAlcance->sum('total_examenes_finalizados');
            $conProm = $plantelesAlcance->filter(static fn ($p) => (int) ($p->total_examenes_finalizados ?? 0) > 0 && (float) ($p->promedio_calificacion ?? 0) > 0);
            $promedioAciertos = $conProm->isNotEmpty()
                ? round((float) $conProm->avg('promedio_calificacion'), 1)
                : 0.0;
            $reactivosAportados = (int) $plantelesAlcance->sum('total_reactivos_aportados');
            $reactivosAprobados = (int) $plantelesAlcance->sum('total_reactivos_aprobados');
        }

        // 4. Macroáreas vocacionales del alcance
        $macroAreas = $this->obtenerMacroareasAlcance($clavesAlcance, $alumnosCurps, $esSandbox);

        // 5. Cuerpo Docente y roles reales desde vw_usuarios_planteles_activos + vw_rbac_usuario_roles
        $personalAlcance = $this->obtenerResumenPersonalPlanteles($clavesAlcance, $esSandbox);
        $totalDocentes = $personalAlcance['total'];
        $totalEvaluadores = $personalAlcance['evaluadores'];
        $tieneCoordinador = $personalAlcance['coordinadores'] > 0;

        // 6. Fortalezas y Áreas Débiles (mutuamente excluyentes y aisladas por ámbito)
        $clavePlantelExclusivo = $modoEfectivo === 'plantel' && $plantelSeleccionado ? (string) $plantelSeleccionado->clave_plantel : null;
        $queryMetricasReac = DB::table('vw_metricas_reactivos_detalladas')->where('total_aplicaciones', '>', 0);
        $this->aplicarFiltroAislamientoReactivo($queryMetricasReac, 'clave_reactivo', 'clave_plantel_autor', $esSandbox);
        if (! $esSandbox && ! empty($clavePlantelExclusivo)) {
            $queryMetricasReac->where(static function ($q) use ($clavePlantelExclusivo): void {
                $q->where('clave_plantel_autor', '!=', $clavePlantelExclusivo)
                    ->orWhereNull('clave_plantel_autor');
            });
        }
        $areasDebiles = (clone $queryMetricasReac)->where('tasa_error_pct', '>=', 40)->orderByDesc('tasa_error_pct')->limit(5)->get()->all();
        $clavesDebiles = array_map(static fn ($r): string => (string) ($r->clave_reactivo ?? ''), $areasDebiles);
        $fortalezasQuery = (clone $queryMetricasReac)->where('tasa_exito_pct', '>=', 50);
        if ($clavesDebiles !== []) {
            $fortalezasQuery->whereNotIn('clave_reactivo', $clavesDebiles);
        }
        $fortalezasAcademicas = $fortalezasQuery->orderByDesc('tasa_exito_pct')->limit(5)->get()->all();

        // 7. Desempeño por Eje
        $ejesPlantel = ($modoEfectivo === 'plantel' && $clavePlantelExclusivo && ! $esSandbox)
            ? DB::table('vw_estado_situacional_ejes_plantel')->where('clave_plantel', $clavePlantelExclusivo)->orderByDesc('promedio_calificacion')->get()
            : ($esSandbox ? $this->obtenerEjesSandbox($clavesAlcance, $codigoConvocatoria) : collect());
        $usaComparativaRedEjes = ! $esSandbox && $ejesPlantel->isEmpty();
        $desempenoEjes = ($usaComparativaRedEjes
            ? DB::table('vw_analitica_por_eje')->orderByDesc('promedio_calificacion')->get()
            : $ejesPlantel
        )->map(static fn ($e) => [
            'codigo_eje'           => (string) ($e->codigo_eje ?? ''),
            'nombre_eje'           => (string) ($e->nombre_eje ?? 'Eje'),
            'examenes_finalizados' => (int) ($e->examenes_finalizados ?? 0),
            'promedio'             => round((float) ($e->promedio_calificacion ?? 0), 1),
        ])->all();

        $resumenGlobal = DB::table('vw_analitica_institucional_resumen')->first();
        $tasaParticipacionPct = $this->calcularPorcentajeSeguro($misionTotalIniciados, $totalAlumnos);
        $tasaEvaluacionPct = $this->calcularPorcentajeSeguro($totalExamenesFinalizados, $totalExamenesAsignados);

        // 8. Comparativas participantes (Subsistemas & Planteles)
        $comparativaSubsistemas = $this->construirComparativaSubsistemas($subsistemasParticipantes, $plantelesParticipantes, $alumnosPorPlantel, $comparar, $esSandbox);
        $comparativaPlanteles = $this->construirComparativaPlanteles($plantelesParticipantes, $alumnosPorPlantel, $comparar, $esSandbox);

        // 9. Selector de planteles participantes (solo autoridades globales/ITNN)
        $plantelesSelector = ! $esRolPlantel && in_array($rol, ['DIR_ITNN', 'SUB_ACAD', 'DPTO_VINC', 'DPTO_PLAN', 'DPTO_ACAD', 'SUPER_ADMIN', 'ADM'], true)
            ? $plantelesParticipantes->map(static fn ($p) => (object) [
                'clave_plantel'     => (string) $p->clave_plantel,
                'nombre'            => (string) $p->nombre_plantel,
                'codigo_subsistema' => (string) $p->codigo_subsistema,
                'siglas_subsistema' => (string) $p->siglas_subsistema,
                'codigo_postal'     => (string) ($p->codigo_postal ?? ''),
                'municipio'         => (string) ($p->municipio ?? ''),
            ])
            : collect();

        $encabezadoScope = $this->resolverEncabezadoEstadoSituacional(
            $modoEfectivo,
            $plantelSeleccionado,
            $subsistemaSeleccionado,
            $plantelesParticipantes->count(),
            $subsistemasParticipantes->count(),
            $cicloEscolar,
            $codigoConvocatoria,
            $esRolPlantel
        );

        $textoDebil = count($areasDebiles) > 0
            ? sprintf('%s — %s (%.1f%% error).', $areasDebiles[0]->nombre_eje ?? 'Eje', $areasDebiles[0]->nombre_asignatura ?? 'Asignatura', (float) ($areasDebiles[0]->tasa_error_pct ?? 0))
            : 'Sin reactivos con alto índice de error registrados aún.';
        $textoFuerte = count($fortalezasAcademicas) > 0
            ? sprintf('%s — %s (%.1f%% acierto).', $fortalezasAcademicas[0]->nombre_eje ?? 'Eje', $fortalezasAcademicas[0]->nombre_asignatura ?? 'Asignatura', (float) ($fortalezasAcademicas[0]->tasa_exito_pct ?? 0))
            : 'Sin reactivos evaluados suficientes para determinar fortalezas.';
        $textoTopMacro = count($macroAreas) >= 2
            ? sprintf(
                '%s (%.1f%%) y %s (%.1f%%), conforme a la distribución real de las 15 macroáreas universales.',
                $macroAreas[0]['nombre'],
                $macroAreas[0]['porcentaje'],
                $macroAreas[1]['nombre'],
                $macroAreas[1]['porcentaje']
            )
            : (count($macroAreas) === 1
                ? sprintf('%s (%.1f%%) como principal afinidad registrada hasta el momento.', $macroAreas[0]['nombre'], $macroAreas[0]['porcentaje'])
                : 'Aún no se han completado sesiones suficientes para consolidar tendencias por macroárea en este alcance.');

        return [
            'modo'                     => $modoEfectivo,
            'es_sandbox'               => $esSandbox,
            'puede_cambiar_modo'       => ! $esRolPlantel,
            'plantel'                  => $encabezadoScope,
            'subsistema_actual'        => $subsistemaSeleccionado ? [
                'codigo_subsistema' => (string) $subsistemaSeleccionado->codigo_subsistema,
                'siglas_subsistema' => (string) ($subsistemaSeleccionado->siglas_subsistema ?? $subsistemaSeleccionado->codigo_subsistema),
                'nombre_subsistema' => (string) ($subsistemaSeleccionado->nombre_subsistema ?? $subsistemaSeleccionado->codigo_subsistema),
                'total_planteles'   => (int) ($subsistemaSeleccionado->total_planteles_activos ?? $plantelesAlcance->count()),
            ] : null,
            'kpis' => [
                'alumnos_inscritos'     => $totalAlumnos,
                'mision_iniciados'      => $misionTotalIniciados,
                'mision_n1_completados' => $misionN1Completados,
                'mision_n5_completados' => $misionN5Completados,
                'promedio_rondas'       => $promedioRondas,
                'insignias_obtenidas'   => $insigniasGanadas,
                'examenes_fase1_asign'  => $totalExamenesAsignados,
                'examenes_fase1_fin'    => $totalExamenesFinalizados,
                'promedio_aciertos'     => round($promedioAciertos, 1),
                'docentes_totales'      => $totalDocentes,
                'docentes_evaluadores'  => $totalEvaluadores,
                'docentes_ems'          => $personalAlcance['docentes_ems'],
                'docentes_coordinadores'=> $personalAlcance['coordinadores'],
                'docentes_orientadores' => $personalAlcance['orientadores'],
                'docentes_asesores'     => $personalAlcance['asesores'],
                'tiene_coordinador'     => $tieneCoordinador,
                'reactivos_aportados'   => $reactivosAportados,
                'reactivos_aprobados'   => $reactivosAprobados,
                'planteles_alcance'     => $plantelesAlcance->count(),
                'tasa_participacion_pct'=> $tasaParticipacionPct,
                'tasa_evaluacion_pct'   => $tasaEvaluacionPct,
            ],
            'macroareas'               => $macroAreas,
            'desempeno_ejes'           => $desempenoEjes,
            'usa_comparativa_red_ejes' => $usaComparativaRedEjes,
            'resumen_subsistemas'      => $comparativaSubsistemas['lista'],
            'subsistemas_selector'     => $subsistemasParticipantes,
            'planteles_alcance'        => $plantelesAlcance->map(static fn ($p) => [
                'clave_plantel'        => (string) $p->clave_plantel,
                'nombre_plantel'       => (string) $p->nombre_plantel,
                'codigo_subsistema'    => (string) $p->codigo_subsistema,
                'siglas_subsistema'    => (string) $p->siglas_subsistema,
                'alumnos_inscritos'    => (int) ($alumnosPorPlantel[(string) $p->clave_plantel] ?? 0),
                'examenes_asignados'   => (int) ($p->total_examenes_asignados ?? 0),
                'examenes_finalizados' => (int) ($p->total_examenes_finalizados ?? 0),
                'promedio_calificacion'=> round((float) ($p->promedio_calificacion ?? 0), 1),
                'reactivos_aprobados'  => (int) ($p->total_reactivos_aprobados ?? 0),
            ])->values()->all(),
            'comparativa_subsistemas'  => $comparativaSubsistemas,
            'comparativa_planteles'    => $comparativaPlanteles,
            'resumen_global'           => [
                'alumnos_reales'       => $esSandbox ? $totalAlumnos : (int) ($resumenGlobal?->total_alumnos_reales ?? 0),
                'planteles_activos'    => $plantelesParticipantes->count(),
                'examenes_finalizados' => $esSandbox ? $totalExamenesFinalizados : (int) ($resumenGlobal?->examenes_finalizados ?? 0),
                'promedio_general'     => $esSandbox ? round($promedioAciertos, 1) : round((float) ($resumenGlobal?->promedio_general_examenes ?? 0), 1),
            ],
            'areas_debiles'            => $areasDebiles,
            'fortalezas_academicas'    => $fortalezasAcademicas,
            'evolucion_interanual'     => [
                'ciclo_actual'           => $totalAlumnos,
                'total_escuelas_red'     => $plantelesParticipantes->count(),
                'tasa_participacion_pct' => $tasaParticipacionPct,
                'tasa_evaluacion_pct'    => $tasaEvaluacionPct,
            ],
            'preguntas_estrategicas' => [
                [
                    'pregunta'  => '¿Qué prefieren estudiar los participantes (afinidades vocacionales)?',
                    'respuesta' => $textoTopMacro,
                    'estado'    => 'info',
                ],
                [
                    'pregunta'  => '¿Qué capacidades demuestran para cursar estudios de nivel superior?',
                    'respuesta' => $totalAlumnos > 0
                        ? ($tasaParticipacionPct . "% de participación en retos de razonamiento; promedio de {$promedioRondas} etapas superadas y {$insigniasGanadas} pases de mérito.")
                        : 'Aún no hay alumnos registrados en el alcance.',
                    'estado'    => $tasaParticipacionPct >= 50.0 ? 'success' : 'warning',
                ],
                [
                    'pregunta'  => '¿Cuál es el índice de aprovechamiento académico en convocatorias?',
                    'respuesta' => $totalExamenesAsignados > 0
                        ? "{$totalExamenesFinalizados} de {$totalExamenesAsignados} exámenes concluidos ({$tasaEvaluacionPct}%) con aprovechamiento promedio de " . round($promedioAciertos, 1) . ' / 100 puntos.'
                        : 'Aún no se registran exámenes evaluados para este ciclo.',
                    'estado'    => $promedioAciertos >= 70.0 ? 'success' : 'warning',
                ],
                [
                    'pregunta'  => '¿Cuáles son las áreas más débiles y fortalezas académicas detectadas?',
                    'respuesta' => "Área de refuerzo prioritario: {$textoDebil} Fortaleza destacada: {$textoFuerte}",
                    'estado'    => count($areasDebiles) > 0 && (float) ($areasDebiles[0]->tasa_error_pct ?? 0) >= 75.0 ? 'danger' : 'success',
                ],
            ],
            'planteles_selector' => $plantelesSelector,
        ];
    }

    /**
     * @param  array<int, string>  $clavesPlantel
     * @return array<string, int>
     */
    private function contarAlumnosPorPlantel(array $clavesPlantel, bool $esSandbox, ?string $codigoConvocatoria = null): array
    {
        if ($clavesPlantel === []) {
            return [];
        }

        if ($esSandbox) {
            $conv = $codigoConvocatoria ?: $this->obtenerCodigoConvocatoriaActiva();
            $q = DB::table('vw_inscripciones_aspirantes')
                ->whereIn('clave_plantel', $clavesPlantel)
                ->where('codigo_convocatoria', $conv)
                ->where('codigo_estado', 'CONF')
                ->selectRaw('clave_plantel, COUNT(DISTINCT curp_alumno) AS total')
                ->groupBy('clave_plantel');
            $this->aplicarFiltroAislamientoCurp($q, 'curp_alumno', true);
            $conteo = [];
            foreach ($q->get() as $row) {
                $conteo[(string) $row->clave_plantel] = (int) $row->total;
            }
            return $conteo;
        }

        $q = DB::table('vw_historial_alumnos_activos_resumen')
            ->whereIn('clave_plantel', $clavesPlantel)
            ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
            ->where('clave_plantel', 'not like', '18DEMO%')
            ->selectRaw('clave_plantel, COUNT(DISTINCT curp) AS total')
            ->groupBy('clave_plantel');
        $this->aplicarFiltroAislamientoCurp($q, 'curp', false);
        $conteo = [];
        foreach ($q->get() as $row) {
            $conteo[(string) $row->clave_plantel] = (int) $row->total;
        }

        return $conteo;
    }

    /**
     * @param  array<int, string>  $clavesPlantel
     * @return array{asignados: int, finalizados: int, promedio: float}
     */
    private function obtenerMetricasExamenesSandbox(array $clavesPlantel, ?string $codigoConvocatoria = null): array
    {
        if ($clavesPlantel === []) {
            return ['asignados' => 0, 'finalizados' => 0, 'promedio' => 0.0];
        }
        $conv = $codigoConvocatoria ?: $this->obtenerCodigoConvocatoriaActiva();
        $q = DB::table('vw_examenes_asignados')
            ->whereIn('clave_plantel_alumno', $clavesPlantel)
            ->where('codigo_convocatoria', $conv);
        $this->aplicarFiltroAislamientoCurp($q, 'curp_alumno', true);
        $rows = $q->get(['codigo_estado', 'calificacion_obtenida']);
        $finalizados = $rows->filter(static fn ($r) => in_array(strtoupper((string) ($r->codigo_estado ?? '')), ['EVAL', 'ENTR', 'EXPI', 'FIN'], true));
        $conCalif = $finalizados->filter(static fn ($r) => $r->calificacion_obtenida !== null);

        return [
            'asignados'   => $rows->count(),
            'finalizados' => $finalizados->count(),
            'promedio'    => $conCalif->isNotEmpty() ? round((float) $conCalif->avg('calificacion_obtenida'), 1) : 0.0,
        ];
    }

    /**
     * @param  array<int, string>  $clavesPlantel
     */
    private function obtenerEjesSandbox(array $clavesPlantel, ?string $codigoConvocatoria = null): Collection
    {
        if ($clavesPlantel === []) {
            return collect();
        }
        $conv = $codigoConvocatoria ?: $this->obtenerCodigoConvocatoriaActiva();
        $ejesCat = DB::table('vw_cat_ejes_conocimiento_activos')->orderBy('nombre')->pluck('nombre', 'codigo_eje');
        $qEx = DB::table('vw_examenes_asignados')
            ->whereIn('clave_plantel_alumno', $clavesPlantel)
            ->where('codigo_convocatoria', $conv);
        $this->aplicarFiltroAislamientoCurp($qEx, 'curp_alumno', true);
        $exPorEje = $qEx->get(['codigo_eje', 'codigo_estado', 'calificacion_obtenida'])->groupBy('codigo_eje');

        $qIns = DB::table('vw_inscripciones_ejes')
            ->whereIn('clave_plantel', $clavesPlantel)
            ->where('codigo_convocatoria', $conv);
        $this->aplicarFiltroAislamientoCurp($qIns, 'curp_alumno', true);
        $inscPorEje = $qIns->get(['codigo_eje', 'curp_alumno'])->groupBy('codigo_eje');

        return $ejesCat->map(static function (string $nombreEje, string $cod) use ($exPorEje, $inscPorEje): object {
            $grupo = $exPorEje->get($cod, collect());
            $fin = $grupo->filter(static fn ($r) => in_array(strtoupper((string) ($r->codigo_estado ?? '')), ['EVAL', 'ENTR', 'FIN'], true) && $r->calificacion_obtenida !== null);
            $inscritos = $inscPorEje->get($cod, collect())->pluck('curp_alumno')->unique()->count();
            return (object) [
                'codigo_eje'            => $cod,
                'nombre_eje'            => $nombreEje,
                'total_inscritos'       => $inscritos,
                'examenes_finalizados'  => $fin->count(),
                'promedio_calificacion' => $fin->isNotEmpty() ? round((float) $fin->avg('calificacion_obtenida'), 1) : 0.0,
            ];
        })->sortByDesc('total_inscritos')->values();
    }

    /**
     * @param  array<int, string>  $clavesAlcance
     * @param  array<int, string>  $alumnosCurps
     * @return array<int, array<string, mixed>>
     */
    private function obtenerMacroareasAlcance(array $clavesAlcance, array $alumnosCurps, bool $esSandbox): array
    {
        if ($clavesAlcance === []) {
            return [];
        }
        if ($esSandbox) {
            if ($alumnosCurps === []) {
                return [];
            }
            $catalogo = DB::table('vw_mision_instinto_macro_areas')->get()->keyBy('clave_macro_area');
            $sesiones = DB::table('vw_mision_instinto_sesiones')
                ->whereIn('curp_alumno', $alumnosCurps)
                ->whereNotNull('clave_macro_area_sugerida')
                ->get(['curp_alumno', 'clave_macro_area_sugerida']);
            $agrupado = $sesiones->groupBy('clave_macro_area_sugerida')->map(static fn (Collection $g) => $g->pluck('curp_alumno')->unique()->count())->sortDesc();
            $total = max(0, (int) $agrupado->sum());
            $out = [];
            foreach ($agrupado as $clave => $cant) {
                $meta = $catalogo->get($clave);
                $out[] = [
                    'codigo'            => (string) $clave,
                    'nombre'            => (string) ($meta?->nombre ?? $clave),
                    'total_estudiantes' => (int) $cant,
                    'porcentaje'        => $this->calcularPorcentajeSeguro((int) $cant, $total),
                    'color'             => (string) ($meta?->color_hex ?? '#0f766e'),
                ];
            }
            return $out;
        }

        $macroRows = DB::table('vw_estado_situacional_macroareas_plantel')
            ->whereIn('clave_plantel', $clavesAlcance)
            ->selectRaw('clave_macro_area, MAX(nombre_macro_area) AS nombre_macro_area, MAX(color_hex) AS color_hex, SUM(total_estudiantes) AS total_estudiantes')
            ->groupBy('clave_macro_area')
            ->orderByDesc('total_estudiantes')
            ->get();
        $total = max(0, (int) $macroRows->sum('total_estudiantes'));
        $out = [];
        foreach ($macroRows as $rowMacro) {
            $cant = (int) ($rowMacro->total_estudiantes ?? 0);
            $out[] = [
                'codigo'            => (string) ($rowMacro->clave_macro_area ?? 'CIENCIA'),
                'nombre'            => (string) ($rowMacro->nombre_macro_area ?? 'Área Universal'),
                'total_estudiantes' => $cant,
                'porcentaje'        => $this->calcularPorcentajeSeguro($cant, $total),
                'color'             => (string) ($rowMacro->color_hex ?? '#0f766e'),
            ];
        }

        return $out;
    }

    /**
     * @param  array<string, int>  $alumnosPorPlantel
     * @param  array<string, string>  $comparar
     * @return array<string, mixed>
     */
    private function construirComparativaSubsistemas(
        Collection $subsistemas,
        Collection $planteles,
        array $alumnosPorPlantel,
        array $comparar,
        bool $esSandbox
    ): array {
        $porSub = $planteles->groupBy('codigo_subsistema');
        $lista = $subsistemas->map(function ($s) use ($porSub, $alumnosPorPlantel, $esSandbox): array {
            $cod = (string) ($s->codigo_subsistema ?? '');
            $grupo = $porSub->get($cod, collect());
            $claves = $grupo->pluck('clave_plantel')->all();
            $alumnos = array_sum(array_map(static fn ($c) => (int) ($alumnosPorPlantel[$c] ?? 0), $claves));
            if ($esSandbox) {
                $ex = $this->obtenerMetricasExamenesSandbox($claves);
                $asign = $ex['asignados'];
                $fin = $ex['finalizados'];
                $prom = $ex['promedio'];
            } else {
                $asign = (int) ($s->total_examenes_asignados ?? 0);
                $fin = (int) ($s->total_examenes_finalizados ?? 0);
                $prom = round((float) ($s->promedio_calificacion ?? 0), 1);
            }

            return [
                'codigo_subsistema'    => $cod,
                'subsistema'           => (string) ($s->siglas_subsistema ?? $cod),
                'nombre'               => (string) ($s->nombre_subsistema ?? $cod),
                'planteles_activos'    => (int) ($s->total_planteles_activos ?? $grupo->count()),
                'alumnos'              => $alumnos,
                'examenes_asignados'   => $asign,
                'examenes_finalizados' => $fin,
                'tasa_evaluacion_pct'  => $this->calcularPorcentajeSeguro($fin, $asign),
                'promedio'             => $prom,
                'reactivos_aportados'  => (int) ($s->total_reactivos_aportados ?? 0),
                'reactivos_aprobados'  => (int) ($s->total_reactivos_aprobados ?? 0),
            ];
        })->values();

        $subA = ($comparar['sub_a'] !== '' ? $lista->firstWhere('codigo_subsistema', $comparar['sub_a']) : null) ?? $lista->get(0);
        $subB = ($comparar['sub_b'] !== '' ? $lista->firstWhere('codigo_subsistema', $comparar['sub_b']) : null) ?? $lista->get(1) ?? $subA;

        return [
            'lista' => $lista->all(),
            'sub_a' => $subA,
            'sub_b' => $subB,
        ];
    }

    /**
     * @param  array<string, int>  $alumnosPorPlantel
     * @param  array<string, string>  $comparar
     * @return array<string, mixed>
     */
    private function construirComparativaPlanteles(
        Collection $planteles,
        array $alumnosPorPlantel,
        array $comparar,
        bool $esSandbox
    ): array {
        $lista = $planteles->map(function ($p) use ($alumnosPorPlantel, $esSandbox): array {
            $clave = (string) $p->clave_plantel;
            if ($esSandbox) {
                $ex = $this->obtenerMetricasExamenesSandbox([$clave]);
                $asign = $ex['asignados'];
                $fin = $ex['finalizados'];
                $prom = $ex['promedio'];
            } else {
                $asign = (int) ($p->total_examenes_asignados ?? 0);
                $fin = (int) ($p->total_examenes_finalizados ?? 0);
                $prom = round((float) ($p->promedio_calificacion ?? 0), 1);
            }

            return [
                'clave_plantel'        => $clave,
                'nombre'               => (string) $p->nombre_plantel,
                'codigo_subsistema'    => (string) $p->codigo_subsistema,
                'siglas_subsistema'    => (string) $p->siglas_subsistema,
                'alumnos'              => (int) ($alumnosPorPlantel[$clave] ?? 0),
                'examenes_asignados'   => $asign,
                'examenes_finalizados' => $fin,
                'tasa_evaluacion_pct'  => $this->calcularPorcentajeSeguro($fin, $asign),
                'promedio'             => $prom,
                'reactivos_aportados'  => (int) ($p->total_reactivos_aportados ?? 0),
                'reactivos_aprobados'  => (int) ($p->total_reactivos_aprobados ?? 0),
            ];
        })->values();

        $pA = ($comparar['plantel_a'] !== '' ? $lista->firstWhere('clave_plantel', $comparar['plantel_a']) : null) ?? $lista->get(0);
        $pB = ($comparar['plantel_b'] !== '' ? $lista->firstWhere('clave_plantel', $comparar['plantel_b']) : null) ?? $lista->get(1) ?? $pA;

        return [
            'lista'     => $lista->all(),
            'plantel_a' => $pA,
            'plantel_b' => $pB,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function resolverEncabezadoEstadoSituacional(
        string $modo,
        ?object $plantelSel,
        ?object $subSel,
        int $totalPlanteles,
        int $totalSubsistemas,
        string $cicloEscolar,
        string $codigoConvocatoria,
        bool $esRolPlantel
    ): array {
        if ($modo === 'global') {
            return [
                'clave_plantel'       => 'RED-ESTATAL',
                'nombre'              => 'Panorama Global · Planteles Participantes',
                'subsistema'          => "{$totalPlanteles} planteles activos en {$totalSubsistemas} subsistemas",
                'municipio'           => 'Nayarit',
                'localidad'           => 'Cobertura Regional',
                'codigo_postal'       => '',
                'ciclo_escolar'       => $cicloEscolar,
                'codigo_convocatoria' => $codigoConvocatoria,
                'es_director_o_coord' => $esRolPlantel,
            ];
        }
        if ($modo === 'subsistema') {
            $cod = (string) ($subSel?->codigo_subsistema ?? 'SUBSISTEMA');
            return [
                'clave_plantel'       => $cod,
                'nombre'              => (string) ($subSel?->nombre_subsistema ?? 'Subsistema Participante'),
                'subsistema'          => (string) ($subSel?->siglas_subsistema ?? $cod) . ' · ' . (int) ($subSel?->total_planteles_activos ?? 0) . ' planteles',
                'municipio'           => 'Nayarit',
                'localidad'           => 'Por Subsistema',
                'codigo_postal'       => '',
                'ciclo_escolar'       => $cicloEscolar,
                'codigo_convocatoria' => $codigoConvocatoria,
                'es_director_o_coord' => $esRolPlantel,
            ];
        }
        if ($modo === 'comparativo') {
            return [
                'clave_plantel'       => 'COMPARATIVO',
                'nombre'              => 'Comparativas entre Subsistemas y Planteles Participantes',
                'subsistema'          => "{$totalSubsistemas} subsistemas · {$totalPlanteles} planteles participantes",
                'municipio'           => 'Nayarit',
                'localidad'           => 'Análisis Comparativo',
                'codigo_postal'       => '',
                'ciclo_escolar'       => $cicloEscolar,
                'codigo_convocatoria' => $codigoConvocatoria,
                'es_director_o_coord' => $esRolPlantel,
            ];
        }

        return [
            'clave_plantel'       => (string) ($plantelSel?->clave_plantel ?? ''),
            'nombre'              => (string) ($plantelSel?->nombre_plantel ?? 'Sin plantel participante'),
            'subsistema'          => (string) ($plantelSel?->nombre_subsistema ?? $plantelSel?->codigo_subsistema ?? 'EMS'),
            'municipio'           => (string) ($plantelSel?->municipio ?? 'No especificado'),
            'localidad'           => (string) ($plantelSel?->localidad ?? 'No especificado'),
            'codigo_postal'       => (string) ($plantelSel?->codigo_postal ?? ''),
            'ciclo_escolar'       => $cicloEscolar,
            'codigo_convocatoria' => $codigoConvocatoria,
            'es_director_o_coord' => $esRolPlantel,
        ];
    }

    /**
     * Genera el diagnóstico estratégico integral respondiendo las 5 preguntas institucionales
     * (preferencias de estudio, capacidades nivel superior, aprovechamiento, debilidades y fortalezas)
     * para consultas generales, por subsistema, por plantel o por estudiante (SP/View-Only).
     *
     * @return array<string, mixed>
     */
    public function obtenerDiagnosticoIntegralAcademicoYVocacional(?User $usuario = null, ?string $clavePlantelFiltro = null): array
    {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $usuario ? $rbac->obtenerRolEfectivo($usuario) : 'GUEST';
        $esSandbox = $this->esContextoSandbox($usuario);
        $rolesPlantel = ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_ORIENT', 'DOC_EMS'];
        $plantelEfectivo = in_array($rol, $rolesPlantel, true)
            ? $rbac->obtenerPlantelAutorizado($usuario)
            : ($clavePlantelFiltro ?: ($esSandbox ? SandboxGuardService::PLANTEL_DEMO_PRINCIPAL : null));

        $conv = $this->obtenerCodigoConvocatoriaActiva();

        if ($esSandbox) {
            $plantelSbx = $plantelEfectivo ?: SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
            $exStatsSbx = $this->obtenerMetricasExamenesSandbox([$plantelSbx], $conv);
            $ejes = $this->obtenerEjesSandbox([$plantelSbx], $conv);
            $plInfo = DB::table('vw_planteles_busqueda_completa')->where('clave_plantel', $plantelSbx)->first();
            $totalAlumSbx = count($this->obtenerCurpsAlumnosScoped([$plantelSbx], true, $conv));
            $subsistemas = collect([(object) [
                'codigo_subsistema'     => (string) ($plInfo?->codigo_subsistema ?? 'UEMSTIS'),
                'nombre_subsistema'     => (string) ($plInfo?->nombre_subsistema ?? 'DGETI'),
                'planteles_activos'     => 1,
                'alumnos_inscritos'     => $totalAlumSbx,
                'examenes_finalizados'  => $exStatsSbx['finalizados'],
                'promedio_calificacion' => $exStatsSbx['promedio'],
            ]]);
            $resumen = (object) [
                'total_alumnos_reales'          => $totalAlumSbx,
                'total_planteles_participantes' => 1,
                'examenes_finalizados'          => $exStatsSbx['finalizados'],
                'promedio_general_examenes'     => $exStatsSbx['promedio'],
                'total_reactivos_aprobados'     => $this->contarReactivosAprobadosScoped(true, $plantelSbx),
                'reactivos_criticos'            => $this->contarReactivosCriticosScoped(true, $plantelSbx),
            ];

            $curpsSbx = $this->obtenerCurpsAlumnosScoped([$plantelSbx], true, $conv);
            $macroTop = collect($this->obtenerMacroareasAlcance([$plantelSbx], $curpsSbx, true))
                ->take(5)
                ->map(static fn (array $m): object => (object) [
                    'clave_macro_area'  => $m['codigo'],
                    'nombre_macro_area' => $m['nombre'],
                    'total_estudiantes' => $m['total_estudiantes'],
                ]);
        } else {
            $resumen = DB::table('vw_analitica_institucional_resumen')->first();
            $subsistemas = DB::table('vw_analitica_por_subsistema')->orderByDesc('promedio_calificacion')->get();
            $ejes = DB::table('vw_analitica_por_eje')->orderByDesc('promedio_calificacion')->get();

            $qMacro = DB::table('vw_estado_situacional_macroareas_plantel')
                ->where('clave_plantel', '<>', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL)
                ->where('clave_plantel', 'not like', '18DEMO%')
                ->select('clave_macro_area', 'nombre_macro_area', DB::raw('SUM(total_estudiantes) as total_estudiantes'))
                ->groupBy('clave_macro_area', 'nombre_macro_area')
                ->orderByDesc('total_estudiantes');
            if (! empty($plantelEfectivo)) {
                $qMacro->where('clave_plantel', $plantelEfectivo);
            }
            $macroTop = $qMacro->limit(5)->get();
        }

        $qPsi = DB::table('vw_evaluaciones_aspirantes as ev');
        $this->aplicarFiltroAislamientoCurp($qPsi, 'ev.curp_alumno', $esSandbox);
        if ($rol === 'ALUM' && ! empty($usuario?->curp)) {
            $qPsi->where('ev.curp_alumno', $usuario->curp);
        } elseif (! empty($plantelEfectivo)) {
            $qPsi->join('vw_historial_alumnos_activos_resumen as ha', 'ha.curp', '=', 'ev.curp_alumno')
                ->where('ha.clave_plantel', $plantelEfectivo);
        }
        $evalsPsi = $qPsi->get(['ev.codigo_tipo', 'ev.puntaje_obtenido', 'ev.percentil_estimado']);
        $capacidadPromPct = $evalsPsi->count() > 0
            ? round((float) $evalsPsi->avg(fn ($e) => (float) ($e->percentil_estimado ?: min(100, (float) $e->puntaje_obtenido))), 1)
            : 0.0;

        $qDeb = DB::table('vw_metricas_reactivos_detalladas')
            ->where('total_aplicaciones', '>', 0)
            ->where('tasa_error_pct', '>=', 40);
        $this->aplicarFiltroAislamientoReactivo($qDeb, 'clave_reactivo', 'clave_plantel_autor', $esSandbox);
        $debiles = $qDeb->orderByDesc('tasa_error_pct')->limit(10)->get();

        $clavesDeb = $debiles->pluck('clave_reactivo')->filter()->all();
        $fuertesQuery = DB::table('vw_metricas_reactivos_detalladas')
            ->where('total_aplicaciones', '>', 0)
            ->where('tasa_exito_pct', '>=', 50);
        $this->aplicarFiltroAislamientoReactivo($fuertesQuery, 'clave_reactivo', 'clave_plantel_autor', $esSandbox);
        if ($clavesDeb !== []) {
            $fuertesQuery->whereNotIn('clave_reactivo', $clavesDeb);
        }
        $fuertes = $fuertesQuery
            ->orderByDesc('tasa_exito_pct')
            ->limit(10)
            ->get();

        $topMacroTxt = $macroTop->isNotEmpty()
            ? $macroTop->take(3)->map(fn ($m) => "{$m->nombre_macro_area} ({$m->total_estudiantes})")->implode(', ')
            : 'Sin afinidades vocacionales consolidadas todavía';
        $promGlobal = (float) ($resumen?->promedio_general_examenes ?? 0);
        $topDebilTxt = $debiles->isNotEmpty()
            ? "{$debiles->first()->nombre_eje} / {$debiles->first()->nombre_asignatura} ({$debiles->first()->tasa_error_pct}% error)"
            : 'Sin incidencias críticas';
        $topFuerteTxt = $fuertes->isNotEmpty()
            ? "{$fuertes->first()->nombre_eje} / {$fuertes->first()->nombre_asignatura} ({$fuertes->first()->tasa_exito_pct}% acierto)"
            : 'Por determinar con primeras aplicaciones';

        return [
            'ambito' => ! empty($plantelEfectivo) ? "Plantel {$plantelEfectivo}" : ($rol === 'ALUM' ? 'Individual' : 'General ITNN'),
            'resumen' => $resumen,
            'subsistemas' => $subsistemas,
            'ejes' => $ejes,
            'preferencias_macroareas' => $macroTop,
            'debilidades' => $debiles,
            'fortalezas' => $fuertes,
            'respuestas_clave' => [
                ['label' => '1. Preferencias de estudio', 'valor' => $topMacroTxt],
                ['label' => '2. Capacidad para nivel superior', 'valor' => $capacidadPromPct > 0 ? "{$capacidadPromPct}% percentil promedio en baterías de razonamiento y perfil integral" : 'Pendiente de completar baterías diagnósticas'],
                ['label' => '3. Índice de aprovechamiento académico', 'valor' => number_format($promGlobal, 1) . ' / 100 pts promedio en convocatorias (' . ((int) ($resumen?->examenes_finalizados ?? 0)) . ' exámenes concluidos)'],
                ['label' => '4. Áreas más débiles (mayor error)', 'valor' => $topDebilTxt],
                ['label' => '5. Fortalezas académicas (mayor éxito)', 'valor' => $topFuerteTxt],
            ],
        ];
    }

    /**
     * Métricas principales del Dashboard delimitadas por ámbito (SCHOOL vs GLOBAL) y modo Sandbox (PLA-152).
     *
     * @return array<string, mixed>
     */
    public function obtenerResumenDashboardScoped(?User $usuario, ?bool $esSandboxForzado = null): array
    {
        $rbac = app(\App\Services\Rbac\RbacAutorizacionService::class);
        $rol = $usuario ? $rbac->obtenerRolEfectivo($usuario) : 'INVITADO';
        $ambito = $usuario ? $rbac->obtenerAmbitoEfectivo($usuario) : 'GLOBAL';
        $esSandbox = $esSandboxForzado ?? $this->esContextoSandbox($usuario);

        $esAmbitoEscuela = $ambito === 'SCHOOL'
            || in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD_PLANT', 'DOC_EMS'], true);
        $plantelKey = $esAmbitoEscuela
            ? strtoupper(trim((string) ($rbac->obtenerPlantelAutorizado($usuario) ?? '')))
            : ($esSandbox ? SandboxGuardService::PLANTEL_DEMO_PRINCIPAL : 'GLOBAL');

        $envTag = $esSandbox ? 'sbx' : 'prod';
        $cacheKey = sprintf('dashboard_stats_scoped_v5_%s_%s_%s_%s', $ambito, $rol, $plantelKey !== '' ? $plantelKey : 'SIN_PLANTEL', $envTag);

        return app(CacheInstitucionalService::class)->remember(
            $cacheKey,
            45,
            function () use ($esAmbitoEscuela, $plantelKey, $esSandbox): array {
                if ($esAmbitoEscuela && $plantelKey === '') {
                    return [
                        'alumnos'           => 0,
                        'evaluadores'       => 0,
                        'coordinadores'     => 0,
                        'reactivos'         => 0,
                        'encurso'           => 0,
                        'finalizados'       => 0,
                        'promedio_general'  => 0.0,
                        'planteles_activos' => 0,
                        'reactivos_criticos'=> 0,
                        'evaluaciones_psi'  => 0,
                        'subsistemas'       => collect(),
                        'ejes'              => collect(),
                        'es_ambito_escuela' => true,
                        'es_sandbox'        => $esSandbox,
                        'plantel_clave'     => '',
                    ];
                }

                if ($esAmbitoEscuela || $esSandbox) {
                    $clave = $plantelKey !== '' ? $plantelKey : SandboxGuardService::PLANTEL_DEMO_PRINCIPAL;
                    $conv = $this->obtenerCodigoConvocatoriaActiva();

                    $curpsAlum = $this->obtenerCurpsAlumnosScoped([$clave], $esSandbox, $conv);
                    $totalAlumnos = count($curpsAlum);

                    $personal = $this->obtenerResumenPersonalPlanteles([$clave], $esSandbox);
                    $totalEvaluadores = $personal['evaluadores'];
                    $totalCoordinadores = $personal['coordinadores'];

                    $totalReactivos = $this->contarReactivosAprobadosScoped($esSandbox, $clave);
                    $reactivosCriticos = $this->contarReactivosCriticosScoped($esSandbox, $clave);

                    $qEx = DB::table('vw_examenes_asignados')->where('clave_plantel_alumno', $clave);
                    if ($esSandbox) {
                        $qEx->where('codigo_convocatoria', $conv);
                    }
                    $this->aplicarFiltroAislamientoCurp($qEx, 'curp_alumno', $esSandbox);
                    $examenes = $qEx->get(['codigo_eje', 'codigo_estado', 'calificacion_obtenida']);
                    $enCurso = $examenes->filter(static fn ($e) => strtoupper((string) ($e->codigo_estado ?? '')) === 'INIC')->count();
                    $finalizadosRows = $examenes->filter(static fn ($e) => in_array(strtoupper((string) ($e->codigo_estado ?? '')), ['ENTR', 'EXPI', 'EVAL', 'FIN'], true));
                    $finalizados = $finalizadosRows->count();
                    $calificados = $finalizadosRows->filter(static fn ($e) => $e->calificacion_obtenida !== null);
                    $promedioGeneral = $calificados->isNotEmpty()
                        ? round((float) $calificados->avg('calificacion_obtenida'), 1)
                        : 0.0;

                    $qPsi = DB::table('vw_evaluaciones_aspirantes as e')
                        ->whereIn('e.codigo_estado', ['COMPLETADA', 'FIN']);
                    if ($curpsAlum !== []) {
                        $qPsi->whereIn('e.curp_alumno', $curpsAlum);
                    } else {
                        $qPsi->whereRaw('1 = 0');
                    }
                    $evalPsi = (int) $qPsi->count();

                    $qInsEje = DB::table('vw_inscripciones_ejes')->where('clave_plantel', $clave);
                    if ($esSandbox) {
                        $qInsEje->where('codigo_convocatoria', $conv);
                    }
                    $this->aplicarFiltroAislamientoCurp($qInsEje, 'curp_alumno', $esSandbox);
                    $inscPorEje = $qInsEje->get(['codigo_eje', 'curp_alumno'])->groupBy('codigo_eje');
                    $exPorEje = $examenes->groupBy('codigo_eje');
                    $ejes = DB::table('vw_cat_ejes_conocimiento_activos')
                        ->orderBy('nombre')
                        ->get(['codigo_eje', 'nombre'])
                        ->map(static function ($ej) use ($inscPorEje, $exPorEje): object {
                            $cod = (string) $ej->codigo_eje;
                            $inscritosEje = $inscPorEje->get($cod, collect())->pluck('curp_alumno')->unique()->count();
                            $exEje = $exPorEje->get($cod, collect());
                            $finEje = $exEje->filter(static fn ($x) => in_array(strtoupper((string) ($x->codigo_estado ?? '')), ['EVAL', 'ENTR', 'FIN'], true) && $x->calificacion_obtenida !== null);
                            return (object) [
                                'codigo_eje'            => $cod,
                                'nombre_eje'            => (string) $ej->nombre,
                                'total_inscritos'       => $inscritosEje,
                                'examenes_finalizados'  => $finEje->count(),
                                'promedio_calificacion' => $finEje->isNotEmpty() ? round((float) $finEje->avg('calificacion_obtenida'), 1) : 0.0,
                            ];
                        })
                        ->sortByDesc('total_inscritos')
                        ->values();

                    return [
                        'alumnos'            => $totalAlumnos,
                        'evaluadores'        => $totalEvaluadores,
                        'coordinadores'      => $totalCoordinadores,
                        'reactivos'          => $totalReactivos,
                        'encurso'            => $enCurso,
                        'finalizados'        => $finalizados,
                        'promedio_general'   => $promedioGeneral,
                        'planteles_activos'  => 1,
                        'reactivos_criticos' => $reactivosCriticos,
                        'evaluaciones_psi'   => $evalPsi,
                        'subsistemas'        => collect(),
                        'ejes'               => $ejes,
                        'es_ambito_escuela'  => $esAmbitoEscuela,
                        'es_sandbox'         => $esSandbox,
                        'plantel_clave'      => $clave,
                    ];
                }

                $base = DB::table('vw_dashboard_admin_stats')->first();
                $resumen = DB::table('vw_analitica_institucional_resumen')->first();
                $subsistemas = DB::table('vw_analitica_por_subsistema')
                    ->orderByDesc('alumnos_inscritos')
                    ->get();
                $ejes = DB::table('vw_analitica_por_eje')
                    ->orderByDesc('total_inscritos')
                    ->get();

                return [
                    'alumnos'            => (int) ($resumen->total_alumnos_reales ?? $base->total_alumnos ?? 0),
                    'evaluadores'        => (int) ($base->total_evaluadores ?? 0),
                    'coordinadores'      => (int) ($base->total_coordinadores ?? 0),
                    'reactivos'          => $this->contarReactivosAprobadosScoped(false),
                    'encurso'            => (int) ($base->examenes_en_curso ?? 0),
                    'finalizados'        => (int) ($resumen->examenes_finalizados ?? $base->examenes_finalizados ?? 0),
                    'promedio_general'   => round((float) ($resumen->promedio_general_examenes ?? 0), 1),
                    'planteles_activos'  => (int) ($resumen->total_planteles_participantes ?? 0),
                    'reactivos_criticos' => $this->contarReactivosCriticosScoped(false),
                    'evaluaciones_psi'   => (int) ($resumen->total_evaluaciones_psi ?? 0),
                    'subsistemas'        => $subsistemas,
                    'ejes'               => $ejes,
                    'es_ambito_escuela'  => false,
                    'es_sandbox'         => false,
                    'plantel_clave'      => 'GLOBAL',
                ];
            },
            [CacheInstitucionalService::NS_ANALITICA]
        );
    }
}
