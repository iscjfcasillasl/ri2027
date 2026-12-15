<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * PLA-059 · Fase 3a — Descomposición 5FN de la asignación de examen.
 *
 * Valida el esquema atómico (oferta/elegibilidad/sede + hecho del examen),
 * el backfill íntegro desde `inscripciones`/`inscripciones_ejes`/`examenes`,
 * la vista de compatibilidad y el SP de registro. Documenta la anomalía de
 * CURP distinta entre el examen y su inscripción sin alterar `examenes`.
 */
class NormalizacionExamenes5FNTest extends TestCase
{
    private const FOLIO_ANOMALIA = 'EXMATALUM08261015182203';

    private const CURP_ANOMALIA_EXAMEN = 'ALUM080808HNNRXX01';

    private const CURP_ANOMALIA_INSCRIPCION = 'ALUM090909HNNRXX02';

    private const FOLIO_PRUEBA_SP = 'TEST-5FN3A-EXAMEN-01';

    protected function tearDown(): void
    {
        DB::table('examenes_hechos')->where('folio_examen', self::FOLIO_PRUEBA_SP)->delete();

        parent::tearDown();
    }

    public function test_estructura_pks_compuestas_y_fks_sin_autoincrement_ni_enum_ni_json(): void
    {
        $tablas = [
            'plantel_oferta_ejes' => ['clave_plantel', 'codigo_eje', 'codigo_convocatoria'],
            'alumno_elegibilidad_eje' => ['curp', 'codigo_eje', 'codigo_convocatoria'],
            'alumno_sede_registro' => ['curp', 'clave_plantel', 'codigo_convocatoria'],
            'examenes_hechos' => ['folio_examen'],
        ];

        foreach ($tablas as $tabla => $pkEsperada) {
            $this->assertTrue(Schema::hasTable($tabla), "La tabla {$tabla} debe existir.");

            $pk = DB::select(
                "SELECT COLUMN_NAME FROM information_schema.STATISTICS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = 'PRIMARY'
                 ORDER BY SEQ_IN_INDEX",
                [$tabla]
            );

            $this->assertSame(
                $pkEsperada,
                array_map(static fn (object $columna): string => (string) $columna->COLUMN_NAME, $pk),
                "La PK natural de {$tabla} no coincide."
            );

            $columnas = DB::select(
                'SELECT COLUMN_NAME, DATA_TYPE, EXTRA FROM information_schema.COLUMNS
                 WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?',
                [$tabla]
            );

            $this->assertNotEmpty($columnas);

            foreach ($columnas as $columna) {
                $tipo = strtolower((string) $columna->DATA_TYPE);
                $extra = strtolower((string) $columna->EXTRA);

                $this->assertStringNotContainsString('enum', $tipo, "{$tabla}.{$columna->COLUMN_NAME} no debe ser ENUM.");
                $this->assertStringNotContainsString('json', $tipo, "{$tabla}.{$columna->COLUMN_NAME} no debe ser JSON.");
                $this->assertStringNotContainsString('auto_increment', $extra, "{$tabla}.{$columna->COLUMN_NAME} no debe ser autoincremental.");
            }
        }

        $this->assertTrue(Schema::hasColumn('alumno_sede_registro', 'fecha_registro'));
        $this->assertTrue(Schema::hasColumn('examenes_hechos', 'folio_inscripcion'));
        $this->assertTrue(Schema::hasColumn('examenes_hechos', 'codigo_convocatoria'));

        // FKs compuestas de examenes_hechos a las tres tablas de descomposición.
        $fks = DB::select(
            "SELECT CONSTRAINT_NAME, REFERENCED_TABLE_NAME,
                    GROUP_CONCAT(COLUMN_NAME ORDER BY ORDINAL_POSITION) AS columnas
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'examenes_hechos'
               AND REFERENCED_TABLE_NAME IS NOT NULL
             GROUP BY CONSTRAINT_NAME, REFERENCED_TABLE_NAME"
        );

        $porTabla = [];
        foreach ($fks as $fk) {
            $porTabla[strtolower((string) $fk->REFERENCED_TABLE_NAME)] = (string) $fk->columnas;
        }

        $this->assertArrayHasKey('plantel_oferta_ejes', $porTabla);
        $this->assertSame('clave_plantel,codigo_eje,codigo_convocatoria', $porTabla['plantel_oferta_ejes']);
        $this->assertArrayHasKey('alumno_elegibilidad_eje', $porTabla);
        $this->assertSame('curp,codigo_eje,codigo_convocatoria', $porTabla['alumno_elegibilidad_eje']);
        $this->assertArrayHasKey('alumno_sede_registro', $porTabla);
        $this->assertSame('curp,clave_plantel,codigo_convocatoria', $porTabla['alumno_sede_registro']);
    }

    public function test_backfill_integro_de_hechos_y_padres_incluyendo_anomalia_de_curp(): void
    {
        $this->assertFalse(Schema::hasTable('examenes'), 'La tabla legacy examenes ya no debe existir (fase 3c).');

        $totalHechos = DB::table('examenes_hechos')->count();

        $this->assertGreaterThanOrEqual(8, $totalHechos, 'El escenario base debe conservar al menos los 8 hechos migrados.');

        // Padres necesarios para cubrir todos los hechos.
        $this->assertGreaterThanOrEqual(6, DB::table('plantel_oferta_ejes')->count());
        $this->assertGreaterThanOrEqual(6, DB::table('alumno_elegibilidad_eje')->count());
        $this->assertGreaterThanOrEqual(5, DB::table('alumno_sede_registro')->count());

        $hechosSinPadres = DB::table('examenes_hechos as h')
            ->leftJoin('plantel_oferta_ejes as poe', function ($join): void {
                $join->on('poe.clave_plantel', '=', 'h.clave_plantel')
                    ->on('poe.codigo_eje', '=', 'h.codigo_eje')
                    ->on('poe.codigo_convocatoria', '=', 'h.codigo_convocatoria');
            })
            ->leftJoin('alumno_elegibilidad_eje as aee', function ($join): void {
                $join->on('aee.curp', '=', 'h.curp')
                    ->on('aee.codigo_eje', '=', 'h.codigo_eje')
                    ->on('aee.codigo_convocatoria', '=', 'h.codigo_convocatoria');
            })
            ->leftJoin('alumno_sede_registro as asr', function ($join): void {
                $join->on('asr.curp', '=', 'h.curp')
                    ->on('asr.clave_plantel', '=', 'h.clave_plantel')
                    ->on('asr.codigo_convocatoria', '=', 'h.codigo_convocatoria');
            })
            ->where(function ($query): void {
                $query->whereNull('poe.clave_plantel')
                    ->orWhereNull('aee.curp')
                    ->orWhereNull('asr.curp');
            })
            ->count();

        $this->assertSame(0, $hechosSinPadres, 'Todos los hechos deben tener sus tres relaciones padre.');

        // Anomalía documentada: el hecho conserva una CURP distinta a su inscripción.
        $hechoAnomalia = DB::table('examenes_hechos')->where('folio_examen', self::FOLIO_ANOMALIA)->first();

        $this->assertNotNull($hechoAnomalia, 'El hecho con anomalía de CURP no debe perderse.');
        $this->assertSame(self::CURP_ANOMALIA_EXAMEN, (string) $hechoAnomalia->curp);

        $inscripcion = DB::table('inscripciones')
            ->where('folio_inscripcion', (string) $hechoAnomalia->folio_inscripcion)
            ->first();

        $this->assertNotNull($inscripcion);
        $this->assertSame(self::CURP_ANOMALIA_INSCRIPCION, (string) $inscripcion->curp_alumno);
        $this->assertNotSame((string) $hechoAnomalia->curp, (string) $inscripcion->curp_alumno);
        $this->assertSame((string) $inscripcion->codigo_convocatoria, (string) $hechoAnomalia->codigo_convocatoria);

        $this->assertTrue(
            DB::table('alumno_elegibilidad_eje')->where([
                'curp' => self::CURP_ANOMALIA_EXAMEN,
                'codigo_eje' => (string) $hechoAnomalia->codigo_eje,
                'codigo_convocatoria' => (string) $inscripcion->codigo_convocatoria,
            ])->exists(),
            'Debe existir la elegibilidad usando los valores del propio examen.'
        );
    }

    public function test_vista_examenes_asignados_reconstruye_columnas_legacy(): void
    {
        DB::select('SELECT * FROM vw_examenes_asignados LIMIT 0');

        $fila = DB::table('vw_examenes_asignados')->where('folio_examen', self::FOLIO_ANOMALIA)->first();

        $this->assertNotNull($fila);
        $this->assertSame(self::CURP_ANOMALIA_EXAMEN, (string) $fila->curp_alumno);
        $this->assertSame(self::FOLIO_ANOMALIA, (string) $fila->folio_examen);

        $subsistemaEsperado = (string) DB::table('planteles_medio_superior')
            ->where('clave_plantel', (string) $fila->clave_plantel_alumno)
            ->value('codigo_subsistema');

        $this->assertSame($subsistemaEsperado, (string) $fila->codigo_subsistema_alumno);
        $this->assertNotSame('', $subsistemaEsperado);

        foreach (['folio_inscripcion', 'codigo_eje', 'fecha_programada', 'duracion_minutos', 'total_reactivos', 'codigo_estado'] as $columna) {
            $this->assertTrue(property_exists($fila, $columna), "La vista debe reconstruir {$columna}.");
        }
    }

    public function test_sp_registrar_examen_hecho_valido_e_invalido(): void
    {
        DB::table('examenes_hechos')->where('folio_examen', self::FOLIO_PRUEBA_SP)->delete();

        $parametros = [
            self::FOLIO_PRUEBA_SP,
            'INS-TEST-PUB-01',
            self::CURP_ANOMALIA_EXAMEN,
            '18ETC0010X',
            'MAT',
            'CONV-2026',
            now()->format('Y-m-d H:i:s'),
            null,
            null,
            90,
            10,
            null,
            0,
            0,
            'PROG',
        ];

        $resultado = DB::select(
            'CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)',
            $parametros
        );

        $this->assertNotEmpty($resultado);
        $this->assertSame(self::FOLIO_PRUEBA_SP, (string) $resultado[0]->folio_examen);
        $this->assertSame('PROG', (string) $resultado[0]->codigo_estado);
        $this->assertTrue(
            DB::table('examenes_hechos')->where('folio_examen', self::FOLIO_PRUEBA_SP)->exists()
        );

        // Caso inválido: CURP sin elegibilidad registrada para ese eje/convocatoria.
        $this->expectException(\Throwable::class);
        DB::select('CALL sp_registrar_examen_hecho(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
            'TEST-5FN3A-EXAMEN-INVALIDO',
            'INS-TEST-PUB-01',
            'PELJ050101HNLRNS99',
            '18ETC0010X',
            'MAT',
            'CONV-2026',
            now()->format('Y-m-d H:i:s'),
            null,
            null,
            90,
            10,
            null,
            0,
            0,
            'PROG',
        ]);
    }

    public function test_version_esquema_actual_y_previas_historicas(): void
    {
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-3.0']);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-2.1', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-2.0', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-1.0', 'es_actual' => 0]);
        $this->assertSame(1, DB::table('esquema_versiones')->where('es_actual', 1)->count());
        $this->assertGreaterThanOrEqual(4, DB::table('esquema_versiones')->count(), 'El historial no debe borrarse.');
    }
}
