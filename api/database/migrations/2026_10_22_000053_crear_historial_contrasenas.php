<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-052 · Historial de contraseñas para impedir la reutilización.
 *
 * Clave natural UUID, sin autoincrementales; conserva los hashes anteriores
 * para comparar con Bcrypt en cada restablecimiento.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('historial_contrasenas')) {
            return;
        }

        Schema::create('historial_contrasenas', function (Blueprint $table): void {
            $table->char('id_historial', 36)->primary();
            $table->char('curp', 18);
            $table->string('contrasena_hash', 255);
            $table->dateTime('fecha_cambio')->useCurrent();
            $table->string('origen', 20)->default('RECUPERACION');

            $table->index(['curp', 'fecha_cambio'], 'idx_historial_contrasenas_curp_fecha');
            $table->foreign('curp', 'fk_historial_contrasenas_curp')
                ->references('curp')
                ->on('cuentas_acceso')
                ->onUpdate('cascade');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_contrasenas');
    }
};
