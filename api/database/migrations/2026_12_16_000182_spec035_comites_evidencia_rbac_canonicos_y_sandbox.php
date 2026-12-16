<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =====================================================================
        // 1. COMITÉS DE EVALUACIÓN POR CONVOCATORIA Y EJE TEMÁTICO
        // =====================================================================
        if (Schema::hasTable('det_convocatoria_comite')) {
            if (! Schema::hasColumn('det_convocatoria_comite', 'codigo_eje')) {
                DB::unprepared(<<<'SQL'
                    ALTER TABLE det_convocatoria_comite
                        ADD COLUMN codigo_eje VARCHAR(20) NULL COMMENT 'NULL = Comité General; MAT/FIS/QUI/BIO/ADM = Comité de Eje' AFTER cve_cargo_comite,
                        ADD COLUMN clave_plantel_origen VARCHAR(20) NULL COMMENT 'Plantel de adscripción para regla de exclusión' AFTER departamento_adscripcion,
                        ADD INDEX idx_det_comite_eje (cve_convocatoria, codigo_eje, es_activo),
                        ADD CONSTRAINT fk_det_comite_eje FOREIGN KEY (codigo_eje) REFERENCES cat_ejes_conocimiento (codigo_eje) ON UPDATE CASCADE ON DELETE SET NULL,
                        ADD CONSTRAINT fk_det_comite_plantel_origen FOREIGN KEY (clave_plantel_origen) REFERENCES planteles_medio_superior (clave_plantel) ON UPDATE CASCADE ON DELETE SET NULL
                SQL);
            }
        }

        // Cargos atómicos de Comité de Eje
        if (Schema::hasTable('cat_cargos_comite')) {
            $cargosNuevos = [
                ['PRES-EJE', 'Presidente de Comité de Eje', 'EVALUADOR', 1, 2, 1],
                ['VOC-EJE',  'Vocal Académico de Eje',      'EVALUADOR', 1, 5, 1],
            ];
            foreach ($cargosNuevos as [$cve, $nom, $tipo, $const, $ord, $act]) {
                DB::table('cat_cargos_comite')->updateOrInsert(
                    ['cve_cargo_comite' => $cve],
                    [
                        'nombre_cargo'           => $nom,
                        'cve_tipo_comite'        => $tipo,
                        'aparece_en_constancias' => $const,
                        'orden_jerarquico'       => $ord,
                        'es_activo'              => $act,
                    ]
                );
            }
        }

        // Vista enriquecida de Comités de Evaluación
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_convocatoria_comite_detalle AS
            SELECT
                dcc.cve_convocatoria,
                c.nombre AS nombre_convocatoria,
                c.es_sandbox,
                dcc.curp,
                CONCAT_WS(' ', dcc.grado_academico, p.nombre, p.primer_apellido, p.segundo_apellido) AS integrante_nombre_completo,
                p.correo_electronico,
                p.telefono AS telefono_contacto,
                ca.codigo_rol AS codigo_rol_usuario,
                dcc.cve_cargo_comite,
                cc.nombre_cargo,
                cc.cve_tipo_comite AS tipo_comite,
                tc.nombre_tipo AS nombre_tipo_comite,
                cc.aparece_en_constancias,
                dcc.codigo_eje,
                COALESCE(eje.nombre, 'Comité General Institucional') AS nombre_eje,
                dcc.grado_academico,
                dcc.departamento_adscripcion,
                dcc.clave_plantel_origen,
                COALESCE(pl.nombre, 'Instituto Tecnológico del Norte de Nayarit') AS nombre_plantel_origen,
                dcc.orden_firma,
                dcc.es_activo
            FROM det_convocatoria_comite dcc
            JOIN convocatorias c ON c.codigo_convocatoria = dcc.cve_convocatoria
            JOIN personas p ON dcc.curp = p.curp
            JOIN cat_cargos_comite cc ON dcc.cve_cargo_comite = cc.cve_cargo_comite
            LEFT JOIN cat_tipos_comite tc ON cc.cve_tipo_comite = tc.cve_tipo_comite
            LEFT JOIN cat_ejes_conocimiento eje ON eje.codigo_eje = dcc.codigo_eje
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = dcc.clave_plantel_origen
            LEFT JOIN cuentas_acceso ca ON ca.curp = dcc.curp
        SQL);

        // SP con soporte de eje y sincronización automática de usuario_ejes
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_integrante_comite_eje');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_registrar_integrante_comite_eje(
                IN p_cve_convocatoria VARCHAR(20),
                IN p_curp CHAR(18),
                IN p_cve_cargo_comite VARCHAR(25),
                IN p_codigo_eje VARCHAR(20),
                IN p_grado_academico VARCHAR(25),
                IN p_departamento_adscripcion VARCHAR(120),
                IN p_orden_firma SMALLINT,
                IN p_es_activo TINYINT(1)
            )
            BEGIN
                DECLARE v_plantel_origen VARCHAR(20) DEFAULT NULL;
                DECLARE v_eje VARCHAR(20) DEFAULT NULL;

                SET v_eje = NULLIF(TRIM(COALESCE(p_codigo_eje, '')), '');

                SELECT clave_plantel INTO v_plantel_origen
                FROM usuario_planteles
                WHERE curp = p_curp AND activo = 1
                ORDER BY es_principal DESC, fecha_asignacion DESC
                LIMIT 1;

                INSERT INTO det_convocatoria_comite (
                    cve_convocatoria,
                    curp,
                    cve_cargo_comite,
                    codigo_eje,
                    grado_academico,
                    departamento_adscripcion,
                    clave_plantel_origen,
                    orden_firma,
                    es_activo,
                    created_at,
                    updated_at
                ) VALUES (
                    p_cve_convocatoria,
                    p_curp,
                    p_cve_cargo_comite,
                    v_eje,
                    COALESCE(NULLIF(TRIM(p_grado_academico), ''), 'M.C.'),
                    COALESCE(NULLIF(TRIM(p_departamento_adscripcion), ''), 'Depto. de Ciencias Básicas'),
                    v_plantel_origen,
                    COALESCE(p_orden_firma, 1),
                    COALESCE(p_es_activo, 1),
                    NOW(),
                    NOW()
                ) ON DUPLICATE KEY UPDATE
                    codigo_eje = VALUES(codigo_eje),
                    grado_academico = VALUES(grado_academico),
                    departamento_adscripcion = VALUES(departamento_adscripcion),
                    clave_plantel_origen = COALESCE(VALUES(clave_plantel_origen), clave_plantel_origen),
                    orden_firma = VALUES(orden_firma),
                    es_activo = VALUES(es_activo),
                    updated_at = NOW();

                -- Sincronizar autorización ABAC de eje si se asigna a un eje activo
                IF v_eje IS NOT NULL AND COALESCE(p_es_activo, 1) = 1 THEN
                    INSERT INTO usuario_ejes (curp, codigo_eje, activo, fecha_asignacion)
                    VALUES (p_curp, v_eje, 1, NOW())
                    ON DUPLICATE KEY UPDATE activo = 1;
                END IF;

                SELECT p_cve_convocatoria AS cve_convocatoria, p_curp AS curp, p_cve_cargo_comite AS cve_cargo_comite, v_eje AS codigo_eje, 'REGISTRADO' AS estatus;
            END
        SQL);

        // Sembrar conformación institucional base del Comité de Evaluación para CONV2027
        if (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->exists()) {
            $miembrosBase = [
                ['DITN010101HNNDIR01', 'PRES-COMITE', null,  'M.C.', 'Dirección General ITNN',            1],
                ['SUBA010101HNNSUB01', 'COORD-GRAL',  null,  'M.I.', 'Subdirección Académica ITNN',       2],
                ['ITNN000101HNNECB11', 'COORD-CB',    'MAT', 'Dr.',  'Comité de Ciencias Básicas ITNN',   3],
                ['ACAD010101HNNACD01', 'SEC-TEC',     null,  'M.C.', 'Depto. de Desarrollo Académico',    4],
            ];
            foreach ($miembrosBase as [$curpM, $cargoM, $ejeM, $gradoM, $deptoM, $ordM]) {
                if (DB::table('personas')->where('curp', $curpM)->exists()) {
                    DB::select('CALL sp_registrar_integrante_comite_eje(?, ?, ?, ?, ?, ?, ?, ?)', [
                        'CONV2027', $curpM, $cargoM, $ejeM, $gradoM, $deptoM, $ordM, 1,
                    ]);
                }
            }
        }

        // =====================================================================
        // 2. EVIDENCIA SELECTIVA POR REACTIVO (SP UPSERT + VISTA CQRS)
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_evidencia_respuesta_hash');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_guardar_evidencia_respuesta_hash(
                IN p_folio_examen VARCHAR(32),
                IN p_clave_reactivo VARCHAR(25),
                IN p_ruta_evidencia VARCHAR(255),
                IN p_hash_sha256 CHAR(64)
            )
            BEGIN
                INSERT INTO respuestas_alumnos (
                    folio_examen,
                    clave_reactivo,
                    letra_opcion_seleccionada,
                    es_correcta,
                    tiempo_respuesta_segundos,
                    fecha_registro,
                    ruta_evidencia_imagen,
                    hash_sha256_evidencia
                ) VALUES (
                    p_folio_examen,
                    p_clave_reactivo,
                    NULL,
                    0,
                    0,
                    NOW(),
                    p_ruta_evidencia,
                    p_hash_sha256
                ) ON DUPLICATE KEY UPDATE
                    ruta_evidencia_imagen = VALUES(ruta_evidencia_imagen),
                    hash_sha256_evidencia = VALUES(hash_sha256_evidencia);
            END
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_examen_evidencias_alumno AS
            SELECT
                ra.folio_examen,
                ra.clave_reactivo,
                ra.letra_opcion_seleccionada,
                ra.ruta_evidencia_imagen,
                ra.hash_sha256_evidencia,
                ra.fecha_registro
            FROM respuestas_alumnos ra
        SQL);

        // =====================================================================
        // 3. RBAC POR PUESTO, MÓDULO COMITÉS Y PERFILES COMPLETOS CANÓNICOS ITNN
        // =====================================================================
        DB::table('cat_modulos')->updateOrInsert(
            ['codigo_modulo' => 'comites-evaluacion'],
            ['nombre' => 'Conformación de Comités de Evaluación', 'activo' => 1]
        );

        $permisosNuevos = [
            ['comites.view',   'Consultar comités de evaluación',   'comites', 'INSTITUTION', 'Visualización de la integración de comités y jurados por eje'],
            ['comites.manage', 'Conformar comités de evaluación',   'comites', 'INSTITUTION', 'Alta, asignación por eje y actualización de integrantes de comités evaluadores'],
        ];
        foreach ($permisosNuevos as [$cod, $nom, $mod, $amb, $desc]) {
            DB::table('cat_permisos')->updateOrInsert(
                ['codigo_permiso' => $cod],
                [
                    'nombre'        => $nom,
                    'modulo'        => $mod,
                    'codigo_ambito' => $amb,
                    'descripcion'   => $desc,
                    'activo'        => 1,
                ]
            );
        }

        // Matriz completa de permisos por puesto ITNN (respetando rbac.editar_mismo_nivel como opt-in en SUPER_ADMIN)
        $permisosPorRol = [
            'SUPER_ADMIN' => ['comites.view', 'comites.manage'],
            'ADM'         => ['comites.view', 'comites.manage'],
            'DIR_ITNN'    => ['comites.view', 'comites.manage', 'metricas.view', 'planteles.view', 'resultados.view', 'resultados.approve', 'dictamenes.approve', 'dictamenes.publish', 'egresados.view', 'orientador.view'],
            'SUB_ACAD'    => ['comites.view', 'comites.manage', 'reactivos.view', 'reactivos.review', 'reactivos.criticos', 'metricas.view', 'planteles.view', 'resultados.view', 'resultados.approve', 'egresados.view', 'orientador.view'],
            'COMITE_CB'   => ['comites.view', 'comites.manage', 'reactivos.view', 'reactivos.review', 'reactivos.criticos', 'evaluadores.view', 'evaluadores.validate', 'resultados.view', 'resultados.evaluate', 'dictamenes.approve', 'metricas.view'],
            'DOC_EVAL'    => ['comites.view'],
            'DPTO_ACAD'   => ['comites.view', 'reactivos.view', 'reactivos.review', 'reactivos.criticos', 'docentes.view', 'alumnos.view', 'resultados.view'],
            'DPTO_VINC'   => ['planteles.view', 'resultados.view', 'diplomas.issue', 'reconocimientos.ver'],
            'DPTO_PLAN'   => ['metricas.view', 'planteles.view', 'alumnos.view', 'alumnos.export', 'resultados.view', 'egresados.view'],
            'SUB_PLAN'    => ['metricas.view', 'planteles.view', 'alumnos.view', 'alumnos.export', 'resultados.view', 'egresados.view', 'orientador.view', 'reconocimientos.ver'],
            'SUB_ADM'     => ['metricas.view', 'planteles.view', 'alumnos.view', 'resultados.view', 'reconocimientos.ver'],
            'DPTO_PPP'    => ['metricas.view', 'planteles.view', 'alumnos.view', 'alumnos.export', 'resultados.view'],
            'DPTO_DEP'    => ['alumnos.view', 'docentes.view', 'metricas.view', 'resultados.view', 'orientador.view', 'iq_riasec.view', 'egresados.view'],
            'DPTO_ESC'    => ['alumnos.view', 'alumnos.export', 'planteles.view', 'resultados.view', 'egresados.view', 'reconocimientos.ver', 'diplomas.issue'],
            'DPTO_ING'    => ['alumnos.view', 'metricas.view', 'resultados.view', 'orientador.view', 'iq_riasec.view', 'reactivos.view', 'comites.view'],
            'DPTO_FIN'    => ['metricas.view', 'planteles.view', 'resultados.view'],
            'DPTO_RH'     => ['docentes.view', 'evaluadores.view', 'metricas.view'],
            'DPTO_MAT'    => ['planteles.view', 'metricas.view'],
        ];

        $permisosExistentes = array_flip(DB::table('cat_permisos')->pluck('codigo_permiso')->all());
        $rolesExistentes = array_flip(DB::table('cat_roles')->pluck('codigo_rol')->all());

        foreach ($permisosPorRol as $rol => $lista) {
            if (! isset($rolesExistentes[$rol])) {
                continue;
            }
            foreach ($lista as $perm) {
                if (! isset($permisosExistentes[$perm])) {
                    continue;
                }
                DB::table('rol_permisos')->updateOrInsert(
                    ['codigo_rol' => $rol, 'codigo_permiso' => $perm],
                    []
                );
            }
        }

        // Completar ficha personal y domicilio SEPOMEX (63600 / 01Y7C — Sede ITNN Ruiz, Nayarit) en TODAS las cuentas canónicas ITNN
        $canonicasItnn = [
            ['ITNN000101HNNSAD00', '3192330440', '1985-01-15', 'M'],
            ['ADMI010101HNNSXX01', '3192330441', '1986-03-20', 'M'],
            ['DITN010101HNNDIR01', '3192330442', '1978-06-10', 'M'],
            ['SUBA010101HNNSUB01', '3192330443', '1980-08-14', 'F'],
            ['ITNN000101HNNSAD04', '3192330444', '1981-04-22', 'F'],
            ['ITNN000101HNNSPL05', '3192330445', '1982-09-05', 'M'],
            ['ITNN000101HNNECB11', '3192330446', '1979-11-18', 'M'],
            ['VINC010101HNNVNC01', '3192330447', '1984-02-12', 'F'],
            ['ACAD010101HNNACD01', '3192330448', '1983-07-25', 'M'],
            ['PLAN010101HNNPLN01', '3192330449', '1984-05-30', 'M'],
            ['ITNN000101HNNDPP08', '3192330450', '1985-10-08', 'F'],
            ['ITNN000101HNNDEP09', '3192330451', '1983-12-03', 'F'],
            ['ITNN000101HNNDES10', '3192330452', '1986-01-27', 'F'],
            ['ITNN000101HNNDIN12', '3192330453', '1982-06-19', 'M'],
            ['ITNN000101HNNDRF13', '3192330454', '1984-08-11', 'F'],
            ['ITNN000101HNNDRH14', '3192330455', '1985-03-16', 'F'],
            ['ITNN000101HNNDRM15', '3192330456', '1981-11-29', 'M'],
        ];

        $asentamientoItnn = DB::table('vista_consulta_codigo_postal')->where('codigo_postal', '63600')->value('id_asentamiento') ?? '01Y7C';

        foreach ($canonicasItnn as [$curpC, $telC, $nacC, $genC]) {
            $persona = DB::table('personas')->where('curp', $curpC)->first();
            $cuenta = DB::table('cuentas_acceso')->where('curp', $curpC)->first();
            if (! $persona || ! $cuenta) {
                continue;
            }
            DB::table('personas')->where('curp', $curpC)->update([
                'correo_electronico' => ! empty($persona->correo_electronico) ? $persona->correo_electronico : $cuenta->correo_acceso,
                'telefono'           => ! empty($persona->telefono) ? $persona->telefono : $telC,
                'fecha_nacimiento'   => ! empty($persona->fecha_nacimiento) ? $persona->fecha_nacimiento : $nacC,
                'codigo_genero'      => ! empty($persona->codigo_genero) ? $persona->codigo_genero : $genC,
                'codigo_postal'      => ! empty($persona->codigo_postal) ? $persona->codigo_postal : '63600',
                'id_asentamiento'    => ! empty($persona->id_asentamiento) ? $persona->id_asentamiento : $asentamientoItnn,
                'calle'              => ! empty($persona->calle) ? $persona->calle : 'Carretera Internacional México 15 Km 74.5',
                'numero_exterior'    => ! empty($persona->numero_exterior) ? $persona->numero_exterior : 'S/N',
            ]);
        }

        // Vista consolidada de perfil + puesto + adscripción para Mi Perfil (SPEC-035)
        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_perfil_puesto_institucional AS
            SELECT
                ca.curp,
                ca.correo_acceso,
                ca.codigo_rol,
                r.nombre AS nombre_rol,
                ca.activo,
                ca.es_sandbox,
                p.nombre,
                p.primer_apellido,
                p.segundo_apellido,
                CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido) AS nombre_completo,
                p.correo_electronico,
                p.telefono,
                p.fecha_nacimiento,
                p.codigo_genero,
                p.codigo_postal,
                p.id_asentamiento,
                p.calle,
                p.numero_exterior,
                p.numero_interior,
                up.clave_plantel,
                COALESCE(pl.nombre, 'Instituto Tecnológico del Norte de Nayarit') AS nombre_plantel,
                (SELECT COUNT(*) FROM usuario_ejes ue WHERE ue.curp = ca.curp AND ue.activo = 1) AS total_ejes_asignados,
                (SELECT COUNT(*) FROM det_convocatoria_comite dcc WHERE dcc.curp = ca.curp AND dcc.es_activo = 1) AS total_cargos_comite,
                CASE
                    WHEN COALESCE(p.nombre, '') <> ''
                     AND COALESCE(p.primer_apellido, '') <> ''
                     AND COALESCE(p.correo_electronico, '') <> ''
                     AND COALESCE(p.telefono, '') <> ''
                     AND p.fecha_nacimiento IS NOT NULL
                     AND COALESCE(p.codigo_genero, '') <> ''
                     AND COALESCE(p.codigo_postal, '') <> ''
                     AND COALESCE(p.id_asentamiento, '') <> ''
                     AND COALESCE(p.calle, '') <> ''
                     AND up.clave_plantel IS NOT NULL
                    THEN 100
                    ELSE 70
                END AS porcentaje_completitud_perfil
            FROM cuentas_acceso ca
            JOIN personas p ON p.curp = ca.curp
            LEFT JOIN cat_roles r ON r.codigo_rol = ca.codigo_rol
            LEFT JOIN usuario_planteles up ON up.curp = ca.curp AND up.activo = 1 AND up.es_principal = 1
            LEFT JOIN planteles_medio_superior pl ON pl.clave_plantel = up.clave_plantel
        SQL);

        // =====================================================================
        // 4. POBLADO INTEGRAL DEL SANDBOX EMS (CONV-SANDBOX-2027, es_sandbox=1)
        // =====================================================================
        if (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->exists()) {
            DB::table('convocatorias')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->update([
                'lema'                   => 'Entrenamiento Integral EMS · Reto Iguana 2027 (Sandbox Aislado)',
                'institucion_convocante' => 'Instituto Tecnológico del Norte de Nayarit (ITNN — Modo Sandbox)',
                'objetivo_general'       => 'Simulación realista y aislada para capacitar directores, coordinadores, evaluadores, orientadores y estudiantes de los 7 subsistemas EMS.',
                'sitio_web'              => 'https://nortenayarit.tecnm.mx',
                'correo_contacto'        => 'sandbox.retoiguana@nortenayarit.tecnm.mx',
                'sede_campus'            => 'ITNN Campus Ruiz (Entorno Simulador)',
                'activo'                 => 0,
                'es_sandbox'             => 1,
                'permite_registro'       => 1,
            ]);

            // Ejes y fases completos para CONV-SANDBOX-2027
            foreach (['MAT', 'FIS', 'QUI', 'BIO', 'ADM'] as $eje) {
                DB::table('convocatoria_ejes')->updateOrInsert(
                    ['codigo_convocatoria' => 'CONV-SANDBOX-2027', 'codigo_eje' => $eje],
                    ['ponderacion' => 20, 'minimo_reactivos' => 5, 'activo' => 1]
                );
            }

            $fasesSbx = [
                ['FASE0VAL', 0, 'Fase 0 Sandbox: Elaboración y Validación de Reactivos', 'En línea', 'Planteles EMS Demo', 0, 0],
                ['FASE1LOC', 1, 'Fase 1 Sandbox: Eliminatoria Local por Subsistema',     'En línea', 'Laboratorios EMS Demo', 1, 1],
                ['FASEINT',  2, 'Fase Intermedia Sandbox: Reactivos Críticos',           'En línea', 'Comité Evaluador Demo', 0, 1],
                ['FASE2FIN', 3, 'Fase 2 Sandbox: Gran Final Presencial STEM',            'Presencial', 'ITNN Campus Ruiz Demo', 0, 1],
            ];
            foreach ($fasesSbx as [$cf, $nf, $nomf, $modf, $sedef, $actf, $exf]) {
                DB::table('fases_convocatoria')->updateOrInsert(
                    ['codigo_convocatoria' => 'CONV-SANDBOX-2027', 'codigo_fase' => $cf],
                    [
                        'numero_fase'     => $nf,
                        'nombre'          => $nomf,
                        'modalidad'       => $modf,
                        'sede'            => $sedef,
                        'descripcion'     => $nomf . ' — entrenamiento realista con datos ficticios aislados.',
                        'regla_clave'     => 'Entorno Sandbox aislado con exclusión de plantel y evidencia selectiva por reactivo.',
                        'fecha_inicio'    => '2026-01-01 08:00:00',
                        'fecha_fin'       => '2027-12-31 23:59:59',
                        'activa'          => $actf,
                        'es_fase_examen'  => $exf,
                    ]
                );
            }

            // Planteles Demo de los 7 subsistemas EMS confirmados en CONV-SANDBOX-2027
            $plantelesDemo = [
                ['18DEMO0001D', 'UEMSTIS',          'CBTis',    'MAT', 'FIS'],
                ['18DEMO0002A', 'UEMSTAYCM',        'CBTA',     'FIS', 'QUI'],
                ['18DEMO0003C', 'CECYTEN',          'CECyTEN',  'QUI', 'BIO'],
                ['18DEMO0004B', 'COBAEN',           'COBAEN',   'BIO', 'ADM'],
                ['18DEMO0005N', 'CONALEP',          'CONALEP',  'ADM', 'MAT'],
                ['18DEMO0006T', 'TELEBACHILLERATO', 'TBC',      'MAT', 'BIO'],
                ['18DEMO0007U', 'UAC',              'PrepaUAN', 'FIS', 'ADM'],
            ];

            $passwordSbx = Hash::make('RetoIguana2027*');
            $idxSub = 0;

            foreach ($plantelesDemo as [$cct, $sub, $alias, $eje1, $eje2]) {
                $idxSub++;
                if (! DB::table('planteles_medio_superior')->where('clave_plantel', $cct)->exists()) {
                    continue;
                }

                // A partir del plantel 2..7 sembrar Director, Coordinador, Docente Evaluador, Orientador y 2 Alumnos ficticios
                $dirCurp = sprintf('DEMOD%02d0101HNND01', $idxSub);
                $crdCurp = sprintf('DEMOC%02d0202MNNC01', $idxSub);
                $evlCurp = sprintf('DEMOE%02d0303HNNE01', $idxSub);
                $oriCurp = sprintf('DEMOO%02d0404MNNO01', $idxSub);
                $al1Curp = sprintf('DEMOA%02d0505HNNA01', $idxSub);
                $al2Curp = sprintf('DEMOB%02d0606MNNA02', $idxSub);

                $cuentasPlantel = [
                    [$dirCurp, "Director {$alias}",    'Mendoza',  'Sandbox', 'M', '1976-04-10', "director.{$idxSub}.sandbox@demo.retoiguana.edu.mx",    'DIR_EMS'],
                    [$crdCurp, "Coordinadora {$alias}",'Vázquez',  'Sandbox', 'F', '1984-07-15', "coordinador.{$idxSub}.sandbox@demo.retoiguana.edu.mx", 'COORD_EMS'],
                    [$evlCurp, "Evaluador {$alias}",   'Castillo', 'Sandbox', 'M', '1982-09-20', "evaluador.{$idxSub}.sandbox@demo.retoiguana.edu.mx",   'DOC_EVAL'],
                    [$oriCurp, "Orientadora {$alias}", 'Herrera',  'Sandbox', 'F', '1987-11-12', "orientador.{$idxSub}.sandbox@demo.retoiguana.edu.mx",  'DOC_ORIENT'],
                    [$al1Curp, "Mateo {$alias}",       'Ríos',     'Sandbox', 'M', '2009-03-14', "alumno1.{$idxSub}.sandbox@demo.retoiguana.edu.mx",     'ALUM'],
                    [$al2Curp, "Camila {$alias}",      'Navarro',  'Sandbox', 'F', '2009-08-22', "alumno2.{$idxSub}.sandbox@demo.retoiguana.edu.mx",     'ALUM'],
                ];

                foreach ($cuentasPlantel as $pos => [$curpP, $nomP, $ap1, $ap2, $genP, $nacP, $mailP, $rolP]) {
                    DB::table('personas')->updateOrInsert(
                        ['curp' => $curpP],
                        [
                            'nombre'             => $nomP,
                            'primer_apellido'    => $ap1,
                            'segundo_apellido'   => $ap2,
                            'correo_electronico' => $mailP,
                            'telefono'           => '319100' . sprintf('%02d%02d', $idxSub, $pos + 1),
                            'fecha_nacimiento'   => $nacP,
                            'codigo_genero'      => $genP,
                            'codigo_postal'      => '63600',
                            'id_asentamiento'    => $asentamientoItnn,
                            'calle'              => "Av. Simulador {$alias} No. {$idxSub}0",
                            'numero_exterior'    => (string) ($pos + 10),
                            'es_sandbox'         => 1,
                        ]
                    );

                    DB::table('cuentas_acceso')->updateOrInsert(
                        ['curp' => $curpP],
                        [
                            'correo_acceso'  => $mailP,
                            'contrasena_hash'=> $passwordSbx,
                            'codigo_rol'     => $rolP,
                            'rol_activo'     => $rolP,
                            'activo'         => 1,
                            'es_sandbox'     => 1,
                        ]
                    );

                    DB::table('usuario_roles')->updateOrInsert(
                        ['curp' => $curpP, 'codigo_rol' => $rolP],
                        ['activo' => 1]
                    );

                    DB::table('usuario_planteles')->updateOrInsert(
                        ['curp' => $curpP, 'clave_plantel' => $cct],
                        ['es_principal' => 1, 'activo' => 1]
                    );

                    if ($rolP === 'DIR_EMS') {
                        DB::table('directores')->updateOrInsert(
                            ['curp' => $curpP],
                            ['telefono_oficina' => '31920000' . sprintf('%02d', $idxSub), 'correo_institucional' => $mailP]
                        );
                    } elseif (in_array($rolP, ['DOC_EVAL', 'DOC_ORIENT', 'COORD_EMS'], true)) {
                        DB::table('docentes')->updateOrInsert(
                            ['curp' => $curpP],
                            [
                                'clave_plantel_adscripcion' => $cct,
                                'cedula_profesional'        => 'SBX-CED-' . sprintf('%02d%02d', $idxSub, $pos),
                                'especialidad'              => $rolP === 'DOC_EVAL' ? "Docencia STEM {$eje1}" : 'Orientación y Coordinación EMS',
                            ]
                        );
                        if ($rolP === 'DOC_EVAL') {
                            DB::table('usuario_ejes')->updateOrInsert(
                                ['curp' => $curpP, 'codigo_eje' => $eje1],
                                ['activo' => 1]
                            );
                        }
                    } elseif ($rolP === 'ALUM') {
                        DB::table('alumnos')->updateOrInsert(
                            ['curp' => $curpP],
                            [
                                'numero_control_ems' => "SBX{$idxSub}" . sprintf('%04d', $pos + 1),
                                'semestre'           => 6,
                                'promedio_general'   => $pos === 4 ? 9.4 : 9.1,
                            ]
                        );
                    }
                }

                // Confirmar participación del plantel Demo en CONV-SANDBOX-2027
                DB::table('convocatoria_planteles_participantes')->updateOrInsert(
                    ['codigo_convocatoria' => 'CONV-SANDBOX-2027', 'clave_plantel' => $cct],
                    [
                        'codigo_estado'             => 'CONF',
                        'curp_director_responsable' => $dirCurp,
                        'fecha_registro'            => now(),
                        'fecha_validacion'          => now(),
                        'observaciones'             => "Plantel {$alias} confirmado para entrenamiento Sandbox EMS.",
                    ]
                );

                // Oferta de los 5 ejes en CONV-SANDBOX-2027 (FK fk_eh_oferta)
                foreach (['MAT', 'FIS', 'QUI', 'BIO', 'ADM'] as $ejeOf) {
                    DB::table('plantel_oferta_ejes')->updateOrInsert(
                        [
                            'clave_plantel'       => $cct,
                            'codigo_eje'          => $ejeOf,
                            'codigo_convocatoria' => 'CONV-SANDBOX-2027',
                        ],
                        []
                    );
                }

                // Comité de Evaluación Sandbox por Eje
                DB::select('CALL sp_registrar_integrante_comite_eje(?, ?, ?, ?, ?, ?, ?, ?)', [
                    'CONV-SANDBOX-2027', $evlCurp, 'EVAL-CB', $eje1, 'M.C.', "Comité Evaluador Sandbox {$alias}", $idxSub, 1,
                ]);

                // Inscripciones y exámenes Sandbox (1 en PROG + 1 en EVAL por plantel)
                foreach ([[$al1Curp, $eje1, 'PROG', 0, null], [$al2Curp, $eje2, 'EVAL', 1, 88.5]] as $k => [$alCurp, $ejeAl, $estEx, $pubEx, $calEx]) {
                    $folioIns = sprintf('INS-SBX-%02d-%d', $idxSub, $k + 1);
                    $folioPart = sprintf('RI-SBX27-%02d%d', $idxSub, $k + 1);
                    DB::table('inscripciones')->updateOrInsert(
                        ['folio_inscripcion' => $folioIns],
                        [
                            'folio_participante_evento' => $folioPart,
                            'curp_alumno'               => $alCurp,
                            'clave_plantel'             => $cct,
                            'codigo_convocatoria'       => 'CONV-SANDBOX-2027',
                            'fecha_inscripcion'         => now(),
                            'codigo_estado'             => 'CONF',
                            'es_sandbox'                => 1,
                        ]
                    );

                    DB::table('inscripciones_ejes')->updateOrInsert(
                        ['folio_inscripcion' => $folioIns, 'codigo_eje' => $ejeAl],
                        ['curp_docente_asesor' => $evlCurp]
                    );

                    DB::table('alumno_sede_registro')->updateOrInsert(
                        ['curp' => $alCurp, 'clave_plantel' => $cct, 'codigo_convocatoria' => 'CONV-SANDBOX-2027'],
                        ['fecha_registro' => now()]
                    );

                    DB::table('alumno_elegibilidad_eje')->updateOrInsert(
                        ['curp' => $alCurp, 'codigo_eje' => $ejeAl, 'codigo_convocatoria' => 'CONV-SANDBOX-2027'],
                        []
                    );

                    $folioEx = sprintf('EX-SBX-%02d-%s-%d', $idxSub, $ejeAl, $k + 1);
                    DB::table('examenes_hechos')->updateOrInsert(
                        ['folio_examen' => $folioEx],
                        [
                            'folio_inscripcion'     => $folioIns,
                            'curp'                  => $alCurp,
                            'clave_plantel'         => $cct,
                            'codigo_eje'            => $ejeAl,
                            'codigo_convocatoria'   => 'CONV-SANDBOX-2027',
                            'fecha_programada'      => now()->subHour(),
                            'fecha_inicio'          => $estEx === 'EVAL' ? now()->subHours(2) : null,
                            'fecha_finalizacion'    => $estEx === 'EVAL' ? now()->subHour() : null,
                            'duracion_minutos'      => 60,
                            'total_reactivos'       => 6,
                            'calificacion_obtenida' => $calEx,
                            'verificado_comite'     => $pubEx,
                            'resultados_publicados' => $pubEx,
                            'codigo_estado'         => $estEx,
                            'es_sandbox'            => 1,
                        ]
                    );

                    // Sesiones Misión Instinto L1 y L2 en Sandbox (es_sandbox = 1)
                    DB::table('mi_l1_sesiones_vocacionales')->updateOrInsert(
                        ['folio_sesion_l1' => sprintf('MIL1-SBX-%02d-%d', $idxSub, $k + 1)],
                        [
                            'curp_estudiante'              => $alCurp,
                            'codigo_estado_sesion'         => $k === 1 ? 'FINALIZADA' : 'ACTIVA',
                            'clave_plantel_historico'      => $cct,
                            'codigo_subsistema_historico'  => $sub,
                            'clave_generacion_escolar'     => '2024-2027',
                            'modo_dislexia_activo'         => 0,
                            'audio_tts_activo'             => 0,
                            'codigo_dimension_dominante'   => $k === 1 ? 'I' : null,
                            'fecha_inicio'                 => now()->subDay(),
                            'fecha_actualizacion'          => now(),
                            'fecha_cierre'                 => $k === 1 ? now()->subHours(2) : null,
                            'es_sandbox'                   => 1,
                        ]
                    );

                    DB::table('mi_l2_sesiones_cognitivas')->updateOrInsert(
                        ['folio_sesion_l2' => sprintf('MIL2-SBX-%02d-%d', $idxSub, $k + 1)],
                        [
                            'curp_estudiante'              => $alCurp,
                            'codigo_estado_sesion'         => $k === 1 ? 'FINALIZADA' : 'ACTIVA',
                            'clave_plantel_historico'      => $cct,
                            'codigo_subsistema_historico'  => $sub,
                            'clave_generacion_escolar'     => '2024-2027',
                            'modo_dislexia_activo'         => 0,
                            'audio_tts_activo'             => 0,
                            'fecha_inicio'                 => now()->subDay(),
                            'fecha_actualizacion'          => now(),
                            'fecha_cierre'                 => $k === 1 ? now()->subHours(1) : null,
                            'es_sandbox'                   => 1,
                        ]
                    );
                }
            }
        }

        // =====================================================================
        // 5. EXIGENCIA SELECTIVA DE EVIDENCIA EN REACTIVOS DEMO/SANDBOX
        //    (Alrededor de 1 de cada 3 reactivos exige evidencia; el resto NO)
        // =====================================================================
        $reactivosConEvidencia = [
            'READEM03', 'READEM06', 'READEM09', 'READEM12', 'READEM15',
            'READEM18', 'READEM21', 'READEM24', 'READEM27', 'READEM30',
        ];
        DB::table('reactivos')
            ->whereIn('clave_reactivo', $reactivosConEvidencia)
            ->update(['requiere_evidencia' => 1]);

        // Asignar mezcla real de 6 reactivos (2 con evidencia = 1 y 4 sin evidencia = 0) a los exámenes EX-SBX-*
        $examenesSbx = DB::table('examenes_hechos')->where('folio_examen', 'like', 'EX-SBX-%')->get(['folio_examen', 'codigo_eje', 'codigo_estado']);
        $mapaAsigPorEje = [
            'MAT' => ['MATEMATICAS', 'MAT_ALG', 'MAT_CAL', 'CALCULO_DIF'],
            'FIS' => ['FISICA', 'FIS_MEC', 'FIS_ELE'],
            'QUI' => ['QUIMICA', 'QUI_GEN', 'QUI_ORG'],
            'BIO' => ['BIOLOGIA', 'BIO_CEL', 'BIO_ECO'],
            'ADM' => ['ADMINISTRACION', 'ADM_GES', 'ADM_FIN'],
        ];

        foreach ($examenesSbx as $ex) {
            $yaTiene = DB::table('examenes_reactivos')->where('folio_examen', $ex->folio_examen)->count();
            if ($yaTiene > 0) {
                continue;
            }
            $asigs = $mapaAsigPorEje[$ex->codigo_eje] ?? [];
            $conEv = DB::table('reactivos')
                ->where('codigo_estado', 'APRO')
                ->where('requiere_evidencia', 1)
                ->when($asigs !== [], fn ($q) => $q->whereIn('codigo_asignatura', $asigs))
                ->limit(2)
                ->pluck('clave_reactivo')
                ->all();
            if (count($conEv) < 2) {
                $extraEv = DB::table('reactivos')
                    ->where('codigo_estado', 'APRO')
                    ->where('requiere_evidencia', 1)
                    ->whereNotIn('clave_reactivo', $conEv)
                    ->limit(2 - count($conEv))
                    ->pluck('clave_reactivo')
                    ->all();
                $conEv = array_merge($conEv, $extraEv);
            }

            $sinEv = DB::table('reactivos')
                ->where('codigo_estado', 'APRO')
                ->where('requiere_evidencia', 0)
                ->when($asigs !== [], fn ($q) => $q->whereIn('codigo_asignatura', $asigs))
                ->limit(4)
                ->pluck('clave_reactivo')
                ->all();
            if (count($sinEv) < 4) {
                $extraSin = DB::table('reactivos')
                    ->where('codigo_estado', 'APRO')
                    ->where('requiere_evidencia', 0)
                    ->whereNotIn('clave_reactivo', $sinEv)
                    ->limit(4 - count($sinEv))
                    ->pluck('clave_reactivo')
                    ->all();
                $sinEv = array_merge($sinEv, $extraSin);
            }

            $mezcla = array_values(array_unique(array_merge($sinEv, $conEv)));
            foreach ($mezcla as $ord => $claveR) {
                DB::table('examenes_reactivos')->updateOrInsert(
                    ['folio_examen' => $ex->folio_examen, 'clave_reactivo' => $claveR],
                    ['orden_presentacion' => $ord + 1, 'ponderacion' => 1.00]
                );
            }
        }
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_perfil_puesto_institucional');
        DB::unprepared('DROP VIEW IF EXISTS vw_examen_evidencias_alumno');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_integrante_comite_eje');
    }
};
