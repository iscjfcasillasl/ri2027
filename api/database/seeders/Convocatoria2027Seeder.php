<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\Convocatoria;
use App\Models\CronogramaConvocatoria;
use App\Models\EstimuloConvocatoria;
use App\Models\FaseConvocatoria;
use App\Models\TrackConvocatoria;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class Convocatoria2027Seeder extends Seeder
{
    public function run(): void
    {
        // 1. Convocatoria Oficial Reto Iguana 2027
        Convocatoria::updateOrCreate(
            ['codigo_convocatoria' => 'CONV2027'],
            [
                'nombre' => 'Olimpiada Regional del Conocimiento Reto Iguana 2027',
                'anio' => 2027,
                'periodo' => 'Enero - Junio 2027',
                'lema' => 'Descubre tu talento, impulsa tu futuro',
                'institucion_convocante' => 'Tecnológico Nacional de México / Instituto Tecnológico del Norte de Nayarit',
                'objetivo_general' => 'Fomentar vocaciones científicas y tecnológicas en estudiantes del Nivel Medio Superior de Nayarit y la región occidente, reconociendo el talento académico en ciencias básicas y áreas formativas afines a las carreras de ingeniería que oferta el ITNN.',
                'sitio_web' => 'https://nortenayarit.tecnm.mx/retoiguana',
                'correo_contacto' => 'retoiguana@nortenayarit.tecnm.mx',
                'redes_sociales' => '@ITNorteNayarit',
                'sede_campus' => 'Campus Ruiz, Nayarit, México',
                'es_gratuita' => true,
                'fecha_inicio_inscripcion' => '2027-02-01',
                'fecha_cierre_inscripcion' => '2027-02-28',
                'fecha_evento' => '2027-05-20',
                'activo' => true,
            ]
        );

        // 2. Tracks Disciplinares
        $tracks = [
            [
                'codigo_track' => 'TRACKTIC',
                'codigo_convocatoria' => 'CONV2027',
                'nombre' => 'Lógica y Ciencias Exactas',
                'carrera_alineada' => 'Ingeniería en Tecnologías de la Información y Comunicaciones (ITIC)',
                'disciplinas' => 'Matemáticas, Física, Lógica Computacional, Algoritmos Básicos',
                'color_hex' => '#0F766E',
                'icono' => 'heroicon-o-cpu-chip',
                'orden' => 1,
            ],
            [
                'codigo_track' => 'TRACKIGE',
                'codigo_convocatoria' => 'CONV2027',
                'nombre' => 'Económico-Administrativo',
                'carrera_alineada' => 'Ingeniería en Gestión Empresarial (IGE)',
                'disciplinas' => 'Administración, Contabilidad, Economía, Matemáticas Financieras',
                'color_hex' => '#D97706',
                'icono' => 'heroicon-o-chart-bar-square',
                'orden' => 2,
            ],
            [
                'codigo_track' => 'TRACKIDC',
                'codigo_convocatoria' => 'CONV2027',
                'nombre' => 'Ciencias Naturales y Entorno',
                'carrera_alineada' => 'Ingeniería en Desarrollo Comunitario (IDC)',
                'disciplinas' => 'Química, Biología, Ecología, Desarrollo Sustentable, Ciencias Sociales',
                'color_hex' => '#15803D',
                'icono' => 'heroicon-o-globe-americas',
                'orden' => 3,
            ],
        ];

        foreach ($tracks as $track) {
            $disciplinas = (string) $track['disciplinas'];

            // 5FN Fase 1: las disciplinas ya no son una columna CSV del track;
            // se persisten de forma atómica mediante el procedimiento almacenado.
            unset($track['disciplinas']);

            TrackConvocatoria::updateOrCreate(
                ['codigo_track' => $track['codigo_track']],
                $track
            );

            DB::statement('CALL sp_guardar_track_disciplinas(?, ?)', [
                $track['codigo_track'],
                $disciplinas,
            ]);
        }

        // 3. Fases de la Convocatoria
        $fases = [
            [
                'codigo_fase' => 'FASE1LOC',
                'codigo_convocatoria' => 'CONV2027',
                'numero_fase' => 1,
                'nombre' => 'Fase 1: Eliminatoria Local por Subsistema',
                'modalidad' => 'En línea / Asíncrona síncrona en laboratorios escolares de plantel',
                'sede' => 'Laboratorios de Cómputo del Plantel de Origen',
                'descripcion' => 'Aplicación simultánea mediante la plataforma digital ITNN con banco dinámico de 30 reactivos, temporizador sincronizado y control de sesión.',
                'regla_clave' => 'Regla de Exclusión Estricta por Plantel: ningún alumno recibe reactivos elaborados por docentes de su propia institución.',
                'fecha_inicio' => '2027-04-12 08:00:00',
                'fecha_fin' => '2027-04-16 18:00:00',
                'activa' => true,
            ],
            [
                'codigo_fase' => 'FASEINT',
                'codigo_convocatoria' => 'CONV2027',
                'numero_fase' => 2,
                'nombre' => 'Fase Intermedia: Liberación de Reactivos Críticos',
                'modalidad' => 'Plataforma Web ITNN / Revisión Colegiada',
                'sede' => 'Comité Evaluador ITNN',
                'descripcion' => 'Análisis psicométrico de discriminación e índice de error. Liberación pedagógica de reactivos con índice de dificultad crítico (>= 75% error) para nivelación académica.',
                'regla_clave' => 'Transparencia pedagógica sin vulnerar la integridad de los bancos reservados para la gran final.',
                'fecha_inicio' => '2027-04-22 09:00:00',
                'fecha_fin' => '2027-04-30 23:59:59',
                'activa' => false,
            ],
            [
                'codigo_fase' => 'FASE2FIN',
                'codigo_convocatoria' => 'CONV2027',
                'numero_fase' => 3,
                'nombre' => 'Fase 2: Gran Final Presencial y Desafío STEM',
                'modalidad' => 'Presencial',
                'sede' => 'Instituto Tecnológico del Norte de Nayarit - Campus Ruiz',
                'descripcion' => 'Jornada presencial con los mejores puntajes de cada track y subsistema. Evaluación en tiempo real y Ruta Iguana de Orientación Vocacional STEM.',
                'regla_clave' => 'Evaluación en vivo y premiación oficial con presencia de directores y comités evaluadores.',
                'fecha_inicio' => '2027-05-20 08:00:00',
                'fecha_fin' => '2027-05-21 17:00:00',
                'activa' => false,
            ],
        ];

        foreach ($fases as $fase) {
            FaseConvocatoria::updateOrCreate(
                ['codigo_convocatoria' => $fase['codigo_convocatoria'], 'codigo_fase' => $fase['codigo_fase']],
                $fase
            );
        }

        // 4. Cronograma Oficial
        $cronograma = [
            [
                'codigo_hito' => 'HITO01',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 1,
                'fecha_texto' => '01 feb - 28 feb 2027',
                'fecha_inicio' => '2027-02-01',
                'fecha_fin' => '2027-02-28',
                'actividad' => 'Apertura de registro y pre-inscripción de planteles, directores, docentes y alumnos',
                'sede_canal' => 'Portal Oficial Reto Iguana',
            ],
            [
                'codigo_hito' => 'HITO02',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 2,
                'fecha_texto' => '01 mar - 15 mar 2027',
                'fecha_inicio' => '2027-03-01',
                'fecha_fin' => '2027-03-15',
                'actividad' => 'Carga y validación colegiada de reactivos por docentes evaluadores de cada plantel',
                'sede_canal' => 'Panel del Comité Evaluador ITNN',
            ],
            [
                'codigo_hito' => 'HITO03',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 3,
                'fecha_texto' => '22 mar - 26 mar 2027',
                'fecha_inicio' => '2027-03-22',
                'fecha_fin' => '2027-03-26',
                'actividad' => 'Simulacros técnicos y calibración de plataforma para estudiantes y planteles',
                'sede_canal' => 'En línea (Entorno de Pruebas)',
            ],
            [
                'codigo_hito' => 'HITO04',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 4,
                'fecha_texto' => '12 abr - 16 abr 2027',
                'fecha_inicio' => '2027-04-12',
                'fecha_fin' => '2027-04-16',
                'actividad' => 'Jornada Oficial de Aplicación - Fase 1 Local por Subsistema',
                'sede_canal' => 'Laboratorios de Planteles de Origen',
            ],
            [
                'codigo_hito' => 'HITO05',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 5,
                'fecha_texto' => '22 abr 2027',
                'fecha_inicio' => '2027-04-22',
                'fecha_fin' => '2027-04-22',
                'actividad' => 'Publicación de finalistas y liberación de reactivos críticos para retroalimentación',
                'sede_canal' => 'Portal Oficial y Redes ITNN',
            ],
            [
                'codigo_hito' => 'HITO06',
                'codigo_convocatoria' => 'CONV2027',
                'orden' => 6,
                'fecha_texto' => '20 may - 21 may 2027',
                'fecha_inicio' => '2027-05-20',
                'fecha_fin' => '2027-05-21',
                'actividad' => 'Gran Final Presencial, Desafío STEM y Ceremonia de Premiación',
                'sede_canal' => 'Campus ITNN Ruiz Nayarit',
            ],
        ];

        foreach ($cronograma as $hito) {
            CronogramaConvocatoria::updateOrCreate(
                ['codigo_hito' => $hito['codigo_hito']],
                $hito
            );
        }

        // 5. Estímulos Institucionales
        $estimulos = [
            [
                'codigo_estimulo' => 'EST6TO',
                'codigo_convocatoria' => 'CONV2027',
                'tipo_destinatario' => 'ALUMNOS6TO',
                'titulo' => 'Alumnos de 6º Semestre',
                'descripcion' => 'Pase directo a cualquier carrera de ingeniería del ITNN sin examen de admisión + Beca del 100% en inscripción del primer semestre + Medalla oficial y Diploma de Excelencia Académica.',
            ],
            [
                'codigo_estimulo' => 'ESTMENOR',
                'codigo_convocatoria' => 'CONV2027',
                'tipo_destinatario' => 'ALUMNOSMENORES',
                'titulo' => 'Alumnos de 2º y 4º Semestre',
                'descripcion' => 'Constancia de Alto Rendimiento con valor curricular + Incorporación prioritaria al Expediente de Talento STEM ITNN + Kits tecnológicos oficiales.',
            ],
            [
                'codigo_estimulo' => 'ESTPLANTEL',
                'codigo_convocatoria' => 'CONV2027',
                'tipo_destinatario' => 'PLANTEL',
                'titulo' => 'Plantel Campeón',
                'descripcion' => 'Trofeo Conmemorativo "Garra Iguana" al plantel con mayor puntuación global acumulada + Reconocimiento institucional a la excelencia académica y directiva.',
            ],
            [
                'codigo_estimulo' => 'ESTDOCENTE',
                'codigo_convocatoria' => 'CONV2027',
                'tipo_destinatario' => 'DOCENTES',
                'titulo' => 'Docentes Asesores y Evaluadores',
                'descripcion' => 'Constancia institucional de asesoría y validación académica con valor curricular ante la Dirección General del TecNM.',
            ],
        ];

        foreach ($estimulos as $est) {
            EstimuloConvocatoria::updateOrCreate(
                ['codigo_estimulo' => $est['codigo_estimulo']],
                $est
            );
        }
    }
}
