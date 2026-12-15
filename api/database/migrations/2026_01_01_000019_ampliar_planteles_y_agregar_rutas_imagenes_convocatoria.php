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
        // 1. Ampliar tamaño de campos de planteles_medio_superior según catálogo oficial de escuelas
        Schema::table('planteles_medio_superior', function (Blueprint $table) {
            $table->string('nombre', 350)->change();
            $table->string('localidad', 255)->nullable()->change();
            $table->string('municipio', 150)->change();
        });

        // 2. Agregar columnas de rutas de imágenes a la entidad convocatorias
        Schema::table('convocatorias', function (Blueprint $table) {
            if (!Schema::hasColumn('convocatorias', 'ruta_banner')) {
                $table->string('ruta_banner', 255)->nullable()->after('lema');
            }
            if (!Schema::hasColumn('convocatorias', 'ruta_logotipo')) {
                $table->string('ruta_logotipo', 255)->nullable()->after('ruta_banner');
            }
            if (!Schema::hasColumn('convocatorias', 'ruta_logo_institucional')) {
                $table->string('ruta_logo_institucional', 255)->nullable()->after('ruta_logotipo');
            }
            if (!Schema::hasColumn('convocatorias', 'ruta_logo_tecnm')) {
                $table->string('ruta_logo_tecnm', 255)->nullable()->after('ruta_logo_institucional');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('convocatorias', function (Blueprint $table) {
            $table->dropColumn([
                'ruta_banner',
                'ruta_logotipo',
                'ruta_logo_institucional',
                'ruta_logo_tecnm',
            ]);
        });

        Schema::table('planteles_medio_superior', function (Blueprint $table) {
            $table->string('nombre', 200)->change();
            $table->string('localidad', 100)->nullable()->change();
            $table->string('municipio', 100)->change();
        });
    }
};
