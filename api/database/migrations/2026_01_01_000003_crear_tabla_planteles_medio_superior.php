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
        if (!Schema::hasTable('planteles_medio_superior')) {
            Schema::create('planteles_medio_superior', function (Blueprint $table) {
                $table->string('clave_plantel', 30)->primary();
                $table->string('codigo_subsistema', 50);
                $table->string('nombre', 200);
                $table->string('municipio', 100);
                $table->string('localidad', 100)->nullable();
                $table->string('entidad', 50)->default('Nayarit')->nullable();
                $table->string('codigo_postal', 5)->nullable();
                $table->boolean('activo')->default(true);

                $table->foreign('codigo_subsistema')
                    ->references('codigo_subsistema')
                    ->on('subsistemas')
                    ->onUpdate('cascade');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('planteles_medio_superior');
    }
};
