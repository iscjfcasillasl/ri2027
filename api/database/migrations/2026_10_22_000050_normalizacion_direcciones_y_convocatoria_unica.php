<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * PLA-050 · Normalización de direcciones por asentamiento y convocatoria única.
 *
 * - Elimina `entidad`, `municipio` y `localidad` de `planteles_medio_superior`:
 *   se hidratan desde asentamientos/códigos postales/catálogos geográficos.
 * - Estandariza `id_asentamiento` + `codigo_postal` en configuración de plantel
 *   y perfil institucional.
 * - Consolida las convocatorias duplicadas 2027/2026 y deja una sola activa
 *   (`CONV2027`), conservando `CONV-2026` como histórico inactivo.
 * - Programa un evento diario que desactiva convocatorias vencidas.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // 1. Configuración de plantel: cve_asentamiento -> id_asentamiento
        // ------------------------------------------------------------------
        DB::statement('DROP VIEW IF EXISTS vw_planteles_configuracion_detalle');

        if (
            Schema::hasColumn('planteles_configuracion', 'cve_asentamiento')
            && ! Schema::hasColumn('planteles_configuracion', 'id_asentamiento')
        ) {
            DB::statement('ALTER TABLE planteles_configuracion CHANGE COLUMN cve_asentamiento id_asentamiento VARCHAR(15) NULL');
        }

        DB::statement("
            CREATE OR REPLACE VIEW vw_planteles_configuracion_detalle AS
            SELECT
                pc.clave_plantel AS cve_institucion,
                pc.clave_plantel,
                pc.es_sede_itnn,
                COALESCE(pc.nombre_institucion, pl.nombre, 'Plantel Educativo') AS nombre_institucion,
                pc.siglas,
                COALESCE(pc.cve_subsistema, pl.codigo_subsistema, 'EMS') AS cve_subsistema,
                COALESCE(cs.nombre_subsistema, cs.nombre, 'Educación Media Superior') AS nombre_subsistema,
                COALESCE(cs.siglas, 'EMS') AS siglas_subsistema,
                COALESCE(pc.codigo_postal, pl.codigo_postal) AS codigo_postal,
                COALESCE(pc.id_asentamiento, pl.id_asentamiento) AS id_asentamiento,
                pc.calle_y_numero,
                COALESCE(pc.telefono_principal, pc.telefono_contacto) AS telefono_principal,
                pc.telefono_secundario,
                COALESCE(pc.correo_contacto, '') AS correo_contacto,
                pc.curp_director_actual,
                pc.grado_academico_director,
                TRIM(CONCAT_WS(' ', pc.grado_academico_director, p.nombre, p.primer_apellido, p.segundo_apellido)) AS nombre_completo_director,
                p.correo_electronico AS correo_director,
                p.telefono AS telefono_director,
                COALESCE(pc.ruta_logo_institucional, pc.ruta_logotipo) AS ruta_logo_institucional,
                COALESCE(pc.ruta_logotipo, pc.ruta_logo_institucional) AS ruta_logotipo,
                pc.ruta_fachada,
                pc.ruta_portada_itnn,
                pc.es_activo,
                pc.fecha_actualizacion
            FROM planteles_configuracion pc
            LEFT JOIN planteles_medio_superior pl ON pc.clave_plantel = pl.clave_plantel
            LEFT JOIN cat_subsistemas cs ON COALESCE(pc.cve_subsistema, pl.codigo_subsistema) = cs.codigo_subsistema
            LEFT JOIN personas p ON pc.curp_director_actual = p.curp
        ");

        // ------------------------------------------------------------------
        // 2. Perfil institucional: guardar id_asentamiento (hidratación postal)
        // ------------------------------------------------------------------
        if (! Schema::hasColumn('perfil_institucional_itnn', 'id_asentamiento')) {
            Schema::table('perfil_institucional_itnn', function (Blueprint $table): void {
                $table->string('id_asentamiento', 5)->nullable()->after('codigo_postal');
            });
        }

        // Se resuelve el primer asentamiento del CP del perfil existente.
        DB::statement("
            UPDATE perfil_institucional_itnn p
            INNER JOIN codigos_postales cp ON cp.cp_oficial = p.codigo_postal
            INNER JOIN asentamientos a ON a.id_cp = cp.id_cp
            SET p.id_asentamiento = a.id_asentamiento
            WHERE p.id_asentamiento IS NULL
        ");

        // ------------------------------------------------------------------
        // 3. Planteles: eliminar columnas derivadas de ubicación
        // ------------------------------------------------------------------
        $columnasDerivadas = array_values(array_filter(
            ['entidad', 'municipio', 'localidad'],
            static fn (string $columna): bool => Schema::hasColumn('planteles_medio_superior', $columna),
        ));

        if ($columnasDerivadas !== []) {
            Schema::table('planteles_medio_superior', function (Blueprint $table) use ($columnasDerivadas): void {
                $table->dropColumn($columnasDerivadas);
            });
        }

        // ------------------------------------------------------------------
        // 4. Convocatorias: consolidar duplicados y dejar una sola activa
        // ------------------------------------------------------------------
        if (DB::table('convocatorias')->where('codigo_convocatoria', 'CRI2027')->exists()) {
            // Las inscripciones del duplicado se conservan en la convocatoria canónica.
            if (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->exists()) {
                DB::table('inscripciones')
                    ->where('codigo_convocatoria', 'CRI2027')
                    ->update(['codigo_convocatoria' => 'CONV2027']);
            }

            foreach ([
                'convocatoria_cronograma',
                'convocatoria_docentes_plantel',
                'convocatoria_ejes',
                'convocatoria_objetivos_especificos',
                'convocatoria_planteles_participantes',
                'convocatoria_reglas',
                'cronograma_convocatoria',
                'docente_materias',
                'documentos_expedidos',
                'estimulos_convocatoria',
                'fases_convocatoria',
                'perfiles_color_convocatoria',
                'plantillas_reconocimientos',
                'tracks_convocatoria',
            ] as $tabla) {
                if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'codigo_convocatoria')) {
                    DB::table($tabla)->where('codigo_convocatoria', 'CRI2027')->delete();
                }
            }

            if (Schema::hasTable('det_convocatoria_comite') && Schema::hasColumn('det_convocatoria_comite', 'cve_convocatoria')) {
                DB::table('det_convocatoria_comite')->where('cve_convocatoria', 'CRI2027')->delete();
            }

            DB::table('convocatorias')->where('codigo_convocatoria', 'CRI2027')->delete();
        }

        if (DB::table('convocatorias')->where('codigo_convocatoria', 'CRI2026')->exists()) {
            foreach ([
                'convocatoria_cronograma',
                'convocatoria_docentes_plantel',
                'convocatoria_ejes',
                'convocatoria_objetivos_especificos',
                'convocatoria_planteles_participantes',
                'convocatoria_reglas',
                'cronograma_convocatoria',
                'docente_materias',
                'documentos_expedidos',
                'estimulos_convocatoria',
                'fases_convocatoria',
                'perfiles_color_convocatoria',
                'plantillas_reconocimientos',
                'tracks_convocatoria',
            ] as $tabla) {
                if (Schema::hasTable($tabla) && Schema::hasColumn($tabla, 'codigo_convocatoria')) {
                    DB::table($tabla)->where('codigo_convocatoria', 'CRI2026')->delete();
                }
            }

            if (Schema::hasTable('det_convocatoria_comite') && Schema::hasColumn('det_convocatoria_comite', 'cve_convocatoria')) {
                DB::table('det_convocatoria_comite')->where('cve_convocatoria', 'CRI2026')->delete();
            }

            DB::table('convocatorias')->where('codigo_convocatoria', 'CRI2026')->delete();
        }

        // Sólo CONV2027 queda activa; CONV-2026 se conserva como histórico.
        DB::table('convocatorias')->update(['activo' => 0]);
        DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->update(['activo' => 1]);

        // ------------------------------------------------------------------
        // 5. Desactivación automática por ciclo de vida (evento diario)
        // ------------------------------------------------------------------
        try {
            DB::statement('DROP EVENT IF EXISTS evt_desactivar_convocatorias_vencidas');
            DB::statement("
                CREATE EVENT evt_desactivar_convocatorias_vencidas
                ON SCHEDULE EVERY 1 DAY STARTS CURRENT_TIMESTAMP
                DO
                    UPDATE convocatorias
                    SET activo = 0
                    WHERE activo = 1
                      AND fecha_evento IS NOT NULL
                      AND fecha_evento < CURDATE()
            ");
        } catch (Throwable) {
            // El evento requiere privilegios/event_scheduler; el comando
            // `convocatorias:desactivar-vencidas` actúa como respaldo.
        }
    }

    public function down(): void
    {
        try {
            DB::statement('DROP EVENT IF EXISTS evt_desactivar_convocatorias_vencidas');
        } catch (Throwable) {
            // Sin privilegios para eventos.
        }

        if (! Schema::hasColumn('planteles_medio_superior', 'entidad')) {
            Schema::table('planteles_medio_superior', function (Blueprint $table): void {
                $table->string('entidad', 100)->nullable();
                $table->string('municipio', 100)->nullable();
                $table->string('localidad', 255)->nullable();
            });
        }

        if (Schema::hasColumn('perfil_institucional_itnn', 'id_asentamiento')) {
            Schema::table('perfil_institucional_itnn', function (Blueprint $table): void {
                $table->dropColumn('id_asentamiento');
            });
        }

        if (Schema::hasColumn('planteles_configuracion', 'id_asentamiento')) {
            DB::statement('DROP VIEW IF EXISTS vw_planteles_configuracion_detalle');
            DB::statement('ALTER TABLE planteles_configuracion CHANGE COLUMN id_asentamiento cve_asentamiento VARCHAR(15) NULL');
        }
    }
};
