<?php

namespace Tests\Feature;

use App\Domains\Publicaciones\Services\PublicacionComboService;
use App\Domains\Publicaciones\Services\PublicationContentValidator;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec021Y022PublicacionesMarcoSlugYReportesEjecutivosTest extends TestCase
{
    private function obtenerSuperAdmin(): User
    {
        $user = User::where('codigo_rol', 'SUPER_ADMIN')->first()
            ?? User::where('codigo_rol', 'ADM')->first()
            ?? User::first();
        $this->assertNotNull($user);

        return $user;
    }

    public function test_spec021_marco_oficial_slug_portada_default_y_galeria_libre(): void
    {
        $this->assertFileExists(public_path('images/marcos/marco_oficial_publicacion.svg'));

        /** @var PublicacionComboService $pubSrv */
        $pubSrv = app(PublicacionComboService::class);
        $portadaDef = $pubSrv->resolverPortadaPorDefectoEvento();
        $this->assertNotEmpty($portadaDef);

        /** @var PublicationContentValidator $val */
        $val = app(PublicationContentValidator::class);
        $san = $val->validarYSanitizarContenido([
            'meta' => [
                'slug' => 'gran-final-reto-iguana-2027',
                'portada_url' => '/images/logos/logo-reto-iguana.png',
                'aplicar_marco_oficial' => true,
            ],
            'bloques' => [
                ['id' => 'h1', 'tipo' => 'ENCABEZADO', 'nivel' => 'h2', 'texto' => 'Crónica de la Jornada'],
                ['id' => 'p1', 'tipo' => 'PARRAFO', 'html' => '<p>Texto oficial.</p>'],
                ['id' => 'i1', 'tipo' => 'IMAGEN_MARCO', 'url' => '/images/logos/logo-reto-iguana.png', 'alineacion' => 'left', 'escala_pct' => 50, 'aplicar_marco' => true, 'leyenda' => 'Foto 1'],
                ['id' => 'i2', 'tipo' => 'IMAGEN_MARCO', 'url' => '/images/logos/logo_itnn.png', 'alineacion' => 'full', 'escala_pct' => 100, 'aplicar_marco' => true, 'leyenda' => 'Foto 2'],
            ],
        ]);

        $this->assertSame('1.2', $san['schema_version']);
        $this->assertSame('gran-final-reto-iguana-2027', $san['meta']['slug']);
        $this->assertTrue($san['meta']['aplicar_marco_oficial']);
        $this->assertCount(4, $san['bloques']);
        $this->assertSame('left', $san['bloques'][2]['alineacion']);
        $this->assertSame('full', $san['bloques'][3]['alineacion']);

        $admin = $this->obtenerSuperAdmin();
        $html = view('dashboard.modulos.seccion_publicaciones_combo', ['user' => $admin])->render();
        $this->assertStringContainsString('pubSlug', $html);
        $this->assertStringContainsString('pubPortadaMarcoOverlay', $html);
        $this->assertStringContainsString('pubGaleriaFile', $html);
    }

    public function test_spec022_analitica_aisla_sandbox_y_reportes_ejecutivos_exportan_en_csv(): void
    {
        $resumen = DB::table('vw_analitica_institucional_resumen')->first();
        $this->assertNotNull($resumen);
        $realIns = (int) DB::table('vw_reporte_integridad_datos_requisitos')
            ->where('codigo_requisito', 'INSCRIPCIONES_ALUMNOS')
            ->value('total_real');
        $this->assertSame($realIns, (int) $resumen->total_inscripciones_reales, 'vw_analitica_institucional_resumen debe coincidir exactamente con es_sandbox = 0.');

        $requisitos = DB::table('vw_reporte_integridad_datos_requisitos')->get();
        $this->assertCount(8, $requisitos);

        $admin = $this->obtenerSuperAdmin();

        // Verificar que modulo=reportes ya renderiza la vista de Reportes Ejecutivos (no placeholder huérfano)
        $htmlRep = view('dashboard.modulos.seccion_reportes_ejecutivos', ['user' => $admin])->render();
        $this->assertStringContainsString('moduloReportesEjecutivosV2', $htmlRep);
        $this->assertStringContainsString('Verificación de Información Requisitada', $htmlRep);

        // Verificar exportación CSV de los 4 nuevos reportes ejecutivos
        foreach (['participacion-plantel', 'avance-evaluaciones', 'emision-documentos', 'integridad-datos'] as $mod) {
            $resp = $this->actingAs($admin)->get("/dashboard/exportar/{$mod}?formato=csv");
            $resp->assertStatus(200);
        }
    }
}
