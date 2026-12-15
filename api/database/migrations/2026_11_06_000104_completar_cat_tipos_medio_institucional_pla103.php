<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     * Inserta los tipos de medios institucionales faltantes en cat_tipos_medio_institucional
     * para permitir el almacenamiento de firma autógrafa digital, fondo hero y plantillas oficiales.
     */
    public function up(): void
    {
        if (Schema::hasTable('cat_tipos_medio_institucional')) {
            DB::table('cat_tipos_medio_institucional')->insertOrIgnore([
                ['cve_tipo_medio' => 'FIRMA_DIRECTOR',    'nombre_tipo' => 'Firma Autógrafa Digital de Dirección', 'es_activo' => 1],
                ['cve_tipo_medio' => 'FONDO_HERO',        'nombre_tipo' => 'Fondo Hero / Portada del Landing',     'es_activo' => 1],
                ['cve_tipo_medio' => 'LOGO_CONVOCATORIA', 'nombre_tipo' => 'Logotipo Oficial de Convocatoria',     'es_activo' => 1],
                ['cve_tipo_medio' => 'LOGO_TECNM',        'nombre_tipo' => 'Logotipo TecNM Institucional',         'es_activo' => 1],
                ['cve_tipo_medio' => 'LOGO_SEP',          'nombre_tipo' => 'Logotipo Secretaría de Educación',     'es_activo' => 1],
                ['cve_tipo_medio' => 'PLANTILLA_DIPLOMA', 'nombre_tipo' => 'Plantilla de Reconocimiento / Diploma','es_activo' => 1],
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('cat_tipos_medio_institucional')) {
            DB::table('cat_tipos_medio_institucional')
                ->whereIn('cve_tipo_medio', [
                    'FIRMA_DIRECTOR',
                    'FONDO_HERO',
                    'LOGO_CONVOCATORIA',
                    'LOGO_TECNM',
                    'LOGO_SEP',
                    'PLANTILLA_DIPLOMA',
                ])
                ->delete();
        }
    }
};
