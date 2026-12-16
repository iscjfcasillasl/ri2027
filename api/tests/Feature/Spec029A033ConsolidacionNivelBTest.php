<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Verificación integral de consolidación de Nivel B (Fases B1–B5 / SPEC-029..SPEC-033):
 * - Cero pérdida de datos en migración a entidades canónicas.
 * - Retiro efectivo de tablas/vistas/SPs/triggers redundantes.
 * - Cero vistas rotas en INFORMATION_SCHEMA.
 */
class Spec029A033ConsolidacionNivelBTest extends TestCase
{
    public function test_fase_b1_alias_retirados_y_vistas_hijas_en_cat_canonicos(): void
    {
        foreach (['areas_vocacionales', 'ejes_conocimiento', 'generos', 'subsistemas', 'tipos_test_psicometrico'] as $alias) {
            $this->assertFalse(Schema::hasTable($alias), "El alias B1 {$alias} no debe existir.");
        }

        foreach (['cat_areas_vocacionales', 'cat_ejes_conocimiento', 'cat_generos', 'cat_subsistemas', 'cat_tipos_test_psicometrico'] as $canon) {
            $this->assertTrue(Schema::hasTable($canon), "El catálogo canónico {$canon} debe existir.");
        }

        $this->assertGreaterThan(0, DB::table('vw_cat_ejes_conocimiento_activos')->count());
        $this->assertGreaterThan(0, DB::table('vw_cat_generos')->count());
    }

    public function test_fase_b2_publicaciones_y_medios_contacto_unificados_sin_perdida(): void
    {
        foreach (['noticias_comunicados', 'perfil_telefonos_contacto', 'perfil_redes_sociales', 'convocatoria_contacto'] as $legacy) {
            $this->assertFalse(Schema::hasTable($legacy), "La tabla duplicada B2 {$legacy} debe haberse retirado.");
        }

        // Publicaciones: 4 noticias legadas preservadas en pub_publicaciones y visibles en vw_noticias_comunicados_vigentes
        $visibles = DB::table('vw_noticias_comunicados_vigentes')->pluck('codigo_noticia')->all();
        foreach (['NOT-ACAD-2027-01', 'NOT-DIR-2027-01', 'NOT-PLAN-2027-01', 'NOT-VINC-2027-01'] as $cod) {
            $this->assertContains($cod, $visibles, "Falta noticia migrada {$cod} en vw_noticias_comunicados_vigentes.");
        }

        // Medios de contacto: canales unificados proyectan todas las vistas de compatibilidad
        $this->assertGreaterThanOrEqual(8, DB::table('plantel_medios_contacto')->where('clave_plantel', '18DIT0005W')->count());
        $this->assertGreaterThanOrEqual(1, DB::table('vw_perfil_telefonos_contacto')->where('clave_plantel', '18DIT0005W')->count());
        $this->assertGreaterThanOrEqual(4, DB::table('vw_perfil_redes_sociales')->where('clave_plantel', '18DIT0005W')->count());
        $this->assertNotNull(DB::table('vw_perfil_institucional_completo')->where('clave_plantel', '18DIT0005W')->first());
    }

    public function test_fase_b3_firmantes_unificados_y_linaje_documentos(): void
    {
        $this->assertFalse(Schema::hasTable('cat_firmante_autorizado'), 'cat_firmante_autorizado debe estar consolidada.');
        $this->assertGreaterThanOrEqual(4, DB::table('cat_autoridades_firmantes')->whereNull('deleted_at')->count());
        $this->assertSame(138, DB::table('documentos_expedidos')->count());

        $vinculadas = DB::table('doc_plantillas')->whereNotNull('codigo_plantilla_legado')->count();
        $this->assertGreaterThanOrEqual(4, $vinculadas, 'Las plantillas v3.4 deben conservar linaje hacia plantillas_reconocimientos.');
    }

    public function test_fase_b4_convocatorias_cronograma_estimulos_e_identidad_consolidados(): void
    {
        foreach (['cat_activos_institucionales', 'convocatoria_premio', 'convocatoria_hito'] as $tablaRetirada) {
            $this->assertFalse(Schema::hasTable($tablaRetirada), "La tabla B4 {$tablaRetirada} debe haberse retirado.");
        }

        $cronoIsView = DB::selectOne("
            SELECT TABLE_TYPE
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'cronograma_convocatoria'
        ");
        $this->assertSame('VIEW', $cronoIsView?->TABLE_TYPE, 'cronograma_convocatoria debe operar como vista de compatibilidad.');

        $identIsView = DB::selectOne("
            SELECT TABLE_TYPE
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'identidad_institucional'
        ");
        $this->assertSame('VIEW', $identIsView?->TABLE_TYPE, 'identidad_institucional debe proyectarse como vista dinámica.');

        $this->assertGreaterThanOrEqual(6, DB::table('convocatoria_cronograma')->where('codigo_convocatoria', 'CONV2027')->count());
        $this->assertGreaterThanOrEqual(6, DB::table('estimulos_convocatoria')->where('codigo_convocatoria', 'CONV2027')->count());
        $this->assertGreaterThanOrEqual(4, DB::table('vw_convocatoria_hitos_vigentes')->count());
    }

    public function test_fase_b5_microjuego_catalogo_y_wrappers_legacy_retirados_sin_vistas_rotas(): void
    {
        $this->assertFalse(Schema::hasTable('microjuego_catalogo'), 'microjuego_catalogo debe haberse consolidado.');
        $this->assertSame(5, DB::table('mi_l2_catalogo_microjuegos')->whereNotNull('esquema_visual_json')->count());

        $legacySps = DB::select("
            SELECT ROUTINE_NAME
            FROM INFORMATION_SCHEMA.ROUTINES
            WHERE ROUTINE_SCHEMA = DATABASE()
              AND (ROUTINE_NAME LIKE '%\\_legacy%' OR ROUTINE_NAME = 'sp_auditar_cobertura_banco')
        ");
        $this->assertCount(0, $legacySps, 'No deben permanecer SPs legacy o huérfanos.');

        $vistas = DB::select("
            SELECT TABLE_NAME
            FROM INFORMATION_SCHEMA.TABLES
            WHERE TABLE_SCHEMA = DATABASE() AND TABLE_TYPE = 'VIEW'
        ");
        foreach ($vistas as $v) {
            DB::select("SELECT 1 FROM `{$v->TABLE_NAME}` LIMIT 0");
        }
        $this->assertGreaterThan(150, count($vistas));
    }
}
