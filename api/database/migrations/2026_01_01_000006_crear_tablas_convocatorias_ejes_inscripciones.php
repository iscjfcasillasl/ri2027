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
        // 1. convocatorias
        if (!Schema::hasTable('convocatorias')) {
            Schema::create('convocatorias', function (Blueprint $table) {
                $table->string('codigo_convocatoria', 20)->primary();
                $table->string('nombre', 150);
                $table->smallInteger('anio');
                $table->date('fecha_inicio_inscripcion');
                $table->date('fecha_cierre_inscripcion');
                $table->date('fecha_evento');
                $table->boolean('activo')->default(true);
            });
        }

        // 2. fases_convocatoria
        if (!Schema::hasTable('fases_convocatoria')) {
            Schema::create('fases_convocatoria', function (Blueprint $table) {
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_fase', 20);
                $table->dateTime('fecha_inicio');
                $table->dateTime('fecha_fin');
                $table->boolean('activa')->default(false);

                $table->primary(['codigo_convocatoria', 'codigo_fase'], 'pk_fases_convocatoria');

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');
            });
        }

        // 3. ejes_conocimiento
        if (!Schema::hasTable('ejes_conocimiento')) {
            Schema::create('ejes_conocimiento', function (Blueprint $table) {
                $table->string('codigo_eje', 20)->primary();
                $table->string('nombre', 100);
                $table->string('descripcion', 255)->nullable();
                $table->boolean('activo')->default(true);
            });
        }

        // 4. asignaturas
        if (!Schema::hasTable('asignaturas')) {
            Schema::create('asignaturas', function (Blueprint $table) {
                $table->string('codigo_asignatura', 20)->primary();
                $table->string('codigo_eje', 20);
                $table->string('nombre', 100);
                $table->decimal('ponderacion_defecto', 5, 2)->default(1.00);

                $table->foreign('codigo_eje')
                    ->references('codigo_eje')
                    ->on('ejes_conocimiento')
                    ->onUpdate('cascade');
            });
        }

        // 5. inscripciones
        if (!Schema::hasTable('inscripciones')) {
            Schema::create('inscripciones', function (Blueprint $table) {
                $table->string('folio_inscripcion', 25)->primary();
                $table->char('curp_alumno', 18);
                $table->string('clave_plantel', 30);
                $table->string('codigo_convocatoria', 20);
                $table->timestamp('fecha_inscripcion')->useCurrent();
                $table->string('codigo_estado', 15);

                $table->foreign('curp_alumno')
                    ->references('curp')
                    ->on('alumnos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_inscripcion')
                    ->onUpdate('cascade');
            });
        }

        // 6. inscripciones_ejes
        if (!Schema::hasTable('inscripciones_ejes')) {
            Schema::create('inscripciones_ejes', function (Blueprint $table) {
                $table->string('folio_inscripcion', 25);
                $table->string('codigo_eje', 20);
                $table->char('curp_docente_asesor', 18)->nullable();

                $table->primary(['folio_inscripcion', 'codigo_eje'], 'pk_inscripciones_ejes');

                $table->foreign('folio_inscripcion')
                    ->references('folio_inscripcion')
                    ->on('inscripciones')
                    ->onDelete('cascade')
                    ->onUpdate('cascade');

                $table->foreign('codigo_eje')
                    ->references('codigo_eje')
                    ->on('ejes_conocimiento')
                    ->onUpdate('cascade');

                $table->foreign('curp_docente_asesor')
                    ->references('curp')
                    ->on('docentes')
                    ->onDelete('set null')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('inscripciones_ejes');
        Schema::dropIfExists('inscripciones');
        Schema::dropIfExists('asignaturas');
        Schema::dropIfExists('ejes_conocimiento');
        Schema::dropIfExists('fases_convocatoria');
        Schema::dropIfExists('convocatorias');
    }
};
