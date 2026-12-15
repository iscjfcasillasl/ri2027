<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Ampliar cuentas_acceso con soporte para MFA y Control de Sesión Única
        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_acceso', 'mfa_secreto')) {
                    $table->string('mfa_secreto', 64)->nullable()->after('codigo_rol');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'mfa_activo')) {
                    $table->boolean('mfa_activo')->default(false)->after('mfa_secreto');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'mfa_codigo_recuperacion')) {
                    $table->string('mfa_codigo_recuperacion', 255)->nullable()->after('mfa_activo');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'token_sesion_activa')) {
                    $table->string('token_sesion_activa', 100)->nullable()->after('mfa_codigo_recuperacion');
                }
            });
        }

        // 2. Ampliar examenes con estado de verificación del comité evaluador y publicación
        if (Schema::hasTable('examenes')) {
            Schema::table('examenes', function (Blueprint $table) {
                if (!Schema::hasColumn('examenes', 'verificado_comite')) {
                    $table->boolean('verificado_comite')->default(false)->after('calificacion_obtenida');
                }
                if (!Schema::hasColumn('examenes', 'resultados_publicados')) {
                    $table->boolean('resultados_publicados')->default(false)->after('verificado_comite');
                }
                if (!Schema::hasColumn('examenes', 'curp_evaluador_verifico')) {
                    $table->char('curp_evaluador_verifico', 18)->nullable()->after('resultados_publicados');
                }
                if (!Schema::hasColumn('examenes', 'fecha_verificacion')) {
                    $table->dateTime('fecha_verificacion')->nullable()->after('curp_evaluador_verifico');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('examenes')) {
            Schema::table('examenes', function (Blueprint $table) {
                $columns = ['fecha_verificacion', 'curp_evaluador_verifico', 'resultados_publicados', 'verificado_comite'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('examenes', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }

        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                $columns = ['token_sesion_activa', 'mfa_codigo_recuperacion', 'mfa_activo', 'mfa_secreto'];
                foreach ($columns as $column) {
                    if (Schema::hasColumn('cuentas_acceso', $column)) {
                        $table->dropColumn($column);
                    }
                }
            });
        }
    }
};
