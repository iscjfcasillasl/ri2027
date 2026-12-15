<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

/**
 * PLA-083 · Suite Integral de Pruebas: Gestión de Planteles EMS (3NF, Cero JSON, SPs).
 */
class GestionPlantelesEmsSp3nfTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        Mail::fake();
    }

    /**
     * Test 1: sp_activar_plantel_ems rechaza con código 400 si el expediente está incompleto.
     */
    public function test_sp_activar_plantel_rechaza_expediente_incompleto(): void
    {
        $cctIncompleto = 'TEST_INCOMPL_01';

        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $cctIncompleto],
            [
                'nombre' => 'PLANTEL INCOMPLETO TEST',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '63200',
                'id_asentamiento' => '01XH3',
                'calle_y_numero' => 'AV PRINCIPAL 1',
                'telefono_contacto' => null,
                'correo_contacto' => null, // Sin correo
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );

        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => $cctIncompleto],
            [
                'curp_director_actual' => null, // Sin director
                'correo_contacto' => null,
            ]
        );

        $resultado = DB::select('CALL sp_activar_plantel_ems(?, @cod, @msg)', [$cctIncompleto]);
        $row = $resultado[0] ?? null;

        $this->assertNotNull($row);
        $this->assertSame(400, (int) $row->codigo_resultado);
        $this->assertStringContainsString('Debe asignar un Director', (string) $row->mensaje_resultado);
    }

    /**
     * Test 2: sp_activar_plantel_ems activa exitosamente con código 200 cuando el expediente está completo.
     */
    public function test_sp_activar_plantel_activa_expediente_completo(): void
    {
        $cctCompleto = 'TEST_COMPL_02';
        $curpDirector = 'DIRCOMPL900101HNN1';
        $correoDirector = 'director.completo@itnn.edu.mx';

        // Asegurar persona en catálogo
        DB::table('personas')->updateOrInsert(
            ['curp' => $curpDirector],
            [
                'nombre' => 'DIRECTOR',
                'primer_apellido' => 'COMPLETO',
                'segundo_apellido' => 'EMS',
                'fecha_nacimiento' => '1990-01-01',
                'codigo_genero' => 'M',
            ]
        );

        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $cctCompleto],
            [
                'nombre' => 'PLANTEL COMPLETO TEST',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '63200',
                'id_asentamiento' => '01XH3',
                'calle_y_numero' => 'AV CONOCIDA 123',
                'telefono_contacto' => '3111234567',
                'correo_contacto' => $correoDirector,
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );

        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => $cctCompleto],
            [
                'curp_director_actual' => $curpDirector,
                'nombre_director_manual' => 'DIRECTOR COMPLETO EMS',
                'correo_contacto' => $correoDirector,
            ]
        );

        $resultado = DB::select('CALL sp_activar_plantel_ems(?, @cod, @msg)', [$cctCompleto]);
        $row = $resultado[0] ?? null;

        $this->assertNotNull($row);
        $this->assertSame(200, (int) $row->codigo_resultado);
        $this->assertStringContainsString('correctamente', (string) $row->mensaje_resultado);

        // Verificar que el plantel fue habilitado
        $pms = DB::table('planteles_medio_superior')->where('clave_plantel', $cctCompleto)->first();
        $this->assertNotNull($pms);
        $this->assertSame(1, (int) $pms->participa_evento);
    }

    /**
     * Test 3: sp_actualizar_plantel_ems valida la dupla 3NF (id_asentamiento, codigo_postal).
     */
    public function test_sp_actualizar_plantel_valida_geografia_3nf(): void
    {
        $cct = 'TEST_GEO_03';

        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => $cct],
            [
                'nombre' => 'PLANTEL GEO TEST',
                'codigo_subsistema' => 'CECYTE',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '63200',
                'id_asentamiento' => '01XH3',
                'activo' => 1,
            ]
        );

        // Intento con id_asentamiento inexistente -> debe retornar 422
        $resInvalido = DB::select('CALL sp_actualizar_plantel_ems(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @cod, @msg)', [
            $cct,
            'PLANTEL GEO MODIFICADO',
            'PLANTEL GEO',
            'CECYTE',
            'PUBLICO',
            'FAKE9', // Inexistente
            '99999',
            'CALLE FALSA 123',
            '3119876543',
            'contacto@plantelgeo.edu.mx',
            'https://plantelgeo.edu.mx',
            null,
            null,
        ]);

        $this->assertSame(422, (int) ($resInvalido[0]->codigo_resultado ?? 0));

        // Intento con id_asentamiento válido (Tuxpan Centro: 01XH3, CP 63200) -> debe retornar 200
        $resValido = DB::select('CALL sp_actualizar_plantel_ems(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @cod, @msg)', [
            $cct,
            'PLANTEL GEO TUXPAN MODIFICADO',
            'PLANTEL GEO',
            'CECYTE',
            'PUBLICO',
            '01XH3',
            '63200',
            'AV HIDALGO 45',
            '3192321122',
            'tuxpan@cecyten.edu.mx',
            'https://cecyten.edu.mx',
            null,
            null,
        ]);

        $this->assertSame(200, (int) ($resValido[0]->codigo_resultado ?? 0));

        // Verificar que planteles_medio_superior guardó únicamente (id_asentamiento, codigo_postal)
        $pmsActualizado = DB::table('planteles_medio_superior')->where('clave_plantel', $cct)->first();
        $this->assertSame('01XH3', $pmsActualizado->id_asentamiento);
        $this->assertSame('63200', $pmsActualizado->codigo_postal);
        $this->assertSame('AV HIDALGO 45', $pmsActualizado->calle_y_numero);
    }

    /**
     * Test 4: Endpoints API V1 responden con parámetros escalares y política Cero JSON.
     */
    public function test_endpoints_api_v1_planteles_y_ubicaciones(): void
    {
        // Asegurar que TEST_INCOMPL_01 existe en planteles_medio_superior
        DB::table('planteles_medio_superior')->updateOrInsert(
            ['clave_plantel' => 'TEST_INCOMPL_01'],
            [
                'nombre' => 'PLANTEL INCOMPLETO TEST',
                'codigo_subsistema' => 'DGB',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '63200',
                'id_asentamiento' => '01XH3',
                'participa_evento' => 0,
                'activo' => 1,
            ]
        );
        DB::table('planteles_configuracion')->updateOrInsert(
            ['clave_plantel' => 'TEST_INCOMPL_01'],
            [
                'curp_director_actual' => null,
                'correo_contacto' => null,
            ]
        );

        // 1. Catálogo nacional de estados (32 estados)
        $resEstados = $this->getJson('/api/v1/ubicaciones/estados');
        $resEstados->assertStatus(200);
        $resEstados->assertJsonStructure(['success', 'estados']);
        $this->assertCount(32, $resEstados->json('estados'));

        // 2. Catálogo nacional de municipios por estado
        $resMunicipios = $this->getJson('/api/v1/ubicaciones/municipios?estado=NAYARIT');
        $resMunicipios->assertStatus(200);
        $resMunicipios->assertJsonStructure(['success', 'estado', 'municipios']);
        $this->assertContains('TEPIC', $resMunicipios->json('municipios'));

        // 3. Catálogo nacional de asentamientos por estado y municipio
        $resAsentamientos = $this->getJson('/api/v1/ubicaciones/asentamientos?estado=NAYARIT&municipio=TEPIC');
        $resAsentamientos->assertStatus(200);
        $resAsentamientos->assertJsonStructure(['success', 'total', 'asentamientos']);
        $this->assertGreaterThan(0, count($resAsentamientos->json('asentamientos')));

        // 4. Búsqueda nacional Omnibox / Autocomplete
        $resBuscarCp = $this->getJson('/api/v1/ubicaciones/buscar?q=63200');
        $resBuscarCp->assertStatus(200);
        $resBuscarCp->assertJsonStructure(['success', 'total', 'resultados']);
        $this->assertGreaterThan(0, count($resBuscarCp->json('resultados')));

        // 5. Sin sesión, las operaciones de escritura V1 deben rechazarse en capa de autenticación (401 · PLA-146)
        $this->postJson('/api/v1/planteles/activar', ['clave_plantel' => 'TEST_INCOMPL_01'])->assertStatus(401);
        $this->putJson('/api/v1/planteles/actualizar', ['clave_plantel' => 'TEST_GEO_03'])->assertStatus(401);

        $admin = User::whereIn('codigo_rol', ['ADM', 'SUPER_ADMIN'])->first();
        $this->assertNotNull($admin);

        // 6. Activación V1 con parámetros planos (autenticado)
        $resActivarIncompleto = $this->actingAs($admin, 'web')->postJson('/api/v1/planteles/activar', [
            'clave_plantel' => 'TEST_INCOMPL_01',
        ]);
        $resActivarIncompleto->assertStatus(400);
        $resActivarIncompleto->assertJsonFragment(['codigo_resultado' => 400]);

        // 7. Actualización V1 con DTO plano escalar (autenticado)
        $resActualizar = $this->actingAs($admin, 'web')->putJson('/api/v1/planteles/actualizar', [
            'clave_plantel' => 'TEST_GEO_03',
            'nombre_oficial' => 'CECYTEN TUXPAN RENOVADO',
            'codigo_subsistema' => 'CECYTE',
            'tipo_sostenimiento' => 'PUBLICO',
            'id_asentamiento' => '01XH3',
            'codigo_postal' => '63200',
            'calle_y_numero' => 'CALLE OCAMPO 10',
            'telefono' => '3192321122',
            'correo' => 'contacto@cecyten.edu.mx',
        ]);
        $resActualizar->assertStatus(200);
        $resActualizar->assertJsonFragment(['codigo_resultado' => 200]);
    }

    /**
     * Test 5 (regresión): cambiar de Director no debe devolver 500; el periodo previo
     * se concluye (CONC) y se inserta el nuevo vigente (ACT). Los SPs hacen COMMIT,
     * por lo que los datos de prueba se limpian explícitamente.
     */
    public function test_sp_actualizar_plantel_cambia_director_y_conserva_historial(): void
    {
        $cct = 'TEST_DIR_05';
        $curpA = 'DIRAAA900101HNNAA1';
        $curpB = 'DIRBBB900101HNNBB2';

        try {
            foreach ([$curpA, $curpB] as $i => $curp) {
                DB::table('personas')->updateOrInsert(['curp' => $curp], [
                    'nombre' => 'DIRECTOR' . $i,
                    'primer_apellido' => 'PRUEBA',
                    'segundo_apellido' => 'EMS',
                    'fecha_nacimiento' => '1990-01-01',
                    'codigo_genero' => 'M',
                ]);
            }

            DB::table('planteles_medio_superior')->updateOrInsert(['clave_plantel' => $cct], [
                'nombre' => 'PLANTEL DIRECTOR TEST',
                'codigo_subsistema' => 'CECYTE',
                'tipo_sostenimiento' => 'PUBLICO',
                'codigo_postal' => '63200',
                'id_asentamiento' => '01XH3',
                'activo' => 1,
            ]);

            $llamar = fn (string $curp) => DB::select(
                'CALL sp_actualizar_plantel_ems(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @cod, @msg)',
                [$cct, 'PLANTEL DIRECTOR TEST', null, 'CECYTE', 'PUBLICO', '01XH3', '63200',
                    'AV TEST 1', '3191112233', 'dir@test.edu.mx', null, $curp, 'DIRECTOR PRUEBA']
            );

            $this->assertSame(200, (int) $llamar($curpA)[0]->codigo_resultado);
            $this->assertSame(200, (int) $llamar($curpB)[0]->codigo_resultado, 'Cambiar de director no debe producir 500.');

            $this->assertSame('CONC', DB::table('historial_directores_plantel')
                ->where('clave_plantel', $cct)->where('curp', $curpA)->value('codigo_estado'));
            $this->assertSame('ACT', DB::table('historial_directores_plantel')
                ->where('clave_plantel', $cct)->where('curp', $curpB)->value('codigo_estado'));
            $this->assertSame($curpB, DB::table('planteles_configuracion')
                ->where('clave_plantel', $cct)->value('curp_director_actual'));

            // Reenviar el mismo director es idempotente (no toca el historial).
            $this->assertSame(200, (int) $llamar($curpB)[0]->codigo_resultado);

            // CURP inexistente -> 422 controlado, no 500.
            $this->assertSame(422, (int) $llamar('ZZZZZZ000000HNNZZ9')[0]->codigo_resultado);
        } finally {
            DB::table('historial_directores_plantel')->where('clave_plantel', $cct)->delete();
            DB::table('planteles_configuracion')->where('clave_plantel', $cct)->delete();
            DB::table('planteles_medio_superior')->where('clave_plantel', $cct)->delete();
            DB::table('directores')->whereIn('curp', [$curpA, $curpB])->delete();
            DB::table('personas')->whereIn('curp', [$curpA, $curpB])->delete();
        }
    }

}
