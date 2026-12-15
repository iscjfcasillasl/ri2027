<?php

declare(strict_types=1);

namespace Tests\Feature;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * PLA-059 · Fase 4a — Auditoría atómica inmutable con cadena de hash.
 *
 * Valida catálogo, tablas, backfill de las tres bitácoras históricas
 * (347 + 257 + 189 = 793 eventos), cadena SHA-256, SP de registro/detalle,
 * inmutabilidad por triggers, vistas y versionado 5FN-4.0.
 */
class AuditoriaAtomica5FNTest extends TestCase
{
    private const TOTAL_EVENTOS = 793;

    private const TOTAL_DETALLES = 446;

    private const ACTOR = 'ADMI010101HNNSXX01';

    protected function tearDown(): void
    {
        DB::statement('SET @auditoria_mantenimiento = 0');

        parent::tearDown();
    }

    public function test_estructura_catalogo_sin_autoincrement_enum_json(): void
    {
        foreach (['cat_tipos_operacion_auditoria', 'auditoria_eventos_atomicos', 'auditoria_evento_campos'] as $tabla) {
            $this->assertTrue(Schema::hasTable($tabla), "La tabla {$tabla} debe existir.");

            $columnas = DB::select(
                'SELECT COLUMN_NAME, DATA_TYPE, EXTRA, COLUMN_KEY
                 FROM information_schema.COLUMNS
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

        $tipos = DB::table('cat_tipos_operacion_auditoria')->orderBy('codigo_tipo_operacion')->pluck('codigo_tipo_operacion')->all();
        $this->assertSame(['DELETE', 'FORCE_DELETE', 'INSERT', 'UPDATE'], $tipos);
        $this->assertSame(4, DB::table('cat_tipos_operacion_auditoria')->where('activo', 1)->count());

        // PK compuesta del detalle.
        $pkDetalle = DB::select(
            "SELECT COLUMN_NAME FROM information_schema.STATISTICS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auditoria_evento_campos'
               AND INDEX_NAME = 'PRIMARY' ORDER BY SEQ_IN_INDEX"
        );
        $this->assertSame(
            ['id_evento', 'nombre_campo'],
            array_map(static fn (object $c): string => (string) $c->COLUMN_NAME, $pkDetalle)
        );

        // FKs del detalle hacia el evento.
        $fkDetalle = DB::selectOne(
            "SELECT REFERENCED_TABLE_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'auditoria_evento_campos'
               AND REFERENCED_TABLE_NAME = 'auditoria_eventos_atomicos' LIMIT 1"
        );
        $this->assertNotNull($fkDetalle);
    }

    public function test_backfill_historico_conserva_eventos_detalle_y_cadena(): void
    {
        $totalEventos = DB::table('auditoria_eventos_atomicos')->count();
        $totalDetalles = DB::table('auditoria_evento_campos')->count();

        $this->assertGreaterThanOrEqual(self::TOTAL_EVENTOS, $totalEventos);
        $this->assertGreaterThanOrEqual(self::TOTAL_DETALLES, $totalDetalles);

        // Origen bitácora: 347 con hash de origen preservado.
        $this->assertSame(347, DB::table('auditoria_eventos_atomicos')->whereNotNull('hash_origen')->count());
        $this->assertSame(
            347,
            DB::table('auditoria_eventos_atomicos as e')
                ->join('bitacora_auditoria_sistema as b', 'b.folio_auditoria', '=', 'e.id_evento')
                ->whereColumn('e.hash_origen', 'b.hash_evento')
                ->count()
        );

        // Origen perfiles: 257 institucionales + 189 de usuario (por identidad de origen).
        $this->assertSame(
            257,
            DB::table('auditoria_eventos_atomicos as e')
                ->join('auditoria_perfil_institucional as a', 'a.id_auditoria', '=', 'e.id_evento')
                ->count()
        );
        $this->assertSame(
            189,
            DB::table('auditoria_eventos_atomicos as e')
                ->join('auditoria_perfil_usuario as a', 'a.id_auditoria', '=', 'e.id_evento')
                ->count()
        );

        // Hash 64 hex en todos los eventos; sólo el primero no tiene hash anterior.
        $hashes = DB::table('auditoria_eventos_atomicos')->pluck('hash_evento');
        $this->assertCount($totalEventos, $hashes);
        foreach ($hashes as $hash) {
            $this->assertSame(64, strlen((string) $hash));
            $this->assertMatchesRegularExpression('/^[a-f0-9]{64}$/', (string) $hash);
        }

        $primero = DB::table('auditoria_eventos_atomicos')
            ->orderBy('fecha_micro')->orderBy('id_evento')->first();
        $this->assertNotNull($primero);
        $this->assertNull($primero->hash_anterior);

        $verificacion = DB::select('CALL sp_verificar_cadena_auditoria()');

        $this->assertNotEmpty($verificacion);
        $this->assertSame(1, (int) $verificacion[0]->cadena_valida);
        $this->assertNull($verificacion[0]->id_evento_roto);
        $this->assertSame($totalEventos, (int) $verificacion[0]->total_eventos);
    }

    public function test_sp_registro_detalle_y_verificacion(): void
    {
        $baseEventos = DB::table('auditoria_eventos_atomicos')->count();
        $idEvento = Str::uuid()->toString();

        $previo = DB::table('auditoria_eventos_atomicos')
            ->orderByDesc('fecha_micro')->orderByDesc('id_evento')->value('hash_evento');

        try {
            $registro = DB::select('CALL sp_registrar_evento_auditoria(?, ?, ?, ?, ?, ?, ?, ?)', [
                $idEvento,
                'test_auditoria_5fn',
                'UPDATE',
                'TEST-PK',
                self::ACTOR,
                '127.0.0.1',
                'PHPUnit Auditoria 4a',
                'Evento de prueba de la capa atómica',
            ]);

            $this->assertNotEmpty($registro);
            $this->assertSame($idEvento, (string) $registro[0]->id_evento);
            $this->assertSame($previo, $registro[0]->hash_anterior);
            $this->assertSame(64, strlen((string) $registro[0]->hash_evento));

            $detalle = DB::select('CALL sp_registrar_detalle_auditoria(?, ?, ?, ?)', [
                $idEvento, 'campo_prueba', 'valor_viejo', 'valor_nuevo',
            ]);

            $this->assertNotEmpty($detalle);
            $this->assertSame('campo_prueba', (string) $detalle[0]->nombre_campo);
            $this->assertSame('valor_viejo', (string) $detalle[0]->valor_anterior);
            $this->assertSame('valor_nuevo', (string) $detalle[0]->valor_nuevo);

            $this->assertSame(1, DB::table('auditoria_evento_campos')->where('id_evento', $idEvento)->count());

            $verificacion = DB::select('CALL sp_verificar_cadena_auditoria()');
            $this->assertSame(1, (int) $verificacion[0]->cadena_valida);
            $this->assertSame($baseEventos + 1, (int) $verificacion[0]->total_eventos);
        } finally {
            $this->limpiarEvento($idEvento);
        }

        $this->assertSame($baseEventos, DB::table('auditoria_eventos_atomicos')->count());
    }

    public function test_triggers_inmutabilidad_y_mantenimiento(): void
    {
        $idEvento = Str::uuid()->toString();

        try {
            DB::select('CALL sp_registrar_evento_auditoria(?, ?, ?, ?, ?, ?, ?, ?)', [
                $idEvento, 'test_auditoria_5fn', 'UPDATE', 'TEST-PK-TRIGGER',
                self::ACTOR, null, null, 'Evento para probar triggers',
            ]);
            DB::select('CALL sp_registrar_detalle_auditoria(?, ?, ?, ?)', [
                $idEvento, 'campo_trigger', 'antes', 'despues',
            ]);

            // UPDATE normal bloqueado.
            try {
                DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->update(['descripcion_evento' => 'alterado']);
                $this->fail('El UPDATE de un evento debió bloquearse.');
            } catch (QueryException $excepcion) {
                $this->assertStringContainsStringIgnoringCase('inmutable', $excepcion->getMessage());
            }

            // DELETE normal bloqueado.
            try {
                DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->delete();
                $this->fail('El DELETE de un evento debió bloquearse.');
            } catch (QueryException $excepcion) {
                $this->assertStringContainsStringIgnoringCase('inmutable', $excepcion->getMessage());
            }

            // UPDATE/DELETE del detalle bloqueados.
            try {
                DB::table('auditoria_evento_campos')->where('id_evento', $idEvento)->update(['valor_nuevo' => 'alterado']);
                $this->fail('El UPDATE de un detalle debió bloquearse.');
            } catch (QueryException $excepcion) {
                $this->assertStringContainsStringIgnoringCase('inmutable', $excepcion->getMessage());
            }

            try {
                DB::table('auditoria_evento_campos')->where('id_evento', $idEvento)->delete();
                $this->fail('El DELETE de un detalle debió bloquearse.');
            } catch (QueryException $excepcion) {
                $this->assertStringContainsStringIgnoringCase('inmutable', $excepcion->getMessage());
            }

            // Mantenimiento explícito: permitido.
            DB::statement('SET @auditoria_mantenimiento = 1');
            DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->update([
                'descripcion_evento' => 'ajuste de mantenimiento',
            ]);
            $this->assertSame('ajuste de mantenimiento', DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->value('descripcion_evento'));
        } finally {
            $this->limpiarEvento($idEvento);
        }

        $this->assertFalse(DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->exists());
    }

    public function test_vistas_y_version(): void
    {
        DB::select('SELECT * FROM vw_auditoria_eventos LIMIT 0');
        DB::select('SELECT * FROM vw_auditoria_evento_detalle LIMIT 0');

        $totalEventos = DB::table('auditoria_eventos_atomicos')->count();
        $totalDetalles = DB::table('auditoria_evento_campos')->count();

        $this->assertSame($totalEventos, DB::table('vw_auditoria_eventos')->count());
        $this->assertSame($totalDetalles, DB::table('vw_auditoria_evento_detalle')->whereNotNull('nombre_campo')->count());
        $this->assertGreaterThanOrEqual(self::TOTAL_EVENTOS, $totalEventos);

        $eventoConDetalle = DB::table('vw_auditoria_eventos')
            ->where('total_campos', '>=', 1)
            ->first();
        $this->assertNotNull($eventoConDetalle);

        $versionActual = DB::table('esquema_versiones')->where('es_actual', 1)->value('codigo_version');
        $this->assertNotNull($versionActual);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-5.3']);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-5.2', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-5.1', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-5.0', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-4.1', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-4.0', 'es_actual' => 0]);
        $this->assertDatabaseHas('esquema_versiones', ['codigo_version' => '5FN-3.2', 'es_actual' => 0]);
        $this->assertSame(1, DB::table('esquema_versiones')->where('es_actual', 1)->count());
        $this->assertGreaterThanOrEqual(8, DB::table('esquema_versiones')->count());
    }

    private function limpiarEvento(string $idEvento): void
    {
        DB::statement('SET @auditoria_mantenimiento = 1');
        DB::table('auditoria_evento_campos')->where('id_evento', $idEvento)->delete();
        DB::table('auditoria_eventos_atomicos')->where('id_evento', $idEvento)->delete();
        DB::statement('SET @auditoria_mantenimiento = 0');
    }
}
