<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class CuentasCanonicasItnnSeeder extends Seeder
{
    public function run(): void
    {
        $ahora = Carbon::now();
        $hashAdmin = Hash::make('Admin#2027!');
        $hashDirector = Hash::make('Director#2027');
        $hashDocente = Hash::make('Evaluador#27!');
        $hashAlumno = Hash::make('Alumno#2027!');

        $cctItnn = '18DIT0005W'; // Campus Ruiz Nayarit ITNN

        // Garantizar existencia de los roles canónicos en cat_roles
        $rolesBase = [
            ['codigo_rol' => 'SUPER_ADMIN', 'nombre' => 'Super Administrador', 'descripcion' => 'Centro de Cómputo'],
            ['codigo_rol' => 'ADM', 'nombre' => 'Administrador General', 'descripcion' => 'Admin ITNN'],
            ['codigo_rol' => 'DIR_ITNN', 'nombre' => 'Director General ITNN', 'descripcion' => 'Dirección ITNN'],
            ['codigo_rol' => 'SUB_ACAD', 'nombre' => 'Subdirección Académica', 'descripcion' => 'Subdirección Académica'],
            ['codigo_rol' => 'SUB_ADM', 'nombre' => 'Subdirección Administrativa', 'descripcion' => 'Subdirección Administrativa'],
            ['codigo_rol' => 'SUB_PLAN', 'nombre' => 'Subdirección Planeación', 'descripcion' => 'Subdirección Planeación'],
            ['codigo_rol' => 'DPTO_VINC', 'nombre' => 'Depto. Vinculación', 'descripcion' => 'Depto. Vinculación'],
            ['codigo_rol' => 'DPTO_ACAD', 'nombre' => 'Desarrollo Académico', 'descripcion' => 'Desarrollo Académico'],
            ['codigo_rol' => 'DPTO_PPP', 'nombre' => 'Planeación y Presupuesto', 'descripcion' => 'Planeación y Presupuesto'],
            ['codigo_rol' => 'DPTO_DEP', 'nombre' => 'Estudios Profesionales', 'descripcion' => 'Estudios Profesionales'],
            ['codigo_rol' => 'DPTO_ESC', 'nombre' => 'Servicios Escolares', 'descripcion' => 'Servicios Escolares'],
            ['codigo_rol' => 'COMITE_CB', 'nombre' => 'Comité Ciencias Básicas', 'descripcion' => 'Comité Ciencias Básicas'],
            ['codigo_rol' => 'DPTO_ING', 'nombre' => 'Depto. Ingenierías', 'descripcion' => 'Depto. Ingenierías'],
            ['codigo_rol' => 'DPTO_FIN', 'nombre' => 'Recursos Financieros', 'descripcion' => 'Recursos Financieros'],
            ['codigo_rol' => 'DPTO_RH', 'nombre' => 'Recursos Humanos', 'descripcion' => 'Recursos Humanos'],
            ['codigo_rol' => 'DPTO_MAT', 'nombre' => 'Recursos Materiales', 'descripcion' => 'Recursos Materiales'],
            ['codigo_rol' => 'DIR_EMS', 'nombre' => 'Director Plantel EMS', 'descripcion' => 'Director Plantel EMS'],
            ['codigo_rol' => 'DIR_PLANT', 'nombre' => 'Director de Plantel', 'descripcion' => 'Director de Plantel'],
            ['codigo_rol' => 'COORD_EMS', 'nombre' => 'Coordinador Plantel EMS', 'descripcion' => 'Coordinador Plantel EMS'],
            ['codigo_rol' => 'DOC_EVAL', 'nombre' => 'Docente Evaluador EMS', 'descripcion' => 'Docente Evaluador EMS'],
            ['codigo_rol' => 'DOC_ASESOR', 'nombre' => 'Docente Asesor EMS', 'descripcion' => 'Docente Asesor EMS'],
            ['codigo_rol' => 'ALUM', 'nombre' => 'Alumno Sustentante', 'descripcion' => 'Alumno Sustentante'],
        ];

        foreach ($rolesBase as $r) {
            if (\Illuminate\Support\Facades\Schema::hasTable('cat_roles')) {
                DB::table('cat_roles')->updateOrInsert(['codigo_rol' => $r['codigo_rol']], $r);
            }
            if (\Illuminate\Support\Facades\Schema::hasTable('roles')) {
                try {
                    DB::table('roles')->updateOrInsert(['codigo_rol' => $r['codigo_rol']], $r);
                } catch (\Throwable $e) {}
            }
        }

        // Directorio Canónico de 15 Cuentas Oficiales ITNN (@nortenayarit.tecnm.mx)
        $cuentasItnn = [
            // 1. Super Administrador (Centro de Cómputo)
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNSXX01',
                    'nombre' => 'Centro de Cómputo',
                    'primer_apellido' => 'Administrador',
                    'segundo_apellido' => 'Sistemas',
                    'correo_electronico' => 'admin_service@nortenayarit.tecnm.mx',
                    'telefono' => '3192345001',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1985-05-15',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNSXX01',
                    'correo_acceso' => 'admin_service@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'SUPER_ADMIN',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 2. Dirección General ITNN
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDIR02',
                    'nombre' => 'Dirección',
                    'primer_apellido' => 'General',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'direccion@nortenayarit.tecnm.mx',
                    'telefono' => '3192345002',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1970-01-01',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDIR02',
                    'correo_acceso' => 'direccion@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DIR_ITNN',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 3. Subdirección Académica
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNSAC03',
                    'nombre' => 'Subdirección',
                    'primer_apellido' => 'Académica',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'academica@nortenayarit.tecnm.mx',
                    'telefono' => '3192345003',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1978-03-12',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNSAC03',
                    'correo_acceso' => 'academica@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'SUB_ACAD',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 4. Subdirección Administrativa
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNSAD04',
                    'nombre' => 'Subdirección',
                    'primer_apellido' => 'Administrativa',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'administrativa@nortenayarit.tecnm.mx',
                    'telefono' => '3192345004',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1980-07-22',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNSAD04',
                    'correo_acceso' => 'administrativa@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'SUB_ADM',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 5. Subdirección de Planeación
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNSPL05',
                    'nombre' => 'Subdirección',
                    'primer_apellido' => 'Planeación',
                    'segundo_apellido' => 'Vinculación',
                    'correo_electronico' => 'planeacion@nortenayarit.tecnm.mx',
                    'telefono' => '3192345005',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1982-11-19',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNSPL05',
                    'correo_acceso' => 'planeacion@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'SUB_PLAN',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 6. Depto. Vinculación y Gestión Tecnológica
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDVN06',
                    'nombre' => 'Depto. Vinculación',
                    'primer_apellido' => 'Gestión',
                    'segundo_apellido' => 'Tecnológica',
                    'correo_electronico' => 'vinculacion@nortenayarit.tecnm.mx',
                    'telefono' => '3192345006',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1987-04-14',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDVN06',
                    'correo_acceso' => 'vinculacion@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_VINC',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 7. Depto. Desarrollo Académico
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDAC07',
                    'nombre' => 'Depto. Desarrollo',
                    'primer_apellido' => 'Académico',
                    'segundo_apellido' => 'Docente',
                    'correo_electronico' => 'desarrollo.academico@nortenayarit.tecnm.mx',
                    'telefono' => '3192345007',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1979-09-08',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDAC07',
                    'correo_acceso' => 'desarrollo.academico@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_ACAD',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 8. Depto. Planeación, Programación y Presupuesto
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDPP08',
                    'nombre' => 'Depto. Planeación',
                    'primer_apellido' => 'Programación',
                    'segundo_apellido' => 'Presupuestación',
                    'correo_electronico' => 'd.ppp@nortenayarit.tecnm.mx',
                    'telefono' => '3192345008',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1984-06-30',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDPP08',
                    'correo_acceso' => 'd.ppp@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_PPP',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 9. División de Estudios Profesionales
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDEP09',
                    'nombre' => 'División Estudios',
                    'primer_apellido' => 'Profesionales',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'ddep@nortenayarit.tecnm.mx',
                    'telefono' => '3192345009',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1981-08-16',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDEP09',
                    'correo_acceso' => 'ddep@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_DEP',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 10. Depto. Servicios Escolares
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDES10',
                    'nombre' => 'Depto. Servicios',
                    'primer_apellido' => 'Escolares',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'escolares@nortenayarit.tecnm.mx',
                    'telefono' => '3192345010',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1986-12-05',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDES10',
                    'correo_acceso' => 'escolares@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_ESC',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 11. Comité de Ciencias Básicas y Jurado STEM
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNECB11',
                    'nombre' => 'Comité Ciencias',
                    'primer_apellido' => 'Básicas',
                    'segundo_apellido' => 'Jurado',
                    'correo_electronico' => 'ev.cb@nortenayarit.tecnm.mx',
                    'telefono' => '3192345011',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1976-10-10',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNECB11',
                    'correo_acceso' => 'ev.cb@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'COMITE_CB',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 12. Depto. Ingenierías ITNN
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDIN12',
                    'nombre' => 'Depto. Ingenierías',
                    'primer_apellido' => 'Coordinación',
                    'segundo_apellido' => 'Carreras',
                    'correo_electronico' => 'ingenierias@nortenayarit.tecnm.mx',
                    'telefono' => '3192345012',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1983-02-18',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDIN12',
                    'correo_acceso' => 'ingenierias@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_ING',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 13. Depto. Recursos Financieros
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDRF13',
                    'nombre' => 'Depto. Recursos',
                    'primer_apellido' => 'Financieros',
                    'segundo_apellido' => 'Contabilidad',
                    'correo_electronico' => 'recursos.financieros@nortenayarit.tecnm.mx',
                    'telefono' => '3192345013',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1985-07-29',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDRF13',
                    'correo_acceso' => 'recursos.financieros@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_FIN',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 14. Depto. Recursos Humanos
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDRH14',
                    'nombre' => 'Depto. Recursos',
                    'primer_apellido' => 'Humanos',
                    'segundo_apellido' => 'Personal',
                    'correo_electronico' => 'recursos.humanos@nortenayarit.tecnm.mx',
                    'telefono' => '3192345014',
                    'codigo_genero' => 'F',
                    'fecha_nacimiento' => '1988-09-03',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDRH14',
                    'correo_acceso' => 'recursos.humanos@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_RH',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
            // 15. Depto. Recursos Materiales y Servicios
            [
                'persona' => [
                    'curp' => 'ITNN000101HNNDRM15',
                    'nombre' => 'Depto. Recursos',
                    'primer_apellido' => 'Materiales',
                    'segundo_apellido' => 'Servicios',
                    'correo_electronico' => 'recursos.materiales@nortenayarit.tecnm.mx',
                    'telefono' => '3192345015',
                    'codigo_genero' => 'M',
                    'fecha_nacimiento' => '1977-04-25',
                    'codigo_postal' => '63400',
                ],
                'cuenta' => [
                    'curp' => 'ITNN000101HNNDRM15',
                    'correo_acceso' => 'recursos.materiales@nortenayarit.tecnm.mx',
                    'contrasena_hash' => $hashAdmin,
                    'codigo_rol' => 'DPTO_MAT',
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ],
            ],
        ];

        // Sembrado de Cuentas Institucionales ITNN
        foreach ($cuentasItnn as $c) {
            $cuentaExistente = DB::table('cuentas_acceso')->where('correo_acceso', $c['cuenta']['correo_acceso'])->first();
            if ($cuentaExistente) {
                // Si la cuenta ya existe con ese correo (incluso con otro CURP previo), actualizar su rol y contraseña
                DB::table('cuentas_acceso')->where('correo_acceso', $c['cuenta']['correo_acceso'])->update([
                    'codigo_rol' => $c['cuenta']['codigo_rol'],
                    'contrasena_hash' => $c['cuenta']['contrasena_hash'],
                    'activo' => 1,
                    'ultimo_acceso' => $ahora,
                ]);
            } else {
                DB::table('personas')->updateOrInsert(
                    ['curp' => $c['persona']['curp']],
                    $c['persona']
                );

                DB::table('cuentas_acceso')->updateOrInsert(
                    ['curp' => $c['cuenta']['curp']],
                    $c['cuenta']
                );
            }

            $curpFinal = $cuentaExistente ? $cuentaExistente->curp : $c['cuenta']['curp'];
            DB::table('usuario_roles')->updateOrInsert(
                ['curp' => $curpFinal, 'codigo_rol' => $c['cuenta']['codigo_rol']],
                [
                    'es_principal' => 1,
                    'es_canonico' => 1,
                    'activo' => 1,
                    'asignado_por_curp' => 'ADMI010101HNNSXX01',
                    'fecha_asignacion' => $ahora,
                ]
            );
            DB::table('usuario_planteles')->updateOrInsert(
                ['curp' => $curpFinal, 'clave_plantel' => $cctItnn],
                [
                    'es_principal' => 1,
                    'activo' => 1,
                    'asignado_por_curp' => 'ADMI010101HNNSXX01',
                    'fecha_asignacion' => $ahora,
                ]
            );
        }

        // Sembrado de Cuentas Externas EMS (Director, Docente Evaluador, Alumno)
        $plantelEms = DB::table('planteles_medio_superior')
            ->where('clave_plantel', 'LIKE', '18%')
            ->value('clave_plantel') ?? '18DCT0100F';

        // Director EMS
        DB::table('personas')->updateOrInsert(
            ['curp' => 'DIRE010101HNNEEE01'],
            [
                'curp' => 'DIRE010101HNNEEE01',
                'nombre' => 'Alejandro',
                'primer_apellido' => 'Navarro',
                'segundo_apellido' => 'Solís',
                'correo_electronico' => 'director.cbta@nortenayarit.tecnm.mx',
                'telefono' => '3115678901',
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '1975-09-14',
                'codigo_postal' => '63400',
            ]
        );
        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => 'DIRE010101HNNEEE01'],
            [
                'curp' => 'DIRE010101HNNEEE01',
                'correo_acceso' => 'director.cbta@nortenayarit.tecnm.mx',
                'contrasena_hash' => $hashDirector,
                'codigo_rol' => 'DIR_EMS',
                'activo' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );
        DB::table('directores')->updateOrInsert(
            ['curp' => 'DIRE010101HNNEEE01'],
            [
                'telefono_oficina' => '3115678901',
                'correo_institucional' => 'director.cbta@nortenayarit.tecnm.mx',
            ]
        );
        $directorActivo = DB::table('historial_directores_plantel')
            ->where('curp', 'DIRE010101HNNEEE01')
            ->where('codigo_estado', 'ACT')
            ->first();

        if (!$directorActivo) {
            DB::table('historial_directores_plantel')->insert([
                'curp' => 'DIRE010101HNNEEE01',
                'clave_plantel' => $plantelEms,
                'fecha_inicio' => '2026-01-01',
                'codigo_estado' => 'ACT',
            ]);
        }

        // Docente Evaluador EMS
        DB::table('personas')->updateOrInsert(
            ['curp' => 'DOCE800101MNNRXX01'],
            [
                'curp' => 'DOCE800101MNNRXX01',
                'nombre' => 'Carlos',
                'primer_apellido' => 'Hernández',
                'segundo_apellido' => 'Ramos',
                'correo_electronico' => 'docente.evaluador@nortenayarit.tecnm.mx',
                'telefono' => '3116789012',
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '1980-01-01',
                'codigo_postal' => '63400',
            ]
        );
        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => 'DOCE800101MNNRXX01'],
            [
                'curp' => 'DOCE800101MNNRXX01',
                'correo_acceso' => 'docente.evaluador@nortenayarit.tecnm.mx',
                'contrasena_hash' => $hashDocente,
                'codigo_rol' => 'DOC_EVAL',
                'activo' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );
        DB::table('docentes')->updateOrInsert(
            ['curp' => 'DOCE800101MNNRXX01'],
            [
                'clave_plantel_adscripcion' => $plantelEms,
                'cedula_profesional' => 'CED-8492012',
                'especialidad' => 'Ciencias Exactas e Ingeniería',
            ]
        );

        // Alumno Sustentante
        DB::table('personas')->updateOrInsert(
            ['curp' => 'ALUM080808HNNPRT01'],
            [
                'curp' => 'ALUM080808HNNPRT01',
                'nombre' => 'Mateo',
                'primer_apellido' => 'González',
                'segundo_apellido' => 'Téllez',
                'correo_electronico' => 'alumno.reto@nortenayarit.tecnm.mx',
                'telefono' => '3117890123',
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '2008-08-08',
                'codigo_postal' => '63400',
            ]
        );
        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => 'ALUM080808HNNPRT01'],
            [
                'curp' => 'ALUM080808HNNPRT01',
                'correo_acceso' => 'alumno.reto@nortenayarit.tecnm.mx',
                'contrasena_hash' => $hashAlumno,
                'codigo_rol' => 'ALUM',
                'activo' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );
        DB::table('alumnos')->updateOrInsert(
            ['curp' => 'ALUM080808HNNPRT01'],
            [
                'numero_control_ems' => 'EMS-2027-0091',
                'semestre' => 6,
                'promedio_general' => 9.40,
            ]
        );
    }
}
