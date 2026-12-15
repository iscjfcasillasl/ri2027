<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Models\Persona;
use App\Models\User;
use App\Services\SeguridadMfaService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class CrearSuperAdminCommand extends Command
{
    protected $signature = 'retoiguana:crear-super-admin
                            {--password= : Contraseña personalizada}
                            {--secret= : Secreto TOTP Base32 personalizado}';

    protected $description = 'Crea o actualiza la cuenta Super Admin oficial (admin_service@nortenayarit.tecnm.mx) con MFA';

    public function handle(SeguridadMfaService $mfaService): int
    {
        $curpAdmin = 'ADMI010101HNNSXX01';
        $correoAdmin = 'admin_service@nortenayarit.tecnm.mx';
        $passwordPlano = $this->option('password') ?: 'Macm1979@Ana';
        $secretoTotp = $this->option('secret') ?: 'JBSWY3DPEHPK3PXP'; // Base32 RFC 6238
        $codigoRecuperacionPlano = 'REC-2026-IGUANA-ADM';

        $this->info("Aprovisionando Super Administrador Reto Iguana...");

        // Aprovisionamiento atómico integral por Stored Procedure 5FN
        $userExiste = DB::table('vw_cuentas_acceso_identidad')->where('curp', $curpAdmin)->exists();
        $cambiarContrasena = ! $userExiste || $this->option('password') !== null;
        $passwordHash = Hash::make($passwordPlano);
        $recuperacionHash = Hash::make($codigoRecuperacionPlano);

        DB::statement('CALL sp_aprovisionar_super_admin(?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $curpAdmin,
            'ADMINISTRADOR',
            'TECNM',
            'CAMPUS NORTE',
            $correoAdmin,
            $passwordHash,
            $secretoTotp,
            $recuperacionHash,
            $cambiarContrasena ? 1 : 0,
        ]);

        $uriTotp = $mfaService->generarUriTotp($correoAdmin, $secretoTotp);
        $codigoActual = $mfaService->calcularCodigoTotp($secretoTotp);

        $this->newLine();
        $this->info("✅ Super Administrador aprovisionado exitosamente:");
        $this->table(
            ['Parámetro', 'Valor Configurado'],
            [
                ['CURP Central', $curpAdmin],
                ['Correo Acceso', $correoAdmin],
                ['Rol Institucional', 'ADM (Administrador General)'],
                ['Contraseña', $cambiarContrasena ? ($nuevaCuenta ? 'Inicial establecida' : 'Actualizada') : 'Conservada (sin cambios)'],
                ['MFA Activo', 'SÍ (TOTP RFC 6238)'],
                ['Secreto TOTP (Base32)', $secretoTotp],
                ['Código TOTP Actual', $codigoActual],
                ['Código de Recuperación', $codigoRecuperacionPlano],
                ['URI de Vinculación', $uriTotp],
            ]
        );

        return self::SUCCESS;
    }
}
