<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Filament\Director\Resources\DocentePlantelResource;
use App\Filament\Director\Resources\DocentePlantelResource\Pages\CreateDocentePlantel;
use App\Filament\Director\Resources\DocentePlantelResource\Pages\ListDocentesPlantel;
use App\Filament\Director\Resources\ValidacionAspiranteResource;
use App\Filament\Director\Resources\ValidacionAspiranteResource\Pages\ListValidacionAspirantes;
use App\Models\Docente;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * F5 · Paneles Director (docentes por materia) y Coordinador (validación de
 * aspirantes con número de control) — PLA-046.
 *
 * Todos los escenarios usan `DatabaseTransactions` con planteles, personas,
 * convocatoria y cuentas de prueba aisladas.
 */
class DocentesCoordinadorPanelTest extends TestCase
{
    use DatabaseTransactions;

    /** @var array<string, mixed> */
    private array $escenario;

    /**
     * En Windows la compilación concurrente de vistas Blade en
     * `storage/framework/views` provoca `rename(): Acceso denegado` cuando otros
     * procesos (suite/agentes en paralelo) escriben el mismo archivo compilado.
     * Para esta clase se usa un directorio de vistas compiladas propio y
     * desechable, restaurando el valor original al terminar.
     */
    private static string $directorioVistasCompiladas = '';

    private static bool $envCompiledPathExistia = false;

    private static bool $serverCompiledPathExistia = false;

    private static mixed $envCompiledPathAnterior = null;

    private static mixed $serverCompiledPathAnterior = null;

    public static function setUpBeforeClass(): void
    {
        parent::setUpBeforeClass();

        self::$envCompiledPathExistia = array_key_exists('VIEW_COMPILED_PATH', $_ENV);
        self::$serverCompiledPathExistia = array_key_exists('VIEW_COMPILED_PATH', $_SERVER);
        self::$envCompiledPathAnterior = $_ENV['VIEW_COMPILED_PATH'] ?? null;
        self::$serverCompiledPathAnterior = $_SERVER['VIEW_COMPILED_PATH'] ?? null;

        $directorio = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'ri_f5_views_' . getmypid();

        if (! is_dir($directorio)) {
            @mkdir($directorio, 0777, true);
        }

        self::$directorioVistasCompiladas = $directorio;
        $_ENV['VIEW_COMPILED_PATH'] = $directorio;
        $_SERVER['VIEW_COMPILED_PATH'] = $directorio;
    }

    public static function tearDownAfterClass(): void
    {
        if (self::$envCompiledPathExistia) {
            $_ENV['VIEW_COMPILED_PATH'] = self::$envCompiledPathAnterior;
        } else {
            unset($_ENV['VIEW_COMPILED_PATH']);
        }

        if (self::$serverCompiledPathExistia) {
            $_SERVER['VIEW_COMPILED_PATH'] = self::$serverCompiledPathAnterior;
        } else {
            unset($_SERVER['VIEW_COMPILED_PATH']);
        }

        if (self::$directorioVistasCompiladas !== '' && is_dir(self::$directorioVistasCompiladas)) {
            foreach ((array) glob(self::$directorioVistasCompiladas . DIRECTORY_SEPARATOR . '*') as $archivo) {
                @unlink((string) $archivo);
            }

            @rmdir(self::$directorioVistasCompiladas);
        }

        self::$directorioVistasCompiladas = '';

        parent::tearDownAfterClass();
    }

    protected function setUp(): void
    {
        parent::setUp();

        Filament::setCurrentPanel(Filament::getPanel('director'));
        Filament::bootCurrentPanel();

        $this->escenario = $this->crearEscenario();
    }

    // =====================================================================
    // Panel Director · docentes por materia
    // =====================================================================

    public function test_director_solo_ve_docentes_de_su_plantel_en_la_convocatoria_activa(): void
    {
        $this->actingAs($this->escenario['director']);

        Livewire::test(ListDocentesPlantel::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$this->escenario['docente_p1']])
            ->assertCanNotSeeTableRecords([$this->escenario['docente_p2']]);
    }

    public function test_formulario_de_docente_solo_ofrece_materias_de_ejes_convocados(): void
    {
        $materias = DocentePlantelResource::materiasDisponibles();

        $this->assertArrayHasKey('ADM_FUN', $materias);
        $this->assertArrayHasKey('MAT_ALG', $materias);
        $this->assertArrayNotHasKey('P12_FUERA', $materias, 'No debe ofrecerse una materia de un eje no convocado.');

        $this->actingAs($this->escenario['director']);

        Livewire::test(CreateDocentePlantel::class)
            ->assertSuccessful()
            ->assertFormFieldExists('materias')
            ->assertFormFieldExists('curp')
            ->assertFormFieldExists('correo_electronico');
    }

    public function test_director_registra_docente_con_cuenta_doc_eval_y_activacion(): void
    {
        $this->actingAs($this->escenario['director']);

        $curp = 'P12NUE0000HNNRXX01';

        Livewire::test(CreateDocentePlantel::class)
            ->fillForm([
                'curp' => $curp,
                'nombre' => 'NUEVA',
                'primer_apellido' => 'DOCENTE',
                'segundo_apellido' => 'P12',
                'correo_electronico' => 'nueva.p12@ems.edu.mx',
                'telefono' => '3191234567',
                'cedula_profesional' => 'CED-P12-0001',
                'fecha_nacimiento' => '1990-05-10',
                'codigo_genero' => 'F',
                'materias' => ['ADM_FUN', 'MAT_ALG'],
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified('Docente registrado en la convocatoria');

        // Identidad, perfil docente y cuenta de activación creados por el servicio.
        $this->assertSame(1, DB::table('personas')->where('curp', $curp)->count());
        $this->assertSame(1, DB::table('docentes')->where('curp', $curp)->count());
        $this->assertSame(
            $this->escenario['clave_plantel_p1'],
            DB::table('docentes')->where('curp', $curp)->value('clave_plantel_adscripcion')
        );

        $cuenta = DB::table('cuentas_acceso')->where('curp', $curp)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('DOC_EVAL', $cuenta->codigo_rol);
        $this->assertSame(0, (int) $cuenta->cuenta_confirmada);
        $this->assertStringStartsWith('$2y$', (string) $cuenta->contrasena_hash);
        $this->assertNotEmpty($cuenta->token_activacion);

        $this->assertDatabaseHas('convocatoria_docentes_plantel', [
            'codigo_convocatoria' => $this->escenario['codigo_convocatoria'],
            'curp_docente' => $curp,
            'clave_plantel' => $this->escenario['clave_plantel_p1'],
            'codigo_estado' => 'ACT',
        ]);

        $this->assertSame(
            2,
            DB::table('docente_materias')
                ->where('codigo_convocatoria', $this->escenario['codigo_convocatoria'])
                ->where('curp_docente', $curp)
                ->count()
        );

        $this->assertDatabaseHas('historial_docentes_plantel', [
            'curp' => $curp,
            'clave_plantel' => $this->escenario['clave_plantel_p1'],
            'codigo_estado' => 'ACT',
        ]);
    }

    public function test_pagina_de_docentes_del_panel_director_responde_por_http(): void
    {
        $this->actingAs($this->escenario['director'], 'web');

        $this->get('/director/docentes-plantel')->assertOk();
    }

    public function test_pagina_de_validacion_del_panel_director_responde_por_http(): void
    {
        $this->actingAs($this->escenario['coordinador'], 'web');

        $this->get('/director/validacion-aspirantes')->assertOk();
    }

    // =====================================================================
    // Permisos de acceso a los recursos por rol
    // =====================================================================

    public function test_permisos_de_los_recursos_por_rol(): void
    {
        $this->actingAs($this->escenario['director']);
        $this->assertTrue(DocentePlantelResource::canViewAny());
        $this->assertFalse(ValidacionAspiranteResource::canViewAny());

        $this->actingAs($this->escenario['coordinador']);
        $this->assertFalse(DocentePlantelResource::canViewAny());
        $this->assertTrue(ValidacionAspiranteResource::canViewAny());

        $this->actingAs($this->escenario['admin']);
        $this->assertTrue(DocentePlantelResource::canViewAny());
        $this->assertTrue(ValidacionAspiranteResource::canViewAny());
    }

    // =====================================================================
    // Panel Coordinador · validación de aspirantes
    // =====================================================================

    public function test_coordinador_solo_ve_aspirantes_de_su_plantel_vigente(): void
    {
        $this->actingAs($this->escenario['coordinador']);

        Livewire::test(ListValidacionAspirantes::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([$this->escenario['inscripcion_p1']])
            ->assertCanNotSeeTableRecords([$this->escenario['inscripcion_p2']]);
    }

    public function test_accion_de_validacion_confirma_y_asigna_numero_de_control(): void
    {
        $this->actingAs($this->escenario['coordinador']);

        Livewire::test(ListValidacionAspirantes::class)
            ->callTableAction('validar_identidad', $this->escenario['folio_p1'], [
                'numero_control_ems' => 'NC-P12-001',
            ])
            ->assertNotified('Inscripción validada y número de control asignado');

        $this->assertSame(
            'CONF',
            DB::table('inscripciones')->where('folio_inscripcion', $this->escenario['folio_p1'])->value('codigo_estado')
        );

        $this->assertSame(
            'NC-P12-001',
            DB::table('alumnos')
                ->where('curp', $this->escenario['curp_alumno_p1'])
                ->value('numero_control_ems')
        );

        $historial = DB::table('historial_alumnos_plantel')
            ->where('curp', $this->escenario['curp_alumno_p1'])
            ->where('clave_plantel', $this->escenario['clave_plantel_p1'])
            ->where('codigo_estado', 'ACT')
            ->first();

        $this->assertNotNull($historial);
        $this->assertSame('NC-P12-001', $historial->numero_control_ems);
        $this->assertSame($this->escenario['curp_coordinador'], $historial->curp_asigno_numero);
    }

    public function test_accion_de_validacion_muestra_error_de_negocio_por_numero_duplicado(): void
    {
        $this->actingAs($this->escenario['coordinador']);

        Livewire::test(ListValidacionAspirantes::class)
            ->callTableAction('validar_identidad', $this->escenario['folio_p1'], [
                'numero_control_ems' => 'NC-P12-002',
            ]);

        Livewire::test(ListValidacionAspirantes::class)
            ->callTableAction('validar_identidad', $this->escenario['folio_p3'], [
                'numero_control_ems' => 'NC-P12-002',
            ])
            ->assertNotified('No se pudo validar la inscripción');

        // El segundo aspirante conserva su estado: la validación no se aplicó.
        $this->assertSame(
            'REG',
            DB::table('inscripciones')->where('folio_inscripcion', $this->escenario['folio_p3'])->value('codigo_estado')
        );
    }

    public function test_coordinador_sin_periodo_vigente_no_ve_aspirantes(): void
    {
        $this->actingAs($this->escenario['coordinador_sin_periodo']);

        Livewire::test(ListValidacionAspirantes::class)
            ->assertSuccessful()
            ->assertCountTableRecords(0);
    }

    public function test_administracion_consulta_los_aspirantes_de_la_convocatoria(): void
    {
        $this->actingAs($this->escenario['admin']);

        Livewire::test(ListValidacionAspirantes::class)
            ->assertSuccessful()
            ->assertCanSeeTableRecords([
                $this->escenario['inscripcion_p1'],
                $this->escenario['inscripcion_p2'],
            ]);
    }

    // =====================================================================
    // Utilidades de escenario (datos de prueba aislados)
    // =====================================================================

    /**
     * @return array<string, mixed>
     */
    private function crearEscenario(): array
    {
        $convocatoria = 'CONV-P12';
        $plantel1 = '18P12000A1Z';
        $plantel2 = '18P12000A2Z';

        DB::table('convocatorias')->insert([
            'codigo_convocatoria' => $convocatoria,
            'nombre' => 'Convocatoria de prueba F5',
            'anio' => 2099,
            'fecha_inicio_inscripcion' => '2098-10-01',
            'fecha_cierre_inscripcion' => '2099-03-31',
            'fecha_evento' => '2099-05-15',
            'activo' => 1,
        ]);

        foreach (['ADM', 'MAT'] as $eje) {
            DB::table('convocatoria_ejes')->insert([
                'codigo_convocatoria' => $convocatoria,
                'codigo_eje' => $eje,
                'activo' => 1,
            ]);
        }

        // Materia de un eje NO convocado (para validar el filtro del formulario).
        DB::table('cat_ejes_conocimiento')->insertOrIgnore([
            'codigo_eje' => 'P12X',
            'nombre' => 'Eje F5 no convocado',
            'activo' => 1,
        ]);
        DB::table('asignaturas')->insertOrIgnore([
            'codigo_asignatura' => 'P12_FUERA',
            'codigo_eje' => 'P12X',
            'nombre' => 'Materia F5 fuera de ejes convocados',
        ]);

        foreach ([$plantel1, $plantel2] as $indice => $clavePlantel) {
            DB::table('planteles_medio_superior')->insertOrIgnore([
                'clave_plantel' => $clavePlantel,
                'codigo_subsistema' => 'CECYTE',
                'nombre' => 'Plantel EMS de prueba F5 ' . ($indice + 1),
                'codigo_postal' => '63400',
                'id_asentamiento' => '00001',
                'activo' => 1,
                'participa_evento' => 1,
            ]);

            DB::table('convocatoria_planteles_participantes')->insert([
                'codigo_convocatoria' => $convocatoria,
                'clave_plantel' => $clavePlantel,
                'codigo_estado' => 'PROP',
            ]);
        }

        // Usuarios del panel Director.
        $director = $this->crearUsuario('P12DIR0000HNNRXX01', 'DIR_PLANT');
        $coordinador = $this->crearUsuario('P12COO0000HNNRXX01', 'COORD');
        $coordinadorSinPeriodo = $this->crearUsuario('P12COO0000HNNRXX09', 'COORD');
        $admin = $this->crearUsuario('P12ADM0000HNNRXX01', 'ADM');

        DB::table('planteles_configuracion')->insertOrIgnore([
            'clave_plantel' => $plantel1,
            'curp_director_actual' => $director->curp,
        ]);

        DB::table('plantel_coordinadores')->insert([
            'clave_plantel' => $plantel1,
            'curp_coordinador' => $coordinador->curp,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'codigo_estado' => 'ACT',
            'oficio_designacion' => 'OF-P12-COORD',
        ]);

        // Docentes de la convocatoria: uno por plantel.
        $docenteP1 = $this->crearDocente('P12DOC0000HNNRXX01', $plantel1, $convocatoria, ['ADM_FUN']);
        $docenteP2 = $this->crearDocente('P12DOC0000HNNRXX02', $plantel2, $convocatoria, ['MAT_ALG']);

        // Aspirantes inscritos: dos del plantel 1 (uno para duplicado) y uno del plantel 2.
        [$inscripcionP1, $curpAlumnoP1] = $this->crearInscripcion('P12ALU0000HNNRXX01', $plantel1, $convocatoria, 'INS-P12-001');
        $this->crearInscripcion('P12ALU0000HNNRXX03', $plantel1, $convocatoria, 'INS-P12-003');
        $inscripcionP2 = $this->crearInscripcion('P12ALU0000HNNRXX02', $plantel2, $convocatoria, 'INS-P12-002')[0];

        return [
            'codigo_convocatoria' => $convocatoria,
            'clave_plantel_p1' => $plantel1,
            'clave_plantel_p2' => $plantel2,
            'director' => $director,
            'coordinador' => $coordinador,
            'coordinador_sin_periodo' => $coordinadorSinPeriodo,
            'admin' => $admin,
            'curp_coordinador' => $coordinador->curp,
            'docente_p1' => $docenteP1,
            'docente_p2' => $docenteP2,
            'folio_p1' => 'INS-P12-001',
            'folio_p2' => 'INS-P12-002',
            'folio_p3' => 'INS-P12-003',
            'inscripcion_p1' => $inscripcionP1,
            'inscripcion_p2' => $inscripcionP2,
            'curp_alumno_p1' => $curpAlumnoP1,
        ];
    }

    private function crearUsuario(string $curp, string $rol): User
    {
        $this->crearPersona($curp, [
            'nombre' => 'USUARIO',
            'primer_apellido' => 'F5',
            'correo_electronico' => strtolower($curp) . '@itnn.edu.mx',
        ]);

        DB::table('cuentas_acceso')->insert([
            'curp' => $curp,
            'correo_acceso' => strtolower($curp) . '@itnn.edu.mx',
            'contrasena_hash' => Hash::make('PruebaF5!x'),
            'codigo_rol' => $rol,
            'metodo_autenticacion' => 'CREDENCIALES',
            'cuenta_confirmada' => 1,
            'activo' => 1,
        ]);

        return User::query()->findOrFail($curp);
    }

    /**
     * @param  array<int, string>  $materias
     */
    private function crearDocente(string $curp, string $clavePlantel, string $convocatoria, array $materias): Docente
    {
        $this->crearPersona($curp, [
            'nombre' => 'DOCENTE',
            'primer_apellido' => 'F5',
            'correo_electronico' => strtolower($curp) . '@ems.edu.mx',
        ]);

        DB::table('docentes')->insert([
            'curp' => $curp,
            'clave_plantel_adscripcion' => $clavePlantel,
        ]);

        DB::table('historial_docentes_plantel')->insert([
            'curp' => $curp,
            'clave_plantel' => $clavePlantel,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'codigo_estado' => 'ACT',
        ]);

        DB::table('convocatoria_docentes_plantel')->insert([
            'codigo_convocatoria' => $convocatoria,
            'curp_docente' => $curp,
            'clave_plantel' => $clavePlantel,
            'codigo_estado' => 'ACT',
            'fecha_registro' => '2026-01-01',
        ]);

        foreach ($materias as $materia) {
            DB::table('docente_materias')->insert([
                'codigo_convocatoria' => $convocatoria,
                'curp_docente' => $curp,
                'codigo_asignatura' => $materia,
                'fecha_registro' => '2026-01-01',
            ]);
        }

        return Docente::query()->findOrFail($curp);
    }

    /**
     * @return array{0: \App\Models\Inscripcion, 1: string}
     */
    private function crearInscripcion(string $curpAlumno, string $clavePlantel, string $convocatoria, string $folio): array
    {
        $this->crearPersona($curpAlumno, [
            'nombre' => 'ALUMNO',
            'primer_apellido' => 'F5',
            'correo_electronico' => strtolower($curpAlumno) . '@ems.edu.mx',
        ]);

        DB::table('alumnos')->insertOrIgnore([
            'curp' => $curpAlumno,
            'semestre' => 6,
        ]);

        DB::table('inscripciones')->insert([
            'folio_inscripcion' => $folio,
            'curp_alumno' => $curpAlumno,
            'clave_plantel' => $clavePlantel,
            'codigo_convocatoria' => $convocatoria,
            'codigo_estado' => 'REG',
        ]);

        $inscripcion = \App\Models\Inscripcion::query()->findOrFail($folio);

        return [$inscripcion, $curpAlumno];
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function crearPersona(string $curp, array $extra = []): void
    {
        DB::table('personas')->insert(array_merge([
            'curp' => $curp,
            'nombre' => 'PERSONA',
            'primer_apellido' => 'F5',
            'correo_electronico' => strtolower($curp) . '@ems.edu.mx',
        ], $extra));
    }
}
