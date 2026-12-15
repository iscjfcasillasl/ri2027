<?php

declare(strict_types=1);

// ============================================================================
// RETO IGUANA ITNN (2027) — SEEDER SANDBOX PARA 1,090 ALUMNOS CONCURRENTES
// Conciliado con esquema 5FN real de reto_iguanas_v2 (0 ENUM, 0 AUTO_INCREMENT)
// ============================================================================

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

final class SandboxLoad1090Seeder extends Seeder
{
    private const CODIGO_CONVOCATORIA = 'SBOX-LOAD-1090';
    private const CURP_DOCENTE_SANDBOX = 'SBOXDOC0001HNTNR01';
    private const PASSWORD_SANDBOX = 'SandboxPassword2027!';

    public function run(): void
    {
        $codigoConvocatoria = self::CODIGO_CONVOCATORIA;
        $this->command?->info("Preparando convocatoria SANDBOX aislada (es_sandbox = 1): {$codigoConvocatoria}");

        $planteles = DB::table('vw_planteles_sandbox')
            ->whereNotNull('codigo_subsistema')
            ->limit(20)
            ->get();

        if ($planteles->count() < 2) {
            throw new \RuntimeException('Se requieren al menos 2 planteles aislados en vw_planteles_sandbox (es_sandbox = 1).');
        }

        $ejes = DB::table('vw_cat_ejes_conocimiento_activos')
            ->whereIn('codigo_eje', ['MAT', 'FIS', 'QUI', 'BIO'])
            ->get();

        if ($ejes->isEmpty()) {
            $ejes = DB::table('vw_cat_ejes_conocimiento_activos')->limit(4)->get();
        }

        $asignaturasPorEje = DB::table('vw_cat_asignaturas')
            ->get()
            ->groupBy('codigo_eje');

        DB::transaction(function () use ($codigoConvocatoria, $planteles, $ejes, $asignaturasPorEje): void {
            // 1. Convocatoria sandbox idempotente
            DB::table('convocatorias')->updateOrInsert(
                ['codigo_convocatoria' => $codigoConvocatoria],
                [
                    'nombre' => 'SANDBOX LOAD TEST 1090 VUs — RETO IGUANA 2027',
                    'anio' => 2027,
                    'periodo' => 'SANDBOX-1090',
                    'es_gratuita' => 1,
                    'fecha_inicio_inscripcion' => now()->subDays(10)->toDateString(),
                    'fecha_cierre_inscripcion' => now()->addDays(30)->toDateString(),
                    'fecha_evento' => now()->addDays(40)->toDateString(),
                    'activo' => 1,
                    'permite_registro' => 0,
                    'es_sandbox' => 1,
                ]
            );

            // 2. Reglas parametrizadas de ranking (umbral mínimo = 10 alumnos por plantel)
            DB::table('ranking_reglas_convocatoria')->updateOrInsert(
                ['codigo_convocatoria' => $codigoConvocatoria],
                [
                    'id' => (string) Str::ulid(),
                    'umbral_minimo_plantel' => 10,
                    'peso_fase_1_pct' => 40.00,
                    'peso_fase_2_pct' => 60.00,
                    'bloquear_con_apelaciones' => 1,
                    'created_at' => now(),
                ]
            );

            // 3. Persona y docente autor sandbox (18 chars exactos)
            DB::table('personas')->updateOrInsert(
                ['curp' => self::CURP_DOCENTE_SANDBOX],
                [
                    'nombre' => 'Docente',
                    'primer_apellido' => 'Sandbox',
                    'segundo_apellido' => 'ITNN',
                    'correo_electronico' => 'docente.sandbox@sandbox.itnn.edu.mx',
                ]
            );

            DB::table('docentes')->updateOrInsert(
                ['curp' => self::CURP_DOCENTE_SANDBOX],
                [
                    'especialidad' => 'Ciencias Básicas Sandbox',
                ]
            );

            // 4. Registrar planteles participantes y ejes en la convocatoria sandbox
            foreach ($planteles as $plantel) {
                DB::table('convocatoria_planteles_participantes')->updateOrInsert(
                    [
                        'codigo_convocatoria' => $codigoConvocatoria,
                        'clave_plantel' => $plantel->clave_plantel,
                    ],
                    [
                        'codigo_estado' => 'VALI',
                    ]
                );
            }

            foreach ($ejes as $eje) {
                DB::table('convocatoria_ejes')->updateOrInsert(
                    [
                        'codigo_convocatoria' => $codigoConvocatoria,
                        'codigo_eje' => $eje->codigo_eje,
                    ],
                    [
                        'ponderacion' => 25.00,
                        'minimo_reactivos' => 10,
                        'activo' => 1,
                    ]
                );

                foreach ($planteles as $plantel) {
                    DB::table('plantel_oferta_ejes')->updateOrInsert(
                        [
                            'clave_plantel' => $plantel->clave_plantel,
                            'codigo_eje' => $eje->codigo_eje,
                            'codigo_convocatoria' => $codigoConvocatoria,
                        ],
                        []
                    );
                }
            }

            // 5. Sembrar reactivos aprobados + 4 opciones por reactivo (cobertura externa >= 25 tras PLT-02)
            $reactivosPorPlantelEje = max(3, (int) ceil(26 / max($planteles->count() - 1, 1)));
            $pIdx = 0;
            foreach ($planteles as $plantel) {
                $pIdx++;
                foreach ($ejes as $eje) {
                    $asig = $asignaturasPorEje->get($eje->codigo_eje)?->first();
                    if (! $asig) {
                        continue;
                    }

                    for ($r = 1; $r <= $reactivosPorPlantelEje; $r++) {
                        $claveReactivo = sprintf('SBX-%02d-%s-%02d', $pIdx, substr((string) $eje->codigo_eje, 0, 4), $r);
                        $nivel = ($r % 3 === 0) ? 3 : (($r % 2 === 0) ? 2 : 1);

                        DB::table('reactivos')->updateOrInsert(
                            ['clave_reactivo' => $claveReactivo],
                            [
                                'codigo_asignatura' => $asig->codigo_asignatura,
                                'curp_autor' => self::CURP_DOCENTE_SANDBOX,
                                'clave_plantel_autor' => $plantel->clave_plantel,
                                'codigo_subsistema_autor' => $plantel->codigo_subsistema,
                                'planteamiento' => "Reactivo sandbox {$claveReactivo} de {$eje->codigo_eje} (nivel {$nivel}).",
                                'justificacion' => 'Justificación interna no expuesta al cliente (PLT-04).',
                                'nivel_dificultad' => $nivel,
                                'codigo_tipo_pregunta' => 'OPC_UNI',
                                'codigo_estado' => 'APRO',
                                'requiere_evidencia' => 0,
                                'fecha_aprobacion' => now(),
                            ]
                        );

                        foreach (['A', 'B', 'C', 'D'] as $letra) {
                            DB::table('opciones_respuesta')->updateOrInsert(
                                [
                                    'clave_reactivo' => $claveReactivo,
                                    'letra_opcion' => $letra,
                                ],
                                [
                                    'texto_opcion' => "Opción {$letra} para {$claveReactivo}",
                                    'es_correcta' => $letra === 'A' ? 1 : 0,
                                ]
                            );
                        }
                    }
                }
            }

            // 6. Sembrar 1,090 alumnos en 5FN (plantel #20 con exactamente 6 alumnos para validar umbral < 10)
            $passwordHash = Hash::make(self::PASSWORD_SANDBOX);
            $exportDataset = [];
            $plantelCount = $planteles->count();
            $smallPlantel = $planteles->last();
            $ejeDefault = (string) $ejes->first()->codigo_eje;
            $fechaInicioHist = now()->subMonths(6)->toDateString();

            for ($i = 1; $i <= 1090; $i++) {
                // Exactamente 18 caracteres: SBOX (4) + 000001 (6) + HNTNRR (6) + 01 (2) = 18
                $curp = sprintf('SBOX%06dHNTNRR%02d', $i, $i % 99);
                $email = sprintf('sandbox.alumno.%04d@sandbox.itnn.edu.mx', $i);
                $folioInscripcion = sprintf('INS-SBX-%04d', $i);

                if ($i > 1084) {
                    $clavePlantel = (string) $smallPlantel->clave_plantel;
                } else {
                    $idx = ($i - 1) % max($plantelCount - 1, 1);
                    $clavePlantel = (string) $planteles[$idx]->clave_plantel;
                }

                DB::table('personas')->updateOrInsert(
                    ['curp' => $curp],
                    [
                        'nombre' => "Alumno Sandbox {$i}",
                        'primer_apellido' => 'Prueba',
                        'segundo_apellido' => 'Carga',
                        'correo_electronico' => $email,
                    ]
                );

                DB::table('alumnos')->updateOrInsert(
                    ['curp' => $curp],
                    [
                        'numero_control_ems' => sprintf('SBXNC%05d', $i),
                        'semestre' => 6,
                        'promedio_general' => 9.00,
                    ]
                );

                DB::table('cuentas_acceso')->updateOrInsert(
                    ['curp' => $curp],
                    [
                        'correo_acceso' => $email,
                        'metodo_autenticacion' => 'CREDENCIALES',
                        'contrasena_hash' => $passwordHash,
                        'codigo_rol' => 'ALUM',
                        'rol_activo' => 'ALUM',
                        'cuenta_confirmada' => 1,
                        'activo' => 1,
                    ]
                );

                DB::table('historial_alumnos_plantel')->updateOrInsert(
                    [
                        'curp' => $curp,
                        'clave_plantel' => $clavePlantel,
                        'fecha_inicio' => $fechaInicioHist,
                    ],
                    [
                        'codigo_estado' => 'ACT',
                    ]
                );

                DB::table('inscripciones')->updateOrInsert(
                    ['folio_inscripcion' => $folioInscripcion],
                    [
                        'curp_alumno' => $curp,
                        'clave_plantel' => $clavePlantel,
                        'codigo_convocatoria' => $codigoConvocatoria,
                        'codigo_estado' => 'CONF',
                    ]
                );

                DB::table('inscripciones_ejes')->updateOrInsert(
                    [
                        'folio_inscripcion' => $folioInscripcion,
                        'codigo_eje' => $ejeDefault,
                    ],
                    [
                        'curp_docente_asesor' => self::CURP_DOCENTE_SANDBOX,
                    ]
                );

                DB::table('alumno_elegibilidad_eje')->updateOrInsert(
                    [
                        'curp' => $curp,
                        'codigo_eje' => $ejeDefault,
                        'codigo_convocatoria' => $codigoConvocatoria,
                    ],
                    []
                );

                DB::table('alumno_sede_registro')->updateOrInsert(
                    [
                        'curp' => $curp,
                        'clave_plantel' => $clavePlantel,
                        'codigo_convocatoria' => $codigoConvocatoria,
                    ],
                    []
                );

                $exportDataset[] = [
                    'curp' => $curp,
                    'email' => $email,
                    'password' => self::PASSWORD_SANDBOX,
                    'clave_plantel' => $clavePlantel,
                    'folio_inscripcion' => $folioInscripcion,
                ];
            }

            // 7. Exportar dataset JSON para k6
            File::ensureDirectoryExists(base_path('tests/load'));
            File::put(
                base_path('tests/load/sandbox_1090_students.json'),
                json_encode($exportDataset, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)
            );
        });

        // 8. Pre-vuelo obligatorio de cobertura de banco tras exclusión PLT-02
        $gaps = DB::select('CALL sp_auditar_cobertura_banco(?, ?)', [$codigoConvocatoria, 20]);
        if (count($gaps) > 0) {
            throw new \RuntimeException('PRE-VUELO FALLIDO: Cobertura insuficiente de reactivos externos.');
        }

        $this->command?->info('SandboxLoad1090Seeder completado: 1,090 alumnos en 5FN listos y pre-vuelo OK.');
    }
}
