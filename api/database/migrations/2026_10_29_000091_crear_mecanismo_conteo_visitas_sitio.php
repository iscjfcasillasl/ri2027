<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Tabla de Resumen Atómico de Estadísticas (Cero Autoincrementales, Cero ENUMs)
        DB::statement("
            CREATE TABLE IF NOT EXISTS `estadisticas_portal` (
                `clave_estadistica` VARCHAR(50) NOT NULL COMMENT 'Clave natural identificadora (ej. TOTAL_VISITAS)',
                `valor_conteo` BIGINT UNSIGNED NOT NULL DEFAULT 21745 COMMENT 'Contador acumulado de visitas',
                `valor_unicos` BIGINT UNSIGNED NOT NULL DEFAULT 15420 COMMENT 'Contador de visitantes únicos',
                `ultima_actualizacion` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (`clave_estadistica`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Mecanismo atómico de métricas y visitas al portal Reto Iguana';
        ");

        // Sembrado inicial de la clave central si no existe
        DB::statement("
            INSERT IGNORE INTO `estadisticas_portal` (`clave_estadistica`, `valor_conteo`, `valor_unicos`, `ultima_actualizacion`)
            VALUES ('TOTAL_VISITAS', 21745, 15420, NOW());
        ");

        // 2. Tabla de Detalle de Visitas (Folio Natural Único, Cero Autoincrementales, Privacidad por IP Hash)
        DB::statement("
            CREATE TABLE IF NOT EXISTS `visitas_portal` (
                `folio_visita` VARCHAR(36) NOT NULL COMMENT 'Identificador único natural de la visita (UUID o hash)',
                `ip_hash` CHAR(64) NOT NULL COMMENT 'Hash SHA-256 de la dirección IP para protección de datos personales',
                `ruta_visitada` VARCHAR(255) NOT NULL DEFAULT '/' COMMENT 'Ruta solicitada dentro de la plataforma',
                `dispositivo` VARCHAR(30) NOT NULL DEFAULT 'DESKTOP' COMMENT 'Tipo de dispositivo: DESKTOP, MOVIL, TABLET',
                `fecha_registro` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`folio_visita`),
                KEY `idx_visitas_fecha` (`fecha_registro`),
                KEY `idx_visitas_ip` (`ip_hash`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Historial auditado de visitas al portal público';
        ");

        // 3. Procedimiento Almacenado de Registro Atómico de Visita
        DB::statement("DROP PROCEDURE IF EXISTS `sp_registrar_visita_portal`;");
        DB::statement("
            CREATE PROCEDURE `sp_registrar_visita_portal`(
                IN p_folio VARCHAR(36),
                IN p_ip_hash CHAR(64),
                IN p_ruta VARCHAR(255),
                IN p_dispositivo VARCHAR(30),
                IN p_es_unica TINYINT(1)
            )
            BEGIN
                -- Inserción de la visita en tabla de auditoría
                INSERT INTO `visitas_portal` (`folio_visita`, `ip_hash`, `ruta_visitada`, `dispositivo`, `fecha_registro`)
                VALUES (p_folio, p_ip_hash, p_ruta, p_dispositivo, NOW());

                -- Incremento atómico en el acumulador global
                IF p_es_unica = 1 THEN
                    UPDATE `estadisticas_portal`
                    SET `valor_conteo` = `valor_conteo` + 1,
                        `valor_unicos` = `valor_unicos` + 1,
                        `ultima_actualizacion` = NOW()
                    WHERE `clave_estadistica` = 'TOTAL_VISITAS';
                ELSE
                    UPDATE `estadisticas_portal`
                    SET `valor_conteo` = `valor_conteo` + 1,
                        `ultima_actualizacion` = NOW()
                    WHERE `clave_estadistica` = 'TOTAL_VISITAS';
                END IF;

                -- Retornar conteo actualizado
                SELECT `valor_conteo`, `valor_unicos`, `ultima_actualizacion`
                FROM `estadisticas_portal`
                WHERE `clave_estadistica` = 'TOTAL_VISITAS';
            END;
        ");

        // 4. Vista para Lectura Desacoplada (Zero-Trust Data Layer)
        DB::statement("DROP VIEW IF EXISTS `vw_estadisticas_visitas`;");
        DB::statement("
            CREATE VIEW `vw_estadisticas_visitas` AS
            SELECT 
                `clave_estadistica`,
                `valor_conteo`,
                `valor_unicos`,
                `ultima_actualizacion`
            FROM `estadisticas_portal`;
        ");
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement("DROP VIEW IF EXISTS `vw_estadisticas_visitas`;");
        DB::statement("DROP PROCEDURE IF EXISTS `sp_registrar_visita_portal`;");
        Schema::dropIfExists('visitas_portal');
        Schema::dropIfExists('estadisticas_portal');
    }
};
