<?php

declare(strict_types=1);

namespace App\Domains\Publicaciones\Services;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Servicio de Dominio SP-Only / View-Only para Editor de Publicaciones,
 * Plantillas Combo y Mensajería Privada (Transactional Outbox CID).
 *
 * Separación estricta (Regla #6): CERO acceso a tablas o SPs `doc_*`.
 */
final class PublicacionComboService
{
    public function __construct(
        private readonly PublicationContentValidator $validator,
    ) {}

    /**
     * SPEC-021: Resuelve la imagen de portada por defecto del evento (Logo Reto Iguana definido en Perfil Institucional).
     */
    public function resolverPortadaPorDefectoEvento(): string
    {
        try {
            $ruta = DB::table('vw_institucional_recursos_graficos')
                ->where('codigo_tipo_recurso', 'LOGO_RETO_IGUANA')
                ->where('es_activo', 1)
                ->value('ruta_archivo');
            if (is_string($ruta) && trim($ruta) !== '') {
                return '/' . ltrim(trim($ruta), '/');
            }
        } catch (\Throwable) {
            // Respaldo estándar
        }

        return '/images/logos/logo-reto-iguana.png';
    }

    /**
     * @return array<string, mixed>
     */
    public function obtenerCatalogosYCombos(): array
    {
        return [
            'combos' => DB::table('vw_pub_plantillas_combo')
                ->where('activo', 1)
                ->orderBy('tipo_publicacion_cod')
                ->orderBy('nombre')
                ->get()
                ->all(),
            'tipos_publicacion' => DB::table('vw_cat_tipos_publicacion')
                ->where('activo', 1)
                ->orderBy('codigo')
                ->get()
                ->all(),
            'estados_publicacion' => DB::table('vw_cat_estados_publicacion')
                ->where('activo', 1)
                ->orderBy('codigo')
                ->get()
                ->all(),
            'audiencias' => DB::table('vw_cat_audiencias_publicacion')
                ->where('activo', 1)
                ->orderBy('codigo')
                ->get()
                ->all(),
            'estilos_miniatura' => DB::table('vw_cat_estilos_miniatura_combo')
                ->where('activo', 1)
                ->orderBy('codigo')
                ->get()
                ->all(),
            'tipos_objetivo' => DB::table('vw_cat_tipos_objetivo_audiencia')
                ->where('activo', 1)
                ->orderBy('codigo')
                ->get()
                ->all(),
            'planteles' => DB::table('vw_planteles_activos')
                ->where('activo', 1)
                ->orderBy('nombre')
                ->limit(150)
                ->get()
                ->all(),
            'planteles_confirmados' => DB::table('vw_pub_planteles_confirmados')
                ->orderBy('nombre_plantel')
                ->get()
                ->all(),
            'subsistemas' => DB::table('vw_cat_subsistemas_activos')
                ->where('activo', 1)
                ->orderBy('nombre_subsistema')
                ->get()
                ->all(),
            'convocatorias' => DB::table('vw_convocatorias_catalogo')
                ->orderByDesc('anio')
                ->get()
                ->all(),
        ];
    }

    /**
     * Crea o actualiza una Plantilla Combo oficial vía `sp_pub_guardar_combo`.
     *
     * @param array<string, mixed> $datos
     * @return array<string, mixed>
     */
    public function guardarCombo(array $datos): array
    {
        $id = ! empty($datos['id']) ? (string) $datos['id'] : (string) Str::ulid();
        $configJson = is_string($datos['config_combo_json'] ?? null)
            ? (string) $datos['config_combo_json']
            : json_encode($datos['config_combo_json'] ?? [
                'editable_por_autor' => false,
                'miniatura_carrusel' => ['estilo' => (string) ($datos['estilo_miniatura_cod'] ?? 'BLUR_TRANSLUCIDO'), 'ratio' => '16:9'],
                'encabezado' => ['hereda_perfil_itnn' => true, 'logos' => ['TECNM', 'ITNN', 'RETO_IGUANA']],
                'correo_oficial' => ['incrustacion_cid' => true, 'ancho_max_px' => 600, 'pie_legal_itnn' => true],
            ], JSON_UNESCAPED_UNICODE);

        $row = DB::selectOne(
            'CALL sp_pub_guardar_combo(?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $id,
                strtoupper(trim((string) $datos['codigo_combo'])),
                strtoupper(trim((string) $datos['tipo_publicacion_cod'])),
                trim((string) $datos['nombre']),
                strtoupper(trim((string) ($datos['estilo_miniatura_cod'] ?? 'BLUR_TRANSLUCIDO'))),
                strtoupper(trim((string) ($datos['color_acento_hex'] ?? '#0F766E'))),
                $configJson,
                isset($datos['activo']) ? (int) (bool) $datos['activo'] : 1,
            ]
        );

        return $row ? (array) $row : [];
    }

    /**
     * Lista publicaciones para gestión (ITNN) o feed interno segmentado (EMS / ALUM).
     *
     * @param array<string, mixed> $filtros
     * @return list<array<string, mixed>>
     */
    public function listarPublicaciones(User $user, bool $esGestionItnn, array $filtros = []): array
    {
        if ($esGestionItnn) {
            $q = DB::table('vw_pub_publicaciones_gestion')->orderByDesc('updated_at');

            if (! empty($filtros['estado_cod'])) {
                $q->where('estado_cod', strtoupper(trim((string) $filtros['estado_cod'])));
            }
            if (! empty($filtros['tipo_publicacion_cod'])) {
                $q->where('tipo_publicacion_cod', strtoupper(trim((string) $filtros['tipo_publicacion_cod'])));
            }
            if (! empty($filtros['audiencia_cod'])) {
                $q->where('audiencia_cod', strtoupper(trim((string) $filtros['audiencia_cod'])));
            }

            $rows = $q->limit(100)->get();
            return $this->adjuntarObjetivos($rows->all());
        }

        return $this->listarFeedSegmentadoParaUsuario($user);
    }

    /**
     * Crea o actualiza un borrador editorial + objetivos de audiencia vía SP-Only.
     *
     * @param array<string, mixed> $datos
     * @param list<array{tipo: string, clave: string}> $objetivos
     * @return array<string, mixed>
     */
    public function guardarBorrador(array $datos, array $objetivos, User $actor, ?string $idExistente = null): array
    {
        $audiencia = strtoupper(trim((string) $datos['audiencia_cod']));
        $mostrarLanding = (bool) ($datos['mostrar_en_landing_home'] ?? false);
        $enviarCorreo = (bool) ($datos['enviar_correo_privado'] ?? false);

        $this->validator->validarCoherenciaAudiencia($audiencia, $mostrarLanding, $enviarCorreo);

        $contenidoSanitizado = $this->validator->validarYSanitizarContenido($datos['content_schema_json'] ?? ['bloques' => []]);
        $tituloLimpio = trim((string) $datos['titulo']);

        // SPEC-021: Slug automático desde título + portada por defecto = Logo Reto Iguana del Perfil Institucional
        if (empty($contenidoSanitizado['meta']['slug'])) {
            $contenidoSanitizado['meta']['slug'] = Str::slug($tituloLimpio) ?: ('publicacion-' . strtolower(Str::random(6)));
        }
        if (empty($contenidoSanitizado['meta']['portada_url'])) {
            $contenidoSanitizado['meta']['portada_url'] = $this->resolverPortadaPorDefectoEvento();
        }
        if (empty($contenidoSanitizado['meta']['marco_oficial_url'])) {
            $contenidoSanitizado['meta']['marco_oficial_url'] = '/images/marcos/marco_oficial_publicacion.svg';
        }

        $tipoCod = strtoupper(trim((string) $datos['tipo_publicacion_cod']));

        $comboId = trim((string) ($datos['combo_id'] ?? ''));
        if ($comboId === '') {
            $combo = DB::table('vw_pub_plantillas_combo')
                ->where('tipo_publicacion_cod', $tipoCod)
                ->where('activo', 1)
                ->first();
            if (! $combo) {
                throw new \InvalidArgumentException("No existe una Plantilla Combo activa para el tipo {$tipoCod}.");
            }
            $comboId = (string) $combo->id;
        }

        if ($idExistente !== null) {
            $actual = DB::table('vw_pub_publicaciones_gestion')->where('id', $idExistente)->first();
            if (! $actual) {
                throw new \RuntimeException('Publicación no encontrada.', 404);
            }
            if ((string) $actual->estado_cod === 'CANCELADA') {
                throw new \RuntimeException('No se puede editar una publicación CANCELADA.', 409);
            }
        }

        $pubId = $idExistente ?? (string) Str::ulid();
        $auditId = (string) Str::ulid();
        $deptoCod = strtoupper(trim((string) ($datos['departamento_emisor_cod'] ?? $actor->codigo_rol ?? 'DIR_ITNN')));

        $row = DB::selectOne(
            'CALL sp_pub_guardar_borrador(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            [
                $pubId,
                ! empty($datos['codigo_convocatoria']) ? trim((string) $datos['codigo_convocatoria']) : null,
                $tipoCod,
                $comboId,
                $audiencia,
                $mostrarLanding ? 1 : 0,
                $enviarCorreo ? 1 : 0,
                $deptoCod,
                trim((string) $datos['titulo']),
                isset($datos['subtitulo']) && trim((string) $datos['subtitulo']) !== '' ? trim((string) $datos['subtitulo']) : null,
                isset($datos['resumen_corto']) && trim((string) $datos['resumen_corto']) !== '' ? trim((string) $datos['resumen_corto']) : null,
                json_encode($contenidoSanitizado, JSON_UNESCAPED_UNICODE),
                (string) $actor->curp,
                ! empty($datos['vigente_hasta_at']) ? (string) $datos['vigente_hasta_at'] : null,
                $auditId,
            ]
        );

        DB::select('CALL sp_pub_limpiar_objetivos(?)', [$pubId]);
        $objetivosGuardados = [];
        foreach ($objetivos as $obj) {
            $tipoObj = strtoupper(trim((string) ($obj['tipo'] ?? $obj['tipo_objetivo_cod'] ?? '')));
            $claveObj = strtoupper(trim((string) ($obj['clave'] ?? $obj['clave_objetivo'] ?? '')));
            if ($tipoObj === '' || $claveObj === '') {
                continue;
            }
            if (! in_array($tipoObj, ['PLANTEL', 'SUBSISTEMA', 'USUARIO_CURP'], true)) {
                continue;
            }
            $objRow = DB::selectOne(
                'CALL sp_pub_agregar_objetivo(?, ?, ?, ?)',
                [(string) Str::ulid(), $pubId, $tipoObj, $claveObj]
            );
            if ($objRow) {
                $objetivosGuardados[] = (array) $objRow;
            }
        }

        $resultado = $row ? (array) $row : ['id' => $pubId];
        $resultado['objetivos'] = $objetivosGuardados;

        return $resultado;
    }

    /**
     * Aprueba y publica un comunicado, encolando notificaciones en `notification_outbox`
     * (sin CURP ni claves DRM) cuando aplica correo privado o comunicado segmentado.
     *
     * @param list<string> $correosAdicionales
     * @return array<string, mixed>
     */
    public function aprobarYPublicar(
        string $publicacionId,
        User $aprobador,
        bool $permitirLanding,
        array $correosAdicionales = [],
    ): array {
        $auditId = (string) Str::ulid();
        $row = DB::selectOne(
            'CALL sp_aprobar_y_publicar_comunicado(?, ?, ?, ?)',
            [
                $publicacionId,
                (string) $aprobador->curp,
                $permitirLanding ? 1 : 0,
                $auditId,
            ]
        );

        if (! $row) {
            throw new \RuntimeException('No se pudo aprobar la publicación solicitada.');
        }

        $encolados = 0;
        if ((int) $row->enviar_correo_privado === 1 || (string) $row->audiencia_cod === 'PRIVADO_CORREO') {
            $encolados = $this->encolarNotificacionesOutbox($row, $correosAdicionales);
        }

        $resultado = (array) $row;
        $resultado['outbox_encolados'] = $encolados;

        return $resultado;
    }

    /**
     * Cancela una publicación de forma atómica vía `sp_cancelar_publicacion`.
     *
     * @return array<string, mixed>
     */
    public function cancelarPublicacion(string $publicacionId, User $actor, string $motivo): array
    {
        $row = DB::selectOne(
            'CALL sp_cancelar_publicacion(?, ?, ?, ?)',
            [
                $publicacionId,
                (string) $actor->curp,
                mb_substr(trim($motivo), 0, 255),
                (string) Str::ulid(),
            ]
        );

        return $row ? (array) $row : [];
    }

    /**
     * Lista la bandeja de salida `vw_notification_outbox` (solo lectura SP-Only).
     *
     * @return list<array<string, mixed>>
     */
    public function listarOutbox(int $limit = 50): array
    {
        return DB::table('vw_notification_outbox')
            ->orderByDesc('created_at')
            ->limit(max(1, min(200, $limit)))
            ->get()
            ->map(static fn (object $r): array => (array) $r)
            ->all();
    }

    /**
     * Encola correos institucionales CID en `notification_outbox` vía `sp_outbox_encolar`.
     * JAMÁS incluye CURP ni claves DRM en el payload.
     *
     * @param list<string> $correosAdicionales
     */
    private function encolarNotificacionesOutbox(object $publicacion, array $correosAdicionales): int
    {
        $correos = [];

        foreach ($correosAdicionales as $correo) {
            $limpio = strtolower(trim($correo));
            if ($limpio !== '' && filter_var($limpio, FILTER_VALIDATE_EMAIL) !== false) {
                $correos[$limpio] = true;
            }
        }

        $objetivos = DB::table('vw_pub_audiencia_objetivos')
            ->where('publicacion_id', (string) $publicacion->id)
            ->get();

        $curpsObjetivo = [];
        $plantelesObjetivo = [];
        $subsistemasObjetivo = [];
        foreach ($objetivos as $obj) {
            $tipoObj = strtoupper((string) $obj->tipo_objetivo_cod);
            $claveObj = strtoupper(trim((string) $obj->clave_objetivo));
            if ($claveObj === '') {
                continue;
            }
            if ($tipoObj === 'USUARIO_CURP') {
                $curpsObjetivo[] = $claveObj;
            } elseif ($tipoObj === 'PLANTEL') {
                $plantelesObjetivo[] = $claveObj;
            } elseif ($tipoObj === 'SUBSISTEMA') {
                $subsistemasObjetivo[] = $claveObj;
            }
        }

        if ($curpsObjetivo !== []) {
            $personas = DB::table('vw_personas_identidad')
                ->whereIn('curp', $curpsObjetivo)
                ->whereNotNull('correo_electronico')
                ->get(['correo_electronico']);

            foreach ($personas as $persona) {
                $email = strtolower(trim((string) $persona->correo_electronico));
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                    $correos[$email] = true;
                }
            }
        }

        // SPEC-026: Resolver correos oficiales de objetivos PLANTEL y SUBSISTEMA desde vista CQRS
        if ($plantelesObjetivo !== [] || $subsistemasObjetivo !== []) {
            $qPlanteles = DB::table('vw_planteles_detalle_completo')->whereNull('deleted_at');
            $qPlanteles->where(function ($sub) use ($plantelesObjetivo, $subsistemasObjetivo) {
                if ($plantelesObjetivo !== []) {
                    $sub->whereIn('clave_plantel', $plantelesObjetivo);
                }
                if ($subsistemasObjetivo !== []) {
                    $sub->orWhereIn('codigo_subsistema', $subsistemasObjetivo);
                }
            });
            foreach ($qPlanteles->limit(250)->get(['correo_contacto', 'director_correo']) as $pl) {
                foreach ([(string) ($pl->correo_contacto ?? ''), (string) ($pl->director_correo ?? '')] as $cand) {
                    $em = strtolower(trim($cand));
                    if ($em !== '' && filter_var($em, FILTER_VALIDATE_EMAIL) !== false) {
                        $correos[$em] = true;
                    }
                }
            }
        }

        $eventoTipo = (string) $publicacion->audiencia_cod === 'PRIVADO_CORREO'
            ? 'PUBLICACION_PRIVADA'
            : 'COMUNICADO_SEGMENTADO';

        // Payload estrictamente libre de CURP y claves DRM
        $payloadSeguro = [
            'publicacion_id' => (string) $publicacion->id,
            'codigo_combo' => (string) ($publicacion->codigo_combo ?? ''),
            'tipo_publicacion' => (string) ($publicacion->tipo_publicacion_nombre ?? $publicacion->tipo_publicacion_cod),
            'departamento_emisor' => (string) ($publicacion->departamento_emisor_nombre ?? $publicacion->departamento_emisor_cod),
            'titulo' => (string) $publicacion->titulo,
            'subtitulo' => (string) ($publicacion->subtitulo ?? ''),
            'resumen_corto' => (string) ($publicacion->resumen_corto ?? ''),
            'cuerpo_html_seguro' => $this->compilarHtmlSeguroDesdeSchema((string) ($publicacion->content_schema_json ?? '')),
            'incrustacion_cid' => true,
            'url_panel' => url('/dashboard/publicaciones'),
        ];
        $payloadJson = json_encode($payloadSeguro, JSON_UNESCAPED_UNICODE);

        $encolados = 0;
        foreach (array_keys($correos) as $emailDestino) {
            DB::selectOne(
                'CALL sp_outbox_encolar(?, ?, ?, ?, ?, ?)',
                [
                    (string) Str::ulid(),
                    $eventoTipo,
                    (string) $publicacion->id,
                    $emailDestino,
                    mb_substr('[Reto Iguana ITNN] ' . (string) $publicacion->titulo, 0, 220),
                    $payloadJson,
                ]
            );
            $encolados++;
        }

        return $encolados;
    }

    /**
     * @param list<object> $rows
     * @return list<array<string, mixed>>
     */
    private function adjuntarObjetivos(array $rows): array
    {
        if ($rows === []) {
            return [];
        }

        $ids = array_map(static fn (object $r): string => (string) $r->id, $rows);
        $objetivos = DB::table('vw_pub_audiencia_objetivos')
            ->whereIn('publicacion_id', $ids)
            ->get()
            ->groupBy('publicacion_id');

        $salida = [];
        foreach ($rows as $row) {
            $arr = (array) $row;
            $arr['objetivos'] = isset($objetivos[$row->id])
                ? $objetivos[$row->id]->map(static fn (object $o): array => (array) $o)->all()
                : [];
            $salida[] = $arr;
        }

        return $salida;
    }

    /**
     * Aplica filtrado ABAC estricto para roles EMS y ALUM sobre `vw_pub_feed_interno_segmentado`.
     *
     * @return list<array<string, mixed>>
     */
    private function listarFeedSegmentadoParaUsuario(User $user): array
    {
        $rol = strtoupper((string) ($user->codigo_rol ?? ''));
        $curp = strtoupper(trim((string) ($user->curp ?? '')));
        $plantel = strtoupper(trim((string) ($user->clave_plantel_asignada ?? $user->clave_plantel ?? '')));

        $subsistema = '';
        if ($plantel !== '') {
            $rowPlantel = DB::table('vw_planteles_activos')->where('clave_plantel', $plantel)->first();
            $subsistema = strtoupper(trim((string) ($rowPlantel->codigo_subsistema ?? '')));
        }

        $feed = DB::table('vw_pub_feed_interno_segmentado')
            ->orderByDesc('publicado_at')
            ->limit(100)
            ->get()
            ->all();

        $conObjetivos = $this->adjuntarObjetivos($feed);
        $visible = [];

        foreach ($conObjetivos as $pub) {
            $aud = (string) $pub['audiencia_cod'];
            $pasa = match ($aud) {
                'TODOS_PUBLICO' => true,
                'SOLO_ALUMNOS' => $rol === 'ALUM',
                'SOLO_DOCENTES' => str_starts_with($rol, 'DOC_') || in_array($rol, ['DIR_EMS', 'DIR_PLANT', 'COORD', 'COORD_EMS'], true),
                'PLANTEL_ESPECIFICO' => $plantel !== '' && $this->contieneObjetivo($pub['objetivos'], 'PLANTEL', $plantel),
                'SUBSISTEMA_ESPECIFICO' => $subsistema !== '' && $this->contieneObjetivo($pub['objetivos'], 'SUBSISTEMA', $subsistema),
                'PRIVADO_CORREO' => $curp !== '' && $this->contieneObjetivo($pub['objetivos'], 'USUARIO_CURP', $curp),
                default => false,
            };

            if ($pasa) {
                $visible[] = $pub;
            }
        }

        return $visible;
    }

    /**
     * @param list<array<string, mixed>> $objetivos
     */
    private function contieneObjetivo(array $objetivos, string $tipo, string $clave): bool
    {
        foreach ($objetivos as $obj) {
            if (
                strtoupper((string) ($obj['tipo_objetivo_cod'] ?? '')) === $tipo
                && strtoupper((string) ($obj['clave_objetivo'] ?? '')) === $clave
            ) {
                return true;
            }
        }

        return false;
    }

    /**
     * SPEC-034: Consulta planteles con participación confirmada ('CONF', es_sandbox = 0)
     * y usuarios individuales activos (Director, Docente, Alumno) vinculados a esos planteles.
     *
     * @param array<string, mixed> $filtros
     * @return array{planteles: list<array<string, mixed>>, destinatarios: list<array<string, mixed>>}
     */
    public function listarPlantelesConfirmadosYDestinatarios(array $filtros = []): array
    {
        $termino = strtoupper(trim((string) ($filtros['q'] ?? '')));
        $subsistema = strtoupper(trim((string) ($filtros['subsistema'] ?? '')));
        $rolFiltro = strtoupper(trim((string) ($filtros['rol'] ?? '')));

        $clavesPlantel = array_values(array_unique(array_filter(array_map(
            static fn (mixed $v): string => strtoupper(trim((string) $v)),
            is_array($filtros['planteles'] ?? null) ? $filtros['planteles'] : []
        ), static fn (string $v): bool => $v !== '')));

        $qp = DB::table('vw_pub_planteles_confirmados')->orderBy('nombre_plantel');
        if ($subsistema !== '') {
            $qp->where('codigo_subsistema', $subsistema);
        }
        if ($termino !== '') {
            $qp->where(function ($sub) use ($termino) {
                $sub->whereRaw('UPPER(nombre_plantel) LIKE ?', ['%' . $termino . '%'])
                    ->orWhereRaw('UPPER(clave_plantel) LIKE ?', ['%' . $termino . '%'])
                    ->orWhereRaw('UPPER(COALESCE(municipio, "")) LIKE ?', ['%' . $termino . '%'])
                    ->orWhereRaw('UPPER(COALESCE(siglas_subsistema, "")) LIKE ?', ['%' . $termino . '%']);
            });
        }
        $planteles = $qp->limit(250)->get()->map(static fn (object $r): array => (array) $r)->all();

        $destinatarios = [];
        if ($clavesPlantel !== []) {
            $qd = DB::table('vw_pub_destinatarios_confirmados')
                ->whereIn('clave_plantel', $clavesPlantel)
                ->orderByDesc('es_director_por_defecto')
                ->orderBy('grupo_perfil')
                ->orderBy('nombre_completo');

            if (in_array($rolFiltro, ['DIRECTOR', 'DOCENTE', 'ALUMNO'], true)) {
                $qd->where('grupo_perfil', $rolFiltro);
            }
            if (! empty($filtros['q_persona'])) {
                $tp = strtoupper(trim((string) $filtros['q_persona']));
                $qd->where(function ($sub) use ($tp) {
                    $sub->whereRaw('UPPER(nombre_completo) LIKE ?', ['%' . $tp . '%'])
                        ->orWhereRaw('UPPER(correo_acceso) LIKE ?', ['%' . $tp . '%'])
                        ->orWhereRaw('UPPER(curp) LIKE ?', ['%' . $tp . '%']);
                });
            }

            $destinatarios = $qd->limit(300)->get()->map(static fn (object $r): array => (array) $r)->all();
        }

        return [
            'planteles'     => $planteles,
            'destinatarios' => $destinatarios,
        ];
    }

    /**
     * SPEC-034: Resuelve la lista final de destinatarios para notificación directa sobre
     * planteles confirmados. Si se seleccionan planteles sin personas específicas,
     * resuelve por defecto al Director de cada plantel confirmado.
     *
     * @param list<string> $clavesPlantel
     * @param list<string> $curpsIndividuales
     * @return list<array{email: string, nombre: string, plantel: string, clave_plantel: string, rol: string}>
     */
    public function resolverDestinatariosConfirmadosDirectos(
        array $clavesPlantel,
        array $curpsIndividuales = [],
    ): array {
        $claves = array_values(array_unique(array_filter(array_map(
            static fn (mixed $v): string => strtoupper(trim((string) $v)),
            $clavesPlantel
        ), static fn (string $v): bool => $v !== '')));

        if ($claves === []) {
            return [];
        }

        $plantelesConf = DB::table('vw_pub_planteles_confirmados')
            ->whereIn('clave_plantel', $claves)
            ->get()
            ->keyBy(static fn (object $r): string => strtoupper((string) $r->clave_plantel));

        foreach ($claves as $cct) {
            if (! $plantelesConf->has($cct)) {
                throw new \InvalidArgumentException(
                    "El plantel {$cct} no tiene participación confirmada vigente en el Reto Iguana."
                );
            }
        }

        $curps = array_values(array_unique(array_filter(array_map(
            static fn (mixed $v): string => strtoupper(trim((string) $v)),
            $curpsIndividuales
        ), static fn (string $v): bool => strlen($v) === 18)));

        $resueltos = [];
        $vistos = [];

        if ($curps !== []) {
            $personas = DB::table('vw_pub_destinatarios_confirmados')
                ->whereIn('clave_plantel', $claves)
                ->whereIn('curp', $curps)
                ->get();

            foreach ($personas as $per) {
                $email = strtolower(trim((string) ($per->correo_acceso ?? '')));
                if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || isset($vistos[$email])) {
                    continue;
                }
                $vistos[$email] = true;
                $resueltos[] = [
                    'email'         => $email,
                    'nombre'        => trim((string) ($per->nombre_completo ?? 'Destinatario Institucional')),
                    'plantel'       => trim((string) ($per->nombre_plantel ?? $per->clave_plantel)),
                    'clave_plantel' => strtoupper((string) $per->clave_plantel),
                    'rol'           => (string) ($per->grupo_perfil ?? 'USUARIO'),
                ];
            }

            if ($resueltos === []) {
                throw new \InvalidArgumentException(
                    'Los destinatarios individuales seleccionados no pertenecen a los planteles confirmados o no tienen correo válido.'
                );
            }

            return $resueltos;
        }

        // Sin selección individual: enviar por defecto al Director de cada plantel confirmado seleccionado
        $directoresCuenta = DB::table('vw_pub_destinatarios_confirmados')
            ->whereIn('clave_plantel', $claves)
            ->where('grupo_perfil', 'DIRECTOR')
            ->orderByDesc('es_director_por_defecto')
            ->get()
            ->groupBy(static fn (object $r): string => strtoupper((string) $r->clave_plantel));

        foreach ($claves as $cct) {
            $pl = $plantelesConf->get($cct);
            $dirRow = $directoresCuenta->get($cct)?->first();
            $email = strtolower(trim((string) ($dirRow->correo_acceso ?? $pl->correo_director ?? $pl->correo_contacto_plantel ?? '')));
            if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false || isset($vistos[$email])) {
                continue;
            }
            $vistos[$email] = true;
            $resueltos[] = [
                'email'         => $email,
                'nombre'        => trim((string) ($dirRow->nombre_completo ?? $pl->nombre_director ?? $pl->nombre_plantel ?? 'Director(a) del Plantel')),
                'plantel'       => trim((string) ($pl->nombre_plantel ?? $cct)),
                'clave_plantel' => $cct,
                'rol'           => 'DIRECTOR',
            ];
        }

        if ($resueltos === []) {
            throw new \InvalidArgumentException(
                'Los planteles confirmados seleccionados no cuentan con correo de Director registrado; selecciona una persona específica o correo válido.'
            );
        }

        return $resueltos;
    }

    private function compilarHtmlSeguroDesdeSchema(string $schemaRaw): string
    {
        $schema = json_decode($schemaRaw, true);
        if (! is_array($schema) || ! is_array($schema['bloques'] ?? null)) {
            return '';
        }

        $partes = [];
        foreach ($schema['bloques'] as $b) {
            if (! is_array($b)) {
                continue;
            }
            $tipo = strtoupper((string) ($b['tipo'] ?? ''));
            if (in_array($tipo, ['PARRAFO', 'DOCUMENTO_WORD'], true) && ! empty($b['html'])) {
                $partes[] = $this->validator->purificarHtmlEditorial((string) $b['html']);
            }
        }

        return trim(implode("\n", array_filter($partes)));
    }
}
