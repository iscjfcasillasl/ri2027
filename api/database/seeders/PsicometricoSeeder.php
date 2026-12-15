<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\AreaVocacional;
use App\Models\OpcionPsicometrica;
use App\Models\ReactivoPsicometrico;
use App\Models\TipoTestPsicometrico;
use Illuminate\Database\Seeder;

class PsicometricoSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Tipos de Test Psicométrico
        TipoTestPsicometrico::updateOrCreate(
            ['codigo_tipo' => 'IQ_LOGICO'],
            [
                'nombre' => 'Test de Razonamiento Lógico e Inteligencia No Verbal',
                'descripcion' => 'Evaluación psicométrica opcional de razonamiento deductivo, matrices lógicas y patrones secuenciales.',
                'es_opcional' => true,
            ]
        );

        TipoTestPsicometrico::updateOrCreate(
            ['codigo_tipo' => 'VOCACIONAL_RIASEC'],
            [
                'nombre' => 'Inventario de Preferencias Vocacionales (Modelo RIASEC)',
                'descripcion' => 'Evaluación estandarizada neutral para identificar afinidades profesionales en 6 dimensiones universales sin sesgo institucional.',
                'es_opcional' => false,
            ]
        );

        // 2. Áreas Vocacionales RIASEC (Completamente neutrales y balanceadas)
        $areas = [
            [
                'codigo_area' => 'R_REALISTA',
                'nombre' => 'Realista / Práctico-Operativo',
                'descripcion' => 'Preferencia por el trabajo práctico, manipulación de objetos, máquinas, herramientas y procesos físicos.',
                'perfil_ocupacional_general' => 'Disciplinas de ingeniería práctica, agronomía, mecánica, electrónica, mantenimiento industrial y tecnología aplicada.',
            ],
            [
                'codigo_area' => 'I_INVESTIGATIVO',
                'nombre' => 'Investigativo / Científico',
                'descripcion' => 'Preferencia por la observación, el análisis metódico de fenómenos naturales y la resolución de problemas abstractos.',
                'perfil_ocupacional_general' => 'Disciplinas de ciencias exactas, física, química, matemáticas, biotecnología, medicina e investigación pura y aplicada.',
            ],
            [
                'codigo_area' => 'A_ARTISTICO',
                'nombre' => 'Artístico / Expresivo-Creativo',
                'descripcion' => 'Preferencia por la creatividad, innovación visual, diseño, expresión lingüística y formas libres de estructuración.',
                'perfil_ocupacional_general' => 'Disciplinas de artes plásticas, arquitectura, diseño gráfico, comunicación visual, literatura y producción multimedia.',
            ],
            [
                'codigo_area' => 'S_SOCIAL',
                'nombre' => 'Social / Humanístico-Asistencial',
                'descripcion' => 'Preferencia por interactuar, ayudar, enseñar, orientar y procurar el bienestar social y comunitario.',
                'perfil_ocupacional_general' => 'Disciplinas de pedagogía, psicología, trabajo social, enfermería, medicina comunitaria y sociología.',
            ],
            [
                'codigo_area' => 'E_EMPRENDEDOR',
                'nombre' => 'Emprendedor / Liderazgo-Gestión',
                'descripcion' => 'Preferencia por liderar equipos, motivar personas, negociar, coordinar proyectos estratégicos e iniciativas productivas.',
                'perfil_ocupacional_general' => 'Disciplinas de administración de empresas, finanzas, mercadotecnia, derecho corporativo y dirección ejecutiva.',
            ],
            [
                'codigo_area' => 'C_CONVENCIONAL',
                'nombre' => 'Convencional / Metódico-Organización',
                'descripcion' => 'Preferencia por la organización sistemática de datos, seguimiento de normas precisas, registro contable y control de procesos.',
                'perfil_ocupacional_general' => 'Disciplinas de contaduría pública, auditoría, estadística, logística, archivonomía y administración de bases de datos.',
            ],
        ];

        foreach ($areas as $area) {
            AreaVocacional::updateOrCreate(['codigo_area' => $area['codigo_area']], $area);
        }

        // 3. Reactivos Vocacionales (18 reactivos, 3 por cada dimensión RIASEC)
        $reactivosVocacionales = [
            // R - Realista
            [
                'clave' => 'VOC_R_01', 'area' => 'R_REALISTA', 'orden' => 1,
                'planteamiento' => 'Me gusta desarmar objetos, reparar aparatos mecánicos o eléctricos y entender cómo funcionan internamente.',
            ],
            [
                'clave' => 'VOC_R_02', 'area' => 'R_REALISTA', 'orden' => 2,
                'planteamiento' => 'Disfruto construir prototipos tangibles, maquetas o estructuras usando materiales y herramientas manuales.',
            ],
            [
                'clave' => 'VOC_R_03', 'area' => 'R_REALISTA', 'orden' => 3,
                'planteamiento' => 'Prefiero trabajar en exteriores, talleres o laboratorios técnicos antes que pasar todo el día frente a papeleo.',
            ],
            // I - Investigativo
            [
                'clave' => 'VOC_I_01', 'area' => 'I_INVESTIGATIVO', 'orden' => 4,
                'planteamiento' => 'Me apasiona plantear hipótesis, experimentar y buscar el fundamento científico detrás de los fenómenos de la naturaleza.',
            ],
            [
                'clave' => 'VOC_I_02', 'area' => 'I_INVESTIGATIVO', 'orden' => 5,
                'planteamiento' => 'Disfruto resolver ecuaciones complejas, acertijos lógicos y analizar estadísticas para descubrir patrones.',
            ],
            [
                'clave' => 'VOC_I_03', 'area' => 'I_INVESTIGATIVO', 'orden' => 6,
                'planteamiento' => 'Dedico tiempo a leer artículos sobre ciencia, divulgación biológica, astronómica o física cuántica.',
            ],
            // A - Artístico
            [
                'clave' => 'VOC_A_01', 'area' => 'A_ARTISTICO', 'orden' => 7,
                'planteamiento' => 'Me resulta estimulante ilustrar, componer melodías, redactar cuentos o crear diseños visuales originales.',
            ],
            [
                'clave' => 'VOC_A_02', 'area' => 'A_ARTISTICO', 'orden' => 8,
                'planteamiento' => 'Valoro mucho la estética, la armonía de colores y la originalidad al presentar cualquier trabajo o proyecto.',
            ],
            [
                'clave' => 'VOC_A_03', 'area' => 'A_ARTISTICO', 'orden' => 9,
                'planteamiento' => 'Prefiero actividades donde pueda expresar mis propias ideas con total libertad creativa sin reglas rígidas.',
            ],
            // S - Social
            [
                'clave' => 'VOC_S_01', 'area' => 'S_SOCIAL', 'orden' => 10,
                'planteamiento' => 'Siento una gran satisfacción cuando explico temas difíciles a mis compañeros y les ayudo a comprenderlos.',
            ],
            [
                'clave' => 'VOC_S_02', 'area' => 'S_SOCIAL', 'orden' => 11,
                'planteamiento' => 'Me intereso activamente por escuchar a las personas cuando tienen problemas emocionales y buscar su bienestar.',
            ],
            [
                'clave' => 'VOC_S_03', 'area' => 'S_SOCIAL', 'orden' => 12,
                'planteamiento' => 'Disfruto participar en brigadas de voluntariado, apoyo comunitario o actividades colectivas de integración social.',
            ],
            // E - Emprendedor
            [
                'clave' => 'VOC_E_01', 'area' => 'E_EMPRENDEDOR', 'orden' => 13,
                'planteamiento' => 'Me entusiasma tomar la iniciativa en proyectos de equipo, coordinar tareas y motivar a otros a cumplir metas.',
            ],
            [
                'clave' => 'VOC_E_02', 'area' => 'E_EMPRENDEDOR', 'orden' => 14,
                'planteamiento' => 'Tengo facilidad para exponer en público, persuadir a otros sobre una idea y negociar soluciones de beneficio mutuo.',
            ],
            [
                'clave' => 'VOC_E_03', 'area' => 'E_EMPRENDEDOR', 'orden' => 15,
                'planteamiento' => 'Me atrae identificar oportunidades para crear emprendimientos, comercializar productos o brindar servicios independientes.',
            ],
            // C - Convencional
            [
                'clave' => 'VOC_C_01', 'area' => 'C_CONVENCIONAL', 'orden' => 16,
                'planteamiento' => 'Soy muy metódico: me gusta clasificar información, llevar agendas detalladas y mantener mis archivos ordenados.',
            ],
            [
                'clave' => 'VOC_C_02', 'area' => 'C_CONVENCIONAL', 'orden' => 17,
                'planteamiento' => 'Disfruto llevar el control de presupuestos, calcular gastos precisos y asegurarme de que las cuentas cuadren al centavo.',
            ],
            [
                'clave' => 'VOC_C_03', 'area' => 'C_CONVENCIONAL', 'orden' => 18,
                'planteamiento' => 'Prefiero trabajar en ambientes con reglas claras, procedimientos bien documentados y estándares de calidad definidos.',
            ],
        ];

        // Opciones tipo escala Likert para el test vocacional
        $escalaLikert = [
            ['letra' => 'A', 'texto' => 'Totalmente en desacuerdo (1)', 'es_correcta' => false, 'ponderacion' => 1],
            ['letra' => 'B', 'texto' => 'En desacuerdo (2)', 'es_correcta' => false, 'ponderacion' => 2],
            ['letra' => 'C', 'texto' => 'De acuerdo (3)', 'es_correcta' => false, 'ponderacion' => 3],
            ['letra' => 'D', 'texto' => 'Totalmente de acuerdo (4)', 'es_correcta' => false, 'ponderacion' => 4],
        ];

        foreach ($reactivosVocacionales as $rv) {
            ReactivoPsicometrico::updateOrCreate(
                ['clave_reactivo_psi' => $rv['clave']],
                [
                    'codigo_tipo' => 'VOCACIONAL_RIASEC',
                    'codigo_area' => $rv['area'],
                    'planteamiento' => $rv['planteamiento'],
                    'instrucciones' => 'Indica qué tan de acuerdo estás con la afirmación.',
                    'orden' => $rv['orden'],
                    'activo' => true,
                ]
            );

            foreach ($escalaLikert as $opt) {
                OpcionPsicometrica::updateOrCreate(
                    [
                        'clave_reactivo_psi' => $rv['clave'],
                        'letra_opcion' => $opt['letra'],
                    ],
                    [
                        'texto_opcion' => $opt['texto'],
                        'es_correcta' => $opt['es_correcta'],
                        'valor_ponderacion' => $opt['ponderacion'],
                    ]
                );
            }
        }

        // 4. Reactivos de Medición de IQ Opcional (Razonamiento Lógico-Abstracto)
        $reactivosIQ = [
            [
                'clave' => 'IQ_001',
                'orden' => 1,
                'planteamiento' => '¿Qué número continúa la serie lógica? 2, 6, 12, 20, 30, ?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '40', 'correcta' => false],
                    ['letra' => 'B', 'texto' => '42', 'correcta' => true],
                    ['letra' => 'C', 'texto' => '38', 'correcta' => false],
                    ['letra' => 'D', 'texto' => '44', 'correcta' => false],
                ],
            ],
            [
                'clave' => 'IQ_002',
                'orden' => 2,
                'planteamiento' => 'Analogía lógica: "CÍRCULO es a ESFERA como CUADRADO es a..."',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Prisma', 'correcta' => false],
                    ['letra' => 'B', 'texto' => 'Pirámide', 'correcta' => false],
                    ['letra' => 'C', 'texto' => 'Cubo', 'correcta' => true],
                    ['letra' => 'D', 'texto' => 'Rectángulo', 'correcta' => false],
                ],
            ],
            [
                'clave' => 'IQ_003',
                'orden' => 3,
                'planteamiento' => 'Si todos los A son B, y algunos B son C, ¿cuál conclusión es lógicamente necesaria?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Todos los A son C', 'correcta' => false],
                    ['letra' => 'B', 'texto' => 'Ningún A es C', 'correcta' => false],
                    ['letra' => 'C', 'texto' => 'Todos los C son A', 'correcta' => false],
                    ['letra' => 'D', 'texto' => 'No se puede afirmar con certeza que algún A sea C', 'correcta' => true],
                ],
            ],
            [
                'clave' => 'IQ_004',
                'orden' => 4,
                'planteamiento' => 'En una matriz 3x3 de rotación horaria de 90°: Posición 1: flecha arriba (↑), Posición 2: flecha derecha (→), Posición 3: flecha abajo (↓). ¿Qué flecha corresponde a la Posición 4?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'Flecha izquierda (←)', 'correcta' => true],
                    ['letra' => 'B', 'texto' => 'Flecha arriba (↑)', 'correcta' => false],
                    ['letra' => 'C', 'texto' => 'Flecha diagonal (↗)', 'correcta' => false],
                    ['letra' => 'D', 'texto' => 'Flecha diagonal (↘)', 'correcta' => false],
                ],
            ],
            [
                'clave' => 'IQ_005',
                'orden' => 5,
                'planteamiento' => '¿Qué término completa la secuencia? AZ, BY, CX, DW, ?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => 'ET', 'correcta' => false],
                    ['letra' => 'B', 'texto' => 'EV', 'correcta' => true],
                    ['letra' => 'C', 'texto' => 'FU', 'correcta' => false],
                    ['letra' => 'D', 'texto' => 'EU', 'correcta' => false],
                ],
            ],
            [
                'clave' => 'IQ_006',
                'orden' => 6,
                'planteamiento' => 'Un reloj se adelanta 3 minutos cada 2 horas. Si se sincroniza al mediodía (12:00 PM), ¿qué hora marcará cuando en realidad sean las 8:00 PM del mismo día?',
                'opciones' => [
                    ['letra' => 'A', 'texto' => '8:09 PM', 'correcta' => false],
                    ['letra' => 'B', 'texto' => '8:12 PM', 'correcta' => true],
                    ['letra' => 'C', 'texto' => '8:15 PM', 'correcta' => false],
                    ['letra' => 'D', 'texto' => '8:06 PM', 'correcta' => false],
                ],
            ],
        ];

        foreach ($reactivosIQ as $riq) {
            ReactivoPsicometrico::updateOrCreate(
                ['clave_reactivo_psi' => $riq['clave']],
                [
                    'codigo_tipo' => 'IQ_LOGICO',
                    'codigo_area' => null,
                    'planteamiento' => $riq['planteamiento'],
                    'instrucciones' => 'Selecciona la única opción lógica correcta.',
                    'orden' => $riq['orden'],
                    'activo' => true,
                ]
            );

            foreach ($riq['opciones'] as $opt) {
                OpcionPsicometrica::updateOrCreate(
                    [
                        'clave_reactivo_psi' => $riq['clave'],
                        'letra_opcion' => $opt['letra'],
                    ],
                    [
                        'texto_opcion' => $opt['texto'],
                        'es_correcta' => $opt['correcta'],
                        'valor_ponderacion' => $opt['correcta'] ? 1 : 0,
                    ]
                );
            }
        }
    }
}
