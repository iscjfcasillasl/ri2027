<?php

declare(strict_types=1);

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class AsignarContrasenasCanonicasCommand extends Command
{
    protected $signature = 'retoiguana:contrasenas-canonicas {--password=Ret01gu@na2027 : Contraseña institucional a hashear con Bcrypt} {--incluir-superadmin : Incluir también la cuenta superadministradora}';

    protected $description = 'Asigna contraseñas seguras (Bcrypt) mediante procedimiento almacenado a las cuentas canónicas del ITNN para pruebas y operación.';

    public function handle(): int
    {
        $password = (string) $this->option('password');
        if (strlen($password) < 8) {
            $this->error('La contraseña debe tener al menos 8 caracteres.');
            return self::FAILURE;
        }

        $hash = Hash::make($password);
        $correos = [
            'direccion@nortenayarit.tecnm.mx',
            'subdireccion.academica@nortenayarit.tecnm.mx',
            'subdireccion.planeacion@nortenayarit.tecnm.mx',
            'administrativa@nortenayarit.tecnm.mx',
            'vinculacion@nortenayarit.tecnm.mx',
            'planeacion@nortenayarit.tecnm.mx',
            'academico@nortenayarit.tecnm.mx',
            'ddep@nortenayarit.tecnm.mx',
            'd.ppp@nortenayarit.tecnm.mx',
            'escolares@nortenayarit.tecnm.mx',
            'ingenierias@nortenayarit.tecnm.mx',
            'recursos.financieros@nortenayarit.tecnm.mx',
            'recursos.humanos@nortenayarit.tecnm.mx',
            'recursos.materiales@nortenayarit.tecnm.mx',
            'ev.cb@nortenayarit.tecnm.mx',
            'director.cbta@nortenayarit.tecnm.mx',
            'carlos.evaluador@cecyten.edu.mx',
        ];

        if ($this->option('incluir-superadmin')) {
            $correos[] = 'retoiguana@nortenayarit.tecnm.mx';
        }

        foreach ($correos as $correo) {
            DB::statement('CALL sp_asignar_contrasena_cuenta_canonica(?, ?)', [$correo, $hash]);
            $this->line("Actualizada: {$correo}");
        }

        $this->info('Contraseñas canónicas actualizadas correctamente con hash Bcrypt.');
        return self::SUCCESS;
    }
}
