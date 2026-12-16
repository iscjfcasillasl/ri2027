<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Inscripcion;
use App\Models\User;
use App\Services\AsignadorExamenService;
use DomainException;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite Adversarial PLA-117:
 * Induce explícitamente al fallo, valida rechazos 401/403/422, dispara excepciones SQL/DomainException
 * y verifica reglas académicas críticas basadas en "Reto iguana mision instinto.pdf".
 */
class AdversarialIntegridadNegocioPla117Test extends TestCase
{
    use DatabaseTransactions;

    public function test_auto_preregistro_publico_esta_bloqueado_en_web_y_api(): void
    {
        // Visitante público en /registro -> 403
        $resWebAnon = $this->get('/registro');
        $resWebAnon->assertStatus(403);
        $resWebAnon->assertSee('no existe pre-registro abierto o individual');

        // Estudiante autenticado tampoco puede abrir auto-registro -> 403
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $resWebAlum = $this->actingAs($alumno, 'web')->get('/registro');
            $resWebAlum->assertStatus(403);
        }

        // Endpoint API legacy POST /api/registro rechazado con 403
        $resApi = $this->postJson('/api/registro', [
            'curp' => 'ALUM080510HNTABC99',
            'nombre' => 'Intento Publico',
            'primer_apellido' => 'Prueba',
            'correo_electronico' => 'publico@test.mx',
        ]);
        $resApi->assertStatus(403);
        $resApi->assertJson(['success' => false]);
    }

    public function test_exportaciones_pre_registros_bloquean_anonimos_y_estudiantes_por_idor(): void
    {
        $resAnonExcel = $this->get('/exportar/pre-registros/excel');
        $this->assertContains($resAnonExcel->getStatusCode(), [302, 401, 403]);

        $resAnonPdf = $this->get('/exportar/pre-registros/pdf');
        $this->assertContains($resAnonPdf->getStatusCode(), [302, 401, 403]);

        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno, 'web')
                ->get('/exportar/pre-registros/excel')
                ->assertStatus(403);
            $this->actingAs($alumno, 'web')
                ->get('/exportar/pre-registros/pdf')
                ->assertStatus(403);
        }
    }

    public function test_header_x_user_curp_falsificado_es_rechazado_sin_sesion(): void
    {
        $admin = User::where('codigo_rol', 'SUPER_ADMIN')->first();
        $curpObjetivo = $admin?->curp ?? 'ADMI010101HNNSXX01';

        $this->withHeaders(['X-User-Curp' => $curpObjetivo])
            ->getJson('/institucional/perfil/entidades')
            ->assertStatus(401);

        $this->withHeaders(['X-User-Curp' => $curpObjetivo])
            ->getJson('/institucional/plantillas')
            ->assertStatus(401);
    }

    public function test_inscripcion_alumno_rechaza_abac_ajeno_curp_invalida_y_csv_corrupto_parcial(): void
    {
        $dirEms = User::whereIn('codigo_rol', ['DIR_EMS', 'DIR_PLANT', 'COORD_EMS'])
            ->get()
            ->first(fn ($u) => !empty($u->clave_plantel_asignada));

        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $actor = $dirEms ?? $admin;
        $this->assertNotNull($actor, 'Debe existir un actor EMS o Admin para ejecutar la prueba.');

        $plantelPropio = $dirEms?->clave_plantel_asignada
            ?? (string) DB::table('planteles_medio_superior')->value('clave_plantel');

        // 1. Si es DIR_EMS, intentar registrar alumno en OTRO plantel debe provocar 403 ABAC
        if ($dirEms) {
            $otroPlantel = (string) DB::table('planteles_medio_superior')
                ->where('clave_plantel', '!=', $plantelPropio)
                ->value('clave_plantel');

            if ($otroPlantel !== '') {
                $this->actingAs($dirEms, 'web')
                    ->postJson('/dashboard/alumnos/registrar', [
                        'curp' => 'ABAC080510HNTXYZ01',
                        'nombre' => 'Ana',
                        'primer_apellido' => 'Perez',
                        'correo' => 'ana.abac@ems.edu.mx',
                        'numero_control' => 'NC-99881',
                        'semestre' => 6,
                        'clave_plantel' => $otroPlantel,
                    ])
                    ->assertStatus(403);
            }
        }

        // 2. CURP con formato inválido -> 422
        $this->actingAs($actor, 'web')
            ->postJson('/dashboard/alumnos/registrar', [
                'curp' => 'CURP-INVALIDA',
                'nombre' => 'Juan',
                'primer_apellido' => 'Lopez',
                'correo' => 'juan@ems.edu.mx',
                'numero_control' => 'NC-001',
                'semestre' => 6,
                'clave_plantel' => $plantelPropio,
            ])
            ->assertStatus(422);

        // 3. Carga masiva CSV: 1 fila válida + 1 fila con CURP/semestre corrupto -> 200 parcial con 1 éxito y 1 error documentado
        $csvContenido = implode("\n", [
            'curp,nombre,primer_apellido,segundo_apellido,correo,telefono,numero_control,semestre,codigo_eje',
            'CSVV080510HNTXYZ02,MARIA,LOPEZ,DIAZ,maria.csv02@ems.edu.mx,3191112233,NC26001,6,',
            'CURP_MALA,PEDRO,ERROR,TEST,correo-malo,123,NC,99,',
        ]);
        $csvFile = UploadedFile::fake()->createWithContent('alumnos.csv', $csvContenido);

        $resCsv = $this->actingAs($actor, 'web')
            ->post('/dashboard/alumnos/importar-csv', [
                'clave_plantel' => $plantelPropio,
                'archivo_csv' => $csvFile,
            ], ['Accept' => 'application/json']);

        $resCsv->assertStatus(200);
        $resCsv->assertJson([
            'success' => true,
            'total_exito' => 1,
            'total_errores' => 1,
        ]);

        // 4. Reintentar registrar exactamente la misma CURP recién inscrita debe fallar con 422 (unicidad por CURP)
        $this->actingAs($actor, 'web')
            ->postJson('/dashboard/alumnos/registrar', [
                'curp' => 'CSVV080510HNTXYZ02',
                'nombre' => 'MARIA',
                'primer_apellido' => 'LOPEZ',
                'correo' => 'maria.dup@ems.edu.mx',
                'numero_control' => 'NC26001',
                'semestre' => 6,
                'clave_plantel' => $plantelPropio,
            ])
            ->assertStatus(422);
    }

    public function test_plantilla_con_documentos_expedidos_es_inmutable_por_trigger_y_genera_v2_al_editar(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin);

        // Buscar o generar una plantilla con al menos 1 documento emitido
        $plantillaConDoc = DB::table('plantillas_reconocimientos as p')
            ->join('documentos_expedidos as d', 'd.codigo_plantilla', '=', 'p.codigo_plantilla')
            ->where('p.activo', 1)
            ->select('p.*')
            ->first();

        if (! $plantillaConDoc) {
            $plantillaAny = DB::table('plantillas_reconocimientos')->where('activo', 1)->first();
            $this->assertNotNull($plantillaAny, 'Debe existir al menos una plantilla activa.');
            DB::statement('CALL sp_expedir_documento_foliado(?, ?, ?, ?, ?, ?, ?, @p_f, @p_s, @p_q)', [
                $plantillaAny->codigo_plantilla,
                'ALUMNO',
                'DEMO010101HNNSAL01',
                '18DCM0002V',
                'Alumno Demo Prueba Inmutabilidad',
                'Por su participación de prueba',
                'DITN010101HNNDIR01',
            ]);
            $plantillaConDoc = $plantillaAny;
        }

        // 1. Trigger de BD DEBE bloquear UPDATE destructivo directo sobre campos de texto/diseño
        $lanzoExcepcionTrigger = false;
        try {
            DB::table('plantillas_reconocimientos')
                ->where('codigo_plantilla', $plantillaConDoc->codigo_plantilla)
                ->update(['nombre_plantilla' => 'Intento Mutacion Destructiva']);
        } catch (QueryException $e) {
            $lanzoExcepcionTrigger = true;
            $this->assertStringContainsString('R-PLANTILLA-1', $e->getMessage());
        }
        $this->assertTrue($lanzoExcepcionTrigger, 'El trigger trg_plantillas_inmutabilidad_bu debe impedir mutar plantillas ya emitidas.');

        // 2. Endpoint oficial debe preservar v1 (activo=0) y crear nueva versión v+1 (activo=1)
        $resSave = $this->actingAs($admin, 'web')
            ->postJson('/institucional/plantillas/guardar', [
                'codigo_plantilla' => $plantillaConDoc->codigo_plantilla,
                'codigo_convocatoria' => $plantillaConDoc->codigo_convocatoria,
                'codigo_tipo_documento' => $plantillaConDoc->codigo_tipo_documento,
                'nombre_plantilla' => $plantillaConDoc->nombre_plantilla . ' (Edición v2)',
                'orientacion' => $plantillaConDoc->orientacion ?: 'HORIZONTAL',
                'texto_introductorio' => $plantillaConDoc->texto_introductorio,
                'texto_motivo' => $plantillaConDoc->texto_motivo,
                'texto_legal_acreditacion' => $plantillaConDoc->texto_legal_acreditacion,
                'nombre_firmante_1' => $plantillaConDoc->nombre_firmante_1,
                'cargo_firmante_1' => $plantillaConDoc->cargo_firmante_1,
                'color_texto_acento' => '#0F766E',
                'activo' => true,
            ]);

        $resSave->assertStatus(200)->assertJson(['success' => true]);
        $nuevoCodigo = (string) $resSave->json('plantilla.codigo_plantilla');
        $this->assertNotEquals($plantillaConDoc->codigo_plantilla, $nuevoCodigo);
        $this->assertEquals(0, (int) DB::table('plantillas_reconocimientos')->where('codigo_plantilla', $plantillaConDoc->codigo_plantilla)->value('activo'));
        $this->assertEquals(1, (int) DB::table('plantillas_reconocimientos')->where('codigo_plantilla', $nuevoCodigo)->value('activo'));
    }

    public function test_nueva_convocatoria_y_entidades_identidad_se_reflejan_en_landing_home(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin);

        // 1. Usuario alumno no autorizado recibe 403 al intentar crear convocatoria
        $alumno = User::where('codigo_rol', 'ALUM')->first();
        if ($alumno) {
            $this->actingAs($alumno, 'web')
                ->postJson('/institucional/convocatorias/crear', [
                    'codigo_convocatoria' => 'CONV_HACK',
                    'nombre' => 'Hack',
                    'anio' => 2030,
                ])->assertStatus(403);
        }

        // 2. Fechas invertidas producen error 422
        $this->actingAs($admin, 'web')
            ->postJson('/institucional/convocatorias/crear', [
                'codigo_convocatoria' => 'CONV2029BAD',
                'nombre' => 'Convocatoria Inválida',
                'anio' => 2029,
                'periodo' => 'Ene - Jun 2029',
                'fecha_inicio_inscripcion' => '2029-05-10',
                'fecha_cierre_inscripcion' => '2029-05-01',
                'fecha_evento' => '2029-06-01',
                'objetivo_general' => 'Prueba fechas inválidas',
                'sede_campus' => 'ITNN Ruiz',
            ])->assertStatus(422);

        // 3. Creación y publicación inmediata + teléfono + director histórico ITNN
        $this->actingAs($admin, 'web')
            ->postJson('/institucional/convocatorias/crear', [
                'codigo_convocatoria' => 'CONV2029ADV',
                'nombre' => 'Reto Iguana 2029 Edición Adversarial',
                'anio' => 2029,
                'periodo' => 'Enero - Junio 2029',
                'lema' => 'Instinto Tecnológico ITNN 2029',
                'fecha_inicio_inscripcion' => '2029-01-15',
                'fecha_cierre_inscripcion' => '2029-04-30',
                'fecha_evento' => '2029-05-20',
                'objetivo_general' => 'Objetivo verificado dinámicamente desde BD.',
                'sede_campus' => 'ITNN Campus Ruiz',
                'activar' => true,
            ])->assertStatus(201)->assertJson(['success' => true]);

        $this->actingAs($admin, 'web')
            ->postJson('/institucional/perfil/telefonos', [
                'codigo_tipo_telefono' => 'TEL_SOPORTE',
                'numero' => '3198887766',
                'extension' => '209',
            ])->assertStatus(200)->assertJson(['success' => true]);

        $this->actingAs($admin, 'web')
            ->postJson('/institucional/perfil/director-historico', [
                'curp_director' => 'DIRT900101HNNADV01',
                'nombre' => 'Roberto',
                'primer_apellido' => 'Mendoza',
                'segundo_apellido' => 'Ruiz',
                'cargo_director' => 'Director General ITNN Test',
                'correo_director' => 'roberto.mendoza@nortenayarit.tecnm.mx',
                'fecha_inicio' => '2029-01-01',
                'oficio' => 'OF-ITNN-2029-01',
            ])->assertStatus(200)->assertJson(['success' => true]);

        // Verificar preservación no destructiva en historial_directores_itnn (previos siguen ahí con fecha_fin/INACTIVO)
        $totalHistorial = DB::table('historial_directores_itnn')->count();
        $this->assertGreaterThanOrEqual(2, $totalHistorial);
        $this->assertEquals(1, DB::table('historial_directores_itnn')->where('vigente', 'S')->count());

        // Verificar Landing Home (/) proyecta convocatoria 2029 y el teléfono agregado desde BD
        Cache::flush();
        $home = $this->get('/');
        $home->assertStatus(200);
        $home->assertSee('Reto Iguana 2029 Edición Adversarial');
        $home->assertSee('3198887766');
    }

    public function test_asignador_examen_falla_con_domain_exception_si_solo_hay_reactivos_mismo_plantel_o_otro_subsistema(): void
    {
        // Crear 2 planteles sintéticos en subsistema aislado 'TESTSUB' para probar exclusión y aislamiento estricto
        DB::table('cat_subsistemas')->insertOrIgnore([
            'codigo_subsistema' => 'TESTSUB',
            'nombre' => 'Subsistema Prueba Aislamiento',
            'siglas' => 'TESTSUB',
            'activo' => 1,
        ]);

        $plantelBase = DB::table('planteles_medio_superior')->first();
        $this->assertNotNull($plantelBase);

        DB::table('planteles_medio_superior')->insertOrIgnore([
            [
                'clave_plantel' => 'TSTSUB0001',
                'nombre' => 'Plantel Test Uno',
                'codigo_subsistema' => 'TESTSUB',
                'codigo_postal' => $plantelBase->codigo_postal,
                'id_asentamiento' => $plantelBase->id_asentamiento,
                'tipo_sostenimiento' => $plantelBase->tipo_sostenimiento ?? 'PUBLICO',
                'activo' => 1,
                'participa_evento' => 1,
            ],
            [
                'clave_plantel' => 'TSTSUB0002',
                'nombre' => 'Plantel Test Dos',
                'codigo_subsistema' => 'TESTSUB',
                'codigo_postal' => $plantelBase->codigo_postal,
                'id_asentamiento' => $plantelBase->id_asentamiento,
                'tipo_sostenimiento' => $plantelBase->tipo_sostenimiento ?? 'PUBLICO',
                'activo' => 1,
                'participa_evento' => 1,
            ],
        ]);

        // Crear alumno de TSTSUB0001
        $curpAlum = 'TSTA080510HNTSUB01';
        DB::table('personas')->insertOrIgnore([
            'curp' => $curpAlum, 'nombre' => 'Test', 'primer_apellido' => 'Aislado', 'correo_electronico' => 'test.aislado@ems.mx',
        ]);
        DB::table('alumnos')->insertOrIgnore(['curp' => $curpAlum, 'numero_control_ems' => 'NC-TST-01', 'semestre' => 6]);

        $conv = (string) (DB::table('convocatorias')->where('activo', 1)->value('codigo_convocatoria') ?? 'CONV2027');
        $folioIns = 'INS-TST-' . substr((string) time(), -6);
        DB::table('inscripciones')->insert([
            'folio_inscripcion' => $folioIns,
            'folio_participante_evento' => 'TS27-ABCD',
            'curp_alumno' => $curpAlum,
            'clave_plantel' => 'TSTSUB0001',
            'codigo_convocatoria' => $conv,
            'fecha_inscripcion' => now(),
            'codigo_estado' => 'REG',
        ]);

        // Crear reactivo aprobado del MISMO plantel TSTSUB0001 -> DEBE ser excluido y lanzar DomainException
        $curpDocMismoPlantel = 'DOCM080510HNTSUB01';
        DB::table('personas')->insertOrIgnore([
            'curp' => $curpDocMismoPlantel, 'nombre' => 'Doc', 'primer_apellido' => 'MismoPlantel', 'correo_electronico' => 'doc.mismo@ems.mx',
        ]);
        DB::table('docentes')->insertOrIgnore([
            'curp' => $curpDocMismoPlantel, 'clave_plantel_adscripcion' => 'TSTSUB0001',
        ]);
        $asignaturaRow = DB::table('asignaturas')->first();
        $asignatura = (string) ($asignaturaRow?->codigo_asignatura ?? 'MAT_ALG');
        $codigoEje = (string) ($asignaturaRow?->codigo_eje ?? DB::table('ejes_conocimiento')->value('codigo_eje'));
        $tipoPreg = (string) (DB::table('reactivos')->value('codigo_tipo_pregunta') ?? 'OM_UNICA');
        $rProp = 'R-TST-PROP-1';
        DB::table('reactivos')->insert([
            'clave_reactivo' => $rProp,
            'codigo_asignatura' => $asignatura,
            'curp_autor' => $curpDocMismoPlantel,
            'clave_plantel_autor' => 'TSTSUB0001',
            'codigo_subsistema_autor' => 'TESTSUB',
            'planteamiento' => 'Reactivo de mismo plantel prohibido',
            'nivel_dificultad' => 1,
            'codigo_tipo_pregunta' => $tipoPreg,
            'codigo_estado' => 'APRO',
            'fecha_creacion' => now(),
        ]);

        $asignador = app(AsignadorExamenService::class);

        $lanzo = false;
        try {
            $asignador->asignarExamenParaInscripcion($folioIns, $codigoEje, 90, 5);
        } catch (DomainException $e) {
            $lanzo = true;
            $this->assertStringContainsString('TESTSUB', $e->getMessage());
        }
        $this->assertTrue($lanzo, 'No debe hacer fallback a otro subsistema ni usar reactivos del mismo plantel.');

        // Confirmar que endpoint HTTP devuelve 422
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->actingAs($admin, 'web')
            ->postJson('/dashboard/examen/ensamblar', ['folio_inscripcion' => $folioIns, 'codigo_eje' => $codigoEje])
            ->assertStatus(422);
    }

    public function test_planteles_controller_no_contiene_contrasena_en_texto_plano(): void
    {
        $contenido = (string) file_get_contents(app_path('Http/Controllers/PlantelesEmsController.php'));
        $this->assertStringNotContainsString('P@55word&2027', $contenido);
    }
}
