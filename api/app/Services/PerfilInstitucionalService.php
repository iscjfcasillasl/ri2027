<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\AuditoriaPerfilInstitucional;
use App\Models\MedioInstitucional;
use App\Models\PerfilInstitucionalItnn;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class PerfilInstitucionalService
{
    public const CLAVE_CACHE = 'perfil_institucional_itnn_oficial';
    public const CLAVE_CACHE_PUBLICA = 'portal:identidad_publica_itnn_v1';
    public const CLAVE_PLANTEL_ITNN = '18DIT0005W';

    /**
     * Invalida todas las claves de caché asociadas a la identidad institucional del ITNN.
     */
    public function invalidarCacheIdentidad(string $clavePlantel = self::CLAVE_PLANTEL_ITNN): void
    {
        Cache::forget(self::CLAVE_CACHE . '_' . $clavePlantel);
        Cache::forget(self::CLAVE_CACHE_PUBLICA . '_' . $clavePlantel);
        Cache::forget('identidad_institucional_catalogo');
        try {
            app(CacheInstitucionalService::class)->invalidarNamespace(CacheInstitucionalService::NS_CONVOCATORIAS);
            app(ConvocatoriaPublicadaService::class)->invalidarCache();
        } catch (\Throwable) {
            // Sin caché activa
        }
    }

    /**
     * Obtiene en tiempo real al Director(a) vigente del plantel ITNN desde la vista normalizada.
     */
    public function obtenerDirectorVigenteItnn(string $clavePlantel = self::CLAVE_PLANTEL_ITNN): ?object
    {
        try {
            return DB::table('vw_historial_directores_itnn')
                ->where('clave_plantel', $clavePlantel)
                ->where('vigente', 'S')
                ->orderByDesc('fecha_inicio')
                ->first();
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * Retorna toda la estructura publicable del ITNN desde BD normalizada:
     * perfil institucional, lista múltiple de teléfonos, redes sociales, recursos gráficos e historial de directores.
     */
    public function obtenerIdentidadPublicaCompleta(string $clavePlantel = self::CLAVE_PLANTEL_ITNN, bool $forzarFresco = false): array
    {
        $cacheKey = self::CLAVE_CACHE_PUBLICA . '_' . $clavePlantel;
        if ($forzarFresco) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 120, function () use ($clavePlantel): array {
            try {
                $perfil = DB::table('vw_perfil_institucional_completo')
                    ->where('clave_plantel', $clavePlantel)
                    ->first();
                $telefonos = DB::table('vw_perfil_telefonos_contacto')
                    ->where('clave_plantel', $clavePlantel)
                    ->orderByDesc('es_principal')
                    ->get();
                $redes = DB::table('vw_perfil_redes_sociales')
                    ->where('clave_plantel', $clavePlantel)
                    ->get();
                $mediosContacto = DB::table('vw_plantel_medios_contacto')
                    ->where('clave_plantel', $clavePlantel)
                    ->get();
                $recursos = DB::table('vw_institucional_recursos_graficos')
                    ->where('clave_plantel', $clavePlantel)
                    ->where('es_activo', 1)
                    ->get();
                $historialDirectores = DB::table('vw_historial_directores_itnn')
                    ->where('clave_plantel', $clavePlantel)
                    ->orderByDesc('fecha_inicio')
                    ->get();

                return [
                    'perfil'              => $perfil,
                    'telefonos'           => $telefonos,
                    'redes'               => $redes,
                    'medios_contacto'     => $mediosContacto,
                    'recursos'            => $recursos,
                    'historialDirectores' => $historialDirectores,
                ];
            } catch (\Throwable) {
                return [
                    'perfil'              => $this->obtenerPerfil($clavePlantel),
                    'telefonos'           => collect(),
                    'redes'               => collect(),
                    'medios_contacto'     => collect(),
                    'recursos'            => collect(),
                    'historialDirectores' => collect(),
                ];
            }
        });
    }

    /**
     * Obtiene el perfil institucional oficial del ITNN con caché de alto rendimiento.
     */
    public function obtenerPerfil(string $clavePlantel = self::CLAVE_PLANTEL_ITNN, bool $forzarFresco = false): ?PerfilInstitucionalItnn
    {
        $cacheKey = self::CLAVE_CACHE . '_' . $clavePlantel;

        if ($forzarFresco) {
            Cache::forget($cacheKey);
        }

        return Cache::remember($cacheKey, 3600, function () use ($clavePlantel) {
            return $this->hidratarPerfilDesdeSp($clavePlantel);
        });
    }

    /**
     * Lee el perfil institucional EXCLUSIVAMENTE mediante el procedimiento
     * almacenado y lo hidrata como modelo de dominio (PLA-059 · Fase 2b).
     */
    protected function hidratarPerfilDesdeSp(string $clavePlantel): ?PerfilInstitucionalItnn
    {
        $filas = DB::select('CALL sp_obtener_perfil_institucional(?)', [$clavePlantel]);

        if ($filas === []) {
            return null;
        }

        $perfil = new PerfilInstitucionalItnn();
        $perfil->setRawAttributes((array) $filas[0], true);
        $perfil->exists = true;

        return $perfil;
    }

    /**
     * Obtiene únicamente los datos públicos autorizados para vistas no administrativas.
     */
    public function obtenerPerfilPublico(string $clavePlantel = self::CLAVE_PLANTEL_ITNN): array
    {
        $perfil = $this->obtenerPerfil($clavePlantel);
        if (!$perfil) {
            return [];
        }

        return $perfil->toPublicArray();
    }

    /**
     * Guarda o actualiza el perfil institucional mediante Stored Procedure y registra auditoría.
     */
    public function guardarPerfil(
        array $datos,
        array $archivos = [],
        ?User $usuario = null,
        ?Request $request = null
    ): PerfilInstitucionalItnn {
        $clavePlantel = $datos['clave_plantel'] ?? self::CLAVE_PLANTEL_ITNN;
        $perfilAnterior = $this->obtenerPerfil($clavePlantel, true);
        $curpOperador = $usuario?->curp;

        // 1. Procesamiento de Carga Segura de Archivos
        $rutasArchivos = $this->procesarArchivos($clavePlantel, $archivos, $perfilAnterior, $curpOperador);

        // 2. Extracción y Sanitización de Valores
        $nombreOficial       = trim((string) ($datos['nombre_oficial'] ?? 'Tecnológico Nacional de México - ITNN'));
        $nombreCorto         = trim((string) ($datos['nombre_corto'] ?? 'ITNN'));
        $subsistema          = trim((string) ($datos['subsistema'] ?? 'TecNM'));
        $tipoInstitucion     = trim((string) ($datos['tipo_institucion'] ?? 'Educación Superior'));
        $lema                = trim((string) ($datos['lema'] ?? 'Ciencia, Tecnología e Innovación para el Desarrollo'));
        $esloganCampana      = !empty($datos['eslogan_campana']) ? trim((string) $datos['eslogan_campana']) : null;
        $rfcInstitucional    = !empty($datos['rfc_institucional']) ? strtoupper(trim((string) $datos['rfc_institucional'])) : null;
        $claveInstitucional  = !empty($datos['clave_institucional']) ? trim((string) $datos['clave_institucional']) : $clavePlantel;
        $descripcion         = !empty($datos['descripcion']) ? trim((string) $datos['descripcion']) : null;

        $sitioWeb            = trim((string) ($datos['sitio_web'] ?? 'https://nortenayarit.tecnm.mx'));
        $correoInstitucional = trim((string) ($datos['correo_institucional'] ?? 'contacto@nortenayarit.tecnm.mx'));
        $telefonoPrincipal   = trim((string) ($datos['telefono_principal'] ?? '3192330440'));
        $extensionTelefonica = !empty($datos['extension_telefonica']) ? trim((string) $datos['extension_telefonica']) : null;
        $telefonoSecundario  = !empty($datos['telefono_secundario']) ? trim((string) $datos['telefono_secundario']) : null;
        $telefonoSoporte     = !empty($datos['telefono_soporte']) ? trim((string) $datos['telefono_soporte']) : null;
        $correoSoporte       = !empty($datos['correo_soporte']) ? trim((string) $datos['correo_soporte']) : null;

        $calle               = trim((string) ($datos['calle'] ?? 'Carretera Ruiz - San Pedro'));
        $numeroExterior      = trim((string) ($datos['numero_exterior'] ?? 'Km 3.5'));
        $numeroInterior      = !empty($datos['numero_interior']) ? trim((string) $datos['numero_interior']) : null;
        $coloniaComunidad    = trim((string) ($datos['colonia_comunidad'] ?? 'El Venado'));
        $municipio           = trim((string) ($datos['municipio'] ?? 'Ruiz'));
        $estado              = trim((string) ($datos['estado'] ?? 'Nayarit'));
        $codigoPostal        = trim((string) ($datos['codigo_postal'] ?? '63610'));
        $idAsentamiento      = !empty($datos['id_asentamiento']) ? trim((string) $datos['id_asentamiento']) : ($perfilAnterior?->id_asentamiento ?? '01Y80');
        $referenciaDireccion = !empty($datos['referencia_direccion']) ? trim((string) $datos['referencia_direccion']) : null;
        $latitud             = !empty($datos['latitud']) ? (float) $datos['latitud'] : null;
        $longitud            = !empty($datos['longitud']) ? (float) $datos['longitud'] : null;

        $rutaLogoPrincipal   = $rutasArchivos['ruta_logo_principal'] ?? ($perfilAnterior?->ruta_logo_principal ?? 'images/logos/logo_itnn.png');
        $rutaIsotipo         = $rutasArchivos['ruta_isotipo'] ?? ($perfilAnterior?->ruta_isotipo ?? 'images/logos/logo-reto-iguana.png');
        $rutaLogoSecundario  = $rutasArchivos['ruta_logo_secundario'] ?? ($perfilAnterior?->ruta_logo_secundario ?? 'images/logos/logo_itnn.png');
        $rutaBannerPortada   = $rutasArchivos['ruta_banner_portada'] ?? ($perfilAnterior?->ruta_banner_portada ?? 'img/banner_convocatoria_reto_iguana_2027.png');
        $rutaFavicon         = $rutasArchivos['ruta_favicon'] ?? ($perfilAnterior?->ruta_favicon ?? 'favicon.ico');

        $directorNombre      = trim((string) ($datos['director_nombre'] ?? 'Dirección ITNN'));
        $directorCargo       = trim((string) ($datos['director_cargo'] ?? 'Director(a) del Instituto Tecnológico del Norte de Nayarit'));
        $directorCorreo      = trim((string) ($datos['director_correo'] ?? 'direccion@nortenayarit.tecnm.mx'));
        $directorTelefono    = !empty($datos['director_telefono']) ? trim((string) $datos['director_telefono']) : null;
        $directorExtension   = !empty($datos['director_extension']) ? trim((string) $datos['director_extension']) : null;
        $directorFechaInicio = !empty($datos['director_fecha_inicio']) ? $datos['director_fecha_inicio'] : null;
        $directorFechaFin    = !empty($datos['director_fecha_fin']) ? $datos['director_fecha_fin'] : null;
        $directorRutaFoto    = $rutasArchivos['director_ruta_fotografia'] ?? ($perfilAnterior?->director_ruta_fotografia);
        $cveEstatusCargo     = trim((string) ($datos['cve_estatus_cargo'] ?? 'ACTIVO'));

        $redFacebook         = !empty($datos['red_facebook']) ? trim((string) $datos['red_facebook']) : null;
        $redTwitterX         = !empty($datos['red_twitter_x']) ? trim((string) $datos['red_twitter_x']) : null;
        $redInstagram        = !empty($datos['red_instagram']) ? trim((string) $datos['red_instagram']) : null;
        $redYoutube          = !empty($datos['red_youtube']) ? trim((string) $datos['red_youtube']) : null;
        $redTiktok           = !empty($datos['red_tiktok']) ? trim((string) $datos['red_tiktok']) : null;
        $redOtros            = !empty($datos['red_otros']) ? trim((string) $datos['red_otros']) : null;
        $cveEstatusPerfil    = trim((string) ($datos['cve_estatus_perfil'] ?? 'ACTIVO'));

        // 3. Ejecución del Stored Procedure de Persistencia
        DB::select('CALL sp_guardar_perfil_institucional(
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?,
            ?, ?, ?, ?, ?, ?, ?, ?, ?, ?
        )', [
            $clavePlantel, $nombreOficial, $nombreCorto, $subsistema, $tipoInstitucion,
            $lema, $esloganCampana, $rfcInstitucional, $claveInstitucional, $descripcion,
            $sitioWeb, $correoInstitucional, $telefonoPrincipal, $extensionTelefonica,
            $telefonoSecundario, $telefonoSoporte, $correoSoporte, $calle, $numeroExterior,
            $numeroInterior, $coloniaComunidad, $municipio, $estado, $codigoPostal,
            $idAsentamiento,
            $referenciaDireccion, $latitud, $longitud, $rutaLogoPrincipal, $rutaIsotipo,
            $rutaLogoSecundario, $rutaBannerPortada, $rutaFavicon, $directorNombre,
            $directorCargo, $directorCorreo, $directorTelefono, $directorExtension,
            $directorFechaInicio, $directorFechaFin, $directorRutaFoto,
            $cveEstatusCargo, $redFacebook, $redTwitterX, $redInstagram, $redYoutube,
            $redTiktok, $redOtros, $cveEstatusPerfil, $curpOperador
        ]);

        // 3.b Sincronización atómica de los cinco recursos gráficos (capa 4FN).
        // El SP crea una nueva versión activa sólo si la ruta cambió o no existe.
        DB::select('CALL sp_sincronizar_recursos_perfil(?, ?, ?, ?, ?, ?, ?)', [
            $clavePlantel,
            $rutaLogoPrincipal,
            $rutaIsotipo,
            $rutaLogoSecundario,
            $rutaBannerPortada,
            $rutaFavicon,
            $curpOperador,
        ]);

        // 3.c Firma Autógrafa Digital y Fondo Hero Personalizable (PLA-101)
        if (!empty($rutasArchivos['firma_director'])) {
            DB::select('CALL sp_actualizar_firma_director(?, ?)', [$clavePlantel, $rutasArchivos['firma_director']]);
        }
        $rutaFondo = $rutasArchivos['fondo_hero_url'] ?? ($rutasArchivos['fondo_hero'] ?? null);
        if (!empty($rutaFondo)) {
            DB::select('CALL sp_actualizar_fondo_hero(?, ?)', [$clavePlantel, $rutaFondo]);
        }

        // 3.d Sincronización en historial_directores_itnn cuando se proporciona explícitamente CURP de Director ITNN (PLA-117 / PLA-129)
        $curpDirector = !empty($datos['curp_director']) ? strtoupper(trim((string) $datos['curp_director'])) : null;
        if (!empty($curpDirector) && preg_match('/^[A-Z]{4}[0-9]{6}[HM][A-Z]{5}[0-9A-Z][0-9]$/', $curpDirector) === 1) {
            $partesNombre = preg_split('/\s+/', $directorNombre) ?: [$directorNombre];
            $pNombre = trim((string) ($datos['director_nombre_pila'] ?? ($partesNombre[0] ?? 'DIRECCION')));
            $pPat = trim((string) ($datos['director_primer_apellido'] ?? ($partesNombre[1] ?? 'ITNN')));
            $pMat = trim((string) ($datos['director_segundo_apellido'] ?? (implode(' ', array_slice($partesNombre, 2)))));
            try {
                DB::select('CALL sp_registrar_director_itnn_historico(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $clavePlantel,
                    $curpDirector,
                    $pNombre,
                    $pPat,
                    $pMat !== '' ? $pMat : null,
                    $directorCargo,
                    $directorCorreo,
                    $directorFechaInicio ?: now()->toDateString(),
                    $datos['director_oficio_designacion'] ?? null,
                    $cveEstatusCargo ?: 'ACTIVO',
                    $rutasArchivos['firma_director'] ?? null,
                ]);
            } catch (\Throwable $dirErr) {
                Log::warning('Aviso registrando historial director ITNN: ' . $dirErr->getMessage());
            }
        }

        // 4. Registro de Auditoría de Cambios (lectura final vía SP)
        $perfilActualizado = $this->obtenerPerfil($clavePlantel, true);

        if (!$perfilActualizado instanceof PerfilInstitucionalItnn) {
            throw new \RuntimeException("No fue posible recuperar el perfil institucional {$clavePlantel} después de guardarlo.");
        }

        $this->registrarAuditoriaCambios($perfilAnterior, $perfilActualizado, $curpOperador, $request);

        // 5. Invalidación de Caché
        $this->invalidarCacheIdentidad($clavePlantel);

        return $perfilActualizado;
    }

    /**
     * Procesa y almacena de forma segura los archivos subidos.
     */
    protected function procesarArchivos(
        string $clavePlantel,
        array $archivos,
        ?PerfilInstitucionalItnn $perfilAnterior,
        ?string $curpOperador
    ): array {
        $rutas = [];
        $mapaTipos = [
            'logo_principal'      => ['campo' => 'ruta_logo_principal',       'tipo' => 'LOGO_PRINCIPAL',  'principal' => 1],
            'isotipo'             => ['campo' => 'ruta_isotipo',              'tipo' => 'ISOTIPO',         'principal' => 0],
            'logo_secundario'     => ['campo' => 'ruta_logo_secundario',      'tipo' => 'LOGO_SECUNDARIO', 'principal' => 0],
            'banner_portada'      => ['campo' => 'ruta_banner_portada',       'tipo' => 'BANNER',          'principal' => 0],
            'favicon'             => ['campo' => 'ruta_favicon',              'tipo' => 'FAVICON',         'principal' => 0],
            'director_fotografia' => ['campo' => 'director_ruta_fotografia', 'tipo' => 'FOTO_DIRECTOR',   'principal' => 0],
            'firma_director'      => ['campo' => 'firma_director',           'tipo' => 'FIRMA_DIRECTOR',  'principal' => 0],
            'fondo_hero'          => ['campo' => 'fondo_hero_url',            'tipo' => 'FONDO_HERO',      'principal' => 0],
        ];

        foreach ($mapaTipos as $claveInput => $meta) {
            if (isset($archivos[$claveInput]) && $archivos[$claveInput] instanceof UploadedFile) {
                /** @var UploadedFile $file */
                $file = $archivos[$claveInput];

                if (!$file->isValid()) {
                    continue;
                }

                // Generar nombre aleatorio seguro y extensión
                $extension = strtolower($file->getClientOriginalExtension());
                $nombreArchivo = Str::slug($meta['tipo']) . '_' . Str::random(16) . '.' . $extension;
                $rutaDestino = 'institucional/' . $clavePlantel;

                // Almacenar en disco público de forma segura
                $path = $file->storeAs($rutaDestino, $nombreArchivo, 'public');
                $rutas[$meta['campo']] = $path;

                // Registrar en tabla medios_institucionales mediante SP
                $idMedio = (string) Str::uuid();
                DB::select('CALL sp_guardar_medio_institucional(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $idMedio,
                    $clavePlantel,
                    $meta['tipo'],
                    $file->getClientOriginalName(),
                    $path,
                    $file->getMimeType() ?: 'image/' . $extension,
                    $file->getSize(),
                    'Activo Institucional: ' . $meta['tipo'],
                    $meta['principal'],
                    $curpOperador
                ]);
            }
        }

        return $rutas;
    }

    /**
     * Compara los valores anteriores y nuevos para registrar auditoría detallada en 5NF.
     */
    protected function registrarAuditoriaCambios(
        ?PerfilInstitucionalItnn $anterior,
        PerfilInstitucionalItnn $actual,
        ?string $curpOperador,
        ?Request $request = null
    ): void {
        $ip = $request?->ip() ?? '127.0.0.1';
        $userAgent = substr($request?->userAgent() ?? 'Sistema Reto Iguana', 0, 255);

        if (!$anterior) {
            // Evento de creación
            $idAuditoria = (string) Str::uuid();
            DB::select('CALL sp_registrar_auditoria_perfil(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $idAuditoria,
                $actual->clave_plantel,
                $curpOperador,
                'CREAR',
                'TODO',
                null,
                'Creación inicial del perfil institucional ITNN',
                $ip,
                $userAgent
            ]);

            // Capa atómica 5FN (Fase 4b): un evento por guardado.
            app(AuditoriaAtomicaService::class)->registrarEvento(
                'perfil_institucional_itnn',
                'INSERT',
                $actual->clave_plantel,
                $curpOperador,
                $ip,
                $userAgent,
                'Creación inicial del perfil institucional ITNN'
            );

            return;
        }

        $camposAuditar = [
            'nombre_oficial', 'nombre_corto', 'subsistema', 'lema', 'eslogan_campana',
            'sitio_web', 'correo_institucional', 'telefono_principal', 'codigo_postal',
            'calle', 'director_nombre', 'director_cargo', 'director_correo',
            'ruta_logo_principal', 'ruta_banner_portada', 'cve_estatus_perfil'
        ];

        $camposCambiados = [];

        foreach ($camposAuditar as $campo) {
            $valAnterior = (string) ($anterior->{$campo} ?? '');
            $valNuevo    = (string) ($actual->{$campo} ?? '');

            if ($valAnterior !== $valNuevo) {
                $idAuditoria = (string) Str::uuid();
                DB::select('CALL sp_registrar_auditoria_perfil(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $idAuditoria,
                    $actual->clave_plantel,
                    $curpOperador,
                    'ACTUALIZAR',
                    $campo,
                    $valAnterior,
                    $valNuevo,
                    $ip,
                    $userAgent
                ]);

                $camposCambiados[] = [
                    'nombre_campo' => $campo,
                    'valor_anterior' => $valAnterior,
                    'valor_nuevo' => $valNuevo,
                ];
            }
        }

        // Capa atómica 5FN (Fase 4b): UN evento por guardado con sus campos.
        if ($camposCambiados !== []) {
            app(AuditoriaAtomicaService::class)->registrarEvento(
                'perfil_institucional_itnn',
                'UPDATE',
                $actual->clave_plantel,
                $curpOperador,
                $ip,
                $userAgent,
                'Actualización del perfil institucional ITNN',
                $camposCambiados
            );
        }
    }

    /**
     * Genera datos de vista previa en vivo para Login, Header o Constancia.
     */
    public function generarVistaPrevia(array $datos, string $tipo = 'login'): array
    {
        $perfil = $this->obtenerPerfil();

        $logoPrincipal = $datos['ruta_logo_principal'] ?? $perfil?->logo_principal_url;
        $isotipo = $datos['ruta_isotipo'] ?? $perfil?->isotipo_url;
        $banner = $datos['ruta_banner_portada'] ?? $perfil?->banner_url;

        return [
            'tipo'               => $tipo,
            'nombre_oficial'     => $datos['nombre_oficial'] ?? $perfil?->nombre_oficial,
            'nombre_corto'       => $datos['nombre_corto'] ?? $perfil?->nombre_corto,
            'lema'               => $datos['lema'] ?? $perfil?->lema,
            'eslogan'            => $datos['eslogan_campana'] ?? $perfil?->eslogan_campana,
            'sitio_web'          => $datos['sitio_web'] ?? $perfil?->sitio_web,
            'director_nombre'    => $datos['director_nombre'] ?? $perfil?->director_nombre,
            'director_cargo'     => $datos['director_cargo'] ?? $perfil?->director_cargo,
            'logo_principal_url' => $logoPrincipal,
            'isotipo_url'        => $isotipo,
            'banner_url'         => $banner,
            'direccion_completa' => sprintf(
                '%s %s, Col. %s, C.P. %s, %s, %s',
                $datos['calle'] ?? $perfil?->calle,
                $datos['numero_exterior'] ?? $perfil?->numero_exterior,
                $datos['colonia_comunidad'] ?? $perfil?->colonia_comunidad,
                $datos['codigo_postal'] ?? $perfil?->codigo_postal,
                $datos['municipio'] ?? $perfil?->municipio,
                $datos['estado'] ?? $perfil?->estado
            ),
        ];
    }
}
