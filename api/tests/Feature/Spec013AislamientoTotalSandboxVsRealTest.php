<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Services\SandboxGuardService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Suite integral SPEC-013 — Aislamiento Total Sandbox vs. Operación Real:
 * - Columna `es_sandbox` presente en las 11 entidades nucleares/transaccionales.
 * - Convocatoria `CONV-SANDBOX-2027` (`es_sandbox = 1`).
 * - Plantel oficial `18DCT0100F` liberado (`es_sandbox = 0`, visible en `vw_planteles_activos`).
 * - 7 planteles `18DEMO*` aislados (`es_sandbox = 1`, 0 en `vw_planteles_activos`, presentes en `vw_planteles_sandbox` y requisitados).
 * - Cero contaminación `DEMO*` en `vw_ranking_global_vigente` y `vw_inscripciones_aspirantes`.
 * - `SandboxGuardService` desacoplado de `18DCT0100F` y sin falso positivo en `@retoiguana.mx`.
 */
class Spec013AislamientoTotalSandboxVsRealTest extends TestCase
{
    public function test_columna_es_sandbox_existe_en_entidades_nucleares_y_convocatoria_sandbox_creada(): void
    {
        $tablas = [
            'planteles_medio_superior',
            'cat_subsistemas',
            'personas',
            'cuentas_acceso',
            'inscripciones',
            'examenes_hechos',
            'reactivos',
            'documentos_expedidos',
            'ranking_snapshots',
            'mi_l1_sesiones_vocacionales',
            'mi_l2_sesiones_cognitivas',
        ];

        foreach ($tablas as $tabla) {
            $existe = DB::selectOne(
                'SELECT COUNT(*) AS total FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = "es_sandbox"',
                [$tabla]
            );
            $this->assertGreaterThan(0, (int) ($existe->total ?? 0), "Falta columna es_sandbox en {$tabla}.");
        }

        $convSbx = DB::table('convocatorias')->where('codigo_convocatoria', 'CONV-SANDBOX-2027')->first();
        $this->assertNotNull($convSbx);
        $this->assertSame(1, (int) $convSbx->es_sandbox);
    }

    public function test_vistas_operativas_no_filtran_datos_sandbox_y_18dct0100f_esta_liberado(): void
    {
        // 18DCT0100F debe ser plantel real (es_sandbox = 0)
        $this->assertTrue(
            DB::table('vw_planteles_activos')->where('clave_plantel', '18DCT0100F')->exists(),
            'El plantel real 18DCT0100F debe estar disponible en operación real.'
        );

        // Ningún plantel 18DEMO* o TEST_* debe aparecer en vw_planteles_activos
        $contaminadosActivos = DB::table('vw_planteles_activos')
            ->where(function ($q) {
                $q->where('clave_plantel', 'like', '18DEMO%')
                  ->orWhere('clave_plantel', 'like', 'TEST_%')
                  ->orWhere('clave_plantel', 'like', '18TST%');
            })
            ->count();
        $this->assertSame(0, $contaminadosActivos);

        // Los 7 planteles 18DEMO* deben estar en vw_planteles_sandbox
        $demoSandbox = DB::table('vw_planteles_sandbox')->where('clave_plantel', 'like', '18DEMO%')->count();
        $this->assertGreaterThanOrEqual(7, $demoSandbox);

        // Cero DEMO* en vw_ranking_global_vigente y vw_inscripciones_aspirantes
        $demoEnRanking = DB::table('vw_ranking_global_vigente')->where('participante_curp', 'like', 'DEMO%')->count();
        $this->assertSame(0, $demoEnRanking, 'El ranking oficial vigente no debe contener cuentas DEMO*.');

        $demoEnInscripciones = DB::table('vw_inscripciones_aspirantes')->where('curp_alumno', 'like', 'DEMO%')->count();
        $this->assertSame(0, $demoEnInscripciones, 'vw_inscripciones_aspirantes no debe contener cuentas DEMO*.');
    }

    public function test_datos_demo_requisitados_y_sandbox_guard_desacoplado(): void
    {
        $demoSinDomicilio = DB::table('personas')
            ->where('curp', 'like', 'DEMO%')
            ->where(function ($q) {
                $q->whereNull('id_asentamiento')->orWhereNull('calle');
            })
            ->count();
        $this->assertSame(0, $demoSinDomicilio, 'Todas las personas DEMO* deben tener domicilio requisitado.');

        $demoSinRolActivo = DB::table('cuentas_acceso')
            ->where('curp', 'like', 'DEMO%')
            ->whereNull('rol_activo')
            ->count();
        $this->assertSame(0, $demoSinRolActivo, 'Todas las cuentas DEMO* deben tener rol_activo asignado.');

        $this->assertSame('18DEMO0001D', SandboxGuardService::PLANTEL_DEMO_PRINCIPAL);
        $guard = new SandboxGuardService();
        $this->assertFalse($guard->esCorreoDemo('direccion@retoiguana.mx'), 'Correos reales @retoiguana.mx no deben clasificarse como demo.');
        $this->assertTrue($guard->esCorreoDemo('demo.director@retoiguana.mx'));
        $this->assertTrue($guard->esCorreoDemo('plantel@sandbox.retoiguana.mx'));
    }
}
