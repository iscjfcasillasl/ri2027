<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

return new class extends Migration
{
    /**
     * Run the migrations.
     * PLA-138: Garantizar hash de acceso para retoiguana@nortenayarit.tecnm.mx (RetoIguana2027@ITNN)
     * y alinear cuenta canónica SUPER_ADMIN.
     */
    public function up(): void
    {
        $curpCanonico = 'ITNN000101HNNSAD00';
        $correoCanonico = 'retoiguana@nortenayarit.tecnm.mx';
        $hashBcrypt = Hash::make('RetoIguana2027@ITNN');

        // 1. Asegurar que la persona existe y tiene correo institucional correcto
        DB::statement("
            INSERT INTO personas (
                curp, nombre, primer_apellido, segundo_apellido,
                codigo_genero, fecha_nacimiento, correo_electronico, telefono
            ) VALUES (
                ?, 'COORDINACION GENERAL', 'RETO IGUANA', 'ITNN',
                'M', '1985-01-01', ?, '3192330441'
            )
            ON DUPLICATE KEY UPDATE
                correo_electronico = VALUES(correo_electronico)
        ", [$curpCanonico, $correoCanonico]);

        // 2. Asegurar que la cuenta de acceso tenga el hash actualizado y rol SUPER_ADMIN
        DB::statement("
            INSERT INTO cuentas_acceso (
                curp, correo_acceso, contrasena_hash, codigo_rol, rol_activo,
                cuenta_confirmada, activo, es_canonico, metodo_autenticacion
            ) VALUES (
                ?, ?, ?, 'SUPER_ADMIN', 'SUPER_ADMIN', 1, 1, 1, 'CREDENCIALES'
            )
            ON DUPLICATE KEY UPDATE
                correo_acceso = VALUES(correo_acceso),
                contrasena_hash = VALUES(contrasena_hash),
                codigo_rol = 'SUPER_ADMIN',
                rol_activo = 'SUPER_ADMIN',
                cuenta_confirmada = 1,
                activo = 1,
                es_canonico = 1
        ", [$curpCanonico, $correoCanonico, $hashBcrypt]);

        // 3. Asegurar asignación en usuario_roles
        DB::statement("
            INSERT INTO usuario_roles (
                curp, codigo_rol, es_principal, es_canonico, activo, asignado_por_curp, fecha_asignacion
            ) VALUES (
                ?, 'SUPER_ADMIN', 1, 1, 1, 'ADMI010101HNNSXX01', NOW()
            )
            ON DUPLICATE KEY UPDATE
                es_principal = 1,
                es_canonico = 1,
                activo = 1
        ", [$curpCanonico]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        // No revertir el usuario maestro institucional
    }
};
