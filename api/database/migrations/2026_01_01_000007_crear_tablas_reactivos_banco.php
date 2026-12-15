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
        // 1. reactivos
        if (!Schema::hasTable('reactivos')) {
            Schema::create('reactivos', function (Blueprint $table) {
                $table->string('clave_reactivo', 25)->primary();
                $table->string('codigo_asignatura', 20);
                $table->char('curp_autor', 18);
                $table->string('clave_plantel_autor', 30);
                $table->string('codigo_subsistema_autor', 50);
                $table->text('planteamiento');
                $table->text('justificacion')->nullable();
                $table->tinyInteger('nivel_dificultad')->default(2);
                $table->string('codigo_tipo_pregunta', 20);
                $table->string('codigo_estado', 15);
                $table->timestamp('fecha_creacion')->useCurrent();
                $table->dateTime('fecha_aprobacion')->nullable();

                $table->foreign('codigo_asignatura')
                    ->references('codigo_asignatura')
                    ->on('asignaturas')
                    ->onUpdate('cascade');

                $table->foreign('curp_autor')
                    ->references('curp')
                    ->on('docentes')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel_autor')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_subsistema_autor')
                    ->references('codigo_subsistema')
                    ->on('subsistemas')
                    ->onUpdate('cascade');

                $table->foreign('codigo_tipo_pregunta')
                    ->references('codigo_tipo')
                    ->on('tipos_pregunta')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_reactivo')
                    ->onUpdate('cascade');
            });
        }

        // 2. opciones_respuesta
        if (!Schema::hasTable('opciones_respuesta')) {
            Schema::create('opciones_respuesta', function (Blueprint $table) {
                $table->string('clave_reactivo', 25);
                $table->char('letra_opcion', 1);
                $table->text('texto_opcion');
                $table->boolean('es_correcta')->default(false);

                $table->primary(['clave_reactivo', 'letra_opcion'], 'pk_opciones_respuesta');

                $table->foreign('clave_reactivo')
                    ->references('clave_reactivo')
                    ->on('reactivos')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 3. imagenes_justificacion
        if (!Schema::hasTable('imagenes_justificacion')) {
            Schema::create('imagenes_justificacion', function (Blueprint $table) {
                $table->string('id_imagen', 36)->primary();
                $table->string('clave_reactivo', 25);
                $table->string('ruta_archivo', 255);
                $table->tinyInteger('orden')->default(1);

                $table->foreign('clave_reactivo')
                    ->references('clave_reactivo')
                    ->on('reactivos')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 4. metricas_reactivos
        if (!Schema::hasTable('metricas_reactivos')) {
            Schema::create('metricas_reactivos', function (Blueprint $table) {
                $table->string('clave_reactivo', 25)->primary();
                $table->integer('total_aplicaciones')->default(0);
                $table->integer('total_aciertos')->default(0);
                $table->integer('total_errores')->default(0);
                $table->decimal('tasa_error', 5, 2)->default(0.00);
                $table->boolean('es_critico')->default(false);
                $table->timestamp('ultima_actualizacion')->useCurrent()->useCurrentOnUpdate();

                $table->foreign('clave_reactivo')
                    ->references('clave_reactivo')
                    ->on('reactivos')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('metricas_reactivos');
        Schema::dropIfExists('imagenes_justificacion');
        Schema::dropIfExists('opciones_respuesta');
        Schema::dropIfExists('reactivos');
    }
};
