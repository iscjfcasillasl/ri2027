<?php

declare(strict_types=1);

use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Services\CacheInstitucionalService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-158 · Integración integral en Dashboard SPA:
 * 1. Registro de módulos `publicaciones` y `reconocimientos-plantel` en `cat_modulos`.
 * 2. Homologación de privilegios RBAC para `SUPER_ADMIN` y `ADM` (`publications.combos.manage` + `reconocimientos.*`)
 *    y asignación de permisos `reconocimientos.*` por perfil institucional.
 * 3. Semillas iniciales realistas de Autoridades Firmantes (`cat_autoridades_firmantes`),
 *    Biblioteca Oficial de Plantillas v3.4 (`doc_plantillas`, `doc_plantilla_firmantes`,
 *    `doc_plantillas_versiones`, `doc_convocatoria_plantillas`) y Publicaciones Oficiales
 *    (`pub_publicaciones` + `notification_outbox`).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->registrarModulosActivos();
        $this->homologarPermisosRbac();
        $this->sembrarAutoridadesYPlantillasV34();
        $this->sembrarPublicacionesIniciales();
        $this->invalidarCachesRbacYCatalogos();
    }

    public function down(): void
    {
        DB::statement("DELETE FROM cat_modulos WHERE codigo_modulo IN ('publicaciones', 'reconocimientos-plantel')");
        $this->invalidarCachesRbacYCatalogos();
    }

    private function registrarModulosActivos(): void
    {
        DB::statement(
            "INSERT INTO cat_modulos (codigo_modulo, nombre, activo) VALUES
                ('publicaciones', 'Publicaciones y Mensajería Institucional', 1),
                ('plantillas-publicaciones', 'Plantillas de Publicaciones y Mensajería', 1),
                ('reconocimientos-plantel', 'Reconocimientos Oficiales del Plantel EMS', 1)
             ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), activo = 1"
        );
    }

    private function homologarPermisosRbac(): void
    {
        // Garantizar que ADM y SUPER_ADMIN compartan la totalidad de privilegios de publicaciones y combos
        $asignaciones = [
            'publications.combos.manage' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'],
            'publications.publish_landing' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'],
            'reconocimientos.ver' => [
                'SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'DPTO_VINC',
                'DPTO_ESC', 'DIR_EMS', 'DIR_PLANT', 'COORD_EMS', 'COORD', 'DOC_EMS', 'DOC_EVAL', 'ALUM',
            ],
            'reconocimientos.disenar' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD', 'DPTO_ACAD', 'DPTO_VINC'],
            'reconocimientos.emitir' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'],
            'reconocimientos.drm_consultar' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'],
            'reconocimientos.rectificar' => ['SUPER_ADMIN', 'ADM', 'DIR_ITNN', 'SUB_ACAD'],
        ];

        foreach ($asignaciones as $codigoPermiso => $roles) {
            foreach ($roles as $codigoRol) {
                DB::statement(
                    "INSERT IGNORE INTO rol_permisos (codigo_rol, codigo_permiso)
                     SELECT r.codigo_rol, p.codigo_permiso
                     FROM cat_roles r
                     INNER JOIN cat_permisos p ON p.codigo_permiso = ?
                     WHERE r.codigo_rol = ?",
                    [$codigoPermiso, $codigoRol]
                );
            }
        }
    }

    private function sembrarAutoridadesYPlantillasV34(): void
    {
        $curpDirector = DB::table('personas')->where('curp', 'DITN010101HNNDIR01')->value('curp');
        $curpAdmin = DB::table('personas')->whereIn('curp', ['ITNN000101HNNSAD00', 'ADMI010101HNNSXX01'])->value('curp');

        $autoridades = [
            [
                'id' => '01JAUT0R1DAD1TNND1RECT0R01',
                'curp' => $curpDirector ? (string) $curpDirector : '',
                'legado' => 'DIR_ITNN_TITULAR',
                'nombre' => 'M.C. Dirección General del ITNN',
                'cargo' => 'Director del Instituto Tecnológico del Norte de Nayarit',
                'titulo' => 'M.C.',
                'firma' => 'images/firmas/firma_director_itnn.png',
                'orden' => 1,
            ],
            [
                'id' => '01JAUT0R1DAD1TNNSUBACAD002',
                'curp' => '',
                'legado' => 'SUB_ACAD_ITNN',
                'nombre' => 'M.I. Subdirección Académica ITNN',
                'cargo' => 'Subdirección Académica · Sede Oficial Reto Iguana',
                'titulo' => 'M.I.',
                'firma' => 'images/firmas/firma_director_itnn.png',
                'orden' => 2,
            ],
            [
                'id' => '01JAUT0R1DAD1TNNV1NCULA003',
                'curp' => '',
                'legado' => 'DPTO_VINC_ITNN',
                'nombre' => 'Ing. Jefatura de Gestión Tecnológica y Vinculación',
                'cargo' => 'Departamento de Gestión Tecnológica y Vinculación · ITNN',
                'titulo' => 'Ing.',
                'firma' => 'images/firmas/firma_director_itnn.png',
                'orden' => 3,
            ],
            [
                'id' => '01JAUT0R1DAD1TNNC0M1TEC004',
                'curp' => '',
                'legado' => 'COMITE_CB_ITNN',
                'nombre' => 'Dr. Presidencia del Comité de Ciencias Básicas',
                'cargo' => 'Comité Evaluador de Ciencias Básicas · Reto Iguana',
                'titulo' => 'Dr.',
                'firma' => 'images/firmas/firma_director_itnn.png',
                'orden' => 4,
            ],
        ];

        foreach ($autoridades as $aut) {
            DB::statement(
                'CALL sp_doc_guardar_autoridad_firmante(?, ?, ?, ?, ?, ?, ?, ?, ?)',
                [
                    $aut['id'],
                    $aut['curp'],
                    $aut['legado'],
                    $aut['nombre'],
                    $aut['cargo'],
                    $aut['titulo'],
                    'public',
                    $aut['firma'],
                    $aut['orden'],
                ]
            );
        }

        if ((int) DB::table('doc_plantillas')->count() > 0) {
            return;
        }

        $codigoConv = (string) (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->value('codigo_convocatoria')
            ?? DB::table('convocatorias')->orderByDesc('anio')->value('codigo_convocatoria')
            ?? '');
        $anioConv = (int) (DB::table('convocatorias')->where('codigo_convocatoria', $codigoConv)->value('anio') ?? 2027);
        $drmService = app(DrmPasswordService::class);

        $definiciones = [
            [
                'ulid' => '01JPLT34REC0PART1C1PANT001',
                'ver_ulid' => '01JVER34REC0PART1C1PANT001',
                'asig_ulid' => '01JASG34REC0PART1C1PANT001',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-PART-OF001",
                'codigo_interno' => "INT-{$anioConv}-PART-OF001",
                'titulo' => 'Reconocimiento Oficial de Participación — Reto Iguana',
                'tipo' => 'CONSTANCIA_PARTICIPANTE',
                'prefijo' => 'PART',
                'papel' => 'CARTA',
                'orientacion' => 'H',
                'mascara' => 'STANDARD_HEX',
                'encabezado_doc' => 'RECONOCIMIENTO INSTITUCIONAL DE PARTICIPACIÓN',
                'motivo' => 'Otorgado a {{destinatario.nombre_completo}} del plantel {{plantel.nombre_oficial}} ({{plantel.subsistema}}) por su destacada participación académica en {{convocatoria.nombre}} dentro del eje {{eje.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002'],
                'congelar_copia' => 0,
            ],
            [
                'ulid' => '01JPLT34D1PLGANAD0RPLAN002',
                'ver_ulid' => '01JVER34D1PLGANAD0RPLAN002',
                'asig_ulid' => '01JASG34D1PLGANAD0RPLAN002',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-PRPL-OF002",
                'codigo_interno' => "INT-{$anioConv}-PRPL-OF002",
                'titulo' => 'Diploma Oficial de Honor — Ganador por Plantel EMS',
                'tipo' => 'PREMIO_PLANTEL',
                'prefijo' => 'PRPL',
                'papel' => 'CARTA',
                'orientacion' => 'H',
                'mascara' => 'STANDARD_HEX',
                'encabezado_doc' => 'DIPLOMA DE HONOR · MÉRITO POR PLANTEL EMS',
                'motivo' => 'Se confiere a {{destinatario.nombre_completo}}, representante de {{plantel.nombre_oficial}}, al obtener {{premio.lugar_texto}} en el eje {{eje.nombre}} durante {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002'],
                'congelar_copia' => 0,
            ],
            [
                'ulid' => '01JPLT34D1PLSUBS1STEMAE003',
                'ver_ulid' => '01JVER34D1PLSUBS1STEMAE003',
                'asig_ulid' => '01JASG34D1PLSUBS1STEMAE003',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-PRSB-OF003",
                'codigo_interno' => "INT-{$anioConv}-PRSB-OF003",
                'titulo' => 'Diploma Estatal — Excelencia por Subsistema Educativo',
                'tipo' => 'PREMIO_SUBSISTEMA',
                'prefijo' => 'PRSB',
                'papel' => 'CARTA',
                'orientacion' => 'H',
                'mascara' => 'FULL_HEX',
                'encabezado_doc' => 'GALARDÓN ESTATAL POR SUBSISTEMA EDUCATIVO',
                'motivo' => 'Otorgado a {{destinatario.nombre_completo}} ({{plantel.subsistema}} · {{plantel.nombre_oficial}}) por alcanzar {{premio.lugar_texto}} en la clasificación estatal por subsistema de {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002', '01JAUT0R1DAD1TNNC0M1TEC004'],
                'congelar_copia' => 0,
            ],
            [
                'ulid' => '01JPLT34GALARD0NGENERAL004',
                'ver_ulid' => '01JVER34GALARD0NGENERAL004',
                'asig_ulid' => '01JASG34GALARD0NGENERAL004',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-PRGN-OF004",
                'codigo_interno' => "INT-{$anioConv}-PRGN-OF004",
                'titulo' => 'Máximo Galardón General — Olimpiada Reto Iguana ITNN',
                'tipo' => 'PREMIO_GENERAL',
                'prefijo' => 'PRGN',
                'papel' => 'CARTA',
                'orientacion' => 'H',
                'mascara' => 'FULL_HEX',
                'encabezado_doc' => 'MÁXIMO GALARDÓN ESTATAL · RETO IGUANA ITNN',
                'motivo' => 'El Instituto Tecnológico del Norte de Nayarit distingue a {{destinatario.nombre_completo}} del plantel {{plantel.nombre_oficial}} con {{premio.lugar_texto}} absoluto en {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002', '01JAUT0R1DAD1TNNV1NCULA003', '01JAUT0R1DAD1TNNC0M1TEC004'],
                'congelar_copia' => 1,
            ],
            [
                'ulid' => '01JPLT34C0NSTANC1AASES0005',
                'ver_ulid' => '01JVER34C0NSTANC1AASES0005',
                'asig_ulid' => '01JASG34C0NSTANC1AASES0005',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-ASES-OF005",
                'codigo_interno' => "INT-{$anioConv}-ASES-OF005",
                'titulo' => 'Constancia Curricular para Docente Asesor y Evaluador STEM',
                'tipo' => 'CONSTANCIA_ASESOR',
                'prefijo' => 'ASES',
                'papel' => 'CARTA',
                'orientacion' => 'H',
                'mascara' => 'STANDARD_HEX',
                'encabezado_doc' => 'CONSTANCIA DE ASESORÍA Y EVALUACIÓN ACADÉMICA',
                'motivo' => 'Se extiende la presente constancia a {{destinatario.nombre_completo}} adscrito(a) a {{plantel.nombre_oficial}} por su valiosa labor docente y dictaminación en {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002'],
                'congelar_copia' => 0,
            ],
            [
                'ulid' => '01JPLT34PASED1RECT01TNN006',
                'ver_ulid' => '01JVER34PASED1RECT01TNN006',
                'asig_ulid' => '01JASG34PASED1RECT01TNN006',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-PASE-OF006",
                'codigo_interno' => "INT-{$anioConv}-PASE-OF006",
                'titulo' => 'Pase Directo Oficial al ITNN por Mérito Académico',
                'tipo' => 'PASE_DIRECTO_ITNN',
                'prefijo' => 'PASE',
                'papel' => 'CARTA',
                'orientacion' => 'V',
                'mascara' => 'BASE36',
                'encabezado_doc' => 'ACREDITACIÓN DE PASE DIRECTO · TECNM CAMPUS NORTE DE NAYARIT',
                'motivo' => 'Por acuerdo académico institucional se otorga Pase Directo a {{destinatario.nombre_completo}} egresado(a) de {{plantel.nombre_oficial}} derivado de su desempeño sobresaliente en {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01', '01JAUT0R1DAD1TNNSUBACAD002'],
                'congelar_copia' => 0,
            ],
            [
                'ulid' => '01JPLT34CARTAACEPTAC10N007',
                'ver_ulid' => '01JVER34CARTAACEPTAC10N007',
                'asig_ulid' => '01JASG34CARTAACEPTAC10N007',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-CART-OF007",
                'codigo_interno' => "INT-{$anioConv}-CART-OF007",
                'titulo' => 'Oficio y Carta de Aceptación Institucional — Reto Iguana',
                'tipo' => 'CARTA_ACEPTACION',
                'prefijo' => 'CART',
                'papel' => 'OFICIO',
                'orientacion' => 'V',
                'mascara' => 'STANDARD_HEX',
                'encabezado_doc' => 'OFICIO DE ACEPTACIÓN Y ACREDITACIÓN INSTITUCIONAL',
                'motivo' => 'Se hace constar la aceptación oficial de {{destinatario.nombre_completo}} del plantel {{plantel.nombre_oficial}} ({{plantel.cct}}) conforme a las bases vigentes de {{convocatoria.nombre}}.',
                'firmantes' => ['01JAUT0R1DAD1TNND1RECT0R01'],
                'congelar_copia' => 0,
            ],
        ];

        $globalStyleJson = json_encode([
            'font_family' => 'Montserrat, sans-serif',
            'font_size_pt' => 11,
            'color' => '#1B396A',
        ], JSON_UNESCAPED_UNICODE);

        $logosSnapshot = json_encode([
            ['asset_key' => 'LOGO_TECNM', 'file_path' => 'images/logos/logo-tecnm.png'],
            ['asset_key' => 'LOGO_ITNN', 'file_path' => 'images/logos/logo_itnn.png'],
            ['asset_key' => 'LOGO_RETO_IGUANA', 'file_path' => 'images/logos/logo-reto-iguana.png'],
        ], JSON_UNESCAPED_UNICODE);

        foreach ($definiciones as $idx => $def) {
            $tipoExiste = DB::table('cat_tipos_documento_expedido')
                ->where('codigo_tipo_documento', $def['tipo'])
                ->exists();
            if (! $tipoExiste) {
                continue;
            }

            $esHoriz = $def['orientacion'] === 'H';
            $anchoutil = $esHoriz ? 235 : 175;
            $qrX = $esHoriz ? 228 : 168;
            $qrY = $esHoriz ? 152 : 225;
            $sigX = $esHoriz ? 85 : 55;
            $sigY = $esHoriz ? 148 : 220;

            $schema = [
                'schema_version' => '3.4.0',
                'elements' => [
                    [
                        'id' => 'txt_inst_' . ($idx + 1),
                        'type' => 'text_block',
                        'x_mm' => 20,
                        'y_mm' => 18,
                        'w_mm' => $anchoutil,
                        'h_mm' => 14,
                        'z_index' => 5,
                        'align' => 'center',
                        'text' => 'TECNOLÓGICO NACIONAL DE MÉXICO · {{institucion.nombre_oficial}}',
                        'token_styles' => [
                            '{{institucion.nombre_oficial}}' => ['font_size_pt' => 12, 'bold' => true, 'color' => '#0F766E', 'uppercase' => true],
                        ],
                        'shrink_to_fit' => true,
                        'locked' => false,
                    ],
                    [
                        'id' => 'shp_pleca_' . ($idx + 1),
                        'type' => 'shape_block',
                        'x_mm' => 35,
                        'y_mm' => 33,
                        'w_mm' => $anchoutil - 30,
                        'h_mm' => 1.2,
                        'z_index' => 6,
                        'fill' => '#D4AF37',
                        'locked' => false,
                    ],
                    [
                        'id' => 'txt_tit_' . ($idx + 1),
                        'type' => 'text_block',
                        'x_mm' => 20,
                        'y_mm' => 40,
                        'w_mm' => $anchoutil,
                        'h_mm' => 18,
                        'z_index' => 7,
                        'align' => 'center',
                        'text' => $def['encabezado_doc'],
                        'token_styles' => [],
                        'shrink_to_fit' => true,
                        'locked' => false,
                    ],
                    [
                        'id' => 'txt_mot_' . ($idx + 1),
                        'type' => 'text_block',
                        'x_mm' => 22,
                        'y_mm' => 66,
                        'w_mm' => $anchoutil - 4,
                        'h_mm' => 34,
                        'z_index' => 8,
                        'align' => 'center',
                        'text' => $def['motivo'],
                        'token_styles' => [
                            '{{destinatario.nombre_completo}}' => [
                                'font_family' => "'Playfair Display', serif",
                                'font_size_pt' => 18,
                                'bold' => true,
                                'color' => '#1B396A',
                                'uppercase' => true,
                            ],
                            '{{plantel.nombre_oficial}}' => ['bold' => true, 'color' => '#0F766E'],
                            '{{premio.lugar_texto}}' => ['bold' => true, 'color' => '#1B396A'],
                        ],
                        'shrink_to_fit' => true,
                        'locked' => false,
                    ],
                    [
                        'id' => 'tbl_meta_' . ($idx + 1),
                        'type' => 'table_block',
                        'x_mm' => 22,
                        'y_mm' => 110,
                        'w_mm' => $anchoutil - 4,
                        'h_mm' => 22,
                        'z_index' => 9,
                        'border_mode' => 'none',
                        'border_style' => 'solid',
                        'border_width_mm' => 0.35,
                        'border_color_outer' => '#1B396A',
                        'border_color_inner' => '#CBD5E1',
                        'cell_padding_mm' => 2,
                        'rows' => [
                            [
                                'cells' => [
                                    ['type' => 'rich_text', 'text' => 'Folio: {{registro.folio_principal}}', 'token_styles' => []],
                                    ['type' => 'rich_text', 'text' => 'Libro {{registro.libro}} · Hoja {{registro.hoja}} · Reg. {{registro.numero_registro}}', 'token_styles' => []],
                                    ['type' => 'rich_text', 'text' => 'Emisión: {{registro.fecha_emision}}', 'token_styles' => []],
                                ],
                            ],
                        ],
                        'locked' => false,
                    ],
                    [
                        'id' => 'sig_main_' . ($idx + 1),
                        'type' => 'signature_block',
                        'x_mm' => $sigX,
                        'y_mm' => $sigY,
                        'w_mm' => 105,
                        'h_mm' => 28,
                        'z_index' => 10,
                        'nombre' => 'M.C. Dirección General del ITNN',
                        'cargo' => 'Director del Instituto Tecnológico del Norte de Nayarit',
                        'locked' => false,
                    ],
                    [
                        'id' => 'qr_main_' . ($idx + 1),
                        'type' => 'qr_block',
                        'x_mm' => $qrX,
                        'y_mm' => $qrY,
                        'w_mm' => 26,
                        'h_mm' => 26,
                        'z_index' => 11,
                        'locked' => false,
                    ],
                ],
            ];

            $cred = $drmService->generarCredenciales($def['id_plantilla']);
            $schemaJson = (string) json_encode($schema, JSON_UNESCAPED_UNICODE);

            DB::select('CALL sp_doc_guardar_plantilla(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $def['ulid'],
                $def['id_plantilla'],
                $def['codigo_interno'],
                $def['titulo'],
                $def['tipo'],
                $def['prefijo'],
                'ACTIVO',
                'ACTIVA',
                $codigoConv !== '' ? $codigoConv : null,
                $anioConv,
                "Reto Iguana {$anioConv}",
                $def['papel'],
                $def['orientacion'],
                $def['mascara'],
                '#FFFFFF',
                1,
                0.07,
                $globalStyleJson,
                $cred['salt'],
                $cred['hash'],
                $cred['encrypted'],
                0,
                1,
                1,
                0,
                0,
                'Plantilla institucional v3.4 homologada para Estudio Visual y Libro Maestro.',
                $schemaJson,
                $curpAdmin ? (string) $curpAdmin : null,
            ]);

            foreach ($def['firmantes'] as $slotIdx => $autId) {
                $pfUlid = sprintf('01JPFRM34%02d%02d0000000000000', $idx + 1, $slotIdx + 1);
                DB::select('CALL sp_doc_guardar_plantilla_firmante(?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                    $pfUlid,
                    $def['ulid'],
                    $autId,
                    $slotIdx + 1,
                    null,
                    null,
                    1,
                    1,
                    1,
                    100,
                ]);
            }

            DB::select('CALL sp_doc_publicar_version_plantilla(?, ?, ?, ?, ?)', [
                $def['ver_ulid'],
                $def['ulid'],
                $logosSnapshot,
                (int) $def['congelar_copia'],
                $curpAdmin ? (string) $curpAdmin : null,
            ]);

            if ($codigoConv !== '') {
                DB::select('CALL sp_doc_asignar_convocatoria_plantilla(?, ?, ?, ?, ?, ?, ?)', [
                    $def['asig_ulid'],
                    $codigoConv,
                    $def['tipo'],
                    null,
                    $def['ulid'],
                    $def['ver_ulid'],
                    $curpAdmin ? (string) $curpAdmin : null,
                ]);
            }
        }
    }

    private function sembrarPublicacionesIniciales(): void
    {
        if ((int) DB::table('pub_publicaciones')->count() > 0) {
            return;
        }

        $actorCurp = (string) (DB::table('cuentas_acceso')
            ->whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM', 'DIR_ITNN'])
            ->value('curp') ?? '');
        if ($actorCurp === '') {
            return;
        }

        $codigoConv = (string) (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->value('codigo_convocatoria')
            ?? DB::table('convocatorias')->orderByDesc('anio')->value('codigo_convocatoria')
            ?? '');

        $comboAviso = (string) (DB::table('pub_plantillas_combo')->where('tipo_publicacion_cod', 'AVISO_CONVOCATORIA')->value('id') ?? '');
        $comboAcad = (string) (DB::table('pub_plantillas_combo')->where('tipo_publicacion_cod', 'COMUNICADO_ACADEMICO')->value('id') ?? '');
        $comboNoticia = (string) (DB::table('pub_plantillas_combo')->where('tipo_publicacion_cod', 'NOTICIA_EVENTO')->value('id') ?? '');

        if ($comboAviso !== '') {
            $pub1 = '01JPUB1N1C1ALAV1S0C0NV2027';
            $content1 = json_encode([
                'schema_version' => '1.1',
                'bloques' => [
                    [
                        'id' => 'b1',
                        'tipo' => 'PARRAFO',
                        'html' => '<p>El <strong>Instituto Tecnológico del Norte de Nayarit (ITNN)</strong> convoca a las instituciones de Educación Media Superior a participar en la edición oficial de la <strong>Olimpiada Regional del Conocimiento Reto Iguana</strong>.</p>',
                    ],
                    [
                        'id' => 'b2',
                        'tipo' => 'LISTA_VINETAS',
                        'items' => [
                            'Inscripción institucional de planteles y acreditación de coordinadores.',
                            'Evaluación por ejes STEM con exclusión automática por plantel de autoría.',
                            'Emisión de reconocimientos oficiales con validación QR en el Libro Maestro.',
                        ],
                    ],
                    [
                        'id' => 'b3',
                        'tipo' => 'RECUADRO_DESTACADO',
                        'variante' => 'INFO',
                        'titulo' => 'Acreditación Oficial',
                        'texto' => 'Todos los documentos y constancias emitidos cuentan con sello criptográfico y verificación pública institucional.',
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE);

            DB::select('CALL sp_pub_guardar_borrador(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $pub1,
                $codigoConv !== '' ? $codigoConv : null,
                'AVISO_CONVOCATORIA',
                $comboAviso,
                'TODOS_PUBLICO',
                1,
                0,
                'DIR_ITNN',
                'Convocatoria Abierta — Olimpiada del Conocimiento Reto Iguana ITNN',
                'Registro oficial para planteles de Educación Media Superior y estudiantes sustentantes',
                'Consulta las bases oficiales, ejes de conocimiento participantes y calendario de etapas clasificatorias.',
                $content1,
                $actorCurp,
                null,
                '01JAUD1N1C1ALAV1S0C0NV0001',
            ]);

            DB::select('CALL sp_aprobar_y_publicar_comunicado(?, ?, ?, ?)', [
                $pub1,
                $actorCurp,
                1,
                '01JAUD1N1C1ALAV1S0APR00002',
            ]);
        }

        if ($comboAcad !== '') {
            $pub2 = '01JPUB1N1C1ALACADFASES2027';
            $content2 = json_encode([
                'schema_version' => '1.1',
                'bloques' => [
                    [
                        'id' => 'b1',
                        'tipo' => 'PARRAFO',
                        'html' => '<p>La Subdirección Académica y el Comité de Ciencias Básicas informan que los exámenes por eje temático garantizan aislamiento estricto de reactivos por plantel y subsistema educativo.</p>',
                    ],
                    [
                        'id' => 'b2',
                        'tipo' => 'RECUADRO_DESTACADO',
                        'variante' => 'AVISO',
                        'titulo' => 'Orientación Vocacional Integral',
                        'texto' => 'Recuerda completar tu exploración vocacional y Misión Instinto para obtener tu diagnóstico integral de fortalezas STEM.',
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE);

            DB::select('CALL sp_pub_guardar_borrador(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $pub2,
                $codigoConv !== '' ? $codigoConv : null,
                'COMUNICADO_ACADEMICO',
                $comboAcad,
                'TODOS_PUBLICO',
                1,
                0,
                'SUB_ACAD',
                'Lineamientos Académicos de Evaluación por Ejes STEM y Diagnóstico Vocacional',
                'Indicaciones oficiales para sustentantes, asesores y directores de plantel',
                'Información clave sobre ventanas de aplicación, integridad académica y acompañamiento vocacional.',
                $content2,
                $actorCurp,
                null,
                '01JAUD1N1C1ALACADCREA00003',
            ]);

            DB::select('CALL sp_aprobar_y_publicar_comunicado(?, ?, ?, ?)', [
                $pub2,
                $actorCurp,
                1,
                '01JAUD1N1C1ALACADAPR000004',
            ]);
        }

        if ($comboNoticia !== '') {
            $pub3 = '01JPUB1N1C1ALB0RRAD0R2027X';
            $content3 = json_encode([
                'schema_version' => '1.1',
                'bloques' => [
                    [
                        'id' => 'b1',
                        'tipo' => 'PARRAFO',
                        'html' => '<p>Borrador preparado para revisión editorial sobre la ceremonia de entrega de reconocimientos y premiación estatal en el campus del ITNN.</p>',
                    ],
                ],
            ], JSON_UNESCAPED_UNICODE);

            DB::select('CALL sp_pub_guardar_borrador(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $pub3,
                $codigoConv !== '' ? $codigoConv : null,
                'NOTICIA_EVENTO',
                $comboNoticia,
                'SOLO_ALUMNOS',
                0,
                0,
                'DPTO_VINC',
                'Preparativos de Ceremonia de Reconocimientos y Encuentro STEM en el ITNN',
                'Borrador editorial listo para revisión y aprobación en el panel',
                'Avance informativo dirigido a estudiantes participantes sobre la jornada presencial en sede ITNN.',
                $content3,
                $actorCurp,
                null,
                '01JAUD1N1C1ALB0RRCREA00005',
            ]);
        }
    }

    private function invalidarCachesRbacYCatalogos(): void
    {
        try {
            $cache = app(CacheInstitucionalService::class);
            $cache->invalidarNamespace(CacheInstitucionalService::NS_RBAC);
            $cache->invalidarNamespace(CacheInstitucionalService::NS_CATALOGOS);
        } catch (\Throwable) {
        }
    }
};
