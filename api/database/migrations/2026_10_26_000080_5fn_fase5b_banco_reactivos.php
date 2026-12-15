<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 5b.9: Banco Reactivos Controller por Vistas y Stored Procedures.
 *
 * Desacopla las operaciones de lectura y edición en caliente de reactivos STEM y psicométricos
 * mediante vistas estructuradas y procedimientos almacenados transaccionales.
 */
return new class extends Migration
{
    private const VERSION = '5FN-5.8';

    public function up(): void
    {
        $this->crearVistas();
        $this->crearProcedimientos();
        $this->registrarVersion();
    }

    public function down(): void
    {
        foreach ([
            'sp_registrar_bitacora_auditoria_legacy',
            'sp_conmutar_estado_reactivo_stem',
            'sp_conmutar_estado_reactivo_psicometrico',
            'sp_actualizar_opcion_respuesta_stem',
            'sp_actualizar_reactivo_stem',
            'sp_actualizar_opcion_psicometrica',
            'sp_actualizar_reactivo_psicometrico',
        ] as $sp) {
            DB::unprepared("DROP PROCEDURE IF EXISTS {$sp}");
        }

        foreach ([
            'vw_opciones_respuesta_stem_catalogo',
            'vw_reactivos_stem_catalogo',
            'vw_opciones_psicometricas_catalogo',
            'vw_reactivos_psicometricos_catalogo',
        ] as $vista) {
            DB::statement("DROP VIEW IF EXISTS {$vista}");
        }

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-5.7')->update(['es_actual' => 1]);
        }
    }

    private function crearVistas(): void
    {
        // 1. Reactivos psicométricos y su jerarquía
        DB::statement("CREATE OR REPLACE VIEW vw_reactivos_psicometricos_catalogo AS
            SELECT 
                rp.clave_reactivo_psi AS clave,
                rp.codigo_tipo,
                t.nombre AS nombre_tipo,
                rp.codigo_area,
                a.nombre AS nombre_area,
                rp.planteamiento,
                rp.instrucciones,
                rp.ruta_imagen,
                rp.orden,
                rp.activo
            FROM reactivos_psicometricos rp
            LEFT JOIN tipos_test_psicometrico t ON rp.codigo_tipo = t.codigo_tipo
            LEFT JOIN areas_vocacionales a ON rp.codigo_area = a.codigo_area
        ");

        // 2. Opciones psicométricas
        DB::statement("CREATE OR REPLACE VIEW vw_opciones_psicometricas_catalogo AS
            SELECT 
                clave_reactivo_psi,
                letra_opcion,
                texto_opcion,
                ruta_imagen,
                es_correcta,
                valor_ponderacion
            FROM opciones_psicometricas
        ");

        // 3. Reactivos STEM y autoría
        DB::statement("CREATE OR REPLACE VIEW vw_reactivos_stem_catalogo AS
            SELECT 
                r.clave_reactivo AS clave,
                r.codigo_asignatura,
                a.nombre AS nombre_asignatura,
                e.codigo_eje,
                e.nombre AS nombre_eje,
                r.planteamiento,
                r.ruta_imagen,
                r.justificacion,
                r.nivel_dificultad,
                r.codigo_estado,
                r.curp_autor,
                r.clave_plantel_autor,
                pl.nombre AS nombre_plantel_autor,
                r.codigo_subsistema_autor,
                TRIM(CONCAT(p.nombre, ' ', p.primer_apellido, ' ', COALESCE(p.segundo_apellido, ''))) AS nombre_autor
            FROM reactivos r
            LEFT JOIN asignaturas a ON r.codigo_asignatura = a.codigo_asignatura
            LEFT JOIN ejes_conocimiento e ON a.codigo_eje = e.codigo_eje
            LEFT JOIN planteles_medio_superior pl ON r.clave_plantel_autor = pl.clave_plantel
            LEFT JOIN personas p ON r.curp_autor = p.curp
        ");

        // 4. Opciones de respuesta STEM
        DB::statement("CREATE OR REPLACE VIEW vw_opciones_respuesta_stem_catalogo AS
            SELECT 
                clave_reactivo,
                letra_opcion,
                texto_opcion,
                ruta_imagen,
                es_correcta
            FROM opciones_respuesta
        ");
    }

    private function crearProcedimientos(): void
    {
        // 1. Actualizar reactivo psicométrico
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_reactivo_psicometrico");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_reactivo_psicometrico(
                IN p_clave VARCHAR(50),
                IN p_planteamiento TEXT,
                IN p_instrucciones TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_activo TINYINT(1)
            )
            BEGIN
                UPDATE reactivos_psicometricos
                SET
                    planteamiento = p_planteamiento,
                    instrucciones = p_instrucciones,
                    ruta_imagen = p_ruta_imagen,
                    activo = p_activo
                WHERE clave_reactivo_psi = p_clave;
            END
        ");

        // 2. Actualizar opción psicométrica
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_opcion_psicometrica");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_opcion_psicometrica(
                IN p_clave VARCHAR(50),
                IN p_letra_opcion CHAR(1),
                IN p_texto_opcion TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_es_correcta TINYINT(1),
                IN p_valor_ponderacion DECIMAL(5,2)
            )
            BEGIN
                UPDATE opciones_psicometricas
                SET
                    texto_opcion = p_texto_opcion,
                    ruta_imagen = p_ruta_imagen,
                    es_correcta = p_es_correcta,
                    valor_ponderacion = p_valor_ponderacion
                WHERE clave_reactivo_psi = p_clave
                  AND letra_opcion = p_letra_opcion;
            END
        ");

        // 3. Actualizar reactivo STEM
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_reactivo_stem");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_reactivo_stem(
                IN p_clave VARCHAR(50),
                IN p_planteamiento TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_justificacion TEXT,
                IN p_nivel_dificultad INT,
                IN p_codigo_estado VARCHAR(10)
            )
            BEGIN
                UPDATE reactivos
                SET
                    planteamiento = p_planteamiento,
                    ruta_imagen = p_ruta_imagen,
                    justificacion = p_justificacion,
                    nivel_dificultad = p_nivel_dificultad,
                    codigo_estado = p_codigo_estado
                WHERE clave_reactivo = p_clave;
            END
        ");

        // 4. Actualizar opción de respuesta STEM
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_actualizar_opcion_respuesta_stem");
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_opcion_respuesta_stem(
                IN p_clave VARCHAR(50),
                IN p_letra_opcion CHAR(1),
                IN p_texto_opcion TEXT,
                IN p_ruta_imagen VARCHAR(255),
                IN p_es_correcta TINYINT(1)
            )
            BEGIN
                UPDATE opciones_respuesta
                SET
                    texto_opcion = p_texto_opcion,
                    ruta_imagen = p_ruta_imagen,
                    es_correcta = p_es_correcta
                WHERE clave_reactivo = p_clave
                  AND letra_opcion = p_letra_opcion;
            END
        ");

        // 5. Conmutar estado de reactivo psicométrico
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_conmutar_estado_reactivo_psicometrico");
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_estado_reactivo_psicometrico(
                IN p_clave VARCHAR(50)
            )
            BEGIN
                DECLARE v_actual TINYINT(1) DEFAULT 0;
                DECLARE v_nuevo TINYINT(1) DEFAULT 0;
                SELECT activo INTO v_actual FROM reactivos_psicometricos WHERE clave_reactivo_psi = p_clave;
                SET v_nuevo = IF(v_actual = 1, 0, 1);
                UPDATE reactivos_psicometricos SET activo = v_nuevo WHERE clave_reactivo_psi = p_clave;
                SELECT v_nuevo AS nuevo_activo;
            END
        ");

        // 6. Conmutar estado de reactivo STEM
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_conmutar_estado_reactivo_stem");
        DB::unprepared("
            CREATE PROCEDURE sp_conmutar_estado_reactivo_stem(
                IN p_clave VARCHAR(50)
            )
            BEGIN
                DECLARE v_actual VARCHAR(10) DEFAULT 'OBSO';
                DECLARE v_nuevo VARCHAR(10) DEFAULT 'OBSO';
                SELECT codigo_estado INTO v_actual FROM reactivos WHERE clave_reactivo = p_clave;
                SET v_nuevo = IF(v_actual = 'APRO', 'OBSO', 'APRO');
                UPDATE reactivos SET codigo_estado = v_nuevo WHERE clave_reactivo = p_clave;
                SELECT v_nuevo AS nuevo_estado;
            END
        ");

        // 7. Registro de bitácora legacy
        DB::unprepared("DROP PROCEDURE IF EXISTS sp_registrar_bitacora_auditoria_legacy");
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_bitacora_auditoria_legacy(
                IN p_folio_auditoria VARCHAR(64),
                IN p_hash_evento VARCHAR(64),
                IN p_nombre_tabla VARCHAR(100),
                IN p_tipo_operacion VARCHAR(50),
                IN p_clave_anterior VARCHAR(100),
                IN p_clave_nueva VARCHAR(100),
                IN p_descripcion TEXT,
                IN p_ip_cliente VARCHAR(45)
            )
            BEGIN
                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria, hash_evento, nombre_tabla, tipo_operacion,
                    clave_primaria_anterior, clave_primaria_nueva, descripcion_evento,
                    ip_cliente
                ) VALUES (
                    p_folio_auditoria, p_hash_evento, p_nombre_tabla, p_tipo_operacion,
                    p_clave_anterior, p_clave_nueva, p_descripcion,
                    p_ip_cliente
                );
            END
        ");
    }

    private function registrarVersion(): void
    {
        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->updateOrInsert(
                ['codigo_version' => self::VERSION],
                [
                    'descripcion' => 'PLA-059 Fase 5b.9: Vistas y Stored Procedures para BancoReactivosController',
                    'fecha_aplicacion' => now(),
                    'es_actual' => 1,
                ]
            );
        }
    }
};
