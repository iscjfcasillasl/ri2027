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
        if (!Schema::hasTable('perfiles_color_convocatoria')) {
            Schema::create('perfiles_color_convocatoria', function (Blueprint $table) {
                // Clave primaria natural corta y descriptiva (Cero autoincrementales)
                $table->string('codigo_perfil_color', 40)->primary();

                // Convocatoria vinculada (opcional para paletas globales)
                $table->string('codigo_convocatoria', 20)->nullable();
                $table->string('nombre_perfil', 120);
                
                // Variables universales de color
                $table->string('color_primario', 10)->default('#11244d');       // Azul Marino Institucional
                $table->string('color_secundario', 10)->default('#1b396a');     // Azul Rey TecNM
                $table->string('color_acento', 10)->default('#0f766e');         // Verde Iguana / Teal ITNN
                $table->string('color_acento_hover', 10)->default('#0d9488');   // Teal Claro Hover
                $table->string('color_resalte', 10)->default('#f59e0b');        // Ámbar / Oro Convocatoria
                $table->string('color_fondo', 10)->default('#f4f6f9');          // Fondo Lienzo Claro
                $table->string('color_superficie', 10)->default('#ffffff');     // Fondo Tarjetas / Cards
                $table->string('color_texto', 10)->default('#0f172a');          // Texto Principal (Slate 900)
                $table->string('color_sidebar', 10)->default('#11244d');        // Fondo Menú Lateral
                
                // Indicador de activación (Cero ENUM)
                $table->boolean('es_activo')->default(true);

                $table->timestamp('created_at')->useCurrent();
                $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

                // Llaves foráneas e índices
                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade')
                    ->onDelete('set null');

                $table->index(['codigo_convocatoria', 'es_activo'], 'idx_paleta_convocatoria_activa');
            });

            // Sembrado inicial de perfiles de color oficiales
            DB::table('perfiles_color_convocatoria')->insertOrIgnore([
                [
                    'codigo_perfil_color' => 'PALETA_RETO_IGUANA_2027',
                    'codigo_convocatoria' => 'CONV2027',
                    'nombre_perfil' => 'Paleta Oficial Convocatoria Reto Iguana 2027',
                    'color_primario' => '#11244d',
                    'color_secundario' => '#1b396a',
                    'color_acento' => '#0f766e',
                    'color_acento_hover' => '#0d9488',
                    'color_resalte' => '#f59e0b',
                    'color_fondo' => '#f4f6f9',
                    'color_superficie' => '#ffffff',
                    'color_texto' => '#0f172a',
                    'color_sidebar' => '#11244d',
                    'es_activo' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'codigo_perfil_color' => 'PALETA_INSTITUCIONAL_TECNM',
                    'codigo_convocatoria' => null,
                    'nombre_perfil' => 'Identidad Institucional TecNM Clásica',
                    'color_primario' => '#1b396a',
                    'color_secundario' => '#0c2340',
                    'color_acento' => '#d97706',
                    'color_acento_hover' => '#b45309',
                    'color_resalte' => '#f59e0b',
                    'color_fondo' => '#f8fafc',
                    'color_superficie' => '#ffffff',
                    'color_texto' => '#0f172a',
                    'color_sidebar' => '#1b396a',
                    'es_activo' => 0,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            ]);
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('perfiles_color_convocatoria');
    }
};
