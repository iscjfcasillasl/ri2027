<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Http\Controllers\PsicometricoEstudianteController;
use App\Models\Examen;
use App\Models\User;
use App\Services\ExamenCronometradoService;
use DomainException;
use Illuminate\Support\Facades\DB;
use ReflectionMethod;
use Tests\TestCase;

final class Spec036PlantillasPdfExamenEvidenciaYTestsUxTest extends TestCase
{
    public function test_carta_oficial_aceptacion_usa_plantilla_activa_studio_v34_en_una_sola_hoja_sin_fondo_inventado(): void
    {
        $ctrl = app(PsicometricoEstudianteController::class);
        $ref = new ReflectionMethod($ctrl, 'prepararDocumentoPdf');
        $ref->setAccessible(true);

        $user = User::where('curp', 'DEMO010101HNNSAL01')->first();
        $this->assertNotNull($user);

        $res = $ref->invoke($ctrl, 'ITNN-2027-ACPT-8E8C07BA', $user);
        $bytes = (string) ($res['pdfBytes'] ?? '');

        $this->assertTrue(str_starts_with($bytes, '%PDF-'));
        $this->assertSame('01JPLT34CARTAACEPTAC10N007', $res['datos']['plantilla_v34_id'] ?? '');
        $this->assertSame('', $res['datos']['fondoPlantillaBase64'] ?? '');
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b(?!s)/', $bytes));
    }

    public function test_reconocimiento_participacion_renderiza_en_una_sola_hoja_con_studio_v34(): void
    {
        $ctrl = app(PsicometricoEstudianteController::class);
        $ref = new ReflectionMethod($ctrl, 'prepararDocumentoPdf');
        $ref->setAccessible(true);

        $docExistente = DB::table('vw_documentos_expedidos_detalle')
            ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
            ->orderByDesc('fecha_expedicion')
            ->first();
        $this->assertNotNull($docExistente);

        $res = $ref->invoke($ctrl, (string) $docExistente->folio_documento, null);
        $bytes = (string) ($res['pdfBytes'] ?? '');

        $this->assertTrue(str_starts_with($bytes, '%PDF-'));
        $this->assertSame('01JPLT34REC0PART1C1PANT001', $res['datos']['plantilla_v34_id'] ?? '');
        $this->assertSame(1, preg_match_all('/\/Type\s*\/Page\b(?!s)/', $bytes));
    }

    public function test_examen_bloquea_cierre_manual_si_faltan_evidencias_obligatorias(): void
    {
        $folio = 'EX-SIM-DEMO-01';
        $estadoOriginal = DB::table('vw_examenes_asignados')->where('folio_examen', $folio)->value('codigo_estado');

        Examen::where('folio_examen', $folio)->update([
            'codigo_estado'      => 'INIC',
            'fecha_inicio'       => now(),
            'fecha_finalizacion' => null,
        ]);

        DB::table('respuestas_alumnos')
            ->where('folio_examen', $folio)
            ->where('clave_reactivo', 'READEM03')
            ->update(['ruta_evidencia_imagen' => null, 'hash_sha256_evidencia' => null]);

        try {
            $srv = app(ExamenCronometradoService::class);
            $sesion = $srv->obtenerOSincronizarSesion($folio, false);

            $this->assertGreaterThanOrEqual(1, (int) ($sesion['resumen_evidencias']['requeridas'] ?? 0));
            $this->assertContains('READEM03', $sesion['resumen_evidencias']['pendientes_claves'] ?? []);

            $lanzoBloqueo = false;
            try {
                $srv->finalizarExamen($folio, false);
            } catch (DomainException $e) {
                $lanzoBloqueo = str_contains($e->getMessage(), 'evidencia obligatoria');
            }
            $this->assertTrue($lanzoBloqueo, 'Debe bloquearse el cierre manual cuando falta evidencia obligatoria.');

            // Adjuntar evidencia sellada vía SP y verificar que desaparece de pendientes
            $srv->guardarEvidencia($folio, 'READEM03', 'evidencias_examen/spec036_test.png', str_repeat('a', 64));
            $sesionDespues = $srv->obtenerOSincronizarSesion($folio, false);
            $this->assertNotContains('READEM03', $sesionDespues['resumen_evidencias']['pendientes_claves'] ?? []);
        } finally {
            DB::table('respuestas_alumnos')
                ->where('folio_examen', $folio)
                ->where('clave_reactivo', 'READEM03')
                ->update(['ruta_evidencia_imagen' => null, 'hash_sha256_evidencia' => null]);
            Examen::where('folio_examen', $folio)->update([
                'codigo_estado' => $estadoOriginal ?: 'PROG',
            ]);
        }
    }

    public function test_examenes_sandbox_ex_sbx_son_monoeje_y_tienen_evidencia_selectiva(): void
    {
        $filas = DB::select("
            SELECT e.folio_examen, e.codigo_eje, COUNT(er.clave_reactivo) AS total_er,
                   SUM(CASE WHEN a.codigo_eje = e.codigo_eje THEN 1 ELSE 0 END) AS mismo_eje,
                   SUM(CASE WHEN r.requiere_evidencia = 1 AND a.codigo_eje = e.codigo_eje THEN 1 ELSE 0 END) AS con_evi
            FROM vw_examenes_asignados e
            LEFT JOIN examenes_reactivos er ON er.folio_examen = e.folio_examen
            LEFT JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
            LEFT JOIN vw_cat_asignaturas a ON a.codigo_asignatura = r.codigo_asignatura
            WHERE e.folio_examen LIKE 'EX-SBX-%'
            GROUP BY e.folio_examen, e.codigo_eje
        ");

        $this->assertGreaterThanOrEqual(14, count($filas));
        foreach ($filas as $f) {
            $this->assertSame(5, (int) $f->total_er, "Examen {$f->folio_examen} debe tener 5 reactivos.");
            $this->assertSame(5, (int) $f->mismo_eje, "Examen {$f->folio_examen} debe ser 100 % monoeje ({$f->codigo_eje}).");
            $this->assertGreaterThanOrEqual(1, (int) $f->con_evi, "Examen {$f->folio_examen} debe incluir al menos 1 reactivo con evidencia.");
        }
    }

    public function test_bd_soporta_imagenes_y_autoguardado_reanudacion_en_ambos_tests(): void
    {
        $colsRea = collect(DB::select('SHOW COLUMNS FROM reactivos_psicometricos'))->pluck('Field')->all();
        $colsEval = collect(DB::select('SHOW COLUMNS FROM evaluaciones_aspirantes'))->pluck('Field')->all();

        $this->assertContains('ruta_imagen', $colsRea);
        $this->assertContains('texto_alt_imagen', $colsRea);
        $this->assertContains('ultimo_reactivo_clave', $colsEval);
        $this->assertContains('updated_at', $colsEval);

        $spExiste = DB::selectOne("
            SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES
            WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_NAME = 'sp_actualizar_imagen_reactivo_psicometrico'
        ");
        $this->assertNotNull($spExiste);
    }

    public function test_tests_vocacional_y_razonamiento_tienen_4_expresiones_teki_una_paloma_ancho_completo_y_csp(): void
    {
        foreach (['a', 'b', 'c', 'd'] as $letra) {
            $this->assertFileExists(public_path("images/teki/teki-likert-{$letra}.webp"));
        }

        $vocBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $iqBlade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_test_iq.blade.php'));
        $css = (string) file_get_contents(public_path('css/theme-default.css'));

        $this->assertStringContainsString('teki-likert-a.webp', $vocBlade);
        $this->assertStringContainsString('teki-likert-b.webp', $vocBlade);
        $this->assertStringContainsString('teki-likert-c.webp', $vocBlade);
        $this->assertStringContainsString('teki-likert-d.webp', $vocBlade);
        $this->assertStringContainsString('Nada que ver conmigo', $vocBlade);
        $this->assertStringContainsString('Mmm, no mucho', $vocBlade);
        $this->assertStringContainsString('Sí me late', $vocBlade);
        $this->assertStringContainsString('¡Totalmente yo!', $vocBlade);
        $this->assertStringContainsString('ri-opt-check', $vocBlade);
        $this->assertStringContainsString('indiceInicial', $vocBlade);
        $this->assertStringNotContainsString('voc-check-icon', $vocBlade);
        $this->assertStringNotContainsString('max-w-4xl', $vocBlade);

        $this->assertStringContainsString('ri-opt-check', $iqBlade);
        $this->assertStringContainsString('indiceInicial', $iqBlade);
        $this->assertStringContainsString('test-iq.js', $iqBlade);
        $this->assertStringNotContainsString('onclick=', $iqBlade);
        $this->assertStringNotContainsString('onchange=', $iqBlade);
        $this->assertStringNotContainsString('style=', $iqBlade);
        $this->assertStringNotContainsString('max-w-4xl', $iqBlade);
        $this->assertStringNotContainsString('<script>', $iqBlade);

        $this->assertStringContainsString('.ri-opt-check', $css);
        $this->assertStringContainsString('.is-selected .ri-opt-check', $css);
    }
}
