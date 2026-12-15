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
        // 1. Columnas en cat_subsistemas: ruta_logotipo y tipo_sostenimiento
        if (Schema::hasTable('cat_subsistemas')) {
            Schema::table('cat_subsistemas', function (Blueprint $table) {
                if (!Schema::hasColumn('cat_subsistemas', 'ruta_logotipo')) {
                    $table->string('ruta_logotipo', 255)->nullable()->after('siglas');
                }
                if (!Schema::hasColumn('cat_subsistemas', 'tipo_sostenimiento')) {
                    $table->string('tipo_sostenimiento', 20)->default('PUBLICO')->after('ruta_logotipo');
                }
            });

            // Actualizar subsistemas particulares
            DB::table('cat_subsistemas')
                ->whereIn('cve_subsistema', ['PARTICULAR', 'BACHPART'])
                ->update(['tipo_sostenimiento' => 'PRIVADO']);
        }

        // 2. Columnas en planteles_medio_superior: participa_evento y tipo_sostenimiento
        if (Schema::hasTable('planteles_medio_superior')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                if (!Schema::hasColumn('planteles_medio_superior', 'participa_evento')) {
                    $table->boolean('participa_evento')->default(true)->after('activo');
                }
                if (!Schema::hasColumn('planteles_medio_superior', 'tipo_sostenimiento')) {
                    $table->string('tipo_sostenimiento', 20)->default('PUBLICO')->after('participa_evento');
                }
            });

            // Asignar tipo_sostenimiento según clave CCT (carácter 3: 'P' = PRIVADO, 'D'/'E' = PUBLICO)
            DB::statement("
                UPDATE planteles_medio_superior 
                SET tipo_sostenimiento = CASE 
                    WHEN SUBSTRING(clave_plantel, 3, 1) = 'P' THEN 'PRIVADO'
                    WHEN codigo_subsistema IN ('PARTICULAR', 'BACHPART') THEN 'PRIVADO'
                    ELSE 'PUBLICO'
                END
                WHERE tipo_sostenimiento IS NULL OR tipo_sostenimiento = 'PUBLICO'
            ");

            // Marcar por defecto que todos los planteles de Nayarit participan en la olimpiada Reto Iguana
            DB::statement("
                UPDATE planteles_medio_superior
                SET participa_evento = 1
                WHERE entidad LIKE '%NAYARIT%' OR entidad LIKE '%Nayarit%' OR SUBSTRING(clave_plantel, 1, 2) = '18'
            ");
        }

        // 3. Extensión en planteles_configuracion si faltan campos de director o logotipo
        if (Schema::hasTable('planteles_configuracion')) {
            Schema::table('planteles_configuracion', function (Blueprint $table) {
                if (!Schema::hasColumn('planteles_configuracion', 'nombre_director_manual')) {
                    $table->string('nombre_director_manual', 180)->nullable()->after('curp_director_actual');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('planteles_configuracion')) {
            Schema::table('planteles_configuracion', function (Blueprint $table) {
                if (Schema::hasColumn('planteles_configuracion', 'nombre_director_manual')) {
                    $table->dropColumn('nombre_director_manual');
                }
            });
        }

        if (Schema::hasTable('planteles_medio_superior')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) {
                if (Schema::hasColumn('planteles_medio_superior', 'tipo_sostenimiento')) {
                    $table->dropColumn('tipo_sostenimiento');
                }
                if (Schema::hasColumn('planteles_medio_superior', 'participa_evento')) {
                    $table->dropColumn('participa_evento');
                }
            });
        }

        if (Schema::hasTable('cat_subsistemas')) {
            Schema::table('cat_subsistemas', function (Blueprint $table) {
                if (Schema::hasColumn('cat_subsistemas', 'tipo_sostenimiento')) {
                    $table->dropColumn('tipo_sostenimiento');
                }
                if (Schema::hasColumn('cat_subsistemas', 'ruta_logotipo')) {
                    $table->dropColumn('ruta_logotipo');
                }
            });
        }
    }
};
