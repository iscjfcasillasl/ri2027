<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Examen;
use App\Services\AsignadorExamenService;
use App\Services\ExamenCronometradoService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-059 · Fase 3b — Integración de `Examen` y de los servicios de asignación
 * y cronometrado con la capa 5FN (vista `vw_examenes_asignados` + SPs).
 *
 * Todo el escenario de prueba se ejecuta dentro de una transacción externa y
 * se revierte en `finally`, por lo que no deja datos residuales.
 */
class IntegracionExamenes5FNTest extends TestCase
{
    private const CURP = 'TSTB900202HNNRRB02';

    private const FOLIO_INSCRIPCION = 'TEST-5FN3B-INS-01';

    private const PLANTEL = '18DIT0099Z';

    private const CONVOCATORIA = 'CONV-2026';

    private const EJE = 'MATEMATICAS';

    private const CURP_EVALUADOR = 'ADMI010101HNNSXX01';

    protected function tearDown(): void
    {
        // Red de seguridad por si una aserción falla antes del rollback.
        DB::table('respuestas_alumnos')->whereIn('folio_examen', function ($query): void {
            $query->select('folio_examen')->from('examenes_hechos')
                ->where('folio_inscripcion', self::FOLIO_INSCRIPCION);
        })->delete();
        DB::table('examenes_hechos')->where('folio_inscripcion', self::FOLIO_INSCRIPCION)->delete();

        parent::tearDown();
    }

    public function test_asignador_integra_padres_hecho_y_vista_sin_escribir_legacy(): void
    {
        DB::beginTransaction();

        try {
            $this->crearEscenario();

            $servicio = app(AsignadorExamenService::class);
            $examen = $servicio->asignarExamenParaInscripcion(self::FOLIO_INSCRIPCION, self::EJE, 90, 3);

            $this->assertInstanceOf(Examen::class, $examen);
            $this->assertSame(self::FOLIO_INSCRIPCION, (string) $examen->folio_inscripcion);
            $this->assertSame(self::CURP, (string) $examen->curp_alumno);
            $this->assertSame(self::PLANTEL, (string) $examen->clave_plantel_alumno);
            $this->assertSame('DGETI', (string) $examen->codigo_subsistema_alumno);
            $this->assertSame(3, (int) $examen->total_reactivos);

            $folio = (string) $examen->folio_examen;

            // El hecho y sus tres padres quedan en la capa 5FN.
            $this->assertTrue(DB::table('examenes_hechos')->where('folio_examen', $folio)->exists());
            $this->assertTrue(DB::table('plantel_oferta_ejes')->where([
                'clave_plantel' => self::PLANTEL,
                'codigo_eje' => self::EJE,
                'codigo_convocatoria' => self::CONVOCATORIA,
            ])->exists());
            $this->assertTrue(DB::table('alumno_elegibilidad_eje')->where([
                'curp' => self::CURP,
                'codigo_eje' => self::EJE,
                'codigo_convocatoria' => self::CONVOCATORIA,
            ])->exists());
            $this->assertTrue(DB::table('alumno_sede_registro')->where([
                'curp' => self::CURP,
                'clave_plantel' => self::PLANTEL,
                'codigo_convocatoria' => self::CONVOCATORIA,
            ])->exists());

            // Los reactivos se asignaron en el hecho 5FN.
            $this->assertSame(3, DB::table('examenes_reactivos')->where('folio_examen', $folio)->count());

            // El servicio NO escribe en una tabla legacy (ya eliminada en 3c).
            $this->assertFalse(Schema::hasTable('examenes'));

            // Reintento idempotente: no duplica el hecho.
            $examenDuplicado = $servicio->asignarExamenParaInscripcion(self::FOLIO_INSCRIPCION, self::EJE, 90, 3);

            $this->assertSame($folio, (string) $examenDuplicado->folio_examen);
            $this->assertSame(
                1,
                DB::table('examenes_hechos')
                    ->where('folio_inscripcion', self::FOLIO_INSCRIPCION)
                    ->where('codigo_eje', self::EJE)
                    ->count(),
                'Reasignar el mismo folio/eje debe ser idempotente.'
            );
        } finally {
            DB::rollBack();
        }
    }

    public function test_transiciones_iniciar_finalizar_verificar_actualizan_hecho_y_vista(): void
    {
        DB::beginTransaction();

        try {
            $this->crearEscenario();

            $folio = (string) app(AsignadorExamenService::class)
                ->asignarExamenParaInscripcion(self::FOLIO_INSCRIPCION, self::EJE, 90, 3)
                ->folio_examen;

            $cronometrado = app(ExamenCronometradoService::class);

            $sesion = $cronometrado->iniciarOSincronizarSesion($folio);
            $this->assertSame('INIC', (string) $sesion['codigo_estado']);
            $this->assertNotNull($sesion['fecha_inicio']);
            $this->assertSame('INIC', (string) DB::table('examenes_hechos')->where('folio_examen', $folio)->value('codigo_estado'));
            $this->assertNotNull(DB::table('examenes_hechos')->where('folio_examen', $folio)->value('fecha_inicio'));

            $finalizado = $cronometrado->finalizarExamen($folio, false);
            $this->assertSame('EVAL', (string) $finalizado->codigo_estado);
            $this->assertNotNull($finalizado->fecha_finalizacion);
            $this->assertSame(0.0, (float) $finalizado->calificacion_obtenida);

            $hecho = DB::table('examenes_hechos')->where('folio_examen', $folio)->first();
            $this->assertSame('EVAL', (string) $hecho->codigo_estado);
            $this->assertNotNull($hecho->fecha_finalizacion);

            $verificado = $cronometrado->verificarYPublicarPorComite($folio, self::CURP_EVALUADOR);

            $this->assertTrue((bool) $verificado->verificado_comite);
            $this->assertTrue((bool) $verificado->resultados_publicados);
            $this->assertSame(self::CURP_EVALUADOR, (string) $verificado->curp_evaluador_verifico);
            $this->assertNotNull($verificado->fecha_verificacion);

            // La vista reconstruye el estado final y la tabla legacy ya no existe.
            $vista = DB::table('vw_examenes_asignados')->where('folio_examen', $folio)->first();
            $this->assertNotNull($vista);
            $this->assertSame(1, (int) $vista->verificado_comite);
            $this->assertSame(1, (int) $vista->resultados_publicados);
            $this->assertFalse(Schema::hasTable('examenes'));
        } finally {
            DB::rollBack();
        }
    }

    /**
     * Crea personas, alumno, inscripción, asignatura, docente y reactivos aprobados.
     */
    private function crearEscenario(): void
    {
        DB::table('personas')->insertOrIgnore([
            'curp' => self::CURP,
            'nombre' => 'ALUMNO',
            'primer_apellido' => 'INTEGRACION',
            'segundo_apellido' => '5FN3B',
            'codigo_genero' => 'M',
        ]);

        DB::table('alumnos')->insertOrIgnore([
            'curp' => self::CURP,
            'semestre' => 6,
            'promedio_general' => 9.0,
        ]);

        DB::table('inscripciones')->insertOrIgnore([
            'folio_inscripcion' => self::FOLIO_INSCRIPCION,
            'curp_alumno' => self::CURP,
            'clave_plantel' => self::PLANTEL,
            'codigo_convocatoria' => self::CONVOCATORIA,
            'codigo_estado' => 'CONF',
        ]);

        $curpDocente = 'DOCE5FN3B000000001';

        DB::table('personas')->insertOrIgnore([
            'curp' => $curpDocente,
            'nombre' => 'DOCENTE',
            'primer_apellido' => 'INTEGRACION',
            'segundo_apellido' => '5FN3B',
            'codigo_genero' => 'M',
        ]);

        DB::table('docentes')->insertOrIgnore([
            'curp' => $curpDocente,
            'clave_plantel_adscripcion' => '18DIT0002B',
        ]);

        DB::table('asignaturas')->insertOrIgnore([
            'codigo_asignatura' => 'CALC_5FN3B',
            'codigo_eje' => self::EJE,
            'nombre' => 'Cálculo Integral 5FN 3B',
            'ponderacion_defecto' => 1.0,
        ]);

        for ($i = 1; $i <= 3; $i++) {
            DB::table('reactivos')->insertOrIgnore([
                'clave_reactivo' => "REA_5FN3B_0{$i}",
                'codigo_asignatura' => 'CALC_5FN3B',
                'curp_autor' => $curpDocente,
                'clave_plantel_autor' => '18DIT0002B',
                'codigo_subsistema_autor' => 'DGETI',
                'planteamiento' => "Reactivo de integración 5FN 3B número {$i}",
                'nivel_dificultad' => 2,
                'codigo_tipo_pregunta' => 'OPC_UNI',
                'codigo_estado' => 'APRO',
            ]);
        }
    }
}
