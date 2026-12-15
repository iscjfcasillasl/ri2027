<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS `sp_actualizar_logotipo_plantel`;");
        DB::unprepared("
            CREATE PROCEDURE `sp_actualizar_logotipo_plantel`(
                IN p_clave_plantel VARCHAR(30),
                IN p_ruta_logotipo VARCHAR(255)
            )
            BEGIN
                INSERT INTO planteles_configuracion (
                    clave_plantel,
                    ruta_logotipo,
                    ruta_logo_institucional,
                    fecha_actualizacion
                ) VALUES (
                    p_clave_plantel,
                    p_ruta_logotipo,
                    p_ruta_logotipo,
                    NOW()
                )
                ON DUPLICATE KEY UPDATE
                    ruta_logotipo = p_ruta_logotipo,
                    ruta_logo_institucional = p_ruta_logotipo,
                    fecha_actualizacion = NOW();

                SELECT p_clave_plantel AS clave_plantel, p_ruta_logotipo AS ruta_logotipo;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared("DROP PROCEDURE IF EXISTS `sp_actualizar_logotipo_plantel`;");
    }
};
