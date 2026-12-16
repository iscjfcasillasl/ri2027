<?php

declare(strict_types=1);

namespace App\Domains\Publicaciones\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Valida y sanitiza el contrato JSON v1.1 (B06) de bloques editoriales
 * y reglas de integridad de audiencia/landing para Publicaciones.
 */
final class PublicationContentValidator
{
    private const TIPOS_BLOQUE_PERMITIDOS = [
        'DOCUMENTO_WORD',
        'ENCABEZADO',
        'PARRAFO',
        'LISTA_VINETAS',
        'RECUADRO_DESTACADO',
        'IMAGEN_MARCO',
        'BOTON_CTA',
    ];

    private const CLASES_EDITORIALES_PERMITIDAS = [
        'ri-doc-align-left',
        'ri-doc-align-center',
        'ri-doc-align-right',
        'ri-doc-align-justify',
        'ri-doc-size-sm',
        'ri-doc-size-md',
        'ri-doc-size-lg',
        'ri-doc-size-xl',
        'ri-doc-font-sans',
        'ri-doc-font-serif',
        'ri-doc-font-display',
        'ri-doc-font-mono',
        'ri-doc-tone-primary',
        'ri-doc-tone-accent',
        'ri-doc-tone-gold',
        'ri-doc-tone-danger',
        'ri-doc-tone-muted',
        'ri-doc-mark-gold',
        'ri-doc-mark-teal',
        'ri-doc-mark-navy',
        'ri-doc-lead-tight',
        'ri-doc-lead-relaxed',
        'ri-doc-table',
        'ri-doc-quote',
        'ri-doc-divider',
        'ri-doc-list-bullet',
        'ri-doc-list-decimal',
        'ri-doc-img-wrap',
        'ri-doc-img-left',
        'ri-doc-img-center',
        'ri-doc-img-right',
        'ri-doc-img-full',
        'ri-doc-w-25',
        'ri-doc-w-40',
        'ri-doc-w-50',
        'ri-doc-w-75',
        'ri-doc-w-100',
        'ri-doc-img-framed',
        'ri-doc-frame',
        'ri-doc-img',
        'ri-doc-frame-overlay',
        'ri-doc-caption',
    ];

    private const VARIANTES_RECUADRO = ['INFO', 'AVISO', 'EXITO', 'ALERTA'];

    private ?HTMLPurifier $purifier = null;

    /**
     * Valida y normaliza `content_schema_json` conforme a B06 v1.1.
     *
     * @param array<string, mixed>|string $entrada
     * @return array<string, mixed>
     */
    public function validarYSanitizarContenido(array|string $entrada): array
    {
        if (is_string($entrada)) {
            $decoded = json_decode($entrada, true);
            if (! is_array($decoded)) {
                throw new \InvalidArgumentException('El contenido editorial debe ser un JSON válido.');
            }
            $entrada = $decoded;
        }

        $bloques = $entrada['bloques'] ?? [];
        if (! is_array($bloques)) {
            throw new \InvalidArgumentException('content_schema_json debe incluir un arreglo "bloques".');
        }

        $sanitizados = [];
        foreach ($bloques as $idx => $bloque) {
            if (! is_array($bloque)) {
                continue;
            }

            $tipo = strtoupper(trim((string) ($bloque['tipo'] ?? '')));
            if (! in_array($tipo, self::TIPOS_BLOQUE_PERMITIDOS, true)) {
                throw new \InvalidArgumentException("Tipo de bloque editorial no permitido: {$tipo}.");
            }

            $id = preg_replace('/[^A-Za-z0-9_-]/', '', (string) ($bloque['id'] ?? ('b' . ($idx + 1))));
            if ($id === '' || $id === null) {
                $id = 'b' . ($idx + 1);
            }

            $sanitizados[] = match ($tipo) {
                'DOCUMENTO_WORD' => [
                    'id' => $id,
                    'tipo' => 'DOCUMENTO_WORD',
                    'html' => $this->purificarHtmlEditorial((string) ($bloque['html'] ?? '')),
                ],
                'ENCABEZADO' => [
                    'id' => $id,
                    'tipo' => 'ENCABEZADO',
                    'nivel' => in_array(strtolower((string) ($bloque['nivel'] ?? 'h2')), ['h2', 'h3'], true)
                        ? strtolower((string) $bloque['nivel'])
                        : 'h2',
                    'texto' => mb_substr(trim(strip_tags((string) ($bloque['texto'] ?? ''))), 0, 180),
                ],
                'PARRAFO' => [
                    'id' => $id,
                    'tipo' => 'PARRAFO',
                    'html' => $this->purificarHtmlEditorial((string) ($bloque['html'] ?? '')),
                ],
                'LISTA_VINETAS' => [
                    'id' => $id,
                    'tipo' => 'LISTA_VINETAS',
                    'items' => array_values(array_filter(
                        array_map(
                            static fn (mixed $item): string => trim(strip_tags((string) $item)),
                            is_array($bloque['items'] ?? null) ? $bloque['items'] : []
                        ),
                        static fn (string $txt): bool => $txt !== ''
                    )),
                ],
                'RECUADRO_DESTACADO' => [
                    'id' => $id,
                    'tipo' => 'RECUADRO_DESTACADO',
                    'variante' => in_array(strtoupper((string) ($bloque['variante'] ?? 'INFO')), self::VARIANTES_RECUADRO, true)
                        ? strtoupper((string) $bloque['variante'])
                        : 'INFO',
                    'titulo' => mb_substr(trim(strip_tags((string) ($bloque['titulo'] ?? ''))), 0, 140),
                    'texto' => mb_substr(trim(strip_tags((string) ($bloque['texto'] ?? ''))), 0, 800),
                ],
                'IMAGEN_MARCO' => [
                    'id' => $id,
                    'tipo' => 'IMAGEN_MARCO',
                    'asset_ulid' => preg_replace('/[^A-Z0-9]/', '', strtoupper((string) ($bloque['asset_ulid'] ?? ''))) ?? '',
                    'url' => $this->sanitizarRutaImagen((string) ($bloque['url'] ?? '')),
                    'aplicar_marco' => array_key_exists('aplicar_marco', $bloque) ? (bool) $bloque['aplicar_marco'] : true,
                    'alineacion' => in_array((string) ($bloque['alineacion'] ?? 'center'), ['left', 'center', 'right', 'full'], true)
                        ? (string) $bloque['alineacion']
                        : 'center',
                    'escala_pct' => max(25, min(100, (int) ($bloque['escala_pct'] ?? 100))),
                    'alt' => mb_substr(trim(strip_tags((string) ($bloque['alt'] ?? ''))), 0, 220),
                    'leyenda' => mb_substr(trim(strip_tags((string) ($bloque['leyenda'] ?? ''))), 0, 260),
                ],
                'BOTON_CTA' => [
                    'id' => $id,
                    'tipo' => 'BOTON_CTA',
                    'texto' => mb_substr(trim(strip_tags((string) ($bloque['texto'] ?? 'Consultar'))), 0, 80),
                    'url' => $this->sanitizarUrl((string) ($bloque['url'] ?? '')),
                ],
            };
        }

        $metaEntrada = is_array($entrada['meta'] ?? null) ? $entrada['meta'] : [];
        $slugLimpio = preg_replace('/[^a-z0-9\-]/', '', strtolower(trim((string) ($metaEntrada['slug'] ?? '')))) ?? '';
        $portadaUrl = $this->sanitizarRutaImagen((string) ($metaEntrada['portada_url'] ?? ''));
        $marcoUrl = $this->sanitizarRutaImagen((string) ($metaEntrada['marco_oficial_url'] ?? '/images/marcos/marco_oficial_publicacion.svg'));

        $schemaVer = in_array((string) ($entrada['schema_version'] ?? ''), ['1.1', '1.2', '1.3'], true)
            ? (string) $entrada['schema_version']
            : '1.3';

        return [
            'schema_version' => $schemaVer,
            'meta' => [
                'slug'                  => mb_substr($slugLimpio, 0, 140),
                'portada_url'           => $portadaUrl,
                'aplicar_marco_oficial' => array_key_exists('aplicar_marco_oficial', $metaEntrada) ? (bool) $metaEntrada['aplicar_marco_oficial'] : true,
                'marco_oficial_url'     => $marcoUrl !== '' ? $marcoUrl : '/images/marcos/marco_oficial_publicacion.svg',
            ],
            'bloques' => $sanitizados,
        ];
    }

    private function sanitizarRutaImagen(string $raw): string
    {
        $val = trim($raw);
        if ($val === '' || str_contains($val, '..')) {
            return '';
        }

        // Normalizar prefijo APP_URL / subruta XAMPP (solo si coincide con el host local de la app)
        $appBase = rtrim((string) config('app.url', ''), '/');
        if ($appBase !== '' && str_starts_with($val, $appBase . '/')) {
            $val = substr($val, strlen($appBase));
        }
        $appPath = rtrim((string) parse_url($appBase, PHP_URL_PATH), '/');
        if ($appPath !== '' && $appPath !== '/' && str_starts_with($val, $appPath . '/')) {
            $val = substr($val, strlen($appPath));
        }
        // Rechazar cualquier URL absoluta externa restante
        if (preg_match('#^https?://#i', $val)) {
            return '';
        }

        if (preg_match('#^/(storage|images|img)/[A-Za-z0-9/_\.\-]+$#', $val)) {
            return $val;
        }
        if (preg_match('#^(storage|images|img)/[A-Za-z0-9/_\.\-]+$#', $val)) {
            return '/' . $val;
        }

        return '';
    }

    /**
     * Valida las reglas inviolables de segmentación anti-fuga (chk_no_fuga_landing y chk_privado_correo).
     *
     * @throws \InvalidArgumentException
     */
    public function validarCoherenciaAudiencia(
        string $audienciaCod,
        bool $mostrarEnLandingHome,
        bool $enviarCorreoPrivado,
    ): void {
        if ($mostrarEnLandingHome && $audienciaCod !== 'TODOS_PUBLICO') {
            throw new \InvalidArgumentException(
                'Regla anti-fuga (chk_no_fuga_landing): solo las publicaciones con audiencia TODOS_PUBLICO pueden mostrarse en Landing-Home.'
            );
        }

        if ($audienciaCod === 'PRIVADO_CORREO' && ($mostrarEnLandingHome || ! $enviarCorreoPrivado)) {
            throw new \InvalidArgumentException(
                'Regla de privacidad (chk_privado_correo): PRIVADO_CORREO requiere mostrar_en_landing_home = false y enviar_correo_privado = true.'
            );
        }
    }

    /**
     * Purifica HTML enriquecido tipo documento Word garantizando 100 % cumplimiento CSP:
     * sin atributos style inline, sin handlers JS, solo clases institucionales y rutas locales seguras.
     */
    public function purificarHtmlEditorial(string $html): string
    {
        return $this->purificarHtml($html);
    }

    /**
     * Purifica el HTML editorial y resuelve rutas de imagen locales vía asset()
     * para garantizar carga sin 404 tanto en raíz como en subruta XAMPP (/retoiguana/api/public).
     */
    public function renderizarHtmlEditorialParaWeb(string $html): string
    {
        $seguro = $this->purificarHtml($html);
        if ($seguro === '' || ! str_contains($seguro, '<img')) {
            return $seguro;
        }

        return (string) preg_replace_callback(
            '/(<img\b[^>]*\bsrc=")(\/(?:storage|images|img)\/[A-Za-z0-9\/_\.\-]+)(")/i',
            static fn (array $m): string => $m[1] . e(asset(ltrim($m[2], '/'))) . $m[3],
            $seguro
        );
    }

    private function purificarHtml(string $html): string
    {
        if (trim($html) === '') {
            return '';
        }

        if ($this->purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.DefinitionID', 'reto-iguana-word-editor');
            $config->set('HTML.DefinitionRev', 3);
            $config->set(
                'HTML.Allowed',
                'h1[class],h2[class],h3[class],h4[class],p[class],br,strong[class],b[class],em[class],i[class],u[class],s[class],mark[class],blockquote[class],ul[class],ol[class],li[class],hr[class],table[class],thead,tbody,tr,th[class],td[class],figure[class],figcaption[class],div[class],span[class],a[href|target|rel|class],img[src|alt|class]'
            );
            $config->set('Attr.AllowedClasses', self::CLASES_EDITORIALES_PERMITIDAS);
            $config->set('Attr.AllowedFrameTargets', ['_blank', '_self']);
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);

            if ($def = $config->maybeGetRawHTMLDefinition()) {
                $def->addElement('figure', 'Block', 'Flow', 'Common');
                $def->addElement('figcaption', 'Inline', 'Flow', 'Common');
                $def->addElement('mark', 'Inline', 'Inline', 'Common');
            }

            $this->purifier = new HTMLPurifier($config);
        }

        $purificado = trim($this->purifier->purify($html));
        if ($purificado === '') {
            return '';
        }

        // Segunda pasada determinista para rutas de imagen seguras (solo locales /storage, /images, /img) y zero inline style
        if (class_exists(\DOMDocument::class)) {
            $dom = new \DOMDocument('1.0', 'UTF-8');
            $prevErrors = libxml_use_internal_errors(true);
            $dom->loadHTML('<?xml encoding="utf-8" ?><div id="riRoot">' . $purificado . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
            libxml_clear_errors();
            libxml_use_internal_errors($prevErrors);

            $root = $dom->getElementById('riRoot');
            if ($root) {
                $imgs = [];
                foreach ($dom->getElementsByTagName('img') as $imgNode) {
                    $imgs[] = $imgNode;
                }
                foreach ($imgs as $imgNode) {
                    $srcSafe = $this->sanitizarRutaImagen((string) $imgNode->getAttribute('src'));
                    if ($srcSafe === '') {
                        $imgNode->parentNode?->removeChild($imgNode);
                        continue;
                    }
                    $imgNode->setAttribute('src', $srcSafe);
                }

                $resultado = '';
                foreach ($root->childNodes as $child) {
                    $resultado .= $dom->saveHTML($child);
                }
                return trim($resultado);
            }
        }

        return $purificado;
    }

    private function sanitizarUrl(string $url): string
    {
        $limpia = trim($url);
        if ($limpia === '') {
            return '/dashboard';
        }
        if (str_starts_with($limpia, '/')) {
            return $limpia;
        }
        if (preg_match('/^https?:\/\//i', $limpia) === 1) {
            return $limpia;
        }

        throw new \InvalidArgumentException('URL de botón CTA no permitida; use http(s):// o ruta relativa.');
    }
}
