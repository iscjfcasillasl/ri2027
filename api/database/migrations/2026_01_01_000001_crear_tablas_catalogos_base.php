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
        // 1. generos
        if (!Schema::hasTable('generos')) {
            Schema::create('generos', function (Blueprint $table) {
                $table->char('codigo_genero', 1)->primary();
                $table->string('nombre', 50);
            });
        }

        // 2. roles
        if (!Schema::hasTable('roles')) {
            Schema::create('roles', function (Blueprint $table) {
                $table->string('codigo_rol', 20)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }

        // 3. subsistemas
        if (!Schema::hasTable('subsistemas')) {
            Schema::create('subsistemas', function (Blueprint $table) {
                $table->string('codigo_subsistema', 50)->primary();
                $table->string('nombre', 150);
                $table->string('siglas', 30);
                $table->boolean('activo')->default(true);
            });
        }

        // 4. estados_historial
        if (!Schema::hasTable('estados_historial')) {
            Schema::create('estados_historial', function (Blueprint $table) {
                $table->string('codigo_estado', 10)->primary();
                $table->string('nombre', 50);
            });
        }

        // 5. estados_examen
        if (!Schema::hasTable('estados_examen')) {
            Schema::create('estados_examen', function (Blueprint $table) {
                $table->string('codigo_estado', 15)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }

        // 6. estados_inscripcion
        if (!Schema::hasTable('estados_inscripcion')) {
            Schema::create('estados_inscripcion', function (Blueprint $table) {
                $table->string('codigo_estado', 15)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }

        // 7. estados_reactivo
        if (!Schema::hasTable('estados_reactivo')) {
            Schema::create('estados_reactivo', function (Blueprint $table) {
                $table->string('codigo_estado', 15)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }

        // 8. tipos_pregunta
        if (!Schema::hasTable('tipos_pregunta')) {
            Schema::create('tipos_pregunta', function (Blueprint $table) {
                $table->string('codigo_tipo', 20)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }

        // 9. tipos_premio
        if (!Schema::hasTable('tipos_premio')) {
            Schema::create('tipos_premio', function (Blueprint $table) {
                $table->string('codigo_tipo', 20)->primary();
                $table->string('nombre', 50);
                $table->string('descripcion', 255)->nullable();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tipos_premio');
        Schema::dropIfExists('tipos_pregunta');
        Schema::dropIfExists('estados_reactivo');
        Schema::dropIfExists('estados_inscripcion');
        Schema::dropIfExists('estados_examen');
        Schema::dropIfExists('estados_historial');
        Schema::dropIfExists('subsistemas');
        Schema::dropIfExists('roles');
        Schema::dropIfExists('generos');
    }
};
