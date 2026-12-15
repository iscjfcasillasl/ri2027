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
        // 1. Incorporar Roles Departamentales del ITNN a la tabla catálogo 'roles'
        if (Schema::hasTable('roles')) {
            $rolesItnn = [
                [
                    'codigo_rol' => 'DPTO_PLAN',
                    'nombre' => 'Depto. Planeación ITNN',
                    'descripcion' => 'Departamento de Planeación y Evaluación Institucional ITNN',
                ],
                [
                    'codigo_rol' => 'DPTO_VINC',
                    'nombre' => 'Depto. Vinculación ITNN',
                    'descripcion' => 'Departamento de Gestión Tecnológica y Vinculación ITNN',
                ],
                [
                    'codigo_rol' => 'DPTO_ACAD',
                    'nombre' => 'Depto. Desarrollo Académico ITNN',
                    'descripcion' => 'Departamento de Desarrollo Académico y Ciencias Básicas ITNN',
                ],
            ];

            foreach ($rolesItnn as $rol) {
                $existe = DB::table('roles')->where('codigo_rol', $rol['codigo_rol'])->exists();
                if (!$existe) {
                    DB::table('roles')->insert($rol);
                }
            }
        }

        // 2. Extender 'cuentas_acceso' con soporte de autenticación federada Google
        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_acceso', 'google_id')) {
                    $table->string('google_id', 64)->nullable()->unique()->after('correo_acceso');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'avatar_url')) {
                    $table->string('avatar_url', 255)->nullable()->after('google_id');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'metodo_autenticacion')) {
                    $table->string('metodo_autenticacion', 20)->default('CREDENCIALES')->after('avatar_url');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (Schema::hasColumn('cuentas_acceso', 'google_id')) {
                    $table->dropColumn('google_id');
                }
                if (Schema::hasColumn('cuentas_acceso', 'avatar_url')) {
                    $table->dropColumn('avatar_url');
                }
                if (Schema::hasColumn('cuentas_acceso', 'metodo_autenticacion')) {
                    $table->dropColumn('metodo_autenticacion');
                }
            });
        }

        if (Schema::hasTable('roles')) {
            DB::table('roles')->whereIn('codigo_rol', ['DPTO_PLAN', 'DPTO_VINC', 'DPTO_ACAD'])->delete();
        }
    }
};
