<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RetoIguanaPlantelesPostalTest extends TestCase
{
    /**
     * Valida que la base de datos sea la versión vigente reto_iguanas y las migraciones estén registradas.
     */
    public function test_base_de_datos_retoiguana_activa_y_migrada(): void
    {
        $dbName = DB::connection()->getDatabaseName();
        $this->assertContains($dbName, ['reto_iguanas', 'reto_iguanas_v2']);

        $totalMigraciones = DB::table('migrations')->count();
        $this->assertGreaterThanOrEqual(10, $totalMigraciones);
    }

    /**
     * Valida la integracion de la entidad planteles_medio_superior poblada a nivel nacional.
     */
    public function test_planteles_medio_superior_integrados_nivel_nacional(): void
    {
        $totalPlanteles = DB::table('planteles_medio_superior')->count();
        $this->assertGreaterThanOrEqual(13000, $totalPlanteles);

        // Verificar que CBTA 107 y CBTIS 100 existen con sus CCTs naturales y CP VARCHAR(5)
        $cbta107 = DB::table('planteles_medio_superior')->where('clave_plantel', '18DTA0002G')->first();
        $this->assertNotNull($cbta107);
        $this->assertEquals('UEMSTAYCM', $cbta107->codigo_subsistema);

        $cbtis100 = DB::table('planteles_medio_superior')->where('clave_plantel', '18DCT0100F')->first();
        $this->assertNotNull($cbtis100);
        $this->assertEquals('UEMSTIS', $cbtis100->codigo_subsistema);
        $this->assertContains($cbtis100->codigo_postal, ['63000', '63500']);
        $this->assertEquals(5, strlen($cbtis100->codigo_postal));
    }

    /**
     * Valida que los subsistemas esten normalizados en el catalogo.
     */
    public function test_catalogo_subsistemas_normalizado(): void
    {
        $totalSubsistemas = DB::table('cat_subsistemas')->count();
        $this->assertGreaterThanOrEqual(36, $totalSubsistemas);

        $this->assertDatabaseHas('cat_subsistemas', [
            'codigo_subsistema' => 'COBACH',
            'siglas' => 'COBAEN'
        ]);

        $this->assertDatabaseHas('cat_subsistemas', [
            'codigo_subsistema' => 'CECYTE',
            'siglas' => 'CECyTE'
        ]);
    }

    /**
     * Valida la poblacion nacional de asentamientos con clave alfanumerica [00001 - ZZZZZ].
     */
    public function test_catalogo_postal_nacional_completo_con_claves_alfanumericas(): void
    {
        // 1. Cobertura nacional de 32 entidades federativas
        $totalEstados = DB::table('cat_estados')->count();
        $this->assertEquals(32, $totalEstados);

        // 2. Cobertura de mas de 2,400 municipios
        $totalMunicipios = DB::table('cat_municipios')->count();
        $this->assertGreaterThanOrEqual(2400, $totalMunicipios);

        // 3. Mas de 150,000 asentamientos registrados
        $totalAsentamientos = DB::table('asentamientos')->count();
        $this->assertGreaterThanOrEqual(150000, $totalAsentamientos);

        // 4. Validar formato alfanumerico de 5 caracteres [00001 - ZZZZZ]
        $primerAsentamiento = DB::table('asentamientos')->where('id_asentamiento', '00001')->first();
        $this->assertNotNull($primerAsentamiento);
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{5}$/', $primerAsentamiento->id_asentamiento);

        $asentamientoAleatorio = DB::table('asentamientos')->inRandomOrder()->first();
        $this->assertNotNull($asentamientoAleatorio);
        $this->assertEquals(5, strlen($asentamientoAleatorio->id_asentamiento));
        $this->assertMatchesRegularExpression('/^[0-9A-Z]{5}$/', $asentamientoAleatorio->id_asentamiento);
    }

    /**
     * Valida que los tipos geograficos y postales respeten las longitudes requeridas:
     * id_cp, cp_oficial, id_municipio, id_ciudad VARCHAR(5) | id_tipo_asenta, id_estado VARCHAR(2)
     */
    public function test_tipos_geograficos_y_postales_especificados(): void
    {
        // 1. id_tipo_asenta VARCHAR(2)
        $colonia = DB::table('cat_tipos_asentamiento')->where('nombre_tipo_asenta', 'Colonia')->first();
        $this->assertNotNull($colonia);
        $this->assertSame('09', $colonia->id_tipo_asenta);
        $this->assertEquals(2, strlen($colonia->id_tipo_asenta));

        $fraccionamiento = DB::table('cat_tipos_asentamiento')->where('nombre_tipo_asenta', 'Fraccionamiento')->first();
        $this->assertNotNull($fraccionamiento);
        $this->assertSame('21', $fraccionamiento->id_tipo_asenta);
        $this->assertEquals(2, strlen($fraccionamiento->id_tipo_asenta));

        // 2. id_estado VARCHAR(2)
        $nayarit = DB::table('cat_estados')->where('nombre_estado', 'Nayarit')->first();
        $this->assertNotNull($nayarit);
        $this->assertSame('18', $nayarit->id_estado);
        $this->assertEquals(2, strlen($nayarit->id_estado));

        // 3. id_municipio VARCHAR(5)
        $municipio = DB::table('cat_municipios')->where('id_estado', '18')->first();
        $this->assertNotNull($municipio);
        $this->assertEquals(5, strlen($municipio->id_municipio));

        // 4. codigo_postal y cp_oficial VARCHAR(5)
        $cp = DB::table('codigos_postales')->where('codigo_postal', '63000')->first();
        $this->assertNotNull($cp);
        $this->assertSame('63000', $cp->codigo_postal);
        $this->assertSame('63000', $cp->cp_oficial);
        $this->assertEquals(5, strlen($cp->codigo_postal));
    }

    /**
     * Valida la consulta nacional mediante vista_consulta_codigo_postal en multiples estados.
     */
    public function test_vista_consulta_codigo_postal_multi_estado(): void
    {
        // Nayarit (Tepic)
        $tepic = DB::table('vista_consulta_codigo_postal')
            ->where('codigo_postal', '63000')
            ->first();
        $this->assertNotNull($tepic);
        $this->assertEquals('Nayarit', $tepic->estado);
        $this->assertEquals('Tepic', $tepic->municipio);
        $this->assertEquals('18', $tepic->clave_estado);

        // Jalisco (Guadalajara)
        $gdl = DB::table('vista_consulta_codigo_postal')
            ->where('codigo_postal', '44100')
            ->first();
        $this->assertNotNull($gdl);
        $this->assertEquals('Jalisco', $gdl->estado);
        $this->assertEquals('Guadalajara', $gdl->municipio);
        $this->assertEquals('14', $gdl->clave_estado);

        // CDMX (01000)
        $cdmx = DB::table('vista_consulta_codigo_postal')
            ->where('codigo_postal', '01000')
            ->first();
        $this->assertNotNull($cdmx);
        $this->assertStringContainsString('Ciudad de M', $cdmx->estado);
        $this->assertEquals('09', $cdmx->clave_estado);
    }
}
