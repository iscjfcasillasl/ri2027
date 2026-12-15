<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Services\Planteles\CoordinadorPlantelService;
use Illuminate\Support\Facades\File;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Tests\TestCase;

/**
 * Suite integral PLA-148:
 * 1. Prohibición absoluta de exponer nombres de vistas/SPs/triggers en toda la UI Blade.
 * 2. Barras de progreso reales (0 = 0%, cero relleno artificial).
 * 3. Exclusión de planteles de prueba/demo en selección e inscripción al evento vigente.
 * 4. Estándar oficial de modales (3 tabs + logotipo sin marco en Plantel EMS, homologado en Coordinadores/Alumnos/Docentes).
 * 5. Validación previa estricta de CURP RENAPO en Coordinadores + componente SEPOMEX unificado predeterminado.
 */
class Pla148CeroEstructurasBdProgresoRealExclusionTestModalesSepomexTest extends TestCase
{
    public function test_cero_nombres_de_vistas_o_sps_expuestos_en_html_de_vistas_blade(): void
    {
        $viewsDir = resource_path('views');
        $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($viewsDir));
        $violaciones = [];

        foreach ($it as $file) {
            if (! $file->isFile() || ! str_ends_with($file->getFilename(), '.blade.php')) {
                continue;
            }
            $raw = (string) file_get_contents($file->getPathname());
            // Retirar bloques @php...@endphp y comentarios Blade {{--...--}} que no llegan al navegador
            $sinPhp = (string) preg_replace('/@php\b.*?@endphp/s', '', $raw);
            $sinPhp = (string) preg_replace('/\{\{--.*?--\}\}/s', '', $sinPhp);
            // Retirar expresiones PHP inline tipo DB::table('vw_...')
            $sinPhp = (string) preg_replace('/DB::(?:table|select|statement)\([^\)]+\)/', '', $sinPhp);

            if (preg_match('/\b(?:vw_[a-z0-9_]+|sp_[a-z0-9_]+|trg_[a-z0-9_]+|vista_[a-z0-9_]+)\b/i', $sinPhp, $m) === 1) {
                $rel = str_replace($viewsDir . DIRECTORY_SEPARATOR, '', $file->getPathname());
                $violaciones[] = "{$rel} ({$m[0]})";
            }
        }

        $this->assertSame([], $violaciones, 'Se expusieron estructuras internas de BD en vistas Blade: ' . implode(', ', $violaciones));
    }

    public function test_barras_de_progreso_muestran_cero_real_sin_minimo_artificial(): void
    {
        $dashBlade = File::get(resource_path('views/dashboard/modulos/seccion_dashboard.blade.php'));
        $this->assertStringNotContainsString('max(4,', $dashBlade);
        $this->assertStringContainsString('$inscSub > 0 ?', $dashBlade);
        $this->assertStringContainsString('$promEje > 0 ?', $dashBlade);

        $dashJs = File::get(public_path('js/modulos/dashboard-inicio.js'));
        $this->assertStringNotContainsString('Math.max(4,', $dashJs);
        $this->assertStringContainsString('insc > 0 ?', $dashJs);
        $this->assertStringContainsString('promVal > 0 ?', $dashJs);

        $deptosBlade = File::get(resource_path('views/dashboard/modulos/seccion_departamentos_itnn.blade.php'));
        $this->assertStringNotContainsString('max(2,', $deptosBlade);
    }

    public function test_planteles_test_y_demo_excluidos_de_disponibles_y_bloqueados_en_inscripcion(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin);

        // 1. Disponibles para Nayarit / Tuxpan no debe incluir TEST_GEO_03, TEST_COMPL_02, TEST_INCOMPL_01 ni DEMO%
        $respDisp = $this->actingAs($admin, 'web')
            ->getJson('/dashboard/planteles-ems/disponibles?estado=Nayarit&municipio=Tuxpan&limite=30');
        $respDisp->assertOk();
        $claves = collect($respDisp->json('data'))->pluck('clave_plantel')->all();
        foreach ($claves as $cve) {
            $u = strtoupper((string) $cve);
            $this->assertFalse(str_starts_with($u, 'TEST'), "No debe listarse plantel de prueba: {$u}");
            $this->assertFalse(str_starts_with($u, 'DEMO'), "No debe listarse plantel demo: {$u}");
            $this->assertFalse(str_starts_with($u, '18DEMO'), "No debe listarse plantel 18DEMO: {$u}");
        }

        // 2. Intentar inscribir un plantel TEST_ debe rechazarse con 422
        $this->actingAs($admin, 'web')
            ->postJson('/dashboard/planteles-ems/inscribir-participante', [
                'clave_plantel' => 'TEST_GEO_03',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($admin, 'web')
            ->postJson('/dashboard/planteles-ems/TEST_COMPL_02/inscribir-convocatoria')
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        $this->actingAs($admin, 'web')
            ->postJson('/institucional/convocatorias/inscribir-plantel', [
                'codigo_convocatoria' => 'CONV2027',
                'clave_plantel'       => 'TEST_INCOMPL_01',
            ])
            ->assertStatus(422)
            ->assertJson(['success' => false]);
    }

    public function test_modal_plantel_ems_tiene_3_pestanas_y_logotipo_sin_marco_y_es_estandar_global(): void
    {
        $emsBlade = File::get(resource_path('views/dashboard/modulos/seccion_directorio_ems.blade.php'));
        $this->assertStringContainsString('id="tabWizardBtnPaso1"', $emsBlade);
        $this->assertStringContainsString('id="tabWizardBtnPaso2"', $emsBlade);
        $this->assertStringContainsString('id="tabWizardBtnPaso3"', $emsBlade);
        $this->assertStringContainsString('id="pasoWizardDomicilioPlantel"', $emsBlade);
        $this->assertStringContainsString('Localización y Domicilio', $emsBlade);
        // Logotipo sin marco punteado y sin aceptar SVG
        $this->assertStringNotContainsString('border-2 border-dashed border-slate-300 bg-white', $emsBlade);
        $this->assertStringNotContainsString('image/svg+xml', $emsBlade);

        // Estándar de modales aplicado a Coordinadores, Alumnos y Docentes
        $coordBlade = File::get(resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'));
        $alumBlade = File::get(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $docBlade = File::get(resource_path('views/dashboard/modulos/seccion_docentes_plantel.blade.php'));
        $this->assertStringContainsString('ri-modal-shell', $coordBlade);
        $this->assertStringContainsString('ri-modal-shell', $alumBlade);
        $this->assertStringContainsString('ri-modal-shell', $docBlade);
    }

    public function test_componente_sepomex_unificado_es_predeterminado_en_todas_las_entidades_con_domicilio(): void
    {
        $this->assertFileExists(resource_path('views/components/buscador-domicilio-sepomex.blade.php'));
        $this->assertFileExists(public_path('js/core/sepomex-unificado.js'));

        $vistasConDomicilio = [
            resource_path('views/dashboard/modulos/seccion_coordinadores.blade.php'),
            resource_path('views/dashboard/modulos/seccion_perfil.blade.php'),
            resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'),
            resource_path('views/dashboard/modulos/seccion_docentes_plantel.blade.php'),
        ];

        foreach ($vistasConDomicilio as $ruta) {
            $contenido = File::get($ruta);
            $this->assertStringContainsString(
                '<x-buscador-domicilio-sepomex',
                $contenido,
                "La vista {$ruta} debe usar el componente unificado <x-buscador-domicilio-sepomex>."
            );
        }

        // En seccion_alumnos debe aparecer tanto en Editar como en Registrar (2 instancias)
        $alumBlade = File::get(resource_path('views/dashboard/modulos/seccion_alumnos.blade.php'));
        $this->assertSame(2, substr_count($alumBlade, '<x-buscador-domicilio-sepomex'));
    }

    public function test_prevalidacion_estricta_de_curp_en_coordinadores_antes_de_errores(): void
    {
        $service = app(CoordinadorPlantelService::class);
        $this->assertNull($service->validarCurpRenapoEstricta('CALF791229HNTSML00'));
        $this->assertNotNull($service->validarCurpRenapoEstricta('ABCD990230HNTXYZ01'), 'Debe rechazar 30 de febrero.');
        $this->assertNotNull($service->validarCurpRenapoEstricta('ABCD900101HZZXYZ01'), 'Debe rechazar entidad ZZ inexistente.');
        $this->assertNotNull($service->validarCurpRenapoEstricta('CORTO123'), 'Debe rechazar longitud distinta de 18.');

        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->first();
        $this->assertNotNull($admin);

        // Consulta HTTP con fecha inválida en CURP -> 422 inmediato antes de llegar a BD
        $this->actingAs($admin, 'web')
            ->getJson('/dashboard/coordinadores/consultar-curp?curp=ABCD990230HNTXYZ01')
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Consulta HTTP con entidad inválida -> 422 inmediato
        $this->actingAs($admin, 'web')
            ->getJson('/dashboard/coordinadores/consultar-curp?curp=ABCD900101HZZXYZ01')
            ->assertStatus(422)
            ->assertJson(['success' => false]);

        // Verificar que coordinadores.js valida localmente y bloquea avance ante CURP inválida/alumno
        $coordJs = File::get(public_path('js/modulos/coordinadores.js'));
        $this->assertStringContainsString('validarCurpRenapoLocal(', $coordJs);
        $this->assertStringContainsString('actualizarBotonesPorEstadoCurp()', $coordJs);
        $this->assertStringContainsString('SepomexUnificado', $coordJs);
    }
}
