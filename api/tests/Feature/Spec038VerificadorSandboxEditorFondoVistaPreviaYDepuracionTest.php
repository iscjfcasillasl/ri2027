<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use App\Services\FolioHexadecimalService;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Spec038VerificadorSandboxEditorFondoVistaPreviaYDepuracionTest extends TestCase
{
    public function test_verificador_publico_valida_folio_sandbox_en_hex_y_texto_sin_fuga_curp(): void
    {
        $folio = 'ITNN-2027-RECO-5634E24B';
        $hex = app(FolioHexadecimalService::class)->codificarFolioUrlHex($folio);
        $this->assertSame('49544E4E2D323032372D5245434F2D3536333445323442', $hex);

        // 1. Consulta web pública por ASCII-HEX (URL exacta del QR impreso en Sandbox)
        $webResp = $this->get('/verificar-documento/' . $hex);
        $webResp->assertStatus(200);
        $webResp->assertSee('DICTAMEN: VIGENTE');
        $webResp->assertSee('ENTORNO SANDBOX');
        $webResp->assertSee($folio);
        $webResp->assertDontSee('DEMO010101HNNSAL01');

        // 2. Consulta API pública por ASCII-HEX
        $apiHex = $this->getJson('/api/public/verificar-documento/' . $hex);
        $apiHex->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('dictamen', 'VIGENTE')
            ->assertJsonPath('es_sandbox', true)
            ->assertJsonPath('documento.folio_principal', $folio);
        $this->assertStringNotContainsString('DEMO010101HNNSAL01', $apiHex->getContent());

        // 3. Consulta API pública por folio legible directo
        $apiRaw = $this->getJson('/api/public/verificar-documento/' . $folio);
        $apiRaw->assertStatus(200)
            ->assertJsonPath('dictamen', 'VIGENTE')
            ->assertJsonPath('es_sandbox', true);

        // 4. Folio inexistente continúa devolviendo NO VÁLIDO
        $apiInv = $this->getJson('/api/public/verificar-documento/NO-EXISTE-SPEC038');
        $apiInv->assertStatus(200)
            ->assertJsonPath('dictamen', 'NO VÁLIDO');
    }

    public function test_verificador_publico_valida_carta_aceptacion_pase_en_hex_sin_fuga_curp(): void
    {
        $pase = DB::table('vw_mision_instinto_pase_oficial')
            ->where('n1_completado', 1)
            ->whereNotNull('folio_pase')
            ->first();

        $this->assertNotNull($pase, 'Debe existir al menos un pase completado en vw_mision_instinto_pase_oficial');
        $folioPase = (string) $pase->folio_pase;
        $hexPase = app(FolioHexadecimalService::class)->codificarFolioUrlHex($folioPase);

        $resp = $this->getJson('/api/public/verificar-documento/' . $hexPase);
        $resp->assertStatus(200)
            ->assertJsonPath('dictamen', 'VIGENTE')
            ->assertJsonPath('documento.folio_principal', $folioPase)
            ->assertJsonPath('documento.tipo_documento', 'CARTA_ACEPTACION_PASE');
        $this->assertStringNotContainsString((string) $pase->curp, $resp->getContent());
    }

    public function test_editor_estudio_v34_parsea_schema_json_string_e_integra_controles_de_fondo(): void
    {
        $jsPath = public_path('js/modulos/estudio-plantillas-unificado.js');
        $bladePath = resource_path('views/dashboard/modulos/seccion_plantillas_documentos.blade.php');

        $js = (string) file_get_contents($jsPath);
        $blade = (string) file_get_contents($bladePath);

        // Reparación raíz: parseSchema() + asignación de schema parseado al abrir editor + fondo en miniaturas
        $this->assertStringContainsString('function parseSchema(tpl)', $js);
        $this->assertStringContainsString('st.currentTpl.schema_json = schema;', $js);
        $this->assertStringContainsString('const plPg = parseSchema(pl).page_config || {};', $js);
        $this->assertStringContainsString("case 'upload-background':", $js);
        $this->assertStringContainsString("case 'clear-background':", $js);
        $this->assertStringContainsString('function appendRichTextSafely(', $js);
        $this->assertStringContainsString('function appendTextWithPills(container, raw, mode, clear = true)', $js);
        $this->assertStringContainsString('appendTextWithPills(stack[stack.length - 1], stripSimpleHtml(part), mode, false);', $js);
        // CSP estricto: cero asignación insegura a .innerHTML
        $this->assertDoesNotMatchRegularExpression('/\.innerHTML\s*=/', $js);

        // Prueba empírica en Node: appendRichTextSafely conserva íntegro texto antes, dentro y después de <strong> y <br>
        $probeScript = <<<'JS'
const fs = require('fs');
const src = fs.readFileSync(process.argv[2], 'utf8').replace(/\r\n/g, '\n');
const mkNode = (tag, text = '') => ({
    tag, text, children: [],
    replaceChildren() { this.children = []; },
    appendChild(c) { this.children.push(c); return c; },
    toFlat() {
        if (this.tag === '#text') return this.text;
        if (this.tag === 'br') return '\n';
        return this.children.map((c) => c.toFlat()).join('');
    }
});
global.document = {
    createElement: (t) => mkNode(t.toLowerCase()),
    createTextNode: (t) => mkNode('#text', String(t)),
};
const extractFn = (code, name) => {
    const idx = code.indexOf(`function ${name}(`);
    if (idx < 0) throw new Error(`Missing ${name}`);
    let i = code.indexOf('{', idx), depth = 0, inS = false, q = '';
    for (; i < code.length; i++) {
        const ch = code[i];
        if (inS) { if (ch === '\\') { i++; continue; } if (ch === q) inS = false; continue; }
        if (ch === "'" || ch === '"' || ch === '`') { inS = true; q = ch; continue; }
        if (ch === '{') depth++;
        else if (ch === '}') { depth--; if (depth === 0) return code.slice(idx, i + 1); }
    }
    throw new Error(`Unbalanced ${name}`);
};
const fn = new Function('resolveText', 'getFriendlyTokenLabel', `${extractFn(src, 'stripSimpleHtml')}\n${extractFn(src, 'appendTextWithPills')}\n${extractFn(src, 'appendRichTextSafely')}\nreturn appendRichTextSafely;`);
const appendRichTextSafely = fn((s) => s, (t) => t);
const c1 = mkNode('div');
appendRichTextSafely(c1, 'CCT: <strong>18DCT0100F</strong> · DGETI · Tepic, Nayarit', 'real_1');
const c2 = mkNode('div');
appendRichTextSafely(c2, '<strong>Certificación Digital ITNN</strong><br>Sello: abc123<br>Fase: FASE 1', 'real_1');
console.log(JSON.stringify({ out1: c1.toFlat(), out2: c2.toFlat() }));
JS;
        $tmpProbe = storage_path('framework/testing/spec038_richtext_probe.cjs');
        @mkdir(dirname($tmpProbe), 0775, true);
        file_put_contents($tmpProbe, $probeScript);
        try {
            $cmd = 'node ' . escapeshellarg($tmpProbe) . ' ' . escapeshellarg($jsPath);
            $rawOut = trim((string) shell_exec($cmd));
            $parsed = json_decode($rawOut, true);
            $this->assertIsArray($parsed, 'La prueba Node de appendRichTextSafely debe retornar JSON válido');
            $this->assertSame('CCT: 18DCT0100F · DGETI · Tepic, Nayarit', $parsed['out1'] ?? null);
            $this->assertSame("Certificación Digital ITNN\nSello: abc123\nFase: FASE 1", $parsed['out2'] ?? null);
        } finally {
            @unlink($tmpProbe);
        }

        // Controles de fondo integrados en Pestaña 4 de Diseño
        $this->assertStringContainsString('id="selectFondoRapidoPlantilla"', $blade);
        $this->assertStringContainsString('id="btnSubirFondoPlantilla"', $blade);
        $this->assertStringContainsString('id="selectBackgroundFit"', $blade);
        $this->assertStringContainsString('id="inputBackgroundOpacity"', $blade);
        $this->assertStringContainsString('id="btnQuitarFondoPlantilla"', $blade);
        $this->assertStringContainsString('id="inputBackgroundImageUrl"', $blade);

        // Render de reconocimiento oficial preserva fondo en data URI incluso con URL local completa
        $plt = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'CONSTANCIA_PARTICIPANTE')
            ->where('estado_codigo', 'ACTIVA')
            ->first();
        $this->assertNotNull($plt);

        $datos = app(DynamicTokenHydratorService::class)->obtenerDatosEstudianteReal('DEMO010101HNNSAL01');
        $html = app(DocumentRenderService::class)->renderizarHtmlDocumento((array) $plt, $datos, false);
        $this->assertStringContainsString('data:image/jpeg;base64,', $html);
    }

    public function test_vista_previa_alumno_usa_altura_completa_y_firma_transparente_rgba(): void
    {
        $blade = (string) file_get_contents(resource_path('views/dashboard/modulos/seccion_reconocimiento_alumno.blade.php'));
        $this->assertStringContainsString('class="ri-doc-preview-frame"', $blade);
        $this->assertStringNotContainsString('aspect-[8.5/11]', $blade);

        $cssPublicado = (string) file_get_contents(public_path('css/theme-default.css'));
        $this->assertStringContainsString('.ri-doc-preview-frame', $cssPublicado);
        $this->assertStringContainsString('min-height: 1056px;', $cssPublicado);

        // Verificar que la firma activa del director tiene transparencia real (corner alpha = 127)
        $rutasFirma = [
            public_path('images/firmas/firma_director_itnn.png'),
            storage_path('app/public/institucional/18DIT0005W/firma-director_knOvAuDfbwgohHgi.png'),
        ];
        foreach ($rutasFirma as $ruta) {
            $this->assertFileExists($ruta);
            $im = imagecreatefrompng($ruta);
            $this->assertNotFalse($im);
            $corner = imagecolorat($im, 1, 1);
            $alpha = ($corner >> 24) & 0x7F;
            imagedestroy($im);
            $this->assertSame(127, $alpha, "La firma {$ruta} debe tener fondo completamente transparente.");
        }
    }

    public function test_depuracion_de_imagenes_y_logos_duplicados_sin_romper_activos_oficiales(): void
    {
        $this->assertDirectoryDoesNotExist(public_path('img/reconocimiento_extracted'));
        $this->assertFileDoesNotExist(public_path('img/logo_itnn--2.png'));
        $this->assertFileDoesNotExist(public_path('img/logo_itnn3.png'));
        $this->assertFileDoesNotExist(public_path('images/teki/fondo_login_home_original_backup.webp'));

        // Logos y activos oficiales esenciales intactos
        $this->assertFileExists(public_path('images/logos/logo-tecnm.png'));
        $this->assertFileExists(public_path('images/logos/logo_itnn.png'));
        $this->assertFileExists(public_path('images/logos/logo-reto-iguana.png'));
        $this->assertFileExists(public_path('images/teki/fondo_login_home.webp'));
        $this->assertFileExists(storage_path('app/public/plantillas_media/oficiales/fondo_marco_tecnm.jpg'));

        // BD: LOGO_TECNM limpio con archivo real activo (cero basura de versiones de 70B/114B)
        $logosTecnm = DB::table('vw_institucional_recursos_graficos')
            ->where('clave_plantel', '18DIT0005W')
            ->where('codigo_tipo_recurso', 'LOGO_TECNM')
            ->get();

        $activos = $logosTecnm->where('es_activo', 1);
        $this->assertCount(1, $activos);
        $activo = $activos->first();
        $this->assertSame('images/logos/logo-tecnm.png', (string) $activo->ruta_archivo);
        $this->assertFileExists(public_path((string) $activo->ruta_archivo));
    }
}
