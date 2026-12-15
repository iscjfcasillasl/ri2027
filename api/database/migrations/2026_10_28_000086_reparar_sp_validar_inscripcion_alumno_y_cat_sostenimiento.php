<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Catálogo normalizado de tipos de sostenimiento / régimen escolar (PLA-067)
        if (!Schema::hasTable('cat_tipos_sostenimiento')) {
            Schema::create('cat_tipos_sostenimiento', function (Blueprint $table) {
                $table->string('codigo_sostenimiento', 25)->primary();
                $table->string('nombre_sostenimiento', 100);
                $table->string('regimen_general', 20); // PUBLICO o PRIVADO
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activo')->default(true);
                $table->integer('orden')->default(0);
                $table->timestamps();
            });

            DB::table('cat_tipos_sostenimiento')->insert([
                [
                    'codigo_sostenimiento' => 'FEDERAL',
                    'nombre_sostenimiento' => 'Público Federal',
                    'regimen_general'      => 'PUBLICO',
                    'descripcion'          => 'Plantel de sostenimiento público dependiente de la Federación (DGETI, DGETAyCM, etc.)',
                    'activo'               => 1,
                    'orden'                => 1,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'ESTATAL',
                    'nombre_sostenimiento' => 'Público Estatal',
                    'regimen_general'      => 'PUBLICO',
                    'descripcion'          => 'Plantel de sostenimiento público dependiente del Gobierno del Estado (CECyTE, COBAEN, etc.)',
                    'activo'               => 1,
                    'orden'                => 2,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'AUTONOMO',
                    'nombre_sostenimiento' => 'Público Autónomo',
                    'regimen_general'      => 'PUBLICO',
                    'descripcion'          => 'Plantel perteneciente a Universidad Autónoma u Organismo Descentralizado',
                    'activo'               => 1,
                    'orden'                => 3,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'PUBLICO',
                    'nombre_sostenimiento' => 'Público (General)',
                    'regimen_general'      => 'PUBLICO',
                    'descripcion'          => 'Régimen de sostenimiento público general',
                    'activo'               => 1,
                    'orden'                => 4,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'PRIVADO_CAPITAL',
                    'nombre_sostenimiento' => 'Privada (Capital Mercantil/Empresa)',
                    'regimen_general'      => 'PRIVADO',
                    'descripcion'          => 'Plantel educativo particular constituido como sociedad mercantil o corporativa',
                    'activo'               => 1,
                    'orden'                => 5,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'ASOC_CIVIL',
                    'nombre_sostenimiento' => 'Privada (Asociación Civil / IAP)',
                    'regimen_general'      => 'PRIVADO',
                    'descripcion'          => 'Plantel particular bajo figura no lucrativa de Asociación Civil o IAP',
                    'activo'               => 1,
                    'orden'                => 6,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
                [
                    'codigo_sostenimiento' => 'PRIVADO',
                    'nombre_sostenimiento' => 'Privado (General)',
                    'regimen_general'      => 'PRIVADO',
                    'descripcion'          => 'Régimen de sostenimiento particular/privado general',
                    'activo'               => 1,
                    'orden'                => 7,
                    'created_at'           => now(),
                    'updated_at'           => now(),
                ],
            ]);
        }

        // 2. Reemplazo de Stored Procedure sp_validar_inscripcion_alumno (PLA-066)
        DB::statement("DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno");
        DB::statement("
            CREATE PROCEDURE sp_validar_inscripcion_alumno(
                IN p_folio_inscripcion VARCHAR(25),
                IN p_curp_coordinador CHAR(18),
                IN p_nuevo_estado VARCHAR(15),
                IN p_observaciones TEXT
            )
            BEGIN
                DECLARE v_clave_plantel_alumno VARCHAR(30) DEFAULT NULL;
                DECLARE v_clave_plantel_coord VARCHAR(30) DEFAULT NULL;
                DECLARE v_rol_coord VARCHAR(20) DEFAULT NULL;
                DECLARE v_existe INT DEFAULT 0;

                -- 1. Obtener existencia y plantel de la inscripción
                SELECT COUNT(*), COALESCE(MAX(clave_plantel), '')
                INTO v_existe, v_clave_plantel_alumno
                FROM inscripciones
                WHERE folio_inscripcion = p_folio_inscripcion;

                IF v_existe = 0 OR v_clave_plantel_alumno = '' THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'Inscripción no encontrada en el padrón de aspirantes.';
                END IF;

                -- 2. Verificar rol del usuario solicitante
                SELECT codigo_rol INTO v_rol_coord
                FROM cuentas_acceso
                WHERE curp = p_curp_coordinador
                LIMIT 1;

                -- 3. SuperAdmin y Administrador General tienen bypass de alcance
                IF v_rol_coord NOT IN ('ADM', 'SUPER_ADMIN') THEN
                    -- a) Verificar si es coordinador activo del plantel
                    SELECT clave_plantel INTO v_clave_plantel_coord
                    FROM plantel_coordinadores
                    WHERE curp_coordinador = p_curp_coordinador
                      AND codigo_estado = 'ACT'
                      AND fecha_fin IS NULL
                    LIMIT 1;

                    -- b) Si no, verificar historial vigente de docentes
                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM historial_docentes_plantel
                        WHERE curp_docente = p_curp_coordinador
                          AND fecha_fin IS NULL
                        LIMIT 1;
                    END IF;

                    -- c) Si no, verificar si es director del plantel
                    IF v_clave_plantel_coord IS NULL THEN
                        SELECT clave_plantel INTO v_clave_plantel_coord
                        FROM planteles_configuracion
                        WHERE curp_director_actual = p_curp_coordinador
                        LIMIT 1;
                    END IF;

                    -- Regla ABAC institucional estricta
                    IF v_clave_plantel_coord IS NULL OR v_clave_plantel_coord != v_clave_plantel_alumno THEN
                        SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'ABAC Denegado: No cuenta con permisos para validar aspirantes de una institución distinta a la suya.';
                    END IF;
                END IF;

                -- 4. Actualizar estado de la inscripción
                UPDATE inscripciones
                SET codigo_estado = p_nuevo_estado
                WHERE folio_inscripcion = p_folio_inscripcion;

                -- 5. Registrar auditoría inmutable en bitacora_auditoria_sistema (Esquema canónico 5NF)
                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria,
                    hash_evento,
                    nombre_tabla,
                    tipo_operacion,
                    clave_primaria_anterior,
                    clave_primaria_nueva,
                    descripcion_evento,
                    usuario_bd,
                    ip_cliente,
                    fecha_hora
                ) VALUES (
                    UUID(),
                    SHA2(CONCAT(p_folio_inscripcion, p_curp_coordinador, p_nuevo_estado, CURRENT_TIMESTAMP(6)), 256),
                    'inscripciones',
                    CONCAT('VALIDACION_', p_nuevo_estado),
                    p_folio_inscripcion,
                    p_folio_inscripcion,
                    CONCAT('Validación efectuada por ', p_curp_coordinador, ' al estado ', p_nuevo_estado, '. Observaciones: ', COALESCE(p_observaciones, 'Sin observaciones')),
                    CURRENT_USER(),
                    '127.0.0.1',
                    CURRENT_TIMESTAMP(6)
                );
            END
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sp_validar_inscripcion_alumno");
        Schema::dropIfExists('cat_tipos_sostenimiento');
    }
};
