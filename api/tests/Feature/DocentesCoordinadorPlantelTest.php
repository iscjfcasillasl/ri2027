<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\Planteles\CoordinadorPlantelService;
use App\Services\Planteles\DocentePlantelService;
use DomainException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

/**
 * PLA-046 · F3: docentes por materia/categoría y coordinador de plantel.
 *
 * Todas las pruebas corren con `DatabaseTransactions`: los planteles, personas,
 * convocatorias, cuentas y asignaciones creadas se revierten al finalizar.
 */
class DocentesCoordinadorPlantelTest extends TestCase
{
    use DatabaseTransactions;

    private DocentePlantelService $docentes;

    private CoordinadorPlantelService $coordinadores;

    protected function setUp(): void
    {
        parent::setUp();

        $this->docentes = new DocentePlantelService();
        $this->coordinadores = new CoordinadorPlantelService();
    }

    // =====================================================================
    // Docentes por materia / categoría
    // =====================================================================

    public function test_docente_nuevo_crea_persona_docente_y_cuenta_doc_eval(): void
    {
        $plantel = $this->crearPlantel('18T10A001Z');
        $convocatoria = 'CONV-T10-A';
        $this->crearConvocatoria($convocatoria);
        $this->inscribirPlantel($convocatoria, $plantel, 'PROP');
        $director = $this->crearDirectivo('T10DIRA000HNNRXX01');

        $curpDocente = 'T10DOCA000HNNRXX02';

        $resumen = $this->docentes->registrarEnConvocatoria(
            $convocatoria,
            $plantel,
            [
                'curp' => $curpDocente,
                'nombre' => 'ANA',
                'primer_apellido' => 'DOCENTE',
                'segundo_apellido' => 'PRUEBA',
                'correo_electronico' => 'ana.t10a@ems.edu.mx',
                'telefono' => '3191000001',
            ],
            ['ADM_FUN', ['codigo_asignatura' => 'MAT_ALG']],
            $director,
        );

        $this->assertTrue($resumen['persona_creada']);
        $this->assertTrue($resumen['docente_creado']);
        $this->assertTrue($resumen['cuenta_creada']);
        $this->assertTrue($resumen['requiere_activacion']);
        $this->assertSame($curpDocente, $resumen['curp_docente']);
        $this->assertSame('PROP', $resumen['estado_participacion_plantel']);
        $this->assertCount(2, $resumen['materias']);

        // Persona (identidad central) y docente creados sin duplicar la CURP.
        $this->assertSame(1, DB::table('personas')->where('curp', $curpDocente)->count());
        $this->assertSame(1, DB::table('docentes')->where('curp', $curpDocente)->count());
        $this->assertSame($plantel, DB::table('docentes')->where('curp', $curpDocente)->value('clave_plantel_adscripcion'));

        // Cuenta DOC_EVAL creada para activación (hash Bcrypt, token, sin confirmar).
        $cuenta = DB::table('cuentas_acceso')->where('curp', $curpDocente)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('DOC_EVAL', $cuenta->codigo_rol);
        $this->assertSame(0, (int) $cuenta->cuenta_confirmada);
        $this->assertSame(1, (int) $cuenta->activo);
        $this->assertStringStartsWith('$2y$', (string) $cuenta->contrasena_hash);
        $this->assertSame($resumen['token_activacion'], $cuenta->token_activacion);
        $this->assertNotNull($cuenta->fecha_expiracion_token);

        // Inscripción del docente en la convocatoria y materias por eje convocado.
        $this->assertDatabaseHas('convocatoria_docentes_plantel', [
            'codigo_convocatoria' => $convocatoria,
            'curp_docente' => $curpDocente,
            'clave_plantel' => $plantel,
            'codigo_estado' => 'ACT',
        ]);

        $this->assertSame(2, DB::table('docente_materias')
            ->where('codigo_convocatoria', $convocatoria)
            ->where('curp_docente', $curpDocente)
            ->count());

        // Historial de adscripción docente vigente (ACT), sin borrar histórico.
        $this->assertDatabaseHas('historial_docentes_plantel', [
            'curp' => $curpDocente,
            'clave_plantel' => $plantel,
            'codigo_estado' => 'ACT',
            'fecha_fin' => null,
        ]);
    }

    public function test_docente_existente_no_se_duplica_y_transfiere_historial(): void
    {
        $plantelA = $this->crearPlantel('18T10B001Z');
        $plantelB = $this->crearPlantel('18T10B002Z');
        $convocatoria = 'CONV-T10-B';
        $this->crearConvocatoria($convocatoria);
        $this->inscribirPlantel($convocatoria, $plantelA, 'CONF');
        $this->inscribirPlantel($convocatoria, $plantelB, 'CONF');
        $director = $this->crearDirectivo('T10DIRB000HNNRXX01');

        $curpDocente = 'T10DOCB000HNNRXX02';

        // Docente existente: persona + docente + cuenta DOC_EVAL + periodo ACT en el plantel B.
        $this->crearPersona($curpDocente, [
            'nombre' => 'BRUNO',
            'primer_apellido' => 'DOCENTE',
            'correo_electronico' => 'bruno.t10b@ems.edu.mx',
        ]);
        DB::table('docentes')->insert([
            'curp' => $curpDocente,
            'clave_plantel_adscripcion' => $plantelB,
            'cedula_profesional' => 'CED-T10-0001',
        ]);
        DB::table('historial_docentes_plantel')->insert([
            'curp' => $curpDocente,
            'clave_plantel' => $plantelB,
            'fecha_inicio' => '2025-08-01',
            'fecha_fin' => null,
            'codigo_estado' => 'ACT',
        ]);
        $this->crearCuenta($curpDocente, 'bruno.t10b@ems.edu.mx', 'DOC_EVAL');

        $resumen = $this->docentes->registrarEnConvocatoria(
            $convocatoria,
            $plantelA,
            ['curp' => $curpDocente],
            ['ADM_FUN'],
            $director,
        );

        $this->assertFalse($resumen['persona_creada']);
        $this->assertFalse($resumen['docente_creado']);
        $this->assertFalse($resumen['cuenta_creada']);
        $this->assertNull($resumen['token_activacion']);

        // Sin duplicar persona, docente ni cuenta.
        $this->assertSame(1, DB::table('personas')->where('curp', $curpDocente)->count());
        $this->assertSame(1, DB::table('docentes')->where('curp', $curpDocente)->count());
        $this->assertSame(1, DB::table('cuentas_acceso')->where('curp', $curpDocente)->count());

        // Adscripción actualizada y periodo anterior cerrado lógicamente (CONC).
        $this->assertSame($plantelA, DB::table('docentes')->where('curp', $curpDocente)->value('clave_plantel_adscripcion'));

        $this->assertDatabaseHas('historial_docentes_plantel', [
            'curp' => $curpDocente,
            'clave_plantel' => $plantelB,
            'codigo_estado' => 'CONC',
        ]);
        $this->assertNotNull(DB::table('historial_docentes_plantel')
            ->where('curp', $curpDocente)->where('clave_plantel', $plantelB)->value('fecha_fin'));

        $this->assertSame(1, DB::table('historial_docentes_plantel')
            ->where('curp', $curpDocente)->where('codigo_estado', 'ACT')->count());
        $this->assertDatabaseHas('historial_docentes_plantel', [
            'curp' => $curpDocente,
            'clave_plantel' => $plantelA,
            'codigo_estado' => 'ACT',
        ]);
    }

    public function test_materias_fuera_de_ejes_convocados_lanzan_domain_exception(): void
    {
        $plantel = $this->crearPlantel('18T10C001Z');
        $convocatoria = 'CONV-T10-C';
        $this->crearConvocatoria($convocatoria, ['ADM', 'MAT']);
        $this->inscribirPlantel($convocatoria, $plantel, 'PROP');
        $director = $this->crearDirectivo('T10DIRC000HNNRXX01');

        // Asignatura de un eje que NO está convocado en esta convocatoria.
        DB::table('cat_ejes_conocimiento')->insertOrIgnore([
            'codigo_eje' => 'T10X',
            'nombre' => 'Eje de prueba T10 no convocado',
            'activo' => 1,
        ]);
        DB::table('asignaturas')->insertOrIgnore([
            'codigo_asignatura' => 'T10_FUERA',
            'codigo_eje' => 'T10X',
            'nombre' => 'Materia fuera de ejes convocados',
        ]);

        $curpDocente = 'T10DOCC000HNNRXX02';

        try {
            $this->docentes->registrarEnConvocatoria(
                $convocatoria,
                $plantel,
                [
                    'curp' => $curpDocente,
                    'nombre' => 'CARLA',
                    'primer_apellido' => 'DOCENTE',
                    'correo_electronico' => 'carla.t10c@ems.edu.mx',
                ],
                ['T10_FUERA'],
                $director,
            );
            $this->fail('Se esperaba DomainException por materia de un eje no convocado.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no está convocado', $excepcion->getMessage());
        }

        // La transacción del servicio revierte el alta: no quedan registros parciales.
        $this->assertSame(0, DB::table('personas')->where('curp', $curpDocente)->count());
        $this->assertSame(0, DB::table('docentes')->where('curp', $curpDocente)->count());
        $this->assertSame(0, DB::table('convocatoria_docentes_plantel')->where('curp_docente', $curpDocente)->count());
    }

    public function test_materias_persisten_sincronizan_y_se_consultan_por_convocatoria(): void
    {
        $plantel = $this->crearPlantel('18T10D001Z');
        $convocatoria = 'CONV-T10-D';
        $this->crearConvocatoria($convocatoria);
        $this->inscribirPlantel($convocatoria, $plantel, 'CONF');
        $director = $this->crearDirectivo('T10DIRD000HNNRXX01');

        $curpDocente = 'T10DOCD000HNNRXX02';
        $persona = [
            'curp' => $curpDocente,
            'nombre' => 'DIEGO',
            'primer_apellido' => 'DOCENTE',
            'correo_electronico' => 'diego.t10d@ems.edu.mx',
        ];

        $this->docentes->registrarEnConvocatoria($convocatoria, $plantel, $persona, ['ADM_FUN'], $director);

        // Re-registro con otro conjunto de materias: la sincronización es idempotente.
        $this->docentes->registrarEnConvocatoria($convocatoria, $plantel, $persona, ['MAT_ALG'], $director);

        $materias = DB::table('docente_materias')
            ->where('codigo_convocatoria', $convocatoria)
            ->where('curp_docente', $curpDocente)
            ->pluck('codigo_asignatura')
            ->all();

        $this->assertSame(['MAT_ALG'], $materias);

        $resumen = $this->docentes->sincronizarMaterias(
            $convocatoria,
            $curpDocente,
            [['codigo_asignatura' => 'ADM_FUN'], 'MAT_ALG'],
        );

        $this->assertSame(2, $resumen['total_materias']);
        $this->assertSame(2, DB::table('docente_materias')
            ->where('codigo_convocatoria', $convocatoria)
            ->where('curp_docente', $curpDocente)
            ->count());

        // Consulta por convocatoria y plantel.
        $listado = $this->docentes->docentesDeConvocatoria($convocatoria, $plantel);
        $this->assertCount(1, $listado);
        $this->assertSame($curpDocente, $listado[0]['curp_docente']);
        $this->assertSame($plantel, $listado[0]['clave_plantel']);
        $this->assertStringContainsString('DIEGO', $listado[0]['nombre_completo']);
        $this->assertCount(2, $listado[0]['materias']);
        $this->assertSame([], $this->docentes->docentesDeConvocatoria($convocatoria, '18T10D999Z'));
    }

    public function test_registro_docente_exige_plantel_inscrito_y_estado_valido(): void
    {
        $plantel = $this->crearPlantel('18T10E001Z');
        $convocatoria = 'CONV-T10-E';
        $this->crearConvocatoria($convocatoria);
        $director = $this->crearDirectivo('T10DIRE000HNNRXX01');

        $persona = [
            'curp' => 'T10DOCE000HNNRXX02',
            'nombre' => 'ELENA',
            'primer_apellido' => 'DOCENTE',
            'correo_electronico' => 'elena.t10e@ems.edu.mx',
        ];

        try {
            $this->docentes->registrarEnConvocatoria($convocatoria, $plantel, $persona, ['ADM_FUN'], $director);
            $this->fail('Se esperaba DomainException por plantel no inscrito.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no está inscrito', $excepcion->getMessage());
        }

        // Participación dada de baja: tampoco admite docentes.
        $this->inscribirPlantel($convocatoria, $plantel, 'BAJA');

        try {
            $this->docentes->registrarEnConvocatoria($convocatoria, $plantel, $persona, ['ADM_FUN'], $director);
            $this->fail('Se esperaba DomainException por participación en estado BAJA.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('PROP', $excepcion->getMessage());
        }
    }

    // =====================================================================
    // Coordinador de plantel
    // =====================================================================

    public function test_coordinador_designado_crea_cuenta_coord_con_activacion(): void
    {
        $plantel = $this->crearPlantel('18T10F001Z');
        $curp = 'T10COOF000HNNRXX01';

        $resumen = $this->coordinadores->designar($plantel, $curp, [
            'persona' => [
                'nombre' => 'FABIOLA',
                'primer_apellido' => 'COORDINADORA',
                'segundo_apellido' => 'PRUEBA',
                'telefono' => '3191000009',
            ],
            'correo_acceso' => 'fabiola.t10f@ems.edu.mx',
            'oficio_designacion' => 'OF-T10-0001',
            'fecha_inicio' => '2026-01-15',
        ]);

        $this->assertTrue($resumen['persona_creada']);
        $this->assertTrue($resumen['cuenta_creada']);
        $this->assertTrue($resumen['requiere_activacion']);
        $this->assertSame('ACT', $resumen['codigo_estado']);
        $this->assertSame('2026-01-15', $resumen['fecha_inicio']);
        $this->assertSame('OF-T10-0001', $resumen['oficio_designacion']);

        $this->assertSame(1, DB::table('personas')->where('curp', $curp)->count());
        $this->assertSame(1, DB::table('plantel_coordinadores')->where('curp_coordinador', $curp)->count());

        $this->assertDatabaseHas('plantel_coordinadores', [
            'clave_plantel' => $plantel,
            'curp_coordinador' => $curp,
            'fecha_inicio' => '2026-01-15',
            'codigo_estado' => 'ACT',
            'fecha_fin' => null,
        ]);

        $cuenta = DB::table('cuentas_acceso')->where('curp', $curp)->first();
        $this->assertNotNull($cuenta);
        $this->assertSame('COORD', $cuenta->codigo_rol);
        $this->assertSame(0, (int) $cuenta->cuenta_confirmada);
        $this->assertStringStartsWith('$2y$', (string) $cuenta->contrasena_hash);
        $this->assertSame($resumen['token_activacion'], $cuenta->token_activacion);

        $vigente = $this->coordinadores->coordinadorVigente($curp);
        $this->assertNotNull($vigente);
        $this->assertSame($plantel, $vigente['clave_plantel']);
        $this->assertSame('ACT', $vigente['codigo_estado']);
    }

    public function test_designar_cierra_periodo_anterior_y_respeta_exclusividad(): void
    {
        $plantel1 = $this->crearPlantel('18T10G001Z');
        $plantel2 = $this->crearPlantel('18T10G002Z');
        $curpA = 'T10COOG000HNNRXX01';
        $curpB = 'T10COOG000HNNRXX02';

        $this->coordinadores->designar($plantel1, $curpA, [
            'persona' => ['nombre' => 'GLORIA', 'primer_apellido' => 'COORDINADORA'],
            'correo_acceso' => 'gloria.t10g@ems.edu.mx',
            'fecha_inicio' => '2025-09-01',
        ]);

        $resumenB = $this->coordinadores->designar($plantel1, $curpB, [
            'persona' => ['nombre' => 'HUGO', 'primer_apellido' => 'COORDINADOR'],
            'correo_acceso' => 'hugo.t10g@ems.edu.mx',
            'fecha_inicio' => '2026-02-01',
        ]);

        $this->assertSame(1, (int) $resumenB['periodos_cerrados']);

        // El periodo de A quedó cerrado lógicamente (CONC + fecha_fin), sin borrarse.
        $periodoA = DB::table('plantel_coordinadores')
            ->where('clave_plantel', $plantel1)
            ->where('curp_coordinador', $curpA)
            ->first();

        $this->assertNotNull($periodoA);
        $this->assertSame('CONC', $periodoA->codigo_estado);
        $this->assertSame('2026-02-01', (string) $periodoA->fecha_fin);

        // Exactamente un coordinador vigente en el plantel.
        $this->assertSame(1, DB::table('plantel_coordinadores')
            ->where('clave_plantel', $plantel1)
            ->where('codigo_estado', 'ACT')
            ->count());

        // B ya es coordinador vigente de plantel1: no puede serlo de plantel2 a la vez.
        try {
            $this->coordinadores->designar($plantel2, $curpB, [
                'fecha_inicio' => '2026-03-01',
            ]);
            $this->fail('Se esperaba DomainException por exclusividad de coordinador vigente.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('ya es coordinadora vigente', $excepcion->getMessage());
        }

        // A, con periodo cerrado, sí puede ser designada en plantel2.
        $resumenA2 = $this->coordinadores->designar($plantel2, $curpA, ['fecha_inicio' => '2026-03-01']);
        $this->assertSame('ACT', $resumenA2['codigo_estado']);
        $this->assertSame($plantel2, DB::table('plantel_coordinadores')
            ->where('curp_coordinador', $curpA)
            ->where('codigo_estado', 'ACT')
            ->value('clave_plantel'));
    }

    public function test_validacion_de_alumno_del_propio_plantel_confirma_y_guarda_numero_control(): void
    {
        $plantel = $this->crearPlantel('18T10H001Z');
        $convocatoria = 'CONV-T10-H';
        $this->crearConvocatoria($convocatoria);
        $curpCoordinador = 'T10COOH000HNNRXX01';
        $this->designarCoordinadorDirecto($plantel, $curpCoordinador);

        $curpAlumno = 'T10ALUH000HNNRXX02';
        $folio = 'INS-T10-H-001';
        $this->crearInscripcion($curpAlumno, $plantel, $convocatoria, $folio);

        $resultado = $this->coordinadores->validarInscripcion($folio, $curpCoordinador, [
            'numero_control_ems' => 'NC-T10-001',
        ]);

        $this->assertSame(['folio', 'estado', 'numero_control_ems'], array_keys($resultado));
        $this->assertSame($folio, $resultado['folio']);
        $this->assertSame('CONF', $resultado['estado']);
        $this->assertSame('NC-T10-001', $resultado['numero_control_ems']);

        // Inscripción confirmada.
        $this->assertSame('CONF', DB::table('inscripciones')->where('folio_inscripcion', $folio)->value('codigo_estado'));

        // Número de control EMS guardado en historial, cache vigente y auditoría.
        $historial = DB::table('historial_alumnos_plantel')
            ->where('curp', $curpAlumno)
            ->where('clave_plantel', $plantel)
            ->where('codigo_estado', 'ACT')
            ->first();

        $this->assertNotNull($historial);
        $this->assertSame('NC-T10-001', $historial->numero_control_ems);
        $this->assertSame($curpCoordinador, $historial->curp_asigno_numero);
        $this->assertNotNull($historial->fecha_asignacion_numero);

        $this->assertSame('NC-T10-001', DB::table('alumnos')->where('curp', $curpAlumno)->value('numero_control_ems'));

        // La vista del coordinador expone el número de control.
        $this->assertSame('NC-T10-001', DB::table('vw_alumnos_coordinador_plantel')
            ->where('folio_inscripcion', $folio)
            ->value('numero_control_ems'));

        $this->assertDatabaseHas('bitacora_auditoria_sistema', [
            'nombre_tabla' => 'inscripciones',
            'tipo_operacion' => 'VALIDACION_COORDINADOR_PLANTEL',
            'clave_primaria_nueva' => $folio,
        ]);
    }

    public function test_validacion_sin_numero_de_control_solo_confirma_inscripcion(): void
    {
        $plantel = $this->crearPlantel('18T10I001Z');
        $convocatoria = 'CONV-T10-I';
        $this->crearConvocatoria($convocatoria);
        $curpCoordinador = 'T10COOI000HNNRXX01';
        $this->designarCoordinadorDirecto($plantel, $curpCoordinador);

        $curpAlumno = 'T10ALUI000HNNRXX02';
        $folio = 'INS-T10-I-001';
        $this->crearInscripcion($curpAlumno, $plantel, $convocatoria, $folio);

        $resultado = $this->coordinadores->validarInscripcion($folio, $curpCoordinador);

        $this->assertSame('CONF', $resultado['estado']);
        $this->assertNull($resultado['numero_control_ems']);
        $this->assertSame('CONF', DB::table('inscripciones')->where('folio_inscripcion', $folio)->value('codigo_estado'));
        $this->assertNull(DB::table('alumnos')->where('curp', $curpAlumno)->value('numero_control_ems'));
    }

    public function test_numero_de_control_duplicado_en_el_mismo_plantel_lanza_domain_exception(): void
    {
        $plantel = $this->crearPlantel('18T10J001Z');
        $convocatoria = 'CONV-T10-J';
        $this->crearConvocatoria($convocatoria);
        $curpCoordinador = 'T10COOJ000HNNRXX01';
        $this->designarCoordinadorDirecto($plantel, $curpCoordinador);

        $folio1 = 'INS-T10-J-001';
        $folio2 = 'INS-T10-J-002';
        $this->crearInscripcion('T10ALUJ000HNNRXX02', $plantel, $convocatoria, $folio1);
        $this->crearInscripcion('T10ALUJ000HNNRXX03', $plantel, $convocatoria, $folio2);

        $this->coordinadores->validarInscripcion($folio1, $curpCoordinador, [
            'numero_control_ems' => 'NC-T10-J-001',
        ]);

        try {
            $this->coordinadores->validarInscripcion($folio2, $curpCoordinador, [
                'numero_control_ems' => 'NC-T10-J-001',
            ]);
            $this->fail('Se esperaba DomainException por número de control duplicado en el plantel.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('ya está asignado a otro alumno', $excepcion->getMessage());
        }

        // La segunda inscripción no fue confirmada por el servicio.
        $this->assertSame('REG', DB::table('inscripciones')->where('folio_inscripcion', $folio2)->value('codigo_estado'));
    }

    public function test_validacion_de_alumno_de_otro_plantel_lanza_domain_exception_abac(): void
    {
        $plantelPropio = $this->crearPlantel('18T10K001Z');
        $plantelAjeno = $this->crearPlantel('18T10K002Z');
        $convocatoria = 'CONV-T10-K';
        $this->crearConvocatoria($convocatoria);
        $curpCoordinador = 'T10COOK000HNNRXX01';
        $this->designarCoordinadorDirecto($plantelPropio, $curpCoordinador);

        $folio = 'INS-T10-K-001';
        $this->crearInscripcion('T10ALUK000HNNRXX02', $plantelAjeno, $convocatoria, $folio);

        try {
            $this->coordinadores->validarInscripcion($folio, $curpCoordinador);
            $this->fail('Se esperaba DomainException por ABAC de plantel.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('pertenece al plantel', $excepcion->getMessage());
        }

        $this->assertSame('REG', DB::table('inscripciones')->where('folio_inscripcion', $folio)->value('codigo_estado'));
    }

    public function test_coordinador_sin_periodo_vigente_lanza_domain_exception(): void
    {
        $plantel = $this->crearPlantel('18T10L001Z');
        $convocatoria = 'CONV-T10-L';
        $this->crearConvocatoria($convocatoria);

        // La persona existe y tiene cuenta COORD, pero su periodo está cerrado.
        $curpCoordinador = 'T10COOL000HNNRXX01';
        $this->crearPersona($curpCoordinador);
        $this->crearCuenta($curpCoordinador, 'coord.t10l@ems.edu.mx', 'COORD', false);
        DB::table('plantel_coordinadores')->insert([
            'clave_plantel' => $plantel,
            'curp_coordinador' => $curpCoordinador,
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
            'codigo_estado' => 'CONC',
        ]);

        $folio = 'INS-T10-L-001';
        $this->crearInscripcion('T10ALUL000HNNRXX02', $plantel, $convocatoria, $folio);

        try {
            $this->coordinadores->validarInscripcion($folio, $curpCoordinador);
            $this->fail('Se esperaba DomainException por coordinador sin periodo vigente.');
        } catch (DomainException $excepcion) {
            $this->assertStringContainsString('no tiene un periodo vigente', $excepcion->getMessage());
        }

        $this->assertSame('REG', DB::table('inscripciones')->where('folio_inscripcion', $folio)->value('codigo_estado'));
    }

    // =====================================================================
    // Utilidades de escenario (datos de prueba aislados)
    // =====================================================================

    private function crearPlantel(string $clavePlantel, string $nombre = 'Plantel EMS de Prueba T10'): string
    {
        DB::table('planteles_medio_superior')->insertOrIgnore([
            'clave_plantel' => $clavePlantel,
            'codigo_subsistema' => 'CECYTE',
            'nombre' => $nombre,
            'codigo_postal' => '63400',
            'id_asentamiento' => '00001',
            'activo' => 1,
            'participa_evento' => 1,
        ]);

        return $clavePlantel;
    }

    /**
     * @param  array<int, string>  $ejes
     */
    private function crearConvocatoria(string $codigoConvocatoria, array $ejes = ['ADM', 'MAT']): void
    {
        DB::table('convocatorias')->insertOrIgnore([
            'codigo_convocatoria' => $codigoConvocatoria,
            'nombre' => 'Convocatoria de Prueba T10',
            'anio' => 2027,
            'fecha_inicio_inscripcion' => '2026-01-01',
            'fecha_cierre_inscripcion' => '2026-03-31',
            'fecha_evento' => '2026-05-15',
            'activo' => 1,
        ]);

        foreach ($ejes as $eje) {
            DB::table('convocatoria_ejes')->updateOrInsert(
                [
                    'codigo_convocatoria' => $codigoConvocatoria,
                    'codigo_eje' => $eje,
                ],
                ['activo' => 1]
            );
        }
    }

    private function inscribirPlantel(string $codigoConvocatoria, string $clavePlantel, string $estado = 'PROP'): void
    {
        DB::table('convocatoria_planteles_participantes')->insert([
            'codigo_convocatoria' => $codigoConvocatoria,
            'clave_plantel' => $clavePlantel,
            'codigo_estado' => $estado,
        ]);
    }

    /**
     * @param  array<string, mixed>  $extra
     */
    private function crearPersona(string $curp, array $extra = []): void
    {
        if (DB::table('personas')->where('curp', $curp)->exists()) {
            return;
        }

        DB::table('personas')->insert(array_merge([
            'curp' => $curp,
            'nombre' => 'PERSONA',
            'primer_apellido' => 'T10',
            'segundo_apellido' => 'PRUEBA',
            'correo_electronico' => strtolower($curp) . '@ems.edu.mx',
            'telefono' => '3191000000',
        ], $extra));
    }

    private function crearCuenta(string $curp, string $correo, string $rol, bool $confirmada = true): void
    {
        if (DB::table('cuentas_acceso')->where('curp', $curp)->exists()) {
            return;
        }

        DB::table('cuentas_acceso')->insert([
            'curp' => $curp,
            'correo_acceso' => $correo,
            'contrasena_hash' => Hash::make('PruebaT10!x'),
            'codigo_rol' => $rol,
            'metodo_autenticacion' => 'CREDENCIALES',
            'cuenta_confirmada' => $confirmada ? 1 : 0,
            'activo' => 1,
        ]);
    }

    private function crearDirectivo(string $curp): string
    {
        $this->crearPersona($curp, ['nombre' => 'DIRECTORA', 'primer_apellido' => 'T10']);
        $this->crearCuenta($curp, strtolower($curp) . '@itnn.edu.mx', 'DIR_EMS');

        return $curp;
    }

    private function crearInscripcion(
        string $curpAlumno,
        string $clavePlantel,
        string $codigoConvocatoria,
        string $folio,
        string $estado = 'REG'
    ): void {
        $this->crearPersona($curpAlumno, ['nombre' => 'ALUMNO', 'primer_apellido' => 'T10']);

        DB::table('alumnos')->insertOrIgnore([
            'curp' => $curpAlumno,
            'semestre' => 6,
        ]);

        DB::table('inscripciones')->insert([
            'folio_inscripcion' => $folio,
            'curp_alumno' => $curpAlumno,
            'clave_plantel' => $clavePlantel,
            'codigo_convocatoria' => $codigoConvocatoria,
            'codigo_estado' => $estado,
        ]);
    }

    private function designarCoordinadorDirecto(string $clavePlantel, string $curp): void
    {
        $this->crearPersona($curp, ['nombre' => 'COORDINADORA', 'primer_apellido' => 'T10']);
        $this->crearCuenta($curp, strtolower($curp) . '@ems.edu.mx', 'COORD');

        DB::table('plantel_coordinadores')->insert([
            'clave_plantel' => $clavePlantel,
            'curp_coordinador' => $curp,
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => null,
            'codigo_estado' => 'ACT',
            'oficio_designacion' => 'OF-T10-COORD',
        ]);
    }
}
