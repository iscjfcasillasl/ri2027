<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // =========================================================================
        // 1. CATÁLOGO DE TIPOS DE DOCUMENTOS EXPEDIDOS (5NF, SIN ENUM)
        // =========================================================================
        if (!Schema::hasTable('cat_tipos_documento_expedido')) {
            Schema::create('cat_tipos_documento_expedido', function (Blueprint $table) {
                $table->string('codigo_tipo_documento', 30)->primary(); // DIPLOMA_GANADOR, CONSTANCIA_PART, etc.
                $table->string('nombre', 100);
                $table->text('descripcion')->nullable();
                $table->string('destinatario_tipo', 20); // ALUMNO, DOCENTE, PLANTEL
                $table->boolean('activo')->default(true);
                $table->timestamps();
            });

            $tiposBase = [
                [
                    'codigo_tipo_documento' => 'DIPLOMA_GANADOR',
                    'nombre' => 'Diploma de Mérito y Lugar Académico',
                    'descripcion' => 'Expedido a estudiantes con 1er, 2do o 3er lugar en su área de conocimiento.',
                    'destinatario_tipo' => 'ALUMNO',
                ],
                [
                    'codigo_tipo_documento' => 'CONSTANCIA_PARTICIPANTE',
                    'nombre' => 'Constancia Oficial de Participación',
                    'descripcion' => 'Expedida a sustentantes que completaron la evaluación oficial.',
                    'destinatario_tipo' => 'ALUMNO',
                ],
                [
                    'codigo_tipo_documento' => 'CONSTANCIA_ASESOR',
                    'nombre' => 'Reconocimiento a Docente Asesor',
                    'descripcion' => 'Expedido a profesores que fungieron como tutores académicos de estudiantes.',
                    'destinatario_tipo' => 'DOCENTE',
                ],
                [
                    'codigo_tipo_documento' => 'RECONOCIMIENTO_PLANTEL',
                    'nombre' => 'Reconocimiento Institucional a Escuela EMS',
                    'descripcion' => 'Expedido al plantel participante por su compromiso y destacada delegación.',
                    'destinatario_tipo' => 'PLANTEL',
                ],
                [
                    'codigo_tipo_documento' => 'MENCION_HONORIFICA',
                    'nombre' => 'Mención Honorífica por Desempeño Sobresaliente',
                    'descripcion' => 'Reconocimiento especial colegiado emitido por el Comité Académico.',
                    'destinatario_tipo' => 'ALUMNO',
                ],
            ];

            foreach ($tiposBase as $tipo) {
                DB::table('cat_tipos_documento_expedido')->updateOrInsert(
                    ['codigo_tipo_documento' => $tipo['codigo_tipo_documento']],
                    array_merge($tipo, ['created_at' => now(), 'updated_at' => now()])
                );
            }
        }

        // =========================================================================
        // 2. CONFIGURACIÓN DE PLANTILLAS DE RECONOCIMIENTOS Y DIPLOMAS
        // =========================================================================
        if (!Schema::hasTable('plantillas_reconocimientos')) {
            Schema::create('plantillas_reconocimientos', function (Blueprint $table) {
                $table->string('codigo_plantilla', 40)->primary(); // PK Natural (ej. PLANTILLA-DIP-2027)
                $table->string('nombre_plantilla', 150);
                $table->string('codigo_tipo_documento', 30);
                $table->string('codigo_convocatoria', 20);

                // Activos Visuales y Diseño
                $table->string('ruta_encabezado', 255)->nullable(); // Logotipos oficiales SEP/TecNM/ITNN
                $table->string('ruta_fondo', 255)->nullable();      // Papel seguridad / marca de agua
                $table->string('ruta_pie_pagina', 255)->nullable();  // Pleca inferior institucional
                $table->string('color_texto_principal', 10)->default('#1b396a');
                $table->string('color_texto_acento', 10)->default('#d97706');
                $table->string('fuente_familia', 50)->default('Inter');
                $table->string('orientacion', 15)->default('HORIZONTAL'); // HORIZONTAL, VERTICAL

                // Textos Formales
                $table->text('texto_introductorio')->nullable();
                $table->text('texto_motivo')->nullable();
                $table->text('texto_legal_acreditacion')->nullable();

                // Firmas Digitales y Autoridades del Certificado
                $table->string('nombre_firmante_1', 150)->nullable();
                $table->string('cargo_firmante_1', 150)->nullable();
                $table->string('ruta_sello_o_firma_1', 255)->nullable();

                $table->string('nombre_firmante_2', 150)->nullable();
                $table->string('cargo_firmante_2', 150)->nullable();
                $table->string('ruta_sello_o_firma_2', 255)->nullable();

                $table->string('algoritmo_firma', 30)->default('SHA256withRSA');

                // Código QR y Enlace de Verificación Pública
                $table->boolean('incluye_codigo_qr')->default(true);
                $table->string('url_validacion_base', 255)->default('/verificar-documento');
                $table->boolean('activo')->default(true);
                $table->timestamps();

                $table->foreign('codigo_tipo_documento')
                    ->references('codigo_tipo_documento')
                    ->on('cat_tipos_documento_expedido')
                    ->onUpdate('cascade');

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade');
            });

            $convocatoriaActual = DB::table('convocatorias')->where('codigo_convocatoria', 'CONV2027')->exists()
                ? 'CONV2027'
                : (DB::table('convocatorias')->value('codigo_convocatoria') ?? 'CONV2027');

            // Semilla de plantilla base para diplomas 2027
            DB::table('plantillas_reconocimientos')->updateOrInsert(
                ['codigo_plantilla' => 'PLANTILLA-DIPLOMA-RI2027'],
                [
                    'nombre_plantilla' => 'Diploma Oficial de Ganador Reto Iguana 2027',
                    'codigo_tipo_documento' => 'DIPLOMA_GANADOR',
                    'codigo_convocatoria' => $convocatoriaActual,
                    'ruta_encabezado' => 'img/encabezado_documentos_oficiales.png',
                    'ruta_fondo' => 'img/fondo_diploma_reto_iguana.png',
                    'ruta_pie_pagina' => 'img/pie_documentos_tecnm.png',
                    'color_texto_principal' => '#1b396a',
                    'color_texto_acento' => '#b45309',
                    'fuente_familia' => 'Inter, sans-serif',
                    'orientacion' => 'HORIZONTAL',
                    'texto_introductorio' => 'El Tecnológico Nacional de México a través del Instituto Tecnológico del Norte de Nayarit y el Comité Académico de la Olimpiada Regional del Conocimiento:',
                    'texto_motivo' => 'Por su brillante desempeño intelectual, dedicación y haber obtenido una posición de honor en la Gran Final Presencial.',
                    'texto_legal_acreditacion' => 'Documento oficial con validez académica y certificación electrónica con sello digital y código QR inviolable.',
                    'nombre_firmante_1' => 'M.C. Dirección General ITNN',
                    'cargo_firmante_1' => 'Director General del ITNN',
                    'nombre_firmante_2' => 'Dr. Coordinación Académica',
                    'cargo_firmante_2' => 'Presidente del Comité Evaluador',
                    'algoritmo_firma' => 'SHA256withRSA',
                    'incluye_codigo_qr' => true,
                    'url_validacion_base' => '/verificar-documento',
                    'activo' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]
            );
        }

        // =========================================================================
        // 3. REGISTRO Y FOLIADO INVIOLABLE DE DOCUMENTOS EXPEDIDOS
        // =========================================================================
        if (!Schema::hasTable('documentos_expedidos')) {
            Schema::create('documentos_expedidos', function (Blueprint $table) {
                $table->string('folio_documento', 35)->primary(); // PK Natural (ej. FOL-RI27-DIP-0001)
                $table->string('codigo_plantilla', 40);
                $table->string('codigo_convocatoria', 20);
                $table->string('codigo_tipo_documento', 30);
                $table->string('tipo_destinatario', 20); // ALUMNO, DOCENTE, PLANTEL

                $table->char('curp_destinatario', 18)->nullable();
                $table->string('clave_plantel_destinatario', 30)->nullable();
                $table->string('nombre_impreso_destinatario', 255);
                $table->string('texto_distincion', 255);

                // Criptografía y Sello Digital Inmutable
                $table->char('sello_digital_hash', 64);
                $table->text('cadena_original_firma');
                $table->text('codigo_qr_contenido');

                $table->dateTime('fecha_expedicion');
                $table->char('expedido_por_curp', 18)->nullable();
                $table->string('codigo_estado', 15)->default('EMITIDO'); // EMITIDO, CANCELADO, REVOCADO
                $table->timestamps();

                $table->foreign('codigo_plantilla')
                    ->references('codigo_plantilla')
                    ->on('plantillas_reconocimientos')
                    ->onUpdate('cascade');

                $table->foreign('codigo_convocatoria')
                    ->references('codigo_convocatoria')
                    ->on('convocatorias')
                    ->onUpdate('cascade');

                $table->foreign('codigo_tipo_documento')
                    ->references('codigo_tipo_documento')
                    ->on('cat_tipos_documento_expedido')
                    ->onUpdate('cascade');

                $table->foreign('curp_destinatario')
                    ->references('curp')
                    ->on('personas')
                    ->onUpdate('cascade');

                $table->foreign('clave_plantel_destinatario')
                    ->references('clave_plantel')
                    ->on('planteles_medio_superior')
                    ->onUpdate('cascade');
            });
        }

        // =========================================================================
        // 4. VISTAS SQL PARA GESTIÓN DE PLANTILLAS Y DOCUMENTOS FOLIADOS
        // =========================================================================
        DB::statement("DROP VIEW IF EXISTS vw_plantillas_reconocimientos_detalle");
        DB::statement("
            CREATE VIEW vw_plantillas_reconocimientos_detalle AS
            SELECT 
                p.codigo_plantilla,
                p.nombre_plantilla,
                p.codigo_tipo_documento,
                t.nombre AS nombre_tipo_documento,
                t.destinatario_tipo,
                p.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                p.ruta_encabezado,
                p.ruta_fondo,
                p.ruta_pie_pagina,
                p.orientacion,
                p.color_texto_principal,
                p.color_texto_acento,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2,
                p.incluye_codigo_qr,
                p.url_validacion_base,
                p.activo,
                p.created_at,
                p.updated_at
            FROM plantillas_reconocimientos p
            INNER JOIN cat_tipos_documento_expedido t ON p.codigo_tipo_documento = t.codigo_tipo_documento
            INNER JOIN convocatorias c ON p.codigo_convocatoria = c.codigo_convocatoria
        ");

        DB::statement("DROP VIEW IF EXISTS vw_documentos_expedidos_detalle");
        DB::statement("
            CREATE VIEW vw_documentos_expedidos_detalle AS
            SELECT 
                d.folio_documento,
                d.codigo_plantilla,
                p.nombre_plantilla,
                d.codigo_convocatoria,
                c.nombre AS nombre_convocatoria,
                d.codigo_tipo_documento,
                t.nombre AS nombre_tipo_documento,
                d.tipo_destinatario,
                d.curp_destinatario,
                d.clave_plantel_destinatario,
                COALESCE(pms.nombre, 'Plantel No Especificado') AS nombre_plantel_destinatario,
                sub.nombre AS nombre_subsistema_plantel,
                d.nombre_impreso_destinatario,
                d.texto_distincion,
                d.sello_digital_hash,
                d.cadena_original_firma,
                d.codigo_qr_contenido,
                d.fecha_expedicion,
                d.codigo_estado,
                p.ruta_fondo,
                p.ruta_encabezado,
                p.ruta_pie_pagina,
                p.nombre_firmante_1,
                p.cargo_firmante_1,
                p.nombre_firmante_2,
                p.cargo_firmante_2
            FROM documentos_expedidos d
            INNER JOIN plantillas_reconocimientos p ON d.codigo_plantilla = p.codigo_plantilla
            INNER JOIN cat_tipos_documento_expedido t ON d.codigo_tipo_documento = t.codigo_tipo_documento
            INNER JOIN convocatorias c ON d.codigo_convocatoria = c.codigo_convocatoria
            LEFT JOIN planteles_medio_superior pms ON d.clave_plantel_destinatario = pms.clave_plantel
            LEFT JOIN cat_subsistemas sub ON (pms.codigo_subsistema = sub.codigo_subsistema OR pms.codigo_subsistema = sub.cve_subsistema)
        ");

        // =========================================================================
        // 5. PROCEDIMIENTO ALMACENADO PARA EXPEDICIÓN Y FOLIADO INVIOLABLE
        // =========================================================================
        DB::statement("DROP PROCEDURE IF EXISTS sp_expedir_documento_foliado");
        DB::statement("
            CREATE PROCEDURE sp_expedir_documento_foliado(
                IN p_codigo_plantilla VARCHAR(40),
                IN p_tipo_destinatario VARCHAR(20),
                IN p_curp_destinatario VARCHAR(18),
                IN p_clave_plantel VARCHAR(30),
                IN p_nombre_impreso VARCHAR(255),
                IN p_texto_distincion VARCHAR(255),
                IN p_curp_expedidor VARCHAR(18),
                OUT p_folio_generado VARCHAR(35),
                OUT p_sello_hash VARCHAR(64),
                OUT p_url_qr VARCHAR(255)
            )
            BEGIN
                DECLARE v_codigo_convocatoria VARCHAR(20);
                DECLARE v_codigo_tipo_doc VARCHAR(30);
                DECLARE v_url_base VARCHAR(255);
                DECLARE v_consecutivo INT DEFAULT 1;
                DECLARE v_prefijo VARCHAR(15);
                DECLARE v_cadena_original TEXT;
                DECLARE v_ahora DATETIME;

                SET v_ahora = NOW();

                -- 1. Obtener metadatos de la plantilla
                SELECT codigo_convocatoria, codigo_tipo_documento, url_validacion_base 
                INTO v_codigo_convocatoria, v_codigo_tipo_doc, v_url_base
                FROM plantillas_reconocimientos
                WHERE codigo_plantilla = p_codigo_plantilla;

                IF v_codigo_convocatoria IS NULL THEN
                    SIGNAL SQLSTATE '45000'
                    SET MESSAGE_TEXT = 'La plantilla especificada no existe o no está activa.';
                END IF;

                -- 2. Generar Folio Institucional: FOL-RI27-TIPO-XXXXX
                SELECT COUNT(*) + 1 INTO v_consecutivo 
                FROM documentos_expedidos 
                WHERE codigo_convocatoria = v_codigo_convocatoria;

                SET v_prefijo = CASE 
                    WHEN v_codigo_tipo_doc = 'DIPLOMA_GANADOR' THEN 'DIP'
                    WHEN v_codigo_tipo_doc = 'CONSTANCIA_ASESOR' THEN 'DOC'
                    WHEN v_codigo_tipo_doc = 'RECONOCIMIENTO_PLANTEL' THEN 'ESC'
                    ELSE 'REC'
                END;

                SET p_folio_generado = CONCAT('FOL-RI27-', v_prefijo, '-', LPAD(v_consecutivo, 5, '0'));

                -- 3. Construir Cadena Original de Integridad
                SET v_cadena_original = CONCAT_WS(
                    '||',
                    p_folio_generado,
                    p_codigo_plantilla,
                    v_codigo_convocatoria,
                    v_codigo_tipo_doc,
                    p_tipo_destinatario,
                    COALESCE(p_curp_destinatario, 'PLANTEL'),
                    COALESCE(p_clave_plantel, 'SEDE'),
                    p_nombre_impreso,
                    p_texto_distincion,
                    DATE_FORMAT(v_ahora, '%Y-%m-%d %H:%i:%s'),
                    'SELLO_OFICIAL_ITNN_RETO_IGUANA'
                );

                -- 4. Generar Sello Digital Criptográfico SHA-256
                SET p_sello_hash = SHA2(v_cadena_original, 256);

                -- 5. Generar URL de Validación para Código QR
                SET p_url_qr = CONCAT(v_url_base, '/', p_folio_generado);

                -- 6. Insertar documento expedido
                INSERT INTO documentos_expedidos (
                    folio_documento,
                    codigo_plantilla,
                    codigo_convocatoria,
                    codigo_tipo_documento,
                    tipo_destinatario,
                    curp_destinatario,
                    clave_plantel_destinatario,
                    nombre_impreso_destinatario,
                    texto_distincion,
                    sello_digital_hash,
                    cadena_original_firma,
                    codigo_qr_contenido,
                    fecha_expedicion,
                    expedido_por_curp,
                    codigo_estado,
                    created_at,
                    updated_at
                ) VALUES (
                    p_folio_generado,
                    p_codigo_plantilla,
                    v_codigo_convocatoria,
                    v_codigo_tipo_doc,
                    p_tipo_destinatario,
                    p_curp_destinatario,
                    p_clave_plantel,
                    p_nombre_impreso,
                    p_texto_distincion,
                    p_sello_hash,
                    v_cadena_original,
                    p_url_qr,
                    v_ahora,
                    p_curp_expedidor,
                    'EMITIDO',
                    v_ahora,
                    v_ahora
                );
            END
        ");
    }

    public function down(): void
    {
        DB::statement("DROP PROCEDURE IF EXISTS sp_expedir_documento_foliado");
        DB::statement("DROP VIEW IF EXISTS vw_documentos_expedidos_detalle");
        DB::statement("DROP VIEW IF EXISTS vw_plantillas_reconocimientos_detalle");

        Schema::dropIfExists('documentos_expedidos');
        Schema::dropIfExists('plantillas_reconocimientos');
        Schema::dropIfExists('cat_tipos_documento_expedido');
    }
};
