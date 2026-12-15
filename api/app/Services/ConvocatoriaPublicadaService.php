<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Convocatoria;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Fuente única de verdad para la convocatoria publicada, sus bases normativas,
 * fases, hitos, ejes temáticos, estímulos, comunicados y planteles confirmados.
 *
 * Regla de acceso a datos: todas las consultas SQL directas consumen
 * exclusivamente vistas oficiales (vw_*), apoyadas por relaciones de lectura
 * Eloquent sobre Convocatoria cuando no existe vista equivalente.
 */
class ConvocatoriaPublicadaService
{
    private const TTL_SEGUNDOS = 180;

    /**
     * Retorna el contexto completo de la convocatoria publicada (o de una
     * convocatoria específica) estructurado de forma homogénea para portal
     * público y módulos del dashboard.
     *
     * @return array{
     *     convocatoria: ?object,
     *     convocatoriaModelo: ?Convocatoria,
     *     fases: Collection<int, object>,
     *     secciones: Collection<int, object>,
     *     gruposBases: array{
     *         indicaciones: Collection<int, object>,
     *         reglas: Collection<int, object>,
     *         participacion: Collection<int, object>,
     *         evaluacion_desempate: Collection<int, object>,
     *         reconocimientos_vigencia: Collection<int, object>
     *     },
     *     casosNoPrevistos: object,
     *     hitos: Collection<int, object>,
     *     cronograma: Collection<int, mixed>,
     *     ejes: Collection<int, object>,
     *     estimulos: Collection<int, mixed>,
     *     perfilInstitucional: ?object,
     *     comunicados: Collection<int, object>,
     *     plantelesValidados: array<int, array<string, mixed>>
     * }
     */
    public function obtenerContextoOficial(?string $codigoConvocatoria = null): array
    {
        $codigoSolicitado = $codigoConvocatoria !== null ? strtoupper(trim($codigoConvocatoria)) : '';
        $claveCache = 'convocatoria_publicada_ctx_' . ($codigoSolicitado !== '' ? $codigoSolicitado : 'activa');

        return app(CacheInstitucionalService::class)->remember(
            $claveCache,
            self::TTL_SEGUNDOS,
            fn (): array => $this->construirContexto($codigoSolicitado),
            [CacheInstitucionalService::NS_CONVOCATORIAS]
        );
    }

    /**
     * Obtiene todas las secciones y bloques registrados (activos e inactivos)
     * para administración en el panel de gobernanza.
     *
     * @return Collection<int, object>
     */
    public function obtenerSeccionesParaAdministracion(string $codigoConvocatoria): Collection
    {
        $codigo = strtoupper(trim($codigoConvocatoria));
        if ($codigo === '') {
            return collect();
        }

        try {
            $filas = DB::table('vw_convocatoria_bases_completas')
                ->where('id_convocatoria', $codigo)
                ->orderBy('orden_seccion')
                ->orderBy('orden_bloque')
                ->get();

            return $this->agruparSecciones($filas, false);
        } catch (\Throwable) {
            return collect();
        }
    }

    /**
     * Invalida toda la caché asociada a la convocatoria publicada y al portal.
     */
    public function invalidarCache(): void
    {
        app(CacheInstitucionalService::class)->invalidarNamespace(CacheInstitucionalService::NS_CONVOCATORIAS);

        foreach ([
            'portal:convocatoria_activa_v1',
            'convocatoria_activa_nav',
            'portal_inicio_ejes_v1',
            'portal_planteles_validados_v1',
            'portal_planteles_validados_v2',
            'portal_comunicados_vigentes_v1',
        ] as $clave) {
            Cache::forget($clave);
        }
    }

    /**
     * Construye el paquete completo de datos desde las vistas oficiales.
     */
    private function construirContexto(string $codigoSolicitado): array
    {
        $convocatoria = null;
        try {
            $convocatoria = $codigoSolicitado !== ''
                ? DB::table('vw_convocatorias_catalogo')->where('codigo_convocatoria', $codigoSolicitado)->first()
                : DB::table('vw_convocatorias_activas')->where('activo', 1)->orderByDesc('anio')->first();

            if ($convocatoria === null && $codigoSolicitado === '') {
                $convocatoria = DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->first();
            }
        } catch (\Throwable) {
            $convocatoria = null;
        }

        $codigoConv = (string) ($convocatoria?->codigo_convocatoria ?? '');

        $convocatoriaModelo = null;
        if ($codigoConv !== '') {
            try {
                $convocatoriaModelo = Convocatoria::with(['tracks', 'fases', 'cronograma', 'estimulos'])
                    ->where('codigo_convocatoria', $codigoConv)
                    ->first();
            } catch (\Throwable) {
                $convocatoriaModelo = null;
            }
        }

        $fases = collect();
        if ($codigoConv !== '') {
            try {
                $fases = DB::table('vw_fases_convocatoria')
                    ->where('codigo_convocatoria', $codigoConv)
                    ->orderBy('numero_fase')
                    ->get();
            } catch (\Throwable) {
                $fases = collect();
            }
        }

        $secciones = collect();
        if ($codigoConv !== '') {
            try {
                $filasBases = DB::table('vw_convocatoria_bases_completas')
                    ->where('id_convocatoria', $codigoConv)
                    ->where('seccion_activa', 1)
                    ->orderBy('orden_seccion')
                    ->orderBy('orden_bloque')
                    ->get();

                $secciones = $this->agruparSecciones($filasBases, true);
            } catch (\Throwable) {
                $secciones = collect();
            }
        }

        $gruposBases = $this->clasificarSecciones($secciones);
        $casosNoPrevistos = $this->resolverCasosNoPrevistos($secciones);

        $hitos = collect();
        if ($codigoConv !== '') {
            try {
                $hitos = DB::table('vw_convocatoria_hitos_vigentes')
                    ->where('id_convocatoria', $codigoConv)
                    ->orderBy('orden')
                    ->get();
            } catch (\Throwable) {
                $hitos = collect();
            }
        }

        $cronograma = $convocatoriaModelo?->cronograma ?? collect();
        $estimulos = $convocatoriaModelo?->estimulos ?? collect();

        $ejes = collect();
        try {
            $ejes = DB::table('vw_cat_ejes_conocimiento_activos')
                ->where('activo', 1)
                ->get();
        } catch (\Throwable) {
            $ejes = collect();
        }

        $perfilInstitucional = null;
        try {
            $perfilInstitucional = DB::table('vw_perfil_institucional_publico')->first();
        } catch (\Throwable) {
            $perfilInstitucional = null;
        }

        $comunicados = collect();
        try {
            $comunicados = DB::table('vw_noticias_comunicados_vigentes')
                ->when($codigoConv !== '', static function ($query) use ($codigoConv): void {
                    $query->where(static function ($sub) use ($codigoConv): void {
                        $sub->where('codigo_convocatoria', $codigoConv)
                            ->orWhereNull('codigo_convocatoria');
                    });
                })
                ->orderByDesc('fecha_publicacion')
                ->limit(6)
                ->get();
        } catch (\Throwable) {
            $comunicados = collect();
        }

        $plantelesValidados = $this->obtenerPlantelesConfirmadosNoDemo($codigoConv);

        return [
            'convocatoria'        => $convocatoria,
            'convocatoriaModelo'  => $convocatoriaModelo,
            'fases'               => $fases,
            'secciones'           => $secciones,
            'gruposBases'         => $gruposBases,
            'casosNoPrevistos'    => $casosNoPrevistos,
            'hitos'               => $hitos,
            'cronograma'          => $cronograma,
            'ejes'                => $ejes,
            'estimulos'           => $estimulos,
            'perfilInstitucional' => $perfilInstitucional,
            'comunicados'         => $comunicados,
            'plantelesValidados'  => $plantelesValidados,
        ];
    }

    /**
     * Agrupa filas de `vw_convocatoria_bases_completas` por sección y consolida sus bloques.
     *
     * @param  Collection<int, object>  $filas
     * @return Collection<int, object>
     */
    private function agruparSecciones(Collection $filas, bool $soloBloquesActivos): Collection
    {
        return $filas
            ->groupBy('codigo_seccion')
            ->map(function (Collection $grupo) use ($soloBloquesActivos): object {
                $primera = $grupo->first();
                $bloques = $grupo
                    ->filter(static function (object $b) use ($soloBloquesActivos): bool {
                        if (empty($b->codigo_bloque)) {
                            return false;
                        }

                        return ! $soloBloquesActivos || (int) ($b->bloque_activo ?? 1) === 1;
                    })
                    ->values();

                $textos = $bloques
                    ->pluck('contenido_texto')
                    ->map(static fn ($t): string => trim((string) $t))
                    ->filter(static fn (string $t): bool => $t !== '')
                    ->values()
                    ->all();

                $primerBloque = $bloques->first();

                return (object) [
                    'codigo_seccion'      => (string) ($primera->codigo_seccion ?? ''),
                    'id_convocatoria'     => (string) ($primera->id_convocatoria ?? ''),
                    'codigo_tipo_seccion' => (string) ($primera->codigo_tipo_seccion ?? ''),
                    'nombre_tipo_seccion' => (string) ($primera->nombre_tipo_seccion ?? ''),
                    'titulo_seccion'      => (string) ($primera->titulo_seccion ?? ''),
                    'orden_seccion'       => (int) ($primera->orden_seccion ?? 0),
                    'seccion_activa'      => (int) ($primera->seccion_activa ?? 1),
                    'codigo_bloque'       => (string) ($primerBloque->codigo_bloque ?? ''),
                    'subtitulo'           => (string) ($primerBloque->subtitulo ?? $primera->titulo_seccion ?? ''),
                    'contenido_texto'     => implode("\n\n", $textos),
                    'bloques'             => $bloques,
                ];
            })
            ->sortBy('orden_seccion')
            ->values();
    }

    /**
     * Clasifica las secciones normativas en ejes de lectura homogéneos.
     *
     * @param  Collection<int, object>  $secciones
     * @return array{
     *     indicaciones: Collection<int, object>,
     *     reglas: Collection<int, object>,
     *     participacion: Collection<int, object>,
     *     evaluacion_desempate: Collection<int, object>,
     *     reconocimientos_vigencia: Collection<int, object>
     * }
     */
    private function clasificarSecciones(Collection $secciones): array
    {
        $sinCasos = $secciones->reject(
            static fn (object $s): bool => $s->codigo_seccion === 'SEC-17-CASOS-NO-PREVISTOS'
                || $s->codigo_tipo_seccion === 'CASOS_NO_PREVISTOS'
        );

        $tiposIndicaciones = ['INDICACIONES'];
        $tiposParticipacion = ['DIRIGIDA_A', 'PARTICIPANTES', 'INSCRIPCION', 'DISCIPLINAS'];
        $tiposEvaluacion = ['EVALUACION', 'DESEMPATE', 'FASES', 'ETAPAS', 'CONTINGENCIAS', 'CRONOGRAMA'];
        $tiposReconocimientos = ['PREMIOS', 'PREMIACION', 'RECONOCIMIENTOS', 'FIRMAS'];

        return [
            'indicaciones' => $sinCasos
                ->filter(static fn (object $s): bool => in_array($s->codigo_tipo_seccion, $tiposIndicaciones, true))
                ->values(),
            'participacion' => $sinCasos
                ->filter(static fn (object $s): bool => in_array($s->codigo_tipo_seccion, $tiposParticipacion, true))
                ->values(),
            'evaluacion_desempate' => $sinCasos
                ->filter(static fn (object $s): bool => in_array($s->codigo_tipo_seccion, $tiposEvaluacion, true))
                ->values(),
            'reconocimientos_vigencia' => $sinCasos
                ->filter(static fn (object $s): bool => in_array($s->codigo_tipo_seccion, $tiposReconocimientos, true))
                ->values(),
            'reglas' => $sinCasos
                ->reject(static fn (object $s): bool => in_array(
                    $s->codigo_tipo_seccion,
                    array_merge($tiposIndicaciones, $tiposParticipacion, $tiposEvaluacion, $tiposReconocimientos),
                    true
                ))
                ->values(),
        ];
    }

    /**
     * Garantiza la cláusula obligatoria de Casos No Previstos resuelta por
     * el Comité Académico y Comité Organizador del ITNN.
     *
     * @param  Collection<int, object>  $secciones
     */
    private function resolverCasosNoPrevistos(Collection $secciones): object
    {
        $encontrada = $secciones->first(
            static fn (object $s): bool => $s->codigo_seccion === 'SEC-17-CASOS-NO-PREVISTOS'
                || $s->codigo_tipo_seccion === 'CASOS_NO_PREVISTOS'
        );

        if ($encontrada !== null && trim((string) ($encontrada->contenido_texto ?? '')) !== '') {
            return $encontrada;
        }

        return (object) [
            'codigo_seccion'      => 'SEC-17-CASOS-NO-PREVISTOS',
            'codigo_tipo_seccion' => 'CASOS_NO_PREVISTOS',
            'nombre_tipo_seccion' => 'Casos No Previstos',
            'titulo_seccion'      => 'Casos No Previstos y Disposiciones Finales',
            'subtitulo'           => 'Resolución Definitiva por el Comité Académico y Comité Organizador',
            'contenido_texto'     => 'Todo caso no previsto en la presente convocatoria, así como cualquier situación académica, técnica o administrativa extraordinaria que se presente durante el certamen, será resuelto de manera definitiva e inapelable por el Comité Académico y el Comité Organizador del Instituto Tecnológico del Norte de Nayarit (ITNN).',
            'orden_seccion'       => 17,
        ];
    }

    /**
     * Obtiene planteles validados reales (excluye demo/prueba) para el portal público,
     * enriquecidos con su ubicación postal y emblema oficial.
     *
     * @return array<int, array<string, mixed>>
     */
    private function obtenerPlantelesConfirmadosNoDemo(string $codigoConvocatoria): array
    {
        if ($codigoConvocatoria === '') {
            return [];
        }

        try {
            $clavesReales = DB::table('vw_estado_situacional_planteles_activos')
                ->where('codigo_convocatoria', $codigoConvocatoria)
                ->where('es_demo', 0)
                ->pluck('clave_plantel')
                ->filter()
                ->values()
                ->all();

            if ($clavesReales === []) {
                return [];
            }

            return DB::table('vw_planteles_participantes_postal')
                ->select([
                    'clave_plantel',
                    'nombre_plantel',
                    'nombre',
                    'municipio',
                    'estado',
                    'localidad',
                    'codigo_postal',
                    'codigo_subsistema',
                    'siglas_subsistema',
                    'nombre_subsistema',
                    'logo_subsistema',
                    'logo_plantel',
                    'ruta_emblema',
                    'tipo_sostenimiento',
                ])
                ->whereIn('clave_plantel', $clavesReales)
                ->orderBy('estado')
                ->orderBy('municipio')
                ->orderBy('nombre_plantel')
                ->get()
                ->map(static fn (object $p): array => (array) $p)
                ->toArray();
        } catch (\Throwable) {
            return [];
        }
    }
}
