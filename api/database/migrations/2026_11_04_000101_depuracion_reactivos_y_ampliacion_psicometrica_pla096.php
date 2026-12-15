<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Saneamiento definitivo de reactivos dummy en el banco STEM y ampliación
     * del catálogo psicométrico (IQ Lógico y Vocacional RIASEC) — PLA-096.
     */
    public function up(): void
    {
        // 1. DEPURE DE REACTIVOS DUMMY EN EL BANCO STEM PRINCIPAL
        $reactivosEnriquecidos = [
            'REA_AJENO_01' => [
                'asignatura' => 'FIS_CIN',
                'planteamiento' => 'Un proyectil es lanzado con una velocidad inicial $$v_0 = 40 \\, \\text{m/s}$$ formando un ángulo $$\\theta = 30^\\circ$$ con respecto a la horizontal. Despreciando la resistencia del aire y considerando $$g = 9.8 \\, \\text{m/s}^2$$, ¿cuál es el alcance horizontal máximo $$R$$ que alcanza el proyectil?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\(141.39 \, \text{m}\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\(81.63 \, \text{m}\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\(163.26 \, \text{m}\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\(102.04 \, \text{m}\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_03' => [
                'asignatura' => 'CALCULO_DIF',
                'planteamiento' => 'Calcula el valor de la integral definida que representa el área bajo la curva de la función cuadrática: $$\\int_{0}^{3} (3x^2 - 2x + 1) \\, dx$$',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\(21\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\(18\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\(24\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\(15\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_04' => [
                'asignatura' => 'BIO_CEL',
                'planteamiento' => 'Durante el proceso de replicación del ADN celular, ¿cuál es la enzima responsable de sintetizar la nueva cadena de nucleótidos agregando bases nitrogenadas complementarias en dirección $$5\' \\to 3\'$$?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'ADN Polimerasa III', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => 'ARN Primasa', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => 'ADN Helicasa', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'ADN Ligasa', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_09' => [
                'asignatura' => 'MAT_ALG',
                'planteamiento' => 'Determina la ecuación en su forma canónica de la circunferencia con centro en el punto $$C(3, -2)$$ y que posee un radio de longitud $$r = 5$$:',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '\((x - 3)^2 + (y + 2)^2 = 25\)', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => '\((x + 3)^2 + (y - 2)^2 = 25\)', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => '\((x - 3)^2 + (y + 2)^2 = 5\)', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => '\((x - 2)^2 + (y + 3)^2 = 25\)', 'correcta' => 0],
                ],
            ],
            'REA_AJENO_010' => [
                'asignatura' => 'BIO_CEL',
                'planteamiento' => 'En la respiración celular aeróbica, ¿en qué compartimento específico de la mitocondria ocurre el ciclo de Krebs (ciclo del ácido cítrico)?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Matriz mitocondrial', 'correcta' => 1],
                    ['letra' => 'B', 'texto' => 'Crestas mitocondriales', 'correcta' => 0],
                    ['letra' => 'C', 'texto' => 'Espacio intermembrana', 'correcta' => 0],
                    ['letra' => 'D', 'texto' => 'Membrana mitocondrial externa', 'correcta' => 0],
                ],
            ],
        ];

        foreach ($reactivosEnriquecidos as $clave => $datos) {
            DB::table('reactivos')
                ->where('clave_reactivo', $clave)
                ->update([
                    'codigo_asignatura' => $datos['asignatura'],
                    'planteamiento' => $datos['planteamiento'],
                    'codigo_estado' => 'APRO',
                ]);

            DB::table('opciones_respuesta')->where('clave_reactivo', $clave)->delete();

            foreach ($datos['opciones'] as $op) {
                DB::table('opciones_respuesta')->insert([
                    'clave_reactivo' => $clave,
                    'letra_opcion' => $op['letra'],
                    'texto_opcion' => $op['texto'],
                    'es_correcta' => $op['correcta'],
                ]);
            }
        }

        // 2. AMPLIACIÓN DEL CATÁLOGO DE IQ LÓGICO (IQ_013 A IQ_018)
        $nuevosIq = [
            [
                'clave' => 'IQ_013',
                'planteamiento' => 'Identifica el número que continúa lógicamente la progresión geométrica: 2, 6, 18, 54, ?',
                'instrucciones' => 'Selecciona la opción que complete el patrón numérico.',
                'orden' => 13,
                'opciones' => [
                    ['letra' => 'A', 'texto' => '162', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => '108', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => '148', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => '216', 'correcta' => 0, 'valor' => 0],
                ],
            ],
            [
                'clave' => 'IQ_014',
                'planteamiento' => 'Si todos los cuadriláteros regulares tienen diagonales perpendiculares y congruentes, y una figura X tiene diagonales de diferente longitud, se deduce necesariamente que:',
                'instrucciones' => 'Deducción silogística formal.',
                'orden' => 14,
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'La figura X no es un cuadrilátero regular.', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => 'La figura X es forzosamente un trapecio.', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => 'La figura X puede ser un cuadrado si sus ángulos son rectos.', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => 'No es posible determinar ninguna conclusión válida.', 'correcta' => 0, 'valor' => 0],
                ],
            ],
            [
                'clave' => 'IQ_015',
                'planteamiento' => '¿Cuál término completa la serie alfanumérica? A1, C4, E9, G16, ?',
                'instrucciones' => 'Analiza el patrón intercalado de letras y cuadrados perfectos.',
                'orden' => 15,
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'I25', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => 'H25', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => 'I20', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => 'J36', 'correcta' => 0, 'valor' => 0],
                ],
            ],
            [
                'clave' => 'IQ_016',
                'planteamiento' => 'Cinco corredores (A, B, C, D, E) llegan a la meta. B llegó antes que C pero después de A. D llegó antes que A y E llegó inmediatamente después de C. ¿Quién llegó en tercer lugar?',
                'instrucciones' => 'Ordenamiento y deducción lógica relacional.',
                'orden' => 16,
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'B', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => 'A', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => 'C', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => 'D', 'correcta' => 0, 'valor' => 0],
                ],
            ],
            [
                'clave' => 'IQ_017',
                'planteamiento' => 'En un engranaje compuesto por 3 ruedas dentadas conectadas en línea: si la rueda 1 gira en sentido horario, ¿en qué sentido gira la rueda 3?',
                'instrucciones' => 'Mecánica y orientación espacial.',
                'orden' => 17,
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Sentido horario.', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => 'Sentido antihorario.', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => 'Permanece fija si tiene diferente número de dientes.', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => 'Depende de la velocidad de giro inicial.', 'correcta' => 0, 'valor' => 0],
                ],
            ],
            [
                'clave' => 'IQ_018',
                'planteamiento' => 'Determina el valor de X en la relación numérica: (4, 9, 25) ; (9, 16, 49) ; (16, 25, X)',
                'instrucciones' => 'Patrón algebraico cuadrático: (\sqrt{a} + \sqrt{b})^2.',
                'orden' => 18,
                'opciones' => [
                    ['letra' => 'A', 'texto' => '81', 'correcta' => 1, 'valor' => 1],
                    ['letra' => 'B', 'texto' => '64', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'C', 'texto' => '100', 'correcta' => 0, 'valor' => 0],
                    ['letra' => 'D', 'texto' => '72', 'correcta' => 0, 'valor' => 0],
                ],
            ],
        ];

        foreach ($nuevosIq as $iq) {
            DB::table('reactivos_psicometricos')->updateOrInsert(
                ['clave_reactivo_psi' => $iq['clave']],
                [
                    'codigo_tipo' => 'IQ_LOGICO',
                    'codigo_area' => null,
                    'planteamiento' => $iq['planteamiento'],
                    'instrucciones' => $iq['instrucciones'],
                    'orden' => $iq['orden'],
                    'activo' => 1,
                ]
            );

            DB::table('opciones_psicometricas')->where('clave_reactivo_psi', $iq['clave'])->delete();
            foreach ($iq['opciones'] as $op) {
                DB::table('opciones_psicometricas')->insert([
                    'clave_reactivo_psi' => $iq['clave'],
                    'letra_opcion' => $op['letra'],
                    'texto_opcion' => $op['texto'],
                    'es_correcta' => $op['correcta'],
                    'valor_ponderacion' => $op['valor'],
                ]);
            }
        }

        // 3. AMPLIACIÓN DEL CATÁLOGO VOCACIONAL RIASEC (VOC_*_05 Y VOC_*_06)
        $nuevosVoc = [
            // R: Realista
            ['clave' => 'VOC_R_05', 'area' => 'R_REALISTA', 'orden' => 25, 'planteamiento' => 'Me motiva ensamblar circuitos electrónicos, configurar routers o armar equipos de computación.'],
            ['clave' => 'VOC_R_06', 'area' => 'R_REALISTA', 'orden' => 26, 'planteamiento' => 'Disfruto supervisar maquinaria agrícola, procesos agroindustriales o sistemas de riego tecnificado.'],
            // I: Investigativo
            ['clave' => 'VOC_I_05', 'area' => 'I_INVESTIGATIVO', 'orden' => 27, 'planteamiento' => 'Me apasiona modelar ecuaciones matemáticas o escribir algoritmos para resolver problemas científicos.'],
            ['clave' => 'VOC_I_06', 'area' => 'I_INVESTIGATIVO', 'orden' => 28, 'planteamiento' => 'Tengo curiosidad por investigar biotecnología, genética de cultivos o análisis microbiológico de aguas.'],
            // A: Artístico
            ['clave' => 'VOC_A_05', 'area' => 'A_ARTISTICO', 'orden' => 29, 'planteamiento' => 'Me gusta diseñar interfaces gráficas intuitivas, aplicaciones móviles interactivas o modelado 3D.'],
            ['clave' => 'VOC_A_06', 'area' => 'A_ARTISTICO', 'orden' => 30, 'planteamiento' => 'Disfruto comunicar ideas científicas mediante recursos audiovisuales, infografías o fotografía técnica.'],
            // S: Social
            ['clave' => 'VOC_S_05', 'area' => 'S_SOCIAL', 'orden' => 31, 'planteamiento' => 'Me entusiasma capacitar y asesorar a productores locales o estudiantes en tecnologías sostenibles.'],
            ['clave' => 'VOC_S_06', 'area' => 'S_SOCIAL', 'orden' => 32, 'planteamiento' => 'Me resulta gratificante organizar jornadas comunitarias de preservación ambiental y salud pública.'],
            // E: Emprendedor
            ['clave' => 'VOC_E_05', 'area' => 'E_EMPRENDEDOR', 'orden' => 33, 'planteamiento' => 'Me motiva formular planes de negocio para comercializar productos tecnológicos o agropecuarios.'],
            ['clave' => 'VOC_E_06', 'area' => 'E_EMPRENDEDOR', 'orden' => 34, 'planteamiento' => 'Disfruto liderar negociaciones, coordinar equipos multidisciplinarios y asumir retos de gestión directiva.'],
            // C: Convencional
            ['clave' => 'VOC_C_05', 'area' => 'C_CONVENCIONAL', 'orden' => 35, 'planteamiento' => 'Prefiero auditar inventarios, verificar balances contables o controlar costos operativos con exactitud.'],
            ['clave' => 'VOC_C_06', 'area' => 'C_CONVENCIONAL', 'orden' => 36, 'planteamiento' => 'Me agrada estructurar bases de datos relacionales, normalizar catálogos y asegurar la integridad de la información.'],
        ];

        $escalaLikert = [
            ['letra' => 'A', 'texto' => 'Totalmente en desacuerdo (1)', 'valor' => 1],
            ['letra' => 'B', 'texto' => 'En desacuerdo (2)', 'valor' => 2],
            ['letra' => 'C', 'texto' => 'De acuerdo (3)', 'valor' => 3],
            ['letra' => 'D', 'texto' => 'Totalmente de acuerdo (4)', 'valor' => 4],
        ];

        foreach ($nuevosVoc as $voc) {
            DB::table('reactivos_psicometricos')->updateOrInsert(
                ['clave_reactivo_psi' => $voc['clave']],
                [
                    'codigo_tipo' => 'VOCACIONAL_RIASEC',
                    'codigo_area' => $voc['area'],
                    'planteamiento' => $voc['planteamiento'],
                    'instrucciones' => 'Indica qué tan identificado te sientes con esta actividad (Escala 1 a 4).',
                    'orden' => $voc['orden'],
                    'activo' => 1,
                ]
            );

            DB::table('opciones_psicometricas')->where('clave_reactivo_psi', $voc['clave'])->delete();
            foreach ($escalaLikert as $lik) {
                DB::table('opciones_psicometricas')->insert([
                    'clave_reactivo_psi' => $voc['clave'],
                    'letra_opcion' => $lik['letra'],
                    'texto_opcion' => $lik['texto'],
                    'es_correcta' => 0,
                    'valor_ponderacion' => $lik['valor'],
                ]);
            }
        }
    }

    public function down(): void
    {
        // Reversión opcional
    }
};
