<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-008 — Integridad Referencial ABAC en `usuario_planteles`.
 *
 * Agrega claves foráneas explícitas hacia `personas(curp)` y `planteles_medio_superior(clave_plantel)`
 * con guard idempotente y reversibilidad completa.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! $this->fkExiste('usuario_planteles', 'fk_usuario_planteles_persona')) {
            DB::statement(
                'ALTER TABLE usuario_planteles
                 ADD CONSTRAINT fk_usuario_planteles_persona
                 FOREIGN KEY (curp) REFERENCES personas (curp)
                 ON UPDATE CASCADE ON DELETE CASCADE'
            );
        }

        if (! $this->fkExiste('usuario_planteles', 'fk_usuario_planteles_plantel')) {
            DB::statement(
                'ALTER TABLE usuario_planteles
                 ADD CONSTRAINT fk_usuario_planteles_plantel
                 FOREIGN KEY (clave_plantel) REFERENCES planteles_medio_superior (clave_plantel)
                 ON UPDATE CASCADE ON DELETE RESTRICT'
            );
        }
    }

    public function down(): void
    {
        if ($this->fkExiste('usuario_planteles', 'fk_usuario_planteles_plantel')) {
            DB::statement('ALTER TABLE usuario_planteles DROP FOREIGN KEY fk_usuario_planteles_plantel');
        }

        if ($this->fkExiste('usuario_planteles', 'fk_usuario_planteles_persona')) {
            DB::statement('ALTER TABLE usuario_planteles DROP FOREIGN KEY fk_usuario_planteles_persona');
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
