<?php

declare(strict_types=1);

use App\Domains\Reconocimientos\Services\DrmPasswordService;
use App\Services\CacheInstitucionalService;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * SPEC-002 · Permisos RBAC atómicos `document_templates.*`, tipo y plantilla oficial
 * `VERIFICADOR_OFICIAL` para el Estudio Unificado y procedimiento `sp_doc_guardar_qr_portal_config`
 * (CQRS estricto: cero ENUM, cero AUTO_INCREMENT, escrituras vía sp_* y lecturas vía vw_*).
 */
return new class extends Migration
{
    public function up(): void
    {
        $this->sembrarPermisosGranularesPlantillas();
        $this->crearProcedimientoConfigVerificadorQr();
        $this->sembrarTipoCamposYPlantillaVerificadorOficial();
        $this->invalidarCaches();
    }

    public function down(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_guardar_qr_portal_config');
        DB::statement("DELETE FROM doc_plantillas WHERE id = '01JPLT64VER1F1CAD0R0F1C001'");
        DB::statement("DELETE FROM cat_tipos_documento_expedido WHERE codigo_tipo_documento = 'VERIFICADOR_OFICIAL'");
        DB::statement("DELETE FROM cat_campos_dinamicos WHERE codigo IN ('VERIF_DICTAMEN_OFICIAL', 'VERIF_FECHA_VALIDACION', 'VERIF_SELLO_SHA256')");
        DB::statement("DELETE FROM rol_permisos WHERE codigo_permiso IN ('document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete')");
        DB::statement("DELETE FROM cat_permisos WHERE codigo_permiso IN ('document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete')");
        $this->invalidarCaches();
    }

    private function sembrarPermisosGranularesPlantillas(): void
    {
        $permisos = [
            [
                'document_templates.view',
                'Consultar catálogo y previsualizar plantillas documentales',
                'RECONOCIMIENTOS',
                'INSTITUTION',
                'Permite consultar el catálogo de plantillas y abrir el previsualizador en modo solo lectura.',
            ],
            [
                'document_templates.create_edit',
                'Crear, clonar y editar plantillas y verificador oficial QR',
                'RECONOCIMIENTOS',
                'INSTITUTION',
                'Permite crear plantillas, clonar diseños congelados, editar borradores y configurar el Verificador Oficial de Documentos.',
            ],
            [
                'document_templates.publish',
                'Publicar, aprobar y activar versiones oficiales de plantillas',
                'RECONOCIMIENTOS',
                'GLOBAL',
                'Permite publicar versiones inmutables, activar diseño vigente y asignar plantillas a convocatorias.',
            ],
            [
                'document_templates.delete',
                'Desactivar o archivar plantillas documentales sin borrado físico',
                'RECONOCIMIENTOS',
                'GLOBAL',
                'Permite desactivar/archivar plantillas conservando integridad histórica en el Libro Maestro.',
            ],
        ];

        foreach ($permisos as [$codigo, $nombre, $modulo, $ambito, $descripcion]) {
            DB::statement("
                INSERT INTO cat_permisos (codigo_permiso, nombre, modulo, codigo_ambito, descripcion, activo)
                VALUES (?, ?, ?, ?, ?, 1)
                ON DUPLICATE KEY UPDATE
                    nombre = VALUES(nombre),
                    modulo = VALUES(modulo),
                    codigo_ambito = VALUES(codigo_ambito),
                    descripcion = VALUES(descripcion),
                    activo = 1
            ", [$codigo, $nombre, $modulo, $ambito, $descripcion]);
        }

        $matrizRoles = [
            'SUPER_ADMIN' => ['document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete'],
            'ADM' => ['document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete'],
            'DIR_ITNN' => ['document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete'],
            'SUB_ACAD' => ['document_templates.view', 'document_templates.create_edit', 'document_templates.publish', 'document_templates.delete'],
            'DPTO_ACAD' => ['document_templates.view', 'document_templates.create_edit'],
            'DPTO_VINC' => ['document_templates.view', 'document_templates.create_edit'],
            'DPTO_ESC' => ['document_templates.view', 'document_templates.create_edit'],
        ];

        foreach ($matrizRoles as $rol => $codigosPermiso) {
            $existeRol = DB::table('cat_roles')->where('codigo_rol', $rol)->exists();
            if (! $existeRol) {
                continue;
            }
            foreach ($codigosPermiso as $perm) {
                DB::statement("
                    INSERT IGNORE INTO rol_permisos (codigo_rol, codigo_permiso)
                    VALUES (?, ?)
                ", [$rol, $perm]);
            }
        }
    }

    private function crearProcedimientoConfigVerificadorQr(): void
    {
        DB::unprepared('DROP PROCEDURE IF EXISTS sp_doc_guardar_qr_portal_config');
        DB::unprepared("
            CREATE PROCEDURE sp_doc_guardar_qr_portal_config(
                IN p_codigo VARCHAR(40),
                IN p_titulo_portal VARCHAR(160),
                IN p_subtitulo_portal VARCHAR(220),
                IN p_color_header CHAR(7),
                IN p_color_acento CHAR(7),
                IN p_mostrar_logos_header TINYINT(1),
                IN p_mostrar_preview_doc TINYINT(1),
                IN p_mostrar_libro_hash TINYINT(1),
                IN p_mostrar_sello_drm TINYINT(1),
                IN p_texto_vigente VARCHAR(255),
                IN p_texto_rectificado VARCHAR(255),
                IN p_texto_no_valido VARCHAR(255),
                IN p_pie_legal VARCHAR(300),
                IN p_config_extra_json LONGTEXT,
                IN p_curp_actor CHAR(18)
            )
            BEGIN
                UPDATE doc_qr_portal_config
                SET titulo_portal = COALESCE(NULLIF(TRIM(p_titulo_portal), ''), titulo_portal),
                    subtitulo_portal = COALESCE(NULLIF(TRIM(p_subtitulo_portal), ''), subtitulo_portal),
                    color_header = COALESCE(NULLIF(TRIM(p_color_header), ''), color_header),
                    color_acento = COALESCE(NULLIF(TRIM(p_color_acento), ''), color_acento),
                    mostrar_logos_header = COALESCE(p_mostrar_logos_header, mostrar_logos_header),
                    mostrar_preview_doc = COALESCE(p_mostrar_preview_doc, mostrar_preview_doc),
                    mostrar_libro_hash = COALESCE(p_mostrar_libro_hash, mostrar_libro_hash),
                    mostrar_sello_drm = COALESCE(p_mostrar_sello_drm, mostrar_sello_drm),
                    texto_vigente = COALESCE(NULLIF(TRIM(p_texto_vigente), ''), texto_vigente),
                    texto_rectificado = COALESCE(NULLIF(TRIM(p_texto_rectificado), ''), texto_rectificado),
                    texto_no_valido = COALESCE(NULLIF(TRIM(p_texto_no_valido), ''), texto_no_valido),
                    pie_legal = COALESCE(NULLIF(TRIM(p_pie_legal), ''), pie_legal),
                    config_extra_json = COALESCE(p_config_extra_json, config_extra_json),
                    updated_by = NULLIF(TRIM(p_curp_actor), ''),
                    updated_at = NOW()
                WHERE codigo = COALESCE(NULLIF(TRIM(p_codigo), ''), 'DEFAULT_ITNN');

                SELECT *
                FROM vw_doc_qr_portal_config
                WHERE codigo = COALESCE(NULLIF(TRIM(p_codigo), ''), 'DEFAULT_ITNN')
                LIMIT 1;
            END
        ");
    }

    private function sembrarTipoCamposYPlantillaVerificadorOficial(): void
    {
        DB::statement("
            INSERT INTO cat_tipos_documento_expedido
                (codigo_tipo_documento, prefijo_folio, nombre, descripcion, destinatario_tipo, requiere_aprobacion_sub_acad, requiere_libro, regimen_foliacion, activo, created_at, updated_at)
            VALUES
                ('VERIFICADOR_OFICIAL', 'VRF', 'Verificador Oficial de Documentos QR', 'Plantilla oficial de vista y constancia de validación criptográfica del Libro Maestro (cero exposición de CURP/DRM).', 'PLANTEL', 0, 0, 'LIBRO_MAESTRO_HEX', 1, NOW(), NOW())
            ON DUPLICATE KEY UPDATE
                nombre = VALUES(nombre),
                descripcion = VALUES(descripcion),
                activo = 1,
                updated_at = NOW()
        ");

        $campos = [
            ['VERIF_DICTAMEN_OFICIAL', 'LIBRO_MAESTRO', 'Dictamen de Vigencia', '{{verificacion.dictamen}}', 'doc_emisiones_reconocimientos', 'estado_codigo', 'VIGENTE', 17],
            ['VERIF_FECHA_VALIDACION', 'LIBRO_MAESTRO', 'Fecha y Hora de Validación', '{{verificacion.fecha_consulta}}', 'doc_bitacora_accesos', 'consultado_at', '08/12/2026 14:30:00', 18],
            ['VERIF_SELLO_SHA256', 'LIBRO_MAESTRO', 'Huella SHA-256 Verificada', '{{verificacion.sha256_resumen}}', 'doc_emisiones_reconocimientos', 'sha256_documento', 'a94f8e12c0b74d31f59e08aa...', 19],
        ];

        foreach ($campos as $c) {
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

        $existePlantilla = DB::table('doc_plantillas')->where('id', '01JPLT64VER1F1CAD0R0F1C001')->exists();
        if ($existePlantilla) {
            return;
        }

        $idPlantilla = 'PLT-ITNN-2027-VRF-OF001';
        $drm = app(DrmPasswordService::class)->generarCredenciales($idPlantilla);

        $schemaVerificador = [
            'version' => '3.6',
            'categoria_ui' => 'Verificador Oficial QR',
            'total_pages' => 1,
            'elements' => [
                [
                    'id' => 'vrf_logo_tecnm',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo TecNM',
                    'logoCode' => 'LOGO_TECNM',
                    'src' => '/images/logos/logo_tecnm.png',
                    'x' => 16, 'y' => 12, 'w' => 36, 'h' => 15,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'vrf_titulo',
                    'type' => 'text',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Encabezado Verificador Oficial',
                    'x' => 54, 'y' => 13, 'w' => 108, 'h' => 15,
                    'text' => "VERIFICACIÓN OFICIAL DE DOCUMENTOS\nINSTITUTO TECNOLÓGICO DEL NORTE DE NAYARIT",
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 10.5, 'color' => '#11244D', 'bold' => true, 'align' => 'center'],
                ],
                [
                    'id' => 'vrf_logo_itnn',
                    'type' => 'logo',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Logo Oficial ITNN',
                    'logoCode' => 'LOGO_PRINCIPAL',
                    'src' => '/images/logos/logo_itnn.png',
                    'x' => 164, 'y' => 12, 'w' => 36, 'h' => 15,
                    'fit' => 'contain',
                ],
                [
                    'id' => 'vrf_linea_oro',
                    'type' => 'line',
                    'section' => 'Encabezado',
                    'page' => 1,
                    'name' => 'Pleca Dorada Institucional',
                    'x' => 16, 'y' => 30, 'w' => 184, 'h' => 1.8,
                    'color' => '#D4AF37',
                ],
                [
                    'id' => 'vrf_dictamen',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Dictamen Oficial del Libro Maestro',
                    'x' => 16, 'y' => 38, 'w' => 184, 'h' => 14,
                    'text' => 'DICTAMEN DE AUTENTICIDAD: {{verificacion.dictamen}}',
                    'style' => ['fontFamily' => 'Montserrat, sans-serif', 'fontSize' => 13, 'color' => '#0F766E', 'bold' => true, 'align' => 'center'],
                ],
                [
                    'id' => 'vrf_cuerpo_datos',
                    'type' => 'text',
                    'section' => 'Cuerpo',
                    'page' => 1,
                    'name' => 'Ficha Pública sin Exposición de CURP',
                    'x' => 16, 'y' => 58, 'w' => 184, 'h' => 76,
                    'text' => "Folio Oficial: {{registro.folio_principal}}\nCódigo Corto QR: {{registro.codigo_corto_qr}}\nTitular Acreditado: {{destinatario.nombre_completo}}\nPlantel EMS: {{plantel.nombre_oficial}}\nCertamen / Evento: {{certamen.nombre}}\nLibro Maestro: Libro {{registro.libro}} · Hoja {{registro.hoja}} · Registro {{registro.numero}}\nFecha de Emisión: {{registro.fecha_emision}}\nFecha de Validación: {{verificacion.fecha_consulta}}\nSello Criptográfico SHA-256: {{verificacion.sha256_resumen}}",
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 9.8, 'color' => '#1E293B', 'bold' => false, 'align' => 'left', 'lineHeight' => 1.55],
                ],
                [
                    'id' => 'vrf_qr',
                    'type' => 'qr',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Código QR de Re-Verificación Pública',
                    'x' => 86, 'y' => 148, 'w' => 44, 'h' => 44,
                    'showUrlCaption' => true,
                ],
                [
                    'id' => 'vrf_pie',
                    'type' => 'text',
                    'section' => 'Pie de página',
                    'page' => 1,
                    'name' => 'Leyenda Criptográfica Legal',
                    'x' => 16, 'y' => 204, 'w' => 184, 'h' => 16,
                    'text' => 'Comprobante público generado por el Portal de Verificación Oficial del ITNN. En cumplimiento de protección de datos personales, este documento omite la CURP y claves criptográficas internas.',
                    'style' => ['fontFamily' => 'Inter, sans-serif', 'fontSize' => 8, 'color' => '#475569', 'bold' => false, 'align' => 'center'],
                ],
            ],
        ];

        $qrConfigId = DB::table('doc_qr_portal_config')->where('codigo', 'DEFAULT_ITNN')->value('id');

        DB::statement("
            INSERT INTO doc_plantillas (
                id, id_plantilla, codigo_interno, titulo, codigo_tipo_documento, prefijo_folio,
                origen_categoria_codigo, estado_codigo, codigo_convocatoria, anio_evento, nombre_evento,
                qr_portal_config_id, papel_codigo, orientacion, mascara_folio_codigo, color_fondo,
                borde_decorativo, opacidad_marca_agua, global_style_json,
                drm_salt, drm_owner_password_hash, drm_owner_password_enc, drm_vectorizar_fuentes,
                congelada, schema_json, created_at, updated_at
            ) VALUES (
                '01JPLT64VER1F1CAD0R0F1C001', ?, 'INT-2027-VRF-OF001',
                'Comprobante y Vista del Verificador Oficial de Documentos QR',
                'VERIFICADOR_OFICIAL', 'VRF',
                'ACTIVO', 'ACTIVA', NULL, 2027, 'Reto Iguana 2027',
                ?, 'CARTA', 'V', 'STANDARD_HEX', '#FFFFFF',
                1, 0.06, ?,
                ?, ?, ?, 0,
                0, ?, NOW(), NOW()
            )
        ", [
            $idPlantilla,
            $qrConfigId,
            json_encode(['font_family' => 'Montserrat, Inter, sans-serif', 'color' => '#11244D', 'font_size_pt' => 10.5], JSON_UNESCAPED_UNICODE),
            $drm['salt'],
            $drm['hash'],
            $drm['encrypted'],
            json_encode($schemaVerificador, JSON_UNESCAPED_UNICODE),
        ]);
    }

    private function invalidarCaches(): void
    {
        try {
            app(CacheInstitucionalService::class)->invalidarTodo();
        } catch (\Throwable) {
            // Sin caché activa
        }
    }
};
