<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // 1. Agregar tipo de documento PASE_DIRECTO_ITNN al catálogo si no existe
        if (Schema::hasTable('cat_tipos_documento_expedido')) {
            DB::table('cat_tipos_documento_expedido')->updateOrInsert(
                ['codigo_tipo_documento' => 'PASE_DIRECTO_ITNN'],
                [
                    'codigo_tipo_documento' => 'PASE_DIRECTO_ITNN',
                    'nombre' => 'Acreditación Oficial de Pase Directo al ITNN',
                    'descripcion' => 'Acreditación institucional de admisión directa sin examen al ITNN para sustentantes acreditados en Reto Iguana.',
                    'destinatario_tipo' => 'ALUMNO',
                    'activo' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 2. Registrar plantilla oficial para Pase Directo ITNN
        if (Schema::hasTable('plantillas_reconocimientos')) {
            $convocatoria = DB::table('convocatorias')->where('activo', 1)->value('codigo_convocatoria') ?? 'CONV2027';

            DB::table('plantillas_reconocimientos')->updateOrInsert(
                ['codigo_plantilla' => 'PLANTILLA-PASE-ITNN'],
                [
                    'codigo_plantilla' => 'PLANTILLA-PASE-ITNN',
                    'codigo_convocatoria' => $convocatoria,
                    'codigo_tipo_documento' => 'PASE_DIRECTO_ITNN',
                    'nombre_plantilla' => 'Acreditación Oficial de Pase Directo ITNN',
                    'orientacion' => 'HORIZONTAL',
                    'color_texto_principal' => '#0F766E',
                    'color_texto_acento' => '#FACC15',
                    'texto_introductorio' => 'El Instituto Tecnológico del Norte de Nayarit acredita con orgullo el Pase Directo a:',
                    'texto_motivo' => 'Por su destacada trayectoria y excelencia demostrada en el certamen académico oficial Reto Iguana, otorgando el derecho de inscripción directa a cualquiera de nuestras carreras profesionales.',
                    'texto_legal_acreditacion' => 'Acreditación oficial expedida bajo validación criptográfica y autenticación institucional TecNM / ITNN.',
                    'activo' => 1,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // 3. Agregar columna requiere_evidencia en reactivos si no existe
        if (Schema::hasTable('reactivos') && !Schema::hasColumn('reactivos', 'requiere_evidencia')) {
            Schema::table('reactivos', function (Blueprint $table) {
                $table->tinyInteger('requiere_evidencia')->default(0)->after('codigo_estado');
            });
        }

        // 4. Planteles Demo por Subsistema de Nayarit (participa_evento = 0 para no contaminar rankings)
        if (Schema::hasTable('planteles_medio_superior')) {
            $plantelesDemo = [
                [
                    'clave_plantel' => '18DEMO0001D',
                    'codigo_subsistema' => 'UEMSTIS',
                    'nombre' => 'Centro de Bachillerato Tecnológico Industrial y de Servicios DEMO (CBTis Sandbox)',
                    'nombre_corto' => 'CBTIS DEMO',
                    'codigo_postal' => '63000',
                    'id_asentamiento' => '01X8N',
                    'calle_y_numero' => 'Av. Tecnológico s/n (Entorno Demo)',
                    'telefono_contacto' => '3110000001',
                    'correo_contacto' => 'demo.cbtis@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0002A',
                    'codigo_subsistema' => 'UEMSTAYCM',
                    'nombre' => 'Centro de Bachillerato Tecnológico Agropecuario DEMO (CBTA Sandbox)',
                    'nombre_corto' => 'CBTA DEMO',
                    'codigo_postal' => '63000',
                    'id_asentamiento' => '01X8O',
                    'calle_y_numero' => 'Carretera Acaponeta Km 2 (Entorno Demo)',
                    'telefono_contacto' => '3110000002',
                    'correo_contacto' => 'demo.cbta@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0003C',
                    'codigo_subsistema' => 'CECYTEN',
                    'nombre' => 'Colegio de Estudios Científicos y Tecnológicos de Nayarit DEMO (CECyTEN Sandbox)',
                    'nombre_corto' => 'CECYTEN DEMO',
                    'codigo_postal' => '63010',
                    'id_asentamiento' => '01X8P',
                    'calle_y_numero' => 'Calzada del Panteón s/n (Entorno Demo)',
                    'telefono_contacto' => '3110000003',
                    'correo_contacto' => 'demo.cecyten@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0004B',
                    'codigo_subsistema' => 'COBAEN',
                    'nombre' => 'Colegio de Bachilleres del Estado de Nayarit DEMO (COBAEN Sandbox)',
                    'nombre_corto' => 'COBAEN DEMO',
                    'codigo_postal' => '63010',
                    'id_asentamiento' => '01X8Q',
                    'calle_y_numero' => 'Av. Insurgentes s/n (Entorno Demo)',
                    'telefono_contacto' => '3110000004',
                    'correo_contacto' => 'demo.cobaen@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0005N',
                    'codigo_subsistema' => 'CONALEP',
                    'nombre' => 'Colegio Nacional de Educación Profesional Técnica DEMO (CONALEP Sandbox)',
                    'nombre_corto' => 'CONALEP DEMO',
                    'codigo_postal' => '63010',
                    'id_asentamiento' => '01X8R',
                    'calle_y_numero' => 'Av. del Ejército s/n (Entorno Demo)',
                    'telefono_contacto' => '3110000005',
                    'correo_contacto' => 'demo.conalep@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0006T',
                    'codigo_subsistema' => 'TELEBACHILLERATO',
                    'nombre' => 'Telebachillerato Comunitario del Estado de Nayarit DEMO (TBC Sandbox)',
                    'nombre_corto' => 'TBC DEMO',
                    'codigo_postal' => '63010',
                    'id_asentamiento' => '01X8S',
                    'calle_y_numero' => 'Domicilio Conocido Ejidal (Entorno Demo)',
                    'telefono_contacto' => '3110000006',
                    'correo_contacto' => 'demo.tbc@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
                [
                    'clave_plantel' => '18DEMO0007U',
                    'codigo_subsistema' => 'UAC',
                    'nombre' => 'Escuela Preparatoria DEMO Universidad Autónoma de Nayarit (Prepa UAN Sandbox)',
                    'nombre_corto' => 'PREPA UAN DEMO',
                    'codigo_postal' => '63018',
                    'id_asentamiento' => '01X8T',
                    'calle_y_numero' => 'Ciudad de la Cultura Amado Nervo (Entorno Demo)',
                    'telefono_contacto' => '3110000007',
                    'correo_contacto' => 'demo.uan@retoiguana.mx',
                    'activo' => 1,
                    'participa_evento' => 0,
                    'tipo_sostenimiento' => 'PUBLICO',
                ],
            ];

            foreach ($plantelesDemo as $p) {
                DB::table('planteles_medio_superior')->updateOrInsert(
                    ['clave_plantel' => $p['clave_plantel']],
                    $p
                );
            }
        }

        // 5. Oferta de Ejes para Planteles Demo y Plantel 18DCT0100F
        if (Schema::hasTable('plantel_oferta_ejes')) {
            $convocatoria = DB::table('convocatorias')->where('activo', 1)->value('codigo_convocatoria') ?? 'CONV2027';
            $plantelesParaOferta = ['18DEMO0001D', '18DEMO0002A', '18DEMO0003C', '18DEMO0004B', '18DEMO0005N', '18DEMO0006T', '18DEMO0007U', '18DCT0100F'];
            $ejesValidos = ['MAT', 'FIS', 'QUI', 'BIO', 'ADM', 'MATEMATICAS'];

            foreach ($plantelesParaOferta as $cvePlantel) {
                foreach ($ejesValidos as $cveEje) {
                    DB::table('plantel_oferta_ejes')->updateOrInsert(
                        [
                            'clave_plantel' => $cvePlantel,
                            'codigo_eje' => $cveEje,
                            'codigo_convocatoria' => $convocatoria,
                        ],
                        [
                            'clave_plantel' => $cvePlantel,
                            'codigo_eje' => $cveEje,
                            'codigo_convocatoria' => $convocatoria,
                        ]
                    );
                }
            }
        }

        // 6. Asegurar Exámenes Demo para todos los Alumnos Demo en examenes_hechos
        if (Schema::hasTable('examenes_hechos') && Schema::hasTable('alumnos')) {
            $convocatoria = DB::table('convocatorias')->where('activo', 1)->value('codigo_convocatoria') ?? 'CONV2027';
            $plantelDef = '18DCT0100F';
            $ejes = ['MATEMATICAS', 'FIS', 'QUI', 'BIO', 'ADM'];

            // Reactivos demo para vincular
            $reactivosPool = DB::table('reactivos')
                ->where('codigo_estado', '!=', 'OBSO')
                ->pluck('clave_reactivo')
                ->take(15)
                ->toArray();

            for ($i = 1; $i <= 11; $i++) {
                $idxStr = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
                $curpDemo = "DEMO010101HNNSAL{$idxStr}";
                $folioExamen = "EX-SIM-DEMO-{$idxStr}";
                $folioIns = "INS-DEMO-2027-{$idxStr}";
                $codigoEje = $ejes[($i - 1) % count($ejes)];

                // Verificar si existe la persona
                $personaExiste = DB::table('personas')->where('curp', $curpDemo)->exists();
                if ($personaExiste) {
                    if (Schema::hasTable('alumno_elegibilidad_eje')) {
                        DB::table('alumno_elegibilidad_eje')->updateOrInsert(
                            [
                                'curp' => $curpDemo,
                                'codigo_eje' => $codigoEje,
                                'codigo_convocatoria' => $convocatoria,
                            ],
                            [
                                'curp' => $curpDemo,
                                'codigo_eje' => $codigoEje,
                                'codigo_convocatoria' => $convocatoria,
                            ]
                        );
                    }

                    DB::table('examenes_hechos')->updateOrInsert(
                        ['folio_examen' => $folioExamen],
                        [
                            'folio_examen' => $folioExamen,
                            'folio_inscripcion' => $folioIns,
                            'curp' => $curpDemo,
                            'clave_plantel' => $plantelDef,
                            'codigo_eje' => $codigoEje,
                            'codigo_convocatoria' => $convocatoria,
                            'fecha_programada' => now()->addMinutes(90),
                            'duracion_minutos' => 90,
                            'total_reactivos' => 5,
                            'codigo_estado' => 'PROG',
                        ]
                    );

                    // Insertar reactivos si examenes_reactivos existe
                    if (Schema::hasTable('examenes_reactivos') && count($reactivosPool) >= 5) {
                        for ($rIdx = 0; $rIdx < 5; $rIdx++) {
                            $cReactivo = $reactivosPool[$rIdx % count($reactivosPool)];
                            DB::table('examenes_reactivos')->updateOrInsert(
                                [
                                    'folio_examen' => $folioExamen,
                                    'clave_reactivo' => $cReactivo,
                                ],
                                [
                                    'folio_examen' => $folioExamen,
                                    'clave_reactivo' => $cReactivo,
                                    'orden_presentacion' => $rIdx + 1,
                                    'ponderacion' => 20,
                                ]
                            );
                            if ($rIdx === 2) {
                                DB::table('reactivos')->where('clave_reactivo', $cReactivo)->update(['requiere_evidencia' => 1]);
                            }
                        }
                    }
                }
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasTable('planteles_medio_superior')) {
            DB::table('planteles_medio_superior')->where('clave_plantel', 'like', '18DEMO%')->delete();
        }
        if (Schema::hasTable('plantillas_reconocimientos')) {
            DB::table('plantillas_reconocimientos')->where('codigo_plantilla', 'PLANTILLA-PASE-ITNN')->delete();
        }
        if (Schema::hasTable('cat_tipos_documento_expedido')) {
            DB::table('cat_tipos_documento_expedido')->where('codigo_tipo_documento', 'PASE_DIRECTO_ITNN')->delete();
        }
    }
};
