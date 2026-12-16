<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Livewire\SalaExamen;
use App\Models\Alumno;
use App\Models\Examen;
use App\Models\ExamenReactivo;
use App\Models\Inscripcion;
use App\Models\InscripcionEje;
use App\Models\MetricaReactivo;
use App\Models\OpcionRespuesta;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\Reactivo;
use App\Models\RespuestaAlumno;
use App\Models\Subsistema;
use App\Services\ExamenCronometradoService;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;
use Tests\TestCase;

class SalaExamenCronometradoTest extends TestCase
{
    protected string $folioExamen = 'EX-TEST-CRONO-01';
    protected string $curpAlumno = 'ALUM090909HNNXXX01';
    protected string $clavePlantel = '18DIT0099Z';
    protected string $claveDocente = 'DOCE080808HNNYYY01';
    protected string $clavePlantelDocente = '18DIT0088Y';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Catálogos base
        Subsistema::updateOrCreate(
            ['codigo_subsistema' => 'DGETI'],
            ['nombre' => 'Dirección General de Educación Tecnológica Industrial', 'siglas' => 'DGETI', 'activo' => true]
        );

        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->clavePlantel],
            ['codigo_subsistema' => 'DGETI', 'nombre' => 'CBTIS 99 - Plantel Alumno', 'codigo_postal' => '63000', 'id_asentamiento' => '01X8N', 'activo' => true]
        );

        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->clavePlantelDocente],
            ['codigo_subsistema' => 'DGETI', 'nombre' => 'CBTIS 88 - Plantel Docente', 'codigo_postal' => '63000', 'id_asentamiento' => '01X8N', 'activo' => true]
        );

        // 2. Docente y Alumno
        Persona::updateOrCreate(['curp' => $this->claveDocente], [
            'nombre' => 'DOCENTE AUTOR', 'primer_apellido' => 'DOC', 'correo_electronico' => 'docente_crono@test.edu',
        ]);
        DB::table('docentes')->updateOrInsert(['curp' => $this->claveDocente], [
            'clave_plantel_adscripcion' => $this->clavePlantelDocente,
        ]);

        Persona::updateOrCreate(['curp' => $this->curpAlumno], [
            'nombre' => 'CARLOS', 'primer_apellido' => 'CRONOMETRADO', 'correo_electronico' => 'alumno_crono@test.edu',
        ]);
        Alumno::updateOrCreate(['curp' => $this->curpAlumno], [
            'semestre' => 6, 'promedio_general' => 9.2,
        ]);

        // 3. Eje y Asignatura
        DB::table('cat_ejes_conocimiento')->updateOrInsert(
            ['codigo_eje' => 'MATEMATICAS'],
            ['nombre' => 'Ciencias Exactas y Matemáticas', 'activo' => true]
        );
        DB::table('asignaturas')->updateOrInsert(
            ['codigo_asignatura' => 'CALCULO_CRONO'],
            ['codigo_eje' => 'MATEMATICAS', 'nombre' => 'Cálculo Diferencial Crono', 'ponderacion_defecto' => 1.0]
        );

        // 4. Convocatoria e Inscripción (PLA-050: CONV-2026 histórico inactivo)
        DB::table('convocatorias')->updateOrInsert(
            ['codigo_convocatoria' => 'CONV-2026'],
            ['nombre' => 'Reto Iguana 2026', 'anio' => 2026, 'activo' => false]
        );

        Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-CRONO-01'],
            [
                'curp_alumno' => $this->curpAlumno,
                'clave_plantel' => $this->clavePlantel,
                'codigo_convocatoria' => 'CONV-2026',
                'codigo_estado' => 'CONF',
            ]
        );

        InscripcionEje::updateOrCreate(
            ['folio_inscripcion' => 'INS-CRONO-01', 'codigo_eje' => 'MATEMATICAS'],
            ['curp_docente_asesor' => null]
        );

        // 5. Crear 3 Reactivos con 4 opciones cada uno (conociendo la opción correcta)
        for ($i = 1; $i <= 3; $i++) {
            $claveReactivo = "REA_CRONO_0{$i}";

            Reactivo::updateOrCreate(
                ['clave_reactivo' => $claveReactivo],
                [
                    'codigo_asignatura' => 'CALCULO_CRONO',
                    'curp_autor' => $this->claveDocente,
                    'clave_plantel_autor' => $this->clavePlantelDocente,
                    'codigo_subsistema_autor' => 'DGETI',
                    'planteamiento' => "Pregunta cronometrada número {$i}: ¿Cuál es el resultado de resolver el reactivo {$i}?",
                    'nivel_dificultad' => 2,
                    'codigo_tipo_pregunta' => 'OPC_UNI',
                    'codigo_estado' => 'APRO',
                ]
            );

            // Opción A: Incorrecta
            OpcionRespuesta::updateOrCreate(
                ['clave_reactivo' => $claveReactivo, 'letra_opcion' => 'A'],
                ['texto_opcion' => "Respuesta incorrecta A para reactivo {$i}", 'es_correcta' => false]
            );

            // Opción B: Correcta (marcada como la solución oficial)
            OpcionRespuesta::updateOrCreate(
                ['clave_reactivo' => $claveReactivo, 'letra_opcion' => 'B'],
                ['texto_opcion' => "Respuesta CORRECTA B para reactivo {$i}", 'es_correcta' => true]
            );

            // Opción C: Incorrecta
            OpcionRespuesta::updateOrCreate(
                ['clave_reactivo' => $claveReactivo, 'letra_opcion' => 'C'],
                ['texto_opcion' => "Respuesta incorrecta C para reactivo {$i}", 'es_correcta' => false]
            );

            // Opción D: Incorrecta
            OpcionRespuesta::updateOrCreate(
                ['clave_reactivo' => $claveReactivo, 'letra_opcion' => 'D'],
                ['texto_opcion' => "Respuesta incorrecta D para reactivo {$i}", 'es_correcta' => false]
            );
        }

        // 6. Crear el examen como hecho 5FN en estado 'PROG' (PLA-059 · 3b)
        RespuestaAlumno::where('folio_examen', $this->folioExamen)->delete();
        DB::table('examenes_hechos')->where('folio_examen', $this->folioExamen)->delete();

        DB::select('CALL sp_asegurar_asignacion_examen(?, ?, ?, ?, ?)', [
            $this->curpAlumno, $this->clavePlantel, 'MATEMATICAS', 'CONV-2026', now()->format('Y-m-d H:i:s'),
        ]);

        DB::select('CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            $this->folioExamen,
            'INS-CRONO-01',
            $this->curpAlumno,
            $this->clavePlantel,
            'MATEMATICAS',
            'CONV-2026',
            now()->format('Y-m-d H:i:s'),
            null,
            null,
            90,
            3,
            null,
            0,
            0,
            'PROG',
        ]);

        for ($i = 1; $i <= 3; $i++) {
            DB::select('CALL sp_asignar_reactivo_examen(?, ?, ?, ?)', [
                $this->folioExamen, "REA_CRONO_0{$i}", $i, 1.00,
            ]);
        }
    }

    public function test_inicio_sesion_activa_examen_y_sincroniza_temporizador_servidor(): void
    {
        $servicio = new ExamenCronometradoService();

        $sesion = $servicio->iniciarOSincronizarSesion($this->folioExamen);

        $this->assertEquals($this->folioExamen, $sesion['folio_examen']);
        $this->assertEquals('INIC', $sesion['codigo_estado']);
        $this->assertFalse($sesion['finalizado']);
        $this->assertGreaterThanOrEqual(5390, $sesion['segundos_restantes']);
        $this->assertLessThanOrEqual(5400, $sesion['segundos_restantes']);
        $this->assertCount(3, $sesion['reactivos']);
    }


    public function test_resiliencia_y_recuperacion_de_avance_tras_reinicio_o_desconexion(): void
    {
        $servicio = new ExamenCronometradoService();

        // 1. Iniciar sesión y guardar respuesta a reactivo 1
        $servicio->iniciarOSincronizarSesion($this->folioExamen);
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_01', 'B');

        // 2. Simular paso del tiempo en el servidor (ej. 10 minutos transcurridos)
        DB::table('examenes_hechos')
            ->where('folio_examen', $this->folioExamen)
            ->update(['fecha_inicio' => now()->subMinutes(10)]);

        // 3. Simular que el alumno recarga el navegador o vuelve tras una pausa
        $sesionRecuperada = $servicio->iniciarOSincronizarSesion($this->folioExamen);

        // El avance guardado debe estar recuperado intacto
        $this->assertArrayHasKey('REA_CRONO_01', $sesionRecuperada['respuestas']);
        $this->assertEquals('B', $sesionRecuperada['respuestas']['REA_CRONO_01']);

        // El tiempo restante debe reflejar exactamente el transcurso real en el servidor (80 minutos = 4800 seg)
        $this->assertGreaterThanOrEqual(4790, $sesionRecuperada['segundos_restantes']);
        $this->assertLessThanOrEqual(4800, $sesionRecuperada['segundos_restantes']);
    }

    public function test_auto_envio_por_expiracion_del_tiempo_reglamentario(): void
    {
        $servicio = new ExamenCronometradoService();
        $servicio->iniciarOSincronizarSesion($this->folioExamen);

        // Responder reactivo 1 (acierto) y reactivo 2 (error)
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_01', 'B'); // Correcta
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_02', 'A'); // Incorrecta

        // Simular que el tiempo del examen expiró (inició hace 95 minutos y duraba 90)
        DB::table('examenes_hechos')
            ->where('folio_examen', $this->folioExamen)
            ->update(['fecha_inicio' => now()->subMinutes(95)]);

        // Al intentar sincronizar o reingresar, el sistema detecta expiración y auto-envía
        $sesionExpirada = $servicio->iniciarOSincronizarSesion($this->folioExamen);

        $this->assertEquals('EXPI', $sesionExpirada['codigo_estado']);
        $this->assertTrue($sesionExpirada['finalizado']);
        $this->assertEquals(0, $sesionExpirada['segundos_restantes']);

        // Regla de Confidencialidad Evaluadora: Antes de dictamen oficial, calificación es nula al alumno
        $this->assertFalse($sesionExpirada['resultados_publicados']);
        $this->assertNull($sesionExpirada['calificacion_obtenida']);
        $this->assertNull($sesionExpirada['aciertos']);

        // En la base de datos interna, la calificación se computó correctamente
        $this->assertEquals(33.33, (float) Examen::find($this->folioExamen)->calificacion_obtenida);

        // Cuando el Comité Evaluador verifica y aprueba la publicación:
        $servicio->verificarYPublicarPorComite($this->folioExamen, 'DOCE080808HNNYYY01');
        $sesionPublicada = $servicio->iniciarOSincronizarSesion($this->folioExamen);
        $this->assertTrue($sesionPublicada['resultados_publicados']);
        $this->assertEquals(1, $sesionPublicada['aciertos']); // Solo REA_CRONO_01 fue correcta
        $this->assertEquals(33.33, $sesionPublicada['calificacion_obtenida']); // 1 de 3 = 33.33%
    }


    public function test_doble_aleatorizacion_reconoce_exactamente_respuesta_correcta(): void
    {
        $servicio = new ExamenCronometradoService();
        $sesion = $servicio->iniciarOSincronizarSesion($this->folioExamen);

        $reactivo = $sesion['reactivos'][0];
        $clave = $reactivo['clave_reactivo'];

        // Verificar que no se expone 'es_correcta' en el payload al cliente (Seguridad)
        foreach ($reactivo['opciones'] as $opcion) {
            $this->assertArrayNotHasKey('es_correcta', $opcion);
            $this->assertArrayHasKey('letra_opcion', $opcion);
            $this->assertArrayHasKey('texto_opcion', $opcion);
        }

        // Guardar la opción B (que en la base de datos es la correcta)
        $guardado = $servicio->guardarRespuesta($this->folioExamen, $clave, 'B');
        $this->assertTrue($guardado['es_correcta']);

        // Guardar la opción C en el reactivo 2 (que en la base de datos es incorrecta)
        $guardado2 = $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_02', 'C');
        $this->assertFalse($guardado2['es_correcta']);
    }

    public function test_calificacion_y_actualizacion_de_metricas_psicometricas_reactivos(): void
    {
        $servicio = new ExamenCronometradoService();
        $servicio->iniciarOSincronizarSesion($this->folioExamen);

        // Responder los 3 reactivos: 2 correctos (B) y 1 incorrecto (A)
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_01', 'B'); // Acierto
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_02', 'B'); // Acierto
        $servicio->guardarRespuesta($this->folioExamen, 'REA_CRONO_03', 'A'); // Error

        // Concluir voluntariamente el examen
        $examenFinal = $servicio->finalizarExamen($this->folioExamen, false);

        $this->assertEquals('EVAL', $examenFinal->codigo_estado);
        $this->assertEquals(66.67, (float) $examenFinal->calificacion_obtenida); // 2 de 3 = 66.67%

        // Verificar que se hayan actualizado las métricas en metricas_reactivos
        $metrica1 = MetricaReactivo::find('REA_CRONO_01');
        $this->assertNotNull($metrica1);
        $this->assertGreaterThanOrEqual(1, $metrica1->total_aplicaciones);
        $this->assertGreaterThanOrEqual(1, $metrica1->total_aciertos);

        $metrica3 = MetricaReactivo::find('REA_CRONO_03');
        $this->assertNotNull($metrica3);
        $this->assertGreaterThanOrEqual(1, $metrica3->total_errores);
    }

    public function test_componente_livewire_sala_examen_interactividad(): void
    {
        Livewire::test(SalaExamen::class, ['folio' => $this->folioExamen])
            ->assertSet('folio_examen', $this->folioExamen)
            ->assertSet('codigo_estado', 'INIC')
            ->assertSet('indice_actual', 0)
            ->call('seleccionarRespuesta', 'REA_CRONO_01', 'B')
            ->assertSet('respuestas.REA_CRONO_01', 'B')
            ->assertSet('indice_actual', 1)
            ->call('preguntaSiguiente')
            ->assertSet('indice_actual', 2)
            ->call('cambiarPregunta', 2)
            ->assertSet('indice_actual', 2)
            ->call('preguntaAnterior')
            ->assertSet('indice_actual', 1)
            ->call('finalizarExamen')
            ->assertSet('finalizado', true)
            ->assertSet('codigo_estado', 'EVAL');
    }
}
