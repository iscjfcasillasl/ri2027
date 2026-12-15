<?php

declare(strict_types=1);

namespace App\Services;

use DOMDocument;
use DOMElement;
use DOMNode;

/**
 * Sanitizador HTML estricto basado en DOMDocument (allowlist de etiquetas y atributos · PLA-146).
 * Elimina vectores XSS evasivos de regex (<img/onerror=...>, <svg/onload=...>, javascript:, data:text/html).
 */
class HtmlSanitizerService
{
    /** @var list<string> */
    private const ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'ul', 'ol', 'li',
        'table', 'thead', 'tbody', 'tr', 'th', 'td', 'img', 'span',
        'div', 'code', 'pre', 'sub', 'sup',
    ];

    /** @var array<string, list<string>> */
    private const ALLOWED_ATTRS = [
        'img'  => ['src', 'alt', 'width', 'height', 'class'],
        'td'   => ['colspan', 'rowspan', 'class'],
        'th'   => ['colspan', 'rowspan', 'class'],
        'span' => ['class'],
        'div'  => ['class'],
        'p'    => ['class'],
        'code' => ['class'],
        'pre'  => ['class'],
    ];

    public function sanitizar(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        // Si no contiene etiquetas HTML, escapar directamente
        if (!str_contains($raw, '<')) {
            return e($raw);
        }

        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><div id="__ri_san_root__">' . $raw . '</div>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

            $root = $dom->getElementById('__ri_san_root__');
            if (!$root) {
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

                // Descartar completamente contenido de etiquetas peligrosas
                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base'], true)) {
                    $parent->removeChild($node);
                    continue;
                }

                // Si no está en la allowlist, desenrollar sus hijos de texto seguros
                if (!in_array($tag, self::ALLOWED_TAGS, true)) {
                    $this->limpiarNodo($node);
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                    continue;
                }

                // Depurar atributos estrictamente contra allowlist por etiqueta
                $allowedForTag = self::ALLOWED_ATTRS[$tag] ?? [];
                $attrsToRemove = [];
                if ($node->hasAttributes()) {
                    foreach ($node->attributes as $attr) {
                        $attrName = strtolower($attr->nodeName);
                        $attrVal = trim($attr->nodeValue);

                        if (str_starts_with($attrName, 'on') || !in_array($attrName, $allowedForTag, true)) {
                            $attrsToRemove[] = $attr->nodeName;
                            continue;
                        }

                        if ($attrName === 'src' && !$this->esUrlImagenSegura($attrVal)) {
                            $attrsToRemove[] = $attr->nodeName;
                        }
                    }
                }

                foreach ($attrsToRemove as $attrName) {
                    $node->removeAttribute($attrName);
                }

                $this->limpiarNodo($node);
            }
        }
    }

    /** @var list<string> */
    private const DOC_ALLOWED_TAGS = [
        'p', 'br', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'ul', 'ol', 'li', 'span',
    ];

    /**
     * Sanitiza HTML enriquecido para capas de texto en plantillas documentales (Word-like).
     * Permite únicamente etiquetas de formato de texto y declaraciones CSS inline seguras.
     */
    public function sanitizarHtmlDocumento(?string $html): string
    {
        $raw = trim((string) $html);
        if ($raw === '') {
            return '';
        }

        if (!str_contains($raw, '<')) {
            return e($raw);
        }

        $prev = libxml_use_internal_errors(true);
        try {
            $dom = new DOMDocument('1.0', 'UTF-8');
            $wrapped = '<?xml encoding="UTF-8"><div id="__ri_doc_root__">' . $raw . '</div>';
            $dom->loadHTML($wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NONET);

            $root = $dom->getElementById('__ri_doc_root__');
            if (!$root) {
                return e(strip_tags($raw));
            }

            $this->limpiarNodoDocumento($root);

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

    private function limpiarNodoDocumento(DOMNode $parent): void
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

                if (in_array($tag, ['script', 'style', 'iframe', 'object', 'embed', 'svg', 'math', 'form', 'input', 'button', 'textarea', 'select', 'link', 'meta', 'base', 'img'], true)) {
                    $parent->removeChild($node);
                    continue;
                }

                if (!in_array($tag, self::DOC_ALLOWED_TAGS, true)) {
                    $this->limpiarNodoDocumento($node);
                    while ($node->firstChild) {
                        $parent->insertBefore($node->firstChild, $node);
                    }
                    $parent->removeChild($node);
                    continue;
                }

                $attrsToRemove = [];
                $sanitizedStyle = '';
                if ($node->hasAttributes()) {
                    foreach ($node->attributes as $attr) {
                        $attrName = strtolower($attr->nodeName);
                        if ($attrName === 'style') {
                            $sanitizedStyle = $this->filtrarEstiloDocumento($attr->nodeValue);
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

                $this->limpiarNodoDocumento($node);
            }
        }
    }

    private function filtrarEstiloDocumento(string $style): string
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

            $valOk = match ($prop) {
                'color' => preg_match('/^#[0-9a-fA-F]{6}$/', $val) === 1 ? strtoupper($val) : null,
                'font-size' => (preg_match('/^(\d{1,3}(?:\.\d{1,2})?)pt$/i', $val, $m) === 1 && (float) $m[1] >= 6.0 && (float) $m[1] <= 96.0)
                    ? $m[1] . 'pt'
                    : null,
                'font-weight' => preg_match('/^(?:normal|bold|bolder|lighter|[1-9]00)$/i', $val) === 1 ? strtolower($val) : null,
                'font-style' => preg_match('/^(?:normal|italic|oblique)$/i', $val) === 1 ? strtolower($val) : null,
                'text-decoration' => preg_match('/^(?:none|underline|line-through|underline\s+line-through)$/i', $val) === 1 ? strtolower($val) : null,
                'text-align' => preg_match('/^(?:left|center|right|justify)$/i', $val) === 1 ? strtolower($val) : null,
                default => null,
            };

            if ($valOk !== null) {
                $limpias[] = "{$prop}: {$valOk}";
            }
        }

        return implode('; ', $limpias);
    }

    private function esUrlImagenSegura(string $url): bool
    {
        $norm = strtolower(preg_replace('/[\x00-\x20]+/', '', $url) ?? '');
        if ($norm === '') {
            return false;
        }
        if (str_starts_with($norm, '/') || str_starts_with($norm, 'images/') || str_starts_with($norm, 'storage/') || str_starts_with($norm, 'img/')) {
            return true;
        }
        if (str_starts_with($norm, 'https://') || str_starts_with($norm, 'http://')) {
            return true;
        }
        if (preg_match('/^data:image\/(png|jpeg|jpg|webp|gif);base64,/i', $norm) === 1) {
            return true;
        }

        return false;
    }
}
