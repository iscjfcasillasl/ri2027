<?php

declare(strict_types=1);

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
        // 1. Ampliar cuentas_acceso con token de confirmación y estado de activación
        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                if (!Schema::hasColumn('cuentas_acceso', 'token_activacion')) {
                    $table->string('token_activacion', 100)->nullable()->after('token_sesion_activa');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'fecha_expiracion_token')) {
                    $table->dateTime('fecha_expiracion_token')->nullable()->after('token_activacion');
                }
                if (!Schema::hasColumn('cuentas_acceso', 'cuenta_confirmada')) {
                    $table->boolean('cuenta_confirmada')->default(true)->after('fecha_expiracion_token');
                }
            });
        }

        // 2. Ampliar inscripciones con folio único de participante por evento
        if (Schema::hasTable('inscripciones')) {
            Schema::table('inscripciones', function (Blueprint $table) {
                if (!Schema::hasColumn('inscripciones', 'folio_participante_evento')) {
                    $table->string('folio_participante_evento', 50)->nullable()->after('folio_inscripcion');
                }
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('inscripciones')) {
            Schema::table('inscripciones', function (Blueprint $table) {
                if (Schema::hasColumn('inscripciones', 'folio_participante_evento')) {
                    $table->dropColumn('folio_participante_evento');
                }
            });
        }

        if (Schema::hasTable('cuentas_acceso')) {
            Schema::table('cuentas_acceso', function (Blueprint $table) {
                $columns = ['cuenta_confirmada', 'fecha_expiracion_token', 'token_activacion'];
                foreach ($columns as $col) {
                    if (Schema::hasColumn('cuentas_acceso', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
