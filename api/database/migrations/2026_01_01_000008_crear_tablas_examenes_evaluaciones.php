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
        // 1. examenes
        if (!Schema::hasTable('examenes')) {
            Schema::create('examenes', function (Blueprint $table) {
                $table->string('folio_examen', 30)->primary();
                $table->string('folio_inscripcion', 25);
                $table->string('codigo_eje', 20);
                $table->char('curp_alumno', 18);
                $table->string('clave_plantel_alumno', 30);
                $table->string('codigo_subsistema_alumno', 50);
                $table->dateTime('fecha_programada');
                $table->dateTime('fecha_inicio')->nullable();
                $table->dateTime('fecha_finalizacion')->nullable();
                $table->smallInteger('duracion_minutos')->default(90);
                $table->tinyInteger('total_reactivos')->default(30);
                $table->decimal('calificacion_obtenida', 5, 2)->nullable();
                $table->string('codigo_estado', 15);

                $table->foreign('folio_inscripcion')
                    ->references('folio_inscripcion')
                    ->on('inscripciones')
                    ->onUpdate('cascade');

                $table->foreign('codigo_eje')
                    ->references('codigo_eje')
                    ->on('ejes_conocimiento')
                    ->onUpdate('cascade');

                $table->foreign('curp_alumno')
                    ->references('curp')
                    ->on('alumnos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel_alumno')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_subsistema_alumno')
                    ->references('codigo_subsistema')
                    ->on('subsistemas')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_examen')
                    ->onUpdate('cascade');
            });
        }

        // 2. examenes_reactivos
        if (!Schema::hasTable('examenes_reactivos')) {
            Schema::create('examenes_reactivos', function (Blueprint $table) {
                $table->string('folio_examen', 30);
                $table->string('clave_reactivo', 25);
                $table->smallInteger('orden_presentacion');

                $table->primary(['folio_examen', 'clave_reactivo'], 'pk_examenes_reactivos');

                $table->foreign('folio_examen')
                    ->references('folio_examen')
                    ->on('examenes')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('clave_reactivo')
                    ->references('clave_reactivo')
                    ->on('reactivos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');
            });
        }

        // 3. respuestas_alumnos
        if (!Schema::hasTable('respuestas_alumnos')) {
            Schema::create('respuestas_alumnos', function (Blueprint $table) {
                $table->string('folio_examen', 30);
                $table->string('clave_reactivo', 25);
                $table->char('letra_opcion_seleccionada', 1)->nullable();
                $table->boolean('es_correcta')->default(false);
                $table->smallInteger('tiempo_respuesta_segundos')->nullable();
                $table->timestamp('fecha_registro')->useCurrent();

                $table->primary(['folio_examen', 'clave_reactivo'], 'pk_respuestas_alumnos');

                $table->foreign('folio_examen')
                    ->references('folio_examen')
                    ->on('examenes')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('clave_reactivo')
                    ->references('clave_reactivo')
                    ->on('reactivos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');
            });
        }

        // 4. finalistas
        if (!Schema::hasTable('finalistas')) {
            Schema::create('finalistas', function (Blueprint $table) {
                $table->string('folio_inscripcion', 25);
                $table->string('codigo_eje', 20);
                $table->tinyInteger('lugar_obtenido');
                $table->decimal('puntaje_final', 5, 2);

                $table->primary(['folio_inscripcion', 'codigo_eje'], 'pk_finalistas');

                $table->foreign('folio_inscripcion')
                    ->references('folio_inscripcion')
                    ->on('inscripciones')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('codigo_eje')
                    ->references('codigo_eje')
                    ->on('ejes_conocimiento')
                    ->onUpdate('cascade');
            });
        }

        // 5. premios_asignados
        if (!Schema::hasTable('premios_asignados')) {
            Schema::create('premios_asignados', function (Blueprint $table) {
                $table->string('folio_inscripcion', 25);
                $table->string('codigo_eje', 20);
                $table->string('codigo_tipo_premio', 20);
                $table->string('descripcion', 255)->nullable();

                $table->primary(['folio_inscripcion', 'codigo_eje', 'codigo_tipo_premio'], 'pk_premios_asignados');

                $table->foreign('folio_inscripcion')
                    ->references('folio_inscripcion')
                    ->on('inscripciones')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('codigo_eje')
                    ->references('codigo_eje')
                    ->on('ejes_conocimiento')
                    ->onUpdate('cascade');

                $table->foreign('codigo_tipo_premio')
                    ->references('codigo_tipo')
                    ->on('tipos_premio')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('premios_asignados');
        Schema::dropIfExists('finalistas');
        Schema::dropIfExists('respuestas_alumnos');
        Schema::dropIfExists('examenes_reactivos');
        Schema::dropIfExists('examenes');
    }
};
