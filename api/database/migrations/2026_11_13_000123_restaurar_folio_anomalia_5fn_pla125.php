<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-125: restaura el folio histórico INSTESTSIN01 de la anomalía 5FN documentada
 * (EXMATALUM08261015182203), eliminado por la limpieza de residuos de la migración 000120.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! DB::table('inscripciones')->where('folio_inscripcion', 'INS-ANOM-5FN-01')->exists()) {
            return;
        }

        DB::statement('SET FOREIGN_KEY_CHECKS = 0');
        try {
            DB::table('inscripciones')
                ->where('folio_inscripcion', 'INS-ANOM-5FN-01')
                ->update(['folio_inscripcion' => 'INSTESTSIN01', 'folio_participante_evento' => 'RI26-TEST']);
            DB::table('examenes_hechos')
                ->where('folio_inscripcion', 'INS-ANOM-5FN-01')
                ->update(['folio_inscripcion' => 'INSTESTSIN01']);
        } finally {
            DB::statement('SET FOREIGN_KEY_CHECKS = 1');
        }
    }

    public function down(): void
    {
        // Sin reversión: restaura un dato histórico.
    }
};
