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
        // 1. historial_alumnos_plantel
        if (!Schema::hasTable('historial_alumnos_plantel')) {
            Schema::create('historial_alumnos_plantel', function (Blueprint $table) {
                $table->char('curp', 18);
                $table->string('clave_plantel', 30);
                $table->date('fecha_inicio');
                $table->date('fecha_fin')->nullable();
                $table->string('codigo_estado', 10);
                $table->string('motivo_traslado', 255)->nullable();

                $table->primary(['curp', 'clave_plantel', 'fecha_inicio'], 'pk_historial_alumnos');

                $table->foreign('curp')
                    ->references('curp')
                    ->on('alumnos')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_historial')
                    ->onUpdate('cascade');
            });
        }

        // 2. historial_docentes_plantel
        if (!Schema::hasTable('historial_docentes_plantel')) {
            Schema::create('historial_docentes_plantel', function (Blueprint $table) {
                $table->char('curp', 18);
                $table->string('clave_plantel', 30);
                $table->date('fecha_inicio');
                $table->date('fecha_fin')->nullable();
                $table->string('codigo_estado', 10);

                $table->primary(['curp', 'clave_plantel', 'fecha_inicio'], 'pk_historial_docentes');

                $table->foreign('curp')
                    ->references('curp')
                    ->on('docentes')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_historial')
                    ->onUpdate('cascade');
            });
        }

        // 3. historial_directores_plantel
        if (!Schema::hasTable('historial_directores_plantel')) {
            Schema::create('historial_directores_plantel', function (Blueprint $table) {
                $table->char('curp', 18);
                $table->string('clave_plantel', 30);
                $table->date('fecha_inicio');
                $table->date('fecha_fin')->nullable();
                $table->string('codigo_estado', 10);
                $table->string('oficio_designacion', 100)->nullable();

                $table->primary(['curp', 'clave_plantel', 'fecha_inicio'], 'pk_historial_directores');

                $table->foreign('curp')
                    ->references('curp')
                    ->on('directores')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');

                $table->foreign('codigo_estado')
                    ->references('codigo_estado')
                    ->on('estados_historial')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_directores_plantel');
        Schema::dropIfExists('historial_docentes_plantel');
        Schema::dropIfExists('historial_alumnos_plantel');
    }
};
