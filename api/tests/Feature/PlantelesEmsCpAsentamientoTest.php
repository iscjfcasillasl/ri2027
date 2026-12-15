<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\PlantelMedioSuperior;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * PLA-056 · P3: endpoint reutilizable de código postal/asentamiento y
 * persistencia del contacto base del plantel desde el modal de edición.
 */
class PlantelesEmsCpAsentamientoTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        $admin = User::where('codigo_rol', 'ADM')->first();
        $this->assertNotNull($admin, 'Debe existir un usuario administrador.');

        $this->actingAs($admin, 'web');
    }

    public function test_consultar_codigo_postal_retorna_asentamientos_y_ubicacion(): void
    {
        $registro = DB::table('vista_consulta_codigo_postal')->first();
        $this->assertNotNull($registro);

        $response = $this->getJson('/dashboard/codigo-postal/consultar?codigo_postal=' . urlencode((string) $registro->codigo_postal));
        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'codigo_postal',
            'estado',
            'municipio',
            'ciudad',
            'asentamientos',
            'sugerido',
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertSame((string) $registro->codigo_postal, (string) $data['codigo_postal']);
        $this->assertNotEmpty($data['estado']);
        $this->assertNotEmpty($data['municipio']);
        $this->assertNotEmpty($data['asentamientos']);
        $this->assertArrayHasKey('id', $data['asentamientos'][0]);
        $this->assertArrayHasKey('nombre', $data['asentamientos'][0]);
        $this->assertArrayHasKey('tipo', $data['asentamientos'][0]);
    }

    public function test_consultar_codigo_postal_invalido_o_inexistente_devuelve_error(): void
    {
        $invalido = $this->getJson('/dashboard/codigo-postal/consultar?codigo_postal=12A');
        $invalido->assertStatus(422);
        $invalido->assertJson(['success' => false]);

        // Buscar un CP de 5 dígitos que no exista en el catálogo.
        do {
            $cpInexistente = str_pad((string) random_int(0, 99999), 5, '0', STR_PAD_LEFT);
        } while (DB::table('vista_consulta_codigo_postal')->where('codigo_postal', $cpInexistente)->exists());

        $noEncontrado = $this->getJson('/dashboard/codigo-postal/consultar?codigo_postal=' . $cpInexistente);
        $noEncontrado->assertStatus(422);
        $noEncontrado->assertJson(['success' => false, 'codigo_postal' => $cpInexistente]);
    }

    public function test_consultar_por_estado_municipio_localidad_y_termino(): void
    {
        $fila = DB::table('vista_consulta_codigo_postal')
            ->whereNotNull('estado')
            ->whereNotNull('municipio')
            ->whereNotNull('ciudad')
            ->whereNotNull('asentamiento')
            ->first();

        $this->assertNotNull($fila);

        // Por estado.
        $porEstado = $this->getJson('/dashboard/codigo-postal/consultar?estado=' . urlencode((string) $fila->estado) . '&limite=10');
        $porEstado->assertOk();
        $this->assertTrue($porEstado->json('success'));
        $this->assertNotEmpty($porEstado->json('resultados'));

        foreach ($porEstado->json('resultados') as $resultado) {
            $this->assertSame(mb_strtoupper((string) $fila->estado, 'UTF-8'), $resultado['estado']);
            $this->assertArrayHasKey('descripcion_completa', $resultado);
        }

        // Por estado + municipio.
        $porMunicipio = $this->getJson(
            '/dashboard/codigo-postal/consultar?estado=' . urlencode((string) $fila->estado)
            . '&municipio=' . urlencode((string) $fila->municipio)
            . '&limite=10'
        );
        $porMunicipio->assertOk();
        $this->assertNotEmpty($porMunicipio->json('resultados'));

        foreach ($porMunicipio->json('resultados') as $resultado) {
            $this->assertSame(mb_strtoupper((string) $fila->municipio, 'UTF-8'), $resultado['municipio']);
        }

        // Por estado + localidad (busca en asentamiento/ciudad).
        $porLocalidad = $this->getJson(
            '/dashboard/codigo-postal/consultar?estado=' . urlencode((string) $fila->estado)
            . '&localidad=' . urlencode((string) $fila->ciudad)
            . '&limite=10'
        );
        $porLocalidad->assertOk();
        $this->assertNotEmpty($porLocalidad->json('resultados'));

        foreach ($porLocalidad->json('resultados') as $resultado) {
            $this->assertStringContainsString(
                mb_strtoupper((string) $fila->ciudad, 'UTF-8'),
                $resultado['ciudad']
            );
        }

        // Por término libre (asentamiento).
        $porTermino = $this->getJson('/dashboard/codigo-postal/consultar?termino=' . urlencode((string) $fila->asentamiento) . '&limite=10');
        $porTermino->assertOk();
        $this->assertNotEmpty($porTermino->json('resultados'));

        foreach ($porTermino->json('resultados') as $resultado) {
            $this->assertStringContainsString(' · CP ', $resultado['descripcion_completa']);
        }
    }

    public function test_consultar_sin_criterios_devuelve_hasta_30_con_descripcion_completa(): void
    {
        $response = $this->getJson('/dashboard/codigo-postal/consultar?limite=999');
        $response->assertOk();
        $response->assertJsonStructure([
            'success',
            'resultados',
            'asentamientos',
            'total',
        ]);

        $data = $response->json();
        $this->assertTrue($data['success']);
        $this->assertNotEmpty($data['resultados']);
        $this->assertLessThanOrEqual(30, count($data['resultados']));
        $this->assertLessThanOrEqual(30, $data['total']);

        $resultado = $data['resultados'][0];
        foreach (['id_asentamiento', 'codigo_postal', 'asentamiento', 'tipo_asentamiento', 'localidad', 'ciudad', 'municipio', 'estado', 'descripcion_completa'] as $campo) {
            $this->assertArrayHasKey($campo, $resultado);
        }

        $this->assertMatchesRegularExpression('/\(\w+\) · .+ · .+ · .+ · CP \d{5}/u', $resultado['descripcion_completa']);
    }

    public function test_obtener_plantel_incluye_contacto_base_y_descripcion_de_ubicacion(): void
    {
        $plantel = PlantelMedioSuperior::query()
            ->whereNull('deleted_at')
            ->whereNotNull('codigo_postal')
            ->first();

        if ($plantel === null) {
            $plantel = PlantelMedioSuperior::query()->whereNull('deleted_at')->first();
        }
        $this->assertNotNull($plantel);

        $response = $this->getJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel));
        $response->assertOk();

        $data = $response->json('plantel');
        foreach (['calle_y_numero', 'telefono_contacto', 'correo_contacto', 'id_asentamiento', 'codigo_postal', 'nombre_asentamiento', 'tipo_asentamiento', 'ciudad', 'descripcion_ubicacion'] as $campo) {
            $this->assertArrayHasKey($campo, $data, "La respuesta de obtener() debe incluir {$campo}.");
        }

        if (! empty($plantel->codigo_postal)) {
            $this->assertStringContainsString((string) $plantel->codigo_postal, (string) $data['descripcion_ubicacion']);
        }
    }

    public function test_guardar_persiste_contacto_base_cp_y_nombre_en_mayusculas(): void
    {
        $plantel = PlantelMedioSuperior::query()->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $asentamiento = DB::table('asentamientos')->whereNotNull('id_asentamiento')->first();
        $this->assertNotNull($asentamiento);

        $response = $this->postJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel) . '/guardar', [
            'nombre' => 'escuela de prueba cp',
            'tipo_sostenimiento' => 'PUBLICO',
            'codigo_postal' => (string) $asentamiento->codigo_postal,
            'id_asentamiento' => (string) $asentamiento->id_asentamiento,
            'calle_y_numero' => 'av. juárez 123, col. centro',
            'telefono_contacto' => '3111234567',
            'correo_contacto' => 'DIRECCION@PRUEBA.EDU.MX',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        $base = DB::table('planteles_medio_superior')->where('clave_plantel', $plantel->clave_plantel)->first();
        $this->assertSame('ESCUELA DE PRUEBA CP', $base->nombre);
        $this->assertSame('AV. JUÁREZ 123, COL. CENTRO', $base->calle_y_numero);
        $this->assertSame('3111234567', $base->telefono_contacto);
        $this->assertSame('direccion@prueba.edu.mx', $base->correo_contacto);
        $this->assertSame((string) $asentamiento->id_asentamiento, (string) $base->id_asentamiento);
        $this->assertSame((string) $asentamiento->codigo_postal, (string) $base->codigo_postal);

        // La configuración heredada se mantiene sincronizada.
        $configuracion = DB::table('planteles_configuracion')->where('clave_plantel', $plantel->clave_plantel)->first();
        $this->assertNotNull($configuracion);
        $this->assertSame('AV. JUÁREZ 123, COL. CENTRO', $configuracion->calle_y_numero);
        $this->assertSame('3111234567', $configuracion->telefono_contacto);
        $this->assertSame('direccion@prueba.edu.mx', $configuracion->correo_contacto);
    }

    public function test_guardar_rechaza_asentamiento_que_no_corresponde_al_codigo_postal(): void
    {
        $plantel = PlantelMedioSuperior::query()->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $asentamiento = DB::table('asentamientos')->whereNotNull('id_asentamiento')->first();
        $this->assertNotNull($asentamiento);

        $otroCp = DB::table('asentamientos')
            ->where('codigo_postal', '<>', $asentamiento->codigo_postal)
            ->value('codigo_postal');
        $this->assertNotNull($otroCp);

        $response = $this->postJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel) . '/guardar', [
            'codigo_postal' => (string) $otroCp,
            'id_asentamiento' => (string) $asentamiento->id_asentamiento,
        ]);

        $response->assertStatus(422);
        $response->assertJson(['success' => false]);
    }

    public function test_modal_editar_contiene_componente_cp_y_contacto_base(): void
    {
        $vista = $this->get('/dashboard/modulo/planteles', [
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_REQUESTED_WITH' => 'XMLHttpRequest',
        ]);
        $vista->assertOk();

        $html = (string) $vista->json('html');

        // Modal ancho y grupos base.
        $this->assertStringContainsString('id="modalEditarPlantelEms"', $html);
        $this->assertStringContainsString('width:min(1440px,98vw)', $html);
        $this->assertStringContainsString('max-height:92vh', $html);
        $this->assertStringContainsString('id="editCctDisplay"', $html);
        $this->assertStringContainsString('id="editNombrePlantel"', $html);
        $this->assertStringContainsString('this.value = this.value.toUpperCase()', $html);
        $this->assertStringContainsString('id="editCalleNumero"', $html);
        $this->assertStringContainsString('id="editTelefono"', $html);
        $this->assertStringContainsString('id="editCorreo"', $html);

        // Componente oficial predeterminado Búsqueda Unificada SEPOMEX en un solo input (PLA-148 / PLA-152).
        $this->assertStringContainsString('data-ri-sepomex-root="1"', $html);
        $this->assertStringContainsString('Localización de domicilio', $html);
        $this->assertStringContainsString('Búsqueda Unificada SEPOMEX', $html);
        $this->assertStringContainsString('data-sepomex-resumen-wrap', $html);
        $this->assertStringContainsString('data-sepomex-resumen-texto', $html);
        $this->assertStringContainsString('data-sepomex-resumen-id', $html);
        $this->assertStringContainsString('data-sepomex-buscador', $html);
        $this->assertStringContainsString('data-sepomex-query', $html);
        $this->assertStringContainsString('placeholder="EJ. 63600 O LOCALIDAD, MUNICIPIO, ESTADO (EJ. CENTRO, TEPIC, NAYARIT)"', $html);
        $this->assertStringContainsString('data-sepomex-btn-buscar', $html);
        $this->assertStringContainsString('data-sepomex-btn-cambiar', $html);
        $this->assertStringContainsString('Cambiar localidad / C.P.', $html);
        $this->assertStringContainsString('data-sepomex-resultados', $html);
        $this->assertStringContainsString('data-sepomex-estado-msg', $html);
        $this->assertStringContainsString('data-sepomex-hidden-asent', $html);
        $this->assertStringContainsString('data-sepomex-hidden-cp', $html);

        // Wizard tabs estándar (.bs-nav-tabs) 3 pestañas y campo nombre_corto (PLA-060 / PLA-148 / PLA-152)
        $this->assertStringContainsString('id="tabWizardBtnPaso1"', $html);
        $this->assertStringContainsString('id="tabWizardBtnPaso2"', $html);
        $this->assertStringContainsString('id="tabWizardBtnPaso3"', $html);
        $this->assertStringContainsString('Datos del Plantel', $html);
        $this->assertStringContainsString('Localización y Domicilio', $html);
        $this->assertStringContainsString('Designación del Director(a) actual', $html);
        $this->assertStringContainsString('id="editNombreCorto"', $html);
        $this->assertStringContainsString('bs-nav-tabs', $html);

        // Handlers y assets desacoplados (PLA-065 / PLA-152)
        $this->assertStringContainsString('css/modulos/directorio-ems.css', $html);
        $this->assertStringContainsString('js/modulos/directorio-ems.js', $html);

        // Funciones modularizadas en asset JS desacoplado usando SepomexUnificado global (PLA-152)
        $jsModulo = file_get_contents(public_path('js/modulos/directorio-ems.js'));
        $this->assertNotFalse($jsModulo);
        $this->assertStringContainsString('SepomexUnificado', $jsModulo);
        $this->assertStringContainsString('window.RetoIguana.DirectorioEms', $jsModulo);
    }

    public function test_guardar_persiste_nombre_corto_y_expone_ubicacion_georreferenciada(): void
    {
        $plantel = DB::table('vw_planteles_detalle_completo')->whereNull('deleted_at')->first();
        $this->assertNotNull($plantel);

        $response = $this->postJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel) . '/guardar', [
            'nombre' => 'CECYTEN TEST ACTUALIZADO',
            'nombre_corto' => 'CECYTEN TST',
        ]);

        $response->assertOk();
        $response->assertJson(['success' => true]);

        // Verificar en vista consolidada
        $actualizado = DB::table('vw_planteles_detalle_completo')
            ->where('clave_plantel', $plantel->clave_plantel)
            ->first();
        $this->assertSame('CECYTEN TST', $actualizado->nombre_corto);

        // Verificar que obtener() lo incluye
        $resObtener = $this->getJson('/dashboard/planteles-ems/' . urlencode((string) $plantel->clave_plantel));
        $resObtener->assertOk();
        $this->assertSame('CECYTEN TST', $resObtener->json('plantel.nombre_corto'));

        // Verificar que index() (/dashboard/planteles-ems/listar) expone nombre_asentamiento y tipo_asentamiento
        $user = \App\Models\User::where('codigo_rol', 'ADM')->first();
        if ($user) {
            $this->actingAs($user, 'web');
        }
        $resIndex = $this->getJson('/dashboard/planteles-ems/listar?busqueda=' . urlencode((string) $plantel->clave_plantel));
        $resIndex->assertOk();
        $data = $resIndex->json('data');
        if (!empty($data)) {
            $this->assertArrayHasKey('nombre_asentamiento', $data[0]);
            $this->assertArrayHasKey('tipo_asentamiento', $data[0]);
            $this->assertArrayHasKey('nombre_corto', $data[0]);
        }
    }
}
