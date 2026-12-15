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
        // 1. Agregar calle y números a la entidad personas para domicilio completo
        Schema::table('personas', function (Blueprint $table) {
            if (!Schema::hasColumn('personas', 'calle')) {
                $table->string('calle', 150)->nullable()->after('id_asentamiento');
            }
            if (!Schema::hasColumn('personas', 'numero_exterior')) {
                $table->string('numero_exterior', 20)->nullable()->after('calle');
            }
            if (!Schema::hasColumn('personas', 'numero_interior')) {
                $table->string('numero_interior', 20)->nullable()->after('numero_exterior');
            }
        });

        // 2. Agregar código MFA temporal enviado por correo y su expiración a cuentas_acceso
        Schema::table('cuentas_acceso', function (Blueprint $table) {
            if (!Schema::hasColumn('cuentas_acceso', 'codigo_mfa_correo')) {
                $table->string('codigo_mfa_correo', 10)->nullable()->after('mfa_activo');
            }
            if (!Schema::hasColumn('cuentas_acceso', 'fecha_expiracion_mfa_correo')) {
                $table->dateTime('fecha_expiracion_mfa_correo')->nullable()->after('codigo_mfa_correo');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('personas', function (Blueprint $table) {
            $table->dropColumn(['calle', 'numero_exterior', 'numero_interior']);
        });

        Schema::table('cuentas_acceso', function (Blueprint $table) {
            $table->dropColumn(['codigo_mfa_correo', 'fecha_expiracion_mfa_correo']);
        });
    }
};
