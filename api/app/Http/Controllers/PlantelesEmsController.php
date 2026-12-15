<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Mail\ActivacionDirectorPlantelMailable;
use App\Models\CatSubsistema;
use App\Models\PlantelConfiguracion;
use App\Models\PlantelMedioSuperior;
use App\Models\User;
use App\Services\Planteles\InscripcionPlantelConvocatoriaService;
use App\Services\Planteles\PersonalPlantelService;
use App\Services\Planteles\PlantelEdicionYNotificacionService;
use App\Services\Planteles\PlantelesV1YActivacionService;
use App\Services\Planteles\UbicacionesNacionalesService;
use DomainException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\View\View;
use Throwable;

class PlantelesEmsController extends Controller
{
    public function __construct(
        private readonly UbicacionesNacionalesService $ubicacionesService,
        private readonly PersonalPlantelService $personalPlantelService,
        private readonly PlantelesV1YActivacionService $activacionV1Service,
        private readonly PlantelEdicionYNotificacionService $edicionService
    ) {}
    /**
     * Resuelve el usuario autenticado desde el guard web o api.
     */

    protected function resolverUsuario(Request $request)
    {
        return $request->user() ?? auth('web')->user() ?? auth('api')->user();
    }

    /**
     * Verifica si el usuario tiene privilegios de edición institucional.
     */

    protected function tienePermisoEdicion(?object $user): bool
    {
        if (!$user) {
            return false;
        }
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        return in_array($rol, [
            'SUPER_ADMIN', 'ADMIN', 'ADM', 'DIR_ITNN',
            'DPTO_VINC', 'VINCULACION', 'DPTO_PLAN', 'PLANEACION',
            'DPTO_ACAD', 'DESARROLLO_ACADEMICO', 'SUB_ACAD'
        ], true);
    }

    /**
     * Convocatoria activa vigente (sólo puede existir una).
     */

    protected function convocatoriaActiva(): ?object
    {
        return DB::table('vw_convocatorias_activas')
            ->orderByDesc('anio')
            ->orderBy('codigo_convocatoria')
            ->first();
    }

    /**
     * Determina si una clave o nombre corresponde a un plantel de pruebas/demo (PLA-148).
     */
    protected function esPlantelPruebaODemo(string $clavePlantel, ?string $nombre = null): bool
    {
        $clave = strtoupper(trim($clavePlantel));
        if (
            str_starts_with($clave, 'TEST')
            || str_starts_with($clave, 'DEMO')
            || str_starts_with($clave, '18DEMO')
            || str_starts_with($clave, 'SBX')
            || str_starts_with($clave, 'PRUEBA')
        ) {
            return true;
        }

        if ($nombre !== null && trim($nombre) !== '') {
            $nom = mb_strtoupper(trim($nombre), 'UTF-8');
            if (
                str_contains($nom, 'PLANTEL COMPLETO TEST')
                || str_contains($nom, 'PLANTEL INCOMPLETO TEST')
                || preg_match('/\b(TEST|DEMO|SANDBOX|PRUEBA)\b/u', $nom) === 1
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * Excluye planteles de pruebas o demostración en consultas de selección al evento vigente (PLA-148).
     */
    protected function excluirPlantelesPruebaYDemo($query, string $colClave = 'p.clave_plantel', string $colNombre = 'p.nombre'): void
    {
        $query->where($colClave, 'not like', 'TEST%')
            ->where($colClave, 'not like', 'DEMO%')
            ->where($colClave, 'not like', '18DEMO%')
            ->where($colClave, 'not like', 'SBX%')
            ->where($colClave, 'not like', 'PRUEBA%')
            ->whereRaw("UPPER(COALESCE({$colNombre}, '')) NOT LIKE '%PLANTEL COMPLETO TEST%'")
            ->whereRaw("UPPER(COALESCE({$colNombre}, '')) NOT LIKE '%PLANTEL INCOMPLETO TEST%'")
            ->whereRaw("UPPER(COALESCE({$colNombre}, '')) NOT LIKE '%SANDBOX%'")
            ->whereRaw("UPPER(COALESCE({$colNombre}, '')) NOT LIKE '%DEMO%'");
    }

    /**
     * Retorna SOLO los planteles inscritos en la convocatoria activa,
     * paginados y filtrados. Si no hay convocatoria activa, la lista es vacía.
     */

    public function index(Request $request): JsonResponse
    {
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        $localidad = trim((string) $request->input('localidad', ''));
        $subsistema = trim((string) $request->input('subsistema', ''));
        $sostenimiento = trim((string) $request->input('sostenimiento', ''));
        $busqueda = trim((string) $request->input('busqueda', ''));
        $perPage = min(30, max(10, (int) $request->input('per_page', 10)));
        $convocatoria = $this->convocatoriaActiva();
        if ($convocatoria === null) {
            return response()->json([
                'success' => true,
                'data' => [],
                'total' => 0,
                'current_page' => 1,
                'last_page' => 1,
                'per_page' => $perPage,
                'convocatoria_activa' => null,
                'message' => 'No hay una convocatoria activa; no existen planteles inscritos.',
            ]);
        }
        $codigoConvocatoria = (string) $convocatoria->codigo_convocatoria;
        // Base: sólo el pivote de la convocatoria activa (participaciones vigentes).
        $query = DB::table('vw_planteles_participantes_convocatoria')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->whereIn('codigo_estado', ['PROP', 'CONF', 'PEND_ACTIVACION', 'EXPIRADO'])
            ->whereNull('deleted_at');
        $actorIndex = $this->resolverUsuario($request);
        $esActorDemo = $actorIndex !== null && (
            str_starts_with(strtoupper((string) ($actorIndex->curp ?? '')), 'DEMO')
            || str_starts_with(strtoupper((string) ($actorIndex->curp ?? '')), 'SBX')
        );
        if (! $esActorDemo) {
            $this->excluirPlantelesPruebaYDemo($query, 'clave_plantel', 'nombre_plantel');
        }
        if (!empty($estado) && $estado !== 'TODOS') {
            $query->where(function ($q) use ($estado) {
                $q->where('estado', $estado)
                  ->orWhere('entidad', $estado);
            });
        }
        if (!empty($municipio) && $municipio !== 'TODOS') {
            $query->where('municipio', $municipio);
        }
        if (!empty($localidad) && $localidad !== 'TODOS') {
            $query->where('localidad', $localidad);
        }
        if (!empty($subsistema) && $subsistema !== 'TODOS') {
            $query->where(function ($q) use ($subsistema) {
                $q->where('codigo_subsistema', $subsistema)
                  ->orWhere('cve_subsistema', $subsistema)
                  ->orWhere('siglas_subsistema', $subsistema);
            });
        }
        if (!empty($sostenimiento) && $sostenimiento !== 'TODOS') {
            $query->where(function ($q) use ($sostenimiento) {
                $q->where('tipo_sostenimiento', $sostenimiento);
                $codigosRegimen = DB::table('vw_cat_tipos_sostenimiento')
                    ->where('regimen_general', $sostenimiento)
                    ->pluck('codigo_sostenimiento')
                    ->toArray();
                if (!empty($codigosRegimen)) {
                    $q->orWhereIn('tipo_sostenimiento', $codigosRegimen);
                }
            });
        }
        if (!empty($busqueda)) {
            $query->where(function ($q) use ($busqueda) {
                $q->where('clave_plantel', 'LIKE', "%{$busqueda}%")
                  ->orWhere('nombre_plantel', 'LIKE', "%{$busqueda}%")
                  ->orWhere('municipio', 'LIKE', "%{$busqueda}%")
                  ->orWhere('localidad', 'LIKE', "%{$busqueda}%")
                  ->orWhere('nombre_subsistema', 'LIKE', "%{$busqueda}%")
                  ->orWhere('siglas_subsistema', 'LIKE', "%{$busqueda}%");
            });
        }
        $planteles = $query->select([
            'clave_plantel',
            'nombre_plantel',
            'nombre_corto',
            'estado',
            'municipio',
            'localidad',
            'nombre_asentamiento',
            'tipo_asentamiento',
            'codigo_postal',
            'id_asentamiento',
            'codigo_subsistema',
            'tipo_sostenimiento',
            'participa_evento',
            'activo',
            'siglas_subsistema',
            'nombre_subsistema',
            'logo_subsistema',
            'logo_plantel',
            'telefono_contacto',
            'correo_contacto',
            'sitio_web',
            'curp_director_actual',
            'nombre_director_manual',
            'estado_participacion',
            'codigo_estado',
            DB::raw('1 as inscrito'),
            'nombre_director',
        ])
        ->orderByDesc('codigo_estado')
        ->orderBy('estado')
        ->orderBy('nombre_plantel')
        ->paginate($perPage);
        $items = collect($planteles->items())
            ->map(function (object $plantel): object {
                $plantel->inscrito = true;
                $curpDir = trim((string) ($plantel->curp_director_actual ?? ''));
                $nomDir = trim((string) ($plantel->nombre_director ?? ($plantel->nombre_director_manual ?? '')));
                $tieneDir = (strlen($curpDir) === 18 && $nomDir !== '');
                $correo = trim((string) ($plantel->correo_contacto ?? ''));
                $tieneCorreo = ($correo !== '' && filter_var($correo, FILTER_VALIDATE_EMAIL) !== false);
                $plantel->tiene_director = $tieneDir;
                $plantel->tiene_correo = $tieneCorreo;
                $estadoCodigo = (string) ($plantel->codigo_estado ?? ($plantel->estado_participacion ?? 'PROP'));
                if ($estadoCodigo === 'CONF') {
                    $plantel->estado_validacion = 'ACTIVO';
                } elseif ($estadoCodigo === 'PEND_ACTIVACION') {
                    $plantel->estado_validacion = 'PENDIENTE_ACTIVACION';
                } elseif ($estadoCodigo === 'EXPIRADO') {
                    $plantel->estado_validacion = 'EXPIRADO';
                } else {
                    $plantel->estado_validacion = (! $tieneDir || ! $tieneCorreo) ? 'INCOMPLETO' : 'PROPUESTO';
                }
                return $plantel;
            })
            ->all();
        return response()->json([
            'success' => true,
            'data' => $items,
            'total' => $planteles->total(),
            'current_page' => $planteles->currentPage(),
            'last_page' => $planteles->lastPage(),
            'per_page' => $planteles->perPage(),
            'convocatoria_activa' => $codigoConvocatoria,
        ]);
    }

    /**
     * Planteles del padrón que AÚN NO están inscritos en la convocatoria activa.
     * Búsqueda por CP, subsistema y cascada estado → municipio → localidad, con
     * los catálogos disponibles para el modal "Agregar plantel".
     */

    public function disponibles(Request $request): JsonResponse
    {
        $convocatoria = $this->convocatoriaActiva();
        $codigoConvocatoria = $convocatoria?->codigo_convocatoria;
        $limite = min(30, max(1, (int) $request->input('limite', 30)));
        $codigoPostal = preg_replace('/\D+/', '', (string) $request->input('codigo_postal', '')) ?? '';
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        $localidad = trim((string) $request->input('localidad', ''));
        $subsistema = trim((string) $request->input('subsistema', $request->input('codigo_subsistema', '')));
        $busqueda = trim((string) $request->input('busqueda', ''));
        $base = DB::table('vw_planteles_medio_superior_detalle as v')
            ->join('planteles_medio_superior as p', 'p.clave_plantel', '=', 'v.clave_plantel')
            ->leftJoin('cat_subsistemas as cs', 'cs.cve_subsistema', '=', 'p.codigo_subsistema')
            ->leftJoin('planteles_configuracion as cfg', 'cfg.clave_plantel', '=', 'p.clave_plantel')
            ->leftJoin('historial_directores_plantel as h', function ($join): void {
                $join->on('h.clave_plantel', '=', 'p.clave_plantel')
                    ->where('h.codigo_estado', '=', 'ACT');
            })
            ->leftJoin('personas as dir', 'dir.curp', '=', 'h.curp')
            ->leftJoin('directores as dd', 'dd.curp', '=', 'h.curp')
            ->whereNull('p.deleted_at')
            ->whereNull('v.deleted_at')
            ->where('p.activo', 1);
        // Excluir planteles de prueba y demostración del selector de incorporación al evento vigente (PLA-148)
        $this->excluirPlantelesPruebaYDemo($base, 'p.clave_plantel', 'p.nombre');
        if ($codigoConvocatoria !== null) {
            $base->whereNotExists(function ($sub) use ($codigoConvocatoria): void {
                $sub->select(DB::raw(1))
                    ->from('vw_convocatoria_planteles_participantes as cpp')
                    ->whereColumn('cpp.clave_plantel', 'p.clave_plantel')
                    ->where('cpp.codigo_convocatoria', '=', $codigoConvocatoria)
                    ->whereIn('cpp.codigo_estado', ['PROP', 'CONF']);
            });
        }
        $aplicarBusqueda = static function ($query) use ($busqueda): void {
            if ($busqueda === '') {
                return;
            }
            $query->where(function ($q) use ($busqueda): void {
                $q->where('p.clave_plantel', 'LIKE', "%{$busqueda}%")
                  ->orWhere('p.nombre', 'LIKE', "%{$busqueda}%")
                  ->orWhere('v.municipio', 'LIKE', "%{$busqueda}%")
                  ->orWhere('v.localidad', 'LIKE', "%{$busqueda}%");
            });
        };
        // Catálogos en cascada calculados sobre los planteles disponibles.
        $facetaBase = function () use ($base, $codigoPostal, $subsistema, $aplicarBusqueda) {
            $query = clone $base;
            if ($codigoPostal !== '') {
                $query->where('v.codigo_postal', $codigoPostal);
            }
            if ($subsistema !== '' && $subsistema !== 'TODOS') {
                $query->where(function ($q) use ($subsistema): void {
                    $q->where('p.codigo_subsistema', $subsistema)
                      ->orWhere('cs.cve_subsistema', $subsistema)
                      ->orWhere('cs.siglas', $subsistema);
                });
            }
            $aplicarBusqueda($query);
            return $query;
        };
        // Catálogo base de estados disponibles y subsistemas activos.
        $estados = (clone $facetaBase())
            ->whereNotNull('v.estado')
            ->where('v.estado', '!=', '')
            ->distinct()
            ->orderBy('v.estado')
            ->pluck('v.estado')
            ->toArray();
        $subsistemas = DB::table('vw_cat_subsistemas_activos')
            ->select(['cve_subsistema', 'nombre_subsistema', 'siglas'])
            ->orderBy('siglas')
            ->get()
            ->map(static fn (object $sub): array => (array) $sub)
            ->all();
        $tieneEstado = $estado !== '' && $estado !== 'TODOS';
        $tieneMunicipio = $municipio !== '' && $municipio !== 'TODOS';
        // Regla PLA-055: sin estado seleccionado el grid queda vacío y sólo se
        // exponen los catálogos base (estados y subsistemas).
        if (! $tieneEstado) {
            return response()->json([
                'success' => true,
                'convocatoria_activa' => $codigoConvocatoria,
                'data' => [],
                'total' => 0,
                'limite' => $limite,
                'catalogos' => [
                    'estados' => $estados,
                    'municipios' => [],
                    'localidades' => [],
                    'subsistemas' => $subsistemas,
                ],
            ]);
        }
        $municipiosQuery = (clone $facetaBase())
            ->whereNotNull('v.municipio')
            ->where('v.municipio', '!=', '')
            ->where(function ($q) use ($estado): void {
                $q->where('v.estado', $estado)->orWhere('v.entidad', $estado);
            });
        $municipios = $municipiosQuery->distinct()->orderBy('v.municipio')->pluck('v.municipio')->toArray();
        // Localidades sólo cuando ya hay municipio seleccionado.
        $localidades = [];
        if ($tieneMunicipio) {
            $localidadesQuery = (clone $facetaBase())
                ->whereNotNull('v.localidad')
                ->where('v.localidad', '!=', '')
                ->where(function ($q) use ($estado): void {
                    $q->where('v.estado', $estado)->orWhere('v.entidad', $estado);
                })
                ->where('v.municipio', $municipio);
            $localidades = $localidadesQuery->distinct()->orderBy('v.localidad')->pluck('v.localidad')->toArray();
        }
        // Catálogo de subsistemas presentes en el ámbito geográfico seleccionado (estado -> municipio -> localidad)
        $subsistemasQuery = (clone $base)
            ->where(function ($q) use ($estado): void {
                $q->where('v.estado', $estado)->orWhere('v.entidad', $estado);
            });
        if ($tieneMunicipio) {
            $subsistemasQuery->where('v.municipio', $municipio);
        }
        if ($localidad !== '' && $localidad !== 'TODOS') {
            $subsistemasQuery->where('v.localidad', $localidad);
        }
        if ($codigoPostal !== '') {
            $subsistemasQuery->where('v.codigo_postal', $codigoPostal);
        }
        $aplicarBusqueda($subsistemasQuery);
        $subsistemas = $subsistemasQuery
            ->whereNotNull('p.codigo_subsistema')
            ->where('p.codigo_subsistema', '!=', '')
            ->select([
                DB::raw('COALESCE(cs.cve_subsistema, p.codigo_subsistema) as cve_subsistema'),
                DB::raw('COALESCE(cs.nombre_subsistema, v.nombre_subsistema, p.codigo_subsistema) as nombre_subsistema'),
                DB::raw('COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema) as siglas'),
            ])
            ->distinct()
            ->orderBy(DB::raw('COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema)'))
            ->get()
            ->map(static fn (object $sub): array => (array) $sub)
            ->all();
        $query = (clone $base);
        if ($codigoPostal !== '') {
            $query->where('v.codigo_postal', $codigoPostal);
        }
        $query->where(function ($q) use ($estado): void {
            $q->where('v.estado', $estado)->orWhere('v.entidad', $estado);
        });
        if ($tieneMunicipio) {
            $query->where('v.municipio', $municipio);
        }
        if ($localidad !== '' && $localidad !== 'TODOS') {
            $query->where('v.localidad', $localidad);
        }
        if ($subsistema !== '' && $subsistema !== 'TODOS') {
            $query->where(function ($q) use ($subsistema): void {
                $q->where('p.codigo_subsistema', $subsistema)
                  ->orWhere('cs.cve_subsistema', $subsistema)
                  ->orWhere('cs.siglas', $subsistema);
            });
        }
        $aplicarBusqueda($query);
        $resultados = $query
            ->orderBy('v.municipio')
            ->orderBy('v.localidad')
            ->orderBy('p.nombre')
            ->limit($limite)
            ->select([
                'p.clave_plantel',
                'p.nombre as nombre_plantel',
                'p.codigo_subsistema',
                'p.tipo_sostenimiento',
                'v.codigo_postal',
                'v.id_asentamiento',
                'v.nombre_asentamiento',
                'v.localidad',
                'v.municipio',
                'v.estado',
                DB::raw('COALESCE(cs.siglas, v.siglas_subsistema, p.codigo_subsistema) as siglas_subsistema'),
                DB::raw('COALESCE(cs.nombre_subsistema, v.nombre_subsistema) as nombre_subsistema'),
                DB::raw('COALESCE(h.curp, cfg.curp_director_actual) as director_curp'),
                DB::raw("COALESCE(NULLIF(TRIM(CONCAT(COALESCE(dir.nombre, ''), ' ', COALESCE(dir.primer_apellido, ''), ' ', COALESCE(dir.segundo_apellido, ''))), ''), cfg.nombre_director_manual) as director_nombre"),
                DB::raw('COALESCE(dir.correo_electronico, dd.correo_institucional, cfg.correo_contacto) as director_correo'),
            ])
            ->get()
            ->map(function (object $fila): array {
                $item = (array) $fila;
                $item['inscrito'] = false;
                $item['director'] = [
                    'curp' => $item['director_curp'] ?? null,
                    'nombre' => $item['director_nombre'] ?? null,
                    'correo' => $item['director_correo'] ?? null,
                ];
                return $item;
            })
            ->all();
        return response()->json([
            'success' => true,
            'convocatoria_activa' => $codigoConvocatoria,
            'data' => $resultados,
            'total' => count($resultados),
            'limite' => $limite,
            'catalogos' => [
                'estados' => $estados,
                'municipios' => $municipios,
                'localidades' => $localidades,
                'subsistemas' => $subsistemas,
            ],
        ]);
    }

    /**
     * Inscribe un plantel del padrón en la convocatoria activa y, opcionalmente,
     * mantiene/actualiza/agrega a su director, enviando el correo de activación.
     */

    public function inscribirParticipante(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para inscribir planteles.'], 403);
        }
        $convocatoria = $this->convocatoriaActiva();
        if ($convocatoria === null) {
            return response()->json(['success' => false, 'message' => 'No hay una convocatoria activa.'], 422);
        }
        $datos = $request->validate([
            'clave_plantel' => 'required|string|max:30',
            'mantener_director' => 'nullable|boolean',
            'director' => 'nullable|array',
            'director.curp' => 'nullable|string|size:18',
            'director.nombre' => 'nullable|string|max:100',
            'director.primer_apellido' => 'nullable|string|max:100',
            'director.segundo_apellido' => 'nullable|string|max:100',
            'director.correo' => 'nullable|email|max:150',
            'director.telefono' => 'nullable|string|max:20',
            'director.codigo_genero' => 'nullable|string|max:10',
            'director.fecha_nacimiento' => 'nullable|date',
            'director.fecha_inicio' => 'nullable|date',
            'director.oficio_designacion' => 'nullable|string|max:100',
            'datos_plantel' => 'nullable|array',
            'datos_plantel.calle_y_numero' => 'nullable|string|max:180',
            'datos_plantel.telefono_contacto' => 'nullable|string|max:25',
            'datos_plantel.correo_contacto' => 'nullable|email|max:150',
            'datos_plantel.sitio_web' => 'nullable|string|max:255',
            'datos_plantel.observaciones' => 'nullable|string|max:500',
        ]);
        $clavePlantelInscribir = trim((string) $datos['clave_plantel']);
        $nombrePlantelInscribir = DB::table('vw_planteles_busqueda_completa')
            ->where('clave_plantel', $clavePlantelInscribir)
            ->value('nombre');
        if ($this->esPlantelPruebaODemo($clavePlantelInscribir, is_string($nombrePlantelInscribir) ? $nombrePlantelInscribir : null)) {
            return response()->json([
                'success' => false,
                'message' => 'No es posible inscribir planteles de prueba o demostración a la convocatoria oficial vigente.',
            ], 422);
        }
        $mantenerDirector = (bool) ($datos['mantener_director'] ?? false);
        $director = null;
        if (! $mantenerDirector && isset($datos['director']) && is_array($datos['director'])) {
            $director = array_filter(
                $datos['director'],
                static fn ($valor): bool => $valor !== null && $valor !== ''
            );
            if (($director['curp'] ?? '') === '' || ($director['correo'] ?? '') === '') {
                return response()->json([
                    'success' => false,
                    'message' => 'Para designar al director se requieren CURP y correo institucional obligatorio.',
                ], 422);
            }
        }
        try {
            $resultado = app(InscripcionPlantelConvocatoriaService::class)
                ->inscribir(
                    (string) $convocatoria->codigo_convocatoria,
                    trim((string) $datos['clave_plantel']),
                    $datos['datos_plantel'] ?? [],
                    $director
                );
        } catch (DomainException $excepcion) {
            return response()->json(['success' => false, 'message' => $excepcion->getMessage()], 422);
        }
        $resultadoDirector = $resultado['director'] ?? null;
        $correoEnviado = false;
        $correoDestino = null;
        $enlaceActivacion = null;
        $avisoCorreo = null;
        if (is_array($resultadoDirector)) {
            $correoDestino = trim((string) ($resultadoDirector['correo'] ?? ($director['correo'] ?? '')));
            $token = trim((string) ($resultadoDirector['token_activacion'] ?? ''));
            $enlaceActivacion = $token !== '' ? url('/activar-cuenta/' . $token) : null;
            $cuentaNueva = (bool) ($resultadoDirector['cuenta_creada'] ?? false) || $enlaceActivacion !== null;
            if ($correoDestino !== '') {
                try {
                    $plantel = DB::table('vw_planteles_busqueda_completa')
                        ->where('clave_plantel', $datos['clave_plantel'])
                        ->first();
                    $nombreDirector = trim(implode(' ', array_filter([
                        (string) ($director['nombre'] ?? ''),
                        (string) ($director['primer_apellido'] ?? ''),
                        (string) ($director['segundo_apellido'] ?? ''),
                    ])));
                    Mail::to($correoDestino)->send(new ActivacionDirectorPlantelMailable(
                        nombreDirector: $nombreDirector !== '' ? $nombreDirector : (string) ($resultadoDirector['curp'] ?? ''),
                        curp: (string) ($resultadoDirector['curp'] ?? ''),
                        correo: $correoDestino,
                        nombrePlantel: (string) ($plantel->nombre ?? $datos['clave_plantel']),
                        clavePlantel: (string) $datos['clave_plantel'],
                        codigoConvocatoria: (string) $convocatoria->codigo_convocatoria,
                        nombreConvocatoria: (string) $convocatoria->nombre,
                        enlaceActivacion: $enlaceActivacion,
                        cuentaNueva: $cuentaNueva,
                    ));
                    $correoEnviado = true;
                } catch (Throwable $excepcion) {
                    report($excepcion);
                    $avisoCorreo = 'La inscripción se guardó, pero se presentó una demora en el envío del correo institucional.';
                }
            }
        }
        $respuesta = [
            'success' => true,
            'inscrito' => true,
            'clave_plantel' => $resultado['clave_plantel'],
            'codigo_convocatoria' => $resultado['codigo_convocatoria'],
            'estado' => $resultado['estado'],
            'estado_participacion' => $resultado['estado'],
            'director' => is_array($resultadoDirector) ? [
                'curp' => $resultadoDirector['curp'] ?? null,
                'correo' => $correoDestino,
                'cuenta_creada' => (bool) ($resultadoDirector['cuenta_creada'] ?? false),
                'mensaje' => $resultadoDirector['mensaje'] ?? null,
            ] : null,
            'correo_enviado' => $correoEnviado,
            'correo_destino' => $correoDestino,
            'message' => "El plantel {$resultado['clave_plantel']} quedó inscrito en la convocatoria {$resultado['codigo_convocatoria']}.",
        ];
        if (! $correoEnviado && $enlaceActivacion !== null) {
            $respuesta['enlace_activacion_respaldo'] = $enlaceActivacion;
        }
        if ($avisoCorreo !== null) {
            $respuesta['aviso_correo'] = $avisoCorreo;
        }
        return response()->json($respuesta);
    }

    /**
     * Quita un plantel de la convocatoria activa.
     *
     * Regla PLA-055: si el plantel ya tiene alumnos inscritos, el pivote NO se
     * elimina (se conserva el histórico) y pasa a estado BAJA; si no tiene
     * alumnos, la fila del pivote se elimina físicamente (modo eliminado).
     * En ambos casos deja de aparecer en el listado (sólo PROP/CONF).
     */

    public function quitarParticipante(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para quitar planteles.'], 403);
        }
        $datos = $request->validate([
            'clave_plantel' => 'required|string|max:30',
        ]);
        $convocatoria = $this->convocatoriaActiva();
        if ($convocatoria === null) {
            return response()->json(['success' => false, 'message' => 'No hay una convocatoria activa.'], 422);
        }
        $clavePlantel = trim((string) $datos['clave_plantel']);
        $codigoConvocatoria = (string) $convocatoria->codigo_convocatoria;
        $participacion = DB::table('vw_convocatoria_planteles_participantes')
            ->where('codigo_convocatoria', $codigoConvocatoria)
            ->where('clave_plantel', $clavePlantel)
            ->whereIn('codigo_estado', ['PROP', 'CONF'])
            ->first();
        if ($participacion === null) {
            return response()->json([
                'success' => false,
                'message' => 'El plantel no está inscrito en la convocatoria activa.',
            ], 404);
        }
        $curpUsuario = $user ? (string) ($user->curp ?? '') : null;
        $motivo = 'Baja PLA-055 con alumnos inscritos';
        $resultadoSp = DB::select('CALL sp_quitar_o_eliminar_participacion_plantel(?, ?, ?, ?)', [
            $codigoConvocatoria,
            $clavePlantel,
            $curpUsuario,
            $motivo,
        ]);
        $modo = $resultadoSp[0]->modo ?? 'eliminado';
        $alumnosInscritos = (int) ($resultadoSp[0]->alumnos_inscritos ?? 0);
        if ($modo === 'baja') {
            Log::info("Plantel {$clavePlantel} dado de BAJA en {$codigoConvocatoria}: {$alumnosInscritos} alumno(s) inscrito(s).");
            return response()->json([
                'success' => true,
                'modo' => 'baja',
                'clave_plantel' => $clavePlantel,
                'codigo_convocatoria' => $codigoConvocatoria,
                'estado_participacion' => 'BAJA',
                'alumnos_inscritos' => $alumnosInscritos,
                'message' => "El plantel {$clavePlantel} se dio de BAJA (no participa) y conserva su registro histórico porque tiene {$alumnosInscritos} alumno(s) inscrito(s).",
            ]);
        }
        Log::info("Plantel {$clavePlantel} eliminado de {$codigoConvocatoria} (sin alumnos inscritos).");
        return response()->json([
            'success' => true,
            'modo' => 'eliminado',
            'clave_plantel' => $clavePlantel,
            'codigo_convocatoria' => $codigoConvocatoria,
            'estado_participacion' => null,
            'alumnos_inscritos' => 0,
            'message' => "El plantel {$clavePlantel} se eliminó de la convocatoria {$codigoConvocatoria} (no tenía alumnos inscritos).",
        ]);
    }

    /**
     * Valida (confirma) la participación de un plantel en la convocatoria activa,
     * genera la cuenta de acceso DIR_PLANT basada en el correo del plantel y despacha
     * el enlace de activación institucional (PLA-066).
     */

    /**

    /**
     * Valida la participación de un plantel en la convocatoria activa (Double Opt-In, PLA-081).
     * Verifica que cumpla estrictamente con los dos requisitos obligatorios previos:
     *  - Requisito A: Correo electrónico institucional de contacto del plantel.
     *  - Requisito B: Director de plantel asignado (persona con CURP válida de 18 caracteres y nombre).
     * Genera un Token Único de Activación (TTL 48h), transiciona a PEND_ACTIVACION y despacha el correo transaccional.
     */
    public function validarParticipante(Request $request, string $clavePlantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para validar planteles.'], 403);
        }
        $convocatoria = $this->convocatoriaActiva();
        if ($convocatoria === null) {
            return response()->json(['success' => false, 'message' => 'No hay una convocatoria activa.'], 422);
        }

        return $this->activacionV1Service->validarParticipante($user, $convocatoria, $clavePlantel);
    }

    public function confirmarActivacionPlantel(Request $request, string $token): Response|RedirectResponse|View
    {
        return $this->activacionV1Service->confirmarActivacionPlantel($token);
    }

    public function confirmarActivacionPlantelApi(Request $request): JsonResponse
    {
        return $this->activacionV1Service->confirmarActivacionPlantelApi($request);
    }

    public function consultarCodigoPostal(Request $request): JsonResponse
    {
        return $this->ubicacionesService->consultarCodigoPostal($request);
    }

    public function datos(Request $request): JsonResponse
    {
        $estado = trim((string) $request->input('estado', ''));
        $municipio = trim((string) $request->input('municipio', ''));
        $localidad = trim((string) $request->input('localidad', ''));
        $subsistema = trim((string) $request->input('subsistema', ''));
        $convocatoriaActiva = $this->convocatoriaActiva();
        $codigoConvocatoriaActiva = $convocatoriaActiva?->codigo_convocatoria;
        // Base de planteles preinscritos/inscritos en la convocatoria activa (PROP y CONF)
        $baseParticipantes = DB::table('vw_planteles_participantes_convocatoria')
            ->whereNull('deleted_at');
        if ($codigoConvocatoriaActiva !== null) {
            $baseParticipantes->where('codigo_convocatoria', $codigoConvocatoriaActiva)
                ->whereIn('codigo_estado', ['PROP', 'CONF']);
        } else {
            $baseParticipantes->whereRaw('1 = 0');
        }
        // Catálogos derivados exclusivamente de los planteles preinscritos
        $estados = (clone $baseParticipantes)
            ->whereNotNull('estado')
            ->where('estado', '!=', '')
            ->distinct()
            ->orderBy('estado')
            ->pluck('estado')
            ->toArray();
        // Cascada estricta PLA-067: Municipios sólo si hay Estado; Localidades sólo si hay Municipio
        if (!empty($estado) && $estado !== 'TODOS') {
            $municipiosQuery = (clone $baseParticipantes)
                ->whereNotNull('municipio')
                ->where('municipio', '!=', '')
                ->where(function ($q) use ($estado) {
                    $q->where('estado', $estado)
                      ->orWhere('entidad', $estado);
                });
            $municipios = $municipiosQuery->distinct()
                ->orderBy('municipio')
                ->pluck('municipio')
                ->toArray();
            if (!empty($municipio) && $municipio !== 'TODOS') {
                $localidadesQuery = (clone $baseParticipantes)
                    ->whereNotNull('localidad')
                    ->where('localidad', '!=', '')
                    ->where(function ($q) use ($estado) {
                        $q->where('estado', $estado)
                          ->orWhere('entidad', $estado);
                    })
                    ->where('municipio', $municipio);
                $localidades = $localidadesQuery->distinct()
                    ->orderBy('localidad')
                    ->pluck('localidad')
                    ->toArray();
            } else {
                $localidades = [];
            }
        } else {
            $municipios = [];
            $localidades = [];
        }
        $subsistemasQuery = (clone $baseParticipantes);
        if (!empty($estado) && $estado !== 'TODOS') {
            $subsistemasQuery->where(function ($q) use ($estado) {
                $q->where('estado', $estado)
                  ->orWhere('entidad', $estado);
            });
        }
        if (!empty($municipio) && $municipio !== 'TODOS') {
            $subsistemasQuery->where('municipio', $municipio);
        }
        if (!empty($localidad) && $localidad !== 'TODOS') {
            $subsistemasQuery->where('localidad', $localidad);
        }
        $subsistemas = $subsistemasQuery
            ->whereNotNull('codigo_subsistema')
            ->where('codigo_subsistema', '!=', '')
            ->select([
                DB::raw('COALESCE(cve_subsistema, codigo_subsistema) as cve_subsistema'),
                DB::raw('COALESCE(nombre_subsistema, codigo_subsistema) as nombre_subsistema'),
                DB::raw('COALESCE(siglas_subsistema, codigo_subsistema) as siglas'),
                'logo_subsistema as ruta_logotipo',
                'tipo_sostenimiento',
            ])
            ->distinct()
            ->orderBy(DB::raw('COALESCE(siglas_subsistema, codigo_subsistema)'))
            ->get();
        $faseActiva = null;
        $etiquetaFase = null;
        $numeroFase = null;
        if ($convocatoriaActiva) {
            $faseActiva = DB::table('vw_fases_convocatoria')
                ->where('codigo_convocatoria', $convocatoriaActiva->codigo_convocatoria)
                ->orderByDesc('activa')
                ->orderBy('numero_fase')
                ->first();
            if ($faseActiva) {
                $codigoFase = strtoupper((string) $faseActiva->codigo_fase);
                if (str_contains($codigoFase, 'FASE1')) {
                    $numeroFase = 1;
                    $etiquetaFase = 'Fase 1 · Eliminatoria Local';
                } elseif (str_contains($codigoFase, 'FASEINT')) {
                    $numeroFase = 2;
                    $etiquetaFase = 'Fase 2 · Intermedia';
                } elseif (str_contains($codigoFase, 'FASE2')) {
                    $numeroFase = 2;
                    $etiquetaFase = 'Fase 2 · Gran Final';
                } else {
                    $numeroFase = (int) $faseActiva->numero_fase;
                    $etiquetaFase = 'Fase ' . $numeroFase;
                }
            }
        }
        $filasMetricas = DB::select('CALL sp_obtener_metricas_planteles_ems(?)', [
            $codigoConvocatoriaActiva,
        ]);
        $metricasObj = $filasMetricas[0] ?? (object) [
            'total_planteles' => 0,
            'total_participantes' => 0,
            'estados_representados' => 0,
            'planteles_inscritos' => 0,
            'participantes_activos' => 0,
            'subsistemas_participantes' => 0,
        ];
        $totalPlanteles = (int) $metricasObj->total_planteles;
        $totalParticipantes = (int) $metricasObj->total_participantes;
        $estadosRepresentados = count($estados);
        $plantelesInscritos = (int) $metricasObj->planteles_inscritos;
        $participantesActivos = (int) $metricasObj->participantes_activos;
        $subsistemasParticipantes = (int) $metricasObj->subsistemas_participantes;
        $fuenteMetricas = 'pivote';
        $sostenimientos = DB::table('vw_cat_tipos_sostenimiento')
            ->where('activo', 1)
            ->orderBy('orden')
            ->select(['codigo_sostenimiento', 'nombre_sostenimiento', 'regimen_general', 'descripcion'])
            ->get();
        return response()->json([
            'success' => true,
            'estados' => $estados,
            'municipios' => $municipios,
            'localidades' => $localidades,
            'subsistemas' => $subsistemas,
            'sostenimientos' => $sostenimientos,
            'convocatoria' => $convocatoriaActiva ? [
                'codigo' => $convocatoriaActiva->codigo_convocatoria,
                'nombre' => $convocatoriaActiva->nombre,
                'anio' => $convocatoriaActiva->anio,
            ] : null,
            'fase' => $faseActiva ? [
                'codigo' => $faseActiva->codigo_fase,
                'numero' => $numeroFase,
                'etiqueta' => $etiquetaFase,
                'nombre' => $faseActiva->nombre,
                'fecha_inicio' => $faseActiva->fecha_inicio,
                'fecha_fin' => $faseActiva->fecha_fin,
            ] : null,
            'metricas' => [
                'total_planteles' => $totalPlanteles,
                'total_participantes' => $totalParticipantes,
                'estados_representados' => $estadosRepresentados,
                'planteles_inscritos' => $plantelesInscritos,
                'participantes_activos' => $participantesActivos,
                'subsistemas_participantes' => $subsistemasParticipantes,
                'fuente' => $fuenteMetricas,
            ],
        ]);
    }

    /**
     * Consulta y valida una CURP para designación de Director(a) de Plantel EMS (PLA-150).
     */
    public function consultarCurpDirector(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar identidad de directores.'], 403);
        }

        return $this->edicionService->consultarCurpDirector($request);
    }

    /**
     * Retorna el detalle completo de un plantel EMS por CCT.
     */
    public function obtener(Request $request, string $clavePlantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para consultar el detalle privado del plantel.'], 403);
        }

        return $this->edicionService->obtenerDetalle($clavePlantel, $this->convocatoriaActiva());
    }

    /**
     * Conmuta el estado de participación de un plantel en la olimpiada Reto Iguana.
     */

    public function conmutarParticipacion(Request $request, string $clavePlantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No cuenta con privilegios para modificar la participación de planteles.'], 403);
        }
        $plantel = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', trim($clavePlantel))
            ->whereNull('deleted_at')
            ->first();
        if (!$plantel) {
            return response()->json(['success' => false, 'message' => 'Plantel no encontrado.'], 404);
        }
        $nuevoEstado = $request->has('participa')
            ? (bool) $request->input('participa')
            : !((bool) $plantel->participa_evento);
        DB::select('CALL sp_conmutar_participacion_plantel(?, ?)', [
            trim($clavePlantel),
            $nuevoEstado ? 1 : 0,
        ]);
        try {
            $cacheSrv = app(\App\Services\CacheInstitucionalService::class);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_PLANTELES);
            $cacheSrv->invalidarNamespace(\App\Services\CacheInstitucionalService::NS_ANALITICA);
            app(\App\Services\ConvocatoriaPublicadaService::class)->invalidarCache();
        } catch (\Throwable) {
            // Sin caché activa
        }
        Log::info("Participación conmutada para plantel {$clavePlantel}: " . ($nuevoEstado ? 'ACTIVO' : 'INACTIVO'));
        return response()->json([
            'success' => true,
            'participa_evento' => $nuevoEstado,
            'message' => $nuevoEstado
                ? "El plantel {$clavePlantel} ha sido acreditado para participar en Reto Iguana 2027."
                : "El plantel {$clavePlantel} ha sido desmarcado de la edición actual.",
        ]);
    }

    /**
     * Inscribe el plantel del padrón en la convocatoria activa (PLA-050).
     * La tabla pivote conserva el histórico de participaciones por edición.
     */

    public function inscribirConvocatoria(Request $request, string $clavePlantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para inscribir planteles.'], 403);
        }
        $codigoConvocatoria = DB::table('vw_convocatorias_activas')
            ->orderByDesc('anio')
            ->value('codigo_convocatoria');
        if ($codigoConvocatoria === null) {
            return response()->json(['success' => false, 'message' => 'No hay una convocatoria activa.'], 422);
        }
        $claveLimpia = trim($clavePlantel);
        $nombrePlantel = DB::table('vw_planteles_busqueda_completa')
            ->where('clave_plantel', $claveLimpia)
            ->value('nombre');
        if ($this->esPlantelPruebaODemo($claveLimpia, is_string($nombrePlantel) ? $nombrePlantel : null)) {
            return response()->json([
                'success' => false,
                'message' => 'No es posible inscribir planteles de prueba o demostración a la convocatoria oficial vigente.',
            ], 422);
        }
        try {
            $resultado = app(InscripcionPlantelConvocatoriaService::class)
                ->inscribir((string) $codigoConvocatoria, $claveLimpia);
        } catch (DomainException $excepcion) {
            return response()->json(['success' => false, 'message' => $excepcion->getMessage()], 422);
        }
        return response()->json([
            'success' => true,
            'clave_plantel' => $resultado['clave_plantel'],
            'codigo_convocatoria' => $resultado['codigo_convocatoria'],
            'estado_participacion' => $resultado['estado'],
            'inscrito' => true,
            'message' => "El plantel {$resultado['clave_plantel']} quedó inscrito en la convocatoria {$resultado['codigo_convocatoria']}.",
        ]);
    }

    /**
     * Guarda o actualiza los datos del plantel, domicilio homogenizado, director verificado y logotipo (PLA-150).
     */
    public function guardar(Request $request, string $clavePlantel): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (! $this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para editar datos del plantel.'], 403);
        }

        return $this->edicionService->guardarPlantel($request, $clavePlantel, $user, $this->convocatoriaActiva());
    }

    /**
     * Guarda o actualiza el logotipo oficial de un subsistema educativo.
     */

    public function guardarLogotipoSubsistema(Request $request, string $cveSubsistema): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        if (!$this->tienePermisoEdicion($user)) {
            return response()->json(['success' => false, 'message' => 'No autorizado para actualizar logotipos de subsistemas.'], 403);
        }
        $request->validate([
            'logo_subsistema' => 'required|image|max:3072',
        ]);
        $cve = trim($cveSubsistema);
        $subsistema = DB::table('vw_cat_subsistemas_activos')
            ->where('cve_subsistema', $cve)
            ->first();
        if (!$subsistema) {
            return response()->json(['success' => false, 'message' => 'Subsistema no encontrado.'], 404);
        }
        $archivo = $request->file('logo_subsistema');
        $directorioDestino = public_path('images/subsistemas');
        if (!File::isDirectory($directorioDestino)) {
            File::makeDirectory($directorioDestino, 0755, true);
        }
        $nombreArchivo = 'sub_' . strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $cve)) . '_' . time() . '.' . $archivo->getClientOriginalExtension();
        $archivo->move($directorioDestino, $nombreArchivo);
        $rutaArchivo = 'images/subsistemas/' . $nombreArchivo;
        DB::select('CALL sp_actualizar_logotipo_subsistema(?, ?)', [
            $cve,
            $rutaArchivo,
        ]);
        $subsistema->ruta_logotipo = $rutaArchivo;
        Log::info("Logotipo del subsistema {$cve} actualizado: {$subsistema->ruta_logotipo}");
        return response()->json([
            'success' => true,
            'message' => 'Logotipo actualizado correctamente.',
            'ruta_logotipo' => $rutaArchivo,
        ]);
    }


    public function activarPlantelV1(Request $request): JsonResponse
    {
        if (! $this->tienePermisoEdicion($this->resolverUsuario($request))) {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => 403,
                'mensaje_resultado' => 'No autorizado para activar planteles.',
            ], 403);
        }

        return $this->activacionV1Service->activarPlantelV1($request);
    }

    public function actualizarPlantelV1(Request $request): JsonResponse
    {
        if (! $this->tienePermisoEdicion($this->resolverUsuario($request))) {
            return response()->json([
                'success'           => false,
                'codigo_resultado'  => 403,
                'mensaje_resultado' => 'No autorizado para editar datos del plantel.',
            ], 403);
        }

        return $this->activacionV1Service->actualizarPlantelV1($request);
    }

    public function buscarUbicacionesV1(Request $request): JsonResponse
    {
        return $this->ubicacionesService->buscarUbicacionesV1($request);
    }

    public function obtenerEstadosNacionalesV1(): JsonResponse
    {
        return $this->ubicacionesService->obtenerEstadosNacionalesV1();
    }

    public function obtenerMunicipiosNacionalesV1(Request $request): JsonResponse
    {
        return $this->ubicacionesService->obtenerMunicipiosNacionalesV1($request);
    }

    public function obtenerAsentamientosNacionalesV1(Request $request): JsonResponse
    {
        return $this->ubicacionesService->obtenerAsentamientosNacionalesV1($request);
    }

    public function actualizarAlumnoInstitucional(Request $request, string $folio): JsonResponse
    {
        return $this->personalPlantelService->actualizarAlumnoInstitucional($request, $folio);
    }

    public function registrarDocenteInstitucional(Request $request): JsonResponse
    {
        return $this->personalPlantelService->registrarDocenteInstitucional($request);
    }

    /**
     * Búsqueda asíncrona ligera de planteles EMS + Sede ITNN (18DIT0005W) limitada a 30 registros (PLA-124).
     * Soporta filtros opt-in `solo_participantes=1` (vw_estado_situacional_planteles_activos) y `subsistema=...` (PLA-152).
     */
    public function buscarPlantelesAsync(Request $request): JsonResponse
    {
        $user = auth('web')->user() ?? auth('api')->user();
        if (!$user) {
            return response()->json(['success' => false, 'message' => 'No autenticado.'], 401);
        }
        $q = trim((string) $request->input('q', ''));
        $incluirItnn = $request->boolean('incluir_itnn', true);
        $soloParticipantes = $request->boolean('solo_participantes', false);
        $subsistema = strtoupper(trim((string) $request->input('subsistema', '')));
        $limit = max(5, min(30, (int) $request->input('limit', 20)));
        $esSandbox = app(\App\Services\SandboxGuardService::class)->esSandboxActivo($request, $user);

        try {
            if ($soloParticipantes) {
                $query = DB::table('vw_estado_situacional_planteles_activos as esp')
                    ->leftJoin('vw_planteles_busqueda_completa as pbc', 'pbc.clave_plantel', '=', 'esp.clave_plantel')
                    ->where('esp.es_demo', $esSandbox ? 1 : 0);

                if ($subsistema !== '') {
                    $query->where('esp.codigo_subsistema', $subsistema);
                }
                if ($q !== '') {
                    $like = '%' . $q . '%';
                    $query->where(static function ($sub) use ($like): void {
                        $sub->where('esp.clave_plantel', 'like', $like)
                            ->orWhere('esp.nombre_plantel', 'like', $like)
                            ->orWhere('esp.siglas_subsistema', 'like', $like)
                            ->orWhere('pbc.municipio', 'like', $like)
                            ->orWhere('pbc.codigo_postal', 'like', $like);
                    });
                }

                $resultados = $query
                    ->orderBy('esp.nombre_plantel')
                    ->limit($limit)
                    ->get([
                        'esp.clave_plantel',
                        'esp.nombre_plantel as nombre',
                        'esp.codigo_subsistema',
                        'esp.siglas_subsistema',
                        'esp.nombre_subsistema',
                        'pbc.municipio',
                        'pbc.estado',
                        'pbc.codigo_postal',
                        DB::raw('1 as participa_evento'),
                    ]);

                return response()->json([
                    'success'   => true,
                    'planteles' => $resultados,
                ]);
            }

            $query = DB::table('vw_planteles_busqueda_completa')
                ->whereNull('deleted_at')
                ->where('activo', 1);
            if (! $esSandbox) {
                $this->excluirPlantelesPruebaYDemo($query, 'clave_plantel', 'nombre');
            }
            if (!$incluirItnn) {
                $query->where('clave_plantel', '<>', '18DIT0005W');
            }
            if ($subsistema !== '') {
                $query->where('codigo_subsistema', $subsistema);
            }
            if ($q !== '') {
                $like = '%' . $q . '%';
                $query->where(static function ($sub) use ($like): void {
                    $sub->where('clave_plantel', 'like', $like)
                        ->orWhere('nombre', 'like', $like)
                        ->orWhere('municipio', 'like', $like)
                        ->orWhere('codigo_postal', 'like', $like)
                        ->orWhere('siglas_subsistema', 'like', $like);
                });
            }
            $resultados = $query
                ->orderByRaw("CASE WHEN clave_plantel = '18DIT0005W' THEN 0 WHEN participa_evento = 1 THEN 1 ELSE 2 END")
                ->orderBy('nombre')
                ->limit($limit)
                ->get([
                    'clave_plantel',
                    'nombre',
                    'codigo_subsistema',
                    'siglas_subsistema',
                    'nombre_subsistema',
                    'municipio',
                    'estado',
                    'codigo_postal',
                    'participa_evento',
                ]);
            return response()->json([
                'success' => true,
                'planteles' => $resultados,
            ]);
        } catch (\Throwable $e) {
            return response()->json([
                'success' => false,
                'message' => 'No fue posible consultar el catálogo de planteles.',
            ], 500);
        }
    }


    public function editarPersonalPlantel(Request $request): JsonResponse
    {
        return $this->personalPlantelService->editarPersonalPlantel($request);
    }

    public function alternarEstadoPersonalPlantel(Request $request): JsonResponse
    {
        return $this->personalPlantelService->alternarEstadoPersonalPlantel($request);
    }

    public function sincronizarEjesPersonalPlantel(Request $request): JsonResponse
    {
        return $this->personalPlantelService->sincronizarEjesPersonalPlantel($request);
    }

    public function gestionarRolPersonalPlantel(Request $request): JsonResponse
    {
        return $this->personalPlantelService->gestionarRolPersonalPlantel($request);
    }
}
