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
     * SPEC-026: Construye datos de Vista Previa Sandbox 100 % originados en BD real (`es_sandbox = 1`):
     * `vw_planteles_sandbox`, `vw_alumnos_inscritos_resultados`, `vw_convocatorias_catalogo`,
     * `vw_perfil_institucional_completo` y `vw_historial_directores_itnn`.
     *
     * @return array<string, mixed>
     */
    public function obtenerDatosSandbox(): array
    {
        $perfil = $this->perfilProvider->obtenerPerfilInstitucional();
        $perfilBd = DB::table('vw_perfil_institucional_completo')->first();
        $director = DB::table('vw_historial_directores_itnn')->where('vigente', 'S')->orderByDesc('fecha_inicio')->first();

        $conv = DB::table('vw_convocatorias_catalogo')
            ->where('codigo_convocatoria', 'like', '%SANDBOX%')
            ->orderByDesc('anio')
            ->first()
            ?? DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first()
            ?? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->first();

        $clavesSandbox = DB::table('vw_planteles_sandbox')->pluck('clave_plantel')->all();
        $plantelSbx = DB::table('vw_planteles_sandbox')->orderBy('clave_plantel')->first();
        $alumnoSbx = $clavesSandbox !== []
            ? DB::table('vw_alumnos_inscritos_resultados')->whereIn('clave_plantel', $clavesSandbox)->orderBy('curp_alumno')->first()
            : null;
        if (! $alumnoSbx) {
            $alumnoSbx = DB::table('vw_alumnos_inscritos_resultados')->orderByDesc('fecha_inscripcion')->first();
        }
        if ($alumnoSbx && ! empty($alumnoSbx->clave_plantel)) {
            $plantelSbx = DB::table('vw_planteles_sandbox')->where('clave_plantel', $alumnoSbx->clave_plantel)->first() ?? $plantelSbx;
        }

        return $this->construirContextoDesdeBd($perfil, $perfilBd, $director, $conv, $alumnoSbx, $plantelSbx);
    }

    /**
     * SPEC-026: Construye datos oficiales 100 % reales para un estudiante específico desde vistas BD
     * (nunca mezcla ni parte de datos ficticios del sandbox).
     *
     * @return array<string, mixed>
     */
    public function obtenerDatosEstudianteReal(string $curp): array
    {
        $curpNorm = strtoupper(trim($curp));
        $perfil = $this->perfilProvider->obtenerPerfilInstitucional();
        $perfilBd = DB::table('vw_perfil_institucional_completo')->first();
        $director = DB::table('vw_historial_directores_itnn')->where('vigente', 'S')->orderByDesc('fecha_inicio')->first();

        $alumno = DB::table('vw_alumnos_inscritos_resultados')
            ->where('curp_alumno', $curpNorm)
            ->orderByDesc('fecha_inscripcion')
            ->first();

        $conv = null;
        if ($alumno && ! empty($alumno->codigo_convocatoria)) {
            $conv = DB::table('vw_convocatorias_catalogo')
                ->where('codigo_convocatoria', $alumno->codigo_convocatoria)
                ->first();
        }
        $conv = $conv
            ?? DB::table('vw_convocatorias_catalogo')->where('activo', 1)->orderByDesc('anio')->first()
            ?? DB::table('vw_convocatorias_catalogo')->orderByDesc('anio')->first();

        $plantel = ($alumno && ! empty($alumno->clave_plantel))
            ? DB::table('vw_planteles_participantes_postal')->where('clave_plantel', $alumno->clave_plantel)->first()
            : null;

        return $this->construirContextoDesdeBd($perfil, $perfilBd, $director, $conv, $alumno, $plantel, $curpNorm);
    }

    /**
     * @param array<string, mixed> $perfil
     * @return array<string, mixed>
     */
    private function construirContextoDesdeBd(
        array $perfil,
        ?object $perfilBd,
        ?object $director,
        ?object $conv,
        ?object $alumno,
        ?object $plantel,
        string $curpFallback = ''
    ): array {
        $datos = [];
        foreach ($this->listarCatalogoCampos() as $campo) {
            $token = trim((string) ($campo['placeholder_token'] ?? ''));
            $clave = trim($token, '{} ');
            if ($clave !== '') {
                $this->asignarPorRuta($datos, $clave, '');
            }
        }

        $nombreCortoInst = trim((string) ($perfilBd?->nombre_corto ?? $perfil['nombre_corto'] ?? ''));
        $nombreOficialInst = trim((string) ($perfilBd?->nombre_oficial ?? $perfil['nombre_oficial'] ?? ''));
        $lemaInst = trim((string) ($perfilBd?->lema ?? $perfil['lema'] ?? ''));
        $municipioInst = trim((string) ($perfilBd?->nombre_municipio ?? $perfilBd?->municipio ?? ''));
        $estadoInst = trim((string) ($perfilBd?->nombre_estado ?? $perfilBd?->estado ?? ''));
        $lugarExpedicion = trim(implode(', ', array_filter([$municipioInst, $estadoInst])));
        if ($lugarExpedicion === '') {
            $lugarExpedicion = trim((string) ($perfil['lugar_expedicion'] ?? ''));
        }

        $anioConv = (string) ($conv?->anio ?? date('Y'));
        $nombreConv = trim((string) ($conv?->nombre ?? ''));
        $codigoConv = trim((string) ($conv?->codigo_convocatoria ?? ''));

        $curpAl = strtoupper(trim((string) ($alumno?->curp_alumno ?? $curpFallback)));
        $nombreAl = trim((string) ($alumno?->nombre_completo ?? ''));
        $correoAl = trim((string) ($alumno?->correo_electronico ?? ''));
        $clavePlantelAl = trim((string) ($alumno?->clave_plantel ?? $plantel?->clave_plantel ?? ''));
        $nombrePlantelAl = trim((string) ($alumno?->nombre_plantel ?? $plantel?->nombre ?? ''));
        $subsistemaAl = trim((string) ($plantel?->codigo_subsistema ?? $plantel?->siglas_subsistema ?? ''));
        $municipioPlantelAl = trim((string) ($plantel?->municipio ?? $plantel?->nombre_municipio ?? $municipioInst));

        $folioBase = trim((string) ($alumno?->folio_participante_evento ?: $alumno?->folio_inscripcion ?: ($nombreCortoInst . '-' . $anioConv . '-' . substr($curpAl ?: '000001', -6))));
        $codigoQr = strtoupper(substr(preg_replace('/[^A-Z0-9]/i', '', $folioBase) ?: ($anioConv . '0001'), -8));
        $urlQr = url('/verificar-documento/' . urlencode($codigoQr));

        $datos['institucion']['nombre_oficial'] = $nombreOficialInst;
        $datos['institucion']['nombre_corto'] = $nombreCortoInst;
        $datos['institucion']['leyenda_anual'] = $lemaInst;
        $datos['institucion']['lugar_expedicion'] = $lugarExpedicion;
        $datos['institucion']['director_nombre'] = trim((string) ($director?->nombre_director ?? $perfilBd?->director_nombre ?? ''));
        $datos['institucion']['director_cargo'] = trim((string) ($director?->cargo_director ?? $perfilBd?->director_cargo ?? ''));
        $firmaOficial = is_file(public_path('img/firma_director.png')) ? public_path('img/firma_director.png') : '';
        if ($firmaOficial !== '') {
            $binFirma = @file_get_contents($firmaOficial);
            if ($binFirma !== false && $binFirma !== '') {
                $datos['institucion']['director_firma_base64'] = 'data:image/png;base64,' . base64_encode($binFirma);
            }
        }

        $datos['convocatoria']['codigo'] = $codigoConv;
        $datos['convocatoria']['nombre'] = $nombreConv;
        $datos['convocatoria']['anio'] = $anioConv;
        $datos['certamen']['nombre'] = $nombreConv;
        $datos['certamen']['anio'] = $anioConv;

        $personaGen = $curpAl !== ''
            ? DB::table('vw_personas_identidad')->where('curp', $curpAl)->value('codigo_genero')
            : null;
        $prefijoGen = match (strtoupper((string) $personaGen)) {
            'M' => 'Al alumno participante:',
            'F' => 'A la alumna participante:',
            default => 'A la persona participante:',
        };
        $datos['destinatario']['nombre_completo'] = $nombreAl;
        $datos['destinatario']['curp'] = $curpAl;
        $datos['destinatario']['correo'] = $correoAl;
        $datos['destinatario']['prefijo_genero'] = $prefijoGen;
        $datos['destinatario']['tipo'] = 'ALUMNO';
        $datos['participante']['nombre'] = $nombreAl;
        $datos['participante']['curp'] = $curpAl;

        $datos['plantel']['cct'] = $clavePlantelAl;
        $datos['plantel']['clave'] = $clavePlantelAl;
        $datos['plantel']['nombre_oficial'] = $nombrePlantelAl;
        $datos['plantel']['nombre'] = $nombrePlantelAl;
        $datos['plantel']['subsistema'] = $subsistemaAl;
        $datos['plantel']['municipio'] = $municipioPlantelAl;

        $selloDemo = hash('sha256', ($folioBase ?: 'ITNN') . '|' . $curpAl . '|ITNN2027');
        $datos['registro']['folio_principal'] = $folioBase;
        $datos['registro']['folio_participante'] = $folioBase;
        $datos['registro']['codigo_corto_qr'] = $codigoQr;
        $datos['registro']['url_verificacion_qr'] = $urlQr;
        $datos['registro']['libro'] = $anioConv;
        $datos['registro']['hoja'] = '001';
        $datos['registro']['numero_registro'] = '01';
        $datos['registro']['fecha_emision'] = date('d/m/Y');
        $datos['registro']['sello_corto'] = substr($selloDemo, 0, 12) . '...' . substr($selloDemo, -8);
        $datos['registro']['fase'] = 'FASE 1';

        $datos['documento']['numero_oficio'] = trim($nombreCortoInst, '/') . '/SUB-ACAD/' . $anioConv . '/' . $codigoQr;
        $datos['documento']['asunto'] = 'Kárdex Integral de Resultados y Perfil Vocacional — ' . $nombreConv;
        $datos['documento']['acuse_destinatario'] = $nombreAl !== '' ? $nombreAl : 'A QUIEN CORRESPONDA:';
        $datos['documento']['lugar_y_fecha'] = ($lugarExpedicion !== '' ? $lugarExpedicion . ', a ' : '') . date('d/m/Y');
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
