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
        // 1. geo_estados (id_estado VARCHAR(2))
        if (!Schema::hasTable('geo_estados')) {
            Schema::create('geo_estados', function (Blueprint $table) {
                $table->string('id_estado', 2)->primary();
                $table->string('nombre_estado', 100);
                $table->string('siglas', 10)->nullable();
            });
        }

        // 2. geo_municipios (id_municipio VARCHAR(5), id_estado VARCHAR(2))
        if (!Schema::hasTable('geo_municipios')) {
            Schema::create('geo_municipios', function (Blueprint $table) {
                $table->string('id_municipio', 5)->primary();
                $table->string('id_estado', 2)->index();
                $table->string('nombre_municipio', 100);

                $table->foreign('id_estado')
                    ->references('id_estado')
                    ->on('geo_estados')
                    ->onUpdate('cascade');
            });
        }

        // 3. geo_ciudades (id_ciudad VARCHAR(5), id_estado VARCHAR(2))
        if (!Schema::hasTable('geo_ciudades')) {
            Schema::create('geo_ciudades', function (Blueprint $table) {
                $table->string('id_ciudad', 5)->primary();
                $table->string('id_estado', 2)->index();
                $table->string('nombre_ciudad', 100);

                $table->foreign('id_estado')
                    ->references('id_estado')
                    ->on('geo_estados')
                    ->onUpdate('cascade');
            });
        }

        // 4. geo_tipos_asentamiento (id_tipo_asenta VARCHAR(2))
        if (!Schema::hasTable('geo_tipos_asentamiento')) {
            Schema::create('geo_tipos_asentamiento', function (Blueprint $table) {
                $table->string('id_tipo_asenta', 2)->primary();
                $table->string('nombre_tipo_asenta', 50);
            });
        }

        // 5. codigos_postales (id_cp VARCHAR(5), cp_oficial VARCHAR(5))
        if (!Schema::hasTable('codigos_postales')) {
            Schema::create('codigos_postales', function (Blueprint $table) {
                $table->string('id_cp', 5)->primary();
                $table->string('cp_oficial', 5)->index();
                $table->integer('oficina_cp')->nullable();
                $table->string('zona', 20)->nullable();
            });
        }

        // 6. asentamientos (id_asentamiento VARCHAR(5) [00001 - ZZZZZ])
        if (!Schema::hasTable('asentamientos')) {
            Schema::create('asentamientos', function (Blueprint $table) {
                $table->string('id_asentamiento', 5)->primary();
                $table->string('id_cp', 5)->index();
                $table->string('id_municipio', 5)->index();
                $table->string('id_ciudad', 5)->nullable()->index();
                $table->string('id_tipo_asenta', 2)->index();
                $table->string('nombre_asentamiento', 150);

                $table->foreign('id_cp')
                    ->references('id_cp')
                    ->on('codigos_postales')
                    ->onUpdate('cascade');

                $table->foreign('id_municipio')
                    ->references('id_municipio')
                    ->on('geo_municipios')
                    ->onUpdate('cascade');

                $table->foreign('id_ciudad')
                    ->references('id_ciudad')
                    ->on('geo_ciudades')
                    ->onUpdate('cascade');

                $table->foreign('id_tipo_asenta')
                    ->references('id_tipo_asenta')
                    ->on('geo_tipos_asentamiento')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('asentamientos');
        Schema::dropIfExists('codigos_postales');
        Schema::dropIfExists('geo_tipos_asentamiento');
        Schema::dropIfExists('geo_ciudades');
        Schema::dropIfExists('geo_municipios');
        Schema::dropIfExists('geo_estados');
    }
};
