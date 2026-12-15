<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-013 — Aislamiento Total Sandbox vs. Operación Real (`es_sandbox` + Cuarentena + Requisitado + Vistas CQRS).
 *
 * - Agrega columna `es_sandbox TINYINT(1) NOT NULL DEFAULT 0` + índices en 11 tablas nucleares/transaccionales.
 * - Crea la convocatoria Sandbox dedicada `CONV-SANDBOX-2027` (`es_sandbox = 1`).
 * - Libera el plantel oficial `18DCT0100F` y requisita los 7 planteles `18DEMO0001D`..`18DEMO0007U` y las cuentas `DEMO*`.
 * - Aísla las vistas productivas (`vw_planteles_activos`, `vw_inscripciones_aspirantes`, `vw_ranking_snapshot_detalle`,
 *   `vw_mi_l1_sesiones_resumen`, `vw_mi_l2_sesiones_resumen`) con `es_sandbox = 0` y crea `vw_planteles_sandbox`.
 */
return new class extends Migration
{
    /** @var array<string, array{index: string, cols: string}> */
    private const TABLAS_SANDBOX = [
        'planteles_medio_superior' => ['index' => 'idx_pms_sandbox_activo', 'cols' => '(es_sandbox, activo, deleted_at)'],
        'cat_subsistemas' => ['index' => 'idx_sub_sandbox', 'cols' => '(es_sandbox)'],
        'personas' => ['index' => 'idx_per_sandbox', 'cols' => '(es_sandbox)'],
        'cuentas_acceso' => ['index' => 'idx_ca_sandbox_rol', 'cols' => '(es_sandbox, codigo_rol)'],
        'inscripciones' => ['index' => 'idx_ins_sandbox_conv', 'cols' => '(es_sandbox, codigo_convocatoria)'],
        'examenes_hechos' => ['index' => 'idx_exh_sandbox_conv', 'cols' => '(es_sandbox, codigo_convocatoria)'],
        'reactivos' => ['index' => 'idx_rea_sandbox', 'cols' => '(es_sandbox)'],
        'documentos_expedidos' => ['index' => 'idx_docexp_sandbox', 'cols' => '(es_sandbox)'],
        'ranking_snapshots' => ['index' => 'idx_rks_sandbox_conv', 'cols' => '(es_sandbox, codigo_convocatoria, es_vigente)'],
        'mi_l1_sesiones_vocacionales' => ['index' => 'idx_mil1_sandbox', 'cols' => '(es_sandbox, curp_estudiante)'],
        'mi_l2_sesiones_cognitivas' => ['index' => 'idx_mil2_sandbox', 'cols' => '(es_sandbox, curp_estudiante)'],
    ];

    public function up(): void
    {
        // 1. Agregar columna `es_sandbox` e índices de forma idempotente
        foreach (self::TABLAS_SANDBOX as $tabla => $cfg) {
            if (! $this->columnaExiste($tabla, 'es_sandbox')) {
                DB::statement("ALTER TABLE {$tabla} ADD COLUMN es_sandbox TINYINT(1) NOT NULL DEFAULT 0");
            }
            if (! $this->indiceExiste($tabla, $cfg['index'])) {
                DB::statement("ALTER TABLE {$tabla} ADD INDEX {$cfg['index']} {$cfg['cols']}");
            }
        }

        // 2. Crear Convocatoria Sandbox dedicada (`CONV-SANDBOX-2027`)
        DB::unprepared(<<<'SQL'
INSERT INTO convocatorias (
    codigo_convocatoria, nombre, anio, periodo, es_gratuita,
    fecha_inicio_inscripcion, fecha_cierre_inscripcion, fecha_evento,
    activo, es_sandbox
)
VALUES (
    'CONV-SANDBOX-2027',
    'Entorno Sandbox de Pruebas Aisladas — Reto Iguana 2027',
    2027,
    'SANDBOX-2027',
    1,
    '2026-01-01',
    '2027-12-31',
    '2027-12-31',
    1,
    1
)
ON DUPLICATE KEY UPDATE
    es_sandbox = 1,
    activo = 1;
SQL);

        // 3. Marcar `es_sandbox = 1` en planteles, personas, cuentas y registros transaccionales de prueba/demo
        DB::statement("
            UPDATE planteles_medio_superior
            SET es_sandbox = 1
            WHERE clave_plantel LIKE '18DEMO%'
               OR clave_plantel LIKE 'TEST_%'
               OR clave_plantel LIKE '18TST%'
               OR clave_plantel IN ('18DIT0001A', '18DIT0099Z')
        ");

        // Asegurar que el plantel oficial 18DCT0100F (CETIS #100) sea REAL (es_sandbox = 0)
        DB::statement("UPDATE planteles_medio_superior SET es_sandbox = 0 WHERE clave_plantel = '18DCT0100F'");

        DB::statement("
            UPDATE personas
            SET es_sandbox = 1
            WHERE curp LIKE 'DEMO%'
               OR curp LIKE 'SBX%'
               OR curp LIKE 'SBOX%'
               OR curp LIKE 'TEST%'
               OR curp LIKE 'GOMP%'
               OR curp LIKE 'REST%'
               OR curp LIKE 'CORD%'
               OR curp LIKE 'DIRP%'
               OR curp LIKE 'DOCD%'
        ");

        DB::statement("
            UPDATE cuentas_acceso c
            INNER JOIN personas p ON p.curp = c.curp
            SET c.es_sandbox = p.es_sandbox
            WHERE p.es_sandbox = 1
        ");

        // Requisitado completo de las cuentas y personas DEMO* (domicilio válido, rol_activo y sincronía de correo)
        $asentValido = DB::table('asentamientos')
            ->where('codigo_postal', 'like', '63%')
            ->select('id_asentamiento', 'codigo_postal')
            ->first();

        if ($asentValido) {
            DB::statement(
                "UPDATE personas
                 SET id_asentamiento = COALESCE(NULLIF(id_asentamiento, ''), ?),
                     codigo_postal = COALESCE(NULLIF(codigo_postal, ''), ?),
                     calle = COALESCE(NULLIF(calle, ''), 'AV. TECNOLÓGICO SANDBOX 100')
                 WHERE curp LIKE 'DEMO%'",
                [$asentValido->id_asentamiento, $asentValido->codigo_postal]
            );
        }

        DB::statement("
            UPDATE cuentas_acceso
            SET rol_activo = COALESCE(NULLIF(rol_activo, ''), codigo_rol)
            WHERE curp LIKE 'DEMO%'
        ");

        DB::statement("
            UPDATE personas p
            INNER JOIN cuentas_acceso c ON c.curp = p.curp
            SET p.correo_electronico = c.correo_acceso
            WHERE p.curp LIKE 'DEMO%'
              AND c.correo_acceso IS NOT NULL
              AND c.correo_acceso <> ''
        ");

        DB::statement("
            UPDATE docentes
            SET cedula_profesional = COALESCE(NULLIF(cedula_profesional, ''), CONCAT('SBX', LPAD(RIGHT(curp, 5), 5, '0')))
            WHERE curp LIKE 'DEMO%'
        ");

        // Requisitar `planteles_configuracion` de los 7 planteles 18DEMO*
        if ($asentValido) {
            DB::statement(
                "UPDATE planteles_configuracion pc
                 INNER JOIN planteles_medio_superior pm ON pm.clave_plantel = pc.clave_plantel
                 SET pc.cve_subsistema = COALESCE(NULLIF(pc.cve_subsistema, ''), pm.codigo_subsistema),
                     pc.nombre_institucion = COALESCE(NULLIF(pc.nombre_institucion, ''), pm.nombre),
                     pc.nombre_corto = COALESCE(NULLIF(pc.nombre_corto, ''), pm.nombre_corto, LEFT(pm.nombre, 40)),
                     pc.siglas = COALESCE(NULLIF(pc.siglas, ''), pm.codigo_subsistema),
                     pc.codigo_postal = COALESCE(NULLIF(pc.codigo_postal, ''), ?),
                     pc.id_asentamiento = COALESCE(NULLIF(pc.id_asentamiento, ''), ?),
                     pc.calle_y_numero = COALESCE(NULLIF(pc.calle_y_numero, ''), 'AV. TECNOLÓGICO SANDBOX 100'),
                     pc.telefono_principal = COALESCE(NULLIF(pc.telefono_principal, ''), '3191000001'),
                     pc.telefono_contacto = COALESCE(NULLIF(pc.telefono_contacto, ''), '3191000001'),
                     pc.correo_contacto = COALESCE(NULLIF(pc.correo_contacto, ''), LOWER(CONCAT(pm.clave_plantel, '@sandbox.retoiguana.mx'))),
                     pc.curp_director_actual = COALESCE(NULLIF(pc.curp_director_actual, ''), 'DEMO010101HNNSDR02')
                 WHERE pm.clave_plantel LIKE '18DEMO%'",
                [$asentValido->codigo_postal, $asentValido->id_asentamiento]
            );
        }

        // 4. Cuarentena (`es_sandbox = 1`) en tablas transaccionales contaminadas
        DB::statement("
            UPDATE inscripciones i
            LEFT JOIN personas p ON p.curp = i.curp_alumno
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = i.clave_plantel
            LEFT JOIN convocatorias c ON c.codigo_convocatoria = i.codigo_convocatoria
            SET i.es_sandbox = 1
            WHERE IFNULL(p.es_sandbox, 0) = 1
               OR IFNULL(pm.es_sandbox, 0) = 1
               OR IFNULL(c.es_sandbox, 0) = 1
        ");

        DB::statement("
            UPDATE examenes_hechos e
            LEFT JOIN personas p ON p.curp = e.curp
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = e.clave_plantel
            LEFT JOIN convocatorias c ON c.codigo_convocatoria = e.codigo_convocatoria
            SET e.es_sandbox = 1
            WHERE IFNULL(p.es_sandbox, 0) = 1
               OR IFNULL(pm.es_sandbox, 0) = 1
               OR IFNULL(c.es_sandbox, 0) = 1
        ");

        DB::statement("
            UPDATE reactivos
            SET es_sandbox = 1
            WHERE clave_reactivo LIKE 'DEMO%'
               OR clave_reactivo LIKE 'SBX%'
               OR clave_reactivo LIKE 'TEST%'
        ");

        DB::statement("
            UPDATE documentos_expedidos d
            LEFT JOIN personas p ON p.curp = d.curp_destinatario
            LEFT JOIN planteles_medio_superior pm ON pm.clave_plantel = d.clave_plantel_destinatario
            SET d.es_sandbox = 1
            WHERE IFNULL(p.es_sandbox, 0) = 1
               OR IFNULL(pm.es_sandbox, 0) = 1
        ");

        DB::statement("
            UPDATE ranking_snapshots rs
            SET rs.es_sandbox = 1
            WHERE EXISTS (
                SELECT 1
                FROM ranking_snapshot_detalle d
                INNER JOIN personas p ON p.curp = d.participante_curp
                WHERE d.snapshot_id = rs.id
                  AND p.es_sandbox = 1
            )
        ");

        // 5. Blindar vistas productivas CQRS con `es_sandbox = 0` y crear `vw_planteles_sandbox`
        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_planteles_activos AS
SELECT
    clave_plantel,
    codigo_subsistema,
    nombre,
    nombre_corto,
    activo,
    participa_evento
FROM planteles_medio_superior
WHERE activo = 1
  AND deleted_at IS NULL
  AND es_sandbox = 0;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_planteles_sandbox AS
SELECT
    clave_plantel,
    codigo_subsistema,
    nombre,
    nombre_corto,
    activo,
    participa_evento,
    es_sandbox
FROM planteles_medio_superior
WHERE deleted_at IS NULL
  AND es_sandbox = 1;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_inscripciones_aspirantes AS
SELECT
    i.folio_inscripcion,
    i.folio_participante_evento,
    i.codigo_convocatoria,
    i.curp_alumno,
    i.clave_plantel,
    i.codigo_estado,
    i.fecha_inscripcion
FROM inscripciones i
WHERE i.es_sandbox = 0;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_ranking_snapshot_detalle AS
SELECT
    d.id,
    d.snapshot_id,
    d.codigo_convocatoria,
    d.codigo_nivel,
    n.nombre AS nombre_nivel,
    d.participante_curp,
    d.clave_plantel,
    d.codigo_subsistema,
    d.codigo_eje,
    d.posicion,
    d.puntaje_ponderado,
    d.aciertos_alta_complejidad,
    d.tiempo_efectivo_ms,
    d.total_participantes,
    d.es_elegible_premio,
    d.medalla,
    d.hash_fila,
    d.consolidado_at
FROM ranking_snapshot_detalle d
INNER JOIN ranking_snapshots rs ON rs.id = d.snapshot_id
INNER JOIN convocatorias c ON c.codigo_convocatoria = d.codigo_convocatoria
INNER JOIN cat_niveles_ranking n ON n.codigo = d.codigo_nivel
WHERE rs.es_vigente = 1
  AND rs.es_sandbox = 0
  AND c.es_sandbox = 0;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l1_sesiones_resumen AS
SELECT
    s.folio_sesion_l1,
    s.curp_estudiante,
    s.codigo_estado_sesion,
    e.nombre_estado,
    s.clave_plantel_historico,
    s.codigo_subsistema_historico,
    s.clave_generacion_escolar,
    s.modo_dislexia_activo,
    s.audio_tts_activo,
    s.codigo_dimension_dominante,
    d.nombre_dimension AS nombre_dimension_dominante,
    s.es_sandbox,
    s.fecha_inicio,
    s.fecha_actualizacion,
    s.fecha_cierre
FROM mi_l1_sesiones_vocacionales s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion
LEFT JOIN mi_l1_cat_dimensiones_riasec d ON d.codigo_dimension_riasec = s.codigo_dimension_dominante
WHERE s.es_sandbox = 0;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l2_sesiones_resumen AS
SELECT
    s.folio_sesion_l2,
    s.curp_estudiante,
    s.codigo_estado_sesion,
    e.nombre_estado,
    s.clave_plantel_historico,
    s.codigo_subsistema_historico,
    s.clave_generacion_escolar,
    s.modo_dislexia_activo,
    s.audio_tts_activo,
    s.es_sandbox,
    s.fecha_inicio,
    s.fecha_actualizacion,
    s.fecha_cierre
FROM mi_l2_sesiones_cognitivas s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion
WHERE s.es_sandbox = 0;
SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP VIEW IF EXISTS vw_planteles_sandbox');

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_planteles_activos AS
SELECT clave_plantel, codigo_subsistema, nombre, nombre_corto, activo, participa_evento
FROM planteles_medio_superior
WHERE activo = 1 AND deleted_at IS NULL;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_inscripciones_aspirantes AS
SELECT i.folio_inscripcion, i.folio_participante_evento, i.codigo_convocatoria, i.curp_alumno, i.clave_plantel, i.codigo_estado, i.fecha_inscripcion
FROM inscripciones i;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_ranking_snapshot_detalle AS
SELECT d.id, d.snapshot_id, d.codigo_convocatoria, d.codigo_nivel, n.nombre AS nombre_nivel, d.participante_curp, d.clave_plantel, d.codigo_subsistema, d.codigo_eje, d.posicion, d.puntaje_ponderado, d.aciertos_alta_complejidad, d.tiempo_efectivo_ms, d.total_participantes, d.es_elegible_premio, d.medalla, d.hash_fila, d.consolidado_at
FROM ranking_snapshot_detalle d
INNER JOIN ranking_snapshots rs ON rs.id = d.snapshot_id
INNER JOIN convocatorias c ON c.codigo_convocatoria = d.codigo_convocatoria
INNER JOIN cat_niveles_ranking n ON n.codigo = d.codigo_nivel
WHERE rs.es_vigente = 1 AND c.es_sandbox = 0;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l1_sesiones_resumen AS
SELECT s.folio_sesion_l1, s.curp_estudiante, s.codigo_estado_sesion, e.nombre_estado, s.clave_plantel_historico, s.codigo_subsistema_historico, s.clave_generacion_escolar, s.modo_dislexia_activo, s.audio_tts_activo, s.codigo_dimension_dominante, d.nombre_dimension AS nombre_dimension_dominante, s.fecha_inicio, s.fecha_actualizacion, s.fecha_cierre
FROM mi_l1_sesiones_vocacionales s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion
LEFT JOIN mi_l1_cat_dimensiones_riasec d ON d.codigo_dimension_riasec = s.codigo_dimension_dominante;
SQL);

        DB::unprepared(<<<'SQL'
CREATE OR REPLACE VIEW vw_mi_l2_sesiones_resumen AS
SELECT s.folio_sesion_l2, s.curp_estudiante, s.codigo_estado_sesion, e.nombre_estado, s.clave_plantel_historico, s.codigo_subsistema_historico, s.clave_generacion_escolar, s.modo_dislexia_activo, s.audio_tts_activo, s.fecha_inicio, s.fecha_actualizacion, s.fecha_cierre
FROM mi_l2_sesiones_cognitivas s
INNER JOIN mi_l1_cat_estados_sesion e ON e.codigo_estado_sesion = s.codigo_estado_sesion;
SQL);

        foreach (array_reverse(self::TABLAS_SANDBOX, true) as $tabla => $cfg) {
            if ($this->indiceExiste($tabla, $cfg['index'])) {
                DB::statement("ALTER TABLE {$tabla} DROP INDEX {$cfg['index']}");
            }
            if ($this->columnaExiste($tabla, 'es_sandbox')) {
                DB::statement("ALTER TABLE {$tabla} DROP COLUMN es_sandbox");
            }
        }
    }

    private function columnaExiste(string $tabla, string $columna): bool
    {
        $row = DB::selectOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?',
            [$tabla, $columna]
        );
        return ((int) ($row->total ?? 0)) > 0;
    }

    private function indiceExiste(string $tabla, string $indice): bool
    {
        $row = DB::selectOne(
            'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?',
            [$tabla, $indice]
        );
        return ((int) ($row->total ?? 0)) > 0;
    }
};
