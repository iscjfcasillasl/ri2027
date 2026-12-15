<?php

declare(strict_types=1);

namespace App\Domains\Reconocimientos\Services;

use App\Domains\Reconocimientos\Contracts\PerfilInstitucionalProvider;
use DOMDocument;
use DOMElement;
use DOMNode;
use Illuminate\Support\Facades\DB;

/**
 * Hidratación segura de los 5 grupos de campos dinámicos individuales `{{...}}`
 * preservando estilos por token `span.dyn-token` y saneando XSS con allowlist DOMDocument.
 */
final class DynamicTokenHydratorService
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'span', 'div', 'ul', 'ol', 'li',
    ];

    private ?\HTMLPurifier $htmlPurifier = null;

    public function __construct(
        private readonly PerfilInstitucionalProvider $perfilProvider,
    ) {}

    /**
     * Obtiene el catálogo completo de campos dinámicos agrupados por categoría (SP-Only: vw_*).
     *
     * @return list<array<string, mixed>>
     */
    public function listarCatalogoCampos(): array
    {
        return DB::table('vw_cat_campos_dinamicos')
            ->where('activo', 1)
            ->orderBy('categoria_orden')
            ->orderBy('orden')
            ->get()
            ->map(static fn (object $row): array => (array) $row)
            ->all();
    }

    /**
     * Construye datos realistas para Vista Previa Sandbox desde `vw_cat_campos_dinamicos`
     * y el perfil institucional ITNN vigente.
     *
     * @return array<string, mixed>
     */
    public function obtenerDatosSandbox(): array
    {
        $perfil = $this->perfilProvider->obtenerPerfilInstitucional();
        $datos = [];

        foreach ($this->listarCatalogoCampos() as $campo) {
            $token = trim((string) ($campo['placeholder_token'] ?? ''));
            $clave = trim($token, '{} ');
            if ($clave === '') {
                continue;
            }
            $this->asignarPorRuta($datos, $clave, (string) ($campo['valor_ejemplo_sandbox'] ?? ''));
        }

        $datos['institucion']['nombre_oficial'] = $perfil['nombre_oficial'] ?? 'Instituto Tecnológico del Norte de Nayarit';
        $datos['institucion']['leyenda_anual'] = $perfil['lema'] ?? 'Tecnología y Conocimiento para el Desarrollo Regional';
        $datos['institucion']['lugar_expedicion'] = $perfil['lugar_expedicion'] ?? 'Ruiz, Nayarit, México';
        $codigoQr = (string) ($datos['registro']['codigo_corto_qr'] ?? 'KDX-01A4');
        $datos['registro']['url_verificacion_qr'] = url('/verificar-documento/' . urlencode($codigoQr));
        $datos['documento']['numero_oficio'] = $datos['documento']['numero_oficio'] ?? ('ITNN/SUB-ACAD/RI-' . date('Y') . '/0042');
        $datos['documento']['asunto'] = $datos['documento']['asunto'] ?? 'Kárdex Integral de Resultados y Perfil Vocacional — Reto Iguana 2027';
        $datos['documento']['acuse_destinatario'] = $datos['documento']['acuse_destinatario'] ?? 'A QUIEN CORRESPONDA:';
        $datos['documento']['lugar_y_fecha'] = ($datos['institucion']['lugar_expedicion'] ?? 'Ruiz, Nayarit') . ', a ' . date('d/m/Y');
        $datos['documento']['pagina_actual'] = '1';
        $datos['documento']['total_paginas'] = '1';
        $datos['documento']['paginacion_texto'] = 'Página 1 de 1';
        $datos['documento']['paginacion_corta'] = '1 / 1';

        return $datos;
    }

    /**
     * Hidrata un bloque de HTML enriquecido reemplazando tokens `{{categoria.campo}}`,
     * escapando cada valor con `e()`, preservando estilos individuales de `span.dyn-token`
     * y eliminando cualquier vector XSS.
     *
     * @param array<string, mixed> $datos
     */
    public function hidratarHtml(string $htmlPlantilla, array $datos): string
    {
        if (trim($htmlPlantilla) === '') {
            return '';
        }

        // 1. Reemplazar todos los tokens {{...}} escapando el valor dinámico con e()
        $hidratado = (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+\.[a-zA-Z0-9_]+)\s*\}\}/',
            function (array $matches) use ($datos): string {
                $clave = $matches[1];
                $valor = $this->resolverPorRuta($datos, $clave);
                return e($valor);
            },
            $htmlPlantilla
        );

        // 2. Sanitizar con allowlist estricto preservando class="dyn-token" y estilos seguros
        return $this->sanitizarHtmlConTokens($hidratado);
    }

    /**
     * Hidrata texto plano sin etiquetas HTML.
     *
     * @param array<string, mixed> $datos
     */
    public function hidratarTextoPlano(string $texto, array $datos): string
    {
        return (string) preg_replace_callback(
            '/\{\{\s*([a-zA-Z0-9_]+\.[a-zA-Z0-9_]+)\s*\}\}/',
            fn (array $m): string => $this->resolverPorRuta($datos, $m[1]),
            $texto
        );
    }

    public function sanitizarHtmlConTokens(string $html): string
    {
        $raw = trim($html);
        if ($raw === '') {
            return '';
        }
        if (! str_contains($raw, '<')) {
            return $raw;
        }

        // Defensa en profundidad opcional con ezyang/htmlpurifier preservando data-token, class y estilos seguros
        $purifier = $this->obtenerHtmlPurifier();
        if ($purifier !== null) {
            $raw = $purifier->purify($raw);
        }

        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><div id="__v34_root__">' . $raw . '</div>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

            $root = $dom->getElementById('__v34_root__');
            if (! $root) {
                return e(strip_tags($raw));
            }

            $this->limpiarNodo($root);

            $out = '';
            foreach ($root->childNodes as $child) {
                $out .= $dom->saveHTML($child);
            }

            return trim($out);
        } catch (\Throwable) {
            return e(strip_tags($raw));
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($prev);
        }
    }

    private function limpiarNodo(DOMNode $parent): void
    {
        $children = [];
        foreach ($parent->childNodes as $child) {
            $children[] = $child;
        }

        foreach ($children as $node) {
            if ($node->nodeType === XML_COMMENT_NODE) {
                $parent->removeChild($node);
                continue;
            }

            if ($node instanceof DOMElement) {
                $tag = strtolower($node->tagName);

                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base'], true)) {
                    $parent->removeChild($node);
                    continue;
                }

                if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                    $this->limpiarNodo($node);
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                    continue;
                }

                $attrsToRemove = [];
                $sanitizedStyle = '';
                $sanitizedClass = '';

                if ($node->hasAttributes()) {
                    foreach ($node->attributes as $attr) {
                        $name = strtolower($attr->nodeName);
                        $val = trim($attr->nodeValue);

                        if ($name === 'style') {
                            $sanitizedStyle = $this->filtrarEstiloToken($val);
                            continue;
                        }
                        if ($name === 'class') {
                            $clases = array_filter(
                                preg_split('/\s+/', $val) ?: [],
                                static fn (string $c): bool => preg_match('/^[a-zA-Z0-9_-]{1,40}$/', $c) === 1
                            );
                            $sanitizedClass = implode(' ', $clases);
                            continue;
                        }
                        if ($name === 'data-token' && preg_match('/^[a-zA-Z0-9_.]{1,80}$/', $val) === 1) {
                            continue;
                        }

                        $attrsToRemove[] = $attr->nodeName;
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }

                if ($sanitizedStyle !== '') {
                    $node->setAttribute('style', $sanitizedStyle);
                } else {
                    $node->removeAttribute('style');
                }

                if ($sanitizedClass !== '') {
                    $node->setAttribute('class', $sanitizedClass);
                } else {
                    $node->removeAttribute('class');
                }

                $this->limpiarNodo($node);
            }
        }
    }

    private function filtrarEstiloToken(string $style): string
    {
        $norm = strtolower($style);
        if (
            str_contains($norm, 'url(')
            || str_contains($norm, 'expression(')
            || str_contains($norm, 'javascript:')
            || str_contains($norm, 'vbscript:')
            || str_contains($norm, '@import')
            || str_contains($norm, '/*')
        ) {
            return '';
        }

        $limpias = [];
        foreach (explode(';', $style) as $decl) {
            $partes = explode(':', $decl, 2);
            if (count($partes) !== 2) {
                continue;
            }
            $prop = strtolower(trim($partes[0]));
            $val = trim($partes[1]);
            if ($val === '') {
                continue;
            }

            $ok = match ($prop) {
                'color', 'background-color' => preg_match('/^#[0-9a-fA-F]{3,6}$|^transparent$/i', $val) === 1 ? $val : null,
                'font-family' => preg_match('/^[a-zA-Z0-9\s,\'"-]{1,80}$/', $val) === 1 ? $val : null,
                'font-size' => preg_match('/^\d{1,3}(?:\.\d{1,2})?(?:pt|px|mm|em|rem)$/i', $val) === 1 ? $val : null,
                'font-weight' => preg_match('/^(?:normal|bold|bolder|lighter|[1-9]00)$/i', $val) === 1 ? strtolower($val) : null,
                'font-style' => preg_match('/^(?:normal|italic|oblique)$/i', $val) === 1 ? strtolower($val) : null,
                'text-decoration' => preg_match('/^(?:none|underline|line-through|underline\s+line-through)$/i', $val) === 1 ? strtolower($val) : null,
                'text-transform' => preg_match('/^(?:none|uppercase|lowercase|capitalize)$/i', $val) === 1 ? strtolower($val) : null,
                'text-align' => preg_match('/^(?:left|center|right|justify)$/i', $val) === 1 ? strtolower($val) : null,
                'letter-spacing', 'line-height', 'padding', 'border-radius' => preg_match('/^[0-9.\s]+(?:pt|px|mm|em|%)?$/i', $val) === 1 ? $val : null,
                default => null,
            };

            if ($ok !== null) {
                $limpias[] = "{$prop}: {$ok}";
            }
        }

        return implode('; ', $limpias);
    }

    private function obtenerHtmlPurifier(): ?\HTMLPurifier
    {
        if (! class_exists(\HTMLPurifier::class) || ! class_exists(\HTMLPurifier_Config::class)) {
            return null;
        }

        if ($this->htmlPurifier !== null) {
            return $this->htmlPurifier;
        }

        $cacheDir = storage_path('framework/cache/htmlpurifier');
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $config = \HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', $cacheDir);
        $config->set('HTML.Allowed', 'p[class|style],br,strong[class|style],b[class|style],em[class|style],i[class|style],u[class|style],s[class|style],sub,sup,span[class|style|data-token],div[class|style],ul[class|style],ol[class|style],li[class|style]');
        $config->set('CSS.AllowedProperties', 'color,background-color,font-family,font-size,font-weight,font-style,text-decoration,text-transform,text-align,letter-spacing,line-height,padding');
        $config->set('HTML.DefinitionID', 'retoiguana-reconocimientos-v34');
        $config->set('HTML.DefinitionRev', 1);

        if ($def = $config->maybeGetRawHTMLDefinition()) {
            $def->addAttribute('span', 'data-token', 'Text');
        }

        $this->htmlPurifier = new \HTMLPurifier($config);

        return $this->htmlPurifier;
    }

    /**
     * @param array<string, mixed> $datos
     */
    private function resolverPorRuta(array $datos, string $ruta): string
    {
        $segmentos = explode('.', $ruta);
        $actual = $datos;
        foreach ($segmentos as $seg) {
            if (! is_array($actual) || ! array_key_exists($seg, $actual)) {
                return '';
            }
            $actual = $actual[$seg];
        }

        return is_scalar($actual) ? (string) $actual : '';
    }

    /**
     * @param array<string, mixed> $destino
     */
    private function asignarPorRuta(array &$destino, string $ruta, string $valor): void
    {
        $segmentos = explode('.', $ruta);
        $cursor = &$destino;
        foreach ($segmentos as $idx => $seg) {
            if ($idx === count($segmentos) - 1) {
                $cursor[$seg] = $valor;
                return;
            }
            if (! isset($cursor[$seg]) || ! is_array($cursor[$seg])) {
                $cursor[$seg] = [];
            }
            $cursor = &$cursor[$seg];
        }
    }
}
