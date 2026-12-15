<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Tabla normalizada 5FN para rastreo de artefactos creados/mutados temporalmente en Sandbox
        DB::unprepared(<<<'SQL'
            CREATE TABLE IF NOT EXISTS sandbox_registros_temporales (
                tipo_entidad VARCHAR(30) NOT NULL,
                clave_registro VARCHAR(50) NOT NULL,
                curp_creador CHAR(18) NULL,
                fecha_creacion DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (tipo_entidad, clave_registro),
                INDEX idx_sandbox_curp_creador (curp_creador)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        SQL);

        DB::unprepared(<<<'SQL'
            CREATE OR REPLACE VIEW vw_sandbox_registros_temporales AS
            SELECT tipo_entidad, clave_registro, curp_creador, fecha_creacion
            FROM sandbox_registros_temporales;
        SQL);

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sandbox_registrar_artefacto');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sandbox_registrar_artefacto(
                IN p_tipo_entidad VARCHAR(30),
                IN p_clave_registro VARCHAR(50),
                IN p_curp_creador CHAR(18)
            )
            BEGIN
                INSERT INTO sandbox_registros_temporales (tipo_entidad, clave_registro, curp_creador, fecha_creacion)
                VALUES (UPPER(TRIM(p_tipo_entidad)), UPPER(TRIM(p_clave_registro)), NULLIF(UPPER(TRIM(COALESCE(p_curp_creador, ''))), ''), NOW())
                ON DUPLICATE KEY UPDATE
                    curp_creador = COALESCE(NULLIF(UPPER(TRIM(COALESCE(p_curp_creador, ''))), ''), curp_creador),
                    fecha_creacion = NOW();
            END;
        SQL);

        // 2. Asegurar plantel par externo del mismo subsistema que 18DCT0100F (CBTIS 100) para Exclusión por Plantel en Sandbox
        $plantelDemoBase = DB::table('planteles_medio_superior')
            ->where('clave_plantel', '18DCT0100F')
            ->first();

        $subsistemaDemo = (string) ($plantelDemoBase?->codigo_subsistema ?? 'UEMSTIS');
        $cpDemo = (string) ($plantelDemoBase?->codigo_postal ?? '63500');
        $asentamientoDemo = (string) ($plantelDemoBase?->id_asentamiento ?? '01XO0');

        $plantelExterno = DB::table('planteles_medio_superior')
            ->where('codigo_subsistema', $subsistemaDemo)
            ->where('clave_plantel', '!=', '18DCT0100F')
            ->where('activo', 1)
            ->where('participa_evento', 1)
            ->orderByRaw("CASE WHEN clave_plantel LIKE '18%' THEN 0 ELSE 1 END")
            ->orderBy('clave_plantel')
            ->first();

        if (!$plantelExterno) {
            $clavePar = '18DCT0200D';
            DB::table('planteles_medio_superior')->updateOrInsert(
                ['clave_plantel' => $clavePar],
                [
                    'codigo_subsistema' => $subsistemaDemo,
                    'nombre' => 'CENTRO DE BACHILLERATO TECNOLÓGICO INDUSTRIAL Y DE SERVICIOS #200 (PAR SANDBOX)',
                    'nombre_corto' => 'CBTIS 200 PAR DEMO',
                    'codigo_postal' => $cpDemo,
                    'id_asentamiento' => $asentamientoDemo,
                    'activo' => 1,
                    'participa_evento' => 1,
                    'tipo_sostenimiento' => 'PUBLICO',
                ]
            );
            $clavePlantelExternoDemo = $clavePar;
        } else {
            $clavePlantelExternoDemo = (string) $plantelExterno->clave_plantel;
        }

        // 3. Sembrar perfiles Demo faltantes (Docente DOC_EMS, Orientador DOC_ORIENT y Autor Externo Sandbox)
        $ahora = now();
        $hashDemo = Hash::make('P@55word&2027');

        $cuentasNuevas = [
            [
                'curp' => 'DEMO010101HNNSDO05',
                'nombre' => 'DOCENTE DEMO',
                'paterno' => 'ACADEMICO',
                'materno' => 'SANDBOX',
                'correo' => 'demo.docente@retoiguana.mx',
                'tel' => '3191234505',
                'genero' => 'F',
                'fecha_nac' => '1985-04-12',
                'rol' => 'DOC_EMS',
                'plantel' => '18DCT0100F',
                'especialidad' => 'Ciencias Experimentales y Matemáticas',
            ],
            [
                'curp' => 'DEMO010101HNNSDO06',
                'nombre' => 'DOCENTE PAR DEMO',
                'paterno' => 'EXTERNO',
                'materno' => 'SANDBOX',
                'correo' => 'demo.docente.par@retoiguana.mx',
                'tel' => '3191234506',
                'genero' => 'M',
                'fecha_nac' => '1984-09-22',
                'rol' => 'DOC_EMS',
                'plantel' => $clavePlantelExternoDemo,
                'especialidad' => 'Ciencias Básicas Multidisciplinarias',
            ],
            [
                'curp' => 'DEMO010101HNNSOR07',
                'nombre' => 'ORIENTADOR VOCACIONAL DEMO',
                'paterno' => 'TUTORIA',
                'materno' => 'SANDBOX',
                'correo' => 'demo.orientador@retoiguana.mx',
                'tel' => '3191234507',
                'genero' => 'M',
                'fecha_nac' => '1987-07-15',
                'rol' => 'DOC_ORIENT',
                'plantel' => '18DCT0100F',
                'especialidad' => 'Orientación Vocacional y Seguimiento Estudiantil',
            ],
        ];

        foreach ($cuentasNuevas as $cta) {
            DB::table('personas')->updateOrInsert(
                ['curp' => $cta['curp']],
                [
                    'nombre' => $cta['nombre'],
                    'primer_apellido' => $cta['paterno'],
                    'segundo_apellido' => $cta['materno'],
                    'correo_electronico' => $cta['correo'],
                    'telefono' => $cta['tel'],
                    'codigo_genero' => $cta['genero'],
                    'fecha_nacimiento' => $cta['fecha_nac'],
                    'codigo_postal' => $cpDemo,
                ]
            );

            DB::table('cuentas_acceso')->updateOrInsert(
                ['curp' => $cta['curp']],
                [
                    'correo_acceso' => $cta['correo'],
                    'contrasena_hash' => $hashDemo,
                    'codigo_rol' => $cta['rol'],
                    'rol_activo' => $cta['rol'],
                    'activo' => 1,
                    'cuenta_confirmada' => 1,
                    'ultimo_acceso' => $ahora,
                ]
            );

            DB::table('docentes')->updateOrInsert(
                ['curp' => $cta['curp']],
                [
                    'clave_plantel_adscripcion' => $cta['plantel'],
                    'especialidad' => $cta['especialidad'],
                ]
            );

            DB::table('usuario_planteles')->updateOrInsert(
                ['curp' => $cta['curp'], 'clave_plantel' => $cta['plantel']],
                [
                    'es_principal' => 1,
                    'activo' => 1,
                    'asignado_por_curp' => 'ADMI010101HNNSXX01',
                    'fecha_asignacion' => $ahora,
                ]
            );

            if (Schema::hasTable('usuario_roles')) {
                DB::table('usuario_roles')->updateOrInsert(
                    ['curp' => $cta['curp'], 'codigo_rol' => $cta['rol']],
                    [
                        'es_principal' => 1,
                        'es_canonico' => 0,
                        'activo' => 1,
                        'asignado_por_curp' => 'ADMI010101HNNSXX01',
                        'fecha_asignacion' => $ahora,
                    ]
                );
            }
        }

        // Asegurar registro docente para DEMO010101HNNSEV04 y asignación RBAC para todas las cuentas base DEMO
        DB::table('docentes')->updateOrInsert(
            ['curp' => 'DEMO010101HNNSEV04'],
            [
                'clave_plantel_adscripcion' => '18DCT0100F',
                'especialidad' => 'Evaluación Académica Colegiada',
            ]
        );

        foreach ([
            'DEMO010101HNNSDR02' => 'DIR_EMS',
            'DEMO010101HNNSCO03' => 'COORD_EMS',
            'DEMO010101HNNSEV04' => 'DOC_EVAL',
        ] as $curpBase => $rolBase) {
            if (Schema::hasTable('usuario_roles')) {
                DB::table('usuario_roles')->updateOrInsert(
                    ['curp' => $curpBase, 'codigo_rol' => $rolBase],
                    [
                        'es_principal' => 1,
                        'es_canonico' => 0,
                        'activo' => 1,
                        'asignado_por_curp' => 'ADMI010101HNNSXX01',
                        'fecha_asignacion' => $ahora,
                    ]
                );
            }
        }

        // 4. Banco inicial Demo STEM (READEM01..10) + Psicométrico Demo (IQDEM01..04, VOCDEM01..04)
        $reactivosDemoStem = [
            [
                'clave' => 'READEM01',
                'asig' => 'MAT_ALG',
                'planteamiento' => '[DEMO] Si 3x + 7 = 22, ¿cuál es el valor real de x?',
                'justificacion' => 'Despejando linealmente: 3x = 15, por lo tanto x = 5.',
                'dif' => 1,
                'opciones' => [
                    ['A', '5', 1],
                    ['B', '3', 0],
                    ['C', '7', 0],
                    ['D', '15', 0],
                ],
            ],
            [
                'clave' => 'READEM02',
                'asig' => 'MAT_CAL',
                'planteamiento' => '[DEMO] ¿Cuál es la derivada de f(x) = x³ - 4x + 9 respecto a x?',
                'justificacion' => 'Aplicando regla de la potencia: 3x² - 4.',
                'dif' => 2,
                'opciones' => [
                    ['A', '3x² - 4', 1],
                    ['B', 'x² - 4', 0],
                    ['C', '3x³ - 4x', 0],
                    ['D', '3x² + 9', 0],
                ],
            ],
            [
                'clave' => 'READEM03',
                'asig' => 'MATEMATICAS',
                'planteamiento' => '[DEMO] En un triángulo rectángulo con catetos de 6 cm y 8 cm, ¿cuánto mide la hipotenusa?',
                'justificacion' => 'Por el teorema de Pitágoras: sqrt(6² + 8²) = sqrt(100) = 10 cm.',
                'dif' => 1,
                'opciones' => [
                    ['A', '10 cm', 1],
                    ['B', '14 cm', 0],
                    ['C', '12 cm', 0],
                    ['D', '48 cm', 0],
                ],
            ],
            [
                'clave' => 'READEM04',
                'asig' => 'FIS_CIN',
                'planteamiento' => '[DEMO] Un automóvil parte del reposo con aceleración constante de 2 m/s². ¿Qué distancia recorre en 5 segundos?',
                'justificacion' => 'd = 0.5 · a · t² = 0.5 · 2 · 25 = 25 m.',
                'dif' => 2,
                'opciones' => [
                    ['A', '25 metros', 1],
                    ['B', '10 metros', 0],
                    ['C', '50 metros', 0],
                    ['D', '15 metros', 0],
                ],
            ],
            [
                'clave' => 'READEM05',
                'asig' => 'FIS_TRA',
                'planteamiento' => '[DEMO] Si se aplica una fuerza horizontal neta de 40 N para desplazar un bloque 6 metros, ¿cuál es el trabajo mecánico realizado?',
                'justificacion' => 'W = F · d = 40 N · 6 m = 240 J.',
                'dif' => 1,
                'opciones' => [
                    ['A', '240 Joules', 1],
                    ['B', '46 Joules', 0],
                    ['C', '120 Joules', 0],
                    ['D', '6.67 Joules', 0],
                ],
            ],
            [
                'clave' => 'READEM06',
                'asig' => 'QUI_EST',
                'planteamiento' => '[DEMO] ¿Qué tipo de enlace predomina en la molécula de cloruro de sodio (NaCl)?',
                'justificacion' => 'Entre un metal alcalino (Na) y un halógeno (Cl) ocurre transferencia electrónica formando enlace iónico.',
                'dif' => 1,
                'opciones' => [
                    ['A', 'Enlace iónico', 1],
                    ['B', 'Enlace covalente no polar', 0],
                    ['C', 'Puente de hidrógeno', 0],
                    ['D', 'Enlace metálico puro', 0],
                ],
            ],
            [
                'clave' => 'READEM07',
                'asig' => 'QUI_EST',
                'planteamiento' => '[DEMO] Una disolución acuosa con pH = 3 se clasifica como:',
                'justificacion' => 'Los valores de pH menores a 7 indican carácter ácido.',
                'dif' => 1,
                'opciones' => [
                    ['A', 'Ácida', 1],
                    ['B', 'Neutra', 0],
                    ['C', 'Básica o alcalina', 0],
                    ['D', 'Anfótera saturada', 0],
                ],
            ],
            [
                'clave' => 'READEM08',
                'asig' => 'BIO_CEL',
                'planteamiento' => '[DEMO] ¿Qué organelo celular es el principal responsable de la síntesis de ATP mediante la respiración aerobia?',
                'justificacion' => 'La mitocondria produce la mayor parte del ATP celular.',
                'dif' => 1,
                'opciones' => [
                    ['A', 'Mitocondria', 1],
                    ['B', 'Lisosoma', 0],
                    ['C', 'Aparato de Golgi', 0],
                    ['D', 'Ribosoma libre', 0],
                ],
            ],
            [
                'clave' => 'READEM09',
                'asig' => 'BIO_CEL',
                'planteamiento' => '[DEMO] En un ecosistema regional, ¿qué nivel trófico ocupan los organismos autótrofos fotosintéticos?',
                'justificacion' => 'Los organismos fotosintéticos transforman energía solar en biomasa primaria como productores.',
                'dif' => 2,
                'opciones' => [
                    ['A', 'Productores primarios', 1],
                    ['B', 'Consumidores secundarios', 0],
                    ['C', 'Descomponedores terciarios', 0],
                    ['D', 'Depredadores tope', 0],
                ],
            ],
            [
                'clave' => 'READEM10',
                'asig' => 'ADM_FUN',
                'planteamiento' => '[DEMO] En contabilidad básica, ¿a qué equivale la ecuación patrimonial fundamental?',
                'justificacion' => 'La estructura financiera básica establece que Activo = Pasivo + Capital Contable.',
                'dif' => 2,
                'opciones' => [
                    ['A', 'Activo = Pasivo + Capital Contable', 1],
                    ['B', 'Activo = Ingresos - Gastos', 0],
                    ['C', 'Capital = Activo + Pasivo', 0],
                    ['D', 'Pasivo = Capital × Activo', 0],
                ],
            ],
        ];

        foreach ($reactivosDemoStem as $item) {
            DB::table('reactivos')->updateOrInsert(
                ['clave_reactivo' => $item['clave']],
                [
                    'codigo_asignatura' => $item['asig'],
                    'curp_autor' => 'DEMO010101HNNSDO06',
                    'clave_plantel_autor' => $clavePlantelExternoDemo,
                    'codigo_subsistema_autor' => $subsistemaDemo,
                    'planteamiento' => $item['planteamiento'],
                    'ruta_imagen' => null,
                    'justificacion' => $item['justificacion'],
                    'nivel_dificultad' => $item['dif'],
                    'codigo_tipo_pregunta' => 'OPC_UNI',
                    'codigo_estado' => 'APRO',
                    'fecha_creacion' => $ahora,
                    'fecha_aprobacion' => $ahora,
                ]
            );

            foreach ($item['opciones'] as $op) {
                DB::table('opciones_respuesta')->updateOrInsert(
                    ['clave_reactivo' => $item['clave'], 'letra_opcion' => $op[0]],
                    [
                        'texto_opcion' => $op[1],
                        'ruta_imagen' => null,
                        'es_correcta' => $op[2],
                    ]
                );
            }
        }

        $reactivosDemoPsi = [
            [
                'clave' => 'IQDEM01',
                'tipo' => 'IQ_LOGICO',
                'area' => null,
                'planteamiento' => '[DEMO] Completa la serie numérica: 2, 6, 12, 20, 30, ___',
                'instrucciones' => 'Identifica la diferencia creciente entre términos consecutivos.',
                'orden' => 101,
                'opciones' => [
                    ['A', '42', 1, 1],
                    ['B', '38', 0, 0],
                    ['C', '40', 0, 0],
                    ['D', '44', 0, 0],
                ],
            ],
            [
                'clave' => 'IQDEM02',
                'tipo' => 'IQ_LOGICO',
                'area' => null,
                'planteamiento' => '[DEMO] Si todos los sensores calibrados envían señal estable y el módulo B envía señal intermitente, se deduce que:',
                'instrucciones' => 'Elige la conclusión lógicamente válida.',
                'orden' => 102,
                'opciones' => [
                    ['A', 'El módulo B no está calibrado.', 1, 1],
                    ['B', 'Ningún sensor funciona correctamente.', 0, 0],
                    ['C', 'El módulo B está apagado por defecto.', 0, 0],
                    ['D', 'Todos los módulos requieren reemplazo.', 0, 0],
                ],
            ],
            [
                'clave' => 'VOCDEM01',
                'tipo' => 'VOCACIONAL_RIASEC',
                'area' => 'I_INVESTIGATIVO',
                'planteamiento' => '[DEMO] ¿Qué actividad disfrutas más al colaborar en un proyecto escolar?',
                'instrucciones' => 'Selecciona la opción que mejor describa tu interés natural.',
                'orden' => 201,
                'opciones' => [
                    ['A', 'Analizar datos, formular hipótesis y comprobar resultados.', 1, 3],
                    ['B', 'Diseñar prototipos físicos, armar circuitos o trabajar con herramientas.', 0, 2],
                    ['C', 'Organizar al equipo, coordinar entregas y presentar avances.', 0, 1],
                    ['D', 'Acompañar y orientar a compañeros en dudas prácticas.', 0, 1],
                ],
            ],
            [
                'clave' => 'VOCDEM02',
                'tipo' => 'VOCACIONAL_RIASEC',
                'area' => 'R_REALISTA',
                'planteamiento' => '[DEMO] Ante una falla en un dispositivo de laboratorio, prefieres:',
                'instrucciones' => 'Elige la respuesta más cercana a tu estilo de acción.',
                'orden' => 202,
                'opciones' => [
                    ['A', 'Inspeccionar conexiones físicas y ajustar componentes paso a paso.', 1, 3],
                    ['B', 'Documentar una guía clara para que otros la consulten.', 0, 2],
                    ['C', 'Investigar causas científicas teóricas del fenómeno.', 0, 2],
                    ['D', 'Coordinar quién se encarga de cada tarea.', 0, 1],
                ],
            ],
        ];

        foreach ($reactivosDemoPsi as $psi) {
            DB::table('reactivos_psicometricos')->updateOrInsert(
                ['clave_reactivo_psi' => $psi['clave']],
                [
                    'codigo_tipo' => $psi['tipo'],
                    'codigo_area' => $psi['area'],
                    'planteamiento' => $psi['planteamiento'],
                    'instrucciones' => $psi['instrucciones'],
                    'ruta_imagen' => null,
                    'orden' => $psi['orden'],
                    'activo' => 1,
                ]
            );

            foreach ($psi['opciones'] as $op) {
                DB::table('opciones_psicometricas')->updateOrInsert(
                    ['clave_reactivo_psi' => $psi['clave'], 'letra_opcion' => $op[0]],
                    [
                        'texto_opcion' => $op[1],
                        'ruta_imagen' => null,
                        'es_correcta' => $op[2],
                        'valor_ponderacion' => $op[3],
                    ]
                );
            }
        }

        // 5. Limpieza puntual de artefactos filtrados de tests sin transacción (REA_TEST_CRIT_01, REATSTSIN01, INSTESTSIN01)
        $reactivosResiduales = ['REA_TEST_CRIT_01', 'REATSTSIN01'];
        DB::table('respuestas_alumnos')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        DB::table('evaluaciones_respuestas')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        DB::table('examenes_reactivos')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        if (Schema::hasTable('imagenes_justificacion')) {
            DB::table('imagenes_justificacion')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        }
        DB::table('metricas_reactivos')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        DB::table('opciones_respuesta')->whereIn('clave_reactivo', $reactivosResiduales)->delete();
        DB::table('reactivos')->whereIn('clave_reactivo', $reactivosResiduales)->delete();

        $foliosInsResidual = DB::table('examenes_hechos')
            ->where('folio_inscripcion', 'INSTESTSIN01')
            ->pluck('folio_examen')
            ->all();
        if (!empty($foliosInsResidual)) {
            DB::table('respuestas_alumnos')->whereIn('folio_examen', $foliosInsResidual)->delete();
            DB::table('evaluaciones_respuestas')->whereIn('folio_examen', $foliosInsResidual)->delete();
            DB::table('examenes_reactivos')->whereIn('folio_examen', $foliosInsResidual)->delete();
            DB::table('examenes_hechos')->whereIn('folio_examen', $foliosInsResidual)->delete();
        }
        $evalPsiResidual = DB::table('evaluaciones_aspirantes')
            ->where('folio_inscripcion', 'INSTESTSIN01')
            ->pluck('folio_evaluacion_psi')
            ->all();
        if (!empty($evalPsiResidual)) {
            DB::table('respuestas_aspirantes_psi')->whereIn('folio_evaluacion_psi', $evalPsiResidual)->delete();
            DB::table('evaluaciones_aspirantes')->whereIn('folio_evaluacion_psi', $evalPsiResidual)->delete();
        }
        DB::table('inscripciones_ejes')->where('folio_inscripcion', 'INSTESTSIN01')->delete();
        DB::table('inscripciones')->where('folio_inscripcion', 'INSTESTSIN01')->delete();

        // 6. sp_sanear_cuentas_demo() blindado en orden estricto hijo -> padre (tablas reales 5FN)
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                -- A. Respuestas y exámenes generados dinámicamente en Sandbox o sobre cuentas DEMO
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                LEFT JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = er.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR er.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR er.folio_examen LIKE 'EXMATEAL0%'
                   OR er.folio_examen LIKE 'EXFISIAL0%'
                   OR er.folio_examen LIKE 'EXQUIMAL0%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE re FROM reprogramacion_evidencia re
                INNER JOIN reprogramacion_ventana rv ON re.codigo_reprogramacion = rv.codigo_reprogramacion
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                -- Eliminar exámenes ensamblados temporalmente en Sandbox (no los folios base EX-SIM-DEMO-%)
                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                -- Resetear folios base de simulación demo
                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR eh.folio_examen LIKE 'EXMATEAL0%'
                   OR eh.folio_examen LIKE 'EXFISIAL0%'
                   OR eh.folio_examen LIKE 'EXQUIMAL0%';

                -- B. Reactivos temporales creados en Sandbox (REASBX%, IQSBX%, VOCSBX% o en sandbox_registros_temporales)
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN reactivos r ON r.clave_reactivo = ra.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN reactivos r ON r.clave_reactivo = xr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE ij FROM imagenes_justificacion ij
                INNER JOIN reactivos r ON r.clave_reactivo = ij.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE mr FROM metricas_reactivos mr
                INNER JOIN reactivos r ON r.clave_reactivo = mr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE o FROM opciones_respuesta o
                INNER JOIN reactivos r ON r.clave_reactivo = o.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE r FROM reactivos r
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

                -- Psicométricos temporales en Sandbox
                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = rap.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE op FROM opciones_psicometricas op
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = op.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rp FROM reactivos_psicometricos rp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%'
                   OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- C. Limpiar psicométricos, documentos, juego Misión Instinto, dictámenes y egresados DEMO
                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                -- D. Eliminar inscripciones creadas en Sandbox (no las inscripciones base INS-DEMO-2027-%)
                DELETE ie FROM inscripciones_ejes ie
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion;

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                -- Restaurar estado confirmado en inscripciones DEMO base
                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                -- Purgar alumnos y docentes efímeros creados exclusivamente en Sandbox (sin auditoría histórica)
                DELETE aee FROM alumno_elegibilidad_eje aee
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = aee.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE asr FROM alumno_sede_registro asr
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = asr.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE hap FROM historial_alumnos_plantel hap
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = hap.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE ue FROM usuario_ejes ue
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ue.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE up FROM usuario_planteles up
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = up.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE ur FROM usuario_roles ur
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ur.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE upe FROM usuario_perfiles upe
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = upe.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE usec FROM usuario_secciones_estado usec
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = usec.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE pu FROM preferencias_usuario pu
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = pu.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE a FROM alumnos a
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'ALUMNO' AND srt.clave_registro = a.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM inscripciones i WHERE i.curp_alumno = a.curp);

                DELETE hdp FROM historial_docentes_plantel hdp
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = hdp.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE pc FROM plantel_coordinadores pc
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = pc.curp_coordinador
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%';

                DELETE d FROM docentes d
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'DOCENTE' AND srt.clave_registro = d.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM reactivos r WHERE r.curp_autor = d.curp)
                  AND NOT EXISTS (SELECT 1 FROM inscripciones_ejes ie WHERE ie.curp_docente_asesor = d.curp);

                DELETE ca FROM cuentas_acceso ca
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = ca.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = ca.curp)
                  AND NOT EXISTS (SELECT 1 FROM convocatoria_planteles_participantes cpp WHERE cpp.curp_valido_por = ca.curp);

                DELETE p FROM personas p
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad IN ('ALUMNO', 'DOCENTE') AND srt.clave_registro = p.curp
                WHERE srt.clave_registro NOT LIKE 'DEMO010101%'
                  AND NOT EXISTS (SELECT 1 FROM cuentas_acceso ca WHERE ca.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM alumnos al WHERE al.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM docentes dc WHERE dc.curp = p.curp)
                  AND NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos aea WHERE aea.curp_actor = p.curp);

                -- E. Restaurar datos canónicos de perfiles base DEMO
                UPDATE personas
                SET nombre = 'JUAN CARLOS',
                    primer_apellido = 'HERNANDEZ',
                    segundo_apellido = 'SALAZAR',
                    codigo_genero = 'M',
                    telefono = '3191234501',
                    correo_electronico = 'demo.alumno@retoiguana.mx'
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE alumnos
                SET numero_control_ems = 'DEMO-2027-01',
                    semestre = 4
                WHERE curp = 'DEMO010101HNNSAL01';

                UPDATE personas SET nombre = 'DIRECTOR DEMO', primer_apellido = 'PLANTEL', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'COORDINADOR DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'DOCENTE ASESOR DEMO', primer_apellido = 'EVALUADOR', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'DOCENTE DEMO', primer_apellido = 'ACADEMICO', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'ORIENTADOR VOCACIONAL DEMO', primer_apellido = 'TUTORIA', segundo_apellido = 'SANDBOX', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM sandbox_registros_temporales;
            END;
        SQL);

        // 7. Nuevo SP para editar fechas, sede, modalidad y detalle de fases de convocatoria
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_fase_convocatoria');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_actualizar_fase_convocatoria(
                IN p_codigo_convocatoria VARCHAR(20),
                IN p_codigo_fase VARCHAR(20),
                IN p_nombre VARCHAR(150),
                IN p_modalidad VARCHAR(80),
                IN p_sede VARCHAR(150),
                IN p_descripcion TEXT,
                IN p_regla_clave TEXT,
                IN p_fecha_inicio DATETIME,
                IN p_fecha_fin DATETIME,
                IN p_activa TINYINT(1)
            )
            BEGIN
                START TRANSACTION;

                IF NOT EXISTS (
                    SELECT 1 FROM fases_convocatoria
                    WHERE codigo_convocatoria = p_codigo_convocatoria
                      AND codigo_fase = p_codigo_fase
                    FOR UPDATE
                ) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[404] La fase indicada no pertenece a la convocatoria seleccionada.';
                END IF;

                IF TRIM(COALESCE(p_nombre, '')) = '' THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] El nombre de la fase es obligatorio.';
                END IF;

                IF p_fecha_fin < p_fecha_inicio THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] La fecha de cierre de la fase no puede ser anterior al inicio.';
                END IF;

                UPDATE fases_convocatoria
                SET nombre = TRIM(p_nombre),
                    modalidad = COALESCE(NULLIF(TRIM(COALESCE(p_modalidad, '')), ''), modalidad),
                    sede = COALESCE(NULLIF(TRIM(COALESCE(p_sede, '')), ''), sede),
                    descripcion = NULLIF(TRIM(COALESCE(p_descripcion, '')), ''),
                    regla_clave = NULLIF(TRIM(COALESCE(p_regla_clave, '')), ''),
                    fecha_inicio = p_fecha_inicio,
                    fecha_fin = p_fecha_fin,
                    activa = p_activa
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_fase = p_codigo_fase;

                COMMIT;
                SELECT * FROM vw_fases_convocatoria
                WHERE codigo_convocatoria = p_codigo_convocatoria
                  AND codigo_fase = p_codigo_fase
                LIMIT 1;
            END;
        SQL);

        // 8. Blindaje SQL en sp_rbac_actualizar_usuario: prohibición absoluta de cambio de contraseña y aislamiento Sandbox/DEMO
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_rbac_actualizar_usuario');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_rbac_actualizar_usuario(
                IN p_curp_actor CHAR(18),
                IN p_curp_objetivo CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(80),
                IN p_segundo_apellido VARCHAR(80),
                IN p_correo VARCHAR(150),
                IN p_telefono VARCHAR(20),
                IN p_contrasena_hash VARCHAR(255),
                IN p_clave_plantel VARCHAR(30),
                IN p_permitir_mismo_nivel TINYINT(1)
            )
            BEGIN
                DECLARE v_es_canonico TINYINT(1) DEFAULT 0;

                START TRANSACTION;

                IF UPPER(TRIM(p_curp_actor)) LIKE 'DEMO%'
                   AND NOT (
                       UPPER(TRIM(p_curp_objetivo)) LIKE 'DEMO%'
                       OR EXISTS (
                           SELECT 1 FROM sandbox_registros_temporales srt
                           WHERE srt.tipo_entidad IN ('ALUMNO', 'DOCENTE')
                             AND srt.clave_registro = UPPER(TRIM(p_curp_objetivo))
                       )
                   ) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] Las cuentas Demo solo pueden gestionar registros Demo del entorno Sandbox.';
                END IF;

                IF TRIM(COALESCE(p_contrasena_hash, '')) <> ''
                   AND (
                       UPPER(TRIM(p_curp_actor)) LIKE 'DEMO%'
                       OR UPPER(TRIM(p_curp_objetivo)) LIKE 'DEMO%'
                       OR EXISTS (
                           SELECT 1 FROM sandbox_registros_temporales srt
                           WHERE srt.tipo_entidad IN ('ALUMNO', 'DOCENTE')
                             AND srt.clave_registro = UPPER(TRIM(p_curp_objetivo))
                       )
                   ) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[403] En el entorno Sandbox o cuentas Demo está prohibido modificar contraseñas.';
                END IF;

                CALL sp_rbac_validar_gestion_usuario(p_curp_actor, p_curp_objetivo, p_permitir_mismo_nivel, NULL, 1);

                IF TRIM(COALESCE(p_nombre, '')) = '' OR TRIM(COALESCE(p_primer_apellido, '')) = '' OR TRIM(COALESCE(p_correo, '')) = '' THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[422] Nombre, primer apellido y correo son obligatorios.';
                END IF;

                IF EXISTS (SELECT 1 FROM cuentas_acceso WHERE correo_acceso = TRIM(p_correo) AND curp <> p_curp_objetivo) THEN
                    ROLLBACK;
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = '[409] El correo institucional ya está asignado a otra cuenta.';
                END IF;

                SELECT COALESCE(es_canonico, 0) INTO v_es_canonico
                FROM cuentas_acceso WHERE curp = p_curp_objetivo FOR UPDATE;

                UPDATE personas
                SET nombre = TRIM(p_nombre),
                    primer_apellido = TRIM(p_primer_apellido),
                    segundo_apellido = NULLIF(TRIM(COALESCE(p_segundo_apellido, '')), ''),
                    correo_electronico = LOWER(TRIM(p_correo)),
                    telefono = COALESCE(NULLIF(TRIM(COALESCE(p_telefono, '')), ''), telefono)
                WHERE curp = p_curp_objetivo;

                UPDATE cuentas_acceso
                SET correo_acceso = LOWER(TRIM(p_correo)),
                    contrasena_hash = CASE WHEN TRIM(COALESCE(p_contrasena_hash, '')) <> '' THEN p_contrasena_hash ELSE contrasena_hash END
                WHERE curp = p_curp_objetivo;

                IF TRIM(COALESCE(p_clave_plantel, '')) <> '' AND v_es_canonico = 0 THEN
                    UPDATE usuario_planteles SET es_principal = 0 WHERE curp = p_curp_objetivo;
                    INSERT INTO usuario_planteles (curp, clave_plantel, es_principal, activo, asignado_por_curp, fecha_asignacion)
                    VALUES (p_curp_objetivo, UPPER(TRIM(p_clave_plantel)), 1, 1, p_curp_actor, NOW())
                    ON DUPLICATE KEY UPDATE
                        es_principal = 1,
                        activo = 1,
                        asignado_por_curp = p_curp_actor,
                        fecha_asignacion = NOW();

                    UPDATE docentes
                    SET clave_plantel_adscripcion = UPPER(TRIM(p_clave_plantel))
                    WHERE curp = p_curp_objetivo;
                END IF;

                COMMIT;
                SELECT * FROM vw_usuarios_roles_asignacion WHERE curp = p_curp_objetivo LIMIT 1;
            END;
        SQL);
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_fase_convocatoria');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sandbox_registrar_artefacto');
        DB::unprepared('DROP VIEW IF EXISTS vw_sandbox_registros_temporales');
        DB::unprepared('DROP TABLE IF EXISTS sandbox_registros_temporales');
    }
};
