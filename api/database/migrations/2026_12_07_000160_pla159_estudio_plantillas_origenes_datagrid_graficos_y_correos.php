<?php

declare(strict_types=1);

use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Services\CacheInstitucionalService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * PLA-159 · Estudio Unificado de Plantillas:
 * 1. Catálogos normalizados (0 AUTO_INCREMENT, 0 ENUM) de orígenes de datos para DataGrids,
 *    columnas configurables y tipos de gráficos seleccionables.
 * 2. Vistas de lectura `vw_cat_origenes_datos_plantilla`, `vw_cat_origen_datos_columnas`,
 *    `vw_cat_tipos_grafico_plantilla` y SP `sp_doc_activar_plantilla_por_tipo`.
 * 3. Extensión de `cat_tipos_documento_expedido` (Kárdex Integral + 7 correos transaccionales)
 *    y `cat_campos_dinamicos` (categoría CORREO).
 * 4. Semillas iniciales de Kárdex Integral (con DataGrid y Gráfico) y los 7 correos transaccionales
 *    del sistema con la paleta oficial de `tokens.css` (`#11244D`, `#1B396A`, `#0F766E`, `#FACC15`).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->crearCatalogosOrigenesYGraficos();
        $this->sembrarOrigenesColumnasYGraficos();
        $this->crearVistasYProcedimientoActivacion();
        $this->extenderTiposDocumentoYCamposDinamicos();
        $this->sembrarPlantillasKardexYCorreos();
        $this->invalidarCaches();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_activar_plantilla_por_tipo');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_origen_datos_columnas');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_origenes_datos_plantilla');
        DB::unprepared('DROP VIEW IF EXISTS vw_cat_tipos_grafico_plantilla');
        DB::unprepared('DROP TABLE IF EXISTS cat_origen_datos_columnas');
        DB::unprepared('DROP TABLE IF EXISTS cat_origenes_datos_plantilla');
        DB::unprepared('DROP TABLE IF EXISTS cat_tipos_grafico_plantilla');
        $this->invalidarCaches();
    }

    private function crearCatalogosOrigenesYGraficos(): void
    {
        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_origenes_datos_plantilla (
                codigo_origen VARCHAR(40) NOT NULL,
                nombre VARCHAR(100) NOT NULL,
                descripcion VARCHAR(255) NOT NULL,
                vista_sql VARCHAR(80) NOT NULL,
                soporta_tabla TINYINT(1) NOT NULL DEFAULT 1,
                soporta_grafico TINYINT(1) NOT NULL DEFAULT 0,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
                updated_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                PRIMARY KEY (codigo_origen)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_origen_datos_columnas (
                codigo_origen VARCHAR(40) NOT NULL,
                codigo_columna VARCHAR(40) NOT NULL,
                etiqueta_default VARCHAR(80) NOT NULL,
                alineacion_default VARCHAR(12) NOT NULL DEFAULT 'left',
                visible_default TINYINT(1) NOT NULL DEFAULT 1,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_origen, codigo_columna),
                CONSTRAINT fk_pla159_col_origen FOREIGN KEY (codigo_origen)
                    REFERENCES cat_origenes_datos_plantilla (codigo_origen)
                    ON UPDATE CASCADE ON DELETE RESTRICT
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        DB::unprepared("
            CREATE TABLE IF NOT EXISTS cat_tipos_grafico_plantilla (
                codigo_tipo_grafico VARCHAR(24) NOT NULL,
                nombre VARCHAR(80) NOT NULL,
                descripcion VARCHAR(200) NOT NULL,
                activo TINYINT(1) NOT NULL DEFAULT 1,
                orden TINYINT UNSIGNED NOT NULL DEFAULT 1,
                PRIMARY KEY (codigo_tipo_grafico)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");
    }

    private function sembrarOrigenesColumnasYGraficos(): void
    {
        DB::statement("
            INSERT INTO cat_origenes_datos_plantilla
                (codigo_origen, nombre, descripcion, vista_sql, soporta_tabla, soporta_grafico, activo, orden)
            VALUES
                ('RESULTADOS_EJE', 'Resultados por Eje Temático', 'Desglose de puntajes, aciertos y nivel de desempeño en cada eje STEM.', 'vw_resultados_alumnos_detalle', 1, 1, 1, 1),
                ('HISTORIAL_PARTICIPACIONES', 'Historial de Participaciones', 'Registro histórico de convocatorias, ejes cursados y calificaciones.', 'vw_alumnos_inscritos_resultados', 1, 0, 1, 2),
                ('PERFIL_RIASEC', 'Perfil Vocacional (Áreas de Interés)', 'Distribución orientativa de afinidad por áreas de interés ocupacional.', 'vw_perfil_macro_area_puntaje', 1, 1, 1, 3),
                ('CARRERAS_AFINES', 'Carreras Afines ITNN', 'Oferta educativa del ITNN ordenada por afinidad vocacional orientativa.', 'vw_orientador_arquetipos', 1, 0, 1, 4),
                ('INDICADORES_APTITUD', 'Indicadores de Razonamiento', 'Resumen orientativo de razonamiento lógico-abstracto y resolución práctica.', 'vw_perfil_estimacion', 1, 1, 1, 5),
                ('RESUMEN_PLANTEL', 'Desglose por Plantel EMS', 'Indicadores consolidados de participación y promedio por plantel.', 'vw_planteles_participantes_convocatoria', 1, 1, 1, 6)
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                vista_sql = VALUES(vista_sql),
                soporta_tabla = VALUES(soporta_tabla),
                soporta_grafico = VALUES(soporta_grafico),
                activo = 1,
                orden = VALUES(orden)
        ");

        $columnas = [
            // RESULTADOS_EJE
            ['RESULTADOS_EJE', 'eje', 'Eje Temático', 'left', 1, 1],
            ['RESULTADOS_EJE', 'aciertos', 'Aciertos', 'center', 1, 2],
            ['RESULTADOS_EJE', 'puntaje', 'Puntaje', 'center', 1, 3],
            ['RESULTADOS_EJE', 'porcentaje', 'Porcentaje', 'center', 1, 4],
            ['RESULTADOS_EJE', 'nivel', 'Nivel de Desempeño', 'left', 1, 5],
            ['RESULTADOS_EJE', 'observacion', 'Observación Académica', 'left', 0, 6],
            // HISTORIAL_PARTICIPACIONES
            ['HISTORIAL_PARTICIPACIONES', 'convocatoria', 'Convocatoria', 'left', 1, 1],
            ['HISTORIAL_PARTICIPACIONES', 'eje', 'Eje Temático', 'left', 1, 2],
            ['HISTORIAL_PARTICIPACIONES', 'plantel', 'Plantel EMS', 'left', 1, 3],
            ['HISTORIAL_PARTICIPACIONES', 'calificacion', 'Calificación', 'center', 1, 4],
            ['HISTORIAL_PARTICIPACIONES', 'estatus', 'Estatus', 'center', 1, 5],
            // PERFIL_RIASEC
            ['PERFIL_RIASEC', 'area', 'Área de Interés', 'left', 1, 1],
            ['PERFIL_RIASEC', 'afinidad', 'Afinidad (%)', 'center', 1, 2],
            ['PERFIL_RIASEC', 'nivel', 'Nivel Orientativo', 'center', 1, 3],
            ['PERFIL_RIASEC', 'descripcion', 'Descripción', 'left', 0, 4],
            // CARRERAS_AFINES
            ['CARRERAS_AFINES', 'carrera', 'Carrera ITNN', 'left', 1, 1],
            ['CARRERAS_AFINES', 'area', 'Área de Conocimiento', 'left', 1, 2],
            ['CARRERAS_AFINES', 'afinidad', 'Afinidad', 'center', 1, 3],
            ['CARRERAS_AFINES', 'modalidad', 'Modalidad', 'center', 0, 4],
            // INDICADORES_APTITUD
            ['INDICADORES_APTITUD', 'dimension', 'Dimensión', 'left', 1, 1],
            ['INDICADORES_APTITUD', 'puntaje', 'Puntaje Estimado', 'center', 1, 2],
            ['INDICADORES_APTITUD', 'percentil', 'Percentil', 'center', 1, 3],
            ['INDICADORES_APTITUD', 'nivel', 'Nivel Orientativo', 'left', 1, 4],
            // RESUMEN_PLANTEL
            ['RESUMEN_PLANTEL', 'plantel', 'Plantel EMS', 'left', 1, 1],
            ['RESUMEN_PLANTEL', 'subsistema', 'Subsistema', 'center', 1, 2],
            ['RESUMEN_PLANTEL', 'municipio', 'Municipio', 'left', 0, 3],
            ['RESUMEN_PLANTEL', 'participantes', 'Participantes', 'center', 1, 4],
            ['RESUMEN_PLANTEL', 'promedio', 'Promedio General', 'center', 1, 5],
        ];

        foreach ($columnas as $c) {
            DB::statement("
                INSERT INTO cat_origen_datos_columnas
                    (codigo_origen, codigo_columna, etiqueta_default, alineacion_default, visible_default, orden)
                VALUES (?, ?, ?, ?, ?, ?)
                ON DUPLICATE KEY UPDATE
                    etiqueta_default = VALUES(etiqueta_default),
                    alineacion_default = VALUES(alineacion_default),
                    visible_default = VALUES(visible_default),
                    orden = VALUES(orden)
            ", $c);
        }

        DB::statement("
            INSERT INTO cat_tipos_grafico_plantilla (codigo_tipo_grafico, nombre, descripcion, activo, orden)
            VALUES
                ('BARRAS_H', 'Barras Horizontales', 'Ideal para comparar ejes temáticos y áreas vocacionales con etiquetas largas.', 1, 1),
                ('BARRAS_V', 'Barras Verticales', 'Columnas verticales para comparar puntajes entre categorías.', 1, 2),
                ('RADAR', 'Radar / Telaraña', 'Visualización radial ideal para perfiles vocacionales y aptitudes.', 1, 3),
                ('DONA', 'Gráfico de Dona', 'Distribución porcentual con centro limpio para totales.', 1, 4),
                ('PROGRESO', 'Barras de Progreso', 'Indicadores compactos con porcentaje y barra institucional.', 1, 5)
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                activo = 1,
                orden = VALUES(orden)
        ");
    }

    private function crearVistasYProcedimientoActivacion(): void
    {
        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_origenes_datos_plantilla AS
            SELECT codigo_origen, nombre, descripcion, vista_sql, soporta_tabla, soporta_grafico, activo, orden
            FROM cat_origenes_datos_plantilla
            WHERE activo = 1
            ORDER BY orden ASC
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_origen_datos_columnas AS
            SELECT codigo_origen, codigo_columna, etiqueta_default, alineacion_default, visible_default, orden
            FROM cat_origen_datos_columnas
            ORDER BY codigo_origen ASC, orden ASC
        ");

        DB::unprepared("
            CREATE OR REPLACE VIEW vw_cat_tipos_grafico_plantilla AS
            SELECT codigo_tipo_grafico, nombre, descripcion, activo, orden
            FROM cat_tipos_grafico_plantilla
            WHERE activo = 1
            ORDER BY orden ASC
        ");

        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_activar_plantilla_por_tipo');
        DB::unprepared("
            CREATE PROCEDURE sp_doc_activar_plantilla_por_tipo(
                IN p_id_plantilla CHAR(26),
                IN p_codigo_convocatoria VARCHAR(32),
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                DECLARE v_tipo VARCHAR(30);
                DECLARE v_ver_id CHAR(26);

                SELECT codigo_tipo_documento INTO v_tipo
                FROM doc_plantillas
                WHERE id = p_id_plantilla
                LIMIT 1;

                IF v_tipo IS NOT NULL THEN
                    UPDATE doc_plantillas
                    SET estado_codigo = 'ARCHIVADA',
                        updated_at = NOW()
                    WHERE codigo_tipo_documento = v_tipo
                      AND id <> p_id_plantilla
                      AND estado_codigo = 'ACTIVA';

                    UPDATE doc_plantillas
                    SET estado_codigo = 'ACTIVA',
                        updated_at = NOW()
                    WHERE id = p_id_plantilla;

                    IF p_codigo_convocatoria IS NOT NULL AND p_codigo_convocatoria <> '' THEN
                        SELECT id INTO v_ver_id
                        FROM doc_plantillas_versiones
                        WHERE plantilla_id = p_id_plantilla
                        ORDER BY numero_version DESC
                        LIMIT 1;

                        IF v_ver_id IS NOT NULL THEN
                            UPDATE doc_convocatoria_plantillas
                            SET plantilla_id = p_id_plantilla,
                                plantilla_version_id = v_ver_id,
                                updated_at = NOW()
                            WHERE codigo_convocatoria = p_codigo_convocatoria
                              AND codigo_tipo_documento = v_tipo;
                        END IF;
                    END IF;
                END IF;

                SELECT p_id_plantilla AS id, v_tipo AS codigo_tipo_documento, 'ACTIVA' AS estado_codigo;
            END
        ");
    }

    private function extenderTiposDocumentoYCamposDinamicos(): void
    {
        $tipos = [
            ['KARDEX_INTEGRAL', 'KDX', 'Kárdex Integral de Resultados y Perfil Vocacional', 'Kárdex oficial con tabla de resultados por eje y gráfica orientativa.', 'ALUMNO', 0, 1],
            ['CORREO_ACTIVACION_DIRECTOR', 'CAD', 'Correo: Activación de Director de Plantel', 'Plantilla oficial de correo para activar cuenta de director EMS.', 'PLANTEL', 0, 0],
            ['CORREO_CREDENCIALES', 'CCR', 'Correo: Credenciales de Acceso de Alumno', 'Plantilla oficial de envío de credenciales de ingreso.', 'ALUMNO', 0, 0],
            ['CORREO_DOCUMENTO_OFICIAL', 'CDO', 'Correo: Envío de Documento Oficial', 'Plantilla de correo que acompaña la entrega de constancias o reconocimientos.', 'ALUMNO', 0, 0],
            ['CORREO_MFA', 'CMFA', 'Correo: Código de Verificación de Seguridad (MFA)', 'Plantilla oficial para envío de código temporal de verificación en dos pasos.', 'ALUMNO', 0, 0],
            ['CORREO_PRE_REGISTRO', 'CPR', 'Correo: Confirmación de Pre-Registro y Activación', 'Plantilla oficial de confirmación de inscripción y activación de cuenta.', 'ALUMNO', 0, 0],
            ['CORREO_RECUPERACION', 'CRC', 'Correo: Recuperación de Contraseña', 'Plantilla oficial para restablecimiento seguro de contraseña.', 'ALUMNO', 0, 0],
            ['CORREO_RESULTADOS', 'CRS', 'Correo: Notificación de Resultados de Evaluación', 'Plantilla oficial para notificar calificaciones y perfil vocacional.', 'ALUMNO', 0, 0],
        ];

        foreach ($tipos as $t) {
            DB::statement("
                INSERT INTO cat_tipos_documento_expedido
                    (codigo_tipo_documento, prefijo_folio, nombre, descripcion, destinatario_tipo, requiere_aprobacion_sub_acad, requiere_libro, regimen_foliacion, activo, created_at, updated_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW())
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    descripcion = VALUES(descripcion),
                    activo = 1,
                    updated_at = NOW()
            ", $t);
        }

        DB::statement("
            INSERT INTO cat_categorias_campos_dinamicos (codigo, nombre, icono_svg, orden, activo)
            VALUES ('CORREO', 'Correos y Accesos', 'mail', 6, 1)
            ON DUPLICATE KEY UPDATE nombre = VALUES(nombre), orden = 6, activo = 1
        ");

        $camposCorreo = [
            ['CORREO_CODIGO_MFA', 'CORREO', 'Código de Verificación', '{{correo.codigo_mfa}}', 'cuentas_acceso', 'codigo_mfa', '482910', 1],
            ['CORREO_ENLACE_ACCION', 'CORREO', 'Enlace de Acción', '{{correo.enlace_accion}}', 'cuentas_acceso', 'enlace_accion', 'https://retoiguana.itnn.edu.mx/activar', 2],
            ['CORREO_MINUTOS_VIGENCIA', 'CORREO', 'Vigencia (minutos)', '{{correo.minutos_vigencia}}', 'cuentas_acceso', 'minutos_vigencia', '15', 3],
            ['CORREO_USUARIO_ACCESO', 'CORREO', 'Usuario / Correo de Acceso', '{{correo.usuario_acceso}}', 'cuentas_acceso', 'email', 'estudiante@plantel.edu.mx', 4],
            ['CORREO_CLAVE_TEMPORAL', 'CORREO', 'Contraseña Temporal', '{{correo.clave_temporal}}', 'cuentas_acceso', 'clave_temporal', 'Iguana#2027', 5],
            ['CORREO_ESTADO_REGISTRO', 'CORREO', 'Estado del Registro', '{{correo.estado_registro}}', 'inscripciones', 'estado', 'VALIDADO POR COORDINACIÓN', 6],
            ['CORREO_TITULO_DOCUMENTO', 'CORREO', 'Título del Documento', '{{documento.titulo}}', 'doc_plantillas', 'titulo', 'Reconocimiento Oficial de Participación', 7],
            ['CORREO_RESUMEN_RESULTADOS', 'CORREO', 'Resumen de Resultados', '{{resultados.resumen}}', 'resultados_evaluacion', 'resumen', 'Promedio general: 94.5 · Perfil predominante: Investigativo', 8],
        ];

        foreach ($camposCorreo as $c) {
            DB::statement("
                INSERT INTO cat_campos_dinamicos
                    (codigo, categoria_codigo, etiqueta_visible, placeholder_token, tabla_origen, columna_origen, valor_ejemplo_sandbox, orden, activo)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    etiqueta_visible = VALUES(etiqueta_visible),
                    valor_ejemplo_sandbox = VALUES(valor_ejemplo_sandbox),
                    activo = 1
            ", $c);
        }
    }

    private function sembrarPlantillasKardexYCorreos(): void
    {
        $codigoConv = (string) (DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->value('codigo_convocatoria')
            ?? DB::table('convocatorias')->orderByDesc('anio')->value('codigo_convocatoria')
            ?? '');
        $anioConv = (int) (DB::table('convocatorias')->where('codigo_convocatoria', $codigoConv)->value('anio') ?? 2027);
        $curpAdmin = DB::table('personas')->whereIn('curp', ['ITNN000101HNNSAD00', 'ADMI010101HNNSXX01'])->value('curp');
        $drmService = app(DrmPasswordService::class);
        $logosSnapshot = (string) json_encode(['itnn' => 'images/logo_itnn.png', 'tecnm' => 'images/logo_tecnm.png'], JSON_UNESCAPED_UNICODE);
        $globalStyleJson = (string) json_encode([
            'font_family' => 'Montserrat, Inter, DejaVu Sans, sans-serif',
            'color' => '#11244D',
            'font_size_pt' => 10.5,
        ], JSON_UNESCAPED_UNICODE);

        $plantillas = [
            [
                'ulid' => '01JPLT59KARDEX1NTEGRAL0001',
                'ver_ulid' => '01JVER59KARDEX1NTEGRAL0001',
                'asig_ulid' => '01JASG59KARDEX1NTEGRAL0001',
                'id_plantilla' => "PLT-ITNN-{$anioConv}-KDX-OF001",
                'codigo_interno' => "INT-{$anioConv}-KDX-OF001",
                'titulo' => 'Kárdex Integral de Resultados y Perfil Vocacional',
                'tipo' => 'KARDEX_INTEGRAL',
                'prefijo' => 'KDX',
                'papel' => 'CARTA',
                'orientacion' => 'V',
                'mascara' => 'STANDARD_HEX',
                'schema' => [
                    'version' => '3.5',
                    'categoria_ui' => 'Kárdex y Resultados',
                    'elements' => [
                        [
                            'id' => 'kdx_hdr',
                            'type' => 'text',
                            'section' => 'Encabezado',
                            'name' => 'Encabezado Institucional',
                            'x' => 15, 'y' => 12, 'w' => 185, 'h' => 16,
                            'text' => 'INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT — KÁRDEX INTEGRAL RETO IGUANA',
                            'fitMode' => 'auto', 'minFontSize' => 9, 'maxLines' => 2,
                            'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 13, 'color' => '#11244D', 'bold' => true, 'align' => 'center'],
                        ],
                        [
                            'id' => 'kdx_line',
                            'type' => 'line',
                            'section' => 'Encabezado',
                            'name' => 'Línea Dorada',
                            'x' => 15, 'y' => 29, 'w' => 185, 'h' => 2,
                            'color' => '#FACC15',
                        ],
                        [
                            'id' => 'kdx_nom',
                            'type' => 'field',
                            'section' => 'Cuerpo',
                            'name' => 'Nombre del Participante',
                            'x' => 15, 'y' => 34, 'w' => 125, 'h' => 10,
                            'labelText' => 'ESTUDIANTE:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#0F766E', 'layout' => 'inline',
                            'token' => 'destinatario.nombre_completo',
                            'fitMode' => 'auto', 'minFontSize' => 9, 'maxLines' => 1,
                            'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 11, 'color' => '#11244D', 'bold' => true, 'align' => 'left'],
                        ],
                        [
                            'id' => 'kdx_curp',
                            'type' => 'field',
                            'section' => 'Cuerpo',
                            'name' => 'CURP',
                            'x' => 142, 'y' => 34, 'w' => 58, 'h' => 10,
                            'labelText' => 'CURP:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#0F766E', 'layout' => 'inline',
                            'token' => 'destinatario.curp',
                            'fitMode' => 'auto', 'minFontSize' => 8, 'maxLines' => 1,
                            'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 10, 'color' => '#1E293B', 'bold' => false, 'align' => 'left'],
                        ],
                        [
                            'id' => 'kdx_plantel',
                            'type' => 'field',
                            'section' => 'Cuerpo',
                            'name' => 'Plantel de Procedencia',
                            'x' => 15, 'y' => 45, 'w' => 185, 'h' => 10,
                            'labelText' => 'PLANTEL:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#0F766E', 'layout' => 'inline',
                            'token' => 'plantel.nombre_oficial',
                            'fitMode' => 'auto', 'minFontSize' => 8, 'maxLines' => 1,
                            'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 10, 'color' => '#1E293B', 'bold' => false, 'align' => 'left'],
                        ],
                        [
                            'id' => 'kdx_grid',
                            'type' => 'data_grid',
                            'section' => 'Cuerpo',
                            'name' => 'Tabla de Resultados por Eje',
                            'x' => 15, 'y' => 60, 'w' => 185, 'h' => 76,
                            'source_code' => 'RESULTADOS_EJE',
                            'title' => 'Desglose de Resultados por Eje Temático',
                            'borderStyle' => 'horizontal',
                            'zebra' => true,
                            'headerBg' => '#11244D',
                            'headerColor' => '#FFFFFF',
                            'columns' => [
                                ['key' => 'eje', 'label' => 'Eje Temático', 'visible' => true, 'align' => 'left'],
                                ['key' => 'aciertos', 'label' => 'Aciertos', 'visible' => true, 'align' => 'center'],
                                ['key' => 'puntaje', 'label' => 'Puntaje', 'visible' => true, 'align' => 'center'],
                                ['key' => 'porcentaje', 'label' => 'Porcentaje', 'visible' => true, 'align' => 'center'],
                                ['key' => 'nivel', 'label' => 'Nivel de Desempeño', 'visible' => true, 'align' => 'left'],
                            ],
                        ],
                        [
                            'id' => 'kdx_chart',
                            'type' => 'chart_block',
                            'section' => 'Cuerpo',
                            'name' => 'Gráfica de Perfil Vocacional',
                            'x' => 15, 'y' => 142, 'w' => 185, 'h' => 82,
                            'chart_type' => 'BARRAS_H',
                            'source_code' => 'PERFIL_RIASEC',
                            'title' => 'Perfil Orientativo de Áreas de Interés Vocacional',
                            'primaryColor' => '#0F766E',
                            'accentColor' => '#11244D',
                        ],
                        [
                            'id' => 'kdx_qr',
                            'type' => 'qr',
                            'section' => 'Pie de página',
                            'name' => 'Código QR de Verificación',
                            'x' => 172, 'y' => 234, 'w' => 28, 'h' => 28,
                            'showLogo' => true,
                        ],
                        [
                            'id' => 'kdx_folio',
                            'type' => 'field',
                            'section' => 'Pie de página',
                            'name' => 'Folio de Registro',
                            'x' => 15, 'y' => 246, 'w' => 150, 'h' => 10,
                            'labelText' => 'FOLIO OFICIAL:', 'showLabel' => true, 'labelBold' => true, 'labelColor' => '#11244D', 'layout' => 'inline',
                            'token' => 'registro.folio_principal',
                            'fitMode' => 'auto', 'minFontSize' => 8, 'maxLines' => 1,
                            'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 9.5, 'color' => '#334155', 'bold' => false, 'align' => 'left'],
                        ],
                    ],
                ],
            ],
            $this->definicionCorreo(
                '01JPLT59C0RRE0MFA000000001',
                '01JVER59C0RRE0MFA000000001',
                '01JASG59C0RRE0MFA000000001',
                "PLT-ITNN-{$anioConv}-CMFA-001",
                "INT-{$anioConv}-CMFA-001",
                'Correo: Código de Verificación de Seguridad',
                'CORREO_MFA',
                'CMFA',
                'Código de Verificación de Seguridad',
                'Hola {{destinatario.nombre_completo}}, utiliza el siguiente código de un solo uso para confirmar tu acceso seguro a la plataforma Reto Iguana ITNN:',
                '{{correo.codigo_mfa}}',
                'Este código tiene una vigencia de {{correo.minutos_vigencia}} minutos. Si no solicitaste este acceso, ignora este mensaje.',
                null
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0RECUPERAC002',
                '01JVER59C0RRE0RECUPERAC002',
                '01JASG59C0RRE0RECUPERAC002',
                "PLT-ITNN-{$anioConv}-CRC-001",
                "INT-{$anioConv}-CRC-001",
                'Correo: Recuperación de Contraseña',
                'CORREO_RECUPERACION',
                'CRC',
                'Restablecimiento de Contraseña',
                'Hola {{destinatario.nombre_completo}}, recibimos una solicitud para restablecer la contraseña de tu cuenta en Reto Iguana ITNN.',
                null,
                'El enlace de restablecimiento estará vigente durante {{correo.minutos_vigencia}} minutos. Si no realizaste esta solicitud, tu cuenta permanece protegida.',
                ['texto' => 'Restablecer Contraseña', 'url' => '{{correo.enlace_accion}}']
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0ACT1VD1R0003',
                '01JVER59C0RRE0ACT1VD1R0003',
                '01JASG59C0RRE0ACT1VD1R0003',
                "PLT-ITNN-{$anioConv}-CAD-001",
                "INT-{$anioConv}-CAD-001",
                'Correo: Activación de Director de Plantel EMS',
                'CORREO_ACTIVACION_DIRECTOR',
                'CAD',
                'Activación de Cuenta de Director de Plantel',
                'Estimado(a) {{destinatario.nombre_completo}}, su plantel {{plantel.nombre_oficial}} ha sido registrado en la Olimpiada del Conocimiento Reto Iguana ITNN.',
                'Usuario asignado: {{correo.usuario_acceso}}',
                'Por seguridad, complete la activación y defina su contraseña personal dentro de las próximas horas mediante el siguiente botón:',
                ['texto' => 'Activar Cuenta Institucional', 'url' => '{{correo.enlace_accion}}']
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0CREDENCIAL04',
                '01JVER59C0RRE0CREDENCIAL04',
                '01JASG59C0RRE0CREDENCIAL04',
                "PLT-ITNN-{$anioConv}-CCR-001",
                "INT-{$anioConv}-CCR-001",
                'Correo: Credenciales de Acceso de Alumno',
                'CORREO_CREDENCIALES',
                'CCR',
                'Credenciales Oficiales de Acceso',
                'Bienvenido(a) {{destinatario.nombre_completo}} a la Olimpiada del Conocimiento Reto Iguana del Instituto Tecnológico del Norte de Nayarit.',
                'Usuario: {{correo.usuario_acceso}} · Contraseña temporal: {{correo.clave_temporal}}',
                'Te recomendamos actualizar tu contraseña al ingresar por primera vez al portal oficial.',
                ['texto' => 'Ingresar a la Plataforma', 'url' => '{{correo.enlace_accion}}']
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0PREREG1ST005',
                '01JVER59C0RRE0PREREG1ST005',
                '01JASG59C0RRE0PREREG1ST005',
                "PLT-ITNN-{$anioConv}-CPR-001",
                "INT-{$anioConv}-CPR-001",
                'Correo: Confirmación de Pre-Registro y Activación',
                'CORREO_PRE_REGISTRO',
                'CPR',
                'Confirmación de Registro — Reto Iguana ITNN',
                'Hola {{destinatario.nombre_completo}}, tu registro del plantel {{plantel.nombre_oficial}} ha sido recibido con el folio {{registro.folio_principal}}.',
                'Estado actual: {{correo.estado_registro}}',
                'Activa tu acceso o consulta el seguimiento de tu inscripción en el portal oficial del ITNN:',
                ['texto' => 'Activar Cuenta y Consultar', 'url' => '{{correo.enlace_accion}}']
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0RESULTAD0006',
                '01JVER59C0RRE0RESULTAD0006',
                '01JASG59C0RRE0RESULTAD0006',
                "PLT-ITNN-{$anioConv}-CRS-001",
                "INT-{$anioConv}-CRS-001",
                'Correo: Notificación de Resultados de Evaluación',
                'CORREO_RESULTADOS',
                'CRS',
                'Resultados Oficiales Disponibles',
                'Hola {{destinatario.nombre_completo}}, ya se encuentran disponibles los resultados correspondientes al folio {{registro.folio_principal}}.',
                '{{resultados.resumen}}',
                'Puedes consultar el desglose completo y descargar tu constancia oficial desde tu panel de estudiante:',
                ['texto' => 'Consultar Mis Resultados', 'url' => '{{correo.enlace_accion}}']
            ),
            $this->definicionCorreo(
                '01JPLT59C0RRE0D0C0F1C1AL07',
                '01JVER59C0RRE0D0C0F1C1AL07',
                '01JASG59C0RRE0D0C0F1C1AL07',
                "PLT-ITNN-{$anioConv}-CDO-001",
                "INT-{$anioConv}-CDO-001",
                'Correo: Envío de Documento Oficial',
                'CORREO_DOCUMENTO_OFICIAL',
                'CDO',
                'Entrega de Documento Oficial — Reto Iguana ITNN',
                'Estimado(a) {{destinatario.nombre_completo}}, adjuntamos tu documento oficial "{{documento.titulo}}" con folio {{registro.folio_principal}}.',
                'Código de verificación pública: {{registro.codigo_corto_qr}}',
                'La autenticidad de este documento puede comprobarse en cualquier momento desde el portal de verificación oficial del ITNN:',
                ['texto' => 'Verificar Documento Oficial', 'url' => '{{correo.enlace_accion}}']
            ),
        ];

        foreach ($plantillas as $def) {
            if (DB::table('doc_plantillas')->where('id', $def['ulid'])->exists()) {
                continue;
            }

            $cred = $drmService->generarCredenciales($def['id_plantilla']);
            $schemaJson = (string) json_encode($def['schema'], JSON_UNESCAPED_UNICODE);

            DB::select('CALL sp_doc_guardar_plantilla(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)', [
                $def['ulid'],
                $def['id_plantilla'],
                $def['codigo_interno'],
                $def['titulo'],
                $def['tipo'],
                $def['prefijo'],
                'ACTIVO',
                'ACTIVA',
                $codigoConv !== '' ? $codigoConv : null,
                $anioConv,
                "Reto Iguana {$anioConv}",
                $def['papel'],
                $def['orientacion'],
                $def['mascara'],
                '#FFFFFF',
                $def['tipo'] === 'KARDEX_INTEGRAL' ? 1 : 0,
                0.05,
                $globalStyleJson,
                $cred['salt'],
                $cred['hash'],
                $cred['encrypted'],
                0,
                1,
                1,
                0,
                0,
                'Plantilla oficial homologada con la paleta institucional Reto Iguana ITNN.',
                $schemaJson,
                $curpAdmin ? (string) $curpAdmin : null,
            ]);

            DB::select('CALL sp_doc_publicar_version_plantilla(?, ?, ?, ?, ?)', [
                $def['ver_ulid'],
                $def['ulid'],
                $logosSnapshot,
                0,
                $curpAdmin ? (string) $curpAdmin : null,
            ]);

            if ($codigoConv !== '') {
                DB::select('CALL sp_doc_asignar_convocatoria_plantilla(?, ?, ?, ?, ?, ?, ?)', [
                    $def['asig_ulid'],
                    $codigoConv,
                    $def['tipo'],
                    null,
                    $def['ulid'],
                    $def['ver_ulid'],
                    $curpAdmin ? (string) $curpAdmin : null,
                ]);
            }
        }
    }

    /**
     * @param array{texto: string, url: string}|null $boton
     * @return array<string, mixed>
     */
    private function definicionCorreo(
        string $ulid,
        string $verUlid,
        string $asigUlid,
        string $idPlantilla,
        string $codigoInterno,
        string $titulo,
        string $tipo,
        string $prefijo,
        string $encabezado,
        string $intro,
        ?string $destacado,
        string $notaPie,
        ?array $boton
    ): array {
        $elements = [
            [
                'id' => 'mail_hdr',
                'type' => 'text',
                'section' => 'Encabezado',
                'name' => 'Encabezado Institucional',
                'x' => 14, 'y' => 12, 'w' => 182, 'h' => 16,
                'text' => 'INSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT · RETO IGUANA',
                'fitMode' => 'auto', 'minFontSize' => 9, 'maxLines' => 1,
                'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 12, 'color' => '#11244D', 'bold' => true, 'align' => 'center'],
            ],
            [
                'id' => 'mail_line',
                'type' => 'line',
                'section' => 'Encabezado',
                'name' => 'Línea Institucional',
                'x' => 14, 'y' => 29, 'w' => 182, 'h' => 2,
                'color' => '#0F766E',
            ],
            [
                'id' => 'mail_title',
                'type' => 'text',
                'section' => 'Cuerpo',
                'name' => 'Título del Correo',
                'x' => 14, 'y' => 36, 'w' => 182, 'h' => 14,
                'text' => $encabezado,
                'fitMode' => 'auto', 'minFontSize' => 11, 'maxLines' => 2,
                'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 16, 'color' => '#11244D', 'bold' => true, 'align' => 'left'],
            ],
            [
                'id' => 'mail_body',
                'type' => 'text',
                'section' => 'Cuerpo',
                'name' => 'Mensaje Principal',
                'x' => 14, 'y' => 54, 'w' => 182, 'h' => 28,
                'text' => $intro,
                'fitMode' => 'wrap', 'minFontSize' => 10, 'maxLines' => 0,
                'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 11.5, 'color' => '#1E293B', 'bold' => false, 'align' => 'left'],
            ],
        ];

        $yNext = 86;
        if ($destacado !== null) {
            $elements[] = [
                'id' => 'mail_highlight',
                'type' => 'text',
                'section' => 'Cuerpo',
                'name' => 'Recuadro Destacado',
                'x' => 24, 'y' => $yNext, 'w' => 162, 'h' => 20,
                'text' => $destacado,
                'fitMode' => 'auto', 'minFontSize' => 10, 'maxLines' => 2,
                'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 16, 'color' => '#0F766E', 'bold' => true, 'align' => 'center'],
            ];
            $yNext += 26;
        }

        if ($boton !== null) {
            $elements[] = [
                'id' => 'mail_cta',
                'type' => 'button',
                'section' => 'Cuerpo',
                'name' => 'Botón Principal',
                'x' => 55, 'y' => $yNext, 'w' => 100, 'h' => 14,
                'text' => $boton['texto'],
                'url' => $boton['url'],
                'bgColor' => '#0F766E',
                'textColor' => '#FFFFFF',
            ];
            $yNext += 22;
        }

        $elements[] = [
            'id' => 'mail_note',
            'type' => 'text',
            'section' => 'Pie de página',
            'name' => 'Nota Informativa',
            'x' => 14, 'y' => $yNext, 'w' => 182, 'h' => 22,
            'text' => $notaPie,
            'fitMode' => 'wrap', 'minFontSize' => 9, 'maxLines' => 0,
            'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 9.5, 'color' => '#475569', 'bold' => false, 'align' => 'left'],
        ];

        return [
            'ulid' => $ulid,
            'ver_ulid' => $verUlid,
            'asig_ulid' => $asigUlid,
            'id_plantilla' => $idPlantilla,
            'codigo_interno' => $codigoInterno,
            'titulo' => $titulo,
            'tipo' => $tipo,
            'prefijo' => $prefijo,
            'papel' => 'A4',
            'orientacion' => 'V',
            'mascara' => 'STANDARD_HEX',
            'schema' => [
                'version' => '3.5',
                'categoria_ui' => 'Correos Institucionales',
                'elements' => $elements,
            ],
        ];
    }

    private function invalidarCaches(): void
    {
        try {
            app(CacheInstitucionalService::class)->invalidarTodo();
        } catch (\Throwable) {
            // Entornos sin caché inicializada
        }
    }
};
