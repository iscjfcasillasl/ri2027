<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Carbon\Carbon;

class UsuariosDemoSandboxSeeder extends Seeder
{
    /**
     * Siembra de usuarios de prueba aislados en entorno Sandbox (PLA-096 / PLA-099).
     * Contraseña estándar para todos los perfiles demo: P@55word&2027
     * Incluye Director, Coordinador, Docente Evaluador y 11 Alumnos Demo vinculados al plantel demo.
     */
    public function run(): void
    {
        $ahora = Carbon::now();
        $hashPasswordDemo = Hash::make('P@55word&2027');
        $plantelDemo = \App\Services\SandboxGuardService::PLANTEL_DEMO_PRINCIPAL; // Plantel Sandbox aislado (18DEMO0001D)

        // Asegurar existencia del plantel sandbox aislado en planteles_medio_superior
        $existePlantel = DB::table('planteles_medio_superior')->where('clave_plantel', $plantelDemo)->exists();
        if (!$existePlantel) {
            $plantelDemo = DB::table('planteles_medio_superior')->where('es_sandbox', 1)->value('clave_plantel') ?? '18DEMO0001D';
        }

        $convocatoria = DB::table('convocatorias')->where('es_sandbox', 1)->where('activo', 1)->value('codigo_convocatoria') ?? 'CONV-SANDBOX-2027';

        // =====================================================================
        // 1. PERSONAL COMPLETO DEL PLANTEL DEMO (Director, Coordinador, Evaluador)
        // =====================================================================
        
        // 1.1 DIRECTOR EMS DEMO
        $curpDirector = 'DEMO010101HNNSDR02';
        $correoDirector = 'demo.director@retoiguana.mx';

        DB::table('personas')->updateOrInsert(
            ['curp' => $curpDirector],
            [
                'curp' => $curpDirector,
                'nombre' => 'DIRECTOR DEMO',
                'primer_apellido' => 'PLANTEL',
                'segundo_apellido' => 'SANDBOX',
                'correo_electronico' => $correoDirector,
                'telefono' => '3191234502',
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '1975-01-01',
                'codigo_postal' => '63400',
            ]
        );

        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => $curpDirector],
            [
                'curp' => $curpDirector,
                'correo_acceso' => $correoDirector,
                'contrasena_hash' => $hashPasswordDemo,
                'codigo_rol' => 'DIR_EMS',
                'activo' => 1,
                'cuenta_confirmada' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );

        DB::table('directores')->updateOrInsert(
            ['curp' => $curpDirector],
            [
                'curp' => $curpDirector,
                'telefono_oficina' => '3191234502',
                'correo_institucional' => $correoDirector,
            ]
        );

        if (\Illuminate\Support\Facades\Schema::hasTable('historial_directores_plantel')) {
            DB::table('historial_directores_plantel')->updateOrInsert(
                ['curp' => $curpDirector, 'clave_plantel' => $plantelDemo],
                [
                    'curp' => $curpDirector,
                    'clave_plantel' => $plantelDemo,
                    'fecha_inicio' => '2025-01-01',
                    'fecha_fin' => null,
                    'codigo_estado' => 'ACT',
                    'oficio_designacion' => 'OF-DEMO-DIR-2027',
                ]
            );
        }

        // 1.2 COORDINADOR EMS DEMO
        $curpCoordinador = 'DEMO010101HNNSCO03';
        $correoCoordinador = 'demo.coordinador@retoiguana.mx';

        DB::table('personas')->updateOrInsert(
            ['curp' => $curpCoordinador],
            [
                'curp' => $curpCoordinador,
                'nombre' => 'COORDINADOR DEMO',
                'primer_apellido' => 'EMS',
                'segundo_apellido' => 'SANDBOX',
                'correo_electronico' => $correoCoordinador,
                'telefono' => '3191234503',
                'codigo_genero' => 'M',
                'fecha_nacimiento' => '1982-01-01',
                'codigo_postal' => '63400',
            ]
        );

        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => $curpCoordinador],
            [
                'curp' => $curpCoordinador,
                'correo_acceso' => $correoCoordinador,
                'contrasena_hash' => $hashPasswordDemo,
                'codigo_rol' => 'COORD_EMS',
                'activo' => 1,
                'cuenta_confirmada' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );

        if (\Illuminate\Support\Facades\Schema::hasTable('plantel_coordinadores')) {
            DB::table('plantel_coordinadores')->updateOrInsert(
                ['curp_coordinador' => $curpCoordinador, 'clave_plantel' => $plantelDemo],
                [
                    'clave_plantel' => $plantelDemo,
                    'curp_coordinador' => $curpCoordinador,
                    'fecha_inicio' => '2025-01-01',
                    'fecha_fin' => null,
                    'codigo_estado' => 'ACT',
                    'oficio_designacion' => 'OF-DEMO-COORD-2027',
                ]
            );
        }

        // 1.3 DOCENTE EVALUADOR EMS DEMO
        $curpEvaluador = 'DEMO010101HNNSEV04';
        $correoEvaluador = 'demo.evaluador@retoiguana.mx';

        DB::table('personas')->updateOrInsert(
            ['curp' => $curpEvaluador],
            [
                'curp' => $curpEvaluador,
                'nombre' => 'DOCENTE ASESOR DEMO',
                'primer_apellido' => 'EVALUADOR',
                'segundo_apellido' => 'SANDBOX',
                'correo_electronico' => $correoEvaluador,
                'telefono' => '3191234504',
                'codigo_genero' => 'F',
                'fecha_nacimiento' => '1986-05-10',
                'codigo_postal' => '63400',
            ]
        );

        DB::table('cuentas_acceso')->updateOrInsert(
            ['curp' => $curpEvaluador],
            [
                'curp' => $curpEvaluador,
                'correo_acceso' => $correoEvaluador,
                'contrasena_hash' => $hashPasswordDemo,
                'codigo_rol' => 'DOC_EVAL',
                'activo' => 1,
                'cuenta_confirmada' => 1,
                'ultimo_acceso' => $ahora,
            ]
        );

        // Asignación de Plantel Demo en usuario_planteles para Personal de Plantel Demo
        foreach ([$curpDirector, $curpCoordinador, $curpEvaluador] as $curpStaff) {
            DB::table('usuario_planteles')->updateOrInsert(
                ['curp' => $curpStaff, 'clave_plantel' => $plantelDemo],
                [
                    'curp' => $curpStaff,
                    'clave_plantel' => $plantelDemo,
                    'es_principal' => 1,
                    'activo' => 1,
                    'asignado_por_curp' => 'ADMI010101HNNSXX01',
                    'fecha_asignacion' => $ahora,
                ]
            );
        }

        // =====================================================================
        // 2. PADRÓN DE ALUMNOS DEMO (11 Alumnos: ALUMNO DEMO 01 a 11)
        // =====================================================================
        $alumnosDemo = [
            [
                'curp' => 'DEMO010101HNNSAL01',
                'email' => 'demo.alumno@retoiguana.mx',
                'nombre' => 'ALUMNO DEMO',
                'paterno' => 'PRUEBA',
                'materno' => 'SANDBOX',
                'genero' => 'M',
                'fecha_nac' => '2008-01-01',
                'num_control' => '24EMS0001',
                'semestre' => 6,
                'folio_sim' => 'EX-SIM-DEMO-01',
            ],
            [
                'curp' => 'DEMO010101HNNSAL02',
                'email' => 'demo.alumno02@retoiguana.mx',
                'nombre' => 'ALVARO DEMO',
                'paterno' => 'MONTES',
                'materno' => 'CASTILLO',
                'genero' => 'M',
                'fecha_nac' => '2008-02-15',
                'num_control' => '24EMS0002',
                'semestre' => 4,
                'folio_sim' => 'EX-SIM-DEMO-02',
            ],
            [
                'curp' => 'DEMO010101HNNSAL03',
                'email' => 'demo.alumno03@retoiguana.mx',
                'nombre' => 'BEATRIZ DEMO',
                'paterno' => 'SANDOVAL',
                'materno' => 'LOPEZ',
                'genero' => 'F',
                'fecha_nac' => '2008-03-20',
                'num_control' => '24EMS0003',
                'semestre' => 4,
                'folio_sim' => 'EX-SIM-DEMO-03',
            ],
            [
                'curp' => 'DEMO010101HNNSAL04',
                'email' => 'demo.alumno04@retoiguana.mx',
                'nombre' => 'CARLOS DEMO',
                'paterno' => 'CORONA',
                'materno' => 'RUIZ',
                'genero' => 'M',
                'fecha_nac' => '2008-04-12',
                'num_control' => '24EMS0004',
                'semestre' => 6,
                'folio_sim' => 'EX-SIM-DEMO-04',
            ],
            [
                'curp' => 'DEMO010101HNNSAL05',
                'email' => 'demo.alumno05@retoiguana.mx',
                'nombre' => 'DIANA DEMO',
                'paterno' => 'NAVARRETE',
                'materno' => 'GARCIA',
                'genero' => 'F',
                'fecha_nac' => '2008-05-18',
                'num_control' => '24EMS0005',
                'semestre' => 2,
                'folio_sim' => 'EX-SIM-DEMO-05',
            ],
            [
                'curp' => 'DEMO010101HNNSAL06',
                'email' => 'demo.alumno06@retoiguana.mx',
                'nombre' => 'EDUARDO DEMO',
                'paterno' => 'BARRERA',
                'materno' => 'MEDINA',
                'genero' => 'M',
                'fecha_nac' => '2008-06-25',
                'num_control' => '24EMS0006',
                'semestre' => 6,
                'folio_sim' => 'EX-SIM-DEMO-06',
            ],
            [
                'curp' => 'DEMO010101HNNSAL07',
                'email' => 'demo.alumno07@retoiguana.mx',
                'nombre' => 'FATIMA DEMO',
                'paterno' => 'ZAVALA',
                'materno' => 'FLORES',
                'genero' => 'F',
                'fecha_nac' => '2008-07-30',
                'num_control' => '24EMS0007',
                'semestre' => 4,
                'folio_sim' => 'EX-SIM-DEMO-07',
            ],
            [
                'curp' => 'DEMO010101HNNSAL08',
                'email' => 'demo.alumno08@retoiguana.mx',
                'nombre' => 'GABRIEL DEMO',
                'paterno' => 'HERRERA',
                'materno' => 'ROBLES',
                'genero' => 'M',
                'fecha_nac' => '2008-08-14',
                'num_control' => '24EMS0008',
                'semestre' => 2,
                'folio_sim' => 'EX-SIM-DEMO-08',
            ],
            [
                'curp' => 'DEMO010101HNNSAL09',
                'email' => 'demo.alumno09@retoiguana.mx',
                'nombre' => 'HELENA DEMO',
                'paterno' => 'CARDENAS',
                'materno' => 'SUAREZ',
                'genero' => 'F',
                'fecha_nac' => '2008-09-09',
                'num_control' => '24EMS0009',
                'semestre' => 6,
                'folio_sim' => 'EX-SIM-DEMO-09',
            ],
            [
                'curp' => 'DEMO010101HNNSAL10',
                'email' => 'demo.alumno10@retoiguana.mx',
                'nombre' => 'IGNACIO DEMO',
                'paterno' => 'OROZCO',
                'materno' => 'VEGA',
                'genero' => 'M',
                'fecha_nac' => '2008-10-11',
                'num_control' => '24EMS0010',
                'semestre' => 4,
                'folio_sim' => 'EX-SIM-DEMO-10',
            ],
            [
                'curp' => 'DEMO010101HNNSAL11',
                'email' => 'demo.alumno11@retoiguana.mx',
                'nombre' => 'JULIA DEMO',
                'paterno' => 'VALENZUELA',
                'materno' => 'MENDEZ',
                'genero' => 'F',
                'fecha_nac' => '2008-11-22',
                'num_control' => '24EMS0011',
                'semestre' => 2,
                'folio_sim' => 'EX-SIM-DEMO-11',
            ],
        ];

        // Obtener reactivos disponibles para asignación
        $reactivosIds = DB::table('reactivos')
            ->where('codigo_estado', '!=', 'OBSO')
            ->pluck('clave_reactivo')
            ->take(5)
            ->toArray();

        if (count($reactivosIds) < 5) {
            $reactivosIds = DB::table('reactivos')->pluck('clave_reactivo')->take(5)->toArray();
        }

        foreach ($alumnosDemo as $idx => $alum) {
            $numIndice = str_pad((string)($idx + 1), 2, '0', STR_PAD_LEFT);
            $folioIns = "INS-DEMO-2027-{$numIndice}";
            $folioPart = "RI27-DEMO{$numIndice}";

            // 1. Personas
            DB::table('personas')->updateOrInsert(
                ['curp' => $alum['curp']],
                [
                    'curp' => $alum['curp'],
                    'nombre' => $alum['nombre'],
                    'primer_apellido' => $alum['paterno'],
                    'segundo_apellido' => $alum['materno'],
                    'correo_electronico' => $alum['email'],
                    'telefono' => '319123' . str_pad((string)(4500 + $idx + 1), 4, '0', STR_PAD_LEFT),
                    'codigo_genero' => $alum['genero'],
                    'fecha_nacimiento' => $alum['fecha_nac'],
                    'codigo_postal' => '63400',
                ]
            );

            // 2. Cuentas de Acceso (Password estándar: P@55word&2027)
            DB::table('cuentas_acceso')->updateOrInsert(
                ['curp' => $alum['curp']],
                [
                    'curp' => $alum['curp'],
                    'correo_acceso' => $alum['email'],
                    'contrasena_hash' => $hashPasswordDemo,
                    'codigo_rol' => 'ALUM',
                    'activo' => 1,
                    'cuenta_confirmada' => 1,
                    'ultimo_acceso' => $ahora,
                ]
            );

            // 2.b Asignación a Plantel Demo
            DB::table('usuario_planteles')->updateOrInsert(
                ['curp' => $alum['curp'], 'clave_plantel' => $plantelDemo],
                [
                    'curp' => $alum['curp'],
                    'clave_plantel' => $plantelDemo,
                    'es_principal' => 1,
                    'activo' => 1,
                    'asignado_por_curp' => 'ADMI010101HNNSXX01',
                    'fecha_asignacion' => $ahora,
                ]
            );

            // 3. Alumnos
            DB::table('alumnos')->updateOrInsert(
                ['curp' => $alum['curp']],
                [
                    'curp' => $alum['curp'],
                    'numero_control_ems' => $alum['num_control'],
                    'semestre' => $alum['semestre'],
                    'promedio_general' => round(9.0 + ($idx * 0.08), 2),
                ]
            );

            // 4. Inscripciones
            DB::table('inscripciones')->updateOrInsert(
                ['curp_alumno' => $alum['curp']],
                [
                    'folio_inscripcion' => $folioIns,
                    'folio_participante_evento' => $folioPart,
                    'curp_alumno' => $alum['curp'],
                    'clave_plantel' => $plantelDemo,
                    'codigo_convocatoria' => $convocatoria,
                    'fecha_inscripcion' => $ahora,
                    'codigo_estado' => 'CONF',
                ]
            );

            // 5. Exámenes de Simulación Independientes para cada Alumno Demo
            $folioSim = $alum['folio_sim'];
            if (\Illuminate\Support\Facades\Schema::hasTable('examenes')) {
                DB::table('examenes')->updateOrInsert(
                    ['folio_examen' => $folioSim],
                    [
                        'folio_examen' => $folioSim,
                        'folio_inscripcion' => $folioIns,
                        'codigo_convocatoria' => $convocatoria,
                        'curp_alumno' => $alum['curp'],
                        'clave_plantel' => $plantelDemo,
                        'codigo_eje' => 'MAT',
                        'codigo_estado' => 'INIC',
                        'fecha_programada' => $ahora->copy()->addMinutes(90),
                        'fecha_inicio' => $ahora,
                        'fecha_fin' => null,
                        'calificacion_final' => 0.00,
                        'total_reactivos' => count($reactivosIds),
                        'tiempo_limite_minutos' => 90,
                    ]
                );

                // Asignar reactivos al examen si no están vinculados
                if (\Illuminate\Support\Facades\Schema::hasTable('examen_reactivos') && count($reactivosIds) > 0) {
                    foreach ($reactivosIds as $pos => $reactivoClave) {
                        DB::table('examen_reactivos')->updateOrInsert(
                            [
                                'folio_examen' => $folioSim,
                                'clave_reactivo' => $reactivoClave,
                            ],
                            [
                                'folio_examen' => $folioSim,
                                'clave_reactivo' => $reactivoClave,
                                'orden_presentacion' => $pos + 1,
                                'puntaje_obtenido' => 0.00,
                                'respondido' => 0,
                            ]
                        );
                    }
                }
            }
        }
    }
}
