<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use Illuminate\Support\Facades\DB;

/**
 * Motor unificado de renderizado de correos transaccionales desde plantillas aprobadas
 * en `doc_plantillas` (categoría Correos Institucionales).
 *
 * Si no existe plantilla activa para el código solicitado, retorna `null` para permitir
 * respaldo transparente a la vista Blade original sin interrumpir envíos críticos.
 */
final class CorreoPlantillaInstitucionalService
{
    public function __construct(
        private readonly DynamicTokenHydratorService $hydrator,
    ) {}

    /**
     * Intenta renderizar el cuerpo HTML de un correo institucional a partir de la plantilla activa.
     *
     * @param array<string, mixed> $datos
     * @return array{subject: string, html: string}|null
     */
    public function renderizarCorreoPorTipo(string $codigoTipoDocumento, array $datos, string $asuntoPorDefecto): ?array
    {
        try {
            $plantilla = DB::table('vw_doc_plantillas')
                ->where('codigo_tipo_documento', $codigoTipoDocumento)
                ->where('estado_codigo', 'ACTIVA')
                ->orderByDesc('updated_at')
                ->first();

            if (! $plantilla) {
                return null;
            }

            $schemaRaw = (string) ($plantilla->schema_json ?? '');
            $schema = json_decode($schemaRaw, true);
            $elements = is_array($schema['elements'] ?? null) ? $schema['elements'] : [];

            if (count($elements) === 0) {
                return null;
            }

            // Normalizar alias de destinatario/participante para máxima compatibilidad
            if (isset($datos['participante']['nombre']) && ! isset($datos['destinatario']['nombre_completo'])) {
                $datos['destinatario']['nombre_completo'] = $datos['participante']['nombre'];
            }
            if (isset($datos['destinatario']['nombre_completo']) && ! isset($datos['participante']['nombre'])) {
                $datos['participante']['nombre'] = $datos['destinatario']['nombre_completo'];
            }
            if (isset($datos['plantel']['nombre']) && ! isset($datos['plantel']['nombre_oficial'])) {
                $datos['plantel']['nombre_oficial'] = $datos['plantel']['nombre'];
            }

            $bloquesHtml = '';
            foreach ($elements as $el) {
                if (! is_array($el) || ! empty($el['hidden'])) {
                    continue;
                }
                $bloquesHtml .= $this->renderizarBloqueCorreo($el, $datos);
            }

            if (trim($bloquesHtml) === '') {
                return null;
            }

            $tituloDoc = $this->hydrator->hidratarTextoPlano((string) ($plantilla->titulo ?? $asuntoPorDefecto), $datos);
            $asunto = trim($asuntoPorDefecto) !== '' ? $asuntoPorDefecto : $tituloDoc;

            $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>{$this->escapar($asunto)}</title>
</head>
<body style="margin:0;padding:24px;background-color:#F8FAFC;font-family:Arial,Helvetica,sans-serif;color:#1E293B;">
  <table role="presentation" width="100%" cellspacing="0" cellpadding="0" style="max-width:640px;margin:0 auto;background-color:#FFFFFF;border-radius:12px;overflow:hidden;border:1px solid #E2E8F0;box-shadow:0 4px 14px rgba(17,36,77,0.08);">
    <tr>
      <td style="background:linear-gradient(135deg,#11244D 0%,#1B396A 100%);padding:18px 24px;border-bottom:4px solid #FACC15;">
        <div style="color:#FFFFFF;font-size:15px;font-weight:700;letter-spacing:0.4px;">Instituto Tecnológico del Norte de Nayarit</div>
        <div style="color:#E2E8F0;font-size:12px;margin-top:3px;">Plataforma Oficial · Reto Iguana ITNN</div>
      </td>
    </tr>
    <tr>
      <td style="padding:24px 28px;">
        {$bloquesHtml}
      </td>
    </tr>
    <tr>
      <td style="background-color:#F8FAFC;padding:14px 24px;border-top:1px solid #E2E8F0;font-size:11px;color:#64748B;text-align:center;">
        Mensaje oficial generado automáticamente por la Plataforma Reto Iguana ITNN · Ruiz, Nayarit, México.
      </td>
    </tr>
  </table>
</body>
</html>
HTML;

            return [
                'subject' => $asunto,
                'html' => $html,
            ];
        } catch (\Throwable) {
            return null;
        }
    }

    /**
     * @param array<string, mixed> $el
     * @param array<string, mixed> $datos
     */
    private function renderizarBloqueCorreo(array $el, array $datos): string
    {
        $type = strtolower((string) ($el['type'] ?? 'text'));
        $style = is_array($el['style'] ?? null) ? $el['style'] : [];
        $align = in_array((string) ($style['align'] ?? $el['align'] ?? 'left'), ['left', 'center', 'right'], true)
            ? (string) ($style['align'] ?? $el['align'] ?? 'left')
            : 'left';
        $color = $this->sanitizarHex((string) ($style['color'] ?? '#1E293B'), '#1E293B');
        $bold = ! empty($style['bold']) ? 'font-weight:700;' : 'font-weight:400;';
        $fontSize = max(11, min(26, (int) round((float) ($style['fontSize'] ?? 14))));

        if ($type === 'line') {
            $lineColor = $this->sanitizarHex((string) ($el['color'] ?? '#0F766E'), '#0F766E');
            return "<hr style=\"border:none;border-top:2px solid {$lineColor};margin:14px 0;\" />";
        }

        if ($type === 'button') {
            $texto = $this->escapar($this->hydrator->hidratarTextoPlano((string) ($el['text'] ?? 'Abrir Enlace'), $datos));
            $urlRaw = trim($this->hydrator->hidratarTextoPlano((string) ($el['url'] ?? '#'), $datos));
            $urlSegura = preg_match('/^https?:\/\//i', $urlRaw) === 1 ? $this->escapar($urlRaw) : '#';
            $bg = $this->sanitizarHex((string) ($el['bgColor'] ?? '#0F766E'), '#0F766E');
            $fg = $this->sanitizarHex((string) ($el['textColor'] ?? '#FFFFFF'), '#FFFFFF');

            return "<div style=\"text-align:center;margin:20px 0;\">"
                . "<a href=\"{$urlSegura}\" style=\"display:inline-block;background-color:{$bg};color:{$fg};text-decoration:none;font-weight:700;font-size:14px;padding:12px 24px;border-radius:8px;\">{$texto}</a>"
                . "</div>";
        }

        if ($type === 'field') {
            $token = trim((string) ($el['token'] ?? ''));
            $valor = $this->escapar($this->hydrator->hidratarTextoPlano('{{' . trim($token, '{} ') . '}}', $datos));
            $etiqueta = ! empty($el['showLabel']) && ! empty($el['labelText'])
                ? '<strong style="color:#11244D;">' . $this->escapar((string) $el['labelText']) . '</strong> '
                : '';

            return "<div style=\"margin:8px 0;text-align:{$align};font-size:{$fontSize}px;color:{$color};{$bold}line-height:1.5;\">{$etiqueta}{$valor}</div>";
        }

        $textoRaw = (string) ($el['text'] ?? $el['content'] ?? $el['html'] ?? '');
        if (trim($textoRaw) === '') {
            return '';
        }

        // Saltar el primer encabezado duplicado si coincide con el banner superior del correo
        if (($el['id'] ?? '') === 'mail_hdr') {
            return '';
        }

        $hidratado = nl2br($this->escapar($this->hydrator->hidratarTextoPlano($textoRaw, $datos)));

        if (($el['id'] ?? '') === 'mail_highlight') {
            return "<div style=\"margin:16px 0;padding:14px 18px;background-color:#F0FDFA;border:1px solid #99F6E4;border-radius:8px;text-align:center;font-size:{$fontSize}px;color:#0F766E;font-weight:700;letter-spacing:1.2px;\">{$hidratado}</div>";
        }

        return "<div style=\"margin:10px 0;text-align:{$align};font-size:{$fontSize}px;color:{$color};{$bold}line-height:1.55;\">{$hidratado}</div>";
    }

    private function sanitizarHex(string $hex, string $default): string
    {
        return preg_match('/^#[0-9a-fA-F]{6}$/', trim($hex)) === 1 ? strtoupper(trim($hex)) : $default;
    }

    private function escapar(string $valor): string
    {
        return htmlspecialchars($valor, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }
}
