<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-009 — Integridad Referencial Total en `noticias_reacciones` y `plantel_ventana_eje`.
 *
 * Agrega 6 claves foráneas explícitas (idempotentes y 100% reversibles) cerrando
 * las tablas operativas sin FKs detectadas en la auditoría Fase 0 (`PLAN-000`).
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. noticias_reacciones (2 FKs)
        if (! $this->fkExiste('noticias_reacciones', 'fk_noticias_reacciones_noticia')) {
            DB::statement(
                'ALTER TABLE noticias_reacciones
                 ADD CONSTRAINT fk_noticias_reacciones_noticia
                 FOREIGN KEY (codigo_noticia) REFERENCES noticias_comunicados (codigo_noticia)
                 ON UPDATE CASCADE ON DELETE CASCADE'
            );
        }

        if (! $this->fkExiste('noticias_reacciones', 'fk_noticias_reacciones_persona')) {
            DB::statement(
                'ALTER TABLE noticias_reacciones
                 ADD CONSTRAINT fk_noticias_reacciones_persona
                 FOREIGN KEY (curp_usuario) REFERENCES personas (curp)
                 ON UPDATE CASCADE ON DELETE CASCADE'
            );
        }

        // 2. plantel_ventana_eje (4 FKs)
        if (! $this->fkExiste('plantel_ventana_eje', 'fk_pve_convocatoria')) {
            DB::statement(
                'ALTER TABLE plantel_ventana_eje
                 ADD CONSTRAINT fk_pve_convocatoria
                 FOREIGN KEY (codigo_convocatoria) REFERENCES convocatorias (codigo_convocatoria)
                 ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }

        if (! $this->fkExiste('plantel_ventana_eje', 'fk_pve_plantel')) {
            DB::statement(
                'ALTER TABLE plantel_ventana_eje
                 ADD CONSTRAINT fk_pve_plantel
                 FOREIGN KEY (clave_plantel) REFERENCES planteles_medio_superior (clave_plantel)
                 ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }

        if (! $this->fkExiste('plantel_ventana_eje', 'fk_pve_eje')) {
            DB::statement(
                'ALTER TABLE plantel_ventana_eje
                 ADD CONSTRAINT fk_pve_eje
                 FOREIGN KEY (codigo_eje) REFERENCES cat_ejes_conocimiento (codigo_eje)
                 ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }

        if (! $this->fkExiste('plantel_ventana_eje', 'fk_pve_autorizo')) {
            DB::statement(
                'ALTER TABLE plantel_ventana_eje
                 ADD CONSTRAINT fk_pve_autorizo
                 FOREIGN KEY (curp_autorizo) REFERENCES personas (curp)
                 ON UPDATE CASCADE ON DELETE SET NULL'
            );
        }
    }

    public function down(): void
    {
        $drops = [
            ['plantel_ventana_eje', 'fk_pve_autorizo'],
            ['plantel_ventana_eje', 'fk_pve_eje'],
            ['plantel_ventana_eje', 'fk_pve_plantel'],
            ['plantel_ventana_eje', 'fk_pve_convocatoria'],
            ['noticias_reacciones', 'fk_noticias_reacciones_persona'],
            ['noticias_reacciones', 'fk_noticias_reacciones_noticia'],
        ];

        foreach ($drops as [$tabla, $fk]) {
            if ($this->fkExiste($tabla, $fk)) {
                DB::statement("ALTER TABLE {$tabla} DROP FOREIGN KEY {$fk}");
            }
        }
    }

    private function fkExiste(string $tabla, string $constraint): bool
    {
        $row = DB::selectOne(
            'SELECT COUNT(*) AS total
             FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS
             WHERE TABLE_SCHEMA = DATABASE()
               AND TABLE_NAME = ?
               AND CONSTRAINT_NAME = ?
               AND CONSTRAINT_TYPE = \'FOREIGN KEY\'',
            [$tabla, $constraint]
        );

        return ((int) ($row->total ?? 0)) > 0;
    }
};
