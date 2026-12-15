<?php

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
        // 1. tipos_test_psicometrico
        if (!Schema::hasTable('tipos_test_psicometrico')) {
            Schema::create('tipos_test_psicometrico', function (Blueprint $table) {
                $table->string('codigo_tipo', 20)->primary();
                $table->string('nombre', 100);
                $table->string('descripcion', 255)->nullable();
                $table->boolean('es_opcional')->default(false);
            });
        }

        // 2. areas_vocacionales (Modelo RIASEC estandarizado, neutral y balanceado)
        if (!Schema::hasTable('areas_vocacionales')) {
            Schema::create('areas_vocacionales', function (Blueprint $table) {
                $table->string('codigo_area', 20)->primary();
                $table->string('nombre', 100);
                $table->text('descripcion')->nullable();
                $table->text('perfil_ocupacional_general')->nullable();
            });
        }

        // 3. reactivos_psicometricos
        if (!Schema::hasTable('reactivos_psicometricos')) {
            Schema::create('reactivos_psicometricos', function (Blueprint $table) {
                $table->string('clave_reactivo_psi', 25)->primary();
                $table->string('codigo_tipo', 20);
                $table->string('codigo_area', 20)->nullable();
                $table->text('planteamiento');
                $table->string('instrucciones', 255)->nullable();
                $table->smallInteger('orden')->default(1);
                $table->boolean('activo')->default(true);

                $table->foreign('codigo_tipo')
                    ->references('codigo_tipo')
                    ->on('tipos_test_psicometrico')
                    ->onUpdate('cascade');

                $table->foreign('codigo_area')
                    ->references('codigo_area')
                    ->on('areas_vocacionales')
                    ->onUpdate('cascade');
            });
        }

        // 4. opciones_psicometricas
        if (!Schema::hasTable('opciones_psicometricas')) {
            Schema::create('opciones_psicometricas', function (Blueprint $table) {
                $table->string('clave_reactivo_psi', 25);
                $table->char('letra_opcion', 1);
                $table->text('texto_opcion');
                $table->boolean('es_correcta')->default(false);
                $table->tinyInteger('valor_ponderacion')->default(1);

                $table->primary(['clave_reactivo_psi', 'letra_opcion'], 'pk_opciones_psicometricas');

                $table->foreign('clave_reactivo_psi')
                    ->references('clave_reactivo_psi')
                    ->on('reactivos_psicometricos')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 5. evaluaciones_aspirantes
        if (!Schema::hasTable('evaluaciones_aspirantes')) {
            Schema::create('evaluaciones_aspirantes', function (Blueprint $table) {
                $table->string('folio_evaluacion_psi', 35)->primary();
                $table->char('curp_alumno', 18);
                $table->string('codigo_tipo', 20);
                $table->string('folio_inscripcion', 25)->nullable();
                $table->decimal('puntaje_obtenido', 5, 2)->nullable();
                $table->decimal('percentil_estimado', 5, 2)->nullable();
                $table->string('perfil_resultante', 150)->nullable();
                $table->string('codigo_area_primaria', 20)->nullable();
                $table->string('codigo_area_secundaria', 20)->nullable();
                $table->dateTime('fecha_inicio');
                $table->dateTime('fecha_finalizacion')->nullable();
                $table->string('codigo_estado', 15)->default('COMPLETADA');

                $table->foreign('curp_alumno')
                    ->references('curp')
                    ->on('alumnos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('codigo_tipo')
                    ->references('codigo_tipo')
                    ->on('tipos_test_psicometrico')
                    ->onUpdate('cascade');

                $table->foreign('folio_inscripcion')
                    ->references('folio_inscripcion')
                    ->on('inscripciones')
                    ->onDelete('set null')
                    ->onUpdate('cascade');

                $table->foreign('codigo_area_primaria')
                    ->references('codigo_area')
                    ->on('areas_vocacionales')
                    ->onUpdate('cascade');

                $table->foreign('codigo_area_secundaria')
                    ->references('codigo_area')
                    ->on('areas_vocacionales')
                    ->onUpdate('cascade');
            });
        }

        // 6. respuestas_aspirantes_psi
        if (!Schema::hasTable('respuestas_aspirantes_psi')) {
            Schema::create('respuestas_aspirantes_psi', function (Blueprint $table) {
                $table->string('folio_evaluacion_psi', 35);
                $table->string('clave_reactivo_psi', 25);
                $table->char('letra_opcion_seleccionada', 1);
                $table->tinyInteger('puntaje_asignado')->default(0);
                $table->timestamp('fecha_registro')->useCurrent();

                $table->primary(['folio_evaluacion_psi', 'clave_reactivo_psi'], 'pk_respuestas_aspirantes_psi');

                $table->foreign('folio_evaluacion_psi')
                    ->references('folio_evaluacion_psi')
                    ->on('evaluaciones_aspirantes')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('clave_reactivo_psi')
                    ->references('clave_reactivo_psi')
                    ->on('reactivos_psicometricos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('respuestas_aspirantes_psi');
        Schema::dropIfExists('evaluaciones_aspirantes');
        Schema::dropIfExists('opciones_psicometricas');
        Schema::dropIfExists('reactivos_psicometricos');
        Schema::dropIfExists('areas_vocacionales');
        Schema::dropIfExists('tipos_test_psicometrico');
    }
};
