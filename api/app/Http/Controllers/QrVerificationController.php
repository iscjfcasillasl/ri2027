<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider;
use App\Domains\Reconocimientos\Contracts\RepositorioDocumentalBridge;
use App\Domains\Reconocimientos\Services\DocumentRenderService;
use App\Domains\Reconocimientos\Services\DynamicTokenHydratorService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

/**
 * Portal y API Pública de Verificación QR de Documentos Oficiales v3.4 + SPEC-002.
 * Consulta exclusivamente `vw_verificacion_publica_documentos`, `vw_doc_qr_portal_config`
 * y `vw_doc_plantillas` (`VERIFICADOR_OFICIAL`).
 * JAMÁS expone CURP, claves DRM ni rutas internas de almacenamiento.
 */
final class QrVerificationController extends Controller
{
    public function __construct(
        private readonly RepositorioDocumentalBridge $bridge,
        private readonly PerfilInstitucionalProvider $perfilProvider,
    ) {}

    public function mostrar(Request $request, ?string $folio = null): View
    {
        $codigoConsulta = trim((string) ($folio ?? $request->query('codigo', $request->query('folio', ''))));
        $documento = null;
        $dictamen = null;

        if ($codigoConsulta !== '') {
            $documento = $this->bridge->consultarVerificacionPublica($codigoConsulta);
            if ($documento !== null) {
                unset($documento['participante_curp'], $documento['curp'], $documento['drm_owner_password_enc'], $documento['drm_salt']);
            }
            $dictamen = $this->resolverDictamen($documento);
        }

        return view('publico.verificar_documento', [
            'codigo' => $codigoConsulta,
            'documento' => $documento,
            'dictamen' => $dictamen,
            'perfil' => $this->perfilProvider->obtenerPerfilInstitucional(),
            'qrConfig' => $this->obtenerConfigPortal(),
        ]);
    }

    public function consultarApi(string $codigo): JsonResponse
    {
        $codigoLimpio = trim($codigo);
        $documento = $this->bridge->consultarVerificacionPublica($codigoLimpio);
        $dictamen = $this->resolverDictamen($documento);
        $cfg = $this->obtenerConfigPortal();

        if ($documento === null) {
            return response()->json([
                'success' => true,
                'dictamen' => 'NO VÁLIDO',
                'mensaje' => $cfg['texto_no_valido'],
                'documento' => null,
            ], 200);
        }

        // Garantizar explícitamente cero fuga de CURP ni DRM
        unset($documento['participante_curp'], $documento['curp'], $documento['curp_destinatario'], $documento['drm_owner_password_enc'], $documento['drm_salt']);
        $esSandbox = (bool) ($documento['es_sandbox'] ?? false);

        $mensaje = match ($dictamen) {
            'VIGENTE' => $esSandbox
                ? 'Documento válido generado en entorno de pruebas Sandbox de Reto Iguana ITNN (integridad verificada sin validez oficial externa).'
                : $cfg['texto_vigente'],
            'RECTIFICADO' => $cfg['texto_rectificado'],
            default => $cfg['texto_no_valido'],
        };

        return response()->json([
            'success' => true,
            'dictamen' => $dictamen,
            'es_sandbox' => $esSandbox,
            'mensaje' => $mensaje,
            'documento' => $documento,
        ]);
    }

    /**
     * SPEC-002: Renderiza la Constancia Pública de Verificación Oficial usando la plantilla
     * activa `VERIFICADOR_OFICIAL` del Estudio Unificado (`vw_doc_plantillas`),
     * garantizando cero exposición de CURP y cero claves DRM.
     * `GET /verificar-documento/{folio}/constancia`
     */
    public function descargarConstanciaVerificacion(
        string $folio,
        DynamicTokenHydratorService $hydrator,
        DocumentRenderService $renderService
    ): Response {
        $codigoLimpio = trim($folio);
        $documento = $this->bridge->consultarVerificacionPublica($codigoLimpio);
        if ($documento === null) {
            abort(404, 'El folio consultado no existe en el registro oficial del Libro Maestro.');
        }

        unset($documento['participante_curp'], $documento['curp'], $documento['drm_owner_password_enc'], $documento['drm_salt']);
        $dictamen = $this->resolverDictamen($documento);

        $plantilla = DB::table('vw_doc_plantillas')
            ->where('codigo_tipo_documento', 'VERIFICADOR_OFICIAL')
            ->where('estado_codigo', 'ACTIVA')
            ->orderByDesc('updated_at')
            ->first();

        if (! $plantilla) {
            abort(404, 'No existe plantilla activa del Verificador Oficial.');
        }

        $folioPrincipal = (string) ($documento['folio_principal'] ?? $codigoLimpio);
        $codigoCorto = (string) ($documento['codigo_corto_qr'] ?? $folioPrincipal);
        $shaCompleto = (string) ($documento['sha256_documento'] ?? '');

        $datos = $hydrator->obtenerDatosSandbox();
        // Sanitización estricta: jamás hidratar CURP en comprobante público
        $datos['destinatario']['nombre_completo'] = (string) ($documento['destinatario_nombre'] ?? 'Titular Acreditado');
        $datos['destinatario']['curp'] = 'PROTEGIDO-LGPDPPSO';
        $datos['participante']['nombre'] = (string) ($documento['destinatario_nombre'] ?? 'Titular Acreditado');
        $datos['participante']['curp'] = 'PROTEGIDO-LGPDPPSO';
        $datos['plantel']['nombre_oficial'] = (string) ($documento['plantel_nombre'] ?? 'Institución Participante');
        $datos['certamen']['nombre'] = (string) ($documento['convocatoria_nombre'] ?? 'Reto Iguana ITNN');
        $datos['registro']['folio_principal'] = $folioPrincipal;
        $datos['registro']['codigo_corto_qr'] = $codigoCorto;
        $datos['registro']['libro'] = (string) ($documento['codigo_libro'] ?? '');
        $datos['registro']['hoja'] = (string) ($documento['numero_hoja'] ?? '');
        $datos['registro']['numero'] = (string) ($documento['numero_registro_en_hoja'] ?? '');
        $datos['registro']['fecha_emision'] = (string) ($documento['emitido_at'] ?? '');
        $datos['registro']['url_verificacion_qr'] = route('verificar.documento', ['folio' => $codigoCorto]);
        $datos['verificacion'] = [
            'dictamen' => $dictamen,
            'fecha_consulta' => now()->format('d/m/Y H:i:s'),
            'sha256_resumen' => $shaCompleto !== '' ? substr($shaCompleto, 0, 28) . '...' : 'VERIFICADO',
        ];

        $html = $renderService->renderizarHtmlDocumento((array) $plantilla, $datos, false);

        return response($html, 200, [
            'Content-Type' => 'text/html; charset=UTF-8',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerConfigPortal(): array
    {
        $row = DB::table('vw_doc_qr_portal_config')->where('codigo', 'DEFAULT_ITNN')->first();
        $arr = $row ? (array) $row : [];

        return [
            'titulo_portal' => (string) ($arr['titulo_portal'] ?? 'Verificación Oficial de Documentos'),
            'subtitulo_portal' => (string) ($arr['subtitulo_portal'] ?? 'Instituto Tecnológico del Norte de Nayarit · Reto Iguana'),
            'mostrar_logos_header' => (bool) ($arr['mostrar_logos_header'] ?? true),
            'mostrar_preview_doc' => (bool) ($arr['mostrar_preview_doc'] ?? true),
            'mostrar_libro_hash' => (bool) ($arr['mostrar_libro_hash'] ?? true),
            'mostrar_sello_drm' => (bool) ($arr['mostrar_sello_drm'] ?? true),
            'texto_vigente' => (string) ($arr['texto_vigente'] ?? 'Documento auténtico registrado en el Libro Maestro Oficial del ITNN.'),
            'texto_rectificado' => (string) ($arr['texto_rectificado'] ?? 'Este documento fue sustituido mediante acta de rectificación oficial.'),
            'texto_no_valido' => (string) ($arr['texto_no_valido'] ?? 'El folio consultado no existe en el registro oficial o fue revocado.'),
            'pie_legal' => (string) ($arr['pie_legal'] ?? 'Tecnológico Nacional de México · Campus Norte de Nayarit · Validación criptográfica SHA-256.'),
        ];
    }

    /**
     * @param array<string, mixed>|null $documento
     */
    private function resolverDictamen(?array $documento): string
    {
        if ($documento === null) {
            return 'NO VÁLIDO';
        }

        $estado = strtoupper((string) ($documento['estado'] ?? ''));

        return match ($estado) {
            'VIGENTE', 'EMITIDO' => 'VIGENTE',
            'RECTIFICADO' => 'RECTIFICADO',
            default => 'NO VÁLIDO',
        };
    }
}
