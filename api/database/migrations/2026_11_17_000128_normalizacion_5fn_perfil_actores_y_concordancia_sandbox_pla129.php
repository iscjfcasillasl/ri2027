<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-129: Normalización 5FN de Perfil Institucional ITNN, Tabla N:N de Actores,
 * Eliminación de Duplicidad de Director en perfil_institucional_itnn y Concordancia de Usuarios Sandbox.
 */
return new class extends Migration
{
    public function up(): void
    {
        $dbName = DB::getDatabaseName();

        // =====================================================================
        // 1. CREAR CATÁLOGO cat_roles_actor_institucional Y TABLA N:N perfil_institucional_actores
        // =====================================================================
        if (! Schema::hasTable('cat_roles_actor_institucional')) {
            Schema::create('cat_roles_actor_institucional', function (Blueprint $table): void {
                $table->string('cve_rol_actor', 20)->primary();
                $table->string('nombre_rol', 80);
                $table->string('descripcion', 200)->nullable();
                $table->boolean('es_activo')->default(true);
            });
        }

        $rolesActor = [
            ['cve_rol_actor' => 'CREADOR', 'nombre_rol' => 'Usuario Creador', 'descripcion' => 'Autor que registró inicialmente el perfil institucional.', 'es_activo' => 1],
            ['cve_rol_actor' => 'ACTUALIZADOR', 'nombre_rol' => 'Usuario Actualizador', 'descripcion' => 'Último operador que actualizó datos del perfil institucional.', 'es_activo' => 1],
            ['cve_rol_actor' => 'APROBADOR', 'nombre_rol' => 'Usuario Aprobador', 'descripcion' => 'Autoridad directiva que aprobó o validó el perfil institucional.', 'es_activo' => 1],
            ['cve_rol_actor' => 'REVISOR', 'nombre_rol' => 'Usuario Revisor', 'descripcion' => 'Operador que auditó o verificó la integridad de datos del perfil.', 'es_activo' => 1],
        ];
        foreach ($rolesActor as $rol) {
            DB::table('cat_roles_actor_institucional')->updateOrInsert(
                ['cve_rol_actor' => $rol['cve_rol_actor']],
                $rol
            );
        }

        if (! Schema::hasTable('perfil_institucional_actores')) {
            Schema::create('perfil_institucional_actores', function (Blueprint $table): void {
                $table->char('clave_plantel', 10);
                $table->string('cve_rol_actor', 20);
                $table->char('curp_actor', 18);
                $table->timestamp('fecha_evento')->useCurrent();

                $table->primary(['clave_plantel', 'cve_rol_actor'], 'pk_perfil_inst_actores');

                $table->foreign('clave_plantel', 'fk_pia_perfil')
                    ->references('clave_plantel')->on('perfil_institucional_itnn')
                    ->cascadeOnUpdate()->cascadeOnDelete();

                $table->foreign('cve_rol_actor', 'fk_pia_rol_actor')
                    ->references('cve_rol_actor')->on('cat_roles_actor_institucional')
                    ->cascadeOnUpdate()->restrictOnDelete();

                $table->foreign('curp_actor', 'fk_pia_persona_actor')
                    ->references('curp')->on('personas')
                    ->cascadeOnUpdate()->restrictOnDelete();
            });
        }

        // =====================================================================
        // 2. ENRIQUECER historial_directores_itnn Y MIGRAR DATOS ANTES DEL DROP COLUMN
        // =====================================================================
        if (Schema::hasTable('historial_directores_itnn') && ! Schema::hasColumn('historial_directores_itnn', 'ruta_fotografia_director')) {
            Schema::table('historial_directores_itnn', function (Blueprint $table): void {
                $table->string('ruta_fotografia_director', 255)->nullable()->after('ruta_firma_director');
            });
        }

        // Asegurar FK de historial_directores_itnn(cve_estatus_cargo) -> cat_estatus_cargo_director
        $fkHdiExiste = DB::selectOne(
            "SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ? AND TABLE_NAME = 'historial_directores_itnn' AND CONSTRAINT_NAME = 'fk_hdi_estatus_cargo'",
            [$dbName]
        );
        if (! $fkHdiExiste) {
            DB::statement("
                UPDATE historial_directores_itnn
                SET cve_estatus_cargo = 'ACTIVO'
                WHERE cve_estatus_cargo IS NULL
                   OR cve_estatus_cargo = ''
                   OR cve_estatus_cargo NOT IN (SELECT cve_estatus_cargo FROM cat_estatus_cargo_director)
            ");
            DB::unprepared("
                ALTER TABLE `historial_directores_itnn`
                ADD CONSTRAINT `fk_hdi_estatus_cargo`
                FOREIGN KEY (`cve_estatus_cargo`)
                REFERENCES `cat_estatus_cargo_director` (`cve_estatus_cargo`)
                ON UPDATE CASCADE ON DELETE RESTRICT
            ");
        }

        // Migrar datos vigentes desde perfil_institucional_itnn si aún conserva las columnas físicas
        if (Schema::hasColumn('perfil_institucional_itnn', 'director_nombre')) {
            $perfiles = DB::table('perfil_institucional_itnn')->get();
            foreach ($perfiles as $p) {
                $curpDir = ! empty($p->curp_director) ? (string) $p->curp_director : 'DITN010101HNNDIR01';
                if (! DB::table('personas')->where('curp', $curpDir)->exists()) {
                    $curpFallback = DB::table('personas')->where('curp', 'DITN010101HNNDIR01')->value('curp')
                        ?? DB::table('personas')->value('curp');
                    if ($curpFallback) {
                        $curpDir = (string) $curpFallback;
                    }
                }

                $fechaIni = ! empty($p->director_fecha_inicio) ? (string) $p->director_fecha_inicio : '2025-01-15';
                $estatusCargo = ! empty($p->cve_estatus_cargo) && DB::table('cat_estatus_cargo_director')->where('cve_estatus_cargo', $p->cve_estatus_cargo)->exists()
                    ? (string) $p->cve_estatus_cargo
                    : 'ACTIVO';

                // Desmarcar vigencia previa en ese plantel antes de activar el titular vigente
                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', $p->clave_plantel)
                    ->update(['vigente' => null]);

                DB::table('historial_directores_itnn')->updateOrInsert(
                    [
                        'clave_plantel' => $p->clave_plantel,
                        'curp_director' => $curpDir,
                        'fecha_inicio'  => $fechaIni,
                    ],
                    [
                        'fecha_fin'                => $p->director_fecha_fin ?? null,
                        'nombre_director'          => ! empty($p->director_nombre) ? $p->director_nombre : 'M.C. José de Jesús Huerta Sandoval',
                        'cargo_director'           => ! empty($p->director_cargo) ? $p->director_cargo : 'Director del Instituto Tecnológico del Norte de Nayarit',
                        'correo_institucional'     => ! empty($p->director_correo) ? $p->director_correo : 'dir_nortenayarit@tecnm.mx',
                        'ruta_firma_director'      => ! empty($p->firma_director) ? $p->firma_director : 'images/firmas/firma_director_itnn.png',
                        'ruta_fotografia_director' => $p->director_ruta_fotografia ?? null,
                        'cve_estatus_cargo'        => $estatusCargo,
                        'vigente'                  => 'S',
                        'created_at'               => now(),
                    ]
                );

                // Migrar actores (CREADOR, ACTUALIZADOR, APROBADOR) si existen en personas
                if (! empty($p->curp_creador) && DB::table('personas')->where('curp', $p->curp_creador)->exists()) {
                    DB::table('perfil_institucional_actores')->updateOrInsert(
                        ['clave_plantel' => $p->clave_plantel, 'cve_rol_actor' => 'CREADOR'],
                        ['curp_actor' => $p->curp_creador, 'fecha_evento' => $p->created_at ?? now()]
                    );
                }
                if (! empty($p->curp_actualizador) && DB::table('personas')->where('curp', $p->curp_actualizador)->exists()) {
                    DB::table('perfil_institucional_actores')->updateOrInsert(
                        ['clave_plantel' => $p->clave_plantel, 'cve_rol_actor' => 'ACTUALIZADOR'],
                        ['curp_actor' => $p->curp_actualizador, 'fecha_evento' => $p->updated_at ?? now()]
                    );
                }
                if (! empty($p->curp_aprobador) && DB::table('personas')->where('curp', $p->curp_aprobador)->exists()) {
                    DB::table('perfil_institucional_actores')->updateOrInsert(
                        ['clave_plantel' => $p->clave_plantel, 'cve_rol_actor' => 'APROBADOR'],
                        ['curp_actor' => $p->curp_aprobador, 'fecha_evento' => $p->fecha_aprobacion ?? now()]
                    );
                }
            }
        }

        // Asegurar que todo plantel en perfil_institucional_itnn tenga exactamente 1 director vigente = 'S'
        $plantelesPerfil = DB::table('perfil_institucional_itnn')->pluck('clave_plantel');
        foreach ($plantelesPerfil as $cvePlantel) {
            $vigenteRow = DB::table('historial_directores_itnn')
                ->where('clave_plantel', $cvePlantel)
                ->orderByRaw("CASE WHEN vigente = 'S' THEN 0 ELSE 1 END")
                ->orderByDesc('fecha_inicio')
                ->first();

            if ($vigenteRow) {
                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', $cvePlantel)
                    ->update(['vigente' => null]);

                DB::table('historial_directores_itnn')
                    ->where('clave_plantel', $cvePlantel)
                    ->where('curp_director', $vigenteRow->curp_director)
                    ->where('fecha_inicio', $vigenteRow->fecha_inicio)
                    ->update(['vigente' => 'S', 'cve_estatus_cargo' => 'ACTIVO']);
            }
        }

        // =====================================================================
        // 3. ACTUALIZAR TRIGGERS DE perfil_institucional_itnn ANTES DE ELIMINAR COLUMNAS
        // =====================================================================
        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_update');
        DB::unprepared("
            CREATE TRIGGER trg_perfil_itnn_after_update
            AFTER UPDATE ON perfil_institucional_itnn
            FOR EACH ROW
            BEGIN
                DECLARE v_folio CHAR(36);
                DECLARE v_hash CHAR(64);
                DECLARE v_tipo_op VARCHAR(30);
                DECLARE v_descripcion TEXT;
                DECLARE v_titular VARCHAR(150);

                SET v_folio = UUID();
                SET v_titular = COALESCE(
                    (SELECT h.nombre_director FROM historial_directores_itnn h
                     WHERE h.clave_plantel = NEW.clave_plantel
                     ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'Dirección General ITNN'
                );

                IF OLD.clave_plantel <> NEW.clave_plantel THEN
                    SET v_tipo_op = 'ACTUALIZAR_PK';
                    SET v_descripcion = CONCAT(
                        'Actualización de Clave Primaria Oficial ITNN. Anterior: [', OLD.clave_plantel,
                        '] -> Nueva: [', NEW.clave_plantel, ']. Propagada en cascada a redes y contactos.'
                    );
                ELSE
                    SET v_tipo_op = 'ACTUALIZAR';
                    SET v_descripcion = CONCAT(
                        'Actualización de perfil institucional ITNN [', NEW.clave_plantel, ']. ',
                        'Nombre: ', NEW.nombre_oficial,
                        ' | Titular: ', v_titular,
                        ' | Correo: ', NEW.correo_institucional,
                        ' | CP: ', NEW.codigo_postal,
                        ' | Asentamiento: ', NEW.id_asentamiento
                    );
                END IF;

                SET v_hash = SHA2(CONCAT(v_folio, '|perfil_institucional_itnn|', v_tipo_op, '|', NOW(6)), 256);

                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria, hash_evento, nombre_tabla, tipo_operacion,
                    clave_primaria_anterior, clave_primaria_nueva, descripcion_evento,
                    usuario_bd, ip_cliente, fecha_hora
                ) VALUES (
                    v_folio, v_hash, 'perfil_institucional_itnn', v_tipo_op,
                    OLD.clave_plantel, NEW.clave_plantel, v_descripcion,
                    CURRENT_USER(), COALESCE(@ip_auditoria, '127.0.0.1'), NOW(6)
                );
            END
        ");

        DB::unprepared('DROP TRIGGER IF EXISTS trg_perfil_itnn_after_delete');
        DB::unprepared("
            CREATE TRIGGER trg_perfil_itnn_after_delete
            AFTER DELETE ON perfil_institucional_itnn
            FOR EACH ROW
            BEGIN
                DECLARE v_folio CHAR(36);
                DECLARE v_hash CHAR(64);
                DECLARE v_descripcion TEXT;

                SET v_folio = UUID();
                SET v_descripcion = CONCAT(
                    'Eliminación física del perfil institucional [', OLD.clave_plantel, ']. ',
                    'Institución: ', OLD.nombre_oficial,
                    ' | Domicilio: ', OLD.calle, ' ', OLD.numero_exterior,
                    ' | CP: ', OLD.codigo_postal,
                    ' | Cascadas ON DELETE eliminaron automáticamente sus redes, actores y teléfonos.'
                );

                SET v_hash = SHA2(CONCAT(v_folio, '|perfil_institucional_itnn|ELIMINAR|', NOW(6)), 256);

                INSERT INTO bitacora_auditoria_sistema (
                    folio_auditoria, hash_evento, nombre_tabla, tipo_operacion,
                    clave_primaria_anterior, clave_primaria_nueva, descripcion_evento,
                    usuario_bd, ip_cliente, fecha_hora
                ) VALUES (
                    v_folio, v_hash, 'perfil_institucional_itnn', 'ELIMINAR',
                    OLD.clave_plantel, NULL, v_descripcion,
                    CURRENT_USER(), COALESCE(@ip_auditoria, '127.0.0.1'), NOW(6)
                );
            END
        ");

        // =====================================================================
        // 4. ELIMINAR FOREIGN KEYS E ÍNDICES REDUNDANTES Y DROP COLUMN EN perfil_institucional_itnn
        // =====================================================================
        $columnasAEliminar = [
            'director_nombre',
            'curp_director',
            'director_cargo',
            'director_correo',
            'director_fecha_inicio',
            'director_fecha_fin',
            'director_ruta_fotografia',
            'firma_director',
            'cve_estatus_cargo',
            'curp_creador',
            'curp_actualizador',
            'curp_aprobador',
            'fecha_aprobacion',
        ];

        $fksParaBorrar = DB::select(
            "SELECT DISTINCT CONSTRAINT_NAME
             FROM information_schema.KEY_COLUMN_USAGE
             WHERE TABLE_SCHEMA = ?
               AND TABLE_NAME = 'perfil_institucional_itnn'
               AND COLUMN_NAME IN ('curp_director', 'cve_estatus_cargo', 'curp_creador', 'curp_actualizador', 'curp_aprobador')
               AND REFERENCED_TABLE_NAME IS NOT NULL",
            [$dbName]
        );

        foreach ($fksParaBorrar as $fkRow) {
            $fkName = $fkRow->CONSTRAINT_NAME;
            DB::unprepared("ALTER TABLE `perfil_institucional_itnn` DROP FOREIGN KEY `{$fkName}`");
        }

        $columnasPresentes = [];
        foreach ($columnasAEliminar as $col) {
            if (Schema::hasColumn('perfil_institucional_itnn', $col)) {
                $columnasPresentes[] = $col;
            }
        }

        if ($columnasPresentes !== []) {
            Schema::table('perfil_institucional_itnn', function (Blueprint $table) use ($columnasPresentes): void {
                $table->dropColumn($columnasPresentes);
            });
        }

        // =====================================================================
        // 5. RECREAR VISTAS NORMALIZADAS 5FN
        // =====================================================================
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_institucional_actores AS
            SELECT
                pia.clave_plantel,
                pia.cve_rol_actor,
                cri.nombre_rol,
                pia.curp_actor,
                TRIM(CONCAT_WS(' ', p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_actor,
                p.correo_electronico AS correo_actor,
                pia.fecha_evento
            FROM perfil_institucional_actores pia
            INNER JOIN cat_roles_actor_institucional cri ON cri.cve_rol_actor = pia.cve_rol_actor
            LEFT JOIN personas p ON p.curp = pia.curp_actor
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_historial_directores_itnn AS
            SELECT
                h.clave_plantel,
                h.curp_director,
                h.fecha_inicio,
                h.fecha_fin,
                COALESCE(NULLIF(TRIM(CONCAT_WS(' ', per.nombre, per.primer_apellido, per.segundo_apellido)), ''), h.nombre_director) AS nombre_director,
                h.cargo_director,
                h.correo_institucional,
                h.oficio_designacion,
                h.ruta_firma_director,
                h.ruta_fotografia_director,
                h.cve_estatus_cargo,
                COALESCE(ecd.nombre_estatus, h.cve_estatus_cargo) AS estatus_cargo_descripcion,
                h.vigente,
                h.created_at
            FROM historial_directores_itnn h
            LEFT JOIN personas per ON per.curp = h.curp_director
            LEFT JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_institucional_completo AS
            SELECT
                p.clave_plantel AS clave_plantel,
                p.nombre_oficial AS nombre_oficial,
                p.nombre_corto AS nombre_corto,
                p.subsistema AS subsistema,
                p.tipo_institucion AS tipo_institucion,
                p.lema AS lema,
                p.eslogan_campana AS eslogan_campana,
                p.rfc_institucional AS rfc_institucional,
                p.clave_institucional AS clave_institucional,
                p.descripcion AS descripcion,
                pr.ruta_logo_principal AS ruta_logo_principal,
                pr.ruta_isotipo AS ruta_isotipo,
                pr.ruta_logo_secundario AS ruta_logo_secundario,
                pr.ruta_banner_portada AS ruta_banner_portada,
                pr.ruta_favicon AS ruta_favicon,
                p.sitio_web AS sitio_web,
                p.correo_institucional AS correo_institucional,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_PRINCIPAL' ORDER BY pt.es_principal DESC LIMIT 1) AS telefono_principal,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_PRINCIPAL' ORDER BY pt.es_principal DESC LIMIT 1) AS extension_telefonica,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_SECUNDARIO' LIMIT 1) AS telefono_secundario,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_SOPORTE' LIMIT 1) AS telefono_soporte,
                p.correo_soporte AS correo_soporte,
                p.calle AS calle,
                p.numero_exterior AS numero_exterior,
                p.numero_interior AS numero_interior,
                p.referencia_direccion AS referencia_direccion,
                p.latitud AS latitud,
                p.longitud AS longitud,
                p.codigo_postal AS codigo_postal,
                p.id_asentamiento AS id_asentamiento,
                COALESCE(geo.asentamiento, 'El Venado') AS colonia_comunidad,
                COALESCE(geo.asentamiento, 'El Venado') AS nombre_asentamiento,
                COALESCE(geo.tipo_asentamiento, 'Colonia') AS tipo_asentamiento,
                COALESCE(geo.municipio, 'Ruiz') AS municipio,
                COALESCE(geo.municipio, 'Ruiz') AS nombre_municipio,
                COALESCE(geo.estado, 'Nayarit') AS estado,
                COALESCE(geo.estado, 'Nayarit') AS nombre_estado,
                COALESCE(geo.ciudad, geo.municipio, 'Ruiz') AS ciudad,
                COALESCE(geo.zona, 'Rural') AS zona,
                geo.clave_municipio AS clave_municipio,
                geo.clave_estado AS clave_estado,
                (SELECT h.curp_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS curp_director,
                COALESCE(
                    (SELECT h.nombre_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'M.C. José de Jesús Huerta Sandoval'
                ) AS director_nombre,
                COALESCE(
                    (SELECT h.cargo_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'Director del Instituto Tecnológico del Norte de Nayarit'
                ) AS director_cargo,
                COALESCE(
                    (SELECT h.correo_institucional FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    p.correo_institucional
                ) AS director_correo,
                (SELECT pt.numero FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_DIRECCION' LIMIT 1) AS director_telefono,
                (SELECT pt.extension FROM perfil_telefonos_contacto pt WHERE pt.clave_plantel = p.clave_plantel AND pt.codigo_tipo_telefono = 'TEL_DIRECCION' LIMIT 1) AS director_extension,
                (SELECT h.fecha_inicio FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_fecha_inicio,
                (SELECT h.fecha_fin FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_fecha_fin,
                (SELECT h.ruta_fotografia_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1) AS director_ruta_fotografia,
                COALESCE(
                    (SELECT h.ruta_firma_director FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'images/firmas/firma_director_itnn.png'
                ) AS firma_director,
                p.fondo_hero_url AS fondo_hero_url,
                COALESCE(
                    (SELECT h.cve_estatus_cargo FROM historial_directores_itnn h WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'ACTIVO'
                ) AS cve_estatus_cargo,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'FACEBOOK' LIMIT 1) AS red_facebook,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'X_TWITTER' LIMIT 1) AS red_twitter_x,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'INSTAGRAM' LIMIT 1) AS red_instagram,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'YOUTUBE' LIMIT 1) AS red_youtube,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social = 'TIKTOK' LIMIT 1) AS red_tiktok,
                (SELECT rs.url_perfil FROM perfil_redes_sociales rs WHERE rs.clave_plantel = p.clave_plantel AND rs.codigo_red_social NOT IN ('FACEBOOK','X_TWITTER','INSTAGRAM','YOUTUBE','TIKTOK') LIMIT 1) AS red_otros,
                p.cve_estatus_perfil AS cve_estatus_perfil,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'CREADOR' LIMIT 1) AS curp_creador,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'ACTUALIZADOR' LIMIT 1) AS curp_actualizador,
                (SELECT pia.curp_actor FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'APROBADOR' LIMIT 1) AS curp_aprobador,
                (SELECT pia.fecha_evento FROM perfil_institucional_actores pia WHERE pia.clave_plantel = p.clave_plantel AND pia.cve_rol_actor = 'APROBADOR' LIMIT 1) AS fecha_aprobacion,
                p.created_at AS created_at,
                p.updated_at AS updated_at,
                cep.nombre_estatus AS estatus_perfil_descripcion,
                COALESCE(
                    (SELECT ecd.nombre_estatus FROM historial_directores_itnn h JOIN cat_estatus_cargo_director ecd ON ecd.cve_estatus_cargo = h.cve_estatus_cargo WHERE h.clave_plantel = p.clave_plantel ORDER BY CASE WHEN h.vigente = 'S' THEN 0 ELSE 1 END, h.fecha_inicio DESC LIMIT 1),
                    'En Funciones (Titular)'
                ) AS estatus_cargo_descripcion
            FROM perfil_institucional_itnn p
            INNER JOIN cat_estatus_perfil cep ON p.cve_estatus_perfil = cep.cve_estatus_perfil
            LEFT JOIN vw_perfil_institucional_recursos pr ON pr.clave_plantel = p.clave_plantel
            LEFT JOIN vista_consulta_codigo_postal geo ON geo.id_asentamiento = p.id_asentamiento AND geo.codigo_postal = p.codigo_postal
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_perfil_institucional_publico AS
            SELECT
                clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                lema, eslogan_campana, descripcion, sitio_web, correo_institucional,
                correo_soporte, telefono_principal, extension_telefonica, telefono_secundario,
                telefono_soporte, calle, numero_exterior, numero_interior, colonia_comunidad,
                municipio, estado, codigo_postal, referencia_direccion, latitud, longitud,
                ruta_logo_principal, ruta_isotipo, ruta_logo_secundario, ruta_banner_portada,
                ruta_favicon, curp_director, director_nombre, director_cargo,
                director_ruta_fotografia, firma_director, fondo_hero_url,
                red_facebook, red_twitter_x, red_instagram, red_youtube, red_tiktok, red_otros,
                cve_estatus_perfil
            FROM vw_perfil_institucional_completo
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW institution_profiles AS
            SELECT
                c.clave_plantel AS id,
                c.nombre_oficial AS official_name,
                c.nombre_corto AS short_name,
                c.tipo_institucion AS institution_type,
                c.subsistema AS subsistema,
                c.lema AS motto,
                c.eslogan_campana AS campaign_slogan,
                c.descripcion AS description,
                c.sitio_web AS website,
                c.correo_institucional AS institutional_email,
                c.telefono_principal AS main_phone,
                c.extension_telefonica AS phone_extension,
                c.telefono_secundario AS secondary_phone,
                c.telefono_soporte AS support_phone,
                c.correo_soporte AS support_email,
                c.calle AS address_street,
                c.numero_exterior AS address_ext_number,
                c.numero_interior AS address_int_number,
                c.colonia_comunidad AS neighborhood,
                c.municipio AS municipality,
                c.estado AS state,
                c.codigo_postal AS postal_code,
                c.referencia_direccion AS address_reference,
                c.latitud AS latitude,
                c.longitud AS longitude,
                c.ruta_logo_principal AS main_logo_path,
                c.ruta_isotipo AS isotipo_path,
                c.ruta_logo_secundario AS secondary_logo_path,
                c.ruta_banner_portada AS banner_path,
                c.ruta_favicon AS favicon_path,
                c.director_nombre AS director_name,
                c.director_cargo AS director_position,
                c.director_correo AS director_email,
                c.director_telefono AS director_phone,
                c.director_ruta_fotografia AS director_photo_path,
                c.director_fecha_inicio AS director_start_date,
                c.director_fecha_fin AS director_end_date,
                c.cve_estatus_cargo AS director_status,
                c.cve_estatus_perfil AS status,
                c.curp_creador AS created_by,
                c.curp_actualizador AS updated_by,
                c.curp_aprobador AS approved_by,
                c.fecha_aprobacion AS approved_at,
                c.created_at AS created_at,
                c.updated_at AS updated_at
            FROM vw_perfil_institucional_completo c
        ");

        // =====================================================================
        // 6. RECREAR PROCEDIMIENTOS ALMACENADOS DE PERFIL Y DIRECTOR
        // =====================================================================
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_guardar_perfil_institucional');
        DB::unprepared("
            CREATE PROCEDURE sp_guardar_perfil_institucional(
                IN p_clave_plantel CHAR(10),
                IN p_nombre_oficial VARCHAR(200),
                IN p_nombre_corto VARCHAR(50),
                IN p_subsistema VARCHAR(100),
                IN p_tipo_institucion VARCHAR(80),
                IN p_lema VARCHAR(255),
                IN p_eslogan_campana VARCHAR(150),
                IN p_rfc_institucional VARCHAR(15),
                IN p_clave_institucional VARCHAR(30),
                IN p_descripcion VARCHAR(500),
                IN p_sitio_web VARCHAR(255),
                IN p_correo_institucional VARCHAR(120),
                IN p_telefono_principal VARCHAR(20),
                IN p_extension_telefonica VARCHAR(10),
                IN p_telefono_secundario VARCHAR(20),
                IN p_telefono_soporte VARCHAR(20),
                IN p_correo_soporte VARCHAR(120),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20),
                IN p_colonia_comunidad VARCHAR(120),
                IN p_municipio VARCHAR(80),
                IN p_estado VARCHAR(80),
                IN p_codigo_postal VARCHAR(5),
                IN p_id_asentamiento VARCHAR(5),
                IN p_referencia_direccion VARCHAR(255),
                IN p_latitud DECIMAL(10, 7),
                IN p_longitud DECIMAL(10, 7),
                IN p_ruta_logo_principal VARCHAR(255),
                IN p_ruta_isotipo VARCHAR(255),
                IN p_ruta_logo_secundario VARCHAR(255),
                IN p_ruta_banner_portada VARCHAR(255),
                IN p_ruta_favicon VARCHAR(255),
                IN p_director_nombre VARCHAR(150),
                IN p_director_cargo VARCHAR(150),
                IN p_director_correo VARCHAR(120),
                IN p_director_telefono VARCHAR(20),
                IN p_director_extension VARCHAR(10),
                IN p_director_fecha_inicio DATE,
                IN p_director_fecha_fin DATE,
                IN p_director_ruta_fotografia VARCHAR(255),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_red_facebook VARCHAR(255),
                IN p_red_twitter_x VARCHAR(255),
                IN p_red_instagram VARCHAR(255),
                IN p_red_youtube VARCHAR(255),
                IN p_red_tiktok VARCHAR(255),
                IN p_red_otros VARCHAR(255),
                IN p_cve_estatus_perfil VARCHAR(20),
                IN p_curp_operador CHAR(18)
            )
            BEGIN
                DECLARE v_existe INT DEFAULT 0;
                DECLARE v_cp VARCHAR(5);
                DECLARE v_asenta VARCHAR(5);
                DECLARE v_curp_dir CHAR(18);
                DECLARE v_fecha_dir DATE;
                DECLARE v_estatus_cargo VARCHAR(20);

                SET v_cp = COALESCE(NULLIF(TRIM(p_codigo_postal), ''), '63400');
                SET v_asenta = COALESCE(NULLIF(TRIM(p_id_asentamiento), ''), '01XIV');

                IF NOT EXISTS (SELECT 1 FROM asentamientos WHERE codigo_postal = v_cp AND id_asentamiento = v_asenta) THEN
                    SELECT id_asentamiento INTO v_asenta
                    FROM asentamientos
                    WHERE codigo_postal = v_cp
                    LIMIT 1;
                    IF v_asenta IS NULL THEN
                        SET v_cp = '63400';
                        SET v_asenta = '01XIV';
                    END IF;
                END IF;

                SELECT COUNT(*) INTO v_existe
                FROM perfil_institucional_itnn
                WHERE clave_plantel = p_clave_plantel;

                IF v_existe > 0 THEN
                    UPDATE perfil_institucional_itnn SET
                        nombre_oficial           = p_nombre_oficial,
                        nombre_corto             = p_nombre_corto,
                        subsistema               = p_subsistema,
                        tipo_institucion         = p_tipo_institucion,
                        lema                     = p_lema,
                        eslogan_campana          = p_eslogan_campana,
                        rfc_institucional        = p_rfc_institucional,
                        clave_institucional      = p_clave_institucional,
                        descripcion              = p_descripcion,
                        sitio_web                = p_sitio_web,
                        correo_institucional     = p_correo_institucional,
                        correo_soporte           = p_correo_soporte,
                        calle                    = p_calle,
                        numero_exterior          = p_numero_exterior,
                        numero_interior          = p_numero_interior,
                        codigo_postal            = v_cp,
                        id_asentamiento          = v_asenta,
                        referencia_direccion     = p_referencia_direccion,
                        latitud                  = p_latitud,
                        longitud                 = p_longitud,
                        cve_estatus_perfil       = COALESCE(NULLIF(TRIM(p_cve_estatus_perfil), ''), 'ACTIVO'),
                        updated_at               = NOW()
                    WHERE clave_plantel = p_clave_plantel;
                ELSE
                    INSERT INTO perfil_institucional_itnn (
                        clave_plantel, nombre_oficial, nombre_corto, subsistema, tipo_institucion,
                        lema, eslogan_campana, rfc_institucional, clave_institucional, descripcion,
                        sitio_web, correo_institucional, correo_soporte, calle, numero_exterior,
                        numero_interior, codigo_postal, id_asentamiento, referencia_direccion,
                        latitud, longitud, cve_estatus_perfil, created_at, updated_at
                    ) VALUES (
                        p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                        p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                        p_sitio_web, p_correo_institucional, p_correo_soporte, p_calle, p_numero_exterior,
                        p_numero_interior, v_cp, v_asenta, p_referencia_direccion,
                        p_latitud, p_longitud, COALESCE(NULLIF(TRIM(p_cve_estatus_perfil), ''), 'ACTIVO'),
                        NOW(), NOW()
                    );
                END IF;

                -- Sincronizar datos del director vigente en historial_directores_itnn (sin duplicar en perfil_institucional_itnn)
                SET v_estatus_cargo = COALESCE(NULLIF(TRIM(p_cve_estatus_cargo), ''), 'ACTIVO');
                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus_cargo) THEN
                    SET v_estatus_cargo = 'ACTIVO';
                END IF;

                SELECT curp_director, fecha_inicio INTO v_curp_dir, v_fecha_dir
                FROM historial_directores_itnn
                WHERE clave_plantel = p_clave_plantel
                ORDER BY CASE WHEN vigente = 'S' THEN 0 ELSE 1 END, fecha_inicio DESC
                LIMIT 1;

                IF v_curp_dir IS NOT NULL THEN
                    UPDATE historial_directores_itnn
                    SET nombre_director          = COALESCE(NULLIF(TRIM(p_director_nombre), ''), nombre_director),
                        cargo_director           = COALESCE(NULLIF(TRIM(p_director_cargo), ''), cargo_director),
                        correo_institucional     = COALESCE(NULLIF(TRIM(p_director_correo), ''), correo_institucional),
                        fecha_fin                = p_director_fecha_fin,
                        ruta_fotografia_director = COALESCE(p_director_ruta_fotografia, ruta_fotografia_director),
                        cve_estatus_cargo        = v_estatus_cargo,
                        vigente                  = 'S'
                    WHERE clave_plantel = p_clave_plantel
                      AND curp_director = v_curp_dir
                      AND fecha_inicio = v_fecha_dir;
                ELSE
                    SET v_curp_dir = COALESCE(
                        (SELECT curp FROM personas WHERE curp = 'DITN010101HNNDIR01' LIMIT 1),
                        (SELECT curp FROM personas LIMIT 1)
                    );
                    IF v_curp_dir IS NOT NULL THEN
                        INSERT INTO historial_directores_itnn (
                            clave_plantel, curp_director, fecha_inicio, fecha_fin,
                            nombre_director, cargo_director, correo_institucional,
                            ruta_firma_director, ruta_fotografia_director, cve_estatus_cargo, vigente, created_at
                        ) VALUES (
                            p_clave_plantel, v_curp_dir, COALESCE(p_director_fecha_inicio, CURDATE()), p_director_fecha_fin,
                            COALESCE(NULLIF(TRIM(p_director_nombre), ''), 'M.C. José de Jesús Huerta Sandoval'),
                            COALESCE(NULLIF(TRIM(p_director_cargo), ''), 'Director del Instituto Tecnológico del Norte de Nayarit'),
                            COALESCE(NULLIF(TRIM(p_director_correo), ''), p_correo_institucional),
                            'images/firmas/firma_director_itnn.png',
                            p_director_ruta_fotografia,
                            v_estatus_cargo, 'S', NOW()
                        );
                    END IF;
                END IF;

                -- Sincronizar actores en tabla N:N perfil_institucional_actores si el operador existe en personas
                IF p_curp_operador IS NOT NULL AND EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_operador) THEN
                    IF NOT EXISTS (SELECT 1 FROM perfil_institucional_actores WHERE clave_plantel = p_clave_plantel AND cve_rol_actor = 'CREADOR') THEN
                        INSERT INTO perfil_institucional_actores (clave_plantel, cve_rol_actor, curp_actor, fecha_evento)
                        VALUES (p_clave_plantel, 'CREADOR', p_curp_operador, NOW());
                    END IF;

                    INSERT INTO perfil_institucional_actores (clave_plantel, cve_rol_actor, curp_actor, fecha_evento)
                    VALUES (p_clave_plantel, 'ACTUALIZADOR', p_curp_operador, NOW())
                    ON DUPLICATE KEY UPDATE curp_actor = VALUES(curp_actor), fecha_evento = NOW();
                END IF;

                -- Sincronizar contactos telefónicos 1:N
                IF p_telefono_principal IS NOT NULL AND TRIM(p_telefono_principal) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_PRINCIPAL';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_PRINCIPAL', TRIM(p_telefono_principal), p_extension_telefonica, 1, NOW());
                END IF;

                IF p_telefono_secundario IS NOT NULL AND TRIM(p_telefono_secundario) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SECUNDARIO';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SECUNDARIO', TRIM(p_telefono_secundario), NULL, 0, NOW());
                END IF;

                IF p_telefono_soporte IS NOT NULL AND TRIM(p_telefono_soporte) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_SOPORTE';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_SOPORTE', TRIM(p_telefono_soporte), NULL, 0, NOW());
                END IF;

                IF p_director_telefono IS NOT NULL AND TRIM(p_director_telefono) <> '' THEN
                    DELETE FROM perfil_telefonos_contacto WHERE clave_plantel = p_clave_plantel AND codigo_tipo_telefono = 'TEL_DIRECCION';
                    INSERT INTO perfil_telefonos_contacto (clave_plantel, codigo_tipo_telefono, numero, extension, es_principal, fecha_registro)
                    VALUES (p_clave_plantel, 'TEL_DIRECCION', TRIM(p_director_telefono), p_director_extension, 0, NOW());
                END IF;

                -- Sincronizar redes sociales 1:N
                IF p_red_facebook IS NOT NULL AND TRIM(p_red_facebook) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'FACEBOOK', TRIM(p_red_facebook), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_twitter_x IS NOT NULL AND TRIM(p_red_twitter_x) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'X_TWITTER', TRIM(p_red_twitter_x), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_instagram IS NOT NULL AND TRIM(p_red_instagram) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'INSTAGRAM', TRIM(p_red_instagram), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_youtube IS NOT NULL AND TRIM(p_red_youtube) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'YOUTUBE', TRIM(p_red_youtube), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                IF p_red_tiktok IS NOT NULL AND TRIM(p_red_tiktok) <> '' THEN
                    INSERT INTO perfil_redes_sociales (clave_plantel, codigo_red_social, url_perfil, es_oficial, fecha_registro)
                    VALUES (p_clave_plantel, 'TIKTOK', TRIM(p_red_tiktok), 1, NOW())
                    ON DUPLICATE KEY UPDATE url_perfil = VALUES(url_perfil);
                END IF;

                UPDATE planteles_configuracion SET
                    nombre_institucion       = p_nombre_oficial,
                    siglas                   = p_nombre_corto,
                    codigo_postal            = v_cp,
                    id_asentamiento          = v_asenta,
                    calle_y_numero           = CONCAT(p_calle, ' ', p_numero_exterior),
                    telefono_principal       = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    telefono_contacto        = LEFT(REGEXP_REPLACE(COALESCE(p_telefono_principal, ''), '[^0-9]', ''), 10),
                    correo_contacto          = p_correo_institucional,
                    sitio_web                = p_sitio_web,
                    ruta_logo_institucional  = COALESCE(p_ruta_logo_principal, ruta_logo_institucional),
                    ruta_logotipo            = COALESCE(p_ruta_logo_principal, ruta_logotipo),
                    ruta_portada_itnn        = COALESCE(p_ruta_banner_portada, ruta_portada_itnn),
                    fecha_actualizacion      = NOW()
                WHERE clave_plantel = p_clave_plantel;

                SELECT * FROM vw_perfil_institucional_completo
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_upsert_institution_profile');
        DB::unprepared("
            CREATE PROCEDURE sp_upsert_institution_profile(
                IN p_clave_plantel VARCHAR(10),
                IN p_nombre_oficial VARCHAR(200),
                IN p_nombre_corto VARCHAR(50),
                IN p_subsistema VARCHAR(100),
                IN p_tipo_institucion VARCHAR(80),
                IN p_lema VARCHAR(255),
                IN p_eslogan_campana VARCHAR(150),
                IN p_rfc_institucional VARCHAR(15),
                IN p_clave_institucional VARCHAR(30),
                IN p_descripcion VARCHAR(500),
                IN p_sitio_web VARCHAR(255),
                IN p_correo_institucional VARCHAR(120),
                IN p_telefono_principal VARCHAR(20),
                IN p_extension_telefonica VARCHAR(10),
                IN p_telefono_secundario VARCHAR(20),
                IN p_telefono_soporte VARCHAR(20),
                IN p_correo_soporte VARCHAR(120),
                IN p_calle VARCHAR(150),
                IN p_numero_exterior VARCHAR(20),
                IN p_numero_interior VARCHAR(20),
                IN p_colonia_comunidad VARCHAR(120),
                IN p_municipio VARCHAR(80),
                IN p_estado VARCHAR(80),
                IN p_codigo_postal CHAR(5),
                IN p_referencia_direccion VARCHAR(255),
                IN p_latitud DECIMAL(10, 7),
                IN p_longitud DECIMAL(10, 7),
                IN p_ruta_logo_principal VARCHAR(255),
                IN p_ruta_isotipo VARCHAR(255),
                IN p_ruta_logo_secundario VARCHAR(255),
                IN p_ruta_banner_portada VARCHAR(255),
                IN p_ruta_favicon VARCHAR(255),
                IN p_director_nombre VARCHAR(150),
                IN p_director_cargo VARCHAR(150),
                IN p_director_correo VARCHAR(120),
                IN p_director_telefono VARCHAR(20),
                IN p_director_extension VARCHAR(10),
                IN p_director_fecha_inicio DATE,
                IN p_director_fecha_fin DATE,
                IN p_director_ruta_fotografia VARCHAR(255),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_red_facebook VARCHAR(255),
                IN p_red_twitter_x VARCHAR(255),
                IN p_red_instagram VARCHAR(255),
                IN p_red_youtube VARCHAR(255),
                IN p_red_tiktok VARCHAR(255),
                IN p_red_otros VARCHAR(255),
                IN p_cve_estatus_perfil VARCHAR(20),
                IN p_curp_operador CHAR(18)
            )
            BEGIN
                CALL sp_guardar_perfil_institucional(
                    p_clave_plantel, p_nombre_oficial, p_nombre_corto, p_subsistema, p_tipo_institucion,
                    p_lema, p_eslogan_campana, p_rfc_institucional, p_clave_institucional, p_descripcion,
                    p_sitio_web, p_correo_institucional, p_telefono_principal, p_extension_telefonica,
                    p_telefono_secundario, p_telefono_soporte, p_correo_soporte, p_calle, p_numero_exterior,
                    p_numero_interior, p_colonia_comunidad, p_municipio, p_estado, p_codigo_postal, '01XIV',
                    p_referencia_direccion, p_latitud, p_longitud, p_ruta_logo_principal, p_ruta_isotipo,
                    p_ruta_logo_secundario, p_ruta_banner_portada, p_ruta_favicon, p_director_nombre,
                    p_director_cargo, p_director_correo, p_director_telefono, p_director_extension,
                    p_director_fecha_inicio, p_director_fecha_fin, p_director_ruta_fotografia,
                    p_cve_estatus_cargo, p_red_facebook, p_red_twitter_x, p_red_instagram, p_red_youtube,
                    p_red_tiktok, p_red_otros, p_cve_estatus_perfil, p_curp_operador
                );
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_registrar_director_itnn_historico');
        DB::unprepared("
            CREATE PROCEDURE sp_registrar_director_itnn_historico(
                IN p_clave_plantel CHAR(10),
                IN p_curp_director CHAR(18),
                IN p_nombre VARCHAR(100),
                IN p_primer_apellido VARCHAR(100),
                IN p_segundo_apellido VARCHAR(100),
                IN p_cargo VARCHAR(150),
                IN p_correo VARCHAR(120),
                IN p_fecha_inicio DATE,
                IN p_oficio VARCHAR(100),
                IN p_cve_estatus_cargo VARCHAR(20),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                DECLARE v_nombre_completo VARCHAR(150);
                DECLARE v_fecha DATE;
                DECLARE v_firma VARCHAR(255);
                DECLARE v_estatus VARCHAR(20);

                SET v_fecha = COALESCE(p_fecha_inicio, CURDATE());
                SET v_nombre_completo = TRIM(CONCAT_WS(' ', TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), '')));
                SET v_estatus = COALESCE(NULLIF(TRIM(p_cve_estatus_cargo), ''), 'ACTIVO');

                IF NOT EXISTS (SELECT 1 FROM cat_estatus_cargo_director WHERE cve_estatus_cargo = v_estatus) THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'El estatus del cargo proporcionado no existe en cat_estatus_cargo_director.';
                END IF;

                IF NOT EXISTS (SELECT 1 FROM personas WHERE curp = p_curp_director) THEN
                    INSERT INTO personas (curp, nombre, primer_apellido, segundo_apellido, correo_electronico, fecha_registro)
                    VALUES (p_curp_director, TRIM(p_nombre), TRIM(p_primer_apellido), NULLIF(TRIM(p_segundo_apellido), ''), p_correo, NOW());
                ELSE
                    UPDATE personas
                    SET nombre = COALESCE(NULLIF(TRIM(p_nombre), ''), nombre),
                        primer_apellido = COALESCE(NULLIF(TRIM(p_primer_apellido), ''), primer_apellido),
                        segundo_apellido = COALESCE(NULLIF(TRIM(p_segundo_apellido), ''), segundo_apellido),
                        correo_electronico = COALESCE(NULLIF(TRIM(p_correo), ''), correo_electronico)
                    WHERE curp = p_curp_director;
                END IF;

                INSERT IGNORE INTO directores (curp, correo_institucional) VALUES (p_curp_director, p_correo);

                SET v_firma = COALESCE(
                    NULLIF(TRIM(p_ruta_firma), ''),
                    (SELECT ruta_firma_director FROM historial_directores_itnn WHERE clave_plantel = p_clave_plantel AND curp_director = p_curp_director ORDER BY fecha_inicio DESC LIMIT 1),
                    (SELECT ruta_firma_director FROM historial_directores_itnn WHERE clave_plantel = p_clave_plantel AND vigente = 'S' LIMIT 1),
                    'images/firmas/firma_director_itnn.png'
                );

                UPDATE historial_directores_itnn
                SET vigente = NULL,
                    fecha_fin = COALESCE(fecha_fin, v_fecha),
                    cve_estatus_cargo = 'INACTIVO'
                WHERE clave_plantel = p_clave_plantel
                  AND vigente = 'S'
                  AND (curp_director <> p_curp_director OR fecha_inicio <> v_fecha);

                INSERT INTO historial_directores_itnn (
                    clave_plantel, curp_director, fecha_inicio, fecha_fin,
                    nombre_director, cargo_director, correo_institucional,
                    oficio_designacion, ruta_firma_director, cve_estatus_cargo, vigente, created_at
                ) VALUES (
                    p_clave_plantel, p_curp_director, v_fecha, NULL,
                    v_nombre_completo, p_cargo, p_correo,
                    NULLIF(TRIM(p_oficio), ''), v_firma, v_estatus, 'S', NOW()
                )
                ON DUPLICATE KEY UPDATE
                    nombre_director = VALUES(nombre_director),
                    cargo_director = VALUES(cargo_director),
                    correo_institucional = VALUES(correo_institucional),
                    oficio_designacion = COALESCE(VALUES(oficio_designacion), oficio_designacion),
                    ruta_firma_director = COALESCE(VALUES(ruta_firma_director), ruta_firma_director),
                    cve_estatus_cargo = VALUES(cve_estatus_cargo),
                    vigente = 'S';

                UPDATE perfil_institucional_itnn
                SET updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_actualizar_firma_director');
        DB::unprepared("
            CREATE PROCEDURE sp_actualizar_firma_director(
                IN p_clave_plantel CHAR(10),
                IN p_ruta_firma VARCHAR(255)
            )
            BEGIN
                UPDATE historial_directores_itnn
                SET ruta_firma_director = p_ruta_firma
                WHERE clave_plantel = p_clave_plantel
                  AND vigente = 'S';

                UPDATE perfil_institucional_itnn
                SET updated_at = NOW()
                WHERE clave_plantel = p_clave_plantel;
            END
        ");

        // =====================================================================
        // 7. CONCORDANCIA DE USUARIOS SANDBOX EN personas, historial_alumnos_plantel Y sp_sanear_cuentas_demo
        // =====================================================================
        $perfilesStaffDemo = [
            'DEMO010101HNNSDR02' => ['nombre' => 'FERNANDO', 'primer_apellido' => 'SALGADO', 'segundo_apellido' => 'RIOS', 'genero' => 'M', 'correo' => 'demo.director@retoiguana.mx', 'tel' => '3191234502'],
            'DEMO010101HNNSCO03' => ['nombre' => 'CARMEN', 'primer_apellido' => 'DELGADILLO', 'segundo_apellido' => 'LOPEZ', 'genero' => 'F', 'correo' => 'demo.coordinador@retoiguana.mx', 'tel' => '3191234503'],
            'DEMO010101HNNSEV04' => ['nombre' => 'MANUEL', 'primer_apellido' => 'VALENZUELA', 'segundo_apellido' => 'ORTIZ', 'genero' => 'M', 'correo' => 'demo.evaluador@retoiguana.mx', 'tel' => '3191234504'],
            'DEMO010101HNNSDO05' => ['nombre' => 'RICARDO', 'primer_apellido' => 'MENDOZA', 'segundo_apellido' => 'TORRES', 'genero' => 'M', 'correo' => 'demo.docente@retoiguana.mx', 'tel' => '3191234505'],
            'DEMO010101HNNSOR07' => ['nombre' => 'VALERIA', 'primer_apellido' => 'RIOS', 'segundo_apellido' => 'CASTILLO', 'genero' => 'F', 'correo' => 'demo.orientador@retoiguana.mx', 'tel' => '3191234507'],
        ];

        foreach ($perfilesStaffDemo as $curpStaff => $datosStaff) {
            DB::table('personas')->where('curp', $curpStaff)->update([
                'nombre'             => $datosStaff['nombre'],
                'primer_apellido'    => $datosStaff['primer_apellido'],
                'segundo_apellido'   => $datosStaff['segundo_apellido'],
                'codigo_genero'      => $datosStaff['genero'],
                'correo_electronico' => $datosStaff['correo'],
                'telefono'           => $datosStaff['tel'],
            ]);
        }

        // Asegurar historial_alumnos_plantel para todos los alumnos demo DEMO010101HNNSAL01..11
        $alumnosDemo = DB::table('alumnos')->where('curp', 'like', 'DEMO010101HNNSAL%')->get(['curp', 'numero_control_ems']);
        foreach ($alumnosDemo as $idx => $alumRow) {
            DB::table('historial_alumnos_plantel')->updateOrInsert(
                [
                    'curp'          => $alumRow->curp,
                    'clave_plantel' => '18DCT0100F',
                    'fecha_inicio'  => '2026-08-01',
                ],
                [
                    'fecha_fin'          => null,
                    'codigo_estado'      => 'ACT',
                    'motivo_traslado'    => null,
                    'numero_control_ems' => $alumRow->numero_control_ems ?: sprintf('DEMO-2027-%02d', $idx + 1),
                ]
            );
        }

        // Actualizar sp_sanear_cuentas_demo para preservar nombres concordantes de todos los usuarios demo
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_sanear_cuentas_demo');
        DB::unprepared(<<<'SQL'
            CREATE PROCEDURE sp_sanear_cuentas_demo()
            BEGIN
                -- A. Limpiar respuestas y reiniciar exámenes de cuentas DEMO
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN examenes_hechos eh ON ra.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN examenes_hechos eh ON er.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rv FROM reprogramacion_ventana rv
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = rv.folio_examen
                WHERE rv.curp_alumno LIKE 'DEMO%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN examenes_hechos eh ON xr.folio_examen = eh.folio_examen
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                DELETE eh FROM examenes_hechos eh
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'EXAMEN' AND srt.clave_registro = eh.folio_examen
                WHERE (eh.curp LIKE 'DEMO%' AND eh.folio_examen NOT LIKE 'EX-SIM-DEMO%')
                   OR srt.clave_registro IS NOT NULL;

                UPDATE examenes_hechos eh
                SET eh.codigo_estado = 'PROG',
                    eh.fecha_inicio = NULL,
                    eh.fecha_finalizacion = NULL,
                    eh.calificacion_obtenida = NULL,
                    eh.verificado_comite = 0,
                    eh.resultados_publicados = 0,
                    eh.curp_evaluador_verifico = NULL,
                    eh.fecha_verificacion = NULL
                WHERE eh.curp LIKE 'DEMO%'
                   OR eh.folio_examen LIKE 'EX-SIM-DEMO%';

                -- B. Reactivos temporales creados en Sandbox
                DELETE ra FROM respuestas_alumnos ra
                INNER JOIN reactivos r ON r.clave_reactivo = ra.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE er FROM evaluaciones_respuestas er
                INNER JOIN reactivos r ON r.clave_reactivo = er.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE xr FROM examenes_reactivos xr
                INNER JOIN reactivos r ON r.clave_reactivo = xr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE ij FROM imagenes_justificacion ij
                INNER JOIN reactivos r ON r.clave_reactivo = ij.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE mr FROM metricas_reactivos mr
                INNER JOIN reactivos r ON r.clave_reactivo = mr.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE o FROM opciones_respuesta o
                INNER JOIN reactivos r ON r.clave_reactivo = o.clave_reactivo
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                DELETE r FROM reactivos r
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_STEM' AND srt.clave_registro = r.clave_reactivo
                WHERE r.clave_reactivo LIKE 'REASBX%' OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos
                SET codigo_estado = 'APRO'
                WHERE clave_reactivo LIKE 'READEM%';

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = rap.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE op FROM opciones_psicometricas op
                INNER JOIN reactivos_psicometricos rp ON rp.clave_reactivo_psi = op.clave_reactivo_psi
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                DELETE rp FROM reactivos_psicometricos rp
                LEFT JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'REACTIVO_PSI' AND srt.clave_registro = rp.clave_reactivo_psi
                WHERE rp.clave_reactivo_psi LIKE 'IQSBX%'
                   OR rp.clave_reactivo_psi LIKE 'VOCSBX%'
                   OR srt.clave_registro IS NOT NULL;

                UPDATE reactivos_psicometricos
                SET activo = 1
                WHERE clave_reactivo_psi LIKE 'IQDEM%'
                   OR clave_reactivo_psi LIKE 'VOCDEM%';

                -- C. Limpiar psicométricos, documentos, juego Misión Instinto, dictámenes y egresados DEMO
                DELETE FROM documentos_expedidos WHERE curp_destinatario LIKE 'DEMO%';
                DELETE rap FROM respuestas_aspirantes_psi rap INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi WHERE ea.curp_alumno LIKE 'DEMO%';
                DELETE FROM evaluaciones_aspirantes WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_insignia WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_progreso_ronda WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_creacion_n4 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_crisis_n5 WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM alumno_fracaso WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_consentimiento WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_arquetipo WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_macro_area_puntaje WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_estimacion WHERE curp_alumno LIKE 'DEMO%';
                DELETE pf FROM perfil_features pf INNER JOIN perfil_sesion ps ON pf.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE ev FROM perfil_evento ev INNER JOIN perfil_sesion ps ON ev.codigo_sesion_juego = ps.codigo_sesion_juego WHERE ps.curp_alumno LIKE 'DEMO%';
                DELETE FROM perfil_sesion WHERE curp_alumno LIKE 'DEMO%';
                DELETE FROM dictamenes_doble_arbitro WHERE curp_sustentante LIKE 'DEMO%';
                DELETE FROM seguimiento_egresados WHERE curp_alumno LIKE 'DEMO%';

                -- D. Eliminar inscripciones creadas en Sandbox (no las base INS-DEMO-2027-%)
                DELETE ie FROM inscripciones_ejes ie
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ie.folio_inscripcion;

                DELETE rap FROM respuestas_aspirantes_psi rap
                INNER JOIN evaluaciones_aspirantes ea ON rap.folio_evaluacion_psi = ea.folio_evaluacion_psi
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE ea FROM evaluaciones_aspirantes ea
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = ea.folio_inscripcion;

                DELETE i FROM inscripciones i
                INNER JOIN sandbox_registros_temporales srt
                    ON srt.tipo_entidad = 'INSCRIPCION' AND srt.clave_registro = i.folio_inscripcion
                WHERE i.folio_inscripcion NOT LIKE 'INS-DEMO-2027-%';

                UPDATE inscripciones
                SET codigo_estado = 'CONF'
                WHERE folio_inscripcion LIKE 'INS-DEMO-2027-%';

                -- E. Restaurar datos canónicos y concordantes de perfiles base DEMO
                UPDATE personas SET nombre = 'JUAN CARLOS', primer_apellido = 'HERNANDEZ', segundo_apellido = 'SALAZAR', codigo_genero = 'M', telefono = '3191234501', correo_electronico = 'demo.alumno@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL01';
                UPDATE personas SET nombre = 'ALVARO DEMO', primer_apellido = 'MONTES', segundo_apellido = 'CASTILLO', codigo_genero = 'M', telefono = '3191234512', correo_electronico = 'alvaro.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL02';
                UPDATE personas SET nombre = 'BEATRIZ DEMO', primer_apellido = 'SANDOVAL', segundo_apellido = 'LOPEZ', codigo_genero = 'F', telefono = '3191234513', correo_electronico = 'beatriz.demo@retoiguana.mx' WHERE curp = 'DEMO010101HNNSAL03';

                UPDATE personas SET nombre = 'FERNANDO', primer_apellido = 'SALGADO', segundo_apellido = 'RIOS', codigo_genero = 'M', correo_electronico = 'demo.director@retoiguana.mx', telefono = '3191234502' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE personas SET nombre = 'CARMEN', primer_apellido = 'DELGADILLO', segundo_apellido = 'LOPEZ', codigo_genero = 'F', correo_electronico = 'demo.coordinador@retoiguana.mx', telefono = '3191234503' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE personas SET nombre = 'MANUEL', primer_apellido = 'VALENZUELA', segundo_apellido = 'ORTIZ', codigo_genero = 'M', correo_electronico = 'demo.evaluador@retoiguana.mx', telefono = '3191234504' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE personas SET nombre = 'RICARDO', primer_apellido = 'MENDOZA', segundo_apellido = 'TORRES', codigo_genero = 'M', correo_electronico = 'demo.docente@retoiguana.mx', telefono = '3191234505' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE personas SET nombre = 'VALERIA', primer_apellido = 'RIOS', segundo_apellido = 'CASTILLO', codigo_genero = 'F', correo_electronico = 'demo.orientador@retoiguana.mx', telefono = '3191234507' WHERE curp = 'DEMO010101HNNSOR07';

                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.director@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDR02';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.coordinador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSCO03';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.evaluador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSEV04';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.docente@retoiguana.mx' WHERE curp = 'DEMO010101HNNSDO05';
                UPDATE cuentas_acceso SET activo = 1, correo_acceso = 'demo.orientador@retoiguana.mx' WHERE curp = 'DEMO010101HNNSOR07';

                DELETE FROM sandbox_registros_temporales;
            END
        SQL);
    }

    public function down(): void
    {
        Schema::dropIfExists('perfil_institucional_actores');
        Schema::dropIfExists('cat_roles_actor_institucional');
    }
};
