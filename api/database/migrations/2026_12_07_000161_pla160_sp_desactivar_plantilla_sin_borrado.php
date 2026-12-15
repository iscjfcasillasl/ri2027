<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-160 · Procedimiento almacenado para desactivación lógica de plantillas (sin borrado físico).
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_desactivar_plantilla');
        DB::unprepared("
            CREATE PROCEDURE sp_doc_desactivar_plantilla(
                IN p_id_plantilla CHAR(26),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                UPDATE doc_plantillas
                SET estado_codigo = 'ARCHIVADA',
                    updated_at = NOW()
                WHERE id = p_id_plantilla;

                SELECT id, codigo_tipo_documento, estado_codigo
                FROM doc_plantillas
                WHERE id = p_id_plantilla
                LIMIT 1;
            END
        ");
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_desactivar_plantilla');
    }
};
