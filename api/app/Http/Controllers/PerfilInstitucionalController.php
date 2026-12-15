<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\CatEstatusCargoDirector;
use App\Models\CatEstatusPerfil;
use App\Models\Convocatoria;
use App\Models\PerfilColorConvocatoria;
use App\Models\PerfilInstitucionalItnn;
use App\Models\User;
use App\Services\PerfilInstitucionalService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class PerfilInstitucionalController extends Controller
{
    public const CARGO_DIRECTOR_ITNN = 'Director del Instituto Tecnológico del Norte de Nayarit';

    public function __construct(
        protected PerfilInstitucionalService $perfilService
    ) {}

    /**
     * Retorna la vista Blade del formulario institucional para cargas asíncronas en #mainContent.
     */
    public function formulario(Request $request)
    {
        $user = $this->resolverUsuario($request);
        $rol = strtoupper((string) ($user?->codigo_rol ?? 'INVITADO'));
        $rolesAdmin = [
            'SUPER_ADMIN', 'ADM', 'ADM_SISTEMAS', 'ADMIN', 'ADMINISTRADOR',
            'DIR_ITNN', 'DIRECTOR', 'SUB_ACAD', 'DPTO_PLAN', 'DPTO_VINC',
            'DPTO_ACAD', 'COMITE', 'COMITE_ORGANIZADOR'
        ];
        $esAdmin = in_array($rol, $rolesAdmin, true);
        $esCoordinador = in_array($rol, ['COORDINADOR', 'COORD', 'COORD_EMS'], true);

        // Si es estudiante o evaluador, mostrar vista de solo lectura o denegar edición
        $soloLectura = !$esAdmin && !$esCoordinador;

        $perfil = $this->perfilService->obtenerPerfil();
        $estatusList = CatEstatusPerfil::where('es_activo', 1)->get();
        $cargosList = CatEstatusCargoDirector::where('es_activo', 1)->get();
        $paletaActiva = PerfilColorConvocatoria::obtenerPerfilActivo();
        $paletasList = PerfilColorConvocatoria::orderBy('nombre_perfil')->get();
        $convocatoriasList = Convocatoria::orderByDesc('anio')->get();

        $vista = view('dashboard.perfil_institucional.formulario', [
            'perfil'            => $perfil,
            'user'              => $user,
            'rol'               => $rol,
            'esAdmin'           => $esAdmin,
            'esCoordinador'     => $esCoordinador,
            'soloLectura'       => $soloLectura,
            'estatusList'       => $estatusList,
            'cargosList'        => $cargosList,
            'paletaActiva'      => $paletaActiva,
            'paletasList'       => $paletasList,
            'convocatoriasList' => $convocatoriasList,
        ]);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'modulo'  => 'perfil-institucional',
                'html'    => $vista->render(),
            ]);
        }

        return $vista;
    }

    /**
     * Retorna los datos institucionales completos en formato JSON (para usuarios autenticados).
     */
    public function obtener(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        $rol = $user?->codigo_rol ?? 'INVITADO';
        $esAdmin = in_array(strtoupper($rol), ['ADMIN', 'ADM', 'DIRECTOR'], true);

        $perfil = $this->perfilService->obtenerPerfil();

        if (!$perfil) {
            return response()->json([
                'success' => false,
                'message' => 'Perfil institucional no encontrado.',
            ], 404);
        }

        // Si es rol público/estudiante, entregar versión sanitizada
        if (!$esAdmin) {
            return response()->json([
                'success' => true,
                'datos'   => $perfil->toPublicArray(),
                'modo'    => 'publico',
            ]);
        }

        return response()->json([
            'success'   => true,
            'perfil'    => $perfil->load(['medios', 'auditorias']),
            'modo'      => 'administrativo',
            'permisos'  => [
                'puede_editar'   => true,
                'puede_aprobar'  => true,
                'ver_auditoria'  => true,
            ],
        ]);
    }

    /**
     * Endpoint abierto de solo lectura con datos públicos autorizados.
     */
    public function obtenerPublico(): JsonResponse
    {
        $datos = $this->perfilService->obtenerPerfilPublico();

        return response()->json([
            'success' => true,
            'data'    => $datos,
        ]);
    }

    /**
     * Procesa la captura y actualización del perfil institucional con validación de backend estricta.
     */
    public function guardar(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        $rol = strtoupper((string) ($user?->codigo_rol ?? 'INVITADO'));
        $rolesAutorizados = [
            'SUPER_ADMIN', 'ADM', 'ADM_SISTEMAS', 'ADMIN', 'ADMINISTRADOR',
            'DIR_ITNN', 'DIRECTOR', 'SUB_ACAD', 'DPTO_PLAN', 'DPTO_VINC',
            'DPTO_ACAD', 'COMITE', 'COMITE_ORGANIZADOR', 'COORDINADOR', 'COORD', 'COORD_EMS'
        ];
        $esAutorizado = in_array($rol, $rolesAutorizados, true);

        if (!$user || !$esAutorizado) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado: No cuenta con permisos para modificar la identidad institucional.',
            ], 403);
        }

        // Auto-resolución de id_asentamiento, colonia_comunidad, municipio y estado desde SEPOMEX (vista_consulta_codigo_postal)
        $perfilActual = $this->perfilService->obtenerPerfil();
        $cpReq = trim((string) $request->input('codigo_postal', ''));
        $asentReq = trim((string) $request->input('id_asentamiento', ''));

        if ($cpReq !== '' && $asentReq === '') {
            $asentaDefault = DB::table('vw_cat_asentamientos')
                ->where('codigo_postal', $cpReq)
                ->value('id_asentamiento');
            if ($asentaDefault) {
                $asentReq = (string) $asentaDefault;
                $request->merge(['id_asentamiento' => $asentReq]);
            }
        }

        if ($cpReq !== '' && $asentReq !== '') {
            $cambioUbicacion = $asentReq !== (string) ($perfilActual?->id_asentamiento ?? '')
                || $cpReq !== (string) ($perfilActual?->codigo_postal ?? '');
            if (
                $cambioUbicacion
                || ! $request->filled('colonia_comunidad')
                || ! $request->filled('municipio')
                || ! $request->filled('estado')
            ) {
                $infoSepomex = DB::table('vista_consulta_codigo_postal')
                    ->where('codigo_postal', $cpReq)
                    ->where('id_asentamiento', $asentReq)
                    ->first();
                if ($infoSepomex) {
                    $request->merge([
                        'colonia_comunidad' => (string) ($infoSepomex->asentamiento ?? $request->input('colonia_comunidad', '')),
                        'municipio'         => (string) ($infoSepomex->municipio ?? $request->input('municipio', '')),
                        'estado'            => (string) ($infoSepomex->estado ?? $request->input('estado', '')),
                    ]);
                }
            }
        }

        // PLA-151: Garantizar que la sección de Dirección encapsulada no bloquee el guardado de Identidad/Contacto/Domicilio
        $directorActivo = $this->perfilService->obtenerDirectorVigenteItnn();
        $mergeDir = [];
        if (!$request->filled('director_nombre')) {
            $mergeDir['director_nombre'] = $directorActivo?->nombre_director ?: ($perfilActual?->director_nombre ?: 'Dirección General ITNN');
        }
        if (!$request->filled('director_cargo')) {
            $mergeDir['director_cargo'] = $directorActivo?->cargo_director ?: ($perfilActual?->director_cargo ?: self::CARGO_DIRECTOR_ITNN);
        }
        if (!$request->filled('director_correo')) {
            $mergeDir['director_correo'] = $directorActivo?->correo_institucional ?: ($perfilActual?->director_correo ?: 'direccion@nortenayarit.tecnm.mx');
        }
        if ($mergeDir !== []) {
            $request->merge($mergeDir);
        }

        // 1. Reglas de Validación de Backend
        $validador = Validator::make($request->all(), [
            'nombre_oficial'        => 'required|string|min:5|max:200',
            'nombre_corto'          => 'required|string|min:2|max:50',
            'subsistema'            => 'required|string|max:100',
            'tipo_institucion'      => 'required|string|max:80',
            'lema'                  => 'required|string|min:5|max:255',
            'eslogan_campana'       => 'nullable|string|max:150',
            'rfc_institucional'     => 'nullable|string|regex:/^[A-ZÑ&]{3,4}[0-9]{6}[A-Z0-9]{3}$/i',
            'clave_institucional'   => 'nullable|string|max:30',
            'descripcion'           => 'nullable|string|max:500',
            'sitio_web'             => 'required|url|max:255',
            'correo_institucional'  => 'required|email|max:120',
            'telefono_principal'    => ['nullable', 'string', 'max:25'],
            'extension_telefonica'  => 'nullable|string|max:10',
            'telefono_secundario'   => 'nullable|string|max:20',
            'telefono_soporte'      => 'nullable|string|max:20',
            'correo_soporte'        => 'nullable|email|max:120',
            'calle'                 => 'required|string|max:150',
            'numero_exterior'       => 'required|string|max:20',
            'numero_interior'       => 'nullable|string|max:20',
            'colonia_comunidad'     => 'required|string|max:120',
            'municipio'             => 'required|string|max:80',
            'estado'                => 'required|string|max:80',
            'codigo_postal'         => 'required|regex:/^[0-9]{5}$/',
            'id_asentamiento'       => 'required|string|size:5',
            'referencia_direccion'  => 'nullable|string|max:255',
            'latitud'               => 'nullable|numeric|between:-90,90',
            'longitud'              => 'nullable|numeric|between:-180,180',
            'director_nombre'       => 'required|string|min:3|max:150',
            'director_cargo'        => 'required|string|min:3|max:150',
            'director_correo'       => 'required|email|max:120',
            'director_telefono'     => 'nullable|string|max:20',
            'director_extension'    => 'nullable|string|max:10',
            'director_fecha_inicio' => 'nullable|date',
            'director_fecha_fin'    => 'nullable|date|after_or_equal:director_fecha_inicio',
            'cve_estatus_cargo'     => 'nullable|string|max:20',
            'red_facebook'          => 'nullable|url|max:255',
            'red_twitter_x'         => 'nullable|url|max:255',
            'red_instagram'         => 'nullable|url|max:255',
            'red_youtube'           => 'nullable|url|max:255',
            'red_tiktok'            => 'nullable|url|max:255',
            'cve_estatus_perfil'    => 'nullable|string|max:20',

            // Archivos e Imágenes
            'logo_principal'        => 'nullable|file|mimes:png,svg,webp|max:2048',
            'isotipo'               => 'nullable|file|mimes:png,svg,webp|max:2048',
            'logo_secundario'       => 'nullable|file|mimes:png,svg,webp|max:2048',
            'banner_portada'        => 'nullable|file|mimes:jpg,jpeg,png,webp|max:3072',
            'favicon'               => 'nullable|file|mimes:ico,png|max:1024',
            'director_fotografia'   => 'nullable|file|mimes:jpg,jpeg,png,webp|max:2048',
            'firma_director'        => 'nullable|file|mimes:png,svg,webp|max:2048',
            'fondo_hero'            => 'nullable|file|mimes:jpg,jpeg,png,webp|max:4096',
        ], [
            'nombre_oficial.required'      => 'El nombre oficial de la institución es obligatorio.',
            'nombre_corto.required'        => 'El nombre corto o siglas institucionales son obligatorias.',
            'lema.required'                => 'El lema institucional es obligatorio.',
            'sitio_web.required'           => 'La página web oficial es obligatoria.',
            'sitio_web.url'                => 'El sitio web debe tener un formato de URL válido (ej. https://nortenayarit.tecnm.mx).',
            'correo_institucional.required'=> 'El correo electrónico institucional es obligatorio.',
            'correo_institucional.email'   => 'El formato del correo institucional es inválido.',
            'telefono_principal.required'  => 'El teléfono principal es obligatorio (10 dígitos).',
            'telefono_principal.regex'     => 'El formato telefónico debe ser válido para numeración mexicana.',
            'codigo_postal.required'       => 'El código postal es obligatorio.',
            'codigo_postal.regex'          => 'El código postal debe estar compuesto por exactamente 5 dígitos numéricos.',
            'id_asentamiento.required'     => 'La localidad o asentamiento georreferenciado es obligatorio.',
            'id_asentamiento.size'         => 'El identificador de asentamiento debe tener exactamente 5 caracteres.',
            'director_nombre.required'     => 'El nombre del director o directora actual es obligatorio.',
            'director_cargo.required'      => 'El cargo oficial de la dirección es obligatorio.',
            'director_correo.required'     => 'El correo institucional de la dirección es obligatorio.',
            'logo_principal.mimes'         => 'El logo principal debe estar en formato PNG, SVG o WebP.',
            'logo_principal.max'           => 'El logo principal no debe exceder 2 MB de tamaño.',
            'banner_portada.max'           => 'El banner institucional no debe exceder 3 MB de tamaño.',
        ]);

        $validador->after(function ($validator) use ($request): void {
            $idAsenta = $request->input('id_asentamiento');
            $cp = $request->input('codigo_postal');
            if ($idAsenta && $cp) {
                $existe = DB::table('vw_cat_asentamientos')
                    ->where('id_asentamiento', $idAsenta)
                    ->where('codigo_postal', $cp)
                    ->exists();
                if (!$existe) {
                    $validator->errors()->add('id_asentamiento', 'La combinación de asentamiento y código postal seleccionada no es válida en el catálogo nacional.');
                }
            }
        });

        if ($validador->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'No fue posible guardar los cambios. Revisa los campos marcados.',
                'errors'  => $validador->errors(),
            ], 422);
        }

        try {
            $archivos = [
                'logo_principal'      => $request->file('logo_principal'),
                'isotipo'             => $request->file('isotipo'),
                'logo_secundario'     => $request->file('logo_secundario'),
                'banner_portada'      => $request->file('banner_portada'),
                'favicon'             => $request->file('favicon'),
                'director_fotografia' => $request->file('director_fotografia'),
                'firma_director'      => $request->file('firma_director'),
                'fondo_hero'          => $request->file('fondo_hero'),
            ];

            $perfilActualizado = $this->perfilService->guardarPerfil(
                $request->all(),
                $archivos,
                $user,
                $request
            );

            return response()->json([
                'success' => true,
                'message' => 'Perfil institucional del ITNN actualizado correctamente.',
                'perfil'  => $perfilActualizado,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'PerfilInstitucionalController@guardar',
                'No fue posible actualizar el perfil institucional en este momento.',
                500
            );
        }
    }

    /**
     * Genera datos o maqueta de vista previa institucional (Login, Header o Diploma).
     */
    public function vistaPrevia(Request $request): JsonResponse
    {
        $tipo = $request->input('tipo', 'login');
        $datos = $request->except(['logo_principal', 'isotipo', 'logo_secundario', 'banner_portada', 'favicon']);

        $previa = $this->perfilService->generarVistaPrevia($datos, $tipo);

        return response()->json([
            'success' => true,
            'previa'  => $previa,
        ]);
    }

    /**
     * Resuelve el usuario autenticado para contextos Web y API.
     */
    protected function resolverUsuario(Request $request): ?User
    {
        if (Auth::guard('web')->check()) {
            return Auth::guard('web')->user();
        }

        try {
            if ($jwtUser = auth('api')->user()) {
                return $jwtUser;
            }
        } catch (\Throwable $e) {}

        // PLA-117: Eliminado bypass por cabecera X-User-Curp / input('curp'). Solo sesión Web/JWT autenticada.
        return null;
    }

    /**
     * Guarda o crea un perfil de color para la convocatoria activa.
     */
    public function guardarPaleta(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        $rol = strtoupper((string) ($user?->codigo_rol ?? 'INVITADO'));
        $esAdmin = in_array($rol, ['SUPER_ADMIN', 'ADMIN', 'ADM', 'DIR_ITNN', 'DIRECTOR', 'COMITE', 'DPTO_PLAN', 'DPTO_VINC', 'DPTO_ACAD', 'SUB_ACAD'], true);

        if (!$esAdmin) {
            return response()->json([
                'success' => false,
                'message' => 'No cuenta con permisos de administrador para modificar las variables de color institucional.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'codigo_perfil_color' => 'required|string|max:40',
            'nombre_perfil'       => 'required|string|max:120',
            'codigo_convocatoria' => 'nullable|string|max:20|exists:convocatorias,codigo_convocatoria',
            'color_primario'      => ['required', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_secundario'    => ['required', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_acento'        => ['required', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_acento_hover'  => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_resalte'       => ['required', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_fondo'         => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_superficie'    => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_texto'         => ['nullable', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'color_sidebar'       => ['required', 'regex:/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/'],
            'es_activo'           => 'nullable|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de la paleta de colores no válidos.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $esActivo = $request->boolean('es_activo', true);
        $data['es_activo'] = $esActivo;

        DB::statement('CALL sp_guardar_perfil_color_convocatoria(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $data['codigo_perfil_color'],
            $data['codigo_convocatoria'] ?? null,
            $data['nombre_perfil'] ?? 'Perfil Convocatoria',
            $data['color_primario'] ?? '#11244d',
            $data['color_secundario'] ?? '#1b396a',
            $data['color_acento'] ?? '#0f766e',
            $data['color_acento_hover'] ?? '#0d9488',
            $data['color_resalte'] ?? '#f59e0b',
            $data['color_fondo'] ?? '#f4f6f9',
            $data['color_superficie'] ?? '#ffffff',
            $data['color_texto'] ?? '#0f172a',
            $data['color_sidebar'] ?? '#11244d',
            $esActivo ? 1 : 0,
        ]);

        PerfilColorConvocatoria::invalidarCache($data['codigo_convocatoria'] ?? null);
        $perfilColor = PerfilColorConvocatoria::where('codigo_perfil_color', $data['codigo_perfil_color'])->first();

        return response()->json([
            'success'      => true,
            'message'      => 'Perfil de color de convocatoria guardado y aplicado universalmente.',
            'perfil_color' => $perfilColor,
        ]);
    }

    /**
     * Retorna la paleta de colores activa actual en formato JSON.
     */
    public function obtenerPaletaActiva(): JsonResponse
    {
        $paleta = PerfilColorConvocatoria::obtenerPerfilActivo();

        return response()->json([
            'success' => true,
            'paleta'  => $paleta,
        ]);
    }

    /**
     * Valida permisos administrativos / directivos ITNN sobre entidades de identidad institucional.
     */
    protected function autorizarIdentidadItnn(Request $request): ?JsonResponse
    {
        $user = $this->resolverUsuario($request);
        $rol = strtoupper((string) ($user?->codigo_rol ?? 'INVITADO'));
        $permitidos = ['SUPER_ADMIN', 'ADMIN', 'ADM', 'DIR_ITNN', 'DIRECTOR', 'SUB_ACAD', 'DPTO_ACAD', 'DPTO_PLAN', 'DPTO_VINC', 'COMITE'];
        if (! $user || (! $user->esSuperAdmin() && ! in_array($rol, $permitidos, true))) {
            return response()->json([
                'success' => false,
                'message' => 'No autorizado para administrar la identidad institucional del ITNN.',
            ], 403);
        }

        return null;
    }

    /**
     * Lista teléfonos, redes sociales, logotipos e historial de directores ITNN desde BD normalizada.
     */
    public function listarEntidadesIdentidad(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $user = $this->resolverUsuario($request);
        $rolUpper = strtoupper((string) ($user?->codigo_rol ?? ''));
        $esSuperAdmin = (bool) ($user && ($user->esSuperAdmin() || in_array($rolUpper, ['SUPER_ADMIN', 'ADM'], true)));
        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);
        $disenoService = app(\App\Services\PlantillaDisenoService::class);

        $mediosActivos = DB::table('vw_medios_institucionales_catalogo')
            ->where('clave_plantel', PerfilInstitucionalService::CLAVE_PLANTEL_ITNN)
            ->where('cve_estatus_perfil', 'ACTIVO')
            ->orderByDesc('es_principal')
            ->orderByDesc('updated_at')
            ->get()
            ->filter(function ($m) {
                $ruta = ltrim(trim((string) ($m->ruta_archivo ?? '')), '/');
                if ($ruta === '') {
                    return false;
                }
                return is_file(public_path($ruta))
                    || is_file(public_path('storage/' . $ruta))
                    || is_file(storage_path('app/public/' . $ruta));
            })
            ->values()
            ->map(function ($m) use ($disenoService) {
                $m->url_preview = $disenoService->resolverUrlPublica((string) ($m->ruta_archivo ?? ''), 'images/logos/logo_itnn.png');
                return $m;
            });

        $directoresEnriquecidos = collect($identidad['historialDirectores'] ?? [])->map(function ($d) use ($disenoService) {
            $d->firma_url = ! empty($d->ruta_firma_director)
                ? $disenoService->resolverUrlPublica((string) $d->ruta_firma_director, 'images/firmas/firma_director_itnn.png')
                : null;
            $d->foto_url = ! empty($d->ruta_fotografia_director)
                ? $disenoService->resolverUrlPublica((string) $d->ruta_fotografia_director, '')
                : null;
            return $d;
        });

        return response()->json([
            'success'               => true,
            'es_super_admin'        => $esSuperAdmin,
            'perfil'                => $identidad['perfil'],
            'telefonos'             => $identidad['telefonos'],
            'redes'                 => $identidad['redes'],
            'recursos'              => $identidad['recursos'],
            'medios_institucionales' => $mediosActivos,
            'catalogo_tipos_medio'  => DB::table('vw_cat_tipos_medio_institucional')->orderBy('nombre_tipo')->get(),
            'historial_directores'  => $directoresEnriquecidos,
            'correo_director_permanente' => $identidad['perfil']?->director_correo ?: 'direccion@nortenayarit.tecnm.mx',
            'catalogo_telefonos'    => DB::table('vw_cat_tipos_telefono')->orderBy('nombre')->get(),
            'catalogo_redes'        => DB::table('vw_cat_redes_sociales')->orderBy('nombre')->get(),
            'medios_contacto'       => DB::table('vw_plantel_medios_contacto')
                ->where('clave_plantel', PerfilInstitucionalService::CLAVE_PLANTEL_ITNN)
                ->get(),
            'catalogo_tipos_contacto' => DB::table('vw_cat_tipos_contacto')->get(),
        ]);
    }

    /**
     * PLA-151: Registra, edita o reemplaza un recurso gráfico / logotipo en el DataGrid de Imagen Institucional (SP-Only).
     */
    public function guardarMedioInstitucional(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $user = $this->resolverUsuario($request);
        $idMedio = trim((string) $request->input('id_medio', ''));
        $esEdicion = $idMedio !== '';

        $validator = Validator::make($request->all(), [
            'id_medio'          => ['nullable', 'string', 'max:36'],
            'cve_tipo_medio'    => ['required', 'string', 'max:25'],
            'texto_alternativo' => ['nullable', 'string', 'max:255'],
            'es_principal'      => ['nullable', 'boolean'],
            'archivo_medio'     => [$esEdicion ? 'nullable' : 'required', 'file', 'mimes:png,jpg,jpeg,webp,svg,ico', 'max:4096'],
        ], [
            'cve_tipo_medio.required' => 'Selecciona el tipo de imagen institucional.',
            'archivo_medio.required'  => 'Adjunta el archivo de imagen para registrarlo en el evento en curso.',
            'archivo_medio.mimes'     => 'Formatos permitidos: PNG, JPG, WebP, SVG o ICO.',
            'archivo_medio.max'       => 'La imagen no debe exceder 4 MB.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        $cveTipo = strtoupper(trim((string) $request->input('cve_tipo_medio')));
        $textoAlt = trim((string) ($request->input('texto_alternativo') ?? ''));
        $esPrincipal = $request->boolean('es_principal', true) ? 1 : 0;

        $nombreArchivo = '';
        $rutaRelativa = '';
        $tipoMime = '';
        $pesoBytes = 0;

        if ($request->hasFile('archivo_medio') && $request->file('archivo_medio')?->isValid()) {
            $file = $request->file('archivo_medio');
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $dirDestino = public_path('images/institucional/' . $clavePlantel);
            if (! is_dir($dirDestino) && ! @mkdir($dirDestino, 0755, true) && ! is_dir($dirDestino)) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fue posible preparar el directorio de imágenes institucionales.',
                ], 500);
            }
            $nombreSeguro = \Illuminate\Support\Str::slug($cveTipo) . '_' . \Illuminate\Support\Str::random(12) . '.' . $ext;
            $pesoBytes = (int) ($file->getSize() ?: 0);
            $tipoMime = (string) ($file->getMimeType() ?: 'image/' . $ext);
            $nombreArchivo = $file->getClientOriginalName() ?: $nombreSeguro;

            $rutaOrigen = (string) $file->getRealPath();
            $binario = ($rutaOrigen !== '' && is_file($rutaOrigen)) ? (string) file_get_contents($rutaOrigen) : '';
            if ($ext === 'svg' && $binario !== '') {
                $binario = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $binario) ?? '';
                $binario = preg_replace('/\son[a-z]+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $binario) ?? '';
                $binario = preg_replace('/javascript\s*:/i', '', $binario) ?? '';
            }
            if ($binario === '' || @file_put_contents($dirDestino . DIRECTORY_SEPARATOR . $nombreSeguro, $binario) === false) {
                return response()->json([
                    'success' => false,
                    'message' => 'No fue posible escribir el archivo de imagen en el servidor.',
                ], 500);
            }
            $pesoBytes = $pesoBytes > 0 ? $pesoBytes : strlen($binario);
            $rutaRelativa = 'images/institucional/' . $clavePlantel . '/' . $nombreSeguro;
        }

        if ($idMedio === '') {
            $idMedio = (string) \Illuminate\Support\Str::uuid();
        }

        try {
            DB::select('CALL sp_actualizar_o_reemplazar_medio_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $idMedio,
                $clavePlantel,
                $cveTipo,
                $nombreArchivo,
                $rutaRelativa,
                $tipoMime,
                $pesoBytes,
                $textoAlt,
                $esPrincipal,
                $user?->curp,
            ]);

            // Sincronizar también en `institucional_recursos_graficos` los tipos que el SP no inserta
            // automáticamente (LOGO_TECNM, LOGO_SEP, LOGO_CONVOCATORIA -> LOGO_RETO_IGUANA) para que
            // el Estudio de Plantillas, Kárdex, QR y PDFs usen inmediatamente el logotipo recién guardado (SPEC-017).
            $mapaTipoDoc = [
                'LOGO_TECNM'        => 'LOGO_TECNM',
                'LOGO_SEP'          => 'LOGO_SEP',
                'LOGO_CONVOCATORIA' => 'LOGO_RETO_IGUANA',
            ];
            if ($rutaRelativa !== '' && isset($mapaTipoDoc[$cveTipo])) {
                $rutaFisica = public_path($rutaRelativa);
                $shaLogo = is_file($rutaFisica) ? (hash_file('sha256', $rutaFisica) ?: hash('sha256', $rutaRelativa)) : hash('sha256', $rutaRelativa);
                try {
                    DB::selectOne('CALL sp_doc_registrar_nueva_version_logo(?, ?, ?, ?, ?)', [
                        $clavePlantel,
                        $mapaTipoDoc[$cveTipo],
                        '/' . ltrim($rutaRelativa, '/'),
                        $shaLogo,
                        (string) ($user?->curp ?? ''),
                    ]);
                } catch (\Throwable) {
                    // Si el tipo no aplica a catálogo documental, no interrumpir guardado de medio institucional
                }
            }

            $this->perfilService->invalidarCacheIdentidad($clavePlantel);

            $disenoService = app(\App\Services\PlantillaDisenoService::class);
            $medios = DB::table('vw_medios_institucionales_catalogo')
                ->where('clave_plantel', $clavePlantel)
                ->where('cve_estatus_perfil', 'ACTIVO')
                ->orderByDesc('es_principal')
                ->orderByDesc('updated_at')
                ->get()
                ->map(function ($m) use ($disenoService) {
                    $m->url_preview = $disenoService->resolverUrlPublica((string) ($m->ruta_archivo ?? ''), 'images/logos/logo_itnn.png');
                    return $m;
                });

            return response()->json([
                'success'                => true,
                'message'                => $esEdicion
                    ? 'Imagen institucional actualizada y aplicada para el evento en curso.'
                    : 'Nueva imagen institucional registrada correctamente para el evento en curso.',
                'id_medio'               => $idMedio,
                'medios_institucionales' => $medios,
            ]);
        } catch (\Throwable $e) {
            return \App\Support\ErrorSeguro::responder(
                $e,
                'PerfilInstitucionalController@guardarMedioInstitucional',
                'No fue posible guardar la imagen institucional.',
                422
            );
        }
    }

    /**
     * PLA-151: Retira (baja lógica no destructiva) una imagen institucional del DataGrid (SP-Only).
     */
    public function eliminarMedioInstitucional(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'id_medio' => ['required', 'string', 'max:36'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Identificador de imagen inválido.'], 422);
        }

        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        DB::select('CALL sp_eliminar_medio_institucional(?, ?)', [
            trim((string) $request->input('id_medio')),
            $clavePlantel,
        ]);

        $this->perfilService->invalidarCacheIdentidad($clavePlantel);

        $disenoService = app(\App\Services\PlantillaDisenoService::class);
        $medios = DB::table('vw_medios_institucionales_catalogo')
            ->where('clave_plantel', $clavePlantel)
            ->where('cve_estatus_perfil', 'ACTIVO')
            ->orderByDesc('es_principal')
            ->orderByDesc('updated_at')
            ->get()
            ->map(function ($m) use ($disenoService) {
                $m->url_preview = $disenoService->resolverUrlPublica((string) ($m->ruta_archivo ?? ''), 'images/logos/logo_itnn.png');
                return $m;
            });

        return response()->json([
            'success'                => true,
            'message'                => 'Imagen retirada del catálogo activo del evento en curso.',
            'medios_institucionales' => $medios,
        ]);
    }

    public function agregarTelefono(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'codigo_tipo_telefono' => 'required|string|max:30|exists:cat_tipos_telefono,codigo_tipo_telefono',
            'numero'               => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'extension'            => 'nullable|string|max:10',
            'es_principal'         => 'nullable|boolean',
        ], [
            'codigo_tipo_telefono.exists' => 'El tipo de teléfono seleccionado no pertenece al catálogo oficial.',
            'numero.regex'                => 'El número telefónico debe contener entre 7 y 20 caracteres válidos.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de teléfono inválidos.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        DB::statement('CALL sp_agregar_telefono_institucional(?, ?, ?, ?, ?)', [
            PerfilInstitucionalService::CLAVE_PLANTEL_ITNN,
            $data['codigo_tipo_telefono'],
            trim((string) $data['numero']),
            trim((string) ($data['extension'] ?? '')),
            $request->boolean('es_principal', false) ? 1 : 0,
        ]);

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);

        return response()->json([
            'success'   => true,
            'message'   => 'Teléfono institucional registrado correctamente.',
            'telefonos' => $identidad['telefonos'],
        ]);
    }

    public function eliminarTelefono(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'codigo_tipo_telefono' => 'required|string|max:30',
            'numero'               => 'required|string|max:20',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        $data = $validator->validated();
        DB::statement('CALL sp_eliminar_telefono_institucional(?, ?, ?)', [
            PerfilInstitucionalService::CLAVE_PLANTEL_ITNN,
            $data['codigo_tipo_telefono'],
            $data['numero'],
        ]);

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);

        return response()->json([
            'success'   => true,
            'message'   => 'Teléfono eliminado del contacto institucional.',
            'telefonos' => $identidad['telefonos'],
        ]);
    }

    public function guardarRedSocial(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'codigo_red_social' => 'required|string|max:30|exists:cat_redes_sociales,codigo_red_social',
            'url_perfil'        => 'required|url|max:255',
            'usuario_handle'    => 'nullable|string|max:100',
        ], [
            'codigo_red_social.exists' => 'La red social seleccionada no existe en el catálogo autorizado.',
            'url_perfil.url'           => 'Captura una URL completa y válida (https://...).',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Datos de red social inválidos.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        DB::statement('CALL sp_guardar_red_social_institucional(?, ?, ?, ?)', [
            PerfilInstitucionalService::CLAVE_PLANTEL_ITNN,
            $data['codigo_red_social'],
            trim((string) $data['url_perfil']),
            trim((string) ($data['usuario_handle'] ?? '')),
        ]);

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);

        return response()->json([
            'success' => true,
            'message' => 'Red social oficial actualizada correctamente.',
            'redes'   => $identidad['redes'],
        ]);
    }

    public function eliminarRedSocial(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'codigo_red_social' => 'required|string|max:30',
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'errors' => $validator->errors()], 422);
        }

        DB::statement('CALL sp_eliminar_red_social_institucional(?, ?)', [
            PerfilInstitucionalService::CLAVE_PLANTEL_ITNN,
            $validator->validated()['codigo_red_social'],
        ]);

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta(PerfilInstitucionalService::CLAVE_PLANTEL_ITNN, true);

        return response()->json([
            'success' => true,
            'message' => 'Red social retirada del portal público.',
            'redes'   => $identidad['redes'],
        ]);
    }

    /**
     * SPEC-018 (#2): Guarda (inserta o actualiza) un medio de contacto unificado
     * (`plantel_itnn -> plantel_medios_contacto <- cat_tipos_contacto`) vía SP CQRS
     * con validación dinámica según `tipo_validacion` (EMAIL, URL, RED_SOCIAL, TELEFONO, WHATSAPP).
     */
    public function guardarMedioContacto(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $codigoTipo = strtoupper(trim((string) $request->input('codigo_tipo_contacto', '')));
        $tipoRow = DB::table('vw_cat_tipos_contacto')
            ->where('codigo_tipo_contacto', $codigoTipo)
            ->first();

        if (! $tipoRow) {
            return response()->json([
                'success' => false,
                'message' => 'El tipo de medio de contacto seleccionado no existe en el catálogo oficial.',
                'errors'  => ['codigo_tipo_contacto' => ['Tipo de contacto no válido.']],
            ], 422);
        }

        $tipoValidacion = strtoupper((string) ($tipoRow->tipo_validacion ?? 'URL'));
        $valorReglas = ['required', 'string', 'max:255'];
        $mensajes = [
            'valor.required' => 'Captura el valor del medio de contacto.',
        ];

        switch ($tipoValidacion) {
            case 'EMAIL':
                $valorReglas[] = 'email:rfc';
                $mensajes['valor.email'] = 'Captura un correo electrónico válido (ejemplo@dominio.mx).';
                break;
            case 'TELEFONO':
            case 'WHATSAPP':
                $valorReglas[] = 'regex:/^[0-9+\-\s()]{7,20}$/';
                $mensajes['valor.regex'] = 'Captura un número telefónico/WhatsApp válido de 7 a 20 dígitos/caracteres.';
                break;
            case 'URL':
            case 'RED_SOCIAL':
            default:
                $valorReglas[] = 'url';
                $mensajes['valor.url'] = 'Captura una URL válida iniciando con https:// o http://.';
                break;
        }

        $validator = Validator::make($request->all(), [
            'id_medio_contacto'    => ['nullable', 'string', 'size:26'],
            'codigo_tipo_contacto' => ['required', 'string', 'max:30'],
            'valor'                => $valorReglas,
            'etiqueta'             => ['nullable', 'string', 'max:120'],
            'extension'            => ['nullable', 'string', 'max:15'],
            'es_principal'         => ['nullable', 'boolean'],
            'orden'                => ['nullable', 'integer', 'min:1', 'max:999'],
        ], $mensajes);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $data = $validator->validated();
        $valor = trim((string) $data['valor']);

        // Validación adicional de dígitos para TELEFONO / WHATSAPP
        if (in_array($tipoValidacion, ['TELEFONO', 'WHATSAPP'], true)) {
            $digitos = preg_replace('/\D+/', '', $valor) ?? '';
            if (strlen($digitos) < 7 || strlen($digitos) > 15) {
                return response()->json([
                    'success' => false,
                    'message' => 'El número debe contener entre 7 y 15 dígitos reales.',
                    'errors'  => ['valor' => ['El número debe contener entre 7 y 15 dígitos reales.']],
                ], 422);
            }
        }

        // Validación de dominio coherente para redes sociales conocidas
        if ($tipoValidacion === 'RED_SOCIAL') {
            $dominiosEsperados = [
                'FACEBOOK'  => ['facebook.com', 'fb.com', 'fb.me'],
                'INSTAGRAM' => ['instagram.com', 'instagr.am'],
                'YOUTUBE'   => ['youtube.com', 'youtu.be'],
                'X_TWITTER' => ['x.com', 'twitter.com'],
                'TIKTOK'    => ['tiktok.com'],
                'LINKEDIN'  => ['linkedin.com'],
                'GITHUB'    => ['github.com'],
            ];
            if (isset($dominiosEsperados[$codigoTipo])) {
                $host = strtolower((string) parse_url($valor, PHP_URL_HOST));
                $coincide = false;
                foreach ($dominiosEsperados[$codigoTipo] as $dom) {
                    if ($host === $dom || str_ends_with($host, '.' . $dom)) {
                        $coincide = true;
                        break;
                    }
                }
                if (! $coincide) {
                    return response()->json([
                        'success' => false,
                        'message' => 'La URL no corresponde al dominio oficial de ' . $tipoRow->nombre . '.',
                        'errors'  => ['valor' => ['La URL debe corresponder al dominio oficial de ' . $tipoRow->nombre . '.']],
                    ], 422);
                }
            }
        }

        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        $idMedio = trim((string) ($data['id_medio_contacto'] ?? ''));
        if ($idMedio === '') {
            $idMedio = (string) \Illuminate\Support\Str::ulid();
        }

        $guardado = DB::selectOne('CALL sp_plantel_medio_contacto_guardar(?, ?, ?, ?, ?, ?, ?, ?)', [
            $idMedio,
            $clavePlantel,
            $codigoTipo,
            $valor,
            trim((string) ($data['etiqueta'] ?? '')),
            trim((string) ($data['extension'] ?? '')),
            $request->boolean('es_principal', false) ? 1 : 0,
            (int) ($data['orden'] ?? $tipoRow->orden ?? 10),
        ]);

        $this->perfilService->invalidarCacheIdentidad($clavePlantel);
        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta($clavePlantel, true);

        return response()->json([
            'success'         => true,
            'message'         => 'Medio de contacto guardado correctamente.',
            'medio_contacto'  => $guardado,
            'medios_contacto' => DB::table('vw_plantel_medios_contacto')->where('clave_plantel', $clavePlantel)->get(),
            'telefonos'       => $identidad['telefonos'],
            'redes'           => $identidad['redes'],
        ]);
    }

    /**
     * SPEC-018 (#2): Elimina (baja lógica) un medio de contacto unificado vía SP CQRS.
     */
    public function eliminarMedioContacto(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'id_medio_contacto' => ['required', 'string', 'size:26'],
        ]);

        if ($validator->fails()) {
            return response()->json(['success' => false, 'message' => 'Identificador de contacto inválido.', 'errors' => $validator->errors()], 422);
        }

        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        DB::statement('CALL sp_plantel_medio_contacto_eliminar(?, ?)', [
            trim((string) $request->input('id_medio_contacto')),
            $clavePlantel,
        ]);

        $this->perfilService->invalidarCacheIdentidad($clavePlantel);
        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta($clavePlantel, true);

        return response()->json([
            'success'         => true,
            'message'         => 'Medio de contacto retirado del directorio oficial.',
            'medios_contacto' => DB::table('vw_plantel_medios_contacto')->where('clave_plantel', $clavePlantel)->get(),
            'telefonos'       => $identidad['telefonos'],
            'redes'           => $identidad['redes'],
        ]);
    }

    /**
     * Almacena una imagen institucional/firma/foto y transcodifica WebP a PNG para compatibilidad PDF.
     */
    protected function almacenarImagenDirector(\Illuminate\Http\UploadedFile $file, string $dirRelativo, string $prefijo): string
    {
        $dir = public_path(trim($dirRelativo, '/'));
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
        $baseName = $prefijo . '_' . \Illuminate\Support\Str::random(6);

        if ($ext === 'webp' && function_exists('imagecreatefromwebp') && function_exists('imagepng')) {
            $tmpImg = @imagecreatefromwebp((string) $file->getRealPath());
            if ($tmpImg) {
                try {
                    imagealphablending($tmpImg, false);
                    imagesavealpha($tmpImg, true);
                    $nomPng = $baseName . '.png';
                    imagepng($tmpImg, $dir . DIRECTORY_SEPARATOR . $nomPng);
                    return trim($dirRelativo, '/') . '/' . $nomPng;
                } finally {
                    imagedestroy($tmpImg);
                }
            }
        }

        $nom = $baseName . '.' . $ext;
        $file->move($dir, $nom);
        return trim($dirRelativo, '/') . '/' . $nom;
    }

    /**
     * Enriquece el listado de directores ITNN con URLs públicas de firma y fotografía.
     */
    protected function enriquecerHistorialDirectores(iterable $lista): \Illuminate\Support\Collection
    {
        $disenoService = app(\App\Services\PlantillaDisenoService::class);

        return collect($lista)->map(function ($dirItem) use ($disenoService) {
            $dirItem->firma_url = ! empty($dirItem->ruta_firma_director)
                ? $disenoService->resolverUrlPublica((string) $dirItem->ruta_firma_director, 'images/firmas/firma_director_itnn.png')
                : null;
            $dirItem->foto_url = ! empty($dirItem->ruta_fotografia_director)
                ? $disenoService->resolverUrlPublica((string) $dirItem->ruta_fotografia_director, '')
                : null;
            return $dirItem;
        });
    }

    protected function normalizarCodigoGenero(?string $genero): ?string
    {
        $g = strtoupper(trim((string) $genero));
        return match ($g) {
            'H', 'M', 'MASCULINO' => 'M',
            'F', 'FEMENINO', 'MUJER' => 'F',
            'X', 'OTRO', 'NO_BINARIO' => 'X',
            default => null,
        };
    }

    public function registrarDirectorHistorico(Request $request): JsonResponse
    {
        if ($denegado = $this->autorizarIdentidadItnn($request)) {
            return $denegado;
        }

        $validator = Validator::make($request->all(), [
            'curp_director'     => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/i'],
            'nombre'            => 'required|string|max:100',
            'primer_apellido'   => 'required|string|max:100',
            'segundo_apellido'  => 'nullable|string|max:100',
            'codigo_genero'     => 'nullable|string|max:15',
            'fecha_nacimiento'  => 'nullable|date',
            'telefono_personal' => 'nullable|string|max:20',
            'correo_personal'   => 'nullable|email|max:150',
            'codigo_postal'     => ['nullable', 'regex:/^[0-9]{5}$/'],
            'id_asentamiento'   => 'nullable|string|size:5',
            'calle'             => 'nullable|string|max:150',
            'numero_exterior'   => 'nullable|string|max:20',
            'numero_interior'   => 'nullable|string|max:20',
            'cargo_director'    => 'nullable|string|max:150',
            'correo_director'   => 'nullable|email|max:120',
            'fecha_inicio'      => 'required|date',
            'oficio'            => 'nullable|string|max:100',
            'cve_estatus_cargo' => 'nullable|string|max:20',
            'firma_director'    => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'firma_autografa'   => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'foto_director'     => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ], [
            'curp_director.regex' => 'La CURP del Director debe tener el formato oficial de 18 caracteres.',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Revisa los datos del Director del ITNN.',
                'errors'  => $validator->errors(),
            ], 422);
        }

        $d = $validator->validated();
        $curpDirector = strtoupper(trim((string) $d['curp_director']));
        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        $cargoFijo = self::CARGO_DIRECTOR_ITNN;
        $cveEstatusCargo = !empty($d['cve_estatus_cargo']) ? strtoupper(trim((string) $d['cve_estatus_cargo'])) : 'ACTIVO';

        // El correo institucional del Director del ITNN es permanente y no cambia al relevar titular
        $perfilVigente = $this->perfilService->obtenerPerfil($clavePlantel, true);
        $correoPermanente = strtolower(trim((string) ($perfilVigente?->director_correo ?: 'direccion@nortenayarit.tecnm.mx')));
        if ($correoPermanente === '' || filter_var($correoPermanente, FILTER_VALIDATE_EMAIL) === false) {
            $correoPermanente = 'direccion@nortenayarit.tecnm.mx';
        }

        $firmaGuardada = null;
        $hashFirma = null;
        $file = $request->file('firma_director') ?? $request->file('firma_autografa');

        if ($file && $file->isValid()) {
            $hashFirma = hash_file('sha256', (string) $file->getRealPath()) ?: hash('sha256', $curpDirector . '|' . date('YmdHis'));
            $firmaGuardada = $this->almacenarImagenDirector($file, 'img/firmas', 'firma_' . $curpDirector);
        } else {
            $firmaGuardada = 'images/firmas/firma_director_itnn.png';
            $hashFirma = hash('sha256', $curpDirector . '|ITNN|' . $cargoFijo . '|' . microtime(true) . '|' . \Illuminate\Support\Str::random(8));
        }

        $fotoGuardada = null;
        $fotoFile = $request->file('foto_director');
        if ($fotoFile && $fotoFile->isValid()) {
            $fotoGuardada = $this->almacenarImagenDirector($fotoFile, 'images/directores', 'director_' . $curpDirector);
        }

        DB::statement('CALL sp_registrar_director_itnn_historico(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $clavePlantel,
            $curpDirector,
            trim((string) $d['nombre']),
            trim((string) $d['primer_apellido']),
            trim((string) ($d['segundo_apellido'] ?? '')),
            $cargoFijo,
            $correoPermanente,
            $d['fecha_inicio'],
            trim((string) ($d['oficio'] ?? '')),
            $cveEstatusCargo,
            $firmaGuardada,
        ]);

        // Persistir datos personales y domicilio SEPOMEX completos vía SP compañero
        $generoNorm = $this->normalizarCodigoGenero($d['codigo_genero'] ?? null)
            ?? $this->normalizarCodigoGenero(substr($curpDirector, 10, 1));
        $fechaNac = !empty($d['fecha_nacimiento']) ? $d['fecha_nacimiento'] : null;

        DB::select('CALL sp_guardar_datos_personales_director(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $curpDirector,
            trim((string) $d['nombre']),
            trim((string) $d['primer_apellido']),
            trim((string) ($d['segundo_apellido'] ?? '')),
            $generoNorm,
            $fechaNac,
            !empty($d['telefono_personal']) ? trim((string) $d['telefono_personal']) : null,
            !empty($d['correo_personal']) ? strtolower(trim((string) $d['correo_personal'])) : null,
            !empty($d['codigo_postal']) ? trim((string) $d['codigo_postal']) : null,
            !empty($d['id_asentamiento']) ? trim((string) $d['id_asentamiento']) : null,
            !empty($d['calle']) ? trim((string) $d['calle']) : null,
            !empty($d['numero_exterior']) ? trim((string) $d['numero_exterior']) : null,
            array_key_exists('numero_interior', $d) ? trim((string) ($d['numero_interior'] ?? '')) : null,
        ]);

        if ($fotoGuardada !== null) {
            DB::statement('CALL sp_actualizar_fotografia_director_itnn(?, ?, ?, ?)', [
                $clavePlantel,
                $curpDirector,
                $d['fecha_inicio'],
                $fotoGuardada,
            ]);
        }

        DB::select('CALL sp_guardar_firma_autografa(?, ?, ?, ?, ?, ?)', [
            'FIRM-AUT-' . $curpDirector . '-' . strtoupper(\Illuminate\Support\Str::random(4)),
            $curpDirector,
            $firmaGuardada,
            $hashFirma,
            $cargoFijo,
            'Instituto Tecnológico del Norte de Nayarit',
        ]);

        $this->perfilService->invalidarCacheIdentidad($clavePlantel);

        // Enviar correo seguro de actualización de contraseña al correo institucional permanente del Director ITNN
        $resultadoReset = ['exito' => false, 'mensaje' => ''];
        try {
            $resultadoReset = app(\App\Services\RecuperacionContrasenaService::class)
                ->solicitarRecuperacion($correoPermanente);
        } catch (\Throwable $mailErr) {
            Log::warning('Aviso al enviar correo de actualización de contraseña al relevo de Director ITNN: ' . $mailErr->getMessage());
        }

        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta($clavePlantel, true);
        $directoresEnriquecidos = $this->enriquecerHistorialDirectores($identidad['historialDirectores'] ?? []);
        $correoEnviado = (bool) ($resultadoReset['exito'] ?? false);

        return response()->json([
            'success'                      => true,
            'message'                      => $correoEnviado
                ? "Nuevo Director(a) registrado. El periodo anterior cerró automáticamente, se actualizó su firma digital y se envió el correo de actualización de contraseña a {$correoPermanente}."
                : "Nuevo Director(a) registrado. El periodo anterior cerró automáticamente y se actualizó su firma digital (correo permanente: {$correoPermanente}).",
            'firma_ruta'                   => $firmaGuardada,
            'foto_ruta'                    => $fotoGuardada,
            'hash_sha256_firma'            => $hashFirma,
            'correo_director_permanente'   => $correoPermanente,
            'correo_actualizacion_enviado' => $correoEnviado,
            'perfil'                       => $identidad['perfil'],
            'historial_directores'         => $directoresEnriquecidos,
            'firmas_vigentes'              => DB::table('vw_firmas_autografas_vigentes')->get(),
        ]);
    }

    /**
     * Edición de registros históricos/activos de directores ITNN exclusiva para Super Administrador (SP-Only).
     */
    public function editarDirectorHistorico(Request $request): JsonResponse
    {
        $user = $this->resolverUsuario($request);
        $rol = strtoupper((string) ($user?->codigo_rol ?? ''));
        if (! $user || (! $user->esSuperAdmin() && ! in_array($rol, ['SUPER_ADMIN', 'ADM'], true))) {
            return response()->json([
                'success' => false,
                'message' => 'Acceso denegado (403): solo el Super Administrador puede editar registros de directores del ITNN.',
            ], 403);
        }

        $validator = Validator::make($request->all(), [
            'curp_director'     => ['required', 'string', 'size:18', 'regex:/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/i'],
            'fecha_inicio'      => ['required', 'date'],
            'nombre_director'   => ['nullable', 'string', 'min:3', 'max:150'],
            'nombre'            => ['nullable', 'string', 'max:100'],
            'primer_apellido'   => ['nullable', 'string', 'max:100'],
            'segundo_apellido'  => ['nullable', 'string', 'max:100'],
            'codigo_genero'     => ['nullable', 'string', 'max:15'],
            'fecha_nacimiento'  => ['nullable', 'date'],
            'telefono_personal' => ['nullable', 'string', 'max:20'],
            'correo_personal'   => ['nullable', 'email', 'max:150'],
            'codigo_postal'     => ['nullable', 'regex:/^[0-9]{5}$/'],
            'id_asentamiento'   => ['nullable', 'string', 'size:5'],
            'calle'             => ['nullable', 'string', 'max:150'],
            'numero_exterior'   => ['nullable', 'string', 'max:20'],
            'numero_interior'   => ['nullable', 'string', 'max:20'],
            'cargo_director'    => ['nullable', 'string', 'max:150'],
            'correo_director'   => ['nullable', 'email', 'max:120'],
            'oficio'            => ['nullable', 'string', 'max:100'],
            'fecha_fin'         => ['nullable', 'date'],
            'cve_estatus_cargo' => ['required', 'string', 'max:20'],
            'vigente'           => ['nullable', 'boolean'],
            'firma_director'    => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'firma_autografa'   => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp,svg', 'max:2048'],
            'foto_director'     => ['nullable', 'file', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => $validator->errors()->first(),
                'errors'  => $validator->errors(),
            ], 422);
        }

        $d = $validator->validated();
        $curpDirector = strtoupper(trim((string) $d['curp_director']));
        $clavePlantel = PerfilInstitucionalService::CLAVE_PLANTEL_ITNN;
        $cargoFijo = self::CARGO_DIRECTOR_ITNN;

        $existente = DB::table('vw_historial_directores_itnn')
            ->where('clave_plantel', $clavePlantel)
            ->where('curp_director', $curpDirector)
            ->where('fecha_inicio', $d['fecha_inicio'])
            ->first();

        if (! $existente) {
            return response()->json([
                'success' => false,
                'message' => 'No se encontró el registro histórico del director solicitado.',
            ], 404);
        }

        $nombrePila = trim((string) ($d['nombre'] ?? $existente->nombre_pila ?? ''));
        $primerAp = trim((string) ($d['primer_apellido'] ?? $existente->primer_apellido ?? ''));
        $segundoAp = array_key_exists('segundo_apellido', $d)
            ? trim((string) ($d['segundo_apellido'] ?? ''))
            : trim((string) ($existente->segundo_apellido ?? ''));

        $nombreCompleto = trim((string) ($d['nombre_director'] ?? ''));
        if ($nombreCompleto === '' && ($nombrePila !== '' || $primerAp !== '')) {
            $nombreCompleto = trim("{$nombrePila} {$primerAp} {$segundoAp}");
        }
        if ($nombreCompleto === '') {
            $nombreCompleto = trim((string) ($existente->nombre_director ?? ''));
        }
        if ($nombreCompleto === '') {
            return response()->json([
                'success' => false,
                'message' => 'El nombre del director es obligatorio.',
            ], 422);
        }

        $firmaGuardada = (string) ($existente->ruta_firma_director ?? '');
        $hashFirma = null;
        $file = $request->file('firma_director') ?? $request->file('firma_autografa');
        if ($file && $file->isValid()) {
            $hashFirma = hash_file('sha256', (string) $file->getRealPath()) ?: hash('sha256', $curpDirector . '|EDIT|' . date('YmdHis'));
            $firmaGuardada = $this->almacenarImagenDirector($file, 'img/firmas', 'firma_' . $curpDirector);
        }

        $fotoGuardada = null;
        $fotoFile = $request->file('foto_director');
        if ($fotoFile && $fotoFile->isValid()) {
            $fotoGuardada = $this->almacenarImagenDirector($fotoFile, 'images/directores', 'director_' . $curpDirector);
        }

        $cveEstatusCargo = strtoupper(trim((string) $d['cve_estatus_cargo']));
        $esVigenteChar = $cveEstatusCargo === 'ACTIVO' ? 'S' : 'N';
        $correoInst = strtolower(trim((string) ($d['correo_director'] ?? $existente->correo_institucional ?? 'direccion@nortenayarit.tecnm.mx')));

        DB::select('CALL sp_actualizar_director_itnn_historico(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $clavePlantel,
            $curpDirector,
            $d['fecha_inicio'],
            $nombreCompleto,
            $cargoFijo,
            $correoInst,
            trim((string) ($d['oficio'] ?? '')),
            !empty($d['fecha_fin']) ? $d['fecha_fin'] : ($existente->fecha_fin ?? null),
            $cveEstatusCargo,
            $esVigenteChar,
            $firmaGuardada !== '' ? $firmaGuardada : null,
        ]);

        // Actualizar datos personales y domicilio SEPOMEX completos
        $generoNorm = $this->normalizarCodigoGenero($d['codigo_genero'] ?? ($existente->codigo_genero ?? null));
        DB::select('CALL sp_guardar_datos_personales_director(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $curpDirector,
            $nombrePila !== '' ? $nombrePila : null,
            $primerAp !== '' ? $primerAp : null,
            array_key_exists('segundo_apellido', $d) ? $segundoAp : null,
            $generoNorm,
            !empty($d['fecha_nacimiento']) ? $d['fecha_nacimiento'] : null,
            !empty($d['telefono_personal']) ? trim((string) $d['telefono_personal']) : null,
            !empty($d['correo_personal']) ? strtolower(trim((string) $d['correo_personal'])) : null,
            !empty($d['codigo_postal']) ? trim((string) $d['codigo_postal']) : null,
            !empty($d['id_asentamiento']) ? trim((string) $d['id_asentamiento']) : null,
            !empty($d['calle']) ? trim((string) $d['calle']) : null,
            !empty($d['numero_exterior']) ? trim((string) $d['numero_exterior']) : null,
            array_key_exists('numero_interior', $d) ? trim((string) ($d['numero_interior'] ?? '')) : null,
        ]);

        if ($fotoGuardada !== null) {
            DB::statement('CALL sp_actualizar_fotografia_director_itnn(?, ?, ?, ?)', [
                $clavePlantel,
                $curpDirector,
                $d['fecha_inicio'],
                $fotoGuardada,
            ]);
        }

        if ($hashFirma !== null) {
            DB::select('CALL sp_guardar_firma_autografa(?, ?, ?, ?, ?, ?)', [
                'FIRM-AUT-' . $curpDirector . '-' . strtoupper(\Illuminate\Support\Str::random(4)),
                $curpDirector,
                $firmaGuardada,
                $hashFirma,
                $cargoFijo,
                'Instituto Tecnológico del Norte de Nayarit',
            ]);
        }

        $this->perfilService->invalidarCacheIdentidad($clavePlantel);
        $identidad = $this->perfilService->obtenerIdentidadPublicaCompleta($clavePlantel, true);
        $directoresEnriquecidos = $this->enriquecerHistorialDirectores($identidad['historialDirectores'] ?? []);

        return response()->json([
            'success'              => true,
            'message'              => 'Registro histórico de director ITNN actualizado correctamente.',
            'perfil'               => $identidad['perfil'],
            'historial_directores' => $directoresEnriquecidos,
            'firmas_vigentes'      => DB::table('vw_firmas_autografas_vigentes')->get(),
        ]);
    }
}
