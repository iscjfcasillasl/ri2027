<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use PHPUnit\Framework\Attributes\Test;
use Tests\TestCase;

class ConsolidacionCatalogosRenombradoTest extends TestCase
{
    #[Test]
    public function cat_subsistemas_abarca_la_mayor_cantidad_de_informacion_sin_duplicados(): void
    {
        // 1. Debe haber al menos 42 subsistemas (se importaron los 42 originales + 3 extras = 45)
        $total = DB::table('cat_subsistemas')->count();
        $this->assertGreaterThanOrEqual(42, $total);

        // 2. Debe contener subsistemas emblemáticos de Nayarit y nacionales
        $this->assertDatabaseHas('cat_subsistemas', [
            'cve_subsistema' => 'CECYTEN',
            'siglas' => 'CECYTEN',
        ]);
        $this->assertDatabaseHas('cat_subsistemas', [
            'cve_subsistema' => 'CBTA',
            'siglas' => 'CBTA',
        ]);
        $this->assertDatabaseHas('cat_subsistemas', [
            'cve_subsistema' => 'DGETI',
            'siglas' => 'DGETI',
        ]);

        // 3. La entidad 'subsistemas' existe como vista SQL de compatibilidad
        $dbName = DB::getDatabaseName();
        $vistaSubsistemas = DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'subsistemas'");
        $this->assertNotEmpty($vistaSubsistemas);
    }

    #[Test]
    public function convocatoria_cronograma_conserva_los_hitos_reales_en_5nf(): void
    {
        // 1. Debe tener al menos los 6 hitos reales de Reto Iguana 2027
        $totalHitos = DB::table('convocatoria_cronograma')->where('codigo_convocatoria', 'CONV2027')->count();
        $this->assertGreaterThanOrEqual(6, $totalHitos);

        // 2. Comprobar que Hito 1 de Pre-Registro está presente
        $this->assertDatabaseHas('convocatoria_cronograma', [
            'codigo_cronograma' => 'CRON2027-01',
            'codigo_tipo_actividad' => 'FASE-REGISTRO',
        ]);

        // 3. Comprobar que Hito 6 de Gran Final está presente
        $this->assertDatabaseHas('convocatoria_cronograma', [
            'codigo_cronograma' => 'CRON2027-06',
            'codigo_tipo_actividad' => 'GRAN_FINAL',
        ]);

        // 4. La entidad 'cronograma_convocatoria' existe y está sincronizada
        $cronogramaExists = DB::table('cronograma_convocatoria')->count();
        $this->assertGreaterThanOrEqual(6, $cronogramaExists);
    }

    #[Test]
    public function bitacora_auditoria_sistema_consolida_cambios_y_bitacora_cambios_catalogos_es_vista(): void
    {
        // 1. Debe haber registros en bitacora_auditoria_sistema
        $total = DB::table('bitacora_auditoria_sistema')->count();
        $this->assertGreaterThanOrEqual(5, $total);

        // 2. La vista bitacora_cambios_catalogos apunta a bitacora_auditoria_sistema
        $dbName = DB::getDatabaseName();
        $vistaBitacora = DB::select("SHOW FULL TABLES WHERE Table_type = 'VIEW' AND Tables_in_{$dbName} = 'bitacora_cambios_catalogos'");
        $this->assertNotEmpty($vistaBitacora);

        $vistaData = DB::table('bitacora_cambios_catalogos')->first();
        $this->assertNotNull($vistaData);
        $this->assertObjectHasProperty('folio_bitacora', $vistaData);
    }

    #[Test]
    public function cat_ejes_conocimiento_no_tiene_duplicados_mt1(): void
    {
        // MT1 debe haber sido consolidado en MAT
        $this->assertDatabaseMissing('cat_ejes_conocimiento', [
            'codigo_eje' => 'MT1'
        ]);

        $this->assertDatabaseHas('cat_ejes_conocimiento', [
            'codigo_eje' => 'MAT'
        ]);
    }

    #[Test]
    public function todas_las_tablas_de_catalogo_usan_prefijo_cat(): void
    {
        $catalogos = [
            'cat_areas_vocacionales',
            'cat_ciudades',
            'cat_ejes_conocimiento',
            'cat_estados',
            'cat_estados_examen',
            'cat_estados_historial',
            'cat_estados_inscripcion',
            'cat_estados_reactivo',
            'cat_generos',
            'cat_municipios',
            'cat_reglas_lineamientos',
            'cat_roles',
            'cat_subsistemas',
            'cat_tipos_actividad',
            'cat_tipos_asentamiento',
            'cat_tipos_pregunta',
            'cat_tipos_test_psicometrico',
        ];

        $dbName = DB::getDatabaseName();
        foreach ($catalogos as $cat) {
            $table = DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE' AND Tables_in_{$dbName} = '{$cat}'");
            $this->assertNotEmpty($table, "La tabla de catálogo {$cat} debe existir como tabla base física.");
        }
    }

    #[Test]
    public function vistas_de_compatibilidad_responden_correctamente(): void
    {
        $vistasCompatibilidad = [
            'generos',
            'roles',
            'estados_inscripcion',
            'estados_examen',
            'estados_reactivo',
            'estados_historial',
            'tipos_pregunta',
            'tipos_test_psicometrico',
            'areas_vocacionales',
            'ejes_conocimiento',
            'subsistemas',
            'cronograma_convocatoria',
            'bitacora_cambios_catalogos',
            'geo_estados',
            'geo_municipios',
            'geo_ciudades',
            'geo_tipos_asentamiento',
            'estados',
            'municipios',
            'ciudades',
            'tipos_asentamiento',
        ];

        foreach ($vistasCompatibilidad as $v) {
            $count = DB::table($v)->count();
            $this->assertGreaterThanOrEqual(0, $count, "La vista de compatibilidad {$v} debe responder sin error.");
        }
    }

    #[Test]
    public function vistas_principales_de_consumo_responden_con_nuevas_relaciones_de_catalogo(): void
    {
        $planteles = DB::table('vw_planteles_medio_superior_detalle')->limit(5)->get();
        $this->assertCount(5, $planteles);
        $this->assertNotEmpty($planteles[0]->nombre_subsistema);
        $this->assertNotEmpty($planteles[0]->municipio);
        $this->assertNotEmpty($planteles[0]->estado);

        $preregistros = DB::table('vw_preregistros_detalle')->limit(5)->get();
        $this->assertGreaterThanOrEqual(1, count($preregistros));
        $this->assertNotEmpty($preregistros[0]->cve_categoria);
    }

    #[Test]
    public function sp_registrar_participante_reto_opera_con_catalogos_consolidados(): void
    {
        $curpTest = 'GOMP990101HNNXXX02';
        DB::statement("CALL sp_registrar_participante_reto(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, @p_folio)", [
            'CONV2027',
            $curpTest,
            'MARIA',
            'GOMEZ',
            'PEREZ',
            'maria.gomez.prueba@nortenayarit.tecnm.mx',
            '3119876543',
            '18DIT0001A',
            'MAT',
            'EQUIPO CATALAGO TEST',
            'ASESOR PRUEBA',
            '127.0.0.1'
        ]);

        $folio = DB::selectOne("SELECT @p_folio AS folio")->folio;
        $this->assertNotEmpty($folio);
        $this->assertMatchesRegularExpression('/^RI27-[2-9A-HJ-NP-Z]{4}$/', $folio);

        $registro = DB::table('vw_preregistros_detalle')->where('folio_preregistro', $folio)->first();
        $this->assertNotNull($registro);
        $this->assertSame('MARIA GOMEZ PEREZ', $registro->nombre_completo);
        $this->assertSame('MAT', $registro->cve_categoria);
    }
}
