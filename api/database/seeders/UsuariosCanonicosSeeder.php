<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UsuariosCanonicosSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = Carbon::now();

        // Lista de perfiles canónicos aprobados para Reto Iguana ITNN
        $perfiles = [
            // 1. Super Administrador General
            [
                'persona' => [
                    'curp' => 'ADMI010101HNNSXX01',
                    'nombre' => 'Super',
                    'primer_apellido' => 'Administrador',
                    'segundo_apellido' => 'General',
                    'correo_electronico' => 'admin_service@nortenayarit.tecnm.mx',
                    'telefono' => '3111234567',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1985-05-15',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'ADMI010101HNNSXX01',
                    'correo_acceso' => 'admin_service@nortenayarit.tecnm.mx',
                    'google_id' => 'google_superadmin_itnn_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Admin+ITNN&background=0F766E&color=fff',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Admin#2027!'),
                    'codigo_rol' => 'ADM',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-ADM-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 2. Departamento de Planeación ITNN
            [
                'persona' => [
                    'curp' => 'PLAN010101HNNPLN01',
                    'nombre' => 'Roberto',
                    'primer_apellido' => 'Méndez',
                    'segundo_apellido' => 'Peña',
                    'correo_electronico' => 'planeacion@nortenayarit.tecnm.mx',
                    'telefono' => '3112345678',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1982-08-20',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'PLAN010101HNNPLN01',
                    'correo_acceso' => 'planeacion@nortenayarit.tecnm.mx',
                    'google_id' => 'google_planeacion_itnn_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Planeacion+ITNN&background=0F766E&color=fff',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Planeacion#27'),
                    'codigo_rol' => 'DPTO_PLAN',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-PLAN-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 3. Departamento de Vinculación ITNN
            [
                'persona' => [
                    'curp' => 'VINC010101HNNVNC01',
                    'nombre' => 'Gabriela',
                    'primer_apellido' => 'Soto',
                    'segundo_apellido' => 'Rivas',
                    'correo_electronico' => 'vinculacion@nortenayarit.tecnm.mx',
                    'telefono' => '3113456789',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1987-11-12',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'VINC010101HNNVNC01',
                    'correo_acceso' => 'vinculacion@nortenayarit.tecnm.mx',
                    'google_id' => 'google_vinculacion_itnn_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Vinculacion+ITNN&background=0F766E&color=fff',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Vinculacion#7'),
                    'codigo_rol' => 'DPTO_VINC',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-VINC-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 4. Departamento de Desarrollo Académico ITNN
            [
                'persona' => [
                    'curp' => 'ACAD010101HNNACD01',
                    'nombre' => 'Fernando',
                    'primer_apellido' => 'Morales',
                    'segundo_apellido' => 'Castro',
                    'correo_electronico' => 'academico@nortenayarit.tecnm.mx',
                    'telefono' => '3114567890',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1979-03-30',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'ACAD010101HNNACD01',
                    'correo_acceso' => 'academico@nortenayarit.tecnm.mx',
                    'google_id' => 'google_academico_itnn_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Academico+ITNN&background=0F766E&color=fff',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Academico#27!'),
                    'codigo_rol' => 'DPTO_ACAD',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-ACAD-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 5. Director de Plantel Educación Media Superior
            [
                'persona' => [
                    'curp' => 'DIRE010101HNNEEE01',
                    'nombre' => 'Alejandro',
                    'primer_apellido' => 'Navarro',
                    'segundo_apellido' => 'Solís',
                    'correo_electronico' => 'director.cbta@nortenayarit.tecnm.mx',
                    'telefono' => '3115678901',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1975-09-14',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'DIRE010101HNNEEE01',
                    'correo_acceso' => 'director.cbta@nortenayarit.tecnm.mx',
                    'google_id' => 'google_director_ems_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Director+EMS&background=002B66&color=fff',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Director#2027'),
                    'codigo_rol' => 'DIR_PLANT',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-DIR-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 6. Docente Evaluador de Plantel
            [
                'persona' => [
                    'curp' => 'DOCE800101MNNRXX01',
                    'nombre' => 'Carlos',
                    'primer_apellido' => 'Hernández',
                    'segundo_apellido' => 'Ramos',
                    'correo_electronico' => 'docente.evaluador@nortenayarit.tecnm.mx',
                    'telefono' => '3116789012',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1980-01-01',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'DOCE800101MNNRXX01',
                    'correo_acceso' => 'docente.evaluador@nortenayarit.tecnm.mx',
                    'google_id' => 'google_docente_eval_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Docente+Evaluador&background=84CC16&color=000',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Evaluador#27!'),
                    'codigo_rol' => 'DOC_EVAL',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-EVAL-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 7. Alumno Participante Canónico
            [
                'persona' => [
                    'curp' => 'ALUM080808HNNPRT01',
                    'nombre' => 'Mateo',
                    'primer_apellido' => 'González',
                    'segundo_apellido' => 'Téllez',
                    'correo_electronico' => 'alumno.reto@nortenayarit.tecnm.mx',
                    'telefono' => '3117890123',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '2008-08-08',
                    'codigo_postal' => '63000',
                ],
                'cuenta' => [
                    'curp' => 'ALUM080808HNNPRT01',
                    'correo_acceso' => 'alumno.reto@nortenayarit.tecnm.mx',
                    'google_id' => 'google_alumno_reto_2027',
                    'avatar_url' => 'https://ui-avatars.com/api/?name=Alumno+Reto&background=FACC15&color=000',
                    'metodo_autenticacion' => 'DUAL_GOOGLE',
                    'contrasena_hash' => Hash::make('Alumno#2027!'),
                    'codigo_rol' => 'ALUM',
                    'mfa_secreto' => 'JBSWY3DPEHPK3PXP',
                    'mfa_activo' => 1,
                    'mfa_codigo_recuperacion' => 'ITNN-ALUM-2027',
                    'token_sesion_activa' => null,
                    'token_activacion' => null,
                    'fecha_expiracion_token' => null,
                    'cuenta_confirmada' => 1,
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
        ];

        foreach ($perfiles as $p) {
            DB::table('personas')->updateOrInsert(
                ['curp' => $p['persona']['curp']],
                $p['persona']
            );

            DB::table('cuentas_acceso')->updateOrInsert(
                ['curp' => $p['cuenta']['curp']],
                $p['cuenta']
            );
        }

        // Afiliación histórica del Director a su plantel
        $plantelExistente = DB::table('planteles_medio_superior')->where('clave_plantel', '18DIT0001A')->value('clave_plantel');
        if (!$plantelExistente) {
            $plantelExistente = DB::table('planteles_medio_superior')->where('clave_plantel', 'LIKE', '18%')->value('clave_plantel') ?? '18DCT0100F';
        }

        DB::table('historial_directores_plantel')->updateOrInsert(
            [
                'curp' => 'DIRE010101HNNEEE01',
                'clave_plantel' => $plantelExistente,
            ],
            [
                'fecha_inicio' => '2026-01-01',
                'codigo_estado' => 'ACT',
            ]
        );
    }
}
