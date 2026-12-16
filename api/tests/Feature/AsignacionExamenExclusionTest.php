<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Examen;
use App\Models\ExamenReactivo;
use App\Models\Inscripcion;
use App\Models\InscripcionEje;
use App\Models\Persona;
use App\Models\PlantelMedioSuperior;
use App\Models\Reactivo;
use App\Models\Subsistema;
use App\Services\AsignadorExamenService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AsignacionExamenExclusionTest extends TestCase
{
    protected string $plantelAlumno = '18DIT0001A';
    protected string $plantelAjeno = '18DIT0002B';
    protected string $curpAlumno = 'ALUM010101HNNEEE01';

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Asegurar catálogo de subsistema
        Subsistema::updateOrCreate(
            ['codigo_subsistema' => 'DGETI'],
            ['nombre' => 'Dirección General de Educación Tecnológica Industrial', 'siglas' => 'DGETI', 'activo' => true]
        );

        // 2. Asegurar planteles de prueba (PLA-050: ubicación normalizada por asentamiento)
        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->plantelAlumno],
            [
                'codigo_subsistema' => 'DGETI',
                'nombre' => 'CBTIS 100 - Plantel Alumno',
                'codigo_postal' => '63000',
                'id_asentamiento' => '01X8N',
                'activo' => true,
            ]
        );

        PlantelMedioSuperior::updateOrCreate(
            ['clave_plantel' => $this->plantelAjeno],
            [
                'codigo_subsistema' => 'DGETI',
                'nombre' => 'CBTIS 200 - Plantel Ajeno Docente',
                'codigo_postal' => '63000',
                'id_asentamiento' => '01X8N',
                'activo' => true,
            ]
        );

        // 3. Crear docentes de autoría en ambos planteles
        $curpDocentePropio = 'DOCE010101HNNEEE01';
        $curpDocenteAjeno = 'DOCE020202HNNEEE02';

        Persona::updateOrCreate(['curp' => $curpDocentePropio], [
            'nombre' => 'DOCENTE PROPIO', 'primer_apellido' => 'PLANTEL A', 'correo_electronico' => 'docenteA@test.edu',
        ]);
        DB::table('docentes')->updateOrInsert(['curp' => $curpDocentePropio], [
            'clave_plantel_adscripcion' => $this->plantelAlumno,
        ]);

        Persona::updateOrCreate(['curp' => $curpDocenteAjeno], [
            'nombre' => 'DOCENTE AJENO', 'primer_apellido' => 'PLANTEL B', 'correo_electronico' => 'docenteB@test.edu',
        ]);
        DB::table('docentes')->updateOrInsert(['curp' => $curpDocenteAjeno], [
            'clave_plantel_adscripcion' => $this->plantelAjeno,
        ]);

        // 4. Asegurar Eje y Asignatura
        DB::table('cat_ejes_conocimiento')->updateOrInsert(
            ['codigo_eje' => 'MATEMATICAS'],
            ['nombre' => 'Ciencias Exactas y Matemáticas', 'activo' => true]
        );

        DB::table('asignaturas')->updateOrInsert(
            ['codigo_asignatura' => 'CALCULO_DIF'],
            ['codigo_eje' => 'MATEMATICAS', 'nombre' => 'Cálculo Diferencial e Integral', 'ponderacion_defecto' => 1.0]
        );

        // 5. Poblar reactivos de AMBOS planteles
        // Reactivos del MISMO plantel del alumno (DEBEN SER ESTRICTAMENTE EXCLUIDOS)
        for ($i = 1; $i <= 5; $i++) {
            Reactivo::updateOrCreate(
                ['clave_reactivo' => "REA_LOCAL_0{$i}"],
                [
                    'codigo_asignatura' => 'CALCULO_DIF',
                    'curp_autor' => $curpDocentePropio,
                    'clave_plantel_autor' => $this->plantelAlumno, // Plantel del alumno!
                    'codigo_subsistema_autor' => 'DGETI',
                    'planteamiento' => "Reactivo local de cálculo diferencial {$i}",
                    'nivel_dificultad' => 2,
                    'codigo_tipo_pregunta' => 'OPC_UNI',
                    'codigo_estado' => 'APRO',
                ]
            );
        }

        // Reactivos del PLANTEL AJENO (LOS QUE DEBEN ASIGNARSE)
        for ($i = 1; $i <= 10; $i++) {
            Reactivo::updateOrCreate(
                ['clave_reactivo' => "REA_AJENO_0{$i}"],
                [
                    'codigo_asignatura' => 'CALCULO_DIF',
                    'curp_autor' => $curpDocenteAjeno,
                    'clave_plantel_autor' => $this->plantelAjeno, // Plantel ajeno permitido
                    'codigo_subsistema_autor' => 'DGETI',
                    'planteamiento' => "Reactivo de cálculo diferencial para prueba de exclusión {$i}",
                    'nivel_dificultad' => 2,
                    'codigo_tipo_pregunta' => 'OPC_UNI',
                    'codigo_estado' => 'APRO',
                ]
            );
        }

        // 6. Alumno e Inscripción
        Persona::updateOrCreate(['curp' => $this->curpAlumno], [
            'nombre' => 'JUAN CARLOS', 'primer_apellido' => 'TESTER', 'correo_electronico' => 'alumno@test.edu',
        ]);
        Alumno::updateOrCreate(['curp' => $this->curpAlumno], [
            'semestre' => 6, 'promedio_general' => 9.5,
        ]);

        // PLA-050: CONV-2026 es histórico inactivo; la única activa es CONV2027.
        DB::table('convocatorias')->updateOrInsert(
            ['codigo_convocatoria' => 'CONV-2026'],
            [
                'nombre' => 'Reto Iguana 2026', 'anio' => 2026,
                'fecha_inicio_inscripcion' => now()->subDays(10)->toDateString(),
                'fecha_cierre_inscripcion' => now()->addDays(20)->toDateString(),
                'fecha_evento' => now()->addDays(30)->toDateString(),
                'activo' => false,
            ]
        );

        Inscripcion::updateOrCreate(
            ['folio_inscripcion' => 'INS-TEST-EXCLUSION'],
            [
                'curp_alumno' => $this->curpAlumno,
                'clave_plantel' => $this->plantelAlumno,
                'codigo_convocatoria' => 'CONV-2026',
                'codigo_estado' => 'CONF',
            ]
        );

        InscripcionEje::updateOrCreate(
            ['folio_inscripcion' => 'INS-TEST-EXCLUSION', 'codigo_eje' => 'MATEMATICAS'],
            ['curp_docente_asesor' => null]
        );
    }

    public function test_asignador_cumple_estrictamente_regla_de_exclusion_por_plantel(): void
    {
        $servicio = new AsignadorExamenService();

        $examen = $servicio->asignarExamenParaInscripcion(
            'INS-TEST-EXCLUSION',
            'MATEMATICAS',
            90,
            5
        );

        $this->assertInstanceOf(Examen::class, $examen);
        $this->assertEquals('INS-TEST-EXCLUSION', $examen->folio_inscripcion);
        $this->assertEquals($this->plantelAlumno, $examen->clave_plantel_alumno);
        $this->assertEquals(5, $examen->total_reactivos);

        // Obtener los reactivos asignados
        $reactivosAsignados = ExamenReactivo::where('folio_examen', $examen->folio_examen)
            ->join('reactivos', 'examenes_reactivos.clave_reactivo', '=', 'reactivos.clave_reactivo')
            ->select('examenes_reactivos.*', 'reactivos.clave_plantel_autor')
            ->get();

        $this->assertCount(5, $reactivosAsignados);

        // ASERCIÓN CRÍTICA: Ningún reactivo debe pertenecer al plantel del alumno
        foreach ($reactivosAsignados as $item) {
            $this->assertNotEquals(
                $this->plantelAlumno,
                $item->clave_plantel_autor,
                "VIOLACIÓN DE REGLA ABSOLUTA: El reactivo {$item->clave_reactivo} pertenece al plantel del alumno ({$this->plantelAlumno})."
            );
            $this->assertContains($item->clave_plantel_autor, [$this->plantelAjeno, '18DIT0088Y']);
        }

        // Validación mediante el método formal de auditoría del servicio
        $this->assertTrue($servicio->validarCumplimientoExclusion($examen->folio_examen));
    }

    public function test_asignador_filtra_por_subsistema_del_alumno(): void
    {
        $servicio = new AsignadorExamenService();

        $examen = $servicio->asignarExamenParaInscripcion(
            'INS-TEST-EXCLUSION',
            'MATEMATICAS'
        );

        $this->assertEquals('DGETI', $examen->codigo_subsistema_alumno);

        // Verificar que los reactivos asignados correspondan al subsistema DGETI
        $reactivos = ExamenReactivo::where('folio_examen', $examen->folio_examen)
            ->join('reactivos', 'examenes_reactivos.clave_reactivo', '=', 'reactivos.clave_reactivo')
            ->pluck('reactivos.codigo_subsistema_autor');

        foreach ($reactivos as $subsistema) {
            $this->assertEquals('DGETI', $subsistema);
        }
    }
}
