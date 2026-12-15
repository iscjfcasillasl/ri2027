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
        // 1. personas
        if (!Schema::hasTable('personas')) {
            Schema::create('personas', function (Blueprint $table) {
                $table->char('curp', 18)->primary();
                $table->string('nombre', 100);
                $table->string('primer_apellido', 100);
                $table->string('segundo_apellido', 100)->nullable();
                $table->char('codigo_genero', 1)->nullable();
                $table->date('fecha_nacimiento')->nullable();
                $table->string('telefono', 20)->nullable();
                $table->string('correo_electronico', 150)->nullable();
                $table->string('codigo_postal', 5)->nullable();
                $table->timestamp('fecha_registro')->useCurrent();

                $table->foreign('codigo_genero')
                    ->references('codigo_genero')
                    ->on('generos')
                    ->onUpdate('cascade');
            });
        }

        // 2. cuentas_acceso
        if (!Schema::hasTable('cuentas_acceso')) {
            Schema::create('cuentas_acceso', function (Blueprint $table) {
                $table->char('curp', 18)->primary();
                $table->string('correo_acceso', 150)->unique();
                $table->string('contrasena_hash', 255);
                $table->string('codigo_rol', 20);
                $table->boolean('activo')->default(true);
                $table->dateTime('ultimo_acceso')->nullable();
                $table->timestamp('fecha_creacion')->useCurrent();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('personas')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('codigo_rol')
                    ->references('codigo_rol')
                    ->on('roles')
                    ->onUpdate('cascade');
            });
        }

        // 3. alumnos
        if (!Schema::hasTable('alumnos')) {
            Schema::create('alumnos', function (Blueprint $table) {
                $table->char('curp', 18)->primary();
                $table->string('numero_control_ems', 50)->nullable();
                $table->tinyInteger('semestre')->default(6);
                $table->decimal('promedio_general', 4, 2)->nullable();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('personas')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');
            });
        }

        // 4. docentes
        if (!Schema::hasTable('docentes')) {
            Schema::create('docentes', function (Blueprint $table) {
                $table->char('curp', 18)->primary();
                $table->string('clave_plantel_adscripcion', 30)->nullable();
                $table->string('cedula_profesional', 30)->nullable();
                $table->string('especialidad', 100)->nullable();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('personas')
                    ->onDelete('restrict')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel_adscripcion')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');
            });
        }

        // 5. directores
        if (!Schema::hasTable('directores')) {
            Schema::create('directores', function (Blueprint $table) {
                $table->char('curp', 18)->primary();
                $table->string('telefono_oficina', 20)->nullable();
                $table->string('correo_institucional', 150)->nullable();

                $table->foreign('curp')
                    ->references('curp')
                    ->on('personas')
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
        Schema::dropIfExists('directores');
        Schema::dropIfExists('docentes');
        Schema::dropIfExists('alumnos');
        Schema::dropIfExists('cuentas_acceso');
        Schema::dropIfExists('personas');
    }
};
