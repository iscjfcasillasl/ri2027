<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\PlantillaDatosOrigenService;
use App\Mail\ActivacionDirectorPlantelMailable;
use App\Mail\CredencialesAlumno;
use App\Mail\EnvioDocumentoOficialAlumnoMailable;
use App\Mail\NotificacionCodigoMfaMailable;
use App\Mail\NotificacionPreRegistroMailable;
use App\Mail\NotificacionRecuperacionMailable;
use App\Mail\NotificacionResultadosEvaluacionMailable;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class Pla159EstudioUnificadoPlantillasDataGridGraficosYCorreosTest extends TestCase
{
    public function test_fase0_catalogos_origenes_graficos_y_semillas_kardex_y_correos_existen(): void
    {
        $this->assertFileExists(base_path('../docs/auditoria/INFORME_FASE0_INTEGRACION_ESTUDIO_PLANTILLAS.md'));
        $this->assertFileExists(base_path('../planes/PLA-159_estudio_unificado_plantillas_datagrid_graficos_y_correos.md'));

        $catalogo = app(PlantillaDatosOrigenService::class)->obtenerCatalogoCompleto();
        $this->assertGreaterThanOrEqual(6, count($catalogo['origenes']));
        $this->assertCount(5, $catalogo['tipos_grafico']);

        $tiposRequeridos = [
            'KARDEX_INTEGRAL',
            'CORREO_MFA',
            'CORREO_RECUPERACION',
            'CORREO_ACTIVACION_DIRECTOR',
            'CORREO_CREDENCIALES',
            'CORREO_PRE_REGISTRO',
            'CORREO_RESULTADOS',
            'CORREO_DOCUMENTO_OFICIAL',
        ];

        foreach ($tiposRequeridos as $tipo) {
            $activa = DB::table('vw_doc_plantillas')
                ->where('codigo_tipo_documento', $tipo)
                ->where('estado_codigo', 'ACTIVA')
                ->first();
            $this->assertNotNull($activa, "Debe existir una plantilla ACTIVA para {$tipo}.");
        }
    }

    public function test_render_datagrid_editable_y_los_cinco_tipos_de_grafico_svg(): void
    {
        $renderService = app(DocumentRenderService::class);
        $tiposGrafico = ['BARRAS_H', 'BARRAS_V', 'RADAR', 'DONA', 'PROGRESO'];

        foreach ($tiposGrafico as $tipoGraf) {
            $plantilla = [
                'titulo' => "Kárdex Prueba {$tipoGraf}",
                'papel_codigo' => 'CARTA',
                'orientacion' => 'V',
                'color_fondo' => '#FFFFFF',
                'borde_decorativo' => true,
                'schema_json' => json_encode([
                    'elements' => [
                        [
                            'id' => 'dg1',
                            'type' => 'data_grid',
                            'x' => 15, 'y' => 30, 'w' => 180, 'h' => 60,
                            'source_code' => 'RESULTADOS_EJE',
                            'title' => 'Tabla Personalizada de Ejes',
                            'borderStyle' => 'horizontal',
                            'zebra' => true,
                            'columns' => [
                                ['key' => 'puntaje', 'label' => 'Calificación Final', 'visible' => true, 'align' => 'center'],
                                ['key' => 'eje', 'label' => 'Materia STEM', 'visible' => true, 'align' => 'left'],
                                ['key' => 'aciertos', 'label' => 'Columna Oculta', 'visible' => false, 'align' => 'center'],
                            ],
                        ],
                        [
                            'id' => 'ch1',
                            'type' => 'chart_block',
                            'x' => 15, 'y' => 100, 'w' => 180, 'h' => 75,
                            'chart_type' => $tipoGraf,
                            'source_code' => 'PERFIL_RIASEC',
                            'title' => "Gráfico {$tipoGraf}",
                            'primaryColor' => '#0F766E',
                            'accentColor' => '#11244D',
                        ],
                    ],
                ], JSON_UNESCAPED_UNICODE),
            ];

            $html = $renderService->renderizarHtmlDocumento($plantilla, [
                'destinatario' => ['nombre_completo' => 'Sofía Prueba ITNN'],
            ]);

            $this->assertStringContainsString('Tabla Personalizada de Ejes', $html);
            $this->assertStringContainsString('Calificación Final', $html);
            $this->assertStringContainsString('Materia STEM', $html);
            $this->assertStringNotContainsString('Columna Oculta', $html);
            $this->assertStringContainsString('<svg viewBox="0 0 460 190"', $html);
            $this->assertStringContainsString("Gráfico {$tipoGraf}", $html);
        }
    }

    public function test_todos_los_correos_transaccionales_renderizan_desde_plantillas_activas_sin_tokens_crudos(): void
    {
        $mailables = [
            new NotificacionCodigoMfaMailable('Sofía Martínez', 'TEST010101HNNTST01', '739201', 15),
            new NotificacionRecuperacionMailable('TEST010101HNNTST01', 'sofia@itnn.edu.mx', 'https://retoiguana.itnn.edu.mx/reset/abc', '60'),
            new ActivacionDirectorPlantelMailable('Dir. Prueba', 'TEST010101HNNTST02', 'dir@plantel.edu.mx', 'CBTis 100', '18DCT0100X', 'CONV2027', 'Reto Iguana 2027', 'https://retoiguana.itnn.edu.mx/activar/xyz', true),
            new CredencialesAlumno('Carlos Alumno', 'carlos@plantel.edu.mx', 'ClaveTemp#2027'),
            new NotificacionPreRegistroMailable('Ana Aspirante', 'TEST010101HNNTST03', 'FOL-2027-001', 'COBAEN 04', 'https://retoiguana.itnn.edu.mx/eval'),
            new NotificacionResultadosEvaluacionMailable('Luis Sustentante', 'TEST010101HNNTST04', 'CONOCIMIENTOS', 'EX-2027-099', ['promedio' => '95.5']),
            new EnvioDocumentoOficialAlumnoMailable([
                'nombreDestinatario' => 'Elena Ganadora',
                'tituloDocumento' => 'Diploma de Primer Lugar',
                'folio' => 'ITNN-2027-DIP-001',
                'codigoQr' => 'QR-DIP-001',
            ]),
        ];

        $textosEsperados = [
            '739201',
            'https://retoiguana.itnn.edu.mx/reset/abc',
            'CBTis 100',
            'ClaveTemp#2027',
            'FOL-2027-001',
            'EX-2027-099',
            'ITNN-2027-DIP-001',
        ];

        foreach ($mailables as $idx => $mailable) {
            $html = $mailable->render();
            $this->assertStringContainsString('Instituto Tecnológico del Norte de Nayarit', $html);
            $this->assertStringContainsString($textosEsperados[$idx], $html);
            $this->assertDoesNotMatchRegularExpression('/\{\{\s*[a-z0-9_]+\.[a-z0-9_]+\s*\}\}/i', $html);
        }
    }

    public function test_api_origenes_datos_y_activacion_plantilla_con_control_rbac(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();
        $alumno = User::where('codigo_rol', 'ALUM')->firstOrFail();

        $this->actingAs($admin, 'web')
            ->getJson('/api/reconocimientos/v34/origenes-datos')
            ->assertOk()
            ->assertJsonPath('success', true);

        $this->actingAs($alumno, 'web')
            ->getJson('/api/reconocimientos/v34/origenes-datos')
            ->assertStatus(403);

        $kardex = DB::table('vw_doc_plantillas')->where('codigo_tipo_documento', 'KARDEX_INTEGRAL')->first();
        $this->assertNotNull($kardex);

        $this->actingAs($alumno, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $kardex->id . '/activar')
            ->assertStatus(403);

        $this->actingAs($admin, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $kardex->id . '/activar')
            ->assertOk()
            ->assertJsonPath('success', true);

        // PLA-160: Desactivación lógica (sin borrado físico) y reactivación + bloqueo 403 a ALUM
        $this->actingAs($alumno, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $kardex->id . '/desactivar')
            ->assertStatus(403);

        $this->actingAs($admin, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $kardex->id . '/desactivar')
            ->assertOk()
            ->assertJsonPath('data.estado_codigo', 'ARCHIVADA');

        $this->assertNotNull(DB::table('vw_doc_plantillas')->where('id', $kardex->id)->first(), 'No debe borrarse físicamente la plantilla.');

        $this->actingAs($admin, 'web')
            ->postJson('/api/reconocimientos/v34/plantillas/' . $kardex->id . '/activar')
            ->assertOk()
            ->assertJsonPath('data.estado_codigo', 'ACTIVA');
    }

    public function test_pla160_flujo_catalogo_primero_editor_iconografico_zoom_y_sidebar_limpio(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();

        $sidebarHtml = view('partials.dashboard-sidebar', ['user' => $admin])->render();
        $this->assertStringContainsString('Plantillas Oficiales', $sidebarHtml);
        $this->assertStringNotContainsString('Plantillas de Publicaciones', $sidebarHtml);

        $res = $this->actingAs($admin, 'web')->get('/dashboard/modulo/plantillas-documentos');
        $res->assertOk();
        $html = (string) $res->getContent();

        $this->assertStringContainsString('id="screenCatalogoPlantillas"', $html);
        $this->assertStringContainsString('id="catalogoPlantillasGrid"', $html);
        $this->assertStringContainsString('data-studio-action="open-new-modal"', $html);
        $this->assertStringContainsString('data-studio-action="save-as-copy"', $html);
        $this->assertStringContainsString('data-studio-action="zoom-in"', $html);
        $this->assertStringContainsString('data-studio-action="zoom-out"', $html);
        $this->assertStringContainsString('data-studio-action="zoom-fit"', $html);
        $this->assertStringContainsString('ELEMENTOS DEL DOCUMENTO', $html);

        // Sin pestañas obsoletas 3, 4 y 5 ni JS inline
        $this->assertStringNotContainsString('3. Asignación y Firmas', $html);
        $this->assertStringNotContainsString('4. Emisión Automática', $html);
        $this->assertStringNotContainsString('5. Validar Folio o QR', $html);
        $this->assertStringNotContainsString('onclick=', strtolower($html));
        $this->assertStringNotContainsString('onchange=', strtolower($html));

        // PLA-161: El editor inicia oculto (hidden + is-hidden), incluye bordes y carga versionada de logos
        $this->assertStringContainsString('id="studioV34App" class="stu-editor-screen is-hidden" hidden', $html);
        $this->assertStringContainsString('id="ctlBorderStyle"', $html);
        $this->assertStringContainsString('id="inputUploadLogoVersionado"', $html);
    }

    public function test_pla161_actualizacion_versionada_de_logos_preserva_historial_en_bd(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();
        $alumno = User::where('codigo_rol', 'ALUM')->firstOrFail();

        $antesCount = DB::table('vw_institucional_logos_versiones')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->count();
        $this->assertGreaterThanOrEqual(1, $antesCount);

        $svgContenido = '<svg xmlns="http://www.w3.org/2000/svg" width="80" height="40"><rect width="80" height="40" fill="#11244D"/></svg>';
        $archivo = \Illuminate\Http\UploadedFile::fake()->createWithContent('logo_tecnm_v2.svg', $svgContenido);

        // Bloqueo 403 para alumno
        $this->actingAs($alumno, 'web')
            ->post('/api/reconocimientos/v34/logos/actualizar', [
                'codigo_tipo_recurso' => 'LOGO_TECNM',
                'archivo' => $archivo,
            ])
            ->assertStatus(403);

        // Actualización exitosa para SuperAdmin/ADM creando nueva versión y conservando la anterior intacta
        $archivoAdmin = \Illuminate\Http\UploadedFile::fake()->createWithContent('logo_tecnm_v2.svg', $svgContenido);
        $res = $this->actingAs($admin, 'web')
            ->post('/api/reconocimientos/v34/logos/actualizar', [
                'codigo_tipo_recurso' => 'LOGO_TECNM',
                'archivo' => $archivoAdmin,
            ]);

        $res->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('codigo_tipo_recurso', 'LOGO_TECNM');

        $versiones = DB::table('vw_institucional_logos_versiones')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->orderByDesc('version')
            ->get();

        $this->assertGreaterThan($antesCount, $versiones->count(), 'Debe agregarse una nueva versión sin eliminar las anteriores.');
        $this->assertSame(1, (int) $versiones[0]->es_activo, 'La versión más reciente debe quedar activa.');
        $this->assertSame(0, (int) $versiones[1]->es_activo, 'La versión anterior debe conservarse como histórica inactiva.');
    }

    public function test_pla162_qr_svg_real_multipagina_kardex_oficio_datos_reales_y_rutas_base(): void
    {
        $admin = User::whereIn('codigo_rol', ['SUPER_ADMIN', 'ADM'])->firstOrFail();
        $alumno = User::where('codigo_rol', 'ALUM')->firstOrFail();

        // 1. Verificar plantilla activa AVISO_PUBLICACION y KARDEX_INTEGRAL con formato oficio
        $pubTpl = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'AVISO_PUBLICACION')
            ->where('estado_codigo', 'ACTIVA')
            ->first();
        $this->assertNotNull($pubTpl, 'Debe existir una plantilla activa AVISO_PUBLICACION.');

        // 2. Renderizado multi-página (2 páginas) con QR SVG escaneable real y paginación dinámica
        $renderService = app(DocumentRenderService::class);
        $htmlMulti = $renderService->renderizarHtmlDocumento([
            'titulo' => 'Kárdex Oficio Multipágina',
            'papel_codigo' => 'CARTA',
            'orientacion' => 'V',
            'color_fondo' => '#FFFFFF',
            'borde_decorativo' => true,
            'schema_json' => json_encode([
                'total_pages' => 2,
                'elements' => [
                    ['id' => 't1', 'type' => 'text', 'page' => 1, 'x' => 14, 'y' => 30, 'w' => 180, 'h' => 12, 'text' => '{{documento.acuse_destinatario}} · {{documento.numero_oficio}}'],
                    ['id' => 'qr1', 'type' => 'qr', 'page' => 1, 'x' => 168, 'y' => 224, 'w' => 30, 'h' => 30, 'showUrl' => true],
                    ['id' => 'pg1', 'type' => 'pagination', 'page' => 1, 'repeatOnAllPages' => true, 'format' => 'long', 'x' => 150, 'y' => 262, 'w' => 50, 'h' => 8],
                    ['id' => 't2', 'type' => 'text', 'page' => 2, 'x' => 14, 'y' => 30, 'w' => 180, 'h' => 12, 'text' => 'Anexo Página Dos — {{documento.paginacion_corta}}'],
                ],
            ], JSON_UNESCAPED_UNICODE),
        ], [
            'destinatario' => ['nombre_completo' => 'Sofía Prueba ITNN'],
            'registro' => ['codigo_corto_qr' => 'KDX999', 'url_verificacion_qr' => 'https://retoiguana.itnn.edu.mx/verificar-documento/KDX999'],
            'documento' => ['numero_oficio' => 'ITNN/SUB-ACAD/RI-2027/0999', 'acuse_destinatario' => 'A QUIEN CORRESPONDA:'],
        ]);

        $this->assertStringContainsString('A QUIEN CORRESPONDA:', $htmlMulti);
        $this->assertStringContainsString('ITNN/SUB-ACAD/RI-2027/0999', $htmlMulti);
        $this->assertStringContainsString('aria-label="Código QR de Validación Oficial"', $htmlMulti);
        $this->assertStringContainsString('https://retoiguana.itnn.edu.mx/verificar-documento/KDX999', $htmlMulti);
        $this->assertStringContainsString('Página 1 de 2', $htmlMulti);
        $this->assertStringContainsString('Página 2 de 2', $htmlMulti);
        $this->assertStringContainsString('2 / 2', $htmlMulti);
        $this->assertStringContainsString('page-break-after:always', $htmlMulti);

        // 3. Endpoint de muestras de estudiantes reales (con DataGrids reales + QR SVG)
        $this->actingAs($admin, 'web')
            ->getJson('/api/reconocimientos/v34/datos-reales-muestra')
            ->assertOk()
            ->assertJsonPath('success', true);

        // 4. Descarga de Kárdex Oficial (Oficio HTML/PDF) con control estricto de privacidad CURP
        $resKardex = $this->actingAs($alumno, 'web')
            ->get('/api/reconocimientos/v34/kardex-estudiante?html=1');
        $resKardex->assertOk();
        $kardexHtml = (string) $resKardex->getContent();
        $this->assertStringContainsString('A QUIEN CORRESPONDA:', $kardexHtml);
        $this->assertStringContainsString('Código QR de Validación Oficial', $kardexHtml);
        $this->assertStringContainsString('Página 1 de 1', $kardexHtml);

        // Un alumno no puede descargar el Kárdex de otra CURP (HTTP 403)
        $this->actingAs($alumno, 'web')
            ->getJson('/api/reconocimientos/v34/kardex-estudiante/OTRA010101HNNXXX99')
            ->assertStatus(403);

        // 5. Vista principal expone data-api-base (cero 404 en subdirectorios Apache) y controles multi-página
        $vista = (string) $this->actingAs($admin, 'web')->get('/dashboard/modulo/plantillas-documentos')->assertOk()->getContent();
        $this->assertStringContainsString('data-api-base=', $vista);
        $this->assertStringContainsString('data-studio-action="page-add"', $vista);
        $this->assertStringContainsString('data-studio-action="add-pagination"', $vista);
        $this->assertStringContainsString('data-studio-action="add-qr-url"', $vista);
    }
}
