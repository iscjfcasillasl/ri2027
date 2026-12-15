<?php

declare(strict_types=1);

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-059 · Fase 4a: auditoría atómica e inmutable con cadena de hash.
 *
 * - Catálogo de tipos de operación.
 * - Evento atómico con hash encadenado y detalle de campos normalizado.
 * - Inmutabilidad por triggers (salvo @auditoria_mantenimiento = 1).
 * - Backfill de las tres bitácoras históricas: 347 + 257 + 189 = 793 eventos.
 * - SP de registro de evento/detalle y verificación de la cadena.
 *
 * El hash cubre metadatos del evento (identidad, entidad, tipo, clave, actor,
 * IP, agente, fecha, descripción, hash de origen y hash anterior). Los valores
 * de detalle quedan protegidos por los triggers de inmutabilidad, no por el hash.
 */
return new class extends Migration
{
    private const VERSION = '5FN-4.0';

    /** @var array<int, string> */
    private array $tiposOperacion = ['INSERT', 'UPDATE', 'DELETE', 'FORCE_DELETE'];

    public function up(): void
    {
        $this->crearCatalogo();
        $this->crearEventos();
        $this->crearDetalle();
        $this->crearProcedimientos();
        $this->backfillHistorico();
        $this->crearTriggers();
        $this->crearVistas();
        $this->registrarVersion();
    }

    public function down(): void
    {
        DB::statement('SET @auditoria_mantenimiento = 1');

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_verificar_cadena_auditoria');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_detalle_auditoria');
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_evento_auditoria');

        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_evento_campos_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_evento_campos_bd');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_eventos_bu');
        DB::unprepared('DROP TRIGGER IF EXISTS trg_auditoria_eventos_bd');

        DB::statement('DROP VIEW IF EXISTS vw_auditoria_evento_detalle');
        DB::statement('DROP VIEW IF EXISTS vw_auditoria_eventos');

        Schema::dropIfExists('auditoria_evento_campos');
        Schema::dropIfExists('auditoria_eventos_atomicos');
        Schema::dropIfExists('cat_tipos_operacion_auditoria');

        DB::statement('SET @auditoria_mantenimiento = 0');

        if (Schema::hasTable('esquema_versiones')) {
            DB::table('esquema_versiones')->where('codigo_version', self::VERSION)->delete();
            DB::table('esquema_versiones')->update(['es_actual' => 0]);
            DB::table('esquema_versiones')->where('codigo_version', '5FN-3.2')->update(['es_actual' => 1]);
        }
    }

    // =========================================================================
    // 1. Catálogo y tablas
    // =========================================================================

    private function crearCatalogo(): void
    {
        if (Schema::hasTable('cat_tipos_operacion_auditoria')) {
            return;
        }

        Schema::create('cat_tipos_operacion_auditoria', function (Blueprint $table): void {
            $table->string('codigo_tipo_operacion', 20)->primary();
            $table->string('nombre', 100);
            $table->boolean('activo')->default(true);
        });

        foreach ($this->tiposOperacion as $codigo) {
            DB::table('cat_tipos_operacion_auditoria')->insertOrIgnore([
                'codigo_tipo_operacion' => $codigo,
                'nombre' => match ($codigo) {
                    'INSERT' => 'Inserción',
                    'UPDATE' => 'Actualización',
                    'DELETE' => 'Eliminación',
                    'FORCE_DELETE' => 'Eliminación forzada',
                },
                'activo' => 1,
            ]);
        }
    }

    private function crearEventos(): void
    {
        if (Schema::hasTable('auditoria_eventos_atomicos')) {
            return;
        }

        Schema::create('auditoria_eventos_atomicos', function (Blueprint $table): void {
            $table->char('id_evento', 36)->primary();
            $table->char('hash_evento', 64);
            $table->char('hash_anterior', 64)->nullable();
            $table->char('hash_origen', 64)->nullable()->comment('Hash de la bitácora legacy de origen');
            $table->string('entidad_afectada', 64);
            $table->string('codigo_tipo_operacion', 20);
            $table->string('clave_primaria_valor', 100);
            $table->char('curp_actor', 18)->nullable();
            $table->string('ip_actor', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->dateTime('fecha_micro', 6);
            $table->text('descripcion_evento')->nullable();

            $table->index(['entidad_afectada', 'clave_primaria_valor'], 'idx_aud_entidad_pk');
            $table->index('fecha_micro', 'idx_aud_fecha');
            $table->index('codigo_tipo_operacion', 'idx_aud_tipo');

            $table->foreign('codigo_tipo_operacion', 'fk_aud_tipo')
                ->references('codigo_tipo_operacion')->on('cat_tipos_operacion_auditoria')
                ->cascadeOnUpdate()->restrictOnDelete();

            // Todos los actores no nulos del backfill existen en personas.
            $table->foreign('curp_actor', 'fk_aud_actor')
                ->references('curp')->on('personas')
                ->cascadeOnUpdate()->nullOnDelete();
        });
    }

    private function crearDetalle(): void
    {
        if (Schema::hasTable('auditoria_evento_campos')) {
            return;
        }

        Schema::create('auditoria_evento_campos', function (Blueprint $table): void {
            $table->char('id_evento', 36);
            $table->string('nombre_campo', 100);
            $table->text('valor_anterior')->nullable();
            $table->text('valor_nuevo')->nullable();

            $table->primary(['id_evento', 'nombre_campo'], 'pk_aud_detalle');

            $table->foreign('id_evento', 'fk_aud_detalle_evento')
                ->references('id_evento')->on('auditoria_eventos_atomicos')
                ->cascadeOnUpdate()->restrictOnDelete();
        });
    }

    // =========================================================================
    // 2. Procedimientos de registro y verificación
    // =========================================================================

    private function crearProcedimientos(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_evento_auditoria');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_evento_auditoria(
                IN p_id_evento CHAR(36),
                IN p_entidad_afectada VARCHAR(64),
                IN p_codigo_tipo_operacion VARCHAR(20),
                IN p_clave_primaria_valor VARCHAR(100),
                IN p_curp_actor CHAR(18),
                IN p_ip_actor VARCHAR(45),
                IN p_user_agent VARCHAR(255),
                IN p_descripcion_evento TEXT
            )
            BEGIN
                DECLARE v_hash_anterior CHAR(64) DEFAULT NULL;
                DECLARE v_hash_evento CHAR(64) DEFAULT NULL;
                DECLARE v_fecha DATETIME(6);
                DECLARE v_payload TEXT DEFAULT NULL;

                IF p_id_evento IS NULL OR CHAR_LENGTH(TRIM(p_id_evento)) <> 36 THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El identificador del evento debe ser un UUID de 36 caracteres.';
                END IF;

                IF p_entidad_afectada IS NULL OR TRIM(p_entidad_afectada) = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La entidad afectada es obligatoria.';
                END IF;

                IF NOT EXISTS (
                    SELECT 1 FROM cat_tipos_operacion_auditoria
                    WHERE codigo_tipo_operacion = p_codigo_tipo_operacion AND activo = 1
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El tipo de operación de auditoría no existe o está inactivo.';
                END IF;

                IF p_curp_actor IS NOT NULL AND NOT EXISTS (
                    SELECT 1 FROM personas WHERE curp = p_curp_actor
                ) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'La CURP del actor no existe en el padrón de personas.';
                END IF;

                SET v_fecha = NOW(6);

                SELECT hash_evento INTO v_hash_anterior
                FROM auditoria_eventos_atomicos
                ORDER BY fecha_micro DESC, id_evento DESC
                LIMIT 1;

                SET v_payload = CONCAT_WS('|',
                    p_id_evento,
                    p_entidad_afectada,
                    p_codigo_tipo_operacion,
                    COALESCE(p_clave_primaria_valor, ''),
                    COALESCE(p_curp_actor, ''),
                    COALESCE(p_ip_actor, ''),
                    COALESCE(p_user_agent, ''),
                    DATE_FORMAT(v_fecha, '%Y-%m-%d %H:%i:%s.%f'),
                    COALESCE(p_descripcion_evento, ''),
                    '',
                    COALESCE(v_hash_anterior, '')
                );

                SET v_hash_evento = SHA2(v_payload, 256);

                INSERT INTO auditoria_eventos_atomicos (
                    id_evento, hash_evento, hash_anterior, hash_origen,
                    entidad_afectada, codigo_tipo_operacion, clave_primaria_valor,
                    curp_actor, ip_actor, user_agent, fecha_micro, descripcion_evento
                ) VALUES (
                    p_id_evento, v_hash_evento, v_hash_anterior, NULL,
                    p_entidad_afectada, p_codigo_tipo_operacion, p_clave_primaria_valor,
                    p_curp_actor, p_ip_actor, p_user_agent, v_fecha, p_descripcion_evento
                );

                SELECT * FROM auditoria_eventos_atomicos WHERE id_evento = p_id_evento;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_detalle_auditoria');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_detalle_auditoria(
                IN p_id_evento CHAR(36),
                IN p_nombre_campo VARCHAR(100),
                IN p_valor_anterior TEXT,
                IN p_valor_nuevo TEXT
            )
            BEGIN
                IF NOT EXISTS (SELECT 1 FROM auditoria_eventos_atomicos WHERE id_evento = p_id_evento) THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El evento de auditoría no existe.';
                END IF;

                IF p_nombre_campo IS NULL OR TRIM(p_nombre_campo) = '' THEN
                    SIGNAL SQLSTATE '45000'
                        SET MESSAGE_TEXT = 'El nombre del campo auditado es obligatorio.';
                END IF;

                INSERT INTO auditoria_evento_campos (id_evento, nombre_campo, valor_anterior, valor_nuevo)
                VALUES (p_id_evento, p_nombre_campo, p_valor_anterior, p_valor_nuevo);

                SELECT * FROM auditoria_evento_campos
                WHERE id_evento = p_id_evento AND nombre_campo = p_nombre_campo;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_verificar_cadena_auditoria');
        DB::unprepared("
            CREATE PROCEDURE sp_verificar_cadena_auditoria()
            BEGIN
                DECLARE v_done INT DEFAULT 0;
                DECLARE v_id CHAR(36);
                DECLARE v_hash_evento CHAR(64);
                DECLARE v_hash_anterior CHAR(64);
                DECLARE v_hash_calculado CHAR(64);
                DECLARE v_previo CHAR(64) DEFAULT NULL;
                DECLARE v_payload TEXT;
                DECLARE v_fecha CHAR(32);
                DECLARE v_total INT DEFAULT 0;
                DECLARE v_valida INT DEFAULT 1;
                DECLARE v_roto CHAR(36) DEFAULT NULL;
                DECLARE v_motivo VARCHAR(200) DEFAULT NULL;
                DECLARE v_entidad VARCHAR(64);
                DECLARE v_tipo VARCHAR(20);
                DECLARE v_clave VARCHAR(100);
                DECLARE v_actor CHAR(18);
                DECLARE v_ip VARCHAR(45);
                DECLARE v_agente VARCHAR(255);
                DECLARE v_descripcion TEXT;
                DECLARE v_origen CHAR(64);
                DECLARE v_fecha_micro DATETIME(6);

                DECLARE cur_eventos CURSOR FOR
                    SELECT id_evento, hash_evento, hash_anterior, entidad_afectada,
                           codigo_tipo_operacion, clave_primaria_valor, curp_actor,
                           ip_actor, user_agent, descripcion_evento, hash_origen, fecha_micro
                    FROM auditoria_eventos_atomicos
                    ORDER BY fecha_micro ASC, id_evento ASC;

                DECLARE CONTINUE HANDLER FOR NOT FOUND SET v_done = 1;

                OPEN cur_eventos;

                read_loop: LOOP
                    FETCH cur_eventos INTO v_id, v_hash_evento, v_hash_anterior, v_entidad,
                        v_tipo, v_clave, v_actor, v_ip, v_agente, v_descripcion, v_origen,
                        v_fecha_micro;

                    IF v_done = 1 THEN
                        LEAVE read_loop;
                    END IF;

                    SET v_total = v_total + 1;

                    IF NOT (v_hash_anterior <=> v_previo) THEN
                        SET v_valida = 0;
                        SET v_roto = v_id;
                        SET v_motivo = 'hash_anterior no coincide con el hash del evento previo';
                        LEAVE read_loop;
                    END IF;

                    SET v_fecha = DATE_FORMAT(v_fecha_micro, '%Y-%m-%d %H:%i:%s.%f');

                    SET v_payload = CONCAT_WS('|',
                        v_id, v_entidad, v_tipo, v_clave,
                        COALESCE(v_actor, ''), COALESCE(v_ip, ''), COALESCE(v_agente, ''),
                        v_fecha, COALESCE(v_descripcion, ''), COALESCE(v_origen, ''),
                        COALESCE(v_hash_anterior, '')
                    );

                    SET v_hash_calculado = SHA2(v_payload, 256);

                    IF v_hash_calculado <> v_hash_evento THEN
                        SET v_valida = 0;
                        SET v_roto = v_id;
                        SET v_motivo = 'hash_evento no coincide con el hash recalculado';
                        LEAVE read_loop;
                    END IF;

                    SET v_previo = v_hash_evento;
                END LOOP;

                CLOSE cur_eventos;

                SELECT v_valida AS cadena_valida, v_roto AS id_evento_roto,
                       v_motivo AS motivo, v_total AS total_eventos;
            END
        ");
    }

    // =========================================================================
    // 3. Backfill histórico
    // =========================================================================

    private function backfillHistorico(): void
    {
        if (DB::table('auditoria_eventos_atomicos')->count() > 0) {
            return;
        }

        $eventos = [];
        $detalles = [];

        $this->agregarBitacoraSistema($eventos);
        $this->agregarAuditoriaPerfilInstitucional($eventos, $detalles);
        $this->agregarAuditoriaPerfilUsuario($eventos, $detalles);

        // Orden global por fecha y UUID para encadenar hashes de forma determinista.
        usort($eventos, static function (array $a, array $b): int {
            return [$a['fecha_micro'], $a['id_evento']] <=> [$b['fecha_micro'], $b['id_evento']];
        });

        $hashAnterior = null;
        foreach ($eventos as $indice => $evento) {
            $eventos[$indice]['hash_anterior'] = $hashAnterior;
            $eventos[$indice]['hash_evento'] = $this->calcularHashEvento($evento, $hashAnterior);
            $hashAnterior = $eventos[$indice]['hash_evento'];
        }

        DB::transaction(function () use ($eventos, $detalles): void {
            foreach (array_chunk($eventos, 100) as $chunk) {
                DB::table('auditoria_eventos_atomicos')->insert($chunk);
            }

            foreach (array_chunk($detalles, 100) as $chunk) {
                DB::table('auditoria_evento_campos')->insert($chunk);
            }
        });
    }

    /**
     * @param  array<int, array<string, mixed>>  $eventos
     */
    private function agregarBitacoraSistema(array &$eventos): void
    {
        $filas = DB::table('bitacora_auditoria_sistema')->orderBy('fecha_hora')->orderBy('folio_auditoria')->get();

        foreach ($filas as $fila) {
            $eventos[] = [
                'id_evento' => (string) $fila->folio_auditoria,
                'hash_evento' => str_repeat('0', 64),
                'hash_anterior' => null,
                'hash_origen' => (string) $fila->hash_evento,
                'entidad_afectada' => (string) $fila->nombre_tabla,
                'codigo_tipo_operacion' => $this->mapearTipoOperacion((string) $fila->tipo_operacion),
                'clave_primaria_valor' => (string) ($fila->clave_primaria_nueva ?? $fila->clave_primaria_anterior ?? $fila->folio_auditoria),
                'curp_actor' => null,
                'ip_actor' => $fila->ip_cliente !== null ? (string) $fila->ip_cliente : null,
                'user_agent' => null,
                'fecha_micro' => $this->normalizarFecha((string) $fila->fecha_hora),
                'descripcion_evento' => $fila->descripcion_evento !== null ? (string) $fila->descripcion_evento : null,
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $eventos
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function agregarAuditoriaPerfilInstitucional(array &$eventos, array &$detalles): void
    {
        $filas = DB::table('auditoria_perfil_institucional')
            ->orderBy('fecha_cambio')->orderBy('id_auditoria')->get();

        foreach ($filas as $fila) {
            $idEvento = (string) $fila->id_auditoria;

            $eventos[] = [
                'id_evento' => $idEvento,
                'hash_evento' => str_repeat('0', 64),
                'hash_anterior' => null,
                'hash_origen' => null,
                'entidad_afectada' => 'perfil_institucional_itnn',
                'codigo_tipo_operacion' => $this->mapearTipoOperacion((string) $fila->accion),
                'clave_primaria_valor' => (string) $fila->clave_plantel,
                'curp_actor' => $fila->curp_usuario !== null ? (string) $fila->curp_usuario : null,
                'ip_actor' => $fila->direccion_ip !== null ? (string) $fila->direccion_ip : null,
                'user_agent' => $fila->agente_usuario !== null ? (string) $fila->agente_usuario : null,
                'fecha_micro' => $this->normalizarFecha((string) $fila->fecha_cambio),
                'descripcion_evento' => trim((string) $fila->accion).': '.trim((string) $fila->campo_modificado),
            ];

            $detalles[] = [
                'id_evento' => $idEvento,
                'nombre_campo' => (string) ($fila->campo_modificado ?? 'accion'),
                'valor_anterior' => $fila->valor_anterior !== null ? (string) $fila->valor_anterior : null,
                'valor_nuevo' => $fila->valor_nuevo !== null ? (string) $fila->valor_nuevo : null,
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $eventos
     * @param  array<int, array<string, mixed>>  $detalles
     */
    private function agregarAuditoriaPerfilUsuario(array &$eventos, array &$detalles): void
    {
        $filas = DB::table('auditoria_perfil_usuario')
            ->orderBy('fecha_cambio')->orderBy('id_auditoria')->get();

        foreach ($filas as $fila) {
            $idEvento = (string) $fila->id_auditoria;

            $eventos[] = [
                'id_evento' => $idEvento,
                'hash_evento' => str_repeat('0', 64),
                'hash_anterior' => null,
                'hash_origen' => null,
                'entidad_afectada' => 'usuarios',
                'codigo_tipo_operacion' => 'UPDATE',
                'clave_primaria_valor' => (string) $fila->curp_usuario,
                'curp_actor' => $fila->curp_modificador !== null ? (string) $fila->curp_modificador : null,
                'ip_actor' => null,
                'user_agent' => null,
                'fecha_micro' => $this->normalizarFecha((string) $fila->fecha_cambio),
                'descripcion_evento' => 'Cambio de '.trim((string) $fila->campo_modificado),
            ];

            $detalles[] = [
                'id_evento' => $idEvento,
                'nombre_campo' => (string) $fila->campo_modificado,
                'valor_anterior' => $fila->valor_anterior !== null ? (string) $fila->valor_anterior : null,
                'valor_nuevo' => $fila->valor_nuevo !== null ? (string) $fila->valor_nuevo : null,
            ];
        }
    }

    private function mapearTipoOperacion(string $operacion): string
    {
        $normalizada = strtoupper(trim($operacion));

        return match (true) {
            str_starts_with($normalizada, 'DELETE_FORZOSO'), str_starts_with($normalizada, 'FORCE') => 'FORCE_DELETE',
            str_starts_with($normalizada, 'DELETE'), str_starts_with($normalizada, 'ELIMINAR') => 'DELETE',
            str_starts_with($normalizada, 'INSERT'), str_starts_with($normalizada, 'CREAR'), str_starts_with($normalizada, 'ALTA') => 'INSERT',
            default => 'UPDATE',
        };
    }

    private function normalizarFecha(string $fecha): string
    {
        return Carbon::parse($fecha)->format('Y-m-d H:i:s.u');
    }

    /**
     * @param  array<string, mixed>  $evento
     */
    private function calcularHashEvento(array $evento, ?string $hashAnterior): string
    {
        $payload = implode('|', [
            (string) $evento['id_evento'],
            (string) $evento['entidad_afectada'],
            (string) $evento['codigo_tipo_operacion'],
            (string) $evento['clave_primaria_valor'],
            (string) ($evento['curp_actor'] ?? ''),
            (string) ($evento['ip_actor'] ?? ''),
            (string) ($evento['user_agent'] ?? ''),
            (string) $evento['fecha_micro'],
            (string) ($evento['descripcion_evento'] ?? ''),
            (string) ($evento['hash_origen'] ?? ''),
            (string) ($hashAnterior ?? ''),
        ]);

        return hash('sha256', $payload);
    }

    // =========================================================================
    // 4. Triggers de inmutabilidad
    // =========================================================================

    private function crearTriggers(): void
    {
        foreach (['auditoria_eventos_atomicos', 'auditoria_evento_campos'] as $tabla) {
            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_bu");
            DB::unprepared("
                CREATE TRIGGER trg_{$tabla}_bu BEFORE UPDATE ON {$tabla}
                FOR EACH ROW
                BEGIN
                    IF COALESCE(@auditoria_mantenimiento, 0) <> 1 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Registro de auditoría inmutable: UPDATE bloqueado.';
                    END IF;
                END
            ");

            DB::unprepared("DROP TRIGGER IF EXISTS trg_{$tabla}_bd");
            DB::unprepared("
                CREATE TRIGGER trg_{$tabla}_bd BEFORE DELETE ON {$tabla}
                FOR EACH ROW
                BEGIN
                    IF COALESCE(@auditoria_mantenimiento, 0) <> 1 THEN
                        SIGNAL SQLSTATE '45000'
                            SET MESSAGE_TEXT = 'Registro de auditoría inmutable: DELETE bloqueado.';
                    END IF;
                END
            ");
        }
    }

    // =========================================================================
    // 5. Vistas
    // =========================================================================

    private function crearVistas(): void
    {
        DB::statement("
            CREATE OR REPLACE VIEW vw_auditoria_eventos AS
            SELECT
                e.id_evento,
                e.entidad_afectada,
                e.codigo_tipo_operacion,
                t.nombre AS nombre_tipo_operacion,
                e.clave_primaria_valor,
                e.curp_actor,
                e.ip_actor,
                e.user_agent,
                e.fecha_micro,
                e.descripcion_evento,
                e.hash_evento,
                e.hash_anterior,
                e.hash_origen,
                (SELECT COUNT(*) FROM auditoria_evento_campos c WHERE c.id_evento = e.id_evento) AS total_campos
            FROM auditoria_eventos_atomicos e
            INNER JOIN cat_tipos_operacion_auditoria t
                ON t.codigo_tipo_operacion = e.codigo_tipo_operacion
        ");

        DB::statement("
            CREATE OR REPLACE VIEW vw_auditoria_evento_detalle AS
            SELECT
                e.id_evento,
                e.fecha_micro,
                e.entidad_afectada,
                e.codigo_tipo_operacion,
                e.clave_primaria_valor,
                e.curp_actor,
                e.descripcion_evento,
                e.hash_evento,
                c.nombre_campo,
                c.valor_anterior,
                c.valor_nuevo
            FROM auditoria_eventos_atomicos e
            LEFT JOIN auditoria_evento_campos c ON c.id_evento = e.id_evento
        ");
    }

    // =========================================================================
    // 6. Versionado
    // =========================================================================

    private function registrarVersion(): void
    {
        if (! Schema::hasTable('esquema_versiones')) {
            return;
        }

        DB::table('esquema_versiones')->update(['es_actual' => 0]);

        DB::table('esquema_versiones')->updateOrInsert(
            ['codigo_version' => self::VERSION],
            [
                'descripcion' => 'Fase 4a 5FN: auditoría atómica inmutable con cadena SHA-256, detalle normalizado y backfill de las bitácoras históricas.',
                'fecha_aplicacion' => now(),
                'es_actual' => 1,
            ]
        );
    }
};
