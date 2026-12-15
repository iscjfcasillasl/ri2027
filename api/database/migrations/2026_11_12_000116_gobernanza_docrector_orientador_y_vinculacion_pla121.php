<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * PLA-121: Gobernanza Institucional según Documento Rector (Reto iguana mision instinto.pdf)
     * - Alta de Rol 'DOC_ORIENT' y Perfil 'PERFIL_ORIENTADOR_EMS'
     * - Asociación en perfil_roles
     */
    public function up(): void
    {
        // 1. Rol DOC_ORIENT si no existe
        if (!DB::table('roles')->where('codigo_rol', 'DOC_ORIENT')->exists()) {
            DB::table('roles')->insert([
                'codigo_rol' => 'DOC_ORIENT',
                'nombre' => 'Docente de Orientación Vocacional',
                'descripcion' => 'Docente responsable del acompañamiento vocacional y diagnóstico de los estudiantes del plantel EMS'
            ]);
        }

        // 2. Perfil PERFIL_ORIENTADOR_EMS si no existe
        if (!DB::table('cat_perfiles')->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')->exists()) {
            DB::table('cat_perfiles')->insert([
                'codigo_perfil' => 'PERFIL_ORIENTADOR_EMS',
                'nombre' => 'Orientador Vocacional EMS',
                'descripcion' => 'Perfil docente para consulta cualitativa y acompañamiento vocacional',
                'es_sistema' => 1,
                'activo' => 1,
                'fecha_registro' => now()
            ]);
        }

        // 3. Mapeo en perfil_roles
        if (!DB::table('perfil_roles')->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')->where('codigo_rol', 'DOC_ORIENT')->exists()) {
            DB::table('perfil_roles')->insert([
                'codigo_perfil' => 'PERFIL_ORIENTADOR_EMS',
                'codigo_rol' => 'DOC_ORIENT',
                'activo' => 1,
                'fecha_asignacion' => now()
            ]);
        }
    }

    public function down(): void
    {
        DB::table('perfil_roles')->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')->delete();
        DB::table('cat_perfiles')->where('codigo_perfil', 'PERFIL_ORIENTADOR_EMS')->delete();
        DB::table('roles')->where('codigo_rol', 'DOC_ORIENT')->delete();
    }
};
