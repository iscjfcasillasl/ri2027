<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\ResultadosInstitucionalesService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-059 · Fase 5b — Resultados institucionales por vista + SP.
 *
 * Verifica que el servicio conserva los campos/estructura de respuesta y que
 * aplica el alcance por rol desde la base de datos (no en PHP).
 */
class ResultadosInstitucionalesServiceTest extends TestCase
{
    private ResultadosInstitucionalesService $servicio;

    protected function setUp(): void
    {
        parent::setUp();

        $this->servicio = new ResultadosInstitucionalesService();
    }

    public function test_vista_de_alumnos_inscritos_expone_contrato_completo(): void
    {
        DB::select('SELECT * FROM vw_alumnos_inscritos_resultados LIMIT 0');

        $fila = DB::table('vw_alumnos_inscritos_resultados')->first();

        $this->assertNotNull($fila);

        foreach ([
            'folio_inscripcion', 'folio_participante_evento', 'curp_alumno',
            'nombre_completo', 'correo_electronico', 'telefono_contacto',
            'clave_plantel', 'nombre_plantel', 'codigo_convocatoria',
            'fecha_inscripcion', 'codigo_estado',
        ] as $columna) {
            $this->assertTrue(property_exists($fila, $columna), "La vista debe exponer {$columna}.");
        }

        $this->assertSame(
            DB::table('inscripciones')->count(),
            DB::table('vw_alumnos_inscritos_resultados')->count()
        );
    }

    public function test_obtener_alumnos_inscritos_aplica_alcance_global_director_y_alumno(): void
    {
        $global = User::query()->where('codigo_rol', 'ADM')->firstOrFail();
        $filasGlobales = $this->servicio->obtenerAlumnosInscritos($global);

        $this->assertNotEmpty($filasGlobales);
        $this->assertSame(DB::table('inscripciones')->count(), count($filasGlobales));
        $this->assertArrayHasKey('folio_inscripcion', $filasGlobales[0]);
        $this->assertArrayHasKey('nombre_completo', $filasGlobales[0]);
        $this->assertArrayHasKey('telefono_contacto', $filasGlobales[0]);

        $fechas = array_column($filasGlobales, 'fecha_inscripcion');
        $ordenadas = $fechas;
        rsort($ordenadas);
        $this->assertSame($ordenadas, $fechas, 'El SP debe ordenar por fecha de inscripción descendente.');

        // Filtro opcional de plantel para rol global.
        $filasFiltradas = $this->servicio->obtenerAlumnosInscritos($global, '18DIT0001A');
        $this->assertNotEmpty($filasFiltradas);

        foreach ($filasFiltradas as $fila) {
            $this->assertSame('18DIT0001A', (string) $fila['clave_plantel']);
        }

        // Director: sólo su plantel.
        $director = User::query()->where('codigo_rol', 'DIR_PLANT')->firstOrFail();
        $claveDirector = $director->clave_plantel_asignada ?? '18DIT0001A';
        $filasDirector = $this->servicio->obtenerAlumnosInscritos($director);

        $this->assertNotEmpty($filasDirector);

        foreach ($filasDirector as $fila) {
            $this->assertSame((string) $claveDirector, (string) $fila['clave_plantel']);
        }

        // Alumno: sólo su propia CURP.
        $alumno = null;
        foreach (User::query()->where('codigo_rol', 'ALUM')->get() as $candidato) {
            if (DB::table('inscripciones')->where('curp_alumno', $candidato->curp)->exists()) {
                $alumno = $candidato;
                break;
            }
        }

        $this->assertNotNull($alumno, 'Debe existir un usuario ALUM con inscripción para la prueba.');

        $filasAlumno = $this->servicio->obtenerAlumnosInscritos($alumno);

        $this->assertNotEmpty($filasAlumno);

        foreach ($filasAlumno as $fila) {
            $this->assertSame((string) $alumno->curp, (string) $fila['curp_alumno']);
        }
    }

    public function test_metricas_departamentales_usan_conteos_de_la_capa_sql(): void
    {
        $vinculacion = $this->servicio->obtenerMetricasDepartamentoItnn('DPTO_VINC');
        $this->assertSame(
            DB::table('planteles_medio_superior')->where('activo', 1)->count(),
            $vinculacion['planteles_activos']
        );
        $this->assertSame(
            DB::table('cuentas_acceso')->whereIn('codigo_rol', ['DIR_PLANT', 'DIR_EMS'])->count(),
            $vinculacion['directores_enlace']
        );

        $planeacion = $this->servicio->obtenerMetricasDepartamentoItnn('DPTO_PLAN');
        $this->assertSame(DB::table('inscripciones')->count(), $planeacion['total_preregistros']);
        $this->assertSame(DB::table('examenes_hechos')->count(), $planeacion['sustentantes_fase1']);

        $academico = $this->servicio->obtenerMetricasDepartamentoItnn('DPTO_ACAD');
        $this->assertSame(DB::table('reactivos')->count(), $academico['reactivos_totales']);
        $this->assertSame(
            DB::table('metricas_reactivos')->where('es_critico', 1)->count(),
            $academico['reactivos_criticos']
        );
        $this->assertSame(DB::table('evaluaciones_aspirantes')->count(), $academico['evaluaciones_psi']);

        $subacademica = $this->servicio->obtenerMetricasDepartamentoItnn('SUB_ACAD');
        $this->assertSame(
            DB::table('det_convocatoria_comite')->where('es_activo', 1)->count(),
            $subacademica['comites_aprobados']
        );
        $this->assertSame(
            DB::table('cuentas_acceso')->where('codigo_rol', 'DOC_EVAL')->count(),
            $subacademica['evaluadores_activos']
        );
        $this->assertSame(
            DB::table('vw_resultados_oficiales_evento')->where('verificado_comite', 1)->count(),
            $subacademica['examenes_dictaminados']
        );

        $this->assertSame([], $this->servicio->obtenerMetricasDepartamentoItnn('DESCONOCIDO'));
    }
}
