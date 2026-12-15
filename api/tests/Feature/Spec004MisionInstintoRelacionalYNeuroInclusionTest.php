<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Suite integral SPEC-004:
 * - Cumplimiento relacional estricto `mi_l1_*` y `mi_l2_*` (cero id/pk/uid, cero AUTO_INCREMENT,
 *   cero ENUM, claves naturales/compuestas, snapshots históricos y vistas/SPs CQRS).
 * - Cumplimiento neuro-inclusivo UX (Viewport Lock, cero n/N, cero %, cero cronómetros visibles,
 *   cero etiquetas clínicas, Modo Dislexia y Audio-Lectura TTS).
 */
class Spec004MisionInstintoRelacionalYNeuroInclusionTest extends TestCase
{
    public function test_esquema_mi_l1_y_mi_l2_cumple_reglas_estrictas_de_bd(): void
    {
        $tablasEsperadas = [
            'mi_l1_cat_dimensiones_riasec',
            'mi_l1_cat_estados_sesion',
            'mi_l1_sesiones_vocacionales',
            'mi_l1_respuestas_vocacionales',
            'mi_l2_cat_dominios_cognitivos',
            'mi_l2_catalogo_microjuegos',
            'mi_l2_sesiones_cognitivas',
            'mi_l2_intentos_microjuego',
        ];

        $tablasReales = collect(DB::select(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.TABLES
             WHERE TABLE_SCHEMA = DATABASE() AND (TABLE_NAME LIKE 'mi_l1_%' OR TABLE_NAME LIKE 'mi_l2_%')"
        ))->pluck('TABLE_NAME')->all();

        foreach ($tablasEsperadas as $tabla) {
            $this->assertContains($tabla, $tablasReales, "Falta la tabla obligatoria {$tabla}.");
            $this->assertLessThanOrEqual(64, strlen($tabla));
        }

        // Verificar 0 columnas id/pk/uid, 0 AUTO_INCREMENT y 0 ENUM en todo mi_l1_* / mi_l2_*
        $columnas = DB::select(
            "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, EXTRA
             FROM INFORMATION_SCHEMA.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE()
               AND (TABLE_NAME LIKE 'mi_l1_%' OR TABLE_NAME LIKE 'mi_l2_%')"
        );

        $this->assertNotEmpty($columnas);
        foreach ($columnas as $col) {
            $this->assertNotContains(
                strtolower((string) $col->COLUMN_NAME),
                ['id', 'pk', 'uid'],
                "Columna prohibida {$col->TABLE_NAME}.{$col->COLUMN_NAME}."
            );
            $this->assertNotSame('enum', strtolower((string) $col->DATA_TYPE), "ENUM prohibido en {$col->TABLE_NAME}.{$col->COLUMN_NAME}.");
            $this->assertStringNotContainsString('auto_increment', strtolower((string) $col->EXTRA), "AUTO_INCREMENT prohibido en {$col->TABLE_NAME}.{$col->COLUMN_NAME}.");
            $this->assertLessThanOrEqual(64, strlen((string) $col->COLUMN_NAME));
        }

        // Verificar vistas y SPs
        $vistas = collect(DB::select(
            "SELECT TABLE_NAME FROM INFORMATION_SCHEMA.VIEWS
             WHERE TABLE_SCHEMA = DATABASE() AND (TABLE_NAME LIKE 'vw_mi_l1_%' OR TABLE_NAME LIKE 'vw_mi_l2_%')"
        ))->pluck('TABLE_NAME')->all();

        $this->assertContains('vw_mi_l1_sesiones_resumen', $vistas);
        $this->assertContains('vw_mi_l2_sesiones_resumen', $vistas);
        $this->assertContains('vw_mi_l2_microjuegos_activos', $vistas);

        $sps = collect(DB::select(
            "SELECT ROUTINE_NAME FROM INFORMATION_SCHEMA.ROUTINES
             WHERE ROUTINE_SCHEMA = DATABASE() AND ROUTINE_TYPE = 'PROCEDURE'
               AND (ROUTINE_NAME LIKE 'sp_mi_l1_%' OR ROUTINE_NAME LIKE 'sp_mi_l2_%')"
        ))->pluck('ROUTINE_NAME')->all();

        $this->assertContains('sp_mi_l1_iniciar_sesion', $sps);
        $this->assertContains('sp_mi_l2_iniciar_sesion', $sps);
        $this->assertContains('sp_mi_l2_registrar_intento_microjuego', $sps);
    }

    public function test_sps_mi_l1_y_mi_l2_persisten_snapshots_historicos_y_preferencias_neuro_inclusivas(): void
    {
        $persona = DB::table('vw_personas_identidad')->first();
        $this->assertNotNull($persona, 'Debe existir al menos una persona en BD para la prueba de integración.');
        $curp = (string) $persona->curp;

        $plantel = DB::table('vw_planteles_medio_superior_detalle')->first();
        $clavePlantel = $plantel ? (string) $plantel->clave_plantel : null;
        $cveSubsistema = $plantel ? (string) ($plantel->cve_subsistema ?? $plantel->codigo_subsistema ?? '') : null;
        if ($cveSubsistema === '') {
            $cveSubsistema = null;
        }

        $folioL1 = (string) Str::ulid();
        $folioL2 = (string) Str::ulid();

        DB::beginTransaction();
        try {
            $resL1 = DB::select('CALL sp_mi_l1_iniciar_sesion(?, ?, ?, ?, ?, ?, ?)', [
                $folioL1,
                $curp,
                $clavePlantel,
                $cveSubsistema,
                '2026-2027',
                1,
                1,
            ]);
            $this->assertCount(1, $resL1);
            $this->assertSame($folioL1, (string) $resL1[0]->folio_sesion_l1);
            $this->assertSame('2026-2027', (string) $resL1[0]->clave_generacion_escolar);
            $this->assertSame(1, (int) $resL1[0]->modo_dislexia_activo);
            $this->assertSame(1, (int) $resL1[0]->audio_tts_activo);

            $resL2 = DB::select('CALL sp_mi_l2_iniciar_sesion(?, ?, ?, ?, ?, ?, ?)', [
                $folioL2,
                $curp,
                $clavePlantel,
                $cveSubsistema,
                '2026-2027',
                1,
                0,
            ]);
            $this->assertCount(1, $resL2);
            $this->assertSame($folioL2, (string) $resL2[0]->folio_sesion_l2);

            $microjuego = DB::table('vw_mi_l2_microjuegos_activos')->first();
            $this->assertNotNull($microjuego);

            DB::statement('CALL sp_mi_l2_registrar_intento_microjuego(?, ?, ?, ?, ?, ?)', [
                $folioL2,
                (string) $microjuego->codigo_microjuego,
                1,
                845,
                0.9250,
                1,
            ]);

            $resumenL2 = DB::table('vw_mi_l2_sesiones_resumen')->where('folio_sesion_l2', $folioL2)->first();
            $this->assertNotNull($resumenL2);
            $this->assertSame('2026-2027', (string) $resumenL2->clave_generacion_escolar);
        } finally {
            DB::rollBack();
        }
    }

    public function test_ux_mision_instinto_cumple_neuro_inclusion_cero_contadores_relojes_y_etiquetas_clinicas(): void
    {
        $engineJs = File::get(public_path('js/mision-instinto/engine.js'));
        $this->assertStringNotContainsString('Nivel ${s.nivel}/15', $engineJs);
        $this->assertStringNotContainsString('Ronda ${this.rondaNumero}/5', $engineJs);
        $this->assertStringNotContainsString('Tiempo: ${Math.ceil(', $engineJs);
        $this->assertStringNotContainsString('Precisión ${s.precision}%', $engineJs);
        $this->assertStringNotContainsString('Tiempo: ${s.tiempoTotalMs}', $engineJs);

        $neuroJs = File::get(public_path('js/mision-instinto/neuro-inclusion.js'));
        $this->assertStringContainsString('speechSynthesis', $neuroJs);
        $this->assertStringContainsString('mi-modo-dislexia', $neuroJs);
        $this->assertStringContainsString('h-dvh', $neuroJs);
        $this->assertStringContainsString('w-screen', $neuroJs);
        $this->assertStringContainsString('overflow-hidden', $neuroJs);
        $this->assertStringNotContainsString('.innerHTML', $neuroJs);
        $this->assertStringNotContainsString('onclick=', $neuroJs);

        $misionBlade = File::get(resource_path('views/dashboard/modulos/seccion_mision_instinto.blade.php'));
        $this->assertStringContainsString('data-mi-toggle-dislexia', $misionBlade);
        $this->assertStringContainsString('data-mi-toggle-tts', $misionBlade);
        $this->assertStringContainsString('data-mi-toggle-viewport', $misionBlade);
        $this->assertStringContainsString('js/mision-instinto/neuro-inclusion.js', $misionBlade);

        $vocBlade = File::get(resource_path('views/dashboard/modulos/seccion_test_vocacional.blade.php'));
        $this->assertStringNotContainsString('Perfil Diagnosticado', $vocBlade);
        $this->assertStringContainsString('Perfil Explorado', $vocBlade);
        $this->assertStringContainsString('id="telemetriaTiempoVoc" class="hidden" aria-hidden="true"', $vocBlade);
        $this->assertStringContainsString('id="porcentajeVocacional" class="hidden" aria-hidden="true"', $vocBlade);
        $this->assertStringContainsString('data-mi-toggle-dislexia', $vocBlade);
        $this->assertStringContainsString('data-mi-toggle-tts', $vocBlade);
    }
}
