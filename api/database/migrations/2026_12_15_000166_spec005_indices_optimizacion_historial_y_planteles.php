<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-005 — Optimización de Índices (EXPLAIN) en `historial_alumnos_plantel` y `planteles_medio_superior`.
 *
 * - Elimina índice duplicado `idx_hap_plantel_fechafin` (idéntico a `idx_hap_plantel_fin_curp`).
 * - Crea índice cubriente `idx_hap_curp_inicio_plantel (curp, fecha_inicio, clave_plantel)` para
 *   eliminar `Using filesort` en `vw_alumnos_perfil`.
 * - Crea índice compuesto `idx_planteles_subsistema_activo_del (codigo_subsistema, activo, deleted_at)`.
 */
return new class extends Migration
{
    public function up(): void
    {
        if ($this->indiceExiste('historial_alumnos_plantel', 'idx_hap_plantel_fechafin')) {
            DB::statement('ALTER TABLE historial_alumnos_plantel DROP INDEX idx_hap_plantel_fechafin');
        }

        if (! $this->indiceExiste('historial_alumnos_plantel', 'idx_hap_curp_inicio_plantel')) {
            DB::statement('ALTER TABLE historial_alumnos_plantel ADD INDEX idx_hap_curp_inicio_plantel (curp, fecha_inicio, clave_plantel)');
        }

        if (! $this->indiceExiste('planteles_medio_superior', 'idx_planteles_subsistema_activo_del')) {
            DB::statement('ALTER TABLE planteles_medio_superior ADD INDEX idx_planteles_subsistema_activo_del (codigo_subsistema, activo, deleted_at)');
        }
    }

    public function down(): void
    {
        if ($this->indiceExiste('planteles_medio_superior', 'idx_planteles_subsistema_activo_del')) {
            DB::statement('ALTER TABLE planteles_medio_superior DROP INDEX idx_planteles_subsistema_activo_del');
        }

        if ($this->indiceExiste('historial_alumnos_plantel', 'idx_hap_curp_inicio_plantel')) {
            DB::statement('ALTER TABLE historial_alumnos_plantel DROP INDEX idx_hap_curp_inicio_plantel');
        }

        if (! $this->indiceExiste('historial_alumnos_plantel', 'idx_hap_plantel_fechafin')) {
            DB::statement('ALTER TABLE historial_alumnos_plantel ADD INDEX idx_hap_plantel_fechafin (clave_plantel, fecha_fin, curp)');
        }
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
