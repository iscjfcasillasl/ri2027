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
        // 1. Vincular personas con asentamientos (clave alfanumérica [00001 - ZZZZZ])
        Schema::table('personas', function (Blueprint $table) {
            if (!Schema::hasColumn('personas', 'id_asentamiento')) {
                $table->string('id_asentamiento', 5)->nullable()->after('codigo_postal');

                $table->foreign('id_asentamiento')
                    ->references('id_asentamiento')
                    ->on('asentamientos')
                    ->onUpdate('cascade')
                    ->nullOnDelete();
            }
        });

        // 2. Vincular planteles_medio_superior con asentamientos (clave alfanumérica [00001 - ZZZZZ])
        Schema::table('planteles_medio_superior', function (Blueprint $table) {
            if (!Schema::hasColumn('planteles_medio_superior', 'id_asentamiento')) {
                $table->string('id_asentamiento', 5)->nullable()->after('codigo_postal');

                $table->foreign('id_asentamiento')
                    ->references('id_asentamiento')
                    ->on('asentamientos')
                    ->onUpdate('cascade')
                    ->nullOnDelete();
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('planteles_medio_superior', function (Blueprint $table) {
            if (Schema::hasColumn('planteles_medio_superior', 'id_asentamiento')) {
                $table->dropForeign(['id_asentamiento']);
                $table->dropColumn('id_asentamiento');
            }
        });

        Schema::table('personas', function (Blueprint $table) {
            if (Schema::hasColumn('personas', 'id_asentamiento')) {
                $table->dropForeign(['id_asentamiento']);
                $table->dropColumn('id_asentamiento');
            }
        });
    }
};
