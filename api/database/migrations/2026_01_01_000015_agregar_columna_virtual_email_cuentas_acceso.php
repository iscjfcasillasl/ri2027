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
        if (Schema::hasTable('cuentas_acceso')) {
            if (!Schema::hasColumn('cuentas_acceso', 'email')) {
                // Columna virtual generada que mapea correo_acceso para interoperabilidad total
                DB::statement('ALTER TABLE cuentas_acceso ADD COLUMN email VARCHAR(120) GENERATED ALWAYS AS (correo_acceso) VIRTUAL');
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cuentas_acceso')) {
            if (Schema::hasColumn('cuentas_acceso', 'email')) {
                Schema::table('cuentas_acceso', function (Blueprint $table) {
                    $table->dropColumn('email');
                });
            }
        }
    }
};
