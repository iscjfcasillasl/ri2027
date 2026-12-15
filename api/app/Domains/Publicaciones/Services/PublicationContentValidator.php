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
        'ENCABEZADO',
        'PARRAFO',
        'LISTA_VINETAS',
        'RECUADRO_DESTACADO',
        'IMAGEN_MARCO',
        'BOTON_CTA',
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
                    'html' => $this->purificarHtml((string) ($bloque['html'] ?? '')),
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

        return [
            'schema_version' => '1.2',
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

    private function purificarHtml(string $html): string
    {
        if ($this->purifier === null) {
            $config = HTMLPurifier_Config::createDefault();
            $config->set('Cache.DefinitionImpl', null);
            $config->set('HTML.Allowed', 'p,br,strong,em,b,i,u,ul,ol,li,a[href]');
            $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true]);
            $this->purifier = new HTMLPurifier($config);
        }

        return trim($this->purifier->purify($html));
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
