<?php



declare(strict_types=1);



namespace Tests\Feature;



use App\Models\User;

use App\Services\CatalogoPostalService;

use Illuminate\Support\Facades\DB;

use Illuminate\Support\Facades\Hash;

use Tests\TestCase;



class DirectorEmsDocentesAlumnosYPostalTest extends TestCase

{

    protected function setUp(): void

    {

        parent::setUp();

    }



    /**

     * Prueba 1: Búsqueda omnibox multitermino en una sola línea (CP, Asentamiento, Municipio, Estado).

     */

    public function test_buscador_postal_resuelve_busqueda_unificada_multitermino(): void

    {

        $service = app(CatalogoPostalService::class);



        // Búsqueda por CP y Municipio en una sola línea

        $resTepic = $service->buscarAsentamientosPorTermino('Centro Tepic', 10);

        $this->assertNotEmpty($resTepic, 'Debe encontrar asentamientos para "Centro Tepic"');

        $this->assertStringContainsString('TEPIC', strtoupper($resTepic[0]['municipio']));



        // Búsqueda por CP, Municipio y Estado

        $resNayarit = $service->buscarAsentamientosPorTermino('Compostela Nayarit', 10);

        $this->assertNotEmpty($resNayarit, 'Debe encontrar asentamientos para "Compostela Nayarit"');

        $this->assertEquals('NAYARIT', strtoupper($resNayarit[0]['estado']));



        // Endpoint JSON

        $director = User::where('codigo_rol', 'DIR_EMS')->first() ?? User::first();

        $response = $this->actingAs($director)

            ->getJson('/dashboard/ubicaciones/buscar?q=Centro+Tepic&limite=5');



        $response->assertOk();

        $response->assertJsonStructure(['success', 'total', 'resultados']);

    }



    /**

     * Prueba 2: Director EMS puede editar los datos escolares y número de control de un alumno de su plantel.

     */

    public function test_director_ems_puede_actualizar_alumno_con_matricula_y_semestre(): void

    {

        $director = User::where('codigo_rol', 'DIR_EMS')->first();

        if (!$director) {

            $director = User::create([

                'curp' => 'DIRT800101HNNRXX01',

                'correo_acceso' => 'director.test@ems.edu.mx',

                'contrasena_hash' => Hash::make('P@55word&2027'),

                'codigo_rol' => 'DIR_EMS',

                'clave_plantel_asignada' => '18DCT0100F',

                'activo' => true,

                'cuenta_confirmada' => true,

            ]);

        }



        $plantel = $director->clave_plantel_asignada ?? '18DCT0100F';



        // Buscar un alumno inscrito en ese plantel

        $alumno = DB::table('vw_alumnos_inscritos_resultados')

            ->where('clave_plantel', $plantel)

            ->first();



        $this->assertNotNull($alumno, 'Debe existir un alumno de prueba inscrito en el plantel');



        $nuevoNumeroControl = 'NC-2027-TEST-99';

        $nuevoSemestre = 6;

        $nuevoTelefono = '3118765432';



        $response = $this->actingAs($director)

            ->postJson("/institucional/alumnos/{$alumno->folio_inscripcion}/actualizar", [

                'nombre' => 'JUAN CARLOS MODIFICADO',

                'primer_apellido' => 'PEREZ',

                'segundo_apellido' => 'LOPEZ',

                'curp' => $alumno->curp_alumno,

                'correo_electronico' => 'alumno.modificado@estudiante.edu.mx',

                'telefono' => $nuevoTelefono,

                'numero_control_ems' => $nuevoNumeroControl,

                'semestre' => $nuevoSemestre,

            ]);



        $response->assertOk();

        $response->assertJson([

            'success' => true,

            'alumno' => [

                'numero_control_ems' => $nuevoNumeroControl,

                'semestre' => $nuevoSemestre,

            ],

        ]);



        // Verificar persistencia en base de datos

        $alumnoDb = DB::table('alumnos')->where('curp', $alumno->curp_alumno)->first();

        $this->assertEquals($nuevoNumeroControl, $alumnoDb->numero_control_ems);

        $this->assertEquals($nuevoSemestre, (int) $alumnoDb->semestre);

        // Restaurar cuenta DEMO si la prueba operó sobre un alumno DEMO para no contaminar la sesión demo
        if (str_starts_with((string) $alumno->curp_alumno, 'DEMO')) {
            DB::statement('CALL sp_sanear_cuentas_demo()');
        }

    }



    /**

     * Prueba 3: Director EMS puede registrar y acreditar un nuevo docente como Evaluador en su plantel.

     */

    public function test_director_ems_puede_registrar_docente_evaluador_con_domicilio(): void

    {

        $director = User::where('codigo_rol', 'DIR_EMS')->first() ?? User::first();

        $plantel = $director->clave_plantel_asignada ?? '18DCT0100F';



        $curpDocente = 'DOCE850315HNNRXX09';

        $correoDocente = 'docente.eval.prueba@institucion.edu.mx';



        // Limpiar previo si existe

        DB::table('cuentas_acceso')->where('curp', $curpDocente)->delete();

        DB::table('historial_docentes_plantel')->where('curp', $curpDocente)->delete();

        DB::table('convocatoria_docentes_plantel')->where('curp_docente', $curpDocente)->delete();

        DB::table('docentes')->where('curp', $curpDocente)->delete();

        DB::table('personas')->where('curp', $curpDocente)->delete();



        $response = $this->actingAs($director)

            ->postJson('/dashboard/planteles-ems/docentes/registrar', [

                'curp' => $curpDocente,

                'nombre' => 'ROBERTO',

                'primer_apellido' => 'SANDOVAL',

                'segundo_apellido' => 'MEJIA',

                'codigo_genero' => 'H',

                'fecha_nacimiento' => '1985-03-15',

                'codigo_postal' => '63400',

                'id_asentamiento' => '00001',

                'calle' => 'AV MEXICO',

                'numero_exterior' => '250',

                'numero_interior' => 'A',

                'telefono' => '3119998877',

                'correo_electronico' => $correoDocente,

                'funcion_institucional' => 'DOC_EVAL',

                'especialidad' => 'Matemáticas Avanzadas',

                'cedula_profesional' => 'CED-DOC-8899',

                'clave_plantel' => $plantel,

            ]);



        $response->assertOk();

        $response->assertJson(['success' => true]);



        // Verificar que el docente fue dado de alta en docentes y cuentas_acceso con rol DOC_EVAL

        $docenteDb = DB::table('docentes')->where('curp', $curpDocente)->first();

        $this->assertNotNull($docenteDb, 'El docente debe quedar registrado en la tabla docentes');

        $this->assertEquals($plantel, $docenteDb->clave_plantel_adscripcion);



        $cuentaDb = DB::table('cuentas_acceso')->where('curp', $curpDocente)->first();

        $this->assertNotNull($cuentaDb, 'La cuenta de acceso debe ser creada');

        $this->assertEquals('DOC_EVAL', $cuentaDb->codigo_rol);

        $this->assertFalse(Hash::check('P@55word&2027', $cuentaDb->contrasena_hash), 'La cuenta docente no debe usar contraseñas fijas predecibles.');
        $this->assertNotEmpty($cuentaDb->token_activacion, 'Debe emitirse token de activación único.');
        $response->assertJsonStructure(['url_activacion']);



        // Limpieza de datos de prueba

        DB::table('cuentas_acceso')->where('curp', $curpDocente)->delete();

        DB::table('historial_docentes_plantel')->where('curp', $curpDocente)->delete();

        DB::table('convocatoria_docentes_plantel')->where('curp_docente', $curpDocente)->delete();

        DB::table('docentes')->where('curp', $curpDocente)->delete();

        DB::table('personas')->where('curp', $curpDocente)->delete();

    }



    /**

     * Prueba 4: Pre-registro oficial valida y persiste el número de control escolar en la tabla alumnos.

     */

    public function test_pre_registro_exige_y_guarda_numero_control_ems(): void

    {

        $curpAspirante = 'ALUM090210HNNRXX08';

        $emailAspirante = 'aspirante.control@bachillerato.edu.mx';

        $numControl = 'NC-2027-EMS-7766';



        // Limpiar previo si existiera

        DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', function ($q) use ($curpAspirante) {

            $q->select('folio_inscripcion')->from('inscripciones')->where('curp_alumno', $curpAspirante);

        })->delete();

        DB::table('inscripciones')->where('curp_alumno', $curpAspirante)->delete();

        DB::table('historial_alumnos_plantel')->where('curp', $curpAspirante)->delete();

        DB::table('cuentas_acceso')->where('curp', $curpAspirante)->delete();

        DB::table('alumnos')->where('curp', $curpAspirante)->delete();

        DB::table('personas')->where('curp', $curpAspirante)->delete();



        \Livewire\Livewire::test(\App\Livewire\RegistroAspirante::class)

            // Paso 1

            ->set('curp', $curpAspirante)

            ->set('nombre', 'DIEGO')

            ->set('primer_apellido', 'NAVARRO')

            ->set('segundo_apellido', 'CORONA')

            ->set('codigo_genero', 'M')

            ->set('fecha_nacimiento', '2009-02-10')

            ->call('siguientePaso')

            ->assertHasNoErrors()

            // Paso 2

            ->set('codigo_postal', '63400')

            ->set('id_asentamiento', '00001')

            ->set('asentamiento_nombre', 'CENTRO')

            ->set('calle', 'CALLE REAL')

            ->set('numero_exterior', '10')

            ->set('telefono', '3117765544')

            ->set('correo_electronico', $emailAspirante)

            ->call('siguientePaso')

            ->assertHasNoErrors()

            // Paso 3 sin número de control -> Debe fallar

            ->set('clave_plantel', '18DCT0100F')

            ->set('semestre', 6)

            ->set('numero_control_ems', '')

            ->set('codigos_ejes', ['MAT'])

            ->set('acepto_terminos', true)

            ->set('acepto_privacidad', true)

            ->call('registrar')

            ->assertHasErrors(['numero_control_ems'])

            // Ahora con número de control válido

            ->set('numero_control_ems', $numControl)

            ->call('registrar')

            ->assertHasNoErrors()

            ->assertSet('registro_exitoso', true);



        // Verificar persistencia en alumnos

        $alumno = DB::table('alumnos')->where('curp', $curpAspirante)->first();

        $this->assertNotNull($alumno);

        $this->assertEquals($numControl, $alumno->numero_control_ems);



        // Limpieza

        DB::table('inscripciones_ejes')->whereIn('folio_inscripcion', function ($q) use ($curpAspirante) {

            $q->select('folio_inscripcion')->from('inscripciones')->where('curp_alumno', $curpAspirante);

        })->delete();

        DB::table('inscripciones')->where('curp_alumno', $curpAspirante)->delete();

        DB::table('historial_alumnos_plantel')->where('curp', $curpAspirante)->delete();

        DB::table('cuentas_acceso')->where('curp', $curpAspirante)->delete();

        DB::table('alumnos')->where('curp', $curpAspirante)->delete();

        DB::table('personas')->where('curp', $curpAspirante)->delete();

    }

}

